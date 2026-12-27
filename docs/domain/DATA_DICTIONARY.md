# Data Dictionary — QRPay and Sanctum Scan

**Document ID:** AS-DOM-003  
**Status:** Maintainer reference derived from migrations and Eloquent models  
**Version:** 0.1.0  
**Last reviewed:** 2026-12-27  
**Scope:** Core Sanctum Scan tables plus legacy QRPay context; not a full column-by-column catalogue of every inherited table

## 1. How to use this dictionary

This document describes the principal persistence objects that make up the current Sanctum Scan domain. It summarizes primary identifiers, important fields, relationships, meaning and data-handling considerations. The migrations remain the authoritative source for exact SQL types, nullability, defaults, indexes and constraints.

**Important distinctions:**

- A database primary key is an internal implementation identifier, not automatically a portable protocol identifier.
- Actor IDs stored with a guard/type field must be interpreted as a pair.
- A participant-entered payment reference is not a provider transaction record.
- A SHA-256 digest supports integrity checking, not proof of real-world truth.
- The Sanctum Scan settlement workflow is stored on the exchange; it is not a wallet posting or external settlement record.
- This document is not a substitute for privacy classification, retention policy or a production data inventory.

## 2. Conventions

| Convention | Meaning |
|---|---|
| `id` | Internal database primary key, generally an auto-incrementing integer. |
| `*_id` | Internal relationship identifier. Its authority depends on the related table and any actor guard. |
| `*_guard` | Identifies the account/authentication domain associated with an actor ID. |
| `*_at` | Timestamp. Where relevant, distinguish when something occurred from when it was recorded. |
| `status` | Domain lifecycle state. Allowed values are defined by code, service rules and/or protocol docs, not inferred from the field name. |
| `amount` | Monetary amount stored at fixed decimal precision in Sanctum Scan offer/evidence models. Confirm currency alongside every amount. |
| `quantity` | Resource quantity, stored at four decimal places in the current resource/exchange migrations. |
| `sha256` | 64-character digest field used for evidence or manifest integrity. |
| Audit history | A collection of actor-attributed events, revisions, submissions or decisions. It should not be replaced by an untraceable edit. |

## 3. Sanctum Scan resource and scan tables

### 3.1 `sanctum_scan_resources`

**Model:** `SanctumScanResource`  
**Purpose:** Merchant-owned description of an economic resource.

| Field | Meaning |
|---|---|
| `id` | Internal resource identifier. |
| `merchant_id` | Owner; references `merchants.id`. |
| `resource_type` | Resource classification used by the scan/exchange domain. |
| `display_name` | Public-facing resource name. |
| `description` | Optional description. |
| `category` | Resource category label. |
| `reference_code` | Optional merchant reference code. |
| `variety` | Optional variety/variant descriptor. |
| `origin_label` | Optional merchant-provided origin label. |
| `occurred_on` | Optional date associated with the resource record. |
| `quantity`, `unit` | Optional descriptive quantity and unit; not a stock ledger. |
| `scan_expires_in_days` | Optional scan-reference expiry setting. |
| `status` | Resource lifecycle status; defaults to `published`. |
| `archived_at` | Optional archival timestamp. |
| `created_at`, `updated_at` | Record timestamps. |

**Constraints / notes:** Foreign key to merchant; owner/type/status and public type/status indexes; unique merchant/type/reference-code combination. A nullable reference code may behave differently under database unique-index semantics. The resource does not prove title, quality, physical existence or stock availability.

### 3.2 `sanctum_scan_references`

**Model:** `SanctumScanReference`  
**Purpose:** Opaque reference metadata used by public scan resolution.

