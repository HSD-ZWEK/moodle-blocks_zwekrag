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
 * Quick manual test of the retrieval path (no answer generation, no LLM cost):
 * prints the top chunks returned by the active provider for the given queries.
 *
 *   php blocks/zwekrag/cli/test_qdrant.php "Was ist qualitative Forschung?"
 *
 * @package    block_zwekrag
 * @copyright  2026 HSD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/blocks/zwekrag/lib.php');

$queries = array_slice($argv, 1);
if (empty($queries)) {
    $queries = ['Was ist qualitative Forschung?'];
}

cli_writeln('Active vector_database: ' . block_zwekrag_get_vectordb_type());
$provider = new \block_zwekrag\openai();

foreach ($queries as $query) {
    cli_writeln("\n=== Query: $query ===");
    $t0 = microtime(true);
    $chunks = $provider->get_top_ranked_chunks($query);
    $ms = round((microtime(true) - $t0) * 1000);
    cli_writeln("  ({$ms} ms, " . count($chunks) . " chunks)");
    foreach ($chunks as $chunk) {
        $title = mb_substr((string)$chunk['title'], 0, 45);
        $snippet = mb_substr(preg_replace('/\s+/', ' ', (string)$chunk['content']), 0, 90);
        cli_writeln(sprintf("  [%d] %-45s | %s", $chunk['id'], $title, $snippet));
    }
}
