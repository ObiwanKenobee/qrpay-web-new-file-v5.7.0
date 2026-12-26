# Roadmap Status — QRPay / Sanctum Scan

## 2026-12-26 — M043 integration reconciliation

A clean integration branch, `integration/m039-m042-mainline-reconciliation`, has been created from the current `main` head. This branch ports the reviewed M039–M042 file changes by content rather than merging the stale stacked branch history.

- M039 adds exchange-offer state/timestamp invariants and positive/negative fixtures.
- M040 adds the Laravel lifecycle event projection map and source/schema validator.
- M041 adds the object inventory and stable-identifier readiness audit.
- M042 adds the central registry, allocator/resolver, immutable mapping model and focused tests. The registry migration now refuses to drop populated mappings before DDL, with tests for both populated and empty rollback cases.
- ADR 0024 remains Proposed. Identifier issuance remains default-off.
- No backfill, model hooks, serializer, public endpoint or QR resolver integration is introduced.
- The historic M042 branch was 62 commits ahead and 43 behind `main`; it is not merged wholesale.
- Local test execution and GitHub Actions runner dispatch remain unverified. The Actions incident is tracked in #21 and #42; pre-runner failures are not application test results.

**M043 follow-up:** implement the read-only registry-integrity audit and non-mutating backfill dry-run specified in [issue #81](../../issues/81), using the engineering design below.

### M043 engineering schema — design baseline recorded 2026-12-26

- Added [M043 engineering design](M043-registry-integrity-audit-and-backfill-dry-run.md), defining the allowlisted 12-subject audit, SQLite/MySQL read-only execution, integrity finding taxonomy, dry-run classification, privacy boundaries and verification plan.
- Added the versioned [aggregate-only report JSON Schema](../protocol/identifiers/registry-audit-report.schema.json) and a synthetic [example report](../protocol/identifiers/examples/registry-audit-report.example.json).
- This is a design and report-contract deliverable only. The Artisan command and database auditor have not been implemented or run. ADR 0024 and schema review remain open, PR #82 remains draft, and CI execution remains a prerequisite. No identifiers are generated and the feature flag remains false.



---

## 2026-12-02 verification and consolidation update

The following items supersede the older statement above that the first GitHub runner execution is merely pending.

- PRs [#68](../../pull/68) through [#74](../../pull/74) remain open and target `main`; no merge or test pass is implied by their existence.
- PR #74's two ADR 0016 workflow runs, [46891899299](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/actions/runs/46891899299) and [46891961992](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/actions/runs/46891961992), each ended before runner allocation. Their G1/G2/G3/G7/G8, G4/G5 and protocol-schema jobs report `runner_id: 0`, an empty runner name and an empty `steps` array.
- CodeQL run [46891961677](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/actions/runs/46891961677) has the same pre-allocation signature for both language jobs.
- The M038 documentation PR also reproduced the incident in [run 46893862571](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/actions/runs/46893862571): all three workflow jobs ended with `runner_id: 0`, empty runner names and no executed steps.
- The event logs therefore do not establish an application test failure or a passing verification gate. The owner-level Actions dispatch incident remains open in [issue #21](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/issues/21).
- The local gate entry point remains `composer check`. It runs G1, G2, G7, G3 and G8; G4/G5 require the MySQL workflow environment; protocol schemas are checked with `bash tools/validate-protocol-schemas.sh`.

- The repository is public and personally owned. GitHub documents standard hosted runner use as free for public repositories; an exhausted private-repository minute quota is therefore not the leading explanation.
- GitHub Status reported Actions operational and no incident on 2026-12-02. This does not rule out an account-scoped problem.
- GitHub documents a separate account/repository disabled state for Actions that cannot be restored by changing normal repository settings; GitHub Support must review that state.
- Run #75 re-run attempts were accepted by the API but the queried original runs remained at `startup_failure` attempt 1; logs remain unavailable (`BlobNotFound`).
- The latest M038 commit itself generated three additional immediate `startup_failure` runs with an empty job collection: [46905959940](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/actions/runs/46905959940) (ADR 0016), [46905957356](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/actions/runs/46905957356) (Laravel), and [46905954139](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/actions/runs/46905954139) (CodeQL).


**Current release rule:** keep all seven PRs unmerged until they have received review, merge conflicts have been resolved against the updated base, and required verification has actually executed. A runner dispatch failure is neither a test result nor an exception to the merge gate.

See [M038 — Verification Recovery and PR Consolidation](M038-verification-recovery-and-pr-consolidation.md) for the recovery checklist and dependency-aware review order.


---

## 2026-12-02 — M042 protocol identifier registry foundation

**M042 — Protocol Identifier Registry Foundation** is implemented on the stacked M042 branch and now being ported by content to a clean integration branch; it is not yet integrated into main or verified.

- Added the global `sanctum_scan_protocol_identifiers` registry migration with globally unique protocol IDs and unique stable-subject mappings.
- Added strict type-qualified lowercase UUIDv4 URN validation for all nine proposed object types.
- Added twelve allowlisted Laravel subject codes across participant, scan-reference, resource, exchange, event, evidence, dispute, attestation and verifier-institution models.
- Added transaction-bound, idempotent allocation, fail-closed resolution, bounded collision retry and one-way retirement.
- Added a default-off feature gate. No automatic creation hooks, backfill, serialization, endpoint exposure or schema tightening is included.

ADR 0024 remains **Proposed**. The focused test suite has been authored but not executed; the migration has not been run. GitHub Actions remains unavailable, and no automated verification pass is claimed. Protocol version remains draft `0.1.0`.

See [M042 engineering record](M042-protocol-identifier-registry-foundation.md).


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
