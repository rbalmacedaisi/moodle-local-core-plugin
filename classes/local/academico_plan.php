<?php
// A295 (Ramiro, 16-dic-2026): TI agrega y quita materias del plan de estudios desde la v332.
// La materia vive en tres lugares de Moodle y los tres se cambian juntos, en una transacción:
//   gmk_academico_materia (catálogo v332)  ·  local_learning_courses (plan de aprendizaje, lo que usan la
//   planificación de horarios y la demanda)  ·  gmk_course_progre (avance de cada alumno del plan).
//
// Agregar: reusa el curso si ya existe (shortname «PROG CODE» o el curso que la materia tenía), si no lo crea en la
// categoría de los cursos del plan; lo pone en el cuatrimestre k del plan y crea en lote el avance de los alumnos del plan
// para ese curso (lo mismo que create_learningplan_user_progress: Disponible en el 1.er cuatrimestre, No disponible en los
// demás) y la relación con los cursos del periodo. Desde S327a eso lo hace la tarea ad hoc academico_plan_completar
// (la materia queda en el catálogo al instante). No se llama a save_learning_course de local_sc_learningplans porque además matricula a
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
        // generalexceptionmessage («Error: {$a}») lleva el motivo en el mensaje del WS (con 'error' del plugin salía
        // «local_grupomakro_core/error», sin motivo).
        throw new \moodle_exception('generalexceptionmessage', 'error', '', $msg);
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
        self::periodo($planid, $k); // valida ya el cuatrimestre (rechazo con motivo)

        // S327a: con 1081 alumnos en TCP, crear el curso y el avance en la misma llamada pasaba los 120 s de PHP-FPM y la
        // transacción se deshacía (por eso el «repetido» no avisó). Ahora la materia queda en el catálogo AL INSTANTE
        // (el código repetido ya se ve) y el curso, el plan de aprendizaje y el avance de los alumnos los completa una
        // tarea ad hoc de Moodle (academico_plan_completar), idempotente, que se puede repetir sin duplicar nada.
        $curso = null;
        if ($previa && (int)$previa->courseid > 0) {
            $curso = $DB->get_record('course', ['id' => $previa->courseid], 'id');
        }
        if (!$curso) {
            $curso = $DB->get_record('course', ['shortname' => self::shortname($prog, $code)], 'id');
        }
        $datos = $d['datos'] ?? [];
        if (!is_array($datos)) {
            $datos = json_decode((string)$datos, true) ?: [];
        }
        $datos['moodle'] = 'pendiente';
        $fila = ['prog' => $prog, 'code' => $code, 'nombre' => $nombre, 'learningplanid' => $planid, 'courseid' => $curso ? (int)$curso->id : 0,
            'k' => $k, 'bim' => 0, 'tipo' => (string)($d['tipo'] ?? 'tecnica'), 'origen' => (string)($d['origen'] ?? 'meduca'),
            'hof' => null, 'pre' => '[]', 'datos' => $datos, 'activo' => 1];
        if ($previa) {
            $fila['id'] = (int)$previa->id;
        }
        $id = academico_store::guardar('gmk_academico_materia', $fila, $actor);
        $t = new \local_grupomakro_core\task\academico_plan_completar();
        $t->set_custom_data(['materiaid' => (int)$id, 'actor' => $actor]);
        $t->set_userid($actor ?: $USER->id);
        \core\task\manager::queue_adhoc_task($t, true);
        return ['id' => (int)$id, 'courseid' => $curso ? (int)$curso->id : 0, 'cursocreado' => false, 'learningcourseid' => 0,
            'alumnos' => 0, 'reactivada' => (bool)$previa, 'pendiente' => true];
    }

    public static function shortname(string $prog, string $code): string {
        return \core_text::strtoupper(preg_replace('/\s+/', ' ', "$prog $code"));
    }

    /**
     * Tarea ad hoc: curso (reusa o crea), fila del plan de aprendizaje, avance de los alumnos del plan y relación con los
     * cursos del periodo. Idempotente. Si la materia se quitó antes de que corra, no hace nada.
     */
    public static function completar(int $materiaid, int $actor): array {
        global $DB, $CFG, $USER;
        require_once($CFG->dirroot . '/course/lib.php');
        // Medición por paso (pedido de H0, S327a): sale en el registro de la tarea (mtrace) y en el resultado.
        $t0 = microtime(true); $tiempos = []; $marca = function ($paso) use (&$t0, &$tiempos) { $t = microtime(true); $tiempos[$paso] = round($t - $t0, 2); $t0 = $t; };
        $m = $DB->get_record('gmk_academico_materia', ['id' => $materiaid]);
        if (!$m || (int)$m->activo !== 1) {
            return ['omitida' => true];
        }
        $planid = (int)$m->learningplanid;
        $plan = $DB->get_record('local_learning_plans', ['id' => $planid], '*', MUST_EXIST);
        $periodo = self::periodo($planid, (int)$m->k);
        // Curso fuera de la transacción: si algo falla después, el reintento lo encuentra y no crea otro.
        $curso = (int)$m->courseid > 0 ? $DB->get_record('course', ['id' => $m->courseid]) : null;
        $sn = self::shortname($m->prog, $m->code);
        if (!$curso) {
            $curso = $DB->get_record('course', ['shortname' => $sn]);
        }
        $creado = false;
        if (!$curso) {
            $curso = create_course((object)['fullname' => \core_text::strtoupper($m->nombre), 'shortname' => $sn,
                'category' => self::categoria($planid), 'visible' => 1]);
            $creado = true;
        }
        $marca($creado ? 'crear_curso' : 'buscar_curso');
        $tx = $DB->start_delegated_transaction();
        $lpc = $DB->get_record('local_learning_courses', ['learningplanid' => $planid, 'courseid' => $curso->id]);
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
        }
        $marca('plan');
        $nuevos = self::avance($planid, $lpc, $curso, $periodo); // solo los que falten
        $marca('avance');
        self::relaciones((int)$lpc->id);
        $marca('relaciones');
        $datos = json_decode((string)$m->datos, true) ?: [];
        $alumnos = $DB->count_records('gmk_course_progre', ['learningplanid' => $planid, 'courseid' => $curso->id]);
        $datos['moodle'] = 'listo';
        $datos['moodleListo'] = ['fecha' => date('Y-m-d H:i'), 'alumnos' => $alumnos, 'cursoCreado' => $creado];
        academico_store::guardar('gmk_academico_materia', ['id' => (int)$m->id, 'courseid' => (int)$curso->id, 'datos' => $datos], $actor);
        $tx->allow_commit();
        $marca('guardar');
        return ['courseid' => (int)$curso->id, 'learningcourseid' => (int)$lpc->id, 'nuevos' => $nuevos, 'alumnos' => $alumnos,
            'cursocreado' => $creado, 'segundos' => $tiempos];
    }

    /** Igual que progress_manager::create_learningplan_user_progress, para un solo curso y en lote. */
    private static function avance(int $planid, $lpc, $curso, $periodo) {
        global $DB, $CFG;
        $rol = $DB->get_field('role', 'id', ['shortname' => 'student']);
        $primero = $DB->get_records('local_learning_periods', ['learningplanid' => $planid], 'id ASC', 'id', 0, 1);
        $primero = $primero ? (int)reset($primero)->id : 0;
        $ya = $DB->get_fieldset_select('gmk_course_progre', 'userid', 'learningplanid = ? AND courseid = ?', [$planid, $curso->id]);
        $ya = array_flip($ya);
        $usuarios = $DB->get_fieldset_sql('SELECT DISTINCT lu.userid FROM {local_learning_users} lu JOIN {user} u ON u.id = lu.userid
            WHERE lu.learningplanid = ? AND lu.userroleid = ? AND u.deleted = 0', [$planid, $rol]);
        $cf = [];
        try {
            foreach (\core_course\customfield\course_handler::create()->get_instance_data($curso->id) as $d) {
                $cf[$d->get_field()->get('shortname')] = $d->get_value();
            }
        } catch (\Throwable $e) { $cf = []; }
        $creditos = 0;
        try {
            require_once($CFG->dirroot . '/local/sc_learningplans/classes/local/credit_resolver.php');
            $creditos = (int)\local_sc_learningplans\local\credit_resolver::resolve($planid, (int)$curso->id);
        } catch (\Throwable $e) { $creditos = 0; }
        $pre = null;
        if (!empty($cf['pre'])) {
            $pre = json_encode(array_values(array_filter(array_map(function ($sn) use ($DB) {
                $c = $DB->get_record('course', ['shortname' => trim($sn)], 'id, fullname');
                return $c ? ['name' => $c->fullname, 'id' => $c->id] : null;
            }, explode(',', $cf['pre'])))));
        }
        $now = time(); $filas = [];
        foreach ($usuarios as $uid) {
            if (isset($ya[$uid])) { continue; }
            $o = (object)['userid' => $uid, 'learningplanid' => $planid, 'courseid' => $curso->id, 'coursename' => $curso->fullname,
                'periodid' => $periodo->id, 'periodname' => \core_text::substr((string)$periodo->name, 0, 64),
                'status' => ((int)$periodo->id === $primero) ? 1 : 0, 'credits' => $creditos, 'progress' => 0, 'grade' => 0,
                'timecreated' => $now, 'timemodified' => $now];
            if ($pre !== null) { $o->prerequisites = \core_text::substr($pre, 0, 64); }
            if (isset($cf['tc']) && $cf['tc'] !== '') { $o->tc = (int)$cf['tc']; }
            if (isset($cf['p']) && $cf['p'] !== '') { $o->practicalhours = $cf['p']; }
            if (isset($cf['t']) && $cf['t'] !== '') { $o->teoricalhours = $cf['t']; }
            $filas[] = $o;
        }
        if ($filas) { $DB->insert_records('gmk_course_progre', $filas); }
        return count($filas);
    }

    /**
     * Relación con los cursos del mismo periodo (local_learningplan_rel_cours, en los dos sentidos), en lote.
     * S335: relate_course_with_current_period_courses → add_course_relations de local_sc_learningplans, además de las
     * relaciones, vuelve a matricular a TODOS los usuarios del plan (enrol_user_in_learningplan_courses: matrícula en
     * cursos y currentperiodid/waitingperiod de local_learning_users): 99 s con 1081 alumnos, 2162 avisos de PHP y,
     * sobre todo, cambios de matrícula que la v332 no pidió (también a retirados, contra 5.13c). Aquí solo las relaciones.
     */
    private static function relaciones(int $lpcid) {
        global $DB, $USER;
        $periodid = $DB->get_field('local_learning_courses', 'periodid', ['id' => $lpcid]);
        if (!$periodid) { return 0; }
        $otros = $DB->get_fieldset_select('local_learning_courses', 'id', 'periodid = ? AND id <> ?', [$periodid, $lpcid]);
        if (!$otros) { return 0; }
        $ya = [];
        foreach ($DB->get_records_select('local_learningplan_rel_cours', 'origin_record_id = ? OR destination_record_id = ?', [$lpcid, $lpcid],
                '', 'id, origin_record_id, destination_record_id') as $r) {
            $ya[$r->origin_record_id . '>' . $r->destination_record_id] = true;
        }
        $now = time(); $filas = [];
        foreach ($otros as $o) {
            foreach ([[$lpcid, $o], [$o, $lpcid]] as [$de, $a]) {
                if (isset($ya["$de>$a"])) { continue; }
                $filas[] = (object)['origin_record_id' => $de, 'destination_record_id' => $a, 'usermodified' => $USER->id,
                    'timecreated' => $now, 'timemodified' => $now];
            }
        }
        if ($filas) { $DB->insert_records('local_learningplan_rel_cours', $filas); }
        return count($filas);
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
