<?php
// This file is part of local_grupomakro_core. Aula virtual v332 (hilo H7).
//
// Tareas (doc 86 §5.7) sobre mod_assign. Reglas v332: título y fecha límite no
// vencida al crear; el alumno entrega una vez, dentro del plazo, con el mínimo
// de palabras y solo si es de su grupo; solo el docente del grupo califica 0–100.

namespace local_grupomakro_core\aula;

defined('MOODLE_INTERNAL') || die();

class tarea {

    private static function cargar_assign(\cm_info $cm): \assign {
        global $CFG;
        require_once($CFG->dirroot . '/mod/assign/locallib.php');
        return new \assign(\context_module::instance($cm->id), $cm, $cm->get_course());
    }

    /** Crea la tarea en la sección del grupo. Devuelve el cmid. */
    public static function crear(actor $a, int $classid, string $titulo, string $limite, string $descripcion = '', int $minpalabras = 0): array {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/local/grupomakro_core/locallib.php');
        $clase = base::clase($classid);
        base::exigir_docente($clase, $a);
        reglas::validar_tarea_nueva($titulo, $limite, base::hoy_iso());
        $vence = base::fin_del_dia($limite);

        $res = local_grupomakro_create_express_activity($classid, 'assign', trim($titulo), $descripcion, [
            'duedate' => $vence,
            'allowsubmissionsfromdate' => 0,
            'attempts' => 1,
        ]);
        $cmid = (int)($res->coursemodule ?? 0);
        if ($cmid <= 0) {
            throw new regla_exception('moodle', 'Moodle no pudo crear la tarea');
        }
        // Dentro del plazo: sin entregas tardías; texto en línea + archivos; entrega directa.
        $cm = get_coursemodule_from_id('assign', $cmid, 0, false, MUST_EXIST);
        $DB->update_record('assign', (object)[
            'id' => $cm->instance, 'duedate' => $vence, 'cutoffdate' => $vence,
            'submissiondrafts' => 0, 'requiresubmissionstatement' => 0, 'grade' => 100,
        ]);
        $DB->insert_record('gmk_aula_tarea', (object)[
            'cmid' => $cmid, 'classid' => $classid,
            'minpalabras' => $minpalabras > 0 ? $minpalabras : reglas::tarea_min_palabras(),
            'creadorid' => $a->userid, 'timecreated' => time(),
        ]);
        base::refrescar_cm((int)$clase->corecourseid, $cmid);
        return ['cmid' => $cmid];
    }

    private static function meta(int $cmid): \stdClass {
        global $DB;
        $m = $DB->get_record('gmk_aula_tarea', ['cmid' => $cmid]);
        return $m ?: (object)['cmid' => $cmid, 'minpalabras' => reglas::tarea_min_palabras(), 'creadorid' => 0];
    }

    /** Datos de una entrega (texto, archivos, nota). */
    private static function entrega(\assign $as, int $userid): array {
        global $DB;
        $sub = $DB->get_record('assign_submission', ['assignment' => $as->get_instance()->id, 'userid' => $userid, 'latest' => 1]);
        $entregada = $sub && $sub->status === 'submitted';
        $texto = '';
        $archivos = [];
        if ($sub) {
            $ot = $DB->get_record('assignsubmission_onlinetext', ['submission' => $sub->id]);
            if ($ot) {
                $texto = base::html($ot->onlinetext, $ot->onlineformat, $as->get_context(), 'assignsubmission_onlinetext', 'submissions_onlinetext', $sub->id);
            }
            $fs = get_file_storage();
            foreach ($fs->get_area_files($as->get_context()->id, 'assignsubmission_file', 'submission_files', $sub->id, 'filename', false) as $f) {
                $archivos[] = base::archivo_json($f);
            }
        }
        $g = $DB->get_record('assign_grades', ['assignment' => $as->get_instance()->id, 'userid' => $userid], '*', IGNORE_MULTIPLE);
        $nota = null;
        $comentario = '';
        if ($g && $g->grade !== null && (float)$g->grade >= 0) {
            $max = (float)$as->get_instance()->grade ?: 100;
            $nota = round((float)$g->grade * 100 / $max, 2);
            $fb = $DB->get_record('assignfeedback_comments', ['grade' => $g->id]);
            if ($fb) {
                $comentario = format_text($fb->commenttext, $fb->commentformat, ['context' => $as->get_context()]);
            }
        }
        $limite = (int)$as->get_instance()->duedate;
        $ts = $sub ? (int)$sub->timemodified : 0;
        return [
            'entregada' => $entregada,
            'ts' => $entregada ? $ts : 0,
            'tarde' => $entregada && $limite > 0 && $ts > $limite,
            'texto' => $texto,
            'palabras' => reglas::contar_palabras($texto),
            'archivos' => $archivos,
            'nota' => $nota,
            'comentario' => $comentario,
        ];
    }

