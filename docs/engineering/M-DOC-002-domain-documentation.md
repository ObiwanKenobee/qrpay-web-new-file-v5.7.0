# M-DOC-002 — Product and Domain Documentation

**Status:** In progress in pull request  
**Scope:** Documentation-only  
**Last reviewed:** 2026-12-27  
**Depends on:** M-DOC-001 — Documentation Foundation, Product Boundaries and Financial Controls

## Objective

Establish a shared, implementation-grounded product and domain vocabulary for the QRPay application and Sanctum Scan protocol. Make the actors, journeys, core entities, relationships and persistence responsibilities understandable to engineers, reviewers, integrators and institutional stakeholders.

## Deliverables

- [x] Product overview separating current application capabilities from protocol direction.
- [x] User roles and journeys derived from route and middleware definitions.
- [x] Domain glossary with distinctions between declarations, evidence, review, attestation and external confirmation.
- [x] Domain model covering resource, scan, exchange, dispute, verifier and identity aggregates.
- [x] Data dictionary summarizing the core Sanctum Scan migrations and key legacy QRPay records.
- [x] Documentation index updated with the new entry points.

## Source inspection

The documents were prepared by examining:

- `app/Models/SanctumScan*.php` and the associated account models;
- the Sanctum Scan migrations dated 13–16 November 2026;
- `app/Services/SanctumScan/`;
- `routes/api/api.php`, `routes/api/merchant_api.php`, `routes/admin.php`, `routes/web.php` and `routes/auth.php`;
- Sanctum Scan feature tests;
- the repository README, Feature Map, Architecture Baseline, Protocol Specification, Risk Register, Financial Controls and related ADRs.

## Invariants captured

1. A scan reference resolves a public projection; it does not authorize a private action or payment.
2. A resource and its provenance events may contain merchant declarations; declaration is not independent verification.
3. A Sanctum Scan exchange links a merchant, buyer and resource while retaining an offer-time snapshot.
4. Dispatch and receipt are participant actions, not independent delivery proof.
5. Payment-reference evidence is distinct from private dispute-file evidence and from provider-side transaction records.
6. Evidence, dispute messages, reviews, attestations, revisions, reassessments, appeals and decisions preserve attributed history as specified by the models and migrations.
7. Verifier authority is scoped through institution, membership, credential/mandate and conflict workflows.
8. Manual identity-check records do not constitute a blanket legal identity or AML determination.
9. Internal settlement state is part of the exchange workflow and does not move money or prove provider settlement.
10. Legacy QRPay account, wallet and transaction tables remain separate from the Sanctum Scan domain.

## Known limitations

- This is a maintainer reference, not a complete database schema export or OpenAPI specification.
- Legacy QRPay tables are summarized only for domain context; a separate full financial data dictionary is still required.
- The current mainline ancestry used by this documentation does not include the separate open M039–M042 integration pull request. Its proposed identifiers and mapping artifacts are not counted as merged behavior.
- These documents do not establish legal, regulatory, financial or security compliance.
- Status values not listed explicitly in these docs must be derived from the current state machine/services/API contracts rather than guessed from database column names.

## Verification

- [ ] Check all relative Markdown links against the branch tree.
- [ ] Review diagrams and terminology with maintainers.
- [ ] Reconcile with merged mainline changes before merge.
- [ ] CI results should be checked on the exact pull-request commit. The documentation change does not itself demonstrate runtime behavior or test execution.

## Follow-on work

M-DOC-003 should document financial architecture and controls in greater detail, including legacy wallet and transaction flows, provider callbacks, reconciliation, reversals and an explicit ledger gap analysis. It must not implement or imply a new funds-movement path without a separate accepted architecture decision and applicable release gates.
