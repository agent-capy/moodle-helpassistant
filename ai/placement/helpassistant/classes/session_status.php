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
 * Session status constants for aiplacement_helpassistant_session.status.
 *
 * @package    aiplacement_helpassistant
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class session_status {
    /** Session is active (messages can be added). */
    const ACTIVE = 0;

    /** Session was explicitly closed by the user. */
    const CLOSED = 1;

    /** Session was automatically expired by the 24-hour cleanup task. */
    const EXPIRED = 2;
}
