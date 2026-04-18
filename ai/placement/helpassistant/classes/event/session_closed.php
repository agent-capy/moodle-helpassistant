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

namespace aiplacement_helpassistant\event;

defined('MOODLE_INTERNAL') || die();

/**
 * Event fired when a user explicitly closes a help assistant session.
 *
 * This event is written to the Moodle logstore and serves as the audit trail
 * for explicit session terminations (A6-4).
 *
 * Required data keys:
 *  - objectid  : session id
 *  - userid    : user who owned / closed the session
 *  - contextid : context_course id for the session's course
 *
 * Optional other keys (passed via $data['other']):
 *  - courseid    : int
 *  - resolved    : int|null  (1 = resolved, 0 = unresolved, null = not stated)
 *  - turncount   : int
 *  - tokensinput : int
 *  - tokensoutput: int
 *
 * @package    aiplacement_helpassistant
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class session_closed extends \core\event\base {

    /**
     * Initialise event properties.
     */
    protected function init(): void {
        $this->data['objecttable'] = 'aiplacement_helpassistant_session';
        $this->data['crud']        = 'u';
        $this->data['edulevel']    = self::LEVEL_PARTICIPATING;
    }

    /**
     * Return the localised event name shown in reports.
     *
     * @return string
     */
    public static function get_name(): string {
        return get_string('event_session_closed', 'aiplacement_helpassistant');
    }

    /**
     * Return a human-readable description of what happened.
     *
     * @return string
     */
    public function get_description(): string {
        $other     = $this->other ?? [];
        $resolved  = $other['resolved'] ?? null;
        $turncount = $other['turncount'] ?? 0;

        $resolvedtext = match((string)$resolved) {
            '1'     => 'resolved',
            '0'     => 'unresolved',
            default => 'not stated',
        };

        return "User {$this->userid} closed help assistant session {$this->objectid} "
             . "({$resolvedtext}, {$turncount} turn(s)). Message bodies deleted.";
    }

    /**
     * Validate the data passed to create().
     */
    protected function validate_data(): void {
        parent::validate_data();

        if (empty($this->objectid)) {
            throw new \coding_exception('objectid (session id) must be set.');
        }
    }
}
