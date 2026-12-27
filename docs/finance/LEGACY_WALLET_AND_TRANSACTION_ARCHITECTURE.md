# Legacy Wallet and Transaction Architecture

**Document ID:** AS-FIN-002  
**Status:** Maintainer reference derived from migrations, models and controller paths  
**Version:** 0.1.0  
**Last reviewed:** 2026-12-27  
**Scope:** Existing QRPay wallet and transaction persistence; not a financial audit

## 1. Purpose

This document explains how inherited QRPay represents user, merchant and agent balances and transaction activity. The current implementation is a balance-and-transaction-record model. It must not be described as a complete double-entry accounting ledger.

Sanctum Scan exchange and internal settlement records are outside this wallet boundary. They do not debit or credit the wallet tables.

## 2. Core persistence model

### 2.1 Wallet tables

| Table | Model | Owner key | Currency key |
|---|---|---|---|
| `user_wallets` | `App\Models\UserWallet` | `user_id` → `users.id` | `currency_id` → `currencies.id` |
| `merchant_wallets` | `App\Models\Merchants\MerchantWallet` | `merchant_id` → `merchants.id` | `currency_id` → `currencies.id` |
| `agent_wallets` | `App\Models\AgentWallet` | `agent_id` → `agents.id` | `currency_id` → `currencies.id` |

Each table contains an internal ID, owner ID, currency ID, `balance DECIMAL(28,8)`, active/status flag and timestamps. The create migrations define foreign keys to the owner and currency tables.

The create migrations do not declare a unique constraint across the owner key and currency key. Before relying on a one-wallet-per-currency rule, inspect the deployed schema and all later migrations; do not infer that rule from application query conventions.

The original owner and currency foreign keys use cascading deletes. The transactions migration also uses cascading foreign keys from transaction rows to owner and wallet rows. Account or wallet deletion can therefore cascade to historical transaction rows. This is a material retention and auditability concern.

### 2.2 Numeric representation

The database wallet balance columns are decimal, but all three wallet Eloquent models cast `balance` to PHP `double`. The `Transaction` model also casts `request_amount`, `payable` and `available_balance` to `double`; `TransactionCharge` does the same for charge amounts.

This creates a mismatch between fixed-precision database columns and binary floating-point values in application code. It requires characterization and remediation before precision-sensitive financial paths are treated as safe.

## 3. Transaction record

The `transactions` table is a shared operational record for multiple activity types. The initial migration included nullable references to administrator, user, user wallet, merchant, merchant wallet, sandbox wallet and payment-gateway currency. A later migration adds agent and agent-wallet references, changes `type` to a string, and adds nullable `callback_ref` and `payment_link_id`.

Principal fields:

| Field | Meaning in the current application |
|---|---|
| `id` | Internal row identifier. |
| `admin_id`, `user_id`, `merchant_id`, `agent_id` | Optional account reference identifying the account associated with this row. |
| `user_wallet_id`, `merchant_wallet_id`, `agent_wallet_id`, `sandbox_wallet_id` | Optional wallet reference. |
| `payment_gateway_currency_id` | Optional configured gateway/currency selection. |
| `payment_link_id` | Optional payment-link relation. |
| `type` | Operational category such as add-money, money-out, transfer, make-payment, merchant-payment, bill-pay, mobile-top-up, remittance or virtual-card operation. |
| `trx_id` | Human-facing or cross-row reference. It is not declared unique by the initial transactions migration. |
| `request_amount` | Requested amount; meaning depends on the transaction type. |
| `payable` | Amount payable or charged; meaning depends on the flow. |
| `available_balance` | Balance snapshot recorded by the flow, not a journal-derived balance. |
| `attribute` | `SEND` or `RECEIVED` in the original schema. |
| `status` | Application status stored as a small integer. |
| `callback_ref` | Optional provider/reference correlation value. The adding migration does not declare it unique. |
| `details` | Text field used for JSON-encoded, flow-specific metadata and provider data. |
| `reject_reason` | Optional rejection/error description. |
| timestamps | Creation/update metadata. |

The initial migration declared an enum for transaction types. A later migration changes `type` to `VARCHAR(255)` to allow additional values.

### 3.1 Status constants

The legacy `PaymentGatewayConst` maps transaction status values as follows:

| Constant | Numeric value | Display meaning |
|---|---:|---|
| `STATUSSUCCESS` | 1 | Success |
| `STATUSPENDING` | 2 | Pending |
| `STATUSHOLD` | 3 | Hold |
| `STATUSREJECTED` | 4 | Rejected |
| `STATUSWAITING` | 5 | Waiting |
| `STATUSFAILD` | 6 | Failed |
| `STATUSPROCESSING` | 7 | Processing |
| `STATUSREFUND` | 8 | Refund |

These are application labels, not a provider-neutral state machine. Provider terms such as authorized, captured, paid, completed, reversed or refunded must be mapped according to each provider contract.

### 3.2 Paired transaction rows

Several internal transfers create two transaction rows with the same `trx_id`: a sender row with `attribute = SEND`, and a receiver row with `attribute = RECEIVED`. This represents the two participants' views of one operation. It is not a debit/credit journal pair and does not, by itself, demonstrate accounting balance.

A future idempotency design must distinguish a business-operation identifier from individual transaction-row identifiers. Do not add a unique constraint to `trx_id` without redesigning these paired flows.

## 4. Charges and gateway configuration

### 4.1 Transaction charges

