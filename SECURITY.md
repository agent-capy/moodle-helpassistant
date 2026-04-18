# Security Policy

## Supported Status

This repository is currently in beta. Security fixes will be considered for the latest state of the default branch.

## Reporting a Vulnerability

If you believe you have found a security vulnerability, please do not disclose it in a public GitHub issue.

Use one of the following private channels instead:

1. Open a GitHub Security Advisory draft for this repository, if enabled.
2. If advisory workflow is not available yet, contact the repository maintainers through a private channel and include:
   - affected file or feature
   - reproduction steps
   - expected impact
   - any suggested mitigation

Please allow reasonable time for triage before public disclosure.

## Scope

Security-relevant areas currently include:

- API capability enforcement
- session/message deletion behavior
- AI provider error handling and diagnostics exposure
- context payload minimization and masking
- admin-only debug behavior

## Current Beta Notes

Because this project is still in beta, some security hardening tasks are still in progress:

- context minimization review
- CSRF/session-token verification review
- rate-limiting strategy
- operational logging and retry policy