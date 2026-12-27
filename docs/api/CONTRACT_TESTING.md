# API contract testing and developer tooling

**Purpose:** Give contributors a repeatable way to test route-level API contracts and inspect the route surface exposed by a configured Laravel application.  
**Audience:** Application developers, protocol implementers, reviewers and operators.  
**Status:** Maintainer reference introduced by M-DOC-005.  
**Last reviewed:** 2026-12-27

## 1. What is tested

The project uses PHPUnit 11 through Laravel 12. The current tests are split into:

- Route registry checks: route names, controller actions, declared middleware and known legacy allowlists.
- API route contract checks: selected public, application, QRPay developer and admin route declarations.
- Sanctum Scan feature tests: real HTTP requests against domain services and temporary database schemas.
- Unit tests: state machines and deterministic protocol/verifier logic.
- MySQL verification: migrations, route introspection and settlement concurrency.
- Protocol schema verification: JSON Schema validation and negative fixtures through the Node-based validator.

A route contract test pins the method, URI, controller/action and authorization middleware expected for a selected integration boundary. It does not replace controller-level request/response tests.

## 2. Local verification commands

Install dependencies and prepare a local application environment using the repository's development guide. Then run the focused suites:

~~~bash
vendor/bin/phpunit tests/Feature/ApiRouteContractTest.php
vendor/bin/phpunit tests/Feature/RouteRegistryTest.php
vendor/bin/phpunit tests/Feature/SanctumScan/ScanReferenceResolutionTest.php
~~~

Run the full local verification entry point:

~~~bash
composer check
~~~

The composer check script runs conflict-marker checks, PHP syntax checks, Composer validation, dependency audit, the full PHPUnit suite and Pint against changed PHP files. The MySQL migration/concurrency job and protocol JSON Schema job remain separate CI gates.

## 3. MySQL-backed QRPay endpoint tests

Run the routed QRPay token and payment-request contract suite against a migrated MySQL database:

~~~bash
vendor/bin/phpunit tests/Feature/QrPayDeveloperApiContractTest.php
~~~

The current QRPay authentication controller uses MySQL `BINARY` expressions for exact client credential comparison. The test class therefore skips under SQLite, and the dedicated MySQL CI job runs it explicitly after migrations. This is intentional: SQLite is not treated as an equivalent test engine for this controller path.

The suite covers sandbox token issuance and persistence, environment separation, case-sensitive credentials, bearer-token requirements, expired-token handling, payment request validation and hosted-checkout URL creation. It does not complete browser checkout, debit a wallet, authenticate provider callbacks or establish settlement.

## 4. Route manifest exporter

The repository includes tools/export-api-route-manifest.php. It boots the configured Laravel application and emits a deterministic JSON inventory for these route families:

- User, merchant and agent application API paths.
- Public Sanctum Scan and other API paths under /api.
- QRPay developer API and hosted checkout paths under /pay.
- Global and provider callback paths.
- Payment-link provider-return paths.
- Named Sanctum Scan admin operations under the configurable admin prefix.

Each entry records the route surface, declared HTTP methods, URI template, route name, controller/action and middleware declarations. Middleware names are kept as declared aliases so a reviewer can see the intended guard and policy boundary.

Print JSON to standard output:

~~~bash
php tools/export-api-route-manifest.php
~~~

Write a local snapshot:

~~~bash
php tools/export-api-route-manifest.php --output=storage/app/api-route-manifest.json
~~~

Compare the current route surface with a previously reviewed snapshot:

~~~bash
php tools/export-api-route-manifest.php --check=docs/api/api-route-manifest.json
~~~

The check mode exits non-zero when the file is missing or differs. A repository should commit a baseline only after reviewing and intentionally accepting its route set; this milestone does not create a generated baseline that could accidentally bless every currently registered legacy route.

The MySQL route-registry CI job exports the manifest after migrations and route-introspection seed data are prepared, then uploads it as the api-route-manifest workflow artifact. This gives reviewers a machine-readable view of the effective route declarations for that CI run.

## 5. Contract boundaries and interpretation

The manifest is a route inventory, not an OpenAPI document. It does not infer:

- Query, path or body schemas beyond URI templates.
- Response JSON schemas or status-code guarantees.
- Provider signature algorithms or callback authenticity.
- Dynamic permission decisions made inside controllers/services.
- Database ownership rules or transaction atomicity.
- Whether a configured provider, currency, account or feature is enabled in a specific deployment.

The route contract test suite deliberately verifies the separate user, merchant and agent login and dashboard boundaries, the read-only public scan route, QRPay developer endpoint separation, and the session-protected admin Sanctum JSON surface.

## 6. Middleware test limitation

Tests/TestCase.php disables the application RateLimiter and Laravel ThrottleRequests middleware by default so unrelated feature tests are not tripped by request-per-minute limits. Therefore, the API route contract tests assert that throttle and authorization middleware are declared; they do not prove that a live throttle counter returns HTTP 429 or that a provider signature is valid.

A test that needs to verify throttling must explicitly opt into the relevant middleware and use an isolated cache store/limiter key. Do not remove the shared middleware bypass globally without reviewing the impact on existing multi-step feature tests.

## 7. Extending the contract suite

When adding or changing an externally relevant route:

1. Add or amend a route contract assertion for method, URI, action and middleware.
2. Add request validation and response assertions at the HTTP feature-test layer when the controller contract is known.
3. Test unauthenticated, wrong-role, inactive-account and missing-verification access where relevant.
4. For state-changing operations, test invalid transitions, duplicates, concurrency and rollback behavior.
5. For provider callbacks, use provider-documented test fixtures and mocked verification clients. Test invalid signatures, wrong merchant/amount/currency, duplicate delivery and out-of-order events. Never use live provider credentials in CI.
6. Export and review the route manifest artifact. Update a committed manifest baseline only when the project intentionally chooses to version one.

Do not add a guessed OpenAPI schema to make a route look complete. Request/response contracts should come from controller validation, serialisation code and executable assertions, then be maintained alongside implementation changes.

## 8. Current scope and follow-on work

M-DOC-005 adds route declaration tests and a deterministic manifest exporter. M-DOC-006 adds MySQL-backed endpoint tests for the existing QRPay developer token and payment-request flow. These milestones do not add a universal API response envelope, provider webhook signature verification, a shared Idempotency-Key implementation or a complete OpenAPI specification.

The next useful contract-testing increments are endpoint-level HTTP tests for QRPay payment request creation, role-scoped resource ownership and provider callback authenticity after their request/response behaviour and official provider test fixtures have been independently reviewed.
