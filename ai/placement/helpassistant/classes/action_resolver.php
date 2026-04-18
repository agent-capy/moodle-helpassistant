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
 * Resolves AI action classes supported by this placement.
 *
 * @package    aiplacement_helpassistant
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class action_resolver {

    /**
     * Normalize action class name for manager lookups.
     *
     * @param string $classname
     * @return string
     */
    private static function normalize_action_class(string $classname): string {
        return ltrim($classname, '\\');
    }

    /**
     * Return candidate text action classes in preferred fallback order.
     *
     * @return string[]
     */
    public static function get_candidate_action_classes(): array {
        return [
            \core_ai\aiactions\generate_text::class,
            \core_ai\aiactions\summarise_text::class,
            \core_ai\aiactions\explain_text::class,
        ];
    }

    /**
     * Return candidate actions that exist in this Moodle instance.
     *
     * @return string[]
     */
    public static function get_available_action_classes(): array {
        $available = [];
        foreach (self::get_candidate_action_classes() as $classname) {
            $normalized = self::normalize_action_class($classname);
            if (class_exists($normalized)) {
                $available[] = $normalized;
            }
        }
        return $available;
    }

    /**
     * Return actions that have at least one enabled provider.
     *
     * @param \core_ai\manager $aimanager
     * @param string[] $actions
     * @return string[]
     */
    public static function filter_actions_with_enabled_providers(\core_ai\manager $aimanager, array $actions): array {
        if (empty($actions)) {
            return [];
        }

        $normalizedactions = array_map([self::class, 'normalize_action_class'], $actions);
        $normalizedactions = array_values(array_unique($normalizedactions));

        $providers = $aimanager->get_providers_for_actions($normalizedactions, true);
        $filtered = [];
        foreach ($normalizedactions as $actionclass) {
            if (!empty($providers[$actionclass])) {
                $filtered[] = $actionclass;
            }
        }

        return $filtered;
    }

    /**
     * Resolve the first action class supported by at least one enabled provider.
     *
     * @param \core_ai\manager $aimanager
     * @return string|null
     */
    public static function resolve_first_action_class(\core_ai\manager $aimanager): ?string {
        $actions = self::get_available_action_classes();
        if (empty($actions)) {
            return null;
        }

        $filtered = self::filter_actions_with_enabled_providers($aimanager, $actions);
        return $filtered[0] ?? null;
    }
}