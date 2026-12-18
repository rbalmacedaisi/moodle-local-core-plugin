<?php
// Inscripción anticipada (Ramiro, 17-dic-2026) · WS local_grupomakro_academico_quitar_preinscripcion.
// Quita la preinscripción del alumno en una clase sin aprobar; con todo=1 (Académico) también su asignación automática.
namespace local_grupomakro_core\external\academico;

use external_api;
use external_function_parameters;
use external_single_structure;
use external_value;
use context_system;

defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/externallib.php');

class quitar_preinscripcion extends external_api {
    public static function execute_parameters() {
        return new external_function_parameters([
            'classid' => new external_value(PARAM_INT, 'gmk_class.id'),
            'userid' => new external_value(PARAM_INT, 'Alumno'),
            'todo' => new external_value(PARAM_BOOL, 'también la asignación automática (cola)', VALUE_DEFAULT, false),
        ]);
    }
    public static function execute($classid, $userid, $todo = false) {
        global $DB;
        $p = self::validate_parameters(self::execute_parameters(), compact('classid', 'userid', 'todo'));
        $ctx = context_system::instance();
        self::validate_context($ctx);
        require_capability('local/grupomakro_core:academico_api', $ctx);
        $class = $DB->get_record('gmk_class', ['id' => $p['classid']], '*', MUST_EXIST);
        if ((int)$class->approved) {
            return ['ok' => false, 'motivo' => 'El grupo ya está aprobado: se retira por el acta'];
        }
        $DB->delete_records('gmk_class_pre_registration', ['classid' => $class->id, 'userid' => $p['userid']]);
        if ($p['todo']) {
            $DB->delete_records('gmk_class_queue', ['classid' => $class->id, 'userid' => $p['userid']]);
        }
        return ['ok' => true, 'motivo' => ''];
    }
    public static function execute_returns() {
        return new external_single_structure([
            'ok' => new external_value(PARAM_BOOL, 'quitada'),
            'motivo' => new external_value(PARAM_TEXT, 'por qué no'),
        ]);
    }
}
