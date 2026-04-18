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
 * Assembles the LLM context payload from required and optional fields.
 *
 * Required fields (always included, not configurable):
 *   - pageurl     : current page URL
 *   - pagetype    : Moodle page type string (e.g. "course-view-weeks")
 *   - courseid    : numeric course id
 *   - moduleid    : numeric cm id (0 when course-level)
 *   - moodleversion : Moodle release/version string
 *   - question    : user's question text
 *
 * Optional fields (admin can toggle ON/OFF via settings):
 *   - pagetitle      : page <title> text
 *   - maintext       : structured page payload JSON text
 *   - history        : recent conversation turns (count capped)
 *   - userroles      : user's role shortnames in the course context
 *
 * @package    aiplacement_helpassistant
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class context_builder {
    /** Plugin name used for get_config() calls. */
    private const PLUGIN = 'aiplacement_helpassistant';

    /** Default max node count for page_content.dom_structure. */
    private const DEFAULT_PAGE_CONTENT_MAXNODES = 300;

    // -----------------------------------------------------------------------
    // Public API
    // -----------------------------------------------------------------------

    /**
     * Build and return the full context array for an LLM request.
     *
      * @param array  $required  Required fields: pageurl, pagetype, courseid, moduleid, moodleversion.
     * @param string $question  User's question text (required).
     * @param array  $optional  Optional source data keyed by field name (values may be absent).
      *                          Accepted keys: pagetitle, maintext, history, userroles.
     * @return array  Ready-to-use context array. Numeric values are cast; strings are trimmed/truncated.
     */
    public function build(array $required, string $question, array $optional = []): array {
        $context = $this->build_required($required, $question);
        $context = $this->append_optional($context, $optional);
        $context = $this->apply_global_limit($context);
        return $context;
    }

    // -----------------------------------------------------------------------
    // Required fields
    // -----------------------------------------------------------------------

    /**
     * Construct the base context from required fields.
     *
     * @param array  $required
     * @param string $question
     * @return array
     */
    private function build_required(array $required, string $question): array {
        return [
            'pageurl'       => $this->safe_string($required['pageurl'] ?? ''),
            'pagetype'      => $this->safe_string($required['pagetype'] ?? ''),
            'displaylanguage' => $this->safe_string($required['displaylanguage'] ?? ''),
            'courseid'      => (int)($required['courseid'] ?? 0),
            'coursename'    => $this->safe_string($required['coursename'] ?? ''),
            'moduleid'      => (int)($required['moduleid'] ?? 0),
            'moodleversion' => $this->safe_string($required['moodleversion'] ?? ''),
            'question'      => trim($question),
        ];
    }

    // -----------------------------------------------------------------------
    // Optional fields
    // -----------------------------------------------------------------------

    /**
     * Append each enabled optional field to the context array.
     *
     * @param array $context  Existing context (required fields already set).
     * @param array $optional Source data for optional fields.
     * @return array
     */
    private function append_optional(array $context, array $optional): array {
        if ($this->is_enabled('ctx_pagetitle') && isset($optional['pagetitle'])) {
            $context['pagetitle'] = $this->safe_string($optional['pagetitle']);
        }

        if ($this->is_enabled('ctx_maintext') && isset($optional['maintext'])) {
            $maintext = $this->safe_string($optional['maintext']);
            $context['maintext'] = $this->limit_page_content_dom_nodes($maintext);
        }

        if ($this->is_enabled('ctx_history') && !empty($optional['history'])) {
            $context['history'] = $this->trim_history($optional['history']);
        }

        if ($this->is_enabled('ctx_userroles') && !empty($optional['userroles'])) {
            // Roles come in as an array of shortname strings.
            $context['userroles'] = array_values(
                array_map('strval', (array)$optional['userroles'])
            );
        }

        return $context;
    }

    // -----------------------------------------------------------------------
    // Sanitisation helpers
    // -----------------------------------------------------------------------

    /**
     * Strip all HTML tags and normalise whitespace.
     *
     * @param string $value
     * @return string
     */
    private function strip_and_trim(string $value): string {
        $stripped = strip_tags($value);
        // Collapse runs of whitespace (spaces, tabs, newlines) to single space.
        return trim(preg_replace('/\s+/', ' ', $stripped) ?? $stripped);
    }

    /**
     * Trim the history array to the configured maximum turn count.
     *
     * History entries are expected as arrays with at least 'role' and 'content' keys.
     *
     * @param array $history  Full history array (oldest first).
     * @return array
     */
    private function trim_history(array $history): array {
        $maxturns = (int)get_config(self::PLUGIN, 'ctx_history_max');
        if ($maxturns > 0 && count($history) > $maxturns) {
            // Keep the most recent $maxturns entries.
            $history = array_slice($history, -$maxturns);
        }

        // Sanitise each turn: keep only role + content, strip tags from content.
        return array_values(array_map(function (array $turn): array {
            return [
                'role'    => in_array($turn['role'] ?? '', ['user', 'assistant'], true)
                    ? $turn['role']
                    : 'user',
                'content' => $this->strip_and_trim((string)($turn['content'] ?? '')),
            ];
        }, $history));
    }

    /**
     * Trim any oversized string field to the global maxcontextchars limit.
     *
     * Applied as a final pass after all fields are assembled.
     *
     * @param array $context
     * @return array
     */
    private function apply_global_limit(array $context): array {
        $limit = (int)get_config(self::PLUGIN, 'maxcontextchars');
        if ($limit <= 0) {
            return $context;
        }

        array_walk_recursive($context, function (&$value) use ($limit) {
            if (is_string($value) && \core_text::strlen($value) > $limit) {
                $value = \core_text::substr($value, 0, $limit);
            }
        });

        return $context;
    }

    /**
     * Parse structured maintext JSON and cap page_content DOM node count.
     *
     * menu_content is intentionally left untouched.
     *
     * @param string $maintext
     * @return string
     */
    private function limit_page_content_dom_nodes(string $maintext): string {
        if ($maintext === '') {
            return $maintext;
        }

        $maxnodes = $this->get_page_content_dom_maxnodes();
        if ($maxnodes <= 0) {
            return $maintext;
        }

        $decoded = json_decode($maintext, true);
        if (!is_array($decoded)) {
            return $maintext;
        }

        if (!isset($decoded['page_content']) || !is_array($decoded['page_content'])) {
            return $maintext;
        }

        if (!isset($decoded['page_content']['dom_structure']) || !is_array($decoded['page_content']['dom_structure'])) {
            return $maintext;
        }

        $remaining = $maxnodes;
        $decoded['page_content']['dom_structure'] = $this->truncate_dom_nodes(
            $decoded['page_content']['dom_structure'],
            $remaining
        );

        $json = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return is_string($json) ? $json : $maintext;
    }

    /**
     * Truncate a DOM-node list to fit within the remaining node budget.
     *
     * @param array $nodes
     * @param int &$remaining
     * @return array
     */
    private function truncate_dom_nodes(array $nodes, int &$remaining): array {
        $out = [];
        foreach ($nodes as $node) {
            if ($remaining <= 0) {
                break;
            }

            if (!is_array($node)) {
                continue;
            }

            $remaining--;
            $entry = $node;

            if (isset($entry['children']) && is_array($entry['children'])) {
                $entry['children'] = $this->truncate_dom_nodes($entry['children'], $remaining);
                if (empty($entry['children'])) {
                    unset($entry['children']);
                }
            }

            $out[] = $entry;
        }

        return $out;
    }

    /**
     * Read configured max node count for page_content.dom_structure.
     *
     * @return int
     */
    private function get_page_content_dom_maxnodes(): int {
        $value = get_config(self::PLUGIN, 'ctx_page_content_dom_maxnodes');
        if ($value === false) {
            return self::DEFAULT_PAGE_CONTENT_MAXNODES;
        }
        return (int)$value;
    }

    // -----------------------------------------------------------------------
    // Utility helpers
    // -----------------------------------------------------------------------

    /**
     * Check whether an optional context toggle is enabled in plugin config.
     *
     * All optional items default to ON (enabled) when not yet configured,
     * matching the specification's "maximum by default" requirement.
     *
     * @param string $configkey Plugin config key, e.g. 'ctx_pagetitle'.
     * @return bool
     */
    private function is_enabled(string $configkey): bool {
        $value = get_config(self::PLUGIN, $configkey);
        // When the setting has never been saved, treat as enabled.
        if ($value === false) {
            return true;
        }
        return (bool)$value;
    }

    /**
     * Trim a string value; return empty string for non-string inputs.
     *
     * @param mixed $value
     * @return string
     */
    private function safe_string(mixed $value): string {
        return is_string($value) ? trim($value) : '';
    }
}
