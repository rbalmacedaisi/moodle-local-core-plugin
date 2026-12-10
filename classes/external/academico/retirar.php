<?php
// H6 · WS local_grupomakro_academico_retirar: saca al alumno del grupo de Moodle de la clase sin borrar notas
// ni asistencia (no desmatricula del curso). La foto de sus notas queda en gmk_academico_grupo.retirados.
namespace local_grupomakro_core\external\academico;

use external_api;
use external_function_parameters;
use external_single_structure;
use external_value;
use context_system;

defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/externallib.php');
require_once($CFG->dirroot . '/group/lib.php');

class retirar extends external_api {
    public static function execute_parameters() {
        return new external_function_parameters([
            'classid' => new external_value(PARAM_INT, 'gmk_class.id'),
            'userid' => new external_value(PARAM_INT, 'Alumno'),
        ]);
    }
    public static function execute($classid, $userid) {
        global $DB;
        $p = self::validate_parameters(self::execute_parameters(), compact('classid', 'userid'));
        $ctx = context_system::instance();
        self::validate_context($ctx);
        require_capability('local/grupomakro_core:academico_api', $ctx);
        $class = $DB->get_record('gmk_class', ['id' => $p['classid']], '*', MUST_EXIST);
        $ok = $class->groupid ? groups_remove_member($class->groupid, $p['userid']) : false;
        $progre = $DB->get_record('gmk_course_progre', ['userid' => $p['userid'], 'classid' => $class->id]);
        if ($progre && (int)$progre->status === 2) { // Cursando → Disponible; la nota queda
            $progre->status = 1; $progre->timemodified = time();
            $DB->update_record('gmk_course_progre', $progre);
        }
        return ['ok' => (bool)$ok];
    }
    public static function execute_returns() {
        return new external_single_structure(['ok' => new external_value(PARAM_BOOL, 'retirado del grupo')]);
    }
}
