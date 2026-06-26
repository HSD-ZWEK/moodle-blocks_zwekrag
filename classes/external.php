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
 * External functions for ZWEK RAG block
 *
 * @package    block_zwekrag
 * @copyright  2025 Terus e-Learning
 * @author     Khairu Aqsara <khairu@teruselearning.co.uk>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/externallib.php');
require_once($CFG->libdir . '/filelib.php');

/**
 * External functions for the ZWEK RAG block
 */
class block_zwekrag_external extends external_api {

    /**
     * Returns description of submit_query parameters
     *
     * @return external_function_parameters
     */
    public static function submit_query_parameters() {
        return new external_function_parameters([
            'query' => new external_value(PARAM_TEXT, 'The user query'),
            'courseid' => new external_value(PARAM_INT, 'The course ID', VALUE_DEFAULT, 0),
            'instanceid' => new external_value(PARAM_INT, 'The block instance ID', VALUE_DEFAULT, 0),
            'categoryid' => new external_value(PARAM_INT, 'The course category ID', VALUE_DEFAULT, 0),
            'topicindex' => new external_value(PARAM_INT, 'The selected topic index (-1 = all)', VALUE_DEFAULT, -1),
        ]);
    }

    /**
     * Submit a query to the RAG system
     *
     * @param string $query The user's query
     * @param int $courseid The course ID
     * @param int $instanceid The block instance ID
     * @param int $categoryid The course category ID
     * @param int $topicindex The selected topic index
     * @return array RAG response data
     */
    public static function submit_query($query, $courseid = 0, $instanceid = 0, $categoryid = 0, $topicindex = -1): array {
        global $USER, $DB;

        $params = self::validate_parameters(self::submit_query_parameters(), [
            'query' => $query,
            'courseid' => $courseid,
            'instanceid' => $instanceid,
            'categoryid' => $categoryid,
            'topicindex' => $topicindex,
        ]);

        // Use course context when available. validate_context ensures the user
        // is enrolled / has access; block/zwekrag:view (granted to all
        // authenticated users by default) gates querying and lets teachers
        // prohibit it per role/context.
        if (!empty($params['courseid']) && $params['courseid'] > 1) {
            $context = \context_course::instance($params['courseid']);
        } else {
            $context = \context_system::instance();
        }
        self::validate_context($context);
        require_capability('block/zwekrag:view', $context);

        // Load block instance config for course scope, response mode, and custom system prompt.
        $filtercourseids = [];
        $instanceprompt = '';
        $responsemode = 'search';
        if (!empty($params['instanceid'])) {
            $blockinstance = $DB->get_record('block_instances', ['id' => $params['instanceid']]);
            if ($blockinstance && !empty($blockinstance->configdata)) {
                $config = unserialize(base64_decode($blockinstance->configdata));
                if (!empty($config->coursescope)) {
                    if (!empty($params['categoryid']) && $params['categoryid'] > 0) {
                        // Category context: all courses in category + subcategories.
                        $categoryid = (int) $params['categoryid'];
                        $catids = \core_course_category::get($categoryid)->get_all_children_ids();
                        $catids[] = $categoryid;
                        $filtercourseids = array_keys($DB->get_records_list('course', 'category', $catids, '', 'id'));
                    } else if (!empty($params['courseid']) && $params['courseid'] > 1) {
                        // Course context: single course (existing behaviour).
                        $filtercourseids = [(int) $params['courseid']];
                    }
                }
                if (!empty($config->systemprompt)) {
                    $instanceprompt = $config->systemprompt;
                }
                if (!empty($config->responsemode)) {
                    $responsemode = $config->responsemode;
                }
            }
        }

        // On category pages, enrich the prompt with a course list so the LLM can give overviews.
        if (!empty($filtercourseids) && !empty($params['categoryid']) && $params['categoryid'] > 0) {
            $catcourses = $DB->get_records_list('course', 'id', $filtercourseids, 'fullname ASC', 'id, fullname, summary');
            if (!empty($catcourses)) {
                $courselines = [];
                foreach ($catcourses as $c) {
                    $line = '- ' . $c->fullname;
                    if (!empty($c->summary)) {
                        $line .= ': ' . mb_substr(strip_tags($c->summary), 0, 150);
                    }
                    $courselines[] = $line;
                }
                $categoryname = \core_course_category::get((int) $params['categoryid'])->get_formatted_name();
                $courselistcontext = "Du befindest dich in der Kurskategorie \"$categoryname\". "
                    . "Folgende Kurse sind in dieser Kategorie verfügbar:\n"
                    . implode("\n", $courselines) . "\n\n";
                $instanceprompt = $courselistcontext . $instanceprompt;
            }
        }

        // Resolve topic filter to chunk IDs.
        $filterchunkids = [];
        if ($params['topicindex'] >= 0 && !empty($params['instanceid'])) {
            // Rebuild config if not already loaded.
            if (!isset($config)) {
                $blockinstance = $DB->get_record('block_instances', ['id' => $params['instanceid']]);
                if ($blockinstance && !empty($blockinstance->configdata)) {
                    $config = unserialize(base64_decode($blockinstance->configdata));
                }
            }
            if (isset($config)) {
                $topiccmids = [];
                $topicindex = (int) $params['topicindex'];
                // Reconstruct topics from parallel arrays stored by the edit form.
                if (!empty($config->topic_name) && is_array($config->topic_name)
                        && isset($config->topic_name[$topicindex])
                        && trim($config->topic_name[$topicindex]) !== '') {
                    if (!empty($config->topic_cmids[$topicindex]) && is_array($config->topic_cmids[$topicindex])) {
                        $topiccmids = array_map('intval', $config->topic_cmids[$topicindex]);
                    }
                }
                if (!empty($topiccmids)) {
                    $sql = "SELECT id FROM {block_zwekrag} WHERE cmid IS NOT NULL";
                    $sqlparams = [];
                    [$insql, $inparams] = $DB->get_in_or_equal($topiccmids, SQL_PARAMS_NAMED, 'tcm');
                    $sql .= " AND cmid $insql";
                    $sqlparams = array_merge($sqlparams, $inparams);
                    if (!empty($filtercourseids)) {
                        [$cinsql, $cinparams] = $DB->get_in_or_equal($filtercourseids, SQL_PARAMS_NAMED, 'fcid');
                        $sql .= " AND moduleid $cinsql";
                        $sqlparams = array_merge($sqlparams, $cinparams);
                    }
                    $filterchunkids = $DB->get_fieldset_sql($sql, $sqlparams);
                    if (empty($filterchunkids)) {
                        // Topic has cmids configured but no matching chunks found — return nothing.
                        $filterchunkids = [0];
                    }
                } else {
                    // A specific topic was selected but has no cmids assigned — return nothing.
                    $filterchunkids = [0];
                }
            }
        }

        $provider = get_config('block_zwekrag', 'aiprovider');

        try {
            if ($provider === 'gemini') {
                $providerobj = new \block_zwekrag\gemini();
            } else if ($provider === 'openai') {
                $providerobj = new \block_zwekrag\openai();
            } else if ($provider === 'ollama') {
                $providerobj = new \block_zwekrag\ollama();
            } else {
                throw new coding_exception('Unsupported AI provider: ' . $provider);
            }

            if ($responsemode === 'search'
                    && method_exists($providerobj, 'get_top_ranked_chunks')
                    && method_exists($providerobj, 'get_course_from_proper_answer')) {
                // Fast path for search: return the vector/BM25-ranked chunks directly,
                // without an LLM call. In search mode the model only re-ranked results
                // that Qdrant + BM25 already rank, so skipping it cuts latency from
                // several seconds to ~250 ms with equivalent results.
                $chunks = $providerobj->get_top_ranked_chunks($params['query'], $filtercourseids, $filterchunkids);
                // Relevance gate: ANN always returns the nearest chunks even for an
                // off-topic query, so drop chunks whose cosine similarity is below the
                // threshold — UNLESS they are an exact keyword (lexical) hit, which must
                // be kept regardless of cosine (hybrid search). If nothing clears it, the
                // search returns no results instead of arbitrary nearest neighbours.
                $minsim = (float) (get_config('block_zwekrag', 'min_similarity') ?: 0.72);
                $answer = [];
                foreach ($chunks as $chunk) {
                    if (isset($chunk['score']) && $chunk['score'] < $minsim && empty($chunk['lexmatch'])) {
                        continue;
                    }
                    $item = $providerobj->get_course_from_proper_answer([
                        'id' => $chunk['id'] ?? 0,
                        'content' => $chunk['content'] ?? '',
                    ]);
                    if (!empty($item['id'])) {
                        $answer[] = $item;
                    }
                }
                $response = [
                    'answer' => $answer,
                    'promptTokenCount' => 0,
                    'responseTokenCount' => 0,
                    'totalTokenCount' => 0,
                ];
            } else {
                $response = $providerobj->process_rag_query($params['query'], $filtercourseids, $instanceprompt, $filterchunkids);
            }

            if (!isset($response['answer'])) {
                $response['answer'] = [];
            } else {
                if (!is_array($response['answer'])) {
                    $response['answer'] = [$response['answer']];
                }
            }

            // Apply response mode: assistant shows raw prose, search shows structured chunks.
            if ($responsemode === 'assistant') {
                $prose = isset($response['rawanswer']) ? $response['rawanswer'] : '';
                // Strip the "[123]" source-id markers that the system prompt's search
                // format leaks into assistant prose. Assistant mode renders plain prose
                // (the markers are not turned into links), so they are pure noise here.
                // Remove the marker plus any following spaces/tabs but keep line breaks.
                $prose = preg_replace('/\[\d+\][ \t]*/', '', $prose);
                $response['textanswer'] = trim($prose);
                $response['answer'] = [];
            } else {
                $response['textanswer'] = '';
            }
            $response['responsemode'] = $responsemode;
            unset($response['rawanswer']);

            // Log anonymous analytics if enabled.
            if (get_config('block_zwekrag', 'enableanalytics')) {
                try {
                    $llm = new \block_zwekrag\llm();
                    $stopwords = $llm->load_stop_words();
                    $tokens = $llm->string_tokenize($params['query']);
                    $keyterms = $llm->extract_key_terms($tokens, $stopwords);
                    $topkeywords = array_slice(array_keys($keyterms), 0, 10);
                    $userhash = hash('sha256', $USER->id . get_site_identifier());
                    $DB->insert_record('block_zwekrag_analytics', (object) [
                        'courseid'       => $params['courseid'],
                        'instanceid'     => $params['instanceid'],
                        'userhash'       => $userhash,
                        'keywords'       => implode(',', $topkeywords),
                        'prompttokens'   => $response['promptTokenCount'] ?? 0,
                        'responsetokens' => $response['responseTokenCount'] ?? 0,
                        'totaltokens'    => $response['totalTokenCount'] ?? 0,
                        'responsemode'   => $responsemode,
                        'resultcount'    => count($response['answer']),
                        'timecreated'    => time(),
                    ]);
                } catch (\Exception $analyticsex) {
                    debugging('ZWEK RAG analytics logging failed: ' . $analyticsex->getMessage(), DEBUG_DEVELOPER);
                }
            }

            return $response;
        } catch (\moodle_exception $e) {
            debugging('ZWEK RAG Error: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return [
                'answer' => [],
                'textanswer' => '',
                'responsemode' => $responsemode,
                'promptTokenCount' => 0,
                'responseTokenCount' => 0,
                'totalTokenCount' => 0,
                'error' => $e->getMessage(),
            ];
        } catch (\Exception $e) {
            debugging('ZWEK RAG Unexpected Error: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return [
                'answer' => [],
                'textanswer' => '',
                'responsemode' => $responsemode,
                'promptTokenCount' => 0,
                'responseTokenCount' => 0,
                'totalTokenCount' => 0,
                'error' => get_string('general_error', 'block_zwekrag'),
            ];
        }
    }

