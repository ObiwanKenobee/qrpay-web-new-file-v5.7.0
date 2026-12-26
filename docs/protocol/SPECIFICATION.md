# Sanctum Scan Protocol Specification

**Document ID:** SSC-PS-001  
**Version:** 0.1.0  
**Status:** Draft for technical review  
**Document type:** Protocol and interoperability specification  
**Maintainer:** Atlas Sanctum  
**Repository:** https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0  
**Last updated:** 2 December 2026

---

## Abstract

Sanctum Scan is an open protocol initiative for identifying economic participants and resources, expressing exchange intent, recording agreed terms, capturing participant actions, preserving evidence, and making the resulting record available for verification and accountable coordination.

A QR code is an entry point into the protocol, not the protocol itself. The protocol is concerned with the relationships and evidence surrounding economic activity: who is involved, what is being offered, what terms were agreed, what each participant declared, what evidence was submitted, which reviews or attestations were made, and what can reasonably be concluded from the resulting record.

This document defines the logical model, lifecycle semantics, trust boundaries, data handling principles, interoperability direction, and conformance expectations for Sanctum Scan. It is written independently of any particular programming language, framework, database, or payment provider.

The current Laravel application is the first reference implementation. It contains implemented slices for opaque scan references, merchant-owned resources, bilateral exchanges, disputes, private evidence, review and verifier workflows, provenance exports, and an internal settlement state machine. These capabilities do not mean that every future protocol feature described here exists in production. Implementation status is tracked separately in the repository's Feature Map, Engineering Roadmap, API documentation, tests, and accepted Architecture Decision Records.

**Important boundary:** The current Sanctum Scan module does not custody funds, debit or credit wallets, execute external transfers, or independently confirm settlement on a payment rail. It records exchange facts, evidence, and internal decisions. Any future movement of funds must be separately specified, authorised, integrated, tested, and reviewed.

---

## 1. Purpose and scope

### 1.1 Purpose

This specification provides a common technical vocabulary and target contract for:

- implementers building Sanctum Scan-compatible services or clients;
- merchants and organisations publishing economic resources;
- participants creating and accepting exchange offers;
- developers integrating QR resolution and exchange workflows;
- evidence reviewers and independent verifiers;
- researchers evaluating provenance, trust, and economic coordination;
- maintainers evolving the protocol without conflating protocol decisions with application-specific code.

### 1.2 In scope

Version 0.1 defines:

1. protocol roles and trust domains;
2. opaque scan-reference resolution;
3. economic resource representation;
4. bilateral exchange offers and lifecycle states;
5. event and declaration semantics;
6. payment-reference and settlement-record boundaries;
7. disputes and private evidence;
8. platform reviews and independent attestations;
9. participant-scoped provenance exports and offline integrity checking;
10. privacy, security, interoperability, and conformance principles;
11. the relationship between the protocol and the current Laravel reference implementation.

### 1.3 Out of scope

This version does not define or claim to implement:

- a universal identity provider or national digital identity system;
- a global person, organisation, or legal-entity registry;
- custody, escrow, lending, deposit-taking, or transfer of funds;
- payment-rail execution or provider-side settlement confirmation;
- a universal merchant, product, quality, or sustainability certification;
- automated legal adjudication, arbitration, or dispute compensation;
- a universal trust score or reputation ranking;
- a complete offline transaction synchronisation protocol;
- a production-grade public-key infrastructure or protocol-wide signature scheme;
- a universal product taxonomy, unit ontology, or commodity grading standard;
- cross-border foreign-exchange execution or regulatory clearance;
- a complete machine-readable JSON Schema and OpenAPI contract for every future capability.

These items may be addressed by later specifications, integrations, or jurisdiction-specific profiles. They must not be represented as available solely because they appear in the long-term architecture.

### 1.4 Relationship to other repository documents

This file defines protocol-level concepts. It does not replace:

- the root README, which introduces the project;
- the Whitepaper, which explains the thesis and intended societal value;
- ARCHITECTURE.md, which documents the current application architecture;
- FEATURE_MAP.md and the Engineering Roadmap, which record implementation status;
- API guides, which document current HTTP endpoints;
- ADRs, which record specific accepted or proposed architectural decisions;
- SECURITY.md, which governs vulnerability reporting and security policy.

Where a protocol-level statement and a current implementation detail differ, this specification describes the intended protocol boundary and the implementation documents describe what the current reference platform actually does. An explicit conformance statement must distinguish the two.

---

## 2. Normative language and document status

The key words **MUST**, **MUST NOT**, **REQUIRED**, **SHOULD**, **SHOULD NOT**, and **MAY** are used as normative terms.

- **MUST / MUST NOT** identify requirements needed for correctness, safety, or interoperability within the stated scope.
- **SHOULD / SHOULD NOT** identify strong recommendations that may be departed from only when the reason and compensating controls are understood.
- **MAY** identifies an optional capability.

This is a draft specification, not a ratified external standard. The normative language describes the proposed protocol contract for review. It does not imply that every requirement is already implemented or independently audited.

### 2.1 Versioning

The document version uses semantic versioning:

- **Major:** incompatible changes to protocol semantics or required data structures.
- **Minor:** backwards-compatible capabilities or optional fields.
- **Patch:** clarifications and corrections that do not change protocol behaviour.

Implementations MUST identify the protocol profile and schema version they support. Unknown major versions MUST NOT be silently interpreted as compatible.

The current provenance export format has its own schema version, 1.0.0. That version is distinct from this document's version.

### 2.2 Extension fields

Protocol objects SHOULD support clearly namespaced extension fields. Implementations MUST NOT assign new meaning to an existing field in a way that changes its interpretation for existing consumers. Consumers SHOULD ignore unknown optional fields, while rejecting unsupported required capabilities or unsupported major schema versions.

---

## 3. Design principles

### 3.1 A scan resolves context

A QR code or scan reference resolves a resource or an action context. It is not itself proof of identity, ownership, quality, delivery, payment, or authority.

### 3.2 Evidence is distinct from assertion

A participant's statement, a platform administrator's review, an institutional attestation, a payment-provider event, and a measured real-world outcome are different evidence classes. They MUST remain distinguishable in data models, user interfaces, exports, and reports.

### 3.3 Preserve the history

Material exchange actions, evidence submissions, decisions, revisions, appeals, and attestations SHOULD be append-only. Corrections SHOULD be recorded as new linked records rather than silently rewriting history.

### 3.4 Least privilege and data minimisation

An actor SHOULD receive only the data required for the action or role they are authorised to perform. Public scan resolution MUST NOT disclose private participant records, private dispute evidence, authentication secrets, or payment credentials.

### 3.5 Interoperate with existing systems

The protocol SHOULD work alongside existing banks, mobile-money providers, payment service providers, enterprise systems, cooperative systems, and public institutions. It MUST NOT require adoption of a new currency, blockchain, wallet, or payment provider.

### 3.6 Human authority remains explicit

