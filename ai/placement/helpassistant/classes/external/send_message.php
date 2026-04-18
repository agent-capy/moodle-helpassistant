<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace aiplacement_helpassistant\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use aiplacement_helpassistant\ai_client;
use aiplacement_helpassistant\ai_error;
use aiplacement_helpassistant\policy_checker;
use aiplacement_helpassistant\context_builder;
use aiplacement_helpassistant\manager;
use aiplacement_helpassistant\session_service;
use aiplacement_helpassistant\session_status;

/**
 * External function: send a user message and receive the AI reply.
 *
 * If session_id is 0 a new session is created automatically.
 *
 * @package    aiplacement_helpassistant
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class send_message extends external_api {

    /**
     * Parameter definition.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'session_id' => new external_value(
                PARAM_INT,
                'Existing session id, or 0 to start a new session.',
                VALUE_REQUIRED
            ),
            'courseid' => new external_value(
                PARAM_INT,
                'Course id of the current page.',
                VALUE_REQUIRED
            ),
            'moduleid' => new external_value(
                PARAM_INT,
                'Course-module id (0 when context is course-level).',
                VALUE_DEFAULT,
                0
            ),
            'message' => new external_value(
                PARAM_TEXT,
                'The user question text.',
                VALUE_REQUIRED
            ),
            'context_data' => new external_single_structure(
                [
                    'pageurl'      => new external_value(PARAM_URL,  'Current page URL.',        VALUE_REQUIRED),
                    'pagetype'     => new external_value(PARAM_TEXT, 'Moodle page type string.', VALUE_REQUIRED),
                    'pagetitle'    => new external_value(PARAM_TEXT, 'Page title.',              VALUE_DEFAULT, ''),
                    'isediting'    => new external_value(PARAM_BOOL, 'Whether the page is in editing mode.', VALUE_DEFAULT, false),
                    'displaylanguage' => new external_value(PARAM_TEXT, 'Current display language code.', VALUE_DEFAULT, ''),
                    'maintext'     => new external_value(PARAM_RAW,  'Structured page-content JSON.', VALUE_DEFAULT, ''),
                ],
                'Optional context fields supplied by the client.',
                VALUE_DEFAULT,
                []
            ),
        ]);
    }

    /**
     * Return value definition.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'session_id'    => new external_value(PARAM_INT,  'Session id (new or existing).'),
            'reply'         => new external_value(PARAM_RAW,  'Assistant reply text; empty string on error.'),
            'success'       => new external_value(PARAM_BOOL, 'Whether the AI call succeeded.'),
            'error_type'    => new external_value(PARAM_TEXT, 'Error type key or empty string on success.'),
            'error_message' => new external_value(PARAM_TEXT, 'Human-readable error detail or empty string.'),
            'debug_diagnostics' => new external_value(
                PARAM_RAW,
                'Optional debug diagnostics as JSON; empty string on success or when unavailable.',
                VALUE_DEFAULT,
                ''
            ),
        ]);
    }

    /**
     * Execute the function.
     *
     * @param int    $session_id
     * @param int    $courseid
     * @param int    $moduleid
     * @param string $message
     * @param array  $context_data
     * @return array
     */
    public static function execute(
        int $session_id,
        int $courseid,
        int $moduleid,
        string $message,
        array $context_data = []
    ): array {
        global $USER, $CFG;

        // Validate and clean parameters.
        [
            'session_id'   => $session_id,
            'courseid'     => $courseid,
            'moduleid'     => $moduleid,
            'message'      => $message,
            'context_data' => $context_data,
        ] = self::validate_parameters(self::execute_parameters(), [
            'session_id'   => $session_id,
            'courseid'     => $courseid,
            'moduleid'     => $moduleid,
            'message'      => $message,
            'context_data' => $context_data,
        ]);

        // Permission and context validation.
        $coursecontext = \context_course::instance($courseid);
        self::validate_context($coursecontext);
        require_login($courseid);
        require_capability('local/helpassistant:useassistant', $coursecontext);

        $userid = (int)$USER->id;

        if (!policy_checker::is_policy_accepted($userid)) {
            $showdebugdiagnostics = has_capability('moodle/site:config', \context_system::instance())
                && (bool)get_config('local_helpassistant', 'debugmode');

            return [
                'session_id' => 0,
                'reply' => '',
                'success' => false,
                'error_type' => ai_error::POLICY_REQUIRED,
                'error_message' => get_string('error_policy_required', 'aiplacement_helpassistant')
                    . ' '
                    . get_string('error_policy_required_hint', 'aiplacement_helpassistant'),
                'debug_diagnostics' => $showdebugdiagnostics
                    ? json_encode([
                        'reason' => ai_error::POLICY_REQUIRED,
                    ], JSON_UNESCAPED_UNICODE)
                    : '',
            ];
        }

        $service = new session_service();

        // Resolve or create session.
        if ($session_id > 0) {
            $session = $service->get_active_session($session_id, $userid);
            if ($session === null) {
                // Session not found or not owned by user — start fresh.
                $session = $service->start_session($userid, $courseid, $moduleid ?: null);
            }
        } else {
            $session = $service->start_session($userid, $courseid, $moduleid ?: null);
        }

        $session_id = (int)$session->id;

        // Persist the user message.
        $service->add_user_message($session_id, $message);

        // Build history for optional context.
        $history = array_map(fn($m) => ['role' => $m->role, 'content' => $m->body], $service->get_history($session_id));

        // Build context payload.
        $moodleversion = '';
        if (!empty($CFG->release)) {
            $moodleversion = (string)$CFG->release;
        } else if (!empty($CFG->version)) {
            $moodleversion = (string)$CFG->version;
        }

        $course = get_course($courseid);
        $coursename = format_string($course->fullname, true, ['context' => $coursecontext]);

        $required = [
            'pageurl'    => $context_data['pageurl']  ?? '',
            'pagetype'   => $context_data['pagetype'] ?? '',
            'courseid'   => $courseid,
            'coursename' => $coursename,
            'isediting'  => !empty($context_data['isediting']),
            'displaylanguage' => $context_data['displaylanguage'] ?? '',
            'moduleid'   => $moduleid,
            'moodleversion' => $moodleversion,
        ];
        $optional = [
            'pagetitle'    => $context_data['pagetitle']    ?? '',
            'maintext'     => $context_data['maintext']     ?? '',
            'history'      => $history,
            'userroles'    => self::get_user_role_shortnames($userid, $coursecontext),
        ];

        $mgr = new manager();
        $payload = $mgr->build_payload($required, $message, $optional);

        // Serialise payload to a prompt string.
        $prompt = self::payload_to_prompt($payload);

        // Call AI provider.
        $client = new ai_client($coursecontext, $userid);
        $response = $client->send($prompt);

        if ($response->success) {
            $service->add_assistant_message(
                $session_id,
                $response->content,
                $response->tokensinput,
                $response->tokensoutput
            );
        }

        $showdebugdiagnostics = has_capability('moodle/site:config', \context_system::instance())
            && (bool)get_config('local_helpassistant', 'debugmode');

        return [
            'session_id'    => $session_id,
            'reply'         => $response->success ? $response->content : '',
            'success'       => $response->success,
            'error_type'    => $response->errortype    ?? '',
            'error_message' => $response->errormessage ?? '',
            'debug_diagnostics' => ($showdebugdiagnostics && !empty($response->diagnostics))
                ? json_encode($response->diagnostics, JSON_UNESCAPED_UNICODE)
                : '',
        ];
    }

    // -----------------------------------------------------------------------
    // Private helpers
    // -----------------------------------------------------------------------

    /**
     * Serialise the context payload array into a plain-text prompt string.
     *
     * The format is intentionally simple; prompt engineering can be improved
     * without changing the external API contract.
     *
     * @param array $payload
     * @return string
     */
    private static function payload_to_prompt(array $payload): string {
        $ctx = $payload['context'] ?? [];
        $lines = [];

        $lines[] = '[CONTEXT]';
        if (!empty($ctx['pageurl']))   { $lines[] = 'Page URL: ' . $ctx['pageurl']; }
        if (!empty($ctx['pagetype']))  { $lines[] = 'Page type: ' . $ctx['pagetype']; }
        if (!empty($ctx['displaylanguage'])) { $lines[] = 'Display language: ' . $ctx['displaylanguage']; }
        if (!empty($ctx['courseid']))  { $lines[] = 'Course ID: ' . $ctx['courseid']; }
        if (!empty($ctx['coursename'])) { $lines[] = 'Course name: ' . $ctx['coursename']; }
        $lines[] = 'Editing mode: ' . (!empty($ctx['isediting']) ? 'on' : 'off');
        if (!empty($ctx['moduleid']))  { $lines[] = 'Module ID: ' . $ctx['moduleid']; }
        if (!empty($ctx['moodleversion'])) { $lines[] = 'Moodle version: ' . $ctx['moodleversion']; }
        if (!empty($ctx['pagetitle'])) { $lines[] = 'Title: ' . $ctx['pagetitle']; }
        if (!empty($ctx['userroles'])) { $lines[] = 'Roles: ' . implode(', ', $ctx['userroles']); }

        if (!empty($ctx['maintext'])) {
            $lines[] = '';
            $lines[] = '[PAGE TEXT]';
            $lines[] = 'Format: JSON { menu_content: { dom_structure: [...] }, links: [{ text, url, module? }], page_content: { dom_structure: [...] } }';
            $lines[] = $ctx['maintext'];
        }

        if (!empty($ctx['history'])) {
            $lines[] = '';
            $lines[] = '[CONVERSATION HISTORY]';
            foreach ($ctx['history'] as $turn) {
                $role = strtoupper($turn['role'] ?? 'user');
                $lines[] = $role . ': ' . ($turn['content'] ?? '');
            }
        }

        $lines[] = '';
        $lines[] = '[QUESTION]';
        $lines[] = $payload['question'] ?? '';

        return implode("\n", $lines);
    }

    /**
     * Retrieve role shortnames for a user in the given context.
     *
     * @param int      $userid
     * @param \context $context
     * @return string[]
     */
    private static function get_user_role_shortnames(int $userid, \context $context): array {
        $roles = get_user_roles($context, $userid, false);
        return array_values(array_map(fn($r) => $r->shortname, $roles));
    }
}
