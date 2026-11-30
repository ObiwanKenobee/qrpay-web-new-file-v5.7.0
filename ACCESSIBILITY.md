# Accessibility

Sanctum Scan is exploring open, interoperable infrastructure for economic exchange. People should be able to understand and use the service whether they interact by keyboard, touch, assistive technology, or a QR code. Accessibility is part of making economic infrastructure useful, trustworthy, and fair—not a final visual polish step.

This document explains the accessibility outcomes we prioritize, what we expect from contributors, how to report barriers, and what is currently known about testing. The repository contains an existing Laravel application being evaluated and extended toward Sanctum Scan. The long-term product direction is not a claim that every capability or accessibility measure described here is already implemented.

## Priorities

We aim to make the core tasks of identifying a participant, understanding an exchange, verifying details, completing an authorized transaction, and reviewing its record accessible to as many people as possible.

Our priorities are:

- **Keyboard access:** Core navigation, forms, dialogs, menus, and transaction flows should be usable without a mouse. Focus should be visible, follow a logical order, and not become trapped unexpectedly.
- **Screen-reader support:** Pages should use meaningful headings, landmarks, labels, buttons, links, table structures, and status messages. Controls should expose their purpose and state to assistive technologies.
- **Readable content:** Use plain language, descriptive link text, clear instructions, readable text sizes, sufficient contrast, and layouts that remain usable when text is enlarged or the page is zoomed.
- **Forms and errors:** Identify required fields, explain expected input, associate instructions and errors with the relevant controls, and help people correct problems without losing entered information.
- **QR alternatives:** A QR code must not be the only way to access important information or complete a task. Where a flow begins with a scan, provide an equivalent route such as a descriptive link, manual reference entry, or accessible on-screen details when the feature is available.
- **Clear and safe exchange flows:** Present participant, amount, currency, purpose, fees, confirmation, and outcome information in text—not color, sound, position, or imagery alone. Give people a clear opportunity to review consequential details before confirming an action.
- **Mobile and touch use:** Support narrow screens, touch input, orientation changes, and controls that are practical to operate without precise movements.
- **Language and context:** Keep content understandable and make room for localization and varied levels of digital and financial familiarity as the product evolves.
- **Motion and time limits:** Avoid unnecessary motion and do not make time-limited interactions the only way to complete an important task. Where timing is essential, explain it and provide a suitable way to extend or recover when possible.

We use WCAG 2.2 Level AA as an aspirational design and evaluation reference. This is a goal, not a statement of conformance. No formal accessibility audit or verified conformance assessment is currently documented for the repository.

## Contributor expectations

Accessibility is a shared responsibility. Contributors should consider people using different devices, input methods, languages, and assistive technologies when proposing or changing user-facing behavior.

For user-facing contributions:

1. Prefer native HTML elements and meaningful document structure over custom controls. Use headings in a logical order and provide page language, landmarks, and descriptive page titles.
2. Give every form control a programmatic label. Make instructions, required state, validation errors, and success or progress messages available to assistive technologies.
3. Ensure interactive controls work by keyboard and show a visible focus indicator. Do not use color alone to communicate status, errors, or required actions.
4. Provide text alternatives for meaningful images and accessible names for icon-only controls. Decorative images should not create unnecessary screen-reader output.
5. Check text and control contrast, zoom and reflow, responsive layouts, and touch operation. Avoid fixed-height content that clips enlarged text.
6. For QR, identity, payment, and exchange flows, provide an equivalent non-QR path where practical and make important details available as selectable text. Never communicate critical transaction information only through an image, color, animation, or audio cue.
7. Avoid introducing flashing content, unnecessary motion, inaccessible timeouts, or keyboard traps. Respect user preferences for reduced motion when motion is used.
8. Keep accessibility behavior intact when refactoring templates, JavaScript, styles, validation, or third-party components. Review the accessibility of embedded or integrated components as part of the change.

### Evidence for user-facing changes

In the pull request description, briefly state what changed and what accessibility checks were performed. Depending on the change, include:

- Keyboard checks, including focus order and visible focus.
- A screen-reader check when semantics, forms, dialogs, or dynamic updates are affected. Name the browser and assistive technology used, if tested.
- Checks at narrow viewport widths and with browser zoom or enlarged text.
- How labels, errors, status updates, and non-text alternatives are exposed.
- Any known limitation that remains, with a related issue where possible.

Do not claim that a screen-reader/browser combination or a standard is supported or passed unless it was actually tested. Screenshots or recordings can help explain a visual barrier, but they do not replace keyboard or assistive-technology checks.

### Automated checks

The current CI workflow runs the repository's Laravel verification command (`composer check`). The verification script checks conflict markers, PHP syntax, Composer validation, dependency audit, PHPUnit tests, and Laravel Pint on relevant PHP files. It does not currently document a dedicated automated accessibility audit or browser-based accessibility test suite.

