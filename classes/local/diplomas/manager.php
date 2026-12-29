<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Manager for the Diploma module: eligibility, templates, generation, public verification.
 *
 * @package    local_grupomakro_core
 * @copyright  2024 Solutto Consulting
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_grupomakro_core\local\diplomas;

defined('MOODLE_INTERNAL') || die();

use context_system;
use core_text;
use core_user;
use dml_exception;
use moodle_exception;
use moodle_url;
use stdClass;
use stored_file;

/**
 * Diplomas manager.
 */
class manager {
    /** File area for background images. */
    public const FILEAREA_BACKGROUND = 'diploma_background';
    /** File area for generated diploma PDFs. */
    public const FILEAREA_DOCUMENT = 'diploma_document';

    /** Field type: dynamic variable from student record. */
    public const FIELD_VARIABLE = 'variable';
    /** Field type: custom text, can include placeholders. */
    public const FIELD_CUSTOM = 'custom';
    /** Field type: static text (no variable substitution). */
    public const FIELD_STATIC = 'static';
    /** Field type: QR code linking to public verification URL. */
    public const FIELD_QR = 'qr';

    /** Status: diploma issued and currently valid. */
    public const STATUS_GENERATED = 'generated';
    /** Status: diploma issued but later revoked. */
    public const STATUS_REVOKED = 'revoked';

    /**
     * Catalog of supported variables (code => [label, resolver callable]).
     *
     * Resolvers receive ($user, $learningplan, $generation, $template) and return string.
     *
     * @return array<string, array{label:string,resolve:callable}>
     */
    public static function get_variable_catalog(): array {
        return [
            'fullname' => [
                'label' => get_string('diploma_var_fullname', 'local_grupomakro_core'),
                'resolve' => function (stdClass $user): string {
                    return trim(fullname($user));
                },
            ],
            'reverse_fullname' => [
                'label' => get_string('diploma_var_reverse_fullname', 'local_grupomakro_core'),
                'resolve' => function (stdClass $user): string {
                    $surname = trim((string)$user->lastname);
                    $given = trim((string)$user->firstname);
                    if ($surname === '' && $given === '') { return ''; }
                    if ($surname === '') { return $given; }
                    if ($given === '') { return $surname; }
                    return $surname . ' ' . $given;
                },
            ],
            'firstname' => [
                'label' => get_string('diploma_var_firstname', 'local_grupomakro_core'),
                'resolve' => function (stdClass $user): string {
                    return (string)$user->firstname;
                },
            ],
            'lastname' => [
                'label' => get_string('diploma_var_lastname', 'local_grupomakro_core'),
                'resolve' => function (stdClass $user): string {
                    return (string)$user->lastname;
                },
            ],
            'idnumber' => [
                'label' => get_string('diploma_var_idnumber', 'local_grupomakro_core'),
                'resolve' => function (stdClass $user): string {
                    return (string)$user->idnumber;
                },
            ],
            'documentnumber' => [
                'label' => get_string('diploma_var_documentnumber', 'local_grupomakro_core'),
                'resolve' => function (stdClass $user): string {
                    return self::resolve_user_custom_field($user->id, 'documentnumber');
                },
            ],
            'email' => [
                'label' => get_string('diploma_var_email', 'local_grupomakro_core'),
                'resolve' => function (stdClass $user): string {
                    return (string)$user->email;
                },
            ],
            'phone' => [
                'label' => get_string('diploma_var_phone', 'local_grupomakro_core'),
                'resolve' => function (stdClass $user): string {
                    $phone1 = self::resolve_user_custom_field($user->id, 'phone1');
                    $phone2 = self::resolve_user_custom_field($user->id, 'phone2');
                    foreach ([$phone1, $phone2] as $p) {
                        if ($p !== '') {
                            return $p;
                        }
                    }
                    return '';
                },
            ],
            'address' => [
                'label' => get_string('diploma_var_address', 'local_grupomakro_core'),
                'resolve' => function (stdClass $user): string {
                    return self::resolve_user_custom_field($user->id, 'address');
                },
            ],
            'career' => [
                'label' => get_string('diploma_var_career', 'local_grupomakro_core'),
                'resolve' => function (stdClass $user, ?stdClass $lp = null): string {
                    if ($lp && !empty($lp->planname)) {
                        return (string)$lp->planname;
                    }
                    return self::resolve_user_learning_plan_name($user->id);
                },
            ],
            'learningplan' => [
                'label' => get_string('diploma_var_learningplan', 'local_grupomakro_core'),
                'resolve' => function (stdClass $user, ?stdClass $lp = null): string {
                    if ($lp && !empty($lp->planname)) {
                        return (string)$lp->planname;
                    }
                    return self::resolve_user_learning_plan_name($user->id);
                },
            ],
            'period' => [
                'label' => get_string('diploma_var_period', 'local_grupomakro_core'),
                'resolve' => function (stdClass $user, ?stdClass $lp = null): string {
                    return $lp && !empty($lp->periodname) ? (string)$lp->periodname : '';
                },
            ],
            'subperiod' => [
                'label' => get_string('diploma_var_subperiod', 'local_grupomakro_core'),
                'resolve' => function (stdClass $user, ?stdClass $lp = null): string {
                    return $lp && !empty($lp->subperiodname) ? (string)$lp->subperiodname : '';
                },
            ],
            'issue_date' => [
                'label' => get_string('diploma_var_issue_date', 'local_grupomakro_core'),
                'resolve' => function (stdClass $user, ?stdClass $lp = null, ?stdClass $generation = null): string {
                    $ts = $generation ? (int)$generation->issued_at : time();
                    return userdate($ts, get_string('strftimedatefullshort'));
                },
            ],
            'diploma_number' => [
                'label' => get_string('diploma_var_diploma_number', 'local_grupomakro_core'),
                'resolve' => function (stdClass $user, ?stdClass $lp = null, ?stdClass $generation = null): string {
                    return $generation ? (string)$generation->diploma_number : '';
                },
            ],
            'diploma_version' => [
                'label' => get_string('diploma_var_diploma_version', 'local_grupomakro_core'),
                'resolve' => function (stdClass $user, ?stdClass $lp = null, ?stdClass $generation = null): string {
                    return $generation ? 'v' . (int)$generation->version : '';
                },
            ],
            'institution' => [
                'label' => get_string('diploma_var_institution', 'local_grupomakro_core'),
                'resolve' => function (): string {
                    $configured = (string)get_config('local_grupomakro_core', 'institutionname');
                    if ($configured !== '') {
                        return $configured;
                    }
                    $enlabel = get_string('diploma_var_institution', 'local_grupomakro_core');
                    if (current_language() === 'en' && $enlabel === 'Institution name') {
                        return 'Grupo Makro';
                    }
                    return $configured !== '' ? $configured : 'Grupo Makro';
                },
            ],
            'campus' => [
                'label' => get_string('diploma_var_campus', 'local_grupomakro_core'),
                'resolve' => function (): string {
                    return (string)get_config('local_grupomakro_core', 'campusname');
                },
            ],

            // Per-course variables (only populated when the diploma is
            // tied to a single course, not a learning plan).
            'course_name' => [
                'label' => get_string('diploma_var_course_name', 'local_grupomakro_core'),
                'resolve' => function (stdClass $user, ?stdClass $lp = null, ?stdClass $generation = null, ?stdClass $course = null): string {
                    if (!$course) { return ''; }
                    return (string)$course->fullname;
                },
            ],
            'course_shortname' => [
                'label' => get_string('diploma_var_course_shortname', 'local_grupomakro_core'),
                'resolve' => function (stdClass $user, ?stdClass $lp = null, ?stdClass $generation = null, ?stdClass $course = null): string {
                    if (!$course) { return ''; }
                    return (string)$course->shortname;
                },
            ],
            'course_idnumber' => [
                'label' => get_string('diploma_var_course_idnumber', 'local_grupomakro_core'),
                'resolve' => function (stdClass $user, ?stdClass $lp = null, ?stdClass $generation = null, ?stdClass $course = null): string {
                    if (!$course) { return ''; }
                    return (string)$course->idnumber;
                },
            ],
            'course_grade' => [
                'label' => get_string('diploma_var_course_grade', 'local_grupomakro_core'),
                'resolve' => function (stdClass $user, ?stdClass $lp = null, ?stdClass $generation = null, ?stdClass $course = null): string {
                    global $DB;
                    if (!$course || empty($generation->courseid)) { return ''; }
                    $courseid = (int)$course->id;
                    $userid = (int)$user->id;

                    // Resolve the grade through the same cascade that the
                    // student-table grade modal uses (course_grade_resolver):
                    // module grade first, then Nota Final Integrada, then
                    // class category, then plan category, then Moodle
                    // course total. The resolver needs the student's
                    // gmk_course_progre row context (status, classid,
                    // groupid, currentperiodid) for that course.
                    $row = $DB->get_record_sql(
                        "SELECT p.status, p.classid, p.groupid, p.learningplanid,
                                p.currentperiodid, p.progress
                           FROM {gmk_course_progre} p
                          WHERE p.userid = :uid AND p.courseid = :cid
                       ORDER BY (p.status = 4) DESC, p.timemodified DESC, p.id DESC
                          LIMIT 1",
                        ['uid' => $userid, 'cid' => $courseid]
                    );
                    if (!$row) { return ''; }

                    // Resolve the learning plan id: prefer the lp passed
                    // by the renderer, then the progre row's plan, then
                    // any active plan the student is in.
                    $lpid = (int)($lp->id ?? 0);
                    if ($lpid <= 0) { $lpid = (int)$row->learningplanid; }
                    if ($lpid <= 0) {
                        $lpid = (int)$DB->get_field_sql(
                            "SELECT learningplanid FROM {local_learning_users}
                              WHERE userid = :uid AND userrolename = 'student'
                              ORDER BY id ASC LIMIT 1",
                            ['uid' => $userid]
                        );
                    }

                    $resolution = \local_grupomakro_core\course_grade_resolver::resolve_course_grade(
                        $userid,
                        $courseid,
                        $lpid,
                        (int)$row->status,
                        !empty($row->classid) ? (int)$row->classid : null,
                        !empty($row->groupid) ? (int)$row->groupid : null,
                        (int)($row->currentperiodid ?? 0),
                        (string)($course->fullname ?? ''),
                        $row->progress !== null ? (float)$row->progress : null
                    );
                    $grade = $resolution['grade'] ?? null;
                    if ($grade === null) { return ''; }
                    return rtrim(rtrim(number_format((float)$grade, 2, '.', ''), '0'), '.');
                },
            ],
            'course_completed_at' => [
                'label' => get_string('diploma_var_course_completed_at', 'local_grupomakro_core'),
                'resolve' => function (stdClass $user, ?stdClass $lp = null, ?stdClass $generation = null, ?stdClass $course = null): string {
                    global $DB;
                    if (!$course || empty($generation->courseid)) { return ''; }
                    $ts = $DB->get_field_sql(
                        "SELECT MAX(timemodified) FROM {gmk_course_progre}
                          WHERE userid = :uid AND courseid = :cid AND status = 4",
                        ['uid' => $user->id, 'cid' => (int)$course->id]
                    );
                    return $ts ? userdate((int)$ts) : '';
                },
            ],
            'course_progress' => [
                'label' => get_string('diploma_var_course_progress', 'local_grupomakro_core'),
                'resolve' => function (stdClass $user, ?stdClass $lp = null, ?stdClass $generation = null, ?stdClass $course = null): string {
                    global $DB;
                    if (!$course || empty($generation->courseid)) { return ''; }
                    $p = $DB->get_field_sql(
                        "SELECT MAX(progress) FROM {gmk_course_progre} WHERE userid = :uid AND courseid = :cid",
                        ['uid' => $user->id, 'cid' => (int)$course->id]
                    );
                    return $p !== false ? rtrim(rtrim(number_format((float)$p, 1, '.', ''), '0'), '.') . '%' : '';
                },
            ],
        ];
    }

    /**
     * Resolves a single variable's value for a given user/generation context.
     *
     * @param string $code Variable code.
     * @param stdClass $user User record.
     * @param stdClass|null $lp Learning plan row (optional).
     * @param stdClass|null $generation Generation record (optional).
     * @return string Resolved value, or empty string if unknown.
     */
    public static function resolve_variable(string $code, stdClass $user, ?stdClass $lp = null, ?stdClass $generation = null, ?stdClass $course = null): string {
        $catalog = self::get_variable_catalog();
        if (!isset($catalog[$code])) {
            return '';
        }
        $fn = $catalog[$code]['resolve'];
        return (string)$fn($user, $lp, $generation, $course);
    }

    /**
     * Get user profile field value by shortname.
     *
     * @param int $userid
     * @param string $shortname
     * @return string
     */
    public static function resolve_user_custom_field(int $userid, string $shortname): string {
        global $DB;
        static $cache = [];
        if (isset($cache[$userid][$shortname])) {
            return $cache[$userid][$shortname];
        }
        $sql = "SELECT uid.data
                  FROM {user_info_data} uid
                  JOIN {user_info_field} uif ON uif.id = uid.fieldid
                 WHERE uid.userid = :userid AND uif.shortname = :shortname";
        $value = (string)$DB->get_field_sql($sql, ['userid' => $userid, 'shortname' => $shortname]);
        $cache[$userid][$shortname] = $value;
        return $value;
    }

    /**
     * Resolve the active learning plan name for a student.
     *
     * @param int $userid
     * @return string
     */
    public static function resolve_user_learning_plan_name(int $userid): string {
        global $DB;
        $sql = "SELECT lp.name
                  FROM {local_learning_users} lu
                  JOIN {local_learning_plans} lp ON lp.id = lu.learningplanid
                 WHERE lu.userid = :userid AND lu.userrolename = 'student'
              ORDER BY lu.id ASC";
        $name = (string)$DB->get_field_sql($sql, ['userid' => $userid]);
        return $name;
    }

