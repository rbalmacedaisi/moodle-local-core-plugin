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
 * local_grupomakro_portales_biblio_delete: baja lógica de un material (H8, v332 5.19).
 * «Quita quien aportó o Académico»: lo comprueba la API ISI antes de llamar.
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

class biblio_delete extends external_api {

    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'id'        => new external_value(PARAM_INT, 'id del material'),
            'deletedby' => new external_value(PARAM_TEXT, 'quién lo quitó'),
        ]);
    }

    public static function execute($id, $deletedby): array {
        global $DB;
        $p = self::validate_parameters(self::execute_parameters(), compact('id', 'deletedby'));
        $ctx = context_system::instance();
        self::validate_context($ctx);
        require_capability('moodle/user:update', $ctx);
        $r = $DB->get_record('gmk_portales_biblio', ['id' => $p['id'], 'deleted' => 0], '*', MUST_EXIST);
        $r->deleted = 1;
        $r->deletedby = \core_text::substr($p['deletedby'], 0, 255);
        $r->timemodified = time();
        $DB->update_record('gmk_portales_biblio', $r);
        return ['ok' => true];
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure(['ok' => new external_value(PARAM_BOOL, 'hecho')]);
    }
}
