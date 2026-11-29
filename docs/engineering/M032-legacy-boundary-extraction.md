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

- Extracted deterministic locale-to-field mapping and required/nullable rule construction into `App\\Support\\LocalizedContentMapper`.
- The mapper receives request data, the configured language collection, current locale and section field rules; it returns the same two data structures consumed by the existing controller flow.
- `SetupSectionsController::contentValidate()` remains the compatibility boundary: it still loads languages, resolves the default locale, invokes Laravel validation, and preserves the existing modal failure redirect (errors, old input and modal session value).
- Existing call sites and the optional modal argument are unchanged. This is a narrow mapping extraction, not a redesign of validation semantics.
- Added unit coverage for default/non-default locales, underscore-containing field names, ignored fields/languages, empty matches and the legacy `str_replace("required", "nullable", ...)` behavior.

**D1 verification:** The source and test structure were inspected, but PHPUnit has not run because GitHub Actions cannot allocate a runner (issue #42). Do not treat the tests as passing.

**D2 — Fileholder/media lifecycle characterization and bounded fixes implemented:**

- The site-section form component submits a named file input and carries the existing filename in `data-preview-name` plus the destination URL in `data-preview-path`. The shared admin layout configures the Fileholder client to call `fileholder.upload` and `fileholder.remove`.
- The upload/remove routes retain the existing `auth:admin,web,agent,merchant` middleware group. The upload endpoint returns `path=fileholder/img` and a generated filename; section forms also submit a hidden `fileholder-{input-name}` filename list.
- Extracted Fileholder staging resolution and deletion into `App\\Services\\LegacyMedia\\FileholderStagingStore`. The original `get_files_from_fileholder()` and `delete_files_from_fileholder()` global functions remain as compatibility adapters.
- The staging store resolves the comma-separated list into `fileholder/img/{filename}` storage keys, verifies each asset exists on the default disk, and preserves the legacy `ValidationException` messages and cleanup return behavior.
- `upload_files_from_path_dynamic()` returns a filename string for one asset and an array for multiple assets. It resizes/transcodes raster images, uses local temporary files for conversion, moves non-image files, and removes fileholder staging assets. Stored section values are basenames, not full storage paths.
- **Confirmed replacement bug fixed:** the old-file array branch previously called `delete_file($item)` even though `delete_file()` checks the supplied path verbatim on the default disk. It now passes `$save_path.'/'.$item`, matching the existing single-file replacement branch.
- **Fileholder deletion hardened:** `FileController::removeFile()` previously trusted the client-supplied storage path in its JSON metadata. It now accepts only `fileholder/img`, requires a plain filename, rejects dot segments, separators and control characters, returns HTTP 400 for invalid metadata, and no longer serializes raw exception objects in error responses. Normal metadata returned by `storeFile()` continues to work.
- Added `tests/Feature/LegacySiteSectionMediaLifecycleTest.php` with fourteen cases covering staged upload and server extension allowlisting, single and comma-separated staging-name resolution, missing staged assets, staged cleanup, single/multiple non-image file replacement, correct old-file cleanup, rejection of arbitrary/traversal paths, valid staged-file removal, and deferred replacement commit/rollback behavior. The upload-replacement tests use text files intentionally, isolating storage move/delete behavior without invoking image conversion.

**D2 verification:** PHP 8.4.24 syntax checks passed for `FileController.php`, `FileholderStagingStore.php` and the new `PendingSiteSectionMediaReplacements.php` service. PHPUnit has not run; the latest GitHub Actions attempt fails before any job steps or logs are allocated.

**D3 — Safe section-image replacement ordering implemented:**

- Added `App\\Services\\LegacyMedia\\PendingSiteSectionMediaReplacements` to track new and previous site-section media paths per controller request.
- `imageValidate()` now uploads the new asset without passing the old filename to the legacy upload helper, then registers the new and old filenames with the coordinator.
- All 15 site-section update/item handlers that use `imageValidate()` now commit the replacement only after their Eloquent write succeeds. This covers all 20 image input call sites in the controller.
- Localized validation failures (including modal redirects) roll back the pending new assets. Upload exceptions and database persistence exceptions also trigger rollback, preserving the previous asset.
- The coordinator logs cleanup failures. If deleting an old asset fails after the database write, the new database reference remains intact and the old file may remain orphaned; if rollback cleanup fails, the prior asset remains safe while the new file may need later reconciliation.
- Added three fake-storage cases verifying that old media remains until commit, rollback removes the new file while retaining the old one, and multiple assets can be committed together.

**D3 verification:** The new coordinator passed PHP 8.4.24 syntax validation. PHPUnit and controller-level integration tests remain unexecuted because the local dependency tree is absent and GitHub Actions does not allocate a runner. The new fake-storage tests are authored but not yet proven by PHPUnit.

**D4 — Image temporary-file isolation and cleanup implemented:**

- Image uploads now generate a per-upload UUID and use it in both the local source-copy path and WebP conversion path. Concurrent uploads with the same original filename no longer share deterministic temporary paths.
- Temporary files are resolved through `Storage::disk('local')->path()` rather than assuming the local disk is rooted at `storage/app`.
- Both temporary paths are cleaned in a `finally` block after success or an exceptional exit. Cleanup exceptions do not mask the primary upload result.
- Added two feature cases: same-name uploads use distinct work-file paths and leave no local temporary files after success; a forced WebP conversion exception also leaves no local temporary files.
- The image resizing thresholds, original output naming and public upload helper signature are unchanged.

**D4 verification:** The helper and two new feature cases have been reviewed in the PR diff. PHPUnit has not executed; the latest workflow attempt still fails before runner/job steps are allocated. The test cases therefore remain authored, not passing.

**D5 — Rollback-safe multi-file upload batches implemented:**

- Added `App\\Services\\LegacyMedia\\LegacyMediaUploadBatch` to track destination paths written during one legacy helper call.
- Before overwriting an existing destination, the batch service streams a rollback copy to the local disk. New destination paths are tracked separately.
- Non-image uploads now copy from Fileholder staging instead of moving the source. Image transforms are applied in memory instead of rewriting the staged source.
- If any later upload fails, the helper removes destinations created by the batch and restores overwritten destination files from their rollback copies. Staged inputs and old destination files remain in place.
- Old-file deletion is deferred until every new destination write succeeds. Old files are backed up before deletion, allowing restoration if a later deletion fails. A destination also written by the current batch is not removed as an old file.
- Fileholder staging cleanup runs only after the destination batch commits. A false or exceptional cleanup result is now logged rather than silently ignored; the successful destination remains available and staged files can be reconciled.
- Added an integration-level failure case: two non-image writes occur before a forced WebP conversion error. The case asserts restoration of a prior destination, removal of a newly created destination, retention of all staged inputs and old assets, and cleanup of rollback/temp files.
- Existing public helper parameters, output names and string-versus-array return behavior are retained.

**D5 verification:** PHP 8.4.24 syntax checks passed for the new batch service, the upload-helper function body and the added failure-injection test method. An isolated PHP smoke test passed for destination restoration, removal of newly created files and rollback-copy cleanup. These checks do not replace the Laravel/PHPUnit run. GitHub Actions still fails before runner steps are allocated; the 17 media feature cases are authored, not passing.

**D6 — Database-aware legacy blog media replacement implemented:**

- Added `App\\Services\\LegacyMedia\\PendingBlogMediaReplacement` to stage new and old blog image paths without deleting either before the database write.
- Added an optional fourth `$delete_staged_files = true` argument to `upload_files_from_path_dynamic()`. Existing callers keep their current immediate Fileholder cleanup behavior; the blog create/update paths pass `false` and defer staging deletion.
- `blogItemStore()` and `blogItemUpdate()` now upload without passing the old filename to the helper, then persist the blog record inside `DB::transaction()`.
- On create/update failure, the coordinator removes the new destination image while preserving the previous image and original staged upload, enabling a retry.
- After a successful transaction, the coordinator deletes the previous image and the controller cleans the staged Fileholder input. Cleanup failures are logged without undoing a successful database write.
- Added two fake-storage regression cases covering failed-write rollback and successful post-commit deletion/cleanup. The media lifecycle feature file now contains 19 cases.

**D6 verification:** The changed helper/controller/service and tests have been reviewed in the branch diff. PHPUnit and full Laravel controller integration remain unexecuted; GitHub Actions continues to fail before runner steps are allocated. The D6 feature cases are authored, not passing.

**Remaining media risks and limits:**

- A staging cleanup failure is logged after a successful destination commit; remaining staged assets are not automatically reconciled.
- The real WebP codec integration and storage-driver failure injection remain unverified. The new tests mock WebP conversion to isolate temporary-file lifecycle.
- `imageValidate()` still owns request validation, staging lookup and upload orchestration. The persistence-ordering responsibility has been separated, but image transformation itself is not yet extracted.
- Rollback and restoration are best-effort if the storage driver itself fails during compensation; failed restores are logged and their local rollback copies are retained where possible.
- The upload batch is an I/O-level compensation boundary, not a durable transaction. Process interruption can leave rollback copies or partially written destinations for later reconciliation.
- Blog create/update now use a deferred media coordinator around database transactions. Blog deletion still has its legacy delete-file-before-record ordering and is not changed in D6.
- These changes improve replacement safety but do not yet constitute a complete media-service extraction.

- Extract media lifecycle only after upload, replacement, delete and failure behavior are covered.
- Extract repeated localized content persistence after its update semantics are characterized.
- Keep file cleanup and database persistence failure behavior explicit.
- Add tests for storage-driver failure during backup/restore, real WebP codec integration, controller-level database failure/retry behavior, and blog deletion ordering.

**Exit:** Media batch writes have explicit commit/rollback behavior and regression cases. Full verification and the remaining integration limits above are still outstanding.

### M032-D7 — Database-aware blog deletion

- Reversed `blogItemDelete()` ordering: the blog row is deleted inside a database transaction before its associated image is removed.
- Reused `PendingBlogMediaReplacement` and added `persistThenCommit()`, which runs the record mutation first, deletes prior media only after it returns successfully, and retains prior media when the mutation throws.
- A false result from `Blog::delete()` is treated as a failed deletion and aborts the transaction.
- Added two regression cases proving media remains available during the delete callback and remains intact when the callback fails. The media lifecycle feature file now contains 21 authored cases.

**D7 verification:** Controller/service/test changes were reviewed structurally. The new PHPUnit cases have not executed because the GitHub Actions runner issue remains unresolved. The database transaction and file cleanup cannot be treated as one atomic transaction: after a successful row deletion, storage cleanup failure can leave an unreferenced image, which is logged by the coordinator and requires reconciliation.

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
| Media lifecycle | Valid/invalid type and size, replacement, deletion, missing prior asset, storage failure, failed-delete retention |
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
