<?php
// Read-only: which typeface each active diploma template will print with today, next to the ones
// embedded in the last diploma issued from it. Prints ids and font names only, no personal data.
//   php local/grupomakro_core/cli/diploma_fonts.php

define('CLI_SCRIPT', true);
require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/tcpdf/tcpdf.php');

use local_grupomakro_core\local\diplomas\manager;
use local_grupomakro_core\local\diplomas\renderer;

$bad = 0;
foreach ($DB->get_records('gmk_diploma_template', ['active' => 1], 'id') as $t) {
    $now = [];
    foreach ($DB->get_records('gmk_diploma_tpl_field', ['templateid' => $t->id], 'id') as $f) {
        if ($f->field_type === manager::FIELD_QR) {
            continue;
        }
        try {
            $face = renderer::resolve_tcpdf_font((string)$f->font_family);
        } catch (\Throwable $e) {
            $face = 'FALTA';
            $bad++;
        }
        $key = strtolower(preg_replace('/[^a-z0-9]/i', '', (string)$f->font_family));
        $own = strpos($face, $key . '__') === 0 || $face === $key;
        $now[$f->font_family . ' -> ' . $face . ($own || $face === 'FALTA' ? '' : ' (sustituta)')] = true;
    }
    $before = [];
    $last = $DB->get_records('gmk_diploma_generation', ['templateid' => $t->id], 'id DESC', 'id', 0, 1);
    if ($last && ($pdf = manager::get_generation_pdf((int)reset($last)->id))) {
        preg_match_all('~/BaseFont\s*/([A-Za-z0-9+_,-]+)~', base64_decode($pdf['contentbase64']), $m);
        $before = array_unique(array_map(function ($n) {
            return preg_replace('/^[A-Z]{6}\+/', '', $n);
        }, $m[1]));
    }
    echo "plantilla {$t->id} | hoy: " . implode(', ', array_keys($now)) . ' | ultimo emitido: ' . (implode(', ', $before) ?: '-') . "\n";
}
echo $bad ? "FALTAN {$bad} letras\n" : "todas las letras se encuentran\n";
