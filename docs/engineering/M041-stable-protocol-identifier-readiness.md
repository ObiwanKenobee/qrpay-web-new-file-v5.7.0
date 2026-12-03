# M041 — Stable Protocol Identifier Implementation Readiness

**Status:** Repository audit and design recommendation recorded; ADR 0024 and implementation blocked pending review  
**Date:** 2026-12-02  
**Base:** M040 / PR #78  
**Protocol version:** Draft 0.1.0 (unchanged)

## Objective

Prepare stable protocol identifier implementation without issuing identifiers, changing primary keys, or exposing new protocol IDs before ADR 0024 is accepted.

M041 is a readiness and design milestone. It does not allocate identifiers or perform a database migration.

## Findings from the repository audit

### 1. The decision remains proposed

ADR 0024 specifies a type-qualified UUIDv4 URN:

`urn:sanctum-scan:<object-type>:<uuid-v4>`

It defines nine initial object type segments and says protocol IDs must be durable, unique, immutable, separate from internal database IDs, and distinct from scan tokens.

### 2. The schema does not yet enforce the proposed profile

`common.schema.json#/$defs/identifier` currently accepts any string matching:

`^[A-Za-z0-9][A-Za-z0-9._:-]{0,127}$`

This accepts existing draft placeholders but does not require the URN prefix, controlled object type, UUIDv4 version nibble, or RFC variant bits.

Existing examples use illustrative values such as `resource_shangi_batch_2026_004`, `merchant_rongai_01`, and `exchange_2026_000041`. The positive fixtures and all cross-references must be converted together after the identifier profile is accepted. The schema must not be tightened independently of that compatibility work.

### 3. The nine object types have different backing shapes

| Protocol type | Current backing | Readiness observation |
|---|---|---|
| `participant` | `users`, `merchants` | Two principal tables; distinct IDs by default |
| `scan-reference` | `sanctum_scan_references` | QR token hash is a separate secret |
| `resource` | `sanctum_scan_resources` | Straightforward object mapping |
| `exchange` | `sanctum_scan_exchanges` | Straightforward object mapping |
| `exchange-event` | `sanctum_scan_exchange_events`, resource provenance events | Event-family mapping and alias handling required |
| `evidence` | Payment evidence and dispute evidence tables | Same type segment across two backing tables; global uniqueness required |
| `dispute` | `sanctum_scan_exchange_disputes` | No dedicated protocol object schema yet |
| `attestation` | `sanctum_scan_independent_attestations` | No dedicated protocol object schema yet |
| `verifier-institution` | `sanctum_scan_verifier_institutions` | No dedicated protocol object schema yet |

The machine-readable inventory is in [`docs/protocol/identifiers/object-inventory.v0.1.json`](../protocol/identifiers/object-inventory.v0.1.json).

### 4. Protocol reference gaps must be resolved

- In the exchange-event schema, `subject.type = economic_resource` maps to the `resource` identifier segment. It is an alias, not a new segment.
- `evidence-record.review_refs[]` uses a generic identifier, but ADR 0024 defines no review object type. The protocol must either define a review type/schema or narrow this reference before issuing review identifiers.
- The evidence schema contains `attestation_refs[]`, but there is no dedicated attestation schema.
- Dispute and verifier-institution IDs appear in protocol references or the ADR vocabulary but lack dedicated object schemas.
- The provenance manifest envelope has no top-level identifier; its nested `data` object is not fully constrained by the current schema.

### 5. Participant identity cannot be inferred

Laravel has separate `User` and `Merchant` authentication models. A participant protocol ID identifies a protocol participant record, not verified legal identity or proof that two accounts belong to one person or organisation.

Each user and merchant account must receive a distinct participant identifier by default. Matching email addresses, telephone numbers, usernames, names, or profile data must never trigger automatic ID reuse or account merging. A separately reviewed identity link must preserve the IDs already used in events and evidence.

### 6. Scan token and object ID must remain separate

`ScanReferenceIssuer` generates a 256-bit random QR token, returns the plaintext once, and stores its SHA-256 hash in `reference_hash`. That token is a secret lookup reference. The scan-reference record's protocol ID is a separate, non-secret object identifier. Rotation of the QR token must not change the scan-reference ID or resource ID.

## M041 storage recommendation — pending approval

M041 recommends one central `sanctum_scan_protocol_identifiers` registry rather than independent `protocol_id` columns on every source table.

Proposed columns:

