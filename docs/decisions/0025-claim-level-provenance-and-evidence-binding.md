# ADR 0025 — Claim-Level Provenance and Evidence Binding

**Status:** Proposed; technical review required  
**Date:** 2026-12-02  
**Depends on:** ADR 0024 (stable protocol identifiers), M030 (identifier registry design)  
**Related:** ADRs 0020–0022 (participant provenance export and offline verification)

## Context

Sanctum Scan already distinguishes declarations, platform reviews, independent attestations, and evidence at the broader workflow level. The public economic-resource projection does not yet preserve that distinction for every material field.

Repository evidence on `main`:

- `app/Services/SanctumScan/ScanReferenceResolver.php` publishes agricultural-batch `origin`, `harvest_date`, `quantity`, and `unit` in the resource details projection. It also publishes the resource provenance event list.
- `resources/views/sanctum-scan/show.blade.php` displays those values as resource details and renders a general “Merchant-declared information” provenance panel.
- `database/migrations/2026_11_13_150000_create_sanctum_scan_resources_table.php` stores `origin_label`, `occurred_on`, `quantity`, and `unit` directly on the resource row.
- `database/migrations/2026_11_13_151000_create_sanctum_scan_provenance_events_table.php` stores resource-level event type, statement, location, event time, verification status, and recorder guard/account ID. It has no field-level claim reference, value snapshot, claim revision link, or evidence/assessment relationship.
- `app/Http/Controllers/Api/Merchant/SanctumScanResourceController.php` creates a general `resource_registered` event and, when origin is supplied, an `origin_declared` event. The origin event stores its location label, but the harvest-date and quantity fields do not receive corresponding field-specific provenance records in this creation path.
- `docs/protocol/schemas/common.schema.json` already defines a `claimSource` vocabulary. `economic-resource.schema.json` gives origin and quantity a source field, but `occurred_on` is currently a plain date and there is no reusable claim-record schema.
- `app/Services/SanctumScan/ProvenanceManifestVerifier.php` validates the integrity and internal consistency of participant exchange/dispute exports. It does not validate the truth of claims or provide claim-level provenance for public resource fields.

The implementation therefore has resource-level provenance events and source labels, but not a complete, independently addressable record for each provenance-sensitive assertion. A generic event, a public label, or a valid JSON Schema instance must not be treated as proof that an individual resource claim is true.

## Decision

The following claim model is proposed for technical review. It does not change current runtime behaviour until a separately reviewed implementation milestone is accepted and verified.

### 1. A claim is a distinct protocol object

A **claim** is an attributed assertion about a subject, a predicate, and a typed value.

A claim MUST identify:

- the subject to which the assertion applies;
- a controlled or namespaced predicate identifying what is being asserted;
- the exact typed value;
- the source class that describes how the assertion entered the record;
- the participant or system actor responsible for submitting or recording it, where known;
- the platform record time;
- its lifecycle relationship to earlier claims; and
- explicit references to supporting or contradicting evidence and assessments, when such records exist.

The first resource predicates proposed for the reference implementation are:

- `resource.origin`;
- `resource.harvest_date`; and
- `resource.quantity` (value and unit form one atomic claim).

A future extension may cover variety, grade, ownership, handling, certification, condition, delivery, or other resource attributes. Those predicates must be separately defined; no universal product or agricultural taxonomy is implied.

### 2. Draft claim representation

The following shape is illustrative, not a published schema or a promise of current API output:

```json
{
  "type": "claim",
  "id": "urn:sanctum-scan:claim:<uuid-v4>",
  "subject": {
    "type": "resource",
    "id": "urn:sanctum-scan:resource:<uuid-v4>"
  },
  "predicate": "resource.origin",
  "value": {
    "text": "Rongai, Nakuru County"
  },
  "source": {
    "class": "publisher_declared",
    "actor_ref": "urn:sanctum-scan:participant:<uuid-v4>"
  },
  "recorded_at": "2026-12-02T10:00:00Z",
  "lifecycle_state": "current",
  "evidence_refs": [],
  "assessment_refs": [],
  "supersedes": null
}
```

The proposed `claim` identifier type depends on amending or superseding ADR 0024's controlled object-type vocabulary. No claim URNs may be minted until that dependency is accepted and implemented. Internal integer keys remain implementation details.

### 3. Assertion source and assessment outcome are separate

The claim's `source.class` describes the origin of the asserted value. It MUST NOT be upgraded merely because a review or attestation is later attached.

For example, an origin submitted by a merchant remains `publisher_declared` after a platform reviewer checks a document. The review is a separate assessment, with its own actor, method, outcome, timestamp, scope, and exact claim/evidence version reviewed.

The existing schema vocabulary may be reused for the source class:

- `publisher_declared`;
- `participant_declared`;
- `platform_reviewed`;
- `independently_attested`;
- `provider_confirmed`;
- `outcome_verified`; and
- `system_recorded`.

