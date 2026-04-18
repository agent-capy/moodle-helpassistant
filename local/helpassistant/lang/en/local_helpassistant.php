<?php
// This file is part of Moodle - http://moodle.org/

/**
 * Strings for component 'local_helpassistant'.
 *
 * @package    local_helpassistant
 */

$string['pluginname'] = 'Help assistant local plugin';
$string['privacy:metadata'] = 'The local help assistant plugin does not store personal data by itself.';
$string['helpassistant:useassistant'] = 'Use the help assistant in course and activity pages';
$string['launch_assistant'] = 'Open help assistant';
$string['panel_title'] = 'Help assistant';
$string['close_panel'] = 'Close panel';
$string['send_message'] = 'Send';
$string['end_session'] = 'End session';
$string['end_session_resolve_prompt'] = 'Was your issue resolved?';
$string['end_session_resolved_yes'] = 'Resolved';
$string['end_session_resolved_no'] = 'Not resolved';
$string['end_session_cancel'] = 'Cancel';
$string['message_placeholder'] = 'Ask a question about this page...';
$string['waiting_response'] = 'Waiting for AI response...';
$string['history_empty'] = 'No messages yet. Start with a question.';
$string['session_ended'] = 'Session ended. Start a new message to begin again.';
$string['session_restored_empty'] = 'Previous session restored. No remaining visible messages.';
$string['session_unavailable_restart'] = 'Previous session is no longer available. Start a new message.';
$string['settings:enabled'] = 'Enable help assistant UI';
$string['settings:enabled_desc'] = 'When disabled, the local help assistant UI is hidden for all users.';
$string['settings:debugmode'] = 'Debug mode (show diagnostics for admins)';
$string['settings:debugmode_desc'] = 'When enabled, site administrators see debug diagnostics. The launcher is not forced as a bottom-right floating button.';

$string['settings:context_policy_heading'] = 'Context policy settings';
$string['settings:context_policy_heading_desc'] = 'Control which optional page context fields are sent to AI. Required fields are always ON and cannot be disabled.';
$string['settings:required_locked_heading'] = 'Required fields (fixed ON)';
$string['settings:required_pageurl'] = 'Page URL';
$string['settings:required_pagetype'] = 'Page type';
$string['settings:required_question'] = 'User question text';
$string['settings:required_identifiers'] = 'Course/module identifiers';
$string['settings:required_coursename'] = 'Course name';
$string['settings:required_displaylanguage'] = 'Display language';
$string['settings:required_isediting'] = 'Editing mode flag';
$string['settings:required_moodleversion'] = 'Moodle version';

$string['settings:ctx_pagetitle'] = 'Include page title';
$string['settings:ctx_pagetitle_desc'] = 'Send the current page title.';
$string['settings:ctx_maintext'] = 'Include main page text';
$string['settings:ctx_maintext_desc'] = 'Send structured page content JSON (menu/page DOM and links).';
$string['settings:ctx_page_content_dom_maxnodes'] = 'Page content DOM max nodes';
$string['settings:ctx_page_content_dom_maxnodes_desc'] = 'Maximum number of nodes allowed in page_content.dom_structure (0 = unlimited). menu_content is not limited.';
$string['settings:ctx_history'] = 'Include conversation history';
$string['settings:ctx_history_desc'] = 'Send recent chat turns with each request.';
$string['settings:ctx_history_max'] = 'Conversation history max turns';
$string['settings:ctx_history_max_desc'] = 'Maximum number of turns sent as history.';
$string['settings:ctx_userroles'] = 'Include user roles';
$string['settings:ctx_userroles_desc'] = 'Send requester role shortnames in the current course context.';
$string['settings:maxcontextchars'] = 'Global max context characters';
$string['settings:maxcontextchars_desc'] = 'Hard cap for all context text sent to AI.';

$string['metadata_page'] = 'Help assistant sessions';
$string['metadata_heading'] = 'Help assistant session metadata';
$string['metadata_desc'] = 'View and filter session metadata while message bodies remain deleted after closure/expiry policies.';
$string['metadata_filter_heading'] = 'Filters';
$string['metadata_date_from'] = 'Date from';
$string['metadata_date_to'] = 'Date to';
$string['metadata_userid'] = 'User ID';
$string['metadata_courseid'] = 'Course ID';
$string['metadata_resolved'] = 'Resolved status';
$string['metadata_resolved_all'] = 'All';
$string['metadata_resolved_yes'] = 'Resolved';
$string['metadata_resolved_no'] = 'Unresolved';
$string['metadata_resolved_unknown'] = 'Not stated';
$string['metadata_apply_filters'] = 'Apply filters';
$string['metadata_reset_filters'] = 'Reset';
$string['metadata_no_records'] = 'No sessions found for the current filter.';
$string['metadata_col_started'] = 'Started';
$string['metadata_col_closed'] = 'Closed';
$string['metadata_col_summary'] = 'Summary';
$string['metadata_col_resolved'] = 'Resolved';
$string['metadata_col_turncount'] = 'Turns';
$string['metadata_col_tokens'] = 'Tokens (in/out/total)';
$string['metadata_col_user'] = 'User';
$string['metadata_col_course'] = 'Course';
