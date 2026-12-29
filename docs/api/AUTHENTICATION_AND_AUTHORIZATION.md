# API authentication and authorization

**Purpose:** Describe credential types, guards and middleware boundaries for the repository's HTTP interfaces.  
**Audience:** API developers, client implementers and security reviewers.  
**Status:** Maintainer reference derived from auth configuration, route registration and controller code.  
**Last reviewed:** 2026-12-27

## 1. Credential systems are separate

The application has at least four distinct access contexts. Tokens are not interchangeable.

| Context | Guard | Driver | Identity provider | Intended use |
|---|---|---|---|---|
| User application API | api | Passport | User model | User mobile/web API calls |
| Merchant application API | merchant_api | Passport | Merchant model | Merchant mobile/web API calls |
| Agent application API | agent_api | Passport | Agent model | Agent mobile/web API calls |
| Browser admin | admin | Session | Admin model | Admin panel and admin JSON actions |
| QRPay developer integration | Custom credential record | Application-managed opaque bearer token | DeveloperApiCredential / merchant relation | External hosted-checkout integration |

The standard browser guards (web, merchant and agent) are session-based and must also not be confused with their corresponding API Passport guards.

## 2. Application API token issuance

The API login routes are:

- POST /api/user/login
- POST /merchant-api/merchant/login
- POST /agent-api/agent/login

The respective login controllers authenticate credentials and create Passport access tokens. Their success payloads follow the common helper envelope and include a token plus the role-specific account object:

- user: data.token and data.user
- merchant: data.token and data.merchant
- agent: data.token and data.agent

Use the access token as a Bearer token on protected routes:

~~~http
Authorization: Bearer <access-token>
Accept: application/json
~~~

The user login request validates login_type, credentials and password, with mobile_code required for phone-based login. Merchant and agent login controllers have their own role-specific validation. Do not assume every role accepts identical account fields or validation rules; inspect the current controller before implementing a registration/login client.

These login endpoints are not OAuth token endpoints for the separate QRPay developer API. No general OAuth discovery or refresh-token contract is documented here.

## 3. Authorization gates are layered

Passport authentication is only the first gate. Route groups add role, account, verification, PIN, KYC, 2FA and app-mode checks as applicable.

| Middleware alias | Role in the observed route groups |
|---|---|
| auth.api | Authenticate a user API Passport token |
| merchant.api | Authenticate a merchant API Passport token |
| agent.api | Authenticate an agent API Passport token |
| CheckStatusApiUser / CheckStatusApiMerchant / CheckStatusApiAgent | Check active account status |
| verification.guard.api | User account verification prerequisite |
| user.google.two.factor.api | User API 2FA prerequisite |
| merchant.google.two.factor.api | Merchant API 2FA prerequisite |
| agent.google.two.factor.api | Agent API 2FA prerequisite |
| user.pin.setup.guard | Require the user PIN setup state for protected actions |
| merchant.pin.setup.guard | Merchant equivalent |
| agent.pin.setup.guard | Agent equivalent |
| api.kyc | KYC gate for selected actions |
| app.mode.api | Enforce application mode restrictions |

Exact ordering and group placement matter. For example, Sanctum buyer state-changing routes are inside authenticated, account-status and 2FA groups, then selected actions are further protected by the PIN setup guard. Payment-reference submission adds KYC. The merchant resource and exchange routes apply their own KYC, PIN and rate-limit gates.

A 401, 403 or validation error may therefore represent different failed prerequisites. Clients should display safe user-facing guidance without assuming that every failure means the bearer token is invalid.

## 4. Admin access is browser/session access

The admin routes are registered under the configured admin prefix, defaulting to /admin. The authenticated admin operational group uses:

- web session middleware
- auth:admin
- app.mode
- admin.role.guard
- admin.google.two.factor

The admin login and 2FA flows are browser-oriented. Sanctum Scan evidence review, verifier governance, identity review and settlement-status routes return JSON, but are still protected by this admin session group. They are not a separate public admin Passport API. Browser clients must preserve the expected session and CSRF protections.

Do not expose admin session cookies or CSRF tokens to third-party server integrations.

## 5. QRPay developer API credentials

Merchant developer credentials are managed by the authenticated merchant application API under /merchant-api/merchant/developer/api:

| Method | Path | Purpose |
|---|---|---|
| GET | /merchant-api/merchant/developer/api | List active developer keys |
| POST | /merchant-api/merchant/developer/api/key/generate | Generate a named key |
| POST | /merchant-api/merchant/developer/api/mode/update | Switch sandbox/production mode |
| POST | /merchant-api/merchant/developer/api/key/delete | Delete a key |

The generated client_id and client_secret are used only by the QRPay payment integration's token endpoint. They are not Passport credentials. The integration guide describes the token's 600-second lifetime and the payment creation sequence.

The reviewed key-generation controller returns a success message after creating a credential record, not the credential pair in the response body shown in the code excerpt. Verify the UI or current deployment's one-time credential display workflow before building key provisioning automation. Never assume an API key is recoverable after creation.

## 6. Public routes and callbacks

Some routes are intentionally public or remove selected authentication middleware:

- Public scan resolution is read-only and throttled.
- Payment return endpoints must be reachable by a browser/provider, but callback data still needs provider-specific verification.
- Mobile-topup and Flutterwave withdrawal webhook routes remove normal web/session middleware.
- QRPay payment API token issuance uses developer credentials; payment creation uses its short-lived access token.

Public reachability is not proof of trust. Never treat caller-provided status fields, transaction references or redirect parameters as authoritative settlement evidence.

## 7. Client security requirements

1. Keep user, merchant, agent and developer credentials in separate secret stores and token caches.
2. Send bearer tokens only over HTTPS. Do not put tokens in URLs, analytics, logs or support tickets.
3. Do not store client_secret in browser code or mobile application bundles. Developer credentials belong in a trusted server-side integration.
4. Do not infer authorization from a hidden menu or frontend state. The server-side middleware and ownership checks are the access controls.
5. Handle 401, 403, 409, 422 and 429 distinctly. Do not automatically repeat an operation after a timeout unless its idempotency and final state have been checked.
6. Treat uploaded dispute evidence and identity-review information as private data. Apply least privilege, data minimisation and secure retention.
7. Use an explicit admin audit trail for privileged review actions; never accept reviewer identity from a client-supplied field.

## 8. Limitations and verification gates

This reference describes the current route and guard structure, not an independent penetration test. Before a production integration, test token expiry/revocation, guard confusion, disabled/suspended account handling, PIN and 2FA transitions, KYC gate behavior, CSRF boundaries, role-based admin access, sensitive-field exposure and private file ownership.