High-impact decisions such as identity review, evidence assessment, verifier appointment, and financial reconciliation MUST have an identifiable accountable actor or documented automated rule. An automated system MUST NOT disguise a prediction or heuristic as an independent verification.

### 3.7 Local context, portable contracts

Implementations MAY adapt onboarding, identity assurance, language, units, payment rails, and governance to a jurisdiction. They SHOULD preserve portable protocol concepts and clearly disclose where local profiles change behaviour.

---

## 4. Protocol actors and trust domains

### 4.1 Actors

| Actor | Protocol responsibility |
|---|---|
| Resource publisher | Creates and maintains a resource record and may issue a scan reference |
| Merchant | Offers goods or services and participates in exchanges |
| Buyer | Receives an offer, accepts or declines, and records buyer-side actions |
| Participant | Generic term for a buyer or merchant that is party to an exchange |
| Platform operator | Operates the reference service, manages platform controls, and may review records |
| Evidence submitter | Supplies an evidence item in a dispute or review process |
| Institutional verifier | Acts under a specific institution, membership, credential scope, conflict declaration, and evidence-specific mandate |
| Payment provider | External system that may execute or report on a payment; it is not currently integrated into the Sanctum Scan exchange module |
| Public viewer | Resolves a public scan reference without receiving private exchange information |
| Integrator | Builds a client, service, adapter, or other system that interoperates with Sanctum Scan |

An individual or organisation may perform more than one role, but each action MUST be attributed to the actual authenticated actor and role used for that action. A request body MUST NOT be trusted to select the actor on whose behalf a protected action is performed.

### 4.2 Trust domains

The protocol distinguishes at least these trust domains:

1. **Public information:** information intentionally published for public scan resolution.
2. **Participant-private information:** exchange terms, participant history, and other information available only to authorised participants.
3. **Restricted evidence:** private files and evidence metadata available only to authorised participants, reviewers, or specifically mandated verifiers.
4. **Platform governance records:** identity reviews, operator decisions, credential reviews, mandate records, and administrative audit information.
5. **External provider information:** records received from a bank, mobile-money operator, payment provider, registry, or other external system.
6. **Derived intelligence:** metrics, inferences, risk signals, predictions, and impact assessments derived from underlying records.

The data owner, permitted audience, source, and trust status SHOULD be represented or documented for each information class.

### 4.3 Authentication and authorisation

The protocol does not mandate one universal authentication mechanism. Implementations MAY use OAuth 2.0, OpenID Connect, mTLS, passkeys, signed requests, enterprise identity systems, or other appropriate mechanisms.

However:

- state-changing actions MUST be authenticated;
- access MUST be authorised for the specific resource and action;
- participant data MUST be scoped to the authenticated participant;
- verifier access MUST be scoped to a valid mandate and verification purpose;
- administrative actions MUST use an explicit privileged authorisation path;
- public scan resolution MUST remain read-only unless a separate, authenticated action is explicitly invoked.

The current reference implementation uses Laravel Passport for user and merchant API guards and existing protected administrator workflows. This is an implementation detail, not a protocol-wide requirement.

---

## 5. Core protocol objects

This section describes the logical objects. A first machine-readable Draft 2020-12 schema package is now published at [docs/protocol/schemas](schemas/README.md), version 0.1.0. Those schemas are draft protocol-facing contracts; they are not a database schema, do not yet define every nested projection, and do not claim that the Laravel API emits every field exactly as written.

### 5.1 Common object requirements

A protocol object SHOULD have:

- a stable object identifier;
- an object type;
- a schema or representation version where applicable;
- a creation or effective timestamp;
- an issuing or responsible actor where applicable;
- an explicit status where its lifecycle requires one;
- a provenance or source description for material claims.

Identifiers MUST NOT be treated as secrets unless the object is explicitly designed as a bearer capability. Sensitive authority MUST be enforced by authentication and authorisation, not obscurity alone.

A type-qualified UUIDv4 URN profile is proposed for protocol object identifiers in [ADR 0024](../decisions/0024-stable-protocol-identifiers.md). That ADR is proposed, not accepted; the current schema package therefore retains its broader identifier pattern until the profile is reviewed and a compatibility change is approved.

### 5.2 Participant

A participant is an individual or organisation that can be represented in the system and may take part in an exchange.

A participant representation MAY include:

- protocol participant identifier;
- participant type;
- public display name or handle;
- jurisdiction or locality;
- contact or service endpoints where disclosure is authorised;
- credential references;
- status and lifecycle information.

Public scan views MUST disclose only deliberately published participant information. A public merchant identity in the current reference implementation is limited to a business name and handle.

The protocol does not assert that an application account maps one-to-one to a verified real-world person. Identity assurance MUST state the method, reviewer or issuer, scope, date, and limitations.

### 5.3 Scan reference

A scan reference is an opaque lookup reference used to resolve a public scan resource.

The reference SHOULD be generated from cryptographically secure randomness with sufficient entropy to prevent practical guessing. The current reference implementation uses 256-bit random tokens and stores a SHA-256 hash rather than the raw token.

A conforming reference service MUST:

- validate reference syntax and format;
- resolve only references that exist and are active;
- check expiry and revocation;
- enforce resource and publisher availability;
- avoid disclosing internal database identifiers or token hashes in public responses;
- rate-limit public resolution;
- avoid embedding personal information, credentials, or payment secrets in the QR payload.

A reference MUST be revocable. A rotation operation SHOULD invalidate the old reference when the resource owner or authorised operator requests rotation.

A reference is not a credential and MUST NOT, by itself, authorise a payment, resource transfer, or disclosure of private evidence.

### 5.4 Economic resource

A resource is an identifiable good, product, agricultural batch, asset, service, or other object of economic activity.

The initial reference implementation supports merchant-owned products and agricultural batches.

A resource MAY include:

| Field | Meaning |
|---|---|
| Resource identifier | Stable internal or protocol identifier |
| Resource type | For example, product or agricultural batch |
| Display name | Human-readable title |
| Description | Publisher-supplied description |
| Category | Publisher-supplied classification |
| Reference code | Publisher's own reference, if supplied |
| Variety | Relevant product or crop variety |
| Origin label | Declared origin or locality |
| Occurred date | Harvest, production, or other relevant date |
| Quantity | Declared quantity where applicable |
| Unit | Unit associated with the declared quantity |
| Publisher | Authenticated resource owner |
| Status | Publication or lifecycle state |
| Provenance events | History of resource declarations and changes |

Each field MUST be interpreted according to its source. For example, a merchant-provided origin label is a merchant declaration; it is not automatically a geospatially verified origin.

Public display of quantity and unit MUST label them as declared unless a stronger verification process is linked to the exact value. The current reference implementation exposes declared quantity and unit where present; ADR 0013 defines that boundary.

### 5.5 Exchange offer

An exchange offer is a proposal issued by a merchant to a named buyer for a particular resource under specified terms.

