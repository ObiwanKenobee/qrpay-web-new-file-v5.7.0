# Resource evaluation framework

**Document ID:** AS-RES-002  
**Status:** Proposed evaluation procedure  
**Version:** 0.1.0  
**Maintainer:** Atlas Sanctum  
**Last reviewed:** 2026-12-27

## 1. Purpose

This framework makes external reuse deliberate. It prevents a promising repository, API or dataset from becoming a production dependency before its fit, legal terms, security posture, operating costs and exit path are understood.

The process applies to source code, SDKs, hosted APIs, standards, datasets, containers, models, forms and operational platforms.

## 2. Classify what is being reused

| Reuse mode | Example | Required review |
|---|---|---|
| Study an idea or architecture | Read Mojaloop's scheme and settlement design | Do not copy protected implementation material; cite the source and independently design the local implementation. |
| Implement an open standard | Map exchange events to EPCIS concepts | Confirm the standard's terms, required semantics, conformance requirements and any certification claims. |
| Call a hosted API | Use an external product or payment lookup API | API terms, data processing, rate limits, service availability, exportability, provider contract and data residency. |
| Add a library or SDK | Use a QR or payment integration package | Exact version, licence, transitive dependencies, maintenance, security advisories, compatibility and lockfile controls. |
| Integrate a separately operated service | Connect ODK Central, Blnk or Keycloak over an API | Service ownership, authentication, authorization, network boundary, monitoring, backups, incident response and data contract. |
| Fork or redistribute source | Modify a project and ship it as part of Sanctum Scan | Copyright provenance, exact licence, notices, source-offer obligations where applicable, modifications, dependency licences and legal review. |
| Reuse a dataset or media asset | OpenStreetMap or Open Food Facts data | Database/content/image licence, attribution, share-alike conditions, API terms, update frequency, data quality and provenance. |

A free account, public Git repository or downloadable dataset is not automatically permission for every commercial, hosted, derivative or redistribution use.

## 3. Weighted assessment

Use this score to compare candidates for a defined use case. A score is not an approval and cannot override a failed hard gate.

| Dimension | Weight | Review questions |
|---|---:|---|
| Functional fit | 20 | Does the resource solve a real, evidenced requirement that is not already adequately handled? |
| Integration compatibility | 15 | Can it interoperate through stable, documented APIs, events or formats without invasive coupling? |
| Operational maturity | 15 | Are releases, migration paths, documentation, maintainers, support and deployment requirements credible? |
| Security and privacy | 15 | Are authentication, authorization, secrets, audit, data minimization, vulnerability response and threat boundaries adequate? |
| Licence and provenance | 15 | Are ownership, licence, notices, dependencies, data terms and redistribution conditions understood? |
| Local and field suitability | 10 | Does it support Kenyan provider realities, connectivity, offline operations, languages, device constraints and local maintainers where relevant? |
| Governance and exit | 10 | Can the institution govern the component, export data, replace it, recover service and avoid undue vendor or maintainer dependence? |
| **Total** | **100** | |

### Interpretation

- **80–100:** eligible for a controlled pilot proposal, only after every hard gate passes.
- **65–79:** eligible for a sandbox or a narrower proof of concept.
- **50–64:** keep on the watch list; gather targeted evidence only.
- **Below 50:** reject for the stated use case or reconsider the problem definition.

Record the score, assessor, evidence links, date, assumptions and unresolved risks. Do not score candidates when the underlying use case has not been defined.

## 4. Hard gates

A candidate is blocked regardless of score when any of these apply:

1. The exact licence or data terms cannot be established for the version and material proposed for reuse.
2. The right to modify, deploy, distribute or offer the software as a service is unclear for the intended use.
3. The upstream provenance or ownership of copied material is unclear.
4. A critical vulnerability or unsupported release has no accepted mitigation.
5. The integration would expose participant information, financial secrets or private evidence without an approved lawful purpose and security model.
6. The service cannot meet required recovery, audit, export or operational support needs.
7. The component would create an unapproved payment, identity, credit, eligibility, surveillance or other regulated decision boundary.
8. The pilot has no accountable owner, participant-agency plan, complaint route or stop condition.
9. The resource duplicates a current capability without a documented reason to replace it.
10. The proposal cannot be tested or rolled back safely.

Legal and regulatory questions must be referred to qualified advisers. This framework is an engineering control, not legal advice.

## 5. Licence and provenance review

For every code adoption:

