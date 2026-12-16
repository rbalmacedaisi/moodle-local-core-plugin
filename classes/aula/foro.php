<?php
// This file is part of local_grupomakro_core. Aula virtual v332 (hilo H7).
//
// Foros del grupo sobre mod_forum (capacitación 16-dic: crear y participar desde la v332).
// Reglas: solo el docente del grupo crea foros (en la sección del grupo, grupos separados);
// alumnos del grupo y su docente abren temas y responden; mensaje de 2 a 5000 caracteres;
// supervisión (Académico, TI…) solo lee. Moodle guarda todo (foros, temas, mensajes).

namespace local_grupomakro_core\aula;

defined('MOODLE_INTERNAL') || die();

class foro {

    const MAX = 5000;

    private static function req(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/forum/lib.php');
        if (file_exists($CFG->dirroot . '/mod/forum/post_form.php')) {
            require_once($CFG->dirroot . '/mod/forum/post_form.php'); // Moodle 4.0 (producción); en 4.5 se autocarga
        }
        require_once($CFG->dirroot . '/course/modlib.php');
    }

    /** Texto plano del usuario → HTML seguro (párrafos). */
    private static function texto_html(string $t): string {
        $t = trim(str_replace("\r", '', $t));
        return implode('', array_map(function($p) {
            return '<p>' . nl2br(s($p)) . '</p>';
        }, preg_split('/\n{2,}/', $t)));
    }

    public static function validar_mensaje(string $m, string $que = 'mensaje'): string {
        $m = trim($m);
        if (\core_text::strlen($m) < 2) {
            throw new regla_exception('foro_vacio', 'Escribe el ' . $que);
        }
        if (\core_text::strlen($m) > self::MAX) {
            throw new regla_exception('foro_largo', 'El ' . $que . ' no puede pasar de ' . self::MAX . ' caracteres');
        }
        return $m;
    }

    private static function puede_ver(\stdClass $clase, actor $a): string {
        if (base::es_docente($clase, $a->userid)) {
            return 'docente';
        }
        if (base::es_alumno($clase, $a->userid)) {
            return 'alumno';
        }
        if ($a->supervisa()) {
            return 'supervision';
        }
        throw new regla_exception('no_es_tuyo', 'Ese grupo no es tuyo');
    }

    private static function cm_foro(\stdClass $clase, int $cmid): \cm_info {
        $cm = base::cm_de_clase($cmid, 'forum', $clase);
        if (!empty($cm->deletioninprogress)) {
            throw new regla_exception('actividad', 'El foro no existe');
        }
        return $cm;
    }

    /** Foros del grupo con conteo de temas y mensajes del grupo. */
    public static function listar(actor $a, int $classid): array {
        global $DB;
        $clase = base::clase($classid);
        $rol = self::puede_ver($clase, $a);
        $out = [];
        foreach (contenido::cms_de_clase($clase, 'forum', $rol === 'alumno' ? $a->userid : 0) as $cm) {
            $f = $DB->get_record('forum', ['id' => $cm->instance]);
            if (!$f || $f->type === 'news') {
                continue; // «Avisos» del curso: no es un foro de participación
            }
            [$temas, $mensajes] = self::conteos((int)$f->id, (int)$clase->groupid);
            $out[] = [
                'cmid' => (int)$cm->id, 'titulo' => $cm->get_formatted_name(),
                'descripcion' => base::html($f->intro, $f->introformat, \context_module::instance($cm->id), 'mod_forum', 'intro', null),
                'temas' => $temas, 'mensajes' => $mensajes, 'visible' => (bool)$cm->visible,
            ];
        }
        return ['rol' => $rol, 'foros' => $out];
    }

