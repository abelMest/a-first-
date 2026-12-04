<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Link a scenario Lesson restored from a course backup to its scenario, so the readiness report can read it.
 *
 * For sites where the command-line builder cannot be run. The Lesson keeps its content; this only records which
 * answer is which option, after checking that every page and answer still matches the scenario file.
 *
 * @package    report_afirst_readiness
 * @copyright  2026 Africa CDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use report_afirst_readiness\local\scenario_builder;

require(__DIR__ . '/../../config.php');

$courseid = required_param('id', PARAM_INT);
$course = get_course($courseid);
require_login($course);
$context = context_course::instance($course->id);
require_capability('moodle/course:manageactivities', $context);
require_capability('report/afirst_readiness:view', $context);

$url = new moodle_url('/report/afirst_readiness/link.php', ['id' => $course->id]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('report');
$PAGE->set_title(get_string('link', 'report_afirst_readiness'));
$PAGE->set_heading($course->fullname);

// Scenario Lessons in the course that have no record yet.
$linked = $DB->get_fieldset_select('report_afirst_readiness', 'lessoncmid', 'courseid = ?', [$course->id]);
$lessons = [];
foreach (get_fast_modinfo($course)->get_instances_of('lesson') as $cm) {
    if (str_starts_with((string)$cm->idnumber, 'AFIRST-RDY-') && !in_array($cm->id, $linked)) {
        $lessons[$cm->id] = $cm->get_formatted_name() . ' (' . $cm->idnumber . ')';
    }
}
$knowledge = scenario_builder::knowledge_checks($course->id);

$error = null;
if (data_submitted() && confirm_sesskey()) {
    $cmid = required_param('lessoncmid', PARAM_INT);
    $scenario = json_decode(required_param('scenario', PARAM_RAW), true);
    $settings = json_decode(optional_param('settings', '', PARAM_RAW) ?: '{}', true);
    if (!isset($lessons[$cmid])) {
        $error = get_string('linknolesson', 'report_afirst_readiness');
    } else if (!is_array($scenario) || !is_array($settings)) {
        $error = get_string('linkbadjson', 'report_afirst_readiness');
    } else if ('AFIRST-RDY-' . ($scenario['id'] ?? '') !== get_fast_modinfo($course)->get_cm($cmid)->idnumber) {
        $error = get_string('linkwrongscenario', 'report_afirst_readiness');
    } else {
        unset($settings['_comment']);
        $settings['knowledge'] = $knowledge;
        try {
            scenario_builder::link($course->id, $cmid, $scenario, $settings);
            redirect(new moodle_url('/report/afirst_readiness/index.php', ['id' => $course->id]),
                get_string('linkdone', 'report_afirst_readiness', count($knowledge)), null,
                \core\output\notification::NOTIFY_SUCCESS);
        } catch (moodle_exception $e) {
            $error = $e->getMessage();
        }
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('link', 'report_afirst_readiness'));
echo html_writer::tag('p', get_string('link_help', 'report_afirst_readiness'));
if ($error) {
    echo $OUTPUT->notification($error, 'error');
}
if (!$lessons) {
    echo $OUTPUT->notification(get_string('linknone', 'report_afirst_readiness'), 'info', false);
    echo $OUTPUT->footer();
    die();
}

echo html_writer::start_tag('form', ['method' => 'post', 'action' => $url->out(false)]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::tag('label', get_string('linklesson', 'report_afirst_readiness'), ['for' => 'lessoncmid',
    'class' => 'form-label d-block']);
echo html_writer::select($lessons, 'lessoncmid', array_key_first($lessons), false, ['id' => 'lessoncmid',
    'class' => 'form-select mb-3']);
echo html_writer::tag('label', get_string('linkscenario', 'report_afirst_readiness'), ['for' => 'scenario',
    'class' => 'form-label d-block']);
echo html_writer::tag('textarea', '', ['name' => 'scenario', 'id' => 'scenario', 'rows' => 8,
    'class' => 'form-control mb-3', 'required' => 'required']);
echo html_writer::tag('label', get_string('linksettings', 'report_afirst_readiness'), ['for' => 'settings',
    'class' => 'form-label d-block']);
echo html_writer::tag('textarea', '', ['name' => 'settings', 'id' => 'settings', 'rows' => 4,
    'class' => 'form-control mb-3']);
echo html_writer::tag('p', get_string('linkknowledge', 'report_afirst_readiness', $knowledge ?
    implode(', ', array_keys($knowledge)) : '-'), ['class' => 'small text-muted']);
echo html_writer::tag('button', get_string('linksubmit', 'report_afirst_readiness'), ['type' => 'submit',
    'class' => 'btn btn-primary']);
echo html_writer::end_tag('form');
echo $OUTPUT->footer();