- pin the exact upstream repository, commit/tag and package version;
- inspect the root licence and any nested or component-specific licence files;
- inspect package manifests and generated/vendor directories;
- produce a Software Bill of Materials (SBOM) for the proposed release;
- identify transitive dependencies, plugins, binaries, fonts, media and data assets;
- preserve copyright, licence and NOTICE files as required;
- record local modifications and their distribution;
- review copyleft and network-use obligations, including AGPL implications, with qualified counsel;
- check trademarks and branding separately from software copyright; and
- add the accepted source and obligations to the repository's source-provenance register.

For datasets, distinguish the database, individual records, images, documentation and API service. A dataset licence does not automatically license every image or hosted endpoint. Record attribution text, share-alike duties, update policy, filtering and derivative-database decisions.

The existing repository has an unresolved Apache-2.0 root LICENSE versus MIT composer.json declaration, as described in [Source Provenance](../security/source-provenance.md). Do not infer that this issue grants permission to relicense inherited QRPay material or third-party assets.

## 6. Technical due diligence

A bounded technical review should cover:

### Compatibility

- Supported language and runtime versions.
- API protocol, schema, authentication and error semantics.
- Database assumptions, transaction model and migration strategy.
- Event ordering, retries, timeouts, idempotency and duplicate delivery.
- Currency/decimal precision, units and time-zone behavior where relevant.
- Accessibility, localization and mobile/offline requirements.
- Integration impact on current Laravel routes, models and public protocol contracts.

### Security and privacy

- Threat model and trust boundaries.
- Authentication, role authorization and service-to-service credentials.
- Secret storage, key rotation and webhook signature validation.
- Audit logs, data minimization, consent, retention and deletion.
- Encryption in transit and at rest, backup protection and recovery tests.
- Vulnerability disclosure, dependency scanning and release cadence.
- Handling of personal data, location data, financial data and sensitive field evidence.

### Operations

- Supported deployment topologies and resource requirements.
- Required databases, message brokers, caches, object stores and external services.
- Backup, restore, disaster recovery and upgrade procedures.
- Metrics, logs, tracing, alerting and support ownership.
- Hosting cost and total cost of ownership.
- Data export and replacement plan.
- Named team or partner capable of running the software.

### Evidence

Every spike should produce a small reproducible evidence pack:

- use case and non-goals;
- source repository, exact version and licence snapshot;
- architecture and sequence diagram;
- sample requests, events and data fixtures;
- positive and negative tests;
- failure/retry/recovery test results;
- security and privacy review notes;
- operating-cost estimate;
- scorecard and unresolved decisions; and
- recommendation: adopt, sandbox, watch, reject or return for more evidence.

## 7. Sanctum Scan integration principles

1. **Keep Laravel as the current application boundary.** Existing account, merchant, public resolver, exchange, evidence and protocol workflows remain the source of truth unless an ADR changes that decision.
2. **Prefer adapters over rewrites.** External services should be connected through bounded adapters, versioned contracts and explicit ownership of each record.
3. **Do not equate status fields across systems.** A provider callback, participant declaration, verifier attestation and local administrative decision are distinct evidence classes.
4. **Do not share credentials across boundaries.** Use scoped service identities, short-lived credentials, rotation and least privilege.
5. **Keep financial authority external unless explicitly authorized.** A QR scan or protocol event cannot debit, credit or settle funds.
6. **Avoid premature microservices.** A separate service is justified by a concrete runtime, scaling, security, governance or interoperability boundary, not by the existence of an upstream project.
7. **Preserve exit options.** Use documented formats, portable data exports, stable identifiers and replaceable adapters.
8. **Build for imperfect connectivity.** Field capture should support offline operation where necessary, while synchronization conflicts remain visible and auditable.
9. **Treat AI as decision support.** AI-generated classifications, summaries or risk indicators must disclose their source and uncertainty and must not silently become binding identity, payment, credit or benefit decisions.
10. **Make community participation real.** Communities should understand what is collected, why it is collected, who sees it, how long it is retained and how to challenge or correct it.

## 8. Review cadence

Review a candidate when:

- the upstream project changes licence, ownership, release channel or supported deployment;
- a critical vulnerability or security advisory is published;
- a new dependency, plugin or data source is introduced;
- a pilot expands to a new geography, actor group or data purpose;
- the integration crosses a financial, identity, public-benefit or regulated boundary; or
- an outage, incident, dispute or failed recovery reveals an assumption was wrong.

Re-run the scorecard at least before pilot approval and before general availability.