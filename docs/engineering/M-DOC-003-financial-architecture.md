# M-DOC-003 — Financial Architecture and Accounting Documentation

**Status:** In progress in pull request  
**Scope:** Documentation-only  
**Last reviewed:** 2026-12-27  
**Depends on:** M-DOC-001 documentation foundation and M-DOC-002 product/domain reference set

## Objective

Document the actual legacy QRPay wallet and transaction model, map the major money-in, money-out, checkout, transfer and refund lifecycles, and define the evidence and design work required before the platform adopts a formal accounting ledger or automated reconciliation.

## Deliverables

- [x] Legacy wallet and transaction architecture, grounded in wallet/transaction migrations and Eloquent models.
- [x] Payment lifecycle map for add-money, money-out, internal transfers, QR checkout, provider callbacks and refunds.
- [x] Reconciliation and reversals reference distinguishing local status, provider confirmation, provider settlement and compensating operations.
- [x] Accounting ledger gap analysis with illustrative journal entries, target entities, invariants and migration phases.
- [x] Documentation index updated with the financial architecture reading path.

## Source inspection

Reviewed:
- wallet, transaction and transaction-charge models;
- wallet, transactions, charge, gateway, payment-order and callback-reference migrations;
- user send-money, make-payment, money-out and add-money controllers;
- merchant refund controllers and QR gateway payment controller;
- global webhook handler and routes in `routes/global.php`;
- `PaymentGateway`, `PaymentGatewayApi` and provider traits under `app/Traits/PaymentGateway/`;
- existing Risk Register R-03, R-08, R-09, R-10 and Financial Controls.

## Principal findings recorded

1. Wallet database balances use DECIMAL columns but wallet Eloquent models cast them to `double`.
2. The legacy `transactions` table is a heterogeneous operational record, not a balanced journal.
3. Transfer/make-payment paths create separate sender/receiver rows and, in reviewed web paths, commit each leg separately.
4. The generic callback helper dispatches provider-specific methods; the dispatcher itself is not a uniform signature/replay verification layer.
5. The Flutterwave withdrawal callback route is unauthenticated and its handler uses callback payload status to change a transaction and wallet balance without signature verification in that handler. This is already captured by open R-03.
6. The merchant QR checkout Stripe card path charges before common order-existence/status validation, captured by open R-09.
7. Merchant refund paths directly change wallet balances and original transaction statuses without one atomic transaction or wallet row locks.
8. The reviewed core finance migrations do not establish a general-purpose double-entry ledger or common reconciliation batch/event model.
9. Sanctum Scan's internal settlement workflow remains separate from QRPay wallet posting and external provider settlement.

## Verification

- [ ] Check all relative Markdown links against the branch tree.
- [ ] Confirm source file references and current status of Risk Register findings before merge.
- [ ] Review examples and target accounting concepts with qualified finance/legal advisers before treating them as policy.
- [ ] Re-run repository CI checks against the merged base after PR #84 and PR #83 are integrated.

No application code, migrations, dependencies, routes or tests were modified by this milestone. These documents are not a security/financial audit and the target journal model is not implemented.

## Follow-on work

M-DOC-004 should inventory the current API surface and provider integrations, document callback/webhook contracts per provider, and create a machine-readable OpenAPI contract where current routes and request/response behavior can be proven. It must not invent API contracts for undocumented or inactive integrations.
