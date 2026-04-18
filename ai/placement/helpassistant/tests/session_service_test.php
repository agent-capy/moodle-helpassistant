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

namespace aiplacement_helpassistant\tests;

defined('MOODLE_INTERNAL') || die();

use aiplacement_helpassistant\session_service;
use aiplacement_helpassistant\session_status;

/**
 * Unit tests for session_service.
 *
 * Covers:
 *  - Session start / get / close lifecycle (A-4-2)
 *  - Message persistence and history retrieval (A-4-2)
 *  - Token and turn aggregation (A-4-3, A-4-4)
 *  - Explicit close deletes message bodies, retains rows (A-6-1)
 *  - delete_message_bodies nulls body and sets bodydeleted flag (A-6-1)
 *  - get_history excludes deleted message bodies (A-6-3)
 *
 * @package    aiplacement_helpassistant
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \aiplacement_helpassistant\session_service
 */
class session_service_test extends \advanced_testcase {

    private function service(): session_service {
        return new session_service();
    }

    // -----------------------------------------------------------------------
    // Session start
    // -----------------------------------------------------------------------

    /**
     * start_session creates a row with ACTIVE status and correct fields.
     */
    public function test_start_session_creates_active_record(): void {
        $this->resetAfterTest();
        global $DB;

        $user = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();

        $session = $this->service()->start_session((int)$user->id, (int)$course->id, null);

        $this->assertGreaterThan(0, $session->id);
        $this->assertEquals(session_status::ACTIVE, $session->status);
        $this->assertEquals($user->id,   $session->userid);
        $this->assertEquals($course->id, $session->courseid);
        $this->assertNull($session->moduleid);
        $this->assertEquals(0, $session->turncount);
        $this->assertEquals(0, $session->tokensinput);
        $this->assertEquals(0, $session->tokensoutput);

        // Confirm row is in DB.
        $row = $DB->get_record('aiplacement_helpassistant_session', ['id' => $session->id]);
        $this->assertNotFalse($row);
    }

    // -----------------------------------------------------------------------
    // get_active_session
    // -----------------------------------------------------------------------

    /**
     * get_active_session returns the session for the owning user.
     */
    public function test_get_active_session_returns_own_session(): void {
        $this->resetAfterTest();

        $user = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $svc = $this->service();

        $session = $svc->start_session((int)$user->id, (int)$course->id);
        $found = $svc->get_active_session((int)$session->id, (int)$user->id);

        $this->assertNotNull($found);
        $this->assertEquals($session->id, $found->id);
    }

    /**
     * get_active_session returns null for a different user.
     */
    public function test_get_active_session_returns_null_for_wrong_user(): void {
        $this->resetAfterTest();

        $owner  = $this->getDataGenerator()->create_user();
        $other  = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $svc = $this->service();

        $session = $svc->start_session((int)$owner->id, (int)$course->id);
        $found = $svc->get_active_session((int)$session->id, (int)$other->id);

        $this->assertNull($found);
    }

    /**
     * get_active_session returns null after the session is closed.
     */
    public function test_get_active_session_returns_null_after_close(): void {
        $this->resetAfterTest();

        $user   = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $svc    = $this->service();

        $session = $svc->start_session((int)$user->id, (int)$course->id);
        $svc->close_session((int)$session->id, (int)$user->id);

        $found = $svc->get_active_session((int)$session->id, (int)$user->id);
        $this->assertNull($found);
    }

    // -----------------------------------------------------------------------
    // Messages
    // -----------------------------------------------------------------------

    /**
     * add_user_message and add_assistant_message persist rows.
     */
    public function test_add_messages_creates_rows(): void {
        $this->resetAfterTest();
        global $DB;

        $user   = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $svc    = $this->service();

        $session = $svc->start_session((int)$user->id, (int)$course->id);
        $svc->add_user_message((int)$session->id, 'Hello?');
        $svc->add_assistant_message((int)$session->id, 'Hi!', 10, 5);

        $count = $DB->count_records('aiplacement_helpassistant_message', ['sessionid' => $session->id]);
        $this->assertEquals(2, $count);
    }

    /**
     * get_history returns messages in chronological order.
     */
    public function test_get_history_returns_ordered_messages(): void {
        $this->resetAfterTest();

        $user   = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $svc    = $this->service();

        $session = $svc->start_session((int)$user->id, (int)$course->id);
        $svc->add_user_message((int)$session->id, 'Question 1');
        $svc->add_assistant_message((int)$session->id, 'Answer 1', 5, 10);
        $svc->add_user_message((int)$session->id, 'Question 2');

        $history = $svc->get_history((int)$session->id);

        $this->assertCount(3, $history);
        $this->assertSame('user',      $history[0]->role);
        $this->assertSame('Question 1', $history[0]->body);
        $this->assertSame('assistant', $history[1]->role);
        $this->assertSame('user',      $history[2]->role);
        $this->assertSame('Question 2', $history[2]->body);
    }

