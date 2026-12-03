# M037 — Provenance Event Integrity

**Status:** Implemented in pull request; pending review and executable verification  
**Scope:** Existing Laravel resource provenance events  
**Depends on:** Current resource and provenance-event persistence; does not depend on proposed claim persistence

## Objective

Make the existing public provenance timeline deterministic and protect the meaning of its actor and temporal fields.

The current resolver returns both `occurred_at` and `recorded_at`. These fields express different facts:

- `occurred_at` is the time an underlying event is asserted to have happened.
- `created_at` (serialized as `recorded_at`) is when the platform recorded the provenance event.

A merchant-declared harvest date is stored on the resource as `occurred_on`; it is not, by itself, an exact timestamp for a provenance event.

## Changes

- Order resource provenance events by `created_at`, then by persistent event `id` as a deterministic tie-breaker.
- Add a regression test proving request-body actor and verification fields cannot override the authenticated merchant attribution during resource registration.
- Assert that the registration and origin declaration events remain `merchant_declared`, identify the authenticated `merchant_api` actor, and receive a platform record time.
- Assert that a supplied resource harvest date remains distinct from the event's `occurred_at`; the system must not fabricate an event timestamp from a date-only resource field.
- Assert that resource archive provenance is attributed to the authenticated merchant and retains the same temporal distinction.

## Invariants

1. The authenticated merchant context—not caller-supplied `merchant_id`, `recorded_by_guard`, or `recorded_by_id` fields—determines the actor recorded for merchant API lifecycle events.
2. A platform-recorded event timestamp does not establish when the underlying real-world event occurred.
3. A merchant declaration remains a declaration; it is not upgraded to institutional verification or independent certification by caller-supplied fields.
4. Equal record timestamps must still produce a repeatable event sequence.

## Scope boundaries

This milestone does not add claim records, claim IDs, evidence binding, institutional attestations, signatures, trusted timestamps, identity verification, payment execution, database migrations, or public response fields.

ADR 0024 and ADR 0025 remain proposals. M037 does not imply their acceptance and does not authorize claim persistence or protocol identifier minting.

## Verification

Source review confirms the relationship ordering and regression assertions are present. The automated tests have **not** been executed successfully in the current hosted CI environment. GitHub Actions runner allocation remains blocked before job steps begin and is tracked in [issue #21](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/issues/21).

Do not treat this PR as test-passing or merge it until the focused Sanctum Scan feature tests and the required wider verification gates execute on a real runner and pass.
