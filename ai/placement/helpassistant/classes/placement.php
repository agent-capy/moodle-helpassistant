<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * AI placement entry class for help assistant.
 *
 * @package    aiplacement_helpassistant
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace aiplacement_helpassistant;

defined('MOODLE_INTERNAL') || die();

/**
 * Placement definition for this plugin.
 */
class placement extends \core_ai\placement {
    #[\Override]
    public static function get_action_list(): array {
        // Return all action classes supported by this placement that exist in
        // this Moodle instance. Provider availability is checked at runtime
        // in ai_client; filtering here would cause a chicken-and-egg problem
        // where the admin settings page shows no actions before any provider
        // has been enabled.
        return action_resolver::get_available_action_classes();
    }
}
