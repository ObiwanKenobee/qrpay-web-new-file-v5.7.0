# Financial Controls — QRPay and Sanctum Scan

**Document ID:** AS-FIN-001
**Status:** Control baseline; not a production-readiness certification
**Version:** 0.1.0
**Last reviewed:** 2026-12-27
**Maintainer:** Atlas Sanctum
**Repository:** qrpay-web-new-file-v5.7.0

## 1. Purpose and scope

This document establishes the financial-control baseline for the inherited QRPay application and the Sanctum Scan protocol module. It records the current boundary, describes the integrity controls required for any handling of live funds, identifies documented risks, and defines evidence required before future integrations are approved.

It is not a claim that the current application satisfies every control. It is not an audit, regulatory opinion, payment-service authorization or certification. Existing behavior must be checked against code and the current Risk Register before deployment.

**Controlling rule:** a local database status, administrator action, participant declaration, QR scan, evidence hash or protocol event is not, on its own, proof that money moved or that an external payment rail settled.

## 2. Systems and financial authority

The repository contains two distinct domains.

| Domain | Current responsibility | Financial authority |
|---|---|---|
| Legacy QRPay application | Existing wallets, transaction flows, payment links, merchant QR checkout and provider adapters | The application records its own wallet/transaction operations; provider-side confirmation remains authoritative for the provider's external operation. |
| Payment provider / bank / mobile-money rail | Processes an external payment or transfer under its own contract and rules | The provider's authenticated transaction and settlement records are authoritative for its rail. |
| Sanctum Scan exchange module | Records offers, agreement snapshots, participant declarations, payment evidence, disputes and review outcomes | No authority to debit, credit, transfer or custody funds in the current documented boundary. |
| Sanctum Scan internal settlement workflow | Records controlled internal workflow transitions and administrator decisions | A workflow record only; it is not a ledger posting or external settlement receipt. |

The repository's architecture and feature documentation state that M002–M020 Sanctum Scan services are separated from legacy wallet and transaction tables. Preserve this separation unless a separately reviewed decision explicitly changes it.

### 2.1 Keep state machines separate

Do not use one status field to represent several different facts.

| State domain | What it answers | Example meaning |
|---|---|---|
| Economic exchange | What stage has the buyer/merchant agreement reached? | Offered, accepted, dispatched, receipt declared, cancelled or disputed |
| Sanctum Scan internal settlement workflow | What review step has the submitted payment evidence reached? | Awaiting evidence, evidence submitted, platform review, rejected, internal settled assertion |
| Provider transaction | What does the external rail report? | Initiated, pending, authorized, captured, completed, failed, reversed or refunded, subject to provider semantics |
| Wallet / accounting ledger | What financial posting has been committed to the application books? | Debit, credit, fee, reversal or adjustment, linked to a balanced journal |

The provider state vocabulary must be mapped from each provider's documented contract. Do not assume that two providers use the same meaning for a status such as completed or settled.

## 3. Current implementation evidence and limitations

| Area | Repository-backed observation | Control interpretation |
|---|---|---|
| Legacy wallets and transfers | The Feature Map lists wallet balances, add-money, withdrawals, send/receive, agent money-in/out and other financial workflows. The Architecture document describes thin wallet models and legacy logic distributed across controllers, traits and helpers. | Treat as inherited functionality requiring path-by-path review. Do not infer a consistent ledger invariant from the presence of wallet models. |
| Legacy payment adapters | Provider-specific logic exists under the payment gateway traits and application configuration. | A configured adapter is not proof of a successful production integration, signature verification, idempotent callbacks or reconciliation. |
| QR checkout | The legacy merchant QR gateway has an authenticated merchant API and hosted payer checkout flow. | Follow the open risk findings for order validation, charge ordering, locking and idempotency before live use. |
| Sanctum Scan exchange | Exchange offers and participant actions are recorded in the Sanctum Scan domain. | An exchange is not a payment instruction and does not reserve or move funds. |
| Sanctum Scan payment evidence | Payment references are submitted as evidence and versioning is defined by ADR 0018. | Evidence remains a claim for review. It must not be treated as a provider confirmation. |
| Internal settlement workflow | ADR 0017 defines the M016 workflow and expressly excludes money movement. | The internal state named settled must not be represented as an external transfer or ledger settlement. |
| Evidence-bound decisions | ADR 0019 defines binding review decisions to an evidence record, version and fingerprint. Check its implementation status in the Feature Map and roadmap before relying on it. | A fingerprint supports integrity checking; it does not prove the payment happened. |
| Provider reconciliation | The roadmap identifies provider statement ingestion and automatic matching as future work. | Do not claim automated reconciliation until a provider-backed implementation and tests exist. |

