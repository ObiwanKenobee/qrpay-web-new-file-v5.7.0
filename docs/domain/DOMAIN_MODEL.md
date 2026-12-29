# Domain Model — Sanctum Scan and QRPay

**Document ID:** AS-DOM-002  
**Status:** Maintainer reference derived from current models and migrations  
**Version:** 0.1.0  
**Last reviewed:** 2026-12-27  
**Scope:** Conceptual and relational overview; not a complete SQL ERD

## 1. Reading this model

This model distinguishes three kinds of structure:

- **Implemented relationship:** represented by current models, migrations or route behavior on the branch this document describes.
- **Polymorphic/reference relationship:** joined through a type plus identifier or actor guard plus identifier rather than a conventional foreign key.
- **Future integration:** a proposed boundary with no claim that the corresponding runtime relationship exists.

The model covers the Sanctum Scan domain in detail and places the inherited QRPay account and wallet model in context. See [Data Dictionary](DATA_DICTIONARY.md) for table and field summaries.

## 2. High-level domain map

```mermaid
flowchart TB
    subgraph QRPay["Legacy QRPay application"]
        User["User account"]
        Merchant["Merchant account"]
        Agent["Agent account"]
        Admin["Administrator account"]
        UserWallet["User wallet"]
        MerchantWallet["Merchant wallet"]
        AgentWallet["Agent wallet"]
        Transaction["Legacy transaction"]
        User --> UserWallet
        Merchant --> MerchantWallet
        Agent --> AgentWallet
        UserWallet --> Transaction
        MerchantWallet --> Transaction
        AgentWallet --> Transaction
    end

    subgraph Scan["Sanctum Scan domain"]
        Resource["Economic resource"]
        ScanRef["Opaque scan reference"]
        Provenance["Resource provenance events"]
        Exchange["Exchange / offer"]
        ExchangeEvent["Exchange event history"]
        PayEvidence["Versioned payment evidence"]
        Dispute["Exchange dispute"]
        DisputeMessage["Dispute messages"]
        DisputeEvidence["Private dispute evidence"]
        Review["Platform evidence review"]
        Institution["Verifier institution"]
        Membership["Verifier membership"]
        Mandate["Evidence verification mandate"]
        Attestation["Independent attestation"]
        Revision["Attestation revisions"]
        Reassessment["Attestation reassessment"]
        Appeal["Attestation appeal"]
        AppealDecision["Appeal decision"]
        IdentityCheck["Manual user identity check"]
        Resource --> ScanRef
        Resource --> Provenance
        Resource --> Exchange
        Exchange --> ExchangeEvent
        Exchange --> PayEvidence
        Exchange --> Dispute
        Dispute --> DisputeMessage
        Dispute --> DisputeEvidence
        DisputeEvidence --> Review
        Institution --> Membership
        Institution --> Mandate
        DisputeEvidence --> Mandate
        Mandate --> Attestation
        Membership --> Attestation
        Attestation --> Revision
        Attestation --> Reassessment
        Attestation --> Appeal
        Appeal --> AppealDecision
        User --> Exchange
        Merchant --> Exchange
        User --> Membership
        User --> IdentityCheck
    end

    Provider["External payment provider / bank / rail"]
    PayEvidence -. "not authoritative provider record" .-> Provider
    Exchange -. "no current funds movement" .-> Transaction
```

The dotted relationships indicate conceptual comparison, not an implemented foreign key or live integration. In particular, Sanctum Scan payment evidence is not the same object as a QRPay transaction or provider settlement record.

## 3. Core aggregates

### 3.1 Resource aggregate

**Root:** `SanctumScanResource`

A resource is owned by a merchant and contains descriptive fields such as resource type, display name, category, optional reference code, variety, origin label, occurrence date, quantity and unit. It has a lifecycle status and may be archived.

Related records:

- one merchant account owns many resources;
- a resource can have provenance events;
- one or more opaque scan references can resolve to the resource through a `resource_type` / `resource_id` pair;
- exchanges can refer to the resource while also storing snapshots of selected resource fields.

The scan-reference table uses a type-and-ID reference rather than a normal foreign key. Do not assume referential integrity is supplied by a database constraint for every possible reference target.

### 3.2 Scan-reference aggregate

**Root:** `SanctumScanReference`

