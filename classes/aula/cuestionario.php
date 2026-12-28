<?php
// This file is part of local_grupomakro_core. Aula virtual v332 (hilo H7).
//
// Evaluaciones por etapa (doc 86 §5.7) sobre el motor de cuestionarios de
// Moodle (mod_quiz + question engine). Moodle guarda intentos y califica; las
// preguntas salen como DATOS y las dibuja la v332 (sin HTML de pantallas de Moodle).
// Reglas v332: preguntas del banco de módulos aprobados o propias; una
// presentación por alumno; no se responde cerrada; solo alumnos del grupo.

namespace local_grupomakro_core\aula;

defined('MOODLE_INTERNAL') || die();

class cuestionario {

    /** Tipos de pregunta que la v332 dibuja y responde. */
    const QTYPES = ['multichoice', 'truefalse', 'shortanswer', 'numerical', 'essay', 'match', 'gapselect', 'ddwtos', 'description'];

    private static function req(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        require_once($CFG->libdir . '/questionlib.php');
    }

    /** quiz (4.0) o mod_quiz\quiz_settings (4.2+). */
    private static function quizobj(int $quizid, int $userid) {
        if (class_exists('\mod_quiz\quiz_settings')) {
            return \mod_quiz\quiz_settings::create($quizid, $userid);
        }
        return \quiz::create($quizid, $userid);
    }

    /** quiz_attempt (4.0) o mod_quiz\quiz_attempt (4.2+). */
    private static function intentoobj(int $attemptid) {
        if (class_exists('\mod_quiz\quiz_attempt')) {
            return \mod_quiz\quiz_attempt::create($attemptid);
        }
        return \quiz_attempt::create($attemptid);
    }

    private static function recalcular_sumgrades(\stdClass $quiz): void {
        if (class_exists('\mod_quiz\grade_calculator')) {
            $calc = self::quizobj((int)$quiz->id, 0)->get_grade_calculator();
            $calc->recompute_quiz_sumgrades();
            $calc->recompute_all_final_grades();
        } else {
            quiz_update_sumgrades($quiz);
            quiz_update_all_final_grades($quiz);
        }
    }

    private static function meta(int $cmid): ?\stdClass {
        global $DB;
        return $DB->get_record('gmk_aula_eval', ['cmid' => $cmid]) ?: null;
    }

    private static function abierta(\stdClass $quiz, int $ahora): bool {
        if ((int)$quiz->timeopen > 0 && $ahora < (int)$quiz->timeopen) {
            return false;
        }
        return !((int)$quiz->timeclose > 0 && $ahora >= (int)$quiz->timeclose);
    }

    /** Publicada con fecha de apertura que aún no llega: el alumno la ve, pero no la puede presentar. */
    private static function por_abrir(\stdClass $quiz, int $ahora): bool {
        return (int)$quiz->timeopen > $ahora && !((int)$quiz->timeclose > 0 && $ahora >= (int)$quiz->timeclose);
    }

    // ---------------------------------------------------------------- banco

    /** Categoría de preguntas del aula en el curso (propias del docente). */
    private static function categoria_curso(int $courseid): \stdClass {
        $ctx = \context_course::instance($courseid);
        $cat = question_get_default_category($ctx->id);
        if (!$cat) {
            if (class_exists('\core_question\local\bank\question_edit_contexts')) {
                $ec = new \core_question\local\bank\question_edit_contexts($ctx);
            } else {
                $ec = new \question_edit_contexts($ctx);
            }
            question_make_default_categories($ec->all());
            $cat = question_get_default_category($ctx->id);
        }
        if (!$cat) {
            throw new regla_exception('moodle', 'No hay categoría de preguntas en el curso');
        }
        return $cat;
    }

