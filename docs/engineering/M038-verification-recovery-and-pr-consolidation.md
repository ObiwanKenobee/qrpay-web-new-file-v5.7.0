# M038 — Verification Recovery and PR Consolidation

**Status:** Operational recovery plan recorded; hosted runner incident unresolved  
**Date:** 2026-12-02  
**Scope:** GitHub Actions verification, local gate parity and outstanding pull requests  
**No runtime code changes:** This milestone does not alter application behaviour.

## Objective

Restore trustworthy verification evidence and consolidate the current PR queue without treating a workflow dispatch failure as an application test result.

## Current incident evidence

PR #74 (`fix/m037-provenance-event-integrity`) generated the following runs on 2026-12-02:

| Workflow | Run | Failed jobs | Observed dispatch evidence |
|---|---:|---|---|
| Verification gates (ADR 0016) | [46891899299](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/actions/runs/46891899299) | G1/G2/G3/G7/G8; G4/G5; protocol JSON Schema | Every job: `runner_id: 0`, empty runner name, empty `steps` |
| Verification gates (ADR 0016) | [46891961992](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/actions/runs/46891961992) | G1/G2/G3/G7/G8; G4/G5; protocol JSON Schema | Every job: `runner_id: 0`, empty runner name, empty `steps` |
| CodeQL Advanced | [46891961677](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/actions/runs/46891961677) | JavaScript/TypeScript; Actions | Both jobs: `runner_id: 0`, empty runner name, empty `steps` |

The jobs terminated within approximately one to two seconds of creation and did not execute checkout, dependency installation, PHP, PHPUnit, MySQL or schema validation steps. This is a pre-runner dispatch failure. It does **not** establish that application code or tests failed.

The documentation-only M038 PR itself reproduced the incident. Run [46893862571](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/actions/runs/46893862571) on PR #75 ended with the same signature on all three jobs: G1/G2/G3/G7/G8 job 143504889982, G4/G5 job 143504890186, and protocol schema job 143504889599 each report `runner_id: 0`, an empty runner name and `steps: []`. This second PR's CI failure is therefore also a dispatch failure, not a result of the documentation changes.

