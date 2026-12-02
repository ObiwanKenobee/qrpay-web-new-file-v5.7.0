# Sanctum Scan: The Open Protocol for Verified Economic Exchange

**A trust and value-exchange layer for the real economy**  
**Whitepaper v0.1 | 2 December 2026 | Atlas Sanctum**

> **A QR code is the entry point, not the product.** Sanctum Scan aims to make economic exchange understandable, verifiable, interoperable and accountable - without confusing a digital record with the truth of the world it describes.

# Abstract

Sanctum Scan is an open-protocol initiative by Atlas Sanctum exploring a trust and value-exchange layer for the real economy. It begins with a familiar interface - the QR code - but addresses a wider systems problem: economic interactions are often represented across disconnected records for identity, products, agreements, delivery, payment, evidence and outcomes. A payment confirmation alone rarely describes the complete exchange.

The proposed protocol links an identifiable economic resource or participant to a structured exchange intent, agreed terms, participant actions, evidence, dispute handling and a portable provenance record. It is designed to work alongside existing payment providers rather than replace them. In its current implementation boundary, Sanctum Scan records exchange and settlement decisions but does not move funds, operate a wallet, or establish provider settlement.

This whitepaper sets out the thesis, system model, reference architecture, trust semantics, security and privacy principles, interoperability strategy, Kenya-first pilot hypothesis, governance model and staged roadmap. It distinguishes repository-backed capabilities from proposed extensions and identifies the evidence required before public claims of production readiness.

> **CORE THESIS**  
> A QR code is the entry point, not the product. Sanctum Scan aims to make economic exchange understandable, verifiable, interoperable and accountable - without confusing a digital record with the truth of the world it describes.

## Document status

| Field | Value |
| --- | --- |
| Document | Sanctum Scan: The Open Protocol for Verified Economic Exchange |
| Version | 0.1 - Research and architecture draft |
| Date | 2 December 2026 |
| Stewardship | Atlas Sanctum |
| Repository | github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0 |
| Intended audience | Builders, payment and identity partners, merchants, cooperatives, researchers, funders and public-interest institutions |
| Status | A design and research whitepaper; not a production certification, regulatory opinion or final protocol specification |

The public repository was last pushed on 30 November 2026. Its checked-in README describes the project as research, architecture and early development. Implementation references in this paper are therefore a dated codebase/documentation snapshot, not a claim that every capability is deployed or production-ready. [1][2][3]

# Contents

- 1. Executive summary
- 2. The infrastructure gap
- 3. Thesis, scope and design principles
- 4. Core concepts and protocol objects
- 5. Reference architecture
- 6. The exchange lifecycle
- 7. Trust, evidence and provenance
- 8. Security and privacy architecture
- 9. Interoperability and standards
- 10. Kenya-first deployment and regulatory boundaries
- 11. Governance and operating model
- 12. Implementation roadmap
- 13. Measurement and evaluation
- 14. Research agenda
- 15. Risks, assumptions and non-goals
- 16. Conclusion
- Appendix A. Current implementation snapshot
- Appendix B. Illustrative protocol envelope
- References

# 1. Executive summary

Digital payments have improved the speed and reach of money movement. Yet the records around economic activity remain fragmented. A buyer may have a payment receipt, a seller an order book, a transporter a delivery note, a cooperative a member ledger, and a verifier a separate report. These records can refer to the same exchange without sharing a consistent identifier, lifecycle or evidential meaning.

Sanctum Scan proposes a common protocol surface for representing the exchange itself. A participant scans a QR code or resolves a reference; the system identifies the relevant resource or intent; parties review and accept structured terms; fulfilment and payment evidence are recorded separately; disputes preserve both sides’ statements; authorized reviewers or institutions may make explicitly scoped assessments; and participants can export a provenance record for later inspection.

## What Sanctum Scan is

- An open protocol direction for identifying economic participants, resources and exchange intents through resolvable references.
- A reference platform for recording bilateral offers, agreed quantities and prices, participant actions, evidence and dispute histories.
- A trust layer that distinguishes participant declarations, platform review, independent attestations, payment-provider confirmation and verified outcomes.
- A potential integration layer between physical economic activity and existing payment, identity, supply-chain and institutional systems.
- A foundation for future economic intelligence, provided the data is lawfully collected, consented where required, and reliable enough for the intended analysis.

## What it is not

- Not a new currency, wallet, bank, deposit-taking institution or payment network.
- Not a QR image generator as a standalone product.
- Not an oracle that proves product quality, delivery, identity or payment from a scan alone.
- Not a universal trust score, public reputation blacklist or automated creditworthiness engine.
- Not a blockchain requirement. Append-only application records and cryptographic digests can support auditability without making personal data permanently public.

## Strategic recommendation

Do not expand into a broad “super-app” before proving one valuable exchange. Keep the first pilot narrow: one product or service category, one local value chain, a small set of consenting participants and an end-to-end exchange record. Prove that the system reduces a specific coordination or reconciliation cost. Add payment-rail integration only after the evidence workflow, provider responsibilities, legal perimeter and operational controls are clear.

# 2. The infrastructure gap

## 2.1 The exchange is larger than the payment

An economic exchange is a sequence of related commitments and events, not a single transfer. It may include discovery, identity checks, a quotation, accepted terms, allocation, dispatch, receipt, payment, reconciliation, complaint handling and eventual outcome. Existing systems often capture only selected slices, leaving participants to reconcile the rest manually.

| Information question | Typical disconnected record | What a shared exchange record could add |
| --- | --- | --- |
| Who are the parties? | Account or contact details in separate systems | Stable participant references and scoped role assertions |
| What is involved? | Product catalogue, paper docket or chat message | Resource identifier, batch/asset reference and declared attributes |
| What was agreed? | Invoice, message thread or verbal agreement | Time-stamped offer and accepted terms snapshot |
| What happened? | Delivery note, receipt or participant memory | Actor-attributed event timeline and supporting evidence |
| Was money paid? | SMS, bank statement or provider portal | Payment evidence separated from provider-confirmed settlement |
| What if there is disagreement? | Private messages and unstructured documents | A bilateral dispute record with preserved positions and review history |
| Can the history travel? | Screenshots, PDFs and manual exports | Participant-scoped provenance manifest with validation rules |

## 2.2 The trust gap

The infrastructure challenge is not simply that records are missing. Records can exist while their authority is unclear. A merchant’s delivery declaration is not independent proof of receipt. A buyer’s screenshot is not proof that a payment provider settled funds. A platform administrator’s review is not an independent institutional attestation. A successful hash check is not proof that a source document is authentic.

A useful system must preserve who said what, when they said it, what evidence was available, which rule was applied, who made a decision and what that decision does - and does not - establish.

## 2.3 Why a common reference matters

When multiple systems refer to the same participant, product, batch or exchange through different identifiers, reconciliation becomes expensive and error-prone. A durable, privacy-aware reference can connect records without forcing all parties onto one database or one payment rail. The QR code is a practical carrier for that reference, but the protocol must remain usable through URLs, API calls and other identifiers as well.

# 3. Thesis, scope and design principles

## 3.1 Product thesis

Sanctum Scan is a trust and value-exchange layer: it connects the physical world to structured economic records, then makes the resulting history inspectable by the parties and, where authorized, by institutions. The product should become useful before it becomes comprehensive.

## 3.2 Design principles

| Principle | Practical interpretation |
| --- | --- |
| Human dignity | A person is not reduced to a transaction history, risk score or data profile. |
| Evidence over assertion | Claims keep their source, actor, timestamp, scope and verification status. |
| Privacy by design | Public scan views reveal only what is necessary; sensitive material remains access-controlled. |
| Open interoperability | Expose stable identifiers, schemas and API contracts; avoid unnecessary lock-in to one provider. |
| Real-economy first | Model existing trade, production, delivery and collective activity rather than inventing activity for the software. |
| Local resilience | Support low-bandwidth use, modest devices, clear recovery and, later, offline verification. |
| Modular simplicity | Use explicit domain boundaries; do not introduce microservices, a blockchain or a new database without a demonstrated need. |
| Accountable governance | The rules for identity, evidence, verification and data use must be explainable and contestable. |
| Regenerative orientation | Measure whether exchange improves livelihoods, resilience and stewardship rather than assuming that more transactions are always better. |

## 3.3 Scope boundaries

The first protocol scope is economic resource identification, exchange intent, bilateral agreement, actor-attributed event history, evidence submission, dispute records, bounded review and participant provenance. Payment execution, custody, lending, credit decisions, escrow, cross-border remittance and impact certification are separate domains that require their own authorization, partners, assurance and controls.

# 4. Core concepts and protocol objects

The protocol should use a small, stable vocabulary. Each object needs an identifier, owner or issuer, lifecycle, authorization model and evidence semantics. Object versions should be explicit; a correction should not silently rewrite the history of what a party previously submitted.

| Object | Meaning | Trust semantics |
| --- | --- | --- |
| Participant | A person or organization acting in a defined role | Account identity and role are distinct from legal identity verification |
| Resource | A product, agricultural batch, asset, service or project | Owner-supplied attributes remain declared until corroborated |
| Scan reference | Opaque, resolvable identifier carried by QR or URL | Reference grants no authority by itself; expiry and revocation apply |
| Exchange intent | A request to buy, sell, deliver, contribute or transfer a defined resource | Intent is a proposal, not a contract until accepted under the applicable rules |
| Offer / agreement | Versioned terms including quantity, unit, amount, currency, expiry and conditions | Accepted terms are snapshotted and attributable to both parties |
| Exchange event | An actor-attributed event such as accepted, dispatched or received | Event proves that the system recorded an action by an authenticated actor; further proof may be required |
| Evidence item | A file or structured record linked to a specific claim | Hash binds bytes to a record; source and truth require separate evaluation |
| Dispute | A record of disagreement and each party’s position | A mutual resolution is a participant agreement, not an adjudication unless a separate mandate exists |
| Attestation | A scoped assessment by an authorized verifier | Bound to an institution, mandate, evidence item, scope and validity period |
| Provenance manifest | A portable snapshot of permitted exchange and evidence history | Digest and structural checks establish integrity/consistency, not factual truth or issuer identity |
| Settlement decision | A recorded decision about evidence in the exchange lifecycle | Not equivalent to movement of funds or confirmation from an external payment rail |

## 4.1 Identifiers and references

A scan reference should be opaque and high-entropy, not a person’s phone number, email address, national identity number, account number or raw resource description. The current repository documents a reference design using 256-bit random tokens, storing SHA-256 hashes, and supporting expiry and revocation. [1][2]

A resolver should return the minimum information appropriate to the viewer and purpose. It should not treat possession of a QR code as proof of identity, ownership, consent or authority. Sensitive actions require authentication and authorization independent of the scan.

## 4.2 Resource identity

Resource identifiers should distinguish a product class from a batch or lot and from a single serialized asset. Where existing identifiers apply, Sanctum Scan should reference them rather than inventing a competing identity scheme. GS1 Digital Link is a relevant model for expressing GS1 keys and qualifiers in resolvable web URIs, including GTIN and batch/lot data. [4]

