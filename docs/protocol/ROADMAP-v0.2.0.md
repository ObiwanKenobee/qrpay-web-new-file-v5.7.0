# Sanctum Scan Protocol v0.2.0 — Development Roadmap

**Target version:** 0.2.0  
**Current status:** Development draft; not ratified  
**Baseline:** Protocol Specification 0.1.0 and JSON Schema Package 0.1.0  
**Date:** 2 December 2026  
**Stewardship:** Atlas Sanctum

## 1. Purpose

This roadmap defines the next protocol development increment while GitHub Actions is unavailable. It allows specification and implementation design to proceed without treating disabled CI as permission to bypass review, tests, security controls, or release acceptance.

Protocol v0.2.0 is intended to add backwards-compatible, optional capabilities to the v0.1 protocol surface. The current v0.1.0 specification and schema package remain the baseline until a reviewed v0.2.0 draft and conformance suite are complete.

This is a development roadmap, not a release announcement, conformance certification, or claim that the proposed capabilities already exist.

## 2. Versioning boundaries

The repository contains several distinct versioned artefacts:

| Artefact | Current recorded version | Current state |
|---|---:|---|
| Protocol specification | 0.1.0 | Draft for technical review |
| JSON Schema package | 0.1.0 | Draft for protocol review |
| Whitepaper | 0.1 | Research and architecture draft |
| Existing Laravel application | No Composer/package release version recorded | Existing application under evaluation and extension |
| Git release tags | None found at roadmap creation | No tagged release |
| GitHub Releases | None found at roadmap creation | No published release |

Do not conflate the repository name `qrpay-web-new-file-v5.7.0` with a verified application release. A future application release must have its own release record, tag, changelog, deployment evidence and rollback plan.

The protocol specification defines semantic versioning:
- **0.2.0 (minor):** backwards-compatible optional capabilities, fields, objects and conformance rules.
- **0.1.1 (patch):** corrections that do not change protocol behaviour or validation semantics.
- **1.0.0 (major):** incompatible protocol semantics or required data structures after the protocol is ready for stable adoption.

If a proposed change cannot be made backwards-compatible with the v0.1 contract, it must be deferred or explicitly considered for a major version. Do not silently reinterpret an existing field or reuse an identifier.

## 3. v0.2.0 outcomes

A v0.2.0 candidate should deliver four outcomes:

1. **Portable identity references:** protocol objects have stable, non-secret identifiers independent of local database primary keys.
2. **Field-level provenance:** important resource attributes can be represented as attributable declarations, linked to evidence and later assessments without rewriting the original source.
3. **Verifiable evolution:** corrections, supersession, conflicts and assessments are represented as explicit records and validated by schemas and fixtures.
4. **Honest interoperability:** an implementation can state precisely which v0.2 capabilities it supports and which are merely specified or not implemented.

These are target outcomes. They are not authorized runtime behaviour until their decision and implementation gates are satisfied.

## 4. Workstreams and dependencies

### V02-A — Ratify the identifier profile

**Inputs:** Proposed ADR 0024 and the existing protocol identifier schema.

Required review:
- Confirm the type-qualified UUIDv4 URN profile and canonical form.
- Confirm the controlled object-type vocabulary.
- Decide whether `claim` is a protocol object type and amend the vocabulary only through an accepted decision.
- Confirm that a protocol identifier is not a scan token, credential, authority proof or internal database key.
- Confirm participant/account separation, persistence, mapping, export/import and legacy backfill constraints.

**Exit:** ADR 0024 accepted or revised with a clear migration and compatibility decision. No protocol ID issuance or claim ID minting before acceptance.

### V02-B — Ratify claim and assessment semantics

**Inputs:** Proposed ADR 0025 and M033 claim-level provenance design.

Required review:
- Define a claim as a source-attributed assertion about a subject and predicate.
- Preserve the original assertion source, actor and record time when reviews or attestations are added.
- Model reviews, institutional attestations, provider confirmations and outcome verification as distinct assessments with explicit authority and scope.
- Preserve corrections as successor claims; do not overwrite historical assertions.
- Bind evidence and assessments to the exact claim version they concern.
- Keep quantity and unit atomic.
- Prevent platform review from being described as independent certification.
- Preserve uncertainty, disagreement, conflicts and withdrawal/supersession state.

**Exit:** ADR 0025 accepted or revised, first predicate set and persistence direction reviewed, and its dependency on stable claim identifiers resolved.

### V02-C — Define protocol schemas

Only after V02-A and V02-B decisions are accepted, propose additive Draft 2020-12 schemas for:
- claim;
- claim assessment;
- claim-to-evidence reference;
- correction/supersession relationship; and
- any required common enumerations.