The logical offer contains:

- offer or exchange identifier;
- resource identifier and resource snapshot;
- merchant participant;
- named buyer participant;
- quantity and unit;
- total agreed amount;
- currency code;
- terms and conditions text or reference;
- issue timestamp;
- expiry timestamp;
- current exchange state.

The amount represents the total amount agreed for the specified quantity unless a future protocol profile explicitly defines another pricing model. Amounts and quantities SHOULD be represented as decimal strings or another precision-preserving numeric form; binary floating-point values MUST NOT be used for financial arithmetic.

Currency SHOULD use an agreed, machine-readable currency code. The current reference API requires a three-letter uppercase code; future conformance profiles SHOULD identify the exact currency-code registry and validation rules.

An offer MUST identify the buyer. It MUST NOT be accepted by a different account. The resource must be available and published at the time an offer is created, and the offer MUST snapshot material resource and agreement terms so later resource edits do not silently rewrite the accepted agreement.

The current API uses an offer lifetime with a default of 72 hours and a permitted configured range of 1 to 168 hours. These values are reference-implementation defaults, not universal economic rules.

### 5.6 Exchange

An exchange is the bilateral record created from an offer and its subsequent participant actions.

An exchange SHOULD preserve:

- the original offer;
- the accepted resource and terms snapshot;
- buyer and merchant identities as represented by the service;
- all lifecycle events;
- payment evidence references;
- dispute and evidence references;
- settlement-record events where supported.

An exchange is not necessarily a payment. Acceptance of an offer is not proof of payment. Dispatch is not proof of delivery. A buyer receipt confirmation is a buyer declaration, not independent delivery proof.

### 5.7 Event

An event records a material action or observation concerning a protocol object.

A logical event SHOULD include:

- event identifier;
- subject object identifier;
- event type;
- event timestamp;
- recorded timestamp;
- actor or source attribution;
- event status or declaration class;
- a bounded data payload or reference to a related record.

Events that establish a material history SHOULD be immutable. If an event is wrong, a new correction, supersession, appeal, or review event SHOULD be appended. An implementation MAY maintain a mutable current-state projection, but it MUST preserve the event history needed to explain how that projection was reached.

The protocol SHOULD distinguish when an action occurred from when the platform recorded it. The current reference implementation uses actor-attributed exchange events and database creation timestamps. A full cross-system event-time standard remains a future protocol task.

### 5.8 Evidence item

An evidence item is a participant-supplied file, document, structured record, or reference offered in support of a claim.

Evidence metadata SHOULD include:

- evidence identifier;
- evidence type;
- submitting participant and role;
- submission timestamp;
- caption or description;
- media type and size where file-based;
- content digest where integrity matters;
- access classification;
- review and attestation references.

Evidence MUST be treated as a submitted artifact, not as automatically true. Private evidence MUST NOT be published through public scan endpoints.

The current reference implementation accepts PDF, JPEG, and PNG dispute evidence with a 10 MiB limit, stores files on a private disk, and verifies SHA-256 before protected download or review. These are current implementation limits, not universal protocol constraints.

### 5.9 Review and attestation

A review is an assessment made by an authorised platform reviewer. An attestation is an assessment made by an independent institutional verifier acting under a specific mandate.

The two MUST remain separate.

A platform review SHOULD record the reviewer, method, evidence digest reviewed, outcome, summary, and timestamp.

An independent attestation SHOULD record:

- institution and verifier membership;
- evidence identifier and digest;
- verification scope;
- mandate identifier and expiry;
- conflict declaration;
- outcome;
- methodology or summary;
- timestamp;
- any revision, appeal, or reassessment linkage.

The current verifier workflow uses outcomes such as corroborated, not_corroborated, and unable_to_assess. It also has credential review, conflict declaration, mandate, revision, appeal, and reassessment concepts. A registry entry or administrator review does not automatically prove legal accreditation or professional licensing.

---

## 6. Scan and QR resolution protocol

### 6.1 QR payload

A QR payload SHOULD resolve to a stable HTTPS resource URL containing an opaque reference, for example:

~~~text
https://example.org/scan/{opaque-reference}
~~~

The host shown above is illustrative. An implementation MUST use its own approved origin.

A QR payload MUST NOT contain:

- raw identity documents or government identifier numbers;
- passwords, access tokens, API credentials, or private keys;
- private evidence files or direct private storage paths;
- payment PINs or other payment authorisation secrets;
- unnecessary personal data;
- a claim of verification that is not supported by a linked review or attestation.

A QR code may be copied or photographed. Implementations MUST assume that the QR payload is publicly observable.

### 6.2 Resolution flow

The recommended resolution sequence is:

~~~mermaid
flowchart TD
    A[Scan QR code] --> B[Extract HTTPS reference URL]
    B --> C[Validate reference syntax]
    C --> D[Resolve reference record]
    D --> E{Active and not expired?}
    E -- No --> F[Return non-sensitive unavailable result]
    E -- Yes --> G[Check revocation and resource status]
    G --> H{Resource available?}
    H -- No --> F
    H -- Yes --> I[Load authorised public projection]
    I --> J[Display declared information and provenance labels]
    J --> K[Offer separate authenticated actions where applicable]
~~~

Public resolution MUST be read-only. A public scan response MUST NOT silently accept an offer, confirm receipt, submit evidence, initiate payment, or change a resource.

### 6.3 Public and private projections

The public scan projection MAY include:

- merchant public display name and handle;
- resource display name and description;
- public category and product details;
- declared origin, date, quantity, and unit where published;
- provenance events intended for public display;
- reference status and relevant public disclaimers.

It MUST exclude:

- buyer identities and private exchange history;
- negotiated prices unless deliberately published under a separate policy;
- payment references;
- private dispute content;
- uploaded private evidence;
- identity review history;
- credentials, internal IDs, token hashes, file paths, and security metadata.

### 6.4 Resolution failure

A resolver SHOULD avoid revealing whether an opaque reference once existed if doing so would enable enumeration or unwanted disclosure. Public error responses SHOULD be consistent for unknown, expired, revoked, or unavailable references, while operational logs may retain more specific internal reason codes.

---

## 7. Economic exchange lifecycle

### 7.1 Exchange states

The current reference lifecycle uses the following exchange states:

| State | Meaning |
|---|---|
| offered | A merchant has issued an offer to a named buyer |
| accepted | The named buyer has accepted the offer |
| declined | The named buyer has declined the offer |
| dispatched | The merchant has declared the goods or service dispatched or made available |
| received | The buyer has declared receipt after dispatch |
| cancelled | The offer or exchange was cancelled under an allowed rule |
| expired | The offer expired before acceptance |

These states describe exchange workflow, not financial settlement.

### 7.2 Allowed lifecycle

The initial lifecycle is:

~~~mermaid
stateDiagram-v2
    [*] --> offered
    offered --> accepted: buyer accepts
    offered --> declined: buyer declines
    offered --> cancelled: authorised cancellation
    offered --> expired: offer expires
    accepted --> dispatched: merchant dispatch declaration
    dispatched --> received: buyer receipt declaration
