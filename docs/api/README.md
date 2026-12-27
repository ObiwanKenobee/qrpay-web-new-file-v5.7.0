# API and integration documentation

**Purpose:** Entry point for the repository's HTTP interfaces and external integration boundaries.  
**Audience:** Application developers, protocol implementers, payment integrators, security reviewers and operators.  
**Status:** Maintainer reference derived from the route and controller code reviewed for M-DOC-004.  
**Last reviewed:** 2026-12-27

The repository does not expose one uniform API. It contains several interfaces with different authentication, versioning and trust models. Start with the correct boundary before integrating.

## Choose the interface

| Interface | Base path | Primary audience | Authentication model |
|---|---|---|---|
| User application API | /api | Mobile/web clients acting as users | Passport bearer token on protected routes |
| Merchant application API | /merchant-api | Merchant application clients | Merchant Passport bearer token |
| Agent application API | /agent-api | Agent application clients | Agent Passport bearer token |
| Public Sanctum Scan resolver | /api/sanctum/v1 | Public scan readers | Public, read-only; route throttle |
| QRPay merchant payment API | /pay/api/v1 and /pay/sandbox/api/v1 | Merchants integrating hosted checkout | Merchant client ID/secret exchanged for a short-lived bearer token |
| QRPay hosted checkout | /pay/v1 and /pay/sandbox/v1 | Browser checkout users | Browser/session and checkout-token flow |
| Admin operations | Configurable admin prefix, default /admin | Platform administrators | Session authentication, role gate and admin 2FA |
| Browser and provider return routes | Various web and API paths | Browsers and payment providers | Route-specific; not a general client API |

The three application APIs are registered in RouteServiceProvider under the Laravel API middleware group. The QRPay merchant payment routes are registered separately under the API middleware group and already carry their own /pay prefix.

## Documents

- [QRPay API catalogue](QRPay_API_CATALOGUE.md) — route families and base paths for user, merchant, agent, admin, Sanctum Scan and QRPay hosted checkout.
- [Authentication and authorization](AUTHENTICATION_AND_AUTHORIZATION.md) — Passport guards, browser sessions, middleware gates and safe client handling.
- [Payment provider callbacks](PAYMENT_PROVIDER_CALLBACKS.md) — current provider return/webhook routes, handler boundaries and verification gaps.
- [Errors, versioning and idempotency](ERRORS_VERSIONING_IDEMPOTENCY.md) — observed response envelopes, throttling, compatibility and retry guidance.
- [QRPay merchant developer API](QRPay_MERCHANT_DEVELOPER_API.md) — concrete client credential, temporary access-token and payment creation sequence.
- [API contract testing](CONTRACT_TESTING.md) — PHPUnit commands, route declaration coverage and JSON route-manifest tooling.
- [Sanctum Scan exchange API](sanctum-scan-exchanges.md), [disputes API](sanctum-scan-disputes.md) and [private evidence API](sanctum-scan-evidence.md) — detailed protocol-domain request and lifecycle guides.
- [M-DOC-004 milestone record](../engineering/M-DOC-004-api-and-integrations.md) — source inventory, validation and scope boundaries.
- [M-DOC-005 milestone record](../engineering/M-DOC-005-api-contract-testing.md) — contract tests, exporter and CI artifact.
- [M-DOC-006 milestone record](../engineering/M-DOC-006-qrpay-endpoint-contracts.md) — MySQL-backed QRPay token and hosted-checkout endpoint tests.

## Contract status

The API catalogue is not an OpenAPI specification. No OpenAPI or Swagger document was found in the repository tree reviewed for this milestone. The route catalogue records declared routes; detailed request and response schemas are published only where the controller implementation and existing API guide establish them. Route existence alone does not guarantee stable external compatibility, security approval or production readiness.

Most legacy QRPay application routes are unversioned. The public Sanctum resolver uses a v1 path, and the separate QRPay merchant payment API has v1 sandbox and production paths. Do not treat those version markers as evidence that the whole repository has a versioned API policy.

## Critical trust boundaries

- A public scan resolves a reference. It does not authorise a purchase or prove that goods, services, funds or claims are genuine.
- Sanctum Scan exchange actions record participant declarations and evidence. They do not debit or credit QRPay wallets or independently confirm a provider settlement.
- User, merchant and agent Passport tokens are separate credentials for separate guards. A merchant developer API credential is not a merchant Passport token.
- Payment-provider return URLs and webhooks are untrusted network inputs until the relevant provider-specific authenticity and state checks succeed.
- Admin JSON responses are delivered through the browser/session admin surface. They are not a public admin bearer-token API.
- No shared Idempotency-Key contract is established by the reviewed routes and controllers. Do not retry a financial mutation blindly.

## Updating this documentation

When adding or changing a route, update the audience catalogue, its authorization description, callback matrix where relevant, request/response contract and tests. A route should not be called a published contract until validation, error semantics, authorization, rate limiting, replay behavior and compatibility are defined and tested.
