# M-DOC-005 — API contract testing and developer tooling

**Status:** In review  
**Date:** 2026-12-27  
**Scope:** Selected route contract tests, a deterministic API route manifest exporter, CI artifact publication and contributor guidance.

## Objective

Move the M-DOC-004 API catalogue from a prose-only route inventory toward repeatable verification of the most important route boundaries. This milestone tests route declarations and makes the registered API surface inspectable without pretending that route metadata is a complete request/response contract.

## Changes

### Tests

- Added tests/Feature/ApiRouteContractTest.php.
- Corrected tests/Feature/RouteRegistryTest.php to reference the current public scan route name, sanctum.scan.resolve, instead of the obsolete sanctum.scan.public identifier.
- Added assertions covering:
  - Public Sanctum Scan resolver method, URI, controller, throttle declaration and absence of actor Passport guards.
  - User, merchant and agent login route separation.
  - User, merchant and agent dashboard guard, account-status and 2FA middleware boundaries.
  - QRPay sandbox/production token and payment-create route families, separate from application Passport guards.
  - Session, role and admin 2FA middleware on selected admin Sanctum JSON operations.

### Developer tooling

- Added tools/export-api-route-manifest.php.
- The exporter emits deterministic JSON for selected API, developer checkout, global callback, payment-link callback and Sanctum admin route surfaces.
- It supports stdout, --output=PATH and --check=PATH modes.
- The manifest includes surface classification, methods, URI, route name, controller/action and declared middleware aliases.

### CI

- Updated .github/workflows/sanctum-scan-php-lint.yml.
- The MySQL route-registry job exports the API route manifest after migration and route-introspection setup, then uploads it as a workflow artifact for review.
- Existing full PHPUnit, MySQL migration/concurrency and protocol schema gates remain in place.

### Documentation

- Added docs/api/CONTRACT_TESTING.md.
- Updated docs/api/README.md and docs/README.md with the new test/tooling guide.

## Findings and limitations

1. The public resolver is currently named sanctum.scan.resolve. The former route registry test expected sanctum.scan.public; this stale expectation is corrected.
2. Application API credentials remain separated by user, merchant and agent Passport guards. The QRPay developer API uses its separate client credential and temporary access-token flow.
3. Selected admin Sanctum JSON operations remain behind the browser/session admin security middleware group.
4. The route manifest is a route inventory, not OpenAPI. It contains no inferred request/response schemas, provider signature rules, runtime permission outcomes or financial settlement guarantees.
5. The shared Tests\TestCase disables rate-limiting middleware by default. The new tests verify declared throttle middleware, not actual HTTP 429 enforcement. Rate-limit integration tests need an explicitly enabled isolated limiter.
6. The manifest exporter does not commit a baseline. A snapshot must be reviewed before adoption; otherwise a generated file could legitimise every currently registered legacy route.
7. No runtime controllers, routes, middleware, models, migrations, payment flows or provider callback logic are changed by this milestone.

## Validation status

The new tests and exporter have been added to the repository. PHP syntax checks for both new PHP files passed locally, but application tests and manifest generation have not completed. The first GitHub Actions attempt (run 52106217750) ended with startup_failure before any job was created; the workflow-run API returned no job records, so no PHPUnit, MySQL or protocol checks ran. The retry action was not available for that run. Relative Markdown links and branch diff are checked, but a green executable CI result is still required.

## Follow-on work

- Add endpoint-level HTTP tests for the QRPay token and payment-create controller flows using isolated database fixtures.
- Add role/ownership negative tests for merchant resources and participant-scoped Sanctum evidence access.
- Add provider-specific callback signature tests using official provider fixtures and mocked verification clients.
- Decide whether to keep a versioned route-contract baseline, with review ownership and explicit changeset discipline.
- Build OpenAPI schemas only when request and response shapes are backed by controller behavior and executable tests.

## Stacking

This milestone is stacked on docs/m-doc-004-api-and-integrations. Land the dependency chain (#83, #84, #86) before retargeting this PR to main, then repeat the contract suite, route manifest generation and link checks against the final merged base.
