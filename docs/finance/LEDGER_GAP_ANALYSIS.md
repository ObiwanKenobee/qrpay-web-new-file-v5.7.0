# Accounting Ledger Gap Analysis and Target Architecture

**Document ID:** AS-FIN-005  
**Status:** Research/design recommendation; not implemented  
**Version:** 0.1.0  
**Last reviewed:** 2026-12-27  
**Scope:** Proposed accounting foundation for future QRPay financial paths

## 1. Executive finding

The reviewed QRPay financial schema stores balances in user, merchant and agent wallet rows and records operational activity in a shared `transactions` table. The schema includes transaction charge detail and external gateway references, but the reviewed core migrations do not define a general-purpose double-entry journal with accounts, balanced journal lines and immutable posting state.

Several models cast monetary decimals to PHP floating-point `double`. Legacy controllers update wallet balances directly. Some internal transfer paths commit sender and receiver legs independently. Callback and refund paths require additional authenticity, replay, atomicity and concurrency controls.

**Conclusion:** the current model is a wallet-balance and operational-transaction system, not a demonstrated double-entry accounting ledger. A separate ledger architecture and migration plan are required before the platform treats wallet balances as fully controlled financial liabilities or connects Sanctum Scan exchanges to live-money posting.

This is an engineering gap analysis, not a statutory accounting policy, financial audit or regulatory/legal opinion.

## 2. Current state versus target

| Dimension | Current repository evidence | Target requirement |
|---|---|---|
| Balance source | Balance stored on wallet row and updated by controllers/helpers | Journal is source of truth; wallet balance is a derived projection/cache. |
| Monetary precision | DB DECIMAL in core tables; wallet/transaction Eloquent amounts cast to `double` | Fixed-precision integer minor units or validated decimal arithmetic end-to-end. |
| Posting structure | One operational row or paired send/receive rows in `transactions` | One immutable journal transaction containing balanced debit/credit lines per currency. |
| Account model | User/merchant/agent wallets | Chart of accounts with participant liability, provider clearing, cash, fee, suspense and other accounts as approved. |
| Atomicity | Mixed transaction boundaries; some transfer legs commit separately | All journal lines, source operation state and projection updates commit atomically. |
| Concurrency | No consistent wallet row locking in legacy paths | Deterministic row-lock order and DB-enforced uniqueness for idempotency/posting identity. |
| Idempotency | `callback_ref` nullable and not unique in its adding migration; handling varies by adapter | Unique scoped idempotency key and provider event identity with durable deduplication. |
| Corrections | Some refunds mutate original statuses and directly change wallet balances | New compensating journal and refund/reversal operation; original posting remains immutable. |
| External settlement | Provider-specific callbacks with no common reconciliation model | Provider-event inbox, statement ingestion, reconciliation batches and exception workflow. |
| Audit retention | Cascading deletes can remove transaction history with owner/wallet deletion | Financial history retained under approved retention; account closure does not erase posted history. |
| Testing | Coverage is not uniform across inherited money paths | MySQL integration/concurrency tests and provider contract tests for each money-moving flow. |

## 3. Target accounting model

The target should be a small, explicit accounting kernel. Business modules request a posting through a domain service; they do not edit wallet balances directly.

### 3.1 Core entities

| Proposed entity | Responsibility |
|---|---|
| `ledger_accounts` | Account identity, account type, currency, owner scope, active status and control metadata. |
| `journal_transactions` | Immutable accounting event with source operation, posting date, status, idempotency identity and audit metadata. |
| `journal_lines` | Debit/credit amount, currency, account, sequence and descriptive dimensions. |
| `payment_intents` | Approved collection/payout request and business correlation identity. |
| `provider_operations` | Provider-side operation identity and lifecycle, linked to an intent. |
| `provider_events` | Authenticated and deduplicated provider messages. |
| `wallet_balance_projections` | Rebuildable current balance per participant wallet/currency, derived from posted journal entries. |
| `posting_idempotency_keys` | Durable operation keys and request fingerprints. |
| `reconciliation_runs` / `reconciliation_items` | Statement runs, matches and exceptions. |

These are design names only. Exact schema and relationships require an accepted ADR and migration plan.

### 3.2 Required journal invariants

