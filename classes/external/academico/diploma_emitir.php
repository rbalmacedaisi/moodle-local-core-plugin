<?php
namespace local_grupomakro_core\external\academico;

use external_api;
use external_function_parameters;
use external_single_structure;
use external_value;
use context_system;
use local_grupomakro_core\local\diplomas\manager;

defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/externallib.php');

/** Diploma automático de la v332: un estudiante y un plan. Si ya tiene uno vigente lo devuelve sin tocarlo. */
class diploma_emitir extends external_api {
    public static function execute_parameters() {
        return new external_function_parameters([
            'plantilla' => new external_value(PARAM_INT, 'gmk_diploma_template.id'),
            'userid' => new external_value(PARAM_INT, 'Estudiante'),
            'planid' => new external_value(PARAM_INT, 'local_learning_plans.id'),
            'nombres' => new external_value(PARAM_TEXT, 'Nombres verificados contra el documento'),
            'apellidos' => new external_value(PARAM_TEXT, 'Apellidos verificados contra el documento'),
            'documento' => new external_value(PARAM_TEXT, 'Número de documento verificado'),
        ]);
    }
    public static function execute($plantilla, $userid, $planid, $nombres, $apellidos, $documento) {
        global $USER;
        $p = self::validate_parameters(self::execute_parameters(), compact('plantilla', 'userid', 'planid', 'nombres', 'apellidos', 'documento'));
        $ctx = context_system::instance();
        self::validate_context($ctx);
        require_capability('local/grupomakro_core:academico_api', $ctx);
        try {
            $r = manager::issue_for_student($p['plantilla'], $p['userid'], $p['planid'],
                ['firstname' => $p['nombres'], 'lastname' => $p['apellidos'], 'documentnumber' => $p['documento']], (int)$USER->id);
            return ['ok' => true, 'motivo' => ''] + $r;
        } catch (\moodle_exception $e) {
            return ['ok' => false, 'motivo' => trim((string)$e->debuginfo) ?: $e->getMessage(), 'id' => 0, 'numero' => '', 'url' => '', 'existente' => false];
        }
    }
    public static function execute_returns() {
        return new external_single_structure([
            'ok' => new external_value(PARAM_BOOL, 'Si el estudiante queda con diploma'),
            'motivo' => new external_value(PARAM_RAW, 'Por qué no'),
            'id' => new external_value(PARAM_INT, 'gmk_diploma_generation.id'),
            'numero' => new external_value(PARAM_TEXT, 'Número del diploma'),
            'url' => new external_value(PARAM_RAW, 'Dirección de verificación del QR'),
            'existente' => new external_value(PARAM_BOOL, 'Ya lo tenía'),
        ]);
    }
}
