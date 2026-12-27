# ADR 0024 — Stable Opaque Protocol Identifiers

**Status:** Proposed; technical review required  
**Date:** 2026-12-02  
**Scope:** Sanctum Scan protocol v0.1.0 and the Laravel reference implementation

## Context

The protocol schema package requires stable opaque string identifiers. The current Laravel implementation still uses database-generated integer primary keys internally and in existing authenticated management API paths.

Repository evidence:

- `database/migrations/2026_11_13_130000_create_sanctum_scan_references_table.php` creates an auto-incrementing row ID and binds a scan reference to an internal `resource_type` / `resource_id` pair. The QR reference itself is a separate high-entropy token whose SHA-256 hash is stored.
- `database/migrations/2026_11_13_150000_create_sanctum_scan_resources_table.php` and `2026_11_13_160000_create_sanctum_scan_exchanges_table.php` use auto-incrementing IDs and foreign keys for application persistence.
- `docs/api/sanctum-scan-resources.md` and `docs/api/sanctum-scan-exchanges.md` document numeric resource and exchange route identifiers in the existing application API.
- `docs/protocol/schemas/common.schema.json` currently defines a broad opaque string identifier. The examples use readable placeholder strings, not a final identifier-minting profile.
- [ADR 0002](../architecture/decisions/0002-scan-reference-resolution.md) deliberately prevents public scan resolution from exposing internal database IDs and distinguishes a scan token from authority to perform an action.

An internal primary key is local to one database. It can be reassigned in a different installation, reveal implementation details, and cannot safely serve as the durable identity of an object shared between independent systems. A protocol adapter therefore needs an explicit, persistent mapping. It must not simply stringify an integer or derive a public identifier from a username, phone number, email address, merchant code, or other mutable or identifying data.

The protocol also needs to distinguish an object's public identifier from a scan token. The latter is a high-entropy lookup secret in the QR URL; the former is a non-secret name for a protocol object.

## Decision

The following profile is proposed for protocol review.

### 1. Canonical identifier form

Mint protocol object identifiers as type-qualified URNs:

`urn:sanctum-scan:<object-type>:<uuid-v4>`

Examples:

- `urn:sanctum-scan:participant:550e8400-e29b-41d4-a716-446655440000`
- `urn:sanctum-scan:resource:6ba7b810-9dad-41d1-80b4-00c04fd430c8`
- `urn:sanctum-scan:exchange:7c9e6679-7425-40de-944b-e07fc1f90ae7`
- `urn:sanctum-scan:evidence:8f14e45f-ea9b-42d3-90a1-2d4f6b7c8d9e`

The examples are illustrative only. Each identifier MUST be generated using a cryptographically secure UUIDv4 generator. The canonical value is lowercase, includes the hyphenated UUID, and is immutable after creation.

The object-type segment is a controlled protocol vocabulary, not a database table name. Initial types are:

| Object | Type segment |
|---|---|
| Participant | `participant` |
| Scan reference record | `scan-reference` |
| Economic resource | `resource` |
| Exchange offer | `exchange` |
| Exchange event | `exchange-event` |
| Evidence record | `evidence` |
| Dispute | `dispute` |
| Institutional attestation | `attestation` |
| Verifier institution | `verifier-institution` |

New type segments require a protocol change or an explicitly governed extension. They MUST be lowercase and MUST NOT be silently repurposed.

### 2. UUID version selection

Use UUIDv4 rather than time-ordered UUID variants for the initial public identifier profile.

Reasons:

- UUIDv4 is widely supported and does not encode a creation timestamp in the identifier.
- The protocol does not require identifiers to provide chronological ordering; object timestamps and event history already express time.
- Random UUIDs can be minted independently by different installations without requiring a central allocation service.

Implementations MUST use a cryptographically secure random source, enforce a uniqueness constraint in their own persistence, and handle an astronomically unlikely collision by generating a new value. UUIDv1, sequential integers, database sequences, timestamps, and predictable hashes MUST NOT be used as substitutes.

### 3. Identity and ownership semantics

A participant identifier names a protocol participant record. It is not proof of a natural person's identity, legal-entity status, account ownership, credential validity, or institutional authority.

- A user account and a merchant account MUST receive distinct participant identifiers unless an explicit, reviewed identity-linking process establishes that they represent the same participant.
- Similar names, email addresses, telephone numbers, usernames, or profile data MUST NOT trigger automatic identity merging.
- Linking two participant records MUST preserve the identifiers already used in historical events and evidence. The link is a new, auditable relationship, not an identifier rewrite.
- An implementation MUST disclose the assurance scope and source of any identity link. A protocol identifier alone establishes no identity assurance.

A future protocol profile MAY define verified organisation identity, delegated actors, account linking, or external identity credentials. Those capabilities are not implied by this ADR.

### 4. Persistence and mapping

Each protocol-addressable object MUST have a persistent mapping to exactly one protocol identifier.

