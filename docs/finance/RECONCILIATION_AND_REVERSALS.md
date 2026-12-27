# Reconciliation and Reversals — QRPay

**Document ID:** AS-FIN-004  
**Status:** Target operating design with current-state findings  
**Version:** 0.1.0  
**Last reviewed:** 2026-12-27  
**Scope:** Legacy payment, payout, wallet and refund records; no automated reconciliation capability is claimed

## 1. Purpose

Reconciliation establishes whether platform records agree with authoritative external records for a payment rail, bank account, payout provider or other counterparty.

A local `transactions.status` value is not a reconciliation result. A participant-supplied reference, browser redirect, webhook payload or internal administrator review must not replace a provider statement or authenticated provider status query.

## 2. Current implementation findings

The reviewed legacy schema stores wallet balances, transaction rows, optional provider callback references, gateway metadata and transaction charges. Provider-specific callback handlers may store response payloads in transaction `details`. The generic gateway helper routes callbacks to provider-specific trait methods.

The reviewed core financial migrations do not define a common settlement-batch, provider-event inbox, reconciliation-run or reconciliation-item model that supplies a consistent cross-provider control plane.

The current mobile top-up and Flutterwave withdrawal webhooks are called out in Risk Register R-03:
- the mobile top-up route is unauthenticated and its handler trusts request status when updating/refunding wallet balances;
- the Flutterwave withdrawal route is unauthenticated and its handler trusts callback status while changing the transaction and wallet balance;
- no provider signature verification was found in those handlers.

The Flutterwave withdrawal handler looks up a transaction by `callback_ref`, reads supplied `data.status`, and directly applies a balance reduction for a `SUCCESSFUL` payload. The handler does not visibly use a unique provider event key, processed-event record, prior-state guard or wallet row lock. Repeated or out-of-order delivery therefore requires defensive handling.

The merchant receive-money refund methods update original transaction rows to refund status and directly adjust both wallets. The reviewed paths do not use one atomic transaction or row-locking step for the full refund. Recheck every risk against the deployed branch and current provider contract before relying on any status.

## 3. Reconciliation sources

| Source | Authority | Minimum fields |
|---|---|---|
| Internal payment intent/transaction | Platform intent and processing history | Internal ID, idempotency key, account, wallet, amount, currency, type, create time and local state |
| Provider transaction/status API | Provider's authoritative event/status for its operation | Provider transaction/event ID, reference, account/merchant, amount, currency, status and timestamp |
| Provider settlement/payout statement | Provider's reported settlement or payout movement | Batch/statement ID, line ID, gross/net amount, fees, currency, settlement date and destination |
| Bank/mobile-money statement | External movement on the relevant account | Statement ID, entry ID, counterparty, amount, currency, booking/value date and reference |
| Refund/reversal/chargeback report | Provider's corrective operation | Original transaction ID, refund/reversal ID, amount, currency, reason, status and event date |

The relevant source depends on the rail. Some providers distinguish authorization, capture, payout submission, transfer completion and batch settlement. Do not collapse these into one generic “paid” status.

## 4. Target matching model

A future reconciliation run should match on more than a free-text reference. Use a provider-specific stable event/transaction ID where available, together with provider/account ID, internal intent/operation ID, internal callback reference, amount, currency, operation type, provider status/event time and statement batch identity.

A reference match with an amount or currency mismatch is an exception, not an automatic match.

Each reconciliation run should persist run ID and provider/account scope, source identity and retrieval timestamp, time window/timezone policy, parser/mapping version, counts and totals for input/matched/unmatched/duplicate/exception lines, immutable match/exception outcomes, operator/process identity and final sign-off.

## 5. Required exception categories

| Exception | Example | Required handling |
|---|---|---|
| Platform-only | Internal transaction exists, no provider event/statement line | Query provider and inspect timeout/retry state; do not assume failure or success. |
| Provider-only | Provider shows a charge or payout with no internal intent | Escalate and investigate an orphaned provider operation. |
| Amount mismatch | Internal amount differs from provider amount | Hold automated correction; resolve fees, FX or tampering. |
| Currency mismatch | Numeric amount matches but currency differs | Treat as material; never auto-coerce currency. |
| Duplicate provider event | Same event ID is delivered repeatedly | Deduplicate by provider/account/event identity and preserve delivery attempts. |
| Out-of-order event | Delayed pending event arrives after success/reversal | Enforce provider-specific transitions; do not regress a final state. |
| Delayed / ambiguous | Request times out after provider may have accepted it | Resolve through provider query or statement before creating a new intent. |
| Payout accepted but not settled | Provider accepted transfer request but beneficiary not credited | Keep pending under provider semantics; monitor final status/expiry. |
| Refund pending / failed | Refund request accepted, later rejected | Preserve original transaction and refund operation separately. |
| Reversal after success | Provider reverses an earlier completion | Create linked corrective event and accounting reversal; do not erase original success. |
| Unexplained fee | Settlement net differs by an unmapped fee | Identify contractual fee rule and record it before sign-off. |

## 6. Refunds, reversals and chargebacks are distinct

