# aiplacement_helpassistant

Moodle AI placement plugin that provides a context-aware help assistant chat interface for teachers. Built for Moodle 5.0+ (development baseline 5.1).

## Features
- Sends teacher questions to an LLM via Moodle's core AI provider framework
- Assembles context payloads from required and optional page fields (configurable per admin)
- Persists conversation sessions across page navigations
- Deletes message bodies on session close or after 24 hours of inactivity; preserves metadata for admin reporting
- Fires Moodle logstore events for audit trail on session close/expiry
- Enforces API capability checks (`local/helpassistant:useassistant`) at service boundary
- Returns actionable error types for provider/action/policy troubleshooting
- Enforces Moodle AI policy acceptance before allowing message send

## File structure

```
aiplacement_helpassistant/
├── classes/
│   ├── ai_client.php          # Moodle AI provider call wrapper
│   ├── ai_error.php           # Error type constants + HTTP status classifier
│   ├── ai_response.php        # Value object for AI call results (ok/fail)
│   ├── action_resolver.php    # Shared action/provider availability resolver
│   ├── policy_checker.php     # AI policy acceptance helper (core_ai manager)
│   ├── context_builder.php    # Assembles required + optional LLM context payload
│   ├── manager.php            # Orchestrates context building and AI calls
│   ├── session_service.php    # Session/message persistence, token aggregation
│   ├── session_status.php     # Status constants (ACTIVE / CLOSED / EXPIRED)
│   ├── event/
│   │   ├── session_closed.php   # Logstore event: user-initiated close
│   │   └── session_expired.php  # Logstore event: 24h auto-expiry
│   ├── external/
│   │   ├── send_message.php   # Web service: send message, get AI reply
│   │   ├── get_history.php    # Web service: retrieve conversation history
│   │   └── end_session.php    # Web service: close session
│   └── task/
│       └── cleanup_expired_sessions.php  # Scheduled task: 24h expiry
├── db/
│   ├── install.xml            # DB schema (session + message tables)
│   ├── services.php           # Web service function registration
│   ├── tasks.php              # Scheduled task registration
│   └── upgrade.php            # Upgrade steps skeleton
├── lang/en/
│   └── aiplacement_helpassistant.php
├── tests/
│   ├── ai_error_test.php      # Unit tests: error classification, ai_response value object
│   ├── context_builder_test.php # Unit tests: payload assembly, sanitisation, truncation
│   └── session_service_test.php # Unit tests: session lifecycle, deletion policy, aggregation
├── phpunit.xml
├── settings.php
└── version.php
```

## Database tables

| Table | Purpose |
|---|---|
| `aiplacement_helpassistant_session` | Session metadata: user, course, status, resolved flag, turn/token counts, summary |
| `aiplacement_helpassistant_message` | Per-message rows: role, body (nullable), bodydeleted flag, token counts |

## Admin settings

| Setting | Default | Description |
|---|---|---|
| `model` | `gpt-4.1-mini` | LLM model identifier |
| `temperature` | `0.7` | Sampling temperature |
| `maxtokens` | `2048` | Max response tokens |
| `timeout` | `30s` | Request timeout |
| `maxcontextchars` | `12000` | Global character cap applied to all context fields |
| `ctx_pagetitle` | ON | Include page title |
| `ctx_maintext` | ON | Include structured page-content JSON |
| `ctx_page_content_dom_maxnodes` | `300` | Max nodes allowed in `page_content.dom_structure` (menu content is not limited) |
| `ctx_history` | ON | Include conversation history |
| `ctx_history_max` | `10` | Max history turns |
| `ctx_userroles` | ON | Include user role shortnames |

## Web service API

| Function | Type | Description |
|---|---|---|
| `aiplacement_helpassistant_send_message` | write | Send a message; creates session automatically when `session_id=0` |
| `aiplacement_helpassistant_get_history` | read | Return non-deleted messages for a session |
| `aiplacement_helpassistant_end_session` | write | Close a session (resolved/unresolved/not-stated + optional summary) |

All functions require:

- logged-in user
- `local/helpassistant:useassistant` capability in the target course context

The `send_message` response now includes optional `debug_diagnostics` (JSON string), returned only for site admins when `local_helpassistant/debugmode` is enabled.

## Error types

`error_type` may return:

- `auth`
- `rate_limit`
- `server`
- `timeout`
- `input`
- `action_class_missing`
- `provider_not_configured`
- `provider_di_unavailable`
- `policy_required`
- `unknown`

## Troubleshooting flow

1. Confirm user capability in the course context (`local/helpassistant:useassistant`).
2. If `policy_required`, complete Moodle AI policy acceptance and retry.
3. If `provider_not_configured`, configure enabled provider/action in `admin/ai.php`.
4. Enable local debug mode and retry as site admin to inspect `debug_diagnostics`.
5. If `provider_di_unavailable`, retry after cache/upgrade completion.

## Running tests

```bash
# From Moodle root
vendor/bin/phpunit --testsuite aiplacement_helpassistant \
    --configuration ai/placement/helpassistant/phpunit.xml
```

## Implementation status

| Ticket | Description | Status |
|---|---|---|
| T1 | Plugin skeleton | ✅ Done |
| T2 | AI provider adapter | ✅ Done |
| T3 | Context policy engine | ✅ Done |
| T4 | Session persistence | ✅ Done |
| T5 | Chat API (send/history/end) | ✅ Done |
| T6 | Deletion policy + audit log | ✅ Done |
| T7 | Unit tests | ✅ Done |
| T8 | local plugin skeleton (Epic 2) | ✅ Done |
| T9 | Display control + launcher | ✅ Done |
| T10 | Chat UI | ✅ Done |
| T11 | Cross-page session restore | ✅ Done |
| T12 | Admin context settings | ✅ Done |
| T13 | Metadata admin screen | ✅ Done |
| T14 | Integration testing | ▶ In progress |
| T15 | Security/performance tuning | TODO |
| T16 | Release preparation | TODO |
