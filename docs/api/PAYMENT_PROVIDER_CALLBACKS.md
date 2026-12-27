# Payment provider callbacks and webhooks

**Purpose:** Inventory current provider return and webhook entry points, and define safe integration expectations.  
**Audience:** Payment engineers, security reviewers and operators.  
**Status:** Maintainer reference; current route/controller review, not a provider certification.  
**Last reviewed:** 2026-12-27

## 1. Important distinction

The repository has a set of provider adapter traits and many browser return routes. These do not form one uniform webhook protocol. A route being public or reachable by a provider does not authenticate the sender, verify the event, prevent replay or prove that funds have settled.

The generic PaymentGateway and PaymentGatewayApi helpers select and dispatch provider-specific behavior. The shared dispatcher is not itself a universal provider signature-verification layer.

## 2. Provider adapter inventory

The PaymentGateway helper currently composes these provider traits:

| Adapter family | Source trait |
|---|---|
| PayPal | app/Traits/PaymentGateway/Paypal.php |
| Stripe | app/Traits/PaymentGateway/Stripe.php |
| Manual | app/Traits/PaymentGateway/Manual.php |
| Flutterwave | app/Traits/PaymentGateway/FlutterwaveTrait.php |
| Razorpay | app/Traits/PaymentGateway/RazorTrait.php |
| Pagadito | app/Traits/PaymentGateway/PagaditoTrait.php |
| SSLCommerz | app/Traits/PaymentGateway/SslcommerzTrait.php |
| CoinGate | app/Traits/PaymentGateway/CoinGate.php |
| Tatum | app/Traits/PaymentGateway/Tatum.php |
| Perfect Money | app/Traits/PaymentGateway/PerfectMoney.php |
| Paystack | app/Traits/PaymentGateway/PaystackTrait.php |
| bKash | app/Traits/PaymentGateway/Bkash.php |
| Authorize | app/Traits/PaymentGateway/Authorize.php |

This inventory records code composition, not the enabled state, active credentials, current provider API compatibility or production readiness of each adapter.

## 3. Main callback and return route inventory

### User application funding

The user API route file declares:

| Method | Path | Handler family |
|---|---|---|
| GET | /api/add-money/success/response/paypal/{gateway} | PayPal success |
| GET | /api/add-money/cancel/response/paypal/{gateway} | PayPal cancel |
| GET | /api/add-money/flutterwave/callback | Flutterwave callback |
| GET | /api/add-money/stripe/payment/success/{trx} | Stripe return |
| GET or POST | /api/add-money/coingate/success/response/{gateway} | CoinGate success |
| GET or POST | /api/add-money/coingate/cancel/response/{gateway} | CoinGate cancel |
| GET | /api/user/add-money/redirect/btn/checkout/{gateway} | Redirect/checkout handoff |
| GET | /api/user/add-money/success/response/{gateway} | Generic success return |
| GET | /api/user/add-money/cancel/response/{gateway} | Generic cancel return |
| POST | /api/user/add-money/success/response/{gateway} | Generic POST success return |
| POST | /api/user/add-money/cancel/response/{gateway} | Generic POST cancel return |
| POST | /api/user/add-money/manual/payment/confirmed | Manual funding confirmation |
| POST | /api/user/add-money/payment/crypto/confirm/{trx_id} | Crypto transaction confirmation route |

Some user return routes explicitly remove role authentication, account status, 2FA and PIN middleware so a browser/provider can reach the return handler. They remain within the API route group. The callback handler must establish authenticity and reconcile state itself.

### Agent funding

Agent return routes are grouped under /agent-api/agent/add-money. The source declares PayPal success/cancel, Stripe success, Flutterwave callback, SSLCommerz success/fail/cancel, CoinGate success/cancel, generic success/cancel GET and POST return routes, redirect/checkout and manual/crypto confirmation routes. Selected return routes remove agent authentication and other account middleware. Do not assume that the user and agent flows share identical adapter code or validation.

### Browser payment-link and merchant checkout routes

The web payment-link route family includes:

