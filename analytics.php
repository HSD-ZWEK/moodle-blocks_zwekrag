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
 * Analytics dashboard for ZWEK RAG block.
 *
 * @package    block_zwekrag
 * @copyright  2025 Terus e-Learning
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

$courseid   = optional_param('courseid', 0, PARAM_INT);
$instanceid = optional_param('instanceid', 0, PARAM_INT);
$days       = optional_param('days', 30, PARAM_INT);

require_login();

// Check if analytics is enabled.
if (!get_config('block_zwekrag', 'enableanalytics')) {
    throw new moodle_exception('analytics_not_enabled', 'block_zwekrag');
}

// Determine context and check capability.
if ($courseid > 0) {
    $course = get_course($courseid);
    $context = context_course::instance($courseid);
    require_capability('block/zwekrag:viewanalytics', $context);
    $PAGE->set_course($course);
} else {
    $context = context_system::instance();
    require_capability('block/zwekrag:viewanalytics', $context);
    $PAGE->set_context($context);
}

$PAGE->set_url(new moodle_url('/blocks/zwekrag/analytics.php', [
    'courseid' => $courseid,
    'instanceid' => $instanceid,
    'days' => $days,
]));
$PAGE->set_pagelayout('report');

if ($courseid > 0) {
    $PAGE->set_title(get_string('analytics_for_course', 'block_zwekrag', $course->shortname));
    $PAGE->set_heading(get_string('analytics_for_course', 'block_zwekrag', $course->shortname));
} else {
    $PAGE->set_title(get_string('analytics_dashboard', 'block_zwekrag'));
    $PAGE->set_heading(get_string('analytics_dashboard', 'block_zwekrag'));
}

// Time range.
$timestart = time() - ($days * DAYSECS);

// Build SQL conditions.
$conditions = ['timecreated >= :timestart'];
$params = ['timestart' => $timestart];

if ($courseid > 0) {
    $conditions[] = 'courseid = :courseid';
    $params['courseid'] = $courseid;
}
if ($instanceid > 0) {
    $conditions[] = 'instanceid = :instanceid';
    $params['instanceid'] = $instanceid;
}

$where = implode(' AND ', $conditions);

// Fetch summary statistics.
$summary = $DB->get_record_sql(
    "SELECT COUNT(*) AS totalqueries,
            COUNT(DISTINCT userhash) AS uniqueusers,
            SUM(prompttokens) AS totalprompt,
            SUM(responsetokens) AS totalresponse,
            SUM(totaltokens) AS totaltokens
       FROM {block_zwekrag_analytics}
      WHERE $where",
    $params
);

$avgperday = 0;
if ($days > 0 && $summary->totalqueries > 0) {
    $actualdayspan = max(1, ceil((time() - $timestart) / DAYSECS));
    $avgperday = round($summary->totalqueries / $actualdayspan, 1);
}

// Queries per day for line chart (database-agnostic: group by day number).
$dailyraw = $DB->get_records_sql(
    "SELECT FLOOR(timecreated / 86400) AS daynum,
            COUNT(*) AS querycount
       FROM {block_zwekrag_analytics}
      WHERE $where
   GROUP BY FLOOR(timecreated / 86400)
   ORDER BY daynum ASC",
    $params
);
$dailydata = [];
foreach ($dailyraw as $row) {
    $obj = new stdClass();
    $obj->querydate = date('Y-m-d', $row->daynum * 86400);
    $obj->querycount = $row->querycount;
    $dailydata[] = $obj;
}

// Mode distribution.
$modedist = $DB->get_records_sql(
    "SELECT responsemode, COUNT(*) AS cnt
       FROM {block_zwekrag_analytics}
      WHERE $where
   GROUP BY responsemode",
    $params
);

// Top keywords — explode comma-separated keywords, aggregate.
$allrecords = $DB->get_records_sql(
    "SELECT id, keywords
       FROM {block_zwekrag_analytics}
      WHERE $where AND keywords IS NOT NULL AND keywords != ''",
    $params
);

$keywordcounts = [];
foreach ($allrecords as $rec) {
    $terms = explode(',', $rec->keywords);
    foreach ($terms as $term) {
        $term = trim($term);
        if ($term !== '') {
            if (!isset($keywordcounts[$term])) {
                $keywordcounts[$term] = 0;
            }
            $keywordcounts[$term]++;
        }
    }
}
arsort($keywordcounts);
$topkeywords = array_slice($keywordcounts, 0, 20, true);

// Available courses for filter dropdown (only when viewing all courses).
$courseoptions = [];
if ($courseid == 0) {
    $usedcourses = $DB->get_records_sql(
        "SELECT DISTINCT courseid
           FROM {block_zwekrag_analytics}
          WHERE timecreated >= :timestart AND courseid > 0",
        ['timestart' => $timestart]
    );
    foreach ($usedcourses as $uc) {
        $crs = $DB->get_record('course', ['id' => $uc->courseid], 'id, shortname, fullname');
        if ($crs) {
            $courseoptions[$crs->id] = $crs->shortname . ': ' . $crs->fullname;
        }
    }
}