The status of each capability is governed by the [Feature Map](../../FEATURE_MAP.md), [Engineering Roadmap Status](../engineering/ROADMAP-STATUS.md), accepted ADRs and executed tests. This document does not upgrade a Planned, In progress or Implemented capability to Verified.

## 4. Mandatory financial invariants

The controls below are normative requirements for any future financial path. They are not assertions that every legacy path currently implements them.

### 4.1 Authorization and ownership

- Every state-changing financial request must authenticate the acting principal using the correct user, merchant, agent or operator guard.
- Authorization must be checked against the specific account, wallet, transaction, merchant and operation being accessed.
- Never accept a user, merchant, agent, wallet or account owner identifier from an untrusted request as proof of authority.
- Administrative actions must use explicit role and permission checks with default-deny behavior for unknown or unclassified routes.
- High-impact actions should require appropriate step-up authentication and auditable operator identity.
- Separate the ability to initiate a payment, approve an exception, reconcile a provider statement and issue a refund where operational scale permits.

### 4.2 Monetary values and currency

- Never use binary floating-point arithmetic for balances, payment amounts, fees or exchange-rate calculations.
- Define a canonical amount representation and currency precision policy for every supported currency and provider.
- Prefer integer minor units where the currency and operation support a fixed exponent; otherwise use validated fixed-precision decimal values. The selected representation must be consistent at API, database, provider and reporting boundaries.
- Store the currency code with every monetary amount. Do not infer currency from locale, user profile or a display symbol.
- Define rounding mode, fee order, conversion rate source, quote timestamp, spread and expiry before enabling foreign-exchange operations.
- Reject amount or currency mismatches between the approved payment intent and provider response. Never silently round a mismatched settlement into agreement.

### 4.3 Atomicity and concurrency

- Each financial business action must commit all related postings or none of them.
- Debit, credit, fee and transaction status changes must share a single database transaction where they form one atomic operation.
- Lock the authoritative rows before validating and changing balances or payment-order state. Lock order must be deterministic across competing operations.
- Enforce database uniqueness for provider event identifiers, idempotency keys and other invariants that must survive concurrent requests.
- Do not rely on an application-level read-then-write sequence without a database lock or equivalent concurrency-safe mechanism.
- Use MySQL-backed tests for row locking and concurrent requests. SQLite tests alone do not demonstrate production locking behavior.

### 4.4 Idempotency and replay protection

- Assign a stable idempotency key to each externally initiated payment operation.
- Persist the key with the operation scope, request fingerprint and resulting transaction identifier.
- Repeating the same request with the same key and same payload must return the original outcome rather than create another debit, credit or provider charge.
- Reusing a key with a different payload must be rejected and audited.
- Deduplicate provider callbacks using the provider's stable event or transaction identifier, with a database uniqueness constraint.
- Handle delayed, duplicated and out-of-order callbacks without regressing a terminal state or posting funds twice.
- Treat retries after timeouts as potentially ambiguous until the provider or an internal idempotency record resolves the outcome.

### 4.5 Provider callback and webhook authenticity

Before a provider callback is allowed to mutate a payment or wallet record:

1. Verify the signature or authentication mechanism documented by that provider, using the correct secret and canonical payload.
2. Validate the event type, merchant/account identity, amount, currency, transaction reference and expected order state.
3. Enforce timestamp tolerance, nonce or event-ID replay prevention where the provider supports it.
4. Reject unknown, malformed, stale, duplicated or mismatched events without changing financial state.
5. Record a redacted audit entry and correlation identifier for accepted and rejected callbacks.
6. Return the provider-required response only after the event has been safely recorded or queued for controlled processing.

Do not assume that an incoming request is authentic because it reaches a callback URL or contains a plausible transaction reference. Secrets must be stored outside source control, scoped to the environment and rotated through a documented process.

### 4.6 Provider confirmation and reconciliation

- Distinguish payment initiation, authorization, capture, transfer completion and provider settlement according to the relevant rail.
- Preserve provider references and the raw-event fingerprint needed for investigation; do not retain unnecessary sensitive payload fields.
- Reconcile internal transactions against provider reports or authenticated status queries using stable references, amount, currency, account and time window.
- Route missing, duplicated, delayed, partially completed and mismatched records to an exception queue with a named operational owner.
- A participant declaration or administrator's internal review must not be substituted for external provider confirmation.
- A reconciliation run must be repeatable and auditable, with counts and values for matched, unmatched, duplicate and exception records.
- Record the source, timestamp, operator or process identity, ruleset version and result of every reconciliation decision.

