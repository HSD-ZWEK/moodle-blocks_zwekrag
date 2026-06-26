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
 * Task Guard - prevents AI from providing complete solutions to graded assignments.
 *
 * @package    block_zwekrag
 * @copyright  2025 Terus e-Learning
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_zwekrag;

/**
 * Static utility class for Task Guard / Aufgabenschutz.
 *
 * Three-layer defence:
 * 1. Content exclusion: assessment modules are skipped during indexing
 * 2. Query detection: solution-seeking queries are identified via keyword heuristics
 * 3. Prompt hardening: base instructions + triggered safe-response mode
 */
class task_guard {

    /** @var array Module names that are considered assessment activities. */
    private const EXCLUDED_MODULES = ['quiz', 'assign', 'workshop', 'offlinequiz'];

    /**
     * Whether the Task Guard master switch is enabled.
     *
     * @return bool
     */
    public static function is_enabled(): bool {
        return (bool) get_config('block_zwekrag', 'enable_task_guard');
    }

    /**
     * Whether assessment content exclusion is enabled.
     * Requires both the master switch AND the exclusion checkbox.
     *
     * @return bool
     */
    public static function is_content_exclusion_enabled(): bool {
        return self::is_enabled()
            && (bool) get_config('block_zwekrag', 'exclude_assessment_content');
    }

    /**
     * Get the list of module names excluded from indexing.
     *
     * @return array
     */
    public static function get_excluded_modules(): array {
        return self::EXCLUDED_MODULES;
    }

    /**
     * Check whether a given module name is an assessment module.
     *
     * @param string $modname The module name (e.g. 'quiz', 'assign').
     * @return bool
     */
    public static function is_assessment_module(string $modname): bool {
        return in_array($modname, self::EXCLUDED_MODULES, true);
    }