// Output.
echo $OUTPUT->header();

// Course filter dropdown.
if ($courseid == 0 && !empty($courseoptions)) {
    echo html_writer::start_div('mb-3');
    echo html_writer::tag('label', get_string('filter_by_course', 'block_zwekrag'), [
        'for' => 'coursefilter', 'class' => 'mr-2 font-weight-bold',
    ]);
    $filteroptions = [0 => get_string('all_courses', 'block_zwekrag')] + $courseoptions;
    $filterurl = new moodle_url('/blocks/zwekrag/analytics.php', ['days' => $days, 'instanceid' => $instanceid]);
    echo html_writer::select($filteroptions, 'courseid', $courseid, null, [
        'id' => 'coursefilter',
        'class' => 'custom-select w-auto',
        'onchange' => 'window.location.href="' . $filterurl->out(false) . '&courseid=" + this.value',
    ]);
    echo html_writer::end_div();
}

// Days filter.
echo html_writer::start_div('mb-3');
$daysurl = new moodle_url('/blocks/zwekrag/analytics.php', [
    'courseid' => $courseid, 'instanceid' => $instanceid,
]);
$daysoptions = [7 => get_string('last_n_days', 'block_zwekrag', 7),
    14 => get_string('last_n_days', 'block_zwekrag', 14),
    30 => get_string('last_n_days', 'block_zwekrag', 30),
    90 => get_string('last_n_days', 'block_zwekrag', 90),
    180 => get_string('last_n_days', 'block_zwekrag', 180),
    365 => get_string('last_n_days', 'block_zwekrag', 365)];
echo html_writer::select($daysoptions, 'days', $days, null, [
    'class' => 'custom-select w-auto',
    'onchange' => 'window.location.href="' . $daysurl->out(false) . '&days=" + this.value',
]);
echo html_writer::end_div();

// Summary cards.
echo html_writer::start_div('card-deck mb-4');

$cards = [
    ['total_queries', $summary->totalqueries ?? 0],
    ['unique_users', $summary->uniqueusers ?? 0],
    ['avg_queries_per_day', $avgperday],
    ['total_tokens', number_format($summary->totaltokens ?? 0)],
];

foreach ($cards as $card) {
    echo html_writer::start_div('card text-center');
    echo html_writer::start_div('card-body');
    echo html_writer::tag('h5', get_string($card[0], 'block_zwekrag'), ['class' => 'card-title text-muted']);
    echo html_writer::tag('p', $card[1], ['class' => 'card-text h2']);
    echo html_writer::end_div();
    echo html_writer::end_div();
}

echo html_writer::end_div();

// Check if we have any data at all.
if (empty($summary->totalqueries) || $summary->totalqueries == 0) {
    echo $OUTPUT->notification(get_string('no_analytics_data', 'block_zwekrag'), 'info');
    echo $OUTPUT->footer();
    die;
}

// Queries per day — line chart.
echo html_writer::tag('h3', get_string('queries_per_day', 'block_zwekrag'), ['class' => 'mt-4 mb-3']);

$chart = new \core\chart_line();
$chart->set_smooth(true);
$labels = [];
$values = [];
foreach ($dailydata as $row) {
    $labels[] = $row->querydate;
    $values[] = (int) $row->querycount;
}
$series = new \core\chart_series(get_string('total_queries', 'block_zwekrag'), $values);
$chart->add_series($series);
$chart->set_labels($labels);
echo $OUTPUT->render($chart);

// Mode distribution — bar chart.
echo html_writer::tag('h3', get_string('mode_distribution', 'block_zwekrag'), ['class' => 'mt-4 mb-3']);

$chart2 = new \core\chart_bar();
$modelabels = [];
$modevalues = [];
foreach ($modedist as $row) {
    $modelabels[] = $row->responsemode;
    $modevalues[] = (int) $row->cnt;
}
$series2 = new \core\chart_series(get_string('total_queries', 'block_zwekrag'), $modevalues);
$chart2->add_series($series2);
$chart2->set_labels($modelabels);
echo $OUTPUT->render($chart2);

// Top keywords table.
echo html_writer::tag('h3', get_string('top_keywords', 'block_zwekrag'), ['class' => 'mt-4 mb-3']);

if (!empty($topkeywords)) {
    $table = new html_table();
    $table->head = [
        get_string('keyword', 'block_zwekrag'),
        get_string('frequency', 'block_zwekrag'),
    ];
    $table->attributes['class'] = 'table table-striped table-sm';
    foreach ($topkeywords as $kw => $count) {
        $table->data[] = [s($kw), $count];
    }
    echo html_writer::table($table);
} else {
    echo html_writer::tag('p', get_string('no_analytics_data', 'block_zwekrag'), ['class' => 'text-muted']);
}

echo $OUTPUT->footer();
