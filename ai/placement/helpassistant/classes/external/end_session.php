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
use aiplacement_helpassistant\session_service;

/**
 * External function: close a help assistant session.
 *
 * Marks the session as closed, stores the resolved flag and an optional
 * summary, and deletes all message bodies. Metadata is preserved for
 * admin reporting.
 *
 * @package    aiplacement_helpassistant
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class end_session extends external_api {

    /**
     * Parameter definition.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'session_id' => new external_value(
                PARAM_INT,
                'Session id to close.',
                VALUE_REQUIRED
            ),
            'courseid' => new external_value(
                PARAM_INT,
                'Course id (used for context validation).',
                VALUE_REQUIRED
            ),
            'resolved' => new external_value(
                PARAM_INT,
                '1 = resolved, 0 = unresolved, -1 = not stated.',
                VALUE_DEFAULT,
                -1
            ),
            'summary' => new external_value(
                PARAM_TEXT,
                'Short description of the inquiry (stored as metadata).',
                VALUE_DEFAULT,
                ''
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
            'success' => new external_value(PARAM_BOOL, 'True when the session was closed successfully.'),
            'message' => new external_value(PARAM_TEXT, 'Human-readable status message.'),
        ]);
    }

    /**
     * Execute the function.
     *
     * @param int    $session_id
     * @param int    $courseid
     * @param int    $resolved   1 = resolved, 0 = unresolved, -1 = not stated.
     * @param string $summary
     * @return array
     */
    public static function execute(int $session_id, int $courseid, int $resolved = -1, string $summary = ''): array {
        global $USER;

        [
            'session_id' => $session_id,
            'courseid'   => $courseid,
            'resolved'   => $resolved,
            'summary'    => $summary,
        ] = self::validate_parameters(self::execute_parameters(), [
            'session_id' => $session_id,
            'courseid'   => $courseid,
            'resolved'   => $resolved,
            'summary'    => $summary,
        ]);

        $coursecontext = \context_course::instance($courseid);
        self::validate_context($coursecontext);
        require_login($courseid);
        require_capability('local/helpassistant:useassistant', $coursecontext);

        $userid  = (int)$USER->id;
        $service = new session_service();

        // Map the integer flag to bool|null.
        $resolvedflag = match($resolved) {
            1  => true,
            0  => false,
            default => null,
        };

        $closed = $service->close_session($session_id, $userid, $resolvedflag, $summary);

        return [
            'success' => $closed,
            'message' => $closed
                ? get_string('session_closed', 'aiplacement_helpassistant')
                : get_string('session_not_found', 'aiplacement_helpassistant'),
        ];
    }
}
