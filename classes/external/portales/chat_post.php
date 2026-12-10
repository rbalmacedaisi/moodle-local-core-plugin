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
 * local_grupomakro_portales_chat_post: guarda un mensaje de sala (H8, v332 5.19).
 * Las reglas (sala propia, grupo cerrado = solo lectura, 600 caracteres) las aplica la API ISI;
 * aquí solo se valida forma y se recorta por seguridad.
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

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/externallib.php');

class chat_post extends external_api {

    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'sala'       => new external_value(PARAM_RAW_TRIMMED, 'g:<classid> | p:<plan>'),
            'senderid'   => new external_value(PARAM_RAW_TRIMMED, 'userid o u:login'),
            'sendertype' => new external_value(PARAM_ALPHA, 'est | doc | adm'),
            'sendername' => new external_value(PARAM_TEXT, 'nombre visible'),
            'body'       => new external_value(PARAM_RAW, 'texto, máximo 600'),
        ]);
    }

    public static function execute($sala, $senderid, $sendertype, $sendername, $body): array {
        global $DB;
        $p = self::validate_parameters(self::execute_parameters(), compact('sala', 'senderid', 'sendertype', 'sendername', 'body'));
        $ctx = context_system::instance();
        self::validate_context($ctx);
        require_capability('moodle/user:update', $ctx);
        if (!preg_match('/^(g:\d+|p:[A-Za-z0-9_.\-]{1,60})$/', $p['sala'])) {
            throw new \invalid_parameter_exception('sala');
        }
        if (!in_array($p['sendertype'], ['est', 'doc', 'adm'], true)) {
            throw new \invalid_parameter_exception('sendertype');
        }
        $texto = \core_text::substr(trim($p['body']), 0, 600);
        if ($texto === '') {
            throw new \invalid_parameter_exception('body');
        }
        $id = $DB->insert_record('gmk_portales_chat', (object)[
            'sala' => $p['sala'],
            'senderid' => \core_text::substr($p['senderid'], 0, 64),
            'sendertype' => $p['sendertype'],
            'sendername' => \core_text::substr($p['sendername'], 0, 255),
            'body' => $texto,
            'deleted' => 0,
            'timecreated' => time(),
        ]);
        return ['id' => (int)$id];
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure(['id' => new external_value(PARAM_INT, 'id del mensaje')]);
    }
}
