# M031 — User API Route Boundary Repair

**Status:** Implemented on a review branch; not merged  
**Prepared:** 2026-12-02  
**Scope:** Sanctum Scan user API route registration and regression coverage  
**Dependencies:** Hosted GitHub Actions runner recovery remains tracked in issue #21

## 1. Finding

A source audit of `routes/api/api.php` found a malformed fragment after the first authenticated user route block:

- An orphaned `->name('api.user.sanctum.exchanges.dispute.withdraw')` chain had no preceding route declaration.
- The exchange evidence routes, payment-reference route and common user account routes were registered a second time.
- A duplicate closing group statement appeared before the remainder of the user API routes, even though the intended `CheckStatusApiUser` and `user.google.two.factor.api` group closes later in the file.

Laravel route registration is keyed by HTTP method and URI. A later duplicate registration can replace the earlier route definition, including the middleware attached to it. The second payment-reference and evidence route declarations therefore risked overriding the definitions that were nested under the stricter PIN/security middleware group. The premature group closure also left the remainder of the user API surface outside the intended status and two-factor boundary.

## 2. Repair

The patch:

1. Removes the orphaned method chain and duplicate route registrations.
2. Keeps one canonical registration for each exchange evidence endpoint and payment-reference endpoint.
3. Places the provenance-export endpoint inside the same PIN-protected, throttled group as the related private evidence operations.
4. Removes the premature group closure so the existing user API routes remain within the original `CheckStatusApiUser` and `user.google.two.factor.api` group until its existing closing brace.
5. Adds route-registry regression assertions for the exchange list, evidence upload, provenance export, payment-reference and dashboard routes.

No new middleware, authentication guard, controller, database table, migration, protocol identifier, payment movement or API contract is introduced.

## 3. Security invariants

The route registry must preserve these layers:

- Authenticated user API: `auth.api` and `verification.guard.api`.
- Active account and second-factor boundary: `CheckStatusApiUser` and `user.google.two.factor.api`.
- Sensitive exchange/evidence actions: `user.pin.setup.guard` and endpoint-specific throttling where declared.
- Payment-reference submission: PIN guard plus `api.kyc`.

The existing controller authorization remains authoritative for participant ownership and domain permissions; route middleware does not replace those checks.

## 4. Verification status

- Source-level review confirms the duplicate block and orphaned chain are removed from the edited route source.
- `RouteRegistryTest` now asserts the required middleware on the named user Sanctum routes and dashboard.
- The automated suite has **not** been run successfully in hosted CI. Issue #21 continues to show runner-allocation failures before job steps execute. No passing test result is claimed.

Before merge, run PHP syntax validation, the focused route-registry test, the Sanctum Scan feature suite, and the complete existing test suite on a working runner. Confirm the route list and middleware for the protected routes on the exact reviewed commit.

## 5. Acceptance criteria

- The route file parses and the Laravel application boots.
- Every Sanctum Scan route name is unique.
- Route actions resolve to existing controller methods.
- The tested user routes retain the expected authentication, account-status, two-factor, PIN and KYC middleware.
- Existing exchange, dispute, evidence and verifier workflows remain unchanged apart from the corrected route registration.
- CI executes on a real runner and passes on the reviewed commit.
