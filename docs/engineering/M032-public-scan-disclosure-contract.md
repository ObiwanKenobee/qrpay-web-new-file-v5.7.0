# M032 — Public Scan Disclosure Contract Alignment

**Status:** Implemented on a review branch; pending automated verification  
**Prepared:** 2026-12-02  
**Scope:** Economic-resource public scan documentation and disclosure regression tests  
**Runtime behaviour:** Unchanged

## 1. Finding

The resource API documentation described `quantity` and `unit` as merchant-private and said they were excluded from public scan responses. The current implementation and tests do the opposite:

- The scan page renders both fields as **Declared quantity**.
- The JSON resolver returns them under `data.resource.details` when supplied.
- The economic-resource schema includes a quantity claim.
- The feature test already asserts that an agricultural batch's quantity and unit are publicly returned.

This was a contract/documentation mismatch. The milestone does not silently change established public behaviour.

## 2. Decision

For the current product and agricultural-batch registry, a quantity is a public publisher declaration when both quantity and unit are supplied.

- Human display must label it **Declared quantity**.
- Machine-readable output remains under `data.resource.details.quantity` and `data.resource.details.unit`.
- The surrounding provenance status remains `merchant_declared`.
- This does not establish independent measurement, verified stock, ownership, quality, delivery or settlement.
- Confidential stock, reserve or internal operational quantities must not be placed in these public fields. A future private inventory capability requires a separate access-controlled model.

## 3. Regression coverage

The agricultural-batch scan test now asserts:
- Public quantity and unit are returned.
- The claim remains labelled `merchant_declared`.
- Internal resource, merchant and reference identifiers are absent.
- The plaintext scan token and stored token hash do not appear in the public response body.

The existing page assertion continues to require the visible **Declared quantity** label.

## 4. Scope and non-goals

No database migration, controller behaviour, resolver output shape, protocol identifier, payment operation, authentication policy or QR lifecycle change is introduced. No new quantity or inventory API is created.

## 5. Verification status

Source changes and fixture-level expectations are reviewed. The PHPUnit test has not been executed in hosted CI because GitHub Actions still fails before runner allocation, tracked in [issue #21](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/issues/21). No passing result is claimed.

Before merge, run the focused `EconomicResourceRegistryTest`, the Sanctum Scan feature suite and the full test suite on a working runner.
