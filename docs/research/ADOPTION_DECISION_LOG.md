# Open-source adoption decision log

**Document ID:** AS-RES-003  
**Status:** Initial decisions recorded; no candidate approved for production adoption  
**Maintainer:** Atlas Sanctum  
**Last reviewed:** 2026-12-27

## Decision vocabulary

- **Evaluate:** schedule a bounded feasibility review for a defined use case.
- **Sandbox:** run an isolated prototype with synthetic or otherwise authorized test data.
- **Watch:** retain as a future option; no implementation work is authorized.
- **Defer:** do not adopt now because a required institution, legal authority, operating model or architecture decision is absent.
- **Reject:** do not use for the stated use case; record the reason and any reconsideration trigger.
- **Adopt:** accepted by an explicit Architecture Decision Record and licence/security/operations review. No candidate currently has this status.

## Current decision register

| Candidate | Current status | Decision rationale | Required evidence before next step |
|---|---|---|---|
| Blnk | Evaluate | Potential ledger/reconciliation component; relevant to the target accounting gap but not yet mapped to existing QRPay records or approved accounting policy. | Journal mapping, precision and concurrency tests, reversals, provider reconciliation, backup/restore, operational owner and licence snapshot. |
| Zirzir | Evaluate | Strong African provider-integration relevance, including publicly described Kenya payment support. | Exact packages/repos, sandbox credentials, M-Pesa/Airtel provider terms, callback authenticity, idempotency, retries, refunds, support, security and licence review. |
| ODK Central / Collect | Evaluate | Established offline-first field collection may be safer than writing an improvised survey subsystem. | Form prototype, offline and sync tests, consent and purpose notice, data minimization, access control, retention and device-security plan. |
| OpenEPCIS | Evaluate | Could provide interoperable supply-chain event semantics for product/asset histories. | Map only needed EPCIS events to the existing protocol model; validate event identity, vocabulary, query and privacy boundaries. |
| PostGIS | Evaluate | Useful for real spatial queries, but the current local development guide documents MySQL. | Identify a specific spatial workload and compare PostGIS with current storage and deployment options. No database switch is implied. |
| Credo | Evaluate | Candidate for a standards-based credential proof-of-concept. | Define one credential use case, threat model, trust framework, issuer authority, revocation/status and interoperability test. |
| walt.id | Evaluate | Alternative credential tooling that should be compared against Credo rather than automatically combined with it. | Same credential use case and test criteria as Credo; compare deployment, supported standards, key custody and operations. |
| HOT Tasking Manager | Evaluate | Supports participatory mapping with task review and contributor coordination. | Identify a real mapping question, local mapper governance, validation method, licences and data publication rules. |
| Mojaloop | Watch / defer | Relevant to payment-system interoperability at institutional scheme scale. | Named regulated FSP/scheme partner, settlement governance, specification fit, operational ownership and regulatory/legal review. |
| Mifos Payment Hub EE | Watch / defer | Could help an FSP connect rails and core banking platforms. | Partner requirement, exact connector scope, supported version, deployment costs and MPL/module licence review. |
| Apache Fineract | Watch / defer | Core-banking capability exceeds Sanctum Scan's present exchange/evidence boundary. | Named licensed institution and formally approved integration boundary. |
| Tazama | Watch / defer | Transaction monitoring is relevant only where an accountable operator can lawfully provide a suitable event feed and manage outcomes. | Data authority, rule governance, explainability, false-positive handling, privacy and repository-level licence verification. |
| Komunitin | Watch / defer | Useful reference for cooperative/community currency models, but a currency is a governance and legal arrangement as well as software. | Community mandate, accounting/redemption design, consumer protection, liability and Kenyan legal review. |
| Keycloak | Watch | No current requirement established for a separate identity federation service. | Identity architecture decision showing why Laravel Passport/session boundaries are insufficient. |
| OpenG2P | Watch / defer | Relevant to formal benefit-delivery institutions rather than general community exchange. | Government/humanitarian partner, explicit programme purpose, authority, safeguarding and module-by-module licence review. |
| OpenSPP | Watch / defer | Relevant if a social-protection operator needs an Odoo-based registry/programme platform. | Partner-owned workflow, eligibility governance, privacy impact assessment and module-level licence review. |
| ERPNext | Watch | Could interoperate with merchants/cooperatives already running ERPNext; not a reason to replace the current app. | Actual partner system, API mapping, data ownership and GPL-3.0 distribution review. |
| Open Food Facts | Watch | Optional product data enrichment, not a source of local origin or quality assurance. | API terms/rate-limit review, ODbL database assessment, separate media review, coverage test for local products. |
| GeoNode | Watch | A full GIS data portal is not yet a demonstrated requirement. | Named data publisher, access model, publication policy, hosting and GPL-3.0-or-later review. |
| pgRouting | Watch | Useful only after PostGIS and network-analysis requirements are justified. | Validated road network, routing use case, reproducible query performance and licence review. |
| OpenStreetMap data | Watch / use under data terms | A practical basemap and geographic context source, subject to data quality and ODbL conditions. | Attribution, data use pattern, tile/service terms, local quality review and share-alike assessment. |

