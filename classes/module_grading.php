<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Revisión y calificación de entregas de módulos independientes
 * (pages/module_management.php).
 *
 * Un módulo es una gmk_class con is_module=1. Sus actividades viven en la
 * sección de curso de la clase (coursesectionid); la categoría de notas de la
 * clase suele estar vacía, así que se resuelven primero por categoría y, si
 * no hay nada, por sección (mismo criterio que get_module_activities).
 *
 * @package     local_grupomakro_core
 * @copyright   2026 Solutto Consulting
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_grupomakro_core;

defined('MOODLE_INTERNAL') || die();

class module_grading {

    /** Estados de entrega de una inscripción (resumen). */
    const SUMMARY_PENDING   = 'pending';    // Entregó y falta calificar.
    const SUMMARY_GRADED    = 'graded';     // Todas las actividades calificadas.
    const SUMMARY_PARTIAL   = 'partial';    // Alguna calificada, otra sin entrega.
    const SUMMARY_NONE      = 'none';       // Sin entrega ni nota.

    /**
     * Grade items calificables del módulo (sin asistencia).
     *
     * @param \stdClass $class gmk_class con id, corecourseid, gradecategoryid, coursesectionid
     * @return array lista de objetos grade_item (filas) con cmid cuando es actividad
     */
    public static function get_items(\stdClass $class): array {
        global $DB;
        $items = [];
        if ((int)$class->corecourseid > 0 && (int)$class->gradecategoryid > 0) {
            $items = $DB->get_records_sql(
                "SELECT gi.id, gi.itemname, gi.itemtype, gi.itemmodule, gi.iteminstance,
                        gi.grademax, gi.courseid
                   FROM {grade_items} gi
                  WHERE gi.courseid = :cid
                    AND gi.categoryid = :catid
                    AND gi.itemtype IN ('mod', 'manual')
                    AND COALESCE(gi.itemmodule, '') <> 'attendance'
               ORDER BY gi.sortorder ASC, gi.id ASC",
                ['cid' => (int)$class->corecourseid, 'catid' => (int)$class->gradecategoryid]
            );
        }
        if (empty($items) && (int)$class->coursesectionid > 0) {
            $items = $DB->get_records_sql(
                "SELECT gi.id, gi.itemname, gi.itemtype, gi.itemmodule, gi.iteminstance,
                        gi.grademax, gi.courseid
                   FROM {course_modules} cm
                   JOIN {modules} m ON m.id = cm.module
                   JOIN {grade_items} gi ON gi.itemmodule = m.name
                                        AND gi.iteminstance = cm.instance
                                        AND gi.courseid = cm.course
                  WHERE cm.section = :sectionid
                    AND cm.deletioninprogress = 0
                    AND gi.itemtype = 'mod'
                    AND m.name <> 'attendance'
               ORDER BY gi.sortorder ASC, gi.id ASC",
                ['sectionid' => (int)$class->coursesectionid]
            );
        }
        foreach ($items as $it) {
            $it->cmid = 0;
            if ($it->itemtype === 'mod' && !empty($it->itemmodule)) {
                $cm = get_coursemodule_from_instance($it->itemmodule, (int)$it->iteminstance,
                    (int)$it->courseid, false, IGNORE_MISSING);
                if ($cm) {
                    $it->cmid = (int)$cm->id;
                }
                if (trim((string)$it->itemname) === '') {
                    $it->itemname = (string)$DB->get_field($it->itemmodule, 'name', ['id' => (int)$it->iteminstance]);
                }
            }
            if (trim((string)$it->itemname) === '') {
                $it->itemname = 'Actividad';
            }
        }
        return array_values($items);
    }

    /**
     * Garantiza que el módulo tenga al menos una actividad calificable.
     *
     * Un módulo sin actividad no se puede revisar ni completar en Gestión de
     * Módulos (caso 2026-VI: 10005 con 19 inscritos y ninguna actividad). Si
     * get_items() no encuentra nada, crea una tarea estándar en la sección del
     * módulo con el nombre de la asignatura: 100 puntos, entrega de archivos
     * (hasta 20), comentarios y anotación PDF, completado al entregar. El plazo
     * de cada estudiante sigue en gmk_module_enrollment.duedate, así que la
     * tarea no lleva fecha límite propia.
     *
     * @return array ['created' => bool, 'cmid' => int]
     * @throws \Throwable si la actividad no se pudo crear
     */
    public static function ensure_activity(int $classid): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/local/grupomakro_core/locallib.php');

        $class = $DB->get_record('gmk_class', ['id' => $classid], '*', MUST_EXIST);
        $items = self::get_items($class);
        if (!empty($items)) {
            self::ensure_versiones($class, $items);
            return ['created' => false, 'cmid' => (int)($items[0]->cmid ?? 0)];
        }

        $name = (string)$DB->get_field('course', 'fullname', ['id' => (int)$class->corecourseid], MUST_EXIST);
        $result = self::crear_tarea($class, $name);

