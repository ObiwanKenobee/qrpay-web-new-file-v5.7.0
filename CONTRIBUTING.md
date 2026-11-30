# Contributing to Sanctum Scan

Thank you for your interest in contributing to Sanctum Scan.

Sanctum Scan is exploring an open, interoperable infrastructure for economic exchange. It aims to connect people, businesses, merchants, farmers, cooperatives, institutions, assets, and communities through a common digital interface for identifying participants, expressing intentions, coordinating transactions, verifying exchanges, and recording outcomes.

A QR code is the entry point, not the product.

We welcome code, tests, documentation, design work, research, issue reports, and thoughtful criticism. Contributions should help make economic activity more visible, trustworthy, inclusive, and accountable.

## 1. Start with the project's current state

This repository contains an existing Laravel application being evaluated and extended toward Sanctum Scan. The README describes both the current application and a longer-term architectural direction. **A proposed capability is not necessarily implemented.** Please distinguish clearly between existing behavior, work in progress, and future ideas in issues, documentation, tests, and pull requests.

Before proposing substantial changes, read:

- [`README.md`](README.md) — project purpose, principles, intended architecture, and use cases.
- [`docs/LOCAL_DEVELOPMENT_XAMPP.md`](docs/LOCAL_DEVELOPMENT_XAMPP.md) — local setup, database safety, and verification instructions.

For a significant feature, architecture change, protocol proposal, database change, or broad refactor, open an issue or discussion first. Explain the problem, intended users, proposed approach, alternatives considered, and how the result could be verified. This helps avoid duplicated work and prevents premature complexity.

Small documentation fixes, focused bug fixes, and tests can generally be submitted directly as pull requests.

## 2. What makes a useful contribution

Contributions may include:

- **Reliability:** reproduce and fix a defect, improve error handling, or strengthen an existing workflow.
- **Security and privacy:** improve authentication, authorization, validation, consent, data minimization, or safe handling of sensitive information.
- **Verification and accountability:** improve the integrity, traceability, or auditability of an existing exchange workflow.
- **Interoperability:** improve clearly scoped integrations or documented interfaces with existing systems.
- **Testing:** add regression, feature, unit, integration, or concurrency tests for behavior that exists or is being implemented.
- **Documentation and research:** clarify setup, explain a design decision, document an API, evaluate a standard, or identify a verifiable use case.
- **Accessibility and usability:** make existing workflows easier to understand and use, including on mobile and in constrained environments.

A contribution does not need to introduce a new feature. A small, well-tested improvement is often more valuable than a broad change without a clear user need.

## 3. Development environment

The application uses Laravel 12 and PHP 8.2 or newer. The repository's CI verification currently runs on PHP 8.3.

You will generally need:

- PHP CLI 8.2 or newer with the extensions required by the application.
- Composer 2.
- Git.
- SQLite for the standard local verification command.
- MySQL/MariaDB when working on database-specific behavior or following the XAMPP workflow.

Clone the repository and install its dependencies:

```bash
git clone https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0.git
cd qrpay-web-new-file-v5.7.0
composer install
```

Configure your local environment using the setup guide appropriate to your environment. For the documented XAMPP workflow, follow [`docs/LOCAL_DEVELOPMENT_XAMPP.md`](docs/LOCAL_DEVELOPMENT_XAMPP.md) rather than improvising database setup commands.

Do not commit your `.env` file, credentials, local database exports, or other machine-specific configuration.

## 4. Code and design expectations

Please keep contributions focused, understandable, and consistent with the surrounding codebase.

### Application code

- Follow existing Laravel conventions and use the project's configured formatting tools.
- Keep controllers focused on HTTP concerns. Put reusable business rules and multi-step domain operations in appropriately scoped classes rather than adding more large controllers or global helper functions.
- Validate input at system boundaries and enforce authorization on the server. Hiding a user-interface control is not an authorization check.
- Make state changes explicit. For exchange, payment, settlement, refund, or other financial workflows, consider transaction boundaries, idempotency, retries, duplicate requests, failure recovery, and concurrent execution.
- Handle errors deliberately. Avoid swallowing exceptions or returning success when an operation has not been completed and verified.
- Avoid adding dependencies unless they solve a clear problem and their maintenance, security, and licensing implications have been considered.
- Preserve existing behavior unless the change intentionally modifies it. Explain breaking changes and provide a migration or transition path where appropriate.

### Protocols and integrations

- Treat examples and proposed schemas in the README as illustrative unless they are explicitly documented as finalized contracts.
- Do not put secrets, payment credentials, or unnecessary personal information in publicly readable QR payloads.
- Prefer documented, versioned, and interoperable interfaces over undocumented assumptions.
- Keep provider-specific behavior isolated where practical. Do not imply that a payment, identity, or settlement integration is operational unless it has been implemented and verified.
- Distinguish a transaction record from proof that goods, services, delivery, or real-world impact occurred. Claims about outcomes should have appropriate evidence.

### Documentation

- Document new configuration, setup steps, commands, API behavior, and operational risks.
- Mark conceptual or planned functionality as proposed; do not describe it as shipped behavior.
- Use fictional or synthetic values in examples.
- Update relevant documentation when a change makes existing instructions inaccurate.

## 5. Testing and verification

