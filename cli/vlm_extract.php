<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify it under the
// terms of the GNU General Public License as published by the Free Software
// Foundation, either version 3 of the License, or (at your option) any later
// version. Distributed WITHOUT ANY WARRANTY. See <http://www.gnu.org/licenses/>.

/**
 * VLM image-text extraction for the zwekrag index (selective + de-duplicated).
 *
 * Renders only TEXT-SPARSE pages (genuine figure/sketch/scan pages whose text the
 * PDF text layer does not expose — incl. vector graphics), reads the visible text
 * via a vision model on KI Connect, strips repeated boilerplate (headers/footers)
 * and any text already present in the PDF text layer, then chunks + embeds + stores
 * the residual NEW text in block_zwekrag (sourcetype='vlm') and mirrors it to
 * Qdrant. Transfers the KIViAzubi Kurs-210 VLM pipeline to the index, selectively.
 *
 * Usage (as the web user, from the Moodle root):
 *   php blocks/zwekrag/cli/vlm_extract.php --course=221 --dry-run
 *   php blocks/zwekrag/cli/vlm_extract.php --course=221
 *   php blocks/zwekrag/cli/vlm_extract.php --cmids=2555 --min-text=250
 *
 * @package    block_zwekrag
 * @copyright  2026 HSD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);
require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/filelib.php');
require_once($CFG->dirroot . '/blocks/zwekrag/lib.php');

[$options, $unrecognised] = cli_get_params(
    ['help' => false, 'course' => 0, 'cmids' => '', 'dry-run' => false,
     'max-pages' => 0, 'dpi' => 150, 'min-text' => 250,
     'model' => 'Mistral Small 3.2 24B Instruct 2506'],
    ['h' => 'help']
);
if ($options['help']) {
    cli_writeln("Selektive VLM-Bild-Text-Extraktion fuer den zwekrag-Index.\n");
    cli_writeln("  --course=ID    Alle PDF-Ressourcen eines Kurses.");
    cli_writeln("  --cmids=a,b    Nur diese Modul-cmids.");
    cli_writeln("  --min-text=N   Seiten mit >= N Zeichen Textlayer werden uebersprungen (Default 250).");
    cli_writeln("  --max-pages=N  Obergrenze verarbeiteter Seiten.");
    cli_writeln("  --dpi=N        Render-Aufloesung (Default 150).");
    cli_writeln("  --dry-run      Nur zaehlen, welche Seiten VLM bekaemen; kein VLM, keine Speicherung.");
    exit(0);
}

$courseid = (int) $options['course'];
$cmidfilter = array_filter(array_map('intval', explode(',', $options['cmids'])));
if (!$courseid && empty($cmidfilter)) {
    cli_error('Bitte --course=ID oder --cmids=... angeben.');
}
$endpoint = rtrim(get_config('block_zwekrag', 'openai_endpoint'), '/');
$apikey   = get_config('block_zwekrag', 'openai_api_key');
$model    = $options['model'];
$dpi      = max(72, (int) $options['dpi']);
$maxpages = (int) $options['max-pages'];
$mintext  = (int) $options['min-text'];

$provider = new \block_zwekrag\openai();
$vs = block_zwekrag_get_vectordb_type() === 'qdrant' ? new \block_zwekrag\vectorstore() : null;
$fs = get_file_storage();

$params = [];
$where = "f.mimetype = 'application/pdf' AND f.filesize > 0 AND f.filename <> '.'";
if (!empty($cmidfilter)) {
    [$in, $ip] = $DB->get_in_or_equal($cmidfilter, SQL_PARAMS_NAMED, 'cm');
    $where .= " AND cm.id $in";
    $params += $ip;
} else {
    $where .= " AND cm.course = :c";
    $params['c'] = $courseid;
}
$files = $DB->get_records_sql(
    "SELECT f.id, f.filename, cm.id AS cmid, cm.course AS courseid
       FROM {files} f
       JOIN {context} ctx ON ctx.id = f.contextid AND ctx.contextlevel = 70
       JOIN {course_modules} cm ON cm.id = ctx.instanceid
      WHERE $where ORDER BY f.filename", $params);
cli_writeln("# VLM-Extraktion (selektiv) · Modell: $model · min-text: $mintext · Dateien: " . count($files)
    . ($options['dry-run'] ? '  [DRY-RUN]' : ''));

function pdftext($pdf, $from = 0, $to = 0) {
    $range = $from ? "-f $from -l $to " : '';
    return (string) shell_exec('pdftotext ' . $range . escapeshellarg($pdf) . ' - 2>/dev/null');
}
function norm($s) { return trim(mb_strtolower(preg_replace('/\s+/', ' ', (string)$s))); }
function render_page($pdf, $page, $dpi) {
    $prefix = tempnam(sys_get_temp_dir(), 'vlmp');
    shell_exec('pdftoppm -png -r ' . (int)$dpi . ' -f ' . (int)$page . ' -l ' . (int)$page . ' '
        . escapeshellarg($pdf) . ' ' . escapeshellarg($prefix) . ' 2>/dev/null');
    foreach ([$prefix . '-' . $page . '.png', $prefix . '-0' . $page . '.png', $prefix . '-00' . $page . '.png',
              $prefix . '-' . str_pad($page, 3, '0', STR_PAD_LEFT) . '.png'] as $cand) {
        if (file_exists($cand)) { @unlink($prefix); return $cand; }
    }
    @unlink($prefix);
    return null;
}
function vlm_text($endpoint, $apikey, $model, $pngpath) {
    $b64 = base64_encode(file_get_contents($pngpath));
    $c = new \curl(['cache' => false]);
    $c->setHeader(['Authorization: Bearer ' . $apikey, 'Content-Type: application/json']);
    $body = json_encode(['model' => $model, 'temperature' => 0.1, 'max_tokens' => 1200,
        'messages' => [['role' => 'user', 'content' => [
            ['type' => 'text', 'text' => 'Extrahiere allen sichtbaren Text aus diesem Bild wortgetreu, '
                . 'einschliesslich Text in Abbildungen, Skizzen, Diagrammen und Grafiken. Gib NUR den Text aus '
                . '(keine Beschreibung). Lass Kopf-/Fusszeilen weg. Wenn kein Text vorhanden ist, antworte mit "-".'],
            ['type' => 'image_url', 'image_url' => ['url' => 'data:image/png;base64,' . $b64]]]]]]);
    $resp = $c->post($endpoint . '/chat/completions', $body, ['CURLOPT_TIMEOUT' => 120]);
    if ($c->get_errno()) { return null; }
    $d = json_decode($resp, true);
    return $d['choices'][0]['message']['content'] ?? null;
}

$pagesdone = 0; $sparsetotal = 0; $froschhit = false; $chunksadded = 0; $filesdone = 0; $vlmfail = 0;

foreach ($files as $f) {
    if ($maxpages && $pagesdone >= $maxpages) { break; }
    $stored = $fs->get_file_by_id($f->id);
    if (!$stored) { continue; }
    $pdf = tempnam(sys_get_temp_dir(), 'vlm') . '.pdf';
    $stored->copy_content_to($pdf);
    $npages = (int) shell_exec('pdfinfo ' . escapeshellarg($pdf) . ' 2>/dev/null | awk \'/^Pages:/{print $2}\'');
    $popplernorm = norm(pdftext($pdf));

    // Select TEXT-SPARSE pages (text layer below threshold).
    $sparse = [];
    for ($pg = 1; $pg <= $npages; $pg++) {
        if (mb_strlen(trim(pdftext($pdf, $pg, $pg))) < $mintext) { $sparse[] = $pg; }
    }
    $sparsetotal += count($sparse);
    if (empty($sparse)) { @unlink($pdf); continue; }
    if ($options['dry-run']) {
        cli_writeln("  {$f->filename}: {$npages} S., " . count($sparse) . " text-arm -> VLM");
        $pagesdone += count($sparse); @unlink($pdf); continue;
    }

    // VLM each sparse page.
    $pagetexts = [];
    foreach ($sparse as $pg) {
        if ($maxpages && $pagesdone >= $maxpages) { break; }
        $pagesdone++;
        $png = render_page($pdf, $pg, $dpi);
        if (!$png) { $vlmfail++; continue; }
        $txt = vlm_text($endpoint, $apikey, $model, $png);
        @unlink($png);
        if ($txt === null) { $vlmfail++; continue; }
        $txt = trim($txt);
        if ($txt === '' || $txt === '-' || mb_strlen($txt) < 10) { continue; }
        $pagetexts[$pg] = $txt;
        if (mb_stripos($txt, 'frösch') !== false || mb_stripos($txt, 'frosch') !== false) {
            $froschhit = true; cli_writeln("  *** 'Frösche' GEFUNDEN in {$f->filename} S.$pg ***");
        }
    }
    @unlink($pdf);
    if (empty($pagetexts)) { $filesdone++; continue; }

    // Boilerplate = lines repeating across many pages.
    $linefreq = [];
    foreach ($pagetexts as $txt) {
        foreach (array_unique(array_map('norm', preg_split('/\R/', $txt))) as $nl) {
            if ($nl !== '') { $linefreq[$nl] = ($linefreq[$nl] ?? 0) + 1; }
        }
    }
    $boilerthresh = max(3, (int) ceil(0.3 * count($pagetexts)));

    // Keep only NEW lines: not boilerplate, not already in the PDF text layer.
    $kept = [];
    foreach ($pagetexts as $txt) {
        foreach (preg_split('/\R/', $txt) as $line) {
            $nl = norm($line);
            if (mb_strlen($nl) < 8) { continue; }
            if (($linefreq[$nl] ?? 0) >= $boilerthresh) { continue; }
            if ($popplernorm !== '' && mb_strpos($popplernorm, $nl) !== false) { continue; }
            $kept[] = trim($line);
        }
    }
    $cleaned = trim(implode("\n", $kept));
    if (mb_strlen($cleaned) < 20) { $filesdone++; continue; }

    // Chunk + embed + store (idempotent) + mirror to Qdrant.
    $chunks = [];
    for ($i = 0; $i < mb_strlen($cleaned); $i += 1024) { $chunks[] = mb_substr($cleaned, $i, 1024); }
    $embeddings = $provider->get_embedding($chunks);
    $qpoints = [];
    foreach ($chunks as $idx => $ctext) {
        if (!isset($embeddings[$idx]) || !is_array($embeddings[$idx])) { continue; }
        $rec = (object) ['title' => $f->filename, 'moduleid' => (int)$f->courseid, 'cmid' => (int)$f->cmid,
            'content' => $ctext, 'contenthash' => sha1($ctext), 'sourcetype' => 'vlm', 'moduletype' => 'course',
            'embedding' => serialize($embeddings[$idx]), 'timecreated' => time(), 'timemodified' => time()];
        $ex = $DB->get_record('block_zwekrag', ['contenthash' => $rec->contenthash, 'moduleid' => $rec->moduleid]);
        if ($ex) { $rec->id = $ex->id; $DB->update_record('block_zwekrag', $rec); $rowid = (int)$ex->id; }
        else { $rowid = (int)$DB->insert_record('block_zwekrag', $rec); }
        $chunksadded++;
        if ($vs !== null) {
            $qpoints[] = ['id' => $rowid, 'vector' => array_values($embeddings[$idx]),
                'payload' => ['moduleid' => (int)$f->courseid, 'sourcetype' => 'vlm']];
        }
    }
    if ($vs !== null && !empty($qpoints)) { $vs->upsert($qpoints); }
    $filesdone++;
    cli_writeln("  [{$filesdone}/" . count($files) . "] {$f->filename}: " . count($pagetexts)
        . " VLM-Seiten -> " . count($chunks) . " neue Chunks (" . mb_strlen($cleaned) . " Z. nach Dedup)  [Seiten: $pagesdone]");
}

if ($options['dry-run']) {
    cli_writeln("\nDRY-RUN: $sparsetotal text-arme Seiten wuerden VLM bekommen (statt aller Bild-Seiten).");
} else {
    cli_writeln("\nFertig. Dateien: $filesdone · VLM-Seiten: $pagesdone · neue Chunks: $chunksadded · Fehler: $vlmfail");
    cli_writeln("'Frösche' gefunden: " . ($froschhit ? 'JA' : 'nein'));
}
