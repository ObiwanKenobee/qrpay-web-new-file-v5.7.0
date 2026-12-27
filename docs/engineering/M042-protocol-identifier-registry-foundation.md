# M042 — Protocol Identifier Registry Foundation

**Status:** Registry foundation implemented on a review branch; ADR 0024 and production activation remain gated  
**Date:** 2026-12-02  
**Base:** M041 / PR #79  
**Protocol version:** Draft 0.1.0 (unchanged)  
**Decision dependency:** ADR 0024 — Proposed

## Objective

Implement the smallest durable foundation for stable protocol identifiers without changing existing application primary keys, issuing IDs during reads, backfilling existing records, or exposing identifiers through an API.

M042 is deliberately a gated foundation. The registry migration and service are proposed for review; the feature flag defaults to disabled until ADR 0024, its object vocabulary, the schema compatibility plan, and the persistence decision have been accepted.

## Delivered

### 1. Central registry migration

Added `sanctum_scan_protocol_identifiers` with:

| Column | Definition |
|---|---|
| `id` | Internal unsigned BIGINT primary key |
| `protocol_id` | VARCHAR(74), globally unique |
| `object_type` | VARCHAR(20), indexed protocol type |
| `subject_type` | VARCHAR(48), stable application subject code |
| `subject_id` | Existing unsigned BIGINT local key |
| `created_at` | Registry allocation time |
| `retired_at` | Nullable retirement time |

Database uniqueness constraints enforce one global protocol ID and at most one mapping for each `(subject_type, subject_id)` pair. The registry does not add or alter foreign keys on domain tables.

The polymorphic subject pair cannot have a conventional foreign key to all twelve backing-model categories. This trade-off remains explicit: writes must be transactional, resolution uses a fixed allowlist, missing subjects fail closed, and an integrity audit is still required before backfill or production activation.

### 2. Strict identifier profile

Added a reusable profile validator for exactly these nine ADR 0024 object segments:

- `participant`
- `scan-reference`
- `resource`
- `exchange`
- `exchange-event`
- `evidence`
- `dispute`
- `attestation`
- `verifier-institution`

The canonical form is a lowercase type-qualified UUIDv4 URN:

`urn:sanctum-scan:<object-type>:<uuid-v4>`

The UUID version nibble and RFC variant bits are checked. Arbitrary types, non-v4 UUIDs, uppercase or non-canonical values, and stringified database IDs are rejected.

### 3. Stable subject-code allowlist

Added twelve persisted application subject codes:

| Subject code | Protocol type | Backing model |
|---|---|---|
| `user_account` | `participant` | User |
| `merchant_account` | `participant` | Merchant |
| `scan_reference` | `scan-reference` | Scan reference |
| `economic_resource` | `resource` | Economic resource |
| `exchange_offer` | `exchange` | Exchange offer |
| `exchange_event` | `exchange-event` | Exchange event |
| `resource_provenance_event` | `exchange-event` | Resource provenance event |
| `payment_evidence` | `evidence` | Payment evidence |
| `dispute_evidence` | `evidence` | Dispute evidence |
| `exchange_dispute` | `dispute` | Exchange dispute |
| `independent_attestation` | `attestation` | Independent attestation |
| `verifier_institution` | `verifier-institution` | Verifier institution |

The two participant account types and two evidence sources remain distinct local subjects while sharing their protocol object-type namespace. The event subject alias `economic_resource` does not create a tenth protocol identifier type.

The unresolved `review_refs` field is intentionally not assigned an identifier type.

### 4. Allocator, resolver and retirement operations

Added `ProtocolIdentifierService`:

- `issueFor()` requires a persisted, allowlisted Eloquent model and an open transaction on that model's database connection.
- Repeated allocation is idempotent.
- Subject keys must be persisted positive integers; fractional, exponent-form, zero, negative and out-of-range keys are rejected before allocation.
- Database uniqueness arbitrates concurrent allocation; retries are restricted to recognized uniqueness violations, while operational/schema/permission failures surface immediately.
- After a uniqueness conflict, a locking read checks whether another allocator committed the subject mapping before a fresh UUID attempt is made.
- `resolve()` validates the URN, checks the stored object type, looks up the fixed subject allowlist, and requires the backing model to exist.
- Missing, malformed, retired-by-default, orphaned, and type-mismatched mappings fail closed.
- `retireFor()` records retirement without deleting or recycling the identifier.
- Historical resolution of a retired mapping requires an explicit `includeRetired: true` argument.