1. A journal transaction is posted once and cannot be edited or deleted through normal application flows.
2. Debit totals equal credit totals within each currency for every posted journal transaction.
3. A transaction cannot mix currencies in a way that hides imbalance. FX operations use explicit currency legs and approved clearing accounts/rates.
4. Every journal transaction links to one source business operation or approved manual adjustment.
5. Every source operation can produce at most one effective posting for the same idempotency identity.
6. Every correction is a new compensating posting linked to the original journal transaction.
7. Posting, operation status change and projection update are atomic.
8. Account currency, sign convention, rounding and scale are validated before posting.
9. Wallet projections can be deterministically rebuilt from the journal and compared with stored projection values.
10. Suspense and clearing accounts have named owners, limits, ageing alerts and resolution procedures.

### 3.3 Account categories

The final chart of accounts depends on the operating entity, provider contracts, custody model and qualified accounting advice. Conceptual starting categories include participant wallet liabilities; provider clearing/receivable; payout clearing; cash/safeguarded funds/bank accounts; fee income or fee payable; suspense/unresolved settlement; refund/chargeback clearing; and FX clearing/realized FX gain or loss.

Do not implement these labels as final statutory classifications without accounting and legal review.

## 4. Illustrative journal examples

The following examples explain the target shape only. They are not descriptions of current QRPay postings or an approved accounting policy.

### 4.1 External wallet top-up

Assume a provider confirms a collection of KES 1,000 for a user wallet:

| Account | Debit | Credit |
|---|---:|---:|
| Provider collection receivable/clearing (KES) | 1,000 | — |
| User wallet liability (KES) | — | 1,000 |
| **Total** | **1,000** | **1,000** |

When the provider settles to the relevant bank/custody account, a separate settlement journal clears the receivable against the external cash/safeguarded-funds account, with provider fees recorded as distinct lines.

### 4.2 Internal user-to-merchant transfer with a KES 20 fee

Assume a buyer pays KES 1,000 and the merchant's net wallet credit is KES 980:

| Account | Debit | Credit |
|---|---:|---:|
| Buyer wallet liability (KES) | 1,000 | — |
| Merchant wallet liability (KES) | — | 980 |
| Platform fee income/fee payable (KES) | — | 20 |
| **Total** | **1,000** | **1,000** |

Whether a charge is revenue, payable to an agent/provider or allocated elsewhere depends on contract and policy. This example illustrates balanced posting shape only.

### 4.3 Payout / withdrawal

Assume a KES 1,000 payout is initiated from a user wallet:

| Account | Debit | Credit |
|---|---:|---:|
| User wallet liability (KES) | 1,000 | — |
| Payout clearing (KES) | — | 1,000 |
| **Total** | **1,000** | **1,000** |

When the provider confirms disbursement, payout clearing is cleared against the external bank/cash account according to provider settlement evidence. If payout fails or returns, a linked compensating journal restores the participant liability; it does not rewrite the original payout event.

## 5. Posting service boundary

A proposed `LedgerPostingService` should receive a validated posting command containing source operation type/ID, unique idempotency key and request fingerprint, posting date and actor/process identity, account/currency/debit/credit lines, provider/correlation identity and reason/evidence references.

The service should validate authorization and operation state; acquire idempotency and account/operation locks in deterministic order; validate currency, precision, account status and limits; calculate debit/credit totals separately by currency; reject empty/unbalanced/duplicate commands; insert journal transaction/lines; update operation state and balance projection atomically; persist an outbox event; and return the original result for an exact idempotent retry while rejecting a reused key with a different fingerprint.

A database unique constraint is required to enforce idempotency under concurrency. An in-memory check or `first()` query alone is insufficient.

## 6. Wallet projection and reconciliation

The wallet table should no longer be the only record of a balance. A projection may be kept for fast reads, but it must be rebuildable from journal lines.

Required controls:
- each projection row is keyed by account/owner and currency under a DB uniqueness constraint;
- each posted journal updates the projection exactly once;
- scheduled rebuilds calculate balances from a recorded sequence/cutoff;
- comparison jobs detect projection drift;
- negative balances are rejected unless an explicit approved credit policy allows them;
- administrators cannot overwrite a live balance without an authorized adjustment journal; and
- opening balances are represented as evidence-backed opening-balance journals.

