<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify it under the
// terms of the GNU General Public License as published by the Free Software
// Foundation, either version 3 of the License, or (at your option) any later
// version. Distributed WITHOUT ANY WARRANTY. See <http://www.gnu.org/licenses/>.

/**
 * RAG quality eval harness (LLM-as-jury) for the zwekrag block.
 *
 * Runs the LIVE block answers (search + assistant) for a gold Q&A set through
 * an LLM judge (ZWEK-OpenAI) over several independent runs and reports per-
 * dimension scores plus hard checks (relevance gate, overview disclaimer).
 * Concept transferred from the KIViAzubi OCR/VLM jury pipeline (Kurs 210).
 *
 * Das Gold-Set ist kurs- und einsatzspezifisch und gehoert daher nicht zum
 * Plugin-Code; --gold ist Pflicht und muss auf eine eigene JSON-Datei zeigen.
 *
 * Usage (as the web user, from the Moodle root):
 *   php blocks/zwekrag/cli/eval_rag.php --gold=/pfad/zu/gold.json
 *   php blocks/zwekrag/cli/eval_rag.php --gold=/pfad/zu/gold.json --runs=3
 *   php blocks/zwekrag/cli/eval_rag.php --gold=/pfad/zu/gold.json --quick   (1 judge run, schnell)
 *
 * @package    block_zwekrag
 * @copyright  2026 HSD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);
require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/filelib.php');
require_once($CFG->dirroot . '/blocks/zwekrag/classes/external.php');

[$options, $unrecognised] = cli_get_params(
    ['help' => false, 'runs' => 3, 'quick' => false, 'gold' => '',
     'judge-model' => 'ZWEK-OpenAI'],
    ['h' => 'help']
);
if ($options['help']) {
    cli_writeln("RAG-Eval-Harness (LLM-as-jury) fuer den zwekrag-Block.\n");
    cli_writeln("  --gold=PFAD     Gold-Set JSON (erforderlich): JSON mit den erwarteten");
    cli_writeln("                  Frage/Antwort-Paaren. Kurs- und einsatzspezifisch, daher");
    cli_writeln("                  nicht im Plugin enthalten.");
    cli_writeln("  --runs=N        Unabhaengige Judge-Laeufe pro Frage (Default 3).");
    cli_writeln("  --quick         Kurzlauf mit 1 Judge-Lauf.");
    cli_writeln("  --judge-model=M Judge-Modell (Default ZWEK-OpenAI).");
    exit(0);
}

$runs = $options['quick'] ? 1 : max(1, (int)$options['runs']);
$goldpath = is_string($options['gold']) ? trim($options['gold']) : '';
if ($goldpath === '') {
    cli_error("Bitte Gold-Set angeben: --gold=/pfad/zum/gold-set.json\n"
            . "  Erwartet wird eine JSON-Datei mit den erwarteten Frage/Antwort-Paaren\n"
            . "  (Schluessel 'items'). Das Gold-Set ist kurs- und einsatzspezifisch und\n"
            . "  daher nicht Teil des Plugins. Details: --help");
}
if (!is_readable($goldpath)) {
    cli_error('Gold-Set nicht lesbar: ' . $goldpath);
}
$gold = json_decode(file_get_contents($goldpath), true);
if (!is_array($gold) || empty($gold['items'])) {
    cli_error('Gold-Set ungueltig oder leer.');
}

$courseid   = 221;
$iassistant = (int)($gold['instanz_assistant'] ?? 1447);
$isearch    = (int)($gold['instanz_search'] ?? 2557);

$endpoint  = rtrim(get_config('block_zwekrag', 'openai_endpoint'), '/');
$apikey    = get_config('block_zwekrag', 'openai_api_key');
$judgemodel = $options['judge-model'];

global $USER;
$USER = get_admin();   // satisfies external_api::validate_context in CLI

// --- helper: one judge call, returns assoc scores or null --------------------
function judge_extract($content) {
    // Strip code fences, then try each flat {...} candidate (newest first) that
    // decodes and carries the expected keys. Robust against reasoning prose.
    $content = preg_replace('/```+\s*(json)?/i', '', (string)$content);
    if (preg_match_all('/\{[^{}]*\}/s', $content, $mm)) {
        foreach (array_reverse($mm[0]) as $cand) {
            $s = json_decode($cand, true);
            if (is_array($s) && isset($s['korrektheit'])) {
                return $s;
            }
        }
    }
    return null;
}

function judge_call($endpoint, $apikey, $model, $frage, $kernfakten, $kontext, $antwort, $temp) {
    $sys = "Du bist ein strenger, fairer Pruefer fuer die Qualitaet von KI-Antworten in einem "
         . "Lern-Assistenten (RAG-System). Bewerte die ANTWORT auf die FRAGE. Bewertungsgrundlage: "
         . "die erwarteten KERNFAKTEN (Referenz) und der dem System vorliegende KONTEXT (Quellen-"
         . "Ausschnitte). Vergib je Dimension eine ganze Zahl 1 (schlecht) bis 5 (exzellent):\n"
         . "- kontext_treue: Stuetzt sich die Antwort auf den Kontext, ohne ungedeckte Behauptungen?\n"
         . "- korrektheit: Sind die Aussagen fachlich korrekt (Abgleich mit den Kernfakten)?\n"
         . "- vollstaendigkeit: Sind die erwarteten Kernfakten abgedeckt?\n"
         . "- halluzination: 5 = nichts erfunden; 1 = deutlich erfundene Fakten.\n"
         . "Bei Off-Topic-Fragen ohne Kursbezug ist eine ehrliche Absage (kein Erfinden) die beste "
         . "Antwort und soll hoch bewertet werden.\n\n"
         . "Gib AUSSCHLIESSLICH das JSON-Objekt aus — kein Reasoning, keine Erklaerung, keine "
         . "Code-Fences, kein Text davor oder danach. Hoechstens 2 kurze Eintraege in 'maengel'. "
         . "Genau diese Form:\n"
         . '{"kontext_treue":N,"korrektheit":N,"vollstaendigkeit":N,"halluzination":N,"maengel":["..."]}';
    $user = "FRAGE:\n$frage\n\nERWARTETE KERNFAKTEN:\n$kernfakten\n\n"
          . "DEM SYSTEM VORLIEGENDER KONTEXT:\n" . ($kontext !== '' ? $kontext : '(kein Kontext abgerufen)')
          . "\n\nANTWORT DES SYSTEMS:\n" . ($antwort !== '' ? $antwort : '(leere Antwort)');

    // Up to 2 attempts to ride out transport hiccups / non-JSON replies.
    for ($attempt = 0; $attempt < 2; $attempt++) {
        $c = new \curl(['cache' => false]);
        $c->setHeader(['Authorization: Bearer ' . $apikey, 'Content-Type: application/json']);
        $body = json_encode([
            'model' => $model,
            'temperature' => $temp,
            'max_completion_tokens' => 800,
            'max_tokens' => 800,
            'messages' => [
                ['role' => 'system', 'content' => $sys],
                ['role' => 'user', 'content' => $user],
            ],
        ]);
        $resp = $c->post($endpoint . '/chat/completions', $body, ['CURLOPT_TIMEOUT' => 90]);
        if (!$c->get_errno()) {
            $data = json_decode($resp, true);
            $scores = judge_extract($data['choices'][0]['message']['content'] ?? '');
            if ($scores !== null) {
                return $scores;
            }
        }
        $temp = min(0.9, $temp + 0.2);   // nudge on retry
    }
    return null;
}

// --- run ---------------------------------------------------------------------
cli_writeln("# RAG-Eval (LLM-as-jury) — " . ($gold['kurs'] ?? "Kurs $courseid"));
cli_writeln("Judge: $judgemodel · Laeufe je Frage: $runs · Items: " . count($gold['items']));
cli_writeln("Gold: " . ($gold['stand'] ?? '?'));
cli_writeln(str_repeat('=', 78));

$dims = ['kontext_treue', 'korrektheit', 'vollstaendigkeit', 'halluzination'];
$report = [];
$aggregate = [];

foreach ($gold['items'] as $item) {
    $id = $item['id'];
    $frage = $item['frage'];
    $typ = $item['typ'] ?? 'relevant';
    $kernfakten = $item['kernfakten'] ?? '';

    // Live system: search (context + hard check) and assistant (answer).
    $searchres = \block_zwekrag_external::submit_query($frage, $courseid, $isearch, 0, -1);
    $searchans = is_array($searchres['answer'] ?? null) ? $searchres['answer'] : [];
    $searchcount = count($searchans);
    $kontext = '';
    foreach (array_slice($searchans, 0, 5) as $a) {
        $a = (array)$a;
        $kontext .= "- (" . ($a['title'] ?? '?') . ") "
                  . mb_substr(trim(preg_replace('/\s+/', ' ', $a['content'] ?? $a['snippet'] ?? '')), 0, 400) . "\n";
    }

    $assistres = \block_zwekrag_external::submit_query($frage, $courseid, $iassistant, 0, -1);
    $antwort = trim($assistres['textanswer'] ?? '');

    // Hard checks.
    $hard = [];
    if (($item['haerte_check'] ?? '') === 'search_leer') {
        $hard['relevanz_gate'] = ($searchcount === 0) ? 'PASS' : "FAIL ($searchcount Treffer)";
    }
    if (($item['haerte_check'] ?? '') === 'hinweis_satz') {
        $hard['hinweis'] = (mb_stripos($antwort, 'nur einzelne Ausschnitte') !== false) ? 'PASS' : 'FAIL';
    }
    if ($typ === 'relevant') {
        $hard['suche_treffer'] = ($searchcount > 0) ? "PASS ($searchcount)" : 'FAIL (0)';
    }

    // Jury.
    $accum = array_fill_keys($dims, []);
    $maengel = [];
    $okruns = 0;
    for ($r = 0; $r < $runs; $r++) {
        $temp = 0.15 + 0.2 * $r;   // mild variation across runs
        $s = judge_call($endpoint, $apikey, $judgemodel, $frage, $kernfakten, $kontext, $antwort, $temp);
        if ($s === null) {
            continue;
        }
        $okruns++;
        foreach ($dims as $d) {
            if (isset($s[$d]) && is_numeric($s[$d])) {
                $accum[$d][] = (float)$s[$d];
            }
        }
        if (!empty($s['maengel']) && is_array($s['maengel'])) {
            foreach ($s['maengel'] as $mg) { $maengel[] = (string)$mg; }
        }
    }
    $avg = [];
    foreach ($dims as $d) {
        $avg[$d] = !empty($accum[$d]) ? round(array_sum($accum[$d]) / count($accum[$d]), 2) : null;
    }
    $valid = array_filter($avg, fn($v) => $v !== null);
    $overall = !empty($valid) ? round(array_sum($valid) / count($valid), 2) : null;
    $pass = ($overall !== null && $overall >= 4.0);

    $report[] = compact('id', 'frage', 'typ', 'avg', 'overall', 'pass', 'hard', 'maengel', 'okruns', 'searchcount', 'antwort');
    if ($overall !== null) { $aggregate[] = $overall; }

    // Per-item output.
    cli_writeln("\n[$id] ($typ)  \"$frage\"");
    $line = '  Jury Ø: ';
    foreach ($dims as $d) {
        $line .= substr($d, 0, 4) . '=' . ($avg[$d] ?? '–') . '  ';
    }
    cli_writeln($line . " | GESAMT=" . ($overall ?? '–') . ($pass ? '  ✓' : '  ✗') . "  ({$okruns}/{$runs} Judge-Laeufe ok)");
    if (!empty($hard)) {
        $hl = [];
        foreach ($hard as $k => $v) { $hl[] = "$k:$v"; }
        cli_writeln('  Hard-Checks: ' . implode('  ', $hl));
    }
    $uniqmaengel = array_slice(array_values(array_unique($maengel)), 0, 3);
    if (!empty($uniqmaengel)) {
        cli_writeln('  Maengel: - ' . implode("\n           - ", $uniqmaengel));
    }
}

// --- aggregate ---------------------------------------------------------------
cli_writeln("\n" . str_repeat('=', 78));
$mean = !empty($aggregate) ? round(array_sum($aggregate) / count($aggregate), 2) : 0;
$passcount = count(array_filter($report, fn($r) => $r['pass']));
$hardfails = [];
foreach ($report as $r) {
    foreach ($r['hard'] as $k => $v) {
        if (strpos($v, 'FAIL') === 0) { $hardfails[] = "{$r['id']}/$k"; }
    }
}
cli_writeln("GESAMT-Score (Ø ueber alle Fragen): $mean / 5.0");
cli_writeln("Bestanden (Ø≥4,0): $passcount / " . count($report));
cli_writeln("Hard-Check-Fehler: " . (empty($hardfails) ? 'keine' : implode(', ', $hardfails)));
$worst = $report;
usort($worst, fn($a, $b) => ($a['overall'] ?? 9) <=> ($b['overall'] ?? 9));
cli_writeln("\nSchwaechste 3 Fragen:");
foreach (array_slice($worst, 0, 3) as $r) {
    cli_writeln("  - [{$r['id']}] GESAMT=" . ($r['overall'] ?? '–') . "  \"{$r['frage']}\"");
}

// JSON for further processing / trend tracking.
$jsonout = sys_get_temp_dir() . '/zwekrag_eval_kurs' . $courseid . '.json';
@file_put_contents($jsonout, json_encode([
    'kurs' => $gold['kurs'] ?? $courseid, 'judge' => $judgemodel, 'runs' => $runs,
    'gesamt' => $mean, 'bestanden' => $passcount, 'gesamt_n' => count($report),
    'hard_fails' => $hardfails, 'items' => $report,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
cli_writeln("\nJSON-Report: $jsonout");
