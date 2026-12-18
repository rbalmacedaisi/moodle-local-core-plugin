<?php
// This file is part of local_grupomakro_core. Aula virtual v332 (hilo H7).
//
// Módulos de contenido (doc 86 §5.11): los 46 módulos de la v332 entran como
// borradores. Docente redacta → «enviado» → Académico aprueba (se publica al
// alumno y sus preguntas pasan al banco de Moodle) o devuelve con nota. El
// autor se conserva y recibe el aviso. Toda materia debe tener módulo: las
// evaluaciones «del banco» salen de aquí.

namespace local_grupomakro_core\aula;

defined('MOODLE_INTERNAL') || die();

class modulos {

    /** Carga los módulos de la v332 que falten (idempotente). */
    public static function sembrar(?string $archivo = null): int {
        global $DB, $CFG;
        $archivo = $archivo ?: $CFG->dirroot . '/local/grupomakro_core/db/aula_modulos_v332.json';
        if (!is_readable($archivo)) {
            return 0;
        }
        $defs = json_decode(file_get_contents($archivo), true) ?: [];
        $n = 0;
        $ahora = time();
        foreach ($defs as $clave => $d) {
            if ($DB->record_exists('gmk_aula_modulo', ['clave' => $clave])) {
                continue;
            }
            $DB->insert_record('gmk_aula_modulo', (object)[
                'clave' => $clave, 'prog' => (string)($d['prog'] ?? ''), 'matcode' => (string)($d['matCode'] ?? ''),
                'classno' => (int)($d['classNo'] ?? 1),
                'titulo' => \core_text::substr((string)($d['title'] ?? $d['moduleName'] ?? $clave), 0, 255),
                'definicion' => json_encode($d, JSON_UNESCAPED_UNICODE), 'edicion' => null,
                'estado' => 'borrador', 'autorid' => 0, 'porid' => 0, 'nota' => '', 'avisovisto' => 1,
                'corecourseid' => 0, 'qcategoryid' => 0, 'timecreated' => $ahora, 'timemodified' => $ahora,
            ]);
            $n++;
        }
        return $n;
    }

