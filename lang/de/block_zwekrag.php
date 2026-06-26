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
 * Strings for component 'block_zwekrag', language 'de'
 *
 * @package    block_zwekrag
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['pluginname'] = 'KI-Kurssuche';
$string['zwekrag:addinstance'] = 'Neuen KI-Kurssuche-Block hinzufügen';
$string['zwekrag:myaddinstance'] = 'Neuen KI-Kurssuche-Block zum Dashboard hinzufügen';
$string['zwekrag:managesettings'] = 'KI-Kurssuche-Einstellungen verwalten';
$string['zwekrag:view'] = 'Anfragen an den KI-Kurssuche-Block stellen';
$string['blocktitle'] = 'Blocktitel';
$string['blocktitle_help'] = 'Der Titel, der oben im KI-Kurssuche-Block angezeigt wird';
$string['coursescope'] = 'Nur diesen Kurs durchsuchen';
$string['coursescope_help'] = 'Wenn aktiviert, durchsucht der KI-Assistent nur Inhalte aus dem aktuellen Kurs. Wenn deaktiviert, werden alle Kurse durchsucht.';
$string['instance_systemprompt'] = 'Eigener System-Prompt';
$string['instance_systemprompt_help'] = 'Geben Sie einen eigenen System-Prompt für diese Block-Instanz ein. Wenn leer, wird der globale System-Prompt aus den Plugin-Einstellungen verwendet.';
$string['responsemode'] = 'Antwortmodus';
$string['responsemode_help'] = 'Kurssuche: Zeigt strukturierte Ergebnisse mit Titel, Link und Inhaltsausschnitt. Assistent: Zeigt die KI-Antwort als zusammenhängenden Fließtext.';
$string['responsemode_search'] = 'Kurssuche';
$string['responsemode_assistant'] = 'Assistent';
$string['alltopics'] = 'Alle Themen';
$string['topics'] = 'Themenfelder';
$string['topics_help'] = 'Definieren Sie Themenfelder, um Kursaktivitäten thematisch zu gruppieren. Studierende können dann ihre Suche nach Thema filtern.';
$string['topicname'] = 'Themenname';
$string['topicmodules'] = 'Zugewiesene Aktivitäten';
$string['topicmodules_none'] = 'Keine Aktivitäten ausgewählt';
$string['addtopic'] = 'Themenfeld hinzufügen';
$string['index_hidden'] = 'Verborgene Materialien indexieren';
$string['index_hidden_help'] = 'Wenn aktiviert, werden auch verborgene Kursaktivitäten und Dateien für die KI-Suche indexiert. So können Lehrende Materialien für Studierende unsichtbar halten, aber trotzdem über die KI-Suche auffindbar machen.';
$string['hidden_suffix'] = '[Verborgen]';

// Settings strings.
$string['geminisettings'] = 'Gemini-API-Einstellungen';
$string['geminisettings_desc'] = 'Einstellungen für die Google Gemini API-Integration';
$string['gemini_api_key'] = 'Gemini API-Schlüssel';
$string['gemini_api_key_desc'] = 'Geben Sie Ihren Gemini API-Schlüssel von Google AI Studio ein';
$string['gemini_endpoint'] = 'Gemini API-Endpunkt';
$string['gemini_endpoint_desc'] = 'Basis-URL für Gemini API-Anfragen';
$string['gemini_model_chat'] = 'Chat-Modell';
$string['gemini_model_chat_desc'] = 'Gemini-Modell für Chat-Interaktionen';
$string['gemini_model_embedding'] = 'Embedding-Modell';
$string['gemini_model_embedding_desc'] = 'Modell für die Erzeugung von Embeddings';

$string['vectordbsettings'] = 'Vektordatenbank-Einstellungen';
$string['vectordbsettings_desc'] = 'Konfiguration des Vektordatenbank-Backends';
$string['vector_database'] = 'Vektordatenbank-Typ';
$string['vector_database_desc'] = 'Wählen Sie die Vektordatenbank zum Speichern der Embeddings';
$string['vectordb_flatfile'] = 'Moodle-DB (einfach)';
$string['vectordb_chromadb'] = 'ChromaDB';
$string['vectordb_supabase'] = 'Supabase';
$string['vectordb_host'] = 'Datenbank-Host';
$string['vectordb_host_desc'] = 'Hostname der Vektordatenbank';
$string['vectordb_port'] = 'Datenbank-Port';
$string['vectordb_port_desc'] = 'Port für die Verbindung zur Vektordatenbank';
$string['vectordb_username'] = 'Datenbank-Benutzername';
$string['vectordb_username_desc'] = 'Benutzername für die Authentifizierung';
$string['vectordb_password'] = 'Datenbank-Passwort';
$string['vectordb_password_desc'] = 'Passwort für die Authentifizierung (bei Qdrant: der API-Key)';
$string['vectordb_qdrant'] = 'Qdrant';
$string['vectordb_collection'] = 'Qdrant-Collection';
$string['vectordb_collection_desc'] = 'Name der Qdrant-Collection, in der die Embeddings liegen';
$string['promptsettings'] = 'Prompt-Einstellungen';
$string['promptsettings_desc'] = 'System-Prompts konfigurieren';
$string['system_prompt'] = 'System-Prompt';
$string['system_prompt_desc'] = 'Basis-System-Prompt für RAG-Antworten (entfernen Sie nicht [die Kontext-ID] aus dem Prompt)';
$string['system_prompt_default'] = 'Du bist ein Moodle-Assistent, der Fragen zu Kursinhalten beantwortet. Nutze ausschließlich den bereitgestellten Kontext für deine Antwort. Antworte immer auf Deutsch.
Deine Antwort muss folgendes Format haben:

