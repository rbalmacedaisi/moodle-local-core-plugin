<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * local_grupomakro_portales_set_password: fija la clave de un alumno o docente (H8, v332 6.1/6.1b).
 * La API ISI aplica antes las reglas de clave de la v332 (alumno: mínimo 5, no 12345; docente: mínimo 4,
 * no 0000; restablecer = clave inicial 12345/0000 con cambio obligatorio). core_user_update_users aplica
 * la política de claves de Moodle y, con la clave inicial, devolvía un aviso que rompía su propia
 * respuesta («invalid response value», A209). Aquí se usa update_internal_user_password, que no aplica
 * esa política. Nunca toca administradores del sitio, cuentas borradas ni cuentas que no sean manuales.
 *
 * @package    local_grupomakro_core
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_grupomakro_core\external\portales;

use context_system;
use external_api;
use external_function_parameters;
use external_single_structure;
use external_value;
use moodle_exception;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/externallib.php');

class set_password extends external_api {

    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'userid'      => new external_value(PARAM_INT, 'id del usuario de Moodle'),
            'password'    => new external_value(PARAM_RAW, 'clave nueva (ya validada por la API ISI)'),
            'forcechange' => new external_value(PARAM_BOOL, 'obligar a cambiarla al entrar', VALUE_DEFAULT, false),
        ]);
    }

    public static function execute($userid, $password, $forcechange = false): array {
        global $DB;
        $p = self::validate_parameters(self::execute_parameters(), compact('userid', 'password', 'forcechange'));
        $ctx = context_system::instance();
        self::validate_context($ctx);
        require_capability('moodle/user:update', $ctx);
        if (\core_text::strlen($p['password']) < 4) {
            throw new moodle_exception('invalidparameter', 'debug', '', null, 'clave demasiado corta');
        }
        $user = $DB->get_record('user', ['id' => $p['userid'], 'deleted' => 0], '*', MUST_EXIST);
        if (is_siteadmin($user) || isguestuser($user) || $user->auth !== 'manual') {
            throw new moodle_exception('nopermissions', 'error', '', 'cambiar la clave de este usuario');
        }
        if (!update_internal_user_password($user, $p['password'])) {
            throw new moodle_exception('errorpasswordupdate', 'auth');
        }
        set_user_preference('auth_forcepasswordchange', $p['forcechange'] ? 1 : 0, $user->id);
        return ['ok' => true];
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure(['ok' => new external_value(PARAM_BOOL, 'hecho')]);
    }
}
