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
 * Library functions for zwekrag block
 *
 * @package    block_zwekrag
 * @copyright  2025 Terus e-Learning
 * @author     Khairu Aqsara <khairu@teruselearning.co.uk>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Load block settings
 *
 * @return admin_settingpage The settings page
 */
function block_zwekrag_load_settings() {
    global $CFG;
    require_once($CFG->libdir . '/adminlib.php');

    $settings = new admin_settingpage('block_zwekrag', get_string('pluginname', 'block_zwekrag'));
    return $settings;
}

/**
 * Get vector database type
 *
 * @return string The configured vector database type or default 'flatfile'
 */
function block_zwekrag_get_vectordb_type() {
    return get_config('block_zwekrag', 'vector_database') ?: 'flatfile';
}

/**
 * Check if a course has a zwekrag block instance with index_hidden enabled.
 *
 * @param int $courseid The course ID
 * @return bool True if hidden content should be indexed for this course
 */
function block_zwekrag_course_indexes_hidden($courseid) {
    global $DB;

    $contextid = $DB->get_field('context', 'id',
        ['contextlevel' => CONTEXT_COURSE, 'instanceid' => $courseid], IGNORE_MISSING);
    if (!$contextid) {
        return false;
    }

    $instances = $DB->get_records('block_instances',
        ['blockname' => 'zwekrag', 'parentcontextid' => $contextid], '', 'id, configdata');

    foreach ($instances as $instance) {
        if (!empty($instance->configdata)) {
            $config = @unserialize(base64_decode($instance->configdata));
            if ($config && !empty($config->index_hidden)) {
                return true;
            }
        }
    }
    return false;
}
