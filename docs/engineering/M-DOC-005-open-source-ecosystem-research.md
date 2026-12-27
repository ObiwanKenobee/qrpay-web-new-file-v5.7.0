# M-DOC-005 — Open-source ecosystem research and adoption controls

**Status:** Proposed for review in pull request  
**Scope:** Documentation-only  
**Last reviewed:** 2026-12-27  
**Depends on:** M-DOC-001 product/financial boundaries, M-DOC-002 domain reference set, M-DOC-003 financial architecture and M-DOC-004 API/integration catalogue

## Objective

Create an evidence-led register of open-source projects, standards and datasets that could support Sanctum Scan without prematurely adding dependencies or weakening existing trust and financial boundaries.

The milestone treats reuse as a deliberate engineering and governance choice. It distinguishes architecture inspiration, standards implementation, API use, package adoption, separately operated services, code forks and data reuse.

## Documents added

- docs/research/README.md — entry point, status vocabulary and research boundaries.
- docs/research/OPEN_SOURCE_ECOSYSTEM_REGISTER.md — curated resource catalogue, preliminary fit, licence signals, integration options and Nakuru pilot hypothesis.
- docs/research/RESOURCE_EVALUATION_FRAMEWORK.md — weighted comparison, hard gates, technical due diligence and Sanctum integration principles.
- docs/research/ADOPTION_DECISION_LOG.md — provisional status and evidence required for the next decision.

## Source review

The register references upstream project repositories and official documentation for:

- payment rails, ledgers, payment orchestration and transaction monitoring;
- identity, verifiable credentials and public-benefit delivery;
- supply-chain events, product data and merchant ERP;
- offline field evidence and participatory mapping; and
- geospatial storage, analysis and publishing.

The research snapshot was checked on 2026-12-27. Upstream project scope, licensing, editions, releases and operational requirements can change; the exact package/repository/version must be checked again before adoption.

## Principal recommendations

1. Retain Laravel as the current application and protocol boundary. Prefer bounded adapters and external services over a rewrite or premature microservice split.
2. Evaluate Zirzir for a controlled Kenya payment-adapter spike, subject to exact package/provider and licence validation.
3. Evaluate Blnk against the existing ledger gap analysis; do not authorize journal postings or data migration in this milestone.
4. Evaluate ODK for a consent-aware offline field-evidence workflow.
5. Evaluate EPCIS event mapping for a small traceability use case before adopting a separate EPCIS service.
6. Compare Credo and walt.id against one precise credential use case; do not deploy both by default.
7. Treat PostGIS as a separate PostgreSQL architecture decision, not an extension to the current MySQL deployment.
8. Defer scheme-grade, core-banking, social-protection and community-currency platforms until the responsible institution, governance and legal context are present.

## Explicit non-goals

- No runtime code, migrations, routes, dependencies, APIs or database schema changed.
- No upstream project has been cloned, forked, copied or integrated.
- No production credentials, participant data or live funds were used.
- No financial service, payment provider, identity provider, social-protection programme or GIS platform is approved for deployment.
- The repository's unresolved root Apache-2.0 / Composer MIT metadata conflict and inherited-source provenance questions remain governed by docs/security/source-provenance.md.

## Validation

- [ ] Verify all new relative Markdown links against the final branch tree.
- [ ] Confirm every listed upstream URL resolves to the intended project.
- [ ] Re-check all exact licence declarations at the intended tag/commit before implementation.
- [ ] Review the candidate shortlist with engineering, security, data-protection, finance and relevant local operating partners.
- [ ] Confirm repository CI and documentation checks run successfully on the final pull-request head.

This milestone is a research and decision-control document set. It does not establish security, legal, financial, regulatory or production readiness.