| Field | Meaning |
|---|---|
| `id` | Internal reference row ID. |
| `reference_hash` | Unique 64-character hash of the opaque reference. |
| `schema_version` | Version of the reference payload/record contract; defaults to `1.0`. |
| `resource_type`, `resource_id` | Type plus internal resource ID for resolution. This is a polymorphic-style pointer, not a conventional foreign key to each target table. |
| `display_name`, `display_description` | Display metadata associated with the reference. |
| `status` | Reference lifecycle status; defaults to `active`. |
| `expires_at`, `revoked_at` | Optional expiry and revocation timestamps. |
| `created_by_guard`, `created_by_id` | Optional creator identity pair. |
| `revoked_by_guard`, `revoked_by_id` | Optional revoker identity pair. |
| `created_at`, `updated_at` | Record timestamps. |

**Constraints / notes:** Unique hash; indexes support resource resolution and status/expiry filtering. Do not expose the stored hash as a raw public identifier or treat the reference as authorization to access private participant data.

### 3.3 `sanctum_scan_provenance_events`

**Model:** `SanctumScanProvenanceEvent`  
**Purpose:** Timeline statements associated with a resource.

| Field | Meaning |
|---|---|
| `id` | Internal event ID. |
| `resource_id` | Resource associated with the statement. |
| `event_type` | Event classification. |
| `statement` | Recorded statement or description. |
| `location_label` | Optional human-readable location label. |
| `occurred_at` | Optional declared occurrence time. |
| `verification_status` | Provenance status; defaults to `merchant_declared`. |
| `recorded_by_guard`, `recorded_by_id` | Actor identity pair. |
| `created_at` | System record time; model uses explicit timestamp handling. |

**Constraints / notes:** Indexed by resource and creation time. The default `merchant_declared` value must be retained in user-facing language unless a separate documented review supports a more specific claim.

## 4. Exchange tables

### 4.1 `sanctum_scan_exchanges`

**Model:** `SanctumScanExchange`  
**Purpose:** Bilateral merchant-to-buyer offer/exchange record.

| Field | Meaning |
|---|---|
| `id` | Internal exchange ID. |
| `merchant_id` | Merchant issuing the offer. |
| `buyer_user_id` | Named user receiving the offer. |
| `resource_id` | Resource associated with the exchange. |
| `resource_type`, `resource_name_snapshot`, `resource_reference_snapshot` | Resource classification and offer-time descriptive snapshot. |
| `quantity`, `unit` | Agreed exchange quantity and unit. |
| `amount`, `currency` | Agreed amount and three-character currency code. |
| `terms` | Optional agreement terms. |
| `status` | Exchange lifecycle state; initially `offered`. |
| `settlement_status` | Internal settlement-review workflow state; initially `awaiting_payment`. |
| `settlement_status_updated_at` | Time the internal settlement state was last updated. |
| `expires_at`, `accepted_at`, `declined_at`, `dispatched_at`, `received_at`, `cancelled_at` | Lifecycle timestamps. |
| `created_at`, `updated_at` | Record timestamps. |

**Constraints / notes:** Foreign keys to merchant, buyer user and resource. Indexes support merchant, buyer, resource and expiry/status queries. The settlement fields do not represent a ledger posting or provider transfer. Agreement snapshots are not invoices or inventory reservations.

### 4.2 `sanctum_scan_exchange_events`

**Model:** `SanctumScanExchangeEvent`  
**Purpose:** Append-only exchange event history.

| Field | Meaning |
|---|---|
| `id` | Internal event ID. |
| `exchange_id` | Parent exchange. |
| `event_type` | Event classification. |
| `description` | Human-readable event description. |
| `event_data` | Optional structured event payload. |
| `verification_status` | Event status; defaults to `unverified`. |
| `recorded_by_guard`, `recorded_by_id` | Actor identity pair. |
| `occurred_at` | Optional event occurrence time. |
| `created_at` | System record time. |

**Constraints / notes:** Timeline index by exchange and creation time. The Eloquent model rejects update and delete attempts. Interpret event text and status according to the actor and event type.

### 4.3 `sanctum_scan_exchange_payment_evidence`

**Model:** `SanctumScanExchangePaymentEvidence`  
**Purpose:** Versioned participant-submitted payment reference associated with an exchange.

