# local_helpassistant

Local plugin for Moodle that provides the Help Assistant UI and admin controls for the `aiplacement_helpassistant` backend.

## Overview

This plugin is responsible for:

- Showing the help-assistant launcher only on allowed pages and for allowed users
- Rendering the chat panel UI (send, history, end session)
- Persisting `session_id` across page navigation (localStorage)
- Collecting structured page context JSON (`maintext`) from DOM
- Providing admin UI for context ON/OFF policy settings
- Providing an admin metadata screen for session records and filtering

The AI generation and session storage APIs are implemented in:

- `ai/placement/helpassistant`

## Implemented Scope (T8-T13)

- T8: Local plugin skeleton + capability
- T9: Display control + launcher icon
- T10: Chat UI (history/input/send/end)
- T11: Cross-page session restore
- T12: Admin context ON/OFF settings UI
- T13: Admin metadata list screen with filters

## Capability

Defined in `db/access.php`:

- `local/helpassistant:useassistant`

Default allowed archetypes:

- `manager`
- `editingteacher`
- `teacher`

## Display Rules

Launcher is shown only when all conditions are true:

- Plugin setting `local_helpassistant/enabled` is enabled
- User is logged in and not guest
- Page context is `context_course` or `context_module`
- User has `local/helpassistant:useassistant` in current context

Debug override:

- When `local_helpassistant/debugmode` is enabled, site admins (`moodle/site:config`) can force launcher visibility for troubleshooting.

Implementation: `classes/hook_callbacks.php`

Note:

- UI display checks are not the final authorization boundary.
- Final authorization is enforced by placement Web APIs (`aiplacement_helpassistant_*`) via capability checks.

## Context Payload (Current)

Frontend sends `context_data` with:

- `pageurl`
- `pagetype`
- `pagetitle`
- `isediting`
- `displaylanguage`
- `maintext` (JSON string)

`maintext` is a structured JSON payload with this shape:

- `menu_content.dom_structure`
- `links[]` (`text`, `url`, `module`)
- `page_content.dom_structure`

Key behavior in current implementation:

- Raw HTML (`htmlfragment`) is no longer sent.
- `sesskey` is stripped from URLs before sending.
- `span` tags are flattened from emitted DOM structure nodes.
- In `DEBUG_DEVELOPER`, a page overlay can show the outgoing `[PAGE TEXT]` payload.
- Backend (`aiplacement_helpassistant`) applies server-side limit for `page_content.dom_structure` nodes via setting `ctx_page_content_dom_maxnodes` (default `300`).

## Hook Registration (Moodle 4.4+)

Registered in `db/hooks.php` with explicit priority `100`:

- `\core\hook\output\before_standard_footer_html` (Moodle 4.4-5.0)
- `\core\hook\output\before_footer_html_generation` (Moodle 5.1+)

Both callbacks route to a shared injection flow and use a static guard to avoid double injection in one request.

## Recent Status (2026-04-16)

- Launcher non-display issue was traced to display gating logic (formerly centered around `is_display_allowed()` behavior).
- Display conditions are now evaluated inline in `hook_callbacks::inject()` for clearer runtime behavior.
- Debug mode shows a small admin-only diagnostic badge (context/enabled/capability/show) to speed up troubleshooting.

## Admin Settings

Path:

- Site administration -> Plugins -> Local plugins -> Help assistant local plugin

Includes:

- UI enable/disable toggle (`local_helpassistant/enabled`)
- Debug mode toggle (`local_helpassistant/debugmode`)
- Context policy settings section
  - Required fields: fixed ON (displayed as disabled)
  - Optional fields: editable ON/OFF and limits

Context-policy values are stored using `aiplacement_helpassistant/*` config keys so they are directly consumed by placement `context_builder`.

Current mirrored placement policy keys include:

- `aiplacement_helpassistant/ctx_pagetitle`
- `aiplacement_helpassistant/ctx_maintext`
- `aiplacement_helpassistant/ctx_page_content_dom_maxnodes`
- `aiplacement_helpassistant/ctx_history`
- `aiplacement_helpassistant/ctx_history_max`
- `aiplacement_helpassistant/ctx_userroles`
- `aiplacement_helpassistant/maxcontextchars`

## Metadata Admin Page

Path:

- Site administration -> Plugins -> Local plugins -> Help assistant sessions

Page file:

- `metadata.php`

Data source:

- `aiplacement_helpassistant_session`

Available filters:

- Date from / date to
- User ID
- Course ID
- Resolved status (all/resolved/unresolved/not stated)

## Frontend Notes

Main UI assets:

- Template: `templates/launcher.mustache`
- Styles: `styles.css`

API methods used:

- `aiplacement_helpassistant_send_message`
- `aiplacement_helpassistant_get_history`
- `aiplacement_helpassistant_end_session`

Backend response handling:

- Uses `error_type` for failure classification.
- In debug mode, displays additional hints from backend `debug_diagnostics` when present.
- Handles `policy_required` by showing policy acceptance guidance before retry.

Prompt/context compatibility notes:

- Placement side now expects structured `[PAGE TEXT]` JSON in `maintext`.
- `[PAGE HTML]` section is no longer generated.

Session persistence:

- Stored in browser localStorage per course

## File Structure

```
local/helpassistant/
  classes/
    hook_callbacks.php
  db/
    access.php
    hooks.php
  lang/
    en/
      local_helpassistant.php
  templates/
    launcher.mustache
  metadata.php
  settings.php
  styles.css
  version.php
  README.md
```

## Dependencies

Requires:

- Moodle 5.0+ (developed against 5.1 baseline)
- `aiplacement_helpassistant` plugin installed and enabled

## Known Limitations

- Chat UI is currently inline JS in mustache template (can be migrated to AMD module later)
- Metadata page currently limits list result size to 500 records
- Filtering currently uses numeric user/course IDs (not autocomplete selectors)

## Last Updated

- 2026-04-17
