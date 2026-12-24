<?php
/**
 * Pure helper functions for absence calculations.
 *
 * Shared by absence_dashboard.php and the mark_absent_students_inactive task.
 * Contains NO output or HTML – pure data-processing utilities only.
 *
 * @package    local_grupomakro_core
 * @copyright  2025 Antigravity
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// ── Shift / presentation helpers ──────────────────────────────────────────────

function absd_normalize_shift(string $s): string {
    $s = strtolower(trim($s));
    if (in_array($s, ['d', 'diurno', 'diurna', 'dia', 'mañana', 'manana'])) return 'Diurno';
    if (in_array($s, ['n', 'nocturno', 'nocturna', 'noche']))               return 'Nocturno';
    if (in_array($s, ['s', 'sabatino', 'sabatina', 'sabado', 'sábado']))    return 'Sabatino';
    return $s !== '' ? ucfirst($s) : 'Sin jornada';
}

function absd_shift_sort_key(string $shift): int {
    static $order = ['Diurno' => 1, 'Nocturno' => 2, 'Sabatino' => 3, 'Sin jornada' => 9];
    return $order[$shift] ?? 8;
}

function absd_format_schedule(array $rows): string {
    if (empty($rows)) return '';
    $dayMap = [
        'Lunes' => 'Lun', 'Martes' => 'Mar', 'Miercoles' => 'Mié', 'Miércoles' => 'Mié',
        'Jueves' => 'Jue', 'Viernes' => 'Vie', 'Sabado' => 'Sáb', 'Sábado' => 'Sáb', 'Domingo' => 'Dom',
    ];
    $grouped = [];
    foreach ($rows as $r) {
        $start   = substr((string)($r->start_time ?? ''), 0, 5);
        $end     = substr((string)($r->end_time   ?? ''), 0, 5);
        $key     = "{$start}–{$end}";
        $dl      = $dayMap[(string)($r->day ?? '')] ?? (string)($r->day ?? '');
        $grouped[$key][$dl] = true;
    }
    $parts = [];
    foreach ($grouped as $t => $days) {
        $parts[] = implode('/', array_keys($days)) . ' ' . $t;
    }
    return implode(', ', $parts);
}

function absd_pct_color(float $pct): string {
    if ($pct > 40) return '#dc2626';
    if ($pct >= 10) return '#f97316';
    return '#16a34a';
}

function absd_pct_bg(float $pct): string {
    if ($pct > 40) return '#fef2f2';
    if ($pct >= 10) return '#fff7ed';
    return '#f0fdf4';
}

function absd_pct_border(float $pct): string {
    if ($pct > 40) return '#fca5a5';
    if ($pct >= 10) return '#fdba74';
    return '#86efac';
}

function absd_pct_badge(float $pct): string {
    if ($pct > 40) return 'CRÍTICO';
    if ($pct >= 10) return 'ALERTA';
    return 'OK';
}

function absd_phone_for_wa(string $phone): string {
    $d = preg_replace('/[^0-9]/', '', $phone);
    if ($d === '') return '';
    if (strlen($d) >= 10 && substr($d, 0, 3) === '507') return $d;
    if (strlen($d) === 7 || strlen($d) === 8) return '507' . $d;
    return $d;
}

function absd_is_phone_field(stdClass $f): bool {
    $t = strtolower((string)$f->shortname . ' ' . (string)$f->name);
    foreach (['phone', 'telefono', 'movil', 'mobile', 'celular', 'whatsapp', 'customphone'] as $kw) {
        if (strpos($t, $kw) !== false) return true;
    }
    return false;
}

function absd_house_svg(): string {
    return '<svg viewBox="0 0 64 64" width="36" height="36" fill="none" xmlns="http://www.w3.org/2000/svg">
        <polygon points="32,6 60,30 56,30 56,58 36,58 36,40 28,40 28,58 8,58 8,30 4,30"
            stroke="currentColor" stroke-width="3" fill="currentColor" fill-opacity="0.12"/>
        <polygon points="32,6 60,30 4,30"
            stroke="currentColor" stroke-width="3" fill="currentColor" fill-opacity="0.25"/>
    </svg>';
}

// ── Attendance data helpers ────────────────────────────────────────────────────

/**
 * Returns the canonical date window used to resolve class attendance sessions.
 */
function absd_get_class_session_window(stdClass $class, int $nowts): array {
    $start = !empty($class->initdate)
        ? max(0, (int)$class->initdate - (30 * DAYSECS))
        : max(0, $nowts - (365 * DAYSECS));
    $end = !empty($class->enddate)
        ? ((int)$class->enddate + (60 * DAYSECS))
        : ($nowts + (365 * DAYSECS));
    return ['start' => $start, 'end' => $end];
}

/**
 * Resolve attendance instance id for a class using strict and fallback strategies.
 */
function absd_resolve_class_attendanceid(stdClass $class): int {
    global $DB;

    if (!empty($class->attendancemoduleid)) {
        $attcm = $DB->get_record_sql(
            "SELECT cm.instance, m.name AS modulename
               FROM {course_modules} cm
               JOIN {modules} m ON m.id = cm.module
              WHERE cm.id = :cmid",
            ['cmid' => (int)$class->attendancemoduleid],
            IGNORE_MISSING
        );
        if ($attcm && (string)$attcm->modulename === 'attendance') {
            return (int)$attcm->instance;
        }
    }

    $mappedattid = (int)$DB->get_field_sql(
        "SELECT attendanceid
           FROM {gmk_bbb_attendance_relation}
          WHERE classid = :classid
            AND attendanceid > 0
       ORDER BY id DESC",
        ['classid' => (int)$class->id],
        IGNORE_MULTIPLE
    );
    if ($mappedattid > 0 && $DB->record_exists('attendance', ['id' => $mappedattid])) {
        return $mappedattid;
    }

    $mappedattcmid = (int)$DB->get_field_sql(
        "SELECT attendancemoduleid
           FROM {gmk_bbb_attendance_relation}
          WHERE classid = :classid
            AND attendancemoduleid > 0
       ORDER BY id DESC",
        ['classid' => (int)$class->id],
        IGNORE_MULTIPLE
    );
    if ($mappedattcmid > 0) {
        $attcm2 = $DB->get_record_sql(
            "SELECT cm.instance, m.name AS modulename
               FROM {course_modules} cm
               JOIN {modules} m ON m.id = cm.module
              WHERE cm.id = :cmid",
            ['cmid' => $mappedattcmid],
            IGNORE_MISSING
        );
        if ($attcm2 && (string)$attcm2->modulename === 'attendance') {
            return (int)$attcm2->instance;
        }
    }

    if (!empty($class->courseid)) {
        $attid = (int)$DB->get_field('attendance', 'id', ['course' => (int)$class->courseid], IGNORE_MULTIPLE);
        if ($attid > 0) {
            return $attid;
        }
    }

    if (!empty($class->corecourseid) && (int)$class->corecourseid !== (int)$class->courseid) {
        $attid = (int)$DB->get_field('attendance', 'id', ['course' => (int)$class->corecourseid], IGNORE_MULTIPLE);
        if ($attid > 0) {
            return $attid;
        }
    }

    return 0;
}

/**
 * Resolve ALL attendance session ids for a class (past + future/planned).
 * Used for PDF generation where we want the full schedule grid.
 *
 * @param stdClass $class
 * @return int[]
 */
function absd_get_class_all_session_ids(stdClass $class): array {
    global $DB;

    $nowts = PHP_INT_MAX; // include future sessions
    $window = absd_get_class_session_window($class, time());
    $attendanceid = absd_resolve_class_attendanceid($class);
    $sessionids = [];

    if ($attendanceid > 0) {
        $ids = $DB->get_fieldset_sql(
            "SELECT s.id
               FROM {attendance_sessions} s
              WHERE s.attendanceid = :attid
                AND (s.groupid = :groupid OR s.groupid = 0)
                AND s.sessdate >= :start
                AND s.sessdate <= :end
           ORDER BY s.sessdate ASC",
            [
                'attid'   => $attendanceid,
                'groupid' => (int)$class->groupid,
                'start'   => $window['start'],
                'end'     => $window['end'],
            ]
        );
        $sessionids = array_values(array_unique(array_merge($sessionids, array_map('intval', $ids))));
    }

    // Relation table (authoritative for mixed/legacy).
    $relsessionids = $DB->get_fieldset_select(
        'gmk_bbb_attendance_relation',
        'attendancesessionid',
        'classid = :classid AND attendancesessionid > 0',
        ['classid' => (int)$class->id]
    );
    $relsessionids = array_values(array_unique(array_filter(array_map('intval', $relsessionids))));
    if (!empty($relsessionids)) {
        list($sessinsql, $sessparams) = $DB->get_in_or_equal($relsessionids, SQL_PARAMS_NAMED, 'sidrel');
        $rowids = $DB->get_fieldset_sql(
            "SELECT s.id FROM {attendance_sessions} s WHERE s.id $sessinsql ORDER BY s.sessdate ASC",
            $sessparams
        );
        $sessionids = array_values(array_unique(array_merge($sessionids, array_map('intval', $rowids))));
    }

    sort($sessionids);
    return $sessionids;
}

/**
 * Past sessions of a class that count for absences (alerts, blocks, global
 * inactivation, the absence dashboard and the student's absence detail).
 *
 * Sessions on a day registered in gmk_holidays (global scope) are left out: a
 * day without classes for the whole institution (public holiday, or an
 * emergency such as the 2026-10-09 earthquake that cancelled the classes of
 * 2026-10-10) must not add absences, even when the automatic attendance process
 * already marked everybody absent. The attendance records themselves are kept.
 *
 * @param stdClass $class
 * @param int $nowts
 * @return int[]
 */
function absd_get_class_past_session_ids(stdClass $class, int $nowts): array {
    global $DB;
    $ids = absd_get_class_past_session_ids_all($class, $nowts);
    if (empty($ids)) {
        return $ids;
    }
    static $holidays = null;
    if ($holidays === null) {
        $holidays = \local_grupomakro_core\local\scheduler_settings::get_holiday_dateset();
    }
    if (empty($holidays)) {
        return $ids;
    }
    list($insql, $params) = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED, 'hol');
    $dates = $DB->get_records_sql_menu("SELECT id, sessdate FROM {attendance_sessions} WHERE id $insql", $params);
    return array_values(array_filter($ids, function ($id) use ($dates, $holidays) {
        return !isset($dates[$id]) || !isset($holidays[date('Y-m-d', (int)$dates[$id])]);
    }));
}

/**
 * Seconds after a session ends before it counts for absences. A session still
 * in progress must never count: a student who has not marked yet would get an
 * absence in the middle of class (the BBB reconcile marks virtual students
 * ~10 min after the meeting ends and mod_attendance's automark runs later).
 */
const ABSD_SESSION_SETTLE_SECONDS = 3600;

/**
 * Resolve past attendance session ids for a class (robust mode): sessions that
 * ended at least ABSD_SESSION_SETTLE_SECONDS before $nowts.
 *
 * @param stdClass $class
 * @param int $nowts
 * @return int[]
 */