`transaction_charges` stores a transaction ID, percentage charge, fixed charge and total charge as decimal columns, with a foreign key to `transactions.id`. Some flows create charge rows in a separate DB transaction from the transaction and balance update.

A charge row is fee detail. It is not a revenue journal and does not prove that a fee was collected or recognized under an accounting policy.

### 4.2 Gateway configuration

`payment_gateways` stores provider identity, type (automatic/manual), credentials, supported currencies and status. `payment_gateway_currencies` stores currency code, rate, limits and charges. Merchant QR gateway settings are stored separately in `gateway_settings`, including a credentials text field.

Configuration presence does not prove production approval, valid credentials or a secure provider callback flow.

## 5. How existing flows use the model

### 5.1 User-to-user transfer

The web `SendMoneyController` calculates sender payable and recipient amounts, then invokes separate sender and receiver helper methods. The sender helper creates the sender transaction row, updates the sender wallet and commits. The receiver helper creates the receiver row, updates the receiver wallet and commits independently. Charge rows are inserted through additional helper transactions.

The sender and receiver legs are therefore not one atomic DB transaction in this path. A failure after the sender commit but before the receiver commit can leave a partial operation. The reviewed helpers also calculate from loaded wallet models rather than acquiring each wallet under a deterministic `lockForUpdate` sequence.

The web `MakePaymentController` uses the same separate sender/receiver helper pattern for user-to-merchant payments.

### 5.2 Merchant QR checkout

The QR gateway uses `payment_order_requests` to represent a checkout request. The table contains a token, access token, transaction reference, merchant, optional user, request amount, currency, serialized data, status, authentication and email-verification fields. Its create migration does not declare unique constraints for `token` or `trx_id`.

For a wallet payment, the controller checks the wallet balance and then creates sender/merchant transaction rows, charge details and balance updates inside a DB transaction. The reviewed path does not acquire `lockForUpdate` on the wallets before its earlier balance check and subsequent updates.

For card checkout, `paymentConfirm` tokenizes and charges Stripe before later common-code checks that establish whether the payment-order record exists and is in an allowed state. This ordering is recorded as open risk R-09.

### 5.3 Add-money

The gateway helper prepares provider/currency/amount information and persists temporary checkout data. Return/callback handling is dispatched to provider-specific methods. The generic resolver is not itself a complete provider authentication or settlement check. Each provider adapter must be reviewed for its verification method, amount/currency matching, event replay behavior and final wallet-posting transaction.

### 5.4 Money-out

Manual money-out and automatic money-out have different balance timing:

- The manual request helper subtracts from the user's wallet when it records the pending money-out transaction.
- The reviewed automatic Flutterwave path sends a transfer request to the provider first, then records a local transaction in `WAITING` status without immediately reducing the wallet balance. The callback path later reduces the wallet balance when the payload says the transfer is successful.

The distinction matters for available-balance presentation, timeout handling and outstanding payout liabilities. An accepted transfer request is not necessarily a completed payout.

## 6. Data-retention and integrity limitations

1. Wallet balances can be changed directly by controller/helper code.
2. Monetary arithmetic flows through floating-point casts in wallet and transaction models.
3. There is no single journal abstraction that requires balanced debit and credit entries.
4. Transaction rows are heterogeneous operational records with nullable actor/wallet references and JSON details.
5. Paired transaction rows are an account-history pattern, not accounting postings.
6. `callback_ref` is nullable and not declared unique by its adding migration; idempotency cannot be inferred from it alone.
7. Transaction and charge foreign keys include cascading deletes. Retention and account-closure policy must be reviewed.
8. Legacy wallet paths do not consistently lock affected rows or execute all related postings in one atomic transaction.
9. Some refunds update an existing row instead of creating a distinct immutable compensation record.

These are observed schema and code patterns. Exploitability and financial impact depend on deployment, database engine, route exposure and transaction workload.

## 7. Future target boundary

A future financial architecture should separate the business operation, payment intent, provider operation/event, journal transaction/lines, wallet projection and reconciliation record.

The wallet balance should become a derived projection or controlled cache, never an independent source of truth that can drift from the journal.

This target requires a separate accepted ADR, historical-data migration plan, MySQL concurrency proof and financial/legal review. This document does not authorize implementation or live-money use.

## 8. Source references

- [User wallet model](../../app/Models/UserWallet.php)
- [Merchant wallet model](../../app/Models/Merchants/MerchantWallet.php)
- [Agent wallet model](../../app/Models/AgentWallet.php)
- [Transaction model](../../app/Models/Transaction.php)
- [Transaction charge model](../../app/Models/TransactionCharge.php)
- [User wallet migration](../../database/migrations/2023_01_12_055705_create_user_wallets_table.php)
- [Merchant wallet migration](../../database/migrations/2023_05_02_102841_create_merchant_wallets_table.php)
- [Agent wallet migration](../../database/migrations/2023_05_08_100205_create_agent_wallets_table.php)
- [Transactions migration](../../database/migrations/2023_05_14_093411_create_transactions_table.php)
- [Callback-reference migration](../../database/migrations/2023_09_13_155834_add_transaction_column.php)
- [Transaction charges migration](../../database/migrations/2023_05_23_072239_create_transaction_charges_table.php)
- [Risk Register](../engineering/RISK_REGISTER.md)
- [Financial Controls](FINANCIAL_CONTROLS.md)
- [Ledger Gap Analysis](LEDGER_GAP_ANALYSIS.md)
