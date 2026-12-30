<?php
// This file is part of local_grupomakro_core. Aula virtual v332.
//
// Plan de tareas y evaluaciones de cada grupo a partir de los módulos aprobados (decisión de Ramiro, 28-dic-2026).
// Cada módulo aprobado da una tarea (su última actividad) y cada etapa 25/50/75/100 una evaluación con preguntas de los
// módulos vistos desde la etapa anterior. Las fechas salen de las sesiones reales del grupo y se mueven con ellas, salvo
// las que el docente cambió a mano (fija = 1).
//
// Un grupo entra solo si aún no ha dado su primera clase. El que ya empezó tiene su propia forma de evaluar: entra cuando
// su docente o Académico lo pide. La fila tipo «grupo» de gmk_aula_plan marca que entró. Una fila sin actividad (anulada
// o borrada en Moodle) nunca se vuelve a crear.

namespace local_grupomakro_core\aula;

defined('MOODLE_INTERNAL') || die();

class plan {

    /** Preguntas de cada evaluación (las que trae la autoevaluación de un módulo). */
    const PREGUNTAS = 10;

    /** Sesiones del grupo en orden: [['ini' => ts, 'fin' => ts], ...]. La de reválida no es una clase. */
    public static function sesiones(\stdClass $clase): array {
        global $DB;
        if (empty($clase->attendancemoduleid)) {
            return [];
        }
        $rev = array_key_exists('is_revalida', $DB->get_columns('attendance_sessions')) ? ' AND s.is_revalida = 0' : '';
        $rs = $DB->get_records_sql("SELECT s.id, s.sessdate, s.duration
                  FROM {attendance_sessions} s
                  JOIN {course_modules} cm ON cm.instance = s.attendanceid
                 WHERE cm.id = :cm AND (s.groupid = :g OR s.groupid = 0)$rev
              ORDER BY s.sessdate, s.id", ['cm' => (int)$clase->attendancemoduleid, 'g' => (int)$clase->groupid]);
        $out = [];
        foreach ($rs as $s) {
            $out[(int)$s->sessdate] = ['ini' => (int)$s->sessdate, 'fin' => (int)$s->sessdate + (int)$s->duration];
        }
        return array_values($out);
    }

    /** Un módulo por número de clase (curso y carrera del grupo); si hay dos para la misma clase, manda el aprobado. */
    private static function modulos(\stdClass $clase): array {
        global $DB;
        $where = 'corecourseid = :curso AND classno > 0';
        $p = ['curso' => (int)$clase->corecourseid];
        $progs = modulos::progs_de_plan((int)($clase->learningplanid ?? 0));
        if ($progs) {
            [$in, $pin] = $DB->get_in_or_equal($progs, SQL_PARAMS_NAMED, 'pg');
            $where .= " AND prog $in";
            $p += $pin;
        }
        $out = [];
        foreach ($DB->get_records_select('gmk_aula_modulo', $where, $p, 'classno, clave', 'id, clave, classno, titulo, estado') as $m) {
            $n = (int)$m->classno;
            if (!isset($out[$n]) || ($m->estado === 'aprobado' && $out[$n]->estado !== 'aprobado')) {
                $out[$n] = $m;
            }
        }
        return $out;
    }

    /**
     * Lo que le toca al grupo según sus módulos y sus sesiones.
     * tareas: [moduloid => [modulo, sesion, limite]]; evals: [etapa => [sesion, abre, cierra, modulos, completa]]
     */
    public static function calcular(array $sesiones, array $modulos): array {
        $r = ['tareas' => [], 'evals' => []];
        $n = count($sesiones);
        if (!$n || !$modulos) {
            return $r;
        }
        $total = max(array_keys($modulos));
        $porsesion = [];
        foreach ($modulos as $num => $m) {
            $s = reglas::sesion_de_modulo($num, $total, $n);
            $porsesion[$s][] = $m;
            if ($m->estado === 'aprobado') {
                $r['tareas'][(int)$m->id] = ['modulo' => $m, 'sesion' => $s, 'limite' => reglas::cierre_tras_sesion($sesiones, $s)];
            }
        }
        $antes = 0;
        foreach (reglas::etapas($n) as $e) {
            $ms = [];
            for ($s = $antes + 1; $s <= $e['tras']; $s++) {
                $ms = array_merge($ms, $porsesion[$s] ?? []);
            }
            $antes = max($antes, $e['tras']);
            $listos = array_values(array_filter($ms, fn($m) => $m->estado === 'aprobado'));
            if ($listos) {
                $r['evals'][$e['pct']] = ['sesion' => $e['tras'], 'abre' => $sesiones[$e['tras'] - 1]['fin'],
                    'cierra' => reglas::cierre_tras_sesion($sesiones, $e['tras']), 'modulos' => $listos,
                    'completa' => count($listos) === count($ms)];
            }
        }
        return $r;
    }

    private static function filas(int $classid): array {
        global $DB;
        $out = ['grupo' => [], 'tarea' => [], 'eval' => []];
        foreach ($DB->get_records('gmk_aula_plan', ['classid' => $classid]) as $f) {
            $out[$f->tipo][(int)$f->ref] = $f;
        }
        return $out;
    }

    private static function anotar(int $classid, string $tipo, int $ref, int $cmid = 0, int $sesion = 0): void {
        global $DB;
        $DB->insert_record('gmk_aula_plan', (object)['classid' => $classid, 'tipo' => $tipo, 'ref' => $ref, 'cmid' => $cmid,
            'sesion' => $sesion, 'fija' => 0, 'timecreated' => time(), 'timemodified' => time()]);
    }

    /** ¿El grupo puede tener plan? Abierto, publicado en Moodle y con lista de asistencia; los módulos por suficiencia no. */
    private static function apto(\stdClass $clase): bool {
        return empty($clase->closed) && !empty($clase->approved) && empty($clase->is_module) && !empty($clase->corecourseid)
            && !empty($clase->groupid) && !empty($clase->coursesectionid) && !empty($clase->attendancemoduleid);
    }

    /**
     * Pone el plan del grupo al día: crea lo que falta y mueve las fechas. Repetirlo no duplica nada.
     * @param int $hasta momento en que deja de crear (lo que falte lo hace la siguiente pasada); 0 = sin límite
     * @return array ['activo' => bool, 'creadas' => int, 'movidas' => int, 'faltan' => bool]
     */
    public static function sincronizar(int $classid, int $hasta = 0): array {
        global $DB;
        $r = ['activo' => false, 'creadas' => 0, 'movidas' => 0, 'faltan' => false];
        $clase = base::clase($classid);
        if (!self::apto($clase)) {
            return $r;
        }
        $candado = \core\lock\lock_config::get_lock_factory('local_grupomakro_core')->get_lock('aula_plan_' . $classid, 5);
        if (!$candado) {
            return ['faltan' => true] + $r;
        }
        try {
            $ses = self::sesiones($clase);
            $toca = self::calcular($ses, self::modulos($clase));
            $filas = self::filas($classid);
            $ahora = time();
            if (!$filas['grupo']) {
                if (!$toca['tareas'] || $ses[0]['ini'] <= $ahora) {
                    return $r;
                }
                self::anotar($classid, 'grupo', 0);
            }
            $r['activo'] = true;
            // Una fecha que ya pasó o es de hoy no se estrena ni se adelanta: dejaría al alumno sin plazo.
            $minimo = base::fin_del_dia(base::hoy_iso()) + 1;
            foreach ($toca['tareas'] as $mid => $t) {
                if (isset($filas['tarea'][$mid])) {
                    $r['movidas'] += self::mover_tarea($clase, $filas['tarea'][$mid], $t, $minimo);
                } else if ($t['limite'] >= $minimo) {
                    if ($hasta && time() >= $hasta) {
                        $r['faltan'] = true;
                        break;
                    }
                    $r['creadas'] += self::crear_tarea($clase, $t);
                }
            }
            foreach ($toca['evals'] as $etapa => $e) {
                if (isset($filas['eval'][$etapa])) {
                    $r['movidas'] += self::mover_eval($clase, $filas['eval'][$etapa], $e, $minimo);
                } else if ($e['cierra'] >= $minimo && ($e['completa'] || $e['abre'] - $ahora < DAYSECS)
                        && !$DB->record_exists('gmk_aula_eval', ['classid' => $classid, 'etapa' => $etapa])) {
                    // Con módulos de la etapa por aprobar se espera hasta la víspera. Si el docente ya hizo la suya, vale la suya.
                    if ($hasta && time() >= $hasta) {
                        $r['faltan'] = true;
                        break;
                    }
                    $r['creadas'] += self::crear_eval($clase, $etapa, $e);
                }
            }
            return $r;
        } finally {
            $candado->release();
        }
    }

    /** La tarea del módulo es su última actividad: la que aplica todo lo de la clase. */
    private static function crear_tarea(\stdClass $clase, array $t): int {
        global $DB;
        $m = $DB->get_record('gmk_aula_modulo', ['id' => $t['modulo']->id], '*', MUST_EXIST);
        $acts = array_values(array_filter(modulos::definicion($m)['blocks'] ?? [],
            fn($b) => ($b['t'] ?? '') === 'act' && trim((string)($b['text'] ?? '')) !== ''));
        if (!$acts) {
            return 0;
        }
        $act = end($acts);
        $nombre = trim(preg_replace('/^Actividad\s*\d*\s*[.:·-]?\s*/iu', '', (string)($act['title'] ?? $act['h'] ?? '')));
        $titulo = \core_text::substr('Clase ' . (int)$m->classno . ' · ' . ($nombre !== '' ? $nombre : $m->titulo), 0, 255);
        $desc = '<p>' . nl2br(s($act['text'])) . '</p><p>Actividad del módulo «' . s($m->titulo)
            . '». Aunque la trabajes en equipo, cada estudiante entrega la suya.</p>';
        $cmid = tarea::publicar($clase, $titulo, $t['limite'], $desc, 0, 0);
        self::sin_peso('assign', $cmid);
        self::anotar((int)$clase->id, 'tarea', (int)$m->id, $cmid, $t['sesion']);
        return 1;
    }

    private static function crear_eval(\stdClass $clase, int $etapa, array $e): int {
        global $DB;
        [$in, $p] = $DB->get_in_or_equal(array_map(fn($m) => (int)$m->id, $e['modulos']));
        $pool = array_map('intval', $DB->get_fieldset_select('gmk_aula_pregunta', 'questionid', "tipo = 'mc' AND moduloid $in", $p));
        if (!$pool) {
            return 0;
        }
        shuffle($pool);
        $r = cuestionario::publicar($clase, ['titulo' => 'Evaluación ' . $etapa . ' %', 'etapa' => $etapa, 'abre' => $e['abre'],
            'cierra' => $e['cierra'], 'minutos' => 0], array_slice($pool, 0, self::PREGUNTAS), [], 0);
        self::sin_peso('quiz', $r['cmid']);
        self::anotar((int)$clase->id, 'eval', $etapa, $r['cmid'], $e['sesion']);
        return 1;
    }

    /**
     * En una categoría ponderada Moodle le da peso 1 a cada actividad nueva y las ponderaciones del grupo dejarían de sumar
     * 100 (el cierre del grupo lo rechaza). La nota de la v332 no usa ese peso: promedia tareas y pruebas por su cuenta.
     */
    private static function sin_peso(string $mod, int $cmid): void {
        global $DB;
        $inst = (int)$DB->get_field('course_modules', 'instance', ['id' => $cmid]);
        $DB->execute("UPDATE {grade_items} SET aggregationcoef = 0
             WHERE itemtype = 'mod' AND itemmodule = ? AND iteminstance = ?
               AND categoryid IN (SELECT id FROM {grade_categories} WHERE aggregation = 10)", [$mod, $inst]);
    }

    private static function cm(int $cmid, string $mod): ?\stdClass {
        return ($cmid ? get_coursemodule_from_id($mod, $cmid) : false) ?: null;
    }

    private static function mover_tarea(\stdClass $clase, \stdClass $f, array $t, int $minimo): int {
        global $DB;
        $cm = $f->fija ? null : self::cm((int)$f->cmid, 'assign');
        if (!$cm || $t['limite'] < $minimo || tarea::anulada((int)$f->cmid)
                || (int)$DB->get_field('assign', 'duedate', ['id' => $cm->instance]) === $t['limite']) {
            return 0;
        }
        self::fechar_tarea($clase, $cm, $t['limite']);
        self::tocar($f, ['sesion' => $t['sesion']]);
        return 1;
    }

    private static function mover_eval(\stdClass $clase, \stdClass $f, array $e, int $minimo): int {
        global $DB;
        $cm = $f->fija ? null : self::cm((int)$f->cmid, 'quiz');
        if (!$cm || $e['cierra'] < $minimo || $DB->record_exists('gmk_aula_eval', ['cmid' => $cm->id, 'estado' => 'cerrada'])) {
            return 0;
        }
        $q = $DB->get_record('quiz', ['id' => $cm->instance], 'id, timeopen, timeclose', MUST_EXIST);
        // Con intentos hechos solo se mueve el cierre: volver a cerrarla dejaría a medias a quien la está respondiendo.
        $abre = $DB->record_exists('quiz_attempts', ['quiz' => $q->id, 'preview' => 0]) ? (int)$q->timeopen : $e['abre'];
        if ((int)$q->timeopen === $abre && (int)$q->timeclose === $e['cierra']) {
            return 0;
        }
        self::fechar_eval($clase, $cm, ['timeopen' => $abre, 'timeclose' => $e['cierra']]);
        self::tocar($f, ['sesion' => $e['sesion']]);
        return 1;
    }

    private static function tocar(\stdClass $f, array $campos): void {
        global $DB;
        $DB->update_record('gmk_aula_plan', (object)(['id' => $f->id, 'timemodified' => time()] + $campos));
    }

    private static function fechar_tarea(\stdClass $clase, \stdClass $cm, int $limite): void {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/mod/assign/lib.php');
        $DB->update_record('assign', (object)['id' => $cm->instance, 'duedate' => $limite, 'cutoffdate' => $limite, 'timemodified' => time()]);
        // Calendario del alumno. Con el cm solo refresca esta tarea; sin él recorre las de todo el curso y falla si hay una huérfana.
        assign_refresh_events((int)$clase->corecourseid, (int)$cm->instance, $cm);
        base::refrescar_cm((int)$clase->corecourseid, (int)$cm->id);
    }

    private static function fechar_eval(\stdClass $clase, \stdClass $cm, array $campos): void {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/mod/quiz/lib.php');
        $DB->update_record('quiz', (object)(['id' => $cm->instance, 'timemodified' => time()] + $campos));
        quiz_refresh_events((int)$clase->corecourseid, (int)$cm->instance);
        base::refrescar_cm((int)$clase->corecourseid, (int)$cm->id);
    }

    // ---------------------------------------------------------------- docente y Académico

    private static function exigir_ajuste(\stdClass $clase, actor $a): void {
        if (!base::es_docente($clase, $a->userid) && $a->rol !== 'academico') {
            throw new regla_exception('no_es_tuyo', 'Solo el docente del grupo o Académico cambian el plan');
        }
    }

    /** Un grupo que ya empezó recibe lo que le falta por delante. */
    public static function activar(actor $a, int $classid): array {
        $clase = base::clase($classid);
        self::exigir_ajuste($clase, $a);
        $v = self::ver($a, $classid);
        if (!$v['puedeActivar']) {
            throw new regla_exception('plan', $v['activo'] ? 'Este grupo ya tiene sus tareas y evaluaciones automáticas'
                : 'Este grupo todavía no puede tenerlas: necesita sesiones por delante y módulos aprobados');
        }
        self::anotar($classid, 'grupo', 0);
        return self::sincronizar($classid, time() + 20); // el resto lo completa la tarea programada
    }

    /**
     * Cambia a mano la fecha de una tarea o evaluación del grupo; desde ahí el plan ya no la mueve.
     * $o = ['limite' => AAAA-MM-DD] (tarea) | ['abre' => AAAA-MM-DD|'', 'cierra' => AAAA-MM-DD, 'minutos' => int|null] (evaluación)
     */
    public static function ajustar(actor $a, int $classid, int $cmid, array $o): array {
        global $DB;
        $clase = base::clase($classid);
        self::exigir_ajuste($clase, $a);
        $cm = self::cm($cmid, 'assign') ?? self::cm($cmid, 'quiz');
        $delgrupo = $cm ? array_map(fn($c) => (int)$c->id, contenido::cms_de_clase($clase, $cm->modname)) : [];
        if (!in_array($cmid, $delgrupo, true)) {
            throw new regla_exception('actividad', 'La actividad no es de este grupo');
        }
        $fin = base::fin_del_dia((string)($o[$cm->modname === 'assign' ? 'limite' : 'cierra'] ?? ''));
        if ($fin < time()) {
            throw new regla_exception('fecha', 'La fecha ya pasó: elige hoy o una fecha futura');
        }
        if ($cm->modname === 'assign') {
            if (tarea::anulada($cmid)) {
                throw new regla_exception('tarea_anulada', 'Esta tarea fue anulada');
            }
            self::fechar_tarea($clase, $cm, $fin);
        } else {
            if ($DB->record_exists('gmk_aula_eval', ['cmid' => $cmid, 'estado' => 'cerrada'])) {
                throw new regla_exception('eval_cerrada', 'La evaluación está cerrada');
            }
            $q = $DB->get_record('quiz', ['id' => $cm->instance], 'id, timeopen', MUST_EXIST);
            $abre = (int)$q->timeopen;
            $pedida = (string)($o['abre'] ?? '');
            if ($pedida !== '' && $pedida !== ($abre ? userdate($abre, '%Y-%m-%d', 99, false) : '')) {
                $abre = base::fin_del_dia($pedida) - DAYSECS + 1;
                if ($abre > time() && $DB->record_exists('quiz_attempts', ['quiz' => $q->id, 'preview' => 0])) {
                    throw new regla_exception('eval_con_intentos', 'Ya hay estudiantes que la presentaron: solo puedes cambiar el cierre');
                }
            }
            if ($abre > $fin) {
                throw new regla_exception('fecha', 'La evaluación no puede cerrar antes de abrir');
            }
            $campos = ['timeopen' => $abre, 'timeclose' => $fin];
            if (isset($o['minutos'])) {
                $campos['timelimit'] = max(0, (int)$o['minutos']) * MINSECS;
            }
            self::fechar_eval($clase, $cm, $campos);
        }
        if ($f = $DB->get_record('gmk_aula_plan', ['classid' => $classid, 'cmid' => $cmid])) {
            self::tocar($f, ['fija' => 1]);
        }
        return ['ok' => true, 'cmid' => $cmid, 'fin' => $fin];
    }

    /** Estado del plan para el docente: si está activo, si puede activarlo y qué módulos faltan por aprobar. */
    public static function ver(actor $a, int $classid): array {
        $clase = base::clase($classid);
        base::exigir_ver_grupo($clase, $a);
        $ses = self::sesiones($clase);
        $mods = self::modulos($clase);
        $filas = self::filas($classid);
        $apto = self::apto($clase);
        $ahora = time();
        $activo = (bool)$filas['grupo'];
        $aprob = array_filter($mods, fn($m) => $m->estado === 'aprobado');
        $quedan = array_filter(self::calcular($ses, $mods)['tareas'], fn($t) => $t['limite'] > $ahora);
        return [
            'activo' => $activo, 'empezo' => $ses && $ses[0]['ini'] <= $ahora, 'sesiones' => count($ses),
            'modulos' => count($mods), 'aprobados' => count($aprob),
            'faltan' => array_values(array_map(fn($m) => (int)$m->classno, array_diff_key($mods, $aprob))),
            'puedeActivar' => $apto && !$activo && $quedan && $ses[0]['ini'] <= $ahora
                && (base::es_docente($clase, $a->userid) || $a->rol === 'academico'),
            'tareas' => count($filas['tarea']), 'evaluaciones' => count($filas['eval']),
        ];
    }

    /** Marca de origen para las listas de tareas y evaluaciones: null si la hizo el docente. */
    public static function origen(int $cmid): ?array {
        global $DB;
        $f = $DB->get_record('gmk_aula_plan', ['cmid' => $cmid], 'id, sesion, fija', IGNORE_MULTIPLE);
        return $f ? ['sesion' => (int)$f->sesion, 'fija' => (bool)$f->fija] : null;
    }

    /** Tarea programada: todos los grupos abiertos cuya materia tiene módulos aprobados. */
    public static function sincronizar_todos(int $segundos = 480): array {
        global $DB;
        $t = ['grupos' => 0, 'creadas' => 0, 'movidas' => 0, 'fallos' => 0, 'faltan' => 0];
        $hasta = time() + $segundos;
        $ids = $DB->get_fieldset_sql("SELECT c.id FROM {gmk_class} c
             WHERE c.closed = 0 AND c.approved = 1 AND c.groupid > 0 AND c.coursesectionid > 0 AND c.attendancemoduleid > 0
               AND EXISTS (SELECT 1 FROM {gmk_aula_modulo} m WHERE m.corecourseid = c.corecourseid AND m.estado = 'aprobado')
          ORDER BY c.initdate, c.id");
        foreach ($ids as $id) {
            try {
                $r = self::sincronizar((int)$id, $hasta);
                $t['grupos'] += (int)$r['activo'];
                $t['creadas'] += $r['creadas'];
                $t['movidas'] += $r['movidas'];
                $t['faltan'] += (int)$r['faltan'];
            } catch (\Throwable $e) {
                $t['fallos']++;
                mtrace('  grupo ' . $id . ': ' . $e->getMessage());
            }
        }
        return $t;
    }
}
