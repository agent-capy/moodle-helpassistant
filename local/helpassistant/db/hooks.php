<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Hook callbacks for local_helpassistant.
 *
 * Registers for both before_standard_footer_html (Moodle 4.4–5.0) and
 * before_footer_html_generation (Moodle 5.1+) so the launcher is injected
 * regardless of which hook the running Moodle version dispatches.  A static
 * guard in hook_callbacks ensures injection happens at most once per request.
 *
 * @package    local_helpassistant
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$callbacks = [
    // Moodle 4.4 – 5.0
    [
        'hook' => \core\hook\output\before_standard_footer_html::class,
        'callback' => [\local_helpassistant\hook_callbacks::class, 'before_standard_footer_html'],
        'priority' => 100,
    ],
    // Moodle 5.1+
    [
        'hook' => \core\hook\output\before_footer_html_generation::class,
        'callback' => [\local_helpassistant\hook_callbacks::class, 'before_footer_html_generation'],
        'priority' => 100,
    ],
];
