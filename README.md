# Moodle Help Assistant for Moodle

Beta repository for a Moodle help-assistant feature composed of two plugins:

- `ai/placement/helpassistant`
- `local/helpassistant`

This repository is intended for early evaluation, integration testing, and collaborative development. It is not yet a general-availability release.

## Status

- Release stage: beta
- Target Moodle version: 5.0+ (development baseline: 5.1)
- Current phase: T14 integration testing in progress

Implemented so far:

- AI placement backend
- local UI and admin screens
- session persistence and deletion policy
- metadata screen for administrators
- automated unit tests and selected API guard tests

Still in progress before a stable public release:

- end-to-end integration verification in a Moodle environment
- security and operational hardening
- large-context performance verification

## Repository Layout

This repository is split into two Moodle plugins.

### 1. AI placement plugin

Path:

- `ai/placement/helpassistant`

Responsibilities:

- AI provider integration through Moodle core AI
- context payload construction
- conversation session persistence
- Web API endpoints for send/history/end
- scheduled cleanup for expired sessions

Detailed plugin documentation:

- `ai/placement/helpassistant/README.md`

### 2. Local plugin

Path:

- `local/helpassistant`

Responsibilities:

- launcher visibility and page injection
- chat UI and cross-page session restore
- admin configuration UI
- metadata browsing screen

Detailed plugin documentation:

- `local/helpassistant/README.md`

## Installation

Install both plugins into a Moodle source tree using their Moodle plugin paths:

```text
{moodle-root}/ai/placement/helpassistant
{moodle-root}/local/helpassistant
```

Then:

1. Visit Moodle site administration to trigger plugin installation.
2. Configure Moodle AI providers in `Site administration > General > AI > Manage AI providers`.
3. Enable and configure the local plugin in `Site administration > Plugins > Local plugins > Help assistant local plugin`.
4. Grant `local/helpassistant:useassistant` to the intended roles.

## Beta Scope

This beta is suitable for:

- internal evaluation
- integration testing in Moodle 5.1 environments
- UX review and admin workflow review
- API and policy behavior verification

This beta is not yet presented as production-ready because:

- T14 integration testing is still being completed
- T15 security and performance hardening is not complete
- large-context performance verification remains open

## Known Beta Limitations

- Some acceptance criteria are implemented but still awaiting final integrated verification in Moodle.
- Performance for large page-context payloads has not yet been verified in a full Moodle environment.
- Security and operational safeguards such as rate-limiting and retry policy are still being finalized.

## Documentation

- Product/specification: `SPECIFICATION.md`
- Implementation tracking: `IMPLEMENTATION_TASKS.md`
- Development tickets: `DEVELOPMENT_TICKETS.md`
- Beta release notes: `BETA_RELEASE.md`

## Security

Please do not open public issues for undisclosed security problems. See `SECURITY.md` for the reporting process.

## License

This repository is distributed under the GNU General Public License v3.0 or later. See `LICENSE`.