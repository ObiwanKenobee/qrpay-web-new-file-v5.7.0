# Stable protocol identifiers

This directory contains the implementation-readiness inventory for proposed ADR 0024.

## Canonical profile under review

`urn:sanctum-scan:<object-type>:<uuid-v4>`

UUIDv4 values MUST be generated from a cryptographically secure random source, encoded in lowercase canonical hyphenated form, and remain immutable. The longest current type segment is `verifier-institution` (20 characters), so the maximum URN length is 74 characters.

The values shown in examples and test fixtures are not allocations. The profile remains proposed until ADR 0024 is accepted.

## Object inventory

See [object-inventory.v0.1.json](object-inventory.v0.1.json) for the object-type-to-schema-to-Laravel mapping.

The current inventory covers:

- participant: separate user and merchant account principals;
- scan-reference, resource, exchange, and exchange-event;
- evidence across payment-evidence and dispute-evidence backing tables;
- dispute, attestation, and verifier-institution, which now have draft object schemas on the M039–M042 integration branch and remain subject to technical review.

The exchange-event subject vocabulary uses `economic_resource` while the identifier type segment is `resource`. This is an alias, not a tenth identifier type. The draft evidence schema omits `review_refs[]`: no `review` type segment or addressable review object is defined in ADR 0024. The current Laravel review is a private immutable application record; its application event mapping remains a separate review item.

## Recommended persistence design

M041 recommends a single `sanctum_scan_protocol_identifiers` registry with:

- a globally unique `protocol_id` (`VARCHAR(74)`);
- the controlled `object_type`;
- a stable application `subject_type` code and internal `subject_id`;
- a unique `(subject_type, subject_id)` constraint;
- a retirement timestamp, with identifiers never recycled.

This is a recommendation, not an approved storage decision. A polymorphic subject map cannot have a conventional foreign key to several backing tables. Its creation/retirement must be transactional, resolution must verify the subject exists and matches the registered type, and an integrity audit must detect orphaned mappings. Stable subject codes must not be PHP class names.

Each user account and each merchant account receives a distinct participant identifier by default. Similar names, email addresses, telephone numbers or usernames do not establish identity or permit automatic merging.

## M042 registry foundation (under review)

M042 adds the proposed central registry migration, strict UUIDv4 URN profile, twelve stable subject codes, and a Laravel allocator/resolver service. The implementation is under review and does not alter existing domain primary keys or foreign keys.

Issuance and retirement are disabled by default with:

```dotenv
SANCTUM_SCAN_PROTOCOL_IDENTIFIERS_ENABLED=false
```

Do not enable the flag until ADR 0024, the object vocabulary, schema compatibility plan, and rollout gates are accepted. Allocation requires the subject's creation transaction; repeated allocation is idempotent; resolution uses only the configured subject allowlist; retired IDs are retained and never reissued. No automatic model hooks, backfill, serializer, endpoint, or public ID exposure is included in M042.

See [M042 engineering record](../../engineering/M042-protocol-identifier-registry-foundation.md) for implementation scope, tests, verification limits, and acceptance gates.

## Boundaries

- The scan-token secret and `reference_hash` remain separate from the scan-reference object's protocol ID.
- Existing Laravel integer primary keys and foreign keys remain unchanged.
- No protocol IDs are minted on read.
- No serializer may fall back to stringified integer IDs.
- Missing mappings fail closed.
- The manifest is not an ID allocator, and its envelope has no top-level protocol object ID.
- A protocol ID is not a URL, credential, capability or proof of authority.

## Readiness audit

Run from the repository root:

```bash
python3 tools/audit-protocol-identifier-readiness.py
```

The command checks inventory-to-ADR alignment, backing model/migration paths, the current schema identifier definition, and example fixture compatibility. A clean audit means the inventory is internally consistent; it does not mean implementation is approved or ready to issue identifiers.


## M043 registry integrity engineering design

The M043 design baseline specifies the read-only audit, sanitized dry-run report, finding taxonomy, and SQLite/MySQL verification plan:

- [M043 engineering design](../../engineering/M043-registry-integrity-audit-and-backfill-dry-run.md)
- [Versioned aggregate report JSON Schema](registry-audit-report.schema.json)
- [Synthetic example report](examples/registry-audit-report.example.json)
- [Invalid report fixtures](invalid/): wrong subject/object mapping, missing configured subject, and attempted raw protocol-ID disclosure.

The report is aggregate-only and excludes protocol ID values, local database keys, personal data, scan tokens, evidence payloads and raw SQL/exception details. The fixture is synthetic, not a live audit result.

**Implementation is still gated.** ADR 0024 is Proposed, the schema contracts require review, PR #82 remains under review, and required CI execution must be restored. No M043 command, backfill, identifier generation, API exposure or production write is included in this design step.
