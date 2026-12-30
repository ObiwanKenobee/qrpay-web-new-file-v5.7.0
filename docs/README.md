# Documentation

**Purpose:** Navigation and source-of-truth index for the QRPay application and Sanctum Scan protocol.
**Maintainer:** Atlas Sanctum
**Status:** Maintainer reference; update alongside implementation changes
**Last reviewed:** 2026-12-27

This directory documents two related but distinct things: an inherited Laravel QRPay commerce application and the Sanctum Scan open-protocol initiative being developed alongside it. Read [Product Boundaries](product/PRODUCT_BOUNDARIES.md) before treating a capability in one area as a capability of the other.

## Start here

| Audience | Read first | Then consult |
|---|---|---|
| New reader or institutional partner | [Product Boundaries](product/PRODUCT_BOUNDARIES.md) | [Repository README](../README.md), [Whitepaper](whitepapers/Sanctum_Scan_Whitepaper_v0.1.md) |
| Developer | [Repository README](../README.md) | [Architecture baseline](../ARCHITECTURE.md), [Feature Map](../FEATURE_MAP.md), [Engineering Standards](../ENGINEERING_STANDARDS.md), [Local Development](LOCAL_DEVELOPMENT_XAMPP.md) |
| Payment or finance reviewer | [Financial Controls](finance/FINANCIAL_CONTROLS.md) | [Wallet and Transaction Architecture](finance/LEGACY_WALLET_AND_TRANSACTION_ARCHITECTURE.md), [Payment Lifecycle](finance/PAYMENT_LIFECYCLE.md), [Reconciliation and Reversals](finance/RECONCILIATION_AND_REVERSALS.md), [Ledger Gap Analysis](finance/LEDGER_GAP_ANALYSIS.md), [Risk Register](engineering/RISK_REGISTER.md) |
| Protocol implementer | [Protocol Specification](protocol/SPECIFICATION.md) | [JSON Schema Package](protocol/schemas/README.md), [API guides](api/), [Protocol Roadmap](protocol/ROADMAP-v0.2.0.md) |
| Security reviewer | [Security Policy](../SECURITY.md) | [Source Provenance](security/source-provenance.md), [Risk Register](engineering/RISK_REGISTER.md), [Testing Strategy](../TESTING_STRATEGY.md) |
| Operator | [AWS Deployment](operations/aws-ec2-deployment.md) | [XAMPP Local Development](LOCAL_DEVELOPMENT_XAMPP.md), [Security Policy](../SECURITY.md) |
| Contributor | [Contributing Guide](../CONTRIBUTING.md) | [Code of Conduct](../CODE_OF_CONDUCT.md), [Engineering Standards](../ENGINEERING_STANDARDS.md), [Testing Strategy](../TESTING_STRATEGY.md) |

## Product and domain

The M-DOC-002 product/domain set is a maintainer reference derived from current models, migrations and routes. The M-DOC-003 financial set is a maintainer reference derived from current wallet/transaction models, migrations, controllers and provider adapters. Neither is a complete OpenAPI specification, regulatory interpretation, accounting policy or production-readiness certification.

