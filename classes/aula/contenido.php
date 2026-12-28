<?php
// This file is part of local_grupomakro_core. Aula virtual v332 (hilo H7).
//
// Contenido del curso de un grupo como DATOS (no pantallas de Moodle): la v332
// lo dibuja con su diseño. Los archivos salen con URL de web service, que la
// API ISI sirve con su proxy. BigBlueButton es la única pantalla externa.

namespace local_grupomakro_core\aula;

defined('MOODLE_INTERNAL') || die();

class contenido {

    /** Tipos que el aula sabe dibujar por sí misma. */
    const TIPOS = ['label', 'page', 'url', 'resource', 'folder', 'book', 'assign', 'quiz', 'forum', 'hsuforum',
        'bigbluebuttonbn', 'scorm', 'h5pactivity', 'audvid'];

    /** Los dueños de estos tipos son otros hilos (asistencia = H6). */
    const OCULTOS = ['attendance'];

    /** Secciones (números) que pertenecen a OTROS grupos del mismo curso. */
    private static function secciones_ajenas(\stdClass $clase): array {
        global $DB;
        $sql = "SELECT cs.section
                  FROM {gmk_class} c
                  JOIN {course_sections} cs ON cs.id = c.coursesectionid
                 WHERE c.corecourseid = :course AND c.id <> :id";
        return array_map('intval', $DB->get_fieldset_sql($sql, ['course' => $clase->corecourseid, 'id' => $clase->id]));
    }

    private static function seccion_de_clase(\stdClass $clase): ?int {
        global $DB;
        if (empty($clase->coursesectionid)) {
            return null;
        }
        $n = $DB->get_field('course_sections', 'section', ['id' => $clase->coursesectionid]);
        return $n === false ? null : (int)$n;
    }

    /**
     * Actividades de un tipo que pertenecen al grupo: las de su sección, o (si el
     * grupo no tiene sección) las creadas desde el aula para ese grupo.
     * @return \cm_info[]
     */
    public static function cms_de_clase(\stdClass $clase, string $modname, int $userid = 0): array {
        global $DB;
        $modinfo = get_fast_modinfo((int)$clase->corecourseid, $userid ?: -1);
        $sec = self::seccion_de_clase($clase);
        $out = [];
        if ($sec !== null) {
            foreach ($modinfo->get_instances_of($modname) as $cm) {
                if ((int)$cm->sectionnum === $sec && !$cm->deletioninprogress) {
                    $out[] = $cm;
                }
            }
        } else {
            $tabla = $modname === 'quiz' ? 'gmk_aula_eval' : ($modname === 'assign' ? 'gmk_aula_tarea' : null);
            if ($tabla) {
                foreach ($DB->get_fieldset_select($tabla, 'cmid', 'classid = ?', [$clase->id]) as $cmid) {
                    try {
                        $out[] = $modinfo->get_cm($cmid);
                    } catch (\Throwable $e) {
                        continue;
                    }
                }
            }
        }
        if ($userid > 0) {
            $out = array_values(array_filter($out, function($cm) {
                return $cm->uservisible;
            }));
        }
        return $out;
    }

    private static function item(\cm_info $cm): array {
        $r = [
            'cmid' => (int)$cm->id,
            'tipo' => $cm->modname,
            'soportado' => in_array($cm->modname, self::TIPOS, true),
            'nombre' => $cm->get_formatted_name(),
            'visible' => (bool)$cm->visible,
            'disponible' => (bool)$cm->available,
            'restriccion' => $cm->available ? '' : trim(strip_tags((string)$cm->availableinfo)),
        ];
        if ($cm->modname === 'label') {
            $r['html'] = base::urls_ws((string)$cm->get_formatted_content(['overflowdiv' => false, 'noclean' => false]));
        }
        return $r;
    }