| Field | Meaning |
|---|---|
| `id` | Internal evidence row ID. |
| `version` | Version number for the exchange's evidence history; defaults to 1. |
| `supersedes_id` | Optional prior evidence row superseded by this version. |
| `exchange_id` | Parent exchange. |
| `rail` | Participant-supplied payment rail label. |
| `reference` | Participant-supplied external payment reference. |
| `amount`, `currency` | Submitted amount and currency. |
| `verification_status` | Evidence-level status; defaults to `unverified`. |
| `submitted_by_guard`, `submitted_by_id` | Submitter identity pair. |
| `submitted_at` | Submission time. |
| `created_at`, `updated_at` | Record timestamps. |

**Constraints / notes:** Unique exchange/version pair; self-referential supersession link; model rejects update and delete. The rail/reference fields are claims submitted by a participant, not a direct provider-event record. Administrative settlement decisions are represented through the separate internal workflow and event history.

## 5. Dispute and evidence tables

### 5.1 `sanctum_scan_exchange_disputes`

**Model:** `SanctumScanExchangeDispute`  
**Purpose:** One dispute record for an exchange in the current schema.

Important fields: `exchange_id` (unique parent), `category`, `status`, `opened_by_guard` / `opened_by_id`, `opened_at`, optional resolution proposer identity and summary/time, optional resolver identity/time, `withdrawn_at`, and record timestamps.

**Constraints / notes:** Unique exchange ID and status/time index. Model prevents deletion. The dispute lifecycle is separate from the exchange lifecycle; do not collapse the two status fields.

### 5.2 `sanctum_scan_exchange_dispute_messages`

**Model:** `SanctumScanExchangeDisputeMessage`  
**Purpose:** Immutable participant or platform message within a dispute.

Important fields: `dispute_id`, `message_type`, `body`, `recorded_by_guard`, `recorded_by_id`, `created_at`. Timeline is ordered by dispute and ID. Model rejects update and delete attempts.

### 5.3 `sanctum_scan_exchange_dispute_evidence`

**Model:** `SanctumScanExchangeDisputeEvidence`  
**Purpose:** Private file/material evidence attached to a dispute.

Important fields: `dispute_id`, `evidence_type`, `original_name`, `storage_disk`, `storage_path`, `mime_type`, `size_bytes`, `sha256`, optional `caption`, `submitted_by_guard`, `submitted_by_id`, `submitted_at`, and record timestamps.

**Constraints / notes:** Unique storage path; indexes by dispute timeline, submitter and SHA-256. The model rejects update and delete attempts. Treat storage location and evidence payload as private; downloads require participant/administrator authorization. The SHA-256 field does not prove authenticity or truth.

### 5.4 `sanctum_scan_exchange_evidence_reviews`

**Model:** `SanctumScanExchangeEvidenceReview`  
**Purpose:** Platform administrator review of a dispute-evidence item.

Important fields: unique `evidence_id`, `review_status`, `review_method`, `review_summary`, `reviewed_by_admin_id`, `reviewed_at`, `created_at`.

**Constraints / notes:** One review row per evidence ID in the current table design; model rejects update/delete. This is not the same as an independent verifier attestation.

## 6. Verifier registry and governance tables

### 6.1 `sanctum_scan_verifier_institutions`

**Model:** `SanctumScanVerifierInstitution`  
**Purpose:** Registry record for an organization that may receive verification mandates.

Important fields: `name`, `organization_type`, `country_code`, optional `registration_reference`, optional `website`, `status`, `created_by_admin_id`, timestamps. Institution creator is an administrator. Status/country is indexed.

### 6.2 `sanctum_scan_verifier_memberships`

**Model:** `SanctumScanVerifierMembership`  
**Purpose:** Links a user to a verifier institution.

Important fields: `institution_id`, `user_id`, `status` (initially invited), `invited_by_admin_id`, `invited_at`, optional `accepted_at`, timestamps.

**Constraints / notes:** Unique institution/user pair and user/status index. A user membership alone does not authorize an attestation; the member must also satisfy current status, mandate and conflict rules.

