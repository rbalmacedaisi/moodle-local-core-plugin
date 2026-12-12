<?php
// This file is part of local_grupomakro_core. Mesa de ayuda en la v332 (hilo H14).

namespace local_grupomakro_core\external\mesa;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/externallib.php');

use external_api;
use external_function_parameters;
use external_single_structure;
use external_value;
use local_grupomakro_core\local\mesa\pasarela;
use local_grupomakro_core\local\support\attachments;

/**
 * local_grupomakro_mesa_archivo: lo mismo que support_file.php. Entrega un adjunto si el
 * usuario que actúa puede verlo (attachments::file_for: solicitante sin notas internas,
 * personal que ve el ticket, confidenciales con su regla). Si no, «no encontrado».
 */
class archivo extends external_api {

    /** Tope de lo que se entrega por esta vía (la API lo reenvía al navegador). */
    const TOPE = 60 * 1024 * 1024;

    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'actorid' => new external_value(PARAM_INT, 'Usuario de Moodle que actúa'),
            'fileid' => new external_value(PARAM_INT, 'Id del archivo'),
        ]);
    }

    public static function execute(int $actorid, int $fileid): array {
        $p = self::validate_parameters(self::execute_parameters(), compact('actorid', 'fileid'));
        self::validate_context(\context_system::instance());
        pasarela::exigir_servicio();
        $f = pasarela::como((int)$p['actorid'], function() use ($p) {
            return attachments::file_for((int)$p['fileid'], (int)$p['actorid']);
        });
        if (!$f) {
            throw new \moodle_exception('filenotfound', 'error');
        }
        if ($f->get_filesize() > self::TOPE) {
            throw new \moodle_exception('maxbytes', 'error');
        }
        return ['nombre' => $f->get_filename(), 'mimetype' => (string)$f->get_mimetype(),
            'tamano' => (int)$f->get_filesize(), 'contenido' => base64_encode($f->get_content())];
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'nombre' => new external_value(PARAM_RAW, 'Nombre'),
            'mimetype' => new external_value(PARAM_RAW, 'Tipo MIME'),
            'tamano' => new external_value(PARAM_INT, 'Bytes'),
            'contenido' => new external_value(PARAM_RAW, 'base64'),
        ]);
    }
}
