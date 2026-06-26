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
 * One-off migration: copy existing embeddings from the block_zwekrag table
 * into the configured Qdrant collection (point id = row id). Does NOT re-embed.
 *
 * Usage (from the Moodle root, as the web user):
 *   php blocks/zwekrag/cli/migrate_to_qdrant.php
 *   php blocks/zwekrag/cli/migrate_to_qdrant.php --dry-run
 *
 * @package    block_zwekrag
 * @copyright  2026 HSD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/blocks/zwekrag/lib.php');

[$options, $unrecognised] = cli_get_params(
    ['help' => false, 'dry-run' => false, 'batch' => 200],
    ['h' => 'help']
);

if ($options['help']) {
    cli_writeln("Migrate existing block_zwekrag embeddings into Qdrant.\n");
    cli_writeln("  --dry-run   Only count/report, do not write to Qdrant.");
    cli_writeln("  --batch=N   Upsert batch size (default 200).");
    exit(0);
}

$vs = new \block_zwekrag\vectorstore();
if (!$vs->is_configured()) {
    cli_error('Qdrant is not configured. Set vectordb_host and vectordb_password (API key) first.');
}

// Determine the embedding dimension from a sample row.
$sample = $DB->get_record_sql(
    "SELECT embedding FROM {block_zwekrag} WHERE embedding IS NOT NULL AND " . $DB->sql_isnotempty('block_zwekrag', 'embedding', false, false) . " LIMIT 1"
);
if (!$sample) {
    cli_error('No embeddings found in block_zwekrag.');
}
$samplevec = @unserialize($sample->embedding);
if (!is_array($samplevec) || empty($samplevec)) {
    cli_error('Could not unserialize a sample embedding.');
}
$dim = count($samplevec);
cli_writeln("Embedding dimension: $dim");

$total = $DB->count_records_select('block_zwekrag', 'embedding IS NOT NULL');
cli_writeln("Rows with embeddings: $total");

if ($options['dry-run']) {
    cli_writeln('Dry run – nothing written.');
    exit(0);
}

$vs->ensure_collection($dim);
cli_writeln("Collection ready. Migrating ...");

$batchsize = max(1, (int)$options['batch']);
$rs = $DB->get_recordset_select('block_zwekrag', 'embedding IS NOT NULL', [],
    'id ASC', 'id, moduleid, sourcetype, embedding');

$batch = [];
$done = 0;
$skipped = 0;
foreach ($rs as $row) {
    $vec = @unserialize($row->embedding);
    if (!is_array($vec) || empty($vec)) {
        $skipped++;
        continue;
    }
    $batch[] = [
        'id' => (int)$row->id,
        'vector' => array_values($vec),
        'payload' => [
            'moduleid' => (int)$row->moduleid,
            'sourcetype' => $row->sourcetype ?? 'learning',
        ],
    ];
    if (count($batch) >= $batchsize) {
        $vs->upsert($batch);
        $done += count($batch);
        $batch = [];
        cli_writeln("  upserted: $done / $total");
    }
}
if (!empty($batch)) {
    $vs->upsert($batch);
    $done += count($batch);
}
$rs->close();

cli_writeln("Done. Upserted $done points, skipped $skipped invalid.");