Schema design requirements:
- Keep v0.1 schemas valid and unchanged unless a separately reviewed compatibility correction is required.
- Add positive fixtures for each supported claim source and assessment type.
- Add negative fixtures for invalid actor/source combinations, missing evidence bindings, malformed IDs, invalid lifecycle transitions, partial quantity/unit pairs, and unknown required capabilities.
- State explicitly that schema validity does not prove a real-world assertion.
- Keep private evidence content out of public scan projections.

**Exit:** Schema review, versioned examples, positive/negative fixtures, and successful local schema validation.

### V02-D — Define API and reference implementation mapping

After identifier and claim schemas are stable:
- Map internal Laravel integer IDs to persisted protocol identifiers at a deliberate interoperability boundary.
- Do not stringify integer IDs, derive IDs from personal data, expose internal IDs, or mint ephemeral IDs during serialization.
- Define missing-mapping and unsupported-version errors.
- Define tenant and participant authorization before resolving protocol references.
- Map each claim source and assessment class without promoting declarations to verification.
- Specify public, participant-private and institutional views separately.
- Document which fields are currently implemented, proposed, or unsupported.

**Exit:** API guide, serializer/adapter design, contract tests, privacy review and implementation acceptance plan.

### V02-E — Conformance and interoperability suite

Build a portable conformance suite that does not depend on the Laravel implementation:
- schema positive/negative fixtures;
- canonical JSON and digest rules where applicable;
- identifier format/type tests;
- claim lifecycle and correction vectors;
- evidence-binding and source-preservation vectors;
- public-disclosure and no-secret-leakage checks;
- explicit unsupported-version and unknown-required-capability cases.

A separate Laravel integration suite must then prove the reference implementation conforms to the subset it advertises.

**Exit:** reproducible local suite, test vectors, documented implementation profile, and independent technical review.

## 5. Manual verification lane while GitHub Actions is unavailable

Development can proceed while hosted Actions is disabled. Release acceptance must not.

For every code-bearing PR:
1. Record the exact tested commit SHA.
2. Run the repository's existing PHP checks with the required PHP version and dependencies.
3. Run the full PHPUnit suite, not only the changed test file.
4. Run Pint and Composer validation/dependency audit.
5. Run protocol schema positive and negative fixtures.
6. Run MySQL migration, route registry and concurrency checks in a disposable MySQL environment.
7. Record commands, runtime versions, database engine, exit codes and test/assertion counts.
8. Obtain a second-person review for security, migration and protocol changes.
9. Keep the GitHub Actions failure explicitly recorded; manual evidence does not turn a failed required check green.

The repository's current entry points are:
- `composer check` for G1, G2, G3, G7 and G8.
- `bash tools/validate-protocol-schemas.sh` for protocol schema fixtures.
- The MySQL job in `.github/workflows/sanctum-scan-php-lint.yml` as the authoritative command sequence for G4/G5.

Do not state that these commands passed unless their execution output has been captured against the exact commit. Do not claim local success from a source review or from a workflow that failed before runner allocation.

## 6. Release acceptance checklist

A v0.2.0 candidate is not ready until all of the following are true:

- [ ] ADR 0024 accepted or explicitly revised.
- [ ] ADR 0025 accepted or explicitly revised.
- [ ] Claim object and assessment semantics reviewed by protocol maintainers.
- [ ] v0.2 schemas and examples are additive and preserve v0.1 compatibility.
- [ ] Positive and negative conformance fixtures pass locally.
- [ ] Reference implementation advertises only capabilities it actually supports.
- [ ] Stable ID persistence, uniqueness, mapping and migration tests pass.
- [ ] Evidence and assessment bindings preserve source attribution and immutable history.
- [ ] Public/private disclosure and authorization tests pass.
- [ ] Full PHP, MySQL and concurrency verification evidence is recorded.
- [ ] Independent review completed.
- [ ] Changelog, release notes, tag and compatibility/migration notes prepared.

Until then, use the label **v0.2.0 development draft**. Do not publish a `v0.2.0` tag or describe the protocol as ratified.

## 7. Explicit non-goals

v0.2.0 does not authorize:
- custody, escrow, wallet debit/credit, refunds or transfer of funds;
- independent payment-rail settlement claims without provider confirmation;
- a universal identity or legal-entity registry;
- universal product quality, sustainability or origin certification;
- automatic trust scores, reputation rankings or credit decisions;
- blockchain adoption as a substitute for governance or evidence;
- broad migration of legacy data that invents missing actors, timestamps, claims or proof.

## 8. Recommended execution order

1. Review and resolve M038 operational recovery without waiting to design the protocol.
2. Review and decide ADR 0024.
3. Review and decide ADR 0025.
4. Produce the v0.2.0 schema proposal and conformance vectors.
5. Design the Laravel mapping and migration plan.
6. Implement in small PRs with manual verification evidence until hosted CI returns.
7. Publish a tagged candidate only after the release acceptance checklist is satisfied.

**Current recommendation:** proceed with v0.2.0 specification and decision work now. Keep runtime migration and public release gated by accepted ADRs and recorded verification evidence.
