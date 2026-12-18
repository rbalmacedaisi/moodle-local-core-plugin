<?php
// This file is part of local_grupomakro_core.
//
// Aula virtual v332 (hilo H7): base común. Moodle queda como motor; la
// interfaz es la v332. Todas las funciones de aula reciben un "actor" (el
// usuario de la v332 que actúa) y, si llegan por la API ISI, el rol v332.

namespace local_grupomakro_core\aula;

defined('MOODLE_INTERNAL') || die();

/**
 * Utilidades comunes del aula.
 */
class base {

    /** Grupo (gmk_class) o error claro. */
    public static function clase(int $classid): \stdClass {
        global $DB;
        $c = $DB->get_record('gmk_class', ['id' => $classid]);
        if (!$c) {
            throw new regla_exception('grupo', 'El grupo no existe');
        }
        if (empty($c->corecourseid)) {
            throw new regla_exception('grupo', 'El grupo no tiene curso en Moodle');
        }
        return $c;
    }

    public static function es_docente(\stdClass $clase, int $userid): bool {
        global $CFG;
        require_once($CFG->dirroot . '/local/grupomakro_core/locallib.php');
        return gmk_user_is_class_instructor_or_support($clase, $userid);
    }

    public static function es_alumno(\stdClass $clase, int $userid): bool {
        global $CFG;
        require_once($CFG->dirroot . '/group/lib.php');
        if (empty($clase->groupid) || self::es_docente($clase, $userid)) {
            return false; // El docente también está en el grupo de Moodle, pero no es alumno.
        }
        return groups_is_member((int)$clase->groupid, $userid);
    }

    /** v332 «Ese grupo no es tuyo»: solo el docente del grupo opera. */
    public static function exigir_docente(\stdClass $clase, actor $a): void {
        if (!self::es_docente($clase, $a->userid)) {
            throw new regla_exception('no_es_tuyo', 'Ese grupo no es tuyo');
        }
    }

    /** Docente del grupo o rol de supervisión (solo lectura). */
    public static function exigir_ver_grupo(\stdClass $clase, actor $a): void {
        if (self::es_docente($clase, $a->userid) || $a->supervisa()) {
            return;
        }
        throw new regla_exception('no_es_tuyo', 'Ese grupo no es tuyo');
    }

    public static function exigir_alumno(\stdClass $clase, actor $a): void {
        if (!self::es_alumno($clase, $a->userid)) {
            throw new regla_exception('no_es_tu_grupo', 'No perteneces a este grupo');
        }
    }

    /** Alumnos (ids) del grupo, sin docentes. */
    public static function alumnos(\stdClass $clase): array {
        global $DB;
        if (empty($clase->groupid)) {
            return [];
        }
        $ids = $DB->get_fieldset_select('groups_members', 'userid', 'groupid = ?', [(int)$clase->groupid]);
        $fuera = array_filter([(int)$clase->instructorid, (int)($clase->supportinstructorid ?? 0)]);
        return array_values(array_map('intval', array_diff($ids, $fuera)));
    }

    /** cm del grupo y del tipo pedido, o error. */
    public static function cm_de_clase(int $cmid, string $modname, \stdClass $clase): \cm_info {
        $modinfo = get_fast_modinfo((int)$clase->corecourseid);
        try {
            $cm = $modinfo->get_cm($cmid);
        } catch (\Throwable $e) {
            throw new regla_exception('actividad', 'La actividad no existe en el curso del grupo');
        }
        if ($cm->modname !== $modname) {
            throw new regla_exception('actividad', 'La actividad no es del tipo esperado');
        }
        return $cm;
    }

    /** Convierte URLs de pluginfile en URLs de web service (las sirve el proxy de la API ISI). */
    public static function urls_ws(string $html): string {
        global $CFG;
        return str_replace($CFG->wwwroot . '/pluginfile.php/', $CFG->wwwroot . '/webservice/pluginfile.php/', $html);
    }

    /** Texto con formato de Moodle → HTML limpio con URLs de web service. */
    public static function html($texto, $formato, \context $ctx, string $componente = '', string $area = '', $itemid = null): string {
        if ($componente !== '') {
            $texto = file_rewrite_pluginfile_urls($texto, 'pluginfile.php', $ctx->id, $componente, $area, $itemid);
        }
        $out = format_text($texto, $formato, ['context' => $ctx, 'noclean' => false, 'filter' => true, 'para' => false]);
        return self::urls_ws($out);
    }

    public static function url_archivo(\stored_file $f): string {
        return \moodle_url::make_webservice_pluginfile_url(
            $f->get_contextid(), $f->get_component(), $f->get_filearea(),
            $f->get_itemid(), $f->get_filepath(), $f->get_filename()
        )->out(false);
    }

    public static function archivo_json(\stored_file $f): array {
        return [
            'nombre' => $f->get_filename(),
            'ruta' => $f->get_filepath(),
            'mime' => $f->get_mimetype(),
            'tamano' => (int)$f->get_filesize(),
            'url' => self::url_archivo($f),
        ];
    }

    /** Fin del día local (23:59:59) de una fecha ISO AAAA-MM-DD. */
    public static function fin_del_dia(string $iso): int {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $iso)) {
            throw new regla_exception('fecha', 'Fecha inválida (use AAAA-MM-DD)');
        }
        $tz = \core_date::get_server_timezone_object();
        $d = new \DateTime($iso . ' 23:59:59', $tz);
        return $d->getTimestamp();
    }

    public static function hoy_iso(): string {
        $tz = \core_date::get_server_timezone_object();
        return (new \DateTime('now', $tz))->format('Y-m-d');
    }

    public static function nombre_usuario(int $userid): string {
        $u = \core_user::get_user($userid);
        return $u ? fullname($u) : '';
    }

    /**
     * Refresca en la caché del curso solo la actividad tocada (duedate, timeclose…), sin reconstruir
     * todo el curso: las materias generales comparten cursos muy grandes y la reconstrucción completa tarda.
     */
    public static function refrescar_cm(int $courseid, int $cmid): void {
        if (method_exists('course_modinfo', 'purge_course_module_cache')) {
            \course_modinfo::purge_course_module_cache($courseid, $cmid);
            rebuild_course_cache($courseid, true, true);
            return;
        }
        rebuild_course_cache($courseid, true);
    }
}