    /** Árbol del curso del grupo: secciones con sus recursos y actividades. */
    public static function arbol(actor $a, int $classid): array {
        $clase = base::clase($classid);
        $esalumno = base::es_alumno($clase, $a->userid);
        if (!$esalumno) {
            base::exigir_ver_grupo($clase, $a);
        }
        $course = get_course((int)$clase->corecourseid);
        $modinfo = get_fast_modinfo($course, $esalumno ? $a->userid : -1);
        $ajenas = self::secciones_ajenas($clase);
        $propia = self::seccion_de_clase($clase);
        $ctx = \context_course::instance($course->id);
        $otras = $esalumno ? (carrera::ajenas($clase, self::cms_de_clase($clase, 'assign', $a->userid), [$a->userid])[$a->userid] ?? []) : [];
        $secciones = [];
        foreach ($modinfo->get_section_info_all() as $si) {
            if (in_array((int)$si->section, $ajenas, true)) {
                continue;
            }
            if ($esalumno && !$si->uservisible) {
                continue;
            }
            $items = [];
            foreach ($modinfo->sections[$si->section] ?? [] as $cmid) {
                $cm = $modinfo->get_cm($cmid);
                if ($cm->deletioninprogress || in_array($cm->modname, self::OCULTOS, true) || isset($otras[$cmid])) {
                    continue;
                }
                if ($esalumno && !$cm->uservisible && !$cm->is_visible_on_course_page()) {
                    continue;
                }
                $items[] = self::item($cm);
            }
            if (!$items && (int)$si->section !== $propia) {
                continue;
            }
            $secciones[] = [
                'numero' => (int)$si->section,
                'nombre' => get_section_name($course, $si),
                'resumen' => base::html((string)$si->summary, (int)$si->summaryformat, $ctx, 'course', 'section', $si->id),
                'delGrupo' => (int)$si->section === $propia,
                'items' => $items,
            ];
        }
        return [
            'grupo' => ['id' => (int)$clase->id, 'nombre' => (string)$clase->name, 'curso' => format_string($course->fullname),
                'cursoId' => (int)$course->id, 'docente' => base::nombre_usuario((int)$clase->instructorid)],
            'rol' => $esalumno ? 'alumno' : (base::es_docente($clase, $a->userid) ? 'docente' : 'supervision'),
            'secciones' => $secciones,
        ];
    }