    /**
     * Loads a diploma template row.
     *
     * @param int $id
     * @return stdClass|null
     */
    public static function get_template(int $id): ?stdClass {
        global $DB;
        $record = $DB->get_record('gmk_diploma_template', ['id' => $id], '*', IGNORE_MISSING);
        return $record ?: null;
    }

    /**
     * Lists diploma templates (active first).
     *
     * @return array
     */
    public static function list_templates(): array {
        global $DB;
        $rows = $DB->get_records('gmk_diploma_template', null, 'active DESC, name ASC');
        $out = [];
        foreach ($rows as $r) {
            $out[] = self::export_template($r);
        }
        return $out;
    }

    /**
     * Export a template row for the API/frontend.
     *
     * @param stdClass $row
     * @return array
     */
    public static function paper_size_dimensions(): array {
        // Authoritative source of truth for the paper sizes the editor
        // exposes in the dropdown. Keys are the paper_size ids saved in
        // the template payload; the manager derives width_mm, height_mm
        // and orientation from these on save so the renderer never has
        // to know about size labels.
        return [
            'a4_h'     => ['width_mm' => 297.0, 'height_mm' => 210.0, 'orientation' => 'landscape', 'label' => 'A4 Horizontal'],
            'a4_v'     => ['width_mm' => 210.0, 'height_mm' => 297.0, 'orientation' => 'portrait',  'label' => 'A4 Vertical'],
            'letter_h' => ['width_mm' => 279.4, 'height_mm' => 215.9, 'orientation' => 'landscape', 'label' => 'Carta Horizontal'],
            'letter_v' => ['width_mm' => 215.9, 'height_mm' => 279.4, 'orientation' => 'portrait',  'label' => 'Carta Vertical'],
        ];
    }

    public static function export_template(stdClass $row): array {
        global $DB, $CFG;
        $bgurl = '';
        if (!empty($row->background_fileid)) {
            $bgurl = (new moodle_url('/local/grupomakro_core/pages/diploma_image.php',
                ['id' => (int)$row->id]))->out(false);
        }
        $fields = $DB->get_records('gmk_diploma_tpl_field', ['templateid' => (int)$row->id], 'z_index ASC, id ASC');
        $exportedfields = [];
        foreach ($fields as $f) {
            $exportedfields[] = self::export_field($f);
        }
        return [
            'id' => (int)$row->id,
            'name' => (string)$row->name,
            'description' => (string)($row->description ?? ''),
            'paper_size' => self::infer_paper_size_from_dimensions(
                (float)$row->width_mm,
                (float)$row->height_mm,
                (string)$row->orientation
            ),
            'orientation' => (string)$row->orientation,
            'width_mm' => (float)$row->width_mm,
            'height_mm' => (float)$row->height_mm,
            'active' => (int)$row->active,
            'bundle_id' => !empty($row->bundle_id) ? (int)$row->bundle_id : null,
            'background_filename' => (string)($row->background_filename ?? ''),
            'background_mimetype' => (string)($row->background_mimetype ?? ''),
            'background_url' => $bgurl,
            'timecreated' => (int)$row->timecreated,
            'timemodified' => (int)$row->timemodified,
            'fields' => $exportedfields,
        ];
    }

    /**
     * Server-side mirror of the JS inferPaperSize(): maps the existing
     * width/height/orientation of a row saved before paper_size existed
     * to the closest known paper_size id.
     */
    public static function infer_paper_size_from_dimensions(float $width_mm, float $height_mm, string $orientation): string {
        $landscape = $orientation === 'landscape' || $width_mm > $height_mm;
        if ($landscape) {
            if (abs($width_mm - 297.0) < 1.0) { return 'a4_h'; }
            if (abs($width_mm - 279.4) < 1.0) { return 'letter_h'; }
        } else {
            if (abs($width_mm - 210.0) < 1.0) { return 'a4_v'; }
            if (abs($width_mm - 215.9) < 1.0) { return 'letter_v'; }
        }
        return 'a4_h';
    }

    /**
     * Export a template field for the API/frontend.
     *
     * @param stdClass $f
     * @return array
     */
    public static function export_field(stdClass $f): array {
        return [
            'id' => (int)$f->id,
            'templateid' => (int)$f->templateid,
            'field_type' => (string)$f->field_type,
            'variable_code' => (string)($f->variable_code ?? ''),
            'custom_text' => (string)($f->custom_text ?? ''),
            'static_text' => (string)($f->static_text ?? ''),
            'x_mm' => (float)$f->x_mm,
            'y_mm' => (float)$f->y_mm,
            'width_mm' => (float)$f->width_mm,
            'height_mm' => (float)$f->height_mm,
            'rotation' => (float)$f->rotation,
            'font_family' => (string)$f->font_family,
            'font_size' => (float)$f->font_size,
            'font_weight' => (string)$f->font_weight,
            'font_color' => (string)$f->font_color,
            'align' => (string)$f->align,
            'line_height' => (float)$f->line_height,
            'z_index' => (int)$f->z_index,
        ];
    }

    /**
     * Saves a diploma template (with its fields). Updates an existing one if id>0, otherwise creates a new one.
     *
     * @param array $payload Decoded payload from frontend.
     * @param int $actorid Acting user id.
     * @return array Exported template.
     */
    public static function save_template(array $payload, int $actorid): array {
        global $DB;
        $now = time();
        $id = isset($payload['id']) ? (int)$payload['id'] : 0;
        $name = trim((string)($payload['name'] ?? ''));
        if ($name === '') {
            throw new moodle_exception('diploma_template_name', 'local_grupomakro_core');
        }
        // Resolve paper size. New clients send a paper_size id; older
        // clients only send orientation, in which case we fall back to
        // the original A4 mapping.
        $papersizes = self::paper_size_dimensions();
        $papersize = (string)($payload['paper_size'] ?? '');
        if (isset($papersizes[$papersize])) {
            $widthmm = (float)$papersizes[$papersize]['width_mm'];
            $heightmm = (float)$papersizes[$papersize]['height_mm'];
            $orientation = (string)$papersizes[$papersize]['orientation'];
        } else {
            $orientation = ($payload['orientation'] ?? 'landscape') === 'portrait' ? 'portrait' : 'landscape';
            $widthmm = $orientation === 'portrait' ? 210.0 : 297.0;
            $heightmm = $orientation === 'portrait' ? 297.0 : 210.0;
        }

        $bundleid = isset($payload['bundle_id']) && (int)$payload['bundle_id'] > 0 ? (int)$payload['bundle_id'] : null;

        if ($id > 0) {
            $current = $DB->get_record('gmk_diploma_template', ['id' => $id], '*', MUST_EXIST);
            $current->name = $name;
            $current->description = (string)($payload['description'] ?? '');
            $current->orientation = $orientation;
            $current->width_mm = $widthmm;
            $current->height_mm = $heightmm;
            $current->active = !empty($payload['active']) ? 1 : 0;
            $current->bundle_id = $bundleid;
            $current->timemodified = $now;
            $current->usermodified = $actorid;
            $DB->update_record('gmk_diploma_template', $current);
        } else {
            $record = (object)[
                'name' => $name,
                'description' => (string)($payload['description'] ?? ''),
                'orientation' => $orientation,
                'width_mm' => $widthmm,
                'height_mm' => $heightmm,
                'bundle_id' => $bundleid,
                'background_fileid' => 0,
                'background_filename' => '',
                'background_mimetype' => '',
                'active' => !empty($payload['active']) ? 1 : 1,
                'usermodified' => $actorid,
                'timecreated' => $now,
                'timemodified' => $now,
            ];
            $id = $DB->insert_record('gmk_diploma_template', $record);
        }

        $DB->delete_records('gmk_diploma_tpl_field', ['templateid' => $id]);
        $fields = isset($payload['fields']) && is_array($payload['fields']) ? $payload['fields'] : [];
        $z = 0;
        foreach ($fields as $f) {
            $type = (string)($f['field_type'] ?? self::FIELD_VARIABLE);
            if (!in_array($type, [self::FIELD_VARIABLE, self::FIELD_CUSTOM, self::FIELD_STATIC, self::FIELD_QR], true)) {
                continue;
            }
            $row = (object)[
                'templateid' => $id,
                'field_type' => $type,
                'variable_code' => substr(trim((string)($f['variable_code'] ?? '')), 0, 50),
                'custom_text' => (string)($f['custom_text'] ?? ''),
                'static_text' => (string)($f['static_text'] ?? ''),
                'x_mm' => max(0.0, (float)($f['x_mm'] ?? 20)),
                'y_mm' => max(0.0, (float)($f['y_mm'] ?? 20)),
                'width_mm' => max(1.0, (float)($f['width_mm'] ?? 80)),
                'height_mm' => max(1.0, (float)($f['height_mm'] ?? 12)),
                'rotation' => (float)($f['rotation'] ?? 0),
                'font_family' => self::normalize_font((string)($f['font_family'] ?? 'helvetica')),
                'font_size' => max(4.0, (float)($f['font_size'] ?? 14)),
                'font_weight' => in_array(($f['font_weight'] ?? 'normal'), ['normal', 'bold'], true) ? $f['font_weight'] : 'normal',
                'font_color' => self::normalize_color((string)($f['font_color'] ?? '#000000')),
                'align' => in_array(($f['align'] ?? 'center'), ['left', 'center', 'right'], true) ? $f['align'] : 'center',
                'line_height' => max(0.8, (float)($f['line_height'] ?? 1.2)),
                'z_index' => (int)($f['z_index'] ?? $z),
                'usermodified' => $actorid,
                'timecreated' => $now,
                'timemodified' => $now,
            ];
            $DB->insert_record('gmk_diploma_tpl_field', $row);
            $z++;
        }

        return self::export_template($DB->get_record('gmk_diploma_template', ['id' => $id], '*', MUST_EXIST));
    }