- **Refund:** merchant/platform-initiated return of some or all of a previously collected payment, processed through the original rail where supported.
- **Reversal:** provider- or network-defined undo/correction of an earlier operation, with rail-specific timing and semantics.
- **Chargeback / dispute debit:** card-network or provider process that removes funds or creates a liability following payer dispute.
- **Payout return:** payout/withdrawal rejected or returned by the receiving rail after initiation.
- **Wallet adjustment:** internal accounting correction. It is not proof that an external refund or reversal occurred.

A corrective operation must link to the original operation and provider reference. It should be independently authorized, idempotent and recorded as a new operation. The original provider response and original journal must remain available.

## 7. Current refund behavior and required improvement

Current merchant refund methods select successful transaction rows, check the merchant wallet balance, directly credit the user wallet, debit the merchant wallet and change the original transaction rows to `STATUSREFUND`.

The reviewed flow has no separate refund operation identifier, provider refund reference or immutable compensation record. It does not wrap all wallet/status changes in one atomic transaction or use wallet row locks. The successful-status query can block a normal sequential repeat after the original row becomes refunded, but it does not prove concurrency-safe single execution.

Before relying on this flow:
1. Add characterization tests for make-payment and merchant QR refunds.
2. Create a durable refund operation linked to the original transaction.
3. Require an idempotency key and explicit refund amount/currency.
4. Authorize the initiator and any required approver.
5. Use row locks and one atomic local posting boundary.
6. Where external funds are involved, call and verify the provider refund API/event.
7. Reconcile final refund status with provider statements.
8. Create a compensating accounting journal rather than overwriting or deleting original financial history.

## 8. Daily control procedure — target runbook

The following is a proposed operating procedure, not an existing automated capability.

1. **Freeze the window:** define provider account, currency, operation type, timezone and value-date range.
2. **Collect sources:** retrieve provider transaction details and settlement/payout statements, plus the platform's internal export.
3. **Verify integrity:** record source identity, retrieval time and file digest. Keep secrets and full payment credentials out of working copies.
4. **Normalize:** map provider-specific statuses, reference fields, amount precision and currency codes using a versioned adapter mapping.
5. **Match:** match by stable provider ID first, then approved compound reference rules. Compare amount, currency, account and operation type.
6. **Classify:** route unmatched, duplicate, delayed, out-of-order, fee and mismatch cases to an exception queue.
7. **Resolve:** use authorized provider queries and business-owner review; never change a balance merely to make a report balance.
8. **Post corrections:** use separate authorized adjustment/refund/reversal operations with linked journal records.
9. **Review totals:** compare opening/closing balances, gross collections, refunds, payouts, provider fees, net settlement and unresolved suspense.
10. **Sign off:** record operator, reviewer, run ID, totals, exceptions, approvals and next action owner.

For high-value or exceptional adjustment batches, separate initiator and reviewer roles where staffing permits.

## 9. Proposed persistence additions

These are design suggestions, not existing tables.

| Proposed record | Responsibility |
|---|---|
| `payment_intents` | Stable internal instruction, actor, amount/currency, expiry and idempotency identity. |
| `provider_operations` | Provider-side operation identity and lifecycle linked to an intent. |
| `provider_events` | Authenticated, deduplicated provider event inbox. |
| `settlement_batches` | Provider/bank statement batch metadata and source digest. |
| `settlement_lines` | Individual statement rows mapped to provider and internal operations. |
| `reconciliation_runs` | Time-bounded processing execution and aggregate totals. |
| `reconciliation_items` | Match result or classified exception requiring action. |
| `correction_operations` | Authorized refund, reversal, payout return or adjustment linked to original operation and journal. |

Schema decisions should follow accepted ADRs and must not create a competing source of truth beside the future ledger.

## 10. Release gates

Do not enable automated reconciliation or corrective postings until provider identifiers/status mapping are documented and tested; callback authenticity and replay handling are proven; statements import reproducibly; duplicate/partial/delayed/out-of-order events are covered; totals and exceptions are independently reviewable; corrections are idempotent and journal-linked; operator permissions and dual-control rules are tested; and runbooks, alerts, backups and rollback procedures are reviewed.

## 11. Source references

- [Flutterwave withdrawal webhook](../../app/Http/Controllers/GlobalController.php)
- [Webhook route registry](../../routes/global.php)
- [Add-money and provider callbacks](../../app/Http/Controllers/User/AddMoneyController.php)
- [Money-out flow](../../app/Http/Controllers/User/MoneyOutController.php)
- [Merchant refund flow](../../app/Http/Controllers/Merchant/ReceiveMoneyController.php)
- [Payment gateway callback dispatcher](../../app/Http/Helpers/PaymentGateway.php)
- [Transactions migration](../../database/migrations/2023_05_14_093411_create_transactions_table.php)
- [Callback-reference migration](../../database/migrations/2023_09_13_155834_add_transaction_column.php)
- [Risk Register](../engineering/RISK_REGISTER.md)
- [Financial Controls](FINANCIAL_CONTROLS.md)
- [Ledger Gap Analysis](LEDGER_GAP_ANALYSIS.md)

## 12. Review triggers

Review this document when a provider changes its statement/event contract, callback route or payout semantics; when refunds/reversals are implemented; or when a reconciliation import, matching rule, suspense workflow or correction operation changes.
