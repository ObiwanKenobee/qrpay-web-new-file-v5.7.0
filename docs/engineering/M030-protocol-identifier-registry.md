# M030 — Protocol Identifier Registry and Laravel Adapter Design

**Status:** Proposed; implementation blocked on ADR 0024 acceptance and hosted-runner recovery  
**Date:** 2026-12-02  
**Depends on:** [PR #66 — ADR 0024, Stable Opaque Protocol Identifiers](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/pull/66), GitHub Actions recovery tracked in [issue #21](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/issues/21)  
**Scope:** Design and rollout contract only; no runtime changes in this milestone

## 1. Objective

Prepare the persistence and migration design required to expose stable Sanctum Scan protocol identifiers from the existing Laravel reference implementation without replacing or leaking its database primary keys.

The protocol ID is a durable, non-secret identifier. It is not a scan token, authentication credential, identity proof, or authorisation grant.

This document is a proposed implementation design. It does not accept ADR 0024, change the schema package's current identifier pattern, or authorise a production migration.

## 2. Current repository baseline

The current application uses database-generated integer primary keys and foreign keys for its Sanctum Scan records. Examples include:

- `sanctum_scan_references` — internal reference row ID plus a separate hashed 256-bit scan token; resource binding uses `resource_type` and `resource_id`.
- `sanctum_scan_resources` — merchant-owned product and agricultural-batch records.
- `sanctum_scan_exchanges` — merchant/buyer exchange records and resource snapshots.
- `sanctum_scan_exchange_events` — append-only exchange timeline.
- `sanctum_scan_exchange_payment_evidence` and `sanctum_scan_exchange_dispute_evidence` — distinct evidence storage domains.
- `sanctum_scan_exchange_disputes` — dispute state and participant attribution.
- `sanctum_scan_verifier_institutions` and `sanctum_scan_independent_attestations` — institutional verification records.
- `users` and `merchants` — separate authentication principals.

Existing API documentation includes numeric resource and exchange identifiers inside the application's authenticated management boundary. That behaviour must remain backwards compatible during the first protocol adapter release.

The scan token remains separate: the raw token is sent in the public QR URL, only its SHA-256 hash is stored, and it is not the protocol ID of the scan-reference record.

## 3. Proposed persistence architecture

### 3.1 Central protocol-object registry

Create one registry table, tentatively named `sanctum_scan_protocol_objects`, as the canonical owner of protocol identifiers.

Proposed columns:

| Column | Type / constraint | Purpose |
|---|---|---|
| `id` | Internal auto-incrementing primary key | Local relational key; never exposed as a protocol ID |
| `protocol_id` | String(128), unique, not null after cutover | Canonical type-qualified URN |
| `object_type` | String(40), indexed, not null | Allowlisted protocol object type |
| `created_at` | Timestamp | Registry creation time |
| `retired_at` | Nullable timestamp | Lifecycle marker; does not release or recycle the identifier |

The exact types and identifier grammar MUST follow the accepted ADR 0024 and the compatible schema revision. UUIDv4 values MUST be produced by a cryptographically secure generator. Database uniqueness remains the final collision guard.

The registry is not a universal identity database. It contains no names, telephone numbers, emails, identity documents, or other participant profile data.

### 3.2 One-to-one foreign-key binding

Each protocol-addressable domain row receives a nullable `protocol_object_id` foreign key during the expand phase. The column becomes non-null after backfill and validation.

The foreign key references `sanctum_scan_protocol_objects.id`, uses a unique constraint on the domain table, and restricts deletion of a registry row while a domain row points to it.

This arrangement gives the application:

- one globally unique `protocol_id` namespace;
- an explicit object type stored beside the ID;
- database-enforced one-to-one binding from a domain record to its registry object;
- unchanged application primary keys and existing domain foreign keys;
- no polymorphic foreign key to a model table;
- a clear separation between the protocol ID and internal row IDs.

The registry's internal `id` is permitted in foreign keys only. It MUST NOT be serialised to clients.

### 3.3 Initial object binding map

The first adapter scope should be limited to objects already represented in the v0.1.0 protocol schemas or required to reference them.

| Protocol object | Existing source | Initial binding |
|---|---|---|
| Participant (user principal) | `users` | One registry object per user account |
| Participant (merchant principal) | `merchants` | One registry object per merchant account |
| Scan reference | `sanctum_scan_references` | One per reference record; never the raw token |
| Economic resource | `sanctum_scan_resources` | One per resource |
| Resource provenance event | `sanctum_scan_provenance_events` | One per event if included in the protocol projection |
| Exchange offer / exchange | `sanctum_scan_exchanges` | One per exchange |
| Exchange event | `sanctum_scan_exchange_events` | One per event |
| Payment evidence | `sanctum_scan_exchange_payment_evidence` | One per evidence version |
| Dispute | `sanctum_scan_exchange_disputes` | One per dispute |
| Dispute evidence | `sanctum_scan_exchange_dispute_evidence` | One per evidence item |
| Verifier institution | `sanctum_scan_verifier_institutions` | One per institution |
| Independent attestation | `sanctum_scan_independent_attestations` | One per attestation |

Additional records such as verifier memberships, mandates, reviews, appeals, revisions, reassessments, messages, and registry events are not automatically included merely because they have database rows. Their protocol object status and identifier type must be explicitly decided before they are exposed.

The registry's global unique index avoids collisions between two evidence source tables that share the same protocol object type.

### 3.4 Participant identity semantics

User and merchant authentication principals receive separate participant IDs by default. Matching usernames, email addresses, telephone numbers, legal names, or similar profile fields MUST NOT merge them.

Any later identity link must be a separate, auditable relationship with a defined issuer, method, scope, status, and redress process. A link MUST NOT rewrite historical participant identifiers or event actors.

A verifier user account is an authenticated actor. It is not automatically the same protocol object as the verifier institution or a membership. Those records retain their own object types and identifiers.

## 4. Application write architecture

### 4.1 Identifier allocation

Introduce a narrowly scoped service, tentatively `ProtocolObjectRegistry`, with responsibilities to:

1. validate an allowlisted object type;
2. generate the type-qualified UUIDv4 URN required by accepted ADR 0024;
3. create the registry row;
4. bind the newly created registry row to the domain object;
5. reject mismatched or duplicate bindings;
6. return the existing identifier on subsequent reads without regenerating it.

Identifier allocation MUST happen in the same database transaction as creation of the associated domain object. If either write fails, both writes MUST roll back.

The service MUST NOT accept a caller-supplied protocol ID from public request input. A migration/backfill command may accept only a deterministic batch size or cursor, never arbitrary IDs.

### 4.2 Creation paths and transaction boundaries

Before implementation, inventory every create path for the initial binding map. Domain services and controllers that create resources, references, exchanges, events, payment evidence, disputes, evidence, institutions, and attestations must allocate the registry object inside their existing transaction or be moved behind a transaction-owning domain service.

An Eloquent observer that creates a registry row after an independent model insert is not sufficient: it can leave an object without an ID if the second write fails. An observer may validate a binding, but it MUST NOT be the only atomicity mechanism.

Append-only objects must keep their current immutability rules. A registry ID is assigned at creation and never changes on correction, revision, appeal, reassessment, or evidence resubmission.

### 4.3 Read and serialization architecture

A protocol serializer receives a domain model with its registry binding loaded and emits the canonical `protocol_id` in the protocol object's `id` field.

It MUST:

- verify the registry object type matches the serializer's expected type;
- fail explicitly if the binding is absent, retired, or inconsistent for the requested operation;
- never fall back to the internal integer primary key;
- never mint an ID during a read;
- never include registry row IDs, internal foreign keys, scan-token hashes, private storage paths, or unauthorised participant data;
- preserve decimal strings for quantities and monetary amounts;
- preserve the difference between participant declarations, platform reviews, independent attestations, and provider-confirmed facts.

Protocol API resources should eager-load registry bindings to avoid per-row lookup queries. Legacy authenticated management endpoints may continue using their documented numeric route parameters until a separately versioned protocol endpoint is introduced.

## 5. Migration and rollout sequence

Use an expand → populate → verify → enforce → expose rollout. Do not combine backfill and public API exposure into one deployment.

### Phase A — Expand

1. Add `sanctum_scan_protocol_objects` with unique `protocol_id` and indexed `object_type`.
2. Add nullable `protocol_object_id` columns to the approved initial source tables.
3. Add foreign keys with restrictive deletion and unique per-table bindings.
4. Deploy the registry allocation service and update all new-object write paths to allocate IDs transactionally.
5. Keep protocol ID fields out of existing API responses.

Existing rows remain readable. New rows created after the code cutover receive registry IDs.

### Phase B — Backfill

Add an Artisan command, tentatively `sanctum-scan:backfill-protocol-identifiers`, with:

- `--dry-run` to report expected work without writes;
- bounded `--chunk` size;
- stable per-table keyset pagination;
- one transaction per bounded chunk;
- restartable behaviour that skips rows already bound to the correct object type;
- collision retry using a fresh cryptographically secure UUIDv4;
- explicit progress and per-table counts;
- no deletion or mutation of historical source records.

The command must be safe to rerun after interruption. It must never reuse an identifier from a previously retired registry row.

### Phase C — Reconciliation

Before enforcing non-null bindings, run a read-only consistency check and record counts for each source table.

Required checks:

- every in-scope source row has exactly one registry binding;
- every binding points to an existing registry object;
- the registry `object_type` matches the source table and serializer type;
- `protocol_id` is globally unique;
- no registry object is bound to more than one source row;
- no duplicate or missing participant mappings exist;
- no internal integer key appears in a protocol ID;
- no protocol ID is used as a scan token or authorisation credential.

A failed reconciliation MUST block cutover. The command must return a non-zero exit code and identify the failing object type without dumping sensitive participant data.

### Phase D — Enforce

Only after successful reconciliation:

1. make `protocol_object_id` non-null on each in-scope table;
2. retain the unique constraints and foreign keys;
3. run migration up/down tests on SQLite and MySQL;
4. document any database-engine-specific online DDL or lock implications.

Do not remove the registry or discard identifiers during rollback. Once protocol IDs are exposed to an external consumer they are durable public references, even if the adapter is later disabled.

### Phase E — Expose

Only after ADR 0024 is accepted, schema compatibility is updated, and all bindings reconcile:

1. add versioned, read-only protocol representations for the initial supported objects;
2. validate serializer output against the matching Draft 2020-12 schema;
3. preserve all existing application route contracts;
4. add explicit authentication and participant-scope checks before any private projection;
5. add no payment, wallet, escrow, or funds-transfer side effects.

## 6. Rollback and recovery

- Before protocol API exposure, the adapter can be disabled while retaining registry rows and foreign keys.
- After exposure, protocol IDs MUST NOT be reassigned, regenerated, or deleted to make a rollback easier.
- A code rollback must continue to tolerate the additive registry table and nullable/non-null foreign-key columns.
- A failed backfill is resumed from the stored source-row bindings; already assigned IDs remain unchanged.
- If a registry row is invalid, append a retirement/tombstone record or mark it retired; never recycle its ID for another object.
- Destructive down migrations that remove durable identifiers are not an acceptable production rollback strategy after external use.

## 7. Required verification

### Unit tests

- UUIDv4 and object-type grammar.
- Type allowlist and unknown-type rejection.
- Registry ID immutability.
- Type mismatch rejection.
- Duplicate registry ID rejection and collision retry.
- No regeneration on repeated reads.

### Migration and command tests

- Fresh migration on SQLite and MySQL.
- Expand migration against populated legacy tables.
- Backfill with empty, partial, and large datasets.
- Idempotent rerun after a simulated interruption.
- Duplicate and orphan detection.
- Chunk transaction rollback on failure.
- Enforce migration refusal while null bindings remain.
- Restrictive deletion and unique one-to-one binding.

### Feature and privacy tests

- Actual API representations contain URNs, never local integer IDs.
- Legacy application routes remain backwards compatible.
- Missing binding fails closed and never falls back to `(string) $model->getKey()`.
- User and merchant principals remain distinct absent a reviewed identity link.
- Merchant and buyer projections stay participant-scoped.
- Public scan responses do not expose private records, token hashes, or registry metadata.
- Protocol ID possession alone grants no private read or state-changing permission.
- Scan-token issuance, rotation, revocation, and lookup remain unchanged.

### CI gate

All tests must execute on the hosted runner and the MySQL job must run the migration/backfill and relevant feature suites. The current GitHub Actions runner-dispatch blocker is tracked separately in issue #21. A job that fails before runner allocation is not a test pass.

## 8. Risks and mitigations

| Risk | Mitigation |
|---|---|
| Partial backfill leaves objects without IDs | Restartable chunked command and reconciliation gate |
| Two rows receive one ID | Global unique constraint on registry `protocol_id` |
| New write path bypasses allocation | Inventory every creation path; transactional service; tests for each |
| Registry row and domain row diverge | One-to-one unique FK plus consistency command |
| Existing API clients break | Preserve numeric IDs in current management APIs; add a separate protocol representation |
| Participant identities are incorrectly merged | Separate IDs by account principal; explicit audited linking only |
| ID exposed before schema profile is stable | Block adapter exposure until ADR/schema compatibility is accepted |
| Runner failures are mistaken for passing tests | Keep CI infrastructure status distinct from executed application checks |
| Identifier is mistaken for authority | Authenticate and authorise every private or state-changing operation |

## 9. Acceptance criteria

This design milestone is complete only when:

- [ ] ADR 0024 is accepted or superseded by an explicit identifier decision.
- [ ] Object-type vocabulary and schema compatibility policy are approved.
- [ ] The registry schema and initial object binding map are reviewed.
- [ ] All initial write paths and their transaction boundaries are inventoried.
- [ ] Backfill, reconciliation, enforcement, rollback and privacy requirements are approved.
- [ ] GitHub Actions hosted-runner allocation is restored and required jobs execute.
- [ ] A separate implementation PR is prepared with migrations, command, services, serializers, and tests.

No application code or database schema changes are included in M030. The identifier registry, backfill command, and serializers remain future implementation work.

## 10. Explicit non-goals

M030 does not introduce a universal identity registry, account-linking inference, public participant directory, digital signatures, trusted timestamps, blockchain, payment-provider integration, wallet movement, or a global HTTP dereferencing service.

The goal is narrower: give protocol objects durable identifiers while preserving the current application's data integrity and trust boundaries.
