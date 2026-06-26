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
 * Task schedule configuration for the plugintype_pluginname plugin.
 *
 * @package    block_zwekrag
 * @copyright  2025 Terus e-Learning
 * @author     Khairu Aqsara <khairu@teruselearning.co.uk>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

 defined('MOODLE_INTERNAL') || die();

$tasks = [
    [
        'classname' => 'block_zwekrag\task\datainitializer',
        'blocking' => 0,
        'minute' => '0',     // Run at minute 0.
        'hour' => '3',       // Run at 3 AM.
        'day' => '*',        // Every day.
        'month' => '*',      // Every month.
        'dayofweek' => '*',  // Every day of the week.
    ],
    [
        'classname' => 'block_zwekrag\task\analytics_cleanup',
        'blocking' => 0,
        'minute' => '30',    // Run at minute 30.
        'hour' => '4',       // Run at 4:30 AM.
        'day' => '*',        // Every day.
        'month' => '*',      // Every month.
        'dayofweek' => '*',  // Every day of the week.
    ],
    [
        // Safety net: reconcile Qdrant with the block_zwekrag table and repair drift.
        'classname' => 'block_zwekrag\task\qdrant_sync',
        'blocking' => 0,
        'minute' => '45',    // Run at minute 45.
        'hour' => '4',       // Run at 4:45 AM, after the nightly indexing run.
        'day' => '*',        // Every month day.
        'month' => '*',      // Every month.
        'dayofweek' => '0',  // Weekly, on Sundays.
    ],
];
