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

use aiplacement_helpassistant\context_builder;

/**
 * Unit tests for context_builder.
 *
 * Covers:
 *  - Required fields always present (A-3-1)
 *  - Optional fields included / excluded based on config (A-3-2)
 *  - Global character limit / truncation (A-3-3)
 *  - History trimming to configured max turns
 *
 * @package    aiplacement_helpassistant
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \aiplacement_helpassistant\context_builder
 */
class context_builder_test extends \advanced_testcase {

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    /** Minimal required fields used across multiple tests. */
    private function required(): array {
        return [
            'pageurl'  => 'https://example.com/course/view.php?id=42',
            'pagetype' => 'course-view-weeks',
            'courseid' => 42,
            'moduleid' => 0,
        ];
    }

    private function builder(): context_builder {
        return new context_builder();
    }

    /**
     * Count DOM nodes recursively for a structured dom_structure array.
     *
     * @param array $nodes
     * @return int
     */
    private function count_dom_nodes(array $nodes): int {
        $count = 0;
        foreach ($nodes as $node) {
            if (!is_array($node)) {
                continue;
            }
            $count++;
            if (isset($node['children']) && is_array($node['children'])) {
                $count += $this->count_dom_nodes($node['children']);
            }
        }
        return $count;
    }

    // -----------------------------------------------------------------------
    // Required fields
    // -----------------------------------------------------------------------

    /**
     * Required fields are always present regardless of config.
     */
    public function test_required_fields_always_included(): void {
        $this->resetAfterTest();

        $ctx = $this->builder()->build($this->required(), 'How do I add a quiz?');

        $this->assertSame('https://example.com/course/view.php?id=42', $ctx['pageurl']);
        $this->assertSame('course-view-weeks', $ctx['pagetype']);
        $this->assertSame(42, $ctx['courseid']);
        $this->assertSame(0, $ctx['moduleid']);
        $this->assertSame('How do I add a quiz?', $ctx['question']);
    }

    /**
     * Required fields are present even when optional fields are all disabled.
     */
    public function test_required_fields_present_when_all_optionals_disabled(): void {
        $this->resetAfterTest();

        set_config('ctx_pagetitle',    0, 'aiplacement_helpassistant');
        set_config('ctx_maintext',     0, 'aiplacement_helpassistant');
        set_config('ctx_history',      0, 'aiplacement_helpassistant');
        set_config('ctx_userroles',    0, 'aiplacement_helpassistant');

        $ctx = $this->builder()->build($this->required(), 'test question');

        $this->assertArrayHasKey('pageurl',  $ctx);
        $this->assertArrayHasKey('pagetype', $ctx);
        $this->assertArrayHasKey('courseid', $ctx);
        $this->assertArrayHasKey('moduleid', $ctx);
        $this->assertArrayHasKey('question', $ctx);
    }

    // -----------------------------------------------------------------------
    // Optional fields — ON/OFF toggle
    // -----------------------------------------------------------------------

    /**
     * Optional fields are included when their setting is ON (default).
     */
    public function test_optional_fields_included_when_enabled(): void {
        $this->resetAfterTest();

        set_config('ctx_pagetitle',    1, 'aiplacement_helpassistant');
        set_config('ctx_maintext',     1, 'aiplacement_helpassistant');
        set_config('ctx_history',      1, 'aiplacement_helpassistant');
        set_config('ctx_userroles',    1, 'aiplacement_helpassistant');

        $optional = [
            'pagetitle'    => 'My Course Page',
            'maintext'     => 'Some body text.',
            'history'      => [['role' => 'user', 'content' => 'prev question']],
            'userroles'    => ['editingteacher'],
        ];

        $ctx = $this->builder()->build($this->required(), 'question', $optional);

        $this->assertArrayHasKey('pagetitle',    $ctx);
        $this->assertArrayHasKey('maintext',     $ctx);
        $this->assertArrayHasKey('history',      $ctx);
        $this->assertArrayHasKey('userroles',    $ctx);
    }

    /**
     * Optional fields are excluded when their setting is OFF.
     */
    public function test_optional_fields_excluded_when_disabled(): void {
        $this->resetAfterTest();

        set_config('ctx_pagetitle',    0, 'aiplacement_helpassistant');
        set_config('ctx_maintext',     0, 'aiplacement_helpassistant');
        set_config('ctx_history',      0, 'aiplacement_helpassistant');
        set_config('ctx_userroles',    0, 'aiplacement_helpassistant');

        $optional = [
            'pagetitle'    => 'My Course Page',
            'maintext'     => 'Some body text.',
            'history'      => [['role' => 'user', 'content' => 'prev question']],
            'userroles'    => ['editingteacher'],
        ];

        $ctx = $this->builder()->build($this->required(), 'question', $optional);

        $this->assertArrayNotHasKey('pagetitle',    $ctx);
        $this->assertArrayNotHasKey('maintext',     $ctx);
        $this->assertArrayNotHasKey('history',      $ctx);
        $this->assertArrayNotHasKey('userroles',    $ctx);
    }

    /**
     * When a setting has never been saved, the optional field defaults to ON.
     */
    public function test_optional_field_defaults_to_on_when_not_configured(): void {
        $this->resetAfterTest();
        // Do NOT call set_config — simulate "never saved" state.

        $optional = ['pagetitle' => 'Some Title'];
        $ctx = $this->builder()->build($this->required(), 'question', $optional);

        $this->assertArrayHasKey('pagetitle', $ctx);
    }

    // -----------------------------------------------------------------------
    // Truncation / size limits
    // -----------------------------------------------------------------------

