<?php
// This file is part of local_grupomakro_core. Mesa de ayuda en la v332 (hilo H14).

namespace local_grupomakro_core\external\mesa;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/externallib.php');
require_once($CFG->libdir . '/filelib.php');

use external_api;
use external_function_parameters;
use external_single_structure;
use external_value;
use local_grupomakro_core\local\mesa\pasarela;
use local_grupomakro_core\local\support\attachments;
use local_grupomakro_core\local\support\manager;

/**
 * local_grupomakro_mesa_adjunto: lo mismo que support_upload.php (sube o quita UN adjunto
 * del área de borrador del usuario que actúa), con el archivo en base64 porque llega por la
 * API ISI. Mismas validaciones: tipo real, tamaño, cantidad y ticket abierto.
 */
class adjunto extends external_api {

    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'actorid' => new external_value(PARAM_INT, 'Usuario de Moodle que actúa'),
            'ticketid' => new external_value(PARAM_INT, '0 = ticket nuevo', VALUE_DEFAULT, 0),
            'draftitemid' => new external_value(PARAM_INT, '0 la primera vez', VALUE_DEFAULT, 0),
            'accion' => new external_value(PARAM_ALPHA, 'subir | quitar', VALUE_DEFAULT, 'subir'),
            'nombre' => new external_value(PARAM_RAW_TRIMMED, 'Nombre del archivo'),
            'contenido' => new external_value(PARAM_RAW, 'Contenido en base64 (subir)', VALUE_DEFAULT, ''),
            'personal' => new external_value(PARAM_BOOL, 'Personal de la v332', VALUE_DEFAULT, false),
        ]);
    }

    public static function execute(int $actorid, int $ticketid = 0, int $draftitemid = 0, string $accion = 'subir',
            string $nombre = '', string $contenido = '', bool $personal = false): array {
        $p = self::validate_parameters(self::execute_parameters(),
            compact('actorid', 'ticketid', 'draftitemid', 'accion', 'nombre', 'contenido', 'personal'));
        self::validate_context(\context_system::instance());
        pasarela::exigir_servicio();
        return pasarela::como((int)$p['actorid'], function() use ($p) {
            return self::correr($p);
        }, (bool)$p['personal']);
    }

    private static function correr(array $p): array {
        global $USER;
        $userid = (int)$USER->id;
        $sys = \context_system::instance();
        if (!has_capability('local/grupomakro_core:support_create', $sys) && !manager::profile($userid)->isstaff) {
            throw new \required_capability_exception($sys, 'local/grupomakro_core:support_create', 'nopermissions', '');
        }
        if ((int)$p['ticketid'] > 0) {
            [$ticket] = manager::require_ticket((int)$p['ticketid'], $userid);
            if (!manager::is_open_status((string)$ticket->status)) {
                throw new \moodle_exception('tkt_err_closed', 'local_grupomakro_core');
            }
        }
        $limits = attachments::limits();
        if ($limits['maxfiles'] <= 0 || !$limits['types']) {
            throw new \moodle_exception('tkt_err_attachdisabled', 'local_grupomakro_core');
        }
        $fs = get_file_storage();
        $usercontext = \context_user::instance($userid);
        $draft = (int)$p['draftitemid'] > 0 ? (int)$p['draftitemid'] : file_get_unused_draft_itemid();

        if ($p['accion'] === 'quitar') {
            $f = $fs->get_file($usercontext->id, 'user', 'draft', $draft, '/', clean_param($p['nombre'], PARAM_FILE));
            if ($f) {
                $f->delete();
            }
            return ['draftitemid' => $draft, 'nombre' => '', 'tamano' => 0, 'tipo' => '', 'mimetype' => ''];
        }

        $bytes = base64_decode($p['contenido'], true);
        if ($bytes === false || $bytes === '') {
            throw new \moodle_exception('tkt_err_attachempty', 'local_grupomakro_core');
        }
        $name = clean_param($p['nombre'], PARAM_FILE);
        if ($name === '' || attachments::extension($name) === '') {
            throw new \moodle_exception('tkt_err_attachtype', 'local_grupomakro_core', '', implode(', ', $limits['types']));
        }
        $info = attachments::validate($name, strlen($bytes), substr($bytes, 0, 32), $limits);
        $existing = attachments::draft_files($userid, $draft);
        if (count($existing) >= $limits['maxfiles']) {
            throw new \moodle_exception('tkt_err_attachcount', 'local_grupomakro_core', '', $limits['maxfiles']);
        }
        $taken = [];
        foreach ($existing as $f) {
            $taken[$f->get_filename()] = true;
        }
        $base = pathinfo($name, PATHINFO_FILENAME);
        $n = 1;
        while (isset($taken[$name])) {
            $name = $base . '-' . (++$n) . '.' . $info['ext'];
        }
        $fs->create_file_from_string([
            'contextid' => $usercontext->id, 'component' => 'user', 'filearea' => 'draft', 'itemid' => $draft,
            'filepath' => '/', 'filename' => $name, 'userid' => $userid, 'mimetype' => $info['mimetype'],
        ], $bytes);
        return ['draftitemid' => $draft, 'nombre' => $name, 'tamano' => strlen($bytes), 'tipo' => $info['kind'],
            'mimetype' => $info['mimetype']];
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'draftitemid' => new external_value(PARAM_INT, 'Área de borrador'),
            'nombre' => new external_value(PARAM_RAW, 'Nombre final'),
            'tamano' => new external_value(PARAM_INT, 'Bytes'),
            'tipo' => new external_value(PARAM_RAW, 'image | video | file'),
            'mimetype' => new external_value(PARAM_RAW, 'Tipo MIME'),
        ]);
    }
}