- [Product Overview](product/PRODUCT_OVERVIEW.md) — project thesis, audiences, current scope, principles and explicit non-goals.
- [Product Boundaries](product/PRODUCT_BOUNDARIES.md) — distinguishes the legacy QRPay application, the Sanctum Scan protocol module, and future integration responsibilities.
- [User Roles and Journeys](product/USER_ROLES_AND_JOURNEYS.md) — actor definitions, route-backed workflows and authorization context.
- [Domain Glossary](domain/GLOSSARY.md) — shared terms and evidence language.
- [Domain Model](domain/DOMAIN_MODEL.md) — aggregates, relationships, state ownership and absent integration links.
- [Data Dictionary](domain/DATA_DICTIONARY.md) — principal Sanctum Scan tables, important fields, constraints and data handling notes.
- [Financial Controls](finance/FINANCIAL_CONTROLS.md) — current money-movement boundary, financial integrity requirements, known legacy risks and release gates.
- [Wallet and Transaction Architecture](finance/LEGACY_WALLET_AND_TRANSACTION_ARCHITECTURE.md) — legacy wallet tables, transaction rows, operational flows and accounting limitations.
- [Payment Lifecycle](finance/PAYMENT_LIFECYCLE.md) — existing add-money, money-out, QR checkout, transfer, callback and refund patterns.
- [Reconciliation and Reversals](finance/RECONCILIATION_AND_REVERSALS.md) — current gaps and target provider/bank reconciliation and exception procedures.
- [Ledger Gap Analysis](finance/LEDGER_GAP_ANALYSIS.md) — target double-entry model, invariants and migration approach.
- [Repository README](../README.md) — project overview, protocol references and development entry point.
- [Feature Map](../FEATURE_MAP.md) — capability inventory, actor journeys, state machines, feature-to-test links and explicit non-goals.
- [Architecture Baseline](../ARCHITECTURE.md) — repository structure, runtime stack, route boundaries, domain services and principal flows.

## Financial architecture

The financial documents describe the legacy QRPay implementation and a proposed future accounting/reconciliation architecture. The target ledger and reconciliation entities are design recommendations only; they are not implemented by this repository.


## API and integrations

- [API and integration index](api/README.md) — choose the correct application, protocol, admin, callback or developer API boundary.
- [QRPay API catalogue](api/QRPay_API_CATALOGUE.md) — route families and base paths.
- [Authentication and authorization](api/AUTHENTICATION_AND_AUTHORIZATION.md) — Passport guards, session access and role gates.
- [Payment provider callbacks](api/PAYMENT_PROVIDER_CALLBACKS.md) — provider return routes, webhook risks and processing requirements.
- [Errors, versioning and idempotency](api/ERRORS_VERSIONING_IDEMPOTENCY.md) — response conventions and retry/compatibility gaps.
- [QRPay merchant developer API](api/QRPay_MERCHANT_DEVELOPER_API.md) — client credentials, temporary access tokens and hosted checkout.
- [API contract testing](api/CONTRACT_TESTING.md) — route contract tests, deterministic route manifest and CI workflow artifact.
- [M-DOC-004 milestone record](engineering/M-DOC-004-api-and-integrations.md) — reviewed sources and verification notes.
- [M-DOC-005 milestone record](engineering/M-DOC-005-api-contract-testing.md) — contract tests and developer tooling.

The M-DOC-004 catalogue is a route-level maintainer reference, not a complete OpenAPI contract. Exact endpoint schemas must be established through controller validation, response tests and maintained contract artefacts.

## Open-source research and adoption

- [Open-source ecosystem research](research/README.md) — candidate software, standards and datasets relevant to economic exchange, identity, finance, supply chains, field evidence and geospatial intelligence.
- [Ecosystem register](research/OPEN_SOURCE_ECOSYSTEM_REGISTER.md) — curated resources, use cases, licence signals and preliminary fit.
- [Resource evaluation framework](research/RESOURCE_EVALUATION_FRAMEWORK.md) — technical, security, operational, governance and licence hard gates.
- [Adoption decision log](research/ADOPTION_DECISION_LOG.md) — provisional evaluation status and evidence required before adoption.
- [M-DOC-005 milestone record](engineering/M-DOC-005-open-source-ecosystem-research.md) — scope and validation boundaries.

These materials are research, not an approved software bill of materials or production integration plan. Verify exact upstream versions, licences, terms and security posture before adopting any component.

## Protocol and interoperability

- [Protocol Specification](protocol/SPECIFICATION.md) — protocol actors, objects, lifecycle semantics, trust boundaries and conformance expectations. It is a draft, not a production certification.
- [JSON Schema Package](protocol/schemas/README.md) — machine-readable schema package and examples.
- [Protocol Identifier and Mapping work](protocol/) — protocol identifier and event-mapping artefacts, where present on the checked-out branch.
- [Protocol v0.2.0 Roadmap](protocol/ROADMAP-v0.2.0.md) — proposed scope and decision dependencies for the next protocol version.
- [API guides](api/) — endpoint-specific Sanctum Scan request, response, authorization and lifecycle contracts.
- [Whitepaper](whitepapers/Sanctum_Scan_Whitepaper_v0.1.md) — product thesis, research direction and reference architecture.

