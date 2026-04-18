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

namespace aiplacement_helpassistant;

defined('MOODLE_INTERNAL') || die();

/**
 * Service layer for conversation session persistence.
 *
 * Responsibilities:
 *  - Create / resume / close sessions.
 *  - Append user and assistant messages.
 *  - Retrieve conversation history for a session.
 *  - Accumulate token and turn counts.
 *
 * Table references:
 *  - aiplacement_helpassistant_session  (sessions)
 *  - aiplacement_helpassistant_message  (messages)
 *
 * @package    aiplacement_helpassistant
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class session_service {
    private const TBL_SESSION = 'aiplacement_helpassistant_session';
    private const TBL_MESSAGE = 'aiplacement_helpassistant_message';

    // -----------------------------------------------------------------------
    // Session lifecycle
    // -----------------------------------------------------------------------

    /**
     * Start a new active session for the given user / course / module.
     *
     * @param int      $userid
     * @param int      $courseid
     * @param int|null $moduleid  Null when the context is course-level.
     * @return \stdClass  The newly created session record (with id populated).
     */
    public function start_session(int $userid, int $courseid, ?int $moduleid = null): \stdClass {
        global $DB;

        $now = time();
        $record = (object)[
            'userid'       => $userid,
            'courseid'     => $courseid,
            'moduleid'     => $moduleid,
            'status'       => session_status::ACTIVE,
            'resolved'     => null,
            'turncount'    => 0,
            'tokensinput'  => 0,
            'tokensoutput' => 0,
            'summary'      => null,
            'timecreated'  => $now,
            'timemodified' => $now,
            'timeclosed'   => null,
        ];

        $record->id = $DB->insert_record(self::TBL_SESSION, $record);
        return $record;
    }

    /**
     * Load an existing session by id, verifying it belongs to the given user.
     *
     * Returns null when no matching active session exists.
     *
     * @param int $sessionid
     * @param int $userid
     * @return \stdClass|null
     */
    public function get_active_session(int $sessionid, int $userid): ?\stdClass {
        global $DB;

        return $DB->get_record(self::TBL_SESSION, [
            'id'     => $sessionid,
            'userid' => $userid,
            'status' => session_status::ACTIVE,
        ]) ?: null;
    }

    /**
     * Load a session by id regardless of status (e.g. for admin/reporting).
     *
     * @param int $sessionid
     * @return \stdClass|null
     */
    public function get_session(int $sessionid): ?\stdClass {
        global $DB;
        return $DB->get_record(self::TBL_SESSION, ['id' => $sessionid]) ?: null;
    }

    /**
     * Explicitly close a session (user-initiated termination).
     *
     * Marks status as CLOSED, records the resolved flag and an optional summary,
     * and nulls out all message bodies in the session.
     *
     * @param int       $sessionid
     * @param int       $userid       Must own the session.
     * @param bool|null $resolved     True = resolved, false = unresolved, null = not stated.
     * @param string    $summary      Short inquiry summary (stored as metadata).
     * @return bool  False when the session was not found or already closed.
     */
    public function close_session(
        int $sessionid,
        int $userid,
        ?bool $resolved = null,
        string $summary = ''
    ): bool {
        global $DB;

        $session = $this->get_active_session($sessionid, $userid);
        if ($session === null) {
            return false;
        }

        $now = time();
        $DB->update_record(self::TBL_SESSION, (object)[
            'id'           => $sessionid,
            'status'       => session_status::CLOSED,
            'resolved'     => $resolved === null ? null : (int)$resolved,
            'summary'      => $summary !== '' ? $summary : null,
            'timemodified' => $now,
            'timeclosed'   => $now,
        ]);

        $this->delete_message_bodies($sessionid);

        // Fire audit event (written to Moodle logstore).
        $coursecontext = \context_course::instance((int)$session->courseid, IGNORE_MISSING);
        if ($coursecontext) {
            \aiplacement_helpassistant\event\session_closed::create([
                'objectid'  => $sessionid,
                'userid'    => $userid,
                'contextid' => $coursecontext->id,
                'other'     => [
                    'courseid'     => (int)$session->courseid,
                    'resolved'     => $resolved === null ? null : (int)$resolved,
                    'turncount'    => (int)$session->turncount,
                    'tokensinput'  => (int)$session->tokensinput,
                    'tokensoutput' => (int)$session->tokensoutput,
                ],
            ])->trigger();
        }

        return true;
    }

    // -----------------------------------------------------------------------
    // Message management
    // -----------------------------------------------------------------------

    /**
     * Append a user message to the session.
     *
     * @param int    $sessionid
     * @param string $body      User's question text.
     * @return \stdClass  The inserted message record.
     */
    public function add_user_message(int $sessionid, string $body): \stdClass {
        return $this->insert_message($sessionid, 'user', $body, 0, 0);
    }

    /**
     * Append an assistant message to the session and update aggregated counters.
     *
     * @param int    $sessionid
     * @param string $body          Assistant reply text.
     * @param int    $tokensinput   Input tokens charged for this turn.
     * @param int    $tokensoutput  Output tokens generated for this turn.
     * @return \stdClass  The inserted message record.
     */
    public function add_assistant_message(
        int $sessionid,
        string $body,
        int $tokensinput = 0,
        int $tokensoutput = 0
    ): \stdClass {
        $message = $this->insert_message($sessionid, 'assistant', $body, $tokensinput, $tokensoutput);
        $this->update_session_counters($sessionid, $tokensinput, $tokensoutput);
        return $message;
    }

    /**
     * Return ordered conversation history for a session.
     *
     * Only messages whose body has not been deleted are returned.
     * Each element has keys: id, role, body, timecreated.
     *
     * @param int $sessionid
     * @return array  Ordered oldest-first.
     */
    public function get_history(int $sessionid): array {
        global $DB;

        $records = $DB->get_records_select(
            self::TBL_MESSAGE,
            'sessionid = :sid AND bodydeleted = 0',
            ['sid' => $sessionid],
            'timecreated ASC, id ASC',
            'id, role, body, timecreated'
        );

        return array_values($records);
    }

    // -----------------------------------------------------------------------
    // Body deletion (deletion policy helpers)
    // -----------------------------------------------------------------------

    /**
     * Null out all message bodies for a session (preserves rows for turn counting).
     *
     * This is called on explicit close and by the scheduled cleanup task.
     *
     * @param int $sessionid
     * @return int  Number of rows that had their body cleared.
     */
    public function delete_message_bodies(int $sessionid): int {
        global $DB;

        $affected = $DB->count_records(self::TBL_MESSAGE, ['sessionid' => $sessionid, 'bodydeleted' => 0]);
        if ($affected === 0) {
            return 0;
        }

        $DB->execute(
            'UPDATE {' . self::TBL_MESSAGE . '}
                SET body = NULL, bodydeleted = 1
              WHERE sessionid = :sid AND bodydeleted = 0',
            ['sid' => $sessionid]
        );

        return $affected;
    }

    // -----------------------------------------------------------------------
    // Private helpers
    // -----------------------------------------------------------------------

    /**
     * Insert a single message row.
     *
     * @param int    $sessionid
     * @param string $role          'user' or 'assistant'.
     * @param string $body
     * @param int    $tokensinput
     * @param int    $tokensoutput
     * @return \stdClass
     */
    private function insert_message(
        int $sessionid,
        string $role,
        string $body,
        int $tokensinput,
        int $tokensoutput
    ): \stdClass {
        global $DB;

        $record = (object)[
            'sessionid'    => $sessionid,
            'role'         => $role,
            'body'         => $body,
            'bodydeleted'  => 0,
            'tokensinput'  => $tokensinput,
            'tokensoutput' => $tokensoutput,
            'timecreated'  => time(),
        ];

        $record->id = $DB->insert_record(self::TBL_MESSAGE, $record);

        // Keep timemodified on the parent session fresh for cleanup detection.
        $DB->set_field(self::TBL_SESSION, 'timemodified', $record->timecreated, ['id' => $sessionid]);

        return $record;
    }

    /**
     * Increment the session-level token counters and turn count.
     *
     * Called once per assistant message (one exchange = one turn).
     *
     * @param int $sessionid
     * @param int $tokensinput
     * @param int $tokensoutput
     */
    private function update_session_counters(int $sessionid, int $tokensinput, int $tokensoutput): void {
        global $DB;

        $DB->execute(
            'UPDATE {' . self::TBL_SESSION . '}
                SET turncount    = turncount    + 1,
                    tokensinput  = tokensinput  + :ti,
                    tokensoutput = tokensoutput + :to,
                    timemodified = :now
              WHERE id = :id',
            [
                'ti'  => $tokensinput,
                'to'  => $tokensoutput,
                'now' => time(),
                'id'  => $sessionid,
            ]
        );
    }
}
