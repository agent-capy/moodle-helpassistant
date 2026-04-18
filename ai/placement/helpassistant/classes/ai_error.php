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
 * Error type constants for AI provider call failures.
 *
 * @package    aiplacement_helpassistant
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ai_error {
    /** Authentication failure (e.g. invalid API key, 401). */
    const AUTH = 'auth';

    /** Rate limit exceeded (HTTP 429). */
    const RATE_LIMIT = 'rate_limit';

    /** Upstream server error (HTTP 5xx). */
    const SERVER = 'server';

    /** Request timed out. */
    const TIMEOUT = 'timeout';

    /** Invalid or oversized input rejected before sending. */
    const INPUT = 'input';

    /** User has not accepted the Moodle AI user policy yet. */
    const POLICY_REQUIRED = 'policy_required';

    /** No compatible core action class exists in this Moodle instance. */
    const ACTION_CLASS_MISSING = 'action_class_missing';

    /** No enabled provider supports any available action for this placement. */
    const PROVIDER_NOT_CONFIGURED = 'provider_not_configured';

    /** Provider metadata/DI was unavailable while resolving actions. */
    const PROVIDER_DI_UNAVAILABLE = 'provider_di_unavailable';

    /** Unexpected / unclassified error. */
    const UNKNOWN = 'unknown';

    /**
     * Derive an error type from an HTTP status code.
     *
     * @param int $httpstatus
     * @return string One of the ai_error::* constants.
     */
    public static function from_http_status(int $httpstatus): string {
        if ($httpstatus === 401 || $httpstatus === 403) {
            return self::AUTH;
        }
        if ($httpstatus === 429) {
            return self::RATE_LIMIT;
        }
        if ($httpstatus >= 500) {
            return self::SERVER;
        }
        return self::UNKNOWN;
    }
}
