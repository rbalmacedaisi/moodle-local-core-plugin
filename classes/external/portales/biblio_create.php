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
 * local_grupomakro_portales_biblio_create: agrega material a la biblioteca (H8, v332 5.19).
 * Quién puede aportar lo decide la API ISI (Académico y docentes).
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

class biblio_create extends external_api {

    const TIPOS = ['libro', 'guia', 'video', 'enlace', 'norma'];

    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'titulo'    => new external_value(PARAM_TEXT, 'título'),
            'tipo'      => new external_value(PARAM_ALPHA, 'libro | guia | video | enlace | norma'),
            'ref'       => new external_value(PARAM_RAW_TRIMMED, 'enlace, autor o ubicación', VALUE_DEFAULT, ''),
            'prog'      => new external_value(PARAM_RAW_TRIMMED, 'shortname del plan; vacío = todos', VALUE_DEFAULT, ''),
            'autorid'   => new external_value(PARAM_RAW_TRIMMED, 'userid o u:login'),
            'autortype' => new external_value(PARAM_ALPHA, 'docente | personal'),
            'autorname' => new external_value(PARAM_TEXT, 'nombre visible'),
        ]);
    }

    public static function execute($titulo, $tipo, $ref, $prog, $autorid, $autortype, $autorname): array {
        global $DB;
        $p = self::validate_parameters(self::execute_parameters(), compact('titulo', 'tipo', 'ref', 'prog', 'autorid', 'autortype', 'autorname'));
        $ctx = context_system::instance();
        self::validate_context($ctx);
        require_capability('moodle/user:update', $ctx);
        $titulo = \core_text::substr(trim($p['titulo']), 0, 255);
        if ($titulo === '') {
            throw new \invalid_parameter_exception('titulo');
        }
        if (preg_match('/^\s*javascript:/i', $p['ref'])) {
            throw new \invalid_parameter_exception('ref');
        }
        $now = time();
        $id = $DB->insert_record('gmk_portales_biblio', (object)[
            'titulo' => $titulo,
            'tipo' => in_array($p['tipo'], self::TIPOS, true) ? $p['tipo'] : 'libro',
            'ref' => \core_text::substr($p['ref'], 0, 1000),
            'prog' => \core_text::substr($p['prog'], 0, 100),
            'autorid' => \core_text::substr($p['autorid'], 0, 64),
            'autortype' => $p['autortype'] === 'docente' ? 'docente' : 'personal',
            'autorname' => \core_text::substr($p['autorname'], 0, 255),
            'deleted' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
        return ['id' => (int)$id];
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure(['id' => new external_value(PARAM_INT, 'id del material')]);
    }
}