### 4.7 Ledger and balance integrity

Before extending or representing the legacy wallet system as a ledger, document the source of truth and prove the invariants with database-backed tests.

The target accounting model should provide:

- immutable journal entries grouped into a uniquely identified financial transaction;
- balanced debit and credit postings for each journal transaction and currency;
- explicit accounts for user/merchant funds, provider clearing, fees, suspense and other required positions;
- a deterministic, auditable balance projection derived from posted entries;
- prevention of negative balances unless an explicit, authorized credit policy allows them;
- no direct balance mutation that bypasses the journal;
- corrections through compensating entries, not destructive edits or deletion of posted history; and
- reconciliation between the journal, wallet projections and external provider statements.

This is a target control model, not a statement that a complete double-entry ledger is already implemented in this repository.

### 4.8 Refunds, reversals, chargebacks and disputes

- Model refunds, reversals, chargebacks and adjustments as distinct operations with their own provider references, authorization and status.
- Do not convert a failed refund or chargeback into a generic transaction status update.
- Link every compensating operation to the original transaction and preserve both records.
- Define whether the operation is provider initiated, administrator initiated or system initiated.
- Require dual control or explicit approval for high-value or exceptional adjustments.
- Ensure the user, merchant and operator views distinguish pending, completed, rejected and disputed operations.

The current Sanctum Scan internal settlement workflow must not be used as a substitute for a provider refund or reversal workflow.

### 4.9 Audit, privacy and retention

- Record who or what initiated each financial action, what object was affected, the prior and resulting state, time, reason, correlation ID and external reference where applicable.
- Financial audit history must be append-only or corrected through a traceable compensating record.
- Restrict access to payment evidence, provider payloads, identity material and account details by role and purpose.
- Redact credentials, full card data, security codes, access tokens and unnecessary personal information from logs, exports and support tickets.
- Define retention, legal hold, deletion and access-request handling before collecting production participant data.
- Keep test fixtures synthetic and never copy production secrets or unredacted transaction records into issues or pull requests.

## 5. Sanctum Scan-specific controls

The current protocol module records economic exchange facts and evidence. Its controls are therefore primarily about correct attribution, evidence integrity, privacy and state transitions.

- Keep participant assertions, submitted evidence, platform review, independent attestation and provider confirmation as separate record types or clearly distinguished fields.
- Payment evidence must remain attributable to the submitting participant and the exchange it references.
- Preserve version history; do not overwrite rejected evidence or erase the record of a review.
- Bind a review decision to the exact evidence version reviewed when that feature is implemented and verified.
- Apply participant-scoped authorization to private evidence and provenance exports.
- Do not expose private evidence, personal identifiers or internal settlement decisions through the public scan projection.
- A digest or offline verifier may detect alteration of an exported payload. It cannot establish that the original evidence was truthful or that funds were transferred.
- Keep public scan resolution informational and rate-limited; never let a public QR resolution mutate financial state.
- Any provider integration must be an explicit adapter with its own authorization, idempotency, signature, reconciliation and exception-handling contracts.

## 6. Known risks requiring remediation or re-verification

The engineering Risk Register documents the following legacy concerns. Confirm their current status against merged code and tests before deployment; a risk entry may be a historical observation.

| Risk reference | Documented concern | Required action before relying on the affected path |
|---|---|---|
| R-03 | Webhook authentication gaps affecting financial state | Verify every callback's signature/authentication and event replay protections; add provider-specific regression tests. |
| R-04 | Public operational cache/config/route clearing endpoints | Confirm the endpoints are removed from the deployed route set and protected by route-registry tests. |
| R-05 | Push authorization derived from caller-supplied identity | Confirm authenticated-principal binding is merged and tested. |
| R-06 | Fail-open or incomplete administrator permission mapping | Establish default-deny permission coverage and route enumeration tests. |
| R-08 | Legacy wallet read-modify-write paths without consistent row locking and nested transaction boundaries | Add MySQL concurrency tests; consolidate each operation into a single atomic transaction with deterministic locks and idempotency. |
| R-09 | QR gateway card charge order relative to order validation and status checks | Validate and lock the order before charging; enforce idempotency and add replay/duplicate-charge regression tests. |
| R-10 | Test coverage and infrastructure limitations | Require executed MySQL migration, authorization, callback and concurrency checks. |
| R-20 | Limited structured observability and audit export | Add correlation IDs, redacted structured logs, operational metrics and controlled audit export. |

A proposed fix or an open pull request is not a resolved risk. Merge status, executed CI results and deployed configuration must be checked independently.

## 7. Minimum release gates for any live-money path