        if (function_exists('gmk_log')) {
            gmk_log("INFO: modulo {$classid} sin actividad calificable; creada tarea cmid={$result->coursemodule}");
        }
        self::ensure_versiones($class, self::get_items($class));
        return ['created' => true, 'cmid' => (int)$result->coursemodule];
    }

    /**
     * Módulos nuevos de las materias con versiones por carrera (aula\carrera::VERSIONES): crea la que falte, con las
     * indicaciones y los archivos de la última igual de la materia. Si falla, el módulo sigue con la general y se
     * vuelve a intentar en la próxima inscripción.
     */
    private static function ensure_versiones(\stdClass $class, array $items): void {
        global $DB;
        $course = $DB->get_record('course', ['id' => (int)$class->corecourseid], 'id, shortname', MUST_EXIST);
        $sufijos = \local_grupomakro_core\aula\carrera::VERSIONES[$course->shortname] ?? [];
        if (!$sufijos || empty($class->is_module) || (int)$class->timecreated < \local_grupomakro_core\aula\carrera::VERSIONES_DESDE) {
            return;
        }
        $nombres = [];
        foreach ($items as $it) {
            if ($it->itemmodule === 'assign' && (int)$it->cmid > 0) {
                $nombres[(int)$it->cmid] = (string)$DB->get_field('assign', 'name', ['id' => (int)$it->iteminstance]);
            }
        }
        // Con más de una tarea ya hay versiones, o el docente armó el módulo a su manera: no se agrega nada.
        if (count($nombres) !== 1) {
            return;
        }
        foreach ($sufijos as $sufijo) {
            if (\core_text::strrpos(reset($nombres), $sufijo) !== false) {
                continue; // solo quedó la versión: no hay general de la que partir
            }
            try {
                $nombre = reset($nombres) . ' ' . $sufijo;
                $modelo = self::ultima_version((int)$course->id, $sufijo);
                $result = self::crear_tarea($class, $nombre);
                if ($modelo) {
                    self::copiar_indicaciones($modelo, $result);
                }
            } catch (\Throwable $e) {
                gmk_log("ERROR: modulo {$class->id} sin su version '{$sufijo}': " . $e->getMessage());
            }
        }
    }

    /** La última tarea de la materia con ese final de nombre: id, cmid, intro e introformat; null si no hay. */
    private static function ultima_version(int $courseid, string $sufijo): ?\stdClass {
        global $DB;
        $r = $DB->get_records_sql(
            "SELECT a.id, cm.id AS cmid, a.intro, a.introformat
               FROM {assign} a
               JOIN {course_modules} cm ON cm.instance = a.id AND cm.deletioninprogress = 0
               JOIN {modules} m ON m.id = cm.module AND m.name = 'assign'
              WHERE a.course = :c AND " . $DB->sql_like('a.name', ':n', false) . "
           ORDER BY a.id DESC", ['c' => $courseid, 'n' => '% ' . $DB->sql_like_escape($sufijo)], 0, 1);
        return $r ? reset($r) : null;
    }

    /** Copia el texto y los archivos que el docente puso en la tarea modelo. */
    private static function copiar_indicaciones(\stdClass $modelo, \stdClass $nueva): void {
        global $DB;
        $DB->update_record('assign', (object)['id' => (int)$nueva->instance, 'intro' => $modelo->intro, 'introformat' => $modelo->introformat]);
        $de = \context_module::instance((int)$modelo->cmid)->id;
        $a = \context_module::instance((int)$nueva->coursemodule)->id;
        $fs = get_file_storage();
        foreach (['intro', 'introattachment', 'activityattachment'] as $area) {
            foreach ($fs->get_area_files($de, 'mod_assign', $area, false, 'id', false) as $f) {
                $fs->create_file_from_storedfile(['contextid' => $a], $f);
            }
        }
    }

    /** Tarea estándar de un módulo: 100 puntos, solo archivos (hasta 20), comentarios, anotación PDF y completado al entregar. */
    private static function crear_tarea(\stdClass $class, string $name): \stdClass {
        global $DB;
        $extra = ['allowsubmissionsfromdate' => (int)$class->initdate > 0 ? (int)$class->initdate : 0];
        $result = local_grupomakro_create_express_activity((int)$class->id, 'assign', $name, '', $extra);
        $instance = (int)$result->instance;

        // create_express_activity deja vacíos el máximo de archivos (el estudiante
        // no tendría dónde subir) y activa texto en línea; se alinea con la tarea
        // de práctica 10006, que es la configuración que Académica ya usa.
        $DB->set_field('assign', 'completionsubmit', 1, ['id' => $instance]);
        $config = [
            ['assignsubmission', 'file', 'enabled', 1],
            ['assignsubmission', 'file', 'maxfilesubmissions', 20],
            ['assignsubmission', 'file', 'maxsubmissionsizebytes', 0],
            ['assignsubmission', 'onlinetext', 'enabled', 0],
            ['assignsubmission', 'comments', 'enabled', 1],
            ['assignfeedback', 'comments', 'enabled', 1],
            ['assignfeedback', 'editpdf', 'enabled', 1],
        ];
        foreach ($config as [$subtype, $plugin, $setting, $value]) {
            $where = ['assignment' => $instance, 'subtype' => $subtype, 'plugin' => $plugin, 'name' => $setting];
            $id = $DB->get_field('assign_plugin_config', 'id', $where);
            if ($id) {
                $DB->set_field('assign_plugin_config', 'value', (string)$value, ['id' => $id]);
            } else {
                $DB->insert_record('assign_plugin_config', (object)($where + ['value' => (string)$value]));
            }
        }
        rebuild_course_cache((int)$class->corecourseid, true);
        return $result;
    }

    /**
     * Estado de una actividad para un estudiante (sin archivos).
     */
    public static function item_state(\stdClass $item, int $userid): array {
        global $DB;
        $state = [
            'itemid'          => (int)$item->id,
            'cmid'            => (int)$item->cmid,
            'name'            => (string)$item->itemname,
            'module'          => (string)($item->itemmodule ?? ''),
            'grademax'        => (float)$item->grademax,
            'submission'      => 'none',   // none|new|draft|submitted|reopened
            'submittedat'     => 0,
            'submissionid'    => 0,
            'attemptnumber'   => 0,
            'grade'           => null,     // 0-100
            'gradedat'        => 0,
            'needsgrading'    => false,
            'overridden'      => false,
        ];

        $gg = $DB->get_record('grade_grades', ['itemid' => (int)$item->id, 'userid' => $userid],
            'id, finalgrade, overridden, timemodified');
        if ($gg && $gg->finalgrade !== null && (float)$item->grademax > 0) {
            $state['grade'] = min(round(((float)$gg->finalgrade / (float)$item->grademax) * 100, 2), 100.0);
            $state['gradedat'] = (int)$gg->timemodified;
            $state['overridden'] = !empty($gg->overridden);
        }

        if ($state['module'] === 'assign') {
            $sub = $DB->get_record_sql(
                "SELECT id, status, timemodified, attemptnumber
                   FROM {assign_submission}
                  WHERE assignment = :a AND userid = :u AND groupid = 0 AND latest = 1",
                ['a' => (int)$item->iteminstance, 'u' => $userid], IGNORE_MULTIPLE);
            if ($sub) {
                $state['submission']    = (string)$sub->status;
                $state['submittedat']   = (int)$sub->timemodified;
                $state['submissionid']  = (int)$sub->id;
                $state['attemptnumber'] = (int)$sub->attemptnumber;
                $ag = $DB->get_record_sql(
                    "SELECT grade, timemodified FROM {assign_grades}
                      WHERE assignment = :a AND userid = :u AND attemptnumber = :n",
                    ['a' => (int)$item->iteminstance, 'u' => $userid, 'n' => (int)$sub->attemptnumber],
                    IGNORE_MULTIPLE);
                $assigngraded = $ag && $ag->grade !== null && (float)$ag->grade >= 0;
                if ($sub->status === 'submitted') {
                    // Pendiente si nunca se calificó, o si volvió a entregar después de la nota.
                    $lastgrade = max($assigngraded ? (int)$ag->timemodified : 0,
                        $state['grade'] !== null ? $state['gradedat'] : 0);
                    $state['needsgrading'] = ($state['grade'] === null && !$assigngraded)
                        || ((int)$sub->timemodified > $lastgrade && $lastgrade > 0);
                }
            }
        }
        return $state;
    }

    /**
     * Resume los estados de las actividades de una inscripción.
     */
    public static function summarize(array $states): string {
        if (empty($states)) {
            return self::SUMMARY_NONE;
        }
        $graded = 0;
        foreach ($states as $s) {
            if ($s['needsgrading']) {
                return self::SUMMARY_PENDING;
            }
            if ($s['grade'] !== null) {
                $graded++;
            }
        }
        if ($graded === count($states)) {
            return self::SUMMARY_GRADED;
        }
        return $graded > 0 ? self::SUMMARY_PARTIAL : self::SUMMARY_NONE;
    }

    /**
     * Estado de entrega por inscripción para una clase módulo.
     *
     * @return array [enrollmentid => ['summary'=>..., 'lastsubmission'=>ts, 'activities'=>[...]]]
     */
    public static function class_overview(int $classid): array {
        global $DB;
        $class = $DB->get_record('gmk_class', ['id' => $classid],
            'id, corecourseid, gradecategoryid, coursesectionid', MUST_EXIST);
        $items = self::get_items($class);
        $out = [];
        $enrollments = $DB->get_records('gmk_module_enrollment', ['classid' => $classid], '', 'id, userid');
        $ispractice = self::is_practice_course((int)$class->corecourseid);
        $withreport = $ispractice ? self::enrollments_with_report(array_keys($enrollments)) : [];
        foreach ($enrollments as $e) {
            $states = [];
            $last = 0;
            foreach ($items as $it) {
                $st = self::item_state($it, (int)$e->userid);
                if (in_array($st['submission'], ['submitted', 'draft'], true)) {
                    $last = max($last, $st['submittedat']);
                }
                $states[] = $st;
            }
            $out[(int)$e->id] = [
                'summary'        => self::summarize($states),
                'lastsubmission' => $last,
                'activities'     => $states,
                'ispractice'     => $ispractice,
                'hasreport'      => !empty($withreport[(int)$e->id]),
            ];
        }
        return $out;
    }

    /**
     * Cantidad de entregas por calificar (inscripciones activas) por clase módulo.
     *
     * @return array [classid => count]
     */
    public static function pending_counts(): array {
        global $DB;
        // Candidatas baratas: entregas 'submitted' de tareas en la sección de módulos
        // con inscripción activa. Luego se confirma con item_state (re-entregas, notas).
        $rows = $DB->get_records_sql(
            "SELECT e.id AS enrollmentid, e.classid, e.userid
               FROM {gmk_module_enrollment} e
               JOIN {gmk_class} gc ON gc.id = e.classid AND gc.is_module = 1
               JOIN {course_modules} cm ON cm.section = gc.coursesectionid AND cm.deletioninprogress = 0
               JOIN {modules} m ON m.id = cm.module AND m.name = 'assign'
               JOIN {assign_submission} s ON s.assignment = cm.instance AND s.userid = e.userid
                                         AND s.latest = 1 AND s.status = 'submitted'
              WHERE e.status = 'active'"
        );
        $counts = [];
        $classcache = [];
        foreach ($rows as $r) {
            $cid = (int)$r->classid;
            if (!isset($classcache[$cid])) {
                $class = $DB->get_record('gmk_class', ['id' => $cid],
                    'id, corecourseid, gradecategoryid, coursesectionid');
                $classcache[$cid] = $class ? self::get_items($class) : [];
            }
            foreach ($classcache[$cid] as $it) {
                if (self::item_state($it, (int)$r->userid)['needsgrading']) {
                    $counts[$cid] = ($counts[$cid] ?? 0) + 1;
                    break;
                }
            }
        }
        return $counts;
    }

    /**
     * Detalle de la entrega de una inscripción: actividades, archivos y retroalimentación.
     */
    public static function enrollment_detail(int $enrollmentid): array {
        global $DB, $CFG;
        $e = $DB->get_record('gmk_module_enrollment', ['id' => $enrollmentid], '*', MUST_EXIST);
        $class = $DB->get_record('gmk_class', ['id' => $e->classid],
            'id, corecourseid, gradecategoryid, coursesectionid', MUST_EXIST);
        $user = $DB->get_record('user', ['id' => $e->userid], 'id, firstname, lastname, email');
        $fs = get_file_storage();
        $activities = [];
        foreach (self::get_items($class) as $it) {
            $st = self::item_state($it, (int)$e->userid);
            $st['files'] = [];
            $st['onlinetext'] = '';
            $st['feedback'] = '';
            $st['moodleurl'] = '';
            $st['gradeurl'] = '';
            if ($st['module'] === 'assign' && $st['cmid'] > 0) {
                $ctx = \context_module::instance($st['cmid']);
                $st['moodleurl'] = (new \moodle_url('/mod/assign/view.php', ['id' => $st['cmid']]))->out(false);
                $st['gradeurl'] = (new \moodle_url('/mod/assign/view.php',
                    ['id' => $st['cmid'], 'action' => 'grader', 'userid' => (int)$e->userid]))->out(false);
                if ($st['submissionid'] > 0) {
                    $files = $fs->get_area_files($ctx->id, 'assignsubmission_file', 'submission_files',
                        $st['submissionid'], 'filename', false);
                    foreach ($files as $f) {
                        $st['files'][] = [
                            'id'       => (int)$f->get_id(),
                            'filename' => $f->get_filename(),
                            'filesize' => (int)$f->get_filesize(),
                            'mimetype' => (string)$f->get_mimetype(),
                            'url'      => (new \moodle_url('/local/grupomakro_core/pages/module_submission_file.php',
                                ['enrollmentid' => $enrollmentid, 'fileid' => $f->get_id()]))->out(false),
                        ];
                    }
                    $ot = $DB->get_record('assignsubmission_onlinetext',
                        ['submission' => $st['submissionid']], 'onlinetext', IGNORE_MULTIPLE);
                    if ($ot && trim(strip_tags((string)$ot->onlinetext)) !== '') {
                        $st['onlinetext'] = format_text($ot->onlinetext, FORMAT_HTML, ['context' => $ctx]);
                    }
                }
                // Comentario de retroalimentación del intento actual.
                $fb = $DB->get_record_sql(
                    "SELECT fc.commenttext
                       FROM {assign_grades} ag
                       JOIN {assignfeedback_comments} fc ON fc.grade = ag.id
                      WHERE ag.assignment = :a AND ag.userid = :u AND ag.attemptnumber = :n",
                    ['a' => (int)$it->iteminstance, 'u' => (int)$e->userid, 'n' => (int)$st['attemptnumber']],
                    IGNORE_MULTIPLE);
                if ($fb) {
                    $st['feedback'] = trim(html_to_text((string)$fb->commenttext, 0, false));
                }
            }
            if ($st['feedback'] === '') {
                $gg = $DB->get_record('grade_grades', ['itemid' => (int)$it->id, 'userid' => (int)$e->userid], 'feedback');
                if ($gg && trim((string)$gg->feedback) !== '') {
                    $st['feedback'] = trim(html_to_text((string)$gg->feedback, 0, false));
                }
            }
            $activities[] = $st;
        }
        $ispractice = self::is_practice_course((int)$class->corecourseid);
        return [
            'enrollmentid' => (int)$e->id,
            'status'       => (string)$e->status,
            'userid'       => (int)$e->userid,
            'fullname'     => $user ? fullname($user) : '',
            'email'        => $user ? $user->email : '',
            'duedate'      => (int)$e->duedate,
            'activities'   => $activities,
            'ispractice'   => $ispractice,
            'report'       => $ispractice ? self::report_info((int)$e->id) : null,
        ];
    }

    /**
     * Guarda notas (0-100) y retroalimentación de las actividades del módulo.
     *
     * Para tareas (assign) usa la API de la tarea cuando el usuario puede
     * calificarlas: queda como si la hubiera calificado el docente (nota en la
     * tarea, comentario visible al estudiante y libro de calificaciones
     * sincronizado). Si no tiene ese permiso, o la actividad no es una tarea,
     * escribe la nota y el comentario directamente en el libro de calificaciones.
     *
     * @param array $grades [['itemid'=>int, 'grade'=>float 0-100, 'feedback'=>string], ...]
     * @return array ['saved'=>n, 'activities'=>estado actualizado]
     */
    public static function save_grades(int $enrollmentid, array $grades): array {
        global $DB, $CFG, $USER;
        require_once($CFG->libdir . '/gradelib.php');
        require_once($CFG->dirroot . '/mod/assign/locallib.php');

        $e = $DB->get_record('gmk_module_enrollment', ['id' => $enrollmentid], '*', MUST_EXIST);
        $class = $DB->get_record('gmk_class', ['id' => $e->classid],
            'id, corecourseid, gradecategoryid, coursesectionid', MUST_EXIST);
        $items = [];
        foreach (self::get_items($class) as $it) {
            $items[(int)$it->id] = $it;
        }
        $userid = (int)$e->userid;
        $saved = 0;
        foreach ($grades as $g) {
            $itemid = (int)($g['itemid'] ?? 0);
            if (!isset($items[$itemid]) || !isset($g['grade']) || $g['grade'] === '' || $g['grade'] === null) {
                continue;
            }
            $it = $items[$itemid];
            $pct = max(0.0, min(100.0, (float)$g['grade']));
            $feedback = trim((string)($g['feedback'] ?? ''));

            $usedassign = false;
            if ($it->itemmodule === 'assign' && (int)$it->cmid > 0) {
                $ctx = \context_module::instance((int)$it->cmid);
                if (has_capability('mod/assign:grade', $ctx)) {
                    list($course, $cm) = get_course_and_cm_from_cmid((int)$it->cmid, 'assign');
                    $assign = new \assign($ctx, $cm, $course);
                    $instance = $assign->get_instance();
                    if ((float)$instance->grade > 0) {
                        // Si la nota del libro estaba sobrescrita a mano, la tarea no la
                        // podría actualizar: se libera para que la nueva nota llegue.
                        $gg = \grade_grade::fetch(['itemid' => $itemid, 'userid' => $userid]);
                        if ($gg && !empty($gg->overridden)) {
                            $gg->set_overridden(false);
                        }
                        $data = new \stdClass();
                        $data->grade = round(($pct / 100.0) * (float)$instance->grade, 5);
                        $data->attemptnumber = -1;
                        $data->addattempt = 0;
                        $data->applytoall = 0;
                        $data->workflowstate = '';
                        $data->assignfeedbackcomments_editor = [
                            'text'   => $feedback !== '' ? format_text($feedback, FORMAT_PLAIN) : '',
                            'format' => FORMAT_HTML,
                        ];
                        $assign->save_grade($userid, $data);
                        $usedassign = true;
                    }
                }
            }
            if (!$usedassign) {
                $gi = \grade_item::fetch(['id' => $itemid]);
                if ($gi && (float)$gi->grademax > 0) {
                    $gi->update_final_grade($userid, ($pct / 100.0) * (float)$gi->grademax, 'gmk_module_grading',
                        $feedback !== '' ? $feedback : false, FORMAT_PLAIN, (int)$USER->id);
                }
            }
            $saved++;
        }
        $states = [];
        foreach ($items as $it) {
            $states[] = self::item_state($it, $userid);
        }
        return ['saved' => $saved, 'summary' => self::summarize($states), 'activities' => $states];
    }

    /**
     * Completa la inscripción de un estudiante con la nota que ya tiene, como «Completar» en Gestión de Módulos
     * (ajax.php, update_module_enrollment): cierra su inscripción, cierra la clase si ya no queda nadie activo y deja
     * nota y estado en gmk_course_progre. Con una entrega sin calificar o sin nota no completa nada.
     *
     * @return array ['ok' => bool, 'mensaje' => string, 'nota' => float]
     */
    public static function completar(int $classid, int $userid): array {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/local/grupomakro_core/locallib.php');
        $no = fn(string $m) => ['ok' => false, 'mensaje' => $m, 'nota' => 0.0];

        $class = $DB->get_record('gmk_class', ['id' => $classid, 'is_module' => 1]);
        $e = $class ? $DB->get_record('gmk_module_enrollment', ['classid' => $classid, 'userid' => $userid],
            '*', IGNORE_MULTIPLE) : false;
        if (!$e) {
            return $no('El estudiante no está en ese módulo');
        }
        if ($e->status === 'completed') {
            return $no('El módulo de este estudiante ya estaba completado');
        }
        if (self::is_practice_course((int)$class->corecourseid)) {
            return $no('La práctica se cierra en Práctica profesional');
        }
        $nota = null;
        $ultima = -1;
        $anuladas = $DB->get_records_menu('gmk_aula_tarea', ['classid' => $classid, 'anulada' => 1], '', 'cmid, id');
        foreach (self::get_items($class) as $it) {
            if (isset($anuladas[(int)$it->cmid])) {
                continue; // Anulada: ni se califica ni cuenta.
            }
            $st = self::item_state($it, $userid);
            if ($st['needsgrading']) {
                return $no('Falta calificar «' . $st['name'] . '»');
            }
            // Con varias actividades vale la calificada más recientemente, igual que en Gestión de Módulos.
            if ($st['grade'] !== null && $st['gradedat'] >= $ultima) {
                $ultima = $st['gradedat'];
                $nota = (float)$st['grade'];
            }
        }
        if ($nota === null) {
            return $no('El estudiante todavía no tiene nota en este módulo');
        }

        $now = time();
        $tx = $DB->start_delegated_transaction();
        $DB->update_record('gmk_module_enrollment', (object)['id' => $e->id, 'status' => 'completed',
            'usermodified' => (int)$USER->id, 'timemodified' => $now]);
        if (empty($class->closed)
                && !$DB->record_exists('gmk_module_enrollment', ['classid' => $classid, 'status' => 'active'])) {
            $DB->set_field('gmk_class', 'closed', 1, ['id' => $classid]);
        }
        $progre = $DB->get_record('gmk_course_progre', ['userid' => $userid, 'classid' => $classid], 'id', IGNORE_MULTIPLE);
        if (!$progre) {
            // La fila de su plan (primero el activo); las de plan 0 son huérfanas y no reciben la nota.
            $rows = $DB->get_records_sql(
                "SELECT p.id
                   FROM {gmk_course_progre} p
              LEFT JOIN {local_learning_users} lu ON lu.userid = p.userid AND lu.learningplanid = p.learningplanid
                                                 AND lu.status = 'activo'
                  WHERE p.userid = :uid AND p.courseid = :cid AND p.learningplanid > 0
               ORDER BY CASE WHEN lu.id IS NULL THEN 1 ELSE 0 END, p.id",
                ['uid' => $userid, 'cid' => (int)$class->corecourseid], 0, 1);
            $progre = reset($rows);
        }
        if ($progre) {
            $DB->update_record('gmk_course_progre', (object)['id' => $progre->id,
                'status' => gmk_classify_student_grade($nota, 0), 'grade' => $nota, 'progress' => 100, 'timemodified' => $now]);
            $DB->delete_records_select('gmk_course_progre', 'userid = :u AND courseid = :c AND learningplanid = 0 AND id <> :id',
                ['u' => $userid, 'c' => (int)$class->corecourseid, 'id' => $progre->id]);
        }
        $tx->allow_commit();
        return ['ok' => true, 'mensaje' => '', 'nota' => $nota];
    }

    /**
     * Asigna (o quita, con 0) el docente de un módulo. No usa update_class: un módulo no tiene horario ni fecha de fin, y esa
     * función los recalcula y manda a rehacer las actividades de la clase.
     *
     * @return array ['ok' => bool, 'mensaje' => string]
     */
    public static function asignar_docente(int $classid, int $docid): array {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/local/grupomakro_core/locallib.php');
        require_once($CFG->dirroot . '/group/lib.php');
        $no = fn(string $m) => ['ok' => false, 'mensaje' => $m];

        $class = $DB->get_record('gmk_class', ['id' => $classid, 'is_module' => 1]);
        if (!$class) {
            return $no('Ese grupo no es un módulo');
        }
        if (!empty($class->closed)) {
            return $no('El módulo ya cerró: su docente no se cambia');
        }
        $antes = (int)$class->instructorid;
        if ($antes === $docid) {
            return ['ok' => true, 'mensaje' => ''];
        }
        if ($docid > 0) {
            if (!$DB->record_exists('user', ['id' => $docid, 'deleted' => 0, 'suspended' => 0])) {
                return $no('Ese docente no tiene un usuario activo en Moodle');
            }
            if ($DB->record_exists('gmk_module_enrollment', ['classid' => $classid, 'userid' => $docid])) {
                return $no('Esa persona es estudiante de este módulo');
            }
            $plugin = enrol_get_plugin('manual');
            $instancia = $DB->get_record('enrol', ['courseid' => (int)$class->corecourseid, 'enrol' => 'manual',
                'status' => ENROL_INSTANCE_ENABLED], '*', IGNORE_MULTIPLE);
            $rol = (int)$DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
            if (!$plugin || !$instancia || !$rol) {
                return $no('La asignatura no permite inscribir docentes en Moodle: avisa a TI');
            }
            $plugin->enrol_user($instancia, $docid, $rol);
        }
        $cambio = ['id' => $classid, 'instructorid' => $docid, 'usermodified' => (int)$USER->id, 'timemodified' => time()];
        $apoyo = (int)($class->supportinstructorid ?? 0);
        if ($docid > 0 && $apoyo === $docid) {
            $cambio['supportinstructorid'] = null;
        }
        $DB->update_record('gmk_class', (object)$cambio);
        if ((int)$class->groupid > 0) {
            if ($antes > 0 && $antes !== $apoyo) {
                groups_remove_member((int)$class->groupid, $antes);
            }
            if ($docid > 0) {
                groups_add_member((int)$class->groupid, $docid);
            }
        }
        return ['ok' => true, 'mensaje' => ''];
    }

    // ── Informe de evaluación de la práctica profesional ─────────────────────
    // Lo sube Académica (no el estudiante) al calificar. Se guarda en el
    // almacenamiento de archivos de Moodle, contexto de sistema, componente
    // local_grupomakro_core, área practice_eval_report, itemid = id de la
    // inscripción al módulo (gmk_module_enrollment): queda atado a esa práctica.

    const REPORT_AREA = 'practice_eval_report';
    const REPORT_MAXBYTES = 20971520; // 20 MB.
    const REPORT_EXTENSIONS = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];

    /**
     * ¿El curso es de práctica profesional? Mismas asignaturas que la
     * planificación trata "sin horario" (configurable; por nombre si no se configuró).
     */
    /**
     * Hace que las actividades del módulo respeten el plazo del estudiante.
     *
     * El plazo de cada estudiante vive en gmk_module_enrollment.duedate, pero la
     * tarea del módulo puede tener su propia fecha límite general (la pone
     * Académica al configurar el periodo). El portal trata esa fecha como cierre
     * definitivo, así que al extender el plazo del módulo el envío seguía cerrado
     * (caso 2026-12-22: 10012, extensión al 20-ene y la tarea cerrada el 21-dic).
     * Aquí se concede a ese estudiante una prórroga (tareas) o una excepción de
     * cierre (cuestionarios) hasta su plazo. Nunca acorta una fecha ya concedida.
     *
     * @return int número de actividades ajustadas
     */
    public static function sync_user_deadline(int $enrollmentid): int {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/mod/assign/locallib.php');
        require_once($CFG->dirroot . '/mod/quiz/lib.php');

        $enr = $DB->get_record('gmk_module_enrollment', ['id' => $enrollmentid]);
        if (!$enr || $enr->status !== 'active' || (int)$enr->duedate <= 0) {
            return 0;
        }
        $class = $DB->get_record('gmk_class', ['id' => (int)$enr->classid], 'id, corecourseid, coursesectionid');
        if (!$class || (int)$class->coursesectionid <= 0) {
            return 0;
        }
        $due = (int)$enr->duedate;
        $userid = (int)$enr->userid;
        $changed = 0;

        $cms = $DB->get_records_sql(
            "SELECT cm.id, cm.instance, m.name AS modname
               FROM {course_modules} cm
               JOIN {modules} m ON m.id = cm.module
              WHERE cm.section = :sectionid AND cm.deletioninprogress = 0
                AND m.name IN ('assign', 'quiz')",
            ['sectionid' => (int)$class->coursesectionid]);

        foreach ($cms as $cm) {
            if ($cm->modname === 'assign') {
                $a = $DB->get_record('assign', ['id' => (int)$cm->instance], 'id, duedate, cutoffdate');
                if (!$a) {
                    continue;
                }
                $closesbefore = ((int)$a->duedate > 0 && (int)$a->duedate < $due)
                    || ((int)$a->cutoffdate > 0 && (int)$a->cutoffdate < $due);
                if (!$closesbefore) {
                    continue;
                }
                list($course, $cminfo) = get_course_and_cm_from_cmid((int)$cm->id, 'assign');
                $assign = new \assign(\context_module::instance((int)$cm->id), $cminfo, $course);
                $flags = $assign->get_user_flags($userid, true);
                $old = (int)$flags->extensionduedate;
                if ($old >= $due) {
                    continue;
                }
                $flags->extensionduedate = $due;
                if ($assign->update_user_flags($flags)) {
                    \mod_assign\event\extension_granted::create_from_assign($assign, $userid)->trigger();
                    $DB->insert_record('gmk_assignment_extension_log', (object)[
                        'modname' => 'assign', 'assignid' => (int)$a->id, 'userid' => $userid,
                        'old_duedate' => $old ?: null, 'new_duedate' => $due,
                        'actor_userid' => isset($USER->id) ? (int)$USER->id : 0,
                        'reason' => 'Plazo del módulo (inscripción ' . (int)$enr->id . ')',
                        'timecreated' => time(),
                    ]);
                    $changed++;
                }
            } else {
                $q = $DB->get_record('quiz', ['id' => (int)$cm->instance], '*');
                if (!$q || (int)$q->timeclose <= 0 || (int)$q->timeclose >= $due) {
                    continue;
                }
                $ovr = $DB->get_record('quiz_overrides', ['quiz' => (int)$q->id, 'userid' => $userid]);
                if ($ovr && (int)$ovr->timeclose >= $due) {
                    continue;
                }
                if ($ovr) {
                    $ovr->timeclose = $due;
                    $DB->update_record('quiz_overrides', $ovr);
                } else {
                    $ovr = (object)['quiz' => (int)$q->id, 'userid' => $userid, 'timeclose' => $due];
                    $ovr->id = $DB->insert_record('quiz_overrides', $ovr);
                }
                quiz_update_events($q, $ovr);
                \cache::make('mod_quiz', 'overrides')->delete("{$q->id}_u_{$userid}");
                $changed++;
            }
        }
        return $changed;
    }

    /**
     * Aplica sync_user_deadline() a todas las inscripciones activas con plazo vigente.
     * Lo corre la tarea horaria: cubre actividades nuevas o fechas cambiadas después
     * de inscribir.
     *
     * @return int actividades ajustadas
     */
    public static function sync_all_deadlines(): int {
        global $DB;
        $ids = $DB->get_fieldset_select('gmk_module_enrollment', 'id',
            'status = :s AND duedate > :now', ['s' => 'active', 'now' => time()]);
        $total = 0;
        foreach ($ids as $id) {
            try {
                $total += self::sync_user_deadline((int)$id);
            } catch (\Throwable $e) {
                debugging("sync_user_deadline({$id}): " . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }
        return $total;
    }

    public static function is_practice_course(int $courseid): bool {
        static $ids = null;
        if ($ids === null) {
            $ids = \local_grupomakro_core\local\planning\planning_config::unscheduled_subjects()['ids'];
        }
        return $courseid > 0 && isset($ids[$courseid]);
    }

    /** ¿La inscripción es a un módulo de práctica profesional? */
    public static function is_practice_enrollment(int $enrollmentid): bool {
        global $DB;
        $courseid = $DB->get_field_sql(
            "SELECT gc.corecourseid FROM {gmk_module_enrollment} e JOIN {gmk_class} gc ON gc.id = e.classid
              WHERE e.id = :id", ['id' => $enrollmentid]);
        return self::is_practice_course((int)$courseid);
    }

    /** Archivo del informe de una inscripción, o null. */
    public static function get_report_file(int $enrollmentid): ?\stored_file {
        $files = get_file_storage()->get_area_files(\context_system::instance()->id, 'local_grupomakro_core',
            self::REPORT_AREA, $enrollmentid, 'timemodified DESC, id DESC', false);
        return $files ? reset($files) : null;
    }

    /** Datos del informe para la pantalla, o null si no hay. */
    public static function report_info(int $enrollmentid): ?array {
        global $DB;
        $f = self::get_report_file($enrollmentid);
        if (!$f) {
            return null;
        }
        $by = $f->get_userid() ? $DB->get_record('user', ['id' => $f->get_userid()],
            'id, firstname, lastname, firstnamephonetic, lastnamephonetic, middlename, alternatename') : null;
        $url = new \moodle_url('/local/grupomakro_core/pages/module_report_file.php', ['enrollmentid' => $enrollmentid]);
        return [
            'filename'   => $f->get_filename(),
            'filesize'   => (int)$f->get_filesize(),
            'mimetype'   => (string)$f->get_mimetype(),
            'uploadedat' => (int)$f->get_timemodified(),
            'uploadedby' => $by ? fullname($by) : '',
            'url'        => $url->out(false),
        ];
    }

    /** Inscripciones (de la lista) que ya tienen informe: [enrollmentid => true]. */
    public static function enrollments_with_report(array $enrollmentids): array {
        global $DB;
        if (!$enrollmentids) {
            return [];
        }
        list($in, $p) = $DB->get_in_or_equal(array_map('intval', $enrollmentids), SQL_PARAMS_NAMED);
        $p['ctx'] = \context_system::instance()->id;
        $p['area'] = self::REPORT_AREA;
        $rows = $DB->get_fieldset_sql(
            "SELECT DISTINCT itemid FROM {files}
              WHERE contextid = :ctx AND component = 'local_grupomakro_core' AND filearea = :area
                AND filename <> '.' AND itemid $in", $p);
        return array_fill_keys(array_map('intval', $rows), true);
    }

    /**
     * Guarda (o reemplaza) el informe de evaluación de una inscripción de práctica.
     *
     * @param array $upload entrada de $_FILES
     * @return array report_info
     */
    public static function save_report(int $enrollmentid, array $upload): array {
        global $USER;
        $e = self::require_practice_enrollment($enrollmentid);
        if (empty($upload) || !isset($upload['error']) || (int)$upload['error'] !== UPLOAD_ERR_OK
                || empty($upload['tmp_name']) || !is_uploaded_file($upload['tmp_name'])) {
            $code = (int)($upload['error'] ?? UPLOAD_ERR_NO_FILE);
            throw new \moodle_exception('generalexceptionmessage', 'error', '',
                in_array($code, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                    ? 'El archivo es demasiado grande.' : 'No se recibió el archivo del informe.');
        }
        if ((int)$upload['size'] <= 0 || (int)$upload['size'] > self::REPORT_MAXBYTES) {
            throw new \moodle_exception('generalexceptionmessage', 'error', '',
                'El informe debe pesar menos de 20 MB.');
        }
        $filename = clean_param(basename((string)$upload['name']), PARAM_FILE);
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if ($filename === '' || !in_array($ext, self::REPORT_EXTENSIONS, true)) {
            throw new \moodle_exception('generalexceptionmessage', 'error', '',
                'Formato no permitido. Suba el informe en PDF, Word (doc/docx) o imagen (jpg/png).');
        }
        $fs = get_file_storage();
        $ctxid = \context_system::instance()->id;
        // Un informe por inscripción: el nuevo reemplaza al anterior.
        $fs->delete_area_files($ctxid, 'local_grupomakro_core', self::REPORT_AREA, (int)$e->id);
        $fs->create_file_from_pathname([
            'contextid' => $ctxid,
            'component' => 'local_grupomakro_core',
            'filearea'  => self::REPORT_AREA,
            'itemid'    => (int)$e->id,
            'filepath'  => '/',
            'filename'  => $filename,
            'userid'    => (int)$USER->id,
        ], $upload['tmp_name']);
        return self::report_info((int)$e->id);
    }

    /** Quita el informe de una inscripción (solo si el módulo sigue activo). */
    public static function delete_report(int $enrollmentid): void {
        $e = self::require_practice_enrollment($enrollmentid);
        if ($e->status !== 'active') {
            throw new \moodle_exception('generalexceptionmessage', 'error', '',
                'La práctica ya está completada: el informe se puede reemplazar, pero no quitar.');
        }
        get_file_storage()->delete_area_files(\context_system::instance()->id, 'local_grupomakro_core',
            self::REPORT_AREA, (int)$e->id);
    }

    /** Informes de un estudiante (para su ficha): [['corecourseid', 'enrollmentid', ...report_info], ...]. */
    public static function student_reports(int $userid): array {
        global $DB;
        $rows = $DB->get_records_sql(
            "SELECT e.id, e.status, gc.corecourseid, gc.name AS classname
               FROM {gmk_module_enrollment} e
               JOIN {gmk_class} gc ON gc.id = e.classid
              WHERE e.userid = :u
           ORDER BY e.id DESC", ['u' => $userid]);
        $with = self::enrollments_with_report(array_keys($rows));
        $out = [];
        foreach ($rows as $r) {
            if (empty($with[(int)$r->id])) {
                continue;
            }
            $info = self::report_info((int)$r->id);
            if ($info) {
                $out[] = ['enrollmentid' => (int)$r->id, 'corecourseid' => (int)$r->corecourseid,
                    'classname' => (string)$r->classname, 'status' => (string)$r->status] + $info;
            }
        }
        return $out;
    }

    private static function require_practice_enrollment(int $enrollmentid): \stdClass {
        global $DB;
        $e = $DB->get_record('gmk_module_enrollment', ['id' => $enrollmentid], 'id, classid, userid, status', MUST_EXIST);
        $courseid = (int)$DB->get_field('gmk_class', 'corecourseid', ['id' => $e->classid]);
        if (!self::is_practice_course($courseid)) {
            throw new \moodle_exception('generalexceptionmessage', 'error', '',
                'El informe de evaluación solo aplica a módulos de práctica profesional.');
        }
        return $e;
    }

    /**
     * Archivo entregado por el estudiante de una inscripción (o null si no le pertenece).
     */
    public static function get_submission_file(int $enrollmentid, int $fileid): ?\stored_file {
        global $DB;
        $e = $DB->get_record('gmk_module_enrollment', ['id' => $enrollmentid], 'id, classid, userid', MUST_EXIST);
        $class = $DB->get_record('gmk_class', ['id' => $e->classid],
            'id, corecourseid, gradecategoryid, coursesectionid', MUST_EXIST);
        $file = get_file_storage()->get_file_by_id($fileid);
        if (!$file || $file->is_directory() || $file->get_component() !== 'assignsubmission_file'
                || $file->get_filearea() !== 'submission_files') {
            return null;
        }
        foreach (self::get_items($class) as $it) {
            if ($it->itemmodule !== 'assign' || (int)$it->cmid <= 0) {
                continue;
            }
            $ctx = \context_module::instance((int)$it->cmid);
            if ((int)$file->get_contextid() !== (int)$ctx->id) {
                continue;
            }
            $ok = $DB->record_exists('assign_submission', [
                'id' => (int)$file->get_itemid(), 'assignment' => (int)$it->iteminstance, 'userid' => (int)$e->userid]);
            return $ok ? $file : null;
        }
        return null;
    }
}