| Hyperswitch | Watch / compare | Alternative payment orchestration stack; may overlap with Zirzir and current provider adapters. | Compare connector coverage, payment flows, PCI scope, provider contracts, idempotency, reconciliation, operational burden and Apache-2.0 subcomponent terms. |
| Apache Airflow | Watch | Data-pipeline orchestration, not a real-time exchange state machine. | Define repeatable batch/data workflow, security and recovery needs before evaluation. |
| Apache Superset | Watch | Potential BI platform for approved aggregate data. | Row/column access model, dashboard embedding, database permissions, data products, subcomponent notices and deployment cost. |
| Metabase | Watch | Alternative BI platform with simple analyst workflows. | AGPL and embedding terms, sensitive-data access model, aggregate views and comparison with Superset. |
| RapidPro | Watch / partner-dependent | Interactive participant messaging can be useful for feedback and reminders. | AGPL review, messaging provider contract, opt-in/out, safeguarding, language/localization and delivery costs. |
| Jasmin | Watch | SMS gateway infrastructure where direct SMPP connectivity exists. | Named aggregator/SMPP partner, throughput tests, sender-ID rules, delivery reporting, abuse controls and operations. |
| QGIS | Watch / analyst tooling | Useful for partner and analyst workflows to inspect and edit approved spatial data. | Dataset licence/attribution, data handling, analyst training and reproducible map production. |
| GeoServer | Watch / defer | Potential publication server for approved geospatial layers. | Access-control design, deployment operations, GPL and exception review, dataset publication rules. |
| OSRM | Watch | One possible routing engine for logistics and access analysis. | Local road-network completeness, route-quality benchmark, server resource needs and OSM data obligations. |
| Valhalla | Watch / compare | Alternative routing engine with different costing/profile capabilities. | Same benchmark as OSRM; choose one only after field validation. |
| Decidim | Watch / governance-dependent | Participatory proposal and consultation processes. | Community authority model, accessibility, moderation, data retention, AGPL review and operating partner. |
| MOSIP | Watch / institutional only | Foundational national identity infrastructure for government-led contexts. | Government authority, identity policy, repository-by-repository licence inventory, privacy and interoperability mandate. |
| DHIS2 | Watch / sector-specific | Possible institutional data exchange in health or another supported sector. | Explicit health/service partner, purpose limitation, privacy impact assessment and BSD-3-Clause/data governance review. |

## Initial sequencing recommendation

1. Start with the **economic object and evidence model** already documented in the protocol, domain model and data dictionary.
2. Prototype **ODK** for one narrowly defined offline field-evidence form.
3. Prototype **OpenEPCIS mapping** for a small produce-batch traceability scenario without changing the protocol contract.
4. Run a separate **Zirzir** adapter feasibility test using the provider's own sandbox and authoritative callback rules. Do not connect it to live user wallets.
5. Compare **Blnk** with the existing ledger gap analysis before authorizing any financial posting or migration work.
6. Evaluate **PostGIS** only after defining the spatial queries and database operating model.
7. Choose either **Credo or walt.id** for the first credential proof-of-concept, based on a single agreed credential use case.
8. Bring mapping and community-currency ideas to a local governance process before deploying HOT tools or Komunitin.

## Decision controls

- This log grants no permission to copy code, use production credentials, ingest personal data or deploy external services.
- No live funds, participant records or real identity documents may be used in an unapproved spike.
- Every integration must have a named technical owner and operational owner.
- Every pilot involving people or community assets must have clear notice, purpose limitation, consent or another appropriate lawful basis, access controls, correction/complaint routes and a stop procedure.
- An accepted decision must link to its ADR, licence record, threat model, data-flow map, test evidence and rollback plan.
- A candidate is not “verified” merely because its upstream project is open source or widely used.

## Change history

| Date | Change |
|---|---|
| 2026-12-27 | Initial candidate register and provisional evaluation priorities created. No candidate adopted. |