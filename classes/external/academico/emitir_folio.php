<?php
// H6 · WS local_grupomakro_academico_emitir_folio: asigna el siguiente folio PREF-AAAA-NNNN y guarda el documento
// en gmk_academico_doc en la misma operación (bloqueo por prefijo y año). Lo usa la API ISI para las constancias.
namespace local_grupomakro_core\external\academico;

use external_api;
use external_function_parameters;
use external_single_structure;
use external_value;
use context_system;
use local_grupomakro_core\local\academico_store;

defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/externallib.php');

class emitir_folio extends external_api {
    public static function execute_parameters() {
        return new external_function_parameters([
            'tipo' => new external_value(PARAM_ALPHANUMEXT, 'Colección (constancias)'),
            'prefijo' => new external_value(PARAM_ALPHA, 'Prefijo del folio (ACA)'),
            'anio' => new external_value(PARAM_INT, 'Año del folio'),
            'datos' => new external_value(PARAM_RAW, 'Documento en JSON'),
        ]);
    }
    public static function execute($tipo, $prefijo, $anio, $datos) {
        global $USER;
        $p = self::validate_parameters(self::execute_parameters(), compact('tipo', 'prefijo', 'anio', 'datos'));
        $ctx = context_system::instance();
        self::validate_context($ctx);
        require_capability('local/grupomakro_core:academico_api', $ctx);
        $d = json_decode($p['datos'], true);
        if (!is_array($d)) {
            throw new \invalid_parameter_exception('datos no es JSON');
        }
        return academico_store::emitir_folio($p['tipo'], $p['prefijo'], (int)$p['anio'], $d, (int)$USER->id);
    }
    public static function execute_returns() {
        return new external_single_structure([
            'folio' => new external_value(PARAM_TEXT, 'Folio asignado'),
            'id' => new external_value(PARAM_INT, 'gmk_academico_doc.id'),
        ]);
    }
}
