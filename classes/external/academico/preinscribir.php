<?php
// Inscripción anticipada (Ramiro, 17-dic-2026) · WS local_grupomakro_academico_preinscribir.
// En una clase publicada por Planificación y aún sin aprobar, el alumno que elige ese grupo queda preinscrito
// (gmk_class_pre_registration) y su elección tiene prioridad: reemplaza su asignación automática (gmk_class_queue) y su
// elección previa de la misma materia en las otras clases sin aprobar. «Lleno es lleno»: cuentan preinscritos y asignados.
// La aprobación de horarios (approve_course_schedules) matricula después a preinscritos y asignados, como siempre.
// Las reglas académicas (prelaciones, choque, programa) las valida la API ISI antes de llamar aquí.
namespace local_grupomakro_core\external\academico;

use external_api;
use external_function_parameters;
use external_single_structure;
use external_value;
use context_system;

defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/externallib.php');

class preinscribir extends external_api {
    public static function execute_parameters() {
        return new external_function_parameters([
            'classid' => new external_value(PARAM_INT, 'gmk_class.id'),
            'userid' => new external_value(PARAM_INT, 'Alumno'),
            'cupo' => new external_value(PARAM_INT, 'Cupo del grupo según la v332 (0 = sin tope)', VALUE_DEFAULT, 0),
        ]);
    }
    public static function execute($classid, $userid, $cupo = 0) {
        global $DB, $USER;
        $p = self::validate_parameters(self::execute_parameters(), compact('classid', 'userid', 'cupo'));
        $ctx = context_system::instance();
        self::validate_context($ctx);
        require_capability('local/grupomakro_core:academico_api', $ctx);
        $class = $DB->get_record('gmk_class', ['id' => $p['classid']], '*', MUST_EXIST);
        if ((int)$class->closed) {
            return ['ok' => false, 'motivo' => 'El grupo está cerrado', 'reemplazadas' => ''];
        }
        if ((int)$class->approved) {
            return ['ok' => false, 'motivo' => 'El grupo ya está aprobado: se inscribe directo', 'reemplazadas' => ''];
        }
        $lock = \core\lock\lock_config::get_lock_factory('local_grupomakro_core_preinscribir')->get_lock('class' . $class->id, 10);
        if (!$lock) {
            return ['ok' => false, 'motivo' => 'El grupo está ocupado, intenta de nuevo', 'reemplazadas' => ''];
        }
        try {
            $uid = (int)$p['userid'];
            $ocupados = [];
            foreach (['gmk_class_pre_registration', 'gmk_class_queue'] as $t) {
                foreach ($DB->get_fieldset_select($t, 'userid', 'classid = ?', [$class->id]) as $u) {
                    if ((int)$u !== $uid) {
                        $ocupados[(int)$u] = true;
                    }
                }
            }
            if ((int)$p['cupo'] > 0 && count($ocupados) >= (int)$p['cupo']) {
                return ['ok' => false, 'motivo' => 'Cupo lleno (' . (int)$p['cupo'] . ')', 'reemplazadas' => ''];
            }
            $tx = $DB->start_delegated_transaction();
            $now = time();
            if (!$DB->record_exists('gmk_class_pre_registration', ['classid' => $class->id, 'userid' => $uid])) {
                $DB->insert_record('gmk_class_pre_registration', (object)['classid' => $class->id, 'userid' => $uid,
                    'courseid' => $class->corecourseid, 'timecreated' => $now, 'timemodified' => $now, 'usermodified' => $USER->id]);
            }
            $DB->delete_records('gmk_class_queue', ['classid' => $class->id, 'userid' => $uid]);
            $otras = $DB->get_fieldset_select('gmk_class', 'id',
                'corecourseid = ? AND id <> ? AND approved = 0 AND closed = 0', [$class->corecourseid, $class->id]);
            $reemplazadas = [];
            foreach ($otras as $cid) {
                $n = $DB->count_records('gmk_class_pre_registration', ['classid' => $cid, 'userid' => $uid])
                    + $DB->count_records('gmk_class_queue', ['classid' => $cid, 'userid' => $uid]);
                if ($n) {
                    $DB->delete_records('gmk_class_pre_registration', ['classid' => $cid, 'userid' => $uid]);
                    $DB->delete_records('gmk_class_queue', ['classid' => $cid, 'userid' => $uid]);
                    $reemplazadas[] = (int)$cid;
                }
            }
            $tx->allow_commit();
            return ['ok' => true, 'motivo' => '', 'reemplazadas' => implode(',', $reemplazadas)];
        } finally {
            $lock->release();
        }
    }
    public static function execute_returns() {
        return new external_single_structure([
            'ok' => new external_value(PARAM_BOOL, 'preinscrito'),
            'motivo' => new external_value(PARAM_TEXT, 'por qué no'),
            'reemplazadas' => new external_value(PARAM_TEXT, 'clases (ids separados por coma) de las que salió para esa materia'),
        ]);
    }
}
