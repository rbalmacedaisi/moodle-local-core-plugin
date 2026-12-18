<?php
// This file is part of local_grupomakro_core. Mesa de ayuda en la v332 (hilo H14).

namespace local_grupomakro_core\external\mesa;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/externallib.php');

use external_api;
use external_function_parameters;
use external_single_structure;
use external_value;
use local_grupomakro_core\local\mesa\pasarela;

/**
 * local_grupomakro_mesa_paso: ejecuta un web service local_grupomakro_support_* como otro
 * usuario. Devuelve la respuesta de ese web service tal cual (JSON) o su excepción.
 */
class paso extends external_api {

    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'actorid' => new external_value(PARAM_INT, 'Usuario de Moodle que actúa'),
            // No se llama «wsfunction»: ese nombre lo usa el propio servidor REST de Moodle para elegir la función
            // y, si se repite, Moodle ejecuta la función de dentro sin pasar por aquí (error invalidparameter).
            'funcion' => new external_value(PARAM_ALPHANUMEXT, 'local_grupomakro_support_*'),
            'args' => new external_value(PARAM_RAW, 'Parámetros en JSON', VALUE_DEFAULT, '{}'),
            'personal' => new external_value(PARAM_BOOL, 'Personal de la v332 (pide ayuda como los docentes)', VALUE_DEFAULT, false),
        ]);
    }

    public static function execute(int $actorid, string $funcion, string $args = '{}', bool $personal = false): array {
        $p = self::validate_parameters(self::execute_parameters(), compact('actorid', 'funcion', 'args', 'personal'));
        self::validate_context(\context_system::instance());
        pasarela::exigir_servicio();
        if (!pasarela::funcion_permitida($p['funcion'])) {
            throw new \invalid_parameter_exception('funcion');
        }
        $a = $p['args'] === '' ? [] : json_decode($p['args'], true);
        if (!is_array($a)) {
            throw new \invalid_parameter_exception('args');
        }
        $r = pasarela::como((int)$p['actorid'], function() use ($p, $a) {
            return external_api::call_external_function($p['funcion'], $a);
        }, (bool)$p['personal']);
        if (!empty($r['error'])) {
            $e = $r['exception'] ?? new \stdClass();
            return ['ok' => false, 'datos' => '', 'errorcode' => (string)($e->errorcode ?? 'error'),
                'mensaje' => (string)($e->message ?? 'Error de la mesa de ayuda')];
        }
        return ['ok' => true, 'datos' => json_encode($r['data'], JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION),
            'errorcode' => '', 'mensaje' => ''];
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'ok' => new external_value(PARAM_BOOL, 'Sin excepción'),
            'datos' => new external_value(PARAM_RAW, 'Respuesta del web service en JSON'),
            'errorcode' => new external_value(PARAM_RAW, 'Código de la excepción'),
            'mensaje' => new external_value(PARAM_RAW, 'Mensaje de la excepción'),
        ]);
    }
}