    /**
     * Crea una pregunta en el banco de Moodle.
     * $p = ['q' => texto, 'options' => [..] | null, 'answer' => índice correcto, 'nombre' => opcional]
     * Con opciones → selección múltiple de única respuesta; sin opciones → pregunta abierta (ensayo).
     */
    /**
     * Valida una pregunta propia del docente y la normaliza. Tipos (campo «tipo»; si falta: con opciones = opcion, sin opciones = abierta):
     *  opcion    options [≥2] + answer (índice de la correcta)          → multichoice de una respuesta
     *  vf        answer true|false (o 1|0, «verdadero»|«falso»)          → truefalse
     *  corta     respuestas [≥1 textos aceptados] (sin distinguir mayúsculas) → shortanswer
     *  numerica  answer número + tolerancia (≥0, opcional)                → numerical
     *  emparejar pares [[izquierda, derecha], ...] (≥3)                    → match
     *  abierta   solo el texto; la califica el docente                     → essay
     * Devuelve ['tipo','texto', y los datos del tipo].
     */
    public static function validar_pregunta(array $p): array {
        $texto = trim((string)($p['q'] ?? ''));
        if ($texto === '') {
            throw new regla_exception('pregunta', 'Pregunta sin texto');
        }
        $corto = \core_text::substr($texto, 0, 60);
        $limpia = function($l) {
            return array_values(array_filter(array_map(function($x) {
                return trim((string)$x);
            }, (array)$l), function($x) {
                return $x !== '';
            }));
        };
        $opciones = $limpia($p['options'] ?? []);
        $tipo = (string)($p['tipo'] ?? '');
        if ($tipo === '') {
            $tipo = count($opciones) >= 2 ? 'opcion' : 'abierta';
        }
        $r = ['tipo' => $tipo, 'texto' => $texto];
        switch ($tipo) {
            case 'opcion':
                if (count($opciones) < 2) {
                    throw new regla_exception('pregunta', 'Escribe al menos 2 opciones en: ' . $corto);
                }
                $c = $p['answer'] ?? null;
                if (!is_numeric($c) || (int)$c < 0 || (int)$c >= count($opciones)) {
                    throw new regla_exception('pregunta', 'Marca la respuesta correcta de: ' . $corto);
                }
                return $r + ['opciones' => $opciones, 'correcta' => (int)$c];
            case 'vf':
                $c = $p['answer'] ?? null;
                if (is_string($c)) {
                    $c = \core_text::strtolower(trim($c));
                    $c = in_array($c, ['1', 'true', 'verdadero', 'v'], true) ? true : (in_array($c, ['0', 'false', 'falso', 'f'], true) ? false : null);
                } else if (is_int($c) || is_float($c)) {
                    $c = in_array((int)$c, [0, 1], true) ? (bool)$c : null;
                } else if (!is_bool($c)) {
                    $c = null;
                }
                if ($c === null) {
                    throw new regla_exception('pregunta', 'Marca si es verdadero o falso: ' . $corto);
                }
                return $r + ['correcta' => $c];
            case 'corta':
                $resp = $limpia($p['respuestas'] ?? []);
                if (!$resp) {
                    throw new regla_exception('pregunta', 'Escribe al menos una respuesta aceptada en: ' . $corto);
                }
                return $r + ['respuestas' => array_slice(array_values(array_unique($resp)), 0, 10)];
            case 'numerica':
                $n = $p['answer'] ?? null;
                $n = is_string($n) ? str_replace(',', '.', trim($n)) : $n;
                if (!is_numeric($n)) {
                    throw new regla_exception('pregunta', 'Escribe la respuesta numérica de: ' . $corto);
                }
                $t = $p['tolerancia'] ?? 0;
                $t = is_string($t) ? str_replace(',', '.', trim($t)) : $t;
                if ($t === '' || $t === null) {
                    $t = 0;
                }
                if (!is_numeric($t) || (float)$t < 0) {
                    throw new regla_exception('pregunta', 'La tolerancia debe ser un número de 0 en adelante en: ' . $corto);
                }
                return $r + ['numero' => (float)$n, 'tolerancia' => (float)$t];
            case 'emparejar':
                $pares = [];
                foreach ((array)($p['pares'] ?? []) as $par) {
                    $par = array_values((array)$par);
                    $izq = trim((string)($par[0] ?? ''));
                    $der = trim((string)($par[1] ?? ''));
                    if ($izq === '' && $der === '') {
                        continue;
                    }
                    if ($izq === '' || $der === '') {
                        throw new regla_exception('pregunta', 'Cada par necesita los dos lados en: ' . $corto);
                    }
                    $pares[] = [$izq, $der];
                }
                if (count($pares) < 3) {
                    throw new regla_exception('pregunta', 'Escribe al menos 3 pares para emparejar en: ' . $corto);
                }
                return $r + ['pares' => array_slice($pares, 0, 12)];
            case 'abierta':
                return $r;
        }
        throw new regla_exception('pregunta', 'Tipo de pregunta no válido: ' . $tipo);
    }

