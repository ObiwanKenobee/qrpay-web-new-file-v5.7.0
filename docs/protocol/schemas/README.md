# Sanctum Scan JSON Schema Package

**Package version:** 0.1.0  
**JSON Schema dialect:** Draft 2020-12  
**Status:** Draft for protocol review  
**Canonical location:** `docs/protocol/schemas/`

This package turns the protocol's initial logical objects into machine-readable validation contracts. It is a first interoperability milestone, not a claim that the current Laravel API already serialises every object exactly as shown.

## Files

| File | Contract |
|---|---|
| `common.schema.json` | Shared identifier, participant, quantity, amount, timestamp, digest and extension definitions |
| `scan-reference.schema.json` | Publicly distributable QR resolver metadata |
| `economic-resource.schema.json` | Product and agricultural-batch resource projection |
| `exchange-offer.schema.json` | Bilateral exchange and agreement snapshot |
| `exchange-event.schema.json` | Attributed event in a resource, exchange, evidence or dispute history |
| `evidence-record.schema.json` | Immutable participant-submitted evidence metadata |
| `dispute.schema.json` | Current-state projection of a bilateral exchange dispute |
| `attestation.schema.json` | Immutable, evidence-version-bound institutional attestation |
| `verifier-institution.schema.json` | Curated verifier institution registry profile |
| `provenance-manifest.schema.json` | Current participant provenance export envelope |

Examples are in `examples/`. The examples are fixtures for shape validation; the provenance manifest example also has a digest computed over its `data` object using compact UTF-8 JSON with the key order shown.

## Version boundaries

There are two distinct version values:

- The schema package and the core object `protocol_version` are `0.1.0`.
- The existing provenance export envelope's `manifest.schema_version` is `1.0.0`.

Do not substitute one version for the other. The provenance manifest schema deliberately describes the currently implemented export envelope and its top-level object/array structure. Detailed nested provenance projections continue to be governed by the export API guide and offline verifier until their complete stable contract is published.

## Exchange-offer lifecycle conformance

The exchange-offer schema now checks state-specific timestamp presence and absence:

| Current status | Required timestamps | Forbidden non-null timestamps |
|---|---|---|
| `offered` | None beyond `issued_at` | `accepted_at`, `declined_at`, `dispatched_at`, `received_at`, `cancelled_at` |
| `accepted` | `accepted_at` | `declined_at`, `dispatched_at`, `received_at`, `cancelled_at` |
| `declined` | `declined_at` | `accepted_at`, `dispatched_at`, `received_at`, `cancelled_at` |
| `dispatched` | `accepted_at`, `dispatched_at` | `declined_at`, `received_at`, `cancelled_at` |
| `received` | `accepted_at`, `dispatched_at`, `received_at` | `declined_at`, `cancelled_at` |
| `cancelled` | `cancelled_at` | `accepted_at`, `declined_at`, `dispatched_at`, `received_at` |
| `expired` | Non-null expiry deadline `expires_at` | `accepted_at`, `declined_at`, `dispatched_at`, `received_at`, `cancelled_at` |

A timestamp that is not applicable to the current state may be omitted or explicitly set to `null`. A transition timestamp required by the current state must be a valid date-time and non-null. For `expired`, `expires_at` is the deadline, not the time the platform recorded the expiry determination; that determination belongs in the event history.

These checks validate a current-state projection. They do not prove that the underlying action happened, that the actor was authorised, or that an expiry timestamp is in the past. Chronological ordering, actor authority and event-history integrity require separate semantic and runtime checks. An expired offer is not a payment status.

## Important mapping notes

1. Protocol identifiers are opaque strings. Existing Laravel integer primary keys are implementation details and MUST be mapped to stable protocol identifiers at an interoperability boundary. Do not expose internal database identifiers as public protocol identifiers. The type-qualified UUIDv4 URN profile in [ADR 0024](../../decisions/0024-stable-protocol-identifiers.md) is proposed for review; it is not yet enforced by this draft schema package.
2. A scan reference's `reference_url` is intentionally distributable through a QR code. It is not an authentication credential and MUST NOT authorise private reads or state-changing actions by itself.
3. Amounts and quantities are decimal strings. Do not parse them into binary floating-point values for financial or quantity arithmetic.
4. A resource origin or quantity with source `publisher_declared` remains a publisher declaration. A schema-valid object is not a verified real-world claim.
5. An `exchange_offer` status describes the exchange workflow. It is separate from payment-evidence review and settlement-record state.
6. An `evidence_record` describes a participant-submitted artifact. Platform reviews and institutional attestations are separate records and trust claims. The draft `attestation.schema.json` defines the institutional attestation projection. The current Laravel platform-review flow writes an immutable private review row and an application exchange event named `dispute_evidence_reviewed`; this draft does not claim a canonical protocol mapping for that application event.
7. The provenance manifest digest covers `data` only. A valid JSON Schema instance does not establish digest validity; consumers must run the provenance verifier or independently recompute the digest.
8. No schema in this package authorises fund custody, payment execution, refunds, escrow, or provider settlement.
9. The evidence record deliberately omits `review_refs[]`: the current protocol vocabulary has no typed review object. Do not mint review identifiers or invent a tenth object type. The protocol event vocabulary includes `evidence.reviewed`, but the current Laravel event name is `dispute_evidence_reviewed` and its canonical mapping remains to be specified. A future addressable review object requires a separate protocol decision and schema.

## Validation

Use a JSON Schema Draft 2020-12 validator and load `common.schema.json` so its URN-based shared definitions can be resolved. Validators SHOULD enable format assertion for `date`, `date-time`, and `uri`; format annotation alone is not sufficient to reject malformed values.

Install the pinned AJV CLI and format plugin, then run the repository validation script:

```bash
npm install --global ajv-cli@5.0.0 ajv-formats@3.0.1
bash tools/validate-protocol-schemas.sh
```

The script compiles each of the nine schemas as Draft 2020-12, loads the shared definitions, enables the `date`, `date-time`, and `uri` format validators, validates one positive example per schema plus all four dispute and seven exchange-offer lifecycle states, and checks that invalid fixtures are rejected. The same script runs in the `Protocol JSON Schema conformance` GitHub Actions job on every push and pull request.

The provenance example validates the envelope shape and digest syntax; run the repository's offline provenance verifier for the digest and semantic consistency checks. Schema validation alone does not establish the digest's correctness.

## Current implementation coverage

The reference implementation on the repository's `main` branch supports opaque scan references, product and agricultural-batch resources, bilateral exchange lifecycle, event records, private evidence, and participant provenance export. These schemas define a protocol-facing representation. The existing HTTP routes and persistence models retain application-specific field names and numeric IDs where documented.

Not every field in these protocol schemas is currently emitted by the Laravel API. A future adapter or API-contract milestone must map and test the protocol representation against the implementation rather than silently claiming wire-level conformance. Stable identifier issuance, participant-account mapping, backfill and compatibility policy must be accepted and implemented before the adapter exposes protocol IDs.

## Change process

Changes to normative fields, enumerations, or lifecycle semantics require a reviewed pull request and an associated protocol decision where material. Breaking changes require a major schema-package version increment. Backwards-compatible optional additions may use a minor version. Clarifications that do not change validation semantics may use a patch version.

Do not recycle identifiers or silently change the meaning of an existing field.
