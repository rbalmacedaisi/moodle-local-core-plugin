<?php
// This file is part of local_grupomakro_core. Aula virtual v332.

namespace local_grupomakro_core\task;

defined('MOODLE_INTERNAL') || die();

/** Tareas y evaluaciones de cada grupo desde sus módulos aprobados; mueve sus fechas si se movió una clase. */
class aula_plan_grupos extends \core\task\scheduled_task {

    public function get_name() {
        return 'Aula: tareas y evaluaciones automáticas de los grupos';
    }

    public function execute() {
        $t = \local_grupomakro_core\aula\plan::sincronizar_todos();
        mtrace("  grupos con plan: {$t['grupos']}; creadas: {$t['creadas']}; fechas movidas: {$t['movidas']}; "
            . "a medias: {$t['faltan']}; con fallo: {$t['fallos']}");
    }
}
