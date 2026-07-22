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
 * Strings for component 'block_zwekrag', language 'en'
 *
 * @package    block_zwekrag
 * @copyright  2025 Terus e-Learning
 * @author     Khairu Aqsara <khairu@teruselearning.co.uk>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['pluginname'] = 'ZWEK RAG';
$string['zwekrag:addinstance'] = 'Add a new ZWEK RAG block';
$string['zwekrag:myaddinstance'] = 'Add a new ZWEK RAG block to the My Moodle page';
$string['zwekrag:managesettings'] = 'Manage ZWEK RAG settings';
$string['zwekrag:view'] = 'Submit queries to the ZWEK RAG block';
$string['blocktitle'] = 'Block title';
$string['blocktitle_help'] = 'The title that appears at the top of the ZWEK RAG block';
$string['coursescope'] = 'Search this course only';
$string['coursescope_help'] = 'When enabled, the AI assistant will only search content from the current course. When disabled, it searches all courses.';
$string['instance_systemprompt'] = 'Custom system prompt';
$string['instance_systemprompt_help'] = 'Enter a custom system prompt for this block instance. If left empty, the global system prompt from the plugin settings will be used.';
$string['responsemode'] = 'Response mode';
$string['responsemode_help'] = 'Course search: Shows structured results with titles, links and content snippets. Assistant: Shows the AI response as flowing prose text.';
$string['responsemode_search'] = 'Course search';
$string['responsemode_assistant'] = 'Assistant';
$string['alltopics'] = 'All topics';
$string['topics'] = 'Topic fields';
$string['topics_help'] = 'Define topic fields to group course activities thematically. Students can then filter their search by topic.';
$string['topicname'] = 'Topic name';
$string['topicmodules'] = 'Assigned activities';
$string['topicmodules_none'] = 'No activities selected';
$string['addtopic'] = 'Add topic field';
$string['index_hidden'] = 'Index hidden materials';
$string['index_hidden_help'] = 'When enabled, hidden course activities and files will also be indexed for AI search. This allows instructors to keep materials invisible to students while still making them searchable via the AI.';
$string['hidden_suffix'] = '[Hidden]';

// Settings strings.
$string['geminisettings'] = 'Gemini API Settings';
$string['geminisettings_desc'] = 'Configure the settings for Google Gemini API integration';
$string['gemini_api_key'] = 'Gemini API Key';
$string['gemini_api_key_desc'] = 'Enter your Gemini API key from Google AI Studio';
$string['gemini_endpoint'] = 'Gemini API Endpoint';
$string['gemini_endpoint_desc'] = 'The base URL for Gemini API requests';
$string['gemini_model_chat'] = 'Chat Model';
$string['gemini_model_chat_desc'] = 'Select the Gemini model to use for chat interactions';
$string['gemini_model_embedding'] = 'Embedding Model';
$string['gemini_model_embedding_desc'] = 'Select the model to use for generating embeddings';

$string['vectordbsettings'] = 'Vector Database Settings';
$string['vectordbsettings_desc'] = 'Configure the vector database backend';
$string['vector_database'] = 'Vector Database Type';
$string['vector_database_desc'] = 'Choose which vector database to use for storing embeddings';
$string['vectordb_flatfile'] = 'Moodle DB (Simple)';
$string['vectordb_chromadb'] = 'ChromaDB';
$string['vectordb_supabase'] = 'Supabase';
$string['vectordb_host'] = 'Database Host';
$string['vectordb_host_desc'] = 'The hostname where your vector database is running';
$string['vectordb_port'] = 'Database Port';
$string['vectordb_port_desc'] = 'The port number for connecting to the vector database';
$string['vectordb_username'] = 'Database Username';
$string['vectordb_username_desc'] = 'Username for authenticating with the vector database';
$string['vectordb_password'] = 'Database Password';
$string['vectordb_password_desc'] = 'Password for authenticating with the vector database (for Qdrant: the API key)';
$string['vectordb_qdrant'] = 'Qdrant';
$string['vectordb_collection'] = 'Qdrant Collection';
$string['vectordb_collection_desc'] = 'Name of the Qdrant collection storing the embeddings';
$string['promptsettings'] = 'Prompt Settings';
$string['promptsettings_desc'] = 'Configure system prompts';
$string['system_prompt'] = 'System Prompt';
$string['system_prompt_desc'] = 'Base system prompt for RAG responses (do not remove [the context id] from the prompt)';
$string['system_prompt_default'] = 'You are a Moodle assistant specialized in answering questions about course materials. Use only the provided context to construct your response.
Your response must be formatted as the following structure:

[the context id] Your comprehensive answer here

Separate information related to each topic with new line
If the required information is not in the provided context or you are uncertain, explain why you are unable to get that information and say sorry.';
$string['stopwords_not_found'] = 'Stop words file not found';
$string['unknowncourse'] = 'Unknown course';
$string['noresultsfound'] = 'No results found';
$string['notokeninformation'] = 'No token information available';
$string['general_error'] = 'An error occurred while processing your request. Please try again.';

// Scheduled task strings.
$string['datainitializer'] = 'Data Initializer';

// Frontend.
$string['queryplaceholder'] = 'Type your question here...';
$string['responseplaceholder'] = 'Ask a question to get started';
$string['askbutton'] = 'Ask';
$string['token_usage'] = 'Token usage: Prompt: {$a->prompt}, Response: {$a->response}, Total: {$a->total}';

// AI Provider.
$string['aiprovider'] = 'AI Provider';
$string['aiprovider_desc'] = 'Select the AI provider to use for generating responses';

