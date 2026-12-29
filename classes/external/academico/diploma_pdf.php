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

/** PDF de un diploma ya emitido, tal como se guardó. */
class diploma_pdf extends external_api {
    public static function execute_parameters() {
        return new external_function_parameters(['id' => new external_value(PARAM_INT, 'gmk_diploma_generation.id')]);
    }
    public static function execute($id) {
        $p = self::validate_parameters(self::execute_parameters(), compact('id'));
        $ctx = context_system::instance();
        self::validate_context($ctx);
        require_capability('local/grupomakro_core:academico_api', $ctx);
        $f = manager::get_generation_pdf($p['id']);
        return ['ok' => (bool)$f, 'nombre' => $f['filename'] ?? '', 'mime' => $f['mimetype'] ?? '', 'contenido' => $f['contentbase64'] ?? ''];
    }
    public static function execute_returns() {
        return new external_single_structure([
            'ok' => new external_value(PARAM_BOOL, 'Si el archivo existe'),
            'nombre' => new external_value(PARAM_RAW, 'Nombre del archivo'),
            'mime' => new external_value(PARAM_RAW, 'Tipo'),
            'contenido' => new external_value(PARAM_RAW, 'Archivo en base64'),
        ]);
    }
}