    /**
     * Duplicates a template (including its fields and background file reference).
     *
     * @param int $id Source template id.
     * @param int $actorid Acting user id.
     * @return array Exported new template.
     */
    public static function duplicate_template(int $id, int $actorid): array {
        global $DB;
        $src = $DB->get_record('gmk_diploma_template', ['id' => $id], '*', MUST_EXIST);
        $now = time();
        $new = (object)[
            'name' => $src->name . ' (copia)',
            'description' => (string)$src->description,
            'orientation' => $src->orientation,
            'width_mm' => $src->width_mm,
            'height_mm' => $src->height_mm,
            'background_fileid' => $src->background_fileid,
            'background_filename' => $src->background_filename,
            'background_mimetype' => $src->background_mimetype,
            'active' => $src->active,
            'usermodified' => $actorid,
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $newid = $DB->insert_record('gmk_diploma_template', $new);
        // Copy background image as a new file so the duplicate has its own storage.
        if (!empty($src->background_fileid)) {
            $fs = get_file_storage();
            $file = $fs->get_file_by_id((int)$src->background_fileid);
            if ($file) {
                $newrec = (object)[
                    'contextid' => context_system::instance()->id,
                    'component' => 'local_grupomakro_core',
                    'filearea' => self::FILEAREA_BACKGROUND,
                    'itemid' => $newid,
                    'filepath' => '/',
                    'filename' => clean_param($file->get_filename(), PARAM_FILE),
                ];
                $fs->create_file_from_storedfile($newrec, $file);
                $stored = $fs->get_file(
                    $newrec->contextid,
                    $newrec->component,
                    $newrec->filearea,
                    $newrec->itemid,
                    '/',
                    $newrec->filename
                );
                if ($stored) {
                    $tpl = $DB->get_record('gmk_diploma_template', ['id' => $newid], '*', MUST_EXIST);
                    $tpl->background_fileid = (int)$stored->get_id();
                    $tpl->background_filename = (string)$stored->get_filename();
                    $tpl->background_mimetype = (string)$stored->get_mimetype();
                    $DB->update_record('gmk_diploma_template', $tpl);
                }
            }
        }
        $fields = $DB->get_records('gmk_diploma_tpl_field', ['templateid' => $id]);
        foreach ($fields as $f) {
            $f->id = null;
            $f->templateid = $newid;
            $f->timecreated = $now;
            $f->timemodified = $now;
            $f->usermodified = $actorid;
            $DB->insert_record('gmk_diploma_tpl_field', $f);
        }
        return self::export_template($DB->get_record('gmk_diploma_template', ['id' => $newid], '*', MUST_EXIST));
    }

    /**
     * Deletes a diploma template and its fields. Background file is removed too.
     *
     * @param int $id Template id.
     * @return void
     */
    public static function delete_template(int $id): void {
        global $DB;
        $tpl = $DB->get_record('gmk_diploma_template', ['id' => $id], '*', MUST_EXIST);
        $fs = get_file_storage();
        $files = $fs->get_area_files(
            context_system::instance()->id,
            'local_grupomakro_core',
            self::FILEAREA_BACKGROUND,
            $id
        );
        foreach ($files as $f) {
            $f->delete();
        }
        $DB->delete_records('gmk_diploma_tpl_field', ['templateid' => $id]);
        $DB->delete_records('gmk_diploma_template', ['id' => $id]);
    }

    /**
     * Saves the background image (overwrites any previous one) for the given template.
     *
     * @param int $templateid
     * @param string $filename Original filename from upload.
     * @param string $mimetype
     * @param string $content Raw file contents.
     * @param int $actorid
     * @return array Public URL + metadata.
     */
    public static function save_background(int $templateid, string $filename, string $mimetype, string $content, int $actorid): array {
        global $DB;
        $tpl = $DB->get_record('gmk_diploma_template', ['id' => $templateid], '*', MUST_EXIST);
        $fs = get_file_storage();
        // Remove previous files.
        $existing = $fs->get_area_files(
            context_system::instance()->id,
            'local_grupomakro_core',
            self::FILEAREA_BACKGROUND,
            $templateid,
            'id ASC',
            false
        );
        foreach ($existing as $old) {
            $old->delete();
        }
        $clean = clean_param($filename, PARAM_FILE);
        if ($clean === '' || $clean === '.') {
            $clean = 'background.png';
        }
        $filerec = (object)[
            'contextid' => context_system::instance()->id,
            'component' => 'local_grupomakro_core',
            'filearea' => self::FILEAREA_BACKGROUND,
            'itemid' => $templateid,
            'filepath' => '/',
            'filename' => $clean,
            'userid' => $actorid,
        ];
        $stored = $fs->create_file_from_string($filerec, $content);

        $tpl->background_fileid = (int)$stored->get_id();
        $tpl->background_filename = (string)$stored->get_filename();
        $tpl->background_mimetype = (string)$stored->get_mimetype();
        $tpl->timemodified = time();
        $tpl->usermodified = $actorid;
        $DB->update_record('gmk_diploma_template', $tpl);

        $url = (new moodle_url('/local/grupomakro_core/pages/diploma_image.php',
            ['id' => $templateid]))->out(false);

        return [
            'fileid' => (int)$stored->get_id(),
            'filename' => (string)$stored->get_filename(),
            'mimetype' => (string)$stored->get_mimetype(),
            'filesize' => (int)$stored->get_filesize(),
            'url' => $url,
        ];
    }

    /**
     * Returns elegible graduands (per learning plan) that do not have any active diploma yet.
     *
     * "Elegible" = student has at least one learning plan where ALL obligatory courses (isrequired=1)
     * are approved (gmk_course_progre.status = COURSE_APPROVED = 4).
     *
     * @param int|null $learningplanid Optional filter to a single plan id.
     * @param string $search Optional search term (matches user fields).
     * @return array<int, array{user:stdClass,plan:stdClass}>
     */
public static function list_eligible_graduands(?int $learningplanid = null, string $search = ''): array {
        global $DB;
        // Skip plans with zero required courses: every student in them is
        // auto-apto, which makes them meaningless for graduation tracking.
        if ($learningplanid && $learningplanid > 0
                && !self::plan_has_required_courses((int)$learningplanid)) {
            return [];
        }
        // 1) For each (user, plan) pair, verify that every required course is approved.
        $sql = "SELECT lu.userid, lu.learningplanid, lp.name AS planname,
                       lpcu.currentperiodid AS periodid,
                       lper.name AS periodname,
                       lpcu.currentsubperiodid AS subperiodid,
                       lsp.name AS subperiodname,
                       u.firstname, u.lastname, u.idnumber, u.email, u.username
                  FROM {local_learning_users} lu
                  JOIN {user} u ON u.id = lu.userid AND u.deleted = 0 AND u.suspended = 0
                  JOIN {local_learning_plans} lp ON lp.id = lu.learningplanid
             LEFT JOIN {local_learning_users} lpcu ON lpcu.userid = lu.userid AND lpcu.learningplanid = lu.learningplanid
             LEFT JOIN {local_learning_periods} lper ON lper.id = lpcu.currentperiodid
             LEFT JOIN {local_learning_subperiods} lsp ON lsp.id = lpcu.currentsubperiodid
                 WHERE lu.userrolename = 'student'
                   AND lu.status IN ('activo', 'egresado')
                   AND EXISTS (
                       SELECT 1 FROM {local_learning_courses} lcr
                        WHERE lcr.learningplanid = lu.learningplanid
                          AND lcr.isrequired = 1
                   )";
        $params = [];
        if ($learningplanid && $learningplanid > 0) {
            $sql .= " AND lu.learningplanid = :lp";
            $params['lp'] = $learningplanid;
        }
        // Use recordset so users enrolled in multiple plans are not deduplicated by userid.
        $rs = $DB->get_recordset_sql($sql, $params);
        $candidates = [];
        foreach ($rs as $row) {
            $candidates[] = $row;
        }
        $rs->close();

        $out = [];
        foreach ($candidates as $c) {
            // Required courses for the plan.
            $required = $DB->get_records('local_learning_courses', ['learningplanid' => $c->learningplanid, 'isrequired' => 1]);
            if (empty($required)) {
                continue; // No obligatory courses defined: skip to avoid false positives.
            }
            $requiredcount = count($required);
            $approved = $DB->count_records_sql(
                "SELECT COUNT(DISTINCT p.courseid)
                   FROM {gmk_course_progre} p
                   JOIN {local_learning_courses} lc ON lc.courseid = p.courseid
                  WHERE p.userid = :userid
                    AND lc.learningplanid = :lp
                    AND lc.isrequired = 1
                    AND p.status = :approved",
                ['userid' => $c->userid, 'lp' => $c->learningplanid, 'approved' => 4]
            );
            if ((int)$approved < $requiredcount) {
                continue;
            }
            // Skip if already has a non-revoked diploma for ANY template in this plan.
            $has = $DB->record_exists_select(
                'gmk_diploma_generation',
                "userid = :u AND learningplanid = :lp AND status = :st",
                ['u' => $c->userid, 'lp' => $c->learningplanid, 'st' => self::STATUS_GENERATED]
            );
            if ($has) {
                continue;
            }
            $user = core_user::get_user($c->userid);
            if (!$user) {
                continue;
            }
            if ($search !== '') {
                $needle = core_text::strtolower($search);
                $haystack = core_text::strtolower(
                    fullname($user) . ' ' . $user->idnumber . ' ' . $user->username . ' ' .
                    self::resolve_user_custom_field($user->id, 'documentnumber')
                );
                if (strpos($haystack, $needle) === false) {
                    continue;
                }
            }
            $out[] = [
                'user' => [
                    'id' => (int)$user->id,
                    'firstname' => $user->firstname,
                    'lastname' => $user->lastname,
                    'fullname' => fullname($user),
                    'idnumber' => $user->idnumber,
                    'email' => $user->email,
                    'username' => $user->username,
                    'documentnumber' => self::resolve_user_custom_field($user->id, 'documentnumber'),
                ],
                'plan' => [
                    'id' => (int)$c->learningplanid,
                    'name' => (string)$c->planname,
                    'periodname' => (string)($c->periodname ?? ''),
                    'subperiodname' => (string)($c->subperiodname ?? ''),
                ],
            ];
        }
        return $out;
    }

    /**
     * List ALL students enrolled in the system (optionally filtered by plan
     * and/or search string), including those who have NOT yet met the
     * graduation requirements. Each entry carries a complete eligibility
     * breakdown (passed/missing requirements, progress percentage, and a
     * pre-baked eligibility flag) so the UI can show a popup with the
     * missing courses and still allow generating the diploma.
     *
     * @param int|null $learningplanid Optional plan id filter.
     * @param string $search Optional search string (matches full name, idnumber,
     *                        username or document number).
     * @param bool $onlyeligible If true, returns only fully eligible students.
     * @param int $limitfrom Pagination offset.
     * @param int $limitnum Pagination limit (0 = no limit).
     * @return array<int, array<string, mixed>> List of student rows.
     */
    public static function list_graduands_with_eligibility(
        ?int $learningplanid = null,
        string $search = '',
        bool $onlyeligible = false,
        int $limitfrom = 0,
        int $limitnum = 500
    ): array {
        global $DB;

        // Skip plans with zero required courses: every student in them is
        // auto-apto, so they are meaningless for graduation tracking.
        if ($learningplanid && $learningplanid > 0
                && !self::plan_has_required_courses((int)$learningplanid)) {
            return [];
        }

        $sql = "SELECT lu.userid, lu.learningplanid, lp.name AS planname,
                       u.firstname, u.lastname, u.idnumber, u.email, u.username
                  FROM {local_learning_users} lu
                  JOIN {user} u ON u.id = lu.userid AND u.deleted = 0 AND u.suspended = 0
                  JOIN {local_learning_plans} lp ON lp.id = lu.learningplanid
                 WHERE lu.userrolename = 'student'
                   AND lu.status IN ('activo', 'egresado')
                   AND EXISTS (
                       SELECT 1 FROM {local_learning_courses} lcr
                        WHERE lcr.learningplanid = lu.learningplanid
                          AND lcr.isrequired = 1
                   )";
        $params = [];
        if ($learningplanid && $learningplanid > 0) {
            $sql .= " AND lu.learningplanid = :lp";
            $params['lp'] = $learningplanid;
        }
        if ($search !== '') {
            $sql .= " AND (LOWER(u.firstname) LIKE :s OR LOWER(u.lastname) LIKE :s
                       OR LOWER(u.username) LIKE :s OR LOWER(u.idnumber) LIKE :s)";
            $params['s'] = '%' . core_text::strtolower($search) . '%';
        }
        $sql .= " ORDER BY u.lastname ASC, u.firstname ASC";
        $rs = $DB->get_recordset_sql($sql, $params, $limitfrom, $limitnum);
        $candidates = [];
        foreach ($rs as $row) {
            $candidates[] = $row;
        }
        $rs->close();

        if (empty($candidates)) {
            return [];
        }

        // Batch-load period/subperiod metadata for all candidates.
        $userIds = array_values(array_unique(array_map(function ($c) { return (int)$c->userid; }, $candidates)));
        $planIds = array_values(array_unique(array_map(function ($c) { return (int)$c->learningplanid; }, $candidates)));
        $planUsers = [];
        foreach ($candidates as $c) { $planUsers[(int)$c->userid] = (int)$c->learningplanid; }

        $periodMap = []; // userid => periodname
        if (!empty($planUsers)) {
            [$in, $p] = $DB->get_in_or_equal(array_keys($planUsers), SQL_PARAMS_NAMED, 'uid');
            $periodSql = "SELECT lu.userid, lu.learningplanid,
                                  lp2.name AS periodname,
                                  lsp.name AS subperiodname
                             FROM {local_learning_users} lu
                             LEFT JOIN {local_learning_periods} lp2 ON lp2.id = lu.currentperiodid
                             LEFT JOIN {local_learning_subperiods} lsp ON lsp.id = lu.currentsubperiodid
                            WHERE lu.userid $in";
            foreach ($DB->get_records_sql($periodSql, $p) as $row) {
                $periodMap[(int)$row->userid] = [
                    'periodname' => (string)($row->periodname ?? ''),
                    'subperiodname' => (string)($row->subperiodname ?? ''),
                ];
            }
        }

        // Batch-load all required courses per plan in one query.
        [$planIn, $planParams] = $DB->get_in_or_equal($planIds, SQL_PARAMS_NAMED, 'lp');
        $requiredSql = "SELECT lc.learningplanid, lc.courseid, c.fullname AS coursename
                          FROM {local_learning_courses} lc
                          JOIN {course} c ON c.id = lc.courseid
                         WHERE lc.isrequired = 1
                           AND lc.learningplanid $planIn";
        $requiredByPlan = [];
        foreach ($DB->get_records_sql($requiredSql, $planParams) as $rc) {
            $requiredByPlan[(int)$rc->learningplanid][] = $rc;
        }

        // Batch-load all approved-progress statuses for the candidate user/course combos.
        $courseIds = [];
        foreach ($requiredByPlan as $reqs) {
            foreach ($reqs as $rc) { $courseIds[(int)$rc->courseid] = true; }
        }
        $courseIds = array_keys($courseIds);
        $approvedMap = []; // [userid][courseid] => 1
        if (!empty($userIds) && !empty($courseIds)) {
            [$userIn, $userParams] = $DB->get_in_or_equal($userIds, SQL_PARAMS_NAMED, 'uid');
            [$courseIn, $courseParams] = $DB->get_in_or_equal($courseIds, SQL_PARAMS_NAMED, 'cid');
            $approvedSql = "SELECT userid, courseid, MAX(status) AS max_status
                               FROM {gmk_course_progre}
                              WHERE status = 4
                                AND userid $userIn
                                AND courseid $courseIn
                           GROUP BY userid, courseid";
            $params = array_merge($userParams, $courseParams);
            foreach ($DB->get_records_sql($approvedSql, $params) as $row) {
                $approvedMap[(int)$row->userid][(int)$row->courseid] = (int)$row->max_status;
            }
        }

        // Batch-load existing diplomas for the candidates.
        [$userIn, $userParams] = $DB->get_in_or_equal($userIds, SQL_PARAMS_NAMED, 'uid');
        [$planIn, $planParams] = $DB->get_in_or_equal($planIds, SQL_PARAMS_NAMED, 'lp');
        $diplomasSql = "SELECT userid, learningplanid FROM {gmk_diploma_generation}
                          WHERE status = :st AND userid $userIn AND learningplanid $planIn";
        $hasDiploma = [];
        foreach ($DB->get_records_sql($diplomasSql, array_merge(['st' => self::STATUS_GENERATED], $userParams, $planParams)) as $row) {
            $hasDiploma[(int)$row->userid . '_' . (int)$row->learningplanid] = true;
        }

        // Batch-load documentnumbers for all candidates.
        $documentnumbers = self::bulk_resolve_documentnumbers($userIds);

        $out = [];
        foreach ($candidates as $c) {
            $userid = (int)$c->userid;
            $planid = (int)$c->learningplanid;
            $key = $userid . '_' . $planid;
            if (!empty($hasDiploma[$key])) {
                continue;
            }
            $user = core_user::get_user($userid);
            if (!$user) {
                continue;
            }
            if ($search !== '') {
                $needle = core_text::strtolower($search);
                $haystack = core_text::strtolower(
                    fullname($user) . ' ' . $user->idnumber . ' ' . $user->username . ' ' .
                    ($documentnumbers[$userid] ?? '')
                );
                if (strpos($haystack, $needle) === false) {
                    continue;
                }
            }
            $required = $requiredByPlan[$planid] ?? [];
            $requiredcount = count($required);
            $passednames = [];
            $missednames = [];
            $passed = 0;
            foreach ($required as $rc) {
                if (isset($approvedMap[$userid][(int)$rc->courseid])) {
                    $passed++;
                    $passednames[] = (string)$rc->coursename;
                } else {
                    $missednames[] = (string)$rc->coursename;
                }
            }
            $is_eligible = ($requiredcount === 0 || $passed >= $requiredcount);
            if ($onlyeligible && !$is_eligible) {
                continue;
            }
            $period = $periodMap[$userid] ?? ['periodname' => '', 'subperiodname' => ''];
            $out[] = [
                'user' => [
                    'id' => $userid,
                    'firstname' => $user->firstname,
                    'lastname' => $user->lastname,
                    'fullname' => fullname($user),
                    'idnumber' => $user->idnumber,
                    'email' => $user->email,
                    'username' => $user->username,
                    'documentnumber' => $documentnumbers[$userid] ?? '',
                ],
                'plan' => [
                    'id' => $planid,
                    'name' => (string)$c->planname,
                    'periodname' => $period['periodname'],
                    'subperiodname' => $period['subperiodname'],
                ],
                'eligibility' => [
                    'is_eligible' => $is_eligible,
                    'has_diploma' => false,
                    'required_count' => $requiredcount,
                    'passed_count' => $passed,
                    'progress_percent' => $requiredcount === 0 ? 100
                        : (int)floor(($passed / $requiredcount) * 100),
                    'passed_requirements' => $passednames,
                    'missing_requirements' => $missednames,
                    'reason' => self::explain_ineligibility($is_eligible, $requiredcount, $passed, false),
                ],
                'has_diploma' => false,
            ];
        }
        return $out;
    }

