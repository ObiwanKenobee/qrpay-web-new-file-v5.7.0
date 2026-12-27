# Open-source ecosystem register

**Document ID:** AS-RES-001  
**Status:** Preliminary research catalogue; all adoption decisions remain open  
**Version:** 0.1.0  
**Maintainer:** Atlas Sanctum  
**Last reviewed:** 2026-12-27  
**Scope:** Software, standards and datasets relevant to Sanctum Scan

## 1. Purpose

This register identifies existing open-source building blocks that could reduce reinvention in Sanctum Scan. The objective is to learn from mature public infrastructure, reuse compatible components where lawful, and connect proven systems through explicit interfaces.

A repository being public does not mean every file, dataset, hosted service or brand asset can be reused without conditions. Licence signals below are a starting point only. Confirm the exact repository, version, submodule, dependency, data and asset licences before copying, forking, distributing or offering a modified service.

## 2. Priority summary

| Priority | Meaning | Current candidates |
|---|---|---|
| **A — evaluate for a bounded prototype** | Strong alignment with a plausible near-term capability; prove fit before selection | Blnk, Zirzir, ODK, OpenEPCIS, PostGIS, Credo or walt.id, HOT Tasking Manager |
| **B — evaluate when the relevant institution or workflow exists** | Valuable but depends on operating partners, a specific pilot or a larger platform decision | Mojaloop, Mifos Payment Hub EE, Apache Fineract, Tazama, Keycloak, OpenG2P, OpenSPP, Komunitin, ERPNext, GeoNode, pgRouting, Open Food Facts |
| **C — retain as reference or watch item** | Strategic reference; not a current implementation dependency | GS1 EPCIS/CBV standards, OpenStreetMap data ecosystem |

No candidate in this register is approved for production use.

## 3. Financial rails, payment orchestration and ledger