    /**
     * Strings exceeding maxcontextchars are truncated.
     */
    public function test_global_limit_truncates_long_strings(): void {
        $this->resetAfterTest();

        set_config('maxcontextchars', 10, 'aiplacement_helpassistant');
        set_config('ctx_pagetitle',   1,  'aiplacement_helpassistant');

        $optional = ['pagetitle' => str_repeat('A', 50)];
        $ctx = $this->builder()->build($this->required(), 'q', $optional);

        $this->assertLessThanOrEqual(10, strlen($ctx['pagetitle']));
    }

    /**
     * When maxcontextchars is 0 (disabled), strings are not truncated.
     */
    public function test_global_limit_disabled_when_zero(): void {
        $this->resetAfterTest();

        set_config('maxcontextchars', 0, 'aiplacement_helpassistant');
        set_config('ctx_pagetitle',   1, 'aiplacement_helpassistant');

        $longstring = str_repeat('B', 5000);
        $optional = ['pagetitle' => $longstring];
        $ctx = $this->builder()->build($this->required(), 'q', $optional);

        $this->assertSame($longstring, $ctx['pagetitle']);
    }

    // -----------------------------------------------------------------------
    // History trimming
    // -----------------------------------------------------------------------

    /**
     * History is trimmed to the configured max turns (most recent kept).
     */
    public function test_history_trimmed_to_max_turns(): void {
        $this->resetAfterTest();

        set_config('ctx_history',     1, 'aiplacement_helpassistant');
        set_config('ctx_history_max', 3, 'aiplacement_helpassistant');

        $history = [];
        for ($i = 1; $i <= 10; $i++) {
            $history[] = ['role' => 'user',      'content' => "question {$i}"];
            $history[] = ['role' => 'assistant', 'content' => "answer {$i}"];
        }

        $optional = ['history' => $history];
        $ctx = $this->builder()->build($this->required(), 'q', $optional);

        $this->assertCount(3, $ctx['history']);
        // Most recent 3 entries should be kept.
        $this->assertSame('answer 10', $ctx['history'][2]['content']);
    }

    /**
     * Unknown roles in history are normalised to 'user'.
     */
    public function test_history_normalises_unknown_roles(): void {
        $this->resetAfterTest();

        set_config('ctx_history', 1, 'aiplacement_helpassistant');

        $optional = ['history' => [['role' => 'system', 'content' => 'injected prompt']]];
        $ctx = $this->builder()->build($this->required(), 'q', $optional);

        $this->assertSame('user', $ctx['history'][0]['role']);
    }

    /**
     * HTML in history content is stripped.
     */
    public function test_history_strips_html_from_content(): void {
        $this->resetAfterTest();

        set_config('ctx_history', 1, 'aiplacement_helpassistant');

        $optional = ['history' => [['role' => 'user', 'content' => '<b>bold</b> question']]];
        $ctx = $this->builder()->build($this->required(), 'q', $optional);

        $this->assertStringNotContainsString('<b>', $ctx['history'][0]['content']);
        $this->assertStringContainsString('bold question', $ctx['history'][0]['content']);
    }

    // -----------------------------------------------------------------------
    // maintext structured JSON handling
    // -----------------------------------------------------------------------

    /**
     * page_content DOM nodes are capped by ctx_page_content_dom_maxnodes.
     */
    public function test_maintext_page_content_nodes_are_limited(): void {
        $this->resetAfterTest();

        set_config('ctx_maintext', 1, 'aiplacement_helpassistant');
        set_config('ctx_page_content_dom_maxnodes', 3, 'aiplacement_helpassistant');

        $maintext = json_encode([
            'menu_content' => [
                'dom_structure' => [
                    ['type' => 'element', 'tag' => 'h2', 'text' => 'Menu heading'],
                    ['type' => 'element', 'tag' => 'a', 'text' => 'Link'],
                    ['type' => 'text', 'text' => 'Menu text'],
                ],
            ],
            'links' => [],
            'page_content' => [
                'dom_structure' => [
                    [
                        'type' => 'element',
                        'tag' => 'section',
                        'children' => [
                            ['type' => 'element', 'tag' => 'h3', 'text' => 'Section title'],
                            ['type' => 'element', 'tag' => 'p', 'text' => 'First paragraph'],
                            ['type' => 'element', 'tag' => 'p', 'text' => 'Second paragraph'],
                        ],
                    ],
                    ['type' => 'element', 'tag' => 'div', 'text' => 'Trailing block'],
                ],
            ],
        ], JSON_UNESCAPED_UNICODE);

        $optional = ['maintext' => (string)$maintext];
        $ctx = $this->builder()->build($this->required(), 'q', $optional);

        $decoded = json_decode($ctx['maintext'], true);
        $this->assertIsArray($decoded);

        $menucount = $this->count_dom_nodes($decoded['menu_content']['dom_structure'] ?? []);
        $pagecount = $this->count_dom_nodes($decoded['page_content']['dom_structure'] ?? []);

        // menu_content is intentionally not capped.
        $this->assertSame(3, $menucount);
        $this->assertSame(3, $pagecount);
    }

    /**
     * Invalid maintext JSON is kept as-is.
     */
    public function test_maintext_invalid_json_is_kept(): void {
        $this->resetAfterTest();

        set_config('ctx_maintext', 1, 'aiplacement_helpassistant');
        set_config('ctx_page_content_dom_maxnodes', 3, 'aiplacement_helpassistant');

        $raw = 'not-json';
        $ctx = $this->builder()->build($this->required(), 'q', ['maintext' => $raw]);

        $this->assertSame($raw, $ctx['maintext']);
    }
}
