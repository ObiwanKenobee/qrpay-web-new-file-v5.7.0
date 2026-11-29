# M032 — Legacy Boundary Extraction Plan

**Status:** Proposed overall plan; first compatibility-preserving text-helper extraction implemented on this branch for review.  
**Date:** 2026-11-29  
**Base:** `main` at `681bbecac03eb6b5ad06f4abb5ec10e0bce1aeb8`  
**Scope:** Reduce coupling and change risk in the legacy Laravel helper and admin content-management surfaces without changing Sanctum Scan economic invariants.

## 1. Why this milestone exists

The current scorecard identified large legacy files as architecture and maintainability risks. A fresh inspection of `main` confirms the underlying concern, while correcting the older line counts:

| File | Current lines | Current PHP functions/methods | Responsibility |
|---|---:|---:|---|
| `app/Http/Helpers/helpers.php` | 4,565 | 203 global functions | Cross-cutting application helpers, provider integrations, formatting, auth, files, messaging and finance |
| `app/Http/Controllers/Admin/SetupSectionsController.php` | 2,875 | 106 methods | Section dispatch plus view/update/item CRUD for site content, categories and blogs |

The helper file is loaded through Composer's `autoload.files`, so its global functions are part of the application's compatibility surface. The Setup Sections controller is a single controller for many unrelated content areas and repeats section-specific read/write patterns.

The current Sanctum Scan domain layer already has focused services under `app/Services/SanctumScan/`. M032 should follow that established direction; it must not create a parallel architecture or move unrelated economic-domain logic into the legacy helper area.

## 2. Non-negotiable safety constraints

1. **No big-bang rewrite.** Extract one cohesive responsibility at a time.
2. **No signature breakage.** Existing global function names, parameters, defaults, return shapes and side effects remain stable while callers are migrated.
3. **Compatibility before cleanup.** Keep global helper functions as thin adapters until a complete repository-wide caller inventory proves they can be removed safely.
4. **Characterize before changing.** Add tests for observed behavior before extracting each function group or controller workflow.
5. **Preserve authorization and transaction boundaries.** Do not move permission checks, row locks, transaction ownership or audit writes across layers without explicit tests.
6. **Keep Sanctum Scan's financial boundary intact.** Legacy wallets, payment gateways and transaction tables must not become dependencies of Sanctum Scan exchange, evidence, settlement or provenance services.
7. **No unrelated formatting churn.** Run Pint only on changed PHP files through the existing verification entry point.
8. **Do not claim verification while CI cannot allocate a runner.** M031 issue #42 remains the external execution blocker; local or static inspection is not a green CI result.

## 3. Target boundaries

These are candidate responsibilities to validate during implementation, not a mandate to create every class immediately.

### 3.1 Global helper surface

The 203 functions fall into recognizable responsibility groups:

| Responsibility | Representative existing functions | Candidate boundary |
|---|---|---|
| Geographic lookup | `get_all_countries`, `get_country_states`, `get_state_cities`, `getDialCode`, `location_info` | Location lookup/query adapter |
| File and asset lifecycle | `get_files_from_fileholder`, `upload_files_from_path_dynamic`, `get_image`, `get_storage_image`, `delete_files`, logo/favicon helpers | Asset storage and URL resolver |
| Currency and money presentation | `get_default_currency*`, `getAmount`, `get_amount`, `conversionAmountCalculation`, `formatNumberInKNotation` | Currency resolver and money formatter |
| Authorization and access | `auth_admin_permissions`, `auth_is_super_admin`, `permission_protected`, `module_access*`, `authGuardApi` | Authorization/query policy adapters |
| Localization | `selectedLang`, `default_language`, `language_file_exists`, `update_project_localization_data`, `removeLangJson` | Localization service |
| Identifiers and string utilities | `make_username`, `generate_unique_string`, `generateTransactionReference`, `slug`, `remove_special_char` | Identifier and normalization utilities |
| Messaging | `mailVerificationTemplate*`, `smsVerificationTemplate*`, `sendSms`, `send_push_notification` | Template renderer and notification dispatchers |
| Provider operations | `getFlutterwaveBanks`, `checkBankAccount`, `getPaymentCredentials`, `flutterwaveBalance`, virtual-card helpers | Provider-specific adapters |
| Transaction/business calculations | `addMoneyChargeCalc`, `getTrxNum`, `billPayExchangeRate`, `amountOnBaseCurrency`, `topUpExchangeRate` | Explicit legacy commerce calculation services |

