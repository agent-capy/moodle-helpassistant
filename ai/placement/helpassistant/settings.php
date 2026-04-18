<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Settings for AI placement help assistant.
 *
 * @package    aiplacement_helpassistant
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage(
        'aiplacement_helpassistant',
        get_string('pluginname', 'aiplacement_helpassistant')
    );

    $settings->add(new admin_setting_heading(
        'aiplacement_helpassistant/provider_heading',
        get_string('setting_provider_heading', 'aiplacement_helpassistant'),
        get_string('setting_provider_heading_desc', 'aiplacement_helpassistant')
    ));

    $settings->add(new admin_setting_configtext(
        'aiplacement_helpassistant/maxcontextchars',
        get_string('setting_maxcontextchars', 'aiplacement_helpassistant'),
        get_string('setting_maxcontextchars_desc', 'aiplacement_helpassistant'),
        12000,
        PARAM_INT
    ));

    // -----------------------------------------------------------------------
    // Context policy — required fields (informational, always ON).
    // -----------------------------------------------------------------------
    $settings->add(new admin_setting_heading(
        'aiplacement_helpassistant/ctx_required_heading',
        get_string('setting_ctx_required_heading', 'aiplacement_helpassistant'),
        get_string('setting_ctx_required_heading_desc', 'aiplacement_helpassistant')
    ));

    // -----------------------------------------------------------------------
    // Context policy — optional fields (admin can toggle).
    // -----------------------------------------------------------------------
    $settings->add(new admin_setting_heading(
        'aiplacement_helpassistant/ctx_optional_heading',
        get_string('setting_ctx_optional_heading', 'aiplacement_helpassistant'),
        ''
    ));

    $settings->add(new admin_setting_configcheckbox(
        'aiplacement_helpassistant/ctx_pagetitle',
        get_string('setting_ctx_pagetitle', 'aiplacement_helpassistant'),
        get_string('setting_ctx_pagetitle_desc', 'aiplacement_helpassistant'),
        1
    ));

    $settings->add(new admin_setting_configcheckbox(
        'aiplacement_helpassistant/ctx_maintext',
        get_string('setting_ctx_maintext', 'aiplacement_helpassistant'),
        get_string('setting_ctx_maintext_desc', 'aiplacement_helpassistant'),
        1
    ));

    $settings->add(new admin_setting_configtext(
        'aiplacement_helpassistant/ctx_page_content_dom_maxnodes',
        get_string('setting_ctx_page_content_dom_maxnodes', 'aiplacement_helpassistant'),
        get_string('setting_ctx_page_content_dom_maxnodes_desc', 'aiplacement_helpassistant'),
        300,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configcheckbox(
        'aiplacement_helpassistant/ctx_history',
        get_string('setting_ctx_history', 'aiplacement_helpassistant'),
        get_string('setting_ctx_history_desc', 'aiplacement_helpassistant'),
        1
    ));

    $settings->add(new admin_setting_configtext(
        'aiplacement_helpassistant/ctx_history_max',
        get_string('setting_ctx_history_max', 'aiplacement_helpassistant'),
        get_string('setting_ctx_history_max_desc', 'aiplacement_helpassistant'),
        10,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configcheckbox(
        'aiplacement_helpassistant/ctx_userroles',
        get_string('setting_ctx_userroles', 'aiplacement_helpassistant'),
        get_string('setting_ctx_userroles_desc', 'aiplacement_helpassistant'),
        1
    ));

    // Parent category keys can differ between Moodle versions.
    // Add to the first existing AI placement category to avoid hard failures.
    if ($ADMIN->locate('aiplacementplugins')) {
        $ADMIN->add('aiplacementplugins', $settings);
    } else if ($ADMIN->locate('aiplacements')) {
        $ADMIN->add('aiplacements', $settings);
    }
}