    private static function conteos(int $forumid, int $groupid): array {
        global $DB;
        $temas = $DB->count_records_select('forum_discussions', 'forum = ? AND (groupid = ? OR groupid = -1)', [$forumid, $groupid]);
        $mensajes = (int)$DB->get_field_sql('SELECT COUNT(p.id) FROM {forum_posts} p JOIN {forum_discussions} d ON d.id = p.discussion
            WHERE d.forum = ? AND (d.groupid = ? OR d.groupid = -1) AND p.deleted = 0', [$forumid, $groupid]);
        return [$temas, $mensajes];
    }

    /** Docente: crea un foro del grupo (debate general, grupos separados). */
    public static function crear(actor $a, int $classid, string $titulo, string $descripcion = ''): array {
        global $DB;
        self::req();
        $clase = base::clase($classid);
        base::exigir_docente($clase, $a);
        $titulo = trim($titulo);
        if ($titulo === '') {
            throw new regla_exception('titulo', 'Escribe el título del foro');
        }
        if (\core_text::strlen($titulo) > 255) {
            throw new regla_exception('titulo_largo', 'El título no puede pasar de 255 caracteres');
        }
        if (\core_text::strlen($descripcion) > self::MAX) {
            throw new regla_exception('foro_largo', 'La consigna no puede pasar de ' . self::MAX . ' caracteres');
        }
        $sec = $DB->get_field('course_sections', 'section', ['id' => (int)$clase->coursesectionid]);
        if ($sec === false) {
            throw new regla_exception('grupo', 'El grupo no tiene sección en el curso de Moodle');
        }
        $course = get_course((int)$clase->corecourseid);
        $mi = (object)[
            'modulename' => 'forum', 'module' => (int)$DB->get_field('modules', 'id', ['name' => 'forum'], MUST_EXIST),
            'course' => $course->id, 'section' => (int)$sec, 'visible' => 1, 'groupmode' => SEPARATEGROUPS,
            'name' => $titulo, 'intro' => self::texto_html($descripcion), 'introformat' => FORMAT_HTML,
            'type' => 'general', 'forcesubscribe' => FORUM_INITIALSUBSCRIBE, 'trackingtype' => FORUM_TRACKING_OPTIONAL,
            'maxbytes' => 0, 'maxattachments' => 0, 'displaywordcount' => 0, 'rsstype' => 0, 'rssarticles' => 0,
            'assessed' => 0, 'scale' => 0, 'grade_forum' => 0, 'cmidnumber' => '', 'blockperiod' => 0, 'blockafter' => 0,
            'warnafter' => 0, 'completionposts' => 0, 'completiondiscussions' => 0, 'completionreplies' => 0,
        ];
        $mi = add_moduleinfo($mi, $course);
        base::refrescar_cm((int)$course->id, (int)$mi->coursemodule);
        return ['cmid' => (int)$mi->coursemodule];
    }

    /** Temas del grupo con sus mensajes (orden cronológico, con «responde a»). */
    public static function detalle(actor $a, int $classid, int $cmid): array {
        global $DB;
        $clase = base::clase($classid);
        $rol = self::puede_ver($clase, $a);
        $cm = self::cm_foro($clase, $cmid);
        if ($rol === 'alumno' && !get_fast_modinfo((int)$clase->corecourseid, $a->userid)->get_cm($cmid)->uservisible) {
            throw new regla_exception('no_disponible', 'Este foro todavía no está disponible');
        }
        $f = $DB->get_record('forum', ['id' => $cm->instance], '*', MUST_EXIST);
        $ctx = \context_module::instance($cm->id);
        $temas = [];
        $ds = $DB->get_records_select('forum_discussions', 'forum = ? AND (groupid = ? OR groupid = -1)',
            [$f->id, (int)$clase->groupid], 'timemodified DESC');
        foreach ($ds as $d) {
            $ms = [];
            foreach ($DB->get_records('forum_posts', ['discussion' => $d->id, 'deleted' => 0], 'created ASC') as $p) {
                $ms[] = [
                    'id' => (int)$p->id, 'responde' => (int)$p->parent, 'autorId' => (int)$p->userid,
                    'autor' => base::nombre_usuario((int)$p->userid), 'esDocente' => base::es_docente($clase, (int)$p->userid),
                    'mensaje' => base::html($p->message, $p->messageformat, $ctx, 'mod_forum', 'post', $p->id), 'ts' => (int)$p->created,
                    'mio' => (int)$p->userid === (int)$a->userid,
                ];
            }
            $temas[] = ['id' => (int)$d->id, 'asunto' => format_string($d->name), 'primero' => (int)$d->firstpost,
                'ts' => (int)$d->timemodified, 'mensajes' => $ms];
        }
        return [
            'cmid' => (int)$cm->id, 'titulo' => $cm->get_formatted_name(),
            'descripcion' => base::html($f->intro, $f->introformat, $ctx, 'mod_forum', 'intro', null),
            'rol' => $rol, 'puedeEscribir' => $rol !== 'supervision', 'temas' => $temas,
        ];
    }

    /**
     * Publica como el actor: un tema nuevo (sin $respondea) o una respuesta a un mensaje del mismo foro y grupo.
     */
    public static function publicar(actor $a, int $classid, int $cmid, string $mensaje, string $asunto = '', int $respondea = 0): array {
        global $DB;
        self::req();
        $clase = base::clase($classid);
        $rol = self::puede_ver($clase, $a);
        if ($rol === 'supervision') {
            throw new regla_exception('no_es_tuyo', 'Solo el docente y los alumnos del grupo escriben en el foro');
        }
        $cm = self::cm_foro($clase, $cmid);
        if ($rol === 'alumno' && !get_fast_modinfo((int)$clase->corecourseid, $a->userid)->get_cm($cmid)->uservisible) {
            throw new regla_exception('no_disponible', 'Este foro todavía no está disponible');
        }
        $f = $DB->get_record('forum', ['id' => $cm->instance], '*', MUST_EXIST);
        $mensaje = self::validar_mensaje($mensaje);
        if ($respondea > 0) {
            $padre = $DB->get_record('forum_posts', ['id' => $respondea, 'deleted' => 0]);
            $d = $padre ? $DB->get_record('forum_discussions', ['id' => $padre->discussion]) : null;
            if (!$d || (int)$d->forum !== (int)$f->id || !in_array((int)$d->groupid, [(int)$clase->groupid, -1], true)) {
                throw new regla_exception('foro_mensaje', 'Ese mensaje no es de este foro');
            }
            $id = $a->como(function() use ($d, $padre, $mensaje, $f) {
                $p = (object)[
                    'discussion' => $d->id, 'parent' => $padre->id, 'subject' => 'Re: ' . \core_text::substr($d->name, 0, 250),
                    'message' => self::texto_html($mensaje), 'messageformat' => FORMAT_HTML, 'messagetrust' => 0,
                    'itemid' => file_get_unused_draft_itemid(), 'course' => $f->course, 'forum' => $f->id, 'mailnow' => 0,
                ];
                return forum_add_new_post($p, null);
            });
            return ['ok' => true, 'id' => (int)$id, 'tema' => (int)$d->id];
        }
        $asunto = trim($asunto);
        if ($asunto === '') {
            throw new regla_exception('foro_vacio', 'Escribe el asunto del tema');
        }
        if (\core_text::strlen($asunto) > 255) {
            throw new regla_exception('titulo_largo', 'El asunto no puede pasar de 255 caracteres');
        }
        $tema = $a->como(function() use ($f, $clase, $asunto, $mensaje) {
            $d = (object)[
                'course' => $f->course, 'forum' => $f->id, 'name' => $asunto, 'message' => self::texto_html($mensaje),
                'messageformat' => FORMAT_HTML, 'messagetrust' => 0, 'groupid' => (int)$clase->groupid, 'mailnow' => 0,
                'itemid' => file_get_unused_draft_itemid(),
            ];
            return forum_add_discussion($d);
        });
        if (!$tema) {
            throw new regla_exception('moodle', 'Moodle no pudo crear el tema');
        }
        return ['ok' => true, 'tema' => (int)$tema];
    }
}
