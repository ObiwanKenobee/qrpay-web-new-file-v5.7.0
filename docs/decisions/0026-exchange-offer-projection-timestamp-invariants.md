# ADR 0026 — Exchange Offer Projection Timestamp Invariants

**Status:** Proposed; protocol review required  
**Date:** 2026-12-02  
**Scope:** Sanctum Scan protocol v0.1.0 draft exchange-offer representation

## Context

The exchange-offer schema represents both a current lifecycle status and optional timestamps for acceptance, decline, dispatch, receipt and cancellation. The lifecycle specification already distinguishes the states and permits only these transitions:

`offered → accepted → dispatched → received`

with pre-acceptance alternative outcomes `declined`, `cancelled`, and `expired`.

Before this decision, the schema constrained timestamp formats but did not ensure that a projection in status `received` included the timestamps for acceptance and dispatch, or that an `expired` projection had an expiry timestamp. It could therefore accept structurally valid snapshots that contradicted the documented lifecycle.

The issue is limited to protocol representation consistency. It does not define a new exchange state machine, actor permission model, financial state, or event store.

## Decision

The following schema constraints are proposed:

1. Each completed lifecycle transition state MUST carry its non-null transition timestamp.
2. A state MUST NOT carry a non-null timestamp for a mutually exclusive or not-yet-reached transition.
3. `dispatched` and `received` projections MUST retain the timestamps of their required predecessor transitions.
4. `expired` projections MUST include a non-null `expires_at` deadline. The actual expiry determination remains an event-history fact; `expires_at` is not an event-occurrence timestamp.
5. `cancelled` and `expired` remain pre-acceptance outcomes under the current documented lifecycle. A post-acceptance cancellation requires a separate decision and a new lifecycle rule.
6. A timestamp not applicable to a projection MAY be omitted or set to null.

The proposed rules are encoded in the Draft 2020-12 `exchange-offer.schema.json` using conditional requirements. Positive fixtures cover all seven states; negative fixtures cover missing or contradictory timestamps.

## Consequences and limitations

If accepted, these constraints make state snapshots more internally coherent and allow independent implementations to reject contradictory representations.

They do not:
- prove that a real-world action happened;
- prove actor identity, authority or consent;
- validate chronological ordering between arbitrary timestamp values;
- prove that an expiry time is in the past;
- replace append-only exchange events;
- define payment evidence or financial settlement;
- change Laravel persistence or current HTTP response shapes.

JSON Schema checks field presence and value formats. Runtime services and event-history validation MUST continue to enforce actor authority, transition order, expiry evaluation, concurrency and atomicity.

The schema package remains draft v0.1.0 while this proposal is under review. No v0.2.0 or stable protocol release is created by this ADR.
