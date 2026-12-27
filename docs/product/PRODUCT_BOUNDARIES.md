# Product Boundaries — QRPay and Sanctum Scan

**Document ID:** AS-PROD-001
**Status:** Maintainer design baseline
**Version:** 0.1.0
**Last reviewed:** 2026-12-27
**Maintainer:** Atlas Sanctum
**Repository:** qrpay-web-new-file-v5.7.0

## 1. Purpose

This document defines the product and system boundary between the inherited QRPay application and the Sanctum Scan protocol module being developed in the same repository. It is intended to prevent product language, architecture diagrams, APIs and implementation plans from conflating payment processing with the wider record of an economic exchange.

The repository contains a substantial Laravel commerce application and a bounded Sanctum Scan module. They share a repository and selected platform facilities, but they are not interchangeable domains.

**Core distinction:** QRPay provides inherited commerce and financial application capabilities. Sanctum Scan provides an open-protocol direction for identifying economic participants and resources, recording exchange agreements and events, managing evidence and disputes, and making provenance records verifiable.

A QR code is an interface and resolver entry point. It is not, by itself, proof of identity, ownership, quality, delivery, payment or settlement.

## 2. Product definitions

### 2.1 Legacy QRPay application

The legacy QRPay application is the existing Laravel platform in this repository. Its documented product surface includes separate user, merchant, agent and administrator experiences; wallets and transaction records; payment links; a merchant QR payment gateway; payment-provider adapters; bill payment; mobile top-up; remittance; gift cards; virtual cards; support; notifications; reporting; and an installer.

The Feature Map labels many inherited features **Implemented (static)**. That label is an inventory observation, not a claim that every inherited feature is covered by automated tests, independently audited, or ready for production use.

### 2.2 Sanctum Scan protocol module

Sanctum Scan is an Atlas Sanctum initiative exploring an open, interoperable protocol for economic exchange. Its documented implementation slices include:

- opaque scan references and public scan resolution;
- merchant-owned economic resource records;
- bilateral exchange offers and agreement snapshots;
- dispatch and receipt declarations;
- participant-submitted payment evidence;
- disputes and private evidence;
- platform review and independent verifier governance;
- versioned attestation revisions and reassessment;
- participant-scoped provenance exports and offline manifest verification; and
- an internal settlement workflow that records administrative decisions without moving funds.

The protocol specification and JSON schemas are drafts for technical review. The presence of a protocol object or schema does not mean that every Laravel endpoint emits that shape or that a third-party implementation is conformant.

### 2.3 Atlas Sanctum

Atlas Sanctum is the institution and stewardship context for the initiative. It may publish research, convene implementation partners, maintain protocol specifications and coordinate future public-interest pilots. It is not a payment rail, bank, wallet custodian or regulator merely by virtue of maintaining this repository.

## 3. System context

The following context is a logical boundary, not a deployment topology or claim that every integration is enabled in production.

| Domain | Primary responsibility | Primary records | Must not be mistaken for |
|---|---|---|---|
| QRPay identity and panels | Account access for users, merchants, agents and administrators | Account, authentication and profile records | Universal legal identity proof |
| QRPay financial application | Existing wallet, transaction, payment-link and gateway workflows | Wallet and transaction records, provider references and callbacks | A proven double-entry ledger or independently reconciled financial statement |
| Payment provider or financial rail | External authorization, collection, transfer, capture, settlement, reversal or refund where supported | Provider-side transaction and settlement records | A local application status |
| Sanctum Scan registry | Identify a scan reference and describe a merchant-declared resource | Scan reference, resource and provenance events | Proof of title, quality, availability or physical existence |
| Sanctum Scan exchange | Record offer, acceptance, agreement, dispatch and receipt declarations | Exchange, agreement snapshot and event history | A payment instruction or custody of funds |
| Sanctum Scan evidence and review | Preserve submissions, dispute material, review and verifier statements | Evidence versions, dispute events, review decisions and attestations | Automatic truth, legal adjudication or guaranteed independent assurance |
| Provenance export and verifier | Produce and inspect a bounded record of documented claims and events | Export manifest, digest and verification result | Proof that the underlying real-world claim is true |
| Future integration adapters | Connect exchange records to authorized external services through explicit contracts | Adapter requests, receipts, reconciliation records and audit events | Permission to bypass provider, legal or financial controls |

## 4. Capability and implementation boundaries

| Capability | Repository evidence | Boundary and interpretation |
|---|---|---|
| User, merchant and agent accounts | Legacy route, guard and controller surfaces documented in ARCHITECTURE.md and FEATURE_MAP.md | Separate application account types; not automatically a unified identity network. |
| Wallets and money movement | Legacy wallet models, transaction controllers and payment flows | Inherited financial behavior. Apply the risk register and financial controls before treating any path as safe for live funds. |
| QR payment gateway | Legacy merchant API and hosted payer checkout | A payment workflow, distinct from the public Sanctum Scan resolver. |
| Public economic scan | Sanctum Scan resolver and public scan page | Informational projection of merchant-declared resource data; no payment, ownership or quality proof. |
| Economic exchange | Sanctum Scan bilateral exchange service and API guides | Records agreed terms and participant events; does not itself transfer money or reserve inventory. |
| Payment evidence | Sanctum Scan payment-evidence records and versioning decisions | A participant-submitted reference is evidence to review, not proof of a provider-confirmed transfer. |
| Internal settlement workflow | M016 settlement state machine and its ADR/test references | A recorded internal decision workflow only. The state named settled is not proof that funds moved. |
| Independent verification | Verifier registry, mandates, attestations and reassessments | Records attributed verifier statements within defined mandates; does not establish universal legal or scientific truth. |
| Provenance export | Participant-scoped manifest and offline verifier documentation | Provides a scoped, integrity-checkable record. A digest detects content changes; it does not prove the source claim is true. |
| External payment-rail integration for Sanctum Scan | Deferred in the engineering roadmap | Requires a separate architecture decision, provider authority, API contract, tests, operational reconciliation and legal review as applicable. |

