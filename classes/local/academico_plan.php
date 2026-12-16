<?php
// A295 (Ramiro, 16-dic-2026): TI agrega y quita materias del plan de estudios desde la v332.
// La materia vive en tres lugares de Moodle y los tres se cambian juntos, en una transacción:
//   gmk_academico_materia (catálogo v332)  ·  local_learning_courses (plan de aprendizaje, lo que usan la
//   planificación de horarios y la demanda)  ·  gmk_course_progre (avance de cada alumno del plan).
//
// Agregar: reusa el curso si ya existe (shortname «PROG CODE» o el curso que la materia tenía), si no lo crea en la
// categoría de los cursos del plan; lo pone en el cuatrimestre k del plan y dispara learningplancourse_added, con lo que
// el observador de este plugin crea el avance de los alumnos del plan (Disponible en el 1.er cuatrimestre, No
// disponible en los demás). No se llama a save_learning_course de local_sc_learningplans porque además matricula a
// todos los alumnos del plan en sus cursos (también a retirados y suspendidos, contra 5.13c) y manda un correo masivo:
// en el ISI la matrícula en el curso la hace el grupo (gmk_class), no el plan.
//
// Quitar: no se quita si es prerrequisito de otra materia (regla v332), si tiene grupos abiertos o alumnos cursándola o
// en reválida. Se borra el avance que nunca se usó (sin nota, sin clase, sin homologación, No disponible/Disponible);
// el historial (aprobada, reprobada, completada, homologada, con nota) se conserva y sigue en el récord. El curso de
// Moodle no se borra (sus notas y contenido quedan). La materia queda inactiva (activo = 0); agregarla otra vez con el
// mismo código la reactiva.
namespace local_grupomakro_core\local;

defined('MOODLE_INTERNAL') || die();

class academico_plan {
    const SIN_USO = [0, 1];          // No disponible, Disponible
    const EN_CURSO = [2, 6, 7];      // Cursando, Pendiente de reválida, Revalidando

    private static function error(string $msg) {
        throw new \moodle_exception('error', 'local_grupomakro_core', '', null, $msg);
    }

    /** Periodo del plan para el cuatrimestre k (por el número del nombre: «Cuatrimestre 2», «C2», «II» no). */
    public static function periodo(int $planid, int $k) {
        global $DB;
        $ps = $DB->get_records('local_learning_periods', ['learningplanid' => $planid], 'id ASC', 'id, name');
        foreach ($ps as $p) {
            if (preg_match('/\d+/', (string)$p->name, $m) && (int)$m[0] === $k) {
                return $p;
            }
        }
        if (count($ps) === 1 && $k <= 1) {
            return reset($ps);
        }
        self::error("El plan de Moodle no tiene el cuatrimestre $k (tiene: " .
            (implode(', ', array_map(function($p) { return $p->name; }, $ps)) ?: 'ninguno') . ')');
    }