    public static function crear_pregunta(\stdClass $cat, array $p, int $autorid): int {
        self::req();
        $v = self::validar_pregunta($p);
        $texto = $v['texto'];
        $q = new \stdClass();
        $q->category = $cat->id;
        $q->contextid = $cat->contextid;
        $q->context = \context::instance_by_id($cat->contextid);
        $q->name = \core_text::substr($p['nombre'] ?? strip_tags($texto), 0, 250);
        $q->questiontext = ['text' => s($texto), 'format' => FORMAT_HTML];
        $q->generalfeedback = ['text' => '', 'format' => FORMAT_HTML];
        $q->defaultmark = 1;
        $q->penalty = 0;
        $q->stamp = make_unique_id_code();
        $q->version = make_unique_id_code();
        $q->createdby = $autorid;
        $q->modifiedby = $autorid;
        $q->timecreated = $q->timemodified = time();
        $q->status = 'ready';
        $vacio = ['text' => '', 'format' => FORMAT_HTML];
        $combinada = function() use ($q, $vacio) {
            foreach (['correctfeedback', 'partiallycorrectfeedback', 'incorrectfeedback'] as $k) {
                $q->$k = $vacio;
            }
            $q->shownumcorrect = 0;
        };
        switch ($v['tipo']) {
            case 'opcion':
                $q->qtype = 'multichoice';
                $q->single = 1;
                $q->shuffleanswers = 1;
                $q->answernumbering = 'abc';
                $q->showstandardinstruction = 0;
                $q->answer = $q->fraction = $q->feedback = [];
                foreach ($v['opciones'] as $i => $o) {
                    $q->answer[] = ['text' => s($o), 'format' => FORMAT_HTML];
                    $q->fraction[] = $i === $v['correcta'] ? 1.0 : 0.0;
                    $q->feedback[] = $vacio;
                }
                $combinada();
                break;
            case 'vf':
                $q->qtype = 'truefalse';
                $q->correctanswer = $v['correcta'] ? 1 : 0;
                $q->feedbacktrue = $vacio;
                $q->feedbackfalse = $vacio;
                $q->showstandardinstruction = 0;
                break;
            case 'corta':
                $q->qtype = 'shortanswer';
                $q->usecase = 0;
                $q->answer = $q->fraction = $q->feedback = [];
                foreach ($v['respuestas'] as $t) {
                    $q->answer[] = $t;
                    $q->fraction[] = 1.0;
                    $q->feedback[] = $vacio;
                }
                break;
            case 'numerica':
                $q->qtype = 'numerical';
                $q->answer = [(string)$v['numero']];
                $q->fraction = [1.0];
                $q->tolerance = [$v['tolerancia']];
                $q->feedback = [$vacio];
                $q->unitrole = 3; // sin unidades
                $q->unitpenalty = 0;
                $q->unitgradingtypes = 1;
                $q->unitsleft = 0;
                $q->instructions = $vacio;
                $q->multiplier = [];
                $q->unit = [];
                break;
            case 'emparejar':
                $q->qtype = 'match';
                $q->shuffleanswers = 1;
                $q->subquestions = $q->subanswers = [];
                foreach ($v['pares'] as [$izq, $der]) {
                    $q->subquestions[] = ['text' => s($izq), 'format' => FORMAT_HTML];
                    $q->subanswers[] = $der;
                }
                $combinada();
                break;
            default:
                $q->qtype = 'essay';
                $q->responseformat = 'editor';
                $q->responserequired = 1;
                $q->responsefieldlines = 10;
                $q->minwordlimit = null;
                $q->maxwordlimit = null;
                $q->attachments = 0;
                $q->attachmentsrequired = 0;
                $q->maxbytes = 0;
                $q->filetypeslist = '';
                $q->graderinfo = $vacio;
                $q->responsetemplate = $vacio;
        }
        $saved = \question_bank::get_qtype($q->qtype)->save_question($q, clone $q);
        return (int)$saved->id;
    }

    // ---------------------------------------------------------------- docente

    /**
     * Crea una evaluación del grupo.
     * $o = ['titulo','etapa'(25|50|75|100),'cierra'(AAAA-MM-DD|''),'fuente'('banco'|'propias'),
     *       'n'(preguntas del banco),'preguntas'=>[['q','options','answer'],...],'minutos'(límite de tiempo)]
     */
    public static function crear(actor $a, int $classid, array $o): array {
        self::req();
        $clase = base::clase($classid);
        base::exigir_docente($clase, $a);
        $etapa = (int)($o['etapa'] ?? 25);
        reglas::validar_etapa($etapa);

        // Preguntas: banco (selección al azar, como acadCrearEval) + propias.
        $banco = [];
        if (($o['fuente'] ?? '') === 'banco') {
            $pool = modulos::banco_de_clase($clase);
            shuffle($pool);
            $banco = array_slice($pool, 0, max(1, (int)($o['n'] ?? 5)));
        }
        $propias = array_values((array)($o['preguntas'] ?? []));
        if (!$banco && !$propias) {
            throw new regla_exception('eval_sin_preguntas', 'No hay preguntas: aprueba los módulos de la materia o escribe las tuyas');
        }
        $cierra = 0;
        if (!empty($o['cierra'])) {
            $cierra = base::fin_del_dia((string)$o['cierra']);
            if ($cierra < time()) {
                throw new regla_exception('fecha', 'La fecha de cierre ya pasó');
            }
        }
        foreach ($propias as $p) {
            self::validar_pregunta((array)$p); // antes de crear nada en Moodle (crear la actividad tarda)
        }
        $titulo = trim((string)($o['titulo'] ?? '')) ?: ('Evaluación ' . $etapa . ' %');
        return self::publicar($clase, ['titulo' => $titulo, 'etapa' => $etapa, 'abre' => 0, 'cierra' => $cierra,
            'minutos' => (int)($o['minutos'] ?? 0)], $banco, $propias, $a->userid);
    }

