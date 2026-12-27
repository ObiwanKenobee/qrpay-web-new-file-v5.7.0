# Payment Lifecycle — Legacy QRPay

**Document ID:** AS-FIN-003  
**Status:** Maintainer reference derived from current routes, controllers and provider adapters  
**Version:** 0.1.0  
**Last reviewed:** 2026-12-27  
**Scope:** Existing QRPay payment and payout patterns; no uniform production guarantee is implied

## 1. Purpose

The application does not use one universal payment state machine for every payment type. Different flows use temporary data, local transactions, provider redirects, callbacks, server-side API calls and administrative actions in different combinations.

A local transaction status is an application record. A provider callback or browser redirect is not automatically proof of payment. A provider confirmation must be authenticated and matched against the stored operation's amount, currency, account, reference and permitted state before it can cause a financial posting.

## 2. Shared concepts

| Concept | Current implementation role |
|---|---|
| Gateway configuration | `payment_gateways` and `payment_gateway_currencies` define provider availability, credentials, currency/rate, limits and fees. |
| Temporary checkout data | `TemporaryData` stores short-lived information used to connect a checkout request with a later response. |
| Transaction record | `transactions` stores the local operation and status. |
| Callback reference | `transactions.callback_ref` can connect a local transaction to a provider reference; it is nullable and not unique in its adding migration. |
| Charge detail | `transaction_charges` stores percentage/fixed/total charge values. |
| Provider adapter | Traits composed into the gateway helper implement provider-specific success and callback-response behavior. |
| Wallet balance | Stored on user, merchant or agent wallet rows and directly updated by legacy flows. |

The generic payment helper composes provider traits for PayPal, Stripe, Flutterwave, Razorpay, Pagadito, SSLCommerz, CoinGate, Tatum, Perfect Money, Paystack, bKash, Authorize and Manual handling. The existence of a trait or configuration entry does not establish that every adapter is enabled, verified or production-ready.

## 3. Add-money lifecycle

The common high-level path is:

1. An authenticated user or agent selects a configured gateway/currency and submits an amount.
2. The gateway helper validates the configured alias and amount, loads a wallet, calculates fees/rates and applies configured limits.
3. Temporary checkout data is created with gateway and creator context.
4. The user completes provider checkout or redirect.
5. A browser return or server callback reaches a route associated with that gateway.
6. The helper restores checkout context and dispatches to a provider-specific method.
7. The adapter handles the provider response, creates or updates a local transaction, writes charge details and may update the wallet.
8. Notifications and temporary-data cleanup occur in adapter-specific code.

### 3.1 Return handlers and generic callback dispatcher

The web `AddMoneyController` includes separate handlers for Flutterwave, Stripe, SSLCommerz, CoinGate and a generic callback endpoint.

- The Flutterwave return handler checks a successful-looking status and calls the provider's transaction-verification method before dispatching the stored temporary context to the Flutterwave success handler.
- Stripe, SSLCommerz and CoinGate return handlers use temporary data and dispatch to provider-specific helper methods. Review the corresponding provider trait for its actual verification and idempotency contract.
- The generic callback receives the request body, attempts to identify temporary data from provider-specific fields or a token, determines whether it relates to add-money or a payment link, and calls the relevant helper's `handleCallback`.
- `PaymentGateway::handleCallback` looks up a local transaction by `callback_ref` or resolves temporary data, then selects a provider-specific callback-response method. The generic dispatcher itself is not a substitute for provider signature verification.

### 3.2 Provider-specific verification

Verification behavior belongs to the provider adapter. For example, the Perfect Money trait builds and compares the provider V2 callback hash against the configured passphrase before accepting a callback. This example must not be generalized to other providers.

For every gateway, the integration review must record the provider's current signature/server-side verification method, canonical fields used to bind the event to a local intent, amount/currency/payee checks, replay prevention, valid event order and ambiguous-timeout recovery.

## 4. Money-out / withdrawal lifecycle

### 4.1 Manual money-out

The reviewed user money-out path validates the gateway/currency and amount, checks the user PIN where configured and stores a pending transaction through `insertRecordManual`. For a non-automatic gateway, that helper calculates `afterCharge = wallet balance - amount` and updates the wallet as it creates the pending transaction.

The operator/provider approval or rejection workflow must therefore be reviewed together with the balance reservation/debit and any restoration path. A pending manual transaction is not a completed external payout.

### 4.2 Automatic Flutterwave money-out

The reviewed automatic path:

1. Reads a staged money-out request from session state.
2. Generates a provider reference and constructs the transfer request.
3. Sends the transfer request to Flutterwave using the configured server-side credential.
4. On a success response from the API call, writes a local transaction in `WAITING` status with the callback reference.
5. Does not reduce the wallet balance in that initial automatic path.
6. Expects `POST /flutterwave/withdraw_webhooks` to receive a later update.

The callback route is unauthenticated to permit provider delivery, but the current handler does not verify a provider signature. It looks up the transaction by supplied `data.reference`, reads supplied `data.status`, and directly updates the transaction and wallet balance. This is tracked as open critical risk R-03.