    /**
     * Returns description of submit_query return value
     *
     * @return external_description
     */
    public static function submit_query_returns() {
        return new external_single_structure([
            'answer' => new external_multiple_structure(
                new external_single_structure([
                    'id' => new external_value(PARAM_INT, 'Content ID'),
                    'title' => new external_value(PARAM_TEXT, 'Content title'),
                    'viewurl' => new external_value(PARAM_TEXT, 'Content URL'),
                    'content' => new external_value(PARAM_RAW, 'Response content'),
                    'snippet' => new external_value(PARAM_RAW, 'Source chunk snippet', VALUE_DEFAULT, ''),
                    'coursename' => new external_value(PARAM_TEXT, 'Course name', VALUE_DEFAULT, ''),
                    'categoryname' => new external_value(PARAM_TEXT, 'Course category name', VALUE_DEFAULT, ''),
                    'materialtype' => new external_value(PARAM_TEXT, 'Material type', VALUE_DEFAULT, ''),
                ])
            ),
            'textanswer' => new external_value(PARAM_RAW, 'Prose text answer for assistant mode', VALUE_DEFAULT, ''),
            'responsemode' => new external_value(PARAM_TEXT, 'Response mode: search or assistant', VALUE_DEFAULT, 'search'),
            'promptTokenCount' => new external_value(PARAM_INT, 'Number of tokens in prompt'),
            'responseTokenCount' => new external_value(PARAM_INT, 'Number of tokens in response'),
            'totalTokenCount' => new external_value(PARAM_INT, 'Total number of tokens used'),
        ]);
    }
}
