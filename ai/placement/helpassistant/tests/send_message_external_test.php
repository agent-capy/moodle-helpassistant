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

use aiplacement_helpassistant\ai_client;
use aiplacement_helpassistant\ai_error;
use aiplacement_helpassistant\external\send_message;
use aiplacement_helpassistant\policy_checker;

/**
 * Fake AI action for external API tests.
 */
class fake_generate_text_action {
    public int $contextid;
    public int $userid;
    public string $prompttext;

    public function __construct(int $contextid, int $userid, string $prompttext) {
        $this->contextid = $contextid;
        $this->userid = $userid;
        $this->prompttext = $prompttext;
    }
}

/**
 * Fake successful provider result for external API tests.
 */
class fake_success_result {
    public function get_success(): bool {
        return true;
    }

    public function get_generated_content(): string {
        return 'Test assistant reply';
    }

    public function get_prompt_tokens(): int {
        return 21;
    }

    public function get_completion_tokens(): int {
        return 13;
    }
}

/**
 * Fake manager returning a successful action result.
 */
class fake_manager {
    public function process_action(object $action): object {
        return new fake_success_result();
    }
}

/**
 * Integration-style tests for send_message external API guards.
 *
 * @package    aiplacement_helpassistant
 * @covers     \aiplacement_helpassistant\external\send_message
 * @covers     \aiplacement_helpassistant\ai_client
 * @covers     \aiplacement_helpassistant\policy_checker
 */
class send_message_external_test extends \advanced_testcase {

    protected function tearDown(): void {
        ai_client::reset_test_resolvers();
        policy_checker::reset_test_manager_resolver();
        parent::tearDown();
    }

    public function test_execute_requires_capability(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user((int)$user->id, (int)$course->id, 'student');
        $this->setUser($user);

        $this->expectException(\required_capability_exception::class);

        send_message::execute(0, (int)$course->id, 0, 'Hello', $this->context_data());
    }

    public function test_execute_returns_policy_required_without_debug_diagnostics_for_non_admin(): void {
        $this->resetAfterTest();
        set_config('debugmode', 1, 'local_helpassistant');

        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user((int)$teacher->id, (int)$course->id, 'editingteacher');
        $this->setUser($teacher);

        policy_checker::set_test_manager_resolver(fn() => new class {
            public function get_user_policy_status(int $userid): bool {
                return false;
            }
        });

        $result = send_message::execute(0, (int)$course->id, 0, 'Hello', $this->context_data());

        $this->assertFalse($result['success']);
        $this->assertSame(ai_error::POLICY_REQUIRED, $result['error_type']);
        $this->assertSame('', $result['reply']);
        $this->assertSame('', $result['debug_diagnostics']);
        $this->assertSame(0, $result['session_id']);
        $this->assertArrayHasKey('error_message', $result);
    }

    public function test_execute_returns_provider_not_configured_with_debug_diagnostics_for_admin(): void {
        $this->resetAfterTest();
        set_config('debugmode', 1, 'local_helpassistant');

        $course = $this->getDataGenerator()->create_course();
        $this->setAdminUser();

        policy_checker::set_test_manager_resolver(fn() => new class {
            public function get_user_policy_status(int $userid): bool {
                return true;
            }
        });

        ai_client::set_test_resolvers(
            managerresolver: fn() => new \stdClass(),
            availableactionsresolver: fn() => [fake_generate_text_action::class],
            enabledactionsresolver: fn(object $manager, array $actions): array => []
        );

        $result = send_message::execute(0, (int)$course->id, 0, 'Hello', $this->context_data());

        $this->assertFalse($result['success']);
        $this->assertSame(ai_error::PROVIDER_NOT_CONFIGURED, $result['error_type']);
        $this->assertSame('', $result['reply']);
        $this->assertNotSame('', $result['debug_diagnostics']);

        $diagnostics = json_decode($result['debug_diagnostics'], true);
        $this->assertIsArray($diagnostics);
        $this->assertSame(ai_error::PROVIDER_NOT_CONFIGURED, $diagnostics['reason']);
        $this->assertArrayHasKey('availableactions', $diagnostics);
    }

    public function test_execute_succeeds_after_policy_acceptance(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user((int)$teacher->id, (int)$course->id, 'editingteacher');
        $this->setUser($teacher);

        policy_checker::set_test_manager_resolver(fn() => new class {
            public function get_user_policy_status(int $userid): bool {
                return true;
            }
        });

        ai_client::set_test_resolvers(
            managerresolver: fn() => new fake_manager(),
            availableactionsresolver: fn() => [fake_generate_text_action::class],
            enabledactionsresolver: fn(object $manager, array $actions): array => [fake_generate_text_action::class]
        );

        $result = send_message::execute(0, (int)$course->id, 0, 'Hello', $this->context_data());

        $this->assertTrue($result['success']);
        $this->assertGreaterThan(0, $result['session_id']);
        $this->assertSame('Test assistant reply', $result['reply']);
        $this->assertSame('', $result['error_type']);
        $this->assertSame('', $result['error_message']);
        $this->assertArrayHasKey('debug_diagnostics', $result);
    }

    /**
     * Build valid context data for external parameter validation.
     *
     * @return array<string, mixed>
     */
    private function context_data(): array {
        return [
            'pageurl' => 'https://example.invalid/course/view.php?id=1',
            'pagetype' => 'course-view',
            'pagetitle' => 'Course page',
            'isediting' => false,
            'displaylanguage' => 'en',
            'maintext' => '{"menu_content":{"dom_structure":[]},"links":[],"page_content":{"dom_structure":[]}}',
        ];
    }
}