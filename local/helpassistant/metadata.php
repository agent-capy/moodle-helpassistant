<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Admin metadata list for help assistant sessions.
 *
 * @package    local_helpassistant
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

require_login();
require_admin();
admin_externalpage_setup('local_helpassistant_metadata');

$baseurl = new moodle_url('/local/helpassistant/metadata.php');
$PAGE->set_url($baseurl);
$PAGE->set_context(context_system::instance());
$PAGE->set_title(get_string('metadata_page', 'local_helpassistant'));
$PAGE->set_heading(get_string('metadata_page', 'local_helpassistant'));

$datefrom = optional_param('datefrom', '', PARAM_RAW_TRIMMED);
$dateto = optional_param('dateto', '', PARAM_RAW_TRIMMED);
$userid = optional_param('userid', 0, PARAM_INT);
$courseid = optional_param('courseid', 0, PARAM_INT);
$resolved = optional_param('resolved', 'all', PARAM_ALPHA);

$params = [];
$where = ['1 = 1'];

if ($datefrom !== '') {
    $fromts = strtotime($datefrom . ' 00:00:00');
    if ($fromts !== false) {
        $where[] = 's.timecreated >= :datefrom';
        $params['datefrom'] = $fromts;
    }
}

if ($dateto !== '') {
    $tots = strtotime($dateto . ' 23:59:59');
    if ($tots !== false) {
        $where[] = 's.timecreated <= :dateto';
        $params['dateto'] = $tots;
    }
}

if ($userid > 0) {
    $where[] = 's.userid = :userid';
    $params['userid'] = $userid;
}

if ($courseid > 0) {
    $where[] = 's.courseid = :courseid';
    $params['courseid'] = $courseid;
}

if ($resolved === 'yes') {
    $where[] = 's.resolved = :resolvedyes';
    $params['resolvedyes'] = 1;
} else if ($resolved === 'no') {
    $where[] = 's.resolved = :resolvedno';
    $params['resolvedno'] = 0;
} else if ($resolved === 'unknown') {
    $where[] = 's.resolved IS NULL';
}

$sql = "SELECT s.id,
               s.userid,
               s.courseid,
               s.timecreated,
               s.timeclosed,
               s.summary,
               s.resolved,
               s.turncount,
               s.tokensinput,
               s.tokensoutput,
               u.firstname,
               u.lastname,
            u.firstnamephonetic,
            u.lastnamephonetic,
            u.middlename,
            u.alternatename,
               u.username,
               c.fullname AS coursename
          FROM {aiplacement_helpassistant_session} s
          JOIN {user} u
            ON u.id = s.userid
          JOIN {course} c
            ON c.id = s.courseid
         WHERE " . implode(' AND ', $where) . "
      ORDER BY s.timecreated DESC";

$records = $DB->get_records_sql($sql, $params, 0, 500);

$resolvedlabels = [
    'all' => get_string('metadata_resolved_all', 'local_helpassistant'),
    'yes' => get_string('metadata_resolved_yes', 'local_helpassistant'),
    'no' => get_string('metadata_resolved_no', 'local_helpassistant'),
    'unknown' => get_string('metadata_resolved_unknown', 'local_helpassistant'),
];

$filterform = html_writer::start_tag('form', ['method' => 'get', 'action' => $baseurl, 'class' => 'mb-3']);
$filterform .= html_writer::start_div('row gx-3 gy-2 align-items-end');

$filterform .= html_writer::start_div('col-md-2');
$filterform .= html_writer::tag('label', get_string('metadata_date_from', 'local_helpassistant'), ['class' => 'form-label', 'for' => 'lh_datefrom']);
$filterform .= html_writer::empty_tag('input', ['id' => 'lh_datefrom', 'type' => 'date', 'name' => 'datefrom', 'value' => $datefrom, 'class' => 'form-control']);
$filterform .= html_writer::end_div();

$filterform .= html_writer::start_div('col-md-2');
$filterform .= html_writer::tag('label', get_string('metadata_date_to', 'local_helpassistant'), ['class' => 'form-label', 'for' => 'lh_dateto']);
$filterform .= html_writer::empty_tag('input', ['id' => 'lh_dateto', 'type' => 'date', 'name' => 'dateto', 'value' => $dateto, 'class' => 'form-control']);
$filterform .= html_writer::end_div();