    /**
     * Publica la evaluación ya validada (la del docente o la del plan automático, con $autorid = 0).
     * $o = ['titulo', 'etapa', 'abre' (ts o 0), 'cierra' (ts o 0), 'minutos']; $banco = ids de preguntas
     */
    public static function publicar(\stdClass $clase, array $o, array $banco, array $propias, int $autorid): array {
        global $CFG;
        self::req();
        require_once($CFG->dirroot . '/local/grupomakro_core/locallib.php');
        [$etapa, $cierra] = [(int)$o['etapa'], (int)$o['cierra']];
        $res = local_grupomakro_create_express_activity((int)$clase->id, 'quiz', $o['titulo'], '', [
            'timeopen' => (int)$o['abre'], 'timeclose' => $cierra, 'attempts' => 1, 'grademethod' => 1,
            'timelimit' => max(0, (int)($o['minutos'] ?? 0)) * 60,
        ]);
        $cmid = (int)($res->coursemodule ?? 0);
        if ($cmid <= 0) {
            throw new regla_exception('moodle', 'Moodle no pudo crear la evaluación');
        }
        try {
            return self::armar($autorid, $clase, $cmid, $cierra, $etapa, $banco, $propias);
        } catch (\Throwable $e) {
            // Si algo falla después de crear la actividad, no se deja una evaluación vacía en el curso.
            try {
                course_delete_module($cmid);
            } catch (\Throwable $e2) {
                debugging('No se pudo borrar la evaluación incompleta ' . $cmid . ': ' . $e2->getMessage(), DEBUG_DEVELOPER);
            }
            throw $e;
        }
    }

    /** Segunda mitad de crear(): preguntas, notas y registro de la evaluación. */
    private static function armar(int $autorid, \stdClass $clase, int $cmid, int $cierra, int $etapa, array $banco, array $propias): array {
        global $DB;
        $classid = (int)$clase->id;
        $cm = get_coursemodule_from_id('quiz', $cmid, 0, false, MUST_EXIST);
        $DB->update_record('quiz', (object)['id' => $cm->instance, 'attempts' => 1, 'password' => '',
            'grade' => 100, 'timeclose' => $cierra, 'questionsperpage' => 0, 'navmethod' => 'free']);
        $quiz = $DB->get_record('quiz', ['id' => $cm->instance], '*', MUST_EXIST);
        $quiz->cmid = $cmid;

        $ids = $banco;
        if ($propias) {
            $cat = self::categoria_curso((int)$clase->corecourseid);
            foreach ($propias as $p) {
                $ids[] = self::crear_pregunta($cat, (array)$p, $autorid);
            }
        }
        foreach ($ids as $qid) {
            quiz_add_quiz_question((int)$qid, $quiz, 0, 1);
        }
        self::recalcular_sumgrades($quiz);

        $DB->insert_record('gmk_aula_eval', (object)[
            'cmid' => $cmid, 'classid' => $classid, 'etapa' => $etapa,
            'fuente' => $banco ? ($propias ? 'mixta' : 'banco') : 'propias',
            'estado' => 'abierta', 'creadorid' => $autorid, 'timecreated' => time(), 'timeclosed' => 0,
        ]);
        base::refrescar_cm((int)$clase->corecourseid, $cmid);
        return ['cmid' => $cmid, 'preguntas' => count($ids)];
    }

    /** Cierra la evaluación: nadie más la responde; los intentos abiertos se envían como están. */
    public static function cerrar(actor $a, int $classid, int $cmid): array {
        global $DB;
        self::req();
        $clase = base::clase($classid);
        base::exigir_docente($clase, $a);
        $cm = base::cm_de_clase($cmid, 'quiz', $clase);
        $ahora = time();
        $DB->set_field('quiz', 'timeclose', $ahora, ['id' => $cm->instance]);
        $enviados = 0;
        foreach ($DB->get_records('quiz_attempts', ['quiz' => $cm->instance, 'state' => 'inprogress', 'preview' => 0]) as $at) {
            self::intentoobj((int)$at->id)->process_finish($ahora, false);
            $enviados++;
        }
        $m = self::meta($cmid);
        if ($m) {
            $DB->update_record('gmk_aula_eval', (object)['id' => $m->id, 'estado' => 'cerrada', 'timeclosed' => $ahora]);
        } else {
            $DB->insert_record('gmk_aula_eval', (object)['cmid' => $cmid, 'classid' => $classid, 'etapa' => 0,
                'fuente' => 'moodle', 'estado' => 'cerrada', 'creadorid' => $a->userid, 'timecreated' => $ahora, 'timeclosed' => $ahora]);
        }
        base::refrescar_cm((int)$clase->corecourseid, $cmid);
        return ['ok' => true, 'intentosEnviados' => $enviados];
    }

