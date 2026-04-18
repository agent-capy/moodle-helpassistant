# Beta Release Notes

## Release Intent

This repository can be published as a beta for early adopters, reviewers, and collaborators.

Recommended label:

- `v0.x beta`

Recommended visibility statement:

- feature-complete for core flows
- still under integration, security, and performance validation

## Included in Beta

- AI placement backend and Web APIs
- Help assistant local UI
- cross-page session restore
- admin context settings
- metadata screen for administrators
- automated unit tests
- automated guard tests for selected API failure and policy scenarios

## Not Yet Declared Stable

- T14 full integration testing in Moodle 5.1 is still in progress
- T15 security and performance tuning is not complete
- T16 final release documentation is not complete

## Beta Publishing Checklist

- [x] Root `README.md` added
- [x] `LICENSE` added
- [x] `SECURITY.md` added
- [x] `.gitignore` added
- [x] Plugin-level README files present
- [x] No obvious secrets found in workspace scan
- [ ] T14 integrated Moodle verification completed
- [ ] Large-context performance check completed
- [ ] Release/GA-known issues reviewed and confirmed

## Suggested GitHub Release Description

This beta provides the initial public version of the Moodle Help Assistant feature set. The repository includes both the AI placement backend and the local UI/admin plugin. Core functionality is implemented, but full Moodle integration validation and final security/performance hardening are still in progress.

Use this release for evaluation and feedback, not yet as a production-ready drop-in release.

## Recommended Repository Topics

- moodle
- moodle-plugin
- ai
- llm
- education
- teacher-tools