## 4.3 Exchange state

The exchange state machine should define valid transitions, authorized actors, idempotency behaviour, event emission and terminal states. A state should not be inferred from an untrusted string or a participant’s screenshot. State changes should be atomic with their append-only event record and should be tested under concurrent requests using the production database engine.

# 5. Reference architecture

The architecture is expressed as logical capabilities. The current product should remain a modular monolith while the workflow and trust boundaries are still being validated. A separate service is justified only when a capability has a clear operational, security or scaling reason to be isolated.

*Figure 1. Logical reference architecture. Domain capabilities are shown separately for clarity; this does not require separate deployable services.*


## 5.1 Interface and resolution layer

A mobile browser, camera or application reads a QR payload containing a URL or opaque reference. The resolver validates its syntax, locates the resource or intent, checks expiry and revocation, and returns an appropriately redacted view. The system should distinguish informational public reads from authenticated mutations.

## 5.2 Identity and policy layer

Authentication answers which account is acting. Authorization answers what the account may do in this context. Identity verification answers whether a claim about a real-world person or organization has been established to a defined standard. These are not interchangeable. A future portable-credential model may use W3C Verifiable Credentials, whose data model defines issuer, holder and verifier roles and security considerations. [6]

## 5.3 Resource and exchange layer

The resource registry records merchant-owned products or agricultural batches and their declared attributes. The exchange engine manages offers, acceptance, dispatch, receipt, expiry, cancellation, payment-evidence submission and settlement-state transitions. It must preserve a snapshot of the terms participants actually accepted.

## 5.4 Evidence, dispute and verifier layer

The evidence service stores private evidence and links it to the claim it is intended to support. The dispute service preserves participant statements and bilateral proposals. The verifier-governance service controls institutional membership, evidence-specific mandates, conflicts, attestations, revisions and reassessments. A verifier should receive access only to the material needed for the mandate.

## 5.5 Provenance and export layer

A provenance manifest should capture the permitted exchange timeline, evidence metadata, review decisions, attestation revisions and relevant relationships in a deterministic format. A portable verifier can recompute declared digests and inspect structural consistency without a live database. The user must still be told what a valid result means and what it cannot establish.

## 5.6 Payment adapter boundary

A future payment adapter should translate an agreed payment instruction into a provider-specific request, then consume authenticated callbacks and/or server-to-server reconciliation. It should bind the provider’s transaction identifier to the exchange and store provider status separately from participant-submitted payment evidence. No connector should be allowed to set “paid” merely because a reference string or image was submitted.

## 5.7 Intelligence layer - later

With participant permission and a lawful purpose, aggregated records may support merchant operations, supply-chain visibility, cooperative administration or public-interest research. This layer should be deferred until data quality, representativeness, privacy and governance are established. Economic intelligence should be explainable and should not turn incomplete data into confident recommendations.

# 6. The exchange lifecycle

The reference lifecycle below describes how a resource can move from discovery to a structured exchange history. Not every domain will need every step; the protocol should make optional steps explicit rather than silently treating them as complete.

*Figure 2. Reference exchange lifecycle. Each stage has a distinct actor, event and evidence boundary.*


| Stage | System action | Evidence and boundary |
| --- | --- | --- |
| 1. Register | Merchant creates a product or batch record | Ownership is an account-level relationship; resource attributes are merchant-declared unless verified |
| 2. Issue reference | System issues an opaque scan reference and QR URL | QR payload contains no unnecessary personal or payment data; reference may expire or be revoked |
| 3. Offer | Merchant issues a structured offer | Offer captures resource snapshot, quantity, unit, total amount, currency, terms and expiry |
| 4. Accept / decline | Buyer reviews and responds | Acceptance is attributed to the buyer account and snapshots the agreed terms |
| 5. Dispatch / receipt | Merchant records dispatch; buyer records receipt | These are participant declarations unless supported by independent delivery evidence |
| 6. Submit payment evidence | Buyer submits a rail and reference or permitted supporting record | Evidence stays unverified until a defined review or provider reconciliation occurs |
| 7. Review / settle record | Authorized operator records an evidence-bound decision | The decision identifies the exact evidence version; it does not itself move money |
| 8. Export / inspect | Participants export permitted provenance history | Digest and schema checks support integrity and structural review, not factual truth |

## 6.1 Example: agricultural batch exchange

A producer or merchant registers a batch of produce with a declared variety, quantity, unit, harvest date and origin. A buyer scans the reference, sees the information permitted for public display, and requests or receives an offer. The offer identifies the batch, quantity, total price, currency, delivery or collection terms and expiry. The buyer accepts. The seller records dispatch. The buyer records receipt or opens a dispute. Payment is made through a separate authorized provider. The system records the provider-confirmed outcome only after a signed callback or independent reconciliation process establishes it.

The value is not that every physical event becomes automatically true. The value is that the exchange has a shared reference, declared terms, attributable actions, a place for evidence, a preserved disagreement path and a portable history that can be inspected.

# 7. Trust, evidence and provenance

## 7.1 Use a claim taxonomy, not a universal trust score

Trust should be represented as a set of claim types with scope and provenance. A single score collapses distinct questions - identity, fulfilment, payment, quality, timeliness and institutional credibility - into an opaque number. Sanctum Scan should instead show the source and limits of each assertion.

