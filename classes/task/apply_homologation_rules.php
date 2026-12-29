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
 * Aplica solas las reglas del Gestor de homologaciones: cuando el estudiante aprueba la asignatura del plan de origen
 * (Curso de Buceo), la del plan de destino (Soldadura) queda homologada con esa nota. Se apaga con la propia regla
 * (inactiva) o deshabilitando la tarea.
 *
 * @package    local_grupomakro_core
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_grupomakro_core\task;

use local_grupomakro_core\local\homologation_engine;

defined('MOODLE_INTERNAL') || die();

class apply_homologation_rules extends \core\task\scheduled_task {

    public function get_name() {
        return get_string('task_apply_homologation_rules', 'local_grupomakro_core');
    }

    public function execute() {
        $res = homologation_engine::apply_automatic();
        foreach ($res['results'] as $r) {
            mtrace("  usuario {$r['userid']} · {$r['dest_coursename']} · {$r['grade']} · {$r['status']} {$r['message']}");
        }
        mtrace("apply_homologation_rules: {$res['applied']} homologadas, {$res['errors']} con error, {$res['summary']['students_scanned']} revisadas");
    }
}