- The identifier MUST be allocated before the object is exposed in a protocol representation.
- The mapping MUST be stored durably and protected by database uniqueness constraints.
- The mapping MUST survive display-name changes, internal primary-key changes, application redeployment, and data export/import.
- Internal integer primary keys and protocol identifiers MUST remain separate fields and separate concepts.
- Serializers MUST obtain identifiers from the persisted mapping. They MUST NOT generate a new identifier each time an object is read.
- Existing foreign keys and relationships MUST continue to use internal database keys unless a separately reviewed storage migration changes them.

For core first-party domain models, the implementation may store an immutable `protocol_id` value directly on the model's table. Participant mapping may require a dedicated identity mapping model because user and merchant authentication principals live in different tables. The implementation ADR or migration design MUST select and document the concrete storage layout, unique indexes, orphan handling, and backfill strategy before code is written.

### 5. Protocol and application API boundary

- Protocol-facing v1 representations MUST use the canonical URN identifier in each object's `id` field and in protocol object references such as `resource_id` and `participant_id`.
- Existing application management routes MAY retain numeric database IDs for backwards compatibility within their authenticated application boundary.
- A protocol endpoint MUST NOT expose internal numeric IDs as protocol object identifiers, including as a fallback when a mapping is missing.
- A missing protocol mapping MUST fail explicitly; the adapter MUST NOT silently stringify the database key or mint an ephemeral ID in the response.
- A future versioned API may accept protocol IDs for cross-system references and resolve them to internal models only after normal authentication, authorisation, tenant and participant-scoping checks.
- The URN is an identifier, not a URL to fetch, a credential, a capability, or proof of authority.

### 6. Scan-token separation

The existing scan token remains a separate secret lookup reference:

- The scan token continues to be generated from 256 bits of cryptographically secure randomness and stored only as a SHA-256 hash, as defined in ADR 0002.
- The scan-reference object's protocol ID identifies the scan-reference record; it is not the token.
- The QR URL continues to carry only the opaque scan token needed by the public resolver.
- Protocol identifiers MUST NOT be accepted as substitutes for scan tokens, and possession of an identifier MUST NOT grant access to private data or state-changing actions.
- Token rotation and revocation MUST NOT change the resource's protocol identifier.

### 7. Schema and compatibility policy

The current JSON Schema identifier definition is intentionally broader than this proposed profile. Once this ADR is accepted, a schema-package revision SHOULD constrain identifiers to the type-qualified UUIDv4 URN form and update all positive and negative fixtures.

The change MUST be versioned and tested. It MUST NOT silently reinterpret identifiers already issued by a published implementation. A migration plan must decide whether existing draft/example identifiers are replaced before external release or supported under an explicitly versioned compatibility profile.

## Review follow-up — proposed disposition, not accepted

A documentation follow-up on the integration review branch proposes the following treatment for the object-vocabulary gaps. These are review recommendations only; the ADR remains **Proposed** and none of the following authorizes identifier issuance.

- Retain the nine object-type segments listed above as the v0.1 vocabulary.
- Keep platform-admin evidence reviews outside the set of addressable v0.1 objects. The current Laravel flow writes an immutable private review row and application event `dispute_evidence_reviewed`; no canonical event mapping to protocol `evidence.reviewed` is claimed here. Do not assign a review identifier or add a tenth `review` segment without a separate ADR and schema.
- Provide draft current-state/object schemas for `dispute`, `attestation`, and `verifier-institution`. Their protocol projections must use durable protocol references and must omit local integer IDs, administrator IDs, membership IDs, mandate IDs, private evidence, and internal storage locations.
- Keep `economic_resource` as an event-subject alias for the `resource` identifier type, not as an identifier segment.
- Keep `claim` out of the vocabulary until ADR 0025 and the claim persistence design are separately reviewed.

The companion schemas remain draft contracts. They do not ratify ADR 0024, tighten the shared identifier format, change runtime API responses, or authorize any registry backfill. A schema-package version/compatibility review is still required before external release.

## Consequences and limitations

If accepted, this decision provides a portable, non-secret, non-PII identifier shape that can be minted independently and mapped to current Laravel records without replacing their primary keys.

It does not:

- create a global identity registry or establish that two accounts belong to the same person or organisation;
- prove ownership, identity, authority, authenticity, evidence truth, or payment settlement;
- make the current numeric-ID API wire-compatible with the protocol;
- define authentication, authorisation, tenant isolation, key management, signatures, or trusted timestamps;
- define globally dereferenceable HTTP URLs or require a central identifier service;
- authorise a code migration before the backfill, uniqueness, rollback, and compatibility tests are designed.

Before accepting this ADR, reviewers should confirm the UUIDv4/URN profile, controlled type vocabulary, participant-account linking semantics, and persistence strategy.

An implementation milestone following acceptance must include tests for format and type correctness, uniqueness, persistence across updates and exports, no internal-ID leakage, missing mappings, participant isolation, and scan-token separation. The existing verification gates in ADR 0016 MUST block a regression in those invariants.