~~~

The exchange lifecycle MUST enforce actor and state preconditions:

- only the named buyer may accept or decline;
- only the issuing merchant may dispatch;
- dispatch is permitted only after acceptance;
- buyer receipt is permitted only after dispatch;
- cancellation and expiry are governed by explicit rules;
- an expired offer MUST NOT be accepted;
- invalid transitions MUST fail without partially mutating the exchange or appending a misleading event.

The current reference API allows merchant cancellation while the offer is awaiting buyer acceptance. Resource archival or unavailability may also prevent further acceptance. Additional cancellation and post-acceptance termination semantics require an explicit later decision.

#### 7.2.1 Timestamp consistency in current-state projections

A protocol exchange-offer projection MUST include a non-null timestamp for each successful lifecycle transition represented by its current state:

- `accepted` requires `accepted_at`;
- `declined` requires `declined_at`;
- `dispatched` requires both `accepted_at` and `dispatched_at`;
- `received` requires `accepted_at`, `dispatched_at`, and `received_at`;
- `cancelled` requires `cancelled_at`;
- `expired` requires a non-null `expires_at` deadline; it is not the timestamp at which the platform recorded the expiry determination.

Timestamps for transitions that have not occurred MUST be omitted or represented as null. Under the current lifecycle, `cancelled` and `expired` are pre-acceptance outcomes; a projection in either state MUST NOT contain acceptance, dispatch, or receipt timestamps. A `declined` projection MUST NOT contain an acceptance timestamp. An `offered` projection MUST NOT contain a timestamp for a later lifecycle transition.

These are snapshot consistency requirements, not proof that the event occurred or that the actor was authorised. The event record remains the source for actor attribution and history. Implementations MUST validate chronological ordering and state-transition authority in their lifecycle service; JSON Schema cannot establish that one arbitrary timestamp is earlier than another or that an expiry time is in the past.

### 7.3 Agreement snapshot

On acceptance, the agreed resource and commercial terms MUST remain inspectable even if the publisher later edits the live resource record.

At minimum, the exchange agreement snapshot SHOULD preserve:

- resource display name and reference;
- agreed quantity and unit;
- total amount and currency;
- terms;
- buyer and merchant participant references;
- offer and acceptance timestamps.

Implementations MUST NOT infer a new agreement from a later resource update.

### 7.4 Event semantics

Offer, acceptance, decline, dispatch, receipt, cancellation, expiry, payment-evidence submission, dispute action, review, and verifier action SHOULD be recorded as distinct events with actor attribution.

A dispatch event means that the merchant declared dispatch or availability. A receipt event means that the buyer declared receipt. Neither event, by itself, represents an independent logistics observation.

### 7.5 Reference implementation event mapping

The Laravel reference implementation uses internal event names, actor guards, and verification labels that are intentionally different from protocol vocabulary. The proposed mapping is published in [`docs/protocol/mappings/laravel-exchange-lifecycle.v0.1.json`](mappings/laravel-exchange-lifecycle.v0.1.json).

The current lifecycle mapping is:

| Laravel event | Protocol event | Implementation actor | Protocol actor | Protocol claim class |
|---|---|---|---|---|
| `offer_issued` | `exchange.offer_issued` | `merchant_api` | participant / merchant | `participant_declared` |
| `offer_accepted` | `exchange.accepted` | `api` | participant / buyer | `participant_declared` |
| `offer_declined` | `exchange.declined` | `api` | participant / buyer | `participant_declared` |
| `dispatch_declared` | `exchange.dispatched` | `merchant_api` | participant / merchant | `participant_declared` |
| `receipt_confirmed` | `exchange.received` | `api` | participant / buyer | `participant_declared` |
| `offer_cancelled` | `exchange.cancelled` | `merchant_api` | participant / merchant | `participant_declared` |
| `offer_withdrawn` | `exchange.cancelled` | `system` | system | `system_recorded` |
| `offer_expired` | `exchange.expired` | `system` | system | `system_recorded` |

The two cancellation causes remain distinguishable through actor attribution and their original descriptions; a system withdrawal MUST NOT be rewritten as a merchant cancellation.

The projection maps the event row's nullable `occurred_at` to protocol `occurred_at` and platform `created_at` to protocol `recorded_at`. An implementation MUST NOT substitute the record time for an unknown occurrence time. Internal `merchant_declared` and `buyer_declared` both map to `participant_declared`; `system_recorded` remains `system_recorded`.

This is a proposed reference mapping, not a serializer or permission to expose event data. It covers no payment, settlement, dispute, evidence, or verifier event family. Event, exchange, and participant IDs require durable protocol mappings under ADR 0024; serializers MUST fail closed when those mappings are missing and MUST NOT expose local integer IDs.


---

## 8. Payment evidence and settlement boundaries

### 8.1 Separate exchange from payment

Sanctum Scan models an exchange and its financial evidence separately. The protocol MUST preserve the distinction between:

1. an agreed amount;
2. a buyer-submitted payment reference;
3. a payment-provider or financial-institution confirmation;
4. an internal platform review decision;
5. an actual transfer or settlement on a payment rail.

These are not interchangeable.

### 8.2 Payment evidence

The current reference implementation allows the buyer to submit:

- payment rail label;
- payment reference;
- amount;
- currency.

The amount and currency MUST match the accepted offer. A submitted reference is marked unverified. It is a buyer-supplied assertion and is not proof that funds were transferred, received, or settled.

Payment evidence is append-only and versioned. After a rejection, the buyer may submit a replacement version that links to the previous version through a supersession reference. Earlier evidence and decisions MUST remain preserved.

### 8.3 Settlement-record states

The reference implementation contains a separate internal settlement state machine with the following concepts:

| State | Meaning |
|---|---|
| awaiting_payment | No payment evidence has been submitted for the current attempt |
| payment_evidence_submitted | A buyer has submitted a payment evidence version |
| payment_verified | An authorised platform administrator has recorded a positive internal review decision |
| payment_rejected | An authorised platform administrator has rejected the submitted evidence version |
| settled | An authorised administrator has recorded the final internal settlement state after the required exchange and verification preconditions |
| cancelled | The settlement record was cancelled consistently with an allowed exchange cancellation path |

A buyer may resubmit after a rejection by appending a new version. The exact transition matrix and actor permissions are governed by the settlement state-machine ADRs and current tests.

A transition MUST be checked against both the current state and the actor permitted to request it. A system actor MUST NOT be a general bypass for state validation. State change and its corresponding audit event SHOULD occur atomically.

### 8.4 Meaning of settled

Within the current reference platform, settled is an internal platform state. It MUST NOT be presented as proof of bank, mobile-money, card, or other provider settlement. The current module does not debit or credit wallets, write to the legacy financial transaction ledger, call payment providers, perform escrow, or issue refunds.

