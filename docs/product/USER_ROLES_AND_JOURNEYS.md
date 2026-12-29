# User Roles and Journeys — QRPay and Sanctum Scan

**Document ID:** AS-PROD-003  
**Status:** Maintainer reference derived from current routes and middleware  
**Version:** 0.1.0  
**Last reviewed:** 2026-12-27

## 1. Purpose

This document describes the actors represented by the current application and the main user journeys visible in the route/controller structure. It separates the legacy QRPay account roles from the narrower roles used by the Sanctum Scan protocol.

A role in this document describes an application capability or workflow. It does not grant legal, financial or institutional authority beyond the controls implemented and approved for that operation.

## 2. Roles at a glance

| Role | Account source | QRPay responsibilities | Sanctum Scan responsibilities |
|---|---|---|---|
| Public visitor | No account required | Browse public pages and permitted payment-link surfaces | Resolve a public scan reference and view the public projection |
| User / buyer | `users` / `User` | User panel, account and supported financial workflows | Receive exchange offers, accept/decline, declare receipt, submit payment evidence, participate in dispute and appeal workflows |
| Merchant | `merchants` / `Merchant` | Merchant panel, gateway configuration, payment links and merchant payment workflows | Register resources, manage scan references, issue offers, dispatch exchanges and participate in dispute workflows |
| Agent | `agents` / `Agent` | Agent panel, supported cash-in/cash-out and money-in/money-out operations | No separate agent protocol role is implemented in the current Sanctum Scan route set |
| Administrator | `admins` | Platform administration, user/merchant/agent care, configuration and reporting | Manual identity review, evidence review, verifier registry and mandate administration, appeal decisions and internal settlement workflow |
| Verifier institution | Verifier registry record | No separate legacy login role implied | Receives scoped evidence mandates through administrative workflow |
| Verifier member | User account plus institution membership | May also have an ordinary user account | Performs an attestation only when membership, mandate, conflict and route checks permit |
| Payment provider | External service | Processes provider-specific payment operations where configured | Not a protocol user; provides independent payment/settlement records through a future separately designed integration |
| Maintainer / contributor | Repository access | Develops and maintains code | Maintains protocol, code and documentation; repository privileges are not participant permissions |

## 3. Authentication and authorization context

The repository uses distinct account guards. The Architecture Baseline describes session guards for web panels and Passport guards for API account types.

For the current Sanctum Scan APIs:

- Public scan resolution is read-only and does not require participant authentication.
- Merchant API routes are within the merchant API authentication group. Sanctum Scan resource/reference and exchange routes additionally use merchant status and two-factor checks. Resource/reference creation and exchange issuance apply the configured KYC middleware. State-changing exchange routes use the merchant PIN setup guard.
- Buyer routes are within the user API authentication and verification groups. Mutations use the user PIN setup guard; payment-reference submission also requires the configured API KYC middleware.
- Verifier routes are exposed under the authenticated user API and have additional active-user/two-factor and verifier membership/mandate requirements within the verifier controller/service workflow.
- Administrator routes are under the configurable admin prefix and use the `auth:admin`, `app.mode`, `admin.role.guard` and `admin.google.two.factor` middleware stack.

Middleware names and placement are taken from route files. Deployment configuration may affect which verification features are enabled. A route being present does not mean every user is eligible to invoke it.

## 4. Public visitor journey: resolve a scan

**Goal:** View public information about a merchant-declared resource.

1. Open the public scan URL or scan a QR code carrying the opaque reference.
2. The web route `GET /scan/{reference}` or API route `GET /api/sanctum/v1/scan/{reference}` resolves the reference.
3. The resolver checks reference format, stored hash, lifecycle status, expiry/revocation and the resource relationship.
4. The public page/API returns the allowed public projection.
5. The visitor may decide to contact the merchant or proceed through another separately supported channel.

**Boundaries:** This journey does not authenticate the visitor, accept an exchange offer, expose private evidence, authorize payment, prove ownership, certify quality or confirm delivery.

## 5. Merchant journey: publish a resource and manage its scan reference

**Goal:** Create a merchant-owned resource description and expose a controlled public reference.

