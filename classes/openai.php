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
 * Open AI provider implementation.
 *
 * @package    block_zwekrag
 * @copyright  2025 Terus e-Learning
 * @author     khairu@teruselearning.co.uk
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_zwekrag;

use curl;
use moodle_exception;

/**
 * OpenAI API provider implementation for the ZWEK RAG block.
 */
class openai implements provider_interface {

    /** @var string API key for Gemini services */
    protected string $apikey;

    /** @var string Base URL for the Gemini API */
    protected string $host;

    /** @var string Model name for chat functionality */
    protected string $chatmodel;

    /** @var string Model name for embedding functionality */
    protected string $embeddingmodel;

    /** @var array HTTP headers for API requests */
    protected array $headers;

    /** @var curl HTTP client for API communication */
    protected curl $httpclient;

    /** @var string System prompt to guide model behavior */
    protected string $systemprompt;

    /** @var bool Whether to prompt for optimization */
    protected bool $promptoptimization = false;

    /** @var vectorstore|null Qdrant backend when vector_database = 'qdrant', else null */
    protected ?vectorstore $vectorstore = null;

    /**
     * Constructor for the OpenAI provider.
     *
     * Initializes the provider with API credentials, model settings,
     * and configures the HTTP client for API communication.
     */
    public function __construct() {
        $apikey = get_config("block_zwekrag", "openai_api_key");
        $host = get_config("block_zwekrag", "openai_endpoint");
        $embeddingmodels = get_config(
            "block_zwekrag",
            "openai_model_embedding"
        );
        $chatmodels = get_config("block_zwekrag", "openai_model_chat");
        $systemprompt = get_config("block_zwekrag", "system_prompt");
        $promptoptimization = get_config("block_zwekrag", "optimizeprompt");

        $this->systemprompt = $systemprompt;
        $this->apikey = $apikey;
        $this->host = $host;
        $this->chatmodel = $chatmodels;
        $this->embeddingmodel = $embeddingmodels;
        $this->promptoptimization = $promptoptimization === 'yes' ? true : false;

        $this->headers = [
            "Content-Type: application/json",
            "Authorization: Bearer " . $this->apikey,
        ];
        $this->httpclient = new curl([
            "cache" => true,
            "module_cache" => "zwekrag",
        ]);
        $this->httpclient->setHeader($this->headers);
        $this->httpclient->setopt([
            "CURLOPT_SSL_VERIFYPEER" => false,
            "CURLOPT_SSL_VERIFYHOST" => false,
            "CURLOPT_TIMEOUT" => 30,
            "CURLOPT_CONNECTTIMEOUT" => 30,
        ]);

        // Use the dedicated Qdrant vector store when configured. Read the config
        // DIRECTLY instead of via block_zwekrag_get_vectordb_type() from lib.php:
        // the external/AJAX entry point does not load lib.php, so function_exists()
        // was false there and the provider silently fell back to the slow flatfile
        // path — bypassing Qdrant entirely and the search relevance gate with it.
        if (get_config('block_zwekrag', 'vector_database') === 'qdrant') {
            $this->vectorstore = new vectorstore();
        }
    }

    /**
     * Generate embedding vectors for the given text query.
     *
     * @param string|array $query Text to generate embeddings for
     * @return array Array of embedding values
     * @throws moodle_exception If API request fails
     */
    /**
     * POST a JSON payload to the OpenAI-compatible API with retry.
     *
     * KI Connect occasionally returns a transient transport error or a truncated /
     * non-JSON body. Retrying instead of throwing on the first glitch prevents a
     * single hiccup from aborting a whole indexing run (this was the cause of the
     * recurring "JSON decode error" task failures). Uses a non-cached client so a
     * bad response is never cached and re-served on the retry.
     *
     * @param string $path API path beginning with a slash
     * @param array $payload Request body
     * @return array Decoded response
     * @throws moodle_exception After all retries fail
     */
    protected function request_json(string $path, array $payload): array {
        $payloadjson = json_encode($payload);
        $lasterror = '';
        for ($attempt = 1; $attempt <= 4; $attempt++) {
            $c = new curl(['cache' => false]);
            $c->setHeader($this->headers);
            $c->setopt([
                'CURLOPT_SSL_VERIFYPEER' => false,
                'CURLOPT_SSL_VERIFYHOST' => false,
                'CURLOPT_TIMEOUT' => 120,
                'CURLOPT_CONNECTTIMEOUT' => 30,
            ]);
            $response = $c->post($this->host . $path, $payloadjson);
            if ($c->get_errno()) {
                $lasterror = 'transport: ' . $c->error;
            } else {
                $data = json_decode($response, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
                    return $data;
                }
                $lasterror = 'JSON decode error: ' . json_last_error_msg()
                    . ' :: ' . substr((string) $response, 0, 160);
            }
            if ($attempt < 4) {
                sleep($attempt);   // 1s, 2s, 3s backoff
            }
        }
        debugging('KI-Connect request failed after retries: ' . $lasterror, DEBUG_DEVELOPER);
        throw new moodle_exception('error', 'moodle', '', null,
            'KI-Connect request failed after retries: ' . $lasterror);
    }

    public function get_embedding($query) {
        $data = $this->request_json("/embeddings", [
            "input" => $query,
            "model" => $this->embeddingmodel,
            "encoding_format" => "float",
        ]);

        if (isset($data["data"]) && is_array($data["data"])) {
            // When input is an array (batch), return all embeddings indexed by position.
            if (is_array($query)) {
                $embeddings = [];
                foreach ($data["data"] as $item) {
                    $embeddings[$item["index"]] = $item["embedding"];
                }
                return $embeddings;
            }
            // Single input - return the embedding vector directly.
            return $data["data"][0]["embedding"];
        }
        debugging("Open API: invalid embedding response format");
        throw new moodle_exception("Invalid response from Open API");
    }

