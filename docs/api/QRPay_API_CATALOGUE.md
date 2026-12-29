# QRPay and Sanctum Scan API catalogue

**Purpose:** Route-level inventory of the HTTP surfaces registered by the application.  
**Audience:** Developers and integration reviewers.  
**Status:** Maintainer reference; route declarations reviewed on 2026-12-27.  
**Last reviewed:** 2026-12-27

## 1. Route registration and base paths

The route provider registers:

| Route file | Prefix / registration | Middleware context |
|---|---|---|
| routes/api/api.php | /api | system.maintenance.api + api |
| routes/api/merchant_api.php | /merchant-api | system.maintenance.api + api |
| routes/api/agent_api.php | /agent-api | system.maintenance.api + api |
| routes/admin.php | configurable admin prefix; defaults to /admin | route groups define web session, admin auth, role and 2FA |
| routes/global.php | root-level paths | web group, with selected routes removing web/auth middleware |
| routes/payment-gateway/qr_pay/v1/routes.php | /pay | api middleware |
| routes/web.php | root-level browser routes | web + maintenance middleware |

The standard Laravel API middleware group applies the shared API throttle, route binding and localization. Role authentication is added at route-group level rather than automatically to every path under an API prefix.

## 2. User application API

Base prefix: /api/user  
Authentication guard: Passport user guard for protected groups. Public registration, login and password-recovery routes sit outside the authenticated group.

### Account and access lifecycle

| Method | Path | Purpose / gate |
|---|---|---|
| POST | /api/user/register/check/exist | Registration identity availability check |
| POST | /api/user/register/send/otp | Begin registration verification |
| POST | /api/user/register/email/verify/otp | Verify email OTP |
| POST | /api/user/register/email/resend/otp | Resend email OTP |
| POST | /api/user/register/sms/verify/otp | Verify SMS OTP |
| POST | /api/user/register/sms/resend/otp | Resend SMS OTP |
| POST | /api/user/register | Register; registration permission middleware |
| POST | /api/user/login | Passport user-token issuance |
| POST | /api/user/forget/password | Begin password recovery |
| POST | /api/user/forget/verify/otp | Verify recovery OTP |
| POST | /api/user/forget/email/resend | Resend email recovery code |
| POST | /api/user/forget/reset/password | Reset password |
| POST | /api/user/forget/sms/verify/otp | Verify SMS recovery code |
| POST | /api/user/forget/sms/resend | Resend SMS recovery code |
| POST | /api/user/forget/sms/reset/password | Reset password using SMS flow |
| POST | /api/user/logout | Authenticated logout |
| GET / POST | /api/user/kyc and /api/user/kyc/submit | KYC view and submission; account verification middleware |
| POST | /api/user/send-code, /email-verify | Email re-verification |
| POST | /api/user/send/code/phone, /phone-verify | Phone re-verification |
| POST | /api/user/google-2fa/otp/verify | Complete API 2FA verification |

### Profile and account services

| Route family | Main operations |
|---|---|
| /api/user/dashboard, /profile, /notifications, /get-remaining | Dashboard, profile, notifications and remaining balance |
| /api/user/profile/update, /password/update, /delete/account | Account updates; app-mode middleware applies |
| /api/user/verify/pin, /setup/pin | PIN verification and setup |
| /api/user/security | Google 2FA status and security settings |
| /api/user/transactions/{slug?} | Transaction history views |

### Money and commerce

| Route family | Main operations |
|---|---|
| /api/user/add-money | Funding information, submission, manual confirmation, crypto confirmation and provider return handling |
| /api/user/receive-money | Receive-money history |
| /api/user/send-money | Recipient check, QR scan and send confirmation |
| /api/user/money-out | Agent checks, QR scan and agent money-out confirmation |
| /api/user/request-money | Requests, recipient checks, QR scans, logs, approvals and rejections |
| /api/user/withdraw | Withdrawal information, insert, manual/automatic confirmation and Flutterwave bank lookups |
| /api/user/make-payment | Merchant check, QR scan and payment confirmation |
| /api/user/payment-links | List, create, edit, update and status |
| /api/user/bill-pay | Bill payment information and confirmation |
| /api/user/mobile-topup | Top-up information, confirmation, operator check and automatic payment |
| /api/user/gift-card | Catalogue, search, details, view and order |
| /api/user/recipient | Saved recipient list, dynamic fields, check, store, edit, update and delete |
| /api/user/remittance | Remittance information, recipient lookup and confirmation |
| /api/user/my-card, /my-card/sudo, /my-card/stripe, /strowallet-card, /cardyfie-card | Provider-specific virtual card operations |