    /** Categoría más usada por los cursos del plan (ahí va un curso nuevo). */
    private static function categoria(int $planid): int {
        global $DB;
        $r = $DB->get_records_sql('SELECT c.category, COUNT(1) AS n FROM {local_learning_courses} lpc
            JOIN {course} c ON c.id = lpc.courseid WHERE lpc.learningplanid = ? GROUP BY c.category ORDER BY n DESC', [$planid], 0, 1);
        $r = reset($r);
        if (!$r) {
            self::error('El plan no tiene cursos: no se sabe en qué categoría crear el curso nuevo');
        }
        return (int)$r->category;
    }

    public static function agregar(array $d, int $actor): array {
        global $DB, $CFG, $USER;
        require_once($CFG->dirroot . '/course/lib.php');
        $prog = trim((string)($d['prog'] ?? ''));
        $code = trim((string)($d['code'] ?? ''));
        $nombre = trim((string)($d['nombre'] ?? ''));
        $k = (int)($d['k'] ?? 0);
        $planid = (int)($d['learningplanid'] ?? 0);
        if ($prog === '' || $code === '' || $nombre === '') {
            self::error('Escribe el código y el nombre de la materia');
        }
        if (\core_text::strlen($code) > 32 || \core_text::strlen($nombre) > 255) {
            self::error('Código o nombre demasiado largo');
        }
        if ($k < 1) {
            self::error('Indica el cuatrimestre (1 o más)');
        }
        $plan = $DB->get_record('local_learning_plans', ['id' => $planid]);
        if (!$plan) {
            self::error("La carrera $prog no tiene plan de aprendizaje en Moodle");
        }
        $previa = $DB->get_record('gmk_academico_materia', ['prog' => $prog, 'code' => $code]);
        if ($previa && (int)$previa->activo === 1) {
            self::error("Ya hay una materia con el código $code en $prog");
        }
        $periodo = self::periodo($planid, $k);

        $tx = $DB->start_delegated_transaction();
        // Curso: el que la materia ya tenía, uno con el shortname «PROG CODE», o uno nuevo.
        $curso = null;
        if ($previa && (int)$previa->courseid > 0) {
            $curso = $DB->get_record('course', ['id' => $previa->courseid]);
        }
        $sn = \core_text::strtoupper(preg_replace('/\s+/', ' ', "$prog $code"));
        if (!$curso) {
            $curso = $DB->get_record('course', ['shortname' => $sn]);
        }
        $creado = false;
        if (!$curso) {
            $curso = create_course((object)['fullname' => \core_text::strtoupper($nombre), 'shortname' => $sn,
                'category' => self::categoria($planid), 'visible' => 1]);
            $creado = true;
        }
        // Plan de aprendizaje.
        $lpc = $DB->get_record('local_learning_courses', ['learningplanid' => $planid, 'courseid' => $curso->id]);
        $nuevoEnPlan = false;
        if (!$lpc) {
            $pos = $DB->count_records('local_learning_courses', ['learningplanid' => $planid, 'isrequired' => 1, 'periodid' => $periodo->id]) + 1;
            $now = time();
            $lpc = (object)['learningplanid' => $planid, 'courseid' => $curso->id, 'isrequired' => 1, 'position' => $pos,
                'credits' => 0, 'periodid' => $periodo->id, 'subperiodid' => 0, 'usermodified' => $USER->id,
                'timecreated' => $now, 'timemodified' => $now];
            $lpc->id = $DB->insert_record('local_learning_courses', $lpc);
            $plan->coursecount = (int)$plan->coursecount + 1;
            $plan->timemodified = $now;
            $plan->usermodified = $USER->id;
            $DB->update_record('local_learning_plans', $plan);
            $nuevoEnPlan = true;
        }
        // Catálogo v332.
        $datos = $d['datos'] ?? [];
        if (!is_array($datos)) {
            $datos = json_decode((string)$datos, true) ?: [];
        }
        $fila = ['prog' => $prog, 'code' => $code, 'nombre' => $nombre, 'learningplanid' => $planid, 'courseid' => (int)$curso->id,
            'k' => $k, 'bim' => 0, 'tipo' => (string)($d['tipo'] ?? 'tecnica'), 'origen' => (string)($d['origen'] ?? 'meduca'),
            'hof' => null, 'pre' => '[]', 'datos' => $datos, 'activo' => 1];
        if ($previa) {
            $fila['id'] = (int)$previa->id;
        }
        $id = academico_store::guardar('gmk_academico_materia', $fila, $actor);
        $tx->allow_commit();

        // Avance de los alumnos del plan: el observador de learningplancourse_added (fuera de la transacción).
        if ($nuevoEnPlan) {
            \local_sc_learningplans\event\learningplancourse_added::create([
                'context' => \context_system::instance(), 'objectid' => $curso->id,
                'other' => ['learningPlanId' => $planid, 'required' => 1, 'learningCourseId' => $lpc->id],
            ])->trigger();
        }
        $alumnos = $DB->count_records('gmk_course_progre', ['learningplanid' => $planid, 'courseid' => $curso->id]);
        return ['id' => (int)$id, 'courseid' => (int)$curso->id, 'cursocreado' => $creado, 'learningcourseid' => (int)$lpc->id,
            'alumnos' => $alumnos, 'reactivada' => (bool)$previa];
    }

    public static function quitar(int $id, int $actor, string $quien = ''): array {
        global $DB;
        $m = $DB->get_record('gmk_academico_materia', ['id' => $id]);
        if (!$m || (int)$m->activo !== 1) {
            self::error('La materia no está en el plan');
        }
        foreach ($DB->get_records('gmk_academico_materia', ['prog' => $m->prog, 'activo' => 1]) as $o) {
            $pre = json_decode((string)$o->pre, true) ?: [];
            if ((int)$o->id !== (int)$m->id && in_array($m->code, array_map('strval', $pre), true)) {
                self::error("No se puede quitar: es prerrequisito de {$o->code}");
            }
        }
        $planid = (int)$m->learningplanid;
        $cid = (int)$m->courseid;
        if ($planid && $cid) {
            $abiertos = $DB->count_records_select('gmk_class', 'corecourseid = ? AND learningplanid = ? AND closed = 0', [$cid, $planid]);
            if ($abiertos) {
                self::error("No se puede quitar: tiene $abiertos grupo(s) abierto(s). Ciérralos o sácalos de la planificación primero");
            }
            list($in, $p) = $DB->get_in_or_equal(self::EN_CURSO);
            $cursando = $DB->count_records_select('gmk_course_progre', "learningplanid = ? AND courseid = ? AND status $in", array_merge([$planid, $cid], $p));
            if ($cursando) {
                self::error("No se puede quitar: $cursando alumno(s) la están cursando o en reválida");
            }
        }
        $tx = $DB->start_delegated_transaction();
        $borrados = 0; $conservados = 0;
        if ($planid && $cid) {
            list($in, $p) = $DB->get_in_or_equal(self::SIN_USO);
            $sinUso = "learningplanid = ? AND courseid = ? AND status $in AND grade = 0 AND COALESCE(classid, 0) = 0
                AND COALESCE(homologation_type, '') = ''";
            $par = array_merge([$planid, $cid], $p);
            $borrados = $DB->count_records_select('gmk_course_progre', $sinUso, $par);
            $DB->delete_records_select('gmk_course_progre', $sinUso, $par);
            $conservados = $DB->count_records('gmk_course_progre', ['learningplanid' => $planid, 'courseid' => $cid]);
            // Igual que delete_learning_course de local_sc_learningplans: fila del plan, posiciones y relaciones.
            $lpc = $DB->get_record('local_learning_courses', ['learningplanid' => $planid, 'courseid' => $cid]);
            if ($lpc) {
                $DB->delete_records('local_learning_courses', ['id' => $lpc->id]);
                if ((int)$lpc->isrequired) {
                    $DB->execute('UPDATE {local_learning_courses} SET position = position - 1 WHERE learningplanid = ? AND isrequired = 1
                        AND position > ? AND periodid = ?', [$planid, $lpc->position, $lpc->periodid]);
                    $plan = $DB->get_record('local_learning_plans', ['id' => $planid]);
                    if ($plan) {
                        $plan->coursecount = max(0, (int)$plan->coursecount - 1);
                        $plan->timemodified = time();
                        $DB->update_record('local_learning_plans', $plan);
                    }
                }
                $DB->delete_records('local_learningplan_rel_cours', ['origin_record_id' => $lpc->id]);
                $DB->delete_records('local_learningplan_rel_cours', ['destination_record_id' => $lpc->id]);
            }
        }
        $datos = json_decode((string)$m->datos, true) ?: [];
        $datos['quitada'] = ['por' => $quien, 'fecha' => date('Y-m-d'), 'avanceBorrado' => $borrados, 'historialConservado' => $conservados];
        academico_store::guardar('gmk_academico_materia', ['id' => (int)$m->id, 'activo' => 0, 'datos' => $datos], $actor);
        $tx->allow_commit();
        return ['ok' => true, 'borrados' => $borrados, 'conservados' => $conservados];
    }
}