1. Register or sign in through the merchant account surface.
2. Complete the required account verification and merchant KYC steps for the operation.
3. Call the merchant API resource list/create routes:
   - `GET /merchant-api/sanctum/resources`
   - `POST /merchant-api/sanctum/resources`
4. Create or rotate a scan reference:
   - `POST /merchant-api/sanctum/resources/{resourceId}/scan-reference`
   - or manage existing references through `/merchant-api/sanctum/scan-references`.
5. Share the QR or public scan link with prospective participants.
6. Add provenance events through the supported resource workflow where available.
7. Archive a resource using `DELETE /merchant-api/sanctum/resources/{resourceId}` when it should no longer be published as active.

**Authorization:** Merchant API authentication, status and two-factor checks apply. Resource/reference creation applies API KYC middleware. Exact requirements should be checked in `routes/api/merchant_api.php` and the corresponding API guides.

**Boundaries:** Publishing a resource is a merchant declaration. It does not create independently verified inventory or reserve stock.

## 6. Merchant journey: issue and complete an exchange

**Goal:** Make a bilateral offer and record the parties' actions.

1. Select a merchant-owned resource and a named buyer account.
2. Submit an offer through `POST /merchant-api/sanctum/exchanges`.
3. The exchange record stores buyer/merchant/resource links, resource snapshots, quantity, unit, amount, currency, terms and expiry.
4. The buyer reviews the offer and accepts or declines through the buyer API.
5. After acceptance, the merchant may dispatch through `POST /merchant-api/sanctum/exchanges/{exchangeId}/dispatch`.
6. The buyer may record receipt through `POST /api/user/sanctum/exchanges/{exchangeId}/receipt`.
7. If necessary, participants can open or participate in a dispute using the exchange dispute routes.
8. The buyer may submit a payment reference through `POST /api/user/sanctum/exchanges/{exchangeId}/payment-reference`.

**Authorization:** Offer issuance requires the merchant API authentication context, merchant status/two-factor checks, merchant PIN and API KYC. Dispatch/cancel use the merchant PIN guard. Buyer acceptance, decline, receipt and dispute mutations use the buyer authentication context and PIN guard. Payment evidence submission also applies API KYC.

**Boundaries:** Dispatch and receipt are participant declarations. Payment reference submission is unverified evidence. The workflow does not send funds, reserve stock or reconcile with a provider.

## 7. Buyer journey: receive an offer, act and retain a record

**Goal:** Understand and respond to an exchange.

1. Sign in to the user account.
2. Review received offers through `GET /api/user/sanctum/exchanges`.
3. Inspect the merchant, resource snapshot, quantity, unit, amount, currency, terms and expiry.
4. Accept or decline using the corresponding exchange action.
5. After dispatch, record receipt or open a dispute if there is disagreement.
6. Submit payment evidence when the relevant step and requirements permit.
7. Review the current evidence version and exchange history.
8. Access a participant-scoped provenance export where the route and authorization checks permit.

**Privacy:** The buyer receives participant-scoped information. A public scan visitor does not receive the same private exchange or evidence information.

## 8. Dispute journey: raise, discuss and submit evidence

**Goal:** Create an attributable record of disagreement and supporting material.

1. An exchange participant opens a dispute for the exchange.
2. Participants add messages to the dispute timeline.
3. A participant may propose a resolution. The other party may accept or reject it; an opener may withdraw the dispute where allowed.
4. Participants may upload private dispute evidence through the relevant evidence route.
5. Authorized platform administrators may review the evidence, download it under the review workflow and record a review decision.
6. Where a mandate is granted, an eligible verifier institution member may produce an independent attestation.
7. A participant may appeal an attestation through the supported appeal workflow. An administrator records the appeal decision.

**Important distinctions:** A dispute file is not the same as payment-reference evidence. An administrator's evidence review is not an independent attestation. An attestation is a scoped verifier statement, not a legal judgment or a guarantee that the underlying claim is true.

## 9. Verifier journey: receive authority and submit an attestation

**Goal:** Record an evidence assessment within a controlled mandate.

