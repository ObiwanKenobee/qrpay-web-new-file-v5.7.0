# M-DOC-004 — API and integration documentation

**Status:** Documentation milestone, proposed for review  
**Date:** 2026-12-27  
**Scope:** Route catalogue, authentication and authorization boundaries, provider callback inventory, error/version/retry semantics, and QRPay merchant developer API handoff.

## Objective

Publish an implementation-grounded map of the repository's HTTP interfaces without pretending that the application has one API, one authentication model, one callback protocol or a complete OpenAPI contract.

## Documents added

- docs/api/README.md — API entry point, audience/interface map and trust boundaries.
- docs/api/QRPay_API_CATALOGUE.md — user, merchant, agent, public resolver, admin, QRPay gateway and global route inventory.
- docs/api/AUTHENTICATION_AND_AUTHORIZATION.md — Passport application guards, browser admin session, role middleware and developer credential separation.
- docs/api/PAYMENT_PROVIDER_CALLBACKS.md — provider adapter inventory, callback route matrix, observed verification differences and target webhook processing requirements.
- docs/api/ERRORS_VERSIONING_IDEMPOTENCY.md — response helper envelopes, direct-controller variation, route throttles, versioning and retry gaps.
- docs/api/QRPay_MERCHANT_DEVELOPER_API.md — token and payment creation flow for the separate QRPay merchant developer integration.

## Repository source review

Route registration and route sources:
- app/Providers/RouteServiceProvider.php
- app/Http/Kernel.php
- config/auth.php
- routes/api/api.php
- routes/api/merchant_api.php
- routes/api/agent_api.php
- routes/admin.php
- routes/global.php
- routes/web.php
- routes/payment-gateway/qr_pay/v1/routes.php

Controller/helper sources:
- app/Http/Helpers/Api/Helpers.php
- app/Http/Helpers/PaymentGateway.php
- app/Http/Helpers/PaymentGatewayApi.php
- app/Http/Controllers/Api/User/Auth/LoginController.php
- app/Http/Controllers/Api/Merchant/Auth/LoginController.php
- app/Http/Controllers/Api/Agent/Auth/LoginController.php
- app/Http/Controllers/Api/User/AddMoneyController.php
- app/Http/Controllers/Api/Merchant/DeveloperApiController.php
- app/Http/Controllers/PaymentGateway/QrPay/v1/AuthenticationController.php
- app/Http/Controllers/PaymentGateway/QrPay/v1/PaymentController.php
- app/Http/Controllers/GlobalController.php
- Sanctum Scan exchange, dispute, evidence, verifier and admin controller classes.
- Existing endpoint guides under docs/api/sanctum-scan-*.md.

## Material findings and boundaries

1. User, merchant and agent application APIs use separate Passport guards and providers. A role's token is not a universal app token.
2. Admin operations are in a configurable browser/session route group with role and 2FA middleware. JSON responses from those routes do not turn the admin panel into a public bearer-token API.
3. The separate QRPay payment API uses a merchant developer client_id/client_secret exchange for a 600-second access token. This is not Passport.
4. The legacy QRPay route families are mostly unversioned. Sanctum's public scan resolver and the third-party QRPay payment API use separate v1 route families.
5. Common API helper envelopes exist, but direct controller responses, payment helper responses, redirects, views and file streams differ. There is no safe universal response schema to publish.
6. Provider callbacks are heterogeneous. The generic dispatcher does not supply universal provider authenticity. Specific Flutterwave browser-return verification and Perfect Money hash behavior must not be generalized to every provider.
7. The inspected mobile top-up and Flutterwave withdrawal webhook handlers trust callback status fields for local transaction/wallet transitions and do not visibly implement a shared provider event inbox, replay dedupe or wallet row lock. This is a code-path risk, not a claim of exploitation.
8. No shared Idempotency-Key contract is established by the inspected core route/controller surfaces.
9. No OpenAPI or Swagger document was present in the recursive repository tree reviewed for this milestone. The milestone intentionally publishes a route catalogue and gap register rather than an incomplete generated contract.
10. GET /api/clear-cache invokes cache/config/route/view clearing and has no explicit admin auth middleware in its route declaration. It is called out for route hardening and deployment verification; it is not recommended as an API feature.

## Validation and test scope

This milestone is documentation-only. No runtime routes, controllers, middleware, models, migrations, dependencies or tests are modified. Application tests are not claimed as run.

Validation for this PR should include:
- Verify every new relative Markdown link against the branch tree.
- Confirm the route-prefix and middleware descriptions against RouteServiceProvider and Kernel.
- Review endpoint contracts against controller validation/response code before external publication.
- Review webhook risks with payment engineers and the current official provider contracts.
- Run repository CI after this stacked documentation PR is retargeted to the final merged base.

## Known limitations and follow-on work

- There is no complete generated route manifest with all effective middleware and route names embedded in this PR. A reproducible Laravel route:list --json snapshot should be generated from a configured, representative deployment environment and reviewed for environment-dependent routes.
- Legacy user, merchant and agent endpoints are catalogued by function, not all exhaustively documented field by field.
- The QRPay payment response helper's full schemas and every provider's signature contract require dedicated tests and provider documentation.
- The admin prefix is database-configurable; deployment configuration must be checked before publishing hard-coded URLs.
- Idempotency, webhook event persistence, callback signatures, replay protection, reconciliation and version/deprecation policy remain implementation/design work, not delivered by this documentation change.
- A complete OpenAPI document should be built only after endpoint schemas are tested and the specification can be kept synchronized with route/controller changes.

## Stacking

This milestone is stacked on docs/m-doc-003-financial-architecture. PR merge order remains #83, #84, #85, then M-DOC-004. PR #85 has merged into the M-DOC-002 branch, while PR #84 remains the dependency before the full stack can land on main. After the prior PRs merge, retarget this PR to main and repeat link validation and CI.
