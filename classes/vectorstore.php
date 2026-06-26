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
 * Qdrant vector store backend for the ZWEK RAG block.
 *
 * Stores embedding vectors in a dedicated Qdrant collection (point id = the
 * block_zwekrag row id) and performs approximate nearest-neighbour search,
 * so the heavy similarity computation no longer runs in PHP over the whole
 * Moodle table.
 *
 * @package    block_zwekrag
 * @copyright  2026 HSD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_zwekrag;

defined('MOODLE_INTERNAL') || die();

/**
 * Minimal Qdrant HTTP client.
 */
class vectorstore {

    /** @var string Base URL, e.g. http://localhost:6333 */
    protected string $baseurl;

    /** @var string API key (sent as the api-key header) */
    protected string $apikey;

    /** @var string Collection name */
    protected string $collection;

    /**
     * Read connection settings from the plugin configuration.
     *
     * Reuses the generic vectordb_* settings: host, port and password (used as
     * the Qdrant API key). The collection name has its own setting.
     */
    public function __construct() {
        $host = get_config('block_zwekrag', 'vectordb_host') ?: 'localhost';
        $port = (int)(get_config('block_zwekrag', 'vectordb_port') ?: 6333);
        $this->apikey = (string)(get_config('block_zwekrag', 'vectordb_password') ?: '');
        $this->collection = get_config('block_zwekrag', 'vectordb_collection') ?: 'zwekrag';
        // Allow host to already contain a scheme; otherwise default to http.
        if (preg_match('#^https?://#i', $host)) {
            $this->baseurl = rtrim($host, '/') . ':' . $port;
        } else {
            $this->baseurl = 'http://' . $host . ':' . $port;
        }
    }

    /**
     * Whether the backend has the minimum configuration to be usable.
     *
     * @return bool
     */
    public function is_configured(): bool {
        return !empty($this->baseurl) && !empty($this->apikey);
    }

    /**
     * Perform an HTTP call against Qdrant and decode the JSON response.
     *
     * @param string $method HTTP method (GET|POST|PUT)
     * @param string $path Path beginning with a slash
     * @param array|null $body Request body to be JSON-encoded, or null
     * @return array Decoded response (empty array if no JSON body)
     * @throws \moodle_exception On transport or decode errors
     */
    protected function call(string $method, string $path, ?array $body = null): array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');

        $c = new \curl(['cache' => false]);
        $c->setHeader(['Content-Type: application/json', 'api-key: ' . $this->apikey]);
        $options = [
            'CURLOPT_TIMEOUT' => 30,
            'CURLOPT_CONNECTTIMEOUT' => 10,
        ];
        $url = $this->baseurl . $path;
        $payload = $body !== null ? json_encode($body) : '';

        switch (strtoupper($method)) {
            case 'GET':
                $response = $c->get($url, [], $options);
                break;
            case 'PUT':
                $response = $c->put($url, $payload, $options);
                break;
            case 'POST':
            default:
                $response = $c->post($url, $payload, $options);
                break;
        }

        if ($c->get_errno()) {
            throw new \moodle_exception('error', 'moodle', '', null, 'Qdrant transport error: ' . $c->error);
        }

        $data = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \moodle_exception('error', 'moodle', '', null,
                'Qdrant JSON error: ' . json_last_error_msg() . ' :: ' . substr((string)$response, 0, 300));
        }
        return is_array($data) ? $data : [];
    }

    /**
     * Whether the configured collection already exists.
     *
     * @return bool
     */
    public function collection_exists(): bool {
        $res = $this->call('GET', '/collections');
        foreach (($res['result']['collections'] ?? []) as $col) {
            if (($col['name'] ?? '') === $this->collection) {
                return true;
            }
        }
        return false;
    }

    /**
     * Create the collection if it does not exist yet.
     *
     * @param int $dim Vector dimension
     * @param string $distance Distance metric (Cosine|Dot|Euclid)
     * @return void
     */
    public function ensure_collection(int $dim, string $distance = 'Cosine'): void {
        if ($this->collection_exists()) {
            return;
        }
        $this->call('PUT', '/collections/' . rawurlencode($this->collection), [
            'vectors' => ['size' => $dim, 'distance' => $distance],
        ]);
    }

    /**
     * Upsert a batch of points.
     *
     * @param array $points List of ['id' => int, 'vector' => float[], 'payload' => array]
     * @return void
     */
    public function upsert(array $points): void {
        if (empty($points)) {
            return;
        }
        $clean = [];
        foreach ($points as $p) {
            $clean[] = [
                'id' => (int)$p['id'],
                'vector' => array_values($p['vector']),
                'payload' => $p['payload'] ?? [],
            ];
        }
        $this->call('PUT', '/collections/' . rawurlencode($this->collection) . '/points?wait=true',
            ['points' => $clean]);
    }

    /**
     * Approximate nearest-neighbour search.
     *
     * @param array $vector Query vector
     * @param int $limit Number of results
     * @param array $courseids Optional list of course ids to filter on (payload "moduleid")
     * @return array List of ['id' => int, 'score' => float]
     */
    public function search(array $vector, int $limit, array $courseids = []): array {
        $body = [
            'vector' => array_values($vector),
            'limit' => $limit,
            'with_payload' => false,
            'with_vector' => false,
        ];
        if (!empty($courseids)) {
            $body['filter'] = [
                'must' => [[
                    'key' => 'moduleid',
                    'match' => ['any' => array_values(array_map('intval', $courseids))],
                ]],
            ];
        }
        $res = $this->call('POST', '/collections/' . rawurlencode($this->collection) . '/points/search', $body);
        $out = [];
        foreach (($res['result'] ?? []) as $hit) {
            $out[] = ['id' => (int)$hit['id'], 'score' => (float)$hit['score']];
        }
        return $out;
    }

    /**
     * Delete points by id.
     *
     * @param array $ids List of point ids
     * @return void
     */
    public function delete(array $ids): void {
        if (empty($ids)) {
            return;
        }
        $this->call('POST', '/collections/' . rawurlencode($this->collection) . '/points/delete?wait=true',
            ['points' => array_values(array_map('intval', $ids))]);
    }

    /**
     * Number of points currently stored in the collection.
     *
     * @return int Exact point count (0 if the collection does not exist)
     */
    public function count_points(): int {
        if (!$this->collection_exists()) {
            return 0;
        }
        $res = $this->call('POST', '/collections/' . rawurlencode($this->collection) . '/points/count',
            ['exact' => true]);
        return (int)($res['result']['count'] ?? 0);
    }

    /**
     * Fetch the ids of all points in the collection via the scroll API.
     *
     * Used by the sync check to detect orphan points (present in Qdrant but no
     * longer backed by a block_zwekrag row). Pulls only ids, no vectors.
     *
     * @param int $pagesize Number of ids fetched per scroll request
     * @return int[] List of all point ids
     */
    public function all_point_ids(int $pagesize = 1000): array {
        if (!$this->collection_exists()) {
            return [];
        }
        $ids = [];
        $offset = null;
        do {
            $body = [
                'limit' => max(1, $pagesize),
                'with_payload' => false,
                'with_vector' => false,
            ];
            if ($offset !== null) {
                $body['offset'] = $offset;
            }
            $res = $this->call('POST', '/collections/' . rawurlencode($this->collection) . '/points/scroll', $body);
            foreach (($res['result']['points'] ?? []) as $p) {
                if (isset($p['id'])) {
                    $ids[] = (int)$p['id'];
                }
            }
            $offset = $res['result']['next_page_offset'] ?? null;
        } while ($offset !== null);
        return $ids;
    }
}
