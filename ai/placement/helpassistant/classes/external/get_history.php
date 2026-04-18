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
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use aiplacement_helpassistant\session_service;

/**
 * External function: retrieve the conversation history for a session.
 *
 * Only non-deleted messages are returned.
 *
 * @package    aiplacement_helpassistant
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_history extends external_api {

    /**
     * Parameter definition.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'session_id' => new external_value(
                PARAM_INT,
                'Session id to retrieve history for.',
                VALUE_REQUIRED
            ),
            'courseid' => new external_value(
                PARAM_INT,
                'Course id (used for context validation).',
                VALUE_REQUIRED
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
            'session_id' => new external_value(PARAM_INT,  'Session id.'),
            'messages'   => new external_multiple_structure(
                new external_single_structure([
                    'id'          => new external_value(PARAM_INT,  'Message id.'),
                    'role'        => new external_value(PARAM_TEXT, '"user" or "assistant".'),
                    'body'        => new external_value(PARAM_RAW,  'Message text.'),
                    'timecreated' => new external_value(PARAM_INT,  'Unix timestamp.'),
                ])
            ),
        ]);
    }

    /**
     * Execute the function.
     *
     * @param int $session_id
     * @param int $courseid
     * @return array
     */
    public static function execute(int $session_id, int $courseid): array {
        global $USER;

        ['session_id' => $session_id, 'courseid' => $courseid] =
            self::validate_parameters(self::execute_parameters(), [
                'session_id' => $session_id,
                'courseid'   => $courseid,
            ]);

        $coursecontext = \context_course::instance($courseid);
        self::validate_context($coursecontext);
        require_login($courseid);
        require_capability('local/helpassistant:useassistant', $coursecontext);

        $userid  = (int)$USER->id;
        $service = new session_service();

        // Verify the session exists and belongs to this user (active or not).
        $session = $service->get_session($session_id);
        if ($session === null || (int)$session->userid !== $userid) {
            throw new \moodle_exception('session_not_found', 'aiplacement_helpassistant');
        }

        $messages = array_map(fn($m) => [
            'id'          => (int)$m->id,
            'role'        => $m->role,
            'body'        => $m->body ?? '',
            'timecreated' => (int)$m->timecreated,
        ], $service->get_history($session_id));

        return [
            'session_id' => $session_id,
            'messages'   => $messages,
        ];
    }
}
