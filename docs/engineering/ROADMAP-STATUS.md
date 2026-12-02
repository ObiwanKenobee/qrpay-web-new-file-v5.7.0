# Roadmap Status — QRPay / Sanctum Scan

## 2026-12-02 — M042 protocol identifier registry foundation

**M042 — Protocol Identifier Registry Foundation** is implemented on [PR #80](../../pull/80), stacked after [M041 / PR #79](../../pull/79), and awaiting review.

- Added the global `sanctum_scan_protocol_identifiers` registry migration with globally unique protocol IDs and unique stable-subject mappings.
- Added strict type-qualified lowercase UUIDv4 URN validation for all nine proposed object types.
- Added twelve allowlisted Laravel subject codes across participant, scan-reference, resource, exchange, event, evidence, dispute, attestation and verifier-institution models.
- Added transaction-bound, idempotent allocation, fail-closed resolution, bounded collision retry and one-way retirement.
- Added a default-off feature gate. No automatic creation hooks, backfill, serialization, endpoint exposure or schema tightening is included.

ADR 0024 remains **Proposed**. The focused test suite has been authored but not executed; the migration has not been run. GitHub Actions remains unavailable, and no automated verification pass is claimed. Protocol version remains draft `0.1.0`.

See [M042 engineering record](M042-protocol-identifier-registry-foundation.md).

---

## 2026-12-02 — M041 stable protocol identifier readiness

**M041 — Stable Protocol Identifier Implementation Readiness** is under review on the M041 feature branch, stacked after M040 / PR #78.

- Inventory maps all nine ADR 0024 object-type segments to current schemas and Laravel backing models/tables.
- Audit identifies multi-table participant and evidence objects, three missing object schemas, unresolved `review_refs`, and the `economic_resource` → `resource` subject alias.
- A central protocol identifier registry is recommended for global uniqueness across backing tables; this remains a design recommendation, not an approved storage decision.
- The scan token and its SHA-256 hash are explicitly separate from the scan-reference protocol ID.
- A standard-library audit command checks ADR/inventory agreement, model and migration paths, and the current schema/example readiness state.

ADR 0024 remains **Proposed**. No ID is issued, no database migration is added, and the broad schema identifier pattern remains unchanged. The audit script has not been executed against a local checkout; no automated pass is claimed.

---

## 2026-12-02 — M040 reference event mapping

**M040 — Laravel Exchange Lifecycle Event Mapping** is under review on the M040 feature branch.

- Eight Laravel lifecycle event names map to seven canonical protocol event types.
- Merchant and buyer declarations map to `participant_declared`; system records remain `system_recorded`.
- Internal actor guards map to protocol actor roles without exposing raw guard names.
- Occurrence time remains distinct from platform record time.
- Proposed ADR 0027 records the mapping and identifier boundary.
- A standard-library Python validator checks the mapping against protocol schemas and scans PHP source for lifecycle recorder drift.

The mapping is not a serializer. It creates no stable protocol IDs and changes no API responses. ADR 0024 remains the prerequisite for durable ID resolution. The mapping validator and AJV suite have not been executed in this work session; no verification pass is claimed.

---

## 2026-12-02 — M039 protocol iteration

**M039 — Exchange Lifecycle Conformance** is under review in [PR #77](../../pull/77), stacked on [PR #70](../../pull/70) so ADR 0026 follows the proposed ADR 0025 in sequence.

- Draft exchange-offer schemas now express state/timestamp consistency for `offered`, `accepted`, `declined`, `dispatched`, `received`, `cancelled`, and `expired`.
- Six additional positive snapshots and twelve additional negative fixtures are included in the AJV conformance script.
- ADR 0026 is **Proposed**, not accepted.
- Protocol/schema version remains draft `0.1.0`; no `0.2.0` release or tag is declared.
- GitHub Actions is disabled or failing before workflow execution. AJV and application tests have not been run successfully for M039. Source inspection is not a conformance pass.

M039 has no Laravel runtime, database, API response, payment or settlement changes. The next release candidate remains gated on ADR review, successful local schema validation, and a working independent CI run when available.

---

**Date:** 2026-11-17
**Branch:** `main` with M020 in progress on PR #25, M021 in progress on `sanctum-scan/m021-canonical-provenance-adrs`, and M022 in progress on `sanctum-scan/m022-genuine-settlement-concurrency`
**Method:** roadmap phases from [`README.md`](../README.md#13-development-roadmap) mapped to repository evidence per ADR 0017. A capability is only **Verified** when an executed test or command proves it; roadmap checkboxes are not evidence.

**Current executed baseline:** `composer check` → 96 tests, 1,049 assertions, 1 skipped (MySQL-only concurrency test), green on SQLite; G1, G2, G7, G8 green. Pint passes on all 32 changed PHP files. The MySQL job's full step sequence is green locally on MySQL 9.4 (migrations, route:list 1,347 routes, backfill down/up, concurrency test); only the GitHub runner run is pending.

Status vocabulary (ADR 0017): **Planned** · **In progress** · **Implemented** · **Verified** · **Retired**.

**Hard boundary:** M002–M020 Sanctum Scan services do not move funds and do not read or write legacy wallet/transaction tables. M020 only binds immutable review events to evidence versions. No roadmap item below changes that financial boundary.

---

## Phase I — Protocol Foundations

| Roadmap item | Status | Evidence / gap |
|---|---|---|
| Sanctum Scan architecture | Verified | [`ARCHITECTURE.md`](../ARCHITECTURE.md) §9 |
| Economic object model | Verified | M002–M011 tables, constraints, and append-only event records; module tests |
| QR schema and payload specification | Verified | `ScanReferenceResolutionTest`, `MerchantScanReferenceLifecycleTest` |
| Identity references | Implemented | M015 checks and optional gate; ADR 0012 now records the implemented 403 contract |
| Transaction intents | Verified | offer/accept/decline lifecycle in `EconomicExchangeLifecycleTest` |
| API contracts | Verified | HTTP tests for buyer/merchant/admin Sanctum routes |
| Verification and signature requirements | In progress | M008–M014 provide independent verification, participant-scoped provenance export, offline SHA-256 manifest verification and verifier-consistency checks (ADRs 0020–0022); cryptographic signing and trusted timestamps remain absent. M012 snapshot consistency under concurrent writes remains a separate M026 follow-up. |
| Repository conventions | Implemented | [`ENGINEERING_STANDARDS.md`](../ENGINEERING_STANDARDS.md); ADR 0016 gates wired in M017; CI execution and PHPStan ratchet pending |
| Initial technical documentation | Implemented | README plus architecture/feature/testing/ADR set; known drift tracked in R-13 |

## Phase II — Working Reference Platform

| Roadmap item | Status | Evidence / gap |
|---|---|---|
| User onboarding | Implemented (legacy) | Existing registration/KYC/PIN/2FA flow; not re-audited in this slice and partially untested (R-10) |
| Merchant onboarding | Implemented (legacy) | Existing merchant panel and API; not re-audited |
| Identity references | Implemented | M015 manual review + optional acceptance gate |
| QR generation | Verified | Merchant issuance/rotation/revocation tests |
| QR scanning | Verified | Public resolution tests and scan page |
| Transaction intent resolution | Verified | Resource registry + exchange offer resolution |
| Order and invoice records | In progress | Exchange agreement snapshots exist; no invoice document or numbering |
| Payment integration framework | Implemented (legacy) | Legacy gateways/wallets are outside the Sanctum boundary and carry open P1 risks (R-08/R-09) |
| Transaction history | Verified | Append-only per-exchange event timeline |
| Digital receipts | In progress | Receipt confirmation records a buyer declaration, not a receipt document |
| Audit records | Verified | Append-only exchange/dispute/verifier/settlement events |
| Administrative interface | In progress | JSON admin APIs for settlement, evidence, and identity; production middleware stack verified by `AdminOperatorMiddlewareTest`; no verified admin UI flow |

## Phase III — Real-World Exchange Pilot

| Roadmap item | Status | Evidence / gap |
|---|---|---|
| Select initial economic participants | Planned | No code |
| Map an agricultural or merchant value chain | Planned | No code |
| Test onboarding | Planned | Depends on CI/MySQL gates (R-02, R-10) |
| Complete a verified exchange | In progress | Offer → acceptance → dispatch → receipt → unverified evidence → admin verify/settle is implemented and tested, including rejection-and-resubmission via versioned evidence; no funds or provider confirmation move |
| Integrate an authorized payment provider | Planned | Deliberately outside M016; later milestone must not simulate provider settlement with a status write |
| Test reconciliation | In progress | Manual admin verification with typed conflicts and versioned evidence history; no provider statement ingestion |
| Evaluate dispute handling | Implemented | Bilateral disputes, private evidence review, independent attestations, appeals, reassessments |
| Measure participant benefits | Planned | No instrumentation |
| Document findings | Planned | — |

## Phase IV — Cooperative and Economic Infrastructure

Planned. No cooperative, group-finance, shared-asset, procurement, offline-sync, merchant-intelligence, or economic-graph code exists in the Sanctum module. The resource registry and append-only events are reusable foundations, not implementations of this phase.

## Phase V — Regenerative Value Exchange

Planned. No impact metadata, project registry, outcome verification, or productive-asset representation exists.

## Phase VI — Global Economic Interoperability

Planned. No cross-border, multicurrency settlement, or international identity interoperability beyond a single `currency` field on offers.

---

## Recommended next milestones

1. ~~**M017 — Activate deterministic gates (Phase 0 completion).**~~ Implemented 2026-11-16: [M017 record](M017-verification-gates.md). Remaining follow-ups: first GitHub run, branch protection, PHPStan ratchet (deferred), npm lockfile (not claimed).
2. ~~**M018 — Operator-surface hardening.**~~ Implemented 2026-11-16: [M018 record](M018-operator-surface-hardening.md). Production-middleware tests, controller removal (R-12/R-17), and ADR 0012 reconciliation are complete.
3. ~~**M019 — Settlement evidence versioning.**~~ Implemented 2026-11-16: [M019 record](M019-evidence-versioning.md), [ADR 0018](../decisions/0018-payment-evidence-versioning.md). Rejection is now a resting state reopened only by a buyer's new evidence version.

**M020 — Evidence-version-bound settlement decisions** is in progress:
[implementation record](M020-evidence-decision-binding.md), [ADR 0019](../decisions/0019-evidence-version-bound-settlement-decisions.md).
The event now records the exact evidence row, version and deterministic
fingerprint for verification, rejection and settlement decisions.

**M021 — Canonical provenance ADR reconciliation** is in progress on
`sanctum-scan/m021-canonical-provenance-adrs`: [engineering record](M021-canonical-provenance-adrs.md).
Canonical ADRs 0020–0022 now describe M012–M014, while the old paths remain as
compatibility pointers. ADRs 0012/0013 remain unchanged and 0014 remains
unassigned.

**M022 — Genuine settlement concurrency testing** is in progress on
`sanctum-scan/m022-genuine-settlement-concurrency`:
[M022 engineering record](M022-genuine-settlement-concurrency.md). Two separate
PHP workers now contend for the same MySQL exchange-row lock while requesting
opposite administrator decisions. The test requires one committed winner, one
`stale_expected_status` loser and one matching immutable event. The G4 workflow
now explicitly runs the Sanctum Scan feature suite before its dedicated
concurrency test. CI execution remains pending.

**Next engineering priority: M023 — Fail-safe rollback guard for payment
evidence versioning.** It must refuse a rollback that would collapse or destroy
an exchange's version history. M024 addresses the admin reconciliation
interface; M025 defines the pilot's participant/value-chain scope and outcome
measures. M026 tracks a consistent-database-snapshot guarantee for M012
exports, which currently compose provenance context and evidence from separate
reads.

The M017 operational gate remains open: GitHub Actions must execute the gates
successfully and branch protection must require them (R-02). Local success is
not a substitute for CI. Do not mark any Phase III item Verified until the
required GitHub checks and pilot evidence exist. Provider integration and
wallet movement remain out of scope until a separate decision defines the
financial reconciliation and no-double-counting boundary.
