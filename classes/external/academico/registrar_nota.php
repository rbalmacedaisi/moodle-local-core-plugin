<?php
// H6 · WS local_grupomakro_academico_registrar_nota: al cerrar un acta (o reemitirla por reválida o ajuste)
// la nota pasa al récord de Moodle: gmk_course_progre (nota y estado 4 Aprobada / 5 Reprobada) y un movimiento
// append-only en gmk_academic_movements con source 'acta_isi' (el resolver existente lo toma como cualquier otro).
namespace local_grupomakro_core\external\academico;

use external_api;
use external_function_parameters;
use external_single_structure;
use external_value;
use context_system;

defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/externallib.php');

class registrar_nota extends external_api {
    public static function execute_parameters() {
        return new external_function_parameters([
            'userid' => new external_value(PARAM_INT, 'Alumno'),
            'classid' => new external_value(PARAM_INT, 'gmk_class.id'),
            'grade' => new external_value(PARAM_FLOAT, 'Nota final 0-100'),
            'aprobada' => new external_value(PARAM_BOOL, 'true si >= nota mínima'),
            'actaid' => new external_value(PARAM_INT, 'gmk_academico_acta.id vigente'),
        ]);
    }
    public static function execute($userid, $classid, $grade, $aprobada, $actaid) {
        global $DB, $USER;
        $p = self::validate_parameters(self::execute_parameters(), compact('userid', 'classid', 'grade', 'aprobada', 'actaid'));
        $ctx = context_system::instance();
        self::validate_context($ctx);
        require_capability('local/grupomakro_core:academico_api', $ctx);
        $acta = $DB->get_record('gmk_academico_acta', ['id' => $p['actaid'], 'classid' => $p['classid'], 'vigente' => 1], '*', MUST_EXIST);
        $fila = null;
        foreach (json_decode($acta->filas, true) as $f) {
            if ((string)$f['sid'] === (string)$p['userid']) { $fila = $f; }
        }
        if (!$fila || (float)$fila['final'] !== (float)$p['grade']) {
            throw new \moodle_exception('error', 'local_grupomakro_core', '', null, 'La nota no coincide con el acta vigente');
        }
        $class = $DB->get_record('gmk_class', ['id' => $p['classid']], '*', MUST_EXIST);
        $now = time();
        $status = $p['aprobada'] ? 4 : 5;
        $progre = $DB->get_record('gmk_course_progre', ['userid' => $p['userid'], 'courseid' => $class->corecourseid, 'learningplanid' => $class->learningplanid]);
        if ($progre) {
            $progre->grade = $p['grade']; $progre->status = $status; $progre->classid = $class->id;
            $progre->grade_source = 'acta_isi'; $progre->grade_at = $now; $progre->grade_classid = $class->id;
            $progre->usermodified = $USER->id; $progre->timemodified = $now;
            $DB->update_record('gmk_course_progre', $progre);
        }
        $mov = (object)[
            'userid' => $p['userid'], 'learningplanid' => (int)$class->learningplanid, 'corecourseid' => (int)$class->corecourseid,
            'classid' => $class->id, 'source' => 'acta_isi', 'source_record_id' => $acta->id, 'grade' => $p['grade'],
            'course_status' => $status, 'effective_at' => $now, 'annulled' => 0, 'usermodified' => $USER->id,
            'timecreated' => $now, 'timemodified' => $now,
        ];
        $movid = $DB->get_manager()->table_exists('gmk_academic_movements') ? $DB->insert_record('gmk_academic_movements', $mov) : 0;
        return ['progreid' => $progre ? (int)$progre->id : 0, 'movementid' => (int)$movid];
    }
    public static function execute_returns() {
        return new external_single_structure([
            'progreid' => new external_value(PARAM_INT, 'gmk_course_progre.id (0 si no existía)'),
            'movementid' => new external_value(PARAM_INT, 'gmk_academic_movements.id'),
        ]);
    }
}