    /** Nota 0–100 de un intento terminado. */
    private static function nota_intento(\stdClass $quiz, \stdClass $at): ?float {
        if ($at->state !== 'finished' || $at->sumgrades === null || (float)$quiz->sumgrades <= 0) {
            return null;
        }
        return round((float)$at->sumgrades / (float)$quiz->sumgrades * 100, 2);
    }

    private static function intento_de(\stdClass $quiz, int $userid): ?\stdClass {
        global $DB;
        $ats = $DB->get_records('quiz_attempts', ['quiz' => $quiz->id, 'userid' => $userid, 'preview' => 0], 'attempt DESC', '*', 0, 1);
        return $ats ? reset($ats) : null;
    }

    private static function resumen(\cm_info $cm, \stdClass $quiz): array {
        global $DB;
        $m = self::meta($cm->id);
        $ahora = time();
        return [
            'cmid' => (int)$cm->id,
            'titulo' => $cm->get_formatted_name(),
            'etapa' => $m ? (int)$m->etapa : 0,
            'fuente' => $m ? $m->fuente : 'moodle',
            'abierta' => self::abierta($quiz, $ahora),
            'abre' => (int)$quiz->timeopen,
            'porAbrir' => self::por_abrir($quiz, $ahora),
            'plan' => plan::origen((int)$cm->id),
            'cierra' => (int)$quiz->timeclose,
            'minutos' => (int)round((int)$quiz->timelimit / 60),
            'preguntas' => (int)$DB->count_records('quiz_slots', ['quizid' => $quiz->id]),
        ];
    }

    /** Evaluaciones del grupo (docente: con resultados; alumno: con su nota). */
    public static function listar(actor $a, int $classid): array {
        global $DB;
        $clase = base::clase($classid);
        $esalumno = base::es_alumno($clase, $a->userid);
        if (!$esalumno) {
            base::exigir_ver_grupo($clase, $a);
        }
        $alumnos = $esalumno ? [] : base::alumnos($clase);
        $out = [];
        foreach (contenido::cms_de_clase($clase, 'quiz', $esalumno ? $a->userid : 0) as $cm) {
            $quiz = $DB->get_record('quiz', ['id' => $cm->instance]);
            if (!$quiz || !empty($cm->deletioninprogress)) {
                continue; // evaluación a medio crear o borrándose: aún no se lista
            }
            if ($esalumno) {
                $quiz = plazo::eval_para($quiz, $cm, $a->userid);
            }
            $r = self::resumen($cm, $quiz);
            if ($esalumno) {
                $at = self::intento_de($quiz, $a->userid);
                $r['miIntento'] = $at ? ['id' => (int)$at->id, 'estado' => $at->state, 'nota' => self::nota_intento($quiz, $at)] : null;
            } else {
                $r['filas'] = [];
                foreach ($alumnos as $uid) {
                    $at = self::intento_de($quiz, $uid);
                    $r['filas'][] = ['userid' => $uid, 'nombre' => base::nombre_usuario($uid),
                        'presentada' => $at && $at->state === 'finished', 'ts' => $at ? (int)$at->timefinish : 0,
                        'nota' => $at ? self::nota_intento($quiz, $at) : null, 'intentoId' => $at ? (int)$at->id : 0];
                }
            }
            $out[] = $r;
        }
        return $out;
    }

    // ---------------------------------------------------------------- alumno

    /** Inicia (o retoma) el único intento del alumno. */
    public static function iniciar(actor $a, int $classid, int $cmid): array {
        global $DB;
        self::req();
        $clase = base::clase($classid);
        base::exigir_alumno($clase, $a);
        $cm = base::cm_de_clase($cmid, 'quiz', $clase);
        $quiz = plazo::eval_para($DB->get_record('quiz', ['id' => $cm->instance], '*', MUST_EXIST), $cm, $a->userid);
        $previo = self::intento_de($quiz, $a->userid);
        if ($previo && $previo->state === 'inprogress') {
            if (!self::abierta($quiz, time())) {
                throw new regla_exception('eval_cerrada', 'La evaluación está cerrada');
            }
            return self::intento($a, (int)$previo->id);
        }
        if (self::por_abrir($quiz, time())) {
            throw new regla_exception('eval_por_abrir', 'La evaluación abre el ' . userdate((int)$quiz->timeopen, '%d/%m/%Y %H:%M', 99, false));
        }
        reglas::validar_presentar(self::abierta($quiz, time()), $previo !== null);
        plazo::llevar_a_moodle($cm, $a->userid);
        $quizobj = self::quizobj((int)$quiz->id, $a->userid);
        if (!$quizobj->has_questions()) {
            throw new regla_exception('eval_sin_preguntas', 'La evaluación no tiene preguntas');
        }
        $at = quiz_prepare_and_start_new_attempt($quizobj, 1, null, false, [], [], $a->userid);
        return self::intento($a, (int)$at->id);
    }