    /**
     * Importa módulos en lote (CLI aula_importar_modulos.php). $defs = [clave => definición ACAD_MOD_DEF].
     * - Clave: hasta 40 caracteres, letras/números/guiones (p. ej. TCP-MET-1).
     * - Nuevos: se crean en $estado ('borrador' o 'enviado' = por aprobar).
     * - Existentes: solo con $actualizar y si siguen en borrador/enviado y sin redacción del docente;
     *   nunca se pisa un módulo aprobado o devuelto.
     * - $cursos = [clave => courseid] vincula el curso de Moodle (necesario para aprobar).
     * @return array ['creados'=>[], 'actualizados'=>[], 'omitidos'=>[clave=>motivo], 'errores'=>[clave=>motivo], 'sinCurso'=>[claves]]
     */
    public static function importar(array $defs, string $estado = 'enviado', bool $actualizar = false,
            array $cursos = [], int $porid = 0, bool $simular = false): array {
        global $DB;
        if (!in_array($estado, ['borrador', 'enviado'], true)) {
            throw new \coding_exception('Estado de importación inválido: ' . $estado);
        }
        $r = ['creados' => [], 'actualizados' => [], 'omitidos' => [], 'errores' => [], 'sinCurso' => []];
        $ahora = time();
        foreach ($defs as $clave => $d) {
            $clave = (string)$clave;
            if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,39}$/', $clave)) {
                $r['errores'][$clave] = 'clave inválida';
                continue;
            }
            if (!is_array($d) || empty($d['blocks']) || !isset($d['test']) || !is_array($d['test'])) {
                $r['errores'][$clave] = 'definición incompleta (faltan blocks o test)';
                continue;
            }
            foreach ($d['test'] as $i => $t) {
                if (!empty($t['options']) && (!isset($t['answer']) || !isset($t['options'][(int)$t['answer']]))) {
                    $r['errores'][$clave] = 'pregunta ' . ($i + 1) . ' sin respuesta correcta válida';
                    continue 2;
                }
            }
            // Curso por clave completa (TCP-DP-1) o por materia sin el número de clase (TCP-DP).
            $curso = (int)($cursos[$clave] ?? $cursos[preg_replace('/-\d+$/', '', $clave)] ?? 0);
            if ($curso && !$DB->record_exists('course', ['id' => $curso])) {
                $r['errores'][$clave] = 'el curso ' . $curso . ' no existe';
                continue;
            }
            $fila = [
                'prog' => \core_text::substr((string)($d['prog'] ?? ''), 0, 20),
                'matcode' => \core_text::substr((string)($d['matCode'] ?? ''), 0, 40),
                'classno' => (int)($d['classNo'] ?? 1),
                'titulo' => \core_text::substr((string)($d['title'] ?? $d['moduleName'] ?? $clave), 0, 255),
                'definicion' => json_encode($d, JSON_UNESCAPED_UNICODE),
                'timemodified' => $ahora,
            ];
            $previo = $DB->get_record('gmk_aula_modulo', ['clave' => $clave]);
            if ($previo) {
                if (!$actualizar) {
                    $r['omitidos'][$clave] = 'ya existe';
                    continue;
                }
                if (!in_array($previo->estado, ['borrador', 'enviado'], true) || !empty($previo->edicion)) {
                    $r['omitidos'][$clave] = 'en estado ' . $previo->estado . (empty($previo->edicion) ? '' : ' con redacción del docente');
                    continue;
                }
                if (!$curso && empty($previo->corecourseid)) {
                    $r['sinCurso'][] = $clave;
                }
                if (!$simular) {
                    $upd = (object)($fila + ['id' => $previo->id, 'estado' => $estado]);
                    if ($curso) {
                        $upd->corecourseid = $curso;
                    }
                    $DB->update_record('gmk_aula_modulo', $upd);
                    self::log((int)$previo->id, 'importado', $porid, 'actualizado');
                }
                $r['actualizados'][] = $clave;
                continue;
            }
            if (!$curso) {
                $r['sinCurso'][] = $clave;
            }
            if (!$simular) {
                $id = $DB->insert_record('gmk_aula_modulo', (object)($fila + [
                    'clave' => $clave, 'edicion' => null, 'estado' => $estado, 'autorid' => 0, 'porid' => $porid,
                    'nota' => '', 'avisovisto' => 1, 'corecourseid' => $curso, 'qcategoryid' => 0, 'timecreated' => $ahora,
                ]));
                self::log((int)$id, 'importado', $porid, $estado);
            }
            $r['creados'][] = $clave;
        }
        return $r;
    }

    private static function registro(string $clave): \stdClass {
        global $DB;
        $m = $DB->get_record('gmk_aula_modulo', ['clave' => $clave]);
        if (!$m) {
            throw new regla_exception('modulo', 'El módulo no existe');
        }
        return $m;
    }

    /** acadModDef: la definición con la edición del docente encima. */
    public static function definicion(\stdClass $m): array {
        $d = json_decode((string)$m->definicion, true) ?: [];
        $e = $m->edicion ? (json_decode((string)$m->edicion, true) ?: []) : [];
        return array_merge($d, $e);
    }

    public static function es_docente(actor $a): bool {
        global $DB;
        if ($a->rol === 'docente') {
            return true;
        }
        return $DB->record_exists_select('gmk_class', 'instructorid = :u1 OR supportinstructorid = :u2',
            ['u1' => $a->userid, 'u2' => $a->userid]);
    }

    private static function es_academico(actor $a): bool {
        return $a->rol === 'academico';
    }

    private static function resumen(\stdClass $m): array {
        global $DB;
        $d = self::definicion($m);
        return [
            'clave' => $m->clave, 'titulo' => $m->titulo, 'prog' => $m->prog, 'materia' => $m->matcode,
            'clase' => (int)$m->classno, 'estado' => $m->estado,
            'autor' => $m->autorid ? base::nombre_usuario((int)$m->autorid) : '',
            'por' => self::nombre_por($m),
            'ts' => (int)$m->timemodified, 'nota' => (string)$m->nota,
            'cursoId' => (int)$m->corecourseid,
            'preguntas' => count($d['test'] ?? []),
            'enBanco' => $DB->count_records('gmk_aula_pregunta', ['moduloid' => $m->id, 'tipo' => 'mc']),
        ];
    }

    /** Lista. El alumno solo ve módulos aprobados de los cursos donde está inscrito. */
    public static function listar(actor $a, array $f = []): array {
        global $DB;
        $where = [];
        $p = [];
        foreach (['prog' => 'prog', 'materia' => 'matcode', 'estado' => 'estado'] as $k => $col) {
            if (!empty($f[$k])) {
                $where[] = "$col = :$k";
                $p[$k] = $f[$k];
            }
        }
        if (!empty($f['cursoId'])) {
            $where[] = 'corecourseid = :curso';
            $p['curso'] = (int)$f['cursoId'];
        }
        if (self::es_docente($a) && !self::es_academico($a) && !$a->supervisa()) {
            // El docente ve los módulos de las materias que dicta (curso y carrera de sus grupos) y los que redactó.
            $clases = $DB->get_records_select('gmk_class', 'instructorid = :u1 OR supportinstructorid = :u2',
                ['u1' => $a->userid, 'u2' => $a->userid], '', 'id, corecourseid, learningplanid');
            $ors = ['autorid = :yo'];
            $p['yo'] = $a->userid;
            $i = 0;
            foreach ($clases as $c) {
                if (!(int)$c->corecourseid) {
                    continue;
                }
                $cond = "corecourseid = :dc$i";
                $p["dc$i"] = (int)$c->corecourseid;
                $progs = self::progs_de_plan((int)$c->learningplanid);
                if ($progs) {
                    [$inp, $pinp] = $DB->get_in_or_equal($progs, SQL_PARAMS_NAMED, "dp{$i}_");
                    $cond .= " AND prog $inp";
                    $p += $pinp;
                }
                $ors[] = "($cond)";
                $i++;
            }
            $where[] = '(' . implode(' OR ', $ors) . ')';
        } else if (!self::es_docente($a) && !self::es_academico($a) && !$a->supervisa()) {
            $cursos = array_keys(enrol_get_users_courses($a->userid, true, 'id'));
            if (!$cursos) {
                return [];
            }
            [$in, $pin] = $DB->get_in_or_equal($cursos, SQL_PARAMS_NAMED, 'c');
            $where[] = "estado = 'aprobado' AND corecourseid $in";
            $p += $pin;
            // En un curso compartido entre carreras, el alumno ve los módulos de la suya.
            $progs = self::progs_del_alumno($a->userid);
            if ($progs) {
                [$inp, $pinp] = $DB->get_in_or_equal($progs, SQL_PARAMS_NAMED, 'pg');
                $where[] = "prog $inp";
                $p += $pinp;
            }
        }
        $rs = $DB->get_records_select('gmk_aula_modulo', $where ? implode(' AND ', $where) : '', $p, 'prog, matcode, classno, clave');
        return array_values(array_map([self::class, 'resumen'], $rs));
    }

    /** Un módulo completo. Al alumno no se le envían las respuestas de la autoevaluación. */
    public static function obtener(actor $a, string $clave): array {
        $m = self::registro($clave);
        $staff = self::es_docente($a) || self::es_academico($a) || $a->supervisa();
        if (!$staff) {
            $cursos = array_keys(enrol_get_users_courses($a->userid, true, 'id'));
            if ($m->estado !== 'aprobado' || !in_array((int)$m->corecourseid, array_map('intval', $cursos), true)) {
                throw new regla_exception('modulo_no_publicado', 'Este módulo todavía no está publicado');
            }
        }
        $d = self::definicion($m);
        if (!$staff) {
            foreach ($d['test'] ?? [] as $i => $t) {
                unset($d['test'][$i]['answer']);
            }
        }
        return self::resumen($m) + ['definicion' => $d];
    }

    /** El docente guarda su redacción (solo en borrador o devuelto). */
    public static function guardar(actor $a, string $clave, array $edicion): array {
        global $DB;
        if (!self::es_docente($a)) {
            throw new regla_exception('modulo_permiso', 'Solo los docentes redactan módulos');
        }
        $m = self::registro($clave);
        if (!reglas::puede_editar_modulo($m->estado)) {
            throw new regla_exception('modulo_estado', 'El módulo está «' . $m->estado . '»: no se puede editar');
        }
        // Solo campos de contenido; la identidad del módulo (prog, materia, clase) no se toca.
        $permitidos = ['title', 'moduleName', 'greeting', 'purpose', 'description', 'temas', 'blocks', 'closing', 'test', 'refs',
            'competencias', 'keywords', 'indicators', 'quote', 'myth', 'mindmap'];
        $e = array_intersect_key($edicion, array_flip($permitidos));
        $DB->update_record('gmk_aula_modulo', (object)['id' => $m->id, 'edicion' => json_encode($e, JSON_UNESCAPED_UNICODE),
            'titulo' => \core_text::substr((string)($e['title'] ?? $m->titulo), 0, 255), 'timemodified' => time()]);
        self::log($m->id, 'editado', $a->userid, '');
        return ['ok' => true];
    }

    /** enviar (docente) · aprobar / devolver (Académico). */
    public static function cambiar_estado(actor $a, string $clave, string $estado, string $nota = ''): array {
        global $DB;
        $m = self::registro($clave);
        reglas::validar_transicion_modulo($m->estado, $estado, $a->rol === 'academico' ? 'academico' : $a->rol,
            self::es_docente($a), $nota);
        $upd = (object)['id' => $m->id, 'estado' => $estado, 'porid' => $a->userid, 'pornombre' => $a->nombre, 'nota' => $nota,
            'timemodified' => time()];
        if ($estado === 'enviado') {
            $upd->autorid = $a->userid; // v331: el autor es quien lo envía y no se pisa después.
        }
        if ($estado === 'devuelto') {
            $upd->avisovisto = 0;
        }
        if ($estado === 'aprobado') {
            if (empty($m->corecourseid)) {
                throw new regla_exception('modulo_curso', 'Indica el curso de Moodle de la materia antes de aprobar');
            }
        }
        $DB->update_record('gmk_aula_modulo', $upd);
        self::log($m->id, $estado, $a->userid, $nota, $a->nombre);
        $r = ['ok' => true, 'estado' => $estado];
        if ($estado === 'aprobado') {
            $r['banco'] = self::sincronizar_banco(self::registro($clave), $a->userid);
        }
        return $r;
    }

    /** Académico vincula el módulo con el curso de Moodle de la materia. */
    public static function vincular_curso(actor $a, string $clave, int $courseid): array {
        global $DB;
        if (!self::es_academico($a)) {
            throw new regla_exception('modulo_permiso', 'Solo Académico vincula módulos con materias');
        }
        $m = self::registro($clave);
        if (!$DB->record_exists('course', ['id' => $courseid])) {
            throw new regla_exception('curso', 'El curso no existe en Moodle');
        }
        $DB->set_field('gmk_aula_modulo', 'corecourseid', $courseid, ['id' => $m->id]);
        self::log($m->id, 'vinculado:' . $courseid, $a->userid, '', $a->nombre);
        return ['ok' => true];
    }

    /** acadModAvisoHTML: módulos devueltos al autor. Marca el aviso como visto si se pide. */
    public static function avisos(actor $a, bool $marcarvisto = false): array {
        global $DB;
        $rs = $DB->get_records('gmk_aula_modulo', ['estado' => 'devuelto', 'autorid' => $a->userid]);
        $out = [];
        foreach ($rs as $m) {
            $out[] = ['clave' => $m->clave, 'titulo' => $m->titulo, 'por' => self::nombre_por($m),
                'ts' => (int)$m->timemodified, 'nota' => $m->nota, 'visto' => (bool)$m->avisovisto];
            if ($marcarvisto && !$m->avisovisto) {
                $DB->set_field('gmk_aula_modulo', 'avisovisto', 1, ['id' => $m->id]);
            }
        }
        return $out;
    }

    public static function historial(string $clave): array {
        global $DB;
        $m = self::registro($clave);
        $out = [];
        foreach ($DB->get_records('gmk_aula_modulo_log', ['moduloid' => $m->id], 'timecreated, id') as $l) {
            $por = $l->accion === 'importado' ? 'Importación ISI' : self::nombre_por($l);
            $out[] = ['accion' => $l->accion, 'por' => $por, 'nota' => $l->nota, 'ts' => (int)$l->timecreated];
        }
        return $out;
    }

    /** Quien actuó: el nombre de la v332 si lo trajo la API (personal sin usuario de Moodle); si no, el usuario de Moodle. */
    private static function nombre_por(\stdClass $r): string {
        if (!empty($r->pornombre)) {
            return (string)$r->pornombre;
        }
        return !empty($r->porid) ? base::nombre_usuario((int)$r->porid) : '';
    }

    private static function log(int $moduloid, string $accion, int $porid, string $nota, string $pornombre = ''): void {
        global $DB;
        $DB->insert_record('gmk_aula_modulo_log', (object)['moduloid' => $moduloid, 'accion' => $accion, 'porid' => $porid,
            'pornombre' => $pornombre,
            'nota' => $nota, 'timecreated' => time()]);
    }

    // ---------------------------------------------------------------- banco

    /** Categoría del banco del módulo en el contexto de sistema (sirve a cualquier curso). */
    private static function categoria(\stdClass $m): \stdClass {
        global $DB, $CFG;
        require_once($CFG->libdir . '/questionlib.php');
        if ($m->qcategoryid && ($c = $DB->get_record('question_categories', ['id' => $m->qcategoryid]))) {
            return $c;
        }
        $ctx = \context_system::instance();
        $top = question_get_top_category($ctx->id, true);
        $raiz = $DB->get_record('question_categories', ['contextid' => $ctx->id, 'parent' => $top->id, 'idnumber' => 'aula_isi']);
        if (!$raiz) {
            $raiz = (object)['name' => 'Aula ISI · Módulos de contenido', 'contextid' => $ctx->id, 'info' => '',
                'infoformat' => FORMAT_HTML, 'stamp' => make_unique_id_code(), 'parent' => $top->id, 'sortorder' => 999,
                'idnumber' => 'aula_isi'];
            $raiz->id = $DB->insert_record('question_categories', $raiz);
        }
        $c = (object)['name' => \core_text::substr($m->clave . ' · ' . $m->titulo, 0, 255), 'contextid' => $ctx->id, 'info' => '',
            'infoformat' => FORMAT_HTML, 'stamp' => make_unique_id_code(), 'parent' => $raiz->id, 'sortorder' => 999,
            'idnumber' => 'aula_mod_' . $m->id];
        $c->id = $DB->insert_record('question_categories', $c);
        $DB->set_field('gmk_aula_modulo', 'qcategoryid', $c->id, ['id' => $m->id]);
        return $c;
    }

    /**
     * Lleva la autoevaluación del módulo aprobado al banco de Moodle. Cada pregunta
     * se crea una vez por versión de su texto (hash); las ya usadas en evaluaciones no se tocan.
     */
    public static function sincronizar_banco(\stdClass $m, int $autorid): array {
        global $DB;
        $cat = self::categoria($m);
        $d = self::definicion($m);
        $creadas = 0;
        $iguales = 0;
        foreach (array_values($d['test'] ?? []) as $i => $t) {
            $esmc = !empty($t['options']) && count($t['options']) > 1 && isset($t['answer']);
            $hash = sha1(json_encode([$t['q'] ?? '', $t['options'] ?? [], $t['answer'] ?? null], JSON_UNESCAPED_UNICODE));
            $prev = $DB->get_record('gmk_aula_pregunta', ['moduloid' => $m->id, 'idx' => $i]);
            if ($prev && $prev->hash === $hash) {
                $iguales++;
                continue;
            }
            $qid = cuestionario::crear_pregunta($cat, [
                'q' => $t['q'] ?? '', 'options' => $esmc ? $t['options'] : null, 'answer' => $t['answer'] ?? null,
                'nombre' => $m->clave . ' · P' . ($i + 1),
            ], $autorid);
            $row = (object)['moduloid' => $m->id, 'idx' => $i, 'questionid' => $qid, 'tipo' => $esmc ? 'mc' : 'abierta',
                'hash' => $hash, 'timecreated' => time()];
            if ($prev) {
                $row->id = $prev->id;
                $DB->update_record('gmk_aula_pregunta', $row);
            } else {
                $DB->insert_record('gmk_aula_pregunta', $row);
            }
            $creadas++;
        }
        return ['creadas' => $creadas, 'sinCambio' => $iguales, 'categoriaId' => (int)$cat->id];
    }

    /** acadBancoPreguntas: preguntas de selección múltiple de los módulos aprobados de la materia del grupo. */
    public static function banco_de_clase(\stdClass $clase): array {
        global $DB;
        $sql = "SELECT p.questionid
                  FROM {gmk_aula_pregunta} p
                  JOIN {gmk_aula_modulo} m ON m.id = p.moduloid
                 WHERE m.estado = 'aprobado' AND m.corecourseid = :curso AND p.tipo = 'mc'";
        $par = ['curso' => (int)$clase->corecourseid];
        // Materia general compartida entre carreras: solo las preguntas de los módulos de la carrera del grupo.
        $progs = self::progs_de_plan((int)($clase->learningplanid ?? 0));
        if ($progs) {
            [$in, $pin] = $DB->get_in_or_equal($progs, SQL_PARAMS_NAMED, 'pg');
            $sql .= " AND m.prog $in";
            $par += $pin;
        }
        return array_map('intval', $DB->get_fieldset_sql($sql, $par));
    }

    /**
     * Carreras v332 (prog) de un plan de estudios de Moodle. Mapa en la configuración
     * local_grupomakro_core/aula_planes_prog = {"TCP": 2, "MEP": [6, 7]}; si no está, el mapa de H1.
     * Plan sin carrera conocida = [] (no se filtra).
     */
    public static function progs_de_plan(int $planid): array {
        if (!$planid) {
            return [];
        }
        $mapa = json_decode((string)get_config('local_grupomakro_core', 'aula_planes_prog'), true);
        if (!is_array($mapa) || !$mapa) {
            $mapa = self::PLANES_PROG;
        }
        $out = [];
        foreach ($mapa as $prog => $planes) {
            if (in_array($planid, array_map('intval', (array)$planes), true)) {
                $out[] = (string)$prog;
            }
        }
        return $out;
    }

    /** Mapa carrera v332 → plan de estudios de Moodle (H1 y isidb_pruebas, dic-2026; el plan 15 GMSMOEEH no es SMO). */
    const PLANES_PROG = ['TCP' => 2, 'SSA' => 3, 'LCI' => 4, 'MEP' => 6, 'SMO' => 7, 'AMB' => 12, 'BUC' => 14];

    /** Carreras de los grupos donde el usuario es alumno (para filtrar los módulos que ve). */
    public static function progs_del_alumno(int $userid): array {
        global $DB;
        $planes = $DB->get_fieldset_sql("SELECT DISTINCT c.learningplanid
                                           FROM {gmk_class} c
                                           JOIN {groups_members} gm ON gm.groupid = c.groupid
                                          WHERE gm.userid = :u", ['u' => $userid]);
        $out = [];
        foreach ($planes as $pl) {
            $out = array_merge($out, self::progs_de_plan((int)$pl));
        }
        return array_values(array_unique($out));
    }
}