    private static function resumen(\cm_info $cm, \assign $as): array {
        $i = $as->get_instance();
        $m = self::meta($cm->id);
        $limite = (int)$i->duedate;
        return [
            'cmid' => (int)$cm->id,
            'titulo' => $cm->get_formatted_name(),
            'descripcion' => base::html($i->intro, $i->introformat, $as->get_context(), 'mod_assign', 'intro', null),
            'limite' => $limite,
            'limiteIso' => $limite ? userdate($limite, '%Y-%m-%d') : '',
            'minPalabras' => (int)$m->minpalabras,
            'creadaEnAula' => !empty($m->id),
            'visible' => (bool)$cm->visible,
        ];
    }

    /** Tareas del grupo. Docente/supervisión: con conteos; alumno: con su entrega. */
    public static function listar(actor $a, int $classid): array {
        global $DB;
        $clase = base::clase($classid);
        $esalumno = base::es_alumno($clase, $a->userid);
        if (!$esalumno) {
            base::exigir_ver_grupo($clase, $a);
        }
        $alumnos = $esalumno ? [] : base::alumnos($clase);
        $out = [];
        foreach (contenido::cms_de_clase($clase, 'assign', $esalumno ? $a->userid : 0) as $cm) {
            if (!empty($cm->deletioninprogress) || !$DB->record_exists('assign', ['id' => $cm->instance])) {
                continue; // tarea a medio crear o borrándose
            }
            $as = self::cargar_assign($cm);
            $r = self::resumen($cm, $as);
            if ($esalumno) {
                $r['miEntrega'] = self::entrega($as, $a->userid);
            } else {
                $ent = 0;
                $porcal = 0;
                foreach ($alumnos as $uid) {
                    $e = self::entrega($as, $uid);
                    if ($e['entregada']) {
                        $ent++;
                        if ($e['nota'] === null) {
                            $porcal++;
                        }
                    }
                }
                $r['entregas'] = $ent;
                $r['porCalificar'] = $porcal;
                $r['alumnos'] = count($alumnos);
            }
            $out[] = $r;
        }
        return $out;
    }

    /** Detalle para el docente: cada alumno con su entrega. */
    public static function detalle(actor $a, int $classid, int $cmid): array {
        $clase = base::clase($classid);
        $esalumno = base::es_alumno($clase, $a->userid);
        if (!$esalumno) {
            base::exigir_ver_grupo($clase, $a);
        }
        $cm = base::cm_de_clase($cmid, 'assign', $clase);
        $as = self::cargar_assign($cm);
        $r = self::resumen($cm, $as);
        if ($esalumno) {
            $r['miEntrega'] = self::entrega($as, $a->userid);
            return $r;
        }
        $r['filas'] = [];
        foreach (base::alumnos($clase) as $uid) {
            $r['filas'][] = ['userid' => $uid, 'nombre' => base::nombre_usuario($uid)] + self::entrega($as, $uid);
        }
        return $r;
    }

