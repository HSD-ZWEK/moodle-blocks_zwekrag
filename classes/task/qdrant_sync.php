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
 * Scheduled task that keeps the Qdrant collection in sync with the
 * block_zwekrag table.
 *
 * Acts as a safety net against drift: if an indexing run wrote rows to the DB
 * but its Qdrant upsert did not fire, those rows would be searchable lexically
 * but invisible to semantic search. This task re-upserts such missing rows and
 * removes orphan points whose backing row no longer exists.
 *
 * @package    block_zwekrag
 * @copyright  2026 HSD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qdrant_sync extends \core\task\scheduled_task {

    /**
     * Return the task's name.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_qdrant_sync', 'block_zwekrag');
    }

    /**
     * Execute the task: reconcile DB and Qdrant, repairing any drift.
     */
    public function execute() {
        if (get_config('block_zwekrag', 'vector_database') !== 'qdrant') {
            return;
        }
        $res = self::reconcile(true, function (string $msg) {
            mtrace('block_zwekrag: ' . $msg);
        });
        if ($res === null) {
            mtrace('block_zwekrag: Qdrant not configured/available – sync skipped.');
        }
    }

    /**
     * Compare the block_zwekrag table with the Qdrant collection and,
     * optionally, repair any drift.
     *
     * @param bool $repair When true, upsert missing rows and delete orphan points.
     * @param callable|null $log Optional logger receiving progress strings.
     * @return array|null Result keys: dbcount, qcount, missing, orphan, upserted,
     *                    deleted, skipped, insync. Null if Qdrant is unavailable.
     */
    public static function reconcile(bool $repair = false, ?callable $log = null): ?array {
        global $DB;

        $say = function (string $msg) use ($log) {
            if ($log) {
                $log($msg);
            }
        };

        $vs = new \block_zwekrag\vectorstore();
        if (!$vs->is_configured() || !$vs->collection_exists()) {
            return null;
        }

        // DB side: every row id that carries an embedding.
        $dbids = [];
        $rs = $DB->get_recordset_select('block_zwekrag', 'embedding IS NOT NULL', [], 'id ASC', 'id');
        foreach ($rs as $row) {
            $dbids[(int)$row->id] = true;
        }
        $rs->close();

        // Qdrant side: every stored point id.
        $qids = array_flip($vs->all_point_ids());

        $missing = array_keys(array_diff_key($dbids, $qids)); // In DB, not in Qdrant.
        $orphan  = array_keys(array_diff_key($qids, $dbids)); // In Qdrant, not in DB.

        $result = [
            'dbcount'  => count($dbids),
            'qcount'   => count($qids),
            'missing'  => count($missing),
            'orphan'   => count($orphan),
            'upserted' => 0,
            'deleted'  => 0,
            'skipped'  => 0,
            'insync'   => empty($missing) && empty($orphan),
        ];

        if ($result['insync']) {
            $say("Qdrant in sync ({$result['dbcount']} rows == {$result['qcount']} points).");
            return $result;
        }

        $say("Drift detected: {$result['missing']} missing, {$result['orphan']} orphan.");

        if (!$repair) {
            return $result;
        }

        // 1) Upsert missing rows from their stored DB embeddings (no re-embedding).
        foreach (array_chunk($missing, 200) as $chunk) {
            [$insql, $inparams] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED);
            $rows = $DB->get_records_select('block_zwekrag', "id $insql", $inparams, 'id ASC',
                'id, moduleid, sourcetype, embedding');
            $batch = [];
            foreach ($rows as $row) {
                $vec = @unserialize($row->embedding);
                if (!is_array($vec) || empty($vec)) {
                    $result['skipped']++;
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
            }
            if (!empty($batch)) {
                $vs->upsert($batch);
                $result['upserted'] += count($batch);
            }
        }

        // 2) Delete orphan points whose backing row is gone.
        foreach (array_chunk($orphan, 200) as $chunk) {
            $vs->delete($chunk);
            $result['deleted'] += count($chunk);
        }

        $post = $vs->count_points();
        $result['qcount'] = $post;
        $result['insync'] = ($post === $result['dbcount']);
        $say("Repaired: upserted {$result['upserted']}, deleted {$result['deleted']}, "
            . "skipped {$result['skipped']}. Qdrant now {$post} points (DB {$result['dbcount']}).");

        return $result;
    }
}
