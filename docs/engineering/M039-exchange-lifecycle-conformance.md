# M039 — Exchange Lifecycle Conformance

**Status:** Implemented on feature branch; proposed ADR and verification pending  
**Date:** 2026-12-02  
**Scope:** Draft protocol exchange-offer schema and conformance fixtures  
**Base protocol version:** 0.1.0 (draft; unchanged)

## Objective

Ensure that an exchange-offer's current status cannot contradict its lifecycle timestamps in a protocol representation.

## Changes

- Add state-specific conditional rules to `exchange-offer.schema.json`.
- Require the current state's timestamp and all predecessor timestamps for `dispatched` and `received`.
- Require a non-null expiry deadline (`expires_at`) for `expired`; the event history, not this field, records when the expiry determination was recorded.
- Reject contradictory timestamps for mutually exclusive or not-yet-reached states.
- Add positive schema fixtures for accepted, declined, dispatched, received, cancelled and expired offers.
- Add negative fixtures for absent and contradictory timestamp combinations.
- Extend `tools/validate-protocol-schemas.sh` to run all new positive and negative cases.
- Add proposed ADR 0026 and document the snapshot requirements in the protocol specification and schema-package README.

## Trust and compatibility boundaries

- A schema-valid snapshot is not proof that the event happened or that its actor was authorised.
- The event history remains authoritative for actor attribution and recorded action history.
- JSON Schema does not compare event-time chronology or evaluate whether `expires_at` is in the past.
- The current cancellation and expiry semantics remain pre-acceptance. Post-acceptance cancellation is not introduced.
- No runtime Laravel code, database schema, API response or payment behaviour changes.
- ADR 0024 remains proposed; no protocol identifiers are minted.
- ADR 0025 remains proposed; no claim persistence is introduced.

The protocol and schema package remain draft v0.1.0. This milestone does not declare or tag v0.2.0.

## Verification

Source review confirms that the schema's conditional constraints and the validator's fixture loop are present. The repository's GitHub Actions jobs are currently disabled or failing during startup, and the current work environment cannot clone the repository to run AJV locally. Therefore, no successful schema-validation or application-test result is claimed.

Run the local schema gate when AJV CLI 5.0.0 and ajv-formats 3.0.1 are available:

```bash
npm install --global ajv-cli@5.0.0 ajv-formats@3.0.1
bash tools/validate-protocol-schemas.sh
```

Reviewers should inspect every state fixture and execute the script before accepting ADR 0026 or treating this contract as verified.

## Acceptance criteria

- [ ] ADR 0026 accepted or revised.
- [ ] All seven valid state fixtures pass Draft 2020-12 validation.
- [ ] All invalid timestamp fixtures are rejected.
- [ ] Existing positive and negative schema fixtures still behave as expected.
- [ ] Independent reviewers confirm pre-acceptance cancellation/expiry semantics.
- [ ] Local and hosted schema conformance checks execute successfully when CI is restored.