    private static function intento_del_actor(actor $a, int $attemptid) {
        $ao = self::intentoobj($attemptid);
        if ((int)$ao->get_userid() !== (int)$a->userid) {
            throw new regla_exception('intento', 'Ese intento no es tuyo');
        }
        return $ao;
    }

    /** La evaluación del intento con el cierre que rige a su estudiante. */
    private static function quiz_del_intento($ao): \stdClass {
        global $DB;
        // Se parte de la fila de la base: get_quiz() ya trae aplicadas las excepciones de Moodle.
        $q = clone $ao->get_quiz();
        $q->timeclose = (int)$DB->get_field('quiz', 'timeclose', ['id' => $q->id], MUST_EXIST);
        return plazo::eval_para($q, $ao->get_quizobj()->get_cm(), (int)$ao->get_userid());
    }

    /** Pregunta como datos para la v332. */
    private static function pregunta_json($ao, int $slot, bool $revision): array {
        $qa = $ao->get_question_attempt($slot);
        $q = $qa->get_question();
        $tipo = $q->get_type_name();
        $ctx = $ao->get_quizobj()->get_context();
        $texto = base::urls_ws($q->format_questiontext($qa));
        $datos = $qa->get_last_qt_data();
        $r = ['slot' => (int)$slot, 'tipo' => in_array($tipo, self::QTYPES, true) ? $tipo : 'no_soportado',
            'texto' => $texto, 'puntos' => (float)$qa->get_max_mark(), 'respuesta' => null];
        switch ($tipo) {
            case 'multichoice':
                $r['multiple'] = !($q instanceof \qtype_multichoice_single_question);
                $r['opciones'] = [];
                foreach ($q->get_order($qa) as $i => $ansid) {
                    $r['opciones'][] = ['valor' => (int)$i, 'texto' => base::urls_ws($q->format_text($q->answers[$ansid]->answer,
                        $q->answers[$ansid]->answerformat, $qa, 'question', 'answer', $ansid))];
                }
                if ($r['multiple']) {
                    $sel = [];
                    foreach ($datos as $k => $v) {
                        if (preg_match('/^choice(\d+)$/', $k, $m) && $v) {
                            $sel[] = (int)$m[1];
                        }
                    }
                    $r['respuesta'] = $sel;
                } else {
                    $r['respuesta'] = isset($datos['answer']) && $datos['answer'] !== '' && (int)$datos['answer'] >= 0 ? (int)$datos['answer'] : null;
                }
                break;
            case 'truefalse':
                $r['opciones'] = [['valor' => 1, 'texto' => get_string('true', 'qtype_truefalse')], ['valor' => 0, 'texto' => get_string('false', 'qtype_truefalse')]];
                $r['respuesta'] = isset($datos['answer']) && $datos['answer'] !== '' ? (int)$datos['answer'] : null;
                break;
            case 'shortanswer':
            case 'numerical':
            case 'essay':
                $r['respuesta'] = isset($datos['answer']) ? (string)$datos['answer'] : '';
                break;
            case 'match':
                $r['enunciados'] = [];
                foreach ($q->get_stem_order() as $i => $stemid) {
                    $r['enunciados'][] = ['valor' => (int)$i, 'texto' => base::urls_ws($q->format_text($q->stems[$stemid],
                        $q->stemformat[$stemid], $qa, 'qtype_match', 'subquestion', $stemid))];
                }
                $r['opciones'] = [];
                foreach ($q->get_choice_order() as $k => $choiceid) {
                    $r['opciones'][] = ['valor' => (int)$k, 'texto' => format_string($q->choices[$choiceid])];
                }
                $r['respuesta'] = [];
                foreach ($r['enunciados'] as $e) {
                    $v = $datos['sub' . $e['valor']] ?? '';
                    $r['respuesta'][(string)$e['valor']] = $v === '' ? null : (int)$v;
                }
                break;
            case 'gapselect':
            case 'ddwtos':
                $r['fragmentos'] = [];
                foreach ($q->textfragments as $i => $frag) {
                    $r['fragmentos'][] = base::urls_ws(format_text($frag, $q->questiontextformat, ['context' => $ctx, 'para' => false]));
                }
                $r['huecos'] = [];
                $r['respuesta'] = [];
                foreach ($q->places as $place => $grupo) {
                    $ops = [];
                    foreach ($q->get_ordered_choices($grupo) as $k => $ch) {
                        $ops[] = ['valor' => (int)$k, 'texto' => format_string($ch->text)];
                    }
                    $r['huecos'][] = ['hueco' => (int)$place, 'opciones' => $ops];
                    $v = $datos['p' . $place] ?? '';
                    $r['respuesta'][(string)$place] = $v === '' || (int)$v === 0 ? null : (int)$v;
                }
                break;
        }
        if ($revision) {
            $fr = $qa->get_fraction();
            $r['revision'] = [
                'estado' => (string)$qa->get_state(),
                'correcta' => $fr === null ? null : $fr >= 0.999,
                'puntosObtenidos' => $qa->get_mark(),
                'respuestaCorrecta' => (string)$qa->get_right_answer_summary(),
                'comentario' => (string)($qa->get_manual_comment()[0] ?? ''),
            ];
        }
        return $r;
    }