A scan reference stores a unique 64-character hash, schema version, resource type and ID, display metadata, status, expiry and revocation information. Audit fields identify the creator and revoker by guard and account ID.

The raw reference is intended to be opaque. The table stores its hash. Public resolution is read-only and rate-limited. The QR or URL carrying the reference is not a bearer authorization to accept an offer, view private evidence or initiate a payment.

### 3.3 Exchange aggregate

**Root:** `SanctumScanExchange`

An exchange is created by a merchant for a named buyer and a resource. It stores:

- merchant and buyer account references;
- resource reference and a resource name/type/reference snapshot;
- quantity and unit;
- amount and ISO-style three-character currency code;
- optional agreed terms;
- exchange lifecycle status and relevant timestamps; and
- internal settlement workflow status and update timestamp.

The exchange relates to ordered event history, versioned payment evidence and at most one dispute in the current model.

An exchange agreement record is not an invoice, inventory reservation, wallet transfer or external payment order.

### 3.4 Event and evidence records

Exchange events describe actions and lifecycle history. Payment evidence stores an external rail label, reference, amount, currency, submitter and version/supersession history. The payment-evidence table is distinct from dispute-file evidence.

The implementation protects exchange events and submitted evidence from model-level updates/deletes. This is an application-model safeguard; database permissions, migration constraints, privileged SQL access and operational retention still require separate review.

### 3.5 Dispute aggregate

**Root:** `SanctumScanExchangeDispute`

The current schema allows one dispute record for an exchange. A dispute includes a category, status, opener, optional proposed resolution, optional resolver and timestamps.

It has child messages and private evidence items. A platform review record references a dispute-evidence item and records review status, method, summary, reviewer and time. Review is a platform action, not a verifier attestation.

### 3.6 Verifier governance aggregate

The verifier registry consists of:

- **Institution:** organization name, type, country, optional registration reference and website, status and creator.
- **Membership:** links a user to an institution and records invitation/acceptance status and timestamps.
- **Credential review:** a platform-admin record of a credential's scope, type, issuer, reference, review method, outcome and expiry.
- **Mandate:** links a dispute-evidence item to an institution, with verification scope, reason, status, expiry and administrative grant/revocation information.
- **Conflict declaration:** records a verifier member's declaration in relation to a mandate.
- **Attestation:** links a verifier member, institution, mandate and evidence to a scope, method, outcome, basis summary and evidence digest.
- **Revision:** preserves a correction or withdrawal as a numbered immutable revision.
- **Reassessment:** links a new attestation to a prior attestation/revision and records the different reassessing membership and institution.
- **Appeal and appeal decision:** preserve the appeal submission and the administrator's decision as separate immutable records.
- **Registry event:** records actor-attributed changes against a typed subject.

An institution is not itself a logged-in verifier actor. A user membership and a valid mandate are part of the authority chain. The protocol's use of "independent" does not certify a verifier under external accreditation rules.

### 3.7 Manual identity-check record

A manual identity-check record links a user to an administrative review with a method, optional reference, review status, summary and reviewer/timestamp. This record is not the same as the legacy KYC submission model, and it does not on its own establish legal identity, AML compliance or cross-account identity uniqueness.

## 4. Relationship map

| Parent / source | Child / target | Cardinality or join | Notes |
|---|---|---|---|
| Merchant | Resource | 1-to-many | `merchant_id` foreign key. |
| Resource | Provenance event | 1-to-many | Events are ordered by time/ID. |
| Resource | Scan reference | 1-to-many conceptual | `resource_type` + `resource_id`; polymorphic-style reference, no direct resource FK. |
| Merchant | Exchange | 1-to-many | `merchant_id` foreign key. |
| User (buyer) | Exchange | 1-to-many | `buyer_user_id` foreign key. |
| Resource | Exchange | 1-to-many | `resource_id` foreign key; resource details are also snapshotted. |
| Exchange | Exchange event | 1-to-many | Timeline record. |
| Exchange | Payment evidence | 1-to-many by version | Unique `exchange_id` + `version`; later versions can supersede earlier records. |
| Exchange | Dispute | 0-to-1 in current schema | Unique `exchange_id`. |
| Dispute | Message | 1-to-many | Ordered immutable messages. |
| Dispute | Evidence item | 1-to-many | Private stored evidence. |
| Evidence item | Platform review | 0-to-1 | Unique `evidence_id` in review table. |
| Institution | Membership | 1-to-many | Unique institution/user pair. |
| Institution | Mandate | 1-to-many | Mandate scopes are evidence-specific. |
| Evidence item | Mandate | 1-to-many | One evidence item may have multiple mandates subject to policy. |
| Mandate | Attestation | 1-to-many | Unique mandate/membership pair. |
| Membership | Attestation | 1-to-many | Attestation identifies its verifier account too. |
| Attestation | Revision | 1-to-many | Unique version per attestation; history is append-only at model level. |
| Prior attestation | Reassessment link | 1-to-many | Link records prior revision/version and the new attestation. |
| Attestation | Appeal | 1-to-many | Appeal records appellant guard/ID and statement. |
| Appeal | Appeal decision | 0-to-1 | Unique appeal relationship in the decision table. |
| User | Membership | 1-to-many | The verifier member is an application user. |
| User | Identity check | 1-to-many | Each check links to the user and an administrator reviewer. |