| Claim class | Example | What it establishes | What it does not establish |
| --- | --- | --- | --- |
| Participant-declared | Merchant says a batch was dispatched | An authenticated merchant account made the declaration | That goods were physically handed over or received |
| Counterparty-declared | Buyer confirms receipt | An authenticated buyer account recorded receipt | That quantity or quality matches an independent measurement |
| Platform-reviewed | Operator reviews payment evidence | A platform actor applied a documented review process to specified evidence | That a payment provider settled funds unless independently checked |
| Independent attestation | Mandated verifier assesses a specified document or claim | A named institution/member made a scoped assessment under a mandate | That the institution is accredited or conflict-free beyond checks performed |
| Provider-confirmed | Payment provider reports final transaction status | The provider reported a status for its transaction reference | That the product was delivered or the exchange was fair |
| Outcome-verified | A defined impact outcome is independently measured | A specific indicator met a documented verification method | That all broader social or environmental effects are positive |

## 7.2 Evidence should be immutable by version, not invisible to correction

An evidence item should retain its submitter, actor context, timestamp, evidence type, associated claim, storage location, digest and version relationship. A correction should create a new version linked to the superseded item. The original remains visible to authorized reviewers so an auditor can reconstruct what was submitted and what was reviewed.

The repository’s engineering decisions already document append-only, versioned payment evidence and decisions bound to the exact evidence version and SHA-256 fingerprint. These controls reduce ambiguity over which evidence a reviewer assessed. They do not prove that the evidence itself was genuine or that funds moved. [3][13][14]

## 7.3 Hash integrity versus truth

> **CRITICAL DISTINCTION**  
> A cryptographic digest can help detect whether bytes changed after capture. It cannot prove who created the file, whether the document was truthful when created, whether the author had authority, whether a timestamp is trusted, or whether the underlying event happened.

The current offline provenance verifier is designed to validate supported schema, digest and structural relationships in an exported manifest. The repository’s canonical design decision explicitly says a successful check does not prove exporter identity, trusted time, authenticity of source documents or truth of participant statements. [8]

## 7.4 Independent verification

Independent verification should be narrow and auditable: a registered institution, accepted member, explicit mandate, exact evidence item, declared scope, expiry and conflict checks. The platform should expose the attestation separately from its own review. An attestation should be correctable or withdrawable only through a new linked event, not by erasing history. [3]

## 7.5 Corrections, appeals and disagreement

The system should preserve disagreement rather than force false consensus. Each party should be able to submit a position and evidence within clear rules. A mutually accepted resolution is a record of agreement by the parties, not a legal judgment. An independent review is a scoped assessment, not a guarantee that no appeal or further evidence exists.

# 8. Security and privacy architecture

## 8.1 Threat model

| Threat | Potential failure | Design response |
| --- | --- | --- |
| QR substitution | A malicious sticker redirects a buyer to a look-alike merchant or payment page | Display verified merchant identity and transaction details before confirmation; use a controlled HTTPS domain; support reference revocation and merchant QR rotation |
| Reference guessing or leakage | An observer resolves a private resource or exchange | Use high-entropy opaque references; store hashes where feasible; set expiry; revoke compromised references; keep sensitive actions authenticated |
| Replay / duplicate action | A captured intent is reused or a callback is processed twice | Use expiry, nonce or idempotency keys, single-use semantics where appropriate, unique constraints and state-transition checks |
| Evidence tampering | A file is replaced after review | Hash at intake; verify hash on access; preserve immutable versions; bind review event to exact evidence ID, version and digest |
| False payment confirmation | A screenshot or unsigned webhook triggers a paid state | Require provider signature verification and transaction reconciliation; separate evidence, provider status and internal settlement state |
| Unauthorized data access | A user or verifier accesses another party’s records | Enforce participant-scoped queries, least privilege, mandate-based access, private storage and tests for negative authorization paths |
| Insider abuse | Operator changes status or views evidence without proper purpose | Separation of duties, 2FA, explicit role scope, immutable audit events, administrative action logs and periodic access review |
| Verifier conflict or collusion | A verifier attests to a claim despite undisclosed conflicts | Conflict declarations, evidence-specific mandate, institution due diligence, appeal/reassessment and transparent scope |
| Offline replay / stale data | An old offline action is accepted as current | Do not treat offline payload as settled; design signed, expiring intents, monotonic sequence controls and later server reconciliation |

## 8.2 QR and resolver controls

- Use an HTTPS URL and a controlled, stable resolver domain; do not embed passwords, bearer tokens, raw identifiers or full payment credentials in the QR payload.
- Prefer opaque references with sufficient entropy, hashed-at-rest lookup, expiry, rotation and revocation.
- For dynamic payment requests, show merchant, amount, currency and purpose from the authoritative server record before user confirmation.
- Use authenticated APIs for every mutation; scanning must not authorize a transfer, acceptance, ownership change or identity disclosure.
- Rate-limit public resolvers and instrument abnormal scans, repeated failures and reference enumeration attempts.
- Provide a clear fallback path when the QR is damaged, replaced or cannot be resolved.

## 8.3 Application and operations controls

- Use secure session and token handling, 2FA for privileged actors, explicit role/attribute checks and participant-scoped data access.
- Validate all state transitions inside database transactions; use row locks and concurrency tests on the production database engine for critical lifecycle paths.
- Authenticate provider webhooks using provider-supported signatures and timestamps; enforce idempotency and reconcile ambiguous statuses server-to-server.
- Keep evidence on private object storage with malware scanning, access logging, integrity rechecks and retention rules.
- Protect secrets through managed configuration, regular rotation and least privilege; never log credentials, full identity payloads or sensitive evidence.
- Adopt OWASP ASVS 5.0.0 as a security verification baseline for web application controls; map requirements to tests and release evidence rather than treating the standard as a certification. [7]

