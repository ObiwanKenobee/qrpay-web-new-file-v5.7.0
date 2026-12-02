# M035 — Resource Registration Transaction Boundary

**Status:** Implemented in a pull request; execution verification pending  
**Date:** 2026-12-02  
**Depends on:** M033 claim contract review; M034 resource readiness audit  
**Implementation:** \`App\Services\SanctumScan\ResourceRegistrationManager\`

## 1. Objective

Move resource creation and its initial provenance/scan-reference writes out of the HTTP controller into one transaction-owning domain service.

This creates a single, testable write boundary where claim persistence can later be integrated without scattering claim creation across controller code. It does not implement claim persistence before ADR 0025 and the identifier profile are accepted.

## 2. Audited resource lifecycle surface

The route audit found the resource endpoints in \`routes/api/merchant_api.php\`, registered under the merchant API group, account-status and two-factor middleware, and a 10-per-minute throttle. Creation and scan-reference rotation additionally require the KYC middleware.

| Operation | Existing behaviour | M035 treatment |
|---|---|---|
| List resources | Read-only, merchant-scoped query | Unchanged |
| Create resource | Controller transaction creates resource, registration event, optional origin event, and scan reference | Extracted into \`ResourceRegistrationManager\` |
| Rotate scan reference | Transaction revokes active references and issues a replacement | Unchanged |
| Archive resource | Transaction archives resource, revokes active references, and records an archive event | Unchanged |
| Create exchange offer | Locks and reads an owned, published resource; snapshots resource and quantity terms onto an exchange | Read-only with respect to the resource; unchanged |
| Public scan resolve | Reads reference/resource and projects public fields | Read-only; unchanged |

The write-path review covered the registered merchant resource routes, resource controller, exchange controller, resolver, issuer, resource/event models and their migrations. No other direct resource-row mutation was identified in those reviewed paths. This is a source audit of the reviewed surface, not a proof against arbitrary raw SQL or future unreviewed code.

## 3. Change

\`ResourceRegistrationManager::register()\` now owns a single database transaction containing:

1. resource row creation;
2. \`resource_registered\` event creation;
3. optional \`origin_declared\` event creation;
4. opaque scan-reference issuance and hash persistence.

The merchant model is passed from the authenticated \`merchant_api\` guard. The service sets \`merchant_id\` from that model and does not accept a caller-selected owner identity.

The controller remains responsible for request validation, deriving expiry from the validated request, and rendering the existing QR/API response. The service returns the created resource and issued reference record to the controller.

## 4. Atomicity invariant

If any operation in the registration transaction fails, no partial resource, initial provenance event, or scan-reference row may remain.

A new feature test injects a scan-reference issuance failure after resource and provenance writes have occurred, then asserts that the transaction rolls all three persistence areas back.

The existing successful endpoint test continues to assert:

- public scan URL and QR response shape;
- authenticated merchant ownership despite a spoofed \`merchant_id\` request field;
- initial registration and origin event records;
- public declaration labelling and quantity/unit disclosure behaviour.

## 5. Non-goals

- No claim table, model, claim schema or claim identifier.
- No change to ADR 0024 or proposed ADR 0025.
- No change to resource fields, public scan representation, route contract or middleware.
- No change to rotation or archive behaviour.
- No evidence access, measurement, signature, trusted timestamp or verifier workflow.
- No payment, wallet or settlement change.

## 6. Verification requirements

Before merge, run PHP lint, Pint, the focused \`EconomicResourceRegistryTest\`, the full suite and the required MySQL migration/concurrency gates. GitHub Actions issue #21 has repeatedly produced pre-runner failures with \`runner_id=0\` and zero steps. Such a run is not evidence of application test results.

M035 must not be marked Verified until the tests execute and pass on an allocated runner or an explicitly approved equivalent validation environment is recorded.
