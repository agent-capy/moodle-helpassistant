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

/**
 * Web service function definitions for aiplacement_helpassistant.
 *
 * @package    aiplacement_helpassistant
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [

    // ------------------------------------------------------------------
    // Send a message and receive the AI assistant reply.
    // ------------------------------------------------------------------
    'aiplacement_helpassistant_send_message' => [
        'classname'     => 'aiplacement_helpassistant\external\send_message',
        'description'   => 'Send a user message to the AI help assistant and return the reply.',
        'type'          => 'write',
        'ajax'          => true,
        'loginrequired' => true,
        'capabilities'  => 'local/helpassistant:useassistant',
    ],

    // ------------------------------------------------------------------
    // Retrieve conversation history for a session.
    // ------------------------------------------------------------------
    'aiplacement_helpassistant_get_history' => [
        'classname'     => 'aiplacement_helpassistant\external\get_history',
        'description'   => 'Return the conversation history for a help assistant session.',
        'type'          => 'read',
        'ajax'          => true,
        'loginrequired' => true,
        'capabilities'  => 'local/helpassistant:useassistant',
    ],

    // ------------------------------------------------------------------
    // End (close) a session.
    // ------------------------------------------------------------------
    'aiplacement_helpassistant_end_session' => [
        'classname'     => 'aiplacement_helpassistant\external\end_session',
        'description'   => 'Close a help assistant session and delete its message bodies.',
        'type'          => 'write',
        'ajax'          => true,
        'loginrequired' => true,
        'capabilities'  => 'local/helpassistant:useassistant',
    ],
];
