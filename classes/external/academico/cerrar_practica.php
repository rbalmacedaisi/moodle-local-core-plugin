<?php
// Practica profesional <-> Planificacion (Ramiro, 23-dic-2026) · WS local_grupomakro_academico_cerrar_practica.
// Cuando Academico cierra la practica en la v332, completa la inscripcion del alumno en el modulo de practica que cargo
// Planificacion y deja nota y estado (4 aprobada / 5 reprobada) en gmk_course_progre, de donde lee la proyeccion.
// Solo acepta cursos de practica (planning_config::unscheduled_subjects). Repetir la llamada no duplica nada.
namespace local_grupomakro_core\external\academico;

use external_api;
use external_function_parameters;
use external_single_structure;
use external_value;
use context_system;

defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/externallib.php');
require_once($CFG->dirroot . '/local/sc_learningplans/classes/local/credit_resolver.php');

class cerrar_practica extends external_api {
    public static function execute_parameters() {
        return new external_function_parameters([
            'userid' => new external_value(PARAM_INT, 'Alumno'),
            'courseid' => new external_value(PARAM_INT, 'Curso de la practica'),
            'learningplanid' => new external_value(PARAM_INT, 'Plan del alumno (0 = el activo que tenga el curso)', VALUE_DEFAULT, 0),
            'grade' => new external_value(PARAM_FLOAT, 'Nota final 0-100'),
            'aprobada' => new external_value(PARAM_BOOL, 'true si >= nota minima'),
            'ref' => new external_value(PARAM_TEXT, 'Ficha de la v332 (PR-NNN)', VALUE_DEFAULT, ''),
        ]);
    }

    public static function execute($userid, $courseid, $learningplanid, $grade, $aprobada, $ref = '') {
        global $CFG, $DB, $USER;
        $p = self::validate_parameters(self::execute_parameters(),
            compact('userid', 'courseid', 'learningplanid', 'grade', 'aprobada', 'ref'));
        $ctx = context_system::instance();
        self::validate_context($ctx);
        require_capability('local/grupomakro_core:academico_api', $ctx);
        if ($p['grade'] < 0 || $p['grade'] > 100) {
            throw new \invalid_parameter_exception('La nota va de 0 a 100');
        }
        $practicas = \local_grupomakro_core\local\planning\planning_config::unscheduled_subjects()['ids'];
        if (!isset($practicas[$p['courseid']])) {
            throw new \invalid_parameter_exception('El curso no es de práctica profesional');
        }
        $DB->get_record('user', ['id' => $p['userid'], 'deleted' => 0], 'id', MUST_EXIST);

        // Plan: el indicado si el alumno lo tiene; si no, el suyo que contenga la practica (primero el activo).
        $planid = (int)$DB->get_field_sql(
            "SELECT lu.learningplanid
               FROM {local_learning_users} lu
               JOIN {local_learning_courses} lc ON lc.learningplanid = lu.learningplanid AND lc.courseid = :cid
              WHERE lu.userid = :uid
           ORDER BY CASE WHEN lu.learningplanid = :lp THEN 0 ELSE 1 END, CASE WHEN lu.status = 'activo' THEN 0 ELSE 1 END, lu.id",
            ['cid' => $p['courseid'], 'uid' => $p['userid'], 'lp' => $p['learningplanid']], IGNORE_MULTIPLE);

        // Nota en el libro de la actividad del modulo mas reciente del alumno, igual que «Completar» en Gestion de Modulos:
        // la conciliacion de notas (course_grade_resolver) lee de ahi y, sin esto, podria volver a una nota anterior.
        $ultima = $DB->get_records_sql(
            "SELECT e.id, e.classid
               FROM {gmk_module_enrollment} e
               JOIN {gmk_class} c ON c.id = e.classid AND c.is_module = 1
              WHERE e.userid = :uid AND c.corecourseid = :cid
           ORDER BY e.id DESC", ['uid' => $p['userid'], 'cid' => $p['courseid']], 0, 1);
        if ($ultima) {
            require_once($CFG->libdir . '/gradelib.php');
            $cid = (int)reset($ultima)->classid;
            \local_grupomakro_core\module_grading::ensure_activity($cid);
            $clase = $DB->get_record('gmk_class', ['id' => $cid], '*', MUST_EXIST);
            foreach (\local_grupomakro_core\module_grading::get_items($clase) as $it) {
                $gi = \grade_item::fetch(['id' => (int)$it->id]);
                if ($gi && (float)$gi->grademax > 0) {
                    $gi->update_final_grade($p['userid'], $p['grade'] / 100 * (float)$gi->grademax, 'manual',
                        'Práctica profesional ' . $p['ref'], FORMAT_MOODLE);
                }
            }
        }

        $now = time();
        $tx = $DB->start_delegated_transaction();

        // 1. Modulo: se completan sus inscripciones abiertas; la clase se cierra solo si ya no queda nadie en ella.
        $enrollmentid = 0;
        $classid = 0;
        $open = $DB->get_records_sql(
            "SELECT e.id, e.classid
               FROM {gmk_module_enrollment} e
               JOIN {gmk_class} c ON c.id = e.classid AND c.is_module = 1
              WHERE e.userid = :uid AND c.corecourseid = :cid AND e.status <> 'completed'
           ORDER BY e.id", ['uid' => $p['userid'], 'cid' => $p['courseid']]);
        foreach ($open as $e) {
            $DB->update_record('gmk_module_enrollment', (object)['id' => $e->id, 'status' => 'completed',
                'usermodified' => $USER->id, 'timemodified' => $now]);
            $enrollmentid = (int)$e->id;
            $classid = (int)$e->classid;
            if (!$DB->record_exists('gmk_module_enrollment', ['classid' => $classid, 'status' => 'active'])) {
                $DB->set_field('gmk_class', 'closed', 1, ['id' => $classid]);
            }
        }

        // 2. Avance: la fila del plan (la misma que usa enroll_module); si no existe, se crea.
        $progreid = 0;
        if ($planid) {
            $row = (object)['grade' => $p['grade'], 'status' => $p['aprobada'] ? 4 : 5, 'progress' => 100,
                'grade_source' => 'practica_isi', 'grade_at' => $now, 'usermodified' => $USER->id, 'timemodified' => $now];
            if ($classid) {
                $row->classid = $classid;
                $row->grade_classid = $classid;
            }
            $prev = $DB->get_records('gmk_course_progre', ['userid' => $p['userid'], 'courseid' => $p['courseid'],
                'learningplanid' => $planid], 'id ASC', 'id');
            if ($prev) {
                foreach ($prev as $r) {
                    $row->id = $r->id;
                    $DB->update_record('gmk_course_progre', $row);
                    $progreid = (int)$r->id;
                }
            } else {
                unset($row->id);
                $row->userid = $p['userid'];
                $row->courseid = $p['courseid'];
                $row->learningplanid = $planid;
                $row->credits = \local_sc_learningplans\local\credit_resolver::resolve($planid, $p['courseid']);
                $row->timecreated = $now;
                $progreid = (int)$DB->insert_record('gmk_course_progre', $row);
            }
        }
        $tx->allow_commit();
        return ['progreid' => $progreid, 'enrollmentid' => $enrollmentid];
    }

    public static function execute_returns() {
        return new external_single_structure([
            'progreid' => new external_value(PARAM_INT, 'gmk_course_progre.id (0 si el alumno no tiene plan con la practica)'),
            'enrollmentid' => new external_value(PARAM_INT, 'gmk_module_enrollment.id completada (0 si no estaba cargado)'),
        ]);
    }
}
