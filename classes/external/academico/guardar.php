<?php
// H6 · WS local_grupomakro_academico_guardar: alta o cambio de una fila gmk_academico_* (lo usa la API ISI).
namespace local_grupomakro_core\external\academico;

use external_api;
use external_function_parameters;
use external_single_structure;
use external_value;
use context_system;
use local_grupomakro_core\local\academico_store;

defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/externallib.php');

class guardar extends external_api {
    public static function execute_parameters() {
        return new external_function_parameters([
            'tabla' => new external_value(PARAM_ALPHANUMEXT, 'Tabla gmk_academico_*'),
            'registro' => new external_value(PARAM_RAW, 'Fila en JSON; con id = cambio, sin id = alta'),
        ]);
    }
    public static function execute($tabla, $registro) {
        global $USER;
        $p = self::validate_parameters(self::execute_parameters(), ['tabla' => $tabla, 'registro' => $registro]);
        $ctx = context_system::instance();
        self::validate_context($ctx);
        require_capability('local/grupomakro_core:academico_api', $ctx);
        $reg = json_decode($p['registro'], true);
        if (!is_array($reg)) {
            throw new \invalid_parameter_exception('registro no es JSON');
        }
        $id = academico_store::guardar($p['tabla'], $reg, (int)$USER->id);
        return ['id' => $id];
    }
    public static function execute_returns() {
        return new external_single_structure(['id' => new external_value(PARAM_INT, 'id de la fila')]);
    }
}