## 8.4 Privacy and data governance

Sanctum Scan may process identity details, transaction records, location, business activity, uploaded documents and dispute material. The data model must make the purpose and lawful basis for each field explicit. Public scan pages should expose the minimum useful information, while personal evidence should remain private and role-scoped.

For Kenya, the Data Protection Act, 2019 includes purpose-related processing requirements and requires a data protection impact assessment before processing likely to create high risk to the rights and freedoms of data subjects. The current Kenya Law record identifies the latest version as revised through 31 December 2022; legal review should confirm any subsequent amendments, regulations and ODPC guidance before deployment. [9]

- Map controller, joint-controller and processor roles for each operating arrangement.
- Complete a data inventory, purpose map, retention schedule, data-subject rights workflow and breach-response plan.
- Conduct a DPIA where the nature, scale, context or purpose of processing is likely to create high risk.
- Separate public resource data from private participant identity and dispute evidence.
- Use data minimization, access logging, encryption in transit and at rest, purpose limitation and controlled export.
- Design correction, retention and deletion workflows that reconcile privacy rights with the need to preserve audit history; do not assume that “append-only” removes legal obligations.

## 8.5 Security verification gates

A production gate should include code review, dependency and secret scanning, static analysis, security testing, threat-model review, database migration tests, concurrency tests, backup/restore exercises, incident-response rehearsal and an independent penetration test. The exact baseline should be versioned, repeatable and tied to a release commit. Security claims should identify the tested version and scope.

# 9. Interoperability and standards

Sanctum Scan should be an integration layer, not a proprietary island. Its first responsibility is to define the exchange semantics it owns, then map external standards and payment schemes without pretending to own their capabilities.

| Domain | Relevant reference | Sanctum Scan approach |
| --- | --- | --- |
| Product / batch identification | GS1 Digital Link URI Syntax, Release 1.7.0 ratified August 2026 | Reference GTIN, batch/lot, serial and location identifiers where applicable; preserve the authority of the identifier issuer |
| QR payment interoperability | EMVCo QR Code Specifications | Use EMV payment QR formats only through appropriate scheme/provider integrations; keep a separate opaque-reference QR for non-payment resource resolution |
| Portable credentials | W3C Verifiable Credentials Data Model 2.0 | Evaluate for issuer/holder/verifier credentials, scoped disclosure, status and cryptographic proof; do not invent a proprietary identity credential without need |
| Application security | OWASP ASVS 5.0.0 | Translate security requirements into release gates and evidence; no implied certification |
| Payment execution | Kenya National Payment System Act and National Payment System Regulations, plus CBK authorisation framework | Use authorised PSP/bank partners for regulated payment services; define responsibilities and legal perimeter before any fund flow |

GS1 Digital Link 1.7.0 was ratified in August 2026 and defines how GS1 identification keys are expressed in web URIs, including primary identifiers and qualifiers such as batch/lot. EMVCo describes its QR specifications as standardized templates for QR-based account- and card-based payment use cases. W3C VC Data Model 2.0 is a Recommendation dated 15 May 2025 and defines an issuer-holder-verifier data model. These are useful integration references, not claims that Sanctum Scan is currently conformant or certified. [4][5][6]

## 9.1 API and schema principles

- Publish versioned JSON schemas and stable resource identifiers.
- Use explicit timestamps in UTC and explicit currency codes and measurement units.
- Define idempotency, error contracts, pagination and concurrency semantics.
- Specify compatibility and deprecation policies before inviting third-party implementers.
- Document the meaning, source and limitations of every verification status.
- Provide sandbox fixtures and conformance tests for protocol implementations.

## 9.2 Avoid premature blockchain dependence

A distributed ledger may be useful in a specific multi-party governance or settlement context, but it is not a prerequisite for QR resolution, event history, evidence versioning or provenance export. Public immutable storage can create privacy and correction problems. The reference platform should first demonstrate that centralized, append-only records with independently verifiable exports solve the target workflow. Consider a distributed ledger only if a concrete trust or governance requirement cannot be met more simply.

# 10. Kenya-first deployment and regulatory boundaries

## 10.1 Begin with one real exchange context

The repository describes Nakuru County, with Mosop and the wider Rongai area, as an initial research context. This is a starting hypothesis rather than evidence of a committed local partner or validated demand. The first study should map how a real product or service moves from supplier to buyer, what records are used today, where disputes occur, how payments are confirmed and what information participants are willing to share. [1]

## 10.2 Recommended pilot shape

| Dimension | Proposed bounded scope |
| --- | --- |
| Use case | One agricultural batch or merchant-supplier exchange, selected after interviews |
| Participants | A small, consented group of producers/merchants and at least one recurring buyer or aggregator |
| Workflow | Resource record → QR resolution → offer → acceptance → fulfilment declaration → evidence → reconciliation |
| Payment | Existing provider used directly; Sanctum records references and verified outcomes only when evidence is adequate |
| Duration | Six to eight weeks for discovery and controlled field evaluation; extend only if participant value is demonstrated |
| Success test | Participants can complete and reconstruct an exchange with fewer reconciliation gaps or less administrative effort than the current baseline |
| Exit condition | Pause or redesign if participants do not find the workflow useful, consent is unclear, or verification costs exceed the benefit |

The pilot should not begin with loans, escrow, pooled deposits, stablecoins, public credit scoring or cross-border remittance. Those activities expand the legal, operational and trust surface before the core exchange record has been validated.