### 6.3 `sanctum_scan_evidence_verification_mandates`

**Model:** `SanctumScanEvidenceVerificationMandate`  
**Purpose:** Time-bounded authorization for an institution to verify a specified dispute-evidence item within a defined scope.

Important fields: `evidence_id`, `institution_id`, `verification_scope`, `mandate_reason`, `status`, `mandated_by_admin_id`, `expires_at`, optional revoker ID/time, timestamps.

**Constraints / notes:** Foreign keys to evidence, institution and administrator accounts; indexes support evidence/institution/status/expiry and institution authority queries. Expiry and revocation matter when evaluating whether an attestation was authorized.

### 6.4 `sanctum_scan_independent_attestations`

**Model:** `SanctumScanIndependentAttestation`  
**Purpose:** Attributed verifier finding for an evidence item under a mandate.

Important fields: `mandate_id`, `evidence_id`, `institution_id`, `membership_id`, `verifier_user_id`, `evidence_sha256`, `verification_scope`, `verification_method`, `outcome`, `basis_summary`, `attested_at`, `created_at`.

**Constraints / notes:** Foreign keys to mandate, evidence, institution, membership and user; unique mandate/membership pair; evidence/time and institution/time indexes. The record is an attributed attestation within a scope, not a universal guarantee.

### 6.5 `sanctum_scan_verifier_registry_events`

**Model:** `SanctumScanVerifierRegistryEvent`  
**Purpose:** Event history for changes to typed verifier-registry subjects.

Important fields: `subject_type`, `subject_id`, `event_type`, `actor_guard`, `actor_id`, optional `event_data`, `recorded_at`.

**Constraints / notes:** Subject and actor indexes. Subject and actor references are typed pairs; they are not conventional foreign keys to every possible target.

### 6.6 `sanctum_scan_verifier_credential_reviews`

**Model:** `SanctumScanVerifierCredentialReview`  
**Purpose:** Administrator's review record for an institution or optional membership credential.

Important fields: `institution_id`, optional `membership_id`, `credential_scope`, `credential_type`, `issuer_name`, `credential_reference`, optional `jurisdiction`, optional `source_url`, `review_method`, `review_status`, `review_summary`, `reviewed_by_admin_id`, `reviewed_at`, optional `expires_at`, `created_at`.

**Constraints / notes:** Foreign keys to institution, optional membership and reviewing administrator. Records are immutable at model level.

### 6.7 `sanctum_scan_verifier_conflict_declarations`

**Model:** `SanctumScanVerifierConflictDeclaration`  
**Purpose:** Immutable declaration by a verifier member about a particular mandate.

Important fields: `membership_id`, `mandate_id`, `verifier_user_id`, `has_conflict`, `disclosure_statement`, `declared_at`, `created_at`.

### 6.8 `sanctum_scan_attestation_revisions`

**Model:** `SanctumScanAttestationRevision`  
**Purpose:** Immutable revision history for an attestation.

Important fields: `attestation_id`, `evidence_id`, optional `previous_revision_id`, `version_number`, `evidence_sha256`, `revision_action`, verification scope/method/outcome, `basis_summary`, `reason_code`, `reason_summary`, `recorded_by_guard`, `recorded_by_id`, `recorded_at`, `created_at`.

**Constraints / notes:** Unique attestation/version; unique successor link on previous revision; foreign keys preserve prior history.

### 6.9 `sanctum_scan_attestation_reassessments`

**Model:** `SanctumScanAttestationReassessment`  
**Purpose:** Immutable link from a prior attestation/revision to a new reassessment attestation.

Important fields: `prior_attestation_id`, optional `prior_revision_id`, `reassessment_attestation_id`, `evidence_id`, `institution_id`, `reassessed_by_membership_id`, `reassessed_by_user_id`, prior version/status, `evidence_sha256`, `reason_summary`, `recorded_at`, `created_at`.

