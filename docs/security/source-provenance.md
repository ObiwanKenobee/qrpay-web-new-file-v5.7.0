# Source Provenance and Redistribution Review

**Status:** Open review; not a legal conclusion
**Last reviewed:** 2026-12-27

## Current repository licensing signals

The root of the current repository contains a **LICENSE** file with Apache License, Version 2.0 text. GitHub's repository metadata also identifies the repository license as Apache-2.0.

The Composer package metadata in **composer.json**, however, declares **MIT**. That metadata conflicts with the root license file and should be reconciled. The earlier statement in this document that the repository had no root LICENSE file is obsolete and has been corrected here.

These are repository-level signals, not a complete file-by-file provenance audit. Neither the presence of a root license file nor GitHub's license classification establishes that the repository maintainer owns, or is authorized to relicense, every inherited, vendor-supplied or third-party file in this codebase.

## Inherited application provenance

The repository contains a substantial pre-existing Laravel QRPay application and indicators of a commercial product lineage, including purchase-code and marketplace product-ID settings, an external SDK API-key setting, the **reachead/laravel-sdk** package, and a custom Composer repository at **https://reachead.com/composer**.

These observations warrant review. They are not a legal conclusion about the identity of the upstream vendor, the terms of any purchase, or the rights held by any particular contributor.

Before representing the complete inherited application as freely redistributable, confirm the applicable upstream contract and the rights to modify, publicly host, redistribute and sublicense the inherited material.

## Required review before relicensing or broad redistribution

- [ ] Identify the upstream product/vendor, source acquisition history and applicable purchase or distribution agreement.
- [ ] Confirm whether the agreement permits public source hosting, modification, redistribution and sublicensing.
- [ ] Inventory first-party, inherited, vendor-supplied, generated and third-party files.
- [ ] Review dependency licenses and notices, including packages from custom Composer repositories.
- [ ] Preserve required copyright notices and attribution.
- [ ] Reconcile the root Apache-2.0 LICENSE file with the MIT value in composer.json and determine whether the package metadata should be corrected.
- [ ] Identify which newly authored Sanctum Scan components can be licensed independently, with their source and authorship clearly recorded.
- [ ] Obtain qualified legal review before making repository-wide licensing or redistribution claims.

Until these questions are resolved, do not rely on the Composer metadata alone or claim that every inherited file is covered by a license the repository maintainer has authority to grant.

## Environment template hardening

The environment template leaves **APP_KEY** blank so each installation must generate its own application key. A shared example key must never be reused by deployments.

If any deployed environment used a previously published example key, treat it as exposed and plan a controlled key rotation. Laravel application-key rotation can invalidate sessions and affect encrypted application data; assess and back up the deployment before changing a live key.

Secrets, provider credentials, signing keys, production payment references and customer records must not be committed to the repository, examples, issues or pull requests.

## Scope

This document records repository observations and engineering safeguards. It is not legal advice and does not replace review of the applicable upstream contract, copyright ownership, contributor rights or third-party dependency licenses.