The first extraction should avoid high-risk payment, provider and authorization functions. Start with a pure or mostly deterministic utility group only after its callers and edge cases have been inventoried.

### 3.2 Setup Sections controller

The current controller contains 106 methods across a dispatch registry and a collection of section-specific handlers. Its responsibilities include:

- resolving a section slug and action to a controller method;
- rendering section views;
- validating localized section content;
- uploading, replacing and deleting section media;
- CRUD for repeated content items such as FAQ, testimonials, services, brands and footer items;
- category management;
- blog management.

Candidate boundaries:

| Candidate component | Responsibility |
|---|---|
| `SiteSectionRegistry` | Explicit allowlisted slug/action mapping; never accept arbitrary method names from input |
| `SiteSectionContentService` | Read and persist section payloads with well-defined update semantics |
| `LocalizedSectionValidator` or Form Requests | Section-specific request rules and validation errors |
| `SiteSectionMediaService` | File validation, replacement, cleanup and storage path rules |
| Focused admin controllers | Keep routing and HTTP response composition close to the transport boundary |
| Separate category/blog controllers or services | Remove unrelated catalogue and editorial workflows from the section-content controller |

Do not introduce a generic repository layer merely to wrap Eloquent. Extract only behavior with a real boundary, repeated policy or independently testable responsibility.

## 4. Delivery sequence

### M032-A — Characterization and dependency inventory

- Record all call sites for each proposed helper group.
- Identify global function collisions, conditional declarations and include-time side effects.
- Record parameter/return contracts and whether functions query the database, read auth state, mutate files or send network requests.
- Add focused tests for pure deterministic behavior first.
- Add feature tests for the current Setup Sections dispatch behavior, including unknown slug/action responses and authorization.

**Exit:** Each first-slice function/workflow has tests describing current behavior and a caller inventory.

### M032-B — First low-risk helper extraction

**Initial implementation included on this branch:**

- Extracted `remove_spaces`, `textLength` and `getFirstChar` behavior into `App\\Support\\LegacyTextFormatter`.
- Retained the original global function names, arguments and defaults as thin compatibility adapters in `app/Http/Helpers/helpers.php`.
- Added `tests/Unit/LegacyTextFormatterTest.php` for the service behavior and wrapper compatibility.
- Preserved existing semantics intentionally: only ASCII spaces are removed; `textLength` delegates to Laravel `Str::limit`; `getFirstChar` keeps the legacy byte-oriented first-character behavior.
- No caller migration, route change, persistence change, dependency change or Sanctum Scan economic behavior change is included.