    /** Estado del intento con sus preguntas. Corregido solo tras el cierre (o al docente). */
    public static function intento(actor $a, int $attemptid, bool $comodocente = false): array {
        global $DB;
        self::req();
        if ($comodocente) {
            $ao = self::intentoobj($attemptid);
            $clase = self::clase_del_quiz((int)$ao->get_cmid(), (int)$ao->get_userid());
            base::exigir_ver_grupo($clase, $a);
        } else {
            $ao = self::intento_del_actor($a, $attemptid);
        }
        $quiz = self::quiz_del_intento($ao);
        $terminado = $ao->is_finished();
        $cerrada = !self::abierta($quiz, time());
        $revision = $comodocente || ($terminado && $cerrada);
        $preguntas = [];
        foreach ($ao->get_slots() as $slot) {
            $preguntas[] = self::pregunta_json($ao, (int)$slot, $revision);
        }
        $at = $ao->get_attempt();
        return [
            'intentoId' => (int)$at->id,
            'cmid' => (int)$ao->get_cmid(),
            'titulo' => format_string($quiz->name),
            'estado' => $at->state,
            'inicio' => (int)$at->timestart,
            'fin' => (int)$at->timefinish,
            'vence' => (int)$quiz->timelimit > 0 ? (int)$at->timestart + (int)$quiz->timelimit : (int)$quiz->timeclose,
            'nota' => self::nota_intento($quiz, $at),
            'conRevision' => $revision,
            'preguntas' => $preguntas,
        ];
    }

    /** Grupo al que pertenece el alumno dentro del curso del cuestionario. */
    private static function clase_del_quiz(int $cmid, int $userid): \stdClass {
        global $DB;
        $m = self::meta($cmid);
        if ($m) {
            return base::clase((int)$m->classid);
        }
        $cm = get_coursemodule_from_id('quiz', $cmid, 0, false, MUST_EXIST);
        $sql = "SELECT c.* FROM {gmk_class} c JOIN {groups_members} gm ON gm.groupid = c.groupid
                 WHERE c.corecourseid = :course AND gm.userid = :uid ORDER BY c.id DESC";
        $cs = $DB->get_records_sql($sql, ['course' => $cm->course, 'uid' => $userid], 0, 1);
        if (!$cs) {
            throw new regla_exception('grupo', 'No se encontró el grupo del intento');
        }
        return reset($cs);
    }

