<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_helpassistant;

defined('MOODLE_INTERNAL') || die();

use core\hook\output\before_standard_footer_html;
use core\hook\output\before_footer_html_generation;

/**
 * Hook callback handlers for local_helpassistant.
 *
 * @package    local_helpassistant
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {

    /** @var bool Guards against double-injection when both hooks fire. */
    private static bool $injected = false;

    /**
     * Callback for Moodle 4.4–5.0 (before_standard_footer_html).
     *
     * @param before_standard_footer_html $hook
     * @return void
     */
    public static function before_standard_footer_html(before_standard_footer_html $hook): void {
        if (self::$injected) {
            return;
        }
        self::inject($hook);
    }

    /**
     * Callback for Moodle 5.1+ (before_footer_html_generation).
     *
     * @param before_footer_html_generation $hook
     * @return void
     */
    public static function before_footer_html_generation(before_footer_html_generation $hook): void {
        if (self::$injected) {
            return;
        }
        self::inject($hook);
    }

    /**
     * Inject the launcher HTML into the page.
     *
     * All display conditions are evaluated inline here to avoid any ambiguity
     * about which compiled version of a helper method is executed.
     *
     * @param object $hook  Hook instance exposing add_html().
     * @return void
     */
    private static function inject(object $hook): void {
        global $PAGE, $OUTPUT, $CFG;

        if (during_initial_install()) {
            return;
        }

        // --- Collect all gate values inline (no helper method call) ------------
        $ctx       = $PAGE->context ?? null;
        $ctxtype   = $ctx ? get_class($ctx) : '';

        $loggedin  = isloggedin() && !isguestuser();
        $debugmode = $loggedin && (bool)get_config('local_helpassistant', 'debugmode');
        $isadmin   = $loggedin && has_capability('moodle/site:config', \context_system::instance());

        // get_config() returns false when the setting was never saved.
        // Treat that the same as the settings.php default (enabled = 1).
        $rawenabled = get_config('local_helpassistant', 'enabled');
        $enabled    = ($rawenabled === false) || (bool)$rawenabled;

        $incourse   = $ctx && (
            ($ctx instanceof \context_course) || ($ctx instanceof \context_module)
        );
        $capuse     = $incourse
                      ? has_capability('local/helpassistant:useassistant', $ctx)
                      : false;

        // Gate: show if (debugmode + admin) OR (enabled + course context + capability)
        $show = ($debugmode && $isadmin) || ($loggedin && $enabled && $incourse && $capuse);
        // -----------------------------------------------------------------------

        // Debug badge: visible in debugmode for site admins, shows each condition.
        if ($debugmode && $isadmin) {
            $ctxshort = basename(str_replace('\\', '/', $ctxtype));
            $parts = [
                'ctx:'     . htmlspecialchars($ctxshort, ENT_QUOTES, 'UTF-8'),
                'en:'      . var_export($rawenabled, true),
                'incourse:'. ($incourse ? 'y' : 'n'),
                'cap_use:' . ($capuse ? 'y' : 'n'),
                'show:'    . ($show ? 'YES' : 'NO'),
            ];
            $hook->add_html(
                '<div style="position:fixed;top:0;right:0;z-index:99999;'
                . 'background:#060;color:#fff;padding:3px 8px;font:11px monospace;'
                . 'pointer-events:none;max-width:100vw;word-break:break-all">'
                . implode(' | ', $parts)
                . '</div>'
            );
        }

        if (!$show) {
            return;
        }

        self::$injected = true;

        $iconhtml = $OUTPUT->pix_icon(
            't/messages',
            get_string('launch_assistant', 'local_helpassistant'),
            'core',
            ['class' => 'local-helpassistant-launcher__icon']
        );

        $courseid = !empty($PAGE->course->id) ? (int)$PAGE->course->id : 0;
        $moduleid = ($ctx instanceof \context_module) ? (int)$ctx->instanceid : 0;

        $config = [
            'courseid'  => $courseid,
            'moduleid'  => $moduleid,
            'pageurl'   => qualified_me(),
            'pagetype'  => (string)($PAGE->pagetype ?? ''),
            'pagetitle' => (string)($PAGE->title ?? ''),
            'debugmode' => $debugmode,
            'isdeveloperdebug' => ((int)($CFG->debug ?? 0) & DEBUG_DEVELOPER) === DEBUG_DEVELOPER,
        ];

        $cssurl = (new \moodle_url('/local/helpassistant/styles.css'))->out();
        $hook->add_html('<link rel="stylesheet" href="' . $cssurl . '">');
        $hook->add_html($OUTPUT->render_from_template('local_helpassistant/launcher', [
            'label'        => get_string('launch_assistant', 'local_helpassistant'),
            'iconhtml'     => $iconhtml,
            'paneltitle'   => get_string('panel_title', 'local_helpassistant'),
            'closepanel'   => get_string('close_panel', 'local_helpassistant'),
            'sendlabel'    => get_string('send_message', 'local_helpassistant'),
            'endlabel'     => get_string('end_session', 'local_helpassistant'),
            'resolverequestlabel' => get_string('end_session_resolve_prompt', 'local_helpassistant'),
            'resolveyeslabel' => get_string('end_session_resolved_yes', 'local_helpassistant'),
            'resolvenolabel' => get_string('end_session_resolved_no', 'local_helpassistant'),
            'resolvecancellabel' => get_string('end_session_cancel', 'local_helpassistant'),
            'placeholder'  => get_string('message_placeholder', 'local_helpassistant'),
            'waitinglabel' => get_string('waiting_response', 'local_helpassistant'),
            'emptylabel'   => get_string('history_empty', 'local_helpassistant'),
            'sessionended' => get_string('session_ended', 'local_helpassistant'),
            'configjson'   => json_encode($config, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE),
        ]));
    }
}
