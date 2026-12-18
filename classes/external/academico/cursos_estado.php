<?php
// H6 · A322 (18-dic) · WS local_grupomakro_academico_cursos_estado: suspende o reactiva las inscripciones de ALUMNO de un usuario
// en sus cursos (5.13c: retirar o expulsar en la v332 suspende los cursos; si vuelve, se reactivan).
// Antes la API usaba enrol_manual_enrol_users, que exige poder ASIGNAR el rol de alumno en cada curso y solo sirve para
// inscripciones manuales: con los alumnos reales falló («No tiene permisos para asignar el rol (5)…»). Aquí se cambia solo el
// estado de la inscripción que ya existe, con el método de su propia instancia (manual, self, cohort…), sin asignar roles,
// sin desmatricular y sin tocar notas, récord ni course_progre. Se salta el curso donde el usuario tiene otro rol (docente…).
namespace local_grupomakro_core\external\academico;

use external_api;
use external_function_parameters;
use external_multiple_structure;
use external_single_structure;
use external_value;
use context_system;

defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/externallib.php');
require_once($CFG->libdir . '/enrollib.php');

class cursos_estado extends external_api {
    public static function execute_parameters() {
        return new external_function_parameters([
            'userid' => new external_value(PARAM_INT, 'Alumno'),
            'suspender' => new external_value(PARAM_BOOL, 'true = suspender, false = reactivar'),
            'cursos' => new external_value(PARAM_RAW, 'JSON con los courseid a tocar; vacío = todos los del alumno', VALUE_DEFAULT, ''),
        ]);
    }
    public static function execute($userid, $suspender, $cursos = '') {
        global $DB;
        $p = self::validate_parameters(self::execute_parameters(), compact('userid', 'suspender', 'cursos'));
        $ctx = context_system::instance();
        self::validate_context($ctx);
        require_capability('local/grupomakro_core:academico_api', $ctx);
        $solo = null;
        if (trim((string)$p['cursos']) !== '') {
            $l = json_decode($p['cursos'], true);
            if (!is_array($l)) { throw new \invalid_parameter_exception('cursos no es JSON'); }
            $solo = array_flip(array_map('intval', $l));
        }
        $objetivo = $p['suspender'] ? ENROL_USER_SUSPENDED : ENROL_USER_ACTIVE;
        $alumno = $DB->get_field('role', 'id', ['shortname' => 'student']);
        $sql = "SELECT ue.id, ue.status, e.id AS enrolid, e.courseid, e.enrol
                  FROM {user_enrolments} ue JOIN {enrol} e ON e.id = ue.enrolid
                 WHERE ue.userid = :u AND e.courseid <> :site";
        $cambiados = []; $saltados = [];
        foreach ($DB->get_records_sql($sql, ['u' => $p['userid'], 'site' => SITEID]) as $r) {
            if ($solo !== null && !isset($solo[(int)$r->courseid])) { continue; }
            if ((int)$r->status === $objetivo) { continue; }
            $cx = \context_course::instance($r->courseid, IGNORE_MISSING);
            if (!$cx) { continue; }
            $roles = $DB->get_fieldset_select('role_assignments', 'roleid', 'contextid = :c AND userid = :u', ['c' => $cx->id, 'u' => $p['userid']]);
            if ($roles && !in_array($alumno, $roles)) { $saltados[] = ['courseid' => (int)$r->courseid, 'motivo' => 'otro rol']; continue; }
            $plugin = enrol_get_plugin($r->enrol);
            $inst = $DB->get_record('enrol', ['id' => $r->enrolid]);
            if (!$plugin || !$inst) { $saltados[] = ['courseid' => (int)$r->courseid, 'motivo' => 'método ' . $r->enrol . ' no disponible']; continue; }
            $plugin->update_user_enrol($inst, $p['userid'], $objetivo);   // dispara user_enrolment_updated como en la UI
            $cambiados[(int)$r->courseid] = (int)$r->courseid;
        }
        return ['cambiados' => array_values($cambiados), 'saltados' => $saltados];
    }
    public static function execute_returns() {
        return new external_single_structure([
            'cambiados' => new external_multiple_structure(new external_value(PARAM_INT, 'courseid')),
            'saltados' => new external_multiple_structure(new external_single_structure([
                'courseid' => new external_value(PARAM_INT, 'courseid'),
                'motivo' => new external_value(PARAM_TEXT, 'por qué no se tocó'),
            ])),
        ]);
    }
}
