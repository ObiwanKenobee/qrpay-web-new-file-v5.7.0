# API errors, versioning, rate limits and idempotency

**Purpose:** Explain the API compatibility and retry semantics visible in the current Laravel implementation.  
**Audience:** API consumers, application developers and platform operators.  
**Status:** Maintainer reference; gaps are called out explicitly.  
**Last reviewed:** 2026-12-27

## 1. Response envelopes are not universal

The common helper at app/Http/Helpers/Api/Helpers.php defines these response patterns:

| Helper | HTTP status | Typical JSON shape |
|---|---:|---|
| unauthorized | 401 | data, message |
| success | 200 | message, data |
| onlysuccess | 200 | message |
| no_content | 204 | data: null, message |
| created | 201 | message, data |
| updated | 202 | data, message |
| deleted | 202 | data, message |
| error | 400 | data, message |
| validation | 422 | data, message |
| maintenance | 503 | message, data |

Actual controllers do not all use these helpers. Some return raw JSON arrays, some use an error object containing code and message, some use Laravel validation responses, and others redirect to a browser, render a view or stream a private file. Do not build a global response parser that assumes every route uses the same envelope.

Examples of controller-specific patterns include Sanctum settlement conflicts using HTTP 409 with error.code and error.message, and evidence review conflicts using the same style. The QRPay payment gateway has its own Response helper and paymentApiError/paymentApiSuccess structure.

## 2. Status code handling

Clients should be prepared to handle at least:

| Status | Meaning to handle |
|---:|---|
| 200 | Successful read or action; inspect the body and business state |
| 201 | Resource created |
| 202 | Accepted/updated/deleted helper response; do not infer background completion unless response says so |
| 204 | No content; do not require a JSON body |
| 400 | Generic application error in the helper convention |
| 401 | Missing, invalid or unauthenticated access |
| 403 | Authenticated identity or action is not authorised |
| 404 | Resource missing or intentionally not disclosed |
| 409 | State conflict, stale expected status, duplicate action or evidence integrity conflict |
| 422 | Validation failure |
| 429 | Rate limit exceeded |
| 503 | Maintenance response in helper convention |

Laravel middleware, controller exceptions, payment adapters and web redirects may add further response forms. Preserve diagnostic request IDs and safe error codes in client telemetry, but redact secrets and payment credentials.

## 3. Versioning

The route tree uses several parallel conventions:

- The main application APIs are predominantly unversioned under /api, /merchant-api and /agent-api.
- The public Sanctum Scan reference resolver is under /api/sanctum/v1.
- The QRPay merchant payment API uses /pay/api/v1 and /pay/sandbox/api/v1.
- QRPay hosted checkout uses /pay/v1 and /pay/sandbox/v1 browser paths.

A version segment on one route family does not version all routes or freeze their behavior. The repository has no common deprecation policy or API compatibility schedule established by the reviewed sources. Before publishing a stable third-party API, define version ownership, backward-compatibility rules, sunset periods and migration notices.

## 4. Rate limiting

The Laravel API middleware group applies throttle:api. Some route families specify additional explicit limits:

| Route family | Explicit route throttle |
|---|---|
| Public Sanctum Scan reference resolver | 30 requests per minute |
| Merchant scan references and resources | 10 requests per minute |
| Buyer/merchant Sanctum exchange mutation group | 10 requests per minute |
| Dispute evidence upload | 3 requests per minute |
| Dispute evidence appeal | 5 requests per minute |
| Dispute provenance export | 10 requests per minute |
| Verifier membership accept/decline | 10 requests per minute |
| Verifier conflict declarations and attestation operations | 5 requests per minute |
| Admin exchange settlement transition | 10 requests per minute |

These values are the explicit route-level declarations inspected for M-DOC-004. The effective policy also depends on the shared throttle:api configuration, cache/limiter backend and deployment configuration. Do not infer an exact global per-minute limit from the route files alone.

## 5. Idempotency and retries

The reviewed route declarations and controller surfaces do not establish one shared Idempotency-Key header contract for the legacy APIs or provider callbacks. Some Sanctum operations have state-machine and uniqueness protections, but that does not make every endpoint safe to replay. The QRPay developer payment API uses short-lived access tokens and request records, which is a separate mechanism, not a general idempotency-key scheme.

Client guidance:

- Safe reads (GET) can generally be retried within the route's access and rate limits, but private downloads and mutable pagination may still produce changing results.
- For a state-changing request that times out, first retrieve the resource or transaction state before submitting again.
- Do not automatically retry a debit, credit, withdrawal, refund, bill payment, top-up or provider checkout creation unless the endpoint documents a stable idempotency key and the server enforces it.
- Store the local transaction identifier and provider reference before sending a request.
- Distinguish “request timed out” from “transaction failed”. A timeout may mean the provider completed the operation but the response was lost.
- A payment-provider webhook must be deduplicated by a durable provider event identity, independently of client idempotency.

Recommended future API contract: accept an Idempotency-Key for eligible financial commands, scope it to authenticated actor + operation, persist its request hash and final response under a unique key, reject key reuse with a different request body, and define expiry/retention semantics. This requires design approval and tests before it can be promised to clients.

## 6. Pagination and filtering

Some admin Sanctum controllers explicitly return pagination metadata, and some API families limit recent results. The legacy catalogue does not establish one shared pagination envelope, cursor format, sorting policy or filtering grammar. Use the per-endpoint contract, not assumptions based on another resource.

## 7. Contract testing recommendations

For every supported external endpoint, test:

- exact HTTP method, path, query/body schema and content type;
- success response fields and types;
- unauthenticated and wrong-role access;
- account status, verification, 2FA, PIN and KYC prerequisites;
- validation, not-found, conflict and rate-limit errors;
- duplicate and concurrent submissions;
- timeout and provider callback recovery;
- compatibility against the previous published version.

Do not publish an OpenAPI document until these schemas and response examples are derived from controllers and executable contract tests, and a process exists to keep the specification synchronized with route changes.