## 7. Provider event and settlement architecture

Provider adapters should not write wallet balances directly. They should authenticate callback or query status through a trusted server-to-server API; persist the provider event in a durable inbox with provider event ID, signature result, timestamp and payload digest; deduplicate by provider/account/event identity; validate against the payment intent and provider operation; request a journal posting command; record resulting journal ID/outcome; and reconcile against statement lines.

An outbox should publish committed state changes after the DB transaction. Notifications are not evidence of financial posting.

## 8. Migration and adoption plan

### Phase 1 — Inventory and characterization
Map every wallet update path across web, API, admin, agent, merchant, QR gateway, top-up, bill-pay, remittance and virtual card. Identify which transaction types change balances. Add characterization tests for amounts, fees, currency conversion, statuses and paired rows. Prove callback/refund behavior in test environments.

### Phase 2 — Approve the accounting model
Decide legal/contractual treatment of balances and safeguarding/custody responsibilities. Agree chart of accounts, precision, posting dates, fee/revenue treatment and exception rules with qualified advisers. Record an ADR for source of truth, posting invariants, idempotency, corrections and retention.

### Phase 3 — Build alongside legacy flows
Create ledger schema/posting service, provider-event inbox and idempotency records. Implement one bounded flow first. Use shadow-posting to compare intended journal entries with legacy wallet deltas; do not double-credit wallets while both systems run.

### Phase 4 — Reconcile and cut over
Reconcile opening balances and historical operations by account/currency. Create evidence-backed opening-balance journals. Run parallel balance calculations and resolve differences. Make the journal authoritative for one bounded flow only after sign-off and tested rollback. Migrate remaining transaction types in separate releases.

### Phase 5 — Retire direct balance writes
Prohibit new code from directly mutating wallet balances. Add architecture tests/static checks to prevent direct writes outside the ledger projection service. Retire old helpers only after all callers migrate. Preserve legacy transaction IDs as source-operation references.

## 9. Minimum automated verification

A ledger milestone must test balanced journal enforcement; unbalanced and multi-currency mismatch rejection; idempotent retry and mismatched-payload key reuse; concurrent debits; duplicate callback delivery; sender/receiver all-or-nothing transfer; fee allocation; failed/returned payout compensation; refunds/chargebacks; projection rebuild; opening-balance migration; and MySQL locking/uniqueness behavior.

SQLite-only tests do not prove MySQL row-locking or concurrent execution behavior.

## 10. Decisions required before implementation

1. Which legal entity owns/administers each wallet liability?
2. What contractual and safeguarding relationship applies to participant balances?
3. Which currencies and precision rules are supported per rail?
4. Which provider event defines authorization, capture, transfer completion and settlement?
5. Which fee components are revenue, provider cost, agent commission or tax?
6. What are the limits and negative-balance policies for each account type?
7. What data must be retained after account closure and for how long?
8. What reconciliation schedule and sign-off separation are appropriate?
9. How should legacy transactions and paired rows map to new source operations?
10. Which flow is suitable for the first bounded ledger pilot?

## 11. Source references

- [Wallet and transaction architecture](LEGACY_WALLET_AND_TRANSACTION_ARCHITECTURE.md)
- [Payment lifecycle](PAYMENT_LIFECYCLE.md)
- [Reconciliation and reversals](RECONCILIATION_AND_REVERSALS.md)
- [Financial controls](FINANCIAL_CONTROLS.md)
- [Product Boundaries](../product/PRODUCT_BOUNDARIES.md)
- [Data Dictionary](../domain/DATA_DICTIONARY.md)
- [Risk Register](../engineering/RISK_REGISTER.md)
- [Transactions migration](../../database/migrations/2023_05_14_093411_create_transactions_table.php)
- [Wallet migrations](../../database/migrations/2023_01_12_055705_create_user_wallets_table.php), [merchant wallets](../../database/migrations/2023_05_02_102841_create_merchant_wallets_table.php), [agent wallets](../../database/migrations/2023_05_08_100205_create_agent_wallets_table.php)

## 12. Status

This is a design recommendation. No journal tables, posting service, provider-event inbox, reconciliation batch model or live-money integration are added by this document. Implementation requires a separate ADR, accepted migration plan, applicable legal/accounting review and test evidence.