    /**
     * Guarda respuestas (autoguardado). $respuestas = [slot => valor] con el formato de pregunta_json:
     * multichoice única: valor; múltiple: [valores]; truefalse: 1|0; texto: string;
     * match: {enunciado: opción}; gapselect/ddwtos: {hueco: opción}.
     */
    public static function guardar(actor $a, int $attemptid, array $respuestas, bool $terminar = false): array {
        self::req();
        $ao = self::intento_del_actor($a, $attemptid);
        if ($ao->is_finished()) {
            throw new regla_exception('eval_ya_presentada', 'Ya la presentaste');
        }
        $ahora = time();
        $quiz = self::quiz_del_intento($ao);
        $vencido = !self::abierta($quiz, $ahora)
            || ((int)$quiz->timelimit > 0 && $ahora > (int)$ao->get_attempt()->timestart + (int)$quiz->timelimit + 60);

        $post = ['slots' => implode(',', array_map('intval', array_keys($respuestas)))];
        foreach ($respuestas as $slot => $valor) {
            $slot = (int)$slot;
            if (!in_array($slot, $ao->get_slots())) {
                continue;
            }
            $qa = $ao->get_question_attempt($slot);
            $q = $qa->get_question();
            $f = function($n) use ($qa) {
                return $qa->get_qt_field_name($n);
            };
            $post[$qa->get_control_field_name('sequencecheck')] = $qa->get_sequence_check_count();
            switch ($q->get_type_name()) {
                case 'multichoice':
                    if ($q instanceof \qtype_multichoice_single_question) {
                        $post[$f('answer')] = $valor === null || $valor === '' ? -1 : (int)$valor;
                    } else {
                        $sel = array_map('intval', (array)$valor);
                        foreach (array_keys($q->get_order($qa)) as $i) {
                            $post[$f('choice' . $i)] = in_array((int)$i, $sel, true) ? 1 : 0;
                        }
                    }
                    break;
                case 'truefalse':
                    if ($valor !== null && $valor !== '') {
                        $post[$f('answer')] = (int)(bool)$valor;
                    }
                    break;
                case 'shortanswer':
                case 'numerical':
                    $post[$f('answer')] = (string)$valor;
                    break;
                case 'essay':
                    $post[$f('answer')] = (string)$valor;
                    $post[$f('answerformat')] = FORMAT_HTML;
                    break;
                case 'match':
                    foreach ((array)$valor as $i => $op) {
                        $post[$f('sub' . (int)$i)] = $op === null ? 0 : (int)$op;
                    }
                    break;
                case 'gapselect':
                case 'ddwtos':
                    foreach ((array)$valor as $place => $op) {
                        $post[$f('p' . (int)$place)] = $op === null ? 0 : (int)$op;
                    }
                    break;
            }
        }
        if ($vencido) {
            // Fuera de tiempo: se envía lo que ya estaba guardado; lo nuevo no cuenta.
            $ao->process_finish($ahora, false);
            return ['ok' => true, 'estado' => 'finished', 'fueraDeTiempo' => true, 'nota' => self::nota_actual($ao)];
        }
        $ao->process_submitted_actions($ahora, false, $post);
        if ($terminar) {
            $ao->process_finish($ahora, false);
        }
        $ao = self::intentoobj($attemptid);
        return ['ok' => true, 'estado' => $ao->get_attempt()->state, 'nota' => self::nota_actual($ao)];
    }

    /**
     * El docente del grupo califica las preguntas abiertas de un intento terminado (y puede corregir la nota de cualquier
     * otra). $notas = [slot => ['nota' => 0-100, 'comentario' => texto]]. La nota de la evaluación queda en firme cuando no
     * falta ninguna pregunta por calificar; hasta entonces Moodle la deja sin nota.
     */
    public static function calificar(actor $a, int $attemptid, array $notas): array {
        global $DB;
        self::req();
        $ao = self::intentoobj($attemptid);
        $clase = self::clase_del_quiz((int)$ao->get_cmid(), (int)$ao->get_userid());
        base::exigir_docente($clase, $a);
        if (!$ao->is_finished()) {
            throw new regla_exception('eval_sin_terminar', 'El alumno todavía no termina esta evaluación');
        }
        if (!$notas) {
            throw new regla_exception('nota', 'Escribe la nota de al menos una pregunta');
        }
        $slots = array_map('intval', $ao->get_slots());
        $quba = \question_engine::load_questions_usage_by_activity($ao->get_uniqueid());
        foreach ($notas as $slot => $n) {
            if (!in_array((int)$slot, $slots, true)) {
                throw new regla_exception('pregunta', 'Esa pregunta no es de esta evaluación');
            }
            $nota = reglas::normalizar_nota(((array)$n)['nota'] ?? null);
            if ($nota === null) {
                throw new regla_exception('nota', 'Escribe la nota de la pregunta, de 0 a 100');
            }
            $qa = $quba->get_question_attempt((int)$slot);
            $texto = trim((string)(((array)$n)['comentario'] ?? ''));
            $qa->manual_grade(nl2br(s($texto)), $qa->get_max_mark() * $nota / 100, FORMAT_HTML, time(), $a->userid);
        }
        $tr = $DB->start_delegated_transaction();
        \question_engine::save_questions_usage_by_activity($quba);
        // get_total_mark() es null mientras quede una pregunta por calificar.
        $DB->update_record('quiz_attempts', (object)['id' => $attemptid, 'sumgrades' => $quba->get_total_mark(), 'timemodified' => time()]);
        $tr->allow_commit();
        if (class_exists('\mod_quiz\grade_calculator')) {
            self::quizobj((int)$ao->get_quizid(), 0)->get_grade_calculator()->recompute_final_grade((int)$ao->get_userid());
        } else {
            quiz_save_best_grade($ao->get_quiz(), (int)$ao->get_userid());
        }
        $faltan = 0;
        foreach ($slots as $slot) {
            $faltan += $quba->get_question_state($slot) === \question_state::$needsgrading ? 1 : 0;
        }
        return ['ok' => true, 'intentoId' => $attemptid, 'nota' => self::nota_actual(self::intentoobj($attemptid)), 'porCalificar' => $faltan];
    }

    private static function nota_actual($ao): ?float {
        return self::nota_intento($ao->get_quiz(), $ao->get_attempt());
    }
}
