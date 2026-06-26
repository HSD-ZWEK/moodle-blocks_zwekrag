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
 * Shared content extraction helper for VTT/SRT subtitles, URL crawling, and Panopto transcripts.
 *
 * @package    block_zwekrag
 * @copyright  2025 Terus e-Learning
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_zwekrag;

use curl;

/**
 * Static helper class for extracting text content from various sources.
 */
class content_extractor {

    /**
     * Extract text from VTT (WebVTT) subtitle content.
     *
     * Removes WEBVTT header, timestamps, NOTE/STYLE blocks, and HTML tags.
     *
     * @param string $content Raw VTT file content
     * @return string Cleaned text
     */
    public static function extract_vtt(string $content): string {
        // Remove WEBVTT header line and any following metadata.
        $content = preg_replace('/^WEBVTT[^\n]*\n/', '', $content);

        // Remove NOTE blocks (multiline, up to next blank line).
        $content = preg_replace('/^NOTE\b.*?(?=\n\n|\z)/ms', '', $content);

        // Remove STYLE blocks (multiline, up to next blank line).
        $content = preg_replace('/^STYLE\b.*?(?=\n\n|\z)/ms', '', $content);

        // Remove timestamp lines: 00:00:00.000 --> 00:00:00.000 (with optional position metadata).
        $content = preg_replace('/^\d{2}:\d{2}[:\.][\d.]+ --> \d{2}:\d{2}[:\.][\d.]+.*$/m', '', $content);

        // Remove HTML tags (VTT supports <v>, <c>, <b>, <i>, <u>, etc.).
        $content = strip_tags($content);

        // Remove position/alignment metadata.
        $content = preg_replace('/\b(align|position|line|size|vertical):[^\s]+/i', '', $content);

        // Collapse whitespace.
        $content = preg_replace('/[ \t]+/', ' ', $content);
        $content = preg_replace('/\n{2,}/', "\n", $content);

        // Remove duplicate consecutive lines (common in subtitles).
        $lines = explode("\n", $content);
        $uniquelines = [];
        $prevline = '';
        foreach ($lines as $line) {
            $line = trim($line);
            if (!empty($line) && $line !== $prevline) {
                $uniquelines[] = $line;
                $prevline = $line;
            }
        }

        return trim(implode(' ', $uniquelines));
    }

    /**
     * Extract text from SRT subtitle content.
     *
     * Removes sequence numbers, timestamps, and HTML tags.
     *
     * @param string $content Raw SRT file content
     * @return string Cleaned text
     */
    public static function extract_srt(string $content): string {
        // Remove BOM if present.
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);

        // Remove sequence numbers (standalone numbers on their own line).
        $content = preg_replace('/^\d+\s*$/m', '', $content);

        // Remove timestamp lines: 00:00:00,000 --> 00:00:00,000.
        $content = preg_replace(
            '/^\d{2}:\d{2}:\d{2}[,\.]\d{3}\s*-->\s*\d{2}:\d{2}:\d{2}[,\.]\d{3}.*$/m',
            '',
            $content
        );

        // Remove HTML tags.
        $content = strip_tags($content);

        // Collapse whitespace.
        $content = preg_replace('/[ \t]+/', ' ', $content);
        $content = preg_replace('/\n{2,}/', "\n", $content);

        // Remove duplicate consecutive lines.
        $lines = explode("\n", $content);
        $uniquelines = [];
        $prevline = '';
        foreach ($lines as $line) {
            $line = trim($line);
            if (!empty($line) && $line !== $prevline) {
                $uniquelines[] = $line;
                $prevline = $line;
            }
        }

