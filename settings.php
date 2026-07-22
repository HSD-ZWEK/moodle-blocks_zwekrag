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
 * Settings for zwekrag block
 *
 * @package    block_zwekrag
 * @copyright  2025 Terus e-Learning
 * @author     Khairu Aqsara <khairu@teruselearning.co.uk>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die;

$geminimodels = [
    'gemini-2.0-flash' => 'Gemini 2.0 Flash',
    'gemini-2.0-flash-lite' => 'Gemini 2.0 Flash-Lite',
    'gemini-1.5-flash' => 'Gemini 1.5 Flash',
    'gemini-1.5-flash-8b' => 'Gemini 1.5 Flash 8B',
    'gemini-1.5-pro' => 'Gemini 1.5 Pro',
];

$geminiembeddingmodels = [
    'text-embedding-004' => 'text-embedding-004',
];

$openaimodels = [
    'gpt-4' => 'GPT-4',
    'gpt-4o' => 'GPT-4o',
    'gpt-4-turbo' => 'GPT-4 Turbo',
    'gtp-4o-mini' => 'GPT-4o Mini',
    'gpt-3.5-turbo' => 'GPT-3.5 Turbo',
];
$openaiembeddingmodels = [
    'text-embedding-3-large' => 'text-embedding-3-large',
    'text-embedding-3-small' => 'text-embedding-3-small',
    'text-embedding-ada-002' => 'text-embedding-ada-002',
];

$availableai = [
    'gemini' => 'Google Gemini',
    'openai' => 'OpenAI',
    'ollama' => 'Ollama',
];

$promptoptimize = [
    'yes' => 'Yes',
    'no' => 'No',
];

$ollamamodels = [
    'qwen2.5' => 'Qwen 2.5',
    'llama3:8b' => 'Llama 3:8B',
    'deepseek-r1:7b' => 'Deepseek R1:7B',
    'smollm2' => 'SmolLM2',
];
$ollamaembeddingmodels = [
    'nomic-embed-text' => 'nomic-embed-text',
    'all-minilm:33m' => 'Mini LM:33m',
    'all-minilm:22m' => 'Mini LM:22M',
];