[die Kontext-ID] Deine ausführliche Antwort hier

Trenne Informationen zu verschiedenen Themen durch Zeilenumbrüche.
Wenn die benötigte Information nicht im Kontext enthalten ist oder du unsicher bist, erkläre warum und entschuldige dich.';
$string['stopwords_not_found'] = 'Stoppwörter-Datei nicht gefunden';
$string['unknowncourse'] = 'Unbekannter Kurs';
$string['noresultsfound'] = 'Keine Ergebnisse gefunden';
$string['notokeninformation'] = 'Keine Token-Informationen verfügbar';

// Scheduled task strings.
$string['datainitializer'] = 'Daten-Indexierung';

// Frontend.
$string['queryplaceholder'] = 'Stelle deine Frage hier...';
$string['responseplaceholder'] = 'Stelle eine Frage, um zu starten';
$string['askbutton'] = 'Fragen';
$string['token_usage'] = 'Token-Verbrauch: Prompt: {$a->prompt}, Antwort: {$a->response}, Gesamt: {$a->total}';

// AI Provider.
$string['aiprovider'] = 'KI-Anbieter';
$string['aiprovider_desc'] = 'Wählen Sie den KI-Anbieter für die Antwortgenerierung';

// Prompt Optimize.
$string['optimizeprompt'] = 'Prompt-Optimierung';
$string['optimizeprompt_desc'] = 'System-Prompt für bessere KI-Antworten optimieren';

// Open AI.
$string['openaisettings'] = 'OpenAI-Einstellungen';
$string['openaisettings_desc'] = 'Einstellungen für die OpenAI-Integration';
$string['openai_api_key'] = 'OpenAI API-Schlüssel';
$string['openai_api_key_desc'] = 'Geben Sie Ihren OpenAI API-Schlüssel ein';
$string['openai_endpoint'] = 'OpenAI API-Endpunkt';
$string['openai_endpoint_desc'] = 'Basis-URL für OpenAI API-Anfragen';
$string['openai_model_chat'] = 'Chat-Modell';
$string['openai_model_chat_desc'] = 'OpenAI-Modell für Chat-Interaktionen';
$string['openai_model_embedding'] = 'Embedding-Modell';
$string['openai_model_embedding_desc'] = 'Modell für die Erzeugung von Embeddings';

// Ollama.
$string['ollamasettings'] = 'Ollama-Einstellungen';
$string['ollamasettings_desc'] = 'Einstellungen für die Ollama-Integration';
$string['ollama_api_key'] = 'Ollama API-Schlüssel';
$string['ollama_api_key_desc'] = 'Geben Sie Ihren Ollama API-Schlüssel ein';
$string['ollama_endpoint'] = 'Ollama API-Endpunkt';
$string['ollama_endpoint_desc'] = 'Basis-URL für Ollama API-Anfragen';
$string['ollama_model_chat'] = 'Chat-Modell';
$string['ollama_model_chat_desc'] = 'Ollama-Modell für Chat-Interaktionen';
$string['ollama_model_embedding'] = 'Embedding-Modell';
$string['ollama_model_embedding_desc'] = 'Modell für die Erzeugung von Embeddings';