Future payment-rail integration requires a separate specification covering provider authority, signed callbacks or authenticated reconciliation, transaction matching, duplicate and replay handling, failure modes, refunds, chargebacks, accounting reconciliation, and regulatory responsibilities.

### 8.5 Payment providers

A payment provider MAY expose provider-specific transaction identifiers, statements, webhooks, or status queries. A future adapter MUST preserve the source and semantics of provider events. It SHOULD retain provider references and verification evidence without exposing credentials or secrets to the buyer, merchant, public scan page, or general provenance export.

---

## 9. Disputes and evidence

### 9.1 Dispute model

A dispute records disagreement associated with an exchange. The reference implementation supports a bilateral process in which either participant may initiate a dispute after the exchange has been accepted.

The current slice supports:

- a dispute category and opening statement;
- participant-authored messages;
- resolution proposals;
- acceptance or rejection of a proposal by the other participant;
- withdrawal before counterparty response;
- append-only event history.

The current reference implementation permits one dispute record per exchange. A mutually accepted resolution records agreement between participants. It is not a court judgment, regulatory decision, arbitration award, or automatic financial reversal.

### 9.2 Evidence handling

Evidence submission MUST be restricted to authorised participants and permitted dispute states. Evidence files MUST be stored privately and served only after participant or mandate-specific authorisation.

For file-based evidence:

- validate file type and size;
- determine media type from the file, not merely its extension;
- generate server-side storage names;
- compute a content digest;
- do not expose private storage paths;
- verify integrity before protected download or review;
- preserve the original evidence when a later decision disagrees with it.

The current reference implementation supports PDF, JPEG, and PNG uploads up to 10 MiB. Production deployments require additional controls such as malware scanning, durable private object storage, protected backups, retention schedules, access monitoring, and incident handling.

### 9.3 Platform review outcomes

Current platform evidence review uses:

- verified;
- rejected;
- unable_to_verify.

A review MUST identify the reviewer, review method, rationale, and exact evidence digest reviewed. A positive platform review means that an authorised platform reviewer recorded a conclusion using the stated method. It is not independent certification and does not prove a physical event or financial outcome unless the evidence and method genuinely establish that narrower claim.

### 9.4 Dispute and evidence are not settlement commands

A dispute or evidence record MUST NOT silently change an exchange state, wallet balance, payment-provider record, refund state, or financial ledger. Any such effect requires an explicit authorised process outside the current dispute workflow.

---

## 10. Independent verification and verifier governance

### 10.1 Independent verifier boundary

An independent institutional attestation is distinct from a platform administrator review and from a participant statement.

A verifier MUST act under a valid evidence-specific mandate with a defined:

- institution;
- accepted membership;
- verification scope;
- evidence subject;
- evidence digest;
- expiry;
- credential eligibility;
- conflict declaration.

The mandate MUST be checked at the time of evidence access and attestation. Suspending or revoking an institution SHOULD invalidate active mandates.

### 10.2 Credential checks

Institutional registration and verifier qualifications require source and method disclosure. A manually recorded platform check MUST NOT be described as automatic registry verification or legal accreditation unless the relevant external registry or issuer actually confirmed the fact.

A credential review SHOULD record the issuer, reference, jurisdiction, source, method, reviewer, decision, rationale, and expiry where relevant.

### 10.3 Conflict of interest

A verifier MUST disclose a conflict relevant to the mandate before accessing or attesting to the evidence. A no-conflict declaration is itself a declaration; it is not proof that no undisclosed relationship exists.

A disclosed conflict MUST block the verifier from accessing or attesting to the evidence under that mandate.

### 10.4 Attestation outcomes and limits

Current institutional outcomes include:

- corroborated;
- not_corroborated;
- unable_to_assess.

Attestations MUST be scoped to the evidence and verification purpose. They MUST NOT be converted into a universal trust score.

Revisions, withdrawals, appeals, and reassessments SHOULD preserve the original attestation and its history. A later correction MUST be represented as a linked record.

The current reference implementation does not establish universal legal accreditation, complete cross-account identity uniqueness, public-key signatures, or the truth of all source documents. These limitations MUST remain explicit in any user-facing representation.

---

## 11. Provenance and portable verification

### 11.1 Provenance record

A provenance record is a structured account of the source, sequence, actor, and review history of claims or events associated with an economic object or exchange.

A provenance chain SHOULD identify:

- who supplied a statement;
- which object or value the statement concerns;
- when it was recorded;
- whether it is a participant declaration, platform review, independent attestation, or external provider event;
- which evidence version or digest was reviewed;
- whether later revisions, appeals, or reassessments exist.

Provenance is not synonymous with truth. A complete record may still contain false, mistaken, incomplete, or disputed claims.

### 11.2 Participant-scoped provenance export

The current reference implementation provides a read-only JSON manifest for an authenticated exchange participant. The export uses the format identifier:

~~~text
sanctum-scan-participant-provenance
~~~

The implemented schema version is 1.0.0. The envelope includes a generated timestamp, hash algorithm, hash scope, and content digest. The digest covers the exported data object.

The export is participant-scoped and excludes internal actor identifiers, private storage paths, file bytes, and dedicated structured payment-reference fields. Participant-authored free text may still contain sensitive information. The export MUST therefore be treated as private dispute data and reviewed before wider distribution.

### 11.3 Offline manifest verification

The reference implementation includes an offline verifier that checks the supported manifest format, schema, digest, and structural relationships among exported objects.

A successful digest check establishes that the exported data matches the digest declared in the manifest under the defined serialization contract. It does not prove:

- who created the export;
- that the export was created at the claimed time;
- that the platform or verifier was uncompromised;
- that a participant statement is true;
- that a source document is authentic;
- that a payment provider transferred funds;
- that an underlying real-world event occurred.

SHA-256 is an integrity digest, not a digital signature, trusted timestamp, identity credential, or truth oracle.

### 11.4 Future cryptographic provenance

A future protocol version MAY introduce signed events, signed manifests, key discovery, key rotation, trusted timestamps, issuer identity binding, and revocation. Such a design MUST specify canonical serialisation, signature algorithms, key custody, verifier behaviour, revocation semantics, and algorithm agility. It MUST NOT treat a hash alone as a signature.

---

## 12. Privacy and data governance

Implementations SHOULD apply privacy by design and data minimisation.

At minimum:

1. Public scan payloads MUST contain opaque references, not private identity information.
2. Public responses MUST disclose only fields intentionally published by the resource owner.
3. Private evidence MUST remain inaccessible to public viewers.
4. Buyer identity review status MUST NOT be disclosed to merchants unless a separate, justified and authorised disclosure rule exists.
5. Platform and verifier administrative records MUST be access-controlled.
6. Data collection MUST be proportionate to the service purpose.
7. Retention and deletion rules MUST be defined for each data class and jurisdiction.
8. Exported provenance MUST carry an appropriate privacy warning and sharing classification.
9. Audit logs MUST avoid secrets, credentials, and unnecessary personal payloads.
10. Participants SHOULD be told which claims are visible publicly and which are private.

Implementations operating in Kenya or another jurisdiction MUST assess applicable privacy, consumer, electronic transactions, payments, financial-sector, and data localisation obligations with qualified local counsel and relevant authorities. This document is not legal advice and does not declare regulatory compliance.

---

## 13. Security requirements

### 13.1 General controls

Implementations SHOULD use:

- TLS for all network communication;
- secure credential storage and rotation;
- role- and attribute-based authorisation;
- strict participant scoping;
- input validation and output encoding;
- rate limiting and abuse monitoring;
- private evidence storage;
- audit logging for privileged and state-changing actions;
- dependency and infrastructure vulnerability management;
- protected secrets management;
- backup and recovery testing.

### 13.2 Reference and QR security

Scan references MUST be unpredictable, revocable, and checked for expiry. Raw references SHOULD be shown only when needed for issuance or distribution. Stored reference records SHOULD retain a digest rather than a plaintext bearer value, consistent with the current reference implementation.

A QR image is a public locator, not a secure channel. Implementations MUST expect copied or replaced QR stickers, lookalike destinations, phishing pages, and attempts to enumerate references.

### 13.3 State and concurrency safety

State-changing workflows MUST validate current state inside the same transaction boundary used to record the change. Concurrent actions MUST NOT permit two mutually exclusive transitions to succeed.

Financially consequential future integrations require explicit idempotency, duplicate detection, reconciliation, reversal, and concurrency controls. A test suite that uses a database engine without effective row locking is not sufficient evidence of production concurrency safety.

### 13.4 Webhooks and external callbacks

No future provider callback may be trusted solely because it reaches a public URL. An adapter MUST verify the provider's signature or use a documented authenticated reconciliation method where signatures are unavailable. It SHOULD enforce timestamp windows, replay protection, transaction binding, and idempotent processing.

This requirement does not imply that the current Sanctum Scan module already implements provider webhooks.

### 13.5 Security limitations

A protocol-conforming implementation must publish its security profile, supported authentication methods, signature support, key handling model, rate limits, evidence controls, and known limitations. It MUST NOT claim end-to-end cryptographic trust where the system only provides application authentication and digest checks.

---

## 14. API and transport conventions

### 14.1 Transport

The reference platform exposes HTTP routes and JSON API responses. Future interoperable implementations SHOULD use HTTPS and machine-readable JSON unless a profile specifies another transport.

### 14.2 Resource-oriented API design

API operations SHOULD use clear resource paths and explicit verbs. Reads SHOULD be side-effect free. State changes SHOULD use explicit action endpoints or commands with clear preconditions.

The current reference API paths include:

| Capability | Current reference route |
|---|---|
| Public scan page | GET /scan/{reference} |
| Machine-readable scan resolution | GET /api/sanctum/v1/scan/{reference} |
| Merchant resource collection | /merchant-api/merchant/sanctum/resources |
| Merchant exchange collection | /merchant-api/merchant/sanctum/exchanges |
| Buyer exchange collection | /api/user/sanctum/exchanges |
| Buyer and merchant dispute workflows | /sanctum/exchanges/{exchangeId}/dispute under participant route prefixes |
| Participant evidence workflows | /sanctum/exchanges/{exchangeId}/dispute/evidence under participant route prefixes |
| Participant provenance export | /sanctum/exchanges/{exchangeId}/dispute/evidence/provenance under participant route prefixes |
| Offline provenance verification | sanctum-scan:verify-provenance Artisan command |

The exact methods, middleware, fields, and response shapes are maintained in the API guides. These paths describe the current Laravel reference implementation; they are not yet a complete language-neutral protocol API.

### 14.3 Error semantics

An API SHOULD return stable machine-readable error codes and human-readable messages. It MUST avoid returning stack traces, credentials, storage paths, or internal security details to callers.

Errors SHOULD distinguish at least:

- malformed request;
- unauthenticated request;
- unauthorised action;
- object not found or not visible;
- invalid state transition;
- expired or revoked reference;
- validation failure;
- duplicate or conflicting submission;
- evidence integrity failure;
- unsupported schema or protocol version;
- temporary service failure.

A client MUST NOT infer that an action succeeded merely because the request was received. It should rely on the response and, where needed, re-read the authorised resource state.

### 14.4 Idempotency

A future protocol profile SHOULD define idempotency keys for commands that may be retried after network failure. The current reference API does not establish a universal cross-implementation idempotency-key contract. Implementers MUST NOT assume duplicate state-changing requests are safe unless the endpoint documentation and tests establish that property.

---

## 15. Interoperability and extension model

### 15.1 Interoperability goals

The protocol is intended to support exchange of economic context across systems without requiring all participants to use the same application, database, or payment provider.

Potential interoperability domains include:

- merchant and commerce platforms;
- agricultural registries and cooperatives;
- transport and logistics systems;
- mobile-money and banking providers;
- institutional verification services;
- public-interest and development programmes;
- research and impact measurement systems.

These are target domains, not a claim that integrations currently exist.

### 15.2 Profiles

A profile MAY narrow or extend protocol behaviour for a jurisdiction or domain, for example:

- agricultural batch traceability;
- merchant retail exchange;
- cooperative procurement;
- service delivery;
- community infrastructure;
- regulated payment-provider integration.

A profile MUST identify its version, required extensions, optional features, and any departure from the base semantics.

### 15.3 Extension governance

A proposed extension SHOULD include:

1. problem statement and use cases;
2. data and lifecycle changes;
3. privacy and security analysis;
4. backwards-compatibility assessment;
5. implementation and conformance tests;
6. operational and governance implications;
7. migration and deprecation plan.

Changes to normative protocol semantics require a documented proposal and an accepted decision by the protocol maintainer or a future delegated governance process.

### 15.4 No mandatory blockchain

The protocol does not require blockchain or distributed-ledger technology. A conventional database, append-only event history, controlled evidence storage, cryptographic digests, and independent verification may be appropriate for the initial system. Any distributed ledger adoption must justify its operational, privacy, governance, performance, and cost trade-offs in a separate decision.

---

## 16. Conformance model

Because the protocol is evolving, conformance is capability-based. An implementation MUST NOT claim full Sanctum Scan protocol conformance merely because it can generate or read a QR code.

### 16.1 Schema validation

The first Draft 2020-12 schema package is maintained in [`docs/protocol/schemas/`](schemas/README.md). It defines shared primitives and draft contracts for scan references, economic resources, exchange offers, exchange events, evidence records, and the current participant provenance manifest envelope.

A validator MUST load the shared definitions and MUST enable format assertion for timestamps, dates, and URIs. The reference repository runs `tools/validate-protocol-schemas.sh` in GitHub Actions on every push and pull request. It compiles the six core object schemas, validates their positive fixtures, and confirms that representative invalid fixtures are rejected.

Schema validation checks structural and lexical constraints only. It does not establish participant authority, evidence truth, payment settlement, or real-world outcome verification. The provenance manifest schema validates its envelope and top-level data shape; the offline provenance verifier remains responsible for digest and supported structural consistency checks.

Protocol identifiers in these schemas are opaque strings. The current Laravel application's integer primary keys remain internal implementation details and must be mapped at an interoperability boundary. A type-qualified UUIDv4 URN profile is proposed in [ADR 0024](../decisions/0024-stable-protocol-identifiers.md); it is not yet normative.

### 16.2 Proposed conformance classes

| Class | Capability | Minimum conformance concern |
|---|---|---|
| Scan Resolver | Resolves opaque scan references | Token validation, expiry, revocation, safe public projection |
| Resource Publisher | Publishes economic resources | Ownership, resource schema, declaration provenance |
| Exchange Participant | Creates or responds to offers | Participant identity, agreement snapshot, valid state transitions |
| Evidence Custodian | Stores and exposes private evidence | Access control, integrity, immutability, retention |
| Platform Reviewer | Records platform review decisions | Privileged authorisation, method, evidence binding, audit |
| Institutional Verifier | Issues independent attestations | Mandate, credentials, scope, conflict, independence boundary |
| Provenance Exporter | Creates portable history | Participant scoping, schema, digest, privacy boundary |
| Provenance Verifier | Checks exported manifest | Supported format, digest, structural checks, offline behaviour |

An implementation SHOULD publish the classes it supports and the exact version or profile tested.

### 16.3 Reference implementation status

The Laravel repository is the first reference implementation, not the definition of all possible implementations.

The repository Feature Map currently records implemented slices for scan references, merchant identity and QR lifecycle, resource registry, exchange lifecycle, disputes, private evidence, verifier workflows, provenance export and offline manifest verification. It also records an internal settlement state machine and evidence-versioning work.

Some later hardening and evidence-binding milestones are shown as in progress in the repository's current planning documents. The exact current status MUST be taken from the latest merged Feature Map, Engineering Roadmap, test results, and accepted ADRs—not inferred from this high-level protocol description.

The current reference implementation is not a complete externally certified implementation of every conformance class above. The repository now has automated schema-fixture validation, but this is only the first conformance layer: it does not prove wire-level API compatibility, lifecycle correctness, actor authorisation, privacy enforcement, or interoperability with an independent implementation.

### 16.4 Conformance evidence

The broader conformance programme SHOULD add:

- schema compatibility/version regression tests and expanded valid/invalid fixtures;
- reference resolution test vectors;
- token expiry and revocation tests;
- exchange state-transition matrix tests;
- actor-authorisation tests;
- evidence digest test vectors;
- provenance export and offline-verification fixtures;
- privacy projection tests;
- concurrency tests for conflicting actions;
- interoperability tests between at least two independent implementations.

---

## 17. Implementation guidance

### 17.1 Modular architecture

The protocol can be implemented as a modular monolith or as distributed services. A modular monolith is acceptable when domain boundaries are explicit and state changes are controlled. Microservices are not a protocol requirement.

The reference platform currently uses Laravel with a dedicated Sanctum Scan service and data namespace alongside inherited QRPay modules. Existing Sanctum Scan services are separated from the legacy wallet and transaction tables. This boundary should be preserved until a deliberate, separately reviewed financial integration is accepted.

### 17.2 Source of truth

Implementations SHOULD identify one authoritative write path for each domain object. Derived projections, dashboards, caches, and search indexes MUST be reconstructible or reconcilable from authoritative records.

### 17.3 Event handling

Events SHOULD be recorded in the same transaction as the domain action they describe. Event payloads SHOULD be bounded and should avoid unnecessary personal data. A failed domain transition MUST NOT create a success event.

### 17.4 Data migration

Schema migrations SHOULD be reversible where reversal does not destroy accepted evidence or history. Where an irreversible data-preservation constraint exists, the migration and rollback limitation MUST be documented and tested.

### 17.5 Testing

Tests SHOULD exercise real route middleware, database constraints, state preconditions, actor scoping, evidence integrity, and failure paths. Concurrency-sensitive behaviour MUST be tested using a database engine and execution model that provide the locking semantics relied upon by the implementation.

---

## 18. Roadmap for protocol maturity

The protocol should mature through evidence-backed stages.

### Stage 0 — Concept and reference foundation

- Whitepaper and product thesis.
- Existing Laravel reference implementation.
- Opaque scan references and public resolution.
- Resource registry and declared provenance.
- Bilateral exchange lifecycle.
- Dispute, evidence, review, verifier, and provenance foundations.
- Internal settlement records without movement of funds.

### Stage 1 — Formal protocol contracts

- Finalise this specification through review.
- Review the proposed stable identifier profile in ADR 0024 and approve its migration/compatibility policy before implementing an adapter.
- Publish and review JSON Schemas for core objects (draft package v0.1.0 exists; schema conformance and API mapping remain open).
- Define canonical event and timestamp semantics.
- Publish QR reference and resource schemas.
- Define stable error codes and API versioning.
- Publish complete OpenAPI documentation.
- Create conformance fixtures and test vectors.

### Stage 2 — Independent interoperability

- Build a second client or service implementation outside the Laravel codebase.
- Demonstrate scan resolution and exchange reads across implementations.
- Test version negotiation and extension handling.
- Define secure event delivery and idempotent command handling.
- Document participant identity mapping limitations.

### Stage 3 — Controlled real-world pilot

- Select a specific merchant or agricultural value chain.
- Map current workflows and participant incentives.
- Obtain informed participation and required approvals.
- Test a complete exchange with clear declaration and verification labels.
- Evaluate dispute handling, accessibility, connectivity, reliability, and participant value.
- Publish findings, including failures and limitations.

### Stage 4 — Payment-provider integration

- Select an authorised provider and jurisdiction.
- Define provider authority, signed callbacks or reconciliation.
- Define idempotency, transaction matching, reversals, refunds, and dispute interaction.
- Complete security, financial, and regulatory reviews.
- Keep provider-confirmed facts separate from internal platform review.

### Stage 5 — Broader economic infrastructure

- Cooperative and group exchange profiles.
- Shared asset and procurement coordination.
- Offline-aware operation and synchronisation.
- More interoperable identity and credentials.
- Economic graph and impact measurement integrations.
- Open protocol governance and developer ecosystem.

Progression between stages SHOULD be based on demonstrated capability, not calendar targets or feature counts.

---

## 19. Open technical questions

The following questions remain open and should be handled through future ADRs or protocol revisions:

1. Should the type-qualified UUIDv4 URN profile proposed in [ADR 0024](../decisions/0024-stable-protocol-identifiers.md) become the canonical identifier format across independently hosted deployments?
2. How should participant identity links and external subject aliases be represented without merging distinct application accounts or disclosing personal data?
3. How will the Draft 2020-12 schema package be governed, published, and tested for compatibility across independent implementations?
4. Which timestamp fields are required for event time, recorded time, expiry, and trusted time?
5. Which currency registry and decimal precision rules will be normative?
6. Which unit vocabulary should be used for trade quantities and measurements?
7. How should identity be linked across user, merchant, organisation, and external identity accounts without over-collecting personal data?
8. What signature and key discovery scheme will be used if signed events and manifests are introduced?
9. What are the exact semantics for idempotency, retries, offline commands, and conflict resolution?
10. How will external payment-provider confirmation be represented and reconciled?
11. What governance process will approve protocol extensions and compatibility changes?
12. What independent conformance programme is appropriate before claiming production interoperability?

These questions are intentionally not answered by pretending that a single application implementation already solves them.

---

## 20. Normative references and repository sources

This specification is grounded in the current repository documents and is intended to evolve with them.

### Foundational documents

- [Sanctum Scan Whitepaper](../whitepapers/Sanctum_Scan_Whitepaper_v0.1.md)
- [Project README](../../README.md)
- [Architecture baseline](../../ARCHITECTURE.md)
- [Feature Map](../../FEATURE_MAP.md)
- [Engineering standards](../../ENGINEERING_STANDARDS.md)

### Protocol schemas

- [JSON Schema package v0.1.0](schemas/README.md)

### Current API guides

- [Economic resources API](../api/sanctum-scan-resources.md)
- [Economic exchanges API](../api/sanctum-scan-exchanges.md)
- [Private dispute evidence API](../api/sanctum-scan-evidence.md)
- [Verifier governance API](../api/sanctum-scan-verifier-governance.md)
- [Participant provenance export](../api/sanctum-scan-provenance-export.md)
- [Offline provenance verifier](../api/sanctum-scan-offline-provenance-verifier.md)

### Architecture and engineering decisions

- [Scan reference resolution — ADR 0002](../architecture/decisions/0002-scan-reference-resolution.md)
- [Public scan and resource registry — ADR 0004](../architecture/decisions/0004-public-scan-and-resource-registry.md)
- [Economic exchange and transaction evidence — ADR 0005](../architecture/decisions/0005-economic-exchange-and-transaction-evidence.md)
- [Private dispute evidence and platform review — ADR 0007](../architecture/decisions/0007-private-dispute-evidence-and-platform-review.md)
- [Independent verifier mandates and attestations — ADR 0008](../architecture/decisions/0008-independent-verifier-mandates-and-attestations.md)
- [Verifier credentials, conflicts and appeals — ADR 0009](../architecture/decisions/0009-verifier-credentials-conflicts-and-appeals.md)
- [Exchange quantity and unit visibility — ADR 0013](../architecture/decisions/0013-exchange-quantity-and-unit-visibility.md)
- [Settlement state machine — ADR 0016](../architecture/decisions/0016-exchange-settlement-state-machine.md)
- [Settlement evidence-based milestones — ADR 0017](../decisions/0017-settlement-slice-and-evidence-based-milestones.md)
- [Payment evidence versioning — ADR 0018](../decisions/0018-payment-evidence-versioning.md)
- [Evidence-version-bound settlement decisions — ADR 0019](../decisions/0019-evidence-version-bound-settlement-decisions.md)
- [Participant-scoped provenance export — ADR 0020](../decisions/0020-participant-scoped-provenance-export.md)
- [Offline provenance verification — ADR 0021](../decisions/0021-offline-provenance-manifest-verification.md)
- [Stable opaque protocol identifiers — ADR 0024 (proposed)](../decisions/0024-stable-protocol-identifiers.md)

### Standards and legal considerations

This document does not adopt an external identity, payment, product traceability, or trust framework as a normative dependency. Future protocol profiles SHOULD identify the exact versions of external standards they use, including any relevant currency, unit, credential, API security, privacy, or payment standards.

Implementers remain responsible for meeting applicable laws and provider contracts in each jurisdiction.

---

## 21. Change process

Proposed changes to this specification SHOULD be submitted as a pull request or a documented protocol proposal.

A substantive change SHOULD include:

- change motivation and user or interoperability problem;
- affected objects, fields, states, or operations;
- backwards-compatibility analysis;
- security and privacy review;
- migration and implementation notes;
- conformance test updates;
- links to any ADRs that record the decision.

A change is not an accepted protocol requirement merely because it appears in an open pull request. The document status and version MUST be updated when a change is accepted.

---

## Appendix A — Illustrative resource object

The following is an explanatory example, not a final JSON Schema.

~~~json
{
  "schema_version": "0.1.0",
  "resource": {
    "id": "res_example_01",
    "type": "agricultural_batch",
    "display_name": "Shangi potato batch",
    "category": "potatoes",
    "variety": "Shangi",
    "origin": {
      "value": "Rongai, Nakuru County",
      "source": "publisher_declared"
    },
    "quantity": {
      "value": "250.0000",
      "unit": "kg",
      "source": "publisher_declared"
    },
    "publisher": {
      "id": "merchant_example_01",
      "display_name": "Example Farm Supplies"
    },
    "status": "published"
  }
}
~~~

The example illustrates source labelling. It does not assert that the origin, crop variety, or quantity has been independently checked.

## Appendix B — Illustrative exchange offer

~~~json
{
  "schema_version": "0.1.0",
  "type": "exchange_offer",
  "id": "ex_offer_example_01",
  "resource_id": "res_example_01",
  "merchant_id": "merchant_example_01",
  "buyer_id": "participant_example_02",
  "quantity": {
    "value": "100.0000",
    "unit": "kg"
  },
  "amount": {
    "value": "25000.00",
    "currency": "KES",
    "basis": "total_for_agreed_quantity"
  },
  "terms": "Collect from the agreed local market point.",
  "issued_at": "2026-12-02T09:00:00Z",
  "expires_at": "2026-12-04T09:00:00Z",
  "status": "offered"
}
~~~

The example is illustrative. A final machine-readable schema and canonical identifier format have not yet been ratified.

## Appendix C — Trust-status vocabulary

The following vocabulary is recommended when presenting records to users:

| Label | Meaning |
|---|---|
| publisher_declared | A resource publisher supplied the statement |
| participant_declared | A buyer or merchant supplied the statement |
| evidence_submitted | An artifact has been submitted but not yet assessed |
| platform_reviewed | An authorised platform reviewer recorded a decision |
| independently_attested | An institutional verifier recorded an attestation under a mandate |
| provider_confirmed | An external provider supplied a verifiable confirmation under an agreed integration |
| outcome_verified | A defined real-world outcome was assessed using a documented methodology |
| disputed | A participant has formally disputed a relevant claim or action |
| unable_to_assess | The reviewing party could not reach a supported conclusion |

These labels describe the source and review context, not a universal quality score. Interfaces SHOULD identify who made the claim, what was checked, and the scope and method of the assessment.

---

**End of specification — Draft v0.1.0**