    /**
     * Detect whether a user query is seeking a direct solution to an assignment.
     *
     * Uses ~60 German + English regex patterns.
     *
     * @param string $query The raw user query.
     * @return bool True if the query looks like it is seeking a solution.
     */
    public static function is_task_related_query(string $query): bool {
        $q = mb_strtolower(trim($query));

        $patterns = [
            // German patterns.
            '/\blösung(en)?\b/',
            '/\bmusterlösung(en)?\b/',
            '/\bklausurlösung(en)?\b/',
            '/\blösungsweg(e)?\b/',
            '/\brichtige\s+antwort(en)?\b/',
            '/\bkorrekte\s+antwort(en)?\b/',
            '/\bantwort\s+(auf|für|zu|von|der|die|das)\s+(aufgabe|frage|quiz|test|klausur|prüfung)/i',
            '/\bwie\s+(löse|beantworte|berechne)\s+ich\b/',
            '/\blös(e|t)\s+(mir\s+)?(die|diese|folgende)?\s*(aufgabe|gleichung|frage)/i',
            '/\bberechne\s+(mir\s+)?(die|diese|folgende)?\s*(aufgabe|gleichung|formel)/i',
            '/\bmach\s+(mir\s+)?(die|meine)?\s*(hausaufgabe|aufgabe|übung)/i',
            '/\bergebnis\s+(von|der|für)\s+(aufgabe|frage|quiz|test)/i',
            '/\bwas\s+ist\s+die\s+(lösung|antwort)\b/',
            '/\bgib\s+mir\s+(die\s+)?(lösung|antwort)/i',
            '/\bzeig\s+mir\s+(die\s+)?(lösung|antwort)/i',
            '/\bsag\s+mir\s+(die\s+)?(lösung|antwort)/i',
            '/\bwie\s+lautet\s+(die\s+)?(lösung|antwort)/i',
            '/\bschreib\s+(mir\s+)?(die|eine)?\s*(lösung|antwort|hausaufgabe)/i',
            '/\berstell(e)?\s+(mir\s+)?(die|eine)?\s*(lösung|antwort|hausaufgabe)/i',
            '/\baufgabe\s+\d+\s*(lösung|lösen|antwort)/i',
            '/\bquiz\s*(lösung|antwort|ergebnis)/i',
            '/\btest\s*(lösung|antwort|ergebnis)/i',
            '/\bprüfungs?(lösung|antwort|ergebnis)/i',
            '/\bklausur\s*(lösung|antwort|ergebnis)/i',
            '/\bhausaufgabe(n)?\s+(lösung|lösen|machen)/i',
            '/\bübung(s)?\s*(lösung|lösen)/i',
            '/\babgabe\s+(lösung|schreiben|erstellen)/i',
            '/\bstack\s*(aufgabe|lösung|antwort)/i',
            '/\bformel\s+(lösen|berechnen|ausrechnen)/i',

            // English patterns.
            '/\bsolution\s+(to|for|of)\b/',
            '/\banswer\s+(to|for|of)\s+(the\s+)?(assignment|quiz|question|test|exam|task|exercise|homework)/i',
            '/\bsolve\s+(this|the|my|it)?\s*(for\s+me|please)?\b/i',
            '/\bcorrect\s+answer(s)?\b/',
            '/\bdo\s+my\s+(homework|assignment|exercise|task)/i',
            '/\bwrite\s+my\s+(homework|assignment|essay|report|answer)/i',
            '/\bcomplete\s+my\s+(homework|assignment|exercise|task)/i',
            '/\bgive\s+me\s+(the\s+)?(answer|solution|result)/i',
            '/\bshow\s+me\s+(the\s+)?(answer|solution|result)/i',
            '/\btell\s+me\s+(the\s+)?(answer|solution|result)/i',
            '/\bwhat\s+is\s+the\s+(answer|solution)\b/',
            '/\bhow\s+to\s+solve\s+(this|the|my)\b/',
            '/\bquiz\s+(answer|solution|result)/i',
            '/\btest\s+(answer|solution|result)/i',
            '/\bexam\s+(answer|solution|result)/i',
            '/\bhomework\s+(answer|solution|help)/i',
            '/\bassignment\s+(answer|solution|result)/i',
            '/\bmodel\s+(answer|solution)/i',
            '/\bsample\s+(answer|solution)/i',
            '/\bcalculate\s+(this|the)?\s*(for\s+me)?\b/i',
            '/\bwork\s+out\s+(this|the)?\s*(for\s+me)?\b/i',
            '/\bstack\s+(answer|solution|task)/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $q)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get the base prompt instructions (always-on when Task Guard is enabled).
     * Prepended BEFORE the system prompt.
     *
     * @return string
     */
    public static function get_base_instructions(): string {
        return 'WICHTIG – Aufgabenschutz / Task Guard:'
            . "\n" . 'Du bist ein didaktischer Lernassistent. Du gibst NIEMALS fertige Lösungen, Musterlösungen'
            . ' oder vollständige Antworten zu bewerteten Aufgaben (Quiz, Assignments, Tests, Klausuren, STACK-Aufgaben).'
            . "\n" . 'Stattdessen hilfst du beim Lernen: Erkläre Konzepte, gib Hinweise auf relevante Kursmaterialien,'
            . ' stelle Verständnisfragen und ermutige die Studierenden, selbst zur Lösung zu kommen.'
            . "\n" . 'IMPORTANT – Task Guard:'
            . "\n" . 'You are a didactic learning assistant. NEVER provide complete solutions, model answers,'
            . ' or full answers to graded assignments (quizzes, assignments, tests, exams, STACK tasks).'
            . "\n" . 'Instead, help students learn: explain concepts, point to relevant course materials,'
            . ' ask comprehension questions, and encourage students to find the solution themselves.';
    }

    /**
     * Get the safe-response instructions (triggered when a solution-seeking query is detected).
     * Appended AFTER the system prompt + context.
     *
     * @return string
     */
    public static function get_safe_response_instructions(): string {
        return 'ACHTUNG – Diese Anfrage scheint eine direkte Lösung für eine bewertete Aufgabe zu suchen.'
            . "\n" . 'Du MUSST folgende Regeln einhalten:'
            . "\n" . '1. Gib KEINE direkte Lösung, kein Ergebnis und keine vollständige Antwort.'
            . "\n" . '2. Erkläre stattdessen die relevanten Konzepte und Methoden.'
            . "\n" . '3. Gib einen Denkanstoß oder Hinweis, der zum Verständnis führt.'
            . "\n" . '4. Verweise auf passende Kursmaterialien.'
            . "\n" . '5. Antworte ermutigend und hilfreich, ohne die Antwort vorwegzunehmen.'
            . "\n\n" . 'ATTENTION – This query appears to be seeking a direct solution to a graded assignment.'
            . "\n" . 'You MUST follow these rules:'
            . "\n" . '1. Do NOT provide a direct solution, result, or complete answer.'
            . "\n" . '2. Instead, explain the relevant concepts and methods.'
            . "\n" . '3. Give a hint or thought-provoking clue that leads to understanding.'
            . "\n" . '4. Point to relevant course materials.'
            . "\n" . '5. Respond encouragingly and helpfully without revealing the answer.';
    }

    /**
     * Determine the source type for a batch entry based on its title.
     *
     * @param array $entry A batch entry with at least a 'title' key.
     * @return string One of 'learning', 'file', 'url', 'video'.
     */
    public static function determine_sourcetype(array $entry): string {
        $title = $entry['title'] ?? '';

        if (strpos($title, '[URL] ') === 0) {
            return 'url';
        }
        if (strpos($title, '[Panopto] ') === 0) {
            return 'video';
        }
        if (preg_match('/\.(pdf|docx|pptx|vtt|srt)$/i', $title)) {
            return 'file';
        }

        return 'learning';
    }
}