    /**
     * El alumno entrega (texto y, opcional, archivos en base64).
     * @param array $archivos [['nombre' => ..., 'contenido' => base64], ...]
     */
    public static function entregar(actor $a, int $classid, int $cmid, string $texto, array $archivos = []): array {
        global $CFG;
        require_once($CFG->dirroot . '/mod/assign/locallib.php');
        $clase = base::clase($classid);
        if (!base::es_alumno($clase, $a->userid)) {
            throw new regla_exception('no_es_tu_grupo', 'Esa tarea no es de tus grupos');
        }
        $cm = base::cm_de_clase($cmid, 'assign', $clase);
        $as = self::cargar_assign($cm);
        $actual = self::entrega($as, $a->userid);
        $m = self::meta($cmid);
        reglas::validar_entrega($texto, $actual['entregada'], (int)$as->get_instance()->duedate, time(), (int)$m->minpalabras);

        return $a->como(function() use ($as, $texto, $archivos, $a) {
            global $USER;
            $usercontext = \context_user::instance($a->userid);
            $fs = get_file_storage();
            $draftfiles = file_get_unused_draft_itemid();
            foreach ($archivos as $f) {
                $nombre = clean_filename($f['nombre'] ?? 'archivo');
                $bin = base64_decode((string)($f['contenido'] ?? ''), true);
                if ($bin === false || $nombre === '') {
                    throw new regla_exception('archivo', 'Archivo inválido: ' . $nombre);
                }
                $fs->create_file_from_string([
                    'contextid' => $usercontext->id, 'component' => 'user', 'filearea' => 'draft',
                    'itemid' => $draftfiles, 'filepath' => '/', 'filename' => $nombre, 'userid' => $USER->id,
                ], $bin);
            }
            $data = (object)[
                'userid' => $a->userid,
                'onlinetext_editor' => ['text' => $texto, 'format' => FORMAT_HTML, 'itemid' => file_get_unused_draft_itemid()],
                'files_filemanager' => $draftfiles,
                'submissionstatement' => 1,
            ];
            $notices = [];
            if (!$as->save_submission($data, $notices)) {
                throw new regla_exception('moodle', 'Moodle rechazó la entrega: ' . implode(' · ', $notices));
            }
            $sub = $as->get_user_submission($a->userid, false);
            if ($sub && $sub->status !== ASSIGN_SUBMISSION_STATUS_SUBMITTED) {
                $notices = [];
                $as->submit_for_grading($data, $notices);
            }
            return ['ok' => true, 'ts' => time()];
        });
    }

    /** Solo el docente del grupo califica 0–100 una entrega hecha. */
    public static function calificar(actor $a, int $classid, int $cmid, int $userid, $nota, string $comentario = ''): array {
        global $DB;
        $clase = base::clase($classid);
        if (!base::es_docente($clase, $a->userid)) {
            throw new regla_exception('no_es_tuyo', 'Solo el docente del grupo califica esta entrega');
        }
        if (!base::es_alumno($clase, $userid)) {
            throw new regla_exception('alumno', 'Ese alumno no es del grupo');
        }
        $cm = base::cm_de_clase($cmid, 'assign', $clase);
        $as = self::cargar_assign($cm);
        $e = self::entrega($as, $userid);
        if (!$e['entregada']) {
            throw new regla_exception('sin_entrega', 'El alumno no ha entregado: al vencer el plazo cuenta 0');
        }
        $n = reglas::normalizar_nota($nota);
        $max = (float)$as->get_instance()->grade ?: 100;
        $data = (object)[
            'grade' => $n === null ? -1 : $n * $max / 100,
            'attemptnumber' => -1,
            'addattempt' => 0,
            'workflowstate' => '',
            'applytoall' => 0,
            'sendstudentnotifications' => 0,
            'assignfeedbackcomments_editor' => ['text' => $comentario, 'format' => FORMAT_HTML],
        ];
        $as->save_grade($userid, $data);
        // Queda como calificador el docente (no el usuario de servicio de la API).
        $DB->set_field('assign_grades', 'grader', $a->userid, ['assignment' => $as->get_instance()->id, 'userid' => $userid]);
        return ['ok' => true, 'nota' => $n];
    }
}
