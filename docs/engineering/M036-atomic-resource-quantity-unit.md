# M036 — Atomic Resource Quantity and Unit

**Status:** Implemented in a pull request; execution verification pending  
**Date:** 2026-12-02  
**Related:** M033 claim-level provenance; M034 resource readiness audit; M035 registration transaction boundary

## 1. Objective

Enforce one semantic invariant on new resource registrations: a quantity and its unit are one pair. A quantity without a unit, or a unit without a quantity, must not be accepted as a complete resource declaration.

This is a narrow validation correction to the existing HTTP contract. It does not introduce claim persistence or change historical records.

## 2. Repository evidence

The resource table stores \`quantity\` and \`unit\` in separate nullable columns. The merchant resource endpoint previously validated them independently:

- \`quantity\`: nullable numeric value;
- \`unit\`: nullable string.

That allowed partial combinations to pass request validation. The public scan projection displays quantity only when both fields are populated for products, while agricultural-batch output can contain each field independently. This creates ambiguity for readers and later claim backfill.

The exchange-offer endpoint already requires a unit for the offer's own quantity. M036 applies the same pair discipline to registered resource quantity values.

## 3. Change

The merchant resource registration validator now applies reciprocal Laravel \`required_with\` rules:

- a supplied \`unit\` requires \`quantity\`;
- a supplied \`quantity\` requires \`unit\`.

Both fields remain optional when neither is supplied. Existing numeric minimum/maximum and unit length constraints are unchanged.

## 4. Compatibility

- Valid submissions with both fields continue to work.
- Valid submissions with neither field continue to work.
- New partial submissions receive the existing HTTP 422 \`validation_failed\` response.
- Existing database rows are not modified or rejected by this request-layer change.
- No public scan response, database schema, protocol schema, route, middleware, payment or exchange lifecycle is changed.

This validation does not prove that a quantity is accurate or that a unit belongs to a standard measurement ontology. It only ensures the pair is structurally complete.

## 5. Tests

A feature test submits:
1. quantity without unit;
2. unit without quantity.

Both must return 422, and neither request may leave a resource, provenance event or scan-reference row behind.

The existing successful agricultural-batch registration test continues to cover a complete quantity/unit pair. It is not replaced by this negative test.

## 6. Verification

The focused \`EconomicResourceRegistryTest\`, PHP lint, Pint, full PHPUnit suite and required MySQL gates must execute and pass before the change is verified. The hosted runner-allocation issue remains tracked in issue #21. A job that never receives a runner is not an application test result.

## 7. Non-goals

- No claim model, claim table or claim identifier.
- No measurement validation or unit ontology.
- No historical cleanup or automatic unit inference.
- No changes to product, agricultural, evidence or settlement semantics beyond this pair validation.
