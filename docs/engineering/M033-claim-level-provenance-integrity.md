# M033 — Claim-Level Provenance Integrity

**Status:** Proposed — design and contract only  
**Date:** 2026-12-02  
**Decision:** [ADR 0025 — Claim-Level Provenance and Evidence Binding](../decisions/0025-claim-level-provenance-and-evidence-binding.md)  
**Depends on:** ADR 0024 acceptance and identifier-type update; M030 registry design acceptance; M031/M032 review and verification; recovery of GitHub Actions runner dispatch (issue #21)

## 1. Objective

Make every material public resource assertion traceable to its exact source, actor, record time, correction history, and any supporting or contradicting evidence or assessment.

The target is not a generic “verified” badge. It is a precise answer to five questions for each claim:

1. **What** value is being asserted?
2. **Who or what** supplied it?
3. **When** did Sanctum Scan record it?
4. **Which exact evidence or assessment** supports, contradicts, or reviews it?
5. **What changed** when the assertion was corrected, withdrawn, or disputed?

M033 is a design milestone. It adds the decision and implementation contract only. It does not add migrations, models, routes, schema changes, or runtime behaviour.

## 2. Audited implementation baseline

The following source audit was performed against `main` at `e8ddb44909dbbf868484d6f3955c4554bb848052`.

| Concern | Current implementation | Provenance gap |
|---|---|---|
| Resource facts | `sanctum_scan_resources` stores `origin_label`, `occurred_on`, `quantity`, and `unit` | Values are columns on the resource, not separately addressable claims |
| Resource event history | `sanctum_scan_provenance_events` stores event type, statement, location, event time, verification status, and recorder guard/account ID | No predicate/field binding, exact value snapshot, claim revision link, or evidence relationship |
| Resource creation | `SanctumScanResourceController::issueResource()` creates `resource_registered`; it creates `origin_declared` when origin is supplied | The current creation path does not create equivalent field-specific claims for harvest date and quantity |
| Public projection | `ScanReferenceResolver::economicResourceDocument()` returns origin, harvest date, quantity/unit and resource-level events | A general merchant-declared label covers multiple fields without an exact claim-to-event relationship |
| Public UI | `resources/views/sanctum-scan/show.blade.php` displays declared origin, harvest date and declared quantity | No separate attribution, record-time, correction, or field-level assessment for each value |
| Schema | `common.schema.json` has `claimSource`; `economic-resource.schema.json` has source on origin and quantity | Harvest date has no source envelope; no reusable claim-record schema exists |
| Offline verifier | `ProvenanceManifestVerifier` checks participant export digest and nested evidence/review/attestation consistency | It is not a verifier for public resource claims |

Relevant implementation files:

- `app/Services/SanctumScan/ScanReferenceResolver.php`
- `app/Http/Controllers/Api/Merchant/SanctumScanResourceController.php`
- `app/Models/SanctumScanResource.php`
- `app/Models/SanctumScanProvenanceEvent.php`
- `database/migrations/2026_11_13_150000_create_sanctum_scan_resources_table.php`
- `database/migrations/2026_11_13_151000_create_sanctum_scan_provenance_events_table.php`
- `resources/views/sanctum-scan/show.blade.php`
- `docs/protocol/schemas/common.schema.json`
- `docs/protocol/schemas/economic-resource.schema.json`

The schema package is a draft protocol-facing contract and is not a claim that the current Laravel API emits those structures. M032 PR #69 separately proposes to clarify the existing public quantity/unit disclosure; M033 does not depend on treating that PR as merged.

## 3. Initial claim scope

The first implementation slice is limited to the provenance-sensitive public agricultural-batch attributes already present in the reference application:

| Predicate | Current columns | Claim value |
|---|---|---|
| `resource.origin` | `origin_label` | Text value |
| `resource.harvest_date` | `occurred_on` | ISO calendar date |
| `resource.quantity` | `quantity` + `unit` | One atomic object containing decimal-string value and unit |

Quantity and unit MUST be one atomic claim. A value without a unit, or a unit without a value, cannot be promoted as a complete quantity claim. Existing partial records must be identified and handled explicitly rather than silently completed.

Publisher display name is actor/context information, not evidence that origin or quantity is true. Variety, category, description, ownership, grade, handling and certification claims are candidates for later predicate definitions; M033 does not silently expand into a universal commodity taxonomy.

## 4. Proposed claim contract

The canonical design is recorded in ADR 0025. At minimum, the future claim object carries:

| Field | Requirement |
|---|---|
| `id` | Stable claim ID; requires the `claim` object type to be accepted under ADR 0024 |
| `subject` | Stable resource identifier and object type |
| `predicate` | Controlled or namespaced claim meaning |
| `value` | Typed value; quantities and money remain decimal strings |
| `source.class` | Origin class, such as `publisher_declared` |
| `source.actor_ref` | Participant reference when attribution is known |
| `recorded_at` | Platform record time; not a trusted timestamp |
| `lifecycle_state` | Current, superseded, withdrawn, or disputed |
| `evidence_refs` | Exact evidence records/versions, if any |
| `assessment_refs` | Exact platform review, attestation, provider or outcome assessment, if any |
| `supersedes` | Prior claim ID for corrections |

The claim's source does not change when an assessment is attached. A merchant-originated assertion remains publisher-declared even after a platform reviewer examines an uploaded document. The assessment is a separate record with its own outcome, actor, method, scope, timestamp, and evidence binding.

## 5. Persistence design to take into implementation review

The preferred direction is a dedicated append-only claim table rather than adding loosely related columns to the resource row.

A first-pass table design for review:

| Column | Purpose |
|---|---|
| Internal `id` | Local relational primary key only |
| `resource_id` | Initial subject FK to the resource row |
| `predicate` | Controlled claim predicate |
| `value_json` | Typed, canonical claim value |
| `source_class` | Original source class |
| `asserted_by_guard`, `asserted_by_id` | Existing local actor attribution where available; never public protocol identifiers |
| `recorded_at` | Server-recorded timestamp |
| `lifecycle_state` | Claim lifecycle, separate from review outcome |
| `supersedes_claim_id` | Optional self-reference to prior claim |
| `protocol_object_id` | One-to-one registry binding, only after ADR 0024/M030 are accepted and implemented |
| `created_at` | Persistence audit time |

This is a design sketch, not a final migration. The implementation review must decide JSON column support, indexes, foreign-key behaviour, immutable update enforcement, and how subject types beyond resources are introduced.

Evidence/review/attestation links should use typed protocol-object references once the central registry exists. Do not add an unvalidated polymorphic FK or expose internal integer keys as protocol references. Link type must constrain target object type (for example, evidence, review, attestation, or originating event).

The resource's existing columns remain the compatibility projection during the expand phase. A later cutover can make the claim records authoritative only after all write paths, data reconciliation, and read projections are verified.

## 6. Write and backfill rules

### 6.1 New claims

New claims must be written in the same database transaction as the resource mutation that creates them. The write path must derive the actor from the authenticated guard, not from a request-body actor ID.

For a new merchant submission:

- use `publisher_declared` as the protocol source class;
- record the authenticated merchant participant as the source actor;
- use a server-generated `recorded_at`;
- preserve the claimed real-world date/value separately from the platform record time;
- create the claim and any corresponding provenance event atomically.

The current Laravel-specific value `merchant_declared` is a display/implementation status. The protocol source vocabulary uses `publisher_declared`; the adapter must map explicitly rather than conflating the two vocabularies.

### 6.2 Legacy backfill

Backfill must be restartable, bounded, idempotent, and read-only in dry-run mode.

It MUST NOT:

- infer that the current resource owner personally asserted every historical field;
- repurpose resource `created_at` as a field-specific assertion timestamp without evidence;
- infer a harvest date from a provenance event's `occurred_at`;
- create a platform review or independent attestation where none exists;
- convert a generic `resource_registered` event into field-specific proof; or
- invent a missing quantity unit.

Where lineage cannot be established, record the item as a legacy snapshot/system-recorded migration fact, identify attribution as unknown or qualified, and record the backfill time separately. Where the existing `origin_declared` event provides a field-specific value and actor, it may be linked only after an exact-value reconciliation.

Before backfill, inventory every resource write path (API, admin, import, command, seed, job and direct model mutation). The current merchant controller is one known write path, not proof that it is the only path.

## 7. Public read-model and user-interface rules

The future public resolver should preserve existing detail fields during a compatibility window and add claim metadata through a versioned contract.

For each public claim, the display should distinguish:

- value;
- source class and named publisher, where public and known;
- platform record time;
- correction or dispute state; and
- a concise assessment summary only when a valid linked assessment exists and is safe for public disclosure.

A public page MUST NOT display “verified” merely because:

- a source class is present;
- a provenance event exists;
- a file was uploaded;
- a schema validates;
- a hash matches; or
- a platform operator has reviewed unrelated evidence.

No private evidence file, storage location, private dispute evidence, credential, token, or internal row ID may enter public scan output.

## 8. Implementation sequence

| Stage | Work | Exit condition |
|---|---|---|
| A — Decision | Review ADR 0025 and add the `claim` type to ADR 0024's identifier vocabulary | Both decisions accepted; no identifier implementation based on a proposed type |
| B — Contract | Add a claim-record JSON Schema, examples and negative fixtures in a new schema-package version | Draft 2020-12 conformance and compatibility review pass |
| C — Persistence | Add claim storage and typed links to the accepted protocol-object registry | Unique binding, FK, append-only and type constraints are tested |
| D — Write paths | Write claims transactionally for new resource records and every audited mutation path | Failure rolls back resource and claims together; actor cannot be spoofed |
| E — Backfill | Dry-run, bounded backfill, idempotent rerun and reconciliation report | Every row classified; no invented actor/time; partial quantity cases resolved |
| F — Read projection | Add versioned claim metadata to public resolver and web scan page | Contract tests, public privacy tests and compatibility checks pass |
| G — Enforcement | Make claim history authoritative; prevent silent rewrites | Mutation attempts fail or create successor claims; immutable history verified |

Do not combine schema, backfill, enforcement and public API exposure into a single deployment.

## 9. Verification plan

Required tests before any claim is marked Verified:

1. **Attribution:** a claim records the authenticated publisher; request-body actor spoofing is rejected or ignored.
2. **Value binding:** origin, harvest date, and quantity values in the public projection match their exact claim records.
3. **Quantity integrity:** quantity and unit are atomic; partial pairs are rejected or quarantined.
4. **Immutability:** a correction creates a successor claim and preserves the predecessor.
5. **Conflict handling:** competing claims remain visible as disputed; there is no silent last-write-wins truth decision.
6. **Assessment binding:** review/attestation refers to the exact claim version and evidence digest it assessed.
7. **Trust separation:** adding a platform review does not change the original source class; platform review is not labelled independent.
8. **Legacy honesty:** backfill never fabricates assertion actors, field-specific times, evidence or measurement.
9. **Public privacy:** private evidence, internal DB keys, stored scan-token hashes, authentication data and restricted assessment metadata are absent from public scan responses.
10. **Compatibility:** the existing public scan values and disclosure behaviour remain stable until the versioned projection is intentionally activated.
11. **Integrity:** schema validation, offline export validation, PHP lint, Pint, relevant feature tests, full PHPUnit suite and required MySQL migration/concurrency gates pass.

GitHub Actions issue #21 remains a release gate. A job that fails before runner allocation is not a test failure and is not a test pass. Local checks can provide additional evidence but do not replace the required hosted CI gates.

## 10. Explicit non-goals

- No new claim migrations or runtime models in M033.
- No new API endpoint or public response change.
- No cryptographic signatures, trusted timestamps or PKI.
- No new sensor, inspection, laboratory, or chain-of-custody integration.
- No general purpose reputation score or universal verification badge.
- No product taxonomy, commodity grading standard, or legal certification system.
- No payment provider, wallet, escrow, transfer, or settlement change.

## 11. Completion criteria for M033

M033 is complete as a design milestone when:

- ADR 0025 is reviewed and accepted or explicitly rejected;
- ADR 0024's claim identifier dependency is resolved;
- the initial predicate/value contract and source/assessment separation are agreed;
- the persistence, typed-link, write-transaction and backfill design has implementation review;
- compatibility and public privacy requirements are approved; and
- the follow-on implementation is split into independently reviewable stages.

**Status remains Proposed until those criteria are met. No production claim-level provenance capability is asserted by this document.**