However, assessment outcomes MUST be represented by linked review, attestation, provider, or outcome records rather than replacing the original source class. A platform review is not independent certification. An attestation is bounded by its issuer, mandate, method, evidence, and scope. A provider event establishes only what that provider actually reported.

### 4. Claim history is append-only

Once recorded, a claim's subject, predicate, value, source, actor attribution, and record time MUST NOT be silently overwritten.

A correction or replacement MUST create a new claim and link it through `supersedes`. The previous claim remains inspectable to authorised readers and is marked as superseded in the current projection. A withdrawal is a new lifecycle action, not deletion.

Conflicting claims MUST be retained and exposed as a conflict or dispute state. Implementations MUST NOT silently select a “true” value solely because one claim is newer, comes from a more powerful participant, or has a platform label. Any precedence rule must be explicit, scoped, and reviewable.

Claim lifecycle state (for example, current, superseded, withdrawn, or disputed) MUST remain distinct from assessment outcome (for example, pending, verified, rejected, or unable to verify).

### 5. Evidence and assessments bind to the exact claim

An evidence item is an artifact; it is not itself a claim. A review or attestation is an assessment; it is not the claim's original source.

A claim MAY reference multiple supporting or contradicting evidence items. A review or attestation MUST identify the exact claim version it assessed and SHOULD bind to a deterministic digest of the immutable claim payload. Evidence references MUST identify the exact evidence record/version and its content digest where available.

A generic resource timeline event MUST NOT substitute for a claim-to-evidence link. Events MAY reference the claim or claims they created, amended, reviewed, or disputed, but an event statement alone does not establish the truth of its contents.

Private evidence MUST remain private. A public scan representation may expose a safe assessment summary only when the audience is authorised to see it; it MUST NOT expose private files, private storage paths, credentials, or restricted evidence metadata.

### 6. Time semantics are explicit

`recorded_at` is the time the reference platform recorded the claim. It is not a trusted timestamp, independent observation time, or proof that the real-world event occurred then.

A predicate such as `resource.harvest_date` carries the date being claimed as its value. It MUST NOT be confused with the claim's record time or a provenance event's `occurred_at`.

A future signed or trusted-time profile requires a separate decision and cryptographic design.

### 7. Legacy records are not given invented history

Backfill MUST NOT fabricate a field-specific assertion time, source actor, measurement, evidence review, or independent verification that the existing records cannot support.

Where the original assertion lineage is unavailable, a backfilled claim MUST disclose that it is a legacy snapshot recorded during migration, with unknown or explicitly qualified attribution. Existing resource `created_at`, the current owner, and an adjacent timeline event MUST NOT automatically be represented as proof that every current field was asserted by that actor at that exact time.

New resource submissions can receive explicit publisher attribution and a server-recorded time at the write boundary.

### 8. Public projections preserve compatibility and trust boundaries

The current public fields remain unchanged until a versioned projection has been reviewed. A future projection SHOULD add explicit claim records or claim references while retaining existing detail values during a compatibility period.

Each public provenance-sensitive value MUST display its source class. “Verified”, “independently attested”, “provider confirmed”, and “outcome verified” labels MUST be supported by a linked, current assessment whose scope includes that exact claim version.

A public claim is not proof of ownership, physical origin, quality, certification, delivery, payment, or legal identity.

### 9. Schema and identifier evolution

A future schema package revision SHOULD introduce a reusable claim-record schema and define typed values, source attribution, claim lifecycle, supersession, evidence references, and assessment references.

The schema change must be versioned; the existing 0.1.0 schema package and provenance export schema 1.0.0 MUST NOT be silently reinterpreted. The implementation must add `claim` to the controlled protocol object vocabulary through an accepted update to ADR 0024 before using the identifier registry for claims.

## Consequences and limitations

If accepted, this decision creates a consistent protocol boundary between a claim, its source, its supporting evidence, and an assessment of that evidence. It enables field-level traceability without conflating an event timeline with factual verification.

It does not:

- make any current public resource claim independently verified;
- add a measurement process, sensor integration, inspection network, or trusted timestamp;
- authenticate a publisher or prove that an actor has legal authority;
- make private evidence public;
- add cryptographic signatures or a public-key trust infrastructure;
- change the current scan resolver, API response, database schema, or user interface;
- authorise a migration before the identifier and persistence designs are accepted; or
- change any payment, wallet, settlement, or funds-movement boundary.

Implementation is gated by acceptance of this ADR, an accepted claim identifier type under ADR 0024, an approved persistence and backfill design, and successful execution of the repository's required verification gates under ADR 0016.

The detailed staged implementation plan is [M033 — Claim-Level Provenance Integrity](../engineering/M033-claim-level-provenance-integrity.md).
