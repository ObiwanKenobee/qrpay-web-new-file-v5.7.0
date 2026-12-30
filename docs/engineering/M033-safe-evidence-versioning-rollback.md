# M033 — Fail-safe Payment Evidence Versioning Rollback

**Status:** Implemented on branch; automated execution pending
**Date:** 2026-12-02
**Depends on:** ADR 0018 (payment evidence versioning), ADR 0019 (evidence-version-bound decisions)
**Base:** `main`
**Branch:** `engineering/m033-safe-evidence-versioning-rollback`

## Problem

ADR 0018 correctly prohibits rolling back the versioned payment-evidence schema when an exchange has more than one immutable evidence row. The previous migration attempted to drop the self-reference foreign key before recreating the single-column unique key. If the unique-key operation failed because version history existed, schema statements executed earlier in the rollback could already have been committed by the database.

A migration refusal must occur before the first schema mutation.

## Decision and implementation

The versioning migration's `down()` method now:

1. Groups payment-evidence rows by `exchange_id` and locates an exchange with more than one row.
2. Throws a `LogicException` containing the conflicting exchange ID when such a history exists.
3. Performs no schema operation before that preflight succeeds.
4. Retains the existing rollback order for the safe case, when each exchange has at most one evidence row.

No evidence rows are updated or deleted. The migration's `up()` path and application behavior are unchanged. A forward migration is required once an exchange has multiple versions.

## Regression coverage

`PaymentEvidenceVersioningMigrationTest` now covers:

- Successful rollback with one evidence version, while preserving the evidence row.
- Refusal when two versions exist for one exchange.
- Preservation after refusal of both immutable rows, version order, supersession link, composite unique index, and self-reference foreign key.

## Scope

- No new migration, table, dependency, route, controller, or payment behavior.
- No changes to wallet tables or money movement.
- No weakening of the append-only evidence contract.
- No Atlas Care implementation or data collection.

## Verification status

The PHPUnit cases are authored but have **not been executed in this change session**. The repository's required GitHub Actions workflow is still failing before runner allocation: the latest inspected run reports `runner_id: 0`, empty runner names, and zero job steps. This is an infrastructure blocker, not evidence of an application/test failure. Do not merge until both required jobs execute on the exact PR head and pass.

Recommended local verification:

```bash
vendor/bin/phpunit tests/Feature/SanctumScan/PaymentEvidenceVersioningMigrationTest.php
composer check
```

The MySQL workflow remains the authoritative migration compatibility check.
