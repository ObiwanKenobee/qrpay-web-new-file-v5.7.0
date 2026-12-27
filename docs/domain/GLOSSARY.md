# Domain Glossary — QRPay and Sanctum Scan

**Document ID:** AS-DOM-001  
**Status:** Maintainer reference; reconcile with code when terms change  
**Version:** 0.1.0  
**Last reviewed:** 2026-12-27  
**Scope:** Terms used in the current QRPay application and Sanctum Scan protocol module

This glossary defines how terms are used in this repository. A term may have a narrower technical meaning here than it has in law, finance or another industry. Do not infer a regulated or legally recognized status from a label in the application.

## Actors and organizations

| Term | Meaning in this repository |
|---|---|
| **Public visitor** | A person accessing public pages or the public scan projection without an authenticated account. |
| **User** | The legacy application account represented by the `users` table and `App\\Models\\User`. In Sanctum Scan, this account commonly represents a buyer or a verifier member. |
| **Buyer** | A user account that receives a merchant's exchange offer and may accept or decline it, declare receipt, submit payment evidence or participate in a dispute. Buyer is a role in an exchange, not a separate account table. |
| **Merchant** | The legacy merchant account represented by `merchants` and `App\\Models\\Merchants\\Merchant`. In Sanctum Scan, the merchant owns resource records and may issue offers. |
| **Agent** | A separate legacy account type represented by `agents`. Agents participate in inherited QRPay workflows. The current Sanctum Scan routes do not give an agent a distinct protocol role. |
| **Administrator / admin** | An operator account represented by `admins`. Admin routes apply the admin authentication, role-permission and two-factor middleware stack. |
| **Verifier institution** | An organization record in the Sanctum Scan verifier registry. It may receive a scoped mandate to verify specified evidence. |
| **Verifier member** | A user account with a membership record linking it to a verifier institution. Membership status and mandate scope constrain verifier actions. |
| **Independent verifier** | An eligible verifier member acting under an applicable institutional membership and mandate. "Independent" describes the protocol's governance workflow; it does not certify professional independence under an external standard. |
| **Platform reviewer** | An authorized administrator who performs a defined platform review, such as a review of submitted dispute evidence. |
| **Payment provider** | An external payment service, bank or rail. Its own authenticated records are authoritative for the payment operation it processes. It is not a Sanctum Scan account role. |
| **Maintainer** | A person responsible for repository, documentation or protocol stewardship. Maintainer status does not grant runtime authority over participant records. |

## Product and system terms

| Term | Meaning |
|---|---|
| **QRPay** | The inherited Laravel commerce application containing user, merchant, agent, wallet, transaction, payment gateway and administration surfaces. |
| **Sanctum Scan** | The Atlas Sanctum protocol initiative and bounded reference module for scan resolution, resources, exchanges, evidence, disputes, verification and provenance. |
| **Reference implementation** | The Laravel codebase used to demonstrate and evolve the protocol. It is not the protocol specification itself. |
| **Protocol** | A language- and framework-independent set of object, lifecycle, trust and interoperability contracts. |
| **API contract** | The documented request, response, authorization and error behavior of an API endpoint. A draft schema is not automatically a live API contract. |
| **Domain model** | The concepts and relationships that describe the application problem, independent of how a particular screen displays them. |
| **Legacy application** | The pre-existing QRPay functionality in the repository. Its presence does not establish that it is audited or production-ready. |

## Resources and scanning

| Term | Meaning |
|---|---|
| **Economic resource** | A merchant-owned record describing a product or other supported resource. The record is a declaration; it does not establish title, quality, availability or physical existence. |
| **Resource owner** | The merchant account referenced by `merchant_id` on a Sanctum Scan resource record. |
| **Scan reference** | An opaque reference used to resolve a public scan view. The database stores a hash of the reference, along with resource type/ID, display information and lifecycle metadata. |
| **QR code** | A machine-readable carrier that can encode or link to a scan reference. A QR image is not itself an authorization or proof. |
| **Public scan projection** | The informational view returned to a public visitor after a scan reference is resolved. It is not an authenticated participant view. |
| **Reference rotation** | Issuing a replacement scan reference for a resource. Rotation is distinct from changing ownership of the underlying resource. |
| **Revocation** | Marking a scan reference as no longer valid for resolution. |
| **Archival** | Changing a resource's lifecycle state so that it is no longer treated as an active published resource. Archival is not deletion of a completed exchange history. |
| **Provenance event** | A dated statement associated with a resource, including who recorded it and its declared verification status. Current resource provenance defaults to `merchant_declared`. |
| **Merchant-declared** | A claim supplied by a merchant. It must not be described as independently verified. |
| **Occurred at** | The time a participant says an event happened. It may differ from the time the system recorded the event. |
| **Recorded at** | The time the system persisted an event or record. |

## Exchanges and settlement terminology