The registry model rejects changes to identity fields and deletion. Only a one-way `retired_at` update is permitted.

### 5. Default-off rollout gate

`config/protocol-identifiers.php` defines:

`SANCTUM_SCAN_PROTOCOL_IDENTIFIERS_ENABLED=false`

The service refuses allocation and retirement while disabled. Do not enable this setting until ADR 0024 and the rollout gates below are accepted.

## Deliberately not included

- No automatic model observers or hooks; object creation is not yet wired to issue IDs.
- No backfill, dry-run, production ID issuance, or automatic participant-account linking.
- No protocol serializer, endpoint, route, QR resolver change, or ID-based API lookup.
- No schema tightening or example fixture rewrite; the existing examples remain draft-compatible.
- The original M042 milestone did not include dispute, attestation, verifier-institution, or review schemas. A later protocol-documentation follow-up on this integration branch now drafts the first three object schemas; platform-admin review remains a private immutable application review row plus a `dispute_evidence_reviewed` application exchange event, with no separately addressable v0.1 review identifier or canonical protocol event mapping claimed.
- No changes to integer primary keys, existing foreign keys, payment flows, wallet balances, provider settlement, or protocol version.
- No deletion hooks or registry-integrity audit command yet.

These omissions are intentional. ADR 0024 is still proposed, and M041 records unresolved schema and vocabulary gaps. This PR prepares the implementation behind a disabled gate; it does not silently accept the ADR.

## Verification

Focused tests were added in `tests/Feature/SanctumScan/ProtocolIdentifierServiceTest.php` for:

- canonical UUIDv4 URN format and type allowlisting;
- default-off issuance gate;
- transaction requirement and idempotent allocation;
- separate user and merchant participant identifiers even when their local integer IDs match;
- allowlisted resolution and retired-record behavior;
- type mismatch rejection;
- bounded retry after a duplicate random identifier;
- immutable identity fields and no deletion/reuse;
- positive-integer subject key validation at both service and model boundaries, including decimal, exponent-form, zero and negative inputs;
- refusal to create an already-retired mapping;
- refusal to roll back a populated registry before DDL, plus the empty-registry rollback path.

**Execution status:** The new tests have not been executed in this work session. The migration has not been run against an application database. GitHub Actions created CodeQL, ADR 0016 verification and Laravel CI runs for the PR head, but each failed before exposing any job steps; job records returned `steps: null` and the job-log endpoint returned `BlobNotFound`. Retrying failed jobs produced the same result. The same three workflow families also failed on `main` at commit `e8ddb44909dbbf868484d6f3955c4554bb848052` on 2026-12-02 (Sanctum Scan CI #29, CodeQL Advanced #17, ADR 0016 verification #480), with no job steps exposed. This predates the current integration PR and indicates a repository/account-level Actions execution problem, not a newly introduced PR workflow change. These runs provide neither a test pass nor diagnostic evidence of an application-code failure. The current branch is a content-port integration branch based on `main`; the PR remains draft pending actionable verification.

After a local checkout with dependencies installed, run:

```bash
php artisan test --filter=ProtocolIdentifierServiceTest
php artisan migrate --pretend
composer check
```

The migration's `down()` method now performs a pre-DDL check and refuses to drop a populated registry. It permits rollback only while the table is empty. The rollback guard and both populated/empty cases have regression tests, which still require execution on SQLite and MySQL.

## Acceptance and rollout gates

- [ ] ADR 0024 accepted or revised.
- [ ] The v0.1 deferral of `review_refs` is accepted; no review identifier is issued.
- [ ] Draft dispute, attestation and verifier-institution schemas receive technical review and are accepted or revised.
- [ ] Central registry and polymorphic integrity trade-off accepted.
- [ ] Registry migration and service tests pass locally and in CI.
- [ ] An integrity auditor and backfill dry-run report missing, orphaned and mismatched mappings.
- [ ] Object-creation and retirement transactions are integrated for the approved models.
- [ ] Protocol projections prove no internal-ID fallback and preserve authorization/participant scoping.
- [ ] Scan-token and protocol-ID separation is independently tested.

## Next milestone

**M043 — Registry Integrity Audit and Backfill Dry-Run.** After the ADR and schema gates are accepted, build an auditable, idempotent dry-run that counts eligible records by subject type, detects existing/orphaned/mismatched mappings, and produces a reviewable backfill plan without issuing IDs by default.