// Analytics.
$string['analytics'] = 'Nutzungsanalyse';
$string['analytics_dashboard'] = 'Nutzungsanalyse';
$string['analytics_for_course'] = 'Nutzungsanalyse: {$a}';
$string['analyticssettings'] = 'Analyse-Einstellungen';
$string['analyticssettings_desc'] = 'Anonyme Nutzungsstatistiken für den RAG-Block konfigurieren';
$string['enableanalytics'] = 'Analyse aktivieren';
$string['enableanalytics_desc'] = 'Anonyme Nutzungsstatistiken erfassen (Anfragenzahl, Token-Verbrauch, beliebte Suchbegriffe). Es werden keine personenbezogenen Daten oder Chat-Verläufe gespeichert.';
$string['analytics_retention'] = 'Aufbewahrungszeitraum';
$string['analytics_retention_desc'] = 'Analysedaten automatisch löschen, die älter sind als dieser Zeitraum';
$string['zwekrag:viewanalytics'] = 'ZWEK RAG-Nutzungsanalyse anzeigen';
$string['total_queries'] = 'Anfragen gesamt';
$string['unique_users'] = 'Eindeutige Nutzer';
$string['avg_queries_per_day'] = 'Ø Anfragen/Tag';
$string['total_tokens'] = 'Tokens gesamt';
$string['queries_per_day'] = 'Anfragen pro Tag';
$string['top_keywords'] = 'Häufigste Suchbegriffe';
$string['keyword'] = 'Suchbegriff';
$string['frequency'] = 'Häufigkeit';
$string['mode_distribution'] = 'Modusverteilung';
$string['filter_by_course'] = 'Nach Kurs filtern';
$string['all_courses'] = 'Alle Kurse';
$string['last_n_days'] = 'Letzte {$a} Tage';
$string['no_analytics_data'] = 'Keine Analysedaten für den gewählten Zeitraum vorhanden.';
$string['analytics_not_enabled'] = 'Die Nutzungsanalyse ist nicht aktiviert. Ein Administrator kann sie in den Plugin-Einstellungen aktivieren.';
$string['privacy:metadata'] = 'Der ZWEK RAG-Block speichert nur anonyme, gehashte Nutzungsstatistiken. Es werden keine personenbezogenen Daten gespeichert oder exportiert.';
$string['task_analytics_cleanup'] = 'Alte Analysedaten bereinigen';
$string['task_qdrant_sync'] = 'Qdrant-Vektorspeicher mit indexierten Inhalten abgleichen';
$string['general_error'] = 'Bei der Verarbeitung Ihrer Anfrage ist ein Fehler aufgetreten. Bitte versuchen Sie es erneut.';

// Inhaltsquellen.
$string['contentsourcessettings'] = 'Inhaltsquellen';
$string['contentsourcessettings_desc'] = 'Zusätzliche Inhaltsquellen für die Indexierung konfigurieren';
$string['enable_url_crawling'] = 'URL-Crawling aktivieren';
$string['enable_url_crawling_desc'] = 'Wenn aktiviert, werden die Inhalte von URL-Aktivitäten (verlinkte Webseiten) gecrawlt und für die Suche indexiert.';

// Panopto-Integration.
$string['panoptosettings'] = 'Panopto-Integration';
$string['panoptosettings_desc'] = 'Panopto-Videoplattform-Integration für automatische Transkript-Indexierung konfigurieren';
$string['panopto_enabled'] = 'Panopto-Integration aktivieren';
$string['panopto_enabled_desc'] = 'Wenn aktiviert, werden Panopto-Video-Transkripte automatisch extrahiert und indexiert.';
$string['panopto_server_url'] = 'Panopto-Server-URL';
$string['panopto_server_url_desc'] = 'Die Basis-URL Ihres Panopto-Servers (z.B. https://mypanopto.cloud.panopto.eu)';
$string['panopto_client_id'] = 'API-Client-ID';
$string['panopto_client_id_desc'] = 'OAuth2-Client-ID für den Panopto-API-Zugriff';
$string['panopto_client_secret'] = 'API-Client-Secret';
$string['panopto_client_secret_desc'] = 'OAuth2-Client-Secret für den Panopto-API-Zugriff';

// Aufgabenschutz / Task Guard.
$string['taskguardsettings'] = 'Aufgabenschutz';
$string['taskguardsettings_desc'] = 'Verhindert, dass die KI vollständige Lösungen zu bewerteten Aufgaben liefert. Studierende erhalten stattdessen didaktische Hinweise.';
$string['enable_task_guard'] = 'Aufgabenschutz aktivieren';
$string['enable_task_guard_desc'] = 'Wenn aktiviert, gibt die KI keine direkten Lösungen zu bewerteten Aufgaben (Quiz, Aufgaben, Workshop). Stattdessen gibt sie didaktische Hinweise, erklärt Konzepte und fördert eigenständiges Lernen.';
$string['exclude_assessment_content'] = 'Bewertungsinhalte von der Indexierung ausschließen';
$string['exclude_assessment_content_desc'] = 'Wenn aktiviert, werden Inhalte von bewerteten Aktivitäten (Quiz-Fragen, Aufgabenbeschreibungen, Workshop-Aufgaben) nicht indexiert und stehen der KI nicht zur Verfügung.';