        return trim(implode(' ', $uniquelines));
    }

    /**
     * Extract text content from a URL.
     *
     * Fetches the URL, strips HTML (script/style/nav/header/footer),
     * and returns plain text. Only processes HTTP(S) URLs with text content.
     *
     * @param string $url The URL to fetch
     * @return string Extracted text content, or empty string on failure
     */
    public static function extract_url_content(string $url): string {
        // Only allow HTTP(S) URLs.
        if (!preg_match('#^https?://#i', $url)) {
            return '';
        }

        // Skip URLs that point to binary files.
        $binaryexts = [
            'jpg', 'jpeg', 'png', 'gif', 'bmp', 'svg', 'webp',
            'mp4', 'mp3', 'avi', 'mov', 'wmv', 'flv', 'webm',
            'zip', 'tar', 'gz', 'rar', '7z',
            'exe', 'dmg', 'iso', 'bin', 'pdf',
        ];
        $urlpath = parse_url($url, PHP_URL_PATH) ?? '';
        $ext = strtolower(pathinfo($urlpath, PATHINFO_EXTENSION));
        if (in_array($ext, $binaryexts)) {
            return '';
        }

        $httpclient = new curl(['ignoresecurity' => true]);
        $httpclient->setopt([
            'CURLOPT_TIMEOUT' => 10,
            'CURLOPT_CONNECTTIMEOUT' => 5,
            'CURLOPT_FOLLOWLOCATION' => true,
            'CURLOPT_MAXREDIRS' => 3,
            'CURLOPT_SSL_VERIFYPEER' => false,
            'CURLOPT_SSL_VERIFYHOST' => false,
            'CURLOPT_MAXFILESIZE' => 1048576,
        ]);
        $httpclient->setHeader(['Accept: text/html,application/xhtml+xml,text/plain']);

        $response = $httpclient->get($url);

        if ($httpclient->get_errno() || empty($response)) {
            return '';
        }

        // Check content type - only process text/html and text/plain.
        $info = $httpclient->get_info();
        $contenttype = $info['content_type'] ?? '';
        if (!empty($contenttype) && !preg_match('#text/(html|plain)|application/xhtml#i', $contenttype)) {
            return '';
        }

        // Remove script and style content.
        $response = preg_replace('#<script[^>]*>.*?</script>#is', '', $response);
        $response = preg_replace('#<style[^>]*>.*?</style>#is', '', $response);

        // Remove nav, header, footer elements.
        $response = preg_replace('#<nav[^>]*>.*?</nav>#is', '', $response);
        $response = preg_replace('#<header[^>]*>.*?</header>#is', '', $response);
        $response = preg_replace('#<footer[^>]*>.*?</footer>#is', '', $response);

        // Strip remaining HTML tags.
        $text = strip_tags($response);

        // Decode HTML entities.
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Clean up whitespace.
        $text = preg_replace('/[ \t]+/', ' ', $text);
        $text = preg_replace('/\n{3,}/', "\n\n", $text);

        return trim($text);
    }

    /**
     * Get a Panopto OAuth2 access token using client credentials flow.
     *
     * @param string $serverurl Panopto server URL (e.g. https://mypanopto.cloud.panopto.eu)
     * @param string $clientid OAuth2 client ID
     * @param string $clientsecret OAuth2 client secret
     * @return string|null Access token, or null on failure
     */
    public static function panopto_get_access_token(string $serverurl, string $clientid, string $clientsecret): ?string {
        $tokenurl = rtrim($serverurl, '/') . '/Panopto/oauth2/connect/token';

        $httpclient = new curl();
        $httpclient->setopt([
            'CURLOPT_TIMEOUT' => 10,
            'CURLOPT_CONNECTTIMEOUT' => 5,
            'CURLOPT_SSL_VERIFYPEER' => false,
            'CURLOPT_SSL_VERIFYHOST' => false,
        ]);

        $postdata = [
            'grant_type' => 'client_credentials',
            'client_id' => $clientid,
            'client_secret' => $clientsecret,
        ];

        $response = $httpclient->post($tokenurl, http_build_query($postdata));

        if ($httpclient->get_errno()) {
            debugging('Panopto OAuth2 error: ' . $httpclient->error, DEBUG_DEVELOPER);
            return null;
        }

        $data = json_decode($response, true);
        if (isset($data['access_token'])) {
            return $data['access_token'];
        }

        debugging('Panopto OAuth2: no access_token in response: ' . $response, DEBUG_DEVELOPER);
        return null;
    }

    /**
     * Extract Panopto session IDs from HTML content.
     *
     * Scans HTML for Panopto Viewer and Embed URLs to extract session UUIDs.
     *
     * @param string $html HTML content to scan
     * @return array Array of unique Panopto session IDs
     */
    public static function extract_panopto_session_ids(string $html): array {
        $sessionids = [];

        // Match Panopto viewer URLs: /Panopto/Pages/Viewer.aspx?id=UUID.
        if (preg_match_all('#/Panopto/Pages/Viewer\.aspx\?id=([0-9a-f-]{36})#i', $html, $matches)) {
            foreach ($matches[1] as $id) {
                $sessionids[$id] = true;
            }
        }

        // Match Panopto embed URLs: /Panopto/Pages/Embed.aspx?id=UUID.
        if (preg_match_all('#/Panopto/Pages/Embed\.aspx[^"\']*\bid=([0-9a-f-]{36})#i', $html, $matches)) {
            foreach ($matches[1] as $id) {
                $sessionids[$id] = true;
            }
        }

        // Match Panopto API session references.
        if (preg_match_all('#/Panopto/api/v1/sessions/([0-9a-f-]{36})#i', $html, $matches)) {
            foreach ($matches[1] as $id) {
                $sessionids[$id] = true;
            }
        }

        return array_keys($sessionids);
    }

    /**
     * Get transcript/captions for a Panopto session.
     *
     * @param string $serverurl Panopto server URL
     * @param string $token Access token
     * @param string $sessionid Panopto session UUID
     * @return string Transcript text, or empty string on failure
     */
    public static function panopto_get_transcript(string $serverurl, string $token, string $sessionid): string {
        $captionsurl = rtrim($serverurl, '/') . '/Panopto/api/v1/sessions/' . $sessionid . '/captions';

        $httpclient = new curl();
        $httpclient->setHeader([
            'Authorization: Bearer ' . $token,
            'Accept: application/json',
        ]);
        $httpclient->setopt([
            'CURLOPT_TIMEOUT' => 15,
            'CURLOPT_CONNECTTIMEOUT' => 5,
            'CURLOPT_SSL_VERIFYPEER' => false,
            'CURLOPT_SSL_VERIFYHOST' => false,
        ]);

        $response = $httpclient->get($captionsurl);

        if ($httpclient->get_errno()) {
            debugging('Panopto captions error for session ' . $sessionid . ': ' . $httpclient->error, DEBUG_DEVELOPER);
            return '';
        }

        $data = json_decode($response, true);

        if (!is_array($data)) {
            return '';
        }

        // The captions API returns an array of caption objects.
        $textparts = [];
        foreach ($data as $caption) {
            $text = $caption['Text'] ?? $caption['Caption'] ?? $caption['text'] ?? $caption['caption'] ?? '';
            if (!empty(trim($text))) {
                $textparts[] = trim($text);
            }
        }

        return implode(' ', $textparts);
    }

    /**
     * Extract Panopto transcripts for all Panopto links found in a course.
     *
     * Scans course sections, pages, URL activities, and labels for Panopto
     * embed/viewer links, then fetches transcripts via the Panopto API.
     *
     * @param \moodle_database $db Database instance
     * @param object $course Course record (needs id, timemodified)
     * @param string $serverurl Panopto server URL
     * @param string $token Panopto access token
     * @return array Array of transcript entries suitable for indexing
     */
    public static function extract_panopto_transcripts_for_course($db, $course, string $serverurl, string $token): array {
        $entries = [];
        $foundsessions = [];

        // Scan section summaries for Panopto links.
        $sections = $db->get_records('course_sections', ['course' => $course->id], '', 'id, name, summary');
        foreach ($sections as $section) {
            if (!empty($section->summary)) {
                $ids = self::extract_panopto_session_ids($section->summary);
                foreach ($ids as $id) {
                    $foundsessions[$id] = $section->name ?: 'Section';
                }
            }
        }

        // Scan page, URL, and label activities for Panopto links.
        $includevisibility = block_zwekrag_course_indexes_hidden($course->id)
            ? '' : ' AND cm.visible = 1';
        $modules = $db->get_records_sql(
            "SELECT cm.id, m.name AS modname, cm.instance"
            . " FROM {course_modules} cm"
            . " JOIN {modules} m ON m.id = cm.module"
            . " WHERE cm.course = ? AND cm.deletioninprogress = 0" . $includevisibility
            . " AND m.name IN ('page', 'url', 'label')",
            [$course->id]
        );

        foreach ($modules as $mod) {
            $html = '';
            $modname = '';

            if ($mod->modname === 'page') {
                $page = $db->get_record('page', ['id' => $mod->instance], 'name, content', IGNORE_MISSING);
                if ($page) {
                    $html = $page->content ?? '';
                    $modname = $page->name ?? '';
                }
            } else if ($mod->modname === 'url') {
                $urlrecord = $db->get_record('url', ['id' => $mod->instance], 'name, externalurl', IGNORE_MISSING);
                if ($urlrecord) {
                    $html = $urlrecord->externalurl ?? '';
                    $modname = $urlrecord->name ?? '';
                }
            } else if ($mod->modname === 'label') {
                $label = $db->get_record('label', ['id' => $mod->instance], 'name, intro', IGNORE_MISSING);
                if ($label) {
                    $html = $label->intro ?? '';
                    $modname = $label->name ?? '';
                }
            }

            if (!empty($html)) {
                $ids = self::extract_panopto_session_ids($html);
                foreach ($ids as $id) {
                    $foundsessions[$id] = $modname ?: 'Panopto Video';
                }
            }
        }

        // Fetch transcripts for all found Panopto sessions.
        foreach ($foundsessions as $sessionid => $sourcename) {
            $transcript = self::panopto_get_transcript($serverurl, $token, $sessionid);
            if (!empty(trim($transcript))) {
                $entries[] = [
                    'content' => trim($transcript),
                    'title' => '[Panopto] ' . $sourcename,
                    'moduleid' => $course->id,
                    'cmid' => null,
                    'timemodified' => $course->timemodified,
                ];
            }
        }

        return $entries;
    }
}