    /**
     * Get a response from the Open AI chat model.
     *
     * @param string $prompt The prompt to send to the model
     * @return array The response data from the API
     * @throws moodle_exception If the API request fails
     */
    public function get_response($prompt) {
        // Cap the generated answer length. Unbounded output was the main latency
        // driver (answers ran 600-2500 tokens). Tunable via the optional
        // block_zwekrag/max_tokens config; defaults to 500.
        $maxtokens = (int) (get_config("block_zwekrag", "max_tokens") ?: 500);
        // Send both the legacy ("max_tokens") and current ("max_completion_tokens")
        // field names: ZWEK-OpenAI (a newer OpenAI-style model) ignores max_tokens.
        $payload = [
            "model" => $this->chatmodel,
            "temperature" => 0.2,
            "max_tokens" => $maxtokens,
            "max_completion_tokens" => $maxtokens,
            "messages" => [
                [
                    "role" => "system",
                    "content" => $prompt,
                ],
            ],
        ];

        $data = $this->request_json("/chat/completions", $payload);

        if (isset($data["choices"]) && is_array($data["choices"])) {
            return [
                "content" => $data["choices"][0]["message"]["content"] ?? "",
                "promptTokenCount" => $data["usage"]["prompt_tokens"] ?? 0,
                "responseTokenCount" => $data["usage"]["completion_tokens"] ?? 0,
                "totalTokenCount" => $data["usage"]["total_tokens"] ?? 0,
            ];
        }
        debugging("Open API: invalid chat response format");
        throw new moodle_exception("Invalid response from Open API");
    }

