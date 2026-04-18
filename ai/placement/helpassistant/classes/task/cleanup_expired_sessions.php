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

namespace aiplacement_helpassistant\task;

defined('MOODLE_INTERNAL') || die();

use aiplacement_helpassistant\session_service;
use aiplacement_helpassistant\session_status;

/**
 * Scheduled task: delete message bodies from sessions inactive for 24+ hours.
 *
 * Sessions that were never explicitly closed but whose last activity was more
 * than 24 hours ago are marked as EXPIRED and their message bodies are nulled.
 * The session row and all message rows are retained for admin reporting.
 *
 * @package    aiplacement_helpassistant
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cleanup_expired_sessions extends \core\task\scheduled_task {
    private const TBL_SESSION = 'aiplacement_helpassistant_session';

    /** Sessions inactive longer than this many seconds are considered expired. */
    private const EXPIRY_SECONDS = 86400; // 24 hours.

    /**
     * @return string
     */
    public function get_name(): string {
        return get_string('task_cleanup_expired_sessions', 'aiplacement_helpassistant');
    }

    /**
     * Expire and clean up stale active sessions.
     *
     * 1. Find all ACTIVE sessions whose timemodified is older than 24 hours.
     * 2. For each: delete message bodies, mark session as EXPIRED, record timeclosed.
     */
    public function execute(): void {
        global $DB;

        $cutoff = time() - self::EXPIRY_SECONDS;
        $service = new session_service();

        // Fetch full rows so we can build audit events with user/course metadata.
        $sessions = $DB->get_records_select(
            self::TBL_SESSION,
            'status = :active AND timemodified < :cutoff',
            ['active' => session_status::ACTIVE, 'cutoff' => $cutoff]
        );

        if (empty($sessions)) {
            mtrace('aiplacement_helpassistant cleanup: no expired sessions found.');
            return;
        }

        $now = time();
        $count = 0;

        foreach ($sessions as $session) {
            $sessionid = (int)$session->id;

            $service->delete_message_bodies($sessionid);

            $DB->update_record(self::TBL_SESSION, (object)[
                'id'           => $sessionid,
                'status'       => session_status::EXPIRED,
                'timemodified' => $now,
                'timeclosed'   => $now,
            ]);

            // Fire audit event (written to Moodle logstore).
            $coursecontext = \context_course::instance((int)$session->courseid, IGNORE_MISSING);
            if ($coursecontext) {
                \aiplacement_helpassistant\event\session_expired::create([
                    'objectid'  => $sessionid,
                    'userid'    => (int)$session->userid,
                    'contextid' => $coursecontext->id,
                    'other'     => [
                        'courseid'     => (int)$session->courseid,
                        'turncount'    => (int)$session->turncount,
                        'tokensinput'  => (int)$session->tokensinput,
                        'tokensoutput' => (int)$session->tokensoutput,
                    ],
                ])->trigger();
            }

            $count++;
        }

        mtrace("aiplacement_helpassistant cleanup: expired {$count} session(s).");
    }
}
