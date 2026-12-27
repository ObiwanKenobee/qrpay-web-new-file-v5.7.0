# M-DOC-006 — QRPay developer API endpoint contracts

**Status:** In review  
**Date:** 2026-12-27  
**Scope:** MySQL-backed HTTP feature tests for QRPay developer credential exchange and hosted-checkout payment-request creation.

## Objective

Extend M-DOC-005 route declaration checks with executable endpoint assertions for the existing QRPay developer payment API. The tests exercise the actual /pay routes, controller validation, temporary access-token persistence and payment-request updates.

## Changes

### Endpoint tests

Added tests/Feature/QrPayDeveloperApiContractTest.php, covering:

- Sandbox client credentials issue a 600-second bearer token and persist the credential, merchant and request relationship.
- Sandbox credentials cannot obtain a token through the production endpoint.
- Client credentials are compared case-sensitively.
- Payment creation requires a bearer token.
- A valid sandbox token creates a hosted-checkout request with the expected merchant return/cancel data.
- Expired access tokens are rejected and marked expired.
- Non-positive amounts are rejected without changing the payment request.
- A sandbox token cannot create a production payment request.

Each test uses a database transaction and rolls back its fixture rows.

### CI

Updated the MySQL verification job in .github/workflows/sanctum-scan-php-lint.yml to run the new endpoint suite after migrations and route-introspection setup.

### Documentation

Updated docs/api/CONTRACT_TESTING.md, docs/api/README.md and docs/README.md with the new suite and its environment boundary.

## Important test-environment boundary

The existing token controller compares client_id and client_secret using MySQL-specific BINARY SQL expressions. The primary composer check workflow uses SQLite, so the test class explicitly skips when the active driver is not MySQL. The MySQL CI job runs the suite against a fresh migrated MySQL 8 database.

This suite is not a replacement for the full verification pipeline. The skip in SQLite is intentional: it prevents a MySQL-specific controller path from being misrepresented as verified by a different database engine.

## Contract boundaries

- Token generation establishes a short-lived QRPay API access token; it is not a user, merchant or agent Passport token.
- Payment creation establishes a hosted-checkout request and returns a browser URL. It does not debit a QRPay wallet, mark an exchange settled or prove that a provider transferred funds.
- The tests do not automate customer authentication, browser checkout completion or third-party provider callbacks.
- The tests do not establish production readiness, provider authenticity, idempotency or final settlement reconciliation.
- No application routes, controllers, wallet logic, provider callbacks or database migrations are modified.

## Validation status

The tests and CI invocation are added in this branch. PHP syntax and application execution must be checked in CI. The test suite is designed for the MySQL job; SQLite runs should report these tests as skipped. A green MySQL execution is required before this milestone is considered verified.

## Follow-on work

- Review whether the MySQL-specific credential comparison should be retained or replaced by a database-portable exact-comparison strategy.
- Add provider-specific callback signature tests using official provider fixtures and mocked verification clients.
- Add authenticated merchant API credential-management tests, including cross-merchant key isolation.
- Add checkout completion and reconciliation tests only after the supported payment-finality and provider confirmation contracts are established.