    /**
     * Resolve documentnumber profile field for many userids with a
     * single query. Returns a map userid => documentnumber (empty if absent).
     */
    private static function bulk_resolve_documentnumbers(array $userids): array {
        global $DB;
        if (empty($userids)) { return []; }
        [$in, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'uid');
        $sql = "SELECT uid.userid, uid.data
                  FROM {user_info_data} uid
                  JOIN {user_info_field} uif ON uif.id = uid.fieldid
                 WHERE uif.shortname = 'documentnumber'
                   AND uid.userid $in";
        $out = [];
        foreach ($DB->get_records_sql($sql, $params) as $row) {
            $out[(int)$row->userid] = (string)$row->data;
        }
        return $out;
    }

    /**
     * Compute a full eligibility breakdown for one (user, plan) pair.
     *
     * @param int $userid
     * @param int $learningplanid
     * @return array<string, mixed> See structure below.
     */
    public static function compute_eligibility(int $userid, int $learningplanid): array {
        global $DB;

        // Required courses for the plan. Note: local_learning_courses has no `name` column;
        // the display name lives in course.fullname.
        $required = $DB->get_records_sql(
            "SELECT lc.id, lc.courseid, c.fullname AS coursename
               FROM {local_learning_courses} lc
               JOIN {course} c ON c.id = lc.courseid
              WHERE lc.learningplanid = :lp AND lc.isrequired = 1
              ORDER BY lc.id ASC",
            ['lp' => $learningplanid]
        );

        $requiredcount = count($required);
        $passednames = [];
        $missednames = [];
        $passed = 0;

        if ($requiredcount === 0) {
            $has = $DB->record_exists_select(
                'gmk_diploma_generation',
                "userid = :u AND learningplanid = :lp AND status = :st",
                ['u' => $userid, 'lp' => $learningplanid, 'st' => self::STATUS_GENERATED]
            );
            $is_eligible = !$has;
            return [
                'is_eligible' => $is_eligible,
                'has_diploma' => (bool)$has,
                'required_count' => 0,
                'passed_count' => 0,
                'progress_percent' => 100,
                'passed_requirements' => [],
                'missing_requirements' => [],
                'reason' => self::explain_ineligibility($is_eligible, 0, 0, (bool)$has),
            ];
        }

        // One batch query: MAX(status) per (user, course) for the required courses.
        $courseids = array_map(function ($r) { return (int)$r->courseid; }, $required);
        [$insql, $inparams] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'cid');
        $sql = "SELECT courseid, MAX(status) AS max_status
                  FROM {gmk_course_progre}
                 WHERE userid = :uid
                   AND courseid $insql
              GROUP BY courseid";
        $params = array_merge(['uid' => $userid], $inparams);
        $statuses = $DB->get_records_sql($sql, $params);
        $statusMap = [];
        foreach ($statuses as $s) {
            $statusMap[(int)$s->courseid] = (int)$s->max_status;
        }

        foreach ($required as $rc) {
            if (($statusMap[(int)$rc->courseid] ?? 0) === 4) {
                $passed++;
                $passednames[] = (string)$rc->coursename;
            } else {
                $missednames[] = (string)$rc->coursename;
            }
        }

        $has = $DB->record_exists_select(
            'gmk_diploma_generation',
            "userid = :u AND learningplanid = :lp AND status = :st",
            ['u' => $userid, 'lp' => $learningplanid, 'st' => self::STATUS_GENERATED]
        );

        $is_eligible = ($requiredcount === 0 || $passed >= $requiredcount) && !$has;

        return [
            'is_eligible' => $is_eligible,
            'has_diploma' => (bool)$has,
            'required_count' => $requiredcount,
            'passed_count' => $passed,
            'progress_percent' => $requiredcount === 0 ? 100
                : (int)floor(($passed / $requiredcount) * 100),
            'passed_requirements' => $passednames,
            'missing_requirements' => $missednames,
            'reason' => self::explain_ineligibility($is_eligible, $requiredcount, $passed, $has),
        ];
    }

    /**
     * Build a human-readable reason string for why a student is (or isn't)
     * eligible. Useful for the popup in the UI.
     */
    private static function explain_ineligibility(bool $is_eligible, int $requiredcount, int $passed, bool $has): string {
        if ($is_eligible) {
            return 'El estudiante cumple todos los requisitos.';
        }
        if ($has) {
            return 'El estudiante ya tiene un diploma generado para este plan.';
        }
        if ($requiredcount === 0) {
            return 'Plan sin asignaturas obligatorias registradas.';
        }
        $missing = $requiredcount - $passed;
        return "Faltan {$missing} asignatura(s) obligatoria(s) por aprobar.";
    }

    /**
     * Same shape as list_graduands_with_eligibility but scoped to one user
     * for the popup detail view.
     */
    public static function get_graduand_eligibility_detail(int $userid, int $learningplanid): ?array {
        global $DB;
        $user = core_user::get_user($userid);
        if (!$user) {
            return null;
        }
        $plan = $DB->get_record('local_learning_plans', ['id' => $learningplanid], 'id, name');
        if (!$plan) {
            return null;
        }
        $eligibility = self::compute_eligibility($userid, $learningplanid);
        return [
            'user' => [
                'id' => (int)$user->id,
                'firstname' => $user->firstname,
                'lastname' => $user->lastname,
                'fullname' => fullname($user),
                'idnumber' => $user->idnumber,
                'email' => $user->email,
                'username' => $user->username,
                'documentnumber' => self::resolve_user_custom_field($user->id, 'documentnumber'),
            ],
            'plan' => [
                'id' => (int)$plan->id,
                'name' => (string)$plan->name,
            ],
            'eligibility' => $eligibility,
        ];
    }

    /**
     * Returns the count of eligible graduands by learning plan.
     *
     * @return array<int, array{id:int,name:string,count:int}>
     */
    public static function count_eligible_by_plan(): array {
        global $DB;
        $plans = $DB->get_records('local_learning_plans', null, 'name ASC');
        $out = [];
        foreach ($plans as $p) {
            $hasreq = self::plan_has_required_courses((int)$p->id);
            $count = $hasreq ? count(self::list_eligible_graduands((int)$p->id)) : 0;
            $out[] = [
                'id' => (int)$p->id,
                'name' => (string)$p->name,
                'count' => $count,
                'has_required_courses' => $hasreq,
            ];
        }
        return $out;
    }

    /**
     * Whether the given plan has at least one course marked as required
     * (isrequired = 1). Plans with zero required courses have no concept
     * of "graduation" so every student in them is auto-eligible and the
     * plan is excluded from the default UI lists.
     *
     * @param int $planid
     * @return bool
     */
    public static function plan_has_required_courses(int $planid): bool {
        global $DB;
        return $DB->record_exists('local_learning_courses',
            ['learningplanid' => $planid, 'isrequired' => 1]);
    }

    /**
     * List learning plans available in the system.
     *
     * @return array
     */
    public static function list_learning_plans(): array {
        global $DB;
        $rows = $DB->get_records('local_learning_plans', null, 'name ASC', 'id, name');
        $out = [];
        foreach ($rows as $r) {
            $hasreq = self::plan_has_required_courses((int)$r->id);
            $out[] = [
                'id' => (int)$r->id,
                'name' => (string)$r->name,
                'has_required_courses' => $hasreq,
            ];
        }
        return $out;
    }

    /**
     * Generates diploma records (and PDFs) for a set of students and a chosen template.
     *
     * @param int $templateid
     * @param array $items Array of [userid, learningplanid] pairs.
     * @param int $actorid
     * @param bool $locked The caller already holds the number lock.
     * @return array Summary with success/errors and IDs.
     */