The same signature is already documented across multiple runner labels and across two repositories in [issue #21](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/issues/21). The evidence suggests a broader account-level restriction or GitHub runner dispatch fault, but does not determine which one is responsible.

## Recovery procedure

### A. Restore hosted runner allocation

1. In the repository settings, inspect **Settings → Actions → General** and confirm that Actions are enabled and the selected runner types are permitted.
2. Check any inherited organization or enterprise Actions policy.
3. Inspect account billing, included minutes, payment status and usage restrictions.
4. If settings and billing are correct, give GitHub Support the issue #21 URL and the latest run/job IDs above. Request hosted runner dispatch telemetry for jobs that terminate with `runner_id: 0`.
5. Re-run a minimal workflow only after a plausible account/settings change or Support response. A successful preview deployment is not evidence that GitHub Actions works.

Do not change account or organization policy through an application code PR. These settings require an owner-side investigation.

### B. Execute local verification while Actions is unavailable

Run from a clean checkout with the repository's supported PHP and Composer dependencies installed:

```bash
cp .env.example .env
php artisan key:generate --force
composer install --prefer-dist --no-interaction --no-progress

export APP_ENV=testing
export APP_DEBUG=true
export DB_CONNECTION=sqlite
export DB_DATABASE=:memory:
export CACHE_STORE=array
export CACHE_DRIVER=array
export QUEUE_CONNECTION=sync
export SESSION_DRIVER=array
export MAIL_MAILER=array
export BCRYPT_ROUNDS=4

composer check
```

This invokes the existing `tools/verify.sh` entry point and runs G1 conflict markers, G2 PHP syntax, G7 Composer validation and dependency audit, G3 full PHPUnit suite, and G8 Pint on changed PHP files.

Run the protocol schema validator separately:

```bash
npm install --global ajv-cli@5.0.0 ajv-formats@3.0.1
bash tools/validate-protocol-schemas.sh
```

Run G4/G5 in the MySQL 8.0 environment described in `.github/workflows/sanctum-scan-php-lint.yml`: migrate from scratch, seed route-introspection singletons, run `route:list --json`, execute the focused provenance verifier and Sanctum Scan suites, roll the newest settlement migration down and up, and execute the settlement concurrency test.

Record the exact commit SHA, runtime versions, command, exit code, test/assertion counts and database engine in a verification record. Local results are useful evidence but do not substitute for the repository's required GitHub checks. This milestone has **not** executed these commands locally; container network access in the current work session could not resolve GitHub to obtain a checkout.

### C. Do not claim success from an unallocated job

A failed job with an empty steps array is a runner dispatch failure. It is neither:
- a PHPUnit assertion failure;
- a PHP syntax failure;
- a schema-validation failure;
- a security finding; nor
- a passing gate.

Do not remove or weaken required checks to make the PR queue appear green.

## PR consolidation inventory

As of 2026-12-02, PRs #68–#74 are open against the same `main` baseline (`e8ddb44909dbbf868484d6f3955c4554bb848052`).

| PR | Milestone | Primary scope | Review / merge note |
|---|---|---|---|
| [#68](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/pull/68) | M031 | User API route security boundaries | Review middleware grouping and route registry tests |
| [#69](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/pull/69) | M032 | Public scan quantity disclosure contract | Confirm documentation matches public projection |
| [#70](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/pull/70) | M033 | Proposed claim-level provenance ADR | Design-only; ADR 0025 remains proposed |
| [#71](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/pull/71) | M034 | Read-only resource claim readiness audit | Review aggregate-only output and bounded query behaviour |
| [#72](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/pull/72) | M035 | Resource registration transaction boundary | Review transaction rollback behaviour |
| [#73](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/pull/73) | M036 | Atomic quantity/unit validation | Review paired validation and no-write assertions |
| [#74](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/pull/74) | M037 | Provenance event integrity | Review tie-break ordering, actor spoof resistance and time semantics |

### Suggested review and integration order

This is a coordination order, not permission to merge without approval:

1. **#68 and #69:** review the route-security repair and public disclosure contract; they have distinct primary scopes.
2. **#70:** review and explicitly accept or revise ADR 0025. Until the decision is accepted, no claim persistence or claim ID minting is authorized.
3. **#71:** review the read-only audit independently; preserve its candidate-versus-proof distinction.
4. **#73 and #72:** coordinate these two controller/test changes carefully. #73 adjusts registration validation; #72 moves registration writes behind a transaction-owning service. Rebase and inspect the combined diff after the first is merged.
5. **#74:** rebase against the consolidated main branch and rerun the provenance timeline and attribution tests.

After each merge, refresh the base branch and resolve any conflicts before merging the next dependent change. The fact that PRs currently report mergeable does not guarantee that they will remain so after another PR is merged.

## Exit criteria

M038 is complete only when:

- [ ] GitHub Actions jobs allocate real runners and execute steps.
- [ ] G1, G2, G3, G7 and G8 pass on a PR commit.
- [ ] MySQL G4/G5 pass, including migrations, route registry and concurrency coverage.
- [ ] Protocol JSON Schema positive and negative fixtures pass.
- [ ] CodeQL completes, or any supported skip/coverage limitation is explicitly documented.
- [ ] Each PR receives review, conflicts are reconciled, and the merged base is re-verified.
- [ ] The engineering roadmap records the exact verified commit and test evidence.

## Non-goals

M038 does not:
- disable failing checks or weaken branch protection;
- merge the outstanding PRs automatically;
- claim that local checks replace GitHub verification;
- add a second CI implementation while the dispatch root cause is unresolved;
- accept ADR 0024 or ADR 0025 by implication;
- add claim persistence, financial execution or provider settlement behaviour.

## Next milestone

Once verification is restored and the PR queue is consolidated, resume protocol work with the next decision-backed engineering change. Claim persistence remains blocked on explicit review of ADR 0024's object-type vocabulary and ADR 0025's claim/evidence semantics.

## Updated diagnosis — 2026-12-02

The follow-up review narrows the possible causes but does not identify the account-specific root cause.

### Public repository and hosted-runner billing

The repository metadata identifies `qrpay-web-new-file-v5.7.0` as **public** and owned by the personal GitHub account `ObiwanKenobee` (not an organization). GitHub's billing documentation states that standard GitHub-hosted runners are free for public repositories. Therefore, exhaustion of the included Actions minutes for a private repository is not a good fit for these runs. An account-level restriction or a platform-side runner dispatch fault remains possible.

Reference: [GitHub Actions billing and usage](https://docs.github.com/en/actions/concepts/billing-and-usage).

### Public service status

GitHub's public status page reported all systems operational on 2026-12-02, including Actions, and listed no incident for that date. It records a separate Actions incident on 2026-11-29 as resolved. This makes a currently declared broad outage less likely, but public status cannot rule out a problem scoped to one account.

Reference: [GitHub Status](https://www.githubstatus.com/).

### Account-level disabled state

GitHub's repository Actions-settings documentation explicitly warns that an account or repository can be in a separate GitHub-controlled disabled state. In that case changing normal repository Actions settings will not restore access; the documentation directs the owner to contact GitHub Support.

Reference: [Managing GitHub Actions settings for a repository](https://docs.github.com/en/repositories/managing-your-repositorys-settings-and-features/enabling-features-for-your-repository/managing-github-actions-settings-for-a-repository).

### Re-run and log observations

The GitHub Actions API accepted re-run requests for runs 46893950339 (ADR 0016 gates), 46893950178 (Laravel 12 Verification) and 46893950170 (CodeQL). The queried original run records remained `startup_failure` at attempt 1; attempt 2 was not exposed. Job-log retrieval returned `BlobNotFound`, consistent with no runner log blob being created. These observations do not establish an application-level test failure.

### Support escalation data

The owner should inspect `Repository → Settings → Actions → General` and the account-level Settings → Actions state. If GitHub shows an account/repository disabled notice, or settings appear enabled while new standard-hosted jobs continue to have zero runner allocation, request a GitHub-side account-state and runner-dispatch investigation.

Include these workflow runs and job IDs:

- [46893950339](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/actions/runs/46893950339): jobs 143505196183 (G1/G2/G3/G7/G8), 143505196686 (protocol schema), 143505196818 (G4/G5).
- [46893950178](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/actions/runs/46893950178): job 143505196926 (Laravel 12 Verification).
- [46893950170](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/actions/runs/46893950170): jobs 143505198073 (CodeQL Actions) and 143505198492 (CodeQL JavaScript/TypeScript).
- Cross-repository reproduction on `ObiwanKenobee/atlas-sanctum-ym` is documented in [issue #21](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/issues/21).

GitHub's support guidance asks for exact workflow-run URLs and the relevant workflow YAML files; attach the workflow files as text and redact any secrets. Support availability depends on plan: paid plans can directly contact support; Free accounts can use GitHub Community for most issues and can still contact Support for account issues.

References: [Getting help from GitHub Support about Actions](https://docs.github.com/en/actions/how-tos/get-support) · [Creating a support ticket](https://docs.github.com/en/support/contacting-github-support/creating-a-support-ticket).

This integration can read repository/PR/run metadata and retry jobs, but it does not expose the owner account's Actions enablement or billing controls and cannot submit an authenticated GitHub Support request. No account setting has been changed.


### Latest reproduction on the M038 commit

The latest M038 commit (`67a2a65b808cb1901fe6338a8d0c8546d8a800bd`) triggered fresh runs on 2026-12-02. All three completed immediately with `conclusion: startup_failure`, `run_attempt: 1`, and an empty Actions jobs collection:

- [46905959940](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/actions/runs/46905959940) — Verification gates (ADR 0016)
- [46905957356](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/actions/runs/46905957356) — Sanctum Scan CI
- [46905954139](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/actions/runs/46905954139) — CodeQL Advanced

The workflow API returned no jobs for these runs, so there are no job steps, runner IDs or application logs to inspect. This does not constitute an application test result.
