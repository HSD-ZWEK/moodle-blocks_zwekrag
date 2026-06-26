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

namespace block_zwekrag\task;

/**
 * Scheduled task to clean up old analytics records.
 *
 * @package    block_zwekrag
 * @copyright  2025 Terus e-Learning
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class analytics_cleanup extends \core\task\scheduled_task {

    /**
     * Return the task's name.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_analytics_cleanup', 'block_zwekrag');
    }

    /**
     * Execute the task.
     */
    public function execute() {
        global $DB;

        if (!get_config('block_zwekrag', 'enableanalytics')) {
            return;
        }

        $retentiondays = (int) get_config('block_zwekrag', 'analytics_retention');
        if ($retentiondays <= 0) {
            $retentiondays = 90;
        }

        $cutoff = time() - ($retentiondays * DAYSECS);

        $deleted = $DB->count_records_select('block_zwekrag_analytics', 'timecreated < :cutoff', ['cutoff' => $cutoff]);
        if ($deleted > 0) {
            $DB->delete_records_select('block_zwekrag_analytics', 'timecreated < :cutoff', ['cutoff' => $cutoff]);
            mtrace("block_zwekrag: Deleted {$deleted} analytics records older than {$retentiondays} days.");
        } else {
            mtrace("block_zwekrag: No analytics records to clean up.");
        }
    }
}
