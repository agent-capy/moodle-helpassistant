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
 * Placement manager: orchestrates context building and AI provider calls.
 *
 * @package    aiplacement_helpassistant
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class manager {
    /** @var context_builder */
    private context_builder $contextbuilder;

    /**
     * Constructor.
     *
     * @param context_builder|null $contextbuilder Injected for testing; created if null.
     */
    public function __construct(?context_builder $contextbuilder = null) {
        $this->contextbuilder = $contextbuilder ?? new context_builder();
    }

    /**
     * Build the full LLM payload for a user question.
     *
     * @param array  $required  Required context fields: pageurl, pagetype, courseid, moduleid.
     * @param string $question  User's question text.
        * @param array  $optional  Optional context source data (pagetitle, maintext,
     *                          history, userroles). Each key is only included when enabled in
     *                          plugin settings.
     * @return array  Payload with 'question' and 'context' keys.
     */
    public function build_payload(array $required, string $question, array $optional = []): array {
        return [
            'question' => trim($question),
            'context'  => $this->contextbuilder->build($required, $question, $optional),
        ];
    }
}
