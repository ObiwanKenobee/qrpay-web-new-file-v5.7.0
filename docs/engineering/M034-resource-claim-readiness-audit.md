# M034 — Resource Claim Readiness Audit

**Status:** Implemented in a pull request; execution verification pending  
**Date:** 2026-12-02  
**Command:** `sanctum-scan:audit-resource-claims`  
**Related:** M033 — Claim-Level Provenance Integrity; proposed ADR 0025

## 1. Objective

Provide a bounded, read-only report of the current resource data and legacy provenance-event coverage before designing or running a claim backfill.

M034 does not create claims, rewrite records, decide whether a statement is true, or depend on an accepted protocol identifier profile. It measures the data that exists today.

## 2. Command

Run the audit with the default chunk size:

```bash
php artisan sanctum-scan:audit-resource-claims
```

Emit aggregate JSON for capture or comparison:

```bash
php artisan sanctum-scan:audit-resource-claims --json
```

Use a bounded chunk size when necessary:

```bash
php artisan sanctum-scan:audit-resource-claims --chunk=250 --json
```

The accepted range is 1–5000 resource rows per batch. Invalid values fail before the scan begins.

## 3. Reported measures

| Measure | Meaning |
|---|---|
| Resources scanned | All resource records inspected, regardless of publication status |
| Resource registration event | Resources with at least one `resource_registered` event |
| Provenance event rows | Total existing resource-level provenance events inspected |
| Origin value | Resources with a non-empty `origin_label` |
| Exact legacy origin candidate | An `origin_declared` event has `merchant_declared` status and an exactly matching `location_label` |
| Owner actor match | At least one exact origin candidate was recorded by `merchant_api` with the same local account ID as the resource owner |
| Harvest date | Resources with an existing `occurred_on` value |
| Harvest-date typed binding gap | Existing harvest-date values without a typed claim relationship in the current event model |
| Quantity value / unit | Presence of each half of the quantity pair |
| Complete quantity pair | Both a quantity value and non-empty unit exist |
| Partial quantity pair | Only one half of the quantity pair exists |
| Complete quantity binding gap | Complete quantity pairs without a typed claim relationship in the current event model |

The report contains aggregates only. It does not print origin values, resource IDs, merchant IDs, actor IDs, reference tokens, or evidence metadata.

## 4. Interpretation rules

### 4.1 Origin event candidates

An exact origin match is a legacy correlation candidate only. It is not a claim record, proof of authorship, independent evidence, or verification.

An owner actor match means only that the existing local recorder guard/account fields match the current resource owner account. It does not prove legal identity, delegated authority, or the truth of the declared location.

Whitespace and text must match exactly after trimming the resource label for comparison. The audit does not use fuzzy matching.

### 4.2 Harvest date

The current provenance-event table has no typed field/value relationship for harvest dates. The audit reports the gap rather than interpreting a generic event timestamp or statement as proof of a date.

### 4.3 Quantity

Quantity and unit are treated together. A value without a unit, or a unit without a value, is counted as a partial pair and must not be promoted as a complete quantity claim.

The audit does not invent units or infer them from category, description, or historical free text.

### 4.4 No historical reconstruction

This command does not create missing events or claim records. It does not infer the date a field was asserted from the resource's `created_at`, the event's `created_at`, or `occurred_at`. It also does not upgrade a declaration to a reviewed or independently attested state.

## 5. Operational and safety properties

- Read-only Eloquent queries; no inserts, updates, deletes, schema changes, or external calls.
- Keyset chunking by the resource primary key.
- Related provenance events are fetched per chunk rather than one query per resource.
- Aggregate output avoids exposing source values and local actor identifiers.
- JSON output is machine-readable and has an explicit `read_only` mode.
- No public route, API response, scan page, or protocol schema is changed.

The report is a point-in-time operational audit, not a transactionally consistent snapshot across all resources and events under concurrent writes. Run it during a quiet period or repeat it and compare results before using it to plan a backfill.

## 6. Verification plan

The feature test covers:

1. chunked traversal with a chunk size of one;
2. exact origin-event correlation;
3. matching and non-matching local owner actor attribution;
4. harvest date and quantity binding-gap counts;
5. complete and partial quantity/unit pairs;
6. absence of raw origin values and actor identifiers from JSON output;
7. rejection of invalid chunk sizes.

Required repository gates remain PHP lint, Pint, the focused Sanctum Scan feature test, full PHPUnit suite, and the required MySQL migration/concurrency checks. GitHub Actions issue #21 remains a known runner-allocation blocker; an unexecuted job is neither a pass nor an application test failure.

## 7. Explicit non-goals

- No claim persistence table or migration.
- No protocol object identifiers or changes to ADR 0024.
- No schema package version change.
- No new provenance events or historical backfill.
- No review or attestation workflow.
- No public scan disclosure change.
- No evidence file access or exposure.

M034 prepares measured legacy data for the later M035 claim persistence design and implementation. It does not make M033's proposed claim model a production capability.