## Engineering and decisions

- [Engineering Standards](../ENGINEERING_STANDARDS.md) — coding, review and implementation expectations.
- [Testing Strategy](../TESTING_STRATEGY.md) — test layers, gate expectations and verification discipline.
- [Engineering Roadmap Status](engineering/ROADMAP-STATUS.md) — phase and milestone status mapped to repository evidence.
- [Engineering Risk Register](engineering/RISK_REGISTER.md) — prioritized risks and mitigation notes. Some entries are historical snapshots; check their dates and current code before relying on an open/resolved label.
- [Architecture Decision Record index](decisions/README.md) — canonical index across the newer and historical ADR directories.
- [Historical architecture decisions](architecture/decisions/) — early protocol and architecture decisions retained at their original paths.
- [Milestone records](engineering/) — bounded implementation plans, review findings and verification notes.

## Security, operations and governance

- [Security Policy](../SECURITY.md) — supported-version policy and vulnerability disclosure.
- [Source Provenance](security/source-provenance.md) — repository licensing signals, inherited-source questions and redistribution review.
- [AWS EC2 Deployment](operations/aws-ec2-deployment.md) — documented single-instance deployment runbook.
- [XAMPP Local Development](LOCAL_DEVELOPMENT_XAMPP.md) — local MySQL development workflow.
- [Accessibility](../ACCESSIBILITY.md) — accessibility expectations.
- [Contributing](../CONTRIBUTING.md) and [Code of Conduct](../CODE_OF_CONDUCT.md) — collaboration expectations.

Future operations runbooks, privacy/data-governance references, user manuals, integration catalogues, pilot playbooks and protocol-governance materials should be added under their relevant folders only after they have a named owner and repository-backed scope. Do not create placeholder documents that imply a capability or policy has been approved.

## Source-of-truth rules

Use the following precedence when documents disagree:

1. **Merged code, database migrations and executable tests** establish what the current implementation does. A code path alone does not establish that the behavior is production-safe.
2. **Accepted Architecture Decision Records (ADRs)** establish the intended architectural decisions and constraints. An ADR marked Proposed or Accepted is not evidence of implementation.
3. **Feature Map and Roadmap Status** describe implementation and verification state. Their claims must link to code and named tests.
4. **API guides and protocol schemas** define published contracts. A draft schema is not automatically the live API response contract.
5. **README, whitepapers and roadmap prose** communicate product direction and research hypotheses; they must not override verified implementation boundaries.

The repository's status vocabulary is defined by ADR 0017 and the Feature Map:

- **Planned:** agreed scope, not started.
- **In progress:** active development or documentation work; not merged or complete.
- **Implemented:** a merged code path exists; this does not by itself establish verification.
- **Verified:** named automated checks have passed in CI and required manual evidence is recorded.
- **Retired:** intentionally removed, with a superseding record linked.

A document may also be marked Draft, Proposed, Accepted or Superseded. These are document/decision statuses and must not be confused with implementation status.

## Documentation change requirements

Every substantive document should state its purpose, intended audience, status, last-reviewed date, scope and known limitations. Claims about current behavior should link to the relevant route, controller, service, model, migration, ADR or test. Proposed behavior must be labeled as proposed. Security, identity, payment and persistence invariants should name the tests and verification gates that protect them.

When code changes a published contract, update the corresponding API guide, protocol schema, Feature Map and ADR or milestone record in the same pull request. Prefer amending an existing authoritative document over creating a second document that describes the same behavior.

## Snapshot and limitations

This index was prepared against the repository's main branch at the time of review. A separate integration pull request for protocol milestones M039–M042 was open on 2026-12-27 and is not treated as merged implementation here. Re-check the default branch, open pull requests, workflow runs and linked test evidence before release or institutional reliance.

This documentation is an engineering reference, not legal, financial, regulatory or security certification.