public static function generate_diplomas(int $templateid, array $items, int $actorid, bool $locked = false): array {
        global $DB;
        if (!$locked) {
            return self::with_number_lock(function () use ($templateid, $items, $actorid) {
                return self::generate_diplomas($templateid, $items, $actorid, true);
            });
        }
        $lasterror = '';
        $template = $DB->get_record('gmk_diploma_template', ['id' => $templateid], '*', MUST_EXIST);
        $fields = $DB->get_records('gmk_diploma_tpl_field', ['templateid' => $templateid], 'z_index ASC, id ASC');
        $success = 0;
        $errors = 0;
        $generated = [];
        foreach ($items as $item) {
            $userid = (int)($item['userid'] ?? 0);
            $lpid = (int)($item['learningplanid'] ?? 0);
            if ($userid <= 0 || $lpid <= 0) {
                $errors++;
                continue;
            }
            try {
                $user = core_user::get_user($userid, '*', MUST_EXIST);
                $lp = $DB->get_record_sql(
                    "SELECT lp.id AS id, lp.name AS planname,
                            lu.currentperiodid AS periodid,
                            lp2.name AS periodname,
                            lu.currentsubperiodid AS subperiodid,
                            lsp.name AS subperiodname
                       FROM {local_learning_plans} lp
                       JOIN {local_learning_users} lu ON lu.learningplanid = lp.id
                  LEFT JOIN {local_learning_periods} lp2 ON lp2.id = lu.currentperiodid
                  LEFT JOIN {local_learning_subperiods} lsp ON lsp.id = lu.currentsubperiodid
                       WHERE lu.userid = :uid AND lu.learningplanid = :lpid AND lu.userrolename = 'student'
                       LIMIT 1",
                    ['uid' => $userid, 'lpid' => $lpid]
                );
                if (!$lp) { $lp = null; }
                $token = self::generate_verification_token();
                $verificationurl = self::build_verification_url($token);
                $bundleid = !empty($template->bundle_id) ? (int)$template->bundle_id : null;
                $number = self::generate_diploma_number($user, $lp, $bundleid);
                $now = time();

                // Pre-build the generation record so we can pass it to the
                // renderer (it needs id/diploma_number for substitution).
                $generation = (object)[
                    'templateid' => $templateid,
                    'userid' => $userid,
                    'learningplanid' => $lpid,
                    'diploma_number' => $number,
                    'version' => 1,
                    'status' => self::STATUS_GENERATED,
                    'verification_token' => $token,
                    'verification_url' => $verificationurl,
                    'snapshot_json' => null,
                    'issued_by' => $actorid,
                    'issued_at' => $now,
                    'revoked_by' => 0,
                    'revoked_at' => 0,
                    'revoke_reason' => null,
                    'usermodified' => $actorid,
                    'timecreated' => $now,
                    'timemodified' => $now,
                ];

                // Render the PDF BEFORE inserting the generation row. If
                // the renderer throws (missing font, etc.) we skip this
                // item entirely so we don't leave orphan "generated" rows
                // with no associated document.
                $renderer = new renderer();
                $pdfbytes = $renderer->render_pdf($template, $fields, $user, $lp ?: null, $generation, $verificationurl);

// Persist file in Moodle's file storage.
                $fs = get_file_storage();
                $filename = 'diploma_' . $templateid . '_' . $userid . '_' . ($generation->diploma_number ?? $now) . '.pdf';
                $filerec = (object)[
                    'contextid' => context_system::instance()->id,
                    'component' => 'local_grupomakro_core',
                    'filearea' => self::FILEAREA_DOCUMENT,
                    'itemid' => 0, // Will be set to the generation id below.
                    'filepath' => '/',
                    'filename' => $filename,
                    'userid' => $actorid,
                ];

                // Now insert the generation row (after PDF renders OK).
                $genid = self::insert_generation($generation, $bundleid);
                $filerec->itemid = $genid;
                $stored = $fs->create_file_from_string($filerec, $pdfbytes);

                // IMPORTANT: gmk_diploma_document.fileitemid must hold the
                // Moodle file_storage id of the just-created file (the value
                // returned by $stored->get_id()), NOT the generation id.
                // Storing the generation id here causes get_file_by_id() to
                // resolve to whatever file happens to have that id in the
                // global files table, which is wrong (it was returning a
                // cross.png asset instead of the diploma PDF).
                $fileitemid = (int)$stored->get_id();
                $docrec = (object)[
                    'generationid' => $genid,
                    'fileitemid' => $fileitemid,
                    'filename' => $filename,
                    'mimetype' => 'application/pdf',
                    'version' => 1,
                    'filesize' => (int)$stored->get_filesize(),
                    'contenthash' => (string)$stored->get_contenthash(),
                    'usermodified' => $actorid,
                    'timecreated' => $now,
                    'timemodified' => $now,
                ];
                $docid = $DB->insert_record('gmk_diploma_document', $docrec);

                $generated[] = [
                    'generationid' => $genid,
                    'documentid' => $docid,
                    'userid' => $userid,
                    'learningplanid' => $lpid,
                    'verification_url' => $verificationurl,
                ];
                $success++;
            } catch (\Throwable $e) {
                $lasterror = $e->getMessage() . (!empty($e->debuginfo) ? ' ' . $e->debuginfo : '');
                // Log to error log so admins can debug future failures.
                debugging(
                    'diploma generate_diplomas failed for user=' . $userid . ' plan=' . $lpid
                    . ' template=' . $templateid . ': ' . $e->getMessage()
                    . ' @ ' . $e->getFile() . ':' . $e->getLine(),
                    DEBUG_NORMAL
                );
                error_log(
                    '[grupomakro_core] diploma generation failed: '
                    . 'user=' . $userid . ' plan=' . $lpid . ' template=' . $templateid
                    . ' err=' . $e->getMessage()
                );
                $errors++;
            }
        }
        return ['success' => $success, 'errors' => $errors, 'generated' => $generated, 'error' => $lasterror];
    }

    /**
     * Generate per-course certificates for a batch of (user, course)
     * pairs. Reuses the diploma template system; the difference vs
     * generate_diplomas is that learningplanid is 0 and courseid is
     * populated, and the PDF gets the new course_* variables (course
     * name, grade, completion date, progress, etc.).
     *
     * @param int $templateid
     * @param array<int, array{userid:int, courseid:int}> $items
     * @param int $actorid
     * @return array{success:int, errors:int, generated:array<int, array<string, mixed>>}
     */
    public static function generate_course_certificates(int $templateid, array $items, int $actorid, bool $locked = false): array {
        global $DB;
        if (!$locked) {
            return self::with_number_lock(function () use ($templateid, $items, $actorid) {
                return self::generate_course_certificates($templateid, $items, $actorid, true);
            });
        }
        $template = $DB->get_record('gmk_diploma_template', ['id' => $templateid], '*', MUST_EXIST);
        $fields = $DB->get_records('gmk_diploma_tpl_field', ['templateid' => $templateid], 'z_index ASC, id ASC');
        $success = 0;
        $errors = 0;
        $generated = [];
        foreach ($items as $item) {
            $userid = (int)($item['userid'] ?? 0);
            $courseid = (int)($item['courseid'] ?? 0);
            if ($userid <= 0 || $courseid <= 0) {
                $errors++;
                continue;
            }
            try {
                $user = core_user::get_user($userid, '*', MUST_EXIST);
                $course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
                $token = self::generate_verification_token();
                $verificationurl = self::build_verification_url($token);
                $bundleid = !empty($template->bundle_id) ? (int)$template->bundle_id : null;
                $number = self::generate_course_diploma_number($user, $course, $bundleid);
                $now = time();

                $generation = (object)[
                    'templateid' => $templateid,
                    'userid' => $userid,
                    'learningplanid' => 0,
                    'courseid' => $courseid,
                    'diploma_number' => $number,
                    'version' => 1,
                    'status' => self::STATUS_GENERATED,
                    'verification_token' => $token,
                    'verification_url' => $verificationurl,
                    'snapshot_json' => null,
                    'issued_by' => $actorid,
                    'issued_at' => $now,
                    'revoked_by' => 0,
                    'revoked_at' => 0,
                    'revoke_reason' => null,
                    'usermodified' => $actorid,
                    'timecreated' => $now,
                    'timemodified' => $now,
                ];
                $renderer = new renderer();
                $pdfbytes = $renderer->render_pdf($template, $fields, $user, null, $generation, $verificationurl, $course);

                $fs = get_file_storage();
                $filename = 'diploma_' . $templateid . '_' . $userid . '_' . $courseid . '_' . $number . '.pdf';
                $genid = self::insert_generation($generation, $bundleid);
                $filerec = (object)[
                    'contextid' => context_system::instance()->id,
                    'component' => 'local_grupomakro_core',
                    'filearea' => self::FILEAREA_DOCUMENT,
                    'itemid' => $genid,
                    'filepath' => '/',
                    'filename' => $filename,
                    'userid' => $actorid,
                ];
                $stored = $fs->create_file_from_string($filerec, $pdfbytes);

                $docrec = (object)[
                    'generationid' => $genid,
                    'fileitemid' => (int)$stored->get_id(),
                    'filename' => $filename,
                    'mimetype' => 'application/pdf',
                    'version' => 1,
                    'filesize' => (int)$stored->get_filesize(),
                    'contenthash' => (string)$stored->get_contenthash(),
                    'usermodified' => $actorid,
                    'timecreated' => $now,
                    'timemodified' => $now,
                ];
                $docid = $DB->insert_record('gmk_diploma_document', $docrec);

                $generated[] = [
                    'generationid' => $genid,
                    'documentid' => $docid,
                    'userid' => $userid,
                    'courseid' => $courseid,
                    'verification_url' => $verificationurl,
                ];
                $success++;
            } catch (\Throwable $e) {
                debugging(
                    'diploma generate_course_certificates failed for user=' . $userid
                    . ' course=' . $courseid . ' template=' . $templateid . ': ' . $e->getMessage()
                    . ' @ ' . $e->getFile() . ':' . $e->getLine(),
                    DEBUG_NORMAL
                );
                error_log(
                    '[grupomakro_core] course-cert generation failed: '
                    . 'user=' . $userid . ' course=' . $courseid . ' template=' . $templateid
                    . ' err=' . $e->getMessage()
                );
                $errors++;
            }
        }
        return ['success' => $success, 'errors' => $errors, 'generated' => $generated];
    }

    /**
     * Sequential per-course diploma number. When the template is
     * linked to a consecutive bundle, that bundle owns the prefix
     * and the counter; otherwise it falls back to the legacy
     * DP-<idnumber>-<courseShort>-<YYYY>-<NNNNNN> format.
     */
    private static function generate_course_diploma_number(stdClass $user, stdClass $course, ?int $bundleid = null): string {
        global $DB;
        if ($bundleid) {
            return self::next_bundle_number($bundleid);
        }

        $prefix = 'DP';
        if (!empty($user->idnumber)) {
            $prefix .= '-' . preg_replace('/[^A-Za-z0-9]/', '', $user->idnumber);
        }
        if (!empty($course->shortname)) {
            $short = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $course->shortname), 0, 5));
            if ($short !== '') {
                $prefix .= '-' . $short;
            }
        }
        $prefix = rtrim($prefix, '-');
        $year = date('Y');
        $prefixWithYear = $prefix . '-' . $year . '-';

        $sql = "SELECT MAX(CAST(SUBSTRING_INDEX(g.diploma_number, '-', -1) AS UNSIGNED)) AS maxnum
                  FROM {gmk_diploma_generation} g
                 WHERE g.diploma_number LIKE ?";
        $attempts = 0;
        do {
            $maxnum = $DB->get_field_sql($sql, [$prefixWithYear . '%']);
            $next = (int)$maxnum + 1;
            $candidate = $prefixWithYear . str_pad((string)$next, 6, '0', STR_PAD_LEFT);
            $attempts++;
        } while ($DB->record_exists('gmk_diploma_generation', ['diploma_number' => $candidate]) && $attempts < 10);
        return $candidate;
    }

    /**
     * Lists generations for a given template + status filter.
     *
     * @param int|null $templateid
     * @param string|null $status
     * @param string $search
     * @return array
     */
    public static function list_generations(?int $templateid = null, ?string $status = null, string $search = ''): array {
        global $DB;
        $where = ['1=1'];
        $params = [];
        if ($templateid && $templateid > 0) {
            $where[] = 'g.templateid = :tid';
            $params['tid'] = $templateid;
        }
        if ($status && $status !== '') {
            $where[] = 'g.status = :st';
            $params['st'] = $status;
        }
        $sql = "SELECT g.*, u.firstname, u.lastname, u.idnumber, u.email, t.name AS templatename,
                       lp.name AS planname, d.id AS docid, d.filename AS docfilename,
                       c.fullname AS coursefullname, c.shortname AS courseshortname
                  FROM {gmk_diploma_generation} g
                  JOIN {user} u ON u.id = g.userid
                  JOIN {gmk_diploma_template} t ON t.id = g.templateid
             LEFT JOIN {local_learning_plans} lp ON lp.id = g.learningplanid
             LEFT JOIN {course} c ON c.id = g.courseid
             LEFT JOIN {gmk_diploma_document} d ON d.generationid = g.id AND d.version = g.version
                 WHERE " . implode(' AND ', $where) . "
              ORDER BY g.issued_at DESC, g.id DESC";
        $rows = $DB->get_records_sql($sql, $params, 0, 200);
        $out = [];
        foreach ($rows as $r) {
            $user = core_user::get_user($r->userid);
            if ($search !== '' && $user) {
                $needle = core_text::strtolower($search);
                $hay = core_text::strtolower(
                    fullname($user) . ' ' . $user->idnumber . ' ' . self::resolve_user_custom_field($user->id, 'documentnumber')
                );
                if (strpos($hay, $needle) === false) {
                    continue;
                }
            }
            $out[] = [
                'id' => (int)$r->id,
                'templateid' => (int)$r->templateid,
                'template_name' => (string)$r->templatename,
                'userid' => (int)$r->userid,
                'student_name' => fullname($user),
                'student_idnumber' => (string)$user->idnumber,
                'student_document' => self::resolve_user_custom_field($user->id, 'documentnumber'),
                'learningplanid' => (int)$r->learningplanid,
                'learningplan_name' => (string)$r->planname,
                'diploma_number' => (string)$r->diploma_number,
                'version' => (int)$r->version,
                'status' => (string)$r->status,
                'issued_at' => (int)$r->issued_at,
                'verification_url' => (string)$r->verification_url,
                'documentid' => isset($r->docid) ? (int)$r->docid : 0,
                'filename' => (string)($r->docfilename ?? ''),
                'courseid' => isset($r->courseid) ? (int)$r->courseid : 0,
                'coursefullname' => (string)($r->coursefullname ?? ''),
                'courseshortname' => (string)($r->courseshortname ?? ''),
            ];
        }
        return $out;
    }

    /**
     * Lists every course that has at least one student enrolled in
     * the system (joins {course} -> {gmk_course_progre}), with the
     * current eligibility flag from gmk_diploma_eligible_course and
     * the count of eligible students (status = 4 = COURSE_APPROVED,
     * student status = activo / egresado). Used by the new
     * "Certificados por curso" tab in diplomageneration.php and by
     * the admin section that toggles which courses can issue a
     * per-student certificate.
     *
     * @param bool $enabledOnly If true, only include courses that
     *                            have been flagged as eligible for
     *                            certificate generation.
     * @return array<int, array{id:int,fullname:string,shortname:string,
     *                           categoryname:string,enabled:bool,
     *                           eligible_count:int,total_count:int}>
     */
    public static function list_courses_with_eligibility(bool $enabledOnly = false): array {
        global $DB;
        // Single batched query instead of 2*N queries per course.
        // Counts students whose progress status = 4 (approved) and are
        // activo/egresado in local_learning_users.
        $countSql = "SELECT p.courseid,
                             COUNT(DISTINCT CASE WHEN p.status = 4 THEN p.userid END) AS eligible,
                             COUNT(DISTINCT p.userid) AS total
                        FROM {gmk_course_progre} p
                        JOIN {user} u ON u.id = p.userid AND u.deleted = 0 AND u.suspended = 0
                        JOIN {local_learning_users} lu
                             ON lu.userid = p.userid AND lu.userrolename = 'student'
                            AND lu.status IN ('activo', 'egresado')
                       GROUP BY p.courseid";
        $counts = [];
        foreach ($DB->get_records_sql($countSql) as $c) {
            $counts[(int)$c->courseid] = ['eligible' => (int)$c->eligible, 'total' => (int)$c->total];
        }

        $sql = "SELECT c.id, c.fullname, c.shortname, cc.name AS categoryname,
                       COALESCE(ec.enabled, 0) AS enabled
                  FROM {course} c
             LEFT JOIN {course_categories} cc ON cc.id = c.category
             LEFT JOIN {gmk_diploma_eligible_course} ec ON ec.courseid = c.id
                 WHERE c.id > 1
              ORDER BY c.fullname ASC";
        $rows = $DB->get_records_sql($sql);
        $out = [];
        foreach ($rows as $r) {
            if ($enabledOnly && empty($r->enabled)) { continue; }
            $c = $counts[(int)$r->id] ?? ['eligible' => 0, 'total' => 0];
            $out[] = [
                'id' => (int)$r->id,
                'fullname' => (string)$r->fullname,
                'shortname' => (string)$r->shortname,
                'categoryname' => (string)($r->categoryname ?? ''),
                'enabled' => (bool)$r->enabled,
                'eligible_count' => $c['eligible'],
                'total_count' => $c['total'],
            ];
        }
        return $out;
    }

    /**
     * Toggle whether a course is eligible for per-student certificate
     * generation. Inserts a row on first activation; updates it on
     * subsequent toggles.
     *
     * @param int $courseid
     * @param bool $enabled
     * @return array{id:int,enabled:bool} Updated record.
     */
    public static function set_course_eligibility(int $courseid, bool $enabled): array {
        global $DB, $USER;
        $courseid = (int)$courseid;
        $now = time();
        $existing = $DB->get_record('gmk_diploma_eligible_course', ['courseid' => $courseid]);
        if ($existing) {
            $existing->enabled = $enabled ? 1 : 0;
            $existing->timemodified = $now;
            $existing->usermodified = (int)$USER->id;
            $DB->update_record('gmk_diploma_eligible_course', $existing);
            return ['id' => (int)$existing->id, 'enabled' => (bool)$existing->enabled];
        }
        $id = $DB->insert_record('gmk_diploma_eligible_course', (object)[
            'courseid' => $courseid,
            'enabled' => $enabled ? 1 : 0,
            'usermodified' => (int)$USER->id,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
        return ['id' => $id, 'enabled' => (bool)$enabled];
    }

    /**
     * Returns the per-student eligibility breakdown for one course:
     * approved / not-yet-approved / not-enrolled, plus grade and
     * completion date. Mirrors compute_eligibility() used by the
     * learning-plan version.
     *
     * @param int $userid
     * @param int $courseid
     * @return array<string, mixed>
     */
    public static function compute_course_eligibility(int $userid, int $courseid): array {
        global $DB;
        $user = core_user::get_user($userid, '*', MUST_EXIST);
        $course = $DB->get_record('course', ['id' => $courseid], 'id, fullname, shortname', MUST_EXIST);

        // Find the latest progress row for this (user, course).
        $prow = $DB->get_record_sql(
            "SELECT p.id, p.status, p.grade, p.progress, p.timemodified
               FROM {gmk_course_progre} p
              WHERE p.userid = :uid AND p.courseid = :cid
           ORDER BY p.timemodified DESC, p.id DESC
              LIMIT 1",
            ['uid' => $userid, 'cid' => $courseid]
        );

        $status = $prow ? (int)$prow->status : 0;
        $grade = $prow ? (float)$prow->grade : 0.0;
        $progress = $prow ? (float)$prow->progress : 0.0;
        $completedat = ($prow && $status === 4) ? userdate((int)$prow->timemodified) : '';

        $has_diploma = $DB->record_exists_sql(
            "SELECT 1 FROM {gmk_diploma_generation} g
              WHERE g.userid = :uid
                AND g.courseid = :cid
                AND g.status = :st",
            ['uid' => $userid, 'cid' => $courseid, 'st' => self::STATUS_GENERATED]
        );

        return [
            'userid' => (int)$userid,
            'username' => fullname($user),
            'courseid' => (int)$courseid,
            'coursename' => (string)$course->fullname,
            'courseshortname' => (string)$course->shortname,
            'is_approved' => $status === 4,
            'status' => $status,
            'grade' => $grade,
            'progress' => $progress,
            'completed_at' => $completedat,
            'has_diploma' => (bool)$has_diploma,
            'is_eligible' => $status === 4 && !$has_diploma,
            'reason' => $has_diploma
                ? get_string('diploma_course_has_diploma', 'local_grupomakro_core')
                : ($status === 4
                    ? get_string('diploma_course_ready', 'local_grupomakro_core')
                    : get_string('diploma_course_not_approved', 'local_grupomakro_core', [
                        'progress' => round($progress, 1),
                        'grade' => round($grade, 2),
                    ])),
        ];
    }

    /**
     * Lists students with their eligibility for a single course.
     * Mirrors list_graduands_with_eligibility() for plans. Uses the
     * same Solo pendientes toggle UX as the plan section.
     *
     * @param int $courseid
     * @param bool $onlyeligible
     * @param string $search
     * @param int $limitfrom
     * @param int $limitnum
     * @return array<int, array<string, mixed>>
     */
    public static function list_students_for_course(
        int $courseid,
        bool $onlyeligible = false,
        string $search = '',
        int $limitfrom = 0,
        int $limitnum = 200
    ): array {
        global $DB;
        $params = ['cid' => $courseid];

        $where = "p.courseid = :cid";
        if ($search !== '') {
            $where .= " AND (LOWER(u.firstname) LIKE :s OR LOWER(u.lastname) LIKE :s
                          OR LOWER(u.username) LIKE :s OR LOWER(u.idnumber) LIKE :s)";
            $params['s'] = '%' . core_text::strtolower($search) . '%';
        }

        // Pull every distinct student that has a progress row for this
        // course and is activo/egresado in local_learning_users.
        $sql = "SELECT u.id, u.firstname, u.lastname, u.username, u.idnumber, u.email,
                       MAX(p.timemodified) AS last_seen,
                       MAX(CASE WHEN p.status = 4 THEN 1 ELSE 0 END) AS approved_flag,
                       MAX(CASE WHEN p.status = 4 THEN p.grade ELSE 0 END) AS approved_grade,
                       MAX(CASE WHEN p.status = 4 THEN p.progress ELSE 0 END) AS approved_progress,
                       MAX(CASE WHEN p.status = 4 THEN p.timemodified ELSE 0 END) AS approved_at
                  FROM {gmk_course_progre} p
                  JOIN {user} u ON u.id = p.userid AND u.deleted = 0 AND u.suspended = 0
                  JOIN {local_learning_users} lu
                       ON lu.userid = p.userid AND lu.userrolename = 'student'
                      AND lu.status IN ('activo', 'egresado')
                 WHERE $where
              GROUP BY u.id, u.firstname, u.lastname, u.username, u.idnumber, u.email
              ORDER BY u.lastname ASC, u.firstname ASC";
        $rs = $DB->get_recordset_sql($sql, $params, $limitfrom, $limitnum);
        $rows = [];
        foreach ($rs as $r) { $rows[] = $r; }
        $rs->close();
        if (empty($rows)) {
            return [];
        }
        $userIds = array_map(function ($r) { return (int)$r->id; }, $rows);
        $documentnumbers = self::bulk_resolve_documentnumbers($userIds);
        $out = [];
        foreach ($rows as $r) {
            $userid = (int)$r->id;
            $isEligible = (int)$r->approved_flag === 1;
            if ($onlyeligible && !$isEligible) {
                continue;
            }
            $grade = (float)$r->approved_grade;
            $progress = (float)$r->approved_progress;
            $out[] = [
                'user' => [
                    'id' => $userid,
                    'firstname' => (string)$r->firstname,
                    'lastname' => (string)$r->lastname,
                    'fullname' => fullname((object)['firstname' => $r->firstname, 'lastname' => $r->lastname]),
                    'username' => (string)$r->username,
                    'idnumber' => (string)$r->idnumber,
                    'email' => (string)$r->email,
                    'documentnumber' => $documentnumbers[$userid] ?? '',
                ],
                'eligibility' => [
                    'courseid' => $courseid,
                    'is_approved' => $isEligible,
                    'grade' => $grade,
                    'progress' => $progress,
                    'completed_at' => $r->approved_at > 0 ? userdate((int)$r->approved_at) : '',
                    'is_eligible' => $isEligible,
                    'reason' => $isEligible
                        ? get_string('diploma_course_ready', 'local_grupomakro_core')
                        : get_string('diploma_course_not_approved', 'local_grupomakro_core', [
                            'progress' => round($progress, 1),
                            'grade' => round($grade, 2),
                        ]),
                ],
            ];
        }
        return $out;
    }

    /**
     * Counts eligible students per course (matches list_courses_with_eligibility
     * eligibility_count column for consistency).
     *
     * @param int $courseid
     * @return int
     */
    public static function count_eligible_for_course(int $courseid): int {
        global $DB;
        return (int)$DB->get_field_sql(
            "SELECT COUNT(DISTINCT p.userid)
               FROM {gmk_course_progre} p
               JOIN {user} u ON u.id = p.userid AND u.deleted = 0 AND u.suspended = 0
               JOIN {local_learning_users} lu
                    ON lu.userid = p.userid AND lu.userrolename = 'student'
                   AND lu.status IN ('activo', 'egresado')
              WHERE p.courseid = :cid AND p.status = 4",
            ['cid' => $courseid]
        );
    }

    /**
     * Revokes a generated diploma (does NOT delete the file).
     *
     * @param int $generationid
     * @param int $actorid
     * @param string $reason
     * @return void
     */
    public static function revoke_generation(int $generationid, int $actorid, string $reason = ''): void {
        global $DB;
        $gen = $DB->get_record('gmk_diploma_generation', ['id' => $generationid], '*', MUST_EXIST);
        if ($gen->status === self::STATUS_REVOKED) {
            return;
        }
        $gen->status = self::STATUS_REVOKED;
        $gen->revoked_by = $actorid;
        $gen->revoked_at = time();
        $gen->revoke_reason = $reason;
        $gen->timemodified = time();
        $gen->usermodified = $actorid;
        $DB->update_record('gmk_diploma_generation', $gen);
    }

    /**
     * Hard-delete a generation record plus its associated document row
     * and the underlying PDF in Moodle's file_storage. Unlike
     * revoke_generation, this removes the row entirely so it no longer
     * appears in the generated-diplomas list.
     *
     * @param int $generationid
     * @return array{generation_deleted:bool, document_deleted:bool, file_deleted:bool}
     */
    public static function delete_generation(int $generationid): array {
        global $DB;
        $gen = $DB->get_record('gmk_diploma_generation', ['id' => $generationid], '*', MUST_EXIST);
        $result = [
            'generation_deleted' => false,
            'document_deleted' => false,
            'file_deleted' => false,
        ];

        // Remove the document row + file first so we don't leave the
        // generation pointing at a deleted file.
        $docs = $DB->get_records('gmk_diploma_document', ['generationid' => $generationid]);
        $fs = get_file_storage();
        foreach ($docs as $doc) {
            $file = $fs->get_file_by_id((int)$doc->fileitemid);
            if (!$file) {
                // Fallback to component/filearea lookup (older docs that
                // did not store the right fileitemid).
                $file = $fs->get_file(
                    context_system::instance()->id,
                    'local_grupomakro_core',
                    self::FILEAREA_DOCUMENT,
                    $generationid,
                    '/',
                    (string)$doc->filename
                );
            }
            if ($file) {
                $file->delete();
                $result['file_deleted'] = true;
            }
            $DB->delete_records('gmk_diploma_document', ['id' => $doc->id]);
            $result['document_deleted'] = true;
        }

        $DB->delete_records('gmk_diploma_generation', ['id' => $generationid]);
        $result['generation_deleted'] = true;
        return $result;
    }

    /**
     * Regenerate the PDF for an existing generation using the current
     * template and user data. Useful after template tweaks so the admin
     * doesn't have to delete and recreate every diploma.
     *
     * @param int $generationid
     * @return array{regenerated: bool, fileitemid: int, filesize: int, version: int}
     */
    public static function regenerate_diploma_pdf(int $generationid): array {
        global $DB, $CFG;
        require_once $CFG->dirroot . '/lib/tcpdf/include/tcpdf_fonts.php';
        require_once $CFG->dirroot . '/lib/tcpdf/include/tcpdf_static.php';
        require_once $CFG->libdir . '/filelib.php';

        $gen = $DB->get_record('gmk_diploma_generation', ['id' => $generationid], '*', MUST_EXIST);
        $templateid = (int)$gen->templateid;
        $userid = (int)$gen->userid;
        $planid = (int)$gen->learningplanid;

        $template = $DB->get_record('gmk_diploma_template', ['id' => $templateid], '*', MUST_EXIST);
        $fields = $DB->get_records('gmk_diploma_tpl_field', ['templateid' => $templateid], 'z_index ASC, id ASC');
        $user = core_user::get_user($userid, '*', MUST_EXIST);
        $plan = $planid ? $DB->get_record('local_learning_plans', ['id' => $planid], '*', MUST_EXIST) : null;

        $renderer = new renderer();
        $pdfbytes = $renderer->render_pdf($template, $fields, $user, $plan, $gen, (string)$gen->verification_url);

        $fs = get_file_storage();
        $docRec = $DB->get_record('gmk_diploma_document', ['generationid' => $generationid, 'version' => $gen->version], '*', MUST_EXIST);
        $oldfile = $docRec ? $fs->get_file_by_id((int)$docRec->fileitemid) : null;
        $tmpname = '__regen_' . $generationid . '_' . microtime(true) . '.pdf';
        $tmp = $fs->create_file_from_string((object)[
            'contextid' => context_system::instance()->id,
            'component' => 'local_grupomakro_core',
            'filearea' => self::FILEAREA_DOCUMENT,
            'itemid' => $generationid,
            'filepath' => '/',
            'filename' => $tmpname,
            'userid' => (int)$gen->issued_by,
        ], $pdfbytes);
        if ($oldfile) {
            $oldfile->replace_file_with($tmp);
        }
        $tmp->delete();

        $updatedfile = $fs->get_file_by_id((int)$docRec->fileitemid);
        $docRec->filesize = (int)$updatedfile->get_filesize();
        $docRec->contenthash = (string)$updatedfile->get_contenthash();
        $docRec->timemodified = time();
        $docRec->usermodified = (int)$gen->issued_by;
        $DB->update_record('gmk_diploma_document', $docRec);

        $gen->timemodified = time();
        $DB->update_record('gmk_diploma_generation', $gen);

        return [
            'regenerated' => true,
            'fileitemid' => (int)$docRec->fileitemid,
            'filesize' => (int)$docRec->filesize,
            'version' => (int)$gen->version,
        ];
    }

    /**
     * Returns the verification payload for a public token.
     *
     * @param string $token
     * @return array|null
     */
    public static function get_verification_data(string $token): ?array {
        global $DB;
        $gen = $DB->get_record('gmk_diploma_generation', ['verification_token' => $token], '*', IGNORE_MISSING);
        if (!$gen) {
            return null;
        }
        $user = core_user::get_user($gen->userid);
        $template = $DB->get_record('gmk_diploma_template', ['id' => $gen->templateid], '*', IGNORE_MISSING);
        $lp = $DB->get_record('local_learning_plans', ['id' => $gen->learningplanid], 'id, name', IGNORE_MISSING);
        return [
            'generationid' => (int)$gen->id,
            'status' => (string)$gen->status,
            'statuslabel' => $gen->status === self::STATUS_REVOKED
                ? get_string('diploma_status_revoked', 'local_grupomakro_core')
                : get_string('diploma_status_generated', 'local_grupomakro_core'),
            'studentname' => $user ? fullname($user) : '',
            'studentdocument' => $user ? self::resolve_user_custom_field($user->id, 'documentnumber') : '',
            'careername' => $lp ? (string)$lp->name : '',
            'templatename' => $template ? (string)$template->name : '',
            'diplomanumber' => (string)$gen->diploma_number,
            'version' => (int)$gen->version,
            'issued_at' => (int)$gen->issued_at,
            'verification_url' => (string)$gen->verification_url,
        ];
    }

    /**
     * Returns the latest PDF binary for a given generation.
     *
     * @param int $generationid
     * @return array{filename:string,mimetype:string,contentbase64:string}|null
     */
    public static function get_generation_pdf(int $generationid): ?array {
        global $DB;
        $docs = $DB->get_records('gmk_diploma_document', ['generationid' => $generationid], 'version DESC, id DESC', '*', 0, 1);
        $doc = reset($docs);
        if (!$doc) {
            return null;
        }
        // fileitemid holds the id of the stored file, not its itemid.
        $file = get_file_storage()->get_file_by_id((int)$doc->fileitemid);
        if ($file && ($file->get_component() !== 'local_grupomakro_core' || $file->get_filearea() !== self::FILEAREA_DOCUMENT)) {
            $file = null;
        }
        if (!$file) {
            return null;
        }
        return [
            'filename' => (string)$doc->filename,
            'mimetype' => (string)$doc->mimetype,
            'contentbase64' => base64_encode($file->get_content()),
        ];
    }

    /**
     * Generates a unique, sequential diploma number.
     *
     * Format: DP-<idnumber>-<planCode>-<YYYY>-<NNNNNN>
     * where NNNNNN is a 6-digit zero-padded sequence that increments
     * per (idnumber, planCode, year). The next value is computed as
     * MAX(CAST(last_segment AS UNSIGNED)) + 1 over all existing rows
     * with the same prefix. A do/while retry loop protects against
     * a race when two generations are inserted concurrently for the
     * same (idnumber, planCode, year).
     */
    private static function generate_diploma_number(stdClass $user, ?stdClass $lp, ?int $bundleid = null): string {
        global $DB;

        if ($bundleid) {
            return self::next_bundle_number($bundleid);
        }

        $prefix = 'DP';
        if (!empty($user->idnumber)) {
            $prefix .= '-' . preg_replace('/[^A-Za-z0-9]/', '', $user->idnumber);
        }
        if ($lp && !empty($lp->planname)) {
            $prefix .= '-' . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $lp->planname), 0, 5));
        }
        $prefix = rtrim($prefix, '-');
        $year = date('Y');
        $prefixWithYear = $prefix . '-' . $year . '-';

        // Find the highest existing consecutive for this (idnumber,
        // planCode, year). SUBSTRING_INDEX with delimiter '-' and
        // count -1 returns the last dash-separated segment, which is
        // the numeric tail. CAST AS UNSIGNED turns the padded number
        // into a real int so MAX() does a numeric comparison (instead
        // of a string comparison that would order '10' before '2').
        $sql = "SELECT MAX(CAST(SUBSTRING_INDEX(g.diploma_number, '-', -1) AS UNSIGNED)) AS maxnum
                  FROM {gmk_diploma_generation} g
                 WHERE g.diploma_number LIKE ?";
        $attempts = 0;
        do {
            $maxnum = $DB->get_field_sql($sql, [$prefixWithYear . '%']);
            $next = (int)$maxnum + 1;
            $candidate = $prefixWithYear . str_pad((string)$next, 6, '0', STR_PAD_LEFT);
            $attempts++;
        } while ($DB->record_exists('gmk_diploma_generation', ['diploma_number' => $candidate]) && $attempts < 10);
        return $candidate;
    }

    /**
     * Next number of a consecutive bundle. Never below the counter nor below the highest number already issued
     * with the same prefix: the counter alone fell behind the issued diplomas (29-Dec-2026). Call it only inside
     * with_number_lock(); the counter moves with commit_bundle_number() once the diploma row exists, so a failed
     * PDF leaves no gap.
     */
    private static function next_bundle_number(int $bundleid): string {
        global $DB;
        $bundle = $DB->get_record('gmk_diploma_bundle', ['id' => $bundleid, 'active' => 1]);
        if (!$bundle) {
            throw new moodle_exception('error', 'local_grupomakro_core', '', null, 'El consecutivo de esta plantilla no existe o está inactivo');
        }
        $next = max(1, (int)$bundle->next_number, self::highest_issued($bundle) + 1);
        return self::build_bundle_candidate($bundle, $next);
    }

    /** Highest number issued with the bundle prefix (0 if none), whatever its status: a revoked number is not reused. */
    public static function highest_issued(stdClass $bundle): int {
        global $DB;
        $prefix = rtrim((string)($bundle->prefix ?? ''));
        $sql = "SELECT DISTINCT diploma_number FROM {gmk_diploma_generation} WHERE " . $DB->sql_like('diploma_number', ':p');
        $max = 0;
        foreach ($DB->get_fieldset_sql($sql, ['p' => $DB->sql_like_escape($prefix) . '%']) as $number) {
            $rest = substr((string)$number, strlen($prefix));
            if ($rest !== '' && ctype_digit($rest)) {
                $max = max($max, (int)$rest);
            }
        }
        return $max;
    }

    /** Moves the counter past the number just issued. */
    private static function commit_bundle_number(?int $bundleid, string $number): void {
        global $DB;
        if (!$bundleid || !($bundle = $DB->get_record('gmk_diploma_bundle', ['id' => $bundleid]))) {
            return;
        }
        $rest = substr($number, strlen(rtrim((string)($bundle->prefix ?? ''))));
        if (ctype_digit($rest) && (int)$rest >= (int)$bundle->next_number) {
            $DB->set_field('gmk_diploma_bundle', 'next_number', (int)$rest + 1, ['id' => $bundleid]);
        }
    }

    /** One diploma at a time: from choosing the number until its row is saved nobody else can take it. */
    private static function with_number_lock(callable $fn) {
        $lock = \core\lock\lock_config::get_lock_factory('local_grupomakro_core')->get_lock('diploma_numero', 60);
        if (!$lock) {
            throw new moodle_exception('error', 'local_grupomakro_core', '', null, 'Hay otra emisión de diplomas en curso: intenta de nuevo');
        }
        try {
            return $fn();
        } finally {
            $lock->release();
        }
    }

    /** Last check before saving: a repeated or empty number is never stored. */
    private static function insert_generation(stdClass $generation, ?int $bundleid): int {
        global $DB;
        $number = trim((string)$generation->diploma_number);
        if ($number === '' || $DB->record_exists('gmk_diploma_generation', ['diploma_number' => $number])) {
            throw new moodle_exception('error', 'local_grupomakro_core', '', null, 'Número de diploma repetido o vacío: ' . $number);
        }
        $id = (int)$DB->insert_record('gmk_diploma_generation', $generation);
        self::commit_bundle_number($bundleid, $number);
        return $id;
    }

    /**
     * Issues the diploma of one student and plan (automatic graduation of the v332). If a valid one exists it is
     * returned untouched. What the PDF prints must match what was checked against the identity document.
     *
     * @param array $expected firstname, lastname, documentnumber
     * @return array{id:int, numero:string, url:string, existente:bool}
     */
    public static function issue_for_student(int $templateid, int $userid, int $planid, array $expected, int $actorid): array {
        return self::with_number_lock(function () use ($templateid, $userid, $planid, $expected, $actorid) {
            global $DB;
            $out = function (stdClass $g, bool $had): array {
                return ['id' => (int)$g->id, 'numero' => (string)$g->diploma_number, 'url' => (string)$g->verification_url, 'existente' => $had];
            };
            $had = $DB->get_records('gmk_diploma_generation',
                ['userid' => $userid, 'learningplanid' => $planid, 'status' => self::STATUS_GENERATED], 'id DESC', '*', 0, 1);
            if ($had) {
                return $out(reset($had), true);
            }
            $template = $DB->get_record('gmk_diploma_template', ['id' => $templateid], '*', MUST_EXIST);
            $user = core_user::get_user($userid, '*', MUST_EXIST);
            $fail = function (string $m) {
                throw new moodle_exception('error', 'local_grupomakro_core', '', null, $m);
            };
            if (empty($template->active)) {
                $fail('La plantilla de diploma está inactiva');
            }
            if (!$DB->record_exists('local_learning_users', ['userid' => $userid, 'learningplanid' => $planid, 'userrolename' => 'student'])) {
                $fail('El estudiante no pertenece a ese plan');
            }
            $now = ['firstname' => $user->firstname, 'lastname' => $user->lastname,
                'documentnumber' => self::resolve_user_custom_field($userid, 'documentnumber')];
            foreach ($now as $k => $v) {
                if (trim((string)$v) === '' || trim((string)$v) !== trim((string)($expected[$k] ?? ''))) {
                    $fail('El perfil del estudiante cambió después de la verificación de identidad: ' . $k);
                }
            }
            $r = self::generate_diplomas($templateid, [['userid' => $userid, 'learningplanid' => $planid]], $actorid, true);
            if (empty($r['generated'])) {
                $fail('Moodle no pudo generar el diploma: ' . ($r['error'] ?? 'revisar la plantilla'));
            }
            return $out($DB->get_record('gmk_diploma_generation', ['id' => $r['generated'][0]['generationid']], '*', MUST_EXIST), false);
        });
    }

    /**
     * Build the candidate diploma_number for a given bundle + counter.
     * Examples:
     *   prefix='', next=1      -> '1'
     *   prefix='', next=42     -> '42'
     *   prefix='LIC-', next=7   -> 'LIC-7'
     *   prefix='2025/DIPL/', n=12 -> '2025/DIPL/12'
     */
    private static function build_bundle_candidate(stdClass $bundle, int $next): string {
        $prefix = rtrim((string)($bundle->prefix ?? ''));
        $body = $prefix === '' ? (string)$next : ($prefix . $next);
        return $body;
    }

    /**
     * List every diploma consecutive bundle ordered by name.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function list_bundles(): array {
        global $DB;
        $rows = $DB->get_records('gmk_diploma_bundle', null, 'name ASC');
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id' => (int)$r->id,
                'name' => (string)$r->name,
                'prefix' => (string)($r->prefix ?? ''),
                'next_number' => (int)$r->next_number,
                'active' => (int)$r->active,
                'timecreated' => (int)$r->timecreated,
                'timemodified' => (int)$r->timemodified,
            ];
        }
        return $out;
    }

    /**
     * Create or update a consecutive bundle.
     *
     * @param array{name:string,prefix?:string,next_number?:int,active?:int,id?:int} $payload
     * @return array<string, mixed>
     */
    public static function save_bundle(array $payload): array {
        global $DB, $USER;
        $name = trim((string)($payload['name'] ?? ''));
        if ($name === '') {
            throw new moodle_exception('diploma_bundle_name_required', 'local_grupomakro_core');
        }
        $prefix = trim((string)($payload['prefix'] ?? ''));
        $next = max(1, (int)($payload['next_number'] ?? 1));
        $active = !empty($payload['active']) ? 1 : 0;
        $now = time();
        $id = (int)($payload['id'] ?? 0);

        if ($id > 0) {
            $existing = $DB->get_record('gmk_diploma_bundle', ['id' => $id], '*', MUST_EXIST);
            $existing->name = $name;
            $existing->prefix = $prefix;
            $existing->next_number = $next;
            $existing->active = $active;
            $existing->timemodified = $now;
            $existing->usermodified = (int)$USER->id;
            $DB->update_record('gmk_diploma_bundle', $existing);
            return self::get_bundle($id);
        }
        $rec = (object)[
            'name' => $name,
            'prefix' => $prefix,
            'next_number' => $next,
            'active' => $active,
            'usermodified' => (int)$USER->id,
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $newid = $DB->insert_record('gmk_diploma_bundle', $rec);
        return self::get_bundle($newid);
    }

    /**
     * Fetch a bundle by id.
     *
     * @return array<string, mixed>
     */
    public static function get_bundle(int $id): array {
        global $DB;
        $r = $DB->get_record('gmk_diploma_bundle', ['id' => $id], '*', MUST_EXIST);
        return [
            'id' => (int)$r->id,
            'name' => (string)$r->name,
            'prefix' => (string)($r->prefix ?? ''),
            'next_number' => (int)$r->next_number,
            'active' => (int)$r->active,
            'timecreated' => (int)$r->timecreated,
            'timemodified' => (int)$r->timemodified,
        ];
    }

    /**
     * Render the inner HTML of the Bundles tab (list + create form +
     * template-assignment table). Used by the editor page to refresh
     * the tab in place after save/delete/assign, so the admin does not
     * lose the active tab and the form state on every CRUD action.
     *
     * @return string HTML fragment (NOT a full document).
     */
    public static function render_bundles_section_html(): string {
        global $DB;
        $bundles = self::list_bundles();

        $bundleOptions = [['text' => '— sin bundle —', 'value' => 0]];
        foreach ($bundles as $b) {
            $bundleOptions[] = [
                'text' => $b['name'] . ($b['prefix'] ? '  (' . $b['prefix'] . ')' : ''),
                'value' => (int)$b['id'],
            ];
        }

        $bundleui = (object)[
            'bundle_title' => get_string('diploma_bundle_title', 'local_grupomakro_core'),
            'bundle_help' => get_string('diploma_bundle_help', 'local_grupomakro_core'),
            'bundle_name' => get_string('diploma_bundle_name', 'local_grupomakro_core'),
            'bundle_prefix' => get_string('diploma_bundle_prefix', 'local_grupomakro_core'),
            'bundle_next' => get_string('diploma_bundle_next', 'local_grupomakro_core'),
            'bundle_active' => get_string('diploma_bundle_active', 'local_grupomakro_core'),
            'bundle_new' => get_string('diploma_bundle_new', 'local_grupomakro_core'),
            'bundle_save' => get_string('diploma_bundle_save', 'local_grupomakro_core'),
            'bundle_delete' => get_string('diploma_bundle_delete', 'local_grupomakro_core'),
            'bundle_none' => get_string('diploma_bundle_none', 'local_grupomakro_core'),
        ];

        $h = function (string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); };

        $out = '<div class="dpl-bundles-config" style="max-width:1100px;margin:0;padding:0;">';
        $out .= '  <h2 style="margin:0 0 6px;font-size:22px;font-weight:700;color:#111827;">' . $h($bundleui->bundle_title) . '</h2>';
        $out .= '  <p style="margin:0 0 18px;color:#6b7280;font-size:14px;">' . $h($bundleui->bundle_help) . '</p>';
        $out .= '  <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">';

        // Left column: list of existing bundles.
        $out .= '    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:14px;box-shadow:0 2px 8px rgba(15,23,42,.04);">';
        if (empty($bundles)) {
            $out .= '      <div style="color:#6b7280;font-size:14px;">' . $h($bundleui->bundle_none) . '</div>';
        } else {
            $out .= '      <table style="width:100%;border-collapse:collapse;font-size:13px;">';
            $out .= '        <thead><tr style="text-align:left;color:#6b7280;font-weight:600;">';
            $out .= '          <th style="padding:6px;">' . $h($bundleui->bundle_name) . '</th>';
            $out .= '          <th style="padding:6px;">' . $h($bundleui->bundle_prefix) . '</th>';
            $out .= '          <th style="padding:6px;">' . $h($bundleui->bundle_next) . '</th>';
            $out .= '          <th style="padding:6px;">' . $h($bundleui->bundle_active) . '</th>';
            $out .= '          <th></th>';
            $out .= '        </tr></thead><tbody>';
            foreach ($bundles as $b) {
                $statusColor = !empty($b['active']) ? '#16a34a' : '#9ca3af';
                $statusLabel = !empty($b['active']) ? 'OK' : '-';
                $out .= '          <tr style="border-top:1px solid #f1f5f9;" data-bundleid="' . (int)$b['id'] . '">';
                $out .= '            <td style="padding:8px 6px;font-weight:500;">' . $h($b['name']) . '</td>';
                $out .= '            <td style="padding:8px 6px;color:#6b7280;">' . $h($b['prefix'] ?: '-') . '</td>';
                $out .= '            <td style="padding:8px 6px;font-weight:600;">' . (int)$b['next_number'] . '</td>';
                $out .= '            <td style="padding:8px 6px;color:' . $statusColor . ';">' . $statusLabel . '</td>';
                $out .= '            <td style="padding:8px 6px;text-align:right;">';
                $out .= '              <button type="button" class="dpl-bundle-edit" data-bundle=\'' . $h(json_encode($b)) . '\' style="background:#e0e7ff;color:#3730a3;border:0;border-radius:6px;padding:4px 10px;font-size:12px;font-weight:600;cursor:pointer;margin-right:4px;">' . $h(get_string('edit')) . '</button>';
                $out .= '              <button type="button" class="dpl-bundle-delete" data-bundleid="' . (int)$b['id'] . '" data-bundlename="' . $h($b['name']) . '" style="background:#fee2e2;color:#b91c1c;border:0;border-radius:6px;padding:4px 10px;font-size:12px;font-weight:600;cursor:pointer;">' . $h($bundleui->bundle_delete) . '</button>';
                $out .= '            </td>';
                $out .= '          </tr>';
            }
            $out .= '        </tbody></table>';
        }
        $out .= '    </div>';

        // Right column: create / edit form.
        $out .= '    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:14px;box-shadow:0 2px 8px rgba(15,23,42,.04);">';
        $out .= '      <div style="font-size:14px;font-weight:600;margin-bottom:10px;" id="dpl-bundle-form-title">' . $h($bundleui->bundle_new) . '</div>';
        $out .= '      <input type="hidden" id="dpl-bundle-id" value="0">';
        $out .= '      <label style="display:block;font-size:12px;color:#6b7280;margin-top:8px;">' . $h($bundleui->bundle_name) . '</label>';
        $out .= '      <input type="text" id="dpl-bundle-name" style="width:100%;padding:6px 8px;border:1px solid #d1d5db;border-radius:6px;">';
        $out .= '      <label style="display:block;font-size:12px;color:#6b7280;margin-top:8px;">' . $h($bundleui->bundle_prefix) . '</label>';
        $out .= '      <input type="text" id="dpl-bundle-prefix" placeholder="LIC-, 2025/," style="width:100%;padding:6px 8px;border:1px solid #d1d5db;border-radius:6px;font-family:monospace;">';
        $out .= '      <label style="display:block;font-size:12px;color:#6b7280;margin-top:8px;">' . $h($bundleui->bundle_next) . '</label>';
        $out .= '      <input type="number" id="dpl-bundle-next" value="1" min="1" style="width:100%;padding:6px 8px;border:1px solid #d1d5db;border-radius:6px;">';
        $out .= '      <label style="display:flex;align-items:center;gap:6px;font-size:13px;margin-top:8px;">';
        $out .= '        <input type="checkbox" id="dpl-bundle-active" checked>';
        $out .= '        <span>' . $h($bundleui->bundle_active) . '</span>';
        $out .= '      </label>';
        $out .= '      <div style="display:flex;gap:8px;margin-top:14px;">';
        $out .= '        <button type="button" id="dpl-bundle-save" style="background:#2563eb;color:#fff;border:0;border-radius:6px;padding:8px 14px;font-weight:600;cursor:pointer;">' . $h($bundleui->bundle_save) . '</button>';
        $out .= '        <button type="button" id="dpl-bundle-cancel" style="display:none;background:#e5e7eb;color:#374151;border:0;border-radius:6px;padding:8px 14px;font-weight:600;cursor:pointer;">' . $h(get_string('cancel')) . '</button>';
        $out .= '      </div>';
        $out .= '    </div>';
        $out .= '  </div>';

        // Bottom: template-to-bundle assignment table.
        $out .= '  <div style="margin-top:24px;background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:14px;box-shadow:0 2px 8px rgba(15,23,42,.04);">';
        $out .= '    <h3 style="margin:0 0 10px;font-size:16px;font-weight:600;">Plantillas y bundle asignado</h3>';
        $out .= '    <p style="margin:0 0 12px;color:#6b7280;font-size:13px;">Asigná un bundle a cada plantilla. Las plantillas sin bundle usan el formato por defecto (DP-&lt;idnumber&gt;-&lt;planCode&gt;-&lt;YYYY&gt;-&lt;NNNNNN&gt;).</p>';
        $out .= '    <table style="width:100%;border-collapse:collapse;font-size:13px;">';
        $out .= '      <thead><tr style="text-align:left;color:#6b7280;font-weight:600;border-bottom:1px solid #e5e7eb;">';
        $out .= '        <th style="padding:6px;">Plantilla</th>';
        $out .= '        <th style="padding:6px;">Bundle actual</th>';
        $out .= '        <th style="padding:6px;">Cambiar a</th>';
        $out .= '        <th></th>';
        $out .= '      </tr></thead><tbody>';
        $templates = $DB->get_records_sql(
            "SELECT id, name, bundle_id FROM {gmk_diploma_template} ORDER BY name ASC"
        );
        foreach ($templates as $tpl) {
            $currentBundle = isset($tpl->bundle_id) ? (int)$tpl->bundle_id : 0;
            $currentLabel = '— sin bundle —';
            foreach ($bundles as $b) {
                if ((int)$b['id'] === $currentBundle) {
                    $currentLabel = $b['name'] . ($b['prefix'] ? '  (' . $b['prefix'] . ')' : '');
                    break;
                }
            }
            $out .= '        <tr style="border-bottom:1px solid #f1f5f9;" data-templateid="' . (int)$tpl->id . '" data-current-bundleid="' . $currentBundle . '">';
            $out .= '          <td style="padding:8px 6px;font-weight:500;">' . $h($tpl->name) . '</td>';
            $out .= '          <td style="padding:8px 6px;color:#374151;">' . $h($currentLabel) . '</td>';
            $out .= '          <td style="padding:8px 6px;">';
            $out .= '            <select class="dpl-tpl-bundle" data-templateid="' . (int)$tpl->id . '" style="width:100%;padding:6px 8px;border:1px solid #d1d5db;border-radius:6px;">';
            foreach ($bundleOptions as $opt) {
                $sel = ((int)$opt['value'] === $currentBundle) ? ' selected' : '';
                $out .= '<option value="' . (int)$opt['value'] . '"' . $sel . '>' . $h($opt['text']) . '</option>';
            }
            $out .= '            </select>';
            $out .= '          </td>';
            $out .= '          <td style="padding:8px 6px;text-align:right;">';
            $out .= '            <button type="button" class="dpl-tpl-bundle-save" data-templateid="' . (int)$tpl->id . '" style="background:#10b981;color:#fff;border:0;border-radius:6px;padding:4px 12px;font-size:12px;font-weight:600;cursor:pointer;">Guardar</button>';
            $out .= '          </td>';
            $out .= '        </tr>';
        }
        $out .= '      </tbody></table>';
        $out .= '  </div>';

        $out .= '</div>';

        return $out;
    }

    /**
     * Delete a bundle. Returns void; throws if the id does not exist.
     */
    public static function delete_bundle(int $id): void {
        global $DB;
        $DB->get_record('gmk_diploma_bundle', ['id' => $id], '*', MUST_EXIST);
        // Detach templates linked to this bundle so they fall back to
        // the default consecutive format.
        $DB->set_field('gmk_diploma_template', 'bundle_id', null, ['bundle_id' => $id]);
        $DB->delete_records('gmk_diploma_bundle', ['id' => $id]);
    }

    /**
     * Reset the next counter of a bundle to a specific value (>= 1).
     * Useful when running tests or when an admin needs to realign the
     * counter with an external sequence. The existing issued
     * generations keep their number; only the next counter changes.
     *
     * @param int $id
     * @param int $next
     * @param int $actorid
     * @return array{bundle: array<string,mixed>, previous: int}
     */
    public static function reset_bundle_counter(int $id, int $next, int $actorid): array {
        global $DB;
        $bundle = $DB->get_record('gmk_diploma_bundle', ['id' => $id], '*', MUST_EXIST);
        if ($next < 1) {
            throw new moodle_exception('diploma_bundle_reset_invalid', 'local_grupomakro_core');
        }
        $previous = (int)$bundle->next_number;
        $bundle->next_number = $next;
        $bundle->usermodified = $actorid;
        $bundle->timemodified = time();
        $DB->update_record('gmk_diploma_bundle', $bundle);
        return [
            'bundle' => self::get_bundle($id),
            'previous' => $previous,
        ];
    }

    /**
     * Link (or unlink) a template to a bundle. Passing null clears the
     * assignment so the template reverts to the default consecutive.
     *
     * @param int $templateid
     * @param int|null $bundleid
     */
    public static function assign_template_to_bundle(int $templateid, ?int $bundleid): void {
        global $DB;
        $DB->get_record('gmk_diploma_template', ['id' => $templateid], '*', MUST_EXIST);
        if ($bundleid !== null) {
            $DB->get_record('gmk_diploma_bundle', ['id' => $bundleid], '*', MUST_EXIST);
        }
        $DB->set_field('gmk_diploma_template', 'bundle_id', $bundleid, ['id' => $templateid]);
    }

    /**
     * Generates a unique random token for the public verification URL.
     */
    private static function generate_verification_token(): string {
        global $DB;
        do {
            $token = bin2hex(random_bytes(16));
        } while ($DB->record_exists('gmk_diploma_generation', ['verification_token' => $token]));
        return $token;
    }

    /**
     * Builds the public verification URL.
     */
    public static function build_verification_url(string $token): string {
        global $CFG;
        return rtrim($CFG->wwwroot, '/') . '/local/grupomakro_core/pages/diploma_verify.php?t=' . $token;
    }

    /**
     * Normalize a font name to a safe tcpdf identifier or passthrough.
     */
    public static function normalize_font(string $name): string {
        $name = trim($name);
        if ($name === '') {
            return 'helvetica';
        }
        // Allow only [a-z0-9_-] to keep tcpdf happy.
        $clean = strtolower(preg_replace('/[^a-z0-9_\-]/i', '', $name));
        return $clean === '' ? 'helvetica' : $clean;
    }

    /**
     * Normalize a hex color (#rgb / #rrggbb).
     */
    public static function normalize_color(string $hex): string {
        $hex = trim($hex);
        if (preg_match('/^#([0-9a-fA-F]{6})$/', $hex, $m)) {
            return '#' . strtolower($m[1]);
        }
        if (preg_match('/^#([0-9a-fA-F]{3})$/', $hex, $m)) {
            $r = $m[1][0] . $m[1][0];
            $g = $m[1][1] . $m[1][1];
            $b = $m[1][2] . $m[1][2];
            return '#' . strtolower($r . $g . $b);
        }
        return '#000000';
    }

    /**
     * Returns the template icon / meta for the API.
     */
    public static function get_variable_catalog_for_api(): array {
        $catalog = self::get_variable_catalog();
        $out = [];
        foreach ($catalog as $code => $info) {
            $out[] = ['code' => $code, 'label' => $info['label']];
        }
        return $out;
    }
}