function absd_get_class_past_session_ids_all(stdClass $class, int $nowts): array {
    global $DB;

    $window = absd_get_class_session_window($class, $nowts);
    // Compare session END + settle time against "now" (was: session START).
    $nowts = $nowts - ABSD_SESSION_SETTLE_SECONDS;
    $attendanceid = absd_resolve_class_attendanceid($class);
    $sessionids = [];

    if ($attendanceid > 0) {
        $strictids = $DB->get_fieldset_sql(
            "SELECT s.id
               FROM {attendance_sessions} s
              WHERE s.attendanceid = :attid
                AND (s.groupid = :groupid OR s.groupid = 0)
                AND COALESCE(s.is_revalida, 0) = 0
                AND s.sessdate >= :start
                AND s.sessdate <= :end
                AND s.sessdate + s.duration < :nowts
           ORDER BY s.sessdate ASC",
            [
                'attid'   => $attendanceid,
                'groupid' => (int)$class->groupid,
                'start'   => $window['start'],
                'end'     => $window['end'],
                'nowts'   => $nowts,
            ]
        );
        $sessionids = array_values(array_unique(array_merge($sessionids, array_map('intval', $strictids))));
    }

    $relsessionids = $DB->get_fieldset_select(
        'gmk_bbb_attendance_relation',
        'attendancesessionid',
        'classid = :classid AND attendancesessionid > 0',
        ['classid' => (int)$class->id]
    );
    $relsessionids = array_values(array_unique(array_filter(array_map('intval', $relsessionids))));
    if (!empty($relsessionids)) {
        list($sessinsql, $sessparams) = $DB->get_in_or_equal($relsessionids, SQL_PARAMS_NAMED, 'sidrel');
        $rowids = $DB->get_fieldset_sql(
            "SELECT s.id
               FROM {attendance_sessions} s
              WHERE s.id $sessinsql
                AND COALESCE(s.is_revalida, 0) = 0
                AND s.sessdate + s.duration < :nowts
           ORDER BY s.sessdate ASC",
            array_merge($sessparams, ['nowts' => $nowts])
        );
        $sessionids = array_values(array_unique(array_merge($sessionids, array_map('intval', $rowids))));
    }

    if (!empty($sessionids)) {
        sort($sessionids);
        return $sessionids;
    }

    if ($attendanceid > 0) {
        $fallbackids = $DB->get_fieldset_sql(
            "SELECT s.id
               FROM {attendance_sessions} s
              WHERE s.attendanceid = :attid
                AND (s.groupid = :groupid OR s.groupid = 0)
                AND COALESCE(s.is_revalida, 0) = 0
                AND s.sessdate >= :start
                AND s.sessdate <= :end
                AND s.sessdate + s.duration < :nowts
           ORDER BY s.sessdate ASC",
            [
                'attid'   => $attendanceid,
                'groupid' => (int)$class->groupid,
                'start'   => $window['start'],
                'end'     => $window['end'],
                'nowts'   => $nowts,
            ]
        );
        $fallbackids = array_values(array_unique(array_map('intval', $fallbackids)));
        if (!empty($fallbackids)) {
            sort($fallbackids);
            return $fallbackids;
        }
    }

    return [];
}

/**
 * Removes users holding a teaching role from a class roster.
 *
 * The class instructor plus anyone with teacher/editingteacher in the class
 * course: they can sit in the class group but must never be counted or graded
 * as students.
 *
 * @param int[]         $userids
 * @param stdClass|null $class    Record with instructorid / corecourseid / courseid.
 * @return int[]
 */
function absd_strip_class_teachers(array $userids, $class): array {
    global $DB;

    if (empty($userids) || empty($class)) {
        return $userids;
    }

    $exclude = [];
    if (!empty($class->instructorid)) {
        $exclude[(int)$class->instructorid] = true;
    }

    $coursectxid = (int)($class->corecourseid ?: $class->courseid);
    if ($coursectxid > 0) {
        list($insql, $params) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'tu');
        $params['ctxcourse']   = CONTEXT_COURSE;
        $params['coursectxid'] = $coursectxid;
        $teachers = $DB->get_fieldset_sql(
            "SELECT DISTINCT ra.userid
               FROM {role_assignments} ra
               JOIN {role} r      ON r.id = ra.roleid
               JOIN {context} ctx ON ctx.id = ra.contextid
              WHERE ra.userid $insql
                AND ctx.contextlevel = :ctxcourse
                AND ctx.instanceid = :coursectxid
                AND r.shortname IN ('teacher', 'editingteacher')",
            $params
        );
        foreach ($teachers as $t) {
            $exclude[(int)$t] = true;
        }
    }

    if (empty($exclude)) {
        return $userids;
    }

    return array_values(array_filter($userids, static function ($uid) use ($exclude) {
        return !isset($exclude[(int)$uid]);
    }));
}

/**
 * Returns the student user ids that make up a class roster.
 *
 * Union of the two ways a student can belong to a class, because neither one
 * alone is complete:
 *
 *  - Group membership, which is what the teacher dashboard student tab lists
 *    and what the attendance activity is scoped to. On its own it misses
 *    students whose group row was never created.
 *  - gmk_course_progre rows for the class with status = 2 (Cursando), the
 *    previous sole source. On its own it silently dropped real students when
 *    the row already carried a closing status (4 aprobada / 5 reprobada), when
 *    the row for the subject still pointed at an earlier class, or when the
 *    student attends the regular class but is enrolled through the MODULO
 *    class, so the row lives on that other classid.
 *
 * Taking the union means the roster can only grow, never lose someone who used
 * to be listed. Teachers are stripped out afterwards.
 *
 * @param int $classid
 * @return int[]
 */
function absd_get_class_enrolled_userids(int $classid): array {
    global $DB;

    $class = $DB->get_record(
        'gmk_class',
        ['id' => $classid],
        'id, groupid, instructorid, corecourseid, courseid',
        IGNORE_MISSING
    );

    $groupids = [];
    if ($class && !empty($class->groupid)) {
        $groupids = $DB->get_fieldset_sql(
            "SELECT DISTINCT gm.userid
               FROM {groups_members} gm
               JOIN {user} u ON u.id = gm.userid
              WHERE gm.groupid = :groupid
                AND u.deleted = 0",
            ['groupid' => (int)$class->groupid]
        );
    }

    $progreids = $DB->get_fieldset_sql(
        "SELECT DISTINCT cp.userid
           FROM {gmk_course_progre} cp
           JOIN {user} u ON u.id = cp.userid
          WHERE cp.classid = :classid
            AND cp.status = 2
            AND u.deleted = 0",
        ['classid' => $classid]
    );

    $userids = array_values(array_unique(array_filter(array_map(
        'intval',
        array_merge($groupids, $progreids)
    ))));

    if (empty($userids)) {
        return [];
    }

    $userids = absd_strip_class_teachers($userids, $class);
    sort($userids);

    return $userids;
}

/**
 * QR scans refused because the student was in arrears, per student and session.
 *
 * An absence in a session listed here is one the student tried to avoid: they
 * scanned the QR and the bridge refused it for mora (gmk_qr_mora_attempt).
 *
 * @param int[] $sessionids
 * @param int[] $userids  Empty = every student.
 * @return array<int,array<int,array{first:int,count:int}>> [userid][sessionid]
 */