| Column | Type | Constraint / purpose |
|---|---|---|
| `id` | BIGINT UNSIGNED | Internal registry primary key |
| `protocol_id` | VARCHAR(74) | NOT NULL, globally UNIQUE, immutable typed URN |
| `object_type` | VARCHAR(20) | Controlled ADR vocabulary |
| `subject_type` | VARCHAR(48) | Stable application key, not a PHP class name |
| `subject_id` | BIGINT UNSIGNED | Existing local primary key |
| `created_at` | TIMESTAMP | Allocation time |
| `retired_at` | TIMESTAMP NULL | Retire without reuse |

Required constraints:

1. `UNIQUE(protocol_id)` across all object types and backing tables.
2. `UNIQUE(subject_type, subject_id)` so a local object has at most one protocol identifier.
3. Validate `object_type` against the accepted vocabulary and confirm it agrees with the URN type segment.
4. Resolve `subject_type` through a fixed allowlist of stable application codes. Never store an arbitrary class name supplied by a request.

### Why a central registry is preferred

The `participant` type spans `users` and `merchants`; the `evidence` type spans payment-evidence and dispute-evidence tables. Independent unique indexes on those separate tables cannot enforce a global uniqueness domain for the shared type segment.

A registry provides one global unique constraint while preserving all existing local primary keys and foreign keys.

### Trade-off that must be accepted

A polymorphic `subject_type/subject_id` pair cannot have a conventional foreign key to several different source tables. The implementation must therefore:
- create the object and its identifier row in the same database transaction;
- resolve subjects through a fixed allowlisted resolver;
- check that the subject exists and its type matches the registry record;
- audit for orphaned or mismatched registry entries;
- retire, rather than delete or recycle, an identifier when its subject is removed.

This is an explicit integrity trade-off, not a claim of database-enforced referential integrity. A direct-column design remains a viable alternative if reviewers prefer stronger per-table foreign keys over a single global uniqueness registry; the evidence and participant multi-table cases must still be solved.

## Implementation sequence after ADR 0024 acceptance

1. Resolve object vocabulary, including `review_refs`, and ratify participant principal semantics.
2. Add dedicated dispute, attestation, and verifier-institution schemas (or formally remove those object types from v1 scope).
3. Approve the registry storage, stable subject-code allowlist, integrity audit, retirement policy and backfill plan.
4. Tighten the shared identifier definition to type-qualified UUIDv4 URNs and update all examples and negative fixtures in a single reviewed schema change.
5. Create the registry table and allocator/resolver service. Allocate only in object-creation transactions; never generate on read.
6. Backfill existing eligible rows in idempotent, locked batches. Keep internal primary keys and all existing foreign keys unchanged.
7. Implement read-only protocol projections that fail closed for missing IDs and preserve participant authorization and public/private data boundaries.

## Required verification gates

- UUID version and variant bits, lowercase canonical form, type-segment allowlist and maximum length.
- Global protocol ID uniqueness and unique local subject mapping.
- Concurrent allocation, collision retry, idempotent backfill and transaction rollback.
- Identifier stability after display-name/profile changes and application redeployment.
- No internal integer IDs in protocol objects, events, exports or public QR resolver output.
- Participant isolation across user and merchant accounts; no automatic identity merge.
- Missing, retired, orphaned, or type-mismatched mappings fail closed.
- Scan-token rotation/revocation does not change the scan-reference object ID.
- Event IDs are allocated atomically with immutable event creation; `occurred_at` remains separate from `recorded_at`.
- Full backward compatibility of existing authenticated numeric-ID application routes.
- Provenance export and offline verification remain consistent after identifier introduction.

## Verification performed for M041

- Inspected ADR 0024, all seven current protocol schemas, their six positive examples, and the relevant Laravel models and migrations.
- Confirmed the nine ADR object type segments match the inventory.
- Confirmed the separate user/merchant principal models and the multi-table evidence/event backing.
- Confirmed the scan issuer uses a random token and persists only its hash.
- Added a standard-library audit script to validate inventory consistency and report readiness blockers.

The audit script has not yet been executed against a local checkout in this work session. GitHub Actions remains unavailable. No migration, UUID issuance, schema tightening, runtime behaviour change, or automated pass is claimed.

## Acceptance criteria

- [ ] ADR 0024 accepted or revised.
- [ ] Object-type vocabulary and `review_refs` resolved.
- [ ] Participant identity semantics and storage design accepted.
- [ ] Registry referential-integrity trade-off accepted or replaced by an approved design.
- [ ] Dedicated schemas for all addressable object types exist.
- [ ] Fixture and schema compatibility plan approved.
- [ ] Backfill, rollback, retirement and recovery plan reviewed.
- [ ] Local and CI tests execute successfully before any protocol ID is exposed.