## 10.3 Payment regulation

Kenya’s National Payment System Act and 2014 Regulations establish a framework for the regulation and supervision of payment systems and payment service providers. The Regulations address authorization of a payment service provider and associated obligations. The Central Bank of Kenya publishes a directory of authorized PSPs; the directory surfaced for this review is dated 10 August 2026. [10][11]

The safest initial architecture is to keep Sanctum Scan outside custody and execution: an authorised bank or PSP performs payment services; Sanctum Scan stores a reference to the provider transaction, receives authenticated status evidence, and records the associated exchange decision. Whether a particular product feature constitutes a regulated activity depends on its exact function, contractual role, money flow and commercial arrangement. Obtain Kenyan legal and regulatory advice before launch or any change in the fund-flow boundary.

## 10.4 Data protection and institutional readiness

Before field collection, establish the controller/processor roles, lawful bases, notice and consent language, access controls, retention periods, complaint channels, security measures and data-subject rights workflows. High-risk processing may require a DPIA before processing under section 31 of the Data Protection Act. [9]

# 11. Governance and operating model

## 11.1 Open protocol, accountable service

An open protocol should make its schemas, semantics, API contracts, conformance tests and change process publicly inspectable. A hosted reference service may provide onboarding, support, integration management and operational controls, but should not silently become the sole authority over identity, evidence or institutional legitimacy.

## 11.2 Governance responsibilities

| Area | Required governance question |
| --- | --- |
| Protocol stewardship | Who can propose, review, approve and deprecate a schema or state transition? |
| Identity | Who may issue or validate a credential, and how is authority revoked? |
| Verifier institutions | What due diligence, qualification, conflict disclosure and appeal process is required? |
| Evidence access | Who may view, download, export or retain each category of evidence? |
| Dispute process | What is bilateral negotiation, platform review, independent attestation or formal adjudication? |
| Data use | Who may use aggregated exchange data, for what purpose, and under what safeguards? |
| Incident accountability | Who responds to fraud, compromised QR references, data breaches and incorrect verification? |

## 11.3 Stewardship principles

The project’s values of fairness, mutuality, reciprocity, stewardship and human flourishing should be translated into enforceable product and governance rules: transparent units and pricing; visible provenance; limited data collection; accessible complaint mechanisms; no sale of sensitive participant histories; no hidden trust scores; and meaningful community participation where shared assets or resources are involved.

# 12. Implementation roadmap

The roadmap prioritizes evidence of usefulness and technical correctness over feature breadth. Each phase has an exit gate. A capability is not “done” because a screen exists or a database table was created; it is done when its contract, authorization, state transitions, failure modes, tests and operational owner are understood.

| Phase | Focus | Exit gate |
| --- | --- | --- |
| 0. Stabilise | Reconcile mainline and active branches; resolve documentation drift; verify migrations, CI, permissions, dependencies, secrets and release process | A reproducible, tested baseline with a clear capability inventory and no unowned critical risks |
| 1. Protocol core | Canonical scan reference, resource, offer, acceptance, event, evidence and provenance schemas; API contract and conformance fixtures | An independent developer can resolve a reference and replay a documented exchange scenario |
| 2. Controlled pilot | One real value chain, small participant cohort, field onboarding, support, dispute handling and baseline measurement | Real participants complete exchanges and report measurable workflow value |
| 3. Payment partner integration | Authorized PSP/bank integration, signed callbacks, idempotency, reconciliation, incident responsibilities and legal review | Provider-confirmed payment state reconciles to exchange records without Sanctum custody |
| 4. Independent verification | Institution onboarding, scope-bound mandates, conflict checks, credential validation, appeals and verifier assurance | An external verifier can perform and explain a bounded mandate with an auditable record |
| 5. Offline and interoperability | Offline intent research, signed payloads, conflict resolution, portable credentials, GS1 and scheme mappings | Conformance tests pass and offline behaviour is safe under replay, delay and conflict |
| 6. Intelligence and regeneration | Aggregated economic graph, decision support and outcome measurement under privacy and governance constraints | Independent evaluation demonstrates net participant benefit and reliable outcome evidence |

## 12.1 Near-term engineering priorities

1. Freeze the first pilot workflow and define the “one complete exchange” acceptance criteria.
2. Reconcile mainline documentation with the actual code and the latest active branches before describing implementation externally.
3. Complete production-grade authorization and MySQL concurrency verification for every state-changing path.
4. Close inherited legacy payment risks before connecting any new provider integration to financial state.
5. Create a protocol capability matrix that marks each item as planned, in progress, implemented, or verified with a linked test or decision record.
6. Publish the first stable API/schema specification only after the reference implementation and conformance tests agree.

# 13. Measurement and evaluation

Measure outcomes for participants, not only platform activity. A growing scan count can indicate curiosity, fraud or repeated failed attempts; it is not evidence of economic value.

| Dimension | Candidate metric | Interpretation |
| --- | --- | --- |
| Access | Share of participants able to complete onboarding on their own device | Usability and inclusion; segment by device, connectivity and literacy only with lawful basis |
| Resolution | Successful valid scans / attempted valid scans | Resolver reliability; separate network failures from invalid references |
| Exchange completion | Offers accepted and completed / offers issued | Workflow utility; analyse cancellations and expiry reasons |
| Reconciliation | Median time from evidence submission to verified provider outcome | Administrative burden and payment clarity |
| Evidence quality | Share of key claims with source, actor, timestamp, scope and supporting evidence | Auditability and completeness; not the same as factual accuracy |
| Disputes | Dispute incidence, age, resolution path and repeat cause | Whether the system surfaces and helps resolve friction |
| Security | Unauthorized access attempts, replay rejection, compromised reference incidents | Effectiveness of controls and operational response |
| Privacy | Access-policy violations, excess data fields, retention exceptions and data-subject requests | Whether data governance works in practice |
| Participant value | Time saved, fewer record mismatches, payment follow-up effort, repeat use | The primary product-value test |
| Regenerative outcome | A domain-specific independently measured outcome, where relevant | Only report impact when method, baseline and evidence are disclosed |