The current handler does not visibly reject repeated success callbacks based on a processed-event identity or prior terminal state, nor does it obtain the wallet under a row lock. Replayed success deliveries therefore require explicit defensive handling. This is a code-path risk requiring remediation and a regression test, not a claim that a specific exploit has occurred.

## 5. Merchant QR gateway checkout lifecycle

The merchant QR gateway uses `payment_order_requests` with a token, access token, transaction reference, merchant, optional user, amount, currency, serialized data, authentication and status.

- **Wallet path:** the controller checks the balance, then creates sender/merchant transaction rows, charge details and balance updates in a DB transaction. The reviewed path does not lock wallet rows before the balance check.
- **Card path:** `paymentConfirm` tokenizes and charges Stripe before later common validation checks whether the payment-order request exists and is in an allowed state. The ordering is open risk R-09; validate and lock the order before charging.
- **Virtual-card path:** the controller loads a configured virtual card, checks its balance and later reduces that balance as part of the merchant payment flow. Card-provider authorization/capture state remains a separate authority boundary.

The payment-order creation migration does not declare uniqueness for token or transaction reference. Explicit order idempotency and replay controls are required.

## 6. Internal transfer and merchant payment

Legacy web user-to-user transfer and user-to-merchant make-payment flows create paired transaction rows under the same `trx_id`.

The sender transaction and wallet update are committed by one helper; the receiver transaction and wallet update are committed in a separate helper; charge rows and notifications are handled in further steps. The reviewed web paths are not one atomic DB transaction.

A receiver-side failure after sender commit can leave an incomplete transfer. The two rows are not double-entry journal lines, and their shared transaction reference is not a substitute for a journal transaction ID or idempotency key.

The merchant QR wallet path differs: it wraps local sender/receiver rows and wallet changes in a DB transaction, but the reviewed code does not lock the wallet rows before the balance check. Atomicity and concurrency safety are separate controls; both are required.

## 7. Refund and reversal lifecycle

The web and API merchant receive-money controllers expose refund methods for make-payment and merchant QR/payment-gateway transactions.

In the reviewed implementation, the refund method selects a successful transaction, identifies the related user and merchant wallets, checks merchant balance, directly credits the user wallet and debits the merchant wallet, changes the original transaction rows to `STATUSREFUND`, then sends notifications.

The reviewed path does not wrap all balance changes and status updates in one DB transaction or lock the wallets. It updates the original rows instead of writing an immutable refund/reversal operation with its own provider reference and authorization history. The status filter blocks an ordinary sequential retry after completion, but concurrent requests still require lock/idempotency controls.

This legacy wallet refund behavior must not be presented as an external card/bank/mobile-money refund. External provider refunds and chargebacks require provider-specific operations and reconciliation evidence.

## 8. Application transaction statuses

Legacy constants include success, pending, hold, rejected, waiting, failed, processing and refund. These labels are shared across many flow types and do not encode every provider lifecycle event.

A provider adapter must map its own source statuses to an internal operation state without losing the original event. At minimum, distinguish request created, provider submitted, provider accepted/pending, authorized, captured/transferred, provider settlement/completion, failed/rejected, reversed/returned, refund requested/completed and unresolved/under investigation.

Do not mark an operation complete because a redirect returned, a request timed out or a local status row was created.

## 9. Required contract for future flows

Every future payment/payout flow should specify a durable payment intent and stable idempotency key, actor/merchant/wallet ownership checks, amount/currency/fee/quote data, provider reference and account binding, authenticated callback or server-side verification, replay protection, one financial posting boundary, timeout recovery, reconciliation, refund/reversal handling and named tests for success/failure/duplicate/replay/concurrency/mismatch cases.

## 10. Source references

- [Add-money controller](../../app/Http/Controllers/User/AddMoneyController.php)
- [Money-out controller](../../app/Http/Controllers/User/MoneyOutController.php)
- [Global callback controller](../../app/Http/Controllers/GlobalController.php)
- [Public callback routes](../../routes/global.php) and [gateway return routes](../../routes/web.php)
- [Generic payment gateway helper](../../app/Http/Helpers/PaymentGateway.php)
- [Provider traits](../../app/Traits/PaymentGateway/)
- [Merchant QR payment controller](../../app/Http/Controllers/PaymentGateway/QrPay/v1/PaymentController.php)
- [Merchant refund controller](../../app/Http/Controllers/Merchant/ReceiveMoneyController.php)
- [Wallet and transaction architecture](LEGACY_WALLET_AND_TRANSACTION_ARCHITECTURE.md)
- [Reconciliation and reversals](RECONCILIATION_AND_REVERSALS.md)
- [Financial controls](FINANCIAL_CONTROLS.md)
- [Risk Register](../engineering/RISK_REGISTER.md)

## 11. Review triggers

Re-review this lifecycle whenever a provider adapter, callback route, transaction status mapping, checkout token, wallet posting or refund path changes. Check the provider's current API version and contract at implementation time; this document is not a provider integration guarantee.