No new Sanctum Scan feature may initiate, move, custody or settle funds until all applicable gates below are satisfied and recorded.

### Gate A — Authority and legal scope

- The operating entity, provider relationship, jurisdiction, product classification and required authorizations have been reviewed by qualified advisers.
- Provider contracts and production credentials are approved for the intended flow.
- Roles, customer disclosures, complaints, refunds and incident responsibilities are assigned.

### Gate B — Financial design

- The source of truth for balances and transaction status is documented.
- The ledger, settlement and reconciliation model is approved.
- Amount precision, currency, fees, FX, limits and exceptions are defined.
- Idempotency, callback authentication, replay handling, locking and rollback behavior are specified.
- The integration has an accepted ADR and updated product boundary document.

### Gate C — Engineering verification

- Unit and feature tests cover valid, invalid, duplicate, replayed, delayed and out-of-order operations.
- Authorization tests cover each actor and cross-account access.
- Database constraints and migrations are tested on the production database engine.
- MySQL concurrency tests demonstrate single-winner behavior for competing operations.
- Provider sandbox contract tests validate signatures, response mapping and failure cases.
- Security review and dependency checks have been completed.
- The CI workflows have executed successfully on the exact commit proposed for release. A workflow that fails before runner allocation is not a pass or a test failure; it is missing verification evidence.

### Gate D — Operational readiness

- Secrets, signing keys and environment configuration are managed securely.
- Backup, restore, key rotation, incident response and rollback procedures are tested.
- Monitoring and alerting cover provider failures, callback backlog, reconciliation gaps, balance mismatches and unusual transaction activity.
- Operators have a runbook and access is restricted to named roles.
- A controlled pilot has explicit transaction limits, kill switches, support coverage and approval to proceed.

### Gate E — Reconciliation and launch evidence

- Provider and internal records reconcile for the agreed pilot window.
- Unmatched and exception records are investigated and signed off.
- Daily totals, outstanding liabilities and suspense balances are reviewed by an accountable operator.
- The release record identifies the commit, configuration, provider environment, test evidence, approvals and rollback point.

## 8. Required evidence and repository checks

For each financial feature, the pull request should link:

- the relevant code, route, migration and model;
- the accepted ADR and updated feature/roadmap entry;
- named tests covering authorization, state transitions, idempotency and negative cases;
- database-engine and concurrency test results where relevant;
- provider sandbox evidence where applicable; and
- operational and reconciliation procedures.

Repository checks include the deterministic engineering gate exposed by the Composer script, the protocol schema validation script, and the MySQL workflow for migration and concurrency behavior. Run the exact scripts required by the current workflow and preserve their output or CI run links. Do not infer that a test passed because a workflow file exists.

## 9. Open design decisions

The following questions require explicit decisions before Sanctum Scan is connected to live-money operations:

1. What is the canonical accounting ledger and balance projection for QRPay?
2. Which entity is legally and operationally responsible for each payment flow?
3. Which provider event establishes authorization, capture, transfer completion and settlement for each rail?
4. What common payment-intent and provider-event contract links a Sanctum Scan exchange to a rail without coupling protocol objects to one provider?
5. How are fees, FX, limits, reversals, refunds, chargebacks and disputes represented?
6. What reconciliation schedule, exception process and operational ownership apply?
7. Which financial data may be shown to participants, merchants, administrators, verifiers and the public?
8. Which pilot controls and limits apply before broader availability?

Each decision that changes a security, money, identity or persistence invariant must be recorded in an ADR and enforced by tests.

## 10. Source references

- [Product Boundaries](../product/PRODUCT_BOUNDARIES.md)
- [Architecture Baseline](../../ARCHITECTURE.md)
- [Feature Map](../../FEATURE_MAP.md)
- [Engineering Risk Register](../engineering/RISK_REGISTER.md)
- [Engineering Roadmap Status](../engineering/ROADMAP-STATUS.md)
- [Testing Strategy](../../TESTING_STRATEGY.md)
- [Security Policy](../../SECURITY.md)
- [ADR 0016 — Deterministic Verification Gates](../decisions/0016-deterministic-verification-gates.md)
- [ADR 0017 — Settlement Slice and Evidence-Based Milestones](../decisions/0017-settlement-slice-and-evidence-based-milestones.md)
- [ADR 0018 — Payment Evidence Versioning](../decisions/0018-payment-evidence-versioning.md)
- [ADR 0019 — Evidence-Version-Bound Settlement Decisions](../decisions/0019-evidence-version-bound-settlement-decisions.md)

---

**Release caution:** this document sets expectations for future control work. It does not authorize live-money use, approve a provider integration, or certify the inherited QRPay application.