function absd_get_mora_attempts(array $sessionids, array $userids = []): array {
    global $DB;
    if (empty($sessionids)) {
        return [];
    }
    $dbman = $DB->get_manager();
    if (!$dbman->table_exists('gmk_qr_mora_attempt')) {
        return [];
    }
    list($sinsql, $params) = $DB->get_in_or_equal(array_values($sessionids), SQL_PARAMS_NAMED, 'qms');
    $where = "sessionid $sinsql";
    if (!empty($userids)) {
        list($uinsql, $uparams) = $DB->get_in_or_equal(array_values($userids), SQL_PARAMS_NAMED, 'qmu');
        $where .= " AND userid $uinsql";
        $params += $uparams;
    }
    $map = [];
    $rs = $DB->get_recordset_sql(
        "SELECT userid, sessionid, MIN(timecreated) AS firstat, COUNT(1) AS attempts
           FROM {gmk_qr_mora_attempt}
          WHERE $where
       GROUP BY userid, sessionid", $params);
    foreach ($rs as $r) {
        $map[(int)$r->userid][(int)$r->sessionid] = ['first' => (int)$r->firstat, 'count' => (int)$r->attempts];
    }
    $rs->close();
    return $map;
}

/**
 * Absences (no record, or a status worth 0) in sessions where the student's QR
 * scan was refused for mora, per student.
 *
 * @param int[] $sessionids
 * @param int[] $userids
 * @return array<int,int> [userid => count]
 */
function absd_count_mora_absences(array $sessionids, array $userids): array {
    global $DB;
    $attempts = absd_get_mora_attempts($sessionids, $userids);
    if (empty($attempts)) {
        return [];
    }
    $present = [];
    list($sinsql, $params) = $DB->get_in_or_equal(array_values($sessionids), SQL_PARAMS_NAMED, 'cms');
    list($uinsql, $uparams) = $DB->get_in_or_equal(array_keys($attempts), SQL_PARAMS_NAMED, 'cmu');
    $rs = $DB->get_recordset_sql(
        "SELECT l.id, l.studentid, l.sessionid
           FROM {attendance_log} l
           JOIN (SELECT studentid, sessionid, MAX(id) AS maxid
                   FROM {attendance_log}
                  WHERE sessionid $sinsql AND studentid $uinsql
               GROUP BY studentid, sessionid) mx ON mx.maxid = l.id
           JOIN {attendance_statuses} ast ON ast.id = l.statusid
          WHERE ast.grade > 0", $params + $uparams);
    foreach ($rs as $r) {
        $present[(int)$r->studentid][(int)$r->sessionid] = true;
    }
    $rs->close();
    $counts = [];
    foreach ($attempts as $uid => $sessions) {
        foreach ($sessions as $sid => $unused) {
            if (empty($present[$uid][$sid])) {
                $counts[$uid] = ($counts[$uid] ?? 0) + 1;
            }
        }
    }
    return $counts;
}

/**
 * Filters session ids to sessions where attendance was actually taken.
 *
 * @param int[] $sessionids
 * @return int[]
 */
function absd_get_taken_session_ids(array $sessionids): array {
    global $DB;
    if (empty($sessionids)) {
        return [];
    }

    list($sessinsql, $sessparams) = $DB->get_in_or_equal($sessionids, SQL_PARAMS_NAMED, 'tsess');
    $taken = [];

    $withlogs = $DB->get_fieldset_sql(
        "SELECT DISTINCT l.sessionid
           FROM {attendance_log} l
          WHERE l.sessionid $sessinsql",
        $sessparams
    );
    foreach ($withlogs as $sid) {
        $sid = (int)$sid;
        if ($sid > 0) $taken[$sid] = $sid;
    }

    try {
        $lasttaken = $DB->get_fieldset_sql(
            "SELECT s.id
               FROM {attendance_sessions} s
              WHERE s.id $sessinsql
                AND COALESCE(s.is_revalida, 0) = 0
                AND COALESCE(s.lasttaken, 0) > 0",
            $sessparams
        );
        foreach ($lasttaken as $sid) {
            $sid = (int)$sid;
            if ($sid > 0) $taken[$sid] = $sid;
        }
    } catch (Exception $e) {
        // Compatibility fallback for schemas without lasttaken column.
    }

    $out = array_values($taken);
    sort($out);
    return $out;
}

/**
 * Returns per-student absence counters from attendance logs.
 *
 * @param int[] $sessionids  Sessions where attendance was taken.
 * @param int[] $userids
 * @return array<int,int>  studentid => absences
 */
function absd_get_student_absences(array $sessionids, array $userids): array {
    global $DB;
    if (empty($sessionids) || empty($userids)) {
        return [];
    }

    list($sessinsql, $sessparams) = $DB->get_in_or_equal($sessionids, SQL_PARAMS_NAMED, 'sess');
    list($uinsql, $uinparams)     = $DB->get_in_or_equal($userids,   SQL_PARAMS_NAMED, 'usr');
    $params        = array_merge($sessparams, $uinparams);
    $totalsessions = count($sessionids);

    $sql = "SELECT l.studentid, COUNT(1) AS presentcount
              FROM {attendance_log} l
              JOIN (
                    SELECT studentid, sessionid, MAX(id) AS maxid
                      FROM {attendance_log}
                     WHERE sessionid $sessinsql
                       AND studentid $uinsql
                   GROUP BY studentid, sessionid
                ) ll ON ll.maxid = l.id
         LEFT JOIN {attendance_statuses} ast ON ast.id = l.statusid
             WHERE COALESCE(ast.grade, 0) > 0
           GROUP BY l.studentid";

    $presentbyuser = [];
    $rs = $DB->get_recordset_sql($sql, $params);
    foreach ($rs as $row) {
        $presentbyuser[(int)$row->studentid] = (int)$row->presentcount;
    }
    $rs->close();

    // "N retrasos = una falta". Se resuelve la clase a partir de las sesiones
    // recibidas (todas pertenecen a la misma actividad de asistencia), y la
    // regla solo suma faltas en las clases a las que alcanza por fecha.
    // locallib se carga aquí (no en la cabecera del archivo) para no arrastrar
    // todo el módulo en cada include de este helper; es idempotente y locallib
    // no incluye a su vez este archivo, así que no hay ciclo.
    require_once($GLOBALS['CFG']->dirroot . '/local/grupomakro_core/locallib.php');
    $extrabyuser = [];
    $firstsession = reset($sessionids);
    $attendanceid = (int)$DB->get_field('attendance_sessions', 'attendanceid', ['id' => (int)$firstsession]);
    if ($attendanceid > 0) {
        $cmid = $DB->get_field_sql(
            "SELECT cm.id FROM {course_modules} cm
               JOIN {modules} m ON m.id = cm.module AND m.name = :mod
              WHERE cm.instance = :inst",
            ['mod' => 'attendance', 'inst' => $attendanceid],
            IGNORE_MULTIPLE
        );
        $classid = $cmid ? (int)$DB->get_field('gmk_class', 'id', ['attendancemoduleid' => (int)$cmid], IGNORE_MULTIPLE) : 0;
        if ($classid > 0 && \gmk_late_rule_applies($classid)) {
            $lates = \gmk_count_lates_by_user($attendanceid, $userids);
            foreach ($lates as $luid => $lcount) {
                $extrabyuser[(int)$luid] = \gmk_late_rule_extra_absences($classid, (int)$lcount);
            }
        }
    }

    $map = [];
    foreach ($userids as $uid) {
        $uid     = (int)$uid;
        $present = $presentbyuser[$uid] ?? 0;
        $present = max(0, $present - (int)($extrabyuser[$uid] ?? 0));
        $map[$uid] = max(0, $totalsessions - $present);
    }
    return $map;
}

/**
 * "sábado 15/08/2026, 13:00" in the institution's time zone, whatever the
 * language of the current user (the cron that sends the alerts runs in English).
 *
 * @param int $ts
 * @return string
 */
function absd_format_session_date(int $ts): string {
    $days = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
    $dt = new DateTime('@' . $ts);
    $dt->setTimezone(core_date::get_server_timezone_object());
    return $days[(int)$dt->format('w')] . ' ' . $dt->format('d/m/Y, H:i');
}

/**
 * The absences behind a student's count in a class: the same sessions that
 * absd_recompute_user_class_state() counts (past, taken, not on a holiday)
 * where the student's latest record is not a present status, or has no record.
 * Late arrivals that the "N retrasos = una falta" rule turns into absences are
 * returned apart, as they have no date of their own.
 *
 * @param stdClass $class gmk_class record.
 * @param int $userid
 * @return array{dates: array<int, array{sessionid:int, sessdate:int, label:string, status:string}>, late_extra:int, late_count:int}
 */
function absd_get_user_class_absence_details(stdClass $class, int $userid): array {
    global $DB;
    $out = ['dates' => [], 'late_extra' => 0, 'late_count' => 0];
    $taken = absd_get_taken_session_ids(absd_get_class_past_session_ids($class, time()));
    if (empty($taken)) {
        return $out;
    }
    list($insql, $params) = $DB->get_in_or_equal($taken, SQL_PARAMS_NAMED, 'uad');
    $sessions = $DB->get_records_sql(
        "SELECT s.id, s.sessdate FROM {attendance_sessions} s WHERE s.id $insql ORDER BY s.sessdate ASC", $params);
    $logs = $DB->get_records_sql(
        "SELECT l.sessionid, COALESCE(ast.grade, 0) AS grade, COALESCE(ast.description, '') AS statusdesc
           FROM {attendance_log} l
           JOIN (SELECT sessionid, MAX(id) AS maxid
                   FROM {attendance_log}
                  WHERE studentid = :uid AND sessionid $insql
               GROUP BY sessionid) mx ON mx.maxid = l.id
      LEFT JOIN {attendance_statuses} ast ON ast.id = l.statusid",
        $params + ['uid' => $userid]);
    foreach ($sessions as $s) {
        $log = $logs[(int)$s->id] ?? null;
        if ($log && (float)$log->grade > 0) {
            continue;
        }
        $out['dates'][] = [
            'sessionid' => (int)$s->id,
            'sessdate'  => (int)$s->sessdate,
            'label'     => absd_format_session_date((int)$s->sessdate),
            'status'    => $log ? trim((string)$log->statusdesc) : 'Sin registro',
        ];
    }

    require_once($GLOBALS['CFG']->dirroot . '/local/grupomakro_core/locallib.php');
    if (\gmk_late_rule_applies((int)$class->id)) {
        $attendanceid = (int)$DB->get_field('attendance_sessions', 'attendanceid', ['id' => (int)reset($taken)]);
        $lates = $attendanceid > 0 ? \gmk_count_lates_by_user($attendanceid, [$userid]) : [];
        $out['late_count'] = (int)($lates[$userid] ?? 0);
        $out['late_extra'] = (int)\gmk_late_rule_extra_absences((int)$class->id, $out['late_count']);
    }
    return $out;
}

/**
 * Plain-text list of a student's absence dates in a class, for the alert
 * messages. Empty string when there is nothing to list.
 *
 * @param int $userid
 * @param int $classid
 * @return string
 */
function absd_absence_dates_text(int $userid, int $classid): string {
    global $DB;
    $class = $DB->get_record('gmk_class', ['id' => $classid]);
    if (!$class) {
        return '';
    }
    $details = absd_get_user_class_absence_details($class, $userid);
    $lines = array_map(function ($d) {
        return '- ' . $d['label'] . ' (' . $d['status'] . ')';
    }, $details['dates']);
    if ($details['late_extra'] > 0) {
        $lines[] = '- ' . $details['late_count'] . ' retrasos, que equivalen a ' . $details['late_extra']
            . ($details['late_extra'] === 1 ? ' inasistencia' : ' inasistencias');
    }
    return $lines ? "Fechas de tus inasistencias:\n" . implode("\n", $lines) : '';
}

/**
 * Returns per-student per-session attendance status.
 * Used by the PDF generator.
 *
 * @param int[] $sessionids
 * @param int[] $userids
 * @return array<int, array<int, array{present:bool, has_log:bool}>>
 *         [userid][sessionid] => status
 */
function absd_get_student_session_matrix(array $sessionids, array $userids): array {
    global $DB;
    if (empty($sessionids) || empty($userids)) {
        return [];
    }

    list($sessinsql, $sessparams) = $DB->get_in_or_equal($sessionids, SQL_PARAMS_NAMED, 'mat_sess');
    list($uinsql, $uinparams)     = $DB->get_in_or_equal($userids,   SQL_PARAMS_NAMED, 'mat_usr');
    $params = array_merge($sessparams, $uinparams);

    $sql = "SELECT l.studentid, l.sessionid, COALESCE(ast.grade, 0) AS grade,
                   COALESCE(ast.acronym, '') AS acronym,
                   COALESCE(ast.description, '') AS description
              FROM {attendance_log} l
              JOIN (
                    SELECT studentid, sessionid, MAX(id) AS maxid
                      FROM {attendance_log}
                     WHERE sessionid $sessinsql
                       AND studentid $uinsql
                   GROUP BY studentid, sessionid
                ) ll ON ll.maxid = l.id
         LEFT JOIN {attendance_statuses} ast ON ast.id = l.statusid";

    $matrix = [];
    $rs = $DB->get_recordset_sql($sql, $params);
    foreach ($rs as $row) {
        $uid = (int)$row->studentid;
        $sid = (int)$row->sessionid;
        // 'present' se conserva para los consumidores existentes (es un booleano
        // "cuenta como asistido": Retraso y Falta Justificada valen > 0 y por
        // tanto son present=true). Se añaden el acrónimo y la nota para que los
        // informes puedan DISTINGUIR P / R / FJ / FI en vez de colapsarlo todo a
        // presente/ausente, que ocultaba los retrasos por completo.
        $matrix[$uid][$sid] = [
            'present'     => ((float)$row->grade > 0),
            'has_log'     => true,
            'acronym'     => (string)($row->acronym ?? ''),
            'description' => (string)($row->description ?? ''),
            'grade'       => (float)$row->grade,
        ];
    }
    $rs->close();

    return $matrix;
}

/**
 * Apply the absence restriction to a single user.
 *
 * Updates:
 *  1. user_info_data studentstatus = 'Inactivo'
 *  2. local_learning_users.status = 'suspendido'
 *
 * The Moodle account is NOT suspended: a suspended account answers "invalid
 * login" and the student never learns why. The student keeps logging in and the
 * LXP shows the restriction page instead (absd_is_absence_restricted()); the
 * QR bridge refuses their scans and the course pages stay blocked per class.
 *
 * @param int $userid
 * @param int $studentstatus_fieldid  Field ID of the `studentstatus` custom profile field.
 * @return void
 */
function absd_mark_user_inactive(int $userid, int $studentstatus_fieldid): void {
    global $DB;

    // 1. Custom profile field studentstatus → 'Inactivo'.
    if ($studentstatus_fieldid > 0) {
        $existing = $DB->get_record('user_info_data', ['userid' => $userid, 'fieldid' => $studentstatus_fieldid]);
        if ($existing) {
            $DB->set_field('user_info_data', 'data', 'Inactivo', ['id' => $existing->id]);
        } else {
            $rec = new stdClass();
            $rec->userid   = $userid;
            $rec->fieldid  = $studentstatus_fieldid;
            $rec->data     = 'Inactivo';
            $rec->dataformat = 0;
            $DB->insert_record('user_info_data', $rec);
        }
    }

    // A plan that is active now is no longer suspended by its contract (it was reactivated by another path).
    if ($contractplans = absd_contract_suspended_plans($userid)) {
        absd_set_contract_suspended_plans($userid, array_diff($contractplans,
            $DB->get_fieldset_select('local_learning_users', 'learningplanid', "userid = ? AND status = 'activo'", [$userid])));
    }

    // 2. Academic status → 'suspendido' for all learning plan enrollments.
    $DB->set_field('local_learning_users', 'status', 'suspendido', ['userid' => $userid]);
}

/**
 * Learning plans of the student suspended because their contract is suspended in Odoo (enroll_student, 'suspender').
 *
 * @param int $userid
 * @return int[]
 */
function absd_contract_suspended_plans(int $userid): array {
    global $DB;
    $value = $DB->get_field('user_preferences', 'value', ['userid' => $userid, 'name' => 'local_grupomakro_contrato_suspendido']);
    return array_values(array_filter(array_map('intval', explode(',', (string)$value))));
}

/**
 * @param int $userid
 * @param int[] $planids
 */
function absd_set_contract_suspended_plans(int $userid, array $planids): void {
    $planids = array_unique(array_filter(array_map('intval', $planids)));
    if ($planids) {
        set_user_preference('local_grupomakro_contrato_suspendido', implode(',', $planids), $userid);
    } else {
        unset_user_preference('local_grupomakro_contrato_suspendido', $userid);
    }
}

/**
 * Whether the student is under the global absence restriction: their last
 * global action in the absence history is 'global_inactive' (applied by the
 * staged check) and no 'global_reactivate' came after it.
 *
 * @param int $userid
 * @return bool
 */
function absd_is_absence_restricted(int $userid): bool {
    global $DB;
    $last = $DB->get_field_sql(
        "SELECT action FROM {gmk_class_absence_history}
          WHERE userid = :u AND classid = 0 AND action IN ('global_inactive', 'global_reactivate')
       ORDER BY id DESC",
        ['u' => $userid], IGNORE_MULTIPLE);
    return $last === 'global_inactive';
}

/**
 * Lift the global absence restriction of one student when its reason is gone:
 * they again have a cursando class that is not blocked. Same rule the staged
 * check applies nightly; called on demand too (refresh_absence_state), so a
 * justification lifts the restriction without waiting for the next run.
 *
 * @param int $userid
 * @return bool True when the restriction was lifted.
 */
function absd_lift_absence_restriction_if_due(int $userid): bool {
    global $DB;
    if (!absd_is_blocking_enabled() || !absd_is_absence_restricted($userid)) {
        return false;
    }
    $global = absd_check_global_inactivity($userid);
    if (empty($global['has_open_class'])) {
        return false;
    }
    $fieldid = (int)($DB->get_field('user_info_field', 'id', ['shortname' => 'studentstatus']) ?: 0);
    absd_mark_user_active($userid, $fieldid);
    absd_log_history($userid, 0, 0, 0, 'global_reactivate', 'auto: has a cursando class that is not blocked');
    return true;
}

/**
 * Tell the student, inside the platform, that their access is restricted by
 * absences. Best-effort, like the other absence notifications.
 *
 * @param int $userid
 * @param int $blockedcount
 * @return void
 */
function absd_notify_absence_restriction(int $userid, int $blockedcount): void {
    try {
        $user = core_user::get_user($userid);
        if (!$user || $user->deleted) {
            return;
        }
        $subject = get_string('absence_restricted_subject', 'local_grupomakro_core');
        $body = get_string('absence_restricted_body', 'local_grupomakro_core', $blockedcount);
        $message = new \core\message\message();
        $message->component = 'local_grupomakro_core';
        $message->name = 'absence_block_alert';
        $message->userfrom = core_user::get_noreply_user();
        $message->userto = $user;
        $message->subject = $subject;
        $message->fullmessage = $body;
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = '<p>' . s($body) . '</p>';
        $message->smallmessage = $subject;
        $message->notification = 1;
        $message->contexturl = (new moodle_url('/'))->out(false);
        $message->contexturlname = get_string('course');
        message_send($message);
    } catch (Throwable $e) {
        mtrace('absence restriction notification failed: ' . $e->getMessage());
    }
}

/**
 * Reverse the three-field inactivation for a single user.
 * Only restores learning-plan rows that were set to 'suspendido'; other
 * statuses (retirado, aplazado, desertor…) are left untouched.
 *
 * @param int $userid
 * @param int $studentstatus_fieldid  Field ID of the `studentstatus` custom profile field.
 * @return void
 */
function absd_mark_user_active(int $userid, int $studentstatus_fieldid): void {
    global $DB;

    // 1. Unsuspend Moodle account.
    $DB->set_field('user', 'suspended', 0, ['id' => $userid]);

    // 2. Custom profile field studentstatus → 'Activo'.
    if ($studentstatus_fieldid > 0) {
        $existing = $DB->get_record('user_info_data', ['userid' => $userid, 'fieldid' => $studentstatus_fieldid]);
        if ($existing) {
            $DB->set_field('user_info_data', 'data', 'Activo', ['id' => $existing->id]);
        } else {
            $rec = new stdClass();
            $rec->userid     = $userid;
            $rec->fieldid    = $studentstatus_fieldid;
            $rec->data       = 'Activo';
            $rec->dataformat = 0;
            $DB->insert_record('user_info_data', $rec);
        }
    }

    // 3. Restore only the entries the absence-check suspended: the plans whose contract is suspended in Odoo stay as they are.
    $params = ['uid' => $userid];
    $notin = '';
    if ($contractplans = absd_contract_suspended_plans($userid)) {
        list($notin, $inparams) = $DB->get_in_or_equal($contractplans, SQL_PARAMS_NAMED, 'cp', false);
        $notin = "AND learningplanid $notin";
        $params += $inparams;
    }
    $DB->execute(
        "UPDATE {local_learning_users} SET status = 'activo' WHERE userid = :uid AND status = 'suspendido' $notin",
        $params
    );
}

/**
 * Check if a user has an absence exemption (either global or for a specific class).
 *
 * @param int $userid
 * @param int $classid  Pass 0 to check only global exemption.
 * @return bool
 */
function absd_is_user_exempt(int $userid, int $classid = 0): bool {
    $val = get_config('local_grupomakro_core', 'absence_exempt_' . $userid);
    if ($val === false || $val === '') {
        return false;
    }
    // 'all' = global exemption.
    if (trim($val) === 'all') {
        return true;
    }
    // JSON array of class ids.
    $classes = json_decode($val, true);
    if (!is_array($classes)) {
        return false;
    }
    if (in_array('all', $classes, true)) {
        return true;
    }
    if ($classid > 0 && in_array($classid, $classes, false)) {
        return true;
    }
    return false;
}

/**
 * Toggle absence exemption for a user (optionally scoped to a class).
 * If classid = 0 toggles the global ('all') exemption.
 *
 * @param int $userid
 * @param int $classid  0 = global
 * @return bool  New exemption state.
 */
function absd_toggle_user_exempt(int $userid, int $classid = 0): bool {
    $val = get_config('local_grupomakro_core', 'absence_exempt_' . $userid);
    $classes = [];
    if ($val !== false && $val !== '') {
        if (trim($val) === 'all') {
            $classes = ['all'];
        } else {
            $decoded = json_decode($val, true);
            if (is_array($decoded)) {
                $classes = $decoded;
            }
        }
    }

    $key = $classid > 0 ? $classid : 'all';
    $pos = array_search($key, $classes, false);
    if ($pos !== false) {
        // Remove exemption.
        array_splice($classes, $pos, 1);
        $exempt = false;
    } else {
        // Add exemption.
        $classes[] = $key;
        $exempt = true;
    }

    if (empty($classes)) {
        unset_config('absence_exempt_' . $userid, 'local_grupomakro_core');
    } else {
        set_config('absence_exempt_' . $userid, json_encode(array_values($classes)), 'local_grupomakro_core');
    }

    return $exempt;
}

/**
 * Adds an exemption entry to the per-user absence_exempt config without
 * touching the existing entries. Used by the bulk-exempt migration so we
 * can preserve any class-scoped exemptions the admin may have set
 * manually.
 *
 * @param int $userid
 * @param string|null $reason Optional audit detail.
 * @return bool True when the exemption was newly added.
 */
function absd_mark_user_globally_exempt(int $userid, ?string $reason = null): bool {
    $configname = 'absence_exempt_' . $userid;
    $val = get_config('local_grupomakro_core', $configname);
    $classes = [];
    if ($val !== false && $val !== '') {
        if (trim($val) === 'all') {
            // Already globally exempt.
            return false;
        }
        $decoded = json_decode($val, true);
        if (is_array($decoded)) {
            $classes = $decoded;
        }
    }
    $classes[] = 'all';
    set_config($configname, json_encode(array_values(array_unique($classes))), 'local_grupomakro_core');
    absd_log_history($userid, 0, 0, 0, 'bulk_exempt_legacy', $reason);
    return true;
}

/**
 * Removes all absence_exempt_<userid> config entries. Used at the start of
 * a new academic period to clear the bulk-exempt seed.
 *
 * @return int Number of entries removed.
 */
function absd_clear_all_period_exemptions(): int {
    global $DB;
    $count = 0;
    $rs = $DB->get_recordset_select(
        'config_plugins',
        "plugin = ? AND name LIKE ?",
        ['local_grupomakro_core', 'absence_exempt_%'],
        'id ASC'
    );
    $ids = [];
    foreach ($rs as $r) {
        $ids[] = (int)$r->id;
    }
    $rs->close();
    if (!empty($ids)) {
        [$insql, $inparams] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED, 'cex');
        $DB->delete_records_select('config_plugins', "id $insql", $inparams);
        $count = count($ids);
    }
    return $count;
}

/**
 * Run the full absence-inactivation check across all active classes.
 * Returns a summary array.
 *
 * @return array{processed:int, marked_inactive:int, skipped_exempt:int, errors:string[]}
 */
function absd_run_absence_inactivation_check(): array {
    global $DB;

    $summary = [
        'processed'         => 0,
        'marked_inactive'   => 0,
        'skipped_exempt'    => 0,
        'skipped_financial' => 0,
        'reactivated'       => 0,
        'classes_processed' => 0,
        'errors'            => [],
    ];
    $reactivated_uids = []; // track cross-class to avoid double-counting
    $nowts = time();
    $threshold = absd_get_block_threshold();

    // Studentstatus field id.
    $studentstatus_fieldid = (int)($DB->get_field('user_info_field', 'id', ['shortname' => 'studentstatus']) ?: 0);

    // All active classes.
    $classes = $DB->get_records_sql(
        "SELECT id, courseid, corecourseid, groupid, attendancemoduleid, initdate, enddate
           FROM {gmk_class}
          WHERE approved = 1 AND closed = 0 AND enddate > :now",
        ['now' => $nowts]
    );

    // Pass 1 — build per-user × per-class cursando picture:
    //   userid => [classid => absence_count, ...]
    // The inactivation decision is "inactivate iff the user has >= threshold
    // absences in EVERY one of their cursando classes" — that's the rule the
    // dashboard / cron were supposed to enforce. The previous per-class loop
    // mis-applied it: inactivating on the first class that hit the threshold,
    // even when the user's other classes were still well attended.
    $userclassabs  = []; // [uid][cid] => int
    $userclassids  = []; // [uid] => [cid => cid]
    $classenrolled = []; // [cid] => [uid => uid]  (for suspended / financial pre-fetch)

    foreach ($classes as $class) {
        $cid = (int)$class->id;
        try {
            $pastsessionids  = absd_get_class_past_session_ids($class, $nowts);
            $takensessionids = absd_get_taken_session_ids($pastsessionids);
            if (empty($takensessionids)) {
                continue;
            }
            $enrolleduserids = absd_get_class_enrolled_userids($cid);
            if (empty($enrolleduserids)) {
                continue;
            }
            $summary['classes_processed']++;

            $studentabs = absd_get_student_absences($takensessionids, $enrolleduserids);
            foreach ($enrolleduserids as $uid) {
                $uid = (int)$uid;
                $userclassids[$uid][$cid] = $cid;
                $userclassabs[$uid][$cid] = (int)($studentabs[$uid] ?? 0);
                $classenrolled[$cid][$uid] = $uid;
            }
        } catch (Throwable $e) {
            $summary['errors'][] = "Clase {$cid}: " . $e->getMessage();
        }
    }

    if (empty($userclassids)) {
        return $summary;
    }

    // Pre-fetch financial status and suspended flag for every user we touched.
    $alluids = array_keys($userclassids);
    [$all_insql, $all_params] = $DB->get_in_or_equal($alluids, SQL_PARAMS_NAMED, 'absuid');

    $financial_map = [];
    foreach ($DB->get_records_sql(
        "SELECT userid, status FROM {gmk_financial_status} WHERE userid $all_insql",
        $all_params
    ) as $_fr) {
        $financial_map[(int)$_fr->userid] = (string)$_fr->status;
    }

    $suspended_uids = [];
    foreach ($DB->get_records_sql(
        "SELECT id FROM {user} WHERE suspended = 1 AND id $all_insql",
        $all_params
    ) as $_ur) {
        $suspended_uids[(int)$_ur->id] = true;
    }

    // Pass 2 — per-user decisions.
    foreach ($userclassids as $uid => $cidmap) {
        $uid = (int)$uid;
        $fin_status = $financial_map[$uid] ?? 'none';
        $is_financially_current = ($fin_status === 'al_dia' || $fin_status === 'becado');

        // Reactivate first: if the student is currently suspended and is now
        // financially current, lift the global inactivation immediately and
        // skip the absence-based pass for this user in this run.
        if ($is_financially_current
                && !empty($suspended_uids[$uid])
                && !isset($reactivated_uids[$uid])) {
            absd_mark_user_active($uid, $studentstatus_fieldid);
            $reactivated_uids[$uid] = true;
            $summary['reactivated']++;
            unset($suspended_uids[$uid]);
            // Continue: a reactivated student should NOT also be re-inactivated
            // by the absence branch on this same pass.
            continue;
        }

        // Count how many of the user's cursando classes hit the threshold.
        // Global exemption ('all') bypasses the entire inactivation check.
        $totalclasses = count($cidmap);
        if ($totalclasses <= 0) {
            continue;
        }
        if (absd_is_user_exempt($uid, 0)) {
            $summary['skipped_exempt']++;
            continue;
        }
        if ($is_financially_current) {
            $summary['skipped_financial']++;
            continue;
        }

        $overthreshold = 0;
        foreach ($cidmap as $cid => $_ignore) {
            if (($userclassabs[$uid][$cid] ?? 0) >= $threshold) {
                $overthreshold++;
            }
        }
        // Strict all-classes rule: user is inactivated only when EVERY cursando
        // class has at least $threshold absences.
        if ($overthreshold < $totalclasses) {
            continue;
        }

        $summary['processed']++;

        // Verify the user record still exists before writing.
        if (!$DB->record_exists('user', ['id' => $uid, 'deleted' => 0])) {
            continue;
        }

        absd_mark_user_inactive($uid, $studentstatus_fieldid);
        $summary['marked_inactive']++;
    }

    return $summary;
}

// ── Staged absence alert system (per-class) ───────────────────────────────────

/**
 * Returns the threshold that defines the global "inactive" outcome.
 * Default 3 absences; can be tuned via plugin config.
 *
 * @return int
 */
function absd_get_block_threshold(): int {
    $val = (int)get_config('local_grupomakro_core', 'absence_block_threshold');
    return $val >= 1 ? $val : 3;
}

/**
 * Whether the staged alert system is enabled. Defaults to off so that the
 * existing 3-absence auto-suspend behaviour remains in effect until the
 * feature flag is flipped on.
 *
 * @return bool
 */
function absd_is_staged_alerts_enabled(): bool {
    return (bool)get_config('local_grupomakro_core', 'enable_absence_alerts');
}

/**
 * Whether the per-class block action is enabled. This is a sub-setting of
 * enable_absence_alerts: when alerts are off, blocking is also off. The
 * soft-launch flow keeps this off so a mid-period deploy never blocks
 * students who already had 3+ absences before the rollout.
 *
 * @return bool
 */
function absd_is_blocking_enabled(): bool {
    if (!absd_is_staged_alerts_enabled()) {
        return false;
    }
    return (bool)get_config('local_grupomakro_core', 'enable_absence_blocking');
}

/**
 * Append a row to the absence history audit log.
 *
 * @param int $userid
 * @param int $classid
 * @param int $countafter
 * @param int $levelafter
 * @param string $action
 * @param string|null $details
 * @return void
 */
function absd_log_history(int $userid, int $classid, int $countafter, int $levelafter, string $action, ?string $details = null): void {
    global $DB;
    $rec = new stdClass();
    $rec->userid      = $userid;
    $rec->classid     = $classid;
    $rec->sessionid   = 0;
    $rec->count_after = $countafter;
    $rec->level_after = $levelafter;
    $rec->action      = $action;
    $rec->details     = $details;
    $rec->timecreated = time();
    $DB->insert_record('gmk_class_absence_history', $rec);
}

/**
 * Resolve the current (or next) alert level for a given absence count.
 *  0 = none, 1 = info shown, 2 = warning popup, 3 = blocked.
 *
 * The intermediate levels are relative to the configured threshold: the
 * warning popup always fires on the last absence before the block, and any
 * earlier absence shows the informational notice. Hard-coding them to 1 and 2
 * only worked while the threshold was 3 — with a threshold of 5 a student on
 * 3 or 4 absences fell back to level 0 and got no warning at all, right when
 * they most needed it.
 *
 * With threshold 3 this returns exactly what the previous version did
 * (1 -> 1, 2 -> 2, 3+ -> 3).
 *
 * @param int $absences
 * @return int
 */
function absd_level_for_count(int $absences): int {
    $threshold = absd_get_block_threshold();
    if ($absences >= $threshold) {
        return 3;
    }
    if ($absences <= 0) {
        return 0;
    }
    // Last absence before the block (threshold 3 -> 2, threshold 5 -> 4).
    if ($absences >= $threshold - 1) {
        return 2;
    }
    return 1;
}

/**
 * Returns the SQL fragment + params to restrict absence alerts to the
 * whitelist configured in `local_grupomakro_core/absence_alert_planids`.
 *
 * - Empty config = no restriction (alert for all plans) -> returns
 *   ['sql' => '1=1', 'params' => []].
 * - Whitelist populated = only classes whose gmk_class.learningplanid is
 *   in the list will trigger alerts. Use this in summary, refresh,
 *   global-inactivity and recompute queries.
 *
 * @return array{sql:string, params:array}
 */
function absd_get_alert_plan_filter_sql(): array {
    global $DB;
    $raw = (string)get_config('local_grupomakro_core', 'absence_alert_planids');
    if (trim($raw) === '') {
        return ['sql' => '1=1', 'params' => []];
    }
    $ids = [];
    foreach (explode(',', $raw) as $piece) {
        $v = (int)trim($piece);
        if ($v > 0) {
            $ids[$v] = $v;
        }
    }
    if (empty($ids)) {
        return ['sql' => '1=1', 'params' => []];
    }
    [$insql, $inparams] = $DB->get_in_or_equal(array_values($ids), SQL_PARAMS_NAMED, 'alertpl');
    return [
        'sql'    => "gc.learningplanid $insql",
        'params' => $inparams,
    ];
}

/**
 * Returns the canonical Moodle course id for a gmk_class row.
 *
 * gmk_class has TWO course fields:
 *   - courseid      : historically a template/legacy course (may point to
 *                     a deleted or reused course).
 *   - corecourseid  : the actual academic Moodle course that always
 *                     matches the class.name subject.
 *
 * Throughout the absence system (and across most of the plugin) we treat
 * `corecourseid` as the source of truth. This helper returns the first
 * non-null/non-zero value between the two so that:
 *   - When corecourseid is set (normal case), we use it.
 *   - When corecourseid is NULL (legacy classes), we fall back to courseid.
 *
 * The display SQL queries use `COALESCE(gc.corecourseid, gc.courseid)` for
 * the course JOIN; the persisted state.courseid should match that same
 * logic so the value stored in gmk_class_absence_state stays consistent
 * with what the LXP will resolve when joining back.
 *
 * @param stdClass $class Object with at least courseid and corecourseid fields.
 * @return int
 */
function absd_get_canonical_course_id(stdClass $class): int {
    $core = isset($class->corecourseid) ? (int)$class->corecourseid : 0;
    if ($core > 0) {
        return $core;
    }
    $fallback = isset($class->courseid) ? (int)$class->courseid : 0;
    return $fallback > 0 ? $fallback : 0;
}

/**
 * Returns true when the user is currently enrolled in the class with an
 * active progress status (1 = cursando, 2 = ?, 3 = ?). This is the
 * canonical predicate for "should this student see absence alerts for
 * this class?". Centralised here so every code path uses the same
 * definition.
 *
 * @param int $userid
 * @param int $classid
 * @return bool
 */
function absd_is_user_enrolled_in_class(int $userid, int $classid): bool {
    global $DB;
    if ($userid <= 0 || $classid <= 0) {
        return false;
    }
    return $DB->record_exists_select(
        'gmk_course_progre',
        'userid = ? AND classid = ? AND status = 2',
        [$userid, $classid]
    );
}

/**
 * POLICY: el bloqueo por inasistencia es GLOBAL, no por-clase. Devuelve true
 * solo si el estudiante tiene nivel de alerta 3 (3+ inasistencias) en TODAS sus
 * clases activas (mismo conjunto que absd_check_global_inactivity). Para la
 * clase que se está recomputando se usa el nivel recién calculado; para las
 * demás, el alert_level ya persistido en gmk_class_absence_state.
 *
 * @param int $userid
 * @param int $currentclassid  Clase que se recomputa ahora.
 * @param int $currentlevel    Nivel recién calculado para esa clase (0..3).
 * @return bool  true si TODAS las clases activas están en nivel 3.
 */
function absd_all_active_classes_at_block_level(int $userid, int $currentclassid, int $currentlevel): bool {
    global $DB;
    $planfilter = absd_get_alert_plan_filter_sql();
    $rows = $DB->get_records_sql(
        "SELECT gcp.classid, COALESCE(st.alert_level, 0) AS alert_level
           FROM {gmk_course_progre} gcp
           JOIN {gmk_class} gc ON gc.id = gcp.classid
      LEFT JOIN {gmk_class_absence_state} st ON st.classid = gcp.classid AND st.userid = gcp.userid
          WHERE gcp.userid = :uid
            AND gcp.status = 2
            AND gc.approved = 1
            AND gc.closed = 0
            AND gc.enddate > :now
            AND {$planfilter['sql']}",
        array_merge(['uid' => $userid, 'now' => time()], $planfilter['params'])
    );
    if (empty($rows)) {
        return false;
    }
    foreach ($rows as $r) {
        $level = ((int)$r->classid === $currentclassid) ? $currentlevel : (int)$r->alert_level;
        if ($level < 3) {
            return false; // al menos una clase activa NO está en nivel 3 → no bloquear.
        }
    }
    return true;
}

/**
 * Recompute the absence state for a single (class, user) pair. Updates
 * gmk_class_absence_state with the latest count, level, last_session_id,
 * blocked_at, unblocked_at and dismissal timestamps. Also keeps the
 * gmk_course_progre.blocked_by_absence flag in sync when blocking is
 * enabled. Returns the transitions that occurred so callers can dispatch
 * notifications.
 *
 * Handles every direction of level transition correctly:
 *  - 0/1/2 → 3: block applied (gmk_course_progre set if blocking enabled)
 *  - 3 → 0/1/2: block lifted (gmk_course_progre cleared if blocking enabled)
 *  - 0 → 1, 1 → 2, 2 → 0/1: alert level changes (transitions info/warning)
 *  - any level drop resets info_dismissed_at and warning_dismissed_at so
 *    the student re-sees the alert if the count climbs back up.
 *
 * When the user is not currently enrolled in the class (status = 2
 * "Cursando" in gmk_course_progre), any pre-existing absence_state row
 * is purged (best-effort cleanup) and a no-transition result is returned.
 *
 * @param stdClass $class  Object with fields id, courseid, corecourseid, groupid, attendancemoduleid, initdate, enddate.
 * @param int $userid
 * @return array{
 *   previous_level:int,
 *   current_level:int,
 *   previous_count:int,
 *   current_count:int,
 *   transitions:array<int,string>,
 *   was_blocked:bool
 * }
 */
function absd_recompute_user_class_state(stdClass $class, int $userid): array {
    global $DB;
    $nowts = time();
    $empty = [
        'previous_level' => 0,
        'current_level'  => 0,
        'previous_count' => 0,
        'current_count'  => 0,
        'transitions'    => [],
        'was_blocked'    => false,
    ];

    if (!absd_is_user_enrolled_in_class($userid, (int)$class->id)) {
        $existing = $DB->get_record('gmk_class_absence_state', [
            'userid'  => $userid,
            'classid' => (int)$class->id,
        ]);
        if ($existing) {
            $DB->delete_records('gmk_class_absence_state', ['id' => $existing->id]);
            absd_log_history(
                $userid,
                (int)$class->id,
                (int)$existing->absence_count,
                (int)$existing->alert_level,
                'purged_not_enrolled'
            );
        }
        return $empty;
    }

    $pastsessionids  = absd_get_class_past_session_ids($class, $nowts);
    $takensessionids = absd_get_taken_session_ids($pastsessionids);

    $count = 0;
    $lastsessionid = 0;
    if (!empty($takensessionids)) {
        $absMap = absd_get_student_absences($takensessionids, [$userid]);
        $count = (int)($absMap[$userid] ?? 0);
        $lastsessionid = !empty($takensessionids) ? (int)end($takensessionids) : 0;
    }

    $currentlevel = absd_level_for_count($count);

    $existing = $DB->get_record('gmk_class_absence_state', [
        'userid'  => $userid,
        'classid' => (int)$class->id,
    ]);

    $previouslevel = $existing ? (int)$existing->alert_level : 0;
    $previouscount = $existing ? (int)$existing->absence_count : 0;

    // --- Compute blocked_at / unblocked_at / block_reason ---
    $blocked_at   = $existing ? (int)$existing->blocked_at   : 0;
    $unblocked_at = $existing ? (int)$existing->unblocked_at : 0;
    $block_reason = $existing ? (string)$existing->block_reason : '';

    $transitions = [];
    // POLICY: el bloqueo por inasistencia es GLOBAL, no por-clase. Una clase
    // solo se bloquea cuando el estudiante tiene nivel 3 (3+ inasistencias) en
    // TODAS sus clases activas. Llegar a nivel 3 en una sola asignatura deja la
    // clase en nivel 3 (aviso) pero NO la bloquea. (Ver absd_all_active_classes_at_block_level.)
    $shouldBlock = ($currentlevel === 3)
        && absd_all_active_classes_at_block_level($userid, (int)$class->id, $currentlevel);
    if ($shouldBlock) {
        // Escalation to (or stays at) block.
        if ($blocked_at === 0 || $unblocked_at !== 0) {
            // Was never blocked, or was previously unblocked: re-apply block now.
            $blocked_at   = $nowts;
            $unblocked_at = 0;
            $block_reason = 'attendance_threshold_reached_all_classes';
            if (!in_array('block', $transitions, true)) {
                $transitions[] = 'block';
            }
        }
    } else {
        // Not blocked: either below level 3, OR at level 3 but the student is
        // not at level 3 in ALL active classes (global rule not met).
        if ($blocked_at !== 0 && $unblocked_at === 0) {
            // Was blocked and is now unblocked (count dropped or attendance corrected).
            $unblocked_at = $nowts;
            $block_reason = 'attendance_corrected';
            if (!in_array('unblock', $transitions, true)) {
                $transitions[] = 'unblock';
            }
        }
    }

    // Also emit info/warning escalation transitions for level changes
    // 0→1, 1→2 (and downgrades, although those are silent in the UI).
    if ($previouslevel !== $currentlevel) {
        if ($currentlevel > $previouslevel) {
            for ($l = max(1, $previouslevel + 1); $l <= $currentlevel; $l++) {
                if ($l === 1 && !in_array('info', $transitions, true))    { $transitions[] = 'info'; }
                if ($l === 2 && !in_array('warning', $transitions, true)) { $transitions[] = 'warning'; }
            }
        } elseif ($currentlevel === 0 && $previouslevel > 0) {
            // Silent de-escalation all the way back to zero - no UI alert change.
        }
    }

    $isblockednow = ($blocked_at !== 0 && $unblocked_at === 0);

    // --- Keep gmk_course_progre in sync with the state row (only when
    // blocking is enabled; the soft-launch flag suppresses the side-effect).
    // We write on every recompute (not just on transitions) so that turning
    // enable_absence_blocking on after a soft-launch period doesn't leave
    // previously-blocked students without the gmk_course_progre flag set.
    if (absd_is_blocking_enabled()) {
        if ($isblockednow) {
            $DB->set_field('gmk_course_progre', 'blocked_by_absence', 1,    ['userid' => $userid, 'classid' => (int)$class->id]);
            $DB->set_field('gmk_course_progre', 'blocked_by_absence_at', $blocked_at, ['userid' => $userid, 'classid' => (int)$class->id]);
        } else {
            // Not blocked in this class: clear the flag even without an
            // 'unblock' transition, so a flag carried over from an earlier
            // class (or left by any other path) heals on the next recompute.
            $DB->set_field_select('gmk_course_progre', 'blocked_by_absence_at', 0,
                'userid = :u AND classid = :c AND blocked_by_absence = 1',
                ['u' => $userid, 'c' => (int)$class->id]);
            $DB->set_field_select('gmk_course_progre', 'blocked_by_absence', 0,
                'userid = :u AND classid = :c AND blocked_by_absence = 1',
                ['u' => $userid, 'c' => (int)$class->id]);
        }
    }

    // --- Compute dismissal flags ---
    // Reset whenever the level changes in either direction, so the student
    // re-sees the alert if the count climbs back up after a correction.
    if ($existing && $currentlevel !== $previouslevel) {
        $info_dismissed_at    = 0;
        $warning_dismissed_at = 0;
    } else {
        $info_dismissed_at    = $existing ? (int)$existing->info_dismissed_at    : 0;
        $warning_dismissed_at = $existing ? (int)$existing->warning_dismissed_at : 0;
    }

    // --- Persist state row ---
    $rec = new stdClass();
    $rec->userid             = $userid;
    $rec->classid            = (int)$class->id;
    // Canonical course id: prefer corecourseid (the actual academic Moodle
    // course) over class.courseid (which can point to a template/legacy
    // course). This keeps the persisted state.courseid consistent with the
    // COALESCE(gc.corecourseid, gc.courseid) logic in the SELECT queries.
    $rec->courseid           = absd_get_canonical_course_id($class);
    $rec->absence_count      = $count;
    $rec->last_session_id    = $lastsessionid;
    $rec->last_calculated    = $nowts;
    $rec->alert_level        = $currentlevel;
    $rec->info_dismissed_at  = $info_dismissed_at;
    $rec->warning_dismissed_at = $warning_dismissed_at;
    $rec->blocked_at         = $blocked_at;
    $rec->unblocked_at       = $unblocked_at;
    $rec->block_reason       = $block_reason;
    $rec->usermodified       = $userid;
    $rec->timemodified       = $nowts;

    if ($existing) {
        $rec->id = $existing->id;
        $DB->update_record('gmk_class_absence_state', $rec);
    } else {
        $rec->timecreated = $nowts;
        $DB->insert_record('gmk_class_absence_state', $rec);
    }

    // --- Audit transitions ---
    foreach ($transitions as $t) {
        absd_log_history($userid, (int)$class->id, $count, $currentlevel, $t);
    }

    return [
        'previous_level' => $previouslevel,
        'current_level'  => $currentlevel,
        'previous_count' => $previouscount,
        'current_count'  => $count,
        'transitions'    => $transitions,
        'was_blocked'    => $isblockednow,
    ];
}

/**
 * Apply a class-level access block. Marks the gmk_class_absence_state row,
 * sets the gmk_course_progre flag, and writes a history entry.
 *
 * When absd_is_blocking_enabled() is false (soft-launch / alerts-only mode)
 * the function is a no-op: the per-class block is not applied and no rows
 * are written. The function still returns so the cron pipeline is not
 * interrupted, and the recompute will keep emitting alert transitions
 * (info / warning) that drive the UI without affecting access.
 *
 * @param int $userid
 * @param int $classid
 * @param string $reason
 * @return void
 */
function absd_apply_class_block(int $userid, int $classid, string $reason = 'attendance_threshold'): void {
    global $DB;
    $nowts = time();

    if (!absd_is_blocking_enabled()) {
        // Soft-launch mode: emit a history row so the admin can see in the
        // audit log that the recompute would have applied a block.
        absd_log_history(
            $userid,
            $classid,
            0,
            3,
            'block_skipped_blocking_off',
            'absd_apply_class_block called with enable_absence_blocking=0'
        );
        return;
    }

    $state = $DB->get_record('gmk_class_absence_state', ['userid' => $userid, 'classid' => $classid]);
    if ($state) {
        $state->alert_level   = 3;
        $state->blocked_at    = $nowts;
        $state->unblocked_at  = 0;
        $state->block_reason  = $reason;
        $state->timemodified  = $nowts;
        $DB->update_record('gmk_class_absence_state', $state);
    }

    $DB->set_field('gmk_course_progre', 'blocked_by_absence', 1, ['userid' => $userid, 'classid' => $classid]);
    $DB->set_field('gmk_course_progre', 'blocked_by_absence_at', $nowts, ['userid' => $userid, 'classid' => $classid]);

    absd_log_history($userid, $classid, (int)($state->absence_count ?? 0), 3, 'block', $reason);
}

/**
 * Lift a class-level access block. Mirror of absd_apply_class_block.
 *
 * @param int $userid
 * @param int $classid
 * @param string $reason
 * @return void
 */
function absd_unblock_class_block(int $userid, int $classid, string $reason = 'manual_unblock'): void {
    global $DB;
    $nowts = time();

    $state = $DB->get_record('gmk_class_absence_state', ['userid' => $userid, 'classid' => $classid]);
    if ($state) {
        $state->unblocked_at = $nowts;
        $state->block_reason = $reason;
        $state->timemodified = $nowts;
        $DB->update_record('gmk_class_absence_state', $state);
    }

    $DB->set_field('gmk_course_progre', 'blocked_by_absence', 0, ['userid' => $userid, 'classid' => $classid]);
    $DB->set_field('gmk_course_progre', 'blocked_by_absence_at', 0, ['userid' => $userid, 'classid' => $classid]);

    absd_log_history($userid, $classid, (int)($state->absence_count ?? 0), (int)($state->alert_level ?? 0), 'unblock', $reason);
}

/**
 * Mark an alert as dismissed by the student (info or warning). Stores the
 * timestamp so we don't keep re-prompting them.
 *
 * @param int $userid
 * @param int $classid
 * @param int $level  1 = info, 2 = warning
 * @return void
 */
function absd_dismiss_user_alert(int $userid, int $classid, int $level): void {
    global $DB;
    if (!in_array($level, [1, 2], true)) {
        return;
    }
    $state = $DB->get_record('gmk_class_absence_state', ['userid' => $userid, 'classid' => $classid]);
    if (!$state) {
        return;
    }
    $nowts = time();
    $state->timemodified = $nowts;
    if ($level === 1) {
        $state->info_dismissed_at = $nowts;
    } else {
        $state->warning_dismissed_at = $nowts;
    }
    $DB->update_record('gmk_class_absence_state', $state);
    absd_log_history(
        $userid,
        $classid,
        (int)$state->absence_count,
        (int)$state->alert_level,
        $level === 1 ? 'dismiss_info' : 'dismiss_warning'
    );
}

/**
 * Send the appropriate Moodle messages for the given transition set.
 * Best-effort: failures are swallowed so they don't break the cron.
 *
 * Uses message_send() (the standard Moodle messaging API) so the configured
 * processors (popup, email, airnotifier) handle delivery according to each
 * user's notification preferences. Three message providers are declared in
 * db/messages.php so each transition type is independently togglable by
 * the user in their messaging preferences.
 *
 * @param int $userid
 * @param int $classid
 * @param string[] $transitions
 * @return void
 */
function absd_dispatch_alert_notifications(int $userid, int $classid, array $transitions): void {
    if (empty($transitions)) {
        return;
    }
    try {
        $user = core_user::get_user($userid);
        if (!$user || $user->deleted) {
            return;
        }
        $coursename = absd_get_class_display_name($classid);
        // The dates the student was absent, so they know which days to justify.
        $datestext = absd_absence_dates_text($userid, $classid);

        // Map transition token -> message provider / strings.
        $providermap = [
            'info'    => ['absence_info_alert',    'absence_info_subject',    'absence_info_body'],
            'warning' => ['absence_warning_alert', 'absence_warning_subject', 'absence_warning_body'],
            'block'   => ['absence_block_alert',   'absence_block_subject',   'absence_block_body'],
        ];

        foreach ($transitions as $t) {
            if (!isset($providermap[$t])) {
                continue;
            }
            [$provider, $subjectkey, $bodykey] = $providermap[$t];

            // Subject contains the course name (Moodle templating).
            $subject = get_string($subjectkey, 'local_grupomakro_core', $coursename);
            // Body uses the same templating key for consistency with the LXP.
            $bodyplain = get_string($bodykey, 'local_grupomakro_core', (object)['coursename' => $coursename]);
            $bodyhtml  = '<p>' . s($bodyplain) . '</p>';
            if ($datestext !== '') {
                $bodyplain .= "\n\n" . $datestext;
                $lines = explode("\n", $datestext);
                $title = array_shift($lines);
                $bodyhtml .= '<p><strong>' . s($title) . '</strong></p><ul>'
                    . implode('', array_map(function ($l) { return '<li>' . s(ltrim($l, '- ')) . '</li>'; }, $lines))
                    . '</ul>';
            }

            $message = new \core\message\message();
            $message->component = 'local_grupomakro_core';
            $message->name = $provider;
            $message->userfrom = core_user::get_noreply_user();
            $message->userto = $user;
            $message->subject = $subject;
            $message->fullmessage = $bodyplain;
            $message->fullmessageformat = FORMAT_PLAIN;
            $message->fullmessagehtml = $bodyhtml;
            $message->smallmessage = $subject;
            $message->notification = 1; // Force-popup + email per user preferences.
            $message->contexturl = (new moodle_url('/'))->out(false);
            $message->contexturlname = get_string('course');

            message_send($message);
        }
    } catch (Throwable $e) {
        mtrace('absence notification dispatch failed: ' . $e->getMessage());
    }
}

/**
 * Returns the human-readable name of a class for messaging purposes.
 *
 * @param int $classid
 * @return string
 */
function absd_get_class_display_name(int $classid): string {
    global $DB;
    $record = $DB->get_record_sql(
        "SELECT c.fullname
           FROM {gmk_class} gc
           JOIN {course}  c ON c.id = COALESCE(gc.corecourseid, gc.courseid)
          WHERE gc.id = :id",
        ['id' => $classid],
        IGNORE_MISSING
    );
    if ($record && !empty($record->fullname)) {
        return (string)$record->fullname;
    }
    $class = $DB->get_record('gmk_class', ['id' => $classid], 'name', IGNORE_MISSING);
    return $class ? (string)$class->name : ('class#' . $classid);
}

/**
 * Decide whether the student has any "cursando" (status 1) class that
 * is NOT blocked by absence. If none, the user is globally inactive.
 *
 * @param int $userid
 * @return array{has_open_class:bool, open_count:int, blocked_count:int}
 */
function absd_check_global_inactivity(int $userid): array {
    global $DB;
    $planfilter = absd_get_alert_plan_filter_sql();
    $row = $DB->get_record_sql(
        "SELECT
            SUM(CASE WHEN COALESCE(gcp.blocked_by_absence, 0) = 0 THEN 1 ELSE 0 END) AS open_count,
            SUM(CASE WHEN COALESCE(gcp.blocked_by_absence, 0) = 1 THEN 1 ELSE 0 END) AS blocked_count,
            COUNT(1) AS total
           FROM {gmk_course_progre} gcp
           JOIN {gmk_class} gc ON gc.id = gcp.classid
          WHERE gcp.userid = :uid
            AND gcp.status = 2
            AND gc.approved = 1
            AND gc.closed = 0
            AND gc.enddate > :now
            AND {$planfilter['sql']}",
        array_merge(['uid' => $userid, 'now' => time()], $planfilter['params'])
    );

    $open     = (int)($row->open_count ?? 0);
    $blocked  = (int)($row->blocked_count ?? 0);
    $total    = (int)($row->total ?? 0);

    return [
        'has_open_class' => $open > 0,
        'open_count'     => $open,
        'blocked_count'  => $blocked,
        'total'          => $total,
    ];
}

/**
 * Build the absence summary payload returned by the web service to the
 * student LXP. Includes per-class state, alert flags and the global
 * inactivity flag derived from absd_check_global_inactivity.
 *
 * @param int $userid
 * @return array{classes:array, is_globally_inactive:bool, has_any_blocked_class:bool}
 */
function absd_build_absence_summary(int $userid): array {
    global $DB;

    // INNER JOIN against the active enrollments so stale state rows for
    // classes the student is no longer taking (status not in 1,2,3) are
    // never returned to the LXP. This is the LXP-facing filter.
    // Plan-whitelist filter further excludes classes whose learningplan
    // isn't enabled for absence alerts (admin setting).
    //
    // Note: COALESCE(gc.corecourseid, gc.courseid) — we prefer corecourseid
    // because gmk_class.courseid is sometimes mis-assigned (e.g. reused
    // from a deleted template course), whereas corecourseid always points
    // to the real academic Moodle course.
    $planfilter = absd_get_alert_plan_filter_sql();
    $sql = "SELECT s.id, s.classid, s.courseid, s.absence_count, s.alert_level,
                   s.info_dismissed_at, s.warning_dismissed_at,
                   s.blocked_at, s.unblocked_at, s.block_reason, s.last_calculated,
                   COALESCE(c.fullname, gc.name) AS coursename,
                   gc.courseid AS classcourseid,
                   gc.corecourseid AS classcorecourseid
               FROM {gmk_class_absence_state} s
         INNER JOIN {gmk_course_progre} gcp
                 ON gcp.userid = s.userid
                AND gcp.classid = s.classid
                AND gcp.status = 2
         INNER JOIN {gmk_class} gc ON gc.id = s.classid
          LEFT JOIN {course}    c  ON c.id  = COALESCE(gc.corecourseid, gc.courseid)
              WHERE s.userid = :uid
                AND {$planfilter['sql']}
           ORDER BY s.alert_level DESC, COALESCE(c.fullname, gc.name) ASC";

    $rows = $DB->get_records_sql($sql, array_merge(['uid' => $userid], $planfilter['params']));
    $classes = [];
    $anyblocked = false;
    foreach ($rows as $r) {
        $blocked = !empty($r->blocked_at) && empty($r->unblocked_at);
        if ($blocked) {
            $anyblocked = true;
        }
        // Which days, so the student knows what to justify.
        $details = ['dates' => [], 'late_extra' => 0, 'late_count' => 0];
        if ((int)$r->absence_count > 0) {
            $classrec = $DB->get_record('gmk_class', ['id' => (int)$r->classid]);
            if ($classrec) {
                $details = absd_get_user_class_absence_details($classrec, $userid);
            }
        }
        $classes[] = [
            'classid'           => (int)$r->classid,
            'courseid'          => (int)($r->classcorecourseid ?: $r->classcourseid ?: $r->courseid),
            'coursename'        => (string)($r->coursename ?? ''),
            'absence_count'     => (int)$r->absence_count,
            'alert_level'       => (int)$r->alert_level,
            'info_dismissed'    => !empty($r->info_dismissed_at),
            'warning_dismissed' => !empty($r->warning_dismissed_at),
            'blocked'           => $blocked,
            'block_reason'      => (string)($r->block_reason ?? ''),
            'last_calculated'   => (int)$r->last_calculated,
            'absences'          => array_map(function ($d) {
                return ['sessdate' => $d['sessdate'], 'label' => $d['label'], 'status' => $d['status']];
            }, $details['dates']),
            'late_count'        => $details['late_count'],
            'late_absences'     => $details['late_extra'],
        ];
    }

    $global = absd_check_global_inactivity($userid);

    return [
        'classes'               => $classes,
        'is_globally_inactive'  => !$global['has_open_class'] && $global['total'] > 0,
        'has_any_blocked_class' => $anyblocked,
        'open_class_count'      => $global['open_count'],
        'blocked_class_count'   => $global['blocked_count'],
        'is_blocking_enabled'   => absd_is_blocking_enabled(),
        'is_absence_restricted' => absd_is_absence_restricted($userid),
    ];
}

/**
 * True when the feature flag is enabled AND the per-class block is in
 * effect. Used by access guards. When the blocking sub-flag is off (soft
 * launch) we report false even if the gmk_class_absence_state row says
 * blocked, so the access guard does not redirect.
 *
 * @param int $userid
 * @param int $classid
 * @return bool
 */
function absd_is_class_blocked(int $userid, int $classid): bool {
    global $DB;
    if (!absd_is_staged_alerts_enabled() || !absd_is_blocking_enabled()) {
        return false;
    }
    $row = $DB->get_record('gmk_class_absence_state', [
        'userid' => $userid, 'classid' => $classid,
    ]);
    if (!$row) {
        return false;
    }
    return (int)$row->alert_level === 3 && !empty($row->blocked_at) && empty($row->unblocked_at);
}

/**
 * Returns the absence payload for a single course based on the class(es)
 * that map to that course for the given user. Used by web services that
 * enrich course listings.
 *
 * @param int $userid
 * @param int $courseid
 * @return array{count:int, level:int, blocked:bool, classid:int, info_dismissed:bool, warning_dismissed:bool}|null
 */
function absd_get_course_absence_for_user(int $userid, int $courseid): ?array {
    global $DB;
    $planfilter = absd_get_alert_plan_filter_sql();
    $row = $DB->get_record_sql(
        "SELECT s.classid, s.absence_count, s.alert_level, s.blocked_at, s.unblocked_at,
                s.info_dismissed_at, s.warning_dismissed_at
           FROM {gmk_class_absence_state} s
     INNER JOIN {gmk_course_progre} gcp
             ON gcp.userid = s.userid
            AND gcp.classid = s.classid
            AND gcp.status = 2
           JOIN {gmk_class} gc ON gc.id = s.classid
          WHERE s.userid = :uid
            AND (gc.courseid = :cid OR gc.corecourseid = :cid2)
            AND {$planfilter['sql']}
       ORDER BY s.alert_level DESC, s.absence_count DESC
          LIMIT 1",
        array_merge(['uid' => $userid, 'cid' => $courseid, 'cid2' => $courseid], $planfilter['params'])
    );
    if (!$row) {
        return null;
    }
    $blocked = !empty($row->blocked_at) && empty($row->unblocked_at);
    // Soft-launch guard: don't surface a class as blocked to the LXP when
    // the blocking sub-flag is off. The state row may still have
    // blocked_at set if a previous deploy ran with the flag on; we
    // transparently mask it.
    if (!absd_is_blocking_enabled()) {
        $blocked = false;
    }
    return [
        'count'             => (int)$row->absence_count,
        'level'             => (int)$row->alert_level,
        'blocked'           => $blocked,
        'classid'           => (int)$row->classid,
        'info_dismissed'    => !empty($row->info_dismissed_at),
        'warning_dismissed' => !empty($row->warning_dismissed_at),
    ];
}

/**
 * Run the full absence check across all active classes using the staged
 * logic. Used by the cron job and the one-off migration script.
 *
 * @return array{
 *   classes_processed:int,
 *   users_processed:int,
 *   classes_blocked:int,
 *   users_globally_inactive:int,
 *   errors:string[]
 * }
 */
function absd_run_staged_absence_check(): array {
    global $DB;
    $summary = [
        'classes_processed'      => 0,
        'users_processed'        => 0,
        'classes_blocked'        => 0,
        'users_globally_inactive'=> 0,
        'errors'                 => [],
    ];
    $nowts = time();
    $studentstatus_fieldid = (int)($DB->get_field('user_info_field', 'id', ['shortname' => 'studentstatus']) ?: 0);

    // When the plan whitelist is populated, restrict the per-class
    // recompute loop to only those learning plans. When empty (default),
    // all plans are processed (backward-compatible).
    $planids = [];
    $rawplans = (string)get_config('local_grupomakro_core', 'absence_alert_planids');
    if (trim($rawplans) !== '') {
        foreach (explode(',', $rawplans) as $piece) {
            $v = (int)trim($piece);
            if ($v > 0) {
                $planids[$v] = $v;
            }
        }
    }
    $classparams = ['now' => $nowts];
    $whereplan   = '';
    if (!empty($planids)) {
        [$plansql, $planparams] = $DB->get_in_or_equal(array_values($planids), SQL_PARAMS_NAMED, 'cronpl');
        $whereplan    = ' AND learningplanid ' . $plansql;
        $classparams  = array_merge($classparams, $planparams);
    }
    $classes = $DB->get_records_sql(
        "SELECT id, courseid, corecourseid, groupid, attendancemoduleid, initdate, enddate, learningplanid
           FROM {gmk_class}
          WHERE approved = 1 AND closed = 0 AND enddate > :now
            $whereplan",
        $classparams
    );

    foreach ($classes as $class) {
        $cid = (int)$class->id;
        try {
            $enrolled = absd_get_class_enrolled_userids($cid);
            if (empty($enrolled)) {
                continue;
            }
            $summary['classes_processed']++;
            foreach ($enrolled as $uid) {
                $uid = (int)$uid;
                $summary['users_processed']++;
                $result = absd_recompute_user_class_state($class, $uid);
                if (in_array('block', $result['transitions'], true)) {
                    $reason = 'attendance_threshold_reached';
                    if (absd_is_user_exempt($uid, $cid)) {
                        $reason .= ' (override-exempt)';
                    } else {
                        absd_apply_class_block($uid, $cid, $reason);
                        $summary['classes_blocked']++;
                    }
                }
                if (!empty($result['transitions'])) {
                    absd_dispatch_alert_notifications($uid, $cid, $result['transitions']);
                }
            }
        } catch (Throwable $e) {
            $summary['errors'][] = "Clase {$cid}: " . $e->getMessage();
        }
    }

    // Global restriction roll-up: any user with no non-blocked cursando class
    // who is not already restricted gets the restriction applied (the account
    // stays active; see absd_mark_user_inactive()). Users suspended by hand or
    // by other processes are left alone. Gated on the blocking flag so that
    // during the soft-launch (alerts-only) phase nothing is applied.
    $candidates = [];
    if (absd_is_blocking_enabled()) {
        $planfilter = absd_get_alert_plan_filter_sql();
        $candidates = $DB->get_records_sql(
            "SELECT DISTINCT gcp.userid
               FROM {gmk_course_progre} gcp
               JOIN {gmk_class} gc ON gc.id = gcp.classid
          LEFT JOIN {user} u ON u.id = gcp.userid
              WHERE gcp.status = 2
                AND gc.approved = 1
                AND gc.closed = 0
                AND gc.enddate > :now
                AND {$planfilter['sql']}
                AND u.deleted = 0
                AND u.suspended = 0
                AND NOT EXISTS (
                    SELECT 1 FROM {gmk_class_absence_history} h
                     WHERE h.userid = gcp.userid AND h.classid = 0 AND h.action = 'global_inactive'
                       AND h.id = (SELECT MAX(h2.id) FROM {gmk_class_absence_history} h2
                                    WHERE h2.userid = gcp.userid AND h2.classid = 0
                                      AND h2.action IN ('global_inactive', 'global_reactivate')))",
            array_merge(['now' => $nowts], $planfilter['params'])
        );
    }

    foreach ($candidates as $c) {
        $uid = (int)$c->userid;
        $global = absd_check_global_inactivity($uid);
        if (!$global['has_open_class'] && $global['total'] > 0) {
            // Verify the user has at least one blocked class to justify the
            // global restriction (avoids tagging a user with zero classes).
            if ($global['blocked_count'] > 0) {
                absd_mark_user_inactive($uid, $studentstatus_fieldid);
                $summary['users_globally_inactive']++;
                absd_log_history($uid, 0, $global['blocked_count'], 3, 'global_inactive');
                absd_notify_absence_restriction($uid, (int)$global['blocked_count']);
            }
        }
    }

    // Lift a global restriction this process applied once its reason is gone:
    // the student again has a cursando class that is not blocked (absences
    // dropped, e.g. a justification or a day registered as a holiday). Mirrors
    // the manual unblock in absence_dashboard.php. Only users whose last global
    // action was 'global_inactive' are touched: suspensions made by hand or by
    // other processes stay as they are. Restricted accounts are no longer
    // suspended; older ones still are, and absd_mark_user_active() lifts both.
    $summary['users_globally_reactivated'] = 0;
    if (absd_is_blocking_enabled()) {
        $suspended = $DB->get_records_sql(
            "SELECT h.userid
               FROM {gmk_class_absence_history} h
               JOIN {user} u ON u.id = h.userid AND u.deleted = 0
              WHERE h.classid = 0
                AND h.id = (SELECT MAX(h2.id) FROM {gmk_class_absence_history} h2
                             WHERE h2.userid = h.userid AND h2.classid = 0
                               AND h2.action IN ('global_inactive', 'global_reactivate'))
                AND h.action = 'global_inactive'"
        );
        foreach ($suspended as $s) {
            if (absd_lift_absence_restriction_if_due((int)$s->userid)) {
                $summary['users_globally_reactivated']++;
            }
        }
    }

    return $summary;
}