**Constraints / notes:** New reassessment attestation is unique; links use restrictive foreign keys to preserve history.

### 6.10 `sanctum_scan_attestation_appeals`

**Model:** `SanctumScanAttestationAppeal`  
**Purpose:** Immutable participant appeal of an attestation.

Important fields: `attestation_id`, `evidence_id`, `exchange_id`, `appellant_guard`, `appellant_id`, `evidence_sha256`, `reason_code`, `statement`, `submitted_at`, `created_at`. The table has a uniqueness constraint for attestation plus appellant guard/ID and an exchange/time index.

### 6.11 `sanctum_scan_attestation_appeal_decisions`

**Model:** `SanctumScanAttestationAppealDecision`  
**Purpose:** Separate immutable administrator decision associated with an appeal.

Important fields: `appeal_id`, `outcome`, `decision_summary`, `reviewed_by_admin_id`, `decided_at`, `created_at`. The appeal ID is unique in the decision table. The model rejects update and delete attempts.

## 7. Identity and settlement fields

### 7.1 `sanctum_scan_user_identity_checks`

**Model:** `SanctumScanUserIdentityCheck`  
**Purpose:** Manual review record associated with a user account.

Important fields: `user_id`, `method`, optional `reference`, `review_status`, `summary`, `reviewed_by_admin_id`, `reviewed_at`, `created_at`.

The migration defines review statuses including `verified`, `rejected` and `unable_to_verify`. The existence of a "verified" value does not establish legal identity proofing, regulated KYC/AML compliance or uniqueness across account types.

### 7.2 Settlement workflow fields on `sanctum_scan_exchanges`

The internal settlement workflow is stored as `settlement_status` and `settlement_status_updated_at` on the exchange row. Transition events are recorded in exchange history. Evidence versioning is held in `sanctum_scan_exchange_payment_evidence`.

There is no separate Sanctum Scan payment-provider settlement table established by this data model. This internal workflow must not be treated as a bank, mobile-money, card-provider or wallet ledger record.

## 8. Legacy QRPay context

The following inherited tables are important to the wider application but are not part of the Sanctum Scan domain aggregate:

| Table / model | Purpose | Data notes |
|---|---|---|
| `users` / `User` | User account and buyer/verifier-member identity in the protocol module | Contains contact, status, verification, authentication and profile attributes. Treat as sensitive personal data. |
| `merchants` / `Merchant` | Merchant account and resource owner | Contains personal/business profile and authentication attributes. Treat as sensitive account data. |
| `agents` / `Agent` | Legacy agent account | Separate authentication and wallet domain; no distinct Sanctum Scan route role. |
| `admins` / Admin | Platform administrator account | Used for identity, evidence and verifier-registry reviews and internal settlement administration. |
| `user_wallets` / `UserWallet` | User balance by currency | Model casts balance to floating-point `double`; financial controls require a deeper accounting review. |
| `merchant_wallets` / `MerchantWallet` | Merchant balance by currency | Model casts balance to floating-point `double`; financial controls require a deeper accounting review. |
| `agent_wallets` / `AgentWallet` | Agent balance by currency | Model casts balance to floating-point `double`; financial controls require a deeper accounting review. |
| `transactions` / `Transaction` | Legacy transaction history and payment operation metadata | Includes account/wallet references, type, amount/status and JSON-like details; model casts monetary values to floating-point `double`. |
| `transaction_charges` / `TransactionCharge` | Charge detail associated with a transaction | Review its migration and use before interpreting as a full fee/ledger model. |
| Payment gateway configuration tables | Provider and currency configuration | Configuration presence is not proof of provider production approval or functioning integration. |

This contextual summary is not a complete dictionary of the inherited application. A separate legacy financial data inventory should enumerate every transaction subtype, wallet, provider reference, fee, webhook event and reconciliation artifact before any production accounting review.

## 9. Data classification and handling

The following is a provisional handling guide, not a completed enterprise data-classification policy.