## 13.1 Evaluation method

Before the pilot, document the current workflow and baseline: time spent reconciling, number of record mismatches, payment follow-up steps, dispute frequency and participant confidence. During the pilot, collect only the minimum data needed. After the pilot, compare the new workflow with the baseline, interview participants, report limitations and publish negative as well as positive findings.

# 14. Research agenda

- Value representation: how should the protocol represent goods, services, time, contribution, shared assets and non-monetary obligations without reducing all value to a price?
- Identity and authority: how can participants prove only the attributes needed for an exchange while limiting exposure of personal data?
- Evidence quality: what minimum evidence is appropriate for dispatch, delivery, product origin, payment and impact claims in different sectors?
- Offline coordination: how can devices safely create intents and evidence while disconnected, then reconcile conflicts without accepting replayed or expired actions?
- Institutional trust: what due diligence makes an independent verifier credible, contestable and accountable?
- Cooperative governance: how should members control shared records, assets, approvals and data access?
- Interoperability: how can GS1 product identifiers, payment QR schemes, credential systems and local financial rails coexist without conflating their trust models?
- Regenerative measurement: how can the system distinguish financial contribution, output, outcome and long-term impact?

# 15. Risks, assumptions and non-goals

| Risk / assumption | Why it matters | Mitigation / decision |
| --- | --- | --- |
| Problem may be less painful than assumed | Participants may not need another record system | Conduct interviews and baseline observation before building beyond the core workflow |
| Implementation status may drift | A documented capability may be on an unmerged branch or lack production verification | Tie public claims to mainline code, release tags, tests and dated evidence |
| Evidence may be mistaken for truth | Hashes, screenshots and attestations can be over-interpreted | Publish claim semantics and limits next to every status |
| Payment perimeter may expand | Holding or moving funds can trigger authorization and additional obligations | Keep funds with authorized providers until legal review and partner contracts establish a compliant model |
| Legacy platform risks may affect confidence | The repository includes an inherited QRPay application surface with separate risk profile | Isolate Sanctum Scan domain boundaries; audit inherited payment paths before production integration |
| Privacy / surveillance risk | Economic histories can reveal livelihoods, relationships and behaviour | Minimize data, restrict access, avoid public scoring and complete DPIA where required |
| Premature scale | Too many integrations and modules can outpace validation | One value chain, one complete workflow, one measurable participant benefit |
| Network effects may not emerge | An open protocol still needs practical participants and useful integrations | Build around an existing anchor workflow, not speculative ecosystem size |

## 15.1 Explicit non-goals for the first pilot

- No custody of customer funds, deposit-taking, lending, escrow or issuance of a token.
- No replacement of mobile-money, bank or card networks.
- No universal participant reputation or credit score.
- No public ledger of personal identity or private transaction data.
- No claim that a merchant-declared origin, dispatch or receipt is independently verified.
- No claim that an impact tag establishes an environmental or social outcome.

# 16. Conclusion

Sanctum Scan starts with a simple interface and a demanding systems question: can the parties to an economic exchange share a reliable record of who participated, what was agreed, what happened, what evidence exists and what remains uncertain?

The strongest path is not to build every possible financial or social feature. It is to prove one complete exchange in the real economy, preserve the distinction between claims and evidence, integrate rather than replace existing payment rails, and make every important transition auditable. The protocol should grow only when real participants demonstrate a reason for it to grow.

> **THE STANDARD OF PROGRESS**  
> A trustworthy exchange record is more valuable than a large feature list. A completed, independently inspectable pilot is more valuable than an ambitious but untested ecosystem diagram.

# Appendix A. Current implementation snapshot

This appendix summarizes what the public repository documents at the time of review. It is not a penetration-test report, independent audit or certification. The codebase is an existing Laravel QRPay application being evaluated and extended toward Sanctum Scan. The repository description and README identify the larger ambition as an open, interoperable trust and value-exchange layer. [1]

| Area | Repository-backed status in checked-in documentation | Boundary / caution |
| --- | --- | --- |
| Opaque scan references | M002 documents 256-bit random references, hashed storage, expiry and revocation | Does not prove identity or authority |
| Merchant QR lifecycle | M003 documents authenticated issuance, listing and revocation | QR payload is an opaque public URL; sensitive actions remain authenticated |
| Resource registry | M004 documents merchant-owned product and agricultural batch records with provenance events | Attributes are merchant-declared unless separately verified |
| Economic exchange | M005 documents offer, accept/decline, dispatch, receipt and payment reference capture | No payment execution or provider settlement; dispatch/receipt are participant declarations |
| Disputes and evidence | M006-M007 document bilateral disputes, private evidence and platform review | Platform review is not independent adjudication |
| Independent verification | M008-M011 document verifier institutions, mandates, attestations, revisions and reassessment | Does not automatically prove institution accreditation or eliminate all conflicts |
| Provenance | M012-M014 document participant-scoped export and offline SHA-256 / structural verification | No digital signature or trusted timestamp is established by a digest alone |
| Identity review | M015 documents a manual buyer identity review with an optional acceptance gate | Not a full cross-system identity assurance solution |
| Settlement record | M016 documents a typed settlement state machine; M019 documents versioned payment evidence | No wallet mutation, fund movement, escrow or automatic provider verification |
| Verification engineering | M017-M018 document deterministic gates and operator-surface hardening; M020-M022 are listed as in progress in the feature map | Check latest branch/PR status before using as a release statement |

