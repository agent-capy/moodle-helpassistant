<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace aiplacement_helpassistant;

defined('MOODLE_INTERNAL') || die();

/**
 * Helper for AI user policy checks.
 *
 * @package    aiplacement_helpassistant
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class policy_checker {

    /** @var null|callable Returns a manager instance in tests. */
    private static $managerresolver = null;

    /**
     * Configure a test-only manager resolver.
     *
     * @param null|callable $managerresolver
     * @return void
     */
    public static function set_test_manager_resolver(?callable $managerresolver = null): void {
        self::$managerresolver = $managerresolver;
    }

    /**
     * Reset the test-only manager resolver.
     *
     * @return void
     */
    public static function reset_test_manager_resolver(): void {
        self::set_test_manager_resolver();
    }

    /**
     * Return true when the user has already accepted AI policy.
     *
     * @param int $userid
     * @return bool
     */
    public static function is_policy_accepted(int $userid): bool {
        try {
            /** @var \core_ai\manager $aimanager */
            $aimanager = self::$managerresolver
                ? (self::$managerresolver)()
                : \core\di::get(\core_ai\manager::class);
            if (method_exists($aimanager, 'get_user_policy_status')) {
                return (bool)$aimanager->get_user_policy_status($userid);
            }
        } catch (\Throwable $e) {
            // Keep backward compatibility when policy API is unavailable.
            return true;
        }

        return true;
    }
}
