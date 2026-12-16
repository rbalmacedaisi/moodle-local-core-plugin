<?php
// A295 · WS local_grupomakro_academico_plan_agregar y local_grupomakro_academico_plan_quitar: TI agrega o quita una
// materia del plan de estudios desde la v332 (catálogo + plan de aprendizaje + avance de los alumnos, juntos).
// La lógica y las reglas están en classes/local/academico_plan.php.
namespace local_grupomakro_core\external\academico;

use external_api;
use external_function_parameters;
use external_single_structure;
use external_value;
use context_system;
use local_grupomakro_core\local\academico_plan;

defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/externallib.php');

class plan_materia extends external_api {
    private static function contexto() {
        $ctx = context_system::instance();
        self::validate_context($ctx);
        require_capability('local/grupomakro_core:academico_api', $ctx);
    }

    public static function agregar_parameters() {
        return new external_function_parameters([
            'materia' => new external_value(PARAM_RAW, 'JSON: prog, code, nombre, k, tipo, origen, learningplanid, datos'),
        ]);
    }
    public static function agregar($materia) {
        global $USER;
        $p = self::validate_parameters(self::agregar_parameters(), ['materia' => $materia]);
        self::contexto();
        $d = json_decode($p['materia'], true);
        if (!is_array($d)) {
            throw new \invalid_parameter_exception('materia no es JSON');
        }
        return academico_plan::agregar($d, (int)$USER->id);
    }
    public static function agregar_returns() {
        return new external_single_structure([
            'id' => new external_value(PARAM_INT, 'gmk_academico_materia.id'),
            'courseid' => new external_value(PARAM_INT, 'curso de Moodle'),
            'cursocreado' => new external_value(PARAM_BOOL, 'se creó el curso'),
            'learningcourseid' => new external_value(PARAM_INT, 'local_learning_courses.id'),
            'alumnos' => new external_value(PARAM_INT, 'avances del plan para esta materia'),
            'reactivada' => new external_value(PARAM_BOOL, 'la materia existía inactiva'),
            'pendiente' => new external_value(PARAM_BOOL, 'curso, plan y avance los completa una tarea ad hoc de Moodle', VALUE_DEFAULT, false),
        ]);
    }

    public static function quitar_parameters() {
        return new external_function_parameters([
            'id' => new external_value(PARAM_INT, 'gmk_academico_materia.id'),
            'quien' => new external_value(PARAM_TEXT, 'Nombre de quien la quita (bitácora)', VALUE_DEFAULT, ''),
        ]);
    }
    public static function quitar($id, $quien = '') {
        global $USER;
        $p = self::validate_parameters(self::quitar_parameters(), ['id' => $id, 'quien' => $quien]);
        self::contexto();
        return academico_plan::quitar((int)$p['id'], (int)$USER->id, (string)$p['quien']);
    }
    public static function quitar_returns() {
        return new external_single_structure([
            'ok' => new external_value(PARAM_BOOL, 'quitada'),
            'borrados' => new external_value(PARAM_INT, 'avances sin uso borrados'),
            'conservados' => new external_value(PARAM_INT, 'avances con historial que se conservan'),
        ]);
    }
}