## 5. Identity and actor attribution

Several tables identify an actor using a pair such as `recorded_by_guard` + `recorded_by_id`, `submitted_by_guard` + `submitted_by_id` or `actor_guard` + `actor_id`. The numeric ID is only meaningful together with its guard/domain. It must not be treated as a globally unique person identifier.

Other records reference specific account tables directly, such as `users`, `merchants` or `admins`.

## 6. State ownership

| State | Stored on | Authority / source |
|---|---|---|
| Resource status | Resource | Merchant/platform resource lifecycle rules. |
| Scan-reference status | Scan reference | Issuance, expiry and authorized revocation. |
| Exchange status | Exchange | Permitted merchant/buyer lifecycle transition. |
| Payment evidence version | Payment evidence | Buyer evidence submission and supersession rules. |
| Dispute status | Dispute | Participant actions and authorized resolution workflow. |
| Evidence review status | Review record | Authorized platform reviewer. |
| Mandate status | Mandate | Authorized platform administration. |
| Attestation outcome | Attestation/revision | Verifier member under mandate. |
| Appeal decision | Appeal decision | Authorized administrator. |
| Identity-check status | Identity check | Authorized administrator's manual review. |
| Internal settlement status | Exchange | Authorized internal administrative transition; no fund movement. |
| Provider transaction status | External provider / legacy provider flow | Provider's authenticated contract and records. |

## 7. Boundaries and absent relationships

The following relationships are intentionally not represented as implemented:

- No current Sanctum Scan exchange-to-wallet posting relationship.
- No current Sanctum Scan exchange-to-provider-settlement record relationship.
- No general ledger/journal aggregate is established by the current domain models.
- No invoice or payment-order aggregate is established as part of the Sanctum Scan exchange model.
- No inventory reservation, stock decrement or warehouse state is implied by an exchange.
- No Agent-to-Sanctum-Scan participant relationship is established by current protocol routes.
- No legal identity provider or biometric identity-proofing relationship is established by the manual identity-check model.

A future integration must define its own mapping, authoritative record, correlation identifiers, authorization, idempotency, reconciliation and failure handling. See [Financial Controls](../finance/FINANCIAL_CONTROLS.md) and [Product Boundaries](../product/PRODUCT_BOUNDARIES.md).

## 8. Source references

Key implementation sources:

- `app/Models/SanctumScan*.php`
- `app/Models/User.php`
- `app/Models/Merchants/Merchant.php`
- `app/Services/SanctumScan/`
- `database/migrations/2026_11_13_*sanctum_scan*.php`
- `database/migrations/2026_11_14_*sanctum_scan*.php`
- `database/migrations/2026_11_16_130000_add_versioning_to_sanctum_scan_exchange_payment_evidence_table.php`
- `routes/api/api.php`
- `routes/api/merchant_api.php`
- `routes/admin.php`
- `tests/Feature/SanctumScan/`

Related docs: [Glossary](GLOSSARY.md), [Data Dictionary](DATA_DICTIONARY.md), [Feature Map](../../FEATURE_MAP.md), [Protocol Specification](../protocol/SPECIFICATION.md).

## 9. Snapshot caveat

This reference describes the mainline code ancestry used by the M-DOC-001 documentation pull request. The separate protocol integration pull request for M039–M042 was open during this review and is not treated as merged behavior here. Reconcile this model against the merged branch before using it as an external conformance or integration contract.