    // -----------------------------------------------------------------------
    // Token and turn aggregation
    // -----------------------------------------------------------------------

    /**
     * add_assistant_message increments session turncount and token totals.
     */
    public function test_token_and_turn_aggregation(): void {
        $this->resetAfterTest();
        global $DB;

        $user   = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $svc    = $this->service();

        $session = $svc->start_session((int)$user->id, (int)$course->id);
        $svc->add_user_message((int)$session->id, 'Q1');
        $svc->add_assistant_message((int)$session->id, 'A1', 100, 50);
        $svc->add_user_message((int)$session->id, 'Q2');
        $svc->add_assistant_message((int)$session->id, 'A2', 200, 80);

        $row = $DB->get_record('aiplacement_helpassistant_session', ['id' => $session->id]);

        $this->assertEquals(2,   (int)$row->turncount);
        $this->assertEquals(300, (int)$row->tokensinput);
        $this->assertEquals(130, (int)$row->tokensoutput);
    }

    // -----------------------------------------------------------------------
    // Deletion policy (A-6-1, A-6-3)
    // -----------------------------------------------------------------------

    /**
     * close_session nulls all message bodies and marks bodydeleted=1.
     */
    public function test_close_session_deletes_message_bodies(): void {
        $this->resetAfterTest();
        global $DB;

        $user   = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $svc    = $this->service();

        $session = $svc->start_session((int)$user->id, (int)$course->id);
        $svc->add_user_message((int)$session->id, 'Secret question');
        $svc->add_assistant_message((int)$session->id, 'Secret answer', 10, 5);

        $svc->close_session((int)$session->id, (int)$user->id, true, 'Test summary');

        // Rows still exist.
        $msgs = $DB->get_records('aiplacement_helpassistant_message', ['sessionid' => $session->id]);
        $this->assertCount(2, $msgs);

        // Bodies are gone, flag is set.
        foreach ($msgs as $msg) {
            $this->assertNull($msg->body);
            $this->assertEquals(1, (int)$msg->bodydeleted);
        }
    }

    /**
     * close_session marks the session row as CLOSED with resolved flag and timeclosed.
     */
    public function test_close_session_updates_session_metadata(): void {
        $this->resetAfterTest();
        global $DB;

        $user   = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $svc    = $this->service();

        $session = $svc->start_session((int)$user->id, (int)$course->id);
        $svc->add_user_message((int)$session->id, 'question');
        $before = time();
        $result = $svc->close_session((int)$session->id, (int)$user->id, true, 'Was helpful');
        $after  = time();

        $this->assertTrue($result);

        $row = $DB->get_record('aiplacement_helpassistant_session', ['id' => $session->id]);
        $this->assertEquals(session_status::CLOSED, (int)$row->status);
        $this->assertEquals(1, (int)$row->resolved);
        $this->assertSame('Was helpful', $row->summary);
        $this->assertGreaterThanOrEqual($before, (int)$row->timeclosed);
        $this->assertLessThanOrEqual($after,     (int)$row->timeclosed);
    }

    /**
     * close_session returns false when the session does not exist or is not owned by the user.
     */
    public function test_close_session_returns_false_when_not_found(): void {
        $this->resetAfterTest();

        $user = $this->getDataGenerator()->create_user();
        $result = $this->service()->close_session(99999, (int)$user->id);

        $this->assertFalse($result);
    }

    /**
     * get_history excludes messages whose body has been deleted.
     */
    public function test_get_history_excludes_deleted_bodies(): void {
        $this->resetAfterTest();

        $user   = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $svc    = $this->service();

        $session = $svc->start_session((int)$user->id, (int)$course->id);
        $svc->add_user_message((int)$session->id, 'question');
        $svc->add_assistant_message((int)$session->id, 'answer', 10, 5);

        // Delete bodies.
        $svc->delete_message_bodies((int)$session->id);

        $history = $svc->get_history((int)$session->id);
        $this->assertCount(0, $history);
    }

    /**
     * delete_message_bodies returns the count of affected rows and is idempotent.
     */
    public function test_delete_message_bodies_count_and_idempotent(): void {
        $this->resetAfterTest();

        $user   = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $svc    = $this->service();

        $session = $svc->start_session((int)$user->id, (int)$course->id);
        $svc->add_user_message((int)$session->id, 'q');
        $svc->add_assistant_message((int)$session->id, 'a', 5, 10);

        $affected = $svc->delete_message_bodies((int)$session->id);
        $this->assertEquals(2, $affected);

        // Second call should affect 0 rows (idempotent).
        $second = $svc->delete_message_bodies((int)$session->id);
        $this->assertEquals(0, $second);
    }
}