Most state-changing financial operations are nested inside PIN setup guards and add a KYC middleware gate to confirmation routes. This is a route summary, not proof that all underlying legacy financial flows are safe or production-ready. Consult the [financial architecture](../finance/LEGACY_WALLET_AND_TRANSACTION_ARCHITECTURE.md) and [payment lifecycle](../finance/PAYMENT_LIFECYCLE.md) documents before integrating money movement.

## 3. Merchant application API

Base prefix: /merchant-api/merchant  
Authentication guard: merchant Passport API guard. The merchant API is separate from the merchant's browser session and from the QRPay developer API credentials.

| Route family | Main operations |
|---|---|
| /login, /register, /register/*, /forget/* | Merchant authentication, onboarding and recovery |
| /send-code, /email-verify, /send/code/phone, /phone-verify | Authenticated account re-verification |
| /dashboard, /profile, /notifications, /get-remaining | Merchant account view and status |
| /setup/pin | PIN setup and update |
| /sanctum/scan-references | List, create and delete merchant scan references |
| /sanctum/resources | List, register, archive a resource and rotate its scan reference |
| /sanctum/exchanges | List offers; create, dispatch and cancel an exchange |
| /sanctum/exchanges/{exchangeId}/dispute | Read/open disputes, add statements and propose/respond to resolutions |
| /sanctum/exchanges/{exchangeId}/dispute/evidence | List, upload, download and appeal participant evidence |
| /receive-money | Receive-money history and merchant refund actions |
| /withdraw | Withdrawal information, insert, manual/automatic confirmation and Flutterwave bank lookups |
| /payment-links | Merchant payment-link management |
| /transactions/{slug?} | Merchant transaction history |
| /developer/api | Merchant developer API credential listing, generation, mode update and deletion |
| /gateway-settings | Merchant wallet, card and gateway settings |

Sanctum resource/reference operations have a route-level 10-per-minute throttle. Exchange mutation routes are grouped behind the merchant PIN setup guard and 10-per-minute throttle. Evidence upload is additionally limited to 3 per minute, appeals to 5 per minute and provenance export to 10 per minute. KYC is explicitly applied to resource creation, scan-reference rotation and offer creation.

Detailed protocol contracts are in the [exchange](sanctum-scan-exchanges.md), [dispute](sanctum-scan-disputes.md) and [evidence](sanctum-scan-evidence.md) guides.

## 4. Agent application API

Base prefix: /agent-api/agent  
Authentication guard: agent Passport API guard.

| Route family | Main operations |
|---|---|
| /login, /register, /register/*, /forget/* | Agent authentication, onboarding and recovery |
| /send-code, /email-verify, /send/code/phone, /phone-verify | Account re-verification |
| /dashboard, /profile, /notifications, /get-remaining | Agent account view |
| /setup/pin | PIN setup and update |
| /add-money | Funding information, submission, crypto/manual confirmation and provider return handling |
| /receive-money | Receive-money history |
| /send-money | User check, QR scan and send confirmation |
| /money-in | User check, QR scan and money-in confirmation |
| /withdraw | Withdrawal insert, manual/automatic confirmation and Flutterwave bank lookups |
| /bill-pay, /mobile-topup | Bill payment and top-up flows |
| /recipient/sender and /recipient/receiver | Sender and receiver recipient management |
| /remittance | Remittance information, recipient lookup and confirmation |
| /transactions/{slug?} | Transaction history |
| /security | Google 2FA status |

Agent state-changing money routes use the agent PIN setup guard; confirmation routes generally add the API KYC middleware. Provider return paths deliberately remove selected authentication middleware so the provider/browser can reach them. Their presence does not replace provider event verification.

## 5. Public Sanctum Scan API

| Method | Path | Gate | Meaning |
|---|---|---|---|
| GET | /api/sanctum/v1/scan/{reference} | Public; throttle:30,1 | Read-only reference resolution |

The route is explicitly described in source as public, read-only and not payment authorisation. Public scan results must not be treated as proof of identity, delivery, quality, ownership, provider settlement or source-document authenticity.

## 6. Admin operations

The admin prefix is configured from the platform's basic settings and defaults to /admin. It is not guaranteed to be /admin in every deployment. The secure admin route group uses browser/session authentication, app-mode, role guard and admin 2FA.

The Sanctum Scan JSON operations currently include:

| Method | Path suffix under admin prefix | Purpose |
|---|---|---|
| GET | /sanctum/identity-checks | List manual buyer identity checks |
| GET / PUT | /sanctum/identity-checks/gate | Read/update optional buyer identity gate |
| POST | /sanctum/identity-checks/{userId} | Record a manual review |
| GET / POST | /sanctum/exchanges/{exchangeId}/settlement | Read or change internal settlement status |
| GET | /sanctum/evidence | List pending private evidence |
| GET | /sanctum/evidence/{evidenceId}/download | Download private evidence |
| POST | /sanctum/evidence/{evidenceId}/review | Record an admin evidence review |
| GET / POST | /sanctum/verifiers | List/register verifier institutions |
| POST | /sanctum/verifiers/{institutionId}/members | Invite a verifier member |
| POST | /sanctum/verifiers/{institutionId}/status | Change institution status |
| GET / POST | /sanctum/verifiers/{institutionId}/credentials | List/record credential reviews |
| POST | /sanctum/verifiers/memberships/{membershipId}/status | Change membership status |
| POST | /sanctum/evidence/{evidenceId}/mandates | Grant a verification mandate |
| POST | /sanctum/evidence/mandates/{mandateId}/status | Change mandate status |
| GET / POST | /sanctum/verifier-appeals and /sanctum/verifier-appeals/{appealId}/decision | List and decide verifier appeals |

These JSON responses remain behind the browser admin security group. They are not evidence of a public admin REST interface. The internal settlement status API records a state decision; it does not move funds.

## 7. QRPay merchant developer payment API

These endpoints are independent of merchant Passport login:

| Environment | Token endpoint | Payment creation endpoint |
|---|---|---|
| Sandbox | POST /pay/sandbox/api/v1/authentication/token | POST /pay/sandbox/api/v1/payment/create |
| Production | POST /pay/api/v1/authentication/token | POST /pay/api/v1/payment/create |

The token endpoint exchanges developer client credentials for a temporary access token. The payment endpoint expects that access token as a Bearer token. See the [dedicated integration guide](QRPay_MERCHANT_DEVELOPER_API.md) for exact payloads, expiry and checkout handoff.

Hosted browser checkout is separate:

- Sandbox: /pay/sandbox/v1/user/authentication/form/{token}, /pay/sandbox/v1/user/payment/preview/{token}
- Production: /pay/v1/user/authentication/form/{token}, /pay/v1/user/payment/preview/{token}

## 8. Global helpers and callback paths

The separate global route file includes country/state/city/time-zone helpers and these callback paths:

| Method | Path | Purpose |
|---|---|---|
| POST | /global/mobile-topup/webhook | Reloadly/mobile-topup callback handler |
| POST | /flutterwave/withdraw_webhooks | Flutterwave withdrawal callback handler |

These routes are not normal authenticated application API calls. See [provider callback documentation](PAYMENT_PROVIDER_CALLBACKS.md), including the current security review notes.

## 9. Notable security review item

The route file includes GET /api/clear-cache, which invokes cache, config, route and view clear operations. The reviewed declaration does not show an administrator authentication middleware on this route. Treat this as a route-hardening item, not as a supported consumer feature. Verify whether it is reachable in the target deployment, then remove it or protect it with an explicit privileged gate before treating the API surface as production-ready.

## 10. Catalogue limitations

This catalogue groups legacy endpoints by route family. It is not an exhaustive schema for each legacy request, response, validation rule or provider protocol. Use the route file and controller as the implementation source of truth, and add endpoint-level documentation and contract tests before promising a stable third-party integration.