    /**
     * Lección de una actividad del grupo: la misma etiqueta de Moodle («Leccion N») que pone el panel anterior del docente.
     * Solo cambia la actividad pedida y solo la pone el docente del grupo; 0 = sin lección.
     */
    public static function poner_leccion(actor $a, int $classid, int $cmid, int $leccion): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/local/grupomakro_core/locallib.php');
        $clase = base::clase($classid);
        base::exigir_docente($clase, $a);
        if ($leccion < 0 || $leccion > 99) {
            throw new regla_exception('leccion', 'La lección debe ser un número del 1 al 99');
        }
        try {
            $cm = get_fast_modinfo((int)$clase->corecourseid)->get_cm($cmid);
        } catch (\Throwable $e) {
            throw new regla_exception('actividad', 'La actividad no existe en el curso del grupo');
        }
        // El curso se comparte entre grupos: fuera de la sección del grupo la etiqueta la verían también los demás.
        $sec = self::seccion_de_clase($clase);
        $suya = $sec !== null ? (int)$cm->sectionnum === $sec
            : ($DB->record_exists('gmk_aula_tarea', ['cmid' => $cmid, 'classid' => $classid])
                || $DB->record_exists('gmk_aula_eval', ['cmid' => $cmid, 'classid' => $classid]));
        if (!$suya || $cm->deletioninprogress) {
            throw new regla_exception('leccion', 'Esta actividad es de todo el curso, no solo de tu grupo: no se le puede poner lección desde aquí');
        }
        if (in_array($cm->modname, ['attendance', 'bigbluebuttonbn'], true)) {
            throw new regla_exception('leccion', 'Las clases en vivo y la asistencia no llevan lección');
        }
        if ($leccion > 0) {
            gmk_safe_set_item_tags($cmid, \context_module::instance($cmid), ['Leccion ' . $leccion]);
        } else {
            \core_tag_tag::remove_all_item_tags('core', 'course_modules', $cmid);
        }
        return ['ok' => true, 'cmid' => $cmid, 'leccion' => $leccion];
    }

    /** Detalle de un recurso para dibujarlo en la v332. */
    public static function detalle(actor $a, int $classid, int $cmid, bool $registrarvista = true): array {
        global $DB;
        $clase = base::clase($classid);
        $esalumno = base::es_alumno($clase, $a->userid);
        if (!$esalumno) {
            base::exigir_ver_grupo($clase, $a);
        }
        $modinfo = get_fast_modinfo((int)$clase->corecourseid, $esalumno ? $a->userid : -1);
        try {
            $cm = $modinfo->get_cm($cmid);
        } catch (\Throwable $e) {
            throw new regla_exception('actividad', 'La actividad no existe en el curso del grupo');
        }
        if ($esalumno && !$cm->uservisible) {
            throw new regla_exception('no_disponible', 'Esta actividad todavía no está disponible');
        }
        $ctx = \context_module::instance($cm->id);
        $inst = $DB->get_record($cm->modname, ['id' => $cm->instance]);
        $r = self::item($cm);
        $r['intro'] = isset($inst->intro) ? base::html($inst->intro, $inst->introformat, $ctx, 'mod_' . $cm->modname, 'intro', null) : '';
        $fs = get_file_storage();

        switch ($cm->modname) {
            case 'page':
                $r['html'] = base::html($inst->content, $inst->contentformat, $ctx, 'mod_page', 'content', $inst->revision);
                break;
            case 'url':
                $r['url'] = (string)$inst->externalurl;
                break;
            case 'resource':
                $r['archivos'] = [];
                foreach ($fs->get_area_files($ctx->id, 'mod_resource', 'content', 0, 'sortorder DESC, id ASC', false) as $f) {
                    $r['archivos'][] = base::archivo_json($f);
                }
                break;
            case 'folder':
                $r['archivos'] = [];
                foreach ($fs->get_area_files($ctx->id, 'mod_folder', 'content', 0, 'filepath, filename', false) as $f) {
                    $r['archivos'][] = base::archivo_json($f);
                }
                break;
            case 'book':
                $r['capitulos'] = [];
                $caps = $DB->get_records('book_chapters', ['bookid' => $inst->id], 'pagenum');
                foreach ($caps as $c) {
                    if ($c->hidden && $esalumno) {
                        continue;
                    }
                    $r['capitulos'][] = [
                        'id' => (int)$c->id, 'titulo' => format_string($c->title), 'sub' => (bool)$c->subchapter,
                        'html' => base::html($c->content, $c->contentformat, $ctx, 'mod_book', 'chapter', $c->id),
                    ];
                }
                break;
            case 'scorm':
                // Reproductor SCORM propio en la v332; el seguimiento va por los WS de mod_scorm.
                $r['scorm'] = ['id' => (int)$inst->id, 'version' => (string)$inst->version, 'scoes' => []];
                foreach ($DB->get_records('scorm_scoes', ['scorm' => $inst->id], 'sortorder, id') as $s) {
                    if ($s->launch === '') {
                        continue;
                    }
                    $r['scorm']['scoes'][] = [
                        'id' => (int)$s->id, 'identificador' => $s->identifier, 'titulo' => $s->title,
                        'url' => \moodle_url::make_webservice_pluginfile_url($ctx->id, 'mod_scorm', 'content',
                            (int)$inst->revision, '/', $s->launch)->out(false),
                    ];
                }
                break;
            case 'h5pactivity':
                $r['h5p'] = ['paquete' => null];
                foreach ($fs->get_area_files($ctx->id, 'mod_h5pactivity', 'package', 0, 'id', false) as $f) {
                    $r['h5p']['paquete'] = base::archivo_json($f);
                }
                break;
            case 'bigbluebuttonbn':
                // La sala se abre tal cual (única excepción): el enlace lo da local_grupomakro_get_bbb_module_url.
                $r['bbb'] = ['abre' => (int)($inst->openingtime ?? 0), 'cierra' => (int)($inst->closingtime ?? 0)];
                break;
            case 'forum':
            case 'hsuforum':
                $r['foro'] = ['id' => (int)$inst->id, 'tipo' => (string)($inst->type ?? '')];
                break;
            case 'assign':
                $r['tarea'] = ['limite' => $esalumno ? plazo::de_tarea($cm, $inst, [$a->userid])[$a->userid] : (int)$inst->duedate];
                break;
            case 'quiz':
                $r['evaluacion'] = ['abre' => (int)$inst->timeopen, 'cierra' => $esalumno ? plazo::de_eval($cm, $inst, [$a->userid])[$a->userid] : (int)$inst->timeclose];
                break;
            default:
                // Tipo propio o desconocido (audvid u otro): campos de texto y enlaces tal cual.
                $r['campos'] = [];
                foreach ((array)$inst as $k => $v) {
                    if (is_string($v) && $v !== '' && !in_array($k, ['intro', 'name'], true) && strlen($v) < 2000) {
                        $r['campos'][$k] = preg_match('~^https?://~', $v) ? $v : base::urls_ws($v);
                    }
                }
                $r['archivos'] = [];
                foreach ($fs->get_area_files($ctx->id, 'mod_' . $cm->modname, false, false, 'filearea, filename', false) as $f) {
                    if ($f->get_filearea() !== 'intro') {
                        $r['archivos'][] = base::archivo_json($f);
                    }
                }
        }
        if ($esalumno && $registrarvista) {
            // Marca de vista para finalización y reportes, como si lo hubiera abierto en Moodle.
            $a->como(function() use ($cm) {
                $completion = new \completion_info($cm->get_course());
                $completion->set_module_viewed($cm);
            });
        }
        return $r;
    }

    /**
     * BigBlueButton (única pantalla externa): estado de la sala y enlace de entrada o de la grabación
     * para el actor. Se calcula como el propio alumno o docente (nombre y rol en la sala salen de su usuario).
     */
    public static function bbb(actor $a, int $classid, int $cmid): array {
        $clase = base::clase($classid);
        $esalumno = base::es_alumno($clase, $a->userid);
        if (!$esalumno && !base::es_docente($clase, $a->userid)) {
            throw new regla_exception('no_es_tuyo', 'Ese grupo no es tuyo');
        }
        if ($cmid <= 0) {
            $cmid = self::bbb_actual($clase); // A281: «Entrar a la clase en vivo» del docente (sin elegir actividad)
        }
        $cm = base::cm_de_clase($cmid, 'bigbluebuttonbn', $clase);
        if ($esalumno && !get_fast_modinfo((int)$clase->corecourseid, $a->userid)->get_cm($cmid)->uservisible) {
            throw new regla_exception('no_disponible', 'Esta sala todavía no está disponible');
        }
        // BBB exige acceso real al curso de Moodle (require_login): sin matrícula activa decía «Curso o actividad no accesible».
        if (!is_enrolled(\context_course::instance((int)$clase->corecourseid), $a->userid, '', true)) {
            throw new regla_exception('sin_matricula', $esalumno
                ? 'No puedes entrar a la clase en vivo: tu matrícula en el curso de esta materia no está activa en el aula. Pide a Registros que la revise.'
                : 'No puedes entrar a la clase en vivo: no estás matriculado como docente en el curso de esta materia en el aula. Pide a Académico que lo revise.');
        }
        $r = $a->como(function() use ($cm, $clase) {
            return \local_grupomakro_core\external\activity\get_bbb_module_url::execute((string)$cm->id, (string)$clase->corecourseid);
        });
        if (empty($r['BBBInfo'])) {
            throw new regla_exception('bbb', 'No se pudo consultar la sala: ' . ($r['message'] ?? ''));
        }
        $i = json_decode($r['BBBInfo'], true) ?: [];
        return [
            'cmid' => (int)$cm->id, 'nombre' => $cm->get_formatted_name(),
            'abierta' => !empty($i['opened']), 'cerrada' => !empty($i['closed']), 'enCurso' => !empty($i['running']),
            'mensaje' => (string)($i['message'] ?? ''), 'abre' => (int)($i['openingtime'] ?? 0),
            'entrar' => $i['joinUrl'] ?? null, 'grabacion' => $i['recordingUrl'] ?? null,
            'duracion' => (int)($i['sessionDuration'] ?? 0), 'asistenciaMarcada' => !empty($i['attendanceAlreadyMarked']),
        ];
    }

    /**
     * El alumno ya vio el mínimo de la clase grabada (Ramiro, 28-dic-2026: «que el marcado funcione igual que en el LXP»):
     * queda presente en la sesión de asistencia de esa sala, con la misma función que usa el LXP. El tiempo visto lo cuenta
     * la API ISI; aquí se comprueba que la clase sea suya, que ya haya ocurrido y que tenga grabación.
     */
    public static function grabacion_vista(actor $a, int $classid, int $cmid): array {
        $clase = base::clase($classid);
        if (!base::es_alumno($clase, $a->userid)) {
            throw new regla_exception('no_es_tuyo', 'Ese grupo no es tuyo');
        }
        $cm = base::cm_de_clase($cmid, 'bigbluebuttonbn', $clase);
        $r = $a->como(function() use ($cm, $clase, $a) {
            return \local_grupomakro_core\external\activity\mark_bbb_attendance_by_playback::execute(
                (string)$cm->id, (string)$a->userid, (string)$clase->corecourseid);
        });
        if ((int)($r['status'] ?? -1) !== 1) {
            throw new regla_exception('grabacion', preg_replace('/ \([a-z_]+\)$/', '', (string)($r['message'] ?? 'No se pudo marcar la asistencia.')));
        }
        return ['cmid' => (int)$cm->id, 'marcada' => true, 'ya' => $r['message'] === 'already_marked'];
    }

    /**
     * Sala de BigBlueButton «de ahora» del grupo (A281): la que ya abrió (o abre en la próxima hora) y no ha cerrado,
     * la más reciente; si no hay, la próxima que abrirá. Sin salas: regla sin_sala.
     */
    public static function bbb_actual(\stdClass $clase, int $ahora = 0): int {
        global $DB;
        $ahora = $ahora ?: time();
        $actual = null; $proxima = null;
        foreach (self::cms_de_clase($clase, 'bigbluebuttonbn') as $cm) {
            $b = $DB->get_record('bigbluebuttonbn', ['id' => $cm->instance], 'id, openingtime, closingtime');
            if (!$b) {
                continue;
            }
            $abre = (int)$b->openingtime; $cierra = (int)$b->closingtime;
            if ($abre <= $ahora + HOURSECS && ($cierra === 0 || $cierra >= $ahora)) {
                if (!$actual || $abre > $actual[1]) {
                    $actual = [(int)$cm->id, $abre];
                }
            } else if ($abre > $ahora && (!$proxima || $abre < $proxima[1])) {
                $proxima = [(int)$cm->id, $abre];
            }
        }
        $r = $actual ?: $proxima;
        if (!$r) {
            throw new regla_exception('sin_sala', 'Este grupo no tiene sala de clase en vivo en Moodle');
        }
        return $r[0];
    }
}
