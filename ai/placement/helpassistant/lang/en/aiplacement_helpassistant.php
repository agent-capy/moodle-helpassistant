<?php
// This file is part of Moodle - http://moodle.org/

/**
 * Strings for component 'aiplacement_helpassistant'.
 *
 * @package    aiplacement_helpassistant
 */

$string['pluginname'] = 'Help assistant AI placement';
$string['privacy:metadata'] = 'The Help assistant AI placement plugin stores conversation metadata for support guidance.';
$string['setting_provider_heading'] = 'AI provider configuration';
$string['setting_provider_heading_desc'] = 'This placement uses Moodle core AI provider routing. Configure provider, model, temperature, token limits, and action enablement in Site administration > General > AI > Manage AI providers.';

// Legacy strings retained for backward compatibility (no longer shown in settings).
$string['setting_model'] = 'Model';
$string['setting_model_desc'] = 'Default LLM model identifier used for requests.';
$string['setting_timeout'] = 'Request timeout';
$string['setting_timeout_desc'] = 'Maximum allowed request duration in seconds.';
$string['setting_maxcontextchars'] = 'Max context characters';
$string['setting_maxcontextchars_desc'] = 'Hard cap for context payload size before trimming.';
$string['setting_temperature'] = 'Temperature';
$string['setting_temperature_desc'] = 'Sampling temperature (0.0–2.0). Lower values produce more deterministic output.';
$string['setting_maxtokens'] = 'Max response tokens';
$string['setting_maxtokens_desc'] = 'Maximum number of tokens the model may generate per response.';
$string['task_cleanup_expired_sessions'] = 'Cleanup expired help assistant sessions';
$string['error_auth'] = 'Authentication failed. Please check the AI provider API key configuration.';
$string['error_rate_limit'] = 'AI provider rate limit exceeded. Please try again shortly.';
$string['error_server'] = 'The AI provider returned a server error. Please try again later.';
$string['error_timeout'] = 'The AI provider request timed out. Please try again.';
$string['error_input'] = 'The request could not be sent due to invalid or oversized input.';
$string['error_policy_required'] = 'AI usage policy must be accepted before using the help assistant.';
$string['error_policy_required_hint'] = 'Please open the AI policy prompt and accept it, then retry your message.';
$string['error_unknown'] = 'An unexpected error occurred communicating with the AI provider.';

// Context policy settings — headings.
$string['setting_ctx_required_heading'] = 'Required context fields (always sent)';
$string['setting_ctx_required_heading_desc'] = 'The following fields are always included in every request and cannot be disabled: page URL, page type, page type context (module ID/course ID), course name, display language, editing mode flag, Moodle version, and user question.';
$string['setting_ctx_optional_heading'] = 'Optional context fields';

// Context policy settings — optional toggles.
$string['setting_ctx_pagetitle'] = 'Include page title';
$string['setting_ctx_pagetitle_desc'] = 'Send the current page title to the AI model.';
$string['setting_ctx_maintext'] = 'Include main page text';
$string['setting_ctx_maintext_desc'] = 'Send structured page content JSON (menu/page DOM and links) of the current page.';
$string['setting_ctx_page_content_dom_maxnodes'] = 'Page content DOM max nodes';
$string['setting_ctx_page_content_dom_maxnodes_desc'] = 'Maximum number of nodes allowed in page_content.dom_structure after server-side parsing (0 = unlimited). menu_content is not limited by this setting.';
$string['setting_ctx_history'] = 'Include conversation history';
$string['setting_ctx_history_desc'] = 'Send recent conversation turns to the AI model to maintain context across messages.';
$string['setting_ctx_history_max'] = 'History turn limit';
$string['setting_ctx_history_max_desc'] = 'Maximum number of recent turns to include in the history field (0 = unlimited).';
$string['setting_ctx_userroles'] = 'Include user roles';
$string['setting_ctx_userroles_desc'] = 'Send the requesting user\'s role shortnames in the current course context.';

// Session-related strings.
$string['session_not_found'] = 'The requested help assistant session was not found or is no longer active.';
$string['session_already_closed'] = 'This help assistant session has already been closed.';
$string['session_closed'] = 'The help assistant session has been closed successfully.';

// Audit event names.
$string['event_session_closed']  = 'Help assistant session closed by user';
$string['event_session_expired'] = 'Help assistant session expired (24h inactivity)';