Use FEATURE_MAP.md and ROADMAP-STATUS.md for current milestone state. Do not copy status labels into this document without checking their evidence and date.

## 5. Actors and responsibilities

| Actor | QRPay responsibility | Sanctum Scan responsibility |
|---|---|---|
| Public visitor | Browse public pages or permitted payment-link/checkout surfaces | Resolve a public scan reference and see the permitted public projection |
| User / buyer | Use the user panel and supported payment capabilities | Receive offers, accept or decline, confirm receipt, submit evidence and access participant-scoped records |
| Merchant | Manage merchant account, gateway configuration and supported commerce functions | Register resources, issue offers, dispatch exchanges and access merchant-scoped records |
| Agent | Use the existing agent workflows where enabled | No special protocol authority is implied by being a QRPay agent |
| Administrator / operator | Perform explicitly authorized platform administration | Review specified identity, evidence or settlement workflow actions under the applicable authorization controls |
| Independent verifier | No general QRPay financial authority | Act only within a verified institutional membership, mandate, conflict and appeal process |
| Payment provider | Operate its own payment API, callback and settlement processes | Remains authoritative for provider-side payment status and settlement evidence |
| Atlas Sanctum maintainer | Maintain the repository and application | Steward protocol documents and change process; does not override participant, provider or verifier authority |

An administrator's platform review is not a substitute for an external provider confirmation. An independent verifier's attestation is not a platform payment authorization.

## 6. Trust and data boundaries

The implementation must preserve the distinction between:

1. **Identity:** which authenticated account or protocol participant performed an action.
2. **Assertion:** what a participant or merchant says happened.
3. **Evidence:** what material or reference was submitted in support of an assertion.
4. **Review:** what an authorized platform reviewer decided within their role.
5. **Attestation:** what an independent verifier states under a mandate.
6. **External confirmation:** what a payment provider, bank or other authoritative system confirms.
7. **Outcome:** what can be supported by the combined record, including unresolved disagreement.

Do not collapse these into a single trust score or a generic verified badge. Public views should disclose the source and scope of a claim, and must not expose private evidence or internal-only settlement information.

The protocol's privacy principle is data minimization: public scan payloads should contain only information intended for public disclosure. Authentication credentials, payment secrets, private identity documents and sensitive evidence must not be embedded in QR payloads or public URLs.

## 7. Required integration contract

Any future connection between Sanctum Scan and QRPay wallets or external payment providers must be proposed as a separate, reviewed integration. At minimum, the design must define:

- which system creates the payment instruction and which system owns the financial record;
- the participant and authorization model for every state-changing operation;
- a stable correlation identifier between the exchange and external payment record;
- the exact provider events that establish authorization, capture, transfer, settlement, failure, reversal or refund;
- signature verification, replay protection, idempotency and duplicate-event handling;
- currency, amount, fee and rounding rules;
- atomicity, locking, retry and timeout behavior;
- reconciliation and exception handling when systems disagree;
- privacy, retention, audit and incident-response responsibilities; and
- rollback, support ownership and release gates.

An exchange event may refer to an external payment record, but it must not fabricate a provider event or convert a participant-submitted reference into provider confirmation.

## 8. Explicit non-goals and prohibited assumptions

The repository's current Sanctum Scan boundary does not, by itself:

- custody, debit, credit, transfer or reserve funds;
- create or operate a wallet or financial ledger;
- confirm that a provider has settled a payment;
- prove that goods were delivered merely because receipt was declared;
- prove resource ownership, quality, certification or availability;
- guarantee legal identity, KYC, AML or sanctions compliance;
- adjudicate a legal dispute;
- guarantee that a hashed provenance manifest describes a true real-world event;
- authorize an AI agent to move funds or make binding financial decisions; or
- establish that inherited QRPay capabilities are production-ready.

These capabilities may be researched, but they require separate decisions, authorization and evidence. Proposed work must be labeled as planned until it is implemented and verified.

## 9. Repository references

- [Repository README](../../README.md) — project overview and protocol entry point.
- [Architecture Baseline](../../ARCHITECTURE.md) — runtime and module boundaries.
- [Feature Map](../../FEATURE_MAP.md) — capability inventory, workflows and non-goals.
- [Protocol Specification](../protocol/SPECIFICATION.md) — language-independent protocol contract.
- [Protocol JSON Schemas](../protocol/schemas/README.md) — machine-readable draft contracts.
- [Engineering Roadmap Status](../engineering/ROADMAP-STATUS.md) — evidence-backed milestone status.
- [Financial Controls](../finance/FINANCIAL_CONTROLS.md) — financial integrity and future integration controls.
- [Source Provenance](../security/source-provenance.md) — inherited-source and licensing review.

## 10. Review requirements

Review this document whenever a change:

- connects Sanctum Scan to wallets, payment gateways or provider callbacks;
- changes the source of truth for identity, resources, exchange events or payment status;
- introduces a new participant, verifier or operator role;
- changes public/private data projections;
- expands the meaning of a verification or settlement status; or
- changes the product's stated non-goals.

Any change that alters an authority boundary should be accompanied by an ADR and corresponding tests before implementation.