| Term | Meaning |
|---|---|
| **Exchange** | The Sanctum Scan record created when a merchant issues an offer to a named buyer. The record stores the parties, resource reference, agreed quantity, unit, amount, currency, terms and lifecycle state. |
| **Offer** | The merchant's proposed exchange terms. In the current data model, an offer is represented by a `SanctumScanExchange` row whose initial status is `offered`. |
| **Agreement snapshot** | The resource and commercial terms copied onto the exchange record when the offer is created/accepted, so the exchange retains the details associated with that offer rather than relying only on mutable resource metadata. |
| **Exchange event** | A recorded action or state-history entry associated with an exchange. Exchange event records are protected against model-level update and delete operations. |
| **Dispatch declaration** | The merchant's record that the resource was dispatched. It is a participant action, not independent proof of transport or delivery. |
| **Receipt declaration** | The buyer's record that the resource was received. It is a participant assertion and does not by itself establish physical delivery or quality. |
| **Payment reference** | The rail name, external reference, amount and currency submitted by a participant as evidence relating to an exchange. |
| **Payment evidence** | The versioned Sanctum Scan record containing a submitted payment reference. It remains a claim until an appropriate external record or process supports it. |
| **Evidence version** | A numbered payment-evidence submission for an exchange. A later version can supersede an earlier version without deleting the earlier record. |
| **Supersession** | The explicit relationship from a new evidence version to the previous evidence row it replaces for current review. |
| **Settlement workflow** | The internal state machine attached to a Sanctum Scan exchange. It records review decisions and status transitions; it does not execute or settle a payment rail. |
| **Internal settled assertion** | The terminal internal workflow status reached through the authorized administrative transition. It is not proof of funds transfer, provider settlement or ledger posting. |
| **Provider confirmation** | An authenticated response, event or statement from the payment provider under its own contract. It is separate from a participant reference or platform review. |
| **Reconciliation** | Comparing platform records with an authoritative external source, identifying matches and exceptions. Automated provider reconciliation is not established merely by the presence of payment evidence. |

## Evidence, disputes and verification

| Term | Meaning |
|---|---|
| **Dispute** | A record that a buyer or merchant has opened a disagreement about an exchange. The current implementation allows one dispute record per exchange. |
| **Dispute message** | An immutable message recorded in the dispute history with its actor and timestamp. |
| **Dispute evidence** | A private file or material submitted in support of a dispute. This is different from the payment-reference evidence associated with the exchange settlement workflow. |
| **Evidence review** | A platform administrator's recorded review of a submitted dispute-evidence item. It is not an independent verifier attestation. |
| **Mandate** | An administrator-issued, scoped and time-limited authorization for a verifier institution to assess specified evidence. |
| **Credential review** | An administrator's recorded assessment of a verifier institution or membership credential. It is not a universal certification of the organization. |
| **Conflict declaration** | A verifier member's recorded disclosure about a potential conflict in relation to a mandate. |
| **Attestation** | An immutable statement made by a verifier member under a mandate, tied to evidence and an institution. It records scope, method, outcome and basis summary. |
| **Attestation revision** | A versioned, immutable correction or withdrawal record associated with an earlier attestation. |
| **Reassessment** | A new attestation process that explicitly links to a prior attestation or revision, with the reassessing membership and institution recorded. |
| **Appeal** | A participant-submitted request to review an attestation. The appeal and its administrative decision are separate records. |
| **Evidence digest / SHA-256** | A cryptographic hash used to detect changes in a byte or structured payload representation. A digest does not prove the original claim is truthful. |
| **Provenance manifest** | A participant-scoped export of exchange, dispute, evidence and governance history with a digest and defined schema. |
| **Offline verification** | Local validation of a supported provenance manifest's structure, digest and consistency. It does not contact a payment provider or establish real-world truth. |

## Identity and financial terms

| Term | Meaning |
|---|---|
| **Manual identity check** | An administrative record associated with a user, containing method, optional reference, review status, summary and reviewer. It is not described as a complete legal identity proofing or AML service. |
| **KYC** | Know-your-customer processes configured in the inherited application. KYC requirements depend on the specific application path and deployment; a route requiring `api.kyc` must not be confused with a Sanctum Scan manual identity-check record. |
| **Wallet** | A legacy QRPay account balance record associated with a user, merchant or agent and a currency. The presence of a wallet table does not establish a complete double-entry ledger. |
| **Transaction** | A legacy QRPay financial operation record, associated with an account, wallet, type, amount and status. It is separate from a Sanctum Scan exchange. |
| **Payment gateway** | An integration that initiates or processes a payment through an external provider. Provider-specific status and callback semantics must be documented separately. |
| **Ledger** | An accounting record of financial postings. The current repository documentation does not establish a complete general-purpose double-entry ledger for all legacy wallet paths. |
| **Idempotency** | A property that allows a repeated request or event to be recognized as the same operation rather than creating a duplicate financial effect. It is a required control for money-moving integrations. |
| **State transition** | A permitted change from one defined lifecycle state to another, under an authorized actor and validation rules. |

## Evidence language

Use these labels consistently in documentation, interfaces and reports:

- **Declared:** a participant or merchant says something happened.
- **Submitted:** an item of evidence was provided to the platform.
- **Reviewed:** an authorized reviewer recorded a decision within their role.
- **Attested:** a verifier member recorded a statement under a mandate.
- **Provider-confirmed:** an external provider's authenticated record confirms a specified event.
- **Reconciled:** records from defined sources were compared under a documented procedure and exceptions were handled.
- **Verified:** use only when the exact subject, scope, method, authority and evidence are stated. Do not apply it as an unqualified universal trust label.

## Related references

- [Product Boundaries](../product/PRODUCT_BOUNDARIES.md)
- [Product Overview](../product/PRODUCT_OVERVIEW.md)
- [Domain Model](DOMAIN_MODEL.md)
- [Data Dictionary](DATA_DICTIONARY.md)
- [Protocol Specification](../protocol/SPECIFICATION.md)
- [Financial Controls](../finance/FINANCIAL_CONTROLS.md)