## Technology and repository notes

The architecture baseline describes a Laravel modular monolith with PHP and MySQL, session-based web guards and Passport-protected APIs. It also describes the Sanctum Scan domain as a bounded module with a separate table namespace and service layer. The README labels technologies such as PostgreSQL, Redis, React Native, Docker and AWS as intended direction rather than a statement that every component is in the current runtime. [2]

The public repository is licensed under Apache License 2.0 and was last pushed on 30 November 2026. The feature map used for this snapshot is dated 17 November 2026; later commits and active branches may have changed the implementation state. [1][3]

## Repository references

- Readme / product thesis: https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/blob/main/README.md
- Architecture baseline: https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/blob/main/ARCHITECTURE.md
- Feature map: https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/blob/main/FEATURE_MAP.md
- Engineering standards: https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/blob/main/ENGINEERING_STANDARDS.md
- Economic exchange API: https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/blob/main/docs/api/sanctum-scan-exchanges.md
- Offline provenance decision: https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/blob/main/docs/decisions/0021-offline-provenance-manifest-verification.md

# Appendix B. Illustrative protocol envelope

The following is an illustrative envelope for a resource-linked exchange intent. It is not a finalized Sanctum Scan schema, not a signed payload and not a payment instruction. The production specification must define canonical serialization, issuer authentication, key management, expiry, replay protection, versioning, required fields and privacy constraints.

~~~json
{
  "protocol": "sanctum-scan",
  "schema_version": "0.1-draft",
  "object_type": "exchange_intent",
  "reference": "opaque-high-entropy-reference",
  "issuer": {
    "participant_ref": "participant-ref",
    "role": "merchant"
  },
  "resource": {
    "resource_ref": "resource-ref",
    "resource_type": "agricultural_batch"
  },
  "terms": {
    "quantity": "100.0000",
    "unit": "kg",
    "total_amount": "25000.00",
    "currency": "KES",
    "expires_at": "2026-12-03T09:00:00Z"
  },
  "resolution": {
    "url": "https://scan.example/resolve/{opaque-reference}",
    "authentication_required_for_mutation": true
  }
}
~~~

Protocol design notes: use decimal strings for monetary and measured quantities; define precision and rounding per currency and unit; use UTC timestamps; do not trust client-supplied owner identity; never place credentials or raw personal identifiers in a public QR payload; and require the server to bind the accepted terms to the authenticated actors.

# References

- [1] Sanctum Scan public repository, README and repository metadata.  
  https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0

- [2] Sanctum Scan, Architecture Baseline — QRPay / Sanctum Scan (15 November 2026).  
  https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/blob/main/ARCHITECTURE.md

- [3] Sanctum Scan, Feature Map (17 November 2026) and engineering decision records.  
  https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/blob/main/FEATURE_MAP.md

- [4] GS1, GS1 Digital Link Standard: URI Syntax, Release 1.7.0, ratified August 2026.  
  https://ref.gs1.org/standards/digital-link/uri-syntax/

- [5] EMVCo, EMV QR Codes — specifications and use cases.  
  https://www.emvco.com/emv-technologies/qr-codes/

- [6] W3C, Verifiable Credentials Data Model v2.0, W3C Recommendation, 15 May 2025.  
  https://www.w3.org/TR/vc-data-model/

- [7] OWASP, Application Security Verification Standard (ASVS) 5.0.0, published 30 May 2025.  
  https://owasp.org/www-project-application-security-verification-standard/

- [8] Sanctum Scan, ADR 0021 — Offline Provenance Manifest Verification (17 November 2026).  
  https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/blob/main/docs/decisions/0021-offline-provenance-manifest-verification.md

- [9] Kenya, Data Protection Act, 2019, Kenya Law consolidated record; section 31 includes DPIA requirements for high-risk processing.  
  https://kenyalaw.org/akn/ke/act/2019/24/eng%402022-12-31

- [10] Kenya, National Payment System Act, 2011.  
  https://www.centralbank.go.ke/wp-content/uploads/2016/08/NATIONAL-PAYMENT-SYSTEM-ACT-No-39-of-2011-21.pdf

- [11] Kenya, National Payment System Regulations, 2014.  
  https://www.centralbank.go.ke/wp-content/uploads/2018/12/NPSRegulationsNew2014-1.pdf

- [12] Central Bank of Kenya, Directory of Authorized Payment Service Providers as at 10 August 2026.  
  https://www.centralbank.go.ke/wp-content/uploads/2026/09/Directory-of-Authorized-Payment-Service-Providers-August-10-2026.pdf

- [13] Sanctum Scan, ADR 0018 — Payment Evidence Versioning and Reopened Verification (16 November 2026).  
  https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/blob/main/docs/decisions/0018-payment-evidence-versioning.md

- [14] Sanctum Scan, ADR 0019 — Evidence-Version-Bound Settlement Decisions (17 November 2026).  
  https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/blob/main/docs/decisions/0019-evidence-version-bound-settlement-decisions.md

Standards, legal sources and provider directories can change. Verify the current publication, amendments, local guidance and provider authorisation status before implementation or launch. Accessed for this draft on 2 December 2026.