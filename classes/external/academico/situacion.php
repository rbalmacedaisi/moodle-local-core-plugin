<?php
// H6 · WS local_grupomakro_academico_situacion: aplica la situación aprobada por la Gerencia General
// (Suspendido, Retirado, Expulsado, Egresado o reactivación) en Moodle: deja el hecho en gmk_student_suspension
// (origin 'isi_v332') y cambia local_learning_users.status. El perfil studentstatus lo escribe la API con
// local_grupomakro_update_student_status (WS existente). El reflejo en Odoo (x_studio_student_status) lo hace la API.
namespace local_grupomakro_core\external\academico;

use external_api;
use external_function_parameters;
use external_single_structure;
use external_value;
use context_system;

defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/externallib.php');

class situacion extends external_api {
    /** v332 → local_learning_users.status (mapa de H1, integracion/h1/93-MAPA-estados-alumno.md). */
    const MAPA = ['activo' => 'activo', 'suspendido' => 'suspendido', 'retirado' => 'retirado', 'expulsado' => 'expulsado', 'egresado' => 'egresado', 'graduado' => 'graduado'];

    public static function execute_parameters() {
        return new external_function_parameters([
            'userid' => new external_value(PARAM_INT, 'Alumno'),
            'estado' => new external_value(PARAM_ALPHA, 'activo|suspendido|retirado|expulsado|egresado|graduado'),
            'motivo' => new external_value(PARAM_TEXT, 'Motivo'),
            'aprobacion' => new external_value(PARAM_TEXT, 'Id de la aprobación de la Gerencia General'),
        ]);
    }
    public static function execute($userid, $estado, $motivo, $aprobacion) {
        global $DB, $USER;
        $p = self::validate_parameters(self::execute_parameters(), compact('userid', 'estado', 'motivo', 'aprobacion'));
        $ctx = context_system::instance();
        self::validate_context($ctx);
        require_capability('local/grupomakro_core:academico_api', $ctx);
        if (!isset(self::MAPA[$p['estado']])) {
            throw new \invalid_parameter_exception('estado inválido');
        }
        $now = time();
        $s = (object)['userid' => $p['userid'], 'status' => $p['estado'], 'reason' => $p['motivo'], 'targetperiodid' => 0,
            'active_courses_dropped' => '', 'usermodified' => $USER->id, 'timecreated' => $now];
        $cols = $DB->get_columns('gmk_student_suspension');
        if (isset($cols['origin'])) { $s->origin = 'isi_v332'; }
        if (isset($cols['details'])) { $s->details = json_encode(['aprobacion' => $p['aprobacion']]); }
        $id = $DB->insert_record('gmk_student_suspension', $s);
        $DB->set_field('local_learning_users', 'status', self::MAPA[$p['estado']], ['userid' => $p['userid']]);
        return ['id' => (int)$id];
    }
    public static function execute_returns() {
        return new external_single_structure(['id' => new external_value(PARAM_INT, 'gmk_student_suspension.id')]);
    }
}