if ($hassiteconfig) {

    $settings->add(new admin_setting_configselect('block_zwekrag/aiprovider',
        get_string('aiprovider', 'block_zwekrag'),
        get_string('aiprovider_desc', 'block_zwekrag'),
        'gemini',
        $availableai));

    $settings->add(new admin_setting_configselect('block_zwekrag/optimizeprompt',
        get_string('optimizeprompt', 'block_zwekrag'),
        get_string('optimizeprompt_desc', 'block_zwekrag'),
        'no',
        $promptoptimize));

    // Gemini AI Settings.
    $settings->add(new admin_setting_heading('block_zwekrag/geminisettings',
        get_string('geminisettings', 'block_zwekrag'),
        get_string('geminisettings_desc', 'block_zwekrag')));

    $settings->add(new admin_setting_configtext('block_zwekrag/gemini_api_key',
        get_string('gemini_api_key', 'block_zwekrag'),
        get_string('gemini_api_key_desc', 'block_zwekrag'),
        '',
        PARAM_TEXT));
    $settings->hide_if('block_zwekrag/gemini_api_key', 'block_zwekrag/aiprovider', 'neq', 'gemini');

    $settings->add(new admin_setting_configtext('block_zwekrag/gemini_endpoint',
        get_string('gemini_endpoint', 'block_zwekrag'),
        get_string('gemini_endpoint_desc', 'block_zwekrag'),
        'https://generativelanguage.googleapis.com',
        PARAM_URL));
    $settings->hide_if('block_zwekrag/gemini_endpoint', 'block_zwekrag/aiprovider', 'neq', 'gemini');

    $settings->add(new admin_setting_configselect('block_zwekrag/gemini_model_chat',
        get_string('gemini_model_chat', 'block_zwekrag'),
        get_string('gemini_model_chat_desc', 'block_zwekrag'),
        'gemini-2.0-flash',
        $geminimodels));
    $settings->hide_if('block_zwekrag/gemini_model_chat', 'block_zwekrag/aiprovider', 'neq', 'gemini');

    $settings->add(new admin_setting_configselect('block_zwekrag/gemini_model_embedding',
        get_string('gemini_model_embedding', 'block_zwekrag'),
        get_string('gemini_model_embedding_desc', 'block_zwekrag'),
        'text-embedding-004',
        $geminiembeddingmodels));
    $settings->hide_if('block_zwekrag/gemini_model_embedding', 'block_zwekrag/aiprovider', 'neq', 'gemini');

    // OpenAI Settings.
    $settings->add(new admin_setting_heading('block_zwekrag/openaisettings',
        get_string('openaisettings', 'block_zwekrag'),
        get_string('openaisettings_desc', 'block_zwekrag')));

    $settings->add(new admin_setting_configtext('block_zwekrag/openai_api_key',
        get_string('openai_api_key', 'block_zwekrag'),
        get_string('openai_api_key_desc', 'block_zwekrag'),
        '',
        PARAM_TEXT));
    $settings->hide_if('block_zwekrag/openai_api_key', 'block_zwekrag/aiprovider', 'neq', 'openai');

    $settings->add(new admin_setting_configtext('block_zwekrag/openai_endpoint',
        get_string('openai_endpoint', 'block_zwekrag'),
        get_string('openai_endpoint_desc', 'block_zwekrag'),
        'https://api.openai.com/v1',
        PARAM_URL));
    $settings->hide_if('block_zwekrag/openai_endpoint', 'block_zwekrag/aiprovider', 'neq', 'openai');

    $settings->add(new admin_setting_configselect('block_zwekrag/openai_model_chat',
        get_string('openai_model_chat', 'block_zwekrag'),
        get_string('openai_model_chat_desc', 'block_zwekrag'),
        'gpt-4',
        $openaimodels));
    $settings->hide_if('block_zwekrag/openai_model_chat', 'block_zwekrag/aiprovider', 'neq', 'openai');

    $settings->add(new admin_setting_configselect('block_zwekrag/openai_model_embedding',
        get_string('openai_model_embedding', 'block_zwekrag'),
        get_string('openai_model_embedding_desc', 'block_zwekrag'),
        'text-embedding-3-small',
        $openaiembeddingmodels));
    $settings->hide_if('block_zwekrag/openai_model_embedding', 'block_zwekrag/aiprovider', 'neq', 'openai');

    // End of OpenAI Settings.

    // Ollama Settings.
    $settings->add(new admin_setting_heading('block_zwekrag/ollamasettings',
        get_string('ollamasettings', 'block_zwekrag'),
        get_string('ollamasettings_desc', 'block_zwekrag')));

    $settings->add(new admin_setting_configtext('block_zwekrag/ollama_api_key',
        get_string('ollama_api_key', 'block_zwekrag'),
        get_string('ollama_api_key_desc', 'block_zwekrag'),
        '',
        PARAM_TEXT));
    $settings->hide_if('block_zwekrag/ollama_api_key', 'block_zwekrag/aiprovider', 'neq', 'ollama');

    $settings->add(new admin_setting_configtext('block_zwekrag/ollama_endpoint',
        get_string('ollama_endpoint', 'block_zwekrag'),
        get_string('ollama_endpoint_desc', 'block_zwekrag'),
        'https://api.ollama.com/v1',
        PARAM_URL));
    $settings->hide_if('block_zwekrag/ollama_endpoint', 'block_zwekrag/aiprovider', 'neq', 'ollama');

    $settings->add(new admin_setting_configselect('block_zwekrag/ollama_model_chat',
        get_string('ollama_model_chat', 'block_zwekrag'),
        get_string('ollama_model_chat_desc', 'block_zwekrag'),
        'ollama-default',
        $ollamamodels));
    $settings->hide_if('block_zwekrag/ollama_model_chat', 'block_zwekrag/aiprovider', 'neq', 'ollama');

    $settings->add(new admin_setting_configselect('block_zwekrag/ollama_model_embedding',
        get_string('ollama_model_embedding', 'block_zwekrag'),
        get_string('ollama_model_embedding_desc', 'block_zwekrag'),
        'text-embedding-3-small',
        $ollamaembeddingmodels));
    $settings->hide_if('block_zwekrag/ollama_model_embedding', 'block_zwekrag/aiprovider', 'neq', 'ollama');

    // End of Ollama Settings.

    // Vector Database Settings.
    $settings->add(new admin_setting_heading('block_zwekrag/vectordbsettings',
        get_string('vectordbsettings', 'block_zwekrag'),
        get_string('vectordbsettings_desc', 'block_zwekrag')));

    $settings->add(new admin_setting_configselect('block_zwekrag/vector_database',
        get_string('vector_database', 'block_zwekrag'),
        get_string('vector_database_desc', 'block_zwekrag'),
        'flatfile',
        [
            'flatfile' => get_string('vectordb_flatfile', 'block_zwekrag'),
            'qdrant' => get_string('vectordb_qdrant', 'block_zwekrag'),
            'chromadb' => get_string('vectordb_chromadb', 'block_zwekrag'),
            'supabase' => get_string('vectordb_supabase', 'block_zwekrag'),
        ]));

    $settings->add(new admin_setting_configtext('block_zwekrag/vectordb_host',
        get_string('vectordb_host', 'block_zwekrag'),
        get_string('vectordb_host_desc', 'block_zwekrag'),
        'localhost',
        PARAM_TEXT));
    $settings->hide_if('block_zwekrag/vectordb_host', 'block_zwekrag/vector_database', 'eq', 'flatfile');

    $settings->add(new admin_setting_configtext('block_zwekrag/vectordb_port',
        get_string('vectordb_port', 'block_zwekrag'),
        get_string('vectordb_port_desc', 'block_zwekrag'),
        '8000',
        PARAM_INT));
    $settings->hide_if('block_zwekrag/vectordb_port', 'block_zwekrag/vector_database', 'eq', 'flatfile');

    $settings->add(new admin_setting_configtext('block_zwekrag/vectordb_username',
        get_string('vectordb_username', 'block_zwekrag'),
        get_string('vectordb_username_desc', 'block_zwekrag'),
        '',
        PARAM_TEXT));
    $settings->hide_if('block_zwekrag/vectordb_username', 'block_zwekrag/vector_database', 'eq', 'flatfile');

    $settings->add(new admin_setting_configpasswordunmask('block_zwekrag/vectordb_password',
        get_string('vectordb_password', 'block_zwekrag'),
        get_string('vectordb_password_desc', 'block_zwekrag'),
        ''));
    $settings->hide_if('block_zwekrag/vectordb_password', 'block_zwekrag/vector_database', 'eq', 'flatfile');

    $settings->add(new admin_setting_configtext('block_zwekrag/vectordb_collection',
        get_string('vectordb_collection', 'block_zwekrag'),
        get_string('vectordb_collection_desc', 'block_zwekrag'),
        'zwekrag',
        PARAM_TEXT));
    $settings->hide_if('block_zwekrag/vectordb_collection', 'block_zwekrag/vector_database', 'neq', 'qdrant');

    $settings->add(new admin_setting_heading('block_zwekrag/promptsettings',
        get_string('promptsettings', 'block_zwekrag'),
        get_string('promptsettings_desc', 'block_zwekrag')));

    $settings->add(new admin_setting_configtextarea('block_zwekrag/system_prompt',
        get_string('system_prompt', 'block_zwekrag'),
        get_string('system_prompt_desc', 'block_zwekrag'),
        get_string('system_prompt_default', 'block_zwekrag'),
        PARAM_TEXT));

    // Content Sources Settings.
    $settings->add(new admin_setting_heading('block_zwekrag/contentsourcessettings',
        get_string('contentsourcessettings', 'block_zwekrag'),
        get_string('contentsourcessettings_desc', 'block_zwekrag')));

    $settings->add(new admin_setting_configcheckbox('block_zwekrag/enable_url_crawling',
        get_string('enable_url_crawling', 'block_zwekrag'),
        get_string('enable_url_crawling_desc', 'block_zwekrag'),
        0));

    // Panopto Integration Settings.
    $settings->add(new admin_setting_heading('block_zwekrag/panoptosettings',
        get_string('panoptosettings', 'block_zwekrag'),
        get_string('panoptosettings_desc', 'block_zwekrag')));

    $settings->add(new admin_setting_configcheckbox('block_zwekrag/panopto_enabled',
        get_string('panopto_enabled', 'block_zwekrag'),
        get_string('panopto_enabled_desc', 'block_zwekrag'),
        0));

    $settings->add(new admin_setting_configtext('block_zwekrag/panopto_server_url',
        get_string('panopto_server_url', 'block_zwekrag'),
        get_string('panopto_server_url_desc', 'block_zwekrag'),
        '',
        PARAM_URL));
    $settings->hide_if('block_zwekrag/panopto_server_url', 'block_zwekrag/panopto_enabled', 'notchecked');

    $settings->add(new admin_setting_configtext('block_zwekrag/panopto_client_id',
        get_string('panopto_client_id', 'block_zwekrag'),
        get_string('panopto_client_id_desc', 'block_zwekrag'),
        '',
        PARAM_TEXT));
    $settings->hide_if('block_zwekrag/panopto_client_id', 'block_zwekrag/panopto_enabled', 'notchecked');

    $settings->add(new admin_setting_configpasswordunmask('block_zwekrag/panopto_client_secret',
        get_string('panopto_client_secret', 'block_zwekrag'),
        get_string('panopto_client_secret_desc', 'block_zwekrag'),
        ''));
    $settings->hide_if('block_zwekrag/panopto_client_secret', 'block_zwekrag/panopto_enabled', 'notchecked');

    // Task Guard Settings.
    $settings->add(new admin_setting_heading('block_zwekrag/taskguardsettings',
        get_string('taskguardsettings', 'block_zwekrag'),
        get_string('taskguardsettings_desc', 'block_zwekrag')));

    $settings->add(new admin_setting_configcheckbox('block_zwekrag/enable_task_guard',
        get_string('enable_task_guard', 'block_zwekrag'),
        get_string('enable_task_guard_desc', 'block_zwekrag'),
        1));

    $settings->add(new admin_setting_configcheckbox('block_zwekrag/exclude_assessment_content',
        get_string('exclude_assessment_content', 'block_zwekrag'),
        get_string('exclude_assessment_content_desc', 'block_zwekrag'),
        1));
    $settings->hide_if('block_zwekrag/exclude_assessment_content', 'block_zwekrag/enable_task_guard', 'notchecked');

    // Analytics Settings.
    $settings->add(new admin_setting_heading('block_zwekrag/analyticssettings',
        get_string('analyticssettings', 'block_zwekrag'),
        get_string('analyticssettings_desc', 'block_zwekrag')));

    $settings->add(new admin_setting_configcheckbox('block_zwekrag/enableanalytics',
        get_string('enableanalytics', 'block_zwekrag'),
        get_string('enableanalytics_desc', 'block_zwekrag'),
        0));

    $settings->add(new admin_setting_configselect('block_zwekrag/analytics_retention',
        get_string('analytics_retention', 'block_zwekrag'),
        get_string('analytics_retention_desc', 'block_zwekrag'),
        '90',
        [
            '30' => get_string('last_n_days', 'block_zwekrag', 30),
            '90' => get_string('last_n_days', 'block_zwekrag', 90),
            '180' => get_string('last_n_days', 'block_zwekrag', 180),
            '365' => get_string('last_n_days', 'block_zwekrag', 365),
        ]));
}
