# M043 — Registry Integrity Audit and Backfill Dry-Run Engineering Design

**Status:** Design baseline for review; implementation gated  
**Date:** 2026-12-26  
**Depends on:** ADR 0024 (Proposed), M039–M042 integration PR #82, issue #81  
**Scope:** Read-only integrity audit and non-mutating backfill planner for the proposed `sanctum_scan_protocol_identifiers` registry

## 1. Purpose

M043 must establish whether each configured Sanctum Scan subject can be represented by one durable protocol identifier without changing the application database. It is an audit and planning milestone, not an allocation or migration milestone.

This design specifies the command boundary, source inventory, reconciliation rules, finding taxonomy, dry-run classification, sanitized JSON report, and verification contract. The report JSON Schema is:

- [Registry audit report schema](../protocol/identifiers/registry-audit-report.schema.json)
- [Sanitized example report](../protocol/identifiers/examples/registry-audit-report.example.json)

The example is synthetic and must never be interpreted as a report from a live database.

## 2. Non-negotiable invariants

1. The audit and planner issue **zero** protocol identifiers.
2. They execute **zero** database writes: no insert, update, delete, DDL, migration, lock mutation, or repair.
3. They never enable `SANCTUM_SCAN_PROTOCOL_IDENTIFIERS_ENABLED`; the flag remains `false`.
4. They do not backfill, create hooks, serialize protocol IDs, add routes, alter the QR resolver, or expose identifiers through any API.
5. Unknown, malformed, orphaned, ambiguous, retired, or mismatched records are findings. The audit never guesses, repairs, deletes, reassigns, or reactivates.
6. Reports are aggregate-only. They contain no protocol ID values, local primary keys, names, email addresses, phone numbers, usernames, QR tokens or hashes, file paths, evidence content, or raw exception/SQL text.
7. Eligibility is not authorization. A structurally mappable source row is only a candidate for later human review; it is not permission to allocate an identifier.
8. Existing integer primary keys, foreign keys, wallet balances, payment flows, and settlement state are outside the scope.

## 3. Current dependencies and release gates

