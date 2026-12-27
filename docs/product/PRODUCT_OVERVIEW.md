# Product Overview — QRPay and Sanctum Scan

**Document ID:** AS-PROD-002  
**Status:** Product research and implementation overview  
**Version:** 0.1.0  
**Last reviewed:** 2026-12-27  
**Maintainer:** Atlas Sanctum

## 1. Executive summary

This repository brings together an existing Laravel commerce application and the developing Sanctum Scan protocol initiative.

The inherited **QRPay application** provides established account, merchant, agent, wallet, transaction, payment gateway and administration surfaces. The **Sanctum Scan module** adds a bounded protocol-oriented workflow for identifying economic resources, recording exchange agreements and participant actions, preserving evidence, handling disputes and recording verifier attestations.

The product thesis is that economic exchange is larger than the payment event. A payment record can show that a financial operation was attempted or recorded; it does not necessarily explain which resource was exchanged, what terms were agreed, whether delivery was declared, what evidence exists or how disagreement was handled.

Sanctum Scan explores a common, interoperable record around those relationships. QR codes provide one way to reach that record. They are an entry point, not proof of the claims shown.

## 2. Product problem

Economic relationships are often represented by disconnected records:

- identity and account records;
- product, batch or service descriptions;
- offers and agreed terms;
- delivery or receipt declarations;
- payment references and provider confirmations;
- supporting documents and dispute messages;
- review and verification decisions; and
- records of what changed and who made the change.

When these records cannot be related safely, participants and institutions may struggle to establish a shared account of an exchange. The product direction is to improve continuity, attribution, evidence handling and interoperability without pretending that a digital record is the physical world.

## 3. Product composition

### 3.1 QRPay application

The inherited application includes separate user, merchant, agent and administrator surfaces. The Feature Map inventories capabilities such as registration, verification, wallets, add-money, withdrawals, transfers, payment links, QR gateway checkout, remittance, bill payment, mobile top-up, virtual cards, gift cards, reports, notifications and administrative configuration.

The Feature Map labels most inherited capabilities "Implemented (static)". This is a codebase inventory label, not a security audit, test coverage statement or production-readiness certification. See [Product Boundaries](PRODUCT_BOUNDARIES.md) and [Financial Controls](../finance/FINANCIAL_CONTROLS.md).

### 3.2 Sanctum Scan protocol module

The current reference implementation contains code and documentation for:

1. opaque scan references and public resolution;
2. merchant-owned economic resource records;
3. resource provenance declarations;
4. bilateral exchange offers and agreement snapshots;
5. dispatch and receipt declarations;
6. participant-submitted payment evidence with version history;
7. disputes, messages and private file evidence;
8. platform evidence review and manual buyer identity review;
9. verifier institutions, memberships, credentials, mandates and conflict declarations;
10. independent attestations, revisions, reassessments and appeals;
11. participant-scoped provenance export and offline manifest verification; and
12. an internal settlement workflow that records administrative decisions without moving funds.

The exact implementation and test state is maintained in [FEATURE_MAP.md](../../FEATURE_MAP.md) and [ROADMAP-STATUS.md](../engineering/ROADMAP-STATUS.md). Some roadmap and pull-request work may be ahead of the merged branch. A proposal or open pull request is not counted as merged implementation.

## 4. Intended users and stakeholders

| Audience | Need |
|---|---|
| Buyers and other participants | Understand offers, terms, exchange events, evidence and dispute progress. |
| Merchants and producers | Publish resource descriptions, issue offers and maintain attributable exchange records. |
| Platform operators | Apply authorized review, identity-check and administrative workflows. |
| Independent verifier institutions | Receive scoped mandates and let eligible members record attributed attestations. |
| Developers and integrators | Implement or connect to documented APIs and protocol objects. |
| Payment providers and financial institutions | Maintain their own authoritative payment and settlement records while interoperating through separately reviewed contracts. |
| Researchers and public-interest partners | Evaluate whether better exchange records support more transparent and inclusive economic coordination. |

See [User Roles and Journeys](USER_ROLES_AND_JOURNEYS.md).

## 5. Product principles

- **Evidence before claims:** distinguish a participant assertion from evidence, review, attestation and external confirmation.
- **Clear authority:** every state-changing action has an identifiable actor and authorization boundary.
- **Privacy by design:** expose only public resource information; protect identity material, private dispute evidence and participant-scoped exports.
- **Append-only accountability where specified:** preserve event, evidence and attestation history rather than silently replacing prior records.
- **Interoperability:** define language-independent protocol objects and machine-readable schemas independently of the Laravel implementation.
- **Incremental adoption:** extend the inherited application through bounded modules and explicit interfaces instead of treating a rewrite as a prerequisite.
- **Human responsibility:** platform and verifier decisions remain attributable to authorized people; automation must not silently assume legal or financial authority.

## 6. What the product is not

The current Sanctum Scan implementation is not:

- a bank, mobile-money rail, payment service provider or wallet custodian;
- a general-purpose double-entry accounting ledger;
- proof of title, product quality, delivery or payment merely because a QR code resolves;
- a guarantee that a merchant declaration or verifier statement is true;
- an automated KYC, AML or sanctions-compliance service;
- a legal dispute adjudication system;
- an AI-authorized funds-transfer system; or
- proof that every inherited QRPay module is secure or production-ready.

These may be research or integration topics, but each requires its own scope, authority, architecture decision, tests and operational approval.

## 7. Product lifecycle and maturity language

Use the repository status vocabulary:

| Status | Meaning |
|---|---|
| Planned | Scope is agreed but work has not started. |
| In progress | Work is active but not merged or complete. |
| Implemented | A code path exists on the target branch; this does not establish verification. |
| Verified | Named automated checks have passed in CI and required manual evidence is recorded. |
| Retired | The capability was intentionally removed and its replacement is linked. |

A protocol document can be Draft even where some related code is Implemented. A schema can exist before the live API emits that exact schema. A feature can be implemented without being suitable for production.

## 8. Current reference entry points

- [Repository README](../../README.md)
- [Product Boundaries](PRODUCT_BOUNDARIES.md)
- [Domain Glossary](../domain/GLOSSARY.md)
- [Domain Model](../domain/DOMAIN_MODEL.md)
- [Data Dictionary](../domain/DATA_DICTIONARY.md)
- [Protocol Specification](../protocol/SPECIFICATION.md)
- [Feature Map](../../FEATURE_MAP.md)
- [Engineering Roadmap Status](../engineering/ROADMAP-STATUS.md)
- [Financial Controls](../finance/FINANCIAL_CONTROLS.md)

## 9. Open product questions

The following are not settled product decisions:

1. Which specific real-world exchange workflows should be prioritized for a first controlled pilot?
2. What participant support, safeguarding and complaints processes are required for each pilot?
3. Which public claims and evidence projections are useful without exposing personal or commercially sensitive information?
4. What external payment rails, if any, should be integrated after financial and legal gates are met?
5. Which protocol governance process should approve breaking changes and conformance profiles?
6. What outcome measures can be collected lawfully, proportionately and with participant agency?

Do not turn these research questions into product promises before the required evidence and approvals exist.

## 10. Review triggers

Review this overview when product scope, actor responsibilities, implementation boundaries, protocol status or the financial authority model changes. Changes to money, identity, privacy or verifier authority should also update the relevant ADR, protocol specification, Feature Map and test evidence.