    /**
     * Get the top ranked content chunks for a given query.
     *
     * @param string $query The search query
     * @param array $courseids Optional course IDs to filter results
     * @param array $chunkids Optional chunk IDs to filter results
     * @return array The top-ranked content chunks
     */
    public function get_top_ranked_chunks(string $query, array $courseids = [], array $chunkids = []): array {
        // When a dedicated vector store is configured, use ANN search instead
        // of scanning the whole table and computing cosine in PHP.
        if ($this->vectorstore !== null) {
            return $this->get_top_ranked_chunks_qdrant($query, $courseids, $chunkids);
        }

        global $DB;

        // Generate embedding for the query.
        $queryembeddingresponse = $this->get_embedding($query);
        $queryembedding = $queryembeddingresponse;

        // Process chunks in batches to manage memory.
        $batchsize = 500;
        $chunkscores = [];
        $bm25scores = [];
        $contentarray = [];
        $titlearray = [];
        $sql = "SELECT id, title, content, embedding FROM {block_zwekrag}";
        $sqlparams = [];
        $conditions = [];
        if (!empty($courseids)) {
            if (count($courseids) === 1) {
                $conditions[] = "moduleid = :courseid";
                $sqlparams['courseid'] = reset($courseids);
            } else {
                [$insql, $inparams] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'cid');
                $conditions[] = "moduleid $insql";
                $sqlparams = array_merge($sqlparams, $inparams);
            }
        }
        if (!empty($chunkids)) {
            [$insql, $inparams] = $DB->get_in_or_equal($chunkids, SQL_PARAMS_NAMED, 'chk');
            $conditions[] = "id $insql";
            $sqlparams = array_merge($sqlparams, $inparams);
        }
        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(" AND ", $conditions);
        }
        $rs = $DB->get_recordset_sql($sql, $sqlparams);

        try {
            $batch = [];
            $llm = new llm();
            $documents = [];

            // First pass - collect documents for BM25 indexing.
            foreach ($rs as $record) {
                $documents[$record->id] = $record->content;
                $contentarray[$record->id] = $record->content;
                $titlearray[$record->id] = $record->title ?? '';
            }

            // Initialize BM25 with collected documents.
            $bm25 = new bm25($documents);

            // Reset recordset for second pass.
            $rs->close();
            $rs = $DB->get_recordset_sql($sql, $sqlparams);

            // Second pass - process chunks.
            foreach ($rs as $record) {
                $batch[] = $record;
                $contentarray[$record->id] = $record->content;

                if (count($batch) >= $batchsize) {
                    $this->process_chunk_batch($batch, $queryembedding, $query, $llm, $bm25, $chunkscores, $bm25scores);
                    $batch = [];
                    gc_collect_cycles();
                }
            }

            // Process remaining chunks.
            if (!empty($batch)) {
                $this->process_chunk_batch($batch, $queryembedding, $query, $llm, $bm25, $chunkscores, $bm25scores);
            }

            // Hybrid scoring and ranking.
            $hybridscores = [];
            foreach ($chunkscores as $chunkid => $cosinesimilarity) {
                $bm25score = $bm25scores[$chunkid] ?? 0;
                $hybridscores[$chunkid] = 0.7 * $cosinesimilarity + 0.3 * $bm25score;
            }
            arsort($hybridscores);

            // Select top 5 chunks.
            $topnchunkids = array_slice(array_keys($hybridscores), 0, 5, true);
            $topnchunks = [];

            foreach ($topnchunkids as $chunkid) {
                $topnchunks[] = [
                    "title" => $titlearray[$chunkid] ?? '',
                    "content" => $contentarray[$chunkid],
                    "id" => $chunkid,
                ];
            }

            return $topnchunks;

        } finally {
            $rs->close();
        }
    }

    /**
     * Qdrant-backed variant of get_top_ranked_chunks.
     *
     * Gets candidate ids + cosine scores from Qdrant (ANN), loads only those
     * rows from the DB, applies the same BM25 hybrid re-ranking on the small
     * candidate set, and returns the top 5 in the same shape as the flatfile path.
     *
     * @param string $query The search query
     * @param array $courseids Optional course ids to filter on
     * @param array $chunkids Optional chunk ids to restrict to
     * @return array The top-ranked content chunks
     */
    protected function get_top_ranked_chunks_qdrant(string $query, array $courseids = [], array $chunkids = []): array {
        global $DB;

        $queryembedding = $this->get_embedding($query);
        $llm = new llm();

        // --- 1) Vector candidates (Qdrant ANN, ranked by cosine) ---
        $candidates = $this->vectorstore->search($queryembedding, 50, $courseids);
        $cosine = [];
        foreach ($candidates as $hit) {
            $cosine[$hit['id']] = $hit['score'];
        }

        // --- 2) Lexical candidates (keyword match over the WHOLE course corpus) ---
        // Vector ANN ranks by semantics only, so a chunk that literally contains a
        // query term but is otherwise off-topic (low cosine) never enters the pool
        // (e.g. a rare/hidden keyword). Add an explicit keyword search so exact
        // matches are found; these ids are flagged as lexical matches so the search
        // relevance gate keeps them even when their cosine is below the threshold.
        $terms = array_keys($llm->extract_key_terms($llm->string_tokenize($query), $llm->load_stop_words()));
        $terms = array_values(array_filter($terms, fn($t) => mb_strlen($t) >= 3));
        $lexids = [];
        if (!empty($terms)) {
            $where = [];
            $params = [];
            if (!empty($courseids)) {
                [$cin, $cp] = $DB->get_in_or_equal(array_map('intval', $courseids), SQL_PARAMS_NAMED, 'lc');
                $where[] = "moduleid $cin";
                $params += $cp;
            }
            $ors = [];
            foreach (array_slice($terms, 0, 8) as $i => $t) {
                $ors[] = $DB->sql_like('content', ":lt$i", false);
                $params["lt$i"] = '%' . $DB->sql_like_escape($t) . '%';
            }
            $where[] = '(' . implode(' OR ', $ors) . ')';
            $lexrows = $DB->get_records_select('block_zwekrag', implode(' AND ', $where),
                $params, '', 'id', 0, 50);
            $lexids = array_map('intval', array_keys($lexrows));
        }
        $lexset = array_flip($lexids);

        // --- 3) Merge candidate pools ---
        $ids = array_values(array_unique(array_merge(array_keys($cosine), $lexids)));
        if (!empty($chunkids)) {
            $ids = array_values(array_intersect($ids, array_map('intval', $chunkids)));
        }
        if (empty($ids)) {
            return [];
        }

        // --- 4) Load rows (embedding included to score lexical-only candidates) ---
        [$insql, $inparams] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED, 'id');
        $rows = $DB->get_records_select('block_zwekrag', "id $insql", $inparams, '', 'id, title, content, embedding');
        if (empty($rows)) {
            return [];
        }

        // --- 5) Hybrid score: cosine (compute for lexical-only) 0.7 + BM25 0.3 ---
        $documents = [];
        foreach ($rows as $row) {
            $documents[$row->id] = $row->content;
            if (!isset($cosine[$row->id])) {
                $vec = @unserialize($row->embedding);
                $cosine[$row->id] = is_array($vec) ? (float) $llm->cosine_similarity($queryembedding, $vec) : 0.0;
            }
        }
        $bm25 = new bm25($documents);
        $hybridscores = [];
        foreach ($rows as $row) {
            $bm25score = $bm25->score($query, $row->content, $row->id);
            $hybridscores[$row->id] = 0.7 * ($cosine[$row->id] ?? 0) + 0.3 * $bm25score;
        }
        arsort($hybridscores);

        // --- 6) Top 5, carrying cosine score + lexical-match flag for the gate ---
        $topnchunkids = array_slice(array_keys($hybridscores), 0, 5, true);
        $topnchunks = [];
        foreach ($topnchunkids as $chunkid) {
            $topnchunks[] = [
                "title" => $rows[$chunkid]->title ?? '',
                "content" => $rows[$chunkid]->content,
                "id" => $chunkid,
                // Raw cosine (used by the search relevance gate) + whether the chunk
                // was an exact keyword hit (kept regardless of cosine).
                "score" => $cosine[$chunkid] ?? 0,
                "lexmatch" => isset($lexset[$chunkid]),
            ];
        }
        return $topnchunks;
    }

    /**
     * Process a batch of chunks for similarity scoring and ranking.
     *
     * @param array $batch Array of database records containing chunks to process
     * @param array $queryembedding Query embedding vector for similarity comparison as a numeric array
     * @param string $query Original query string for BM25 scoring
     * @param \block_zwekrag\llm $llm LLM helper instance for similarity calculations
     * @param \block_zwekrag\bm25 $bm25 BM25 ranking instance for text relevancy scoring
     * @param array &$chunkscores Reference to array storing chunk similarity scores, indexed by chunk ID
     * @param array &$bm25scores Reference to array storing BM25 scores, indexed by chunk ID
     * @return void
     */
    protected function process_chunk_batch($batch, $queryembedding, $query, $llm, $bm25, &$chunkscores, &$bm25scores) {
        foreach ($batch as $chunk) {
            $chunkembedding = unserialize($chunk->embedding);
            if ($chunkembedding && is_array($chunkembedding)) {
                $chunkscores[$chunk->id] = $llm->cosine_similarity($queryembedding, $chunkembedding);
                $bm25scores[$chunk->id] = $bm25->score($query, $chunk->content, $chunk->id);
            } else {
                $chunkscores[$chunk->id] = 0;
                $bm25scores[$chunk->id] = 0;
            }
        }
    }

    /**
     * Process a RAG query with the OpenAI model.
     *
     * @param string $userquery The user's query
     * @param array $courseids Optional course IDs to filter results
     * @param string $systemprompt Optional system prompt override
     * @param array $chunkids Optional chunk IDs to filter results
     * @return array The processed response
     */
    public function process_rag_query(string $userquery, array $courseids = [], string $systemprompt = '', array $chunkids = []) {
        global $DB;

        $activeprompt = !empty($systemprompt) ? $systemprompt : $this->systemprompt;

        // Task Guard: Inject prompt hardening.
        if (task_guard::is_enabled()) {
            $activeprompt = task_guard::get_base_instructions() . "\n\n" . $activeprompt;
            if (task_guard::is_task_related_query($userquery)) {
                $activeprompt .= "\n\n" . task_guard::get_safe_response_instructions();
            }
        }

        if ($this->promptoptimization) {
            $llm = new llm();
            $userquery = $llm->optimize_prompt($userquery);
            $userquery = (isset($userquery["optimized_prompt"]) && !empty($userquery["optimized_prompt"]))
                ? $userquery["optimized_prompt"]
                : $userquery;
        }

        $toprankchunks = $this->get_top_ranked_chunks($userquery, $courseids, $chunkids);

        // Anti-hallucination: only hard-decline when retrieval returns NOTHING at all.
        // Do NOT gate on the cosine threshold here — it cannot separate a relevant
        // paraphrased query (e.g. "Windertragsrechnung", low cosine) from a true
        // off-topic one; that decision is left to the grounding guard below, which
        // lets the model judge from the actual context. (A cosine gate is fine for
        // the deterministic search list, but too blunt for the assistant.)
        if (empty($toprankchunks)) {
            return [
                'answer' => [],
                'rawanswer' => 'Dazu finde ich in diesem Kurs keine passenden Inhalte. '
                    . 'Bitte formuliere die Frage anders oder pruefe, ob das Thema im Kurs behandelt wird.',
                'promptTokenCount' => 0, 'responseTokenCount' => 0, 'totalTokenCount' => 0,
            ];
        }

        $contextinjection = "Context:\n" . json_encode($toprankchunks) . "\n\n";
        // Global assistant guidance, appended for EVERY assistant query regardless
        // of the per-instance/global system prompt (instance prompts would otherwise
        // override a config-level default). Only the assistant path reaches this code
        // now — search uses a direct, LLM-free path. Placed last so the model weights
        // it over any "ausfuehrlich" instruction in the system prompt.
        //
        // 1) Overview guard: whole-course summaries cannot work here because only a
        //    handful of chunks are retrieved, never the full course — so be honest
        //    instead of faking a complete summary.
        // 2) Length guard: keep answers concise so they finish within the token cap.
        $overviewguard = "\n\nFalls die Frage eine Zusammenfassung oder einen Ueberblick ueber "
            . "den GANZEN Kurs verlangt (z.B. \"fasse den Kurs zusammen\", \"worum geht es im "
            . "Kurs\", \"was lerne ich hier\"), beginne deine Antwort ZWINGEND mit genau diesem "
            . "Satz: \"Hinweis: Ich kann nur einzelne Ausschnitte des Kurses einsehen, keine "
            . "vollstaendige Kursuebersicht.\" Gib danach einen thematischen Ueberblick NUR ueber "
            . "die im Kontext enthaltenen Quellen und verweise fuer den vollstaendigen Ueberblick "
            . "auf die Kursabschnitte bzw. das Inhaltsverzeichnis. Erfinde keine weiteren Themen. "
            . "Bei normalen Detailfragen gib diesen Hinweis-Satz NICHT aus.";
        $groundingguard = "\n\nStuetze dich AUSSCHLIESSLICH auf den bereitgestellten Kontext. "
            . "Nenne nur Quellen, Titel, Zahlen und Fakten, die im Kontext tatsaechlich vorkommen; "
            . "erfinde KEINE Quellenangaben, Zahlen oder Details. Wenn etwas nicht im Kontext steht, "
            . "sage das ehrlich.";
        $lengthguidance = "\n\nWICHTIG: Antworte knapp und auf den Punkt in hoechstens "
            . "6 Saetzen (ca. 150 Woerter). Beende immer mit einem vollstaendigen Satz "
            . "und schreibe nicht ueber das Wesentliche hinaus.\n";
        $prompt =
            $activeprompt .
            "\n" .
            $contextinjection .
            "Question: " .
            $userquery .
            $overviewguard .
            $groundingguard .
            $lengthguidance .
            "\nAnswer:";
        $answer = $this->get_response($prompt);

        $rawtext = isset($answer["content"]) ? $answer["content"] : '';

        $response = [
            "answer" => !empty($rawtext)
                ? $this->parse_response($rawtext)
                : [],
            "rawanswer" => $rawtext,
            "promptTokenCount" => isset($answer["promptTokenCount"])
                ? $answer["promptTokenCount"]
                : 0,
            "responseTokenCount" => isset($answer["responseTokenCount"])
                ? $answer["responseTokenCount"]
                : 0,
            "totalTokenCount" => isset($answer["totalTokenCount"])
                ? $answer["totalTokenCount"]
                : 0,
        ];
        return $response;
    }

    /**
     * Parse the response from the Gemini API.
     *
     * @param string $response The response from the API
     * @return array Parsed response as an array of lines
     */
    public function parse_response(string $response) {
        $text = trim($response);
        $lines = explode("\n", $text);
        $cleanlines = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if (!empty($line)) {
                $cleanlines[] = $this->get_course_from_proper_answer(
                    $this->get_proper_answer($line)
                );
            }
        }

        // Filter out items where id is 0 or not set.
        return array_filter($cleanlines, function ($item) {
            return isset($item["id"]) && $item["id"] != 0;
        });
    }

    /**
     * Format a string answer into a structured response.
     *
     * @param string $originalstring The original response string
     * @return array Structured response with ID and content
     */
    public function get_proper_answer($originalstring) {
        preg_match("/(\d+)/", $originalstring, $matches);
        $id = isset($matches[1]) ? (int) $matches[1] : null;
        $cleanstring = preg_replace("/^\[\d+\]\s*/", "", $originalstring);
        return ["id" => $id, "content" => $cleanstring];
    }

    /**
     * Get course information from a properly formatted answer.
     *
     * @param array $response The formatted response array
     * @return array Course information with id, title, content, and view URL
     */
    public function get_course_from_proper_answer(array $response) {
        global $DB;
        if ($response) {
            if (isset($response["id"])) {
                $chunkid = $response["id"];
                $chunk = $DB->get_record("block_zwekrag", ["id" => $chunkid]);

                if ($chunk) {
                    $moduletype = $chunk->moduletype;
                    $moduleid = $chunk->moduleid;
                    $viewurl = null;
                    $materialtype = 'Kursinhalt';

                    // Use the stored chunk title (may be course name or PDF filename).
                    $title = $chunk->title ?: "Unknown";

                    // Build the view URL and determine material type.
                    if (preg_match('/\.(pdf|docx|pptx|vtt|srt)$/i', $title, $extmatch)) {
                        $extmap = [
                            'pdf' => 'PDF-Dokument', 'docx' => 'Word-Dokument', 'pptx' => 'Präsentation',
                            'vtt' => 'Video-Untertitel', 'srt' => 'Video-Untertitel',
                        ];
                        $materialtype = $extmap[strtolower($extmatch[1])] ?? 'Datei';
                        // File chunk: find the matching resource in the course.
                        $sql = "SELECT cm.id AS cmid
                                  FROM {course_modules} cm
                                  JOIN {modules} m ON m.id = cm.module
                                  JOIN {context} ctx ON ctx.instanceid = cm.id AND ctx.contextlevel = 70
                                  JOIN {files} f ON f.contextid = ctx.id
                                       AND f.component = 'mod_resource' AND f.filearea = 'content'
                                 WHERE m.name = 'resource' AND cm.course = :courseid AND f.filename = :filename
                                 LIMIT 1";
                        $resource = $DB->get_record_sql($sql, ['courseid' => $moduleid, 'filename' => $title]);
                        if ($resource) {
                            $viewurl = new \moodle_url("/mod/resource/view.php", ["id" => $resource->cmid]);
                        }
                    } else if (strpos($title, '[URL] ') === 0) {
                        $materialtype = 'Webseite';
                        if (!empty($chunk->cmid)) {
                            $viewurl = new \moodle_url("/mod/url/view.php", ["id" => $chunk->cmid]);
                        }
                    } else if (strpos($title, '[Panopto] ') === 0) {
                        $materialtype = 'Video-Transkript';
                    }
                    if (!$viewurl && $moduletype === 'course') {
                        $course = $DB->get_record("course", ["id" => $moduleid]);
                        $viewurl = $course ? new \moodle_url("/course/view.php", ["id" => $moduleid]) : null;
                    }

                    // Look up course name and category.
                    $coursename = '';
                    $categoryname = '';
                    $course = $DB->get_record("course", ["id" => $moduleid], 'id, fullname, category');
                    if ($course) {
                        $coursename = $course->fullname;
                        $cat = $DB->get_record("course_categories", ["id" => $course->category], 'id, name');
                        if ($cat) {
                            $categoryname = $cat->name;
                        }
                    }

                    $snippet = mb_substr(trim(preg_replace('/\s+/', ' ', $chunk->content)), 0, 200);

                    return [
                        "id" => $chunkid,
                        "title" => $title,
                        "content" => $response["content"],
                        "snippet" => $snippet,
                        "viewurl" => $viewurl ? $viewurl->out() : '',
                        "coursename" => $coursename,
                        "categoryname" => $categoryname,
                        "materialtype" => $materialtype,
                    ];
                }
            }
        }
        return [
            "id" => 0,
            "title" => get_string("unknowncourse", "block_zwekrag"),
            "content" => get_string("unknowncourse", "block_zwekrag"),
            "snippet" => '',
            "viewurl" => '',
            "coursename" => '',
            "categoryname" => '',
            "materialtype" => '',
        ];
    }

    /**
     * Initializes data by processing courses, chunking content, and generating embeddings.
     *
     * This method retrieves visible courses, processes their content into chunks,
     * generates embeddings for each chunk, and stores the data in the database.
     *
     * @return void
     */
    public function data_initialization() {
        global $DB;

        // Process courses in chunks of 100 to manage memory.
        $batchsize = 100;
        $lastprocessedtime = get_config('block_zwekrag', 'last_processed_time') ?? 0;
        $currenttime = time();
        $chunksize = 1024;

        $sql = "SELECT c.id, c.fullname, c.shortname, c.summary, c.timemodified"
             . " FROM {course} c"
             . " WHERE c.visible = 1"
             . " AND (c.timemodified > :coursetime"
             . "   OR EXISTS (SELECT 1 FROM {course_modules} cm WHERE cm.course = c.id AND cm.added > :cmtime))"
             . " ORDER BY c.id";

        $rs = $DB->get_recordset_sql($sql, ['coursetime' => $lastprocessedtime, 'cmtime' => $lastprocessedtime]);

        $coursebatch = [];
        $processedcount = 0;

        // Read content source settings once before processing.
        $enableurlcrawling = get_config('block_zwekrag', 'enable_url_crawling');

        // Get Panopto token once before processing courses.
        $panoptotoken = null;
        $panoptoserver = '';
        $panoptoenabled = get_config('block_zwekrag', 'panopto_enabled');
        if ($panoptoenabled) {
            $panoptoserver = get_config('block_zwekrag', 'panopto_server_url');
            $panoptoclientid = get_config('block_zwekrag', 'panopto_client_id');
            $panoptoclientsecret = get_config('block_zwekrag', 'panopto_client_secret');
            if (!empty($panoptoserver) && !empty($panoptoclientid) && !empty($panoptoclientsecret)) {
                $panoptotoken = content_extractor::panopto_get_access_token(
                    $panoptoserver, $panoptoclientid, $panoptoclientsecret
                );
            }
        }

        try {
            foreach ($rs as $course) {
                // Build rich content: course name + summary + sections + activities + pages + books.
                $parts = [];
                $pdfentries = [];
                $parts[] = "Kurs: " . $course->fullname;
                if (!empty($course->shortname) && $course->shortname !== $course->fullname) {
                    $parts[] = "Kurzname: " . $course->shortname;
                }
                if (!empty($course->summary)) {
                    $parts[] = strip_tags($course->summary);
                }

                // Add section names and summaries.
                $sections = $DB->get_records('course_sections', ['course' => $course->id], 'section ASC', 'id, name, summary');
                foreach ($sections as $section) {
                    if (!empty($section->name)) {
                        $parts[] = $section->name;
                    }
                    if (!empty($section->summary)) {
                        $parts[] = strip_tags($section->summary);
                    }
                }

                // Add activity/resource names, descriptions, and deep content.
                $includevisibility = block_zwekrag_course_indexes_hidden($course->id)
                    ? '' : ' AND cm.visible = 1';
                $modules = $DB->get_records_sql(
                    "SELECT cm.id, m.name AS modname, cm.instance"
                    . " FROM {course_modules} cm"
                    . " JOIN {modules} m ON m.id = cm.module"
                    . " WHERE cm.course = ? AND cm.deletioninprogress = 0" . $includevisibility,
                    [$course->id]
                );
                foreach ($modules as $mod) {
                    // Task Guard: Skip assessment modules from indexing.
                    if (task_guard::is_content_exclusion_enabled()
                            && task_guard::is_assessment_module($mod->modname)) {
                        continue;
                    }

                    try {
                        $modrecord = $DB->get_record($mod->modname, ['id' => $mod->instance], 'name, intro', IGNORE_MISSING);
                    } catch (\Exception $e) {
                        try {
                            $modrecord = $DB->get_record($mod->modname, ['id' => $mod->instance], 'name', IGNORE_MISSING);
                        } catch (\Exception $e2) {
                            $modrecord = null;
                        }
                    }
                    if ($modrecord) {
                        if (!empty($modrecord->name)) {
                            $parts[] = $modrecord->name;
                        }
                        if (!empty($modrecord->intro)) {
                            $parts[] = strip_tags($modrecord->intro);
                        }
                    }

                    // Page module: include the actual page content.
                    if ($mod->modname === 'page') {
                        $page = $DB->get_record('page', ['id' => $mod->instance], 'content', IGNORE_MISSING);
                        if ($page && !empty($page->content)) {
                            $parts[] = strip_tags($page->content);
                        }
                    }

                    // Book module: include all chapter content.
                    if ($mod->modname === 'book') {
                        $chapters = $DB->get_records('book_chapters', ['bookid' => $mod->instance], 'pagenum ASC', 'title, content');
                        foreach ($chapters as $chapter) {
                            if (!empty($chapter->title)) {
                                $parts[] = $chapter->title;
                            }
                            if (!empty($chapter->content)) {
                                $parts[] = strip_tags($chapter->content);
                            }
                        }
                    }

                    // Forum module: include discussion posts.
                    if ($mod->modname === 'forum') {
                        $posts = $DB->get_records_sql(
                            "SELECT fp.id, fp.subject, fp.message"
                            . " FROM {forum_posts} fp"
                            . " JOIN {forum_discussions} fd ON fd.id = fp.discussion"
                            . " WHERE fd.forum = ?",
                            [$mod->instance]
                        );
                        foreach ($posts as $post) {
                            if (!empty($post->subject)) {
                                $parts[] = $post->subject;
                            }
                            if (!empty($post->message)) {
                                $parts[] = strip_tags($post->message);
                            }
                        }
                    }

                    // Glossary module: include entries.
                    if ($mod->modname === 'glossary') {
                        $entries = $DB->get_records('glossary_entries',
                            ['glossaryid' => $mod->instance], '', 'id, concept, definition');
                        foreach ($entries as $entry) {
                            if (!empty($entry->concept)) {
                                $parts[] = $entry->concept;
                            }
                            if (!empty($entry->definition)) {
                                $parts[] = strip_tags($entry->definition);
                            }
                        }
                    }

                    // URL module: extract content from linked web page.
                    if ($mod->modname === 'url' && $enableurlcrawling) {
                        $urlrecord = $DB->get_record('url', ['id' => $mod->instance],
                            'name, externalurl', IGNORE_MISSING);
                        if ($urlrecord && !empty($urlrecord->externalurl)) {
                            $urlcontent = content_extractor::extract_url_content($urlrecord->externalurl);
                            if (!empty(trim($urlcontent))) {
                                $pdfentries[] = [
                                    'content' => trim($urlcontent),
                                    'title' => '[URL] ' . ($urlrecord->name ?: $urlrecord->externalurl),
                                    'moduleid' => $course->id,
                                    'cmid' => (int)$mod->id,
                                    'timemodified' => $course->timemodified,
                                ];
                            }
                        }
                    }

                    // Resource (file) module: extract text from PDFs, DOCX, PPTX, VTT, SRT (indexed separately).
                    if ($mod->modname === 'resource') {
                        $cmcontext = \context_module::instance($mod->id, IGNORE_MISSING);
                        if ($cmcontext) {
                            $fs = get_file_storage();
                            $files = $fs->get_area_files($cmcontext->id, 'mod_resource', 'content', 0, 'sortorder', false);
                            foreach ($files as $file) {
                                $mimetype = strtolower($file->get_mimetype());
                                $extractedtext = '';

                                if ($mimetype === 'application/pdf') {
                                    $tmpfile = tempnam(sys_get_temp_dir(), 'zwekrag_pdf_');
                                    $file->copy_content_to($tmpfile);
                                    $extractedtext = shell_exec('pdftotext ' . escapeshellarg($tmpfile) . ' - 2>/dev/null');
                                    @unlink($tmpfile);

                                } else if ($mimetype === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document') {
                                    // DOCX: extract text from word/document.xml.
                                    $tmpfile = tempnam(sys_get_temp_dir(), 'zwekrag_docx_');
                                    $file->copy_content_to($tmpfile);
                                    $zip = new \ZipArchive();
                                    if ($zip->open($tmpfile) === true) {
                                        $xml = $zip->getFromName('word/document.xml');
                                        if ($xml !== false) {
                                            $dom = new \DOMDocument();
                                            $dom->loadXML($xml, LIBXML_NOERROR | LIBXML_NOWARNING);
                                            $textnodes = $dom->getElementsByTagNameNS(
                                                'http://schemas.openxmlformats.org/wordprocessingml/2006/main', 't'
                                            );
                                            $textparts = [];
                                            foreach ($textnodes as $node) {
                                                $textparts[] = $node->nodeValue;
                                            }
                                            $extractedtext = implode(' ', $textparts);
                                        }
                                        $zip->close();
                                    }
                                    @unlink($tmpfile);

                                } else if ($mimetype === 'application/vnd.openxmlformats-officedocument.presentationml.presentation') {
                                    // PPTX: extract text from ppt/slides/slide*.xml.
                                    $tmpfile = tempnam(sys_get_temp_dir(), 'zwekrag_pptx_');
                                    $file->copy_content_to($tmpfile);
                                    $zip = new \ZipArchive();
                                    if ($zip->open($tmpfile) === true) {
                                        $textparts = [];
                                        for ($si = 0; $si < $zip->numFiles; $si++) {
                                            $entryname = $zip->getNameIndex($si);
                                            if (preg_match('#^ppt/slides/slide\d+\.xml$#', $entryname)) {
                                                $xml = $zip->getFromIndex($si);
                                                if ($xml !== false) {
                                                    $dom = new \DOMDocument();
                                                    $dom->loadXML($xml, LIBXML_NOERROR | LIBXML_NOWARNING);
                                                    $textnodes = $dom->getElementsByTagNameNS(
                                                        'http://schemas.openxmlformats.org/drawingml/2006/main', 't'
                                                    );
                                                    foreach ($textnodes as $node) {
                                                        $textparts[] = $node->nodeValue;
                                                    }
                                                }
                                            }
                                        }
                                        $extractedtext = implode(' ', $textparts);
                                        $zip->close();
                                    }
                                    @unlink($tmpfile);

                                } else if ($mimetype === 'text/vtt') {
                                    // VTT: extract text from subtitle file.
                                    $extractedtext = content_extractor::extract_vtt($file->get_content());

                                } else if (strtolower(pathinfo($file->get_filename(), PATHINFO_EXTENSION)) === 'srt') {
                                    // SRT: no standard MIME type, detect by file extension.
                                    $extractedtext = content_extractor::extract_srt($file->get_content());
                                }

                                if (!empty(trim($extractedtext))) {
                                    $pdfentries[] = [
                                        'content' => trim($extractedtext),
                                        'title' => $file->get_filename(),
                                        'moduleid' => $course->id,
                                        'cmid' => (int)$mod->id,
                                        'timemodified' => $course->timemodified,
                                    ];
                                }
                            }
                        }
                    }
                }

                // Panopto: extract transcripts for Panopto videos in this course.
                if ($panoptotoken) {
                    $panoptoentries = content_extractor::extract_panopto_transcripts_for_course(
                        $DB, $course, $panoptoserver, $panoptotoken
                    );
                    foreach ($panoptoentries as $panoptoentry) {
                        $pdfentries[] = $panoptoentry;
                    }
                }

                $string = implode("\n", $parts);

                // Process in batches to optimize API calls and memory usage.
                $coursebatch[] = [
                    'content' => $string,
                    'title' => $course->fullname,
                    'moduleid' => $course->id,
                    'cmid' => null,
                    'timemodified' => $course->timemodified,
                    'sourcetype' => 'learning',
                ];

                // Add file entries as separate batch entries with their own title and cmid.
                if (!empty($pdfentries)) {
                    foreach ($pdfentries as $pdfentry) {
                        $pdfentry['sourcetype'] = task_guard::determine_sourcetype($pdfentry);
                        $coursebatch[] = $pdfentry;
                    }
                }

                if (count($coursebatch) >= $batchsize) {
                    $this->process_course_batch($coursebatch, $chunksize);
                    $coursebatch = [];
                    $processedcount += $batchsize;

                    // Free up memory.
                    gc_collect_cycles();
                }
            }

            // Process any remaining courses.
            if (!empty($coursebatch)) {
                $this->process_course_batch($coursebatch, $chunksize);
                $processedcount += count($coursebatch);
            }

            // Update last processed time.
            set_config('last_processed_time', $currenttime, 'block_zwekrag');

        } finally {
            $rs->close();
        }
    }

    /**
     * Process a batch of courses for embedding generation
     *
     * @param array $coursebatch Array of courses to process
     * @param int $chunksize Size of content chunks
     * @return void
     */
    protected function process_course_batch($coursebatch, $chunksize) {
        global $DB;

        $chunks = [];
        $chunkmap = [];  // Maps chunk index to course data.

        // Prepare chunks for batch embedding.
        foreach ($coursebatch as $index => $coursedata) {
            $string = $coursedata['content'];
            $stringlength = mb_strlen($string);

            for ($i = 0; $i < $stringlength; $i += $chunksize) {
                $chunkindex = count($chunks);
                $chunk = mb_substr($string, $i, $chunksize);
                $chunks[] = $chunk;
                $chunkmap[$chunkindex] = [
                    'title' => $coursedata['title'],
                    'moduleid' => $coursedata['moduleid'],
                    'cmid' => isset($coursedata['cmid']) ? $coursedata['cmid'] : null,
                    'content' => $chunk,
                    'contenthash' => sha1($chunk),
                    'sourcetype' => $coursedata['sourcetype'] ?? 'learning',
                ];
            }
        }

        // Get embeddings for all chunks in batch.
        // OpenAI embeddings endpoint caps each request at 300k tokens; split into
        // sub-batches with headroom (≈4 chars per token, target ≤250k tokens).
        if (!empty($chunks)) {
            $embeddingsdata = [];
            // Hard limit 300k tokens per request; German/non-ASCII tokenizes
            // worse than 4 chars/token, so use 3 chars/token estimate plus
            // headroom (target 180k tokens).
            $maxtokens = 180000;
            $sub = [];
            $subindex = [];
            $subtokens = 0;
            foreach ($chunks as $cidx => $ctext) {
                $tk = (int)ceil(mb_strlen($ctext) / 3);
                if ($subtokens + $tk > $maxtokens && !empty($sub)) {
                    $partial = $this->get_embedding($sub);
                    foreach ($partial as $j => $emb) {
                        $embeddingsdata[$subindex[$j]] = $emb;
                    }
                    $sub = [];
                    $subindex = [];
                    $subtokens = 0;
                }
                $sub[] = $ctext;
                $subindex[] = $cidx;
                $subtokens += $tk;
            }
            if (!empty($sub)) {
                $partial = $this->get_embedding($sub);
                foreach ($partial as $j => $emb) {
                    $embeddingsdata[$subindex[$j]] = $emb;
                }
            }

            // Process each embedding and update database.
            $qpoints = [];
            foreach ($embeddingsdata as $index => $embedding) {
                if (!isset($chunkmap[$index])) {
                    continue;
                }

                $coursellm = $chunkmap[$index];
                $coursellm['embedding'] = serialize($embedding);
                $coursellm['timecreated'] = time();
                $coursellm['timemodified'] = time();
                $coursellm['moduletype'] = 'course';

                // Check if record exists and update/insert accordingly.
                $record = $DB->get_record('block_zwekrag', [
                    'contenthash' => $coursellm['contenthash'],
                    'moduleid' => $coursellm['moduleid'],
                ]);

                if ($record) {
                    $coursellm['id'] = $record->id;
                    $DB->update_record('block_zwekrag', (object)$coursellm);
                    $rowid = (int)$record->id;
                } else {
                    $rowid = (int)$DB->insert_record('block_zwekrag', (object)$coursellm);
                }

                // Mirror the vector into Qdrant (point id = row id) when enabled.
                if ($this->vectorstore !== null) {
                    $qpoints[] = [
                        'id' => $rowid,
                        'vector' => array_values($embedding),
                        'payload' => [
                            'moduleid' => (int)$coursellm['moduleid'],
                            'sourcetype' => $coursellm['sourcetype'] ?? 'learning',
                        ],
                    ];
                }
            }

            // Push the collected vectors to Qdrant in one batch.
            if ($this->vectorstore !== null && !empty($qpoints)) {
                $this->vectorstore->upsert($qpoints);
            }
        }
    }
}