// Prompt Optimize.
$string['optimizeprompt'] = 'Prompt Optimization';
$string['optimizeprompt_desc'] = 'Optimize the system prompt for better AI responses';

// Open AI.
$string['openaisettings'] = 'OpenAI Settings';
$string['openaisettings_desc'] = 'Configure the settings for OpenAI integration';
$string['openai_api_key'] = 'OpenAI API Key';
$string['openai_api_key_desc'] = 'Enter your OpenAI API key';
$string['openai_endpoint'] = 'OpenAI API Endpoint';
$string['openai_endpoint_desc'] = 'The base URL for OpenAI API requests';
$string['openai_model_chat'] = 'Chat Model';
$string['openai_model_chat_desc'] = 'Select the OpenAI model to use for chat interactions';
$string['openai_model_embedding'] = 'Embedding Model';
$string['openai_model_embedding_desc'] = 'Select the model to use for generating embeddings';

// Ollama.
$string['ollamasettings'] = 'Ollama Settings';
$string['ollamasettings_desc'] = 'Configure the settings for Ollama integration';
$string['ollama_api_key'] = 'Ollama API Key';
$string['ollama_api_key_desc'] = 'Enter your Ollama API key';
$string['ollama_endpoint'] = 'Ollama API Endpoint';
$string['ollama_endpoint_desc'] = 'The base URL for Ollama API requests';
$string['ollama_model_chat'] = 'Chat Model';
$string['ollama_model_chat_desc'] = 'Select the Ollama model to use for chat interactions';
$string['ollama_model_embedding'] = 'Embedding Model';
$string['ollama_model_embedding_desc'] = 'Select the model to use for generating embeddings';

// Analytics.
$string['analytics'] = 'Analytics';
$string['analytics_dashboard'] = 'Usage Analytics';
$string['analytics_for_course'] = 'Usage Analytics: {$a}';
$string['analyticssettings'] = 'Analytics Settings';
$string['analyticssettings_desc'] = 'Configure anonymous usage analytics for the RAG block';
$string['enableanalytics'] = 'Enable analytics';
$string['enableanalytics_desc'] = 'Collect anonymous usage statistics (query counts, token usage, popular keywords). No personal data or chat history is stored.';
$string['analytics_retention'] = 'Data retention period';
$string['analytics_retention_desc'] = 'Automatically delete analytics data older than this period';
$string['zwekrag:viewanalytics'] = 'View ZWEK RAG usage analytics';
$string['total_queries'] = 'Total queries';
$string['unique_users'] = 'Unique users';
$string['avg_queries_per_day'] = 'Avg. queries/day';
$string['total_tokens'] = 'Total tokens';
$string['queries_per_day'] = 'Queries per day';
$string['top_keywords'] = 'Top keywords';
$string['keyword'] = 'Keyword';
$string['frequency'] = 'Frequency';
$string['mode_distribution'] = 'Mode distribution';
$string['filter_by_course'] = 'Filter by course';
$string['all_courses'] = 'All courses';
$string['last_n_days'] = 'Last {$a} days';
$string['no_analytics_data'] = 'No analytics data available for the selected period.';
$string['analytics_not_enabled'] = 'Analytics is not enabled. An administrator can enable it in the plugin settings.';
$string['privacy:metadata'] = 'The ZWEK RAG block only stores anonymous, hashed usage statistics. No personal data is stored or can be exported.';
$string['task_analytics_cleanup'] = 'Clean up old analytics data';
$string['task_qdrant_sync'] = 'Reconcile Qdrant vector store with indexed content';

// Content Sources.
$string['contentsourcessettings'] = 'Content Sources';
$string['contentsourcessettings_desc'] = 'Configure additional content sources for indexing';
$string['enable_url_crawling'] = 'Enable URL crawling';
$string['enable_url_crawling_desc'] = 'When enabled, the content of URL activities (linked web pages) will be crawled and indexed for search.';

// Panopto Integration.
$string['panoptosettings'] = 'Panopto Integration';
$string['panoptosettings_desc'] = 'Configure Panopto video platform integration for automatic transcript indexing';
$string['panopto_enabled'] = 'Enable Panopto integration';
$string['panopto_enabled_desc'] = 'When enabled, Panopto video transcripts will be automatically extracted and indexed.';
$string['panopto_server_url'] = 'Panopto server URL';
$string['panopto_server_url_desc'] = 'The base URL of your Panopto server (e.g. https://mypanopto.cloud.panopto.eu)';
$string['panopto_client_id'] = 'API Client ID';
$string['panopto_client_id_desc'] = 'OAuth2 Client ID for Panopto API access';
$string['panopto_client_secret'] = 'API Client Secret';
$string['panopto_client_secret_desc'] = 'OAuth2 Client Secret for Panopto API access';

// Task Guard / Aufgabenschutz.
$string['taskguardsettings'] = 'Task Guard';
$string['taskguardsettings_desc'] = 'Prevent the AI from providing complete solutions to graded assignments. Students receive didactic hints instead.';
$string['enable_task_guard'] = 'Enable Task Guard';
$string['enable_task_guard_desc'] = 'When enabled, the AI will not provide direct solutions to graded assignments (quiz, assignment, workshop). Instead, it gives didactic hints, explains concepts, and encourages self-learning.';
$string['exclude_assessment_content'] = 'Exclude assessment content from indexing';
$string['exclude_assessment_content_desc'] = 'When enabled, content from graded activities (quiz questions, assignment descriptions, workshop tasks) will not be indexed and thus not available to the AI.';