Add or update tests whenever a change affects behavior. Tests should demonstrate the expected result and, where relevant, the failure modes the change is intended to prevent.

The standard verification entry point is:

```bash
DB_CONNECTION=sqlite DB_DATABASE=:memory: composer check
```

The `composer check` script runs the repository's verification gates, including conflict-marker checks, PHP syntax checks, strict Composer validation, dependency auditing, the PHPUnit suite, and Laravel Pint checks for relevant changed PHP files.

The GitHub Actions workflow runs the same verification entry point on pull requests targeting `main` and on pushes to `main`.

For changes involving MySQL-specific behavior, migrations, route registry behavior, settlement concurrency, or rollback/re-application, use a separate disposable test database and follow the repository's documented test sequence. Never run destructive test commands against a production database or a local database containing data you need. In particular, do not run `migrate:fresh` against an imported working database.

For user-interface or homepage changes, automated checks are not enough. Where practical, run the application locally and inspect the affected pages, browser console, network requests, responsive behavior, and relevant access-control paths. The XAMPP guide documents the local homepage verification scripts. A successful HTTP 200 response alone does not prove that every page element or integration works correctly.

If a check cannot be run, state which check was skipped and why in your pull request. Do not report an unrun check as passing.

## 6. Security, privacy, and sensitive data

Sanctum Scan is concerned with trust and economic interactions. Contributions must treat security and privacy as core requirements, not follow-up tasks.

- Never commit API keys, passwords, tokens, private keys, production `.env` files, or provider credentials.
- Do not use real customer, merchant, identity, payment, or authentication records in tests, screenshots, fixtures, or issue attachments. Use synthetic or properly sanitized data.
- Do not expose sensitive information in QR codes, URLs, logs, exception messages, analytics, or public examples.
- Apply least-privilege access and verify authorization on the server for sensitive operations.
- Consider data retention, consent, purpose limitation, and the consequences of linking records across people or organizations.
- Do not use production services or initiate real financial transactions as part of routine tests.

**Please do not report an exploitable vulnerability in a public issue.** Use GitHub's private vulnerability reporting for this repository if it is enabled, or contact the maintainers privately. Include enough detail to reproduce the issue safely, but do not publish secrets or personal data.

## 7. Branches, commits, and pull requests

The default branch is `main`. Changes should be submitted through pull requests; do not push directly to `main`.

1. Update your local `main` branch and create a focused working branch.
2. Make the smallest coherent change that addresses the issue or proposal.
3. Add or update tests and documentation where needed.
4. Run the relevant verification commands.
5. Push your branch and open a pull request targeting `main`.

Suggested branch prefixes include `fix/`, `feat/`, `docs/`, `test/`, and `refactor/`. Use a short, descriptive name, such as `fix/exchange-state-validation`.

Write clear commit messages that explain the change. Keep unrelated formatting, generated files, dependency updates, and refactors out of a focused bug-fix pull request.

A useful pull request description should include:

- **Context:** the issue, user problem, or design discussion being addressed.
- **Change:** what changed and why this approach was selected.
- **Verification:** commands run and their results; identify any checks not run.
- **Data and migration impact:** schema changes, migration safety, seed changes, or data backfills.
- **Security and privacy impact:** permissions, sensitive data, external services, and relevant threat considerations.
- **Documentation impact:** updated setup instructions, API documentation, or operational notes.
- **Evidence:** screenshots or a short recording for visible interface changes, using synthetic data only.

Keep pull requests reviewable. Split unrelated work into separate pull requests and explain any breaking change before asking for review. Maintainers may request revisions, tests, or a narrower scope before merging.

## 8. Issues and technical discussions

When opening an issue, provide a clear title and enough context for another contributor to understand the problem.

For bug reports, include:

- The behavior you expected and what happened instead.
- Reproduction steps and the affected route or workflow, where applicable.
- Relevant environment details, logs, and error messages with secrets and personal data removed.
- Whether the issue is reproducible on the current `main` branch.

For feature proposals, describe the real-world problem, intended participants, assumptions, alternatives, privacy or regulatory considerations, and a way to test whether the proposal works. Avoid treating an interesting technology as a user need by itself.

Be open to evidence that challenges your proposal. Respectful disagreement, careful reasoning, and clear technical criticism are welcome.

## 9. Community standards

Participation should be respectful, constructive, and welcoming. Critique ideas and implementations without attacking people. Make room for different levels of experience and perspectives, acknowledge others' work, and explain disagreements in good faith.

Harassment, discrimination, intimidation, personal attacks, and deliberate disruption are not acceptable. Maintainers may close discussions or decline contributions that do not meet these expectations.

## 10. Licensing and attribution

Before contributing, review the repository's root `LICENSE` file and any third-party notices. If the root license has not yet been added, ask the maintainers for clarification before submitting code. Only submit work that you created or are authorized to contribute. Preserve applicable copyright, license, and attribution notices, and identify third-party code or assets you introduce.

If you believe the repository's license, ownership, or third-party notices are unclear or inconsistent, raise the concern with the maintainers before submitting or incorporating the affected material. This guide does not replace the terms of the applicable license.

## Thank you

Every useful contribution helps make the infrastructure around economic exchange more understandable, verifiable, and accountable. Thank you for helping build Sanctum Scan with care and intention.
