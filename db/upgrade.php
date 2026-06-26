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
 * This file keeps track of upgrades to the block_zwekrag block
 *
 * @package    block_zwekrag
 * @copyright  2025 Terus e-Learning
 * @author     Khairu Aqsara <khairu@teruselearning.co.uk>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade code for the Tag Youtube block.
 *
 * @param int $oldversion
 */
function xmldb_block_zwekrag_upgrade($oldversion) {
    global $DB, $CFG, $OUTPUT;

    $dbman = $DB->get_manager();

    if ($oldversion < 2025031102) {
        $table = new xmldb_table('block_zwekrag');

        // Adding fields to table block_zwekrag.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('contenthash', XMLDB_TYPE_CHAR, '64', null, null, null, null);
        $table->add_field('content', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('embedding', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, null, null, null);

        // Adding keys to table block_zwekrag.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('contenthash', XMLDB_KEY_UNIQUE, ['contenthash']);

        // Conditionally launch create table for block_zwekrag.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_block_savepoint(true, 2025031102, 'zwekrag', false);
    }

    if ($oldversion < 2025031103) {
        $table = new xmldb_table('block_zwekrag');
        $moduletype = new xmldb_field('moduletype', XMLDB_TYPE_CHAR, '64', null, null, null, null, null);
        $moduleid = new xmldb_field('moduleid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, null);

        if (!$dbman->field_exists($table, $moduletype)) {
            $dbman->add_field($table, $moduletype);
        }

        if (!$dbman->field_exists($table, $moduleid)) {
            $dbman->add_field($table, $moduleid);
        }

        upgrade_block_savepoint(true, 2025031103, 'zwekrag');
    }

    if ($oldversion < 2025031104) {
        // Define field title to be added to block_zwekrag.
        $table = new xmldb_table('block_zwekrag');
        $field = new xmldb_field('title', XMLDB_TYPE_CHAR, '255', null, null, null, null, null);

        // Conditionally launch add field title.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // ZWEK RAG savepoint reached.
        upgrade_block_savepoint(true, 2025031104, 'zwekrag');
    }

    if ($oldversion < 2025040512) {
        // Get manager.
        $table = new xmldb_table('block_zwekrag');

        // Remove existing unique key.
        $key = new xmldb_key('contenthash', XMLDB_KEY_UNIQUE, ['contenthash']);
        $dbman->drop_key($table, $key);

        // Add new composite unique key.
        $key = new xmldb_key('contenthash_moduleid', XMLDB_KEY_UNIQUE, ['contenthash', 'moduleid']);
        $dbman->add_key($table, $key);

        // ZWEK RAG savepoint reached.
        upgrade_block_savepoint(true, 2025040512, 'zwekrag');
    }

    if ($oldversion < 2026031900) {
        $table = new xmldb_table('block_zwekrag_analytics');

        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('instanceid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userhash', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, null);
        $table->add_field('keywords', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('prompttokens', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('responsetokens', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('totaltokens', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('responsemode', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'search');
        $table->add_field('resultcount', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        $table->add_index('courseid_timecreated', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'timecreated']);
        $table->add_index('instanceid', XMLDB_INDEX_NOTUNIQUE, ['instanceid']);
        $table->add_index('timecreated', XMLDB_INDEX_NOTUNIQUE, ['timecreated']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_block_savepoint(true, 2026031900, 'zwekrag');
    }

    if ($oldversion < 2026032000) {
        $table = new xmldb_table('block_zwekrag');
        $field = new xmldb_field('cmid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'title');

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $index = new xmldb_index('cmid', XMLDB_INDEX_NOTUNIQUE, ['cmid']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        upgrade_block_savepoint(true, 2026032000, 'zwekrag');
    }

    if ($oldversion < 2026032401) {
        // Version 1.4.0-hsd: VTT/SRT subtitle support, URL crawling, Panopto integration.
        // No schema changes needed - new features use existing tables.
        upgrade_block_savepoint(true, 2026032401, 'zwekrag');
    }

    if ($oldversion < 2026032500) {
        // Version 1.5.0-hsd: Task Guard - add sourcetype field to block_zwekrag.
        $table = new xmldb_table('block_zwekrag');
        $field = new xmldb_field('sourcetype', XMLDB_TYPE_CHAR, '32', null, null, null, null, 'cmid');

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $index = new xmldb_index('sourcetype', XMLDB_INDEX_NOTUNIQUE, ['sourcetype']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        upgrade_block_savepoint(true, 2026032500, 'zwekrag');
    }

    return true;
}