Contributors should not treat a passing `composer check` as evidence that a page is accessible. Add appropriate automated accessibility checks when the project adopts and maintains them, and continue to perform manual checks for behavior that automated tools cannot reliably evaluate.

## Reporting accessibility issues

Please report barriers through the [Sanctum Scan GitHub Issues](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/issues) page. For a concern that includes private information or should not be public, email [hello@atlassanctum.org](mailto:hello@atlassanctum.org) instead.

You do not need to explain or disclose a disability to report an accessibility issue. Please share only the information needed to understand the barrier. Useful details include:

- The page or URL and the task you were trying to complete.
- What you expected to happen and what happened instead.
- The steps needed to reproduce the problem.
- Browser, operating system, device, and input method, if known.
- Assistive technology and version, if you are comfortable sharing it.
- Whether the issue prevents completion or whether you found a workaround.

Screenshots, recordings, or example text are optional. Please do not attach passwords, authentication tokens, payment credentials, private identity documents, or real customer transaction data. For suspected security vulnerabilities, use a private disclosure channel rather than a public issue.

### Severity

Maintainers may assign or adjust severity during triage. Reporters do not need to choose a level.

- **Blocker:** A person cannot access or complete a critical task, and there is no reasonable alternative. Example: a keyboard or screen-reader user cannot review or confirm an exchange, or cannot reach account recovery.
- **High:** A major task is possible only with substantial difficulty, assistance, or a fragile workaround. Example: a form gives errors that are not announced and cannot be identified reliably, or a key control has no accessible name.
- **Medium:** A barrier affects part of a task or causes repeated confusion, but a workable alternative exists. Example: a nonessential page section has a poor heading structure or instructions are difficult to understand.
- **Low:** A usability or accessibility improvement would make an experience clearer or more consistent but does not currently prevent task completion. Example: link text could be more descriptive or focus styling could be easier to see.

Severity reflects the impact on people and the importance of the affected task, not the perceived importance of a particular standard or technique.

### How we respond

Maintainers will review incoming reports, ask for clarification when necessary, and may reproduce the problem in an appropriate environment. We will aim to acknowledge reports within five working days. This is a target rather than a guaranteed service level; response time may vary with maintainer availability and the complexity or urgency of the issue.

Where possible, we will:

- Confirm whether the issue can be reproduced and identify its severity.
- Keep the reporter informed when the issue's status materially changes.
- Share a workaround when one is known, without treating it as a substitute for a fix.
- Link the report to a fix or follow-up issue when appropriate.
- Invite the reporter to verify the result, especially when the original barrier was identified through a particular assistive technology or setup.

Please avoid posting private details in a public issue. A maintainer may move sensitive discussion to email when needed.

## Ownership and maintenance

Accessibility is owned collectively by the Sanctum Scan maintainers under Atlas Sanctum. Maintainers are responsible for considering accessibility in product decisions, reviewing reported barriers, encouraging appropriate testing, and keeping this document accurate.

This document should be reviewed when major user journeys change and at least once a year. If accessibility ownership changes, repository maintainers should update this section and the reporting route so that reports continue to reach a responsible person or team.

## Supported environments

Sanctum Scan is being developed as a web application using Laravel-rendered views, Bootstrap-based front-end dependencies, and Vite for asset builds. The repository's current CI workflow verifies the application with PHP 8.3 and automated Laravel checks. These facts describe the development stack; they do not establish accessibility support for a particular browser or assistive-technology combination.

A formal browser, device, and assistive-technology support matrix has not yet been published. We have not documented a complete accessibility evaluation across desktop and mobile browsers, keyboard-only use, screen readers, voice control, switch access, or magnification tools. Contributors should state the exact environment they tested rather than implying broader support.

Our intended direction is to support current mainstream desktop and mobile browsers, keyboard and touch input, and commonly used assistive technologies. This remains a product goal until specific combinations have been tested and recorded.

## Known limitations

No repository-wide accessibility audit or complete list of verified barriers is currently documented. This means we cannot yet claim that the application has no accessibility issues.

The current repository is an existing Laravel QRPay application being evaluated and extended toward Sanctum Scan. Its templates and user journeys may not yet consistently meet the priorities described above. In particular, keyboard access, screen-reader behavior, contrast, zoom and reflow, form error announcements, and equivalent alternatives to QR-based interactions require ongoing review.

Please report specific barriers using the process above. When a limitation is confirmed, maintainers should document the affected page or task, any available workaround, and the issue tracking the work.

## Feedback and improvements

Suggestions that improve this accessibility statement or the project's accessibility practices are welcome. Open an issue in the [Sanctum Scan repository](https://github.com/ObiwanKenobee/qrpay-web-new-file-v5.7.0/issues) and use a clear title such as `Accessibility documentation feedback`.

For a barrier affecting your ability to use the application, follow **Reporting accessibility issues** above. We value reports from people with different access needs and experience levels, and we will treat them as useful product feedback—not as a burden or a request for someone to justify their needs.