M043 implementation and execution remain blocked until all preconditions recorded in [issue #81](../../issues/81) have explicit outcomes:

| Gate | Current state | Required evidence |
|---|---|---|
| ADR 0024 | Proposed | Explicit accepted or revised decision recorded by reviewers |
| Object vocabulary and schema references | Draft review | Review outcome for the nine types, the three new draft schemas, and the `review_refs[]` deferral |
| M039–M042 ancestry | Reconciled on PR #82; PR remains draft/unmerged | Reviewed integration branch and accepted content-level reconciliation |
| Required CI | Unavailable / pre-runner failures previously observed | Executed, interpretable passing jobs for the exact integration head |
| Issuance feature flag | Must remain false | Configuration assertion and test |

A clean design or a valid report fixture does not satisfy these gates. The report schema may be reviewed now; the executable command must not be introduced as a claimed completed M043 implementation until the issue preconditions are satisfied.

## 4. Configured source inventory

The audit uses only the twelve fixed entries from `config/protocol-identifiers.php`. It must instantiate or inspect model classes only after validating that each configured class exists and extends Eloquent `Model`. It must never use a registry row's `subject_type` as a class name, table name, query fragment, or dynamic import.

| Subject code | Protocol type | Source table |
|---|---|---|
| `user_account` | `participant` | `users` |
| `merchant_account` | `participant` | `merchants` |
| `scan_reference` | `scan-reference` | `sanctum_scan_references` |
| `economic_resource` | `resource` | `sanctum_scan_resources` |
| `exchange_offer` | `exchange` | `sanctum_scan_exchanges` |
| `exchange_event` | `exchange-event` | `sanctum_scan_exchange_events` |
| `resource_provenance_event` | `exchange-event` | `sanctum_scan_provenance_events` |
| `payment_evidence` | `evidence` | `sanctum_scan_exchange_payment_evidence` |
| `dispute_evidence` | `evidence` | `sanctum_scan_exchange_dispute_evidence` |
| `exchange_dispute` | `dispute` | `sanctum_scan_exchange_disputes` |
| `independent_attestation` | `attestation` | `sanctum_scan_independent_attestations` |
| `verifier_institution` | `verifier-institution` | `sanctum_scan_verifier_institutions` |

The two participant source tables share one protocol object type; the two evidence source tables share another; the two event source tables share the event type. All twelve source codes remain distinct mapping namespaces. The `economic_resource` subject code maps to the `resource` object type; it is not a new protocol type.

## 5. Command contract

Recommended eventual command:

```bash
php artisan sanctum:protocol-identifiers:audit
php artisan sanctum:protocol-identifiers:audit --format=json
php artisan sanctum:protocol-identifiers:audit --format=json --output=storage/app/private/m043-registry-audit.json
```

- Default output is a concise human-readable aggregate table.
- `--format=json` emits the versioned report contract.
- `--output` writes only the sanitized report file; it must not write to the database.
- There is no `--apply`, `--backfill`, `--issue`, or repair mode. Such flags must be rejected, not silently ignored.
- The read-only audit may run in any environment after the M043 preconditions are cleared; it must not require fixture data or a production mutation confirmation.
- If `--output` is used, write only the aggregate report outside the public webroot with restrictive file permissions. Unsupported database drivers or an unresolvable connection topology produce a blocked/incomplete report and a non-zero exit code.

The command is not being added in this design-only step.

## 6. Execution architecture

Implement as small, independently testable services:

1. **Inventory loader** — reads the twelve fixed configured subject entries and validates the model class, expected object type, table, primary-key name and connection.
2. **Connection preflight** — verifies that all source models and the registry table can be audited on the same supported database connection. A registry that is absent from a configured subject connection is a blocker. Do not attempt cross-database reconciliation in v1.
3. **Read-only snapshot** — opens one consistent read transaction for the common connection; all queries in one report use that snapshot. On MySQL, set the next transaction to `READ ONLY` before beginning it; on SQLite, enable connection-level `PRAGMA query_only=ON` for the audit and restore the prior setting in a `finally` block. Reject an already-open/ambient transaction. On unsupported engines or multi-connection topologies, fail closed. Do not issue schema-changing statements or lock mutations.
4. **Constraint inspector** — checks the two required uniqueness constraints: global `protocol_id` and `(subject_type, subject_id)`. Use driver-specific metadata reads for SQLite and MySQL; an unknown metadata response is `unknown`, not `present`.
5. **Registry auditor** — reads registry rows and validates the type allowlist, URN profile, type-segment agreement, retirement state, uniqueness groups, and source existence.
6. **Source reconciler** — for each allowlisted subject, compares raw physical source-row counts with resolver-visible counts, active/retired mapping counts, and missing mappings. It must respect the configured Eloquent model's global scopes when determining resolver visibility.
7. **Dry-run classifier** — classifies missing mappings as structurally mappable, excluded, or blocked. It never calls `ProtocolIdentifierService::issueFor()`, `retireFor()`, `ProtocolIdentifierProfile::format()`, or a UUID generator.
8. **Report builder** — emits the sanitized versioned report with stable ordering.
9. **Console renderer** — renders counts and finding codes only; it must not add raw model attributes to console output.

Do not place database logic in the console command. The auditor and planner should be callable in tests without Artisan.

## 7. Audit reconciliation rules

### 7.1 Configuration and source checks

- Verify the twelve expected subject codes exist exactly once in configuration.
- Verify each class exists, extends Eloquent `Model`, and declares a non-empty table and primary-key name.
- Verify each source table exists and is queryable.
- Verify all configured source models and the registry table resolve to the same supported connection in v1.
- Count physical source rows without selecting sensitive attributes.
- Count resolver-visible rows using the configured model query so soft-delete/global-scope exclusions are visible.
- A source table or configured class that cannot be inspected is a blocker, not an empty source.

### 7.2 Registry checks

For every registry row:

- `subject_type` must be one of the twelve configured codes.
- `subject_id` must be a strictly positive integer; zero and any malformed/non-integer representation is a finding.
- `object_type` must equal the configured object type for that code.
- `protocol_id` must pass the strict UUIDv4 URN parser and its parsed type must equal `object_type`.
- `retired_at = null` is active; non-null is retired. Retired mappings remain reserved and are never candidates for reissue.
- A retirement timestamp earlier than the mapping's `created_at` is an invalid retirement state and blocks the affected mapping.
- An active mapping whose physical source row is missing is an orphan and blocks the affected subject code.
- A retired mapping whose physical source is missing is reported separately; it is not silently removed because retained history is expected.
- A physical subject that exists but is not visible to the configured Eloquent query is a resolver-scope finding. Do not treat it as safely resolvable.
- Detect duplicate `protocol_id` and duplicate `(subject_type, subject_id)` groups even though the migration is intended to prevent them. Separately inspect the actual database unique indexes; never infer a constraint from expected migration source alone.

### 7.3 Finding severity

| Finding class | Severity | Default disposition |
|---|---|---|
| Missing registry or source table, invalid model config, unsupported connection | blocker | blocked |
| Unknown subject code, unsupported type, non-positive subject key, malformed URN, URN/object type mismatch, invalid retirement timestamp | error | blocked |
| Duplicate mapping, active orphan, unresolved active subject, missing unique index | error | blocked |
| Retired mapping | informational | retained; never reissued |
| Retired mapping with missing source | warning | review; preserve historical mapping |
| Source not visible through the configured model scope | warning/error | excluded or blocked pending review |
| ADR/schema/CI gate incomplete | blocker | all structural candidates blocked |

Finding codes and remediation codes are controlled values in the report schema. The report does not contain raw database values or exception messages.

## 8. Backfill dry-run classification

For each configured subject code:

- **Unmapped source:** a physical source row with no registry row for its `(subject_type, subject_id)`.
- **Structurally mappable:** an unmapped source that is visible through the configured model query, has a valid positive-integer key, maps to an allowed object type, and is on the supported registry connection.
- **Excluded:** unmapped source rows intentionally outside the resolvable model scope or otherwise explicitly excluded by a reviewed rule. Every exclusion must have a counted reason; no silent skip.
- **Blocked:** structurally mappable rows held by unresolved ADR/schema/CI/connection/constraint/integrity gates.

Never use the word “eligible” in the planner output. M043 can identify structural candidates; it cannot approve or execute allocation. `allocation_authorized`, `backfill_executed`, `protocol_identifiers_generated`, and all registry mutation counters remain false/zero.

## 9. JSON report contract

The versioned report contract is deliberately aggregate-only:

- report version and report type;
- start/end timestamps, duration, supported driver and connection topology;
- ADR, schema, mainline and CI gate states;
- registry row totals, active/retired totals, non-positive subject-key and invalid-retirement counts, integrity counts and unique-index status;
- one aggregate row for each of the twelve subject codes;
- controlled finding codes, severity, count, disposition and remediation;
- dry-run structural candidate, blocked and excluded counts;
- explicit zero allocation/backfill/mutation counters;
- a summary status and total counts.

All objects use `additionalProperties: false`. The schema has no field for raw protocol identifiers, internal primary keys, personal data, QR material, evidence contents, table row payloads, or free-form database error text.

Ordering is deterministic: source summaries follow the config allowlist order; findings sort by severity (blocker, error, warning, info), then finding code, then subject code. The only deliberately variable values are run timestamps and duration. If stable machine diffs are needed, consumers may omit the `run` object before comparing reports; the producer must not falsify timestamps to make runs identical.

The report's `example_only: true` fixture contains zeroed synthetic counters and must never be presented as a real audit.

## 10. Verification design

### Unit tests

- Configuration loader rejects duplicate/missing codes, unknown object types, non-model classes and invalid table metadata.
- Classifier tests every one of the twelve configured subject codes and shared object-type groups.
- Report builder emits deterministic key/value ordering and validates against the report JSON Schema.
- Negative JSON fixtures prove that wrong subject/object-type pairs, missing configured subject rows, and attempted raw protocol-ID fields are rejected by the schema.
- Finding serializer cannot accept arbitrary database text or model attributes.

### Database feature tests (SQLite and MySQL)

- Empty registry with all source tables present.
- Populated, valid registry rows for all twelve subject codes.
- Unmapped source rows for every subject code.
- Unknown registry subject code and unsupported object type.
- Malformed URN and URN/object-type mismatch.
- Active orphan and retired orphan (reported separately).
- Duplicate protocol ID and duplicate subject-pair groups (use a test table without the corresponding index or a dedicated auditor fixture; do not weaken production migration constraints).
- Missing protocol-ID unique index and missing subject-pair unique index.
- Physical row present but hidden by the configured model global scope.
- Unsupported driver and multiple-connection configuration.
- Repeated run produces the same counts/findings apart from run metadata.
- SQL query listener observes no INSERT, UPDATE, DELETE, REPLACE, TRUNCATE, ALTER, CREATE or DROP statements.
- MySQL tests prove the audit connection is inside a read-only transaction; SQLite tests prove `query_only` is enabled during the audit and restored afterward.
- Full table snapshots before and after remain unchanged; tests compare source and registry rows, not only row counts.
- `ProtocolIdentifierService` allocation/retirement methods and UUID generation are never invoked.

### Exit codes

- `0`: audit complete; no blocking integrity findings. This is not approval to issue IDs.
- `1`: audit completed with one or more blocker/error findings.
- `2`: audit incomplete due unsupported driver, missing source/registry table, invalid configuration or failed snapshot.
- The console must print the same summary status used in the JSON report.

### Required execution evidence

The command is not verified until all targeted tests pass locally on SQLite and MySQL, the report validates against its JSON Schema, SQL-write instrumentation proves zero writes, and the required GitHub Actions jobs execute and pass on the exact integration head. Pre-runner failures do not satisfy verification.

## 11. Deliberate non-goals

M043 does not perform production backfill, generate or reserve identifiers, enable feature flags, create model observers, make protocol endpoints, add QR resolver support, link participant accounts, resolve evidence truth, issue attestations, change payment settlement, update wallets, or implement claims.

## 12. Acceptance checklist

- [ ] ADR 0024 has an explicit accepted/revised review outcome.
- [ ] Nine object types, the `review_refs[]` deferral, and the three draft schemas are explicitly reviewed.
- [ ] PR #82's content-level M039–M042 integration receives review.
- [ ] Required GitHub Actions jobs execute successfully on the exact head.
- [ ] SQLite/MySQL read-only transaction and metadata adapters are verified.
- [ ] Audit and planner services are implemented with aggregate-only reporting.
- [ ] JSON report conforms to the versioned schema.
- [ ] All integrity, classification, privacy and zero-write tests pass.
- [ ] Feature flag remains false; no backfill, issuance, API or payment changes are introduced.