**Verification status:** The source and test files were inspected after commit. PHPUnit and CI execution remain unverified because GitHub-hosted runner allocation is blocked (issue #42). Do not treat static inspection as a passing test result.

- Select one deterministic group with no provider calls, writes, session mutation or authorization side effects.
- Introduce a namespaced class with explicit dependencies and typed internal methods.
- Keep the existing global functions as compatibility wrappers.
- Migrate a small set of callers only where doing so reduces coupling.
- Compare output and edge-case behavior against characterization tests.

**Exit:** No public helper contract changes; tests cover old wrapper and new class behavior.

### M032-C — Section dispatch and validation boundary

**Initial implementation included on this branch:**

- Extracted the dispatch allowlist into `App\\Support\\SiteSectionRegistry`.
- Moved all 24 section slugs and 86 action-to-method mappings without changing their keys or target method names.
- Kept `SetupSectionsController::section()` as the HTTP-facing compatibility method. It now delegates to the registry and still returns HTTP 404 when a slug/action pair is not registered.
- Left all route definitions and downstream controller handlers unchanged.
- Added a unit test that asserts the complete expected mapping and confirms every target method exists.
- Added feature tests for valid dispatch, an unknown slug and an unsupported action.

**Verification status:** A structural comparison against the original `main` mapping confirmed all 24 slugs and 86 actions match exactly. The PHP source and test files have been inspected; PHPUnit and full Laravel feature execution remain unverified because the CI runner allocation issue is unresolved (issue #42).

**Validation extraction deliberately deferred:**

- `contentValidate()` currently has 56 call sites and combines language-aware rule construction, default-language required/nullable behavior, and validation.
- Its optional modal argument changes the return contract: normal paths return language data, while modal validation failure returns a redirect response with errors and modal state.
- `imageValidate()` is called by 20 section workflows and combines image validation with fileholder lookup, upload and replacement of an existing asset.
- These are not interchangeable pure validators. Extracting them safely requires call-site classification and tests for localized input, modal failures, optional images, replacement and storage errors. Keep these methods in place for this registry-only slice.

- Extract the section slug/action allowlist into a dedicated registry.
- Preserve the existing HTTP routes and response behavior.
- Replace implicit/unbounded dispatch with an explicit, tested mapping.
- Move section validation rules into focused Form Requests or validators in small groups.
- Avoid moving media handling and persistence in the same change.

**Exit:** Existing section routes resolve identically; unknown combinations return the same safe not-found behavior; authorization tests remain green.

### M032-D — Media and content persistence

**D1 — Localized field-mapping extraction implemented on this branch:**

- Extracted the deterministic locale-to-field mapping and required/nullable rule construction into `App\\Support\\LocalizedContentMapper`.
- The mapper receives the request data, language collection, current locale and section field rules; it returns the same two data structures consumed by the existing controller flow.
- `SetupSectionsController::contentValidate()` remains the compatibility boundary: it still loads languages, resolves the default locale, invokes Laravel validation, and preserves the existing modal failure redirect (errors, old input and modal session value).
- Existing call sites and the optional modal argument are unchanged. This is a narrow extraction of mapping logic, not a redesign of validation semantics.
- Added unit coverage for default/non-default locales, underscore-containing field names, ignored fields/languages, empty matches and the legacy `str_replace("required", "nullable", ...)` behavior.

**D1 verification status:** Source structure and test expectations have been inspected. PHPUnit has not been executed because the GitHub Actions runner allocation problem remains unresolved (issue #42); do not treat the added tests as passing.

**Media lifecycle remains in the controller for now:**

- `imageValidate()` is used at 20 call sites and couples image rules to fileholder lookup, upload and replacement.
- Before extracting it, characterize the implementations of `get_files_from_fileholder()` and `upload_files_from_path_dynamic()`, including storage paths, old-file cleanup, return values and failure behavior.
- Initial source inspection found that `upload_files_from_path_dynamic()` returns a string for one uploaded file and an array for multiple files; it transcodes/resizes images, uses local temporary files, moves non-image files, and removes fileholder sources after processing.
- The old-file array branch builds a destination-prefixed `$file_link` but calls `delete_file($item)`; `delete_file()` checks the supplied path directly on the default storage disk. If array members are bare filenames (as opposed to full storage paths), old-file cleanup may fail. The actual stored value shape must be confirmed with fixtures before correcting this.
- The return value of `delete_files_from_fileholder()` is ignored by the upload helper, so cleanup failure is currently not surfaced to its caller. Characterize this behavior before changing failure semantics.
- The site-section form component passes the old filename in `data-preview-name` and its destination URL in `data-preview-path`; the shared admin layout configures the Fileholder client to call the `fileholder.upload` and `fileholder.remove` routes.
- The upload and remove routes are protected by the existing `auth:admin,web,agent,merchant` middleware group. The upload endpoint returns `path=fileholder/img` and a generated filename; section submission also includes a hidden `fileholder-{input-name}` filename list.
- `get_files_from_fileholder()` resolves that comma-separated list into `fileholder/img/{filename}` keys and checks each key exists on the default disk.
- `upload_files_from_path_dynamic()` returns a filename string for one uploaded file and an array for multiple files. It resizes/transcodes raster images, uses local temporary files for conversion, moves non-image files, and then removes staging assets.
- **Confirmed bug and correction:** stored section values are basenames, but the array replacement branch called `delete_file($item)` instead of deleting `$save_path.'/'.$item`. The branch now passes the destination-relative key, matching the existing single-file path. Regression coverage exercises one and multiple replacements using text files, which intentionally test the storage move/delete path without invoking image conversion.
- **Fileholder deletion hardening:** `FileController::removeFile()` previously trusted the client-supplied path in a JSON object. It now accepts only `fileholder/img`, requires a plain filename (rejects dot segments, separators and control characters), returns HTTP 400 for invalid metadata, and no longer serializes raw exception objects in error responses. Legitimate uploads still use the path returned by `storeFile()`.
- The upload helper still ignores the boolean return from `delete_files_from_fileholder()`; storage cleanup failure may therefore remain silent. Image conversion, local temporary-file cleanup, and storage-driver failure injection are not covered by the current regression tests and remain follow-up work.
- These are characterization findings and narrowly scoped fixes, not a complete media-service extraction.
- Do not mix file deletion, upload and database persistence into one untested service move.

- Extract media lifecycle only after upload, replacement, delete and failure behavior are covered.
- Extract repeated localized content persistence after its update semantics are characterized.
- Keep file cleanup and database persistence failure behavior explicit.
- Add tests for missing files, invalid uploads, replacement cleanup and partial failures.

**Exit:** Media and persistence boundaries are independently testable and no stale file or orphaned record behavior is introduced.

### M032-E — Split editorial and catalogue workflows

- Move blog/category actions behind separate focused controllers/services.
- Retain route names, middleware, authorization and redirects/flash messages.
- Remove methods from the original controller only after route references and templates are updated and verified.

**Exit:** Setup Sections is a thin transport facade or is retired; blog/category workflows have separate boundaries.

### M032-F — Ratchet and deprecation

- Report line count and responsibility count after each extraction.
- Add static-analysis rules only when the existing legacy baseline can support a non-regressive ratchet.
- Deprecate compatibility helpers only after a repository-wide usage search returns no application callers.
- Remove wrappers in a separate reviewed change, never as a side effect of extraction.

## 5. Required test matrix

| Area | Required checks |
|---|---|
| Helper compatibility | Same parameters, defaults, return values and exceptions for existing callers |
| Utility edge cases | Null/empty input, Unicode, invalid formats, rounding and boundary values where relevant |
| Authorization | Correct guard, role, permission and actor context; unauthorized requests remain denied |
| Section registry | Every supported slug/action; unknown slug and unknown action |
| Localized content | Multiple languages, missing language, partial update, malformed payload |
| Media lifecycle | Valid/invalid type and size, replacement, deletion, missing prior asset, storage failure |
| Content CRUD | Create/update/delete and ownership/authorization behavior |
| Routes | Names, HTTP verbs, middleware and controller resolution |
| Regression | Full PHPUnit suite, existing verification gates and MySQL migration/route/concurrency job |

## 6. Definition of done

M032 is complete only when:

- high-cohesion responsibilities have been extracted from both monolithic files;
- no compatibility contract was silently changed;
- the original helpers file is reduced to documented compatibility shims or the remaining functions are explicitly classified as legacy;
- the Setup Sections controller no longer owns unrelated editorial/catalogue workflows;
- every extracted responsibility has focused tests;
- all existing Sanctum Scan domain, settlement, provenance, authorization and concurrency tests remain intact;
- the ADR 0016 CI jobs execute successfully on the exact proposed merge commit;
- the roadmap and architecture inventory reflect the resulting code, not the planned target.

## 7. Explicitly out of scope

- Replacing Laravel or migrating to microservices.
- Rewriting all controllers or all 203 helpers in one pass.
- Introducing a new ORM, repository framework or dependency-injection container.
- Changing legacy wallet/payment behavior while extracting unrelated utilities.
- Changing Sanctum Scan economic, identity, evidence, settlement or provenance invariants.
- Treating reduced line count as proof of improved architecture without tests and clearer boundaries.
