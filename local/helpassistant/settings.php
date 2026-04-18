<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Admin settings for local_helpassistant.
 *
 * @package    local_helpassistant
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage(
        'local_helpassistant',
        get_string('pluginname', 'local_helpassistant')
    );

    $settings->add(new admin_setting_configcheckbox(
        'local_helpassistant/enabled',
        get_string('settings:enabled', 'local_helpassistant'),
        get_string('settings:enabled_desc', 'local_helpassistant'),
        1
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_helpassistant/debugmode',
        get_string('settings:debugmode', 'local_helpassistant'),
        get_string('settings:debugmode_desc', 'local_helpassistant'),
        0
    ));

    $settings->add(new admin_setting_heading(
        'local_helpassistant/context_policy_heading',
        get_string('settings:context_policy_heading', 'local_helpassistant'),
        get_string('settings:context_policy_heading_desc', 'local_helpassistant')
    ));

    // Required fields are fixed ON by the placement context builder.
    // Display as disabled controls for admin clarity.
    $requiredhtml = '<div class="form-check mb-1">'
        . '<input class="form-check-input" type="checkbox" checked disabled>'
        . '<label class="form-check-label">' . s(get_string('settings:required_pageurl', 'local_helpassistant')) . '</label>'
        . '</div>'
        . '<div class="form-check mb-1">'
        . '<input class="form-check-input" type="checkbox" checked disabled>'
        . '<label class="form-check-label">' . s(get_string('settings:required_pagetype', 'local_helpassistant')) . '</label>'
        . '</div>'
        . '<div class="form-check mb-1">'
        . '<input class="form-check-input" type="checkbox" checked disabled>'
        . '<label class="form-check-label">' . s(get_string('settings:required_question', 'local_helpassistant')) . '</label>'
        . '</div>'
        . '<div class="form-check mb-1">'
        . '<input class="form-check-input" type="checkbox" checked disabled>'
        . '<label class="form-check-label">' . s(get_string('settings:required_identifiers', 'local_helpassistant')) . '</label>'
        . '</div>'
        . '<div class="form-check mb-1">'
        . '<input class="form-check-input" type="checkbox" checked disabled>'
        . '<label class="form-check-label">' . s(get_string('settings:required_coursename', 'local_helpassistant')) . '</label>'
        . '</div>'
        . '<div class="form-check mb-1">'
        . '<input class="form-check-input" type="checkbox" checked disabled>'
        . '<label class="form-check-label">' . s(get_string('settings:required_displaylanguage', 'local_helpassistant')) . '</label>'
        . '</div>'
        . '<div class="form-check mb-1">'
        . '<input class="form-check-input" type="checkbox" checked disabled>'
        . '<label class="form-check-label">' . s(get_string('settings:required_isediting', 'local_helpassistant')) . '</label>'
        . '</div>'
        . '<div class="form-check mb-1">'
        . '<input class="form-check-input" type="checkbox" checked disabled>'
        . '<label class="form-check-label">' . s(get_string('settings:required_moodleversion', 'local_helpassistant')) . '</label>'
        . '</div>';

    $settings->add(new admin_setting_heading(
        'local_helpassistant/context_required_locked',
        get_string('settings:required_locked_heading', 'local_helpassistant'),
        $requiredhtml
    ));

    // Optional context toggles are stored in the placement plugin config so
    // context_builder sees exactly the same values.
    $settings->add(new admin_setting_configcheckbox(
        'aiplacement_helpassistant/ctx_pagetitle',
        get_string('settings:ctx_pagetitle', 'local_helpassistant'),
        get_string('settings:ctx_pagetitle_desc', 'local_helpassistant'),
        1
    ));

    $settings->add(new admin_setting_configcheckbox(
        'aiplacement_helpassistant/ctx_maintext',
        get_string('settings:ctx_maintext', 'local_helpassistant'),
        get_string('settings:ctx_maintext_desc', 'local_helpassistant'),
        1
    ));

    $settings->add(new admin_setting_configtext(
        'aiplacement_helpassistant/ctx_page_content_dom_maxnodes',
        get_string('settings:ctx_page_content_dom_maxnodes', 'local_helpassistant'),
        get_string('settings:ctx_page_content_dom_maxnodes_desc', 'local_helpassistant'),
        300,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configcheckbox(
        'aiplacement_helpassistant/ctx_history',
        get_string('settings:ctx_history', 'local_helpassistant'),
        get_string('settings:ctx_history_desc', 'local_helpassistant'),
        1
    ));

    $settings->add(new admin_setting_configtext(
        'aiplacement_helpassistant/ctx_history_max',
        get_string('settings:ctx_history_max', 'local_helpassistant'),
        get_string('settings:ctx_history_max_desc', 'local_helpassistant'),
        10,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configcheckbox(
        'aiplacement_helpassistant/ctx_userroles',
        get_string('settings:ctx_userroles', 'local_helpassistant'),
        get_string('settings:ctx_userroles_desc', 'local_helpassistant'),
        1
    ));

    $settings->add(new admin_setting_configtext(
        'aiplacement_helpassistant/maxcontextchars',
        get_string('settings:maxcontextchars', 'local_helpassistant'),
        get_string('settings:maxcontextchars_desc', 'local_helpassistant'),
        12000,
        PARAM_INT
    ));

    if ($ADMIN->locate('localplugins')) {
        $ADMIN->add('localplugins', $settings);

        $ADMIN->add('localplugins', new admin_externalpage(
            'local_helpassistant_metadata',
            get_string('metadata_page', 'local_helpassistant'),
            new moodle_url('/local/helpassistant/metadata.php'),
            'moodle/site:config'
        ));
    }
}
