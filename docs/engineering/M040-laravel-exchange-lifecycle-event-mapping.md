# M040 — Laravel Exchange Lifecycle Event Mapping

**Status:** Implemented as a proposed mapping contract; review and execution pending  
**Date:** 2026-12-02  
**Scope:** Reference implementation exchange lifecycle event vocabulary and protocol projection mapping  
**Protocol version:** Draft 0.1.0 (unchanged)

## Objective

Make the translation from Laravel's internal exchange lifecycle events to the protocol's canonical event vocabulary explicit, testable, and fail-closed.

## Repository finding

The implementation records internal names such as `offer_issued`, `offer_accepted`, `dispatch_declared`, and `receipt_confirmed`. The protocol schema instead defines namespaced values such as `exchange.offer_issued`, `exchange.accepted`, `exchange.dispatched`, and `exchange.received`.

The implementation also records internal actor guards (`merchant_api`, `api`, `system`) and declaration statuses (`merchant_declared`, `buyer_declared`, `system_recorded`). These are not protocol values. M040 records the translation without changing runtime persistence.

## Changes

- Add a machine-readable mapping for all eight current Laravel lifecycle event types.
- Map eight internal event types to seven protocol event types. Merchant cancellation and system withdrawal share `exchange.cancelled` but retain their distinct actor and description.
- Map merchant and buyer declarations to `participant_declared`; system records remain `system_recorded`.
- Preserve `occurred_at` as nullable and map platform `created_at` to `recorded_at`.
- Add a standard-library Python validator that checks mapping values against the existing protocol event and common schemas.
- Have the validator scan application PHP source for literal lifecycle event recorder calls and fail if source vocabulary drifts from the mapping.
- Add proposed ADR 0027, a mapping README, and a protocol specification section.
- Add the mapping check to the existing protocol schema validation entry point.

## Identifier and privacy boundaries

- The mapping is not a serializer and does not expose numeric Laravel IDs.
- Durable event, exchange, and participant protocol IDs remain blocked on acceptance and implementation of ADR 0024.
- Missing protocol identifiers MUST fail closed. No integer-to-string fallback or read-time identifier creation is permitted.
- System actors have no participant ID.
- Event data remains subject to authorization and data minimisation. This mapping grants no public disclosure right.
- Only the exchange lifecycle event family is covered. Payment, settlement, dispute, evidence and verifier events require separate mapping work.

## Verification

The validator uses only Python's standard library. Source inspection confirms the current eight literal lifecycle recorder calls and their proposed mapping. The validator and AJV suite have **not** been executed in this work session, and GitHub Actions remains disabled or unavailable. No automated conformance pass is claimed.

Run independently:

```bash
python3 tools/validate-exchange-lifecycle-event-map.py
```

Run with the Draft 2020-12 protocol schema suite:

```bash
npm install --global ajv-cli@5.0.0 ajv-formats@3.0.1
bash tools/validate-protocol-schemas.sh
```

## Acceptance criteria

- [ ] ADR 0027 accepted or revised.
- [ ] The mapping validator executes successfully in a checked-out repository.
- [ ] Every lifecycle recorder event in application source has exactly one mapping.
- [ ] Every canonical event/actor/role/claim class is permitted by its protocol schema.
- [ ] The identifier registry decision is accepted before a serializer or protocol event endpoint is implemented.
- [ ] Independent review confirms the two distinct causes of `exchange.cancelled` remain distinguishable.