1. An administrator creates or manages a verifier institution.
2. The administrator invites a user account to become a member.
3. The institution/member credentials are reviewed and the membership is activated according to the registry workflow.
4. An administrator grants an evidence-specific mandate to the institution, with a scope, reason and expiry.
5. The verifier member reviews the mandate and relevant evidence within its authorized access.
6. The verifier declares any conflict in relation to the mandate.
7. Where eligible, the member submits an attestation with scope, method, outcome and basis summary.
8. Corrections or withdrawals are recorded as revisions, not silent edits.
9. A reassessment is a new linked attestation by a different eligible membership, as required by the current reassessment workflow.

**Authorization:** Verifier APIs are under the authenticated user API surface with active-user/two-factor checks and controller/service checks for membership, mandate, evidence and conflicts. The registry is administered through the admin route group.

**Boundaries:** The platform does not thereby certify the institution under an external accreditation regime. An attestation cannot be generalized beyond its recorded scope and evidence.

## 10. Administrator journey: operate platform review workflows

**Goal:** Perform defined administrative duties with traceable authority.

An authorized administrator may use the admin route surface to:

- review manual user identity checks and configure the optional buyer identity gate;
- review private dispute evidence;
- create and manage verifier institutions and memberships;
- record verifier credential reviews;
- grant, revoke or otherwise manage evidence verification mandates;
- inspect and decide verifier appeals; and
- administer the Sanctum Scan internal settlement state machine.

Admin routes are under the configurable admin prefix. The default URL may be `/admin`, but documentation and integrations should not assume that prefix is fixed.

**Settlement caution:** The internal settlement workflow records administrative decisions against submitted evidence. It does not debit/credit a QRPay wallet, call a provider or prove an external transfer.

## 11. Legacy QRPay journeys outside Sanctum Scan

These are separate account/product journeys and should be documented in their own detailed user manuals:

| Actor | Existing journey examples | Relevant surfaces |
|---|---|---|
| User | Registration, email/SMS verification, KYC, PIN/2FA, wallet funding, send/receive/request money, bill pay, mobile top-up, remittance, payment links and virtual cards | User web panel and `/api/user` routes |
| Merchant | Registration, verification, KYC, gateway settings, developer credentials, QR checkout, payment links and transaction history | Merchant web panel and `/merchant-api` routes |
| Agent | Registration, verification, KYC, wallet, money-in/money-out, remittance and transaction history | Agent web panel and `/agent-api` routes |
| Administrator | Account/KYC care, roles/permissions, gateway/currency configuration, transaction review, reports, content and system operation | Admin panel under configurable prefix |

These inherited flows should not be assumed secure or production-ready solely because routes and controllers exist. Review the current [Risk Register](../engineering/RISK_REGISTER.md) and [Financial Controls](../finance/FINANCIAL_CONTROLS.md).

## 12. Failure and exception handling principles

For each user journey, the eventual UI and API documentation should specify:

- authentication expired or wrong account guard;
- account inactive, blocked or incomplete verification;
- missing KYC, PIN or two-factor requirement;
- ownership mismatch or unauthorized object access;
- invalid, expired, revoked or archived reference/resource;
- offer expired, declined, cancelled or in an invalid state;
- duplicate or superseded evidence submission;
- dispute already exists or is not in a permitted state;
- verifier membership, mandate, scope or conflict check fails;
- uploaded evidence fails type, size or storage validation;
- provider response is pending, mismatched, delayed or unavailable; and
- internal and external records disagree.

Never represent a timeout, absent callback or participant screenshot as proof that a payment succeeded.

## 13. Route references

- Public scan: `routes/web.php`, `routes/api/api.php`
- Buyer and verifier APIs: `routes/api/api.php`
- Merchant APIs: `routes/api/merchant_api.php`
- Administrative workflows: `routes/admin.php`
- Account registration and authentication: `routes/auth.php`
- API authentication and actor guards: `ARCHITECTURE.md` §6
- Capability and test status: `FEATURE_MAP.md`

Related documents: [Product Boundaries](PRODUCT_BOUNDARIES.md), [Product Overview](PRODUCT_OVERVIEW.md), [Glossary](../domain/GLOSSARY.md), [Domain Model](../domain/DOMAIN_MODEL.md), [Data Dictionary](../domain/DATA_DICTIONARY.md).
