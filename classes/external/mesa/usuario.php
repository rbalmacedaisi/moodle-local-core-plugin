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

/**
 * local_grupomakro_mesa_usuario: usuario de Moodle de una persona del personal de la v332
 * (que entra con su usuario de Odoo). Se busca por correo y luego por nombre de usuario; si
 * no existe y crear=1, se crea con autenticación «nologin» (no puede entrar a Moodle: solo
 * sirve para que la mesa de ayuda la identifique como solicitante o agente).
 */
class usuario extends external_api {

    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'email' => new external_value(PARAM_RAW_TRIMMED, 'Correo del usuario de Odoo', VALUE_DEFAULT, ''),
            'login' => new external_value(PARAM_RAW_TRIMMED, 'Usuario de Odoo', VALUE_DEFAULT, ''),
            'nombre' => new external_value(PARAM_TEXT, 'Nombre visible', VALUE_DEFAULT, ''),
            'crear' => new external_value(PARAM_BOOL, 'Crearlo si no existe', VALUE_DEFAULT, false),
            'gestor' => new external_value(PARAM_INT,
                'Permiso mesa.ajustes en la v332: 1 da y 0 quita el rol de gestión de la mesa; -1 no lo toca', VALUE_DEFAULT, -1),
        ]);
    }

    public static function execute(string $email = '', string $login = '', string $nombre = '', bool $crear = false,
            int $gestor = -1): array {
        global $DB, $CFG;
        $p = self::validate_parameters(self::execute_parameters(), compact('email', 'login', 'nombre', 'crear', 'gestor'));
        self::validate_context(\context_system::instance());
        pasarela::exigir_servicio();
        $correo = \core_text::strtolower(trim($p['email']));
        $login = \core_text::strtolower(trim($p['login']));
        if ($correo === '' && $login !== '' && validate_email($login)) {
            $correo = $login;
        }
        $u = null;
        if ($correo !== '' && validate_email($correo)) {
            $filas = $DB->get_records_select('user', 'deleted = 0 AND LOWER(email) = ? AND mnethostid = ?',
                [$correo, $CFG->mnet_localhost_id], 'suspended ASC, lastaccess DESC, id ASC', 'id, suspended', 0, 1);
            $u = $filas ? reset($filas) : null;
        }
        if (!$u && $login !== '') {
            $u = $DB->get_record_select('user', 'deleted = 0 AND username = ? AND mnethostid = ?',
                [clean_param($login, PARAM_USERNAME), $CFG->mnet_localhost_id], 'id, suspended');
        }
        $creado = false;
        // Sin correo válido no se crea: responde userid 0 y la API le explica a la persona que falta su correo.
        if (!$u && $p['crear'] && $correo !== '' && validate_email($correo)) {
            require_once($CFG->dirroot . '/user/lib.php');
            $base = 'v332.' . clean_param(preg_replace('/@.*/', '', $login !== '' ? $login : $correo), PARAM_USERNAME);
            $username = $base;
            $n = 1;
            while ($DB->record_exists('user', ['username' => $username, 'mnethostid' => $CFG->mnet_localhost_id])) {
                $username = $base . (++$n);
            }
            $partes = preg_split('/\s+/', trim($p['nombre'] !== '' ? $p['nombre'] : $correo), 2);
            $nuevo = (object)[
                'auth' => 'nologin', 'confirmed' => 1, 'mnethostid' => $CFG->mnet_localhost_id,
                'username' => $username, 'email' => $correo,
                'firstname' => $partes[0], 'lastname' => $partes[1] ?? '-',
                'description' => 'Personal de la v332 (usuario de Odoo ' . $login . '). Creado por la mesa de ayuda (H14).',
            ];
            $id = user_create_user($nuevo, false, false);
            $u = (object)['id' => $id, 'suspended' => 0];
            $creado = true;
        }
        if ($u && $p['gestor'] >= 0) {
            pasarela::gestor((int)$u->id, $p['gestor'] === 1);
        }
        return ['userid' => $u ? (int)$u->id : 0, 'suspendido' => $u ? !empty($u->suspended) : false, 'creado' => $creado];
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'userid' => new external_value(PARAM_INT, '0 si no existe'),
            'suspendido' => new external_value(PARAM_BOOL, 'Cuenta suspendida en Moodle'),
            'creado' => new external_value(PARAM_BOOL, 'Se creó ahora'),
        ]);
    }
}
