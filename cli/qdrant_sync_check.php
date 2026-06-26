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
 * Verify (and optionally repair) that the Qdrant collection is in sync with the
 * block_zwekrag table.
 *
 * Each block_zwekrag row that carries an embedding must have a matching Qdrant
 * point (point id = row id). Drift can occur if an indexing run wrote rows to
 * the DB but its Qdrant upsert did not fire. This script reports:
 *   - missing : rows with an embedding that have no point in Qdrant
 *   - orphan  : points in Qdrant whose backing row no longer exists
 * and with --repair upserts the missing rows and deletes the orphan points.
 *
 * Shares its logic with the scheduled \block_zwekrag\task\qdrant_sync task.
 *
 * Exit code 0 = in sync (after any repair), 2 = drift remaining.
 *
 * Usage (from the Moodle root, as the web user):
 *   php blocks/zwekrag/cli/qdrant_sync_check.php            # report only
 *   php blocks/zwekrag/cli/qdrant_sync_check.php --repair   # fix drift
 *
 * @package    block_zwekrag
 * @copyright  2026 HSD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options, $unrecognised] = cli_get_params(
    ['help' => false, 'repair' => false, 'quiet' => false],
    ['h' => 'help']
);

if ($options['help']) {
    cli_writeln("Check (and optionally repair) Qdrant <-> block_zwekrag sync.\n");
    cli_writeln("  --repair    Upsert missing rows and delete orphan points.");
    cli_writeln("  --quiet     Only print the final summary line.");
    cli_writeln("\nExit code: 0 = in sync, 2 = drift detected.");
    exit(0);
}

$verbose = empty($options['quiet']);

if (get_config('block_zwekrag', 'vector_database') !== 'qdrant') {
    cli_writeln('vector_database is not set to "qdrant" – nothing to check.');
    exit(0);
}

$logger = $verbose ? function (string $msg) {
    cli_writeln($msg);
} : null;

$res = \block_zwekrag\task\qdrant_sync::reconcile(!empty($options['repair']), $logger);

if ($res === null) {
    cli_error('Qdrant is not configured or the collection does not exist. Run migrate_to_qdrant.php first.');
}

if ($res['insync']) {
    cli_writeln("SYNC OK: {$res['dbcount']} rows == {$res['qcount']} points.");
    exit(0);
}

if (empty($options['repair'])) {
    cli_writeln("DRIFT: {$res['missing']} missing, {$res['orphan']} orphan. Run with --repair to fix.");
    exit(2);
}

cli_writeln("DRIFT REMAINS after repair: DB {$res['dbcount']} vs Qdrant {$res['qcount']}.");
exit(2);
