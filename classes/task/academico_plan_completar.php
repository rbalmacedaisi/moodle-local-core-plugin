<?php
// A295 (S327a) · Tarea ad hoc: completa en Moodle una materia que TI agregó al plan desde la v332 (curso, plan de
// aprendizaje, avance de los alumnos del plan y relación con los cursos del periodo). Idempotente: si se repite o falla
// a medias, el reintento no duplica nada. Si la materia se quitó antes de que corra, no hace nada.
namespace local_grupomakro_core\task;

use local_grupomakro_core\local\academico_plan;

defined('MOODLE_INTERNAL') || die();

class academico_plan_completar extends \core\task\adhoc_task {
    public function get_name() {
        return 'A295: completar en Moodle una materia agregada al plan desde la v332';
    }
    public function execute() {
        $d = (array)$this->get_custom_data();
        \core_php_time_limit::raise(0);
        $r = academico_plan::completar((int)($d['materiaid'] ?? 0), (int)($d['actor'] ?? 0));
        mtrace('academico_plan_completar ' . json_encode($r));
    }
}