| Data class | Examples | Default handling |
|---|---|---|
| Public display data | Resource name, category, public description and permitted scan projection fields | Publish only fields intentionally approved for public display. |
| Participant/merchant data | Account identifiers, exchange terms, quantity, amount, private event timeline | Authenticated, ownership-scoped access; disclose only to relevant participants and authorized operators. |
| Sensitive identity data | KYC documents, identity references, personal contact/profile details | Restrict by purpose and role; minimize collection; do not put in QR payloads or public manifests. |
| Private evidence | Dispute files, storage paths, captions and evidence digests | Private storage and authorized download; never expose raw storage paths publicly. |
| Financial/security data | Provider credentials, tokens, signatures, callback payloads, account secrets | Never commit to source control or emit unredacted logs; use managed secret storage and controlled rotation. |
| Audit/decision data | Exchange events, reviews, mandates, attestations, appeals and revisions | Preserve attribution and history; restrict access without silently rewriting prior decisions. |

Retention periods, lawful basis, consent wording, deletion exceptions and cross-border transfer requirements remain subject to a separate privacy and legal review.

## 10. Schema source references

Principal migrations:

- `2026_11_13_130000_create_sanctum_scan_references_table.php`
- `2026_11_13_140000_add_audit_fields_to_sanctum_scan_references_table.php`
- `2026_11_13_150000_create_sanctum_scan_resources_table.php`
- `2026_11_13_151000_create_sanctum_scan_provenance_events_table.php`
- `2026_11_13_160000_create_sanctum_scan_exchanges_table.php`
- `2026_11_13_161000_create_sanctum_scan_exchange_events_table.php`
- `2026_11_13_162000_create_sanctum_scan_exchange_payment_evidence_table.php`
- `2026_11_13_163000_create_sanctum_scan_exchange_disputes_table.php`
- `2026_11_13_164000_create_sanctum_scan_exchange_dispute_messages_table.php`
- `2026_11_13_165000_create_sanctum_scan_exchange_dispute_evidence_table.php`
- `2026_11_13_166000_create_sanctum_scan_exchange_evidence_reviews_table.php`
- `2026_11_13_167000_create_sanctum_scan_verifier_institutions_table.php`
- `2026_11_13_168000_create_sanctum_scan_verifier_memberships_table.php`
- `2026_11_13_169000_create_sanctum_scan_evidence_verification_mandates_table.php`
- `2026_11_13_170000_create_sanctum_scan_independent_attestations_table.php`
- `2026_11_13_171000_create_sanctum_scan_verifier_registry_events_table.php`
- `2026_11_13_172000_create_sanctum_scan_verifier_credential_reviews_table.php`
- `2026_11_13_173000_create_sanctum_scan_verifier_conflict_declarations_table.php`
- `2026_11_13_174000_create_sanctum_scan_attestation_appeals_table.php`
- `2026_11_13_175000_create_sanctum_scan_attestation_appeal_decisions_table.php`
- `2026_11_13_176000_create_sanctum_scan_attestation_revisions_table.php`
- `2026_11_13_177000_create_sanctum_scan_attestation_reassessments_table.php`
- `2026_11_14_100200_create_sanctum_scan_user_identity_checks_table.php`
- `2026_11_14_110000_add_settlement_status_to_sanctum_scan_exchanges_table.php`
- `2026_11_16_130000_add_versioning_to_sanctum_scan_exchange_payment_evidence_table.php`

Related models: `app/Models/SanctumScan*.php`, `app/Services/SanctumScan/`, and tests under `tests/Feature/SanctumScan/`.

## 11. Review requirements

Update this dictionary when a migration changes a field, constraint, relationship, actor identity, status value, sensitivity classification or retention assumption. For any security, identity, financial or evidence invariant, include the relevant ADR and named test in the same change.

Related: [Domain Model](DOMAIN_MODEL.md), [Glossary](GLOSSARY.md), [Product Boundaries](../product/PRODUCT_BOUNDARIES.md), [Financial Controls](../finance/FINANCIAL_CONTROLS.md).