| Resource | What it provides | Potential Sanctum Scan use | Licence signal | Preliminary position |
|---|---|---|---|---|
| [Mojaloop Central Ledger](https://github.com/mojaloop/central-ledger) | Scheme-level clearing and settlement services for interoperable transfers between financial service providers. See the [Mojaloop FAQ](https://docs.mojaloop.io/getting-started/general-faqs.html). | Long-term interoperability reference where licensed financial institutions, a payment scheme and settlement governance are involved. | Apache-2.0 project licensing; verify each repository and dependency. | **B / Defer deployment.** Scheme infrastructure is not a plug-in wallet or a small Laravel library. Study the specification and operational invariants first. |
| [Blnk](https://github.com/BlnkFinance/blnk) | Open-source double-entry ledger, balances, transaction workflows and reconciliation capabilities. | Possible accounting core behind a future financial boundary, after the current QRPay wallet model and accounting requirements are resolved. | Apache-2.0 stated by upstream. | **A / Evaluate.** Compare journal semantics, idempotency, reversals, multi-currency behavior, auditability and operational burden with the [Ledger Gap Analysis](../finance/LEDGER_GAP_ANALYSIS.md). |
| [Mifos Payment Hub EE](https://mifos.gitbook.io/docs/payment-hub-ee/business-overview) | Extensible payment gateway/integration layer for financial service providers, with connector patterns including Mojaloop and Mifos/Fineract. | Reference or integration layer if a regulated FSP partner needs to connect several rails or core-banking systems. | MPL-2.0 stated in official product documentation; verify the exact repository and component licence. | **B / Partner-dependent.** Do not duplicate its scope inside Laravel without a concrete institutional requirement. |
| [Apache Fineract](https://github.com/apache/fineract) | Open-source core-banking platform for accounts and financial services. | Possible integration with a licensed institution or specialist financial operator. | Apache-2.0. | **B / Partner-dependent.** Not a replacement for the existing QRPay application or a reason to operate a bank. |
| [Zirzir](https://zirzir.dev/) | Open-source African payment SDK/server positioning a common interface across providers including M-Pesa and Airtel Money; upstream documents webhooks, retries and idempotency. See the [overview](https://docs.zirzir.dev/v1/overview/what-is-zirzir/). | Candidate adapter layer for a bounded Kenya payment integration prototype, with Sanctum Scan remaining the exchange/evidence layer. | Upstream states MIT for SDKs and server. Confirm the licence of each specific GitHub repository, package and provider plugin at the pinned revision. | **A / Evaluate.** Validate Kenya provider coverage, live/sandbox behavior, callback signatures, refund semantics, failure recovery, support and deployment model. |
| [Tazama](https://github.com/tazama-lf) | Open-source real-time transaction monitoring framework for fraud and financial-crime risk rules. See [project documentation](https://github.com/tazama-lf/docs). | Possible future risk-event processor for a financial institution or authorized payment operator. | Open-source project; confirm the SPDX licence for each Tazama repository and release. | **B / Defer.** Requires lawful access to relevant transaction data, an accountable operator and a documented false-positive/appeal process. It is not AML compliance certification. |
| [Komunitin](https://github.com/community-exchange-network/komunitin) | Community-currency and mutual-credit software for cooperative exchange networks. | Research reference for local exchange networks, mutual credit and community-governed non-cash exchange. | AGPL-3.0. | **B / Governance gate.** Explore only with a clear community mandate, currency rules, redemption model, accounting, consumer safeguards and Kenyan legal review. Do not present mutual credit as KES or as a deposit-taking wallet. |

### Financial boundary

These projects occupy different layers and are not interchangeable:

- **Payment adapter:** connects an application to a provider or rail.
- **Payment scheme:** defines participation, routing, clearing and settlement between institutions.
- **Core banking system:** maintains institutional financial accounts and related workflows.
- **Ledger:** records balanced financial postings and supports controlled reversals and reconciliation.
- **Risk engine:** evaluates event streams against risk rules.

Sanctum Scan should not integrate all of them simply because they are open source. Select only the layer justified by the partner, authority, product requirement and operating capability.

## 4. Identity, credentials and public-benefit infrastructure

| Resource | What it provides | Potential Sanctum Scan use | Licence signal | Preliminary position |
|---|---|---|---|---|
| [Credo](https://github.com/openwallet-foundation/credo-ts) | TypeScript framework for issuing, holding and verifying verifiable credentials across standards and protocols. | Credential proof-of-concept for participant roles, cooperative membership, professional mandates or verifier credentials. | Apache-2.0. | **A / Evaluate.** Compare with walt.id; do not implement two credential stacks for the same use case. |
| [walt.id Identity](https://github.com/walt-id/waltid-identity) | Digital identity and wallet infrastructure for issuing, holding and verifying credentials, including OpenID4VC and W3C credential formats. | Possible credential issuance/verification service if Sanctum requires interoperable credentials and a wallet/issuer ecosystem. | Community edition states Apache-2.0. Verify the exact project edition and repository. | **A / Evaluate.** Compare operational footprint, standards support, key management, status/revocation and integration patterns with Credo. |
| [Keycloak](https://github.com/keycloak/keycloak) | Identity and access management, federation, single sign-on and identity brokering. | Possible organization-level authentication/federation when multiple independently operated systems need shared identity controls. | Apache-2.0. | **B / Defer.** Current Laravel authentication and Passport boundaries must be mapped first. Avoid an unplanned second identity system. |
| [OpenG2P](https://github.com/openg2p) | Modular registry, programme/beneficiary management and government-to-person benefit delivery infrastructure. | Reference or integration for a formal public-benefit programme with an authorized government or humanitarian operator. | Official documentation describes MPL-2.0 and LGPLv3 components; exact module licences differ. | **B / Partner-dependent.** Do not repurpose beneficiary registries as a general-purpose community database. |
| [OpenSPP](https://github.com/OpenSPP/openspp-modules) | Open-source social-protection information system built on Odoo, including registry and programme modules. | Reference or integration for a social-protection or livelihood programme delivered by an accountable institution. | LGPL-3.0 at project level; individual module manifests may specify licences. | **B / Partner-dependent.** Requires strict purpose limitation, safeguarding, eligibility governance and data-protection review. |

## 5. Supply chain, products, merchants and enterprise operations

| Resource | What it provides | Potential Sanctum Scan use | Licence signal | Preliminary position |
|---|---|---|---|---|
| [OpenEPCIS](https://github.com/openepcis) | Open-source tools for GS1 EPCIS 2.0 / CBV event capture and query, traceability, GS1 Digital Link and product-passport workflows. | Model interoperable provenance events for produce batches, goods and assets: what happened, when, where, why and how. | Upstream states Apache-2.0 for its open-source repositories; commercial editions are separate. | **A / Evaluate.** Map EPCIS concepts to the existing Sanctum Scan resource and event model before introducing a separate service. |
| [GS1 EPCIS and CBV](https://www.gs1.org/standards/epcis) | Supply-chain visibility standards and vocabularies, rather than a single software product. | Define portable event semantics for custody, aggregation, shipping, receiving and transformation events. | Standards and implementation materials have their own terms; review the relevant GS1 terms before redistribution. | **C / Reference.** Reuse the vocabulary where it improves interoperability; do not claim GS1 certification. |
| [Open Food Facts](https://github.com/openfoodfacts) | Collaborative product and barcode information database with APIs and product data. | Optional product lookup/enrichment when a scanned barcode matches a supported product record. | Database ODbL-1.0; individual contents and images have distinct terms/licences. | **B / API trial.** Attribute correctly, respect API terms/rate limits, and never treat a database entry as proof of local quality, origin or certification. |
| [ERPNext](https://github.com/frappe/erpnext) | ERP covering accounting, inventory, purchasing, sales and point-of-sale operations. | Integration with a merchant, aggregator, cooperative or supplier already operating ERPNext. | GPL-3.0. | **B / Integration only.** Avoid embedding or wholesale replacement of the Laravel platform. Obtain licence review before copying or distributing modified components. |

## 6. Offline field evidence and geospatial infrastructure

| Resource | What it provides | Potential Sanctum Scan use | Licence signal | Preliminary position |
|---|---|---|---|---|
| [ODK Central](https://github.com/getodk/central) | Server for managing forms, submissions, users and field data-collection deployments. | Separate field-data service for structured surveys, inspections and pilot evidence capture. | Apache-2.0 for Central; review licences for included third-party components. | **A / Evaluate.** Strong fit for a controlled field-evidence workflow; do not duplicate it with an improvised form engine. |
| [ODK Collect](https://github.com/getodk/collect) | Android application for offline-capable structured form collection in constrained environments. | Field worker/participant data capture and later synchronization with an authorized ODK Central deployment. | Verify exact release licence and bundled dependencies before redistribution. | **A / Evaluate.** Test offline use, device security, consent screens, form versioning and safe synchronization. |
| [HOT Tasking Manager](https://github.com/hotosm/tasking-manager) | Community mapping coordination: divides a geography into tasks and supports completion and quality review. | Coordinate mapping of roads, facilities, water points or other community assets with local mappers. | BSD-2-Clause for the Tasking Manager repository. | **A / Evaluate.** Useful for participatory mapping; not a replacement for the Sanctum registry or a guarantee that mapped features are ground truth. |
| [PostGIS](https://github.com/postgis/postgis) | Spatial extension for PostgreSQL, enabling geographic storage, indexing and spatial operations. | Future spatial data store for assets, catchments, service areas, proximity and geographic analysis. | GPL-2.0-or-later; confirm exact distribution and exception details. | **A / Architecture decision.** It is a PostgreSQL extension, not an add-on for the current MySQL database. Evaluate only if PostgreSQL is selected for a defined spatial workload. |
| [pgRouting](https://github.com/pgRouting/pgrouting) | Network analysis and routing functions built for PostgreSQL/PostGIS. | Model road-network accessibility, routes to markets, service reach and logistics analysis. | Primarily GPL-2.0-or-later; repository notes additional licences for some components. | **B / Depends on PostGIS.** Defer until network data quality and a real routing use case justify it. |
| [GeoNode](https://github.com/GeoNode/geonode) | Collaborative geospatial data catalogue, publishing and map portal. | Optional institutional portal for publishing approved geographic datasets and layers. | GPL-3.0-or-later. | **B / Separate portal.** Consider only if partners need a full geospatial catalogue; avoid exposing household-level or otherwise restricted location data. |
| [OpenStreetMap](https://www.openstreetmap.org/) | Open geographic database maintained by a global contributor community. | Base map and community-contributed road/place context for geographic interfaces and analysis. | Data is distributed under ODbL; attribution and share-alike obligations apply to qualifying database uses. | **C / Data source.** Preserve attribution, check tile/service terms, validate local coverage and distinguish mapped data from field-verified evidence. |

## 7. Candidate fit for a Nakuru research pilot

The following is a workflow hypothesis, not an approved deployment:

1. **Register an economic object:** a farmer, cooperative, merchant, produce batch or community asset is represented by a scoped record in Sanctum Scan.
2. **Capture a field observation:** an authorized field team uses ODK to submit a versioned inspection or delivery form, with consent, purpose and collection metadata.
3. **Resolve a public reference:** a QR code resolves to an intentionally public view. It exposes neither private evidence nor personal contact details by default.
4. **Record provenance events:** the application maps supported events to EPCIS concepts where there is value in interoperable supply-chain history.
5. **Record the exchange:** buyer and seller agree terms and submit their own dispatch/receipt declarations. Those declarations remain attributed assertions.
6. **Record payment evidence:** the payment adapter or external provider supplies a correlated reference; only provider-authenticated responses can establish provider-side transaction state.
7. **Review geography:** approved location data is analyzed in an appropriate GIS store; precise household coordinates are not published by default.
8. **Measure outcomes:** publish aggregate, consented and appropriately verified indicators, with clear source, date, method and uncertainty.

### Economic Object Passport: illustrative example

A produce batch from a participating farm in the Nakuru pilot area could have:

- an opaque Sanctum Scan reference and QR resolver;
- a merchant/farmer account link and any separately verified credential;
- product type, quantity and unit, with source and measurement method;
- origin geography at the precision appropriate to the public audience;
- harvest, aggregation, dispatch and receiving event records;
- an exchange agreement snapshot and participant declarations;
- evidence references and review/attestation history;
- a payment-provider reference and separately recorded provider status; and
- later impact indicators where there is a legitimate purpose and credible method.

The passport is a structured record of claims and evidence, not a certificate of ownership, food safety, quality, fair trade or successful delivery unless the relevant authority and evidence support that exact claim.

## 8. Recommended first evaluation set

Run bounded technical spikes before choosing any component:

| Evaluation | Question to answer | Exit evidence |
|---|---|---|
| Zirzir | Can a supported Kenya provider flow be used without weakening provider authority, signature verification, idempotency and reconciliation? | Sandbox integration record, callback tests, failure/retry matrix, support/licence review. |
| Blnk | Does its journal model meet the reviewed accounting invariants and map cleanly to current provider/exchange references? | Journal mapping, balanced-entry tests, reversal/reconciliation demonstration, operational assessment. |
| ODK | Can field teams collect only necessary evidence offline and synchronize it safely? | Consent-aware form prototype, offline test, version and retention plan. |
| OpenEPCIS | Can a minimal subset of EPCIS events represent the pilot's actual product movements without duplicating the protocol domain model? | Mapping table, sample event fixtures and interoperability review. |
| PostGIS | Does the pilot require spatial operations that justify a PostgreSQL boundary? | Query/use-case benchmark and database operating decision. |
| Credo versus walt.id | Which approach best satisfies one specific portable-credential use case? | Standards matrix, threat model, key lifecycle and interoperability prototype. |
| HOT Tasking Manager | Is participatory mapping a real pilot need, and who will validate mapped features? | Bounded mapping project plan, validation workflow and community ownership plan. |

## 9. Explicit non-decisions

This register does not approve:

- a new ledger, wallet, payment scheme, community currency or fund-custody function;
- a switch from MySQL to PostgreSQL;
- a new identity provider or credential issuer;
- a social-protection beneficiary database;
- a public GIS portal or collection of precise household locations;
- a microservice decomposition;
- a new production dependency, provider contract, managed API or data-sharing arrangement; or
- the copying, redistribution or relicensing of inherited QRPay code.

Each proposal requires a separate adoption record, architecture decision where boundaries change, licence/provenance review, security/privacy review, named operator and reproducible tests.

## 10. Upstream sources and review notes

The entries link directly to upstream project repositories or official documentation. Initial licence and capability signals were checked against the linked upstream sources on 2026-12-27, including:

- [Mojaloop licensing and FAQ](https://docs.mojaloop.io/getting-started/general-faqs.html) and [Central Ledger](https://github.com/mojaloop/central-ledger).
- [Blnk repository](https://github.com/BlnkFinance/blnk).
- [Mifos Payment Hub EE overview](https://mifos.gitbook.io/docs/payment-hub-ee/business-overview).
- [Zirzir architecture and open-source overview](https://docs.zirzir.dev/v1/overview/what-is-zirzir/).
- [Tazama documentation](https://github.com/tazama-lf/docs) and [Q&A](https://www.tazama.org/about/qa/).
- [Komunitin terms](https://docs.komunitin.org/project/terms-of-use).
- [Credo documentation](https://credo.js.org/) and [repository](https://github.com/openwallet-foundation/credo-ts).
- [walt.id repository](https://github.com/walt-id/waltid-identity).
- [OpenG2P licensing](https://github.com/OpenG2P/openg2p-documentation/blob/latest/license.md).
- [OpenSPP licensing](https://docs.openspp.org/community_and_support/license).
- [OpenEPCIS repositories](https://github.com/openepcis).
- [Open Food Facts API](https://openfoodfacts.github.io/openfoodfacts-server/api/).
- [ODK Central](https://github.com/getodk/central) and [ODK Collect](https://github.com/getodk/collect).
- [HOT Tasking Manager licensing](https://docs.hotosm.org/dev-guide/repo-management/licensing/).
- [GeoNode](https://github.com/GeoNode/geonode), [PostGIS](https://github.com/postgis/postgis) and [pgRouting](https://github.com/pgRouting/pgrouting).

This is a point-in-time research snapshot. Upstream licensing, editions, supported providers, release status and project governance may change. Re-check before each adoption decision.