$filterform .= html_writer::start_div('col-md-2');
$filterform .= html_writer::tag('label', get_string('metadata_userid', 'local_helpassistant'), ['class' => 'form-label', 'for' => 'lh_userid']);
$filterform .= html_writer::empty_tag('input', ['id' => 'lh_userid', 'type' => 'number', 'min' => '0', 'name' => 'userid', 'value' => $userid > 0 ? $userid : '', 'class' => 'form-control']);
$filterform .= html_writer::end_div();

$filterform .= html_writer::start_div('col-md-2');
$filterform .= html_writer::tag('label', get_string('metadata_courseid', 'local_helpassistant'), ['class' => 'form-label', 'for' => 'lh_courseid']);
$filterform .= html_writer::empty_tag('input', ['id' => 'lh_courseid', 'type' => 'number', 'min' => '0', 'name' => 'courseid', 'value' => $courseid > 0 ? $courseid : '', 'class' => 'form-control']);
$filterform .= html_writer::end_div();

$filterform .= html_writer::start_div('col-md-2');
$filterform .= html_writer::tag('label', get_string('metadata_resolved', 'local_helpassistant'), ['class' => 'form-label', 'for' => 'lh_resolved']);
$filterform .= html_writer::start_tag('select', ['id' => 'lh_resolved', 'name' => 'resolved', 'class' => 'form-select']);
foreach ($resolvedlabels as $value => $label) {
    $attrs = ['value' => $value];
    if ($resolved === $value) {
        $attrs['selected'] = 'selected';
    }
    $filterform .= html_writer::tag('option', $label, $attrs);
}
$filterform .= html_writer::end_tag('select');
$filterform .= html_writer::end_div();

$filterform .= html_writer::start_div('col-md-2 d-flex gap-2');
$filterform .= html_writer::empty_tag('input', ['type' => 'submit', 'class' => 'btn btn-primary', 'value' => get_string('metadata_apply_filters', 'local_helpassistant')]);
$filterform .= html_writer::link($baseurl, get_string('metadata_reset_filters', 'local_helpassistant'), ['class' => 'btn btn-secondary']);
$filterform .= html_writer::end_div();

$filterform .= html_writer::end_div();
$filterform .= html_writer::end_tag('form');

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('metadata_heading', 'local_helpassistant'));
echo html_writer::tag('p', get_string('metadata_desc', 'local_helpassistant'));
echo html_writer::tag('h5', get_string('metadata_filter_heading', 'local_helpassistant'));
echo $filterform;

if (empty($records)) {
    echo $OUTPUT->notification(get_string('metadata_no_records', 'local_helpassistant'), 'info');
    echo $OUTPUT->footer();
    exit;
}

$table = new html_table();
$table->head = [
    get_string('metadata_col_started', 'local_helpassistant'),
    get_string('metadata_col_closed', 'local_helpassistant'),
    get_string('metadata_col_summary', 'local_helpassistant'),
    get_string('metadata_col_resolved', 'local_helpassistant'),
    get_string('metadata_col_turncount', 'local_helpassistant'),
    get_string('metadata_col_tokens', 'local_helpassistant'),
    get_string('metadata_col_user', 'local_helpassistant'),
    get_string('metadata_col_course', 'local_helpassistant'),
];

foreach ($records as $r) {
    $resolvedlabel = get_string('metadata_resolved_unknown', 'local_helpassistant');
    if (!is_null($r->resolved)) {
        $resolvedlabel = ((int)$r->resolved === 1)
            ? get_string('metadata_resolved_yes', 'local_helpassistant')
            : get_string('metadata_resolved_no', 'local_helpassistant');
    }

    $closed = empty($r->timeclosed) ? '-' : userdate((int)$r->timeclosed);
    $summary = trim((string)($r->summary ?? ''));
    if ($summary === '') {
        $summary = '-';
    }

    $tokensin = (int)$r->tokensinput;
    $tokensout = (int)$r->tokensoutput;
    $tokenstotal = $tokensin + $tokensout;

    $userlabel = fullname($r) . ' (' . s($r->username) . ', ID:' . (int)$r->userid . ')';
    $courselabel = s($r->coursename) . ' (ID:' . (int)$r->courseid . ')';

    $table->data[] = [
        userdate((int)$r->timecreated),
        $closed,
        format_string($summary, true, ['context' => context_system::instance()]),
        $resolvedlabel,
        (int)$r->turncount,
        $tokensin . ' / ' . $tokensout . ' / ' . $tokenstotal,
        $userlabel,
        $courselabel,
    ];
}

echo html_writer::table($table);
echo $OUTPUT->footer();