| Method | Path | Purpose |
|---|---|---|
| GET | /payment-link/gateway/payment/success/stripe/{trx} | Stripe success return |
| GET | /payment-link/gateway/payment/success/response/paypal/{gateway} | PayPal success |
| GET | /payment-link/gateway/payment/cancel/response/paypal/{gateway} | PayPal cancel |
| GET | /payment-link/gateway/payment/flutterwave/callback/response | Flutterwave callback |
| GET | /payment-link/gateway/payment/redirect/btn/checkout/{gateway} | Redirect checkout |
| POST | /payment-link/gateway/payment/callback/response/{gateway} | Generic callback |
| GET | /payment-link/gateway/payment/success/response/{gateway} | Generic success |
| GET | /payment-link/gateway/payment/cancel/response/{gateway} | Generic cancel |
| POST | /payment-link/gateway/payment/success/response/{gateway} | Generic POST success |
| POST | /payment-link/gateway/payment/cancel/response/{gateway} | Generic POST cancel |
| POST | /payment-link/gateway/payment/sslcommerz/success, /fail, /cancel | SSLCommerz result routes |
| GET or POST | /payment-link/gateway/payment/coingate/success/response/{gateway} | CoinGate success |
| GET or POST | /payment-link/gateway/payment/coingate/cancel/response/{gateway} | CoinGate cancel |
| GET | /payment-link/gateway/payment/redirect/form/{gateway} | Hosted redirect form |
| GET / POST | /payment-link/gateway/payment/authorize-card-info/{identifier}, /authorize-payment-submit/{identifier} | Authorize card handoff |

The web route file is wrapped by Laravel web middleware. Individual routes may remove selected middleware. Browser redirects, form posts and server webhooks are different transport patterns; document and test them independently.

### Global webhook routes

| Method | Path | Handler | Observed boundary |
|---|---|---|---|
| POST | /global/mobile-topup/webhook | GlobalController.webhookInfo | Removes web/auth/verification/2FA middleware |
| POST | /flutterwave/withdraw_webhooks | GlobalController.webHookResponse | Removes web middleware |

The global mobile-topup webhook reads data.customIdentifier, finds a MOBILETOPUP transaction by callback_ref, then changes transaction/wallet state based on data.status. The Flutterwave withdrawal handler finds a transaction by data.reference and changes its state and wallet balance based on data.status. The inspected handlers do not show a provider signature check, durable provider-event inbox, replay deduplication, terminal-state guard or wallet-row locking. These are code-path risks already recorded in the financial risk review, not claims that an exploit has occurred.

## 4. Provider-specific verification observations

The reviewed code is heterogeneous:

- The Flutterwave browser return method in the user add-money controller calls Flutterwave transaction verification before handing off to the adapter. This does not prove that every Flutterwave route or withdrawal webhook uses the same verification path.
- The Perfect Money adapter contains a specific V2 hash/passphrase check. That does not establish signature verification for other adapters.
- The generic callback dispatcher selects a provider trait and passes callback data onward; it is not a substitute for a provider authenticity check.
- Manual payment is an operator-reviewed flow, not an external provider webhook.
- Stripe, PayPal, CoinGate, SSLCommerz, Paystack, Razorpay, bKash, Authorize, Pagadito and Tatum must each be reviewed against their current official provider contract before relying on their callback path.

Do not use a single generic “webhook verified” flag unless the provider-specific verification method, payload, event identity and verification result are persisted.

## 5. Required callback processing model

The following is a target requirement for new or remediated integrations, not a claim that the legacy routes already implement it:

1. Receive the event over HTTPS and preserve the raw body and relevant headers.
2. Verify signature/authenticity using the provider's current documented algorithm, key rotation rules, timestamp tolerance and secret configuration.
3. Validate the merchant/account, provider transaction ID, amount, currency and expected local transaction.
4. Persist a provider event ID under a unique constraint before applying a financial transition. If the provider has no stable event ID, define a reviewed deduplication key.
5. Lock the relevant payment/transaction and wallet state within one database transaction; allow only an explicit state-machine transition.
6. Make repeated delivery safe. A duplicate event must not repeat a debit, credit, refund or status mutation.
7. Acknowledge only after durable event persistence. Queue slow downstream work after the verified event is recorded.
8. Reconcile the resulting provider state with bank/provider statements and internal ledger postings. A callback is not the reconciliation process.

Never trust a callback's claimed status or amount without checking the provider's authenticated evidence and local transaction invariants.

## 6. Operational controls

Maintain a provider register with environment, enabled currencies, webhook URL, authentication method, secret owner, rotation date, event IDs, retry policy, expected status mapping, support contact and reconciliation source. Keep sandbox and production credentials separate. Redact card data, credentials, access tokens, personal data and raw identity evidence from logs.

## 7. Release gates and known limitations

Before enabling or changing a live provider integration, require:

- provider-specific signature and event verification tests using official test vectors;
- negative tests for invalid signature, stale timestamp, wrong merchant, wrong amount/currency and unknown transaction;
- duplicate, out-of-order and concurrent webhook delivery tests;
- repeated terminal event tests proving exactly-once financial effect;
- transaction rollback and wallet concurrency tests;
- reconciliation tests for provider success, failure, reversal, refund, timeout and missing callback;
- a secret rotation and incident response procedure.

The callback matrix in this file is derived from repository route declarations and selected controller/adapter paths. It is not a guarantee that all provider callbacks are complete, secure or currently enabled.
