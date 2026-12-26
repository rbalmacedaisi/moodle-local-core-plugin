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
 * This is the main lib file for the plugin.
 *
 * @package    local_grupomakro_core
 * @copyright  2022 Solutto Consulting <dev@soluttoconsulting.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();

// This file is require_once'd from inside functions in a dozen places (ajax.php,
// absence_helpers.php, the scheduled tasks, several external classes). An
// included file inherits the SCOPE of whoever included it, so in those cases the
// $CFG below is not the global one unless the caller happened to declare it —
// which produced, on absence_dashboard.php:
//   Notice: Undefined variable: CFG ... locallib.php on line 26
//   Fatal error: require_once(): Failed opening required '/group/lib.php'
// Importing it here fixes every caller at once and is a no-op when this file is
// included at global scope, as the pages do.
global $CFG;

require_once($CFG->dirroot . '/group/lib.php');
require_once($CFG->dirroot . '/grade/lib.php');
require_once($CFG->dirroot . '/user/lib.php');
require_once($CFG->dirroot . '/calendar/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->dirroot . '/mod/attendance/locallib.php');
require_once($CFG->dirroot . '/vendor/autoload.php');
require_once($CFG->libdir . '/externallib.php');
require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/progress_manager.php');
require_once($CFG->dirroot . '/user/profile/lib.php');

if (!function_exists('gmk_log_strong')) {
    /**
     * Always-on logger that writes to PHP error_log regardless of debug flags.
     *
     * Use this for ERRORs and WARNINGs that must never be silent: failed BBB
     * creation, broken class/attendance linkage, data integrity violations.
     * The error_log entries show up in Apache error.log and CLI stderr and are
     * shipped to CloudWatch / Datadog, so on-call sees them without needing
     * GMK_DEBUG_LOG enabled.
     */
    function gmk_log_strong($level, $message) {
        $prefix = '[gmk:' . strtoupper((string)$level) . ']';
        @error_log($prefix . ' ' . $message);
    }
}

if (!function_exists('gmk_log')) {
    /**
     * Helper function to log debug messages to a local file.
     * No-op in production unless GMK_DEBUG_LOG is defined as truthy.
     * Define in config.php with `define('GMK_DEBUG_LOG', true);` for development.
     * @param string $message
     */
    function gmk_log($message) {
        if (!defined('GMK_DEBUG_LOG') || !GMK_DEBUG_LOG) {
            return;
        }
        $logfile = __DIR__ . '/gmk_debug.log';
        $timestamp = date('Y-m-d H:i:s');
        $formatted = "[$timestamp] $message\n";
        @file_put_contents($logfile, $formatted, FILE_APPEND);
    }
}

/**
 * Check if the given user is the main instructor or the support teacher of a class.
 *
 * The support teacher (gmk_class.supportinstructorid) was introduced alongside the
 * main instructor and shares all of its class-level capabilities (attendance grading,
 * BBB moderator, group membership, course editingteacher). Anywhere the codebase asks
 * "is this user the instructor of this class?", the answer should be YES for either
 * role. This helper centralises that check so we don't sprinkle the OR clause across
 * the codebase.
 *
 * @param stdClass|array $class gmk_class row (must have instructorid; supportinstructorid optional).
 * @param int $userid Moodle user id to test.
 * @return bool True if $userid matches either instructorid or supportinstructorid.
 */
function gmk_user_is_class_instructor_or_support($class, int $userid): bool {
    if ($userid <= 0 || !$class) {
        return false;
    }
    // Normalise first. The array fallback used to be written as
    //   $class->supportinstructorid ?? ($class['supportinstructorid'] ?? 0)
    // but ?? evaluates its right side whenever the left is null, so an OBJECT
    // whose supportinstructorid is NULL - 329 of the 330 rows in gmk_class -
    // fell through to the array access and died with "Cannot use object of type
    // stdClass as array". It also never worked for a real array, since
    // $array->instructorid is not an array read.
    $class = is_array($class) ? (object)$class : $class;

    // Compare as strings: Moodle's MoodleDatabaseMssql/Postgres drivers and
    // session manager populate $USER->id from VARCHAR columns and can leave
    // it as a string, while $DB->get_record('gmk_class', ...) returns the
    // smallint instructorid as a string too. Strict `===` would silently
    // reject a legitimate instructor and surface as "No es docente de esta
    // clase." even though the user IS the instructor. Cast both sides to
    // string so a string/int mismatch can never trigger that false negative.
    $main = (string)($class->instructorid ?? '');
    if ($main !== '' && (int)$main === (int)$userid) {
        return true;
    }
    $support = (string)($class->supportinstructorid ?? '');
    return $support !== '' && (int)$support === (int)$userid;
}

if (!function_exists('local_grupomakro_translate_financial_filter')) {
    /**
     * Helper: mapea los valores logicos del filtro financiero (los que la UI
     * de academicpanel envia al hacer click en las cards) a SQL ejecutable.
     *
     *   'all'         -> sin filtro (string vacio)
     *   'active'      -> 1=1 (universo activo, sin filtro financiero)
     *   'up_to_date'  -> fs.status IN ('al_dia', 'becado', 'convenio', 'contrato_especial',
     *                                  'bypass_financiero', 'periodo_gracia')
     *   'in_arrears'  -> fs.status = 'mora'
     *   'pending'     -> fs.id IS NULL OR fs.status IN ('sin_contrato_o_usuario', 'sincontrato')
     *   cualquier otro valor -> fs.status = :value (compatibilidad con filtro
     *                                              del dropdown existente)
     *
     * Devuelve un array con 2 elementos:
     *   [string|null $sqlClause, array $params]
     * Si $sqlClause es null, no hay filtro.
     *
     * Definida en locallib.php (namespace global) para que tanto el endpoint
     * de la tabla (get_student_info, en namespace local_grupomakro_core\external\student)
     * como las paginas de export (namespace global) puedan llamarla.
     */
    function local_grupomakro_translate_financial_filter(string $filter): array {
        $f = trim($filter);
        if ($f === '' || strtolower($f) === 'all') {
            return [null, []];
        }
        if ($f === 'active') {
            // 'active' = universo activo (clase vigente + status=activo),
            // sin filtro financiero. La card "Estudiantes Activos" usa esto.
            // Devolvemos 1=1 (no agrega filtro financiero) y dejamos que
            // el caller aplique el universo activo via $useActiveUniverse.
            return ['1=1', []];
        }
        if ($f === 'up_to_date') {
            // Incluye los aliases historicos de cada bucket para que el
            // filtro coincida exactamente con la suma de las cards
            // (get_financial_counts mapea contrato_especial -> convenio,
            // sincontrato -> sin_contrato, bypass_financiero y periodo_gracia
            // -> al_dia, etc). Deben mantenerse iguales a $statustobucket de
            // get_financial_counts::compute_counts().
            return [
                "fs.status IN ('al_dia', 'becado', 'convenio', 'contrato_especial', 'bypass_financiero', 'periodo_gracia')",
                [],
            ];
        }
        if ($f === 'in_arrears') {
            return [
                "fs.status = :financial_status",
                ['financial_status' => 'mora'],
            ];
        }
        if ($f === 'pending') {
            // Incluye el alias sincontrato (typo historico) ademas del
            // canonico sin_contrato_o_usuario.
            return [
                "(fs.id IS NULL OR fs.status IN ('sin_contrato_o_usuario', 'sincontrato'))",
                [],
            ];
        }
        return [
            "fs.status = :financial_status",
            ['financial_status' => $f],
        ];
    }
}

if (!function_exists('local_grupomakro_needs_active_universe')) {
    /**
     * Devuelve true si el filtro financiero debe disparar el universo activo
     * (misma logica que la tabla en get_student_info::execute_optimized):
     * cualquier valor no vacio y distinto de 'all'/'empty' activa el universo.
     *
     * @param string $financial_status Valor crudo enviado por la UI.
     * @return bool
     */
    function local_grupomakro_needs_active_universe(string $financial_status): bool {
        $f = trim($financial_status);
        if ($f === '' || strtolower($f) === 'all') {
            return false;
        }
        return true;
    }
}

if (!function_exists('local_grupomakro_active_universe_clause')) {
    /**
     * Devuelve el fragmento SQL (con placeholders nombrados) que aplica el
     * "universo activo" de la tabla de estudiantes:
     *
     *   1. El estudiante NO tiene ninguna fila en local_learning_users con
     *      status academico distinto de 'activo' (aplazado/retirado/etc).
     *   2. El estudiante SI esta matriculado (gmk_course_progre.status en
     *      1-3) en al menos una clase aprobada, no cerrada, y que NO sea
     *      un curso transversal (customfield shortname=tc).
     *
     * Misma logica que el activeUsers/totalResults de la tabla (ver
     * execute_optimized). Usa subqueries EXISTS para no requerir JOINs
     * adicionales en el FROM del caller.
     *
     * Devuelve [string $clause, array $params].
     */
    function local_grupomakro_active_universe_clause(): array {
        global $DB;

        $tc_fid = (int)($DB->get_field('customfield_field', 'id', ['shortname' => 'tc']) ?: 0);

        $params = ['lpu_chk_role' => 'student'];
        $tc_join_sql = '';
        $tc_where_sql = '';
        if ($tc_fid) {
            $params['tc_fid_chk'] = $tc_fid;
            $tc_join_sql = "LEFT JOIN {customfield_data} _tc_chk
                      ON _tc_chk.instanceid = gc_act.corecourseid
                     AND _tc_chk.fieldid = :tc_fid_chk
                     AND _tc_chk.value = '1'";
            $tc_where_sql = "AND _tc_chk.instanceid IS NULL";
        }

        // La clausula se devuelve SIN el "AND" inicial: el caller la concatena
        // con implode(' AND ', $conditions) en su WHERE.
        // u.deleted/u.suspended: igual que get_financial_counts (las tarjetas),
        // para que tabla, Excel y tarjetas cuenten exactamente las mismas personas.
        $clause = "u.deleted = 0 AND u.suspended = 0
            AND NOT EXISTS (
                SELECT 1 FROM {local_learning_users} lpu_chk
                 WHERE lpu_chk.userid = u.id
                   AND lpu_chk.userrolename = :lpu_chk_role
                   AND COALESCE(lpu_chk.status, 'activo') <> 'activo'
            )
            AND EXISTS (
                SELECT 1
                  FROM {gmk_course_progre} cp_act
                  JOIN {gmk_class} gc_act ON gc_act.id = cp_act.classid
                  $tc_join_sql
                 WHERE cp_act.userid = u.id
                   AND cp_act.status IN (1, 2, 3)
                   AND gc_act.approved = 1
                   AND gc_act.closed   = 0
                   $tc_where_sql
            )";

        return [$clause, $params];
    }
}

// ===========================================================================
// Planning-board edit lock (single-editor concurrency guard).
// Only one user may edit/publish a period's board at a time. State is stored in
// config_plugins (no schema change). A lock older than the TTL is stale and can
// be taken over. Server-side write guards make this non-bypassable, independent
// of the UI (incident 2026-07: concurrent editors + stale "Publicar Todo"
// overwriting each other's deletions, reschedules and rooms). See [[fix ...]].
// ===========================================================================
if (!function_exists('gmk_board_lock_ttl')) {
    function gmk_board_lock_ttl(): int {
        return 300; // 5 minutes. Client heartbeats every ~60s to keep it alive.
    }
}
if (!function_exists('gmk_board_lock_get')) {
    /** @return array{userid:int,name:string,time:int}|null */
    function gmk_board_lock_get(int $periodid): ?array {
        $raw = get_config('local_grupomakro_core', 'boardlock_' . $periodid);
        if ($raw === false || $raw === null || $raw === '') {
            return null;
        }
        $d = json_decode($raw, true);
        if (!is_array($d) || empty($d['userid'])) {
            return null;
        }
        return [
            'userid' => (int)$d['userid'],
            'name'   => (string)($d['name'] ?? ''),
            'time'   => (int)($d['time'] ?? 0),
        ];
    }
}
if (!function_exists('gmk_board_lock_active')) {
    function gmk_board_lock_active(?array $lock): bool {
        return $lock !== null && (time() - (int)$lock['time']) < gmk_board_lock_ttl();
    }
}
if (!function_exists('gmk_board_lock_acquire')) {
    /**
     * Acquire/renew the edit lock. Succeeds when the lock is free, expired, or already held by
     * $userid; fails only when another user holds an ACTIVE lock.
     * @return array{ok:bool,mine:bool,holder:array{userid:int,name:string,time:int}}
     */
    function gmk_board_lock_acquire(int $periodid, int $userid, string $name): array {
        $lock = gmk_board_lock_get($periodid);
        if (gmk_board_lock_active($lock) && (int)$lock['userid'] !== $userid) {
            return ['ok' => false, 'mine' => false, 'holder' => $lock];
        }
        $new = ['userid' => $userid, 'name' => $name, 'time' => time()];
        set_config('boardlock_' . $periodid, json_encode($new), 'local_grupomakro_core');
        return ['ok' => true, 'mine' => true, 'holder' => $new];
    }
}
if (!function_exists('gmk_board_lock_release')) {
    function gmk_board_lock_release(int $periodid, int $userid): void {
        $lock = gmk_board_lock_get($periodid);
        if ($lock !== null && (int)$lock['userid'] === $userid) {
            unset_config('boardlock_' . $periodid, 'local_grupomakro_core');
        }
    }
}
if (!function_exists('gmk_board_state_token')) {
    /**
     * Lightweight fingerprint of a period's published classes. Changes whenever any class of the
     * period is inserted, updated or deleted (count captures insert/delete; max timemodified
     * captures updates and the timestamp of the newest insert/update). Used by the board to detect
     * that another user or an out-of-band process modified the period, and offer a refresh.
     */
    function gmk_board_state_token(int $periodid): string {
        global $DB;
        $cnt = (int)$DB->count_records('gmk_class', ['periodid' => $periodid]);
        $maxmod = (int)$DB->get_field_sql(
            "SELECT COALESCE(MAX(timemodified), 0) FROM {gmk_class} WHERE periodid = ?",
            [$periodid]
        );
        return $cnt . ':' . $maxmod;
    }
}
if (!function_exists('gmk_board_lock_assert_writable')) {
    /**
     * Guard for any board write (save draft / publish). Auto-acquires or renews the lock when it is
     * free/expired/mine; throws when another user holds an active lock so the write is refused
     * before it can clobber their work.
     */
    function gmk_board_lock_assert_writable(int $periodid, int $userid, string $name): void {
        $res = gmk_board_lock_acquire($periodid, $userid, $name);
        if (empty($res['ok'])) {
            $holder = !empty($res['holder']['name']) ? $res['holder']['name'] : 'otro usuario';
            throw new \Exception(
                "El tablero de este periodo lo está editando {$holder}. "
                . "No se guardó nada; recarga la página cuando se libere para no pisar sus cambios."
            );
        }
    }
}

if (!function_exists('gmk_best_effort_db_commit')) {
    /**
     * Try to commit any pending DB transaction without throwing.
     * Useful when upstream code swallows exceptions after partial writes.
     */
    function gmk_best_effort_db_commit($context = '') {
        global $DB;
        try {
            $DB->execute('COMMIT');
            if ($context !== '') {
                gmk_log("INFO: best-effort COMMIT OK ($context)");
            }
            return true;
        } catch (Throwable $e) {
            if ($context !== '') {
                gmk_log("WARNING: best-effort COMMIT fallo ($context): " . $e->getMessage());
            }
            return false;
        }
    }
}

if (!function_exists('gmk_muc')) {
    /**
     * Tiny accessor for the plugin's MUC cache definitions. Centralised so we
     * never typo a name and so renaming the cache in db/caches.php is a one-line
     * change. Caches are intentionally short-TTL because enrolment, attendance
     * and reschedule operations can shift the data any moment.
     *
     * @param string $name One of the keys declared in db/caches.php.
     * @return cache_application
     */
    function gmk_muc(string $name) {
        static $cache = null;
        if ($cache === null) {
            $cache = cache::make('local_grupomakro_core', $name);
        }
        return $cache;
    }
}

if (!function_exists('gmk_muc_factories')) {
    /**
     * Return a fresh cache_application per name. Use only when you need to
     * bypass the static cache (e.g. unit tests that swap config).
     *
     * @param string $name
     * @return cache_application
     */
    function gmk_muc_factories(string $name) {
        return cache::make('local_grupomakro_core', $name);
    }
}

if (!function_exists('gmk_invalidate_schedule_caches')) {
    /**
     * Invalidates the caches that actually serve schedule data, after a session mutation.
     *
     * Two MUC caches hold rendered schedule data for up to 120 seconds:
     *   - teacher_calendar_events: the enriched calendar payload behind schedules.php and the
     *     teacher dashboard calendar. Its keys embed the visible date range of each viewer, so the
     *     entries touching a given class cannot be enumerated: the whole cache is purged (once per
     *     request, since a purge is global anyway).
     *   - teacher_dashboard: keyed by uid_<userid>_d_<Ymd>, so it is invalidated per affected user
     *     (class instructor, group members and site admins) rather than purged wholesale, because
     *     rebuilding it is expensive for teachers with many classes.
     *
     * Before this existed, rescheduling/deleting/copying a session left both views showing stale
     * data until the TTL expired. The old invalidation targeted gmkclass_enriched / gmkbbbatrel,
     * which no code reads (their only accessor, gmk_muc(), is unused), so it had no effect.
     *
     * @param int|null $classid Class whose participants must be invalidated. When empty, only the
     *                          calendar cache is purged.
     */
    function gmk_invalidate_schedule_caches($classid = null): void {
        global $DB;

        if (!class_exists('\cache')) {
            return;
        }

        static $calendarpurged = false;

        try {
            if (!$calendarpurged) {
                \cache::make('local_grupomakro_core', 'teacher_calendar_events')->purge();
                $calendarpurged = true;
            }

            $userids = [];
            $classid = (int)$classid;
            if ($classid > 0) {
                $class = $DB->get_record('gmk_class', ['id' => $classid], 'id,instructorid,supportinstructorid,groupid');
                if ($class) {
                    if (!empty($class->instructorid)) {
                        $userids[(int)$class->instructorid] = (int)$class->instructorid;
                    }
                    // Support teacher (if any) gets the same dashboard / calendar
                    // refresh treatment as the main instructor — they need to see
                    // (and stop seeing) this class in their own widgets.
                    if (!empty($class->supportinstructorid)) {
                        $userids[(int)$class->supportinstructorid] = (int)$class->supportinstructorid;
                    }
                    if (!empty($class->groupid)) {
                        $members = $DB->get_records('groups_members', ['groupid' => (int)$class->groupid], '', 'id,userid');
                        foreach ($members as $gm) {
                            $userids[(int)$gm->userid] = (int)$gm->userid;
                        }
                    }
                }
            }
            // Admin dashboards aggregate every class, so they go stale on any class change.
            foreach (explode(',', (string)get_config('moodle', 'siteadmins')) as $adminid) {
                $adminid = (int)trim($adminid);
                if ($adminid > 0) {
                    $userids[$adminid] = $adminid;
                }
            }

            if (!empty($userids)) {
                $dashboard = \cache::make('local_grupomakro_core', 'teacher_dashboard');
                $day = date('Ymd');
                foreach ($userids as $uid) {
                    $dashboard->delete('uid_' . $uid . '_d_' . $day);
                }
            }

            gmk_log('INFO: gmk_invalidate_schedule_caches class=' . $classid
                . ' dashboards=' . count($userids));
        } catch (\Throwable $e) {
            gmk_log('WARNING: gmk_invalidate_schedule_caches fallo: ' . $e->getMessage());
        }
    }
}

if (!function_exists('gmk_get_user_passed_course_map_fast')) {
    /**
     * Fast pass/fail map by course using grade_items/grade_grades directly.
     * Avoids gradebook tree traversal (grade_category::get_children) used by grade_get_course_grade().
     *
     * @param int $userid
     * @param array $courseids
     * @param float $passgrade
     * @return array<int,bool> courseid => passed
     */
    function gmk_get_user_passed_course_map_fast(int $userid, array $courseids, float $passgrade = 70.0): array {
        global $DB;

        $cleanids = [];
        foreach ($courseids as $cid) {
            $cid = (int)$cid;
            if ($cid > 0) {
                $cleanids[$cid] = $cid;
            }
        }
        $cleanids = array_values($cleanids);
        if (empty($cleanids)) {
            return [];
        }

        list($insql, $inparams) = $DB->get_in_or_equal($cleanids, SQL_PARAMS_NAMED, 'cid');
        $sql = "SELECT gi.courseid,
                       MAX(COALESCE(gg.finalgrade, gg.rawgrade)) AS gradeval
                  FROM {grade_items} gi
             LEFT JOIN {grade_grades} gg
                    ON gg.itemid = gi.id
                   AND gg.userid = :userid
                 WHERE gi.itemtype = 'course'
                   AND gi.courseid $insql
              GROUP BY gi.courseid";
        $rows = $DB->get_records_sql($sql, ['userid' => $userid] + $inparams);

        $passed = [];
        foreach ($cleanids as $cid) {
            $passed[$cid] = false;
        }
        foreach ($rows as $row) {
            $cid = (int)$row->courseid;
            $grade = is_null($row->gradeval) ? null : (float)$row->gradeval;
            $passed[$cid] = (!is_null($grade) && $grade >= $passgrade);
        }

        return $passed;
    }
}

if (!function_exists('gmk_secondary_db_activity_check')) {
    /**
     * Verify from a second DB connection that class activity writes are visible (committed).
     *
     * @return array{
     *   enabled: bool,
     *   ok: bool|null,
     *   class_attendancemoduleid: int|null,
     *   class_groupid: int|null,
     *   class_coursesectionid: int|null,
     *   cm_exists: int|null,
     *   section_modules_att_bbb: int|null,
     *   error?: string
     * }
     */
    function gmk_secondary_db_activity_check(int $classid, int $courseid = 0, int $sectionid = 0, int $attcmid = 0): array {
        global $CFG;

        $out = [
            'enabled' => false,
            'ok' => null,
            'class_attendancemoduleid' => null,
            'class_groupid' => null,
            'class_coursesectionid' => null,
            'cm_exists' => null,
            'section_modules_att_bbb' => null,
        ];

        if (!in_array($CFG->dbtype, ['mysqli', 'mariadb'], true)) {
            $out['error'] = 'dbtype no soportado: ' . $CFG->dbtype;
            return $out;
        }
        if (!class_exists('mysqli')) {
            $out['error'] = 'ext mysqli no disponible';
            return $out;
        }

        $host = (string)($CFG->dbhost ?? '');
        $user = (string)($CFG->dbuser ?? '');
        $pass = (string)($CFG->dbpass ?? '');
        $name = (string)($CFG->dbname ?? '');
        $port = (int)($CFG->dboptions['dbport'] ?? ($CFG->dbport ?? 3306));
        $prefix = (string)($CFG->prefix ?? 'mdl_');

        mysqli_report(MYSQLI_REPORT_OFF);
        $mysqli = @new mysqli($host, $user, $pass, $name, $port);
        if ($mysqli->connect_errno) {
            $out['error'] = 'mysqli connect error: ' . $mysqli->connect_error;
            return $out;
        }

        try {
            $out['enabled'] = true;

            $classsql = "SELECT attendancemoduleid, groupid, coursesectionid
                           FROM {$prefix}gmk_class
                          WHERE id = ?";
            if ($stmt = $mysqli->prepare($classsql)) {
                $stmt->bind_param('i', $classid);
                if ($stmt->execute() && ($res = $stmt->get_result())) {
                    $row = $res->fetch_assoc();
                    if ($row) {
                        $out['class_attendancemoduleid'] = isset($row['attendancemoduleid']) ? (int)$row['attendancemoduleid'] : null;
                        $out['class_groupid'] = isset($row['groupid']) ? (int)$row['groupid'] : null;
                        $out['class_coursesectionid'] = isset($row['coursesectionid']) ? (int)$row['coursesectionid'] : null;
                    }
                }
                $stmt->close();
            }

            if ($attcmid > 0) {
                $cmsql = "SELECT cm.id
                            FROM {$prefix}course_modules cm
                           WHERE cm.id = ?";
                if ($stmt = $mysqli->prepare($cmsql)) {
                    $stmt->bind_param('i', $attcmid);
                    if ($stmt->execute() && ($res = $stmt->get_result())) {
                        $row = $res->fetch_assoc();
                        $out['cm_exists'] = $row ? 1 : 0;
                    }
                    $stmt->close();
                }
            }

            if ($courseid > 0 && $sectionid > 0) {
                $cntsql = "SELECT COUNT(1) AS c
                             FROM {$prefix}course_modules cm
                             JOIN {$prefix}modules m ON m.id = cm.module
                            WHERE cm.course = ?
                              AND cm.section = ?
                              AND m.name IN ('attendance','bigbluebuttonbn')";
                if ($stmt = $mysqli->prepare($cntsql)) {
                    $stmt->bind_param('ii', $courseid, $sectionid);
                    if ($stmt->execute() && ($res = $stmt->get_result())) {
                        $row = $res->fetch_assoc();
                        $out['section_modules_att_bbb'] = $row ? (int)$row['c'] : 0;
                    }
                    $stmt->close();
                }
            }

            // "ok" means persisted in second connection consistently.
            if ($attcmid > 0) {
                $out['ok'] =
                    ((int)($out['class_attendancemoduleid'] ?? 0) === $attcmid) &&
                    ((int)($out['cm_exists'] ?? 0) === 1) &&
                    ((int)($out['section_modules_att_bbb'] ?? 0) > 0);
            } else {
                $out['ok'] = false;
            }
        } catch (Throwable $e) {
            $out['error'] = $e->getMessage();
        } finally {
            $mysqli->close();
        }

        return $out;
    }
}

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;


function get_teachers_disponibility($params)
{
    $timePattern = "/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/";

    $incomingTimestampRange = null;
    if (array_key_exists('initTime', $params) && array_key_exists('endTime', $params)) {
        $params['initTime'] = preg_match($timePattern, $params['initTime']) ? $params['initTime'] : null;
        $params['endTime'] = preg_match($timePattern, $params['endTime']) ? $params['endTime'] : null;
        $incomingTimestampRange = $params['initTime'] && $params['endTime'] ? convert_time_range_to_timestamp_range([$params['initTime'], $params['endTime']]) : null;
        $incomingTimestampRangeObject = new stdClass();
        if ($incomingTimestampRange) {
            $incomingTimestampRangeObject->st = $incomingTimestampRange['initTS'];
            $incomingTimestampRangeObject->et = $incomingTimestampRange['endTS'];
        }
    }

    global $DB, $PAGE;
    $teacherSkills = $DB->get_records('gmk_teacher_skill');
    $disponibilityRecords = $DB->get_records('gmk_teacher_disponibility', $params['instructorId'] ? ['userid' => $params['instructorId']] : []);
    $weekdays = array(
        'disp_monday' => 'Lunes',
        'disp_tuesday' => 'Martes',
        'disp_wednesday' => 'Miércoles',
        'disp_thursday' => 'Jueves',
        'disp_friday' => 'Viernes',
        'disp_saturday' => 'Sábado',
        'disp_sunday' => 'Domingo'
    );
    $teachersDisponibility = array();
    foreach ($disponibilityRecords as $disponibilityRecord) {
        $teacherId = $disponibilityRecord->userid;
        $teachersDisponibility[$teacherId] = new stdClass();
        $teachersDisponibility[$teacherId]->instructorId = $teacherId;

        $teacherInfo = $DB->get_record('user', ['id' => $teacherId]);
        $teachersDisponibility[$teacherId]->instructorName = $teacherInfo->firstname . ' ' . $teacherInfo->lastname;
        //$teachersDisponibility[$teacherId]->instructorPicture =get_user_picture_url($teacherId);
        $userpicture = new user_picture(core_user::get_user($teacherId));
        $userpicture->size = 1; // Size f1.
        $teachersDisponibility[$teacherId]->instructorPicture = $userpicture->get_url($PAGE)->out(false);


        $teacherSkillsRelations = $DB->get_records('gmk_teacher_skill_relation', ['userid' => $teacherId]);
        $teachersDisponibility[$teacherId]->instructorSkills = [];
        foreach ($teacherSkillsRelations as $teacherSkillsRelation) {
            $teachersDisponibility[$teacherId]->instructorSkills[] = ['name' => $teacherSkills[$teacherSkillsRelation->skillid]->name, 'id' => $teacherSkillsRelation->skillid];
        }

        $teachersDisponibility[$teacherId]->disponibilityRecords = array();

        $teachersDisponibility[$teacherId]->rangeFilterFounded = false;
        foreach ($weekdays as $dayColumnName => $day) {
            if ($incomingTimestampRange && !$teachersDisponibility[$teacherId]->rangeFilterFounded) {
                $teachersDisponibility[$teacherId]->rangeFilterFounded = check_if_time_range_is_contained(json_decode($disponibilityRecord->{$dayColumnName}), $incomingTimestampRangeObject);
            }
            $timeSlots = convert_timestamp_ranges_to_time_ranges($disponibilityRecord->{$dayColumnName});
            if (empty($timeSlots)) {
                continue;
            };
            $teachersDisponibility[$teacherId]->disponibilityRecords[$day] = $timeSlots;
            $teachersDisponibility[$teacherId]->days[] = $day;
        }
    }
    if ($incomingTimestampRange) {
        $teachersDisponibility = array_filter($teachersDisponibility, function ($teacherDisponibilityRecord) {
            return $teacherDisponibilityRecord->rangeFilterFounded;
        });
    }

    return $teachersDisponibility;
}

/**
 * H6 v332 (T457): quita las clases terminadas de la lista que se usa para ver choques de horario del docente.
 * Terminada = cerrada en Moodle (closed = 1) o grupo v332 con el acta cerrada (gmk_academico_grupo.estado = 'cerrado'),
 * igual que reglas.conflictoGrupo de la v332. No cambia ninguna clase.
 */
function gmk_v332_sin_terminadas($classes)
{
    global $DB;
    if (empty($classes)) {
        return $classes;
    }
    $cerrados = [];
    if ($DB->get_manager()->table_exists('gmk_academico_grupo')) {
        list($insql, $inparams) = $DB->get_in_or_equal(array_keys($classes), SQL_PARAMS_NAMED);
        foreach ($DB->get_records_select('gmk_academico_grupo', "classid $insql AND estado = :cerr", $inparams + ['cerr' => 'cerrado'], '', 'id, classid') as $r) {
            $cerrados[(int)$r->classid] = true;
        }
    }
    return array_filter($classes, function ($c) use ($cerrados) {
        return empty($c->closed) && !isset($cerrados[(int)$c->id]);
    });
}

function check_class_schedule_availability($instructorIds, $classDays, $initTime, $endTime, $classroomId = '', $classId = null, $initDate = null, $endDate = null)
{
    //Check the instructor availability
    global $DB;

    // Back-compat: accept either a single int or an array of ids (so the
    // support teacher can be validated alongside the main instructor).
    if (!is_array($instructorIds)) {
        $instructorIds = $instructorIds > 0 ? [(int)$instructorIds] : [];
    } else {
        $instructorIds = array_values(array_filter(array_map('intval', $instructorIds),
            fn($id) => $id > 0));
    }

    // Guard: If no instructor is assigned, skip all availability checks
    if (empty($instructorIds)) {
        return true;
    }

    $weekdays = array(
        0 => 'Lunes',
        1 => 'Martes',
        2 => 'Miércoles',
        3 => 'Jueves',
        4 => 'Viernes',
        5 => 'Sábado',
        6 => 'Domingo'
    );
    $errors = array();

    $incomingClassSchedule = explode('/', $classDays);
    $incomingTimestampRange = convert_time_range_to_timestamp_range([$initTime, $endTime]);

    // Parse incoming dates to timestamps
    $incomingInitDateTS = $initDate ? strtotime($initDate) : 0;
    $incomingEndDateTS = $endDate ? strtotime($endDate) : 0;

    // Validate availability AND schedule conflicts for every instructor (main + support).
    // The "main instructor" wording in the error strings is intentional for the main
    // pass; we re-run for support teachers below with a slightly different message so
    // the caller can tell who failed. Errors are merged and returned.
    $instructorLabel = 'El instructor';
    foreach ($instructorIds as $instructorPos => $instructorId) {
        if ($instructorPos > 0) {
            $instructorLabel = 'El docente de apoyo';
        }

        $availabilityRecords = get_teachers_disponibility(['instructorId' => $instructorId])[$instructorId]->disponibilityRecords;

        for ($i = 0; $i < 7; $i++) {
            if ($incomingClassSchedule[$i] === "1" && !array_key_exists($weekdays[$i], $availabilityRecords)) {
                $errorString = "$instructorLabel no esta disponible el día " . $weekdays[$i];
                $errors[] = $errorString;
            } else if ($incomingClassSchedule[$i] === "1" && array_key_exists($weekdays[$i], $availabilityRecords)) {
                $foundedAvailableRange = false;
                foreach ($availabilityRecords[$weekdays[$i]] as $timeRange) {
                    $availabilityTimestampRange = convert_time_range_to_timestamp_range(explode(', ', $timeRange));
                    if ($incomingTimestampRange["initTS"] >= $availabilityTimestampRange["initTS"] && $incomingTimestampRange["endTS"] <= $availabilityTimestampRange["endTS"]) {
                        $foundedAvailableRange = true;
                        break;
                    }
                }
                if (!$foundedAvailableRange) {
                    $errorString = "$instructorLabel no esta disponible el día " . $weekdays[$i] . " en el horario: " . $initTime . " - " . $endTime;
                    $errors[] = $errorString;
                }
            }
        }

        $alreadyAsignedClasses = list_classes(['instructorid' => strval($instructorId)]);

        if ($classId) {
            unset($alreadyAsignedClasses[$classId]);
        }

        // H6 v332 (T457): un grupo terminado no ocupa el horario del docente. Terminado = clase cerrada en Moodle
        // (closed = 1) o grupo v332 con el acta cerrada (gmk_academico_grupo.estado = 'cerrado'). Es la regla de la v332
        // (reglas.conflictoGrupo ignora los grupos cerrados). Solo afecta a esta validación: no cambia la clase.
        $alreadyAsignedClasses = gmk_v332_sin_terminadas($alreadyAsignedClasses);

        foreach ($alreadyAsignedClasses as $alreadyAsignedClass) {
            // Date Range Check: Skip if ranges do not overlap
            $existingInitDateTS = $alreadyAsignedClass->initdate;
            $existingEndDateTS = $alreadyAsignedClass->enddate;

            if ($incomingInitDateTS > 0 && $incomingEndDateTS > 0 && $existingInitDateTS > 0 && $existingEndDateTS > 0) {
                if ($incomingInitDateTS > $existingEndDateTS || $incomingEndDateTS < $existingInitDateTS) {
                    continue;
                }
            }

            $alreadyAsignedClassSchedule = explode('/', $alreadyAsignedClass->classdays);
            $classInitTime = $alreadyAsignedClass->inittimets;
            $classEndTime = $alreadyAsignedClass->endtimets;

            for ($i = 0; $i < 7; $i++) {
                if ($incomingClassSchedule[$i] == $alreadyAsignedClassSchedule[$i] && $incomingClassSchedule[$i] === '1') {
                    if (($incomingTimestampRange["initTS"] >= $classInitTime && $incomingTimestampRange["endTS"] <= $classEndTime) || ($incomingTimestampRange["initTS"] < $classInitTime && $incomingTimestampRange["endTS"] > $classInitTime) || ($incomingTimestampRange["initTS"] < $classEndTime && $incomingTimestampRange["endTS"] > $classEndTime)) {
                        $errorString = "$instructorLabel ya tiene la clase '" . $alreadyAsignedClass->name . "' el " . $weekdays[$i] . " (" . $alreadyAsignedClass->inithourformatted . " - " . $alreadyAsignedClass->endhourformatted . ") que se cruza con el horario escogido";
                        $errors[] = $errorString;
                    }
                }
            }
        }
    }

    // if($classroomId!==''){
    //     $classesWithSameClassroom= array_filter($classes, function($class) use ($classroomId) {
    //         return $class->classroomid === strval($classroomId);
    //     });
    //     $newClassDaysArray = array_map('intval', explode('/', $classDays));
    //     foreach($classesWithSameClassroom as $class){
    //         $existingClassDaysArray = array_map('intval', explode('/', $class->classdays));
    //         $length = count($newClassDaysArray);

    //         for ($i = 0; $i < $length; $i++) {
    //             if ($newClassDaysArray[$i] === 1 && $existingClassDaysArray[$i] === 1) {
    //                 if (
    //                     ($initTime >= $class->inittime && $initTime <= $class->endtime) ||
    //                     ($endTime >= $class->inittime && $endTime <= $class->endtime) ||
    //                     ($class->inittime >= $initTime && $class->inittime <= $endTime) ||
    //                     ($class->endtime >= $initTime && $class->endtime <= $endTime)
    //                 ) {
    //                     $errorString =  "El salon de clase no esta disponible el dÃƒÂ­a ".$weekdays[$i]." en el horÃƒÂ¡rio: ".$initTime." - ".$endTime ;
    //                     $errors[]=$errorString;
    //                 }
    //             }
    //         }
    //     }
    // }
    if (!empty($errors)) {
        throw new Exception(json_encode($errors));
    }
    return true;
}

function get_potential_class_teachers($params)
{

    global $USER, $DB;
    $timePattern = "/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/";
    $weekdays = array(
        0 => 'Lunes',
        1 => 'Martes',
        2 => 'Miércoles',
        3 => 'Jueves',
        4 => 'Viernes',
        5 => 'Sábado',
        6 => 'Domingo'
    );

    $params['classDays'] = $params['classDays'] !== '0/0/0/0/0/0/0' ? $params['classDays'] : null;
    $params['initTime'] = preg_match($timePattern, $params['initTime']) ? $params['initTime'] : null;
    $params['endTime'] = preg_match($timePattern, $params['endTime']) ? $params['endTime'] : null;


    $teacherSkills = $DB->get_records('gmk_teacher_skill');

    //Get the learning plan teachers and complete fullname, email and skills attributes
    $learningPlanTeachers = $DB->get_records("local_learning_users", ['learningplanid' => $params['learningPlanId'], 'userroleid' => 4]);

    // When listing support-teacher candidates, exclude the current main
    // instructor and the current support teacher (the same person can't fill
    // both roles, and the current support would otherwise be the obvious
    // "selected" option).
    $supportRole = ($params['role'] ?? 'main') === 'support';
    if ($supportRole && !empty($params['classId'])) {
        $cur = $DB->get_record('gmk_class', ['id' => $params['classId']],
            'instructorid,supportinstructorid');
        $excludeIds = array_filter([
            (int)($cur->instructorid ?? 0),
            (int)($cur->supportinstructorid ?? 0),
        ]);
        if (!empty($excludeIds)) {
            $learningPlanTeachers = array_filter(
                $learningPlanTeachers,
                fn($t) => !in_array((int)$t->userid, $excludeIds, true)
            );
        }
    }

    $learningPlanTeachers = array_map(function ($teacher) use ($DB, $teacherSkills) {
        try {
            $coreUser = core_user::get_user($teacher->userid);
            if ($coreUser) {
                $teacher->id = (int)$coreUser->id;
                $teacher->fullname = fullname($coreUser);
                $teacher->email = $coreUser->email;
                $teacherSkillsRelations = $DB->get_records('gmk_teacher_skill_relation', ['userid' => $teacher->userid]);
                $teacher->instructorSkills = [];
                foreach ($teacherSkillsRelations as $teacherSkillsRelation) {
                    $teacher->instructorSkills[] = $teacherSkills[$teacherSkillsRelation->skillid]->name;
                }
                return $teacher;
            }
        } catch (Exception $e) {
            return null;
        }
        return null;
    }, $learningPlanTeachers);
    $learningPlanTeachers = array_filter($learningPlanTeachers);


    //Get the learning plan course for the course id given

    if ($params['courseId']) {
        $learningPlanCourse =  $DB->get_record("local_learning_courses", ['id' => $params['courseId']]);
        $learningPlanCourse->fullname = $DB->get_record("course", ['id' => $learningPlanCourse->courseid])->fullname;

        $learningPlanTeachers = array_filter(array_map(function ($teacher) use ($DB, $params, $learningPlanCourse) {
            $teacherHasSkill = false;
            foreach ($teacher->instructorSkills as $teacherSkill) {
                if (containsSubstringIgnoringCaseAndTildes($teacherSkill, $learningPlanCourse->fullname)) {
                    return $teacher;
                }
            }
            return null;
        }, $learningPlanTeachers));
    }



    if ($params['classDays'] && !$params['initTime'] && !$params['endTime']) {
        $incomingClassSchedule = explode('/', $params['classDays']);
        $learningPlanTeachers = array_filter(array_map(function ($teacher) use ($incomingClassSchedule, $weekdays) {
            $availabilityRecords = get_teachers_disponibility(['instructorId' => $teacher->userid])[$teacher->userid]->disponibilityRecords;
            for ($i = 0; $i < 7; $i++) {
                if ($incomingClassSchedule[$i] === "1" && !array_key_exists($weekdays[$i], $availabilityRecords)) {
                    return null;
                }
            }
            return $teacher;
        }, $learningPlanTeachers));
    }
    if ($params['initTime'] || $params['endTime']) {

        $initTime = $params['initTime'] ? $params['initTime'] : updateTimeByMinutes($params['endTime'], -1);
        $endTime = $params['endTime'] ? $params['endTime'] : updateTimeByMinutes($params['initTime'], 1);
        $classDays = $params['classDays'] ? $params['classDays'] : '1/1/1/1/1/1/1';

        $incomingClassSchedule = explode('/', $classDays);
        $incomingTimestampRange = convert_time_range_to_timestamp_range([$initTime, $endTime]);

        // Resolve the incoming class's date range once so the conflict loop below
        // can skip already-assigned classes whose period does not overlap with the
        // incoming one. Mirrors the date-range pre-check used by
        // check_class_schedule_availability(); without this, two classes sharing the
        // same classdays pattern + time slot but with non-overlapping date ranges
        // (e.g. consecutive periods) are wrongly treated as conflicting.
        $incomingInitDateTS = 0;
        $incomingEndDateTS = 0;
        if (!empty($params['classId'])) {
            $incomingClassRow = $DB->get_record('gmk_class', ['id' => $params['classId']], 'initdate,enddate');
            if ($incomingClassRow) {
                $incomingInitDateTS = (int)$incomingClassRow->initdate;
                $incomingEndDateTS  = (int)$incomingClassRow->enddate;
            }
        }

        $learningPlanTeachers = array_filter(array_map(function ($teacher) use ($incomingClassSchedule, $incomingTimestampRange, $weekdays, $classDays, $params, $incomingInitDateTS, $incomingEndDateTS) {
            $availableDays = [];
            $dispResult = get_teachers_disponibility(['instructorId' => $teacher->userid]);
            $dispEntry = isset($dispResult[$teacher->userid]) && is_object($dispResult[$teacher->userid]) ? $dispResult[$teacher->userid] : null;
            $availabilityRecords = ($dispEntry && isset($dispEntry->disponibilityRecords)) ? $dispEntry->disponibilityRecords : null;
            for ($dayIndex = 0; $dayIndex < 7; $dayIndex++) {
                if ($classDays !== '1/1/1/1/1/1/1' && $incomingClassSchedule[$dayIndex] === "1" && !array_key_exists($weekdays[$dayIndex], (array)$availabilityRecords)) {
                    return null;
                }
                if ($incomingClassSchedule[$dayIndex] === "1" && is_array($availabilityRecords) && array_key_exists($weekdays[$dayIndex], $availabilityRecords)) {;
                    $foundedAvailableRange = false;
                    foreach ($availabilityRecords[$weekdays[$dayIndex]] as $timeRange) {
                        $availabilityTimestampRange = convert_time_range_to_timestamp_range(explode(', ', $timeRange));
                        if ($incomingTimestampRange["initTS"] >= $availabilityTimestampRange["initTS"] && $incomingTimestampRange["endTS"] <= $availabilityTimestampRange["endTS"]) {
                            $foundedAvailableRange = true;
                            break;
                        }
                    }
                    if ($classDays !== '1/1/1/1/1/1/1' && !$foundedAvailableRange) {
                        return null;
                    }
                    if ($foundedAvailableRange) {
                        $availableDays[] = $weekdays[$dayIndex];
                    }
                }
            }
            $availableDays = array_filter($availableDays);
            if (!$availableDays) {
                return null;
            }

            $alreadyAsignedClasses = gmk_v332_sin_terminadas(list_classes(['instructorid' => $teacher->userid]));
            if ($params['classId']) {
                // print_object($alreadyAsignedClasses);
                unset($alreadyAsignedClasses[$params['classId']]);
            }
            foreach ($alreadyAsignedClasses as $alreadyAsignedClass) {
                // Date-range pre-check: if both the incoming class and the existing
                // one have initdate/enddate populated and their periods do not
                // overlap, this existing class cannot possibly conflict with the
                // incoming one regardless of classdays or time slot.
                $existingInitDateTS = (int)($alreadyAsignedClass->initdate ?? 0);
                $existingEndDateTS  = (int)($alreadyAsignedClass->enddate  ?? 0);
                if ($incomingInitDateTS > 0 && $incomingEndDateTS > 0
                    && $existingInitDateTS > 0 && $existingEndDateTS > 0
                    && ($incomingInitDateTS > $existingEndDateTS || $incomingEndDateTS < $existingInitDateTS)) {
                    continue;
                }

                $alreadyAsignedClassSchedule = explode('/', $alreadyAsignedClass->classdays);
                $classInitTime = $alreadyAsignedClass->inittimets;
                $classEndTime = $alreadyAsignedClass->endtimets;

                for ($dayIndex = 0; $dayIndex < 7; $dayIndex++) {
                    if ($incomingClassSchedule[$dayIndex] == $alreadyAsignedClassSchedule[$dayIndex] && $incomingClassSchedule[$dayIndex] === '1') {
                        if (($incomingTimestampRange["initTS"] >= $classInitTime && $incomingTimestampRange["endTS"] <= $classEndTime) || ($incomingTimestampRange["initTS"] < $classInitTime && $incomingTimestampRange["endTS"] > $classInitTime) || ($incomingTimestampRange["initTS"] < $classEndTime && $incomingTimestampRange["endTS"] > $classEndTime)) {
                            $index = array_search($weekdays[$dayIndex], $availableDays);
                            if ($classDays !== '1/1/1/1/1/1/1' && $index !== false) {
                                return null;
                            }
                            if ($index !== false) {
                                unset($availableDays[$index]);
                            }
                        }
                    }
                }
            }
            $availableDays = array_filter($availableDays);
            if (!$availableDays) {
                return null;
            }
            return $teacher;
        }, $learningPlanTeachers));
    }
    // CRITICAL: Ensure the current instructor is ALWAYS included and deduplicate everything by Name/Moodle User ID
    // We deduplicate by Name because we found multiple accounts (e.g. legacy vs new) for the same person (e.g. Lorenzo)
    $finalTeachersMap = [];
    $namesToIds = []; // Map name -> preferred ID

    // Helper to detect MD5-like hashes (32 chars hex)
    $is_hash = function($str) {
        return preg_match('/^[a-f0-9]{32}$/i', trim($str));
    };

    // First, process the filtered learning plan teachers
    foreach ($learningPlanTeachers as $teacher) {
        $moodleId = (int)(property_exists($teacher, 'userid') ? $teacher->userid : $teacher->id);
        if ($moodleId <= 0) continue;

        $nameKey = trim(mb_strtolower($teacher->fullname));
        $hasRealEmail = !$is_hash($teacher->email);

        // Deduplication logic: If name exists, check if we should replace the existing entry
        if (!isset($namesToIds[$nameKey])) {
            $namesToIds[$nameKey] = $moodleId;
            $teacher->id = $moodleId;
            $teacher->userid = $moodleId;
            if (!$hasRealEmail) $teacher->email = ''; // Clean hash
            $finalTeachersMap[$moodleId] = $teacher;
        } else {
            $existingId = $namesToIds[$nameKey];
            $existingTeacher = $finalTeachersMap[$existingId];
            $existingHasRealEmail = !$is_hash($existingTeacher->email);

            // If new one has real email and old one doesn't, swap them
            if ($hasRealEmail && !$existingHasRealEmail) {
                unset($finalTeachersMap[$existingId]);
                $namesToIds[$nameKey] = $moodleId;
                $teacher->id = $moodleId;
                $teacher->userid = $moodleId;
                $finalTeachersMap[$moodleId] = $teacher;
            }
        }
    }

    // Second, ensure the currently assigned instructor is present (even if legacy)
    if ($params['classId']) {
        $currentClass = $DB->get_record('gmk_class', ['id' => $params['classId']], 'instructorid');
        if ($currentClass && !empty($currentClass->instructorid)) {
            $instructorId = (int)$currentClass->instructorid;
            
            if (!isset($finalTeachersMap[$instructorId])) {
                try {
                    $currentTeacherUser = core_user::get_user($instructorId);
                    if ($currentTeacherUser) {
                        $currentNameKey = trim(mb_strtolower(fullname($currentTeacherUser)));
                        
                        // If we have another account with the same name, we should MERGE them
                        // specifically for the UI to show only one entry but selectable as the current ID.
                        $merged = false;
                        if (isset($namesToIds[$currentNameKey])) {
                            $matchingIdInList = $namesToIds[$currentNameKey];
                            
                            // If the one in the list is "better" (real email), we swap the ID 
                            // of the list item to the current instructor ID so it shows as "(Actual)"
                            // but with the good data.
                            $existingTeacher = $finalTeachersMap[$matchingIdInList];
                            if (!$is_hash($existingTeacher->email)) {
                                unset($finalTeachersMap[$matchingIdInList]);
                                $existingTeacher->id = $instructorId;
                                $existingTeacher->userid = $instructorId;
                                $finalTeachersMap[$instructorId] = $existingTeacher;
                                $merged = true;
                            }
                        }

                        if (!$merged) {
                            $teacherObj = new stdClass();
                            $teacherObj->id = $instructorId;
                            $teacherObj->userid = $instructorId;
                            $teacherObj->fullname = fullname($currentTeacherUser);
                            $teacherObj->email = $is_hash($currentTeacherUser->email) ? '' : $currentTeacherUser->email;
                            $teacherObj->instructorSkills = [];
                            $finalTeachersMap[$instructorId] = $teacherObj;
                        }
                    }
                } catch (Exception $e) {
                    gmk_log("ERROR get_potential_class_teachers: Could not fetch current instructor $instructorId");
                }
            }
        }
    }

    return array_values($finalTeachersMap);
}

function create_class($classParams)
{
    global $DB, $USER;

    try {
        $newClass = new stdClass();
        $newClass->name           = $classParams["name"];
        $newClass->type           = $classParams["type"];
        $newClass->learningplanid = $classParams["learningPlanId"];
        // periodId = academic/plan period (local_learning_periods)
        // academicPeriodId = institutional/lective period (gmk_academic_periods)
        // gmk_class.periodid stores the institutional period. Never fall back to
        // periodId here: it is a different concept (plan/level period) and mixing
        // them corrupts the institutional period link (incident 2026-07-20, classes
        // silently reassigned to a nonexistent periodid taken from periodId).
        if (empty($classParams["academicPeriodId"])) {
            throw new \Exception('academicPeriodId es requerido para crear la clase (periodo institucional).');
        }
        $newClass->periodid       = (int)$classParams["academicPeriodId"];
        $newClass->courseid       = $classParams["courseId"];
        $newClass->instructorid   = $classParams["instructorId"];
        // Optional support teacher (admin/director managed). 0 / null = none.
        // We accept both array keys for backward compatibility with older callers.
        $newSupportId = 0;
        if (isset($classParams['supportTeacherId'])) {
            $newSupportId = (int)$classParams['supportTeacherId'];
        } elseif (isset($classParams['supportInstructorId'])) {
            $newSupportId = (int)$classParams['supportInstructorId'];
        }
        if ($newSupportId > 0 && $newSupportId === (int)$newClass->instructorid) {
            $newSupportId = 0;
        }
        $newClass->supportinstructorid = $newSupportId > 0 ? $newSupportId : null;
        $newClass->inittime       = $classParams["initTime"];
        $newClass->endtime        = $classParams["endTime"];
        $newClass->initdate       = isset($classParams["initDate"]) ? strtotime($classParams["initDate"]) : 0;
        $newClass->enddate        = isset($classParams["endDate"]) ? strtotime($classParams["endDate"]) : 0;
        $newClass->classdays      = $classParams["classDays"];
        $newClass->classroomid    = $classParams["classroomId"];
        $newClass->classroomcapacity = $classParams["classroomCapacity"];
        $newClass->usermodified   = $USER->id;
        $newClass->timecreated    = time();
        $newClass->timemodified   = time();

        $newClass = fill_computed_class_values($newClass, $classParams);

        //Save the class with the current data and get its ID
        $newClass->id = $DB->insert_record('gmk_class', $newClass);
    } catch (Exception $e) {
        throw $e;
    }

    try {
        //Create the class group and enrol the instructor in it.
        $newClass->groupid = create_class_group($newClass);

        //Create the class course section.
        $newClass->coursesectionid = create_class_section($newClass);

        $updatedClass = $DB->update_record('gmk_class', $newClass);

        create_class_activities($newClass);
    } catch (Exception $e) {
        delete_class($newClass->id);
        throw $e;
    }

    return $newClass->id;
}

/**
 * Build the Moodle group name for a class using the nomenclature:
 * {PERIOD} ({SHIFT_INITIAL}) {SUBJECT_NAME} ({CLASS_TYPE}) {CLASSROOM}
 * Example: 2026-I (S) INGLÃƒâ€°S I (PRESENCIAL) AULA Z
 */
function build_class_group_name($class) {
    global $DB;

    // --- Period name ---
    $periodName = '';
    if (!empty($class->periodid)) {
        $periodName = $DB->get_field('gmk_academic_periods', 'name', ['id' => $class->periodid]) ?: '';
    }

    // --- Shift initial ---
    $shift = !empty($class->shift) ? trim($class->shift) : '';
    $shiftInitialMap = [
        'Sabatino'  => 'S',
        'Diurno'    => 'D',
        'Nocturno'  => 'N',
    ];
    $shiftInitial = $shiftInitialMap[$shift] ?? ($shift ? strtoupper(mb_substr($shift, 0, 1)) : '');

    // --- Subject name ---
    $subjectName = !empty($class->name) ? strtoupper(trim($class->name)) : '';

    // --- Class type label ---
    $typeLabel = '';
    if (!empty($class->typelabel)) {
        $typeLabel = strtoupper(trim($class->typelabel));
    } else {
        $typeMap = [0 => 'PRESENCIAL', 1 => 'VIRTUAL', 2 => 'MIXTA'];
        $typeLabel = $typeMap[$class->type ?? 0] ?? 'PRESENCIAL';
    }

    // --- Classroom ---
    $classroomPart = '';
    if (!empty($class->classroomid)) {
        $roomName = $DB->get_field('gmk_classrooms', 'name', ['id' => $class->classroomid]);
        if ($roomName) {
            $classroomPart = strtoupper(trim($roomName));
        }
    }

    // Assemble: PERIOD (SHIFT) SUBJECT (TYPE) ROOM
    $parts = [];
    if ($periodName) $parts[] = $periodName;
    if ($shiftInitial) $parts[] = "($shiftInitial)";
    if ($subjectName) $parts[] = $subjectName;
    if ($typeLabel) $parts[] = "($typeLabel)";
    if ($classroomPart) $parts[] = $classroomPart;

    return implode(' ', $parts) ?: ($class->name . '-' . $class->id);
}

function create_class_group($class)
{
    global $DB;
    $groupName = build_class_group_name($class);
    $idnumber  = $class->name . '-' . $class->id;

    // Reuse existing group if one with this idnumber already exists in the course
    // (can happen if a previous publish failed after creating the group but before saving groupid).
    $existingGroup = $DB->get_record('groups', ['idnumber' => $idnumber, 'courseid' => $class->corecourseid]);
    if ($existingGroup) {
        gmk_log("INFO: create_class_group Ã¢â‚¬â€ reutilizando grupo existente id={$existingGroup->id} idnumber=$idnumber");
        $newClassGroup = $existingGroup;
    } else {
        $newClassGroup = new stdClass();
        $newClassGroup->idnumber = $idnumber;
        $newClassGroup->name = $groupName;
        $newClassGroup->courseid = $class->corecourseid;
        $newClassGroup->description = 'Group for the ' . $idnumber . ' class';
        $newClassGroup->descriptionformat = 1;
        $newClassGroup->id = groups_create_group($newClassGroup);

        if (!$newClassGroup->id) {
            throw new Exception('Error creating class group');
        }
    }

    if (!empty($class->instructorid) && $class->instructorid > 0) {
        // Verify the instructor exists and is not deleted/suspended before any group operation
        $instructorExists = $GLOBALS['DB']->record_exists('user', [
            'id' => $class->instructorid, 'deleted' => 0, 'suspended' => 0
        ]);
        if ($instructorExists) {
            // Ensure the instructor is enrolled in the course before adding to the group
            $enrolplugin = enrol_get_plugin('manual');
            $courseInstance = get_manual_enroll($class->corecourseid);
            $teacherRoleId = $GLOBALS['DB']->get_field('role', 'id', ['shortname' => 'editingteacher']);
            if ($enrolplugin && $courseInstance && $teacherRoleId) {
                $enrolplugin->enrol_user($courseInstance, $class->instructorid, $teacherRoleId);
            }
            // Non-fatal: log if group membership fails but don't abort class creation
            if (!groups_add_member($newClassGroup->id, $class->instructorid)) {
                gmk_log("WARNING: Could not add instructor {$class->instructorid} to group {$newClassGroup->id}");
            }
        } else {
            gmk_log("WARNING: Instructor {$class->instructorid} not found or suspended, skipping group assignment");
        }
    }

    // Support teacher (optional). Same Moodle-level capabilities as the main
    // instructor for this class only: editingteacher in the course + group
    // member + BBB moderator (the latter is handled by gmk_sync_bbb_moderator_rules_for_class()).
    $supportId = (int)($class->supportinstructorid ?? 0);
    if ($supportId > 0 && $supportId !== (int)($class->instructorid ?? 0)) {
        $supportExists = $GLOBALS['DB']->record_exists('user', [
            'id' => $supportId, 'deleted' => 0, 'suspended' => 0
        ]);
        if ($supportExists) {
            $enrolplugin = enrol_get_plugin('manual');
            $courseInstance = get_manual_enroll($class->corecourseid);
            $teacherRoleId = $GLOBALS['DB']->get_field('role', 'id', ['shortname' => 'editingteacher']);
            if ($enrolplugin && $courseInstance && $teacherRoleId) {
                $enrolplugin->enrol_user($courseInstance, $supportId, $teacherRoleId);
            }
            if (!groups_add_member($newClassGroup->id, $supportId)) {
                gmk_log("WARNING: Could not add support teacher {$supportId} to group {$newClassGroup->id}");
            }
        } else {
            gmk_log("WARNING: Support teacher {$supportId} not found or suspended, skipping group assignment");
        }
    }
    return $newClassGroup->id;
}

function create_class_section($class)
{

    $section = course_create_section($class->corecourseid);
    course_update_section($class->corecourseid, $section, [
        'name' => $class->name . '-' . $class->id,
        'availability' => '{"op":"&","c":[{"type":"group","id":' . $class->groupid . '}],"showc":[true]}'
    ]);
    return $section->id;
}

/**
 * Validate that the class group exists and belongs to the class course.
 */
function gmk_is_valid_class_group($class, &$reason = '')
{
    global $DB;

    $reason = '';
    if (empty($class->groupid)) {
        $reason = 'groupid vacio';
        return false;
    }

    $group = $DB->get_record('groups', ['id' => $class->groupid], 'id, courseid');
    if (!$group) {
        $reason = 'grupo no existe';
        return false;
    }

    if (!empty($class->corecourseid) && (int)$group->courseid !== (int)$class->corecourseid) {
        $reason = "grupo en curso {$group->courseid}, esperado {$class->corecourseid}";
        return false;
    }

    return true;
}

/**
 * Validate that the class section exists and belongs to the class course.
 */
function gmk_is_valid_class_section($class, &$reason = '')
{
    global $DB;

    $reason = '';
    if (empty($class->coursesectionid)) {
        $reason = 'coursesectionid vacio';
        return false;
    }

    $section = $DB->get_record('course_sections', ['id' => $class->coursesectionid], 'id, course');
    if (!$section) {
        $reason = 'seccion no existe';
        return false;
    }

    if (!empty($class->corecourseid) && (int)$section->course !== (int)$class->corecourseid) {
        $reason = "seccion en curso {$section->course}, esperado {$class->corecourseid}";
        return false;
    }

    return true;
}

/**
 * Validate that the attendance cmid exists and belongs to this class course/section.
 */
function gmk_is_valid_class_attendance_module($class, &$reason = '')
{
    global $DB;

    $reason = '';
    if (empty($class->attendancemoduleid)) {
        $reason = 'attendancemoduleid vacio';
        return false;
    }

    if (empty($class->coursesectionid)) {
        $reason = 'coursesectionid vacio';
        return false;
    }

    $cmcols = $DB->get_columns('course_modules');
    $cmkeys = array_map('strtolower', array_keys($cmcols));
    $hasdeletion = in_array('deletioninprogress', $cmkeys, true);

    $cmfields = "cm.id, cm.course, cm.section, cm.instance, m.name AS modulename";
    if ($hasdeletion) {
        $cmfields .= ", cm.deletioninprogress";
    }

    $cm = $DB->get_record_sql(
        "SELECT {$cmfields}
           FROM {course_modules} cm
           JOIN {modules} m ON m.id = cm.module
          WHERE cm.id = :cmid",
        ['cmid' => (int)$class->attendancemoduleid]
    );
    if (!$cm) {
        $reason = 'course module no existe';
        return false;
    }

    if ($cm->modulename !== 'attendance') {
        $reason = "course module no es attendance ({$cm->modulename})";
        return false;
    }

    if ($hasdeletion && !empty($cm->deletioninprogress)) {
        $reason = "attendance cmid {$cm->id} en deletioninprogress";
        return false;
    }

    if (!empty($class->corecourseid) && (int)$cm->course !== (int)$class->corecourseid) {
        $reason = "attendance en curso {$cm->course}, esperado {$class->corecourseid}";
        return false;
    }

    if (!empty($class->coursesectionid) && (int)$cm->section !== (int)$class->coursesectionid) {
        $reason = "attendance en seccion {$cm->section}, esperado {$class->coursesectionid}";
        return false;
    }

    if (!$DB->record_exists('attendance', ['id' => $cm->instance])) {
        $reason = "instancia attendance {$cm->instance} no existe";
        return false;
    }

    return true;
}

/**
 * Ensure class has a valid grade category in its own course.
 *
 * Reuses an existing category by class suffix when possible and only creates one if needed.
 * Returns 0 on failure.
 */
function gmk_get_or_create_class_grade_category(&$class): int
{
    global $DB;

    if (empty($class) || empty($class->corecourseid)) {
        return 0;
    }

    $courseid = (int)$class->corecourseid;
    $classid = !empty($class->id) ? (int)$class->id : 0;
    $categoryid = !empty($class->gradecategoryid) ? (int)$class->gradecategoryid : 0;

    if ($categoryid > 0 && $DB->record_exists('grade_categories', ['id' => $categoryid, 'courseid' => $courseid])) {
        if ((int)$DB->get_field('grade_categories', 'aggregateonlygraded', ['id' => $categoryid]) === 0) {
            $DB->set_field('grade_categories', 'aggregateonlygraded', 1, ['id' => $categoryid]);
        }
        return $categoryid;
    }

    if ($classid > 0) {
        $existing = $DB->get_record_sql(
            "SELECT id
               FROM {grade_categories}
              WHERE courseid = :courseid
                AND " . $DB->sql_like('fullname', ':suffix') . "
           ORDER BY id ASC
              LIMIT 1",
            ['courseid' => $courseid, 'suffix' => '%-' . $classid . ' grade category']
        );
        if ($existing) {
            $categoryid = (int)$existing->id;
            if ((int)$DB->get_field('grade_categories', 'aggregateonlygraded', ['id' => $categoryid]) === 0) {
                $DB->set_field('grade_categories', 'aggregateonlygraded', 1, ['id' => $categoryid]);
            }
            $class->gradecategoryid = $categoryid;
            if ($classid > 0) {
                $DB->set_field('gmk_class', 'gradecategoryid', $categoryid, ['id' => $classid]);
            }
            return $categoryid;
        }
    }

    try {
        $categoryid = (int)create_class_grade_category($class);
    } catch (\Throwable $e) {
        gmk_log("WARNING: gmk_get_or_create_class_grade_category fallo classid={$classid} courseid={$courseid}: " . $e->getMessage());
        return 0;
    }

    if ($categoryid > 0) {
        $class->gradecategoryid = $categoryid;
        if ($classid > 0) {
            $DB->set_field('gmk_class', 'gradecategoryid', $categoryid, ['id' => $classid]);
        }
    }

    return $categoryid;
}

/**
 * Move gradable module grade_items into the provided class category.
 *
 * Returns number of grade_items updated.
 */
function gmk_move_module_grade_items_to_class_category(int $courseid, string $modname, int $iteminstance, int $categoryid): int
{
    global $DB;

    $courseid = (int)$courseid;
    $iteminstance = (int)$iteminstance;
    $categoryid = (int)$categoryid;
    if ($courseid <= 0 || $iteminstance <= 0 || $categoryid <= 0 || $modname === '') {
        return 0;
    }

    $items = $DB->get_records('grade_items', [
        'courseid' => $courseid,
        'itemtype' => 'mod',
        'itemmodule' => $modname,
        'iteminstance' => $iteminstance
    ], 'id ASC', 'id,categoryid');

    if (empty($items)) {
        return 0;
    }

    $updated = 0;
    foreach ($items as $item) {
        if ((int)$item->categoryid === $categoryid) {
            continue;
        }
        $DB->set_field('grade_items', 'categoryid', $categoryid, ['id' => (int)$item->id]);
        $updated++;
    }

    return $updated;
}

/**
 * Resolve a Moodle module id by name, tolerating accidental duplicate rows.
 */
function gmk_get_module_id_by_name($modulename)
{
    global $DB;

    $mods = $DB->get_records('modules', ['name' => $modulename], 'id ASC', 'id,name');
    if (empty($mods)) {
        throw new \Exception("No existe el modulo '{$modulename}' en la tabla modules");
    }

    $first = reset($mods);
    if (count($mods) > 1) {
        gmk_log(
            "WARNING: Se encontraron " . count($mods) . " registros en modules para '{$modulename}' " .
            "(ids=" . implode(',', array_keys($mods)) . "). Se usara id={$first->id}."
        );
    }

    return (int)$first->id;
}

/**
 * Normalize malformed course grade item rows that break grade_update() during module creation.
 *
 * In Moodle, course-grade items must point to the root grade category through iteminstance.
 * Legacy corruption may leave duplicate/malformed rows and break grade recalculation.
 */
function gmk_heal_course_gradebook_course_item($courseid) {
    global $DB;

    $courseid = (int)$courseid;
    if ($courseid <= 0) {
        return;
    }

    $rootcat = $DB->get_record_sql(
        "SELECT id FROM {grade_categories}
          WHERE courseid = :courseid
            AND (parent IS NULL OR parent = 0)
       ORDER BY CASE WHEN depth = 1 THEN 0 ELSE 1 END, id ASC
          LIMIT 1",
        ['courseid' => $courseid]
    );
    $rootcatid = $rootcat ? (int)$rootcat->id : 0;
    if ($rootcatid <= 0) {
        try {
            $coursecat = \grade_category::fetch_course_category($courseid);
            if ($coursecat && !empty($coursecat->id)) {
                $rootcatid = (int)$coursecat->id;
            }
        } catch (\Throwable $e) {
            gmk_log("WARNING: gradebook heal - no se pudo crear/fetch root category courseid={$courseid}: " . $e->getMessage());
        }
    }

    $courseitems = $DB->get_records('grade_items', ['courseid' => $courseid, 'itemtype' => 'course'], 'id ASC', 'id,iteminstance,categoryid');
    if (empty($courseitems)) {
        return;
    }

    $valid = [];
    foreach ($courseitems as $it) {
        $inst = (int)$it->iteminstance;
        if ($rootcatid > 0) {
            if ($inst === $rootcatid) {
                $valid[] = $it;
            }
        } else if ($inst > 0) {
            $valid[] = $it;
        }
    }

    // Canonical keep item:
    // - prefer first valid iteminstance=rootcategoryid
    // - otherwise salvage first row and normalize it.
    $keep = null;
    if (!empty($valid)) {
        $keep = reset($valid);
    } else {
        $keep = reset($courseitems);
        if ($keep) {
            if ($rootcatid > 0) {
                $DB->set_field('grade_items', 'iteminstance', $rootcatid, ['id' => (int)$keep->id]);
                gmk_log("INFO: gradebook heal - course item {$keep->id} iteminstance corregido a root {$rootcatid} (courseid={$courseid})");
            }
        }
    }

    if (!$keep) {
        return;
    }

    $keepid = (int)$keep->id;
    if ($rootcatid > 0) {
        $keepinst = $DB->get_field('grade_items', 'iteminstance', ['id' => $keepid]);
        if ((int)$keepinst !== $rootcatid) {
            $DB->set_field('grade_items', 'iteminstance', $rootcatid, ['id' => $keepid]);
            gmk_log("INFO: gradebook heal - course item {$keepid} iteminstance ajustado a root {$rootcatid} (courseid={$courseid})");
        }
        $keepcat = $DB->get_field('grade_items', 'categoryid', ['id' => $keepid]);
        if (!empty($keepcat)) {
            $DB->set_field('grade_items', 'categoryid', null, ['id' => $keepid]);
            gmk_log("INFO: gradebook heal - course item {$keepid} categoryid limpiado (courseid={$courseid})");
        }
    }

    // Remove any extra course items (valid duplicates or malformed rows).
    foreach ($courseitems as $it) {
        $itid = (int)$it->id;
        if ($itid === $keepid) {
            continue;
        }
        gmk_merge_grade_item_grades($itid, $keepid);
        $DB->delete_records('grade_items', ['id' => $itid]);
        gmk_log("INFO: gradebook heal - course item duplicado/malformado eliminado id={$itid} keep={$keepid} (courseid={$courseid})");
    }
}

/**
 * Detects the "more than one record in read()" family of Moodle errors.
 */
function gmk_is_duplicate_read_error($message): bool {
    $msg = gmk_fix_mojibake_text((string)$message);
    if (function_exists('mb_strtolower')) {
        $msg = mb_strtolower($msg);
    } else {
        $msg = strtolower($msg);
    }
    return (
        strpos($msg, 'more than one record in read') !== false ||
        strpos($msg, 'mas de un registro en lectura') !== false ||
        strpos($msg, 'más de un registro en lectura') !== false
    );
}

/**
 * Rebuild grade category paths/depth recursively from a parent node.
 */
function gmk_rebuild_grade_category_tree(int $parentid, string $parentpath, int $depth, int $maxdepth = 30): void {
    global $DB;

    if ($depth > $maxdepth) {
        gmk_log("WARNING: gradebook repair maxdepth alcanzado parent={$parentid}");
        return;
    }

    $children = $DB->get_records('grade_categories', ['parent' => $parentid], 'id ASC', 'id,parent,depth,path');
    foreach ($children as $child) {
        $newpath = $parentpath . $child->id . '/';
        if ((int)$child->depth !== $depth) {
            $DB->set_field('grade_categories', 'depth', $depth, ['id' => (int)$child->id]);
        }
        if ((string)$child->path !== $newpath) {
            $DB->set_field('grade_categories', 'path', $newpath, ['id' => (int)$child->id]);
        }
        gmk_rebuild_grade_category_tree((int)$child->id, $newpath, $depth + 1, $maxdepth);
    }
}

/**
 * Move grade rows from a duplicate grade_item into a canonical one.
 *
 * Returns number of processed source grade rows.
 */
function gmk_merge_grade_item_grades(int $sourceitemid, int $targetitemid): int {
    global $DB;

    $sourceitemid = (int)$sourceitemid;
    $targetitemid = (int)$targetitemid;
    if ($sourceitemid <= 0 || $targetitemid <= 0 || $sourceitemid === $targetitemid) {
        return 0;
    }

    $processed = 0;
    $sourcegrades = $DB->get_records(
        'grade_grades',
        ['itemid' => $sourceitemid],
        'id ASC',
        'id,userid,rawgrade,finalgrade,rawgrademax,rawgrademin,rawscaleid,overridden,excluded,feedback,feedbackformat,information,informationformat'
    );

    foreach ($sourcegrades as $gg) {
        // Avoid get_record() warnings when legacy corruption left duplicate rows per (itemid, userid).
        $existing = $DB->get_record_sql(
            "SELECT id, rawgrade, finalgrade, rawgrademax, rawgrademin, rawscaleid, feedback, information
               FROM {grade_grades}
              WHERE itemid = :itemid
                AND userid = :userid
           ORDER BY id ASC LIMIT 1",
            ['itemid' => $targetitemid, 'userid' => (int)$gg->userid]
        );

        if ($existing) {
            $upd = new stdClass();
            $upd->id = (int)$existing->id;
            $changed = false;

            if ($existing->finalgrade === null && $gg->finalgrade !== null) {
                $upd->finalgrade = $gg->finalgrade;
                $changed = true;
            }
            if ($existing->rawgrade === null && $gg->rawgrade !== null) {
                $upd->rawgrade = $gg->rawgrade;
                $changed = true;
            }
            if ($existing->rawgrademax === null && $gg->rawgrademax !== null) {
                $upd->rawgrademax = $gg->rawgrademax;
                $changed = true;
            }
            if ($existing->rawgrademin === null && $gg->rawgrademin !== null) {
                $upd->rawgrademin = $gg->rawgrademin;
                $changed = true;
            }
            if ($existing->rawscaleid === null && $gg->rawscaleid !== null) {
                $upd->rawscaleid = $gg->rawscaleid;
                $changed = true;
            }
            if (empty($existing->feedback) && !empty($gg->feedback)) {
                $upd->feedback = $gg->feedback;
                $upd->feedbackformat = $gg->feedbackformat;
                $changed = true;
            }
            if (empty($existing->information) && !empty($gg->information)) {
                $upd->information = $gg->information;
                $upd->informationformat = $gg->informationformat;
                $changed = true;
            }

            if ($changed) {
                $upd->timemodified = time();
                $DB->update_record('grade_grades', $upd);
            }

            $DB->delete_records('grade_grades', ['id' => (int)$gg->id]);
            $processed++;
            continue;
        }

        $DB->set_field('grade_grades', 'itemid', $targetitemid, ['id' => (int)$gg->id]);
        $processed++;
    }

    return $processed;
}

/**
 * Repairs duplicate root categories / malformed course grade items for one course.
 *
 * @return array{
 *   rootCandidates:int,
 *   rootcats:int,
 *   courseitems:int,
 *   canonicalRootId:int,
 *   mergedRoots:int,
 *   deletedCourseItems:int,
 *   relinkedCourseItems:int
 * }
 */
function gmk_repair_course_gradebook_duplicates(int $courseid): array {
    global $DB, $CFG;

    require_once($CFG->libdir . '/gradelib.php');

    $stats = [
        'rootCandidates' => 0,
        'rootcats' => 0,
        'courseitems' => 0,
        'canonicalRootId' => 0,
        'mergedRoots' => 0,
        'deletedCourseItems' => 0,
        'relinkedCourseItems' => 0,
        'deletedMalformedCourseItems' => 0,
        'createdCourseItems' => 0,
        'fixedOrphanCategoryItems' => 0,
        'dedupedCategoryItems' => 0,
        'mergedGradeRows' => 0,
        'fixedInvalidParents' => 0,
        'fixedCycles' => 0,
        'fixedInvalidItemCategories' => 0,
        'fixedCategoryItemParentLinks' => 0,
        'fixedInvalidAggregateItemInstances' => 0,
    ];

    $courseid = (int)$courseid;
    if ($courseid <= 0) {
        return $stats;
    }

    // First, normalize malformed course item instance/category links.
    gmk_heal_course_gradebook_course_item($courseid);

    // Sanitize parent links before any tree traversal:
    // - self-parent
    // - missing parent
    // - simple parent cycles
    $allcats = $DB->get_records('grade_categories', ['courseid' => $courseid], 'id ASC', 'id,parent');
    if (!empty($allcats)) {
        $allcatids = array_map('intval', array_keys($allcats));
        foreach ($allcats as $catid => $catrow) {
            $catid = (int)$catid;
            $parentid = (int)$catrow->parent;
            if ($parentid <= 0) {
                continue;
            }
            $parentexists = in_array($parentid, $allcatids, true);
            $selfparent = ($parentid === $catid);
            if ($selfparent || !$parentexists) {
                $DB->set_field('grade_categories', 'parent', null, ['id' => $catid]);
                $allcats[$catid]->parent = null;
                $stats['fixedInvalidParents']++;
            }
        }

        $parentmap = [];
        foreach ($allcats as $catid => $catrow) {
            $parentmap[(int)$catid] = (int)$catrow->parent;
        }
        foreach (array_keys($parentmap) as $startid) {
            $startid = (int)$startid;
            $visited = [];
            $current = $startid;
            while (isset($parentmap[$current]) && (int)$parentmap[$current] > 0) {
                if (isset($visited[$current])) {
                    // Break cycle by making the repeated node root-level.
                    $DB->set_field('grade_categories', 'parent', null, ['id' => $current]);
                    $parentmap[$current] = 0;
                    $stats['fixedCycles']++;
                    break;
                }
                $visited[$current] = true;
                $next = (int)$parentmap[$current];
                if (!isset($parentmap[$next])) {
                    break;
                }
                $current = $next;
            }
        }
    }

    // Ensure there is at least one root candidate.
    // A course can have many grade_categories; pick one deterministically without get_record() duplicate warnings.
    $anycat = $DB->get_record_sql(
        "SELECT id
           FROM {grade_categories}
          WHERE courseid = :courseid
       ORDER BY id ASC LIMIT 1",
        ['courseid' => $courseid]
    );
    if (!$anycat) {
        // Last-resort root creation for heavily corrupted courses.
        try {
            $coursecat = \grade_category::fetch_course_category($courseid);
            if ($coursecat && !empty($coursecat->id)) {
                $anycat = (object)['id' => (int)$coursecat->id];
            }
        } catch (\Throwable $e) {
            gmk_log("WARNING: gradebook repair no pudo crear/fetch root category courseid={$courseid}: " . $e->getMessage());
        }
    }
    if ($anycat) {
        $DB->set_field('grade_categories', 'parent', null, ['id' => (int)$anycat->id]);
    }

    $rootcandidates = $DB->get_records_select(
        'grade_categories',
        'courseid = :c AND (parent IS NULL OR parent = 0)',
        ['c' => $courseid],
        'id ASC',
        'id,courseid,parent,depth,path,fullname'
    );
    $stats['rootCandidates'] = count($rootcandidates);

    $rootcats = array_filter($rootcandidates, static function($r) {
        return (int)$r->depth === 1;
    });
    $stats['rootcats'] = count($rootcats);

    $courseitems = $DB->get_records('grade_items', [
        'courseid' => $courseid,
        'itemtype' => 'course'
    ], 'id ASC', 'id,iteminstance,categoryid');
    $stats['courseitems'] = count($courseitems);

    $rootids = array_map('intval', array_keys($rootcandidates));
    $canonicalrootid = 0;
    foreach ($courseitems as $it) {
        $inst = (int)$it->iteminstance;
        if ($inst > 0 && in_array($inst, $rootids, true)) {
            $canonicalrootid = $inst;
            break;
        }
    }
    if ($canonicalrootid <= 0 && !empty($rootcats)) {
        $canonicalrootid = (int)array_key_first($rootcats);
    }
    if ($canonicalrootid <= 0 && !empty($rootids)) {
        $canonicalrootid = (int)min($rootids);
    }
    if ($canonicalrootid <= 0 && $anycat) {
        $canonicalrootid = (int)$anycat->id;
    }
    $stats['canonicalRootId'] = $canonicalrootid;

    if ($canonicalrootid > 0) {
        // Fix aggregate grade_items (course/category) that point to missing category rows.
        // These rows trigger "Creating default object from empty value" inside grade_category::get_children().
        $brokenaggitems = $DB->get_records_sql(
            "SELECT gi.id, gi.itemtype, gi.iteminstance, gi.categoryid
               FROM {grade_items} gi
          LEFT JOIN {grade_categories} gc
                 ON gc.id = gi.iteminstance
                AND gc.courseid = gi.courseid
              WHERE gi.courseid = :courseid
                AND gi.itemtype IN ('course', 'category')
                AND (gi.iteminstance IS NULL OR gi.iteminstance = 0 OR gc.id IS NULL)
           ORDER BY gi.id ASC",
            ['courseid' => $courseid]
        );
        foreach ($brokenaggitems as $it) {
            $iid = (int)$it->id;
            $DB->set_field('grade_items', 'iteminstance', $canonicalrootid, ['id' => $iid]);
            if ($it->itemtype === 'course' && !empty($it->categoryid)) {
                $DB->set_field('grade_items', 'categoryid', null, ['id' => $iid]);
            }
            $stats['fixedInvalidAggregateItemInstances']++;
        }

        foreach ($rootcandidates as $rid => $cat) {
            $rid = (int)$rid;
            if ($rid === $canonicalrootid) {
                continue;
            }

            // Move child categories and grade items to canonical root.
            if ($DB->record_exists('grade_categories', ['parent' => $rid])) {
                $DB->set_field('grade_categories', 'parent', $canonicalrootid, ['parent' => $rid]);
            }
            if ($DB->record_exists('grade_items', ['categoryid' => $rid])) {
                $DB->set_field('grade_items', 'categoryid', $canonicalrootid, ['categoryid' => $rid]);
            }
            if ($DB->record_exists('grade_items', ['courseid' => $courseid, 'itemtype' => 'category', 'iteminstance' => $rid])) {
                $DB->set_field('grade_items', 'iteminstance', $canonicalrootid, [
                    'courseid' => $courseid,
                    'itemtype' => 'category',
                    'iteminstance' => $rid
                ]);
            }

            $DB->delete_records('grade_categories', ['id' => $rid]);
            $stats['mergedRoots']++;
        }

        // Ensure canonical root has valid root shape, then fix descendants.
        $DB->set_field('grade_categories', 'parent', null, ['id' => $canonicalrootid]);
        $DB->set_field('grade_categories', 'depth', 1, ['id' => $canonicalrootid]);
        $DB->set_field('grade_categories', 'path', '/' . $canonicalrootid . '/', ['id' => $canonicalrootid]);
        gmk_rebuild_grade_category_tree($canonicalrootid, '/' . $canonicalrootid . '/', 2);

        // Sanitize broken/looping parent links that can break get_children recursion.
        $allcats = $DB->get_records('grade_categories', ['courseid' => $courseid], 'id ASC', 'id,parent');
        $allcatids = array_map('intval', array_keys($allcats));
        foreach ($allcats as $catid => $catrow) {
            $catid = (int)$catid;
            if ($catid === $canonicalrootid) {
                continue;
            }
            $parentid = (int)$catrow->parent;
            $parentexists = ($parentid > 0) && in_array($parentid, $allcatids, true);
            $selfparent = ($parentid === $catid);
            if ($selfparent || !$parentexists) {
                $DB->set_field('grade_categories', 'parent', $canonicalrootid, ['id' => $catid]);
                $allcats[$catid]->parent = $canonicalrootid;
                $stats['fixedInvalidParents']++;
            }
        }
        // Ensure all chains eventually reach root; break cycles/disconnected chains.
        $parentmap = [];
        foreach ($allcats as $catid => $catrow) {
            $parentmap[(int)$catid] = (int)$catrow->parent;
        }
        foreach ($parentmap as $catid => $parentid) {
            $catid = (int)$catid;
            if ($catid === $canonicalrootid) {
                continue;
            }
            $seen = [];
            $current = $catid;
            $ok = false;
            while (true) {
                $p = isset($parentmap[$current]) ? (int)$parentmap[$current] : 0;
                if ($p <= 0 || $p === $canonicalrootid) {
                    $ok = true;
                    break;
                }
                if (!isset($parentmap[$p]) || isset($seen[$p])) {
                    $ok = false;
                    break;
                }
                $seen[$p] = true;
                $current = $p;
            }
            if (!$ok) {
                $DB->set_field('grade_categories', 'parent', $canonicalrootid, ['id' => $catid]);
                $parentmap[$catid] = $canonicalrootid;
                $stats['fixedCycles']++;
            }
        }
        gmk_rebuild_grade_category_tree($canonicalrootid, '/' . $canonicalrootid . '/', 2);
    }

    // Fix orphan category-total items (iteminstance points to missing category).
    $categoryitems = $DB->get_records('grade_items', [
        'courseid' => $courseid,
        'itemtype' => 'category'
    ], 'id ASC', 'id,courseid,iteminstance,categoryid');
    foreach ($categoryitems as $it) {
        $inst = (int)$it->iteminstance;
        $existscat = ($inst > 0) ? $DB->record_exists('grade_categories', ['id' => $inst, 'courseid' => $courseid]) : false;
        if ($existscat) {
            continue;
        }

        if ($canonicalrootid > 0) {
            $DB->set_field('grade_items', 'iteminstance', $canonicalrootid, ['id' => (int)$it->id]);
            if ((int)$it->categoryid !== $canonicalrootid) {
                $DB->set_field('grade_items', 'categoryid', $canonicalrootid, ['id' => (int)$it->id]);
            }
            $stats['fixedOrphanCategoryItems']++;
        } else {
            $hasgrades = $DB->record_exists('grade_grades', ['itemid' => (int)$it->id]);
            if (!$hasgrades) {
                $DB->delete_records('grade_items', ['id' => (int)$it->id]);
                $stats['fixedOrphanCategoryItems']++;
            }
        }
    }

    // Deduplicate category-total grade items by iteminstance (must be unique per category).
    $categoryitems = $DB->get_records('grade_items', [
        'courseid' => $courseid,
        'itemtype' => 'category'
    ], 'id ASC', 'id,iteminstance');
    $byinstance = [];
    foreach ($categoryitems as $it) {
        $iid = (int)$it->iteminstance;
        if ($iid <= 0) {
            continue;
        }
        if (!isset($byinstance[$iid])) {
            $byinstance[$iid] = [];
        }
        $byinstance[$iid][] = (int)$it->id;
    }
    foreach ($byinstance as $iid => $itemids) {
        if (count($itemids) <= 1) {
            continue;
        }

        $keepid = 0;
        foreach ($itemids as $candidate) {
            if ($DB->record_exists('grade_grades', ['itemid' => (int)$candidate])) {
                $keepid = (int)$candidate;
                break;
            }
        }
        if ($keepid <= 0) {
            $keepid = (int)$itemids[0];
        }

        foreach ($itemids as $dupitemid) {
            $dupitemid = (int)$dupitemid;
            if ($dupitemid === $keepid) {
                continue;
            }
            $stats['mergedGradeRows'] += gmk_merge_grade_item_grades($dupitemid, $keepid);
            $DB->delete_records('grade_items', ['id' => $dupitemid]);
            $stats['dedupedCategoryItems']++;
        }
    }

    // Ensure a course total grade_item exists (itemtype=course, iteminstance=rootcategoryid).
    $courseitems = $DB->get_records('grade_items', [
        'courseid' => $courseid,
        'itemtype' => 'course'
    ], 'id ASC', 'id,iteminstance,categoryid');
    if (empty($courseitems) && $canonicalrootid > 0) {
        try {
            $courseitem = new \grade_item();
            $courseitem->courseid = $courseid;
            $courseitem->categoryid = null;
            $courseitem->itemtype = 'course';
            $courseitem->iteminstance = $canonicalrootid;
            $courseitem->itemnumber = 0;
            $courseitem->gradetype = GRADE_TYPE_VALUE;
            $courseitem->grademax = 100;
            $courseitem->grademin = 0;
            $courseitem->sortorder = 1;
            $courseitem->insert();
            $stats['createdCourseItems']++;
        } catch (\Throwable $ce) {
            gmk_log("WARNING: gradebook repair no pudo crear course grade_item courseid={$courseid}: " . $ce->getMessage());
        }
    }

    // Deduplicate course grade items if multiple rows still exist.
    $courseitems = $DB->get_records('grade_items', [
        'courseid' => $courseid,
        'itemtype' => 'course'
    ], 'id ASC', 'id,iteminstance,categoryid');

    if (count($courseitems) > 1) {
        $keep = null;
        foreach ($courseitems as $it) {
            if ($canonicalrootid > 0 && (int)$it->iteminstance === $canonicalrootid) {
                $keep = $it;
                break;
            }
        }
        if (!$keep) {
            $keep = reset($courseitems);
        }
        $keepid = (int)$keep->id;

        foreach ($courseitems as $itid => $it) {
            $itid = (int)$itid;
            if ($itid === $keepid) {
                continue;
            }
            $stats['mergedGradeRows'] += gmk_merge_grade_item_grades($itid, $keepid);
            $DB->delete_records('grade_items', ['id' => $itid]);
            $stats['deletedCourseItems']++;
        }
    }

    if ($canonicalrootid > 0) {
        $courseitems = $DB->get_records('grade_items', [
            'courseid' => $courseid,
            'itemtype' => 'course'
        ], 'id ASC', 'id,iteminstance,categoryid');
        foreach ($courseitems as $it) {
            $changed = false;
            if ((int)$it->iteminstance !== $canonicalrootid) {
                $DB->set_field('grade_items', 'iteminstance', $canonicalrootid, ['id' => (int)$it->id]);
                $changed = true;
            }
            if (!empty($it->categoryid)) {
                $DB->set_field('grade_items', 'categoryid', null, ['id' => (int)$it->id]);
                $changed = true;
            }
            if ($changed) {
                $stats['relinkedCourseItems']++;
            }
        }

        // Fix any non-course/non-category grade_item that points to an invalid category.
        $invaliditemcats = $DB->get_records_sql(
            "SELECT gi.id, gi.itemtype, gi.itemmodule, gi.iteminstance, gi.categoryid
               FROM {grade_items} gi
          LEFT JOIN {grade_categories} gc
                 ON gc.id = gi.categoryid
                AND gc.courseid = gi.courseid
              WHERE gi.courseid = :courseid
                AND gi.itemtype <> 'course'
                AND gi.itemtype <> 'category'
                AND (gi.categoryid IS NULL OR gi.categoryid = 0 OR gc.id IS NULL)
           ORDER BY gi.id ASC",
            ['courseid' => $courseid]
        );
        foreach ($invaliditemcats as $it) {
            $DB->set_field('grade_items', 'categoryid', $canonicalrootid, ['id' => (int)$it->id]);
            $stats['fixedInvalidItemCategories']++;
        }

        // Normalize category-total items parent link to match the real category parent.
        $catsmap = $DB->get_records('grade_categories', ['courseid' => $courseid], 'id ASC', 'id,parent');
        $catitems = $DB->get_records('grade_items', ['courseid' => $courseid, 'itemtype' => 'category'], 'id ASC', 'id,iteminstance,categoryid');
        foreach ($catitems as $it) {
            $inst = (int)$it->iteminstance;
            if (!isset($catsmap[$inst])) {
                continue;
            }
            $expectedparent = (int)$catsmap[$inst]->parent;
            $currentparent = (int)$it->categoryid;
            if ($expectedparent > 0) {
                if ($currentparent !== $expectedparent) {
                    $DB->set_field('grade_items', 'categoryid', $expectedparent, ['id' => (int)$it->id]);
                    $stats['fixedCategoryItemParentLinks']++;
                }
            } else if (!empty($it->categoryid)) {
                $DB->set_field('grade_items', 'categoryid', null, ['id' => (int)$it->id]);
                $stats['fixedCategoryItemParentLinks']++;
            }
        }
    }

    // Remove malformed/duplicate "course total" items, keeping only one linked to root category.
    // These legacy rows are the main reason checklist still reports:
    // - course_items_wrong_iteminstance
    // - duplicate_course_items
    $allcourseitems = $DB->get_records('grade_items', [
        'courseid' => $courseid,
        'itemtype' => 'course'
    ], 'id ASC', 'id,iteminstance,categoryid');

    if (!empty($allcourseitems)) {
        $keepcourseitemid = 0;
        foreach ($allcourseitems as $it) {
            if ($canonicalrootid > 0 && (int)$it->iteminstance === $canonicalrootid) {
                $keepcourseitemid = (int)$it->id;
                break;
            }
        }

        // If no canonical exists, salvage the first one.
        if ($keepcourseitemid <= 0) {
            $first = reset($allcourseitems);
            if ($first) {
                $keepcourseitemid = (int)$first->id;
                if ($canonicalrootid > 0) {
                    $DB->set_field('grade_items', 'iteminstance', $canonicalrootid, ['id' => $keepcourseitemid]);
                }
            }
        }

        if ($keepcourseitemid > 0 && $canonicalrootid > 0) {
            $keepinst = $DB->get_field('grade_items', 'iteminstance', ['id' => $keepcourseitemid]);
            if ((int)$keepinst !== $canonicalrootid) {
                $DB->set_field('grade_items', 'iteminstance', $canonicalrootid, ['id' => $keepcourseitemid]);
                $stats['relinkedCourseItems']++;
            }
            $keepcat = $DB->get_field('grade_items', 'categoryid', ['id' => $keepcourseitemid]);
            if (!empty($keepcat)) {
                $DB->set_field('grade_items', 'categoryid', null, ['id' => $keepcourseitemid]);
                $stats['relinkedCourseItems']++;
            }
        }

        if ($keepcourseitemid > 0) {
            foreach ($allcourseitems as $mci) {
                $mid = (int)$mci->id;
                if ($mid <= 0 || $mid === $keepcourseitemid) {
                    continue;
                }
                $stats['mergedGradeRows'] += gmk_merge_grade_item_grades($mid, $keepcourseitemid);
                $DB->delete_records('grade_items', ['id' => $mid]);
                $stats['deletedMalformedCourseItems']++;
            }
        }
    }

    return $stats;
}

/**
 * True if the course module id is linked in the section sequence.
 */
function gmk_section_sequence_contains_cmid($sectionid, $cmid)
{
    global $DB;

    if (empty($sectionid) || empty($cmid)) {
        return false;
    }

    $sequence = $DB->get_field('course_sections', 'sequence', ['id' => (int)$sectionid]);
    if ($sequence === false || $sequence === null || $sequence === '') {
        return false;
    }

    $cmids = array_values(array_filter(array_map('intval', explode(',', (string)$sequence))));
    return in_array((int)$cmid, $cmids, true);
}

/**
 * Remove invalid cmids from a section sequence.
 * Invalid means cmid does not exist, or belongs to a different course/section.
 *
 * @param int $sectionid
 * @param bool $rebuildcache
 * @return array{updated:bool,courseid:int,sectionid:int,before:string,after:string,removed:int[]}
 */
function gmk_prune_invalid_section_sequence($sectionid, $rebuildcache = true)
{
    global $DB, $CFG;

    $out = [
        'updated' => false,
        'courseid' => 0,
        'sectionid' => (int)$sectionid,
        'before' => '',
        'after' => '',
        'removed' => [],
    ];

    $sectionid = (int)$sectionid;
    if ($sectionid <= 0) {
        return $out;
    }

    $section = $DB->get_record('course_sections', ['id' => $sectionid], 'id,course,sequence', IGNORE_MISSING);
    if (!$section) {
        return $out;
    }

    $out['courseid'] = (int)$section->course;
    $sequence = trim((string)$section->sequence);
    $out['before'] = $sequence;
    if ($sequence === '') {
        $out['after'] = '';
        return $out;
    }

    // Normalize input sequence first (remove invalid tokens and duplicates preserving order).
    $parsed = [];
    $seen = [];
    foreach (explode(',', $sequence) as $raw) {
        $cmid = (int)trim((string)$raw);
        if ($cmid <= 0 || isset($seen[$cmid])) {
            continue;
        }
        $seen[$cmid] = true;
        $parsed[] = $cmid;
    }

    if (empty($parsed)) {
        $newsequence = '';
        if ($newsequence !== $sequence) {
            $DB->set_field('course_sections', 'sequence', $newsequence, ['id' => $sectionid]);
            $out['updated'] = true;
            if (!empty($section->course) && $rebuildcache) {
                if (!function_exists('rebuild_course_cache')) {
                    require_once($CFG->libdir . '/modinfolib.php');
                }
                rebuild_course_cache((int)$section->course, true);
            }
        }
        $out['after'] = $newsequence;
        return $out;
    }

    list($insql, $inparams) = $DB->get_in_or_equal($parsed, SQL_PARAMS_NAMED, 'cmid');
    $params = $inparams + [
        'courseid' => (int)$section->course,
        'sectionid' => $sectionid
    ];
    $validrows = $DB->get_records_sql(
        "SELECT id
           FROM {course_modules}
          WHERE id {$insql}
            AND course = :courseid
            AND section = :sectionid",
        $params
    );
    $validset = [];
    foreach ($validrows as $row) {
        $validset[(int)$row->id] = true;
    }

    $kept = [];
    $removed = [];
    foreach ($parsed as $cmid) {
        if (!empty($validset[$cmid])) {
            $kept[] = $cmid;
        } else {
            $removed[] = $cmid;
        }
    }

    $newsequence = implode(',', $kept);
    $out['after'] = $newsequence;
    $out['removed'] = $removed;

    if ($newsequence !== $sequence) {
        $DB->set_field('course_sections', 'sequence', $newsequence, ['id' => $sectionid]);
        $out['updated'] = true;
        if (!empty($section->course) && $rebuildcache) {
            if (!function_exists('rebuild_course_cache')) {
                require_once($CFG->libdir . '/modinfolib.php');
            }
            rebuild_course_cache((int)$section->course, true);
        }
    }

    return $out;
}

/**
 * Repair sequences for all sections in a course, removing orphan cmids.
 *
 * @param int $courseid
 * @param bool $rebuildcache
 * @return array{updatedsections:int,removedcmids:int,removedlist:int[]}
 */
function gmk_prune_invalid_course_section_sequences($courseid, $rebuildcache = true)
{
    global $DB, $CFG;

    $courseid = (int)$courseid;
    $summary = [
        'updatedsections' => 0,
        'removedcmids' => 0,
        'removedlist' => [],
    ];
    if ($courseid <= 0) {
        return $summary;
    }

    $sections = $DB->get_records('course_sections', ['course' => $courseid], 'id ASC', 'id');
    foreach ($sections as $section) {
        $res = gmk_prune_invalid_section_sequence((int)$section->id, false);
        if (!empty($res['updated'])) {
            $summary['updatedsections']++;
        }
        if (!empty($res['removed'])) {
            foreach ($res['removed'] as $rid) {
                $summary['removedlist'][(int)$rid] = (int)$rid;
            }
        }
    }

    $summary['removedlist'] = array_values($summary['removedlist']);
    $summary['removedcmids'] = count($summary['removedlist']);

    if ($rebuildcache && ($summary['updatedsections'] > 0 || $summary['removedcmids'] > 0)) {
        if (!function_exists('rebuild_course_cache')) {
            require_once($CFG->libdir . '/modinfolib.php');
        }
        rebuild_course_cache($courseid, true);
    }

    return $summary;
}

/**
 * Ensure a course module id is present in section sequence for Moodle course display.
 */
function gmk_ensure_cmid_in_section_sequence($sectionid, $cmid)
{
    global $DB;

    $sectionid = (int)$sectionid;
    $cmid = (int)$cmid;
    if ($sectionid <= 0 || $cmid <= 0) {
        return false;
    }

    static $sanitizedsections = [];
    if (empty($sanitizedsections[$sectionid])) {
        gmk_prune_invalid_section_sequence($sectionid, true);
        $sanitizedsections[$sectionid] = true;
    }

    $section = $DB->get_record('course_sections', ['id' => $sectionid], 'id,sequence', MUST_EXIST);
    $sequence = trim((string)$section->sequence);
    $cmids = $sequence === '' ? [] : array_values(array_filter(array_map('intval', explode(',', $sequence))));
    if (in_array($cmid, $cmids, true)) {
        return true;
    }

    // Remove the cmid from any OTHER section sequence where it currently sits.
    $currentSection = (int)$DB->get_field('course_modules', 'section', ['id' => $cmid]);
    if ($currentSection && $currentSection !== $sectionid) {
        $otherSection = $DB->get_record('course_sections', ['id' => $currentSection], 'id,sequence');
        if ($otherSection) {
            $otherSeq = trim((string)$otherSection->sequence);
            $otherCmids = $otherSeq === '' ? [] : array_values(array_filter(array_map('intval', explode(',', $otherSeq))));
            $otherCmids = array_values(array_filter($otherCmids, fn($x) => $x !== $cmid));
            $DB->set_field('course_sections', 'sequence', implode(',', $otherCmids), ['id' => $currentSection]);
        }
        // Move the cm to the correct section.
        $DB->set_field('course_modules', 'section', $sectionid, ['id' => $cmid]);
    }

    $cmids[] = $cmid;
    $newsequence = implode(',', $cmids);
    $DB->set_field('course_sections', 'sequence', $newsequence, ['id' => $sectionid]);
    return true;
}

/**
 * Strict activity stack validation: attendance + sessions + BBB links.
 */
function gmk_is_class_activity_stack_complete($class, &$reason = '')
{
    global $DB;

    $reason = '';
    $attReason = '';
    if (!gmk_is_valid_class_attendance_module($class, $attReason)) {
        $reason = $attReason;
        return false;
    }

    $attendanceid = $DB->get_field('course_modules', 'instance', ['id' => (int)$class->attendancemoduleid]);
    if (empty($attendanceid)) {
        $reason = "attendance instance no encontrada para cmid {$class->attendancemoduleid}";
        return false;
    }

    $sessionCount = $DB->count_records('attendance_sessions', ['attendanceid' => (int)$attendanceid]);
    if ($sessionCount <= 0) {
        $reason = "attendance {$attendanceid} sin sesiones";
        return false;
    }

    $relationCount = $DB->count_records('gmk_bbb_attendance_relation', [
        'classid' => (int)$class->id,
        'attendancemoduleid' => (int)$class->attendancemoduleid
    ]);
    if ($relationCount <= 0) {
        $reason = "sin relaciones gmk_bbb_attendance_relation para la clase";
        return false;
    }

    $params = ['classid' => (int)$class->id, 'attcmid' => (int)$class->attendancemoduleid];
    $bbbRows = $DB->get_records_sql(
        "SELECT DISTINCT bbbmoduleid
           FROM {gmk_bbb_attendance_relation}
          WHERE classid = :classid
            AND attendancemoduleid = :attcmid
            AND bbbmoduleid IS NOT NULL
            AND bbbmoduleid > 0",
        $params
    );
    if (empty($bbbRows)) {
        $reason = 'sin modulos BBB vinculados a las sesiones';
        return false;
    }

    $validBBB = 0;
    foreach ($bbbRows as $row) {
        $bbbcmid = (int)$row->bbbmoduleid;
        $bbbcm = $DB->get_record_sql(
            "SELECT cm.id, cm.course, cm.section, m.name AS modulename
               FROM {course_modules} cm
               JOIN {modules} m ON m.id = cm.module
              WHERE cm.id = :cmid",
            ['cmid' => $bbbcmid]
        );
        if (!$bbbcm) {
            continue;
        }
        if ($bbbcm->modulename !== 'bigbluebuttonbn') {
            continue;
        }
        if (!empty($class->corecourseid) && (int)$bbbcm->course !== (int)$class->corecourseid) {
            continue;
        }
        if (!empty($class->coursesectionid) && (int)$bbbcm->section !== (int)$class->coursesectionid) {
            continue;
        }
        if (!gmk_section_sequence_contains_cmid((int)$class->coursesectionid, (int)$bbbcmid)) {
            continue;
        }
        $validBBB++;
    }

    if ($validBBB <= 0) {
        $reason = 'los BBB vinculados no son validos o no estan visibles en la seccion';
        return false;
    }

    return true;
}

/**
 * Recursively checks if availability JSON node contains a group condition.
 *
 * @param mixed $node
 * @param int $groupid
 * @return bool
 */
function gmk_availability_node_has_group($node, $groupid)
{
    if (!is_array($node)) {
        return false;
    }

    if (($node['type'] ?? '') === 'group' && (int)($node['id'] ?? 0) === (int)$groupid) {
        return true;
    }

    foreach ($node as $child) {
        if (is_array($child) && gmk_availability_node_has_group($child, (int)$groupid)) {
            return true;
        }
    }

    return false;
}

/**
 * Checks if section/module availability JSON references the given group.
 *
 * @param string|null $availability
 * @param int $groupid
 * @return bool
 */
function gmk_availability_has_group($availability, $groupid)
{
    if (empty($availability) || !is_string($availability)) {
        return false;
    }

    $decoded = json_decode($availability, true);
    if (!is_array($decoded)) {
        return false;
    }

    return gmk_availability_node_has_group($decoded, (int)$groupid);
}

/**
 * Refuse to delete or un-approve a class that already ended with grades in it.
 *
 * Deleting the class drops its grade category and items, and reverting its
 * approval resets the students' progress to "Disponible": both wipe the result
 * of students who finished the subject (class 9468, deleted on 2026-10-05 after
 * its students got 100). An ended class with grades must be closed instead.
 * Classes still running are not affected, so moving students and deleting an
 * in-progress class keeps working.
 *
 * @param stdClass $class gmk_class record.
 * @param string $action verb for the message ("eliminar", "revertir la aprobación de").
 * @throws moodle_exception when the class ended and some student has a grade.
 */
function gmk_require_class_without_final_grades(stdClass $class, string $action): void {
    global $DB;

    if (empty($class->enddate) || (int)$class->enddate >= time() || empty($class->gradecategoryid)) {
        return;
    }
    $graded = (int)$DB->count_records_sql(
        "SELECT COUNT(DISTINCT gg.userid)
           FROM {grade_grades} gg
           JOIN {grade_items} gi ON gi.id = gg.itemid
          WHERE gi.categoryid = :cat
            AND gi.itemtype IN ('mod', 'manual')
            AND gg.finalgrade > 0",
        ['cat' => (int)$class->gradecategoryid]
    );
    if ($graded > 0) {
        throw new moodle_exception('generalexceptionmessage', 'error', '',
            "No se puede $action la clase \"{$class->name}\": ya terminó y $graded estudiante(s) tienen " .
            'calificaciones en ella. Ciérrela para conservar sus notas.');
    }
}

function delete_class($classId, $reason = null)
{
    global $DB, $USER, $CFG;

    require_once($CFG->dirroot . '/course/lib.php');
    require_once($CFG->dirroot . '/group/lib.php');
    require_once($CFG->libdir . '/gradelib.php');

    if (is_object($classId) && !empty($classId->id)) {
        $classId = (int)$classId->id;
    }
    $classId = (int)$classId;
    if ($classId <= 0) {
        throw new \Exception('Invalid class ID.');
    }

    // Check if class is closed.
    if (is_class_closed($classId)) {
        throw new \moodle_exception('error_class_closed_modification', 'local_grupomakro_core');
    }

    $class = $DB->get_record('gmk_class', ['id' => $classId], '*', MUST_EXIST);
    gmk_require_class_without_final_grades($class, 'eliminar');
    $classid = (int)$class->id;
    $courseid = (int)($class->corecourseid ?? 0);
    $courseexists = ($courseid > 0) && $DB->record_exists('course', ['id' => $courseid]);
    $classtag = trim((string)$class->name) . '-' . $classid;

    if ($class->gradecategoryid && $courseexists) {
        // Avoid building full grade_tree to keep class deletion fast.
        $classGradeCategory = \grade_category::fetch([
            'id' => (int)$class->gradecategoryid,
            'courseid' => $courseid
        ]);
        if ($classGradeCategory) {
            $classGradeCategory->delete();
        }
    }

    // Build section/module/group targets with fallbacks so stale IDs are still cleaned.
    $sectionids = [];
    $modulecmids = [];
    $sectioncmids = [];
    $groupavailabilitycmids = [];
    $groupids = [];
    $candidatecourseids = [];
    $processedsections = [];

    if ($courseexists) {
        $candidatecourseids[$courseid] = $courseid;
    }

    if (!empty($class->coursesectionid)) {
        $sectionids[(int)$class->coursesectionid] = (int)$class->coursesectionid;
    }

    if ($courseexists && $classtag !== '-' . (int)$class->id) {
        $namedsection = $DB->get_record('course_sections', ['course' => $courseid, 'name' => $classtag], 'id', IGNORE_MULTIPLE);
        if ($namedsection) {
            $sectionids[(int)$namedsection->id] = (int)$namedsection->id;
        }
    }

    if (!empty($class->groupid)) {
        $groupids[(int)$class->groupid] = (int)$class->groupid;
    }
    if ($courseexists && $classtag !== '-' . $classid) {
        $groupbyidnumber = $DB->get_record('groups', ['courseid' => $courseid, 'idnumber' => $classtag], 'id', IGNORE_MULTIPLE);
        if ($groupbyidnumber) {
            $groupids[(int)$groupbyidnumber->id] = (int)$groupbyidnumber->id;
        }
    }

    foreach (explode(',', (string)$class->bbbmoduleids) as $bbbcmid) {
        $bbbcmid = (int)trim($bbbcmid);
        if ($bbbcmid > 0) {
            $modulecmids[$bbbcmid] = $bbbcmid;
        }
    }
    if (!empty($class->attendancemoduleid)) {
        $modulecmids[(int)$class->attendancemoduleid] = (int)$class->attendancemoduleid;
    }

    $relations = $DB->get_records('gmk_bbb_attendance_relation', ['classid' => (int)$class->id], '', 'bbbmoduleid, attendancemoduleid');
    foreach ($relations as $rel) {
        if (!empty($rel->bbbmoduleid)) {
            $modulecmids[(int)$rel->bbbmoduleid] = (int)$rel->bbbmoduleid;
        }
        if (!empty($rel->attendancemoduleid)) {
            $modulecmids[(int)$rel->attendancemoduleid] = (int)$rel->attendancemoduleid;
        }
    }

    // 1) Collect course IDs + modules from known section IDs.
    foreach ($sectionids as $sid) {
        $sid = (int)$sid;
        if ($sid <= 0 || isset($processedsections[$sid])) {
            continue;
        }
        $processedsections[$sid] = $sid;

        $sectionrec = $DB->get_record('course_sections', ['id' => $sid], 'id,course', IGNORE_MISSING);
        if (!$sectionrec || empty($sectionrec->course)) {
            continue;
        }
        $candidatecourseids[(int)$sectionrec->course] = (int)$sectionrec->course;

        $cmsinsection = $DB->get_fieldset_select(
            'course_modules',
            'id',
            'section = :sid',
            ['sid' => $sid]
        );
        foreach ($cmsinsection as $cmid) {
            $cmid = (int)$cmid;
            if ($cmid > 0) {
                $modulecmids[$cmid] = $cmid;
                $sectioncmids[$cmid] = $cmid;
            }
        }
    }

    // 2) Add fallback groups by class suffix in candidate courses.
    $classsuffix = '%-' . $classid;
    if (!empty($candidatecourseids)) {
        list($courseinsql, $courseparams) = $DB->get_in_or_equal(array_values($candidatecourseids), SQL_PARAMS_QM);
        $groupfallback = $DB->get_records_sql(
            "SELECT id
               FROM {groups}
              WHERE courseid {$courseinsql}
                AND (" . $DB->sql_like('idnumber', '?') . " OR " . $DB->sql_like('name', '?') . ")",
            array_merge($courseparams, [$classsuffix, $classsuffix])
        );
        foreach ($groupfallback as $gfb) {
            $groupids[(int)$gfb->id] = (int)$gfb->id;
        }
    }

    // 3) Expand targets from each discovered group (same strategy as debug_fix_draft).
    foreach ($groupids as $gid) {
        $gid = (int)$gid;
        if ($gid <= 0) {
            continue;
        }

        $group = $DB->get_record('groups', ['id' => $gid], 'id,courseid,idnumber', IGNORE_MISSING);
        if (!$group || empty($group->courseid)) {
            continue;
        }
        $groupcourseid = (int)$group->courseid;
        $candidatecourseids[$groupcourseid] = $groupcourseid;

        $sections = $DB->get_records(
            'course_sections',
            ['course' => $groupcourseid],
            '',
            'id,section,name,availability'
        );
        foreach ($sections as $section) {
            if ((int)$section->section <= 0) {
                continue;
            }
            $matchesname = !empty($group->idnumber) && trim((string)$section->name) === trim((string)$group->idnumber);
            $matchesavailability = gmk_availability_has_group($section->availability, $gid);
            if (!$matchesname && !$matchesavailability) {
                continue;
            }
            $sectionids[(int)$section->id] = (int)$section->id;
        }

        $modules = $DB->get_records(
            'course_modules',
            ['course' => $groupcourseid],
            '',
            'id,availability'
        );
        foreach ($modules as $cm) {
            if (!gmk_availability_has_group($cm->availability, $gid)) {
                continue;
            }
            $cmid = (int)$cm->id;
            if ($cmid > 0) {
                $modulecmids[$cmid] = $cmid;
                $groupavailabilitycmids[$cmid] = $cmid;
            }
        }
    }

    // 4) Re-scan any new sections discovered from group-based fallback.
    foreach ($sectionids as $sid) {
        $sid = (int)$sid;
        if ($sid <= 0 || isset($processedsections[$sid])) {
            continue;
        }
        $processedsections[$sid] = $sid;

        $sectionrec = $DB->get_record('course_sections', ['id' => $sid], 'id,course', IGNORE_MISSING);
        if (!$sectionrec || empty($sectionrec->course)) {
            continue;
        }
        $candidatecourseids[(int)$sectionrec->course] = (int)$sectionrec->course;

        $cmsinsection = $DB->get_fieldset_select(
            'course_modules',
            'id',
            'section = :sid',
            ['sid' => $sid]
        );
        foreach ($cmsinsection as $cmid) {
            $cmid = (int)$cmid;
            if ($cmid > 0) {
                $modulecmids[$cmid] = $cmid;
                $sectioncmids[$cmid] = $cmid;
            }
        }
    }

    // 5) Name suffix fallback: generated attendance/BBB ending in "-<classid>".
    $suffix = '%-' . $classid;
    if (!empty($candidatecourseids)) {
        list($courseinsql, $courseparams) = $DB->get_in_or_equal(array_values($candidatecourseids), SQL_PARAMS_QM);

        $attmodid = gmk_get_module_id_by_name('attendance');
        if ($attmodid) {
            $attcmids = $DB->get_fieldset_sql(
                "SELECT cm.id
                   FROM {course_modules} cm
                   JOIN {attendance} a ON a.id = cm.instance
                  WHERE cm.course {$courseinsql}
                    AND cm.module = ?
                    AND " . $DB->sql_like('a.name', '?'),
                array_merge($courseparams, [(int)$attmodid, $suffix])
            );
            foreach ($attcmids as $cmid) {
                $cmid = (int)$cmid;
                if ($cmid > 0) {
                    $modulecmids[$cmid] = $cmid;
                }
            }
        }

        $bbbmodid = gmk_get_module_id_by_name('bigbluebuttonbn');
        if ($bbbmodid) {
            $bbbcmids = $DB->get_fieldset_sql(
                "SELECT cm.id
                   FROM {course_modules} cm
                   JOIN {bigbluebuttonbn} b ON b.id = cm.instance
                  WHERE cm.course {$courseinsql}
                    AND cm.module = ?
                    AND " . $DB->sql_like('b.name', '?'),
                array_merge($courseparams, [(int)$bbbmodid, $suffix])
            );
            foreach ($bbbcmids as $cmid) {
                $cmid = (int)$cmid;
                if ($cmid > 0) {
                    $modulecmids[$cmid] = $cmid;
                }
            }
        }
    }

    // Delete section(s) first to remove activities in bulk.
    if (!empty($sectionids)) {
        foreach ($sectionids as $sid) {
            $sectionrec = $DB->get_record('course_sections', ['id' => (int)$sid], 'id,course,section', IGNORE_MISSING);
            if (!$sectionrec) {
                continue;
            }

            // Do not delete section if currently used by another class.
            if ($DB->record_exists_select(
                'gmk_class',
                'coursesectionid = :sid AND id <> :classid',
                ['sid' => (int)$sectionrec->id, 'classid' => $classid]
            )) {
                continue;
            }

            try {
                course_delete_section((int)$sectionrec->course, (int)$sectionrec->section, true, false);
            } catch (\Throwable $e) {
                // Fallback used in debug page: delete section modules one by one, then retry.
                $cms = $DB->get_records('course_modules', ['section' => (int)$sectionrec->id], '', 'id');
                foreach ($cms as $cm) {
                    $cmid = (int)$cm->id;

                    if ($DB->record_exists_select(
                        'gmk_class',
                        'id <> :classid AND attendancemoduleid = :cmid',
                        ['classid' => $classid, 'cmid' => $cmid]
                    )) {
                        continue;
                    }
                    if ($DB->record_exists_sql(
                        "SELECT 1
                           FROM {gmk_bbb_attendance_relation} r
                           JOIN {gmk_class} c ON c.id = r.classid
                          WHERE c.id <> :classid
                            AND (r.bbbmoduleid = :cmid1 OR r.attendancemoduleid = :cmid2)",
                        ['classid' => $classid, 'cmid1' => $cmid, 'cmid2' => $cmid]
                    )) {
                        continue;
                    }

                    try {
                        course_delete_module($cmid, false);
                    } catch (\Throwable $ignored) {
                        // Keep going; final cleanup below retries module deletion too.
                    }
                }

                try {
                    course_delete_section((int)$sectionrec->course, (int)$sectionrec->section, true, false);
                } catch (\Throwable $ignored) {
                    // Final module cleanup loop below may still remove leftovers.
                }
            }
        }
    }

    // Ensure leftover modules are removed (stale IDs, deleted section retries, availability links).
    foreach ($modulecmids as $cmid) {
        $cmid = (int)$cmid;
        if ($cmid <= 0) {
            continue;
        }

        $cm = $DB->get_record_sql(
            "SELECT cm.id, cm.course, cm.section, m.name AS modname
               FROM {course_modules} cm
               JOIN {modules} m ON m.id = cm.module
              WHERE cm.id = :cmid",
            ['cmid' => $cmid],
            IGNORE_MISSING
        );
        if (!$cm) {
            continue;
        }

        if (!empty($candidatecourseids) && empty($candidatecourseids[(int)$cm->course])) {
            continue;
        }

        // Never remove modules still attached to another active class.
        if ($DB->record_exists_select(
            'gmk_class',
            'id <> :classid AND attendancemoduleid = :cmid',
            ['classid' => $classid, 'cmid' => $cmid]
        )) {
            continue;
        }
        if (!empty($cm->section) && $DB->record_exists_select(
            'gmk_class',
            'id <> :classid AND coursesectionid = :sid',
            ['classid' => $classid, 'sid' => (int)$cm->section]
        )) {
            continue;
        }
        if ($DB->record_exists_sql(
            "SELECT 1
               FROM {gmk_bbb_attendance_relation} r
               JOIN {gmk_class} c ON c.id = r.classid
              WHERE c.id <> :classid
                AND (r.bbbmoduleid = :cmid1 OR r.attendancemoduleid = :cmid2)",
            ['classid' => $classid, 'cmid1' => $cmid, 'cmid2' => $cmid]
        )) {
            continue;
        }

        // Extra safety: only delete non-Attendance/BBB when scoped by section or group availability.
        if (!in_array((string)$cm->modname, ['attendance', 'bigbluebuttonbn'], true)
            && empty($sectioncmids[$cmid])
            && empty($groupavailabilitycmids[$cmid])) {
            continue;
        }

        try {
            course_delete_module($cmid, false);
        } catch (\Throwable $ignored) {
            // Ignore and continue cleanup.
        }
    }

    // Remove course_modules rows whose module instance was deleted but the cm row was left behind.
    // This happens when course_delete_module() removes the attendance/BBB instance record but
    // fails before it can delete the course_modules row (caught silently above).
    if (!empty($candidatecourseids)) {
        list($orphancourseinsql, $orphancourseparams) = $DB->get_in_or_equal(array_values($candidatecourseids), SQL_PARAMS_QM);
        foreach (['attendance', 'bigbluebuttonbn'] as $orphanmodname) {
            $orphanmodid = gmk_get_module_id_by_name($orphanmodname);
            if (!$orphanmodid) {
                continue;
            }
            $orphancmids = $DB->get_fieldset_sql(
                "SELECT cm.id
                   FROM {course_modules} cm
                  WHERE cm.course {$orphancourseinsql}
                    AND cm.module = ?
                    AND NOT EXISTS (SELECT 1 FROM {{$orphanmodname}} t WHERE t.id = cm.instance)",
                array_merge($orphancourseparams, [(int)$orphanmodid])
            );
            foreach ($orphancmids as $orphancmid) {
                $orphancmid = (int)$orphancmid;
                if ($orphancmid > 0) {
                    $DB->delete_records('course_modules', ['id' => $orphancmid]);
                    gmk_log("INFO: delete_class removed orphaned course_module cmid={$orphancmid} modname={$orphanmodname}");
                }
            }
        }
    }

    // Remove orphan cmids left in section.sequence after bulk cleanup.
    foreach ($candidatecourseids as $candidatecourseid) {
        $candidatecourseid = (int)$candidatecourseid;
        if ($candidatecourseid <= 0) {
            continue;
        }
        $seqrepair = gmk_prune_invalid_course_section_sequences($candidatecourseid, true);
        if (($seqrepair['updatedsections'] ?? 0) > 0 || ($seqrepair['removedcmids'] ?? 0) > 0) {
            gmk_log(
                "INFO: delete_class sequence repair course={$candidatecourseid}"
                . " updatedsections=" . (int)$seqrepair['updatedsections']
                . " removedcmids=" . (int)$seqrepair['removedcmids']
            );
        }
    }

    // Delete class groups.
    foreach ($groupids as $gid) {
        $gid = (int)$gid;
        if ($gid <= 0 || !$DB->record_exists('groups', ['id' => $gid])) {
            continue;
        }
        if ($DB->record_exists_select(
            'gmk_class',
            'id <> :classid AND groupid = :gid',
            ['classid' => $classid, 'gid' => $gid]
        )) {
            continue;
        }
        try {
            groups_delete_group($gid);
        } catch (\Throwable $ignored) {
            // Keep cleanup running even if one group cannot be removed.
        }
    }

    // Remove relation leftovers.
    $DB->delete_records('gmk_bbb_attendance_relation', ['classid' => $classid]);

    // Reset student state to avoid orphan class/group references.
    $progres = $DB->get_records('gmk_course_progre', ['classid' => $classid], '', 'id,status');
    foreach ($progres as $p) {
        $isterminal = in_array((int)$p->status, [3, 4, 5], true);
        if ($isterminal) {
            $DB->execute(
                "UPDATE {gmk_course_progre}
                    SET classid = 0, groupid = 0, timemodified = :now
                  WHERE id = :id",
                ['now' => time(), 'id' => (int)$p->id]
            );
        } else {
            $DB->execute(
                "UPDATE {gmk_course_progre}
                    SET classid = 0, groupid = 0, status = 1, grade = 0, progress = 0, timemodified = :now
                  WHERE id = :id",
                ['now' => time(), 'id' => (int)$p->id]
            );
        }
    }

    // Delete plugin records related to the class.
    $DB->delete_records('gmk_class_pre_registration', ['classid' => $classid]);
    $DB->delete_records('gmk_class_queue', ['classid' => $classid]);
    $DB->delete_records('gmk_class_schedules', ['classid' => $classid]);

    // Add the deletion message to the table.
    $classDeletionMessage = new stdClass();
    $classDeletionMessage->classid = $classid;
    $classDeletionMessage->deletionmessage = $reason;
    $classDeletionMessage->usermodified = $USER->id;
    $classDeletionMessage->timecreated = time();
    $classDeletionMessage->timemodified = time();
    $DB->insert_record('gmk_class_deletion_message', $classDeletionMessage);

    // Keep the planning board draft in sync with this deletion. The draft
    // (gmk_academic_periods.draft_schedules) is a separate JSON snapshot that
    // delete_class historically did NOT touch, so a deleted class kept living as
    // a placed card in the draft — and a later full "Publicar Todo" re-inserted
    // it as a brand-new class (incident 2026-07-21: LEGISLACIÓN, INGLÉS I,
    // UMBILICAL, etc. resucitadas). Removing the card here makes the deletion
    // durable so no future publish can resurrect it. Best-effort: never let a
    // draft hiccup block the actual class deletion.
    try {
        $periodid = (int)($class->periodid ?? 0);
        if ($periodid > 0) {
            $draftjson = $DB->get_field('gmk_academic_periods', 'draft_schedules', ['id' => $periodid]);
            if (!empty($draftjson)) {
                $draftitems = json_decode($draftjson, true);
                if (is_array($draftitems)) {
                    $before = count($draftitems);
                    $draftitems = array_values(array_filter($draftitems, function ($it) use ($classid) {
                        $rid = is_array($it) ? ($it['id'] ?? null) : null;
                        return !(is_numeric($rid) && (int)$rid === (int)$classid);
                    }));
                    if (count($draftitems) !== $before) {
                        $DB->set_field('gmk_academic_periods', 'draft_schedules',
                            json_encode($draftitems), ['id' => $periodid]);
                    }
                }
            }
        }
    } catch (\Throwable $draftex) {
        gmk_log("WARN delete_class: no se pudo depurar draft para clase {$classid}: " . $draftex->getMessage());
    }

    // H6 (R62): las filas de la v332 de esta clase (grupo, actas y clases dictadas) se van con ella; si no, quedan huérfanas.
    $dbman = $DB->get_manager();
    foreach (['gmk_academico_acta', 'gmk_academico_grupo', 'gmk_academico_clase'] as $tabla) {
        if ($dbman->table_exists($tabla)) {
            $DB->delete_records($tabla, ['classid' => $classid]);
        }
    }

    // Delete the class.
    return $DB->delete_records('gmk_class', ['id' => $classid]);
}

/**
 * Cleanup stale BBB modules/events for a class before activity rebuild.
 *
 * This is defensive. Legacy/republish flows can leave BBB rows with broken or
 * missing pointers in gmk_class/gmk_bbb_attendance_relation.
 */
/**
 * True when a class BBB room was actually used and must survive a regeneration: it
 * hosted a meeting (Create/Join/Summary logs) or it has recordings. Deleting such a
 * room orphans its recordings and breaks the link with the session the teacher gave
 * (2026-10-14: a schedule change in Planificacion Academica deleted every room of
 * class 9860 and their recordings stopped showing anywhere). A past room that was
 * never used is a class that did not happen and stays reschedulable.
 *
 * @param int $cmid course_modules.id of the bigbluebuttonbn activity.
 * @param int $now  Kept for the callers' signature; usage, not time, decides.
 */
function gmk_bbb_cm_is_frozen(int $cmid, int $now): bool
{
    global $DB;
    if ($cmid <= 0) {
        return false;
    }
    $bbb = $DB->get_record_sql(
        "SELECT b.id, b.openingtime
           FROM {course_modules} cm
           JOIN {modules} m ON m.id = cm.module AND m.name = 'bigbluebuttonbn'
           JOIN {bigbluebuttonbn} b ON b.id = cm.instance
          WHERE cm.id = :cmid",
        ['cmid' => $cmid]
    );
    if (!$bbb) {
        return false;
    }
    if ($DB->record_exists_select('bigbluebuttonbn_logs',
            "bigbluebuttonbnid = :b AND log IN ('Create', 'Join', 'Summary')", ['b' => (int)$bbb->id])) {
        return true;
    }
    return $DB->record_exists('bigbluebuttonbn_recordings', ['bigbluebuttonbnid' => (int)$bbb->id]);
}

function gmk_cleanup_stale_bbb_for_class_before_rebuild($class): array
{
    global $DB, $CFG;

    $stats = [
        'candidates' => 0,
        'deleted_cmids' => 0,
        'deleted_events' => 0,
        'skipped_referenced' => 0,
        'skipped_frozen' => 0,
        'errors' => [],
    ];
    $now = time();

    $classid = (int)($class->id ?? 0);
    $courseid = (int)($class->corecourseid ?? 0);
    if ($classid <= 0 || $courseid <= 0) {
        return $stats;
    }

    $bbbmoduleid = (int)gmk_get_module_id_by_name('bigbluebuttonbn');
    if ($bbbmoduleid <= 0) {
        return $stats;
    }

    $candidatecmids = [];
    $candidateinstances = [];

    foreach (explode(',', (string)($class->bbbmoduleids ?? '')) as $cmidraw) {
        $cmid = (int)trim((string)$cmidraw);
        if ($cmid > 0) {
            $candidatecmids[$cmid] = $cmid;
        }
    }

    $relrows = $DB->get_records(
        'gmk_bbb_attendance_relation',
        ['classid' => $classid],
        '',
        'id,bbbmoduleid,bbbid'
    );
    foreach ($relrows as $rr) {
        if (!empty($rr->bbbmoduleid)) {
            $candidatecmids[(int)$rr->bbbmoduleid] = (int)$rr->bbbmoduleid;
        }
        if (!empty($rr->bbbid)) {
            $candidateinstances[(int)$rr->bbbid] = (int)$rr->bbbid;
        }
    }

    // Name pattern used by create_big_blue_button_activity(): <class name>-<classid>-<timestamp>.
    $namerows = $DB->get_records_sql(
        "SELECT cm.id, cm.instance
           FROM {course_modules} cm
           JOIN {bigbluebuttonbn} b ON b.id = cm.instance
          WHERE cm.course = :courseid
            AND cm.module = :moduleid
            AND (" . $DB->sql_like('b.name', ':namep1') . " OR " . $DB->sql_like('b.name', ':namep2') . ")",
        [
            'courseid' => $courseid,
            'moduleid' => $bbbmoduleid,
            'namep1' => '%-' . $classid . '-%',
            'namep2' => '%-' . $classid,
        ]
    );
    foreach ($namerows as $nr) {
        $cmid = (int)($nr->id ?? 0);
        $inst = (int)($nr->instance ?? 0);
        if ($cmid > 0) {
            $candidatecmids[$cmid] = $cmid;
        }
        if ($inst > 0) {
            $candidateinstances[$inst] = $inst;
        }
    }

    $stats['candidates'] = count($candidatecmids);
    if (empty($candidatecmids) && empty($candidateinstances)) {
        return $stats;
    }

    require_once($CFG->dirroot . '/course/lib.php');

    foreach ($candidatecmids as $cmid) {
        $cmid = (int)$cmid;
        if ($cmid <= 0) {
            continue;
        }

        if ($DB->record_exists_select(
            'gmk_bbb_attendance_relation',
            'classid <> :classid AND bbbmoduleid = :cmid',
            ['classid' => $classid, 'cmid' => $cmid]
        )) {
            $stats['skipped_referenced']++;
            continue;
        }

        $cm = $DB->get_record('course_modules', ['id' => $cmid], 'id,course,module,instance', IGNORE_MISSING);
        if (!$cm) {
            continue;
        }
        if ((int)$cm->course !== $courseid) {
            continue;
        }
        if ((int)$cm->module !== $bbbmoduleid) {
            continue;
        }
        // Rooms of sessions already given (or with meetings/recordings) are never
        // stale: create_class_activities() keeps them linked to their session.
        if (gmk_bbb_cm_is_frozen($cmid, $now)) {
            $stats['skipped_frozen']++;
            continue;
        }
        // Nor the room of a session that was given (someone attended, or it is past
        // and still has no log): the regeneration keeps that session and its link.
        if ($DB->record_exists_sql(
                "SELECT 1
                   FROM {gmk_bbb_attendance_relation} r
                   JOIN {attendance_sessions} s ON s.id = r.attendancesessionid
                  WHERE r.classid = :classid AND r.bbbmoduleid = :cmid
                    AND (EXISTS (SELECT 1 FROM {attendance_log} l
                                   JOIN {attendance_statuses} st ON st.id = l.statusid
                                  WHERE l.sessionid = s.id AND st.grade > 0)
                         OR (s.sessdate < :now AND NOT EXISTS (
                                SELECT 1 FROM {attendance_log} l2 WHERE l2.sessionid = s.id)))",
                ['classid' => $classid, 'cmid' => $cmid, 'now' => $now])) {
            $stats['skipped_frozen']++;
            continue;
        }
        if (!empty($cm->instance)) {
            $candidateinstances[(int)$cm->instance] = (int)$cm->instance;
        }

        try {
            course_delete_module($cmid, false);
            $stats['deleted_cmids']++;
        } catch (\Throwable $t) {
            $stats['errors'][] = 'cmid ' . $cmid . ': ' . $t->getMessage();
        }
    }

    foreach ($candidateinstances as $instanceid) {
        $instanceid = (int)$instanceid;
        if ($instanceid <= 0) {
            continue;
        }

        if ($DB->record_exists_select(
            'gmk_bbb_attendance_relation',
            'classid <> :classid AND bbbid = :bbbid',
            ['classid' => $classid, 'bbbid' => $instanceid]
        )) {
            $stats['skipped_referenced']++;
            continue;
        }

        // A room that was KEPT (given session, recordings, still linked) still has
        // its course module, and with it the calendar event that schedules.php draws
        // (it only paints bigbluebuttonbn events). Only instances left without a live
        // module are orphans whose events can go. Kept rooms used to stay in
        // $candidateinstances and lost their event on every rebuild (class 9835,
        // 2026-10-28: 5 rooms kept, 0 events left, sessions gone from schedules.php).
        if ($DB->record_exists_sql(
                "SELECT 1
                   FROM {course_modules} cm
                   JOIN {modules} m ON m.id = cm.module AND m.name = 'bigbluebuttonbn'
                  WHERE cm.instance = :inst AND cm.deletioninprogress = 0",
                ['inst' => $instanceid])) {
            continue;
        }

        $evcount = (int)$DB->count_records('event', [
            'modulename' => 'bigbluebuttonbn',
            'instance' => $instanceid,
            'courseid' => $courseid
        ]);
        if ($evcount <= 0) {
            continue;
        }

        $DB->delete_records('event', [
            'modulename' => 'bigbluebuttonbn',
            'instance' => $instanceid,
            'courseid' => $courseid
        ]);
        $stats['deleted_events'] += $evcount;
    }

    return $stats;
}
/**
 * Create or updated (delete and recreate) the activities for the given class
 *
 * @param bool $forceRebuildDates When true, ignore stored assigned_dates and rebuild from day/range.
 * @return array
 */
function create_class_activities($class, $updating = false, $forceRebuildDates = false)
{
    global $DB, $USER, $CFG;

    // Wrap the entire creation flow in a transaction so that a partial failure
    // (e.g. BBB cannot be created for a presencial class) rolls back ALL the
    // course_modules / grade_items / attendance_sessions that we inserted so far,
    // instead of leaving the class in a half-built state with orphan relations.
    $tx = $DB->start_delegated_transaction();
    $rolledback = false;
    try {
    // if($classParams["classroomId"]!== ''){
    //         $classroomsReservations = createClassroomReservations($newClass);
    //     }
    $attendanceStructure = null;
    // Dates of attendance sessions that already have recorded logs; preserved across an
    // update so a reschedule/regeneration can never wipe taken attendance.
    $preserveddates = [];
    // Regenerations never touch a session that already happened (see the update branch).
    $freezeBefore = time();
    $frozenBBBcmids = [];
    $frozenSessionIds = [];

    $class->course = get_course($class->corecourseid);
    if (!empty($class->corecourseid)) {
        $seqrepair = gmk_prune_invalid_course_section_sequences((int)$class->corecourseid, true);
        if (($seqrepair['updatedsections'] ?? 0) > 0 || ($seqrepair['removedcmids'] ?? 0) > 0) {
            gmk_log(
                "INFO: create_class_activities sequence repair course={$class->corecourseid}"
                . " updatedsections=" . (int)$seqrepair['updatedsections']
                . " removedcmids=" . (int)$seqrepair['removedcmids']
            );
        }
    }
    $classSectionInfo = $DB->get_record('course_sections', ['id' => $class->coursesectionid], 'id,course,section');
    if (!$classSectionInfo) {
        throw new \Exception("La seccion {$class->coursesectionid} no existe para la clase {$class->id}");
    }
    if ((int)$classSectionInfo->course !== (int)$class->corecourseid) {
        throw new \Exception(
            "La seccion {$class->coursesectionid} pertenece al curso {$classSectionInfo->course} " .
            "y no al curso {$class->corecourseid} de la clase {$class->id}"
        );
    }
    $classSectionNumber = (int)$classSectionInfo->section;

    $attendanceReason = '';
    $hasValidAttendance = gmk_is_valid_class_attendance_module($class, $attendanceReason);
    if (!$hasValidAttendance && !empty($class->attendancemoduleid)) {
        $stalecleanup = gmk_cleanup_stale_bbb_for_class_before_rebuild($class);
        gmk_log(
            "INFO: class {$class->id} stale BBB pre-clean(invalid attendance)"
            . " candidates={$stalecleanup['candidates']}"
            . " deleted_cmids={$stalecleanup['deleted_cmids']}"
            . " deleted_events={$stalecleanup['deleted_events']}"
            . " skipped_ref={$stalecleanup['skipped_referenced']}"
            . " errors=" . count($stalecleanup['errors'])
        );
        gmk_log("WARNING: class {$class->id} tiene attendancemoduleid invalido {$class->attendancemoduleid}: {$attendanceReason}. Se recreara attendance.");
        $class->attendancemoduleid = 0;
        $class->bbbmoduleids = null;
        if (!empty($class->id)) {
            $DB->set_field('gmk_class', 'attendancemoduleid', 0, ['id' => $class->id]);
            $DB->set_field('gmk_class', 'bbbmoduleids', null, ['id' => $class->id]);
            $DB->delete_records('gmk_bbb_attendance_relation', ['classid' => $class->id]);
        }
        $updating = false;
    }

    if ($updating && !$hasValidAttendance) {
        // Defensive fallback: never run update mode if the base attendance module is invalid.
        $updating = false;
    }

    if ($updating) {
        $stalecleanup = gmk_cleanup_stale_bbb_for_class_before_rebuild($class);
        gmk_log(
            "INFO: class {$class->id} stale BBB pre-clean(update)"
            . " candidates={$stalecleanup['candidates']}"
            . " deleted_cmids={$stalecleanup['deleted_cmids']}"
            . " deleted_events={$stalecleanup['deleted_events']}"
            . " skipped_ref={$stalecleanup['skipped_referenced']}"
            . " errors=" . count($stalecleanup['errors'])
        );

        // FREEZE WHAT WAS GIVEN. A regeneration (schedule change in Planificacion
        // Academica, republish) only rebuilds what has not happened. A past session is
        // kept, with its BBB room and their relation, when it was actually given:
        //   - some student has an attending status (presente/retraso/justificada:
        //     attendance_statuses.grade > 0), or
        //   - its BBB room hosted a meeting or has recordings, or
        //   - it has no attendance log yet (too recent for the automatic absence
        //     process: keep it until that is known).
        // A past session where everyone is absent and the room was never used is a
        // class that did not happen (the automatic process marks everybody absent):
        // it stays reschedulable, so it is deleted with its false absences.
        // Before this, changing class 9860 from Friday to Thursday deleted every BBB room
        // (orphaning the recordings), recreated the past weeks on Thursdays and the
        // automatic process then marked every student absent in those new sessions.
        $bbbModulesToDelete = [];
        $attendanceSessionIdsToBeDeleted = [];
        $relationIdsToDelete = [];
        $relations = $DB->get_records_sql(
            "SELECT r.id, r.bbbmoduleid, r.attendancesessionid, s.sessdate,
                    (SELECT COUNT(1) FROM {attendance_log} l WHERE l.sessionid = r.attendancesessionid) AS logs,
                    (SELECT COUNT(1) FROM {attendance_log} l
                       JOIN {attendance_statuses} st ON st.id = l.statusid
                      WHERE l.sessionid = r.attendancesessionid AND st.grade > 0) AS attended
               FROM {gmk_bbb_attendance_relation} r
          LEFT JOIN {attendance_sessions} s ON s.id = r.attendancesessionid
              WHERE r.classid = :classid",
            ['classid' => $class->id]
        );
        foreach ($relations as $rel) {
            $bbbcm = (int)$rel->bbbmoduleid;
            $sid = (int)$rel->attendancesessionid;
            $ispast = $sid > 0 && (int)$rel->sessdate > 0 && (int)$rel->sessdate < $freezeBefore;
            $frozen = (int)$rel->attended > 0
                || ($bbbcm > 0 && gmk_bbb_cm_is_frozen($bbbcm, $freezeBefore))
                || ($ispast && (int)$rel->logs === 0);
            if ($frozen) {
                if ($bbbcm > 0) {
                    $frozenBBBcmids[$bbbcm] = $bbbcm;
                }
                if ($sid > 0) {
                    $frozenSessionIds[$sid] = $sid;
                }
                continue;
            }
            $relationIdsToDelete[] = (int)$rel->id;
            if ($bbbcm > 0) {
                $bbbModulesToDelete[$bbbcm] = $bbbcm;
            }
            if ($sid > 0) {
                $attendanceSessionIdsToBeDeleted[$sid] = $sid;
            }
        }
        // Rooms listed on the class but missing from the relation table.
        foreach (explode(",", (string)$class->bbbmoduleids) as $BBBModuleId) {
            $BBBModuleId = (int)$BBBModuleId;
            if ($BBBModuleId <= 0 || isset($frozenBBBcmids[$BBBModuleId])) {
                continue;
            }
            if (gmk_bbb_cm_is_frozen($BBBModuleId, $freezeBefore)) {
                $frozenBBBcmids[$BBBModuleId] = $BBBModuleId;
                continue;
            }
            $bbbModulesToDelete[$BBBModuleId] = $BBBModuleId;
        }
        foreach ($frozenBBBcmids as $frozencm) {
            unset($bbbModulesToDelete[$frozencm]);
        }

        // Drop only the relations being rebuilt; frozen ones stay as they are.
        if (!empty($relationIdsToDelete)) {
            $DB->delete_records_list('gmk_bbb_attendance_relation', 'id', $relationIdsToDelete);
        }

        foreach ($bbbModulesToDelete as $BBBModuleId) {
            try {
                course_delete_module($BBBModuleId);
            } catch (Exception $e) {
                // Ignore errors if module cannot be deleted (already gone, etc)
                // We just want to ensure cleanup proceeds.
            }
        }
        gmk_log("INFO: create_class_activities class {$class->id} update: kept " . count($frozenBBBcmids)
            . " given BBB room(s) and " . count($frozenSessionIds) . " given session(s); rebuilding "
            . count($bbbModulesToDelete) . " room(s); no new sessions before " . date('Y-m-d H:i', $freezeBefore));

        //Delete attendance sessions
        $attendanceCourseModule  = get_coursemodule_from_id('attendance', $class->attendancemoduleid, 0, false, MUST_EXIST);
        $attendanceRecord = $DB->get_record('attendance', array('id' => $attendanceCourseModule->instance), '*', MUST_EXIST);
        $attendanceStructure = new \mod_attendance_structure($attendanceRecord, $attendanceCourseModule, $class->course);
        gmk_ensure_cmid_in_section_sequence((int)$class->coursesectionid, (int)$attendanceCourseModule->id);
        // Defensive cleanup: relation table may be incomplete in legacy rows.
        $fallbackSessions = $DB->get_records_sql(
            "SELECT s.id, s.sessdate,
                    (SELECT COUNT(1) FROM {attendance_log} l WHERE l.sessionid = s.id) AS logs,
                    (SELECT COUNT(1) FROM {attendance_log} l
                       JOIN {attendance_statuses} st ON st.id = l.statusid
                      WHERE l.sessionid = s.id AND st.grade > 0) AS attended
               FROM {attendance_sessions} s
              WHERE s.attendanceid = :attid AND s.groupid = :gid",
            ['attid' => (int)$attendanceRecord->id, 'gid' => (int)$class->groupid]
        );
        foreach ($fallbackSessions as $fallbackSession) {
            $fsid = (int)$fallbackSession->id;
            if (isset($frozenSessionIds[$fsid])) {
                continue;
            }
            $fspast = (int)$fallbackSession->sessdate < $freezeBefore;
            if ((int)$fallbackSession->attended > 0 || ($fspast && (int)$fallbackSession->logs === 0)) {
                // Given (or too recent to know): keep it.
                $frozenSessionIds[$fsid] = $fsid;
                continue;
            }
            $attendanceSessionIdsToBeDeleted[$fsid] = $fsid;
        }

        // DATA-LOSS GUARD: never delete attendance sessions that already have recorded
        // attendance (logs). Preserve them and skip recreating those dates below, so a
        // reschedule/regeneration can never wipe taken attendance again.
        if (!empty($attendanceSessionIdsToBeDeleted)) {
            list($pinsql, $pinparams) = $DB->get_in_or_equal(
                array_values($attendanceSessionIdsToBeDeleted), SQL_PARAMS_NAMED, 'psd');
            // Only attendance somebody actually attended is preserved: a session where
            // the automatic process marked everyone absent is a class not given, and
            // deleting it (with those false absences) is what lets it be rescheduled.
            $loggedsessions = $DB->get_records_sql(
                "SELECT DISTINCT s.id, s.sessdate
                   FROM {attendance_sessions} s
                   JOIN {attendance_log} l ON l.sessionid = s.id
                   JOIN {attendance_statuses} st ON st.id = l.statusid AND st.grade > 0
                  WHERE s.id $pinsql",
                $pinparams
            );
            foreach ($loggedsessions as $ls) {
                unset($attendanceSessionIdsToBeDeleted[(int)$ls->id]); // keep it
                $preserveddates[date('Y-m-d', (int)$ls->sessdate)] = (int)$ls->id;
            }
            if (!empty($preserveddates)) {
                gmk_log("INFO: create_class_activities class {$class->id} preserved "
                    . count($preserveddates) . " attendance session(s) with recorded logs (no data loss).");
            }
        }

        if (!empty($attendanceSessionIdsToBeDeleted)) {
            $attendanceStructure->delete_sessions(array_values($attendanceSessionIdsToBeDeleted));
        }
    } else {
        // Reuse attendance module if already created and still valid for this class.
        if (gmk_is_valid_class_attendance_module($class, $attendanceReason)) {
            $attendanceCourseModule = get_coursemodule_from_id('attendance', $class->attendancemoduleid, 0, false, MUST_EXIST);
            $attendanceRecord = $DB->get_record('attendance', ['id' => $attendanceCourseModule->instance], '*', MUST_EXIST);
            $attendanceStructure = new \mod_attendance_structure($attendanceRecord, $attendanceCourseModule, $class->course);
            gmk_ensure_cmid_in_section_sequence((int)$class->coursesectionid, (int)$attendanceCourseModule->id);
            gmk_log("INFO: create_class_activities Ã¢â‚¬â€ reutilizando attendance existente cmid={$class->attendancemoduleid}");
        } else {
            // Prevent known legacy gradebook corruption from breaking attendance module creation.
            try {
                gmk_heal_course_gradebook_course_item((int)$class->corecourseid);
            } catch (Throwable $healErr) {
                gmk_log("WARNING: gradebook heal fallo para courseid={$class->corecourseid}: " . $healErr->getMessage());
            }

            try {
                $attendanceActivityInfo = create_attendance_activity($class, $classSectionNumber);
            } catch (Throwable $attErr) {
                // add_moduleinfo throws when grade recalc or messaging fails.
                // The module IS often created in the DB before the exception Ã¢â‚¬â€ try to recover it.
                $attErrMsg = $attErr->getMessage();
                $attErrClass = get_class($attErr);
                $attErrLocation = basename($attErr->getFile()) . ':' . $attErr->getLine();
                $attErrDebugInfo = (property_exists($attErr, 'debuginfo') && !empty($attErr->debuginfo))
                    ? ' | debuginfo: ' . (string)$attErr->debuginfo
                    : '';
                gmk_log("WARNING create_attendance_activity threw for class {$class->id}: {$attErrMsg}"
                    . " (courseid={$class->corecourseid}, sectionid={$class->coursesectionid}, sectionnum={$classSectionNumber})");
                $attModId = gmk_get_module_id_by_name('attendance');
                // course_modules.section stores the course_sections.id (not the section number)
                $existingCm = $attModId ? $DB->get_record_sql(
                    "SELECT id, instance FROM {course_modules} WHERE course=:c AND module=:m AND section=:s ORDER BY id DESC LIMIT 1",
                    ['c' => $class->corecourseid, 'm' => $attModId, 's' => $class->coursesectionid]
                ) : null;
                // Fallback: recover by unique class-id suffix in attendance name.
                if (!$existingCm && $attModId) {
                    $existingCm = $DB->get_record_sql(
                        "SELECT cm.id, cm.instance
                           FROM {course_modules} cm
                           JOIN {attendance} a ON a.id = cm.instance
                          WHERE cm.course = :c
                            AND cm.module = :m
                            AND " . $DB->sql_like('a.name', ':suffix') . "
                       ORDER BY cm.id DESC LIMIT 1",
                        ['c' => $class->corecourseid, 'm' => $attModId, 'suffix' => '%-' . $class->id]
                    );
                }
                if ($existingCm) {
                    $attendanceActivityInfo = (object)['coursemodule' => $existingCm->id];
                    gmk_log("INFO: Recuperado attendance cmid={$existingCm->id} para clase {$class->id}");
                } else {
                    // Module was NOT created at all Ã¢â‚¬â€ report with original error
                    gmk_log("ERROR: No se pudo crear ni recuperar attendance para clase {$class->id}: {$attErrMsg}");
                    throw new \Exception(
                        "No se pudo crear attendance para clase {$class->id}: [{$attErrClass} @ {$attErrLocation}] {$attErrMsg}{$attErrDebugInfo}",
                        0,
                        $attErr
                    );
                }
            }
            $attendanceCourseModule  = get_coursemodule_from_id('attendance', $attendanceActivityInfo->coursemodule, 0, false, MUST_EXIST);
            $attendanceRecord = $DB->get_record('attendance', ['id' => $attendanceCourseModule->instance], '*', MUST_EXIST);
            $attendanceStructure = new \mod_attendance_structure($attendanceRecord, $attendanceCourseModule, $class->course);
            $class->attendancemoduleid = $attendanceStructure->cmid;
            gmk_ensure_cmid_in_section_sequence((int)$class->coursesectionid, (int)$attendanceStructure->cmid);
            $DB->update_record('gmk_class', $class);
        }

        // Ensure class category is valid and attendance grade item is always scoped to that class.
        try {
            $classcategoryid = gmk_get_or_create_class_grade_category($class);
            if ($classcategoryid > 0) {
                $moved = gmk_move_module_grade_items_to_class_category(
                    (int)$class->corecourseid,
                    'attendance',
                    (int)$attendanceCourseModule->instance,
                    $classcategoryid
                );
                if ($moved > 0) {
                    gmk_log("INFO: attendance grade_items alineados a categoria {$classcategoryid} para class {$class->id} (rows={$moved})");
                }
            } else {
                gmk_log("WARNING: create_class_activities no pudo asegurar gradecategory para class {$class->id}");
            }
        } catch (\Throwable $caterr) {
            gmk_log("WARNING: Error asegurando gradecategory para clase {$class->id}: " . $caterr->getMessage());
            $class->gradecategoryid = 0;
            $DB->set_field('gmk_class', 'gradecategoryid', 0, ['id' => $class->id]);
        }
    }

    $BBBModuleId = gmk_get_module_id_by_name('bigbluebuttonbn');
    $BBBCourseModulesInfo = [];
    $attendanceSessions = [];
    // Preserved-date BBB relations: for dates whose attendance session was kept (has logs),
    // we still create a BBB module and link it to the EXISTING session — so a re-run never
    // breaks the BBB<->attendance link nor duplicates the session. Items: {sessionid, bbb}.
    $preservedBBBRelations = [];

    // Build holiday set for fast lookup (YYYY-MM-DD strings).
    // Holidays are global: one list of dates covering every period.
    $holidaySet = \local_grupomakro_core\local\scheduler_settings::get_holiday_dateset();

    // Try to use planning-board session records (assigned_dates + excluded_dates).
    $scheduleRecords = $DB->get_records('gmk_class_schedules', ['classid' => $class->id], 'id ASC');

    if (!empty($scheduleRecords)) {
        // --- Precise path: use gmk_class_schedules rows ---
        foreach ($scheduleRecords as $sched) {
            $sessionDuration = (int)$class->classduration;
            // If session has its own start/end times, compute duration from those.
            if (!empty($sched->start_time) && !empty($sched->end_time)) {
                $startSecs = strtotime('1970-01-01 ' . $sched->start_time . ':00 UTC');
                $endSecs   = strtotime('1970-01-01 ' . $sched->end_time   . ':00 UTC');
                if ($endSecs > $startSecs) {
                    $sessionDuration = $endSecs - $startSecs;
                }
            }
            $sessionStartTime = !empty($sched->start_time) ? $sched->start_time : $class->inittime;

            // Build candidate date list: use assigned_dates when valid, else fall back to bitmask.
            $assignedDates = (!empty($sched->assigned_dates)) ? json_decode($sched->assigned_dates, true) : null;
            if ($forceRebuildDates) {
                $assignedDates = null;
            }
            $normalizedAssignedDates = gmk_normalize_assigned_dates_for_schedule(
                $assignedDates,
                (string)$sched->day,
                (int)$class->initdate,
                (int)$class->enddate
            );
            if (!empty($assignedDates) && empty($normalizedAssignedDates)) {
                gmk_log("INFO: class {$class->id} schedule {$sched->id} dropping stale assigned_dates and rebuilding by day/range");
            }
            $assignedDates = !empty($normalizedAssignedDates) ? $normalizedAssignedDates : null;
            $excludedDates  = (!empty($sched->excluded_dates))  ? json_decode($sched->excluded_dates,  true) : [];
            $excludedSet    = array_flip(is_array($excludedDates) ? $excludedDates : []);

            if (!empty($assignedDates) && is_array($assignedDates)) {
                $candidateDates = $assignedDates;
            } else {
                // Fallback: generate all matching weekdays in the class date range.
                $candidateDates = [];
                $dayNameMap = [
                    'lunes' => 'Monday',
                    'monday' => 'Monday',
                    'martes' => 'Tuesday',
                    'tuesday' => 'Tuesday',
                    'miercoles' => 'Wednesday',
                    'wednesday' => 'Wednesday',
                    'jueves' => 'Thursday',
                    'thursday' => 'Thursday',
                    'viernes' => 'Friday',
                    'friday' => 'Friday',
                    'sabado' => 'Saturday',
                    'saturday' => 'Saturday',
                    'domingo' => 'Sunday',
                    'sunday' => 'Sunday'
                ];
                $targetEnglishDay = $dayNameMap[cleanString((string)$sched->day)] ?? null;
                if ($targetEnglishDay) {
                    $initDate  = $class->initdate ? date('Y-m-d', $class->initdate) : date('Y-m-d');
                    $endDate   = $class->enddate  ? date('Y-m-d', $class->enddate)  : date('Y-m-d', strtotime('+2 months'));
                    $cur = new DateTime($initDate);
                    $end = new DateTime($endDate);
                    while ($cur <= $end) {
                        if ($cur->format('l') === $targetEnglishDay) {
                            $candidateDates[] = $cur->format('Y-m-d');
                        }
                        $cur->modify('+1 day');
                    }
                }
            }

            foreach ($candidateDates as $dateStr) {
                if (isset($excludedSet[$dateStr])) continue;   // Manually excluded
                if (isset($holidaySet[$dateStr]))  continue;   // Public holiday

                $sessionDateTS = strtotime($dateStr . ' ' . $sessionStartTime . ':00');
                // A regeneration never creates sessions in the past: the automatic
                // absence process would mark everybody absent in them. A class that
                // was not given is recovered by scheduling a future date.
                if ($updating && $sessionDateTS < $freezeBefore) {
                    continue;
                }
                $BBBCourseModuleInfo = null;
                $activityEndTS = $sessionDateTS + $sessionDuration;
                try {
                    $BBBCourseModuleInfo = create_big_blue_button_activity($class, $sessionDateTS, $activityEndTS, $BBBModuleId, $classSectionNumber);
                    gmk_ensure_cmid_in_section_sequence((int)$class->coursesectionid, (int)$BBBCourseModuleInfo->coursemodule);
                    $BBBCourseModulesInfo[] = $BBBCourseModuleInfo;
                } catch (Throwable $bbbErr) {
                    $recoveredBBB = gmk_recover_big_blue_button_activity($class, $sessionDateTS, $BBBModuleId, (int)$class->coursesectionid);
                    if ($recoveredBBB) {
                        $BBBCourseModuleInfo = $recoveredBBB;
                        $BBBCourseModulesInfo[] = $BBBCourseModuleInfo;
                        gmk_log("INFO: BBB recuperado para clase {$class->id} date {$dateStr}: cmid={$BBBCourseModuleInfo->coursemodule}");
                    } else {
                        // BBB is mandatory for presencial classes (type=0) and mixtas (type=2):
                        // a session without a sala means the teacher cannot start class. Aborting
                        // the whole create_class_activities call here rolls back any partial work
                        // (DB transaction at the top of the function) and prevents the symptom
                        // reported by docentes: "no hay sesion vinculada".
                        $errMsg = $bbbErr->getMessage();
                        gmk_log("WARNING: BBB creation failed for class {$class->id} date {$dateStr}: " . $errMsg);
                        gmk_log_strong('error', "BBB creation failed classid={$class->id} courseid={$class->corecourseid} date={$dateStr} err={$errMsg}");
                        if ((int)$class->type !== 1) {
                            throw new \Exception(
                                "No se pudo crear la sala BBB para la clase {$class->id} en la fecha {$dateStr}: {$errMsg}. "
                                . "Para presenciales/mixtas el BBB es obligatorio; se aborto la creacion de actividades.",
                                0,
                                $bbbErr
                            );
                        }
                        $BBBCourseModuleInfo = null;
                    }
                }
                if (isset($preserveddates[$dateStr])) {
                    // Attendance for this date was preserved (has logs). Do NOT create a new
                    // session (would duplicate); link the BBB module to the existing session.
                    if ($BBBCourseModuleInfo) {
                        $preservedBBBRelations[] = ['sessionid' => (int)$preserveddates[$dateStr], 'bbb' => $BBBCourseModuleInfo];
                    }
                    continue;
                }
                $attendanceSessions[] = create_attendance_session_object($class, $sessionDateTS, $sessionDuration, $BBBCourseModuleInfo);
            }
        }
    } else {
        // --- Legacy path: no schedule records, iterate by classdays bitmask ---
        $initDate  = $class->initdate ? date('Y-m-d', $class->initdate) : date('Y-m-d');
        $endDate   = $class->enddate  ? date('Y-m-d', $class->enddate)  : date('Y-m-d', strtotime('+2 months'));
        $startDateTS  = strtotime($initDate . ' ' . $class->inittime . ':00');
        $endDateTS    = strtotime($endDate  . ' ' . $class->endtime  . ':00');
        $classDaysNames = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        $classDaysList  = array_combine($classDaysNames, explode('/', $class->classdays));
        $currentDateTS  = $startDateTS;

        while ($currentDateTS < $endDateTS) {
            $day     = $classDaysList[date('l', $currentDateTS)];
            $dateStr = date('Y-m-d', $currentDateTS);
            if ($day === '1' && !isset($holidaySet[$dateStr]) && !($updating && $currentDateTS < $freezeBefore)) {
                $BBBCourseModuleInfo = null;
                $activityEndTS = $currentDateTS + (int)$class->classduration;
                try {
                    $BBBCourseModuleInfo = create_big_blue_button_activity($class, $currentDateTS, $activityEndTS, $BBBModuleId, $classSectionNumber);
                    gmk_ensure_cmid_in_section_sequence((int)$class->coursesectionid, (int)$BBBCourseModuleInfo->coursemodule);
                    $BBBCourseModulesInfo[] = $BBBCourseModuleInfo;
                } catch (Throwable $bbbErr) {
                    $recoveredBBB = gmk_recover_big_blue_button_activity($class, $currentDateTS, $BBBModuleId, (int)$class->coursesectionid);
                    if ($recoveredBBB) {
                        $BBBCourseModuleInfo = $recoveredBBB;
                        $BBBCourseModulesInfo[] = $BBBCourseModuleInfo;
                        gmk_log("INFO: BBB recuperado para clase {$class->id} date {$dateStr}: cmid={$BBBCourseModuleInfo->coursemodule}");
                    } else {
                        $errMsg = $bbbErr->getMessage();
                        gmk_log("WARNING: BBB creation failed for class {$class->id} date {$dateStr}: " . $errMsg);
                        gmk_log_strong('error', "BBB creation failed classid={$class->id} courseid={$class->corecourseid} date={$dateStr} err={$errMsg}");
                        if ((int)$class->type !== 1) {
                            throw new \Exception(
                                "No se pudo crear la sala BBB para la clase {$class->id} en la fecha {$dateStr}: {$errMsg}. "
                                . "Para presenciales/mixtas el BBB es obligatorio; se aborto la creacion de actividades.",
                                0,
                                $bbbErr
                            );
                        }
                        $BBBCourseModuleInfo = null;
                    }
                }
                if (isset($preserveddates[$dateStr])) {
                    // Attendance preserved (has logs): keep the existing session, only (re)link a BBB module.
                    if ($BBBCourseModuleInfo) {
                        $preservedBBBRelations[] = ['sessionid' => (int)$preserveddates[$dateStr], 'bbb' => $BBBCourseModuleInfo];
                    }
                } else {
                    $attendanceSessions[] = create_attendance_session_object($class, $currentDateTS, (int)$class->classduration, $BBBCourseModuleInfo);
                }
            }
            $dateTime = new DateTime('@' . $currentDateTS);
            $dateTime->modify('+1 day');
            $currentDateTS = $dateTime->getTimestamp();
        }
    }

    $allBBBcmids = array_merge(array_values($frozenBBBcmids), array_map(function ($BBBCourseModuleInfo) {
        return $BBBCourseModuleInfo->coursemodule;
    }, $BBBCourseModulesInfo));
    $class->bbbmoduleids = count($allBBBcmids) > 0 ? implode(",", $allBBBcmids) : null;

    foreach ($attendanceSessions as $session) {
        $attendanceSessionId = $attendanceStructure->add_session($session);

        // Defense in depth: do not persist a relation with NULL bbbmoduleid for
        // presencial/mixta classes. The early throw above already prevents this in
        // the normal flow; this guard catches any future code path that forgets.
        if (!$session->bbbCourseModuleInfo && (int)$class->type !== 1) {
            gmk_log_strong('error', "Aborting create_class_activities: attendance session {$attendanceSessionId} created without BBB link (classid={$class->id})");
            throw new \Exception("Asistencia creada sin vinculo BBB para clase {$class->id}: sesion {$attendanceSessionId}. Rollback en transaccion superior.");
        }

        $classAttendanceBBBRelation = new stdClass();
        $classAttendanceBBBRelation->attendancesessionid = $attendanceSessionId;
        $classAttendanceBBBRelation->bbbmoduleid = $session->bbbCourseModuleInfo ? $session->bbbCourseModuleInfo->coursemodule : null;
        $classAttendanceBBBRelation->bbbid = $session->bbbCourseModuleInfo ? $session->bbbCourseModuleInfo->instance : null;
        $classAttendanceBBBRelation->classid = $class->id;
        $classAttendanceBBBRelation->attendancemoduleid = $attendanceStructure->cmid;
        $classAttendanceBBBRelation->attendanceid = $attendanceStructure->id;
        $classAttendanceBBBRelation->sectionid = $class->coursesectionid;
        $DB->insert_record('gmk_bbb_attendance_relation', $classAttendanceBBBRelation);
    }

    // Preserved dates: their attendance session was kept (not recreated). Link the freshly
    // created BBB module to that EXISTING session so the BBB<->attendance relation survives.
    foreach ($preservedBBBRelations as $pr) {
        if (empty($pr['bbb'])) {
            continue;
        }
        $rel = new stdClass();
        $rel->attendancesessionid = $pr['sessionid'];
        $rel->bbbmoduleid         = $pr['bbb']->coursemodule;
        $rel->bbbid               = $pr['bbb']->instance;
        $rel->classid             = $class->id;
        $rel->attendancemoduleid  = $attendanceStructure->cmid;
        $rel->attendanceid        = $attendanceStructure->id;
        $rel->sectionid           = $class->coursesectionid;
        $DB->insert_record('gmk_bbb_attendance_relation', $rel);
    }

    $DB->update_record('gmk_class', $class);

    if (!empty($class->corecourseid)) {
        if (!function_exists('rebuild_course_cache')) {
            require_once($CFG->libdir . '/modinfolib.php');
        }
        rebuild_course_cache((int)$class->corecourseid, true);
    }

    // Publishing/regenerating rewrites every session: drop the cached calendar and dashboard
    // payloads so the class shows its new sessions immediately.
    gmk_invalidate_schedule_caches((int)$class->id);

    // Commit the whole creation as a single atomic unit. If anything earlier in
    // this function threw (e.g. BBB creation failed for a presencial class) we
    // already returned via the catch below; reaching this line means success.
    $DB->commit_delegated_transaction($tx);
    return ['status' => 'created'];
    } catch (\Throwable $createErr) {
        // Any failure during class activity creation rolls back ALL inserts:
        // course_modules, bigbluebuttonbn, attendance_sessions, grade_items,
        // gmk_bbb_attendance_relation rows, etc. This is the root-cause fix
        // for the "no hay sesion vinculada" symptom: a half-built class with
        // bbbmoduleid=NULL relations can no longer persist past this point.
        if (!$rolledback) {
            try {
                $DB->rollback_delegated_transaction($tx, $createErr);
            } catch (\Throwable $rbErr) {
                gmk_log_strong('error', "Rollback failed for class {$class->id}: " . $rbErr->getMessage());
                $DB->force_transaction_rollback();
            }
        }
        gmk_log_strong('error', "create_class_activities aborted classid={$class->id} courseid={$class->corecourseid}: " . $createErr->getMessage());
        throw $createErr;
    }
}

function create_big_blue_button_activity($class, $initDateTS, $endDateTS, $BBBmoduleId, $classSectionId)
{

    $bbbActivityDefinition                                  = new stdClass();

    $bbbActivityDefinition->type                            = '0';
    $bbbActivityDefinition->name                            = $class->name . '-' . $class->id . '-' . $initDateTS;
    $bbbActivityDefinition->welcome                         = "Le damos la bienvenida a la sala de clases online de la clase " . $class->name;
    $bbbActivityDefinition->participants                    = gmk_build_bbb_participants_json($class);
    $bbbActivityDefinition->openingtime                     = $initDateTS - 600;
    $bbbActivityDefinition->closingtime                     = $endDateTS;
    $bbbActivityDefinition->cmidnumber                      = substr($class->name . '-' . $class->id . '-' . $initDateTS, 0, 100);
    $bbbActivityDefinition->groupmode                       = '0';
    $bbbActivityDefinition->modulename                      = 'bigbluebuttonbn';
    $bbbActivityDefinition->intro                           = "Sala de clases online de la clase " . $class->name;
    $bbbActivityDefinition->introformat                     = "1";
    $bbbActivityDefinition->section                         = $classSectionId;
    $bbbActivityDefinition->module                          = $BBBmoduleId;
    $bbbActivityDefinition->record                          = 1;
    $bbbActivityDefinition->wait                            = 1;
    $bbbActivityDefinition->visible                         = 1;
    $bbbActivityDefinition->recordallfromstart              = 1;
    $bbbActivityDefinition->recordhidebutton                = 1;
    $bbbActivityDefinition->completion                      = 2;
    $bbbActivityDefinition->availability                      = '{"op":"&","c":[{"type":"date","d":">=","t":' . $bbbActivityDefinition->openingtime . '}],"showc":[true]}';
    $bbbActivityDefinition->completionattendanceenabled     = 1;
    $bbbActivityDefinition->completionattendance            = 1;

    global $CFG;
    $prevMsg = $CFG->messaging ?? true;
    $CFG->messaging = false;
    try {
        $bbbActivityInfo = add_moduleinfo($bbbActivityDefinition, $class->course);
    } finally {
        $CFG->messaging = $prevMsg;
    }

    $bbbInstanceInfo = new stdClass();
    $bbbInstanceInfo->coursemodule = $bbbActivityInfo->coursemodule;
    $bbbInstanceInfo->instance = $bbbActivityInfo->instance;
    $bbbInstanceInfo->name = $bbbActivityDefinition->name;

    return $bbbInstanceInfo;
}

/**
 * Recover BBB module when add_moduleinfo throws after partial insert.
 */
function gmk_recover_big_blue_button_activity($class, $initDateTS, $BBBmoduleId, $sectionid = 0)
{
    global $DB;

    $name = $class->name . '-' . $class->id . '-' . $initDateTS;
    $existing = $DB->get_record_sql(
        "SELECT cm.id AS coursemodule, cm.instance, b.name
           FROM {course_modules} cm
           JOIN {bigbluebuttonbn} b ON b.id = cm.instance
          WHERE cm.course = :courseid
            AND cm.module = :moduleid
            AND b.name = :name
       ORDER BY cm.id DESC LIMIT 1",
        [
            'courseid' => (int)$class->corecourseid,
            'moduleid' => (int)$BBBmoduleId,
            'name' => $name
        ]
    );
    if (!$existing) {
        return null;
    }

    if (!empty($sectionid)) {
        gmk_ensure_cmid_in_section_sequence((int)$sectionid, (int)$existing->coursemodule);
    }
    return $existing;
}

/**
 * Sets setunmarked = 1 on the lowest-grade (absent) status of an attendance instance.
 * This is required for ATTENDANCE_AUTOMARK_CLOSE to work: the cron uses this flag to
 * know which status to assign to students who did not self-mark via QR when a session closes.
 * Without it the cron exits silently ("nounmarkedstatusset") and all students keep showing 100%
 * because attendance_log never gets absent rows and Moodle's grade formula uses only logged
 * sessions as the denominator.
 *
 * @param int $attendanceid  The id of the {attendance} record (instance, not cm id).
 */
function gmk_attendance_ensure_setunmarked(int $attendanceid): void {
    global $DB;

    // Get all non-deleted statuses for statusset 0 (the default set used by newly created sessions).
    $statuses = $DB->get_records_select(
        'attendance_statuses',
        'attendanceid = :aid AND deleted = 0 AND setnumber = 0',
        ['aid' => $attendanceid],
        'grade ASC, id ASC'
    );
    if (empty($statuses)) {
        return;
    }

    // The absent status = lowest grade. If there is a tie at 0 prefer the one whose
    // acronym is 'A' (standard Moodle default), otherwise just take the first one.
    $absentStatus = null;
    foreach ($statuses as $s) {
        if ($absentStatus === null || (float)$s->grade < (float)$absentStatus->grade) {
            $absentStatus = $s;
        } elseif ((float)$s->grade === (float)$absentStatus->grade
                  && strtoupper(trim($s->acronym)) === 'A') {
            $absentStatus = $s;
        }
    }

    // Nothing to do if already correct.
    if ($absentStatus && (int)$absentStatus->setunmarked === 1) {
        return;
    }

    // Clear any existing setunmarked flag for this statusset, then set it on the absent status.
    $DB->set_field_select(
        'attendance_statuses',
        'setunmarked', 0,
        'attendanceid = :aid AND deleted = 0 AND setnumber = 0',
        ['aid' => $attendanceid]
    );
    if ($absentStatus) {
        $DB->set_field('attendance_statuses', 'setunmarked', 1, ['id' => $absentStatus->id]);
    }
}

function create_attendance_activity($class, $classSectionNumber)
{

    global $DB;

    $attendanceActivityDefinition                             = new stdClass();
    $attendanceActivityDefinition->modulename                 = 'attendance';
    $attendanceActivityDefinition->name                       = 'Asistencia ' . $class->name . '-' . $class->id;
    $attendanceActivityDefinition->cmidnumber                 = '';
    $attendanceActivityDefinition->intro                      = "Registro de asistencia para la clase " . $class->name;
    $attendanceActivityDefinition->section                    = $classSectionNumber;
    $attendanceActivityDefinition->module                     = gmk_get_module_id_by_name($attendanceActivityDefinition->modulename);
    $attendanceActivityDefinition->subnet                     = '';
    $attendanceActivityDefinition->groupmode                  = 1;
    $attendanceActivityDefinition->visible                    = 1;
    $attendanceActivityDefinition->grade                      = 100;
    $attendanceActivityDefinition->gradepass                  = 74;
    $attendanceActivityDefinition->completion                 = 2;
    $attendanceActivityDefinition->completionusegrade         = 1;
    $attendanceActivityDefinition->completionpassgrade        = 1;

    global $CFG;
    $prevMsg = $CFG->messaging ?? true;
    $CFG->messaging = false;
    try {
        $attendanceActivityInfo = add_moduleinfo($attendanceActivityDefinition, $class->course);
    } finally {
        $CFG->messaging = $prevMsg;
    }

    // Ensure the lowest-grade status (absent) is marked as "setunmarked = 1" so the
    // auto_mark cron (ATTENDANCE_AUTOMARK_CLOSE) assigns it to students who did not
    // scan QR when a session closes. Without this, the cron exits silently and absent
    // sessions are never entered in attendance_log, causing the grade formula
    // (which uses only logged sessions as denominator) to always return 100%.
    if (!empty($attendanceActivityInfo->coursemodule)) {
        try {
            $attendanceInstance = $DB->get_field('course_modules', 'instance',
                ['id' => (int)$attendanceActivityInfo->coursemodule]);
            if ($attendanceInstance) {
                gmk_attendance_ensure_setunmarked((int)$attendanceInstance);
            }
        } catch (Exception $e) {
            // Non-fatal — grade accuracy depends on this but class creation must not fail.
        }
    }

    return $attendanceActivityInfo;
}

function create_attendance_session_object($class, $initDateTS, $classDurationInSeconds, $BBBCourseModuleInfo = null)
{

    $attendanceSessionDefinition = new stdClass();
    $attendanceSessionDefinition->sessdate        = $initDateTS;
    $attendanceSessionDefinition->duration = $classDurationInSeconds;
    $attendanceSessionDefinition->groupid         = $class->groupid;
    $attendanceSessionDefinition->timemodified    = time();
    $attendanceSessionDefinition->description     = $BBBCourseModuleInfo ? "Sesión de asistencia - bbbModule:" . $BBBCourseModuleInfo->name . '.' : 'Sesión de clase presencial.';
    $attendanceSessionDefinition->calendarevent   = 1;
    $attendanceSessionDefinition->includeqrcode   = 1;
    $attendanceSessionDefinition->rotateqrcode    = 0; // Static QR for the full session — avoids qr_pass_wrong errors.
    $attendanceSessionDefinition->studentscanmark = 1;
    $attendanceSessionDefinition->autoassignstatus = 1;
    $attendanceSessionDefinition->automark  = 2;
    $attendanceSessionDefinition->studentsearlyopentime = 120;
    $attendanceSessionDefinition->descriptionitemid = 0;
    $attendanceSessionDefinition->descriptionformat = "1";
    $attendanceSessionDefinition->absenteereport = 1;
    $attendanceSessionDefinition->statusset = 0;
    $attendanceSessionDefinition->rotateqrcodesecret = null;
    $attendanceSessionDefinition->bbbCourseModuleInfo = $BBBCourseModuleInfo;

    return $attendanceSessionDefinition;
}

function create_class_grade_category($class)
{
    global $DB;
    // Insert directly into grade_categories and grade_items to avoid ANY call to
    // grade_regrade_final_grades(). Both grade_category::insert() and the external
    // create_gradecategories API trigger that recalculation, which inserts grade_grades
    // for all enrolled users and causes Duplicate entry errors on the course root item.
    $now = time();

    // 1. Find the parent category (the course root category).
    $parentCat = $DB->get_record_sql(
        "SELECT id
           FROM {grade_categories}
          WHERE courseid = :courseid
            AND (parent IS NULL OR parent = 0)
       ORDER BY CASE WHEN depth = 1 THEN 0 ELSE 1 END, id ASC
          LIMIT 1",
        ['courseid' => $class->corecourseid]
    );
    $parentId = $parentCat ? (int)$parentCat->id : null;

    // 2. Insert the grade_categories row.
    $catRec = new stdClass();
    $catRec->courseid         = (int)$class->corecourseid;
    $catRec->fullname         = $class->name . '-' . $class->id . ' grade category';
    $catRec->aggregation      = 10; // GRADE_AGGREGATE_WEIGHTED_MEAN2
    $catRec->keephigh         = 0;
    $catRec->droplow          = 0;
    $catRec->aggregateonlygraded  = 1;
    $catRec->aggregateoutcomes   = 0;
    $catRec->timecreated      = $now;
    $catRec->timemodified     = $now;
    $catRec->hidden           = 0;
    $catRec->parent           = $parentId ?: null;
    // depth and path are updated after we have the id.
    $catRec->depth  = $parentId ? 2 : 1;
    $catRec->path   = '/0/'; // placeholder, updated below
    $catId = $DB->insert_record('grade_categories', $catRec);

    // Update path/depth now that we have the id.
    $path = $parentId ? "/{$parentId}/{$catId}/" : "/{$catId}/";
    $depth = $parentId ? 2 : 1;
    $DB->set_field('grade_categories', 'path',  $path, ['id' => $catId]);
    $DB->set_field('grade_categories', 'depth', $depth, ['id' => $catId]);

    // 3. Insert the associated grade_item (category total item).
    $itemRec = new stdClass();
    $itemRec->courseid        = (int)$class->corecourseid;
    $itemRec->categoryid      = $parentId ?? $catId;
    $itemRec->itemname        = 'Total ' . $class->name . '-' . $class->id . ' grade';
    $itemRec->itemtype        = 'category';
    $itemRec->iteminstance    = $catId;
    $itemRec->itemnumber      = 0;
    $itemRec->gradetype       = 1; // GRADE_TYPE_VALUE
    $itemRec->grademax        = 100;
    $itemRec->grademin        = 0;
    $itemRec->gradepass       = 70;
    $itemRec->multfactor      = 1.0;
    $itemRec->plusfactor      = 0.0;
    $itemRec->aggregationcoef = 0;
    $itemRec->aggregationcoef2 = 0;
    $itemRec->sortorder       = 999;
    $itemRec->display         = 0;
    $itemRec->decimals        = null;
    $itemRec->hidden          = 0;
    $itemRec->locked          = 0;
    $itemRec->locktime        = 0;
    $itemRec->needsupdate     = 0;
    $itemRec->weightoverride  = 0;
    $itemRec->scaleid         = null;
    $itemRec->outcomeid       = null;
    $itemRec->timecreated     = $now;
    $itemRec->timemodified    = $now;
    $DB->insert_record('grade_items', $itemRec);

    gmk_log("INFO: create_class_grade_category Ã¢â‚¬â€ categorÃƒÂ­a creada id=$catId para clase {$class->id} (courseid={$class->corecourseid})");
    return $catId;
}

function replace_attendance_session($moduleId, $sessionIdToBeRemoved, $sessionDate, $classDurationInSeconds, $class, $BBBCourseModuleInfo = null)
{

    global $DB, $CFG;

    // Check if class is closed
    if (is_class_closed($class->id)) {
        throw new \moodle_exception('error_class_closed_modification', 'local_grupomakro_core');
    }

    $attendanceCourseModule = get_coursemodule_from_id('attendance', $moduleId, 0, false, MUST_EXIST);
    $attendanceRecord = $DB->get_record('attendance', ['id' => $attendanceCourseModule->instance], '*', MUST_EXIST);
    $context = \context_module::instance($attendanceCourseModule->id);
    $attendance = new \mod_attendance_structure($attendanceRecord, $attendanceCourseModule, $class->course, $context);

    // Workaround for mod_attendance >= 2022083108 bug:
    //   $attendance->delete_sessions() fires mod_attendance\event\session_deleted, whose
    //   validate_data() requires $this->other['info'], but session_deleted.php does NOT
    //   declare 'info' in its @property-read array $other PHPDoc. Moodle core then strips
    //   'info' from $this->other before validation, so the event throws:
    //     "The event mod_attendance\event\session_deleted must specify info."
    // To keep reschedule working without patching Moodle core, we replicate the same DB
    // cleanup that delete_sessions() does (calendar event + attendance_log + session row)
    // but skip the trigger() call that fires the broken event.
    require_once($CFG->dirroot . '/mod/attendance/classes/calendar_helpers.php');
    if (function_exists('attendance_delete_calendar_events')) {
        attendance_delete_calendar_events([$sessionIdToBeRemoved]);
    }
    $DB->delete_records('attendance_log', ['sessionid' => $sessionIdToBeRemoved]);
    $DB->delete_records('attendance_sessions', ['id' => $sessionIdToBeRemoved]);
    gmk_log("INFO: replace_attendance_session safe-deleted session {$sessionIdToBeRemoved} (bypassed mod_attendance session_deleted event bug).");
    // Its logs are gone: the class grade (attendance item) changes for every student.
    gmk_queue_class_grade_sync((int)$class->id);

    // Pass BBBCourseModuleInfo so the session description includes the BBB link,
    // exactly as create_class_activities does during the publish flow.
    $attendanceSession = create_attendance_session_object($class, $sessionDate, $classDurationInSeconds, $BBBCourseModuleInfo);

    // Workaround (continued): $attendance->add_session() also fires mod_attendance\event\
    // session_added, which has the same broken validate_data() in mod_attendance >=
    // 2022083108 (PHPDoc of $other lacks 'info', Moodle core strips it, event throws).
    // Replicate add_session() DB work without triggering the event.
    $attendanceSession->attendanceid = $attendanceRecord->id;
    $attendanceSession->automarkcompleted = 0;
    if (!isset($attendanceSession->automark)) {
        $attendanceSession->automark = 0;
    }
    if (empty(get_config('attendance', 'enablecalendar'))) {
        $attendanceSession->calendarevent = 0;
    }
    $attendanceSession->id = $DB->insert_record('attendance_sessions', $attendanceSession);
    $savedDescription = file_save_draft_area_files(
        $attendanceSession->descriptionitemid,
        $context->id,
        'mod_attendance',
        'session',
        $attendanceSession->id,
        ['subdirs' => false, 'maxfiles' => -1, 'maxbytes' => 0],
        $attendanceSession->description
    );
    $DB->set_field('attendance_sessions', 'description', $savedDescription, ['id' => $attendanceSession->id]);
    $attendanceSession->caleventid = 0;
    if (function_exists('attendance_create_calendar_event')) {
        attendance_create_calendar_event($attendanceSession);
    }
    gmk_log("INFO: replace_attendance_session safe-inserted session {$attendanceSession->id} (bypassed mod_attendance session_added event bug).");
    return (int)$attendanceSession->id;
}

function list_classes($filters)
{
    global $DB, $PAGE, $OUTPUT;

    // ----------------------------------------------------------------------
    // PERFORMANCE: bulk prefetch all reference data for the entire result set
    // in a handful of queries, then resolve each class in PHP using in-memory
    // maps. This replaces the previous per-class N+1 with a fixed cost
    // proportional to the result-set size, not to N*N. (Added 2026-08.)
    // ----------------------------------------------------------------------

    $classes = $DB->get_records('gmk_class', $filters);

    if (empty($classes)) {
        return $classes;
    }

    // Collect unique ids we need to fetch in bulk.
    $subjectIds = [];
    $coreCourseIds = [];
    $instructorIds = [];
    $learningPlanIds = [];
    $periodIds = [];
    $classroomIds = [];

    foreach ($classes as $class) {
        if (!empty($class->courseid)) {
            $subjectIds[(int)$class->courseid] = (int)$class->courseid;
        }
        if (!empty($class->corecourseid)) {
            $coreCourseIds[(int)$class->corecourseid] = (int)$class->corecourseid;
        }
        // Support teacher (gmk_class.supportinstructorid) shares the same set
        // of capabilities as the main instructor (attendance grading, BBB,
        // group membership, course editingteacher), so we prefetch them in the
        // same bulk pass and resolve them under the same in-memory map.
        if (!empty($class->instructorid)) {
            $instructorIds[(int)$class->instructorid] = (int)$class->instructorid;
        }
        if (!empty($class->supportinstructorid)) {
            $instructorIds[(int)$class->supportinstructorid] = (int)$class->supportinstructorid;
        }
        if (!empty($class->learningplanid)) {
            $learningPlanIds[(int)$class->learningplanid] = (int)$class->learningplanid;
        }
        if (!empty($class->periodid)) {
            $periodIds[(int)$class->periodid] = (int)$class->periodid;
        }
        if (!empty($class->classroomid)) {
            $classroomIds[(int)$class->classroomid] = (int)$class->classroomid;
        }
    }

    // Bulk subjects (local_learning_courses) — try by id first; if any class still
    // misses metadata we'll do one extra lookup by courseid fallback.
    $subjectsById = [];
    $missingSubjectIds = [];
    if (!empty($subjectIds)) {
        [$insql, $inparams] = $DB->get_in_or_equal(array_values($subjectIds), SQL_PARAMS_NAMED, 'sid');
        $rows = $DB->get_records_select(
            'local_learning_courses',
            "id $insql",
            $inparams,
            '',
            'id, learningplanid, periodid, courseid'
        );
        foreach ($rows as $r) {
            $subjectsById[(int)$r->id] = $r;
        }
        foreach ($subjectIds as $sid) {
            if (!isset($subjectsById[$sid])) {
                $missingSubjectIds[$sid] = $sid;
            }
        }
    }

    // Fallback by courseid for the ones we missed.
    $subjectsByCourseid = [];
    if (!empty($missingSubjectIds)) {
        [$insql, $inparams] = $DB->get_in_or_equal(array_values($missingSubjectIds), SQL_PARAMS_NAMED, 'cid');
        $rows = $DB->get_records_select(
            'local_learning_courses',
            "courseid $insql",
            $inparams,
            '',
            'id, learningplanid, periodid, courseid'
        );
        foreach ($rows as $r) {
            $subjectsByCourseid[(int)$r->courseid] = $r;
            $subjectsById[(int)$r->id] = $r;
        }
    }

    // Bulk instructors — single SQL using user_get_users_by_id under the hood.
    $instructorsById = [];
    if (!empty($instructorIds)) {
        $instructorsById = user_get_users_by_id(array_values($instructorIds));
    }

    // Bulk learning plans.
    $plansById = [];
    if (!empty($learningPlanIds)) {
        [$insql, $inparams] = $DB->get_in_or_equal(array_values($learningPlanIds), SQL_PARAMS_NAMED, 'lpid');
        $rows = $DB->get_records_select('local_learning_plans', "id $insql", $inparams);
        foreach ($rows as $r) {
            $plansById[(int)$r->id] = $r;
        }
    }

    // Bulk periods.
    $periodsById = [];
    if (!empty($periodIds)) {
        [$insql, $inparams] = $DB->get_in_or_equal(array_values($periodIds), SQL_PARAMS_NAMED, 'perid');
        $rows = $DB->get_records_select('local_learning_periods', "id $insql", $inparams);
        foreach ($rows as $r) {
            $periodsById[(int)$r->id] = $r;
        }
    }

    // Bulk courses.
    $coursesById = [];
    if (!empty($coreCourseIds)) {
        [$insql, $inparams] = $DB->get_in_or_equal(array_values($coreCourseIds), SQL_PARAMS_NAMED, 'corid');
        $rows = $DB->get_records_select('course', "id $insql", $inparams);
        foreach ($rows as $r) {
            $coursesById[(int)$r->id] = $r;
        }
    }

    // Custom fields per course — bulk fetch.
    if (!empty($coursesById)) {
        $customFieldsByCourse = gmk_bulk_course_customfields(array_keys($coursesById));
        foreach ($customFieldsByCourse as $cid => $fields) {
            foreach ($fields as $cf) {
                $coursesById[$cid]->{$cf->shortname} = $cf->value;
            }
        }
    }

    // Bulk classrooms.
    $classroomNamesById = [];
    if (!empty($classroomIds)) {
        [$insql, $inparams] = $DB->get_in_or_equal(array_values($classroomIds), SQL_PARAMS_NAMED, 'crid');
        $rows = $DB->get_records_select('gmk_classrooms', "id $insql", $inparams, '', 'id, name');
        foreach ($rows as $r) {
            $classroomNamesById[(int)$r->id] = $r->name;
        }
    }

    // Bulk classroom fallback (gmk_class_schedules for classes without classroomid).
    $classesNeedingClassroomFallback = [];
    foreach ($classes as $class) {
        if (empty($class->classroomid) && !empty($class->id)) {
            $classesNeedingClassroomFallback[(int)$class->id] = (int)$class->id;
        }
    }
    $classroomFallbackByClass = [];
    if (!empty($classesNeedingClassroomFallback)) {
        [$insql, $inparams] = $DB->get_in_or_equal(array_values($classesNeedingClassroomFallback), SQL_PARAMS_NAMED, 'cfid');
        $rows = $DB->get_records_sql(
            "SELECT s.classid, MIN(s.classroomid) AS classroomid
               FROM {gmk_class_schedules} s
              WHERE s.classid $insql
                AND s.classroomid IS NOT NULL
                AND s.classroomid > 0
           GROUP BY s.classid",
            $inparams
        );
        foreach ($rows as $r) {
            $cid = (int)$r->classid;
            $resolved = (int)$r->classroomid;
            $classroomFallbackByClass[$cid] = $resolved;
            if (!isset($classroomNamesById[$resolved])) {
                $classroomNamesById[$resolved] = $DB->get_field(
                    'gmk_classrooms',
                    'name',
                    ['id' => $resolved],
                    IGNORE_MISSING
                );
            }
        }
    }

    // Bulk class participants (replaces 4 queries per class).
    $participantsByClass = gmk_bulk_class_participants($classes);

    foreach ($classes as &$class) {
        // Derive Academic Metadata from Subject ID.
        // gmk_class.courseid is a subject id (local_learning_courses.id), but legacy
        // rows store a Moodle course id there instead. Both ranges overlap, so a bare
        // by-id hit can land on another career's subject and relabel the class
        // (2026-07: clase de INGLÉS mostrada como ÉTICA AMBIENTAL). Only trust a
        // by-id match that is consistent with the row (same Moodle course or same
        // plan); otherwise re-interpret courseid as a legacy Moodle course id.
        $meta = null;
        $subjectRefId = !empty($class->courseid) ? (int)$class->courseid : 0;
        if ($subjectRefId) {
            $byId = $subjectsById[$subjectRefId] ?? null;
            $canValidate = !empty($class->corecourseid) || !empty($class->learningplanid);
            if ($byId && (!$canValidate
                || (int)$byId->courseid === (int)$class->corecourseid
                || (int)$byId->learningplanid === (int)$class->learningplanid)) {
                $meta = $byId;
            } else {
                $fallback = $subjectsByCourseid[$subjectRefId] ?? null;
                if ($fallback && !empty($class->learningplanid)
                    && (int)$fallback->learningplanid !== (int)$class->learningplanid) {
                    $fallback = null;
                }
                if (!$fallback) {
                    $fallbackparams = ['courseid' => $subjectRefId];
                    if (!empty($class->learningplanid)) {
                        $fallbackparams['learningplanid'] = (int)$class->learningplanid;
                    }
                    $fallback = $DB->get_record('local_learning_courses', $fallbackparams,
                        'id, learningplanid, periodid, courseid', IGNORE_MULTIPLE);
                    if (!$fallback && !empty($class->corecourseid)) {
                        $fallback = $DB->get_record('local_learning_courses',
                            ['courseid' => (int)$class->corecourseid],
                            'id, learningplanid, periodid, courseid', IGNORE_MULTIPLE);
                    }
                }
                if ($fallback) {
                    $meta = $fallback;
                    gmk_log("WARN list_classes: class {$class->id} courseid {$subjectRefId} tratado como curso Moodle legacy -> materia {$fallback->id}");
                } else if ($byId) {
                    gmk_log("WARN list_classes: class {$class->id} courseid {$subjectRefId} coincide con materia de otro plan ({$byId->learningplanid}); healing omitido");
                }
            }
        }

        if ($meta) {
            if (empty($class->learningplanid) || (int)$class->learningplanid !== (int)$meta->learningplanid) {
                $class->learningplanid = (int)$meta->learningplanid;
            }
            $class->academic_period_id = (int)$meta->periodid;
            if (!isset($class->institutional_period_id)) {
                $class->institutional_period_id = (int)$class->periodid;
            }
            $class->periodid = (int)$meta->periodid;
            if ($class->courseid == $meta->courseid && $class->courseid != $meta->id) {
                $class->courseid = (int)$meta->id;
            } else {
                $class->courseid = (int)$class->courseid;
            }
            $class->corecourseid = (int)$meta->courseid;
        }

        //Set the type class icon and label robustness
        $typeMap = ['0' => 'Presencial', '1' => 'Virtual', '2' => 'Mixta'];
        if (empty($class->typelabel) && isset($typeMap[$class->type])) {
            $class->typelabel = $typeMap[$class->type];
        }

        if ($class->type === '0') {
            $class->icon = 'fa fa-group';
        } else if ($class->type === '2') {
            $class->icon = 'fa fa-handshake-o'; // Icon for Mixta
        } else {
            $class->icon = 'fa fa-desktop';
        }

        //Set the list of choosen days
        $daysES = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
        $daysEN = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        $daysString = $class->classdays;
        $selectedDaysES = [];
        $selectedDaysEN = [];
        foreach ($daysES as $index => $day) {
            $includedDay = intval(substr($daysString, 0, 1)) === 1;
            $includedDay ? array_push($selectedDaysES, $day) : null;
            $includedDay ? array_push($selectedDaysEN, $daysEN[$index]) : null;
            $daysString = substr($daysString, 2);
        }
        $class->selectedDaysES = $selectedDaysES;
        $class->selectedDaysEN = $selectedDaysEN;
        $class->classDaysString = implode(' - ', $selectedDaysES);
        $class->daysFilters = [];
        // Define time constants for readability
        $DAY_START_TS = 21600;  // 6:00 AM in seconds
        $DAY_END_TS = 64800;    // 6:00 PM in seconds

        // Check for Diurna (Daytime)
        if (($class->inittimets >= $DAY_START_TS && $class->inittimets < $DAY_END_TS) ||
            ($class->endtimets >= $DAY_START_TS && $class->endtimets < $DAY_END_TS)
        ) {
            $class->daysFilters[] = 'Diurna';
        }

        // Check for Nocturna (Nighttime)
        if (($class->inittimets < $DAY_START_TS || $class->inittimets >= $DAY_END_TS) ||
            ($class->endtimets < $DAY_START_TS || $class->endtimets >= $DAY_END_TS)
        ) {
            $class->daysFilters[] = 'Nocturna';
        }

        if (in_array('Saturday', $selectedDaysEN)) {
            $class->daysFilters[] = 'Sabatina';
        }
        if (in_array('Sunday', $selectedDaysEN)) {
            $class->daysFilters[] = 'Dominical';
        }

        //set the hour range string
        $class->hourRangeString = $class->inithourformatted . ' - ' . $class->endhourformatted;

        //Set class instructor Info
        $class->instructorName = 'No asignado'; // Fallback to avoid iterative get_string warnings while cache refreshes.
        if (!empty($class->instructorid) && isset($instructorsById[(int)$class->instructorid])) {
            $classInstructor = $instructorsById[(int)$class->instructorid];
            if (!empty($classInstructor)) {
                $class->instructorName = $classInstructor->firstname . ' ' . $classInstructor->lastname;
            }
        }

        // Same idea for the support teacher (optional). Same in-memory map populated
        // by the bulk prefetch above. Empty string (not 'No asignado') when null so
        // the UI can distinguish "no support teacher" from "main not assigned".
        $class->supportInstructorName = '';
        $class->supportInstructorId   = (int)($class->supportinstructorid ?? 0);
        if (!empty($class->supportinstructorid)
            && isset($instructorsById[(int)$class->supportinstructorid])) {
            $supportInstructor = $instructorsById[(int)$class->supportinstructorid];
            if (!empty($supportInstructor)) {
                $class->supportInstructorName = $supportInstructor->firstname . ' ' . $supportInstructor->lastname;
            }
        }

        //Set Learning plan Info
        $class->learningPlanName = 'N/A';
        if (!empty($class->learningplanid) && isset($plansById[(int)$class->learningplanid])) {
            $classLearningPlan = $plansById[(int)$class->learningplanid];
            if ($classLearningPlan) {
                $class->learningPlanName = $classLearningPlan->name;
                $class->learningPlanShortname = $classLearningPlan->shortname;
            }
        }

        //Set period Info
        $class->periodName = 'N/A';
        if (!empty($class->periodid) && isset($periodsById[(int)$class->periodid])) {
            $classLearningPlanPeriod = $periodsById[(int)$class->periodid];
            if ($classLearningPlanPeriod) {
                $class->periodName = $classLearningPlanPeriod->name;
            }
        }

        //Set the course Info
        $class->coreCourseName = 'N/A';
        if (!empty($class->corecourseid) && isset($coursesById[(int)$class->corecourseid])) {
            $classCourse = $coursesById[(int)$class->corecourseid];
            if ($classCourse) {
                $class->course = $classCourse;
                $class->coreCourseName = $classCourse->fullname;
            }
        }
        $class->coursesectionid = $class->coursesectionid;

        // Participants (bulk).
        $classParticipants = $participantsByClass[(int)$class->id] ?? null;
        if ($classParticipants) {
            $class->enroledStudents = count($classParticipants->enroledStudents);
            $class->preRegisteredStudents = count($classParticipants->preRegisteredStudents);
            $class->queuedStudents = count($classParticipants->queuedStudents);
            $class->classFull = $class->preRegisteredStudents >= $class->classroomcapacity;
        } else {
            $class->enroledStudents = 0;
            $class->preRegisteredStudents = 0;
            $class->queuedStudents = 0;
            $class->classFull = false;
        }

        // Resolve classroom name.
        $resolvedClassroomId = !empty($class->classroomid) ? (int)$class->classroomid : 0;
        if ($resolvedClassroomId <= 0 && !empty($class->id) && isset($classroomFallbackByClass[(int)$class->id])) {
            $resolvedClassroomId = $classroomFallbackByClass[(int)$class->id];
        }

        $classroomName = 'Sin aula';
        if ($resolvedClassroomId > 0 && isset($classroomNamesById[$resolvedClassroomId])) {
            $classroomName = (string)$classroomNamesById[$resolvedClassroomId];
            $class->classroomid = $resolvedClassroomId;
        }

        $class->classroomName = $classroomName;
        $class->room = $classroomName;

        //Instructor profile image
        $class->instructorProfileImage = $OUTPUT->image_url('u/f1'); // Default fallback
        if (!empty($class->instructorid) && isset($instructorsById[(int)$class->instructorid])) {
            $user = $instructorsById[(int)$class->instructorid];
            if ($user) {
                $userpicture = new user_picture($user);
                $userpicture->size = 1; // Size f1.
                $class->instructorProfileImage = $userpicture->get_url($PAGE)->out(false);
            }
        }

        //Setting other variables
        $class->startDate =  date('Y-m-d');
        $class->available = !$class->approved;
    }
    return $classes;
}

if (!function_exists('gmk_bulk_course_customfields')) {
    /**
     * Bulk-load customfield_data for a set of courses in a single SQL, grouped by course.
     * Replaces N calls to course_handler::create()->get_instance_data() which each
     * issue two SQL queries (field list + data).
     *
     * @param int[] $courseids
     * @return array<int, array<int, object{shortname:string, value:mixed}>>
     */
    function gmk_bulk_course_customfields(array $courseids) {
        global $DB;
        $result = [];
        if (empty($courseids)) {
            return $result;
        }
        [$insql, $inparams] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'cffid');

        // Single join: data + field (for shortname).
        // NOTE: d.id must be the first column so get_records_sql() has a unique key.
        // A course has many customfield_data rows (one per field); keying by
        // instanceid/courseid collapses them and drops all but one field.
        $sql = "SELECT d.id AS id,
                       d.instanceid AS courseid,
                       f.shortname,
                       d.value,
                       d.valueformat
                  FROM {customfield_data} d
                  JOIN {customfield_field} f ON f.id = d.fieldid
                  JOIN {customfield_category} c ON c.id = f.categoryid
                 WHERE d.instanceid $insql
                   AND c.component = 'core_course'
                   AND c.area = 'course'";
        $rows = $DB->get_records_sql($sql, $inparams);
        foreach ($rows as $r) {
            $cid = (int)$r->courseid;
            if (!isset($result[$cid])) {
                $result[$cid] = [];
            }
            $result[$cid][] = (object)[
                'shortname' => (string)$r->shortname,
                'value' => $r->value,
                'valueformat' => $r->valueformat ?? 0,
            ];
        }
        return $result;
    }
}

if (!function_exists('gmk_bulk_class_participants')) {
    /**
     * Bulk-load enrolled / pre-registered / queued students for a set of classes.
     * Replaces 4 separate $DB->get_records() per class with 4 bulk queries.
     *
     * @param array $classes List of gmk_class records (must have id, groupid, instructorid).
     * @return array<int, stdClass> Map classid => participants object (same shape as get_class_participants()).
     */
    function gmk_bulk_class_participants(array $classes) {
        global $DB;
        $out = [];
        if (empty($classes)) {
            return $out;
        }
        $classIds = [];
        $groupIds = [];
        foreach ($classes as $c) {
            if (empty($c->id)) {
                continue;
            }
            $cid = (int)$c->id;
            $classIds[$cid] = $cid;
            if (!empty($c->groupid)) {
                $groupIds[(int)$c->groupid] = (int)$c->groupid;
            }
        }
        if (empty($classIds)) {
            return $out;
        }

        $approvedClasses = [];
        foreach ($classes as $c) {
            $cid = (int)$c->id;
            $out[$cid] = (object)[
                'enroledStudents' => [],
                'preRegisteredStudents' => [],
                'queuedStudents' => [],
                'progreStudents' => [],
            ];
            if (!empty($c->approved)) {
                $approvedClasses[$cid] = $c;
            }
        }

        // -- enroledStudents --
        $gmByGroup = [];
        if (!empty($groupIds)) {
            [$insql, $inparams] = $DB->get_in_or_equal(array_values($groupIds), SQL_PARAMS_NAMED, 'gid');
            $gmRows = $DB->get_records_select('groups_members', "groupid $insql", $inparams, '', 'id, groupid, userid');
            foreach ($gmRows as $r) {
                $gmByGroup[(int)$r->groupid][(int)$r->userid] = $r;
            }
        }

        $proByClass = [];
        if (!empty($approvedClasses)) {
            [$insql, $inparams] = $DB->get_in_or_equal(array_keys($approvedClasses), SQL_PARAMS_NAMED, 'apc');
            $proRows = $DB->get_records_select(
                'gmk_course_progre',
                "classid $insql",
                $inparams,
                '',
                'id, classid, userid'
            );
            foreach ($proRows as $r) {
                $proByClass[(int)$r->classid][(int)$r->userid] = $r;
            }
        }

        foreach ($classes as $c) {
            $cid = (int)$c->id;
            $instructorId = (int)($c->instructorid ?? 0);

            if (empty($c->groupid) && !empty($c->approved)) {
                $rows = $proByClass[$cid] ?? [];
            } else if (!empty($c->groupid) && isset($gmByGroup[(int)$c->groupid])) {
                $rows = $gmByGroup[(int)$c->groupid];
            } else {
                $rows = [];
            }

            if ($instructorId > 0) {
                $filtered = [];
                foreach ($rows as $uid => $row) {
                    if ((int)$uid !== $instructorId) {
                        $filtered[$uid] = $row;
                    }
                }
                $out[$cid]->enroledStudents = $filtered;
            } else {
                $out[$cid]->enroledStudents = $rows;
            }
        }

        // -- preRegisteredStudents + queuedStudents (single IN clause shared). --
        $classIdList = array_values($classIds);
        [$insql, $inparams] = $DB->get_in_or_equal($classIdList, SQL_PARAMS_NAMED, 'prid');

        $preRows = $DB->get_records_select(
            'gmk_class_pre_registration',
            "classid $insql",
            $inparams,
            '',
            'id, classid, userid'
        );
        $preByClass = [];
        foreach ($preRows as $r) {
            $preByClass[(int)$r->classid][(int)$r->userid] = $r;
        }
        foreach ($classes as $c) {
            $cid = (int)$c->id;
            $instructorId = (int)($c->instructorid ?? 0);
            $rows = $preByClass[$cid] ?? [];
            if ($instructorId > 0) {
                $filtered = [];
                foreach ($rows as $uid => $row) {
                    if ((int)$uid !== $instructorId) {
                        $filtered[$uid] = $row;
                    }
                }
                $out[$cid]->preRegisteredStudents = $filtered;
            } else {
                $out[$cid]->preRegisteredStudents = $rows;
            }
        }

        $qRows = $DB->get_records_select(
            'gmk_class_queue',
            "classid $insql",
            $inparams,
            '',
            'id, classid, userid'
        );
        $qByClass = [];
        foreach ($qRows as $r) {
            $qByClass[(int)$r->classid][(int)$r->userid] = $r;
        }
        foreach ($classes as $c) {
            $cid = (int)$c->id;
            $instructorId = (int)($c->instructorid ?? 0);
            $rows = $qByClass[$cid] ?? [];
            if ($instructorId > 0) {
                $filtered = [];
                foreach ($rows as $uid => $row) {
                    if ((int)$uid !== $instructorId) {
                        $filtered[$uid] = $row;
                    }
                }
                $out[$cid]->queuedStudents = $filtered;
            } else {
                $out[$cid]->queuedStudents = $rows;
            }
        }

        // Apply same dedup rules as get_class_participants(): enrolled subsumes
        // pre-reg and queue; pre-reg subsumes queue.
        foreach ($out as $cid => $bucket) {
            $enrolledIds = [];
            foreach ((array)$bucket->enroledStudents as $e) {
                if (!empty($e->userid)) {
                    $enrolledIds[(int)$e->userid] = true;
                }
            }
            if (!empty($enrolledIds)) {
                $bucket->preRegisteredStudents = array_filter(
                    (array)$bucket->preRegisteredStudents,
                    fn($s) => !isset($enrolledIds[(int)$s->userid])
                );
                $bucket->queuedStudents = array_filter(
                    (array)$bucket->queuedStudents,
                    fn($s) => !isset($enrolledIds[(int)$s->userid])
                );
            }
            $preIds = [];
            foreach ((array)$bucket->preRegisteredStudents as $s) {
                if (!empty($s->userid)) {
                    $preIds[(int)$s->userid] = true;
                }
            }
            if (!empty($preIds)) {
                $bucket->queuedStudents = array_filter(
                    (array)$bucket->queuedStudents,
                    fn($s) => !isset($preIds[(int)$s->userid])
                );
            }
        }
        return $out;
    }
}

function get_class_course_info($coreCourseId)
{
    $course = get_course($coreCourseId);
    $courseCustomFields = \core_course\customfield\course_handler::create()->get_instance_data($coreCourseId);
    foreach ($courseCustomFields as $courseCustomField) {
        $course->{$courseCustomField->get_field()->get('shortname')} = $courseCustomField->get_value();
    }
    return $course;
}

/**
 * Convert classdays bitmask (1/0/...) to canonical day labels for gmk_class_schedules.
 *
 * @param string $classdays
 * @return array Clean day key => day label
 */
function gmk_get_enabled_schedule_days_from_bitmask($classdays)
{
    $dayLabels = ['Lunes', 'Martes', 'Miercoles', 'Jueves', 'Viernes', 'Sabado', 'Domingo'];
    $parts = explode('/', (string)$classdays);
    if (count($parts) < 7) {
        $parts = array_pad($parts, 7, '0');
    }

    $enabled = [];
    foreach ($dayLabels as $idx => $label) {
        if ((string)($parts[$idx] ?? '0') === '1') {
            $enabled[cleanString($label)] = $label;
        }
    }
    return $enabled;
}

/**
 * Normalize assigned date list for a schedule row.
 * Keeps only valid YYYY-MM-DD values that match the schedule day and class date range.
 *
 * @param mixed $assignedDates
 * @param string $scheduleDay
 * @param int $initDateTs
 * @param int $endDateTs
 * @return array
 */
function gmk_normalize_assigned_dates_for_schedule($assignedDates, $scheduleDay, $initDateTs, $endDateTs)
{
    if (!is_array($assignedDates) || empty($assignedDates)) {
        return [];
    }

    $dayMap = [
        'lunes' => 1,
        'monday' => 1,
        'martes' => 2,
        'tuesday' => 2,
        'miercoles' => 3,
        'wednesday' => 3,
        'jueves' => 4,
        'thursday' => 4,
        'viernes' => 5,
        'friday' => 5,
        'sabado' => 6,
        'saturday' => 6,
        'domingo' => 7,
        'sunday' => 7
    ];

    $dayToken = cleanString((string)$scheduleDay);
    $targetDay = $dayMap[$dayToken] ?? 0; // 1=Mon ... 7=Sun

    $rangeStart = null;
    $rangeEnd = null;
    if (!empty($initDateTs)) {
        $rangeStart = strtotime(date('Y-m-d', (int)$initDateTs) . ' 00:00:00');
    }
    if (!empty($endDateTs)) {
        $rangeEnd = strtotime(date('Y-m-d', (int)$endDateTs) . ' 23:59:59');
    }

    $seen = [];
    $normalized = [];
    foreach ($assignedDates as $rawDate) {
        if (!is_string($rawDate) && !is_numeric($rawDate)) {
            continue;
        }

        $dateStr = trim((string)$rawDate);
        if (strlen($dateStr) >= 10) {
            $dateStr = substr($dateStr, 0, 10);
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)) {
            continue;
        }

        $dateTs = strtotime($dateStr . ' 00:00:00');
        if ($dateTs === false) {
            continue;
        }
        if ($rangeStart !== null && $dateTs < $rangeStart) {
            continue;
        }
        if ($rangeEnd !== null && $dateTs > $rangeEnd) {
            continue;
        }
        if ($targetDay > 0 && (int)date('N', $dateTs) !== $targetDay) {
            continue;
        }
        if (isset($seen[$dateStr])) {
            continue;
        }

        $seen[$dateStr] = true;
        $normalized[] = $dateStr;
    }

    sort($normalized, SORT_STRING);
    return $normalized;
}

/**
 * Keep gmk_class_schedules aligned after class edits.
 * If day/time/date range changed, assigned_dates is cleared so activity generation
 * re-derives dates from classdays + date range.
 *
 * @param stdClass $class
 * @param stdClass|null $oldClass
 * @return void
 */
function gmk_sync_class_schedules_for_class_update($class, $oldClass = null)
{
    global $DB, $USER;

    $scheduleRecords = $DB->get_records('gmk_class_schedules', ['classid' => $class->id], 'id ASC');
    if (empty($scheduleRecords)) {
        return;
    }

    $enabledDays = gmk_get_enabled_schedule_days_from_bitmask((string)$class->classdays);
    $dayChanged = !$oldClass || (string)$class->classdays !== (string)$oldClass->classdays;
    $timeChanged = !$oldClass
        || (string)$class->inittime !== (string)$oldClass->inittime
        || (string)$class->endtime !== (string)$oldClass->endtime;
    $dateChanged = !$oldClass
        || (int)$class->initdate !== (int)$oldClass->initdate
        || (int)$class->enddate !== (int)$oldClass->enddate;
    $clearAssignedDates = $dayChanged || $timeChanged || $dateChanged;

    $daySeen = [];
    $updated = 0;
    $deleted = 0;
    $inserted = 0;
    $now = time();

    foreach ($scheduleRecords as $record) {
        $dayKey = cleanString((string)$record->day);

        if (!isset($enabledDays[$dayKey])) {
            $DB->delete_records('gmk_class_schedules', ['id' => $record->id]);
            $deleted++;
            continue;
        }

        $daySeen[$dayKey] = true;
        $dirty = false;

        $canonicalDay = $enabledDays[$dayKey];
        if ((string)$record->day !== (string)$canonicalDay) {
            $record->day = $canonicalDay;
            $dirty = true;
        }
        if ((string)$record->start_time !== (string)$class->inittime) {
            $record->start_time = $class->inittime;
            $dirty = true;
        }
        if ((string)$record->end_time !== (string)$class->endtime) {
            $record->end_time = $class->endtime;
            $dirty = true;
        }
        if ($clearAssignedDates && !empty($record->assigned_dates)) {
            $record->assigned_dates = null;
            $dirty = true;
        }

        if ($dirty) {
            $record->timemodified = $now;
            if (!empty($USER->id)) {
                $record->usermodified = (int)$USER->id;
            }
            $DB->update_record('gmk_class_schedules', $record);
            $updated++;
        }
    }

    foreach ($enabledDays as $dayKey => $dayLabel) {
        if (!empty($daySeen[$dayKey])) {
            continue;
        }

        $newSchedule = new stdClass();
        $newSchedule->classid = $class->id;
        $newSchedule->day = $dayLabel;
        $newSchedule->start_time = $class->inittime;
        $newSchedule->end_time = $class->endtime;
        $newSchedule->classroomid = !empty($class->classroomid) ? (int)$class->classroomid : null;
        $newSchedule->excluded_dates = null;
        $newSchedule->assigned_dates = null;
        $newSchedule->usermodified = !empty($USER->id) ? (int)$USER->id : 0;
        $newSchedule->timecreated = $now;
        $newSchedule->timemodified = $now;
        $DB->insert_record('gmk_class_schedules', $newSchedule);
        $inserted++;
    }

    if ($updated || $deleted || $inserted) {
        gmk_log(
            "INFO: class {$class->id} schedules synced after edit "
            . "(updated={$updated}, inserted={$inserted}, deleted={$deleted}, clearAssignedDates="
            . ($clearAssignedDates ? '1' : '0') . ")"
        );
    }
}

function update_class($classParams)
{
    global $DB, $USER;
    
    // Check if class is closed
    if (is_class_closed($classParams['classId'])) {
        throw new \moodle_exception('error_class_closed_modification', 'local_grupomakro_core');
    }
    
    $class = $DB->get_record('gmk_class', ['id' => $classParams['classId']]);
    $oldClass = clone $class; // Save copy for diff comparison
    $classOldInstructorId = $class->instructorid;
    $classOldSupportInstructorId = (int)($class->supportinstructorid ?? 0);

    $class->name           = $classParams["name"];
    $class->type           = $classParams["type"];
    $class->learningplanid = $classParams["learningPlanId"];
    // periodId = academic/plan period (local_learning_periods)
    // academicPeriodId = institutional/lective period (gmk_academic_periods)
    // gmk_class.periodid stores the institutional period. Never fall back to
    // periodId here: it is a different concept (plan/level period) and mixing
    // them corrupts the institutional period link (incident 2026-07-20, classes
    // silently reassigned to a nonexistent periodid taken from periodId). If the
    // request omits academicPeriodId, keep the class's existing periodid as-is.
    if (!empty($classParams["academicPeriodId"])) {
        $class->periodid = (int)$classParams["academicPeriodId"];
    }
    $class->courseid       = $classParams["courseId"];
    $class->instructorid   = $classParams["instructorId"];
    // Optional support teacher (admin/director only). 0/null clears it.
    // When support equals main, we treat it as "no support" — having the same
    // user in both roles is meaningless and double-enrolls them in BBB.
    if (array_key_exists('supportTeacherId', $classParams)) {
        $newSupportId = (int)$classParams['supportTeacherId'];
        if ($newSupportId > 0 && $newSupportId === (int)$class->instructorid) {
            $newSupportId = 0;
        }
        $class->supportinstructorid = $newSupportId > 0 ? $newSupportId : null;
    }
    $class->inittime       = $classParams["initTime"];
    $class->endtime        = $classParams["endTime"];
    $class->initdate       = isset($classParams["initDate"]) ? strtotime($classParams["initDate"]) : 0;
    $class->enddate        = isset($classParams["endDate"]) ? strtotime($classParams["endDate"]) : 0;
    $class->classdays      = $classParams["classDays"];
    if (array_key_exists("classroomId", $classParams)) {
        $roomToken = trim((string)$classParams["classroomId"]);
        $isVirtual = (int)$class->type === 1;
        if ($roomToken === '' || $roomToken === '0' || core_text::strtolower($roomToken) === 'sin aula') {
            // Presencial/Mixta classes always require a room in the edit form (the select
            // is `required` whenever modality != Virtual), so an empty token here means the
            // UI failed to resolve the class's current room (e.g. a classRoomIndex mismatch
            // when the room list didn't contain it) — not that the user intentionally cleared
            // it. Only actually-Virtual classes may legitimately have no room.
            $class->classroomid = $isVirtual ? null : $class->classroomid;
        } else {
            $class->classroomid = (int)$roomToken;
        }
    }
    $class->usermodified   = $USER->id;
    $class->timemodified   = time();

    // Update classroom capacity if provided (non-zero means explicitly set)
    if (isset($classParams["classroomCapacity"]) && $classParams["classroomCapacity"] > 0) {
        $class->classroomcapacity = $classParams["classroomCapacity"];
    }

    $class = fill_computed_class_values($class, $classParams);

    $classUpdated = $DB->update_record('gmk_class', $class);

    // Keep BBB participant moderator in sync with class instructor (and support
    // teacher). gmk_build_bbb_participants_json() already includes both.
    if ((int)$class->instructorid !== (int)$classOldInstructorId
        || (int)($class->supportinstructorid ?? 0) !== $classOldSupportInstructorId) {
        gmk_sync_bbb_moderator_rules_for_class((int)$class->id);
    }

    $groupIdentityChanged = (
        (string)$class->name !== (string)$oldClass->name ||
        (int)$class->type !== (int)$oldClass->type ||
        (int)$class->periodid !== (int)$oldClass->periodid ||
        (int)($class->classroomid ?? 0) !== (int)($oldClass->classroomid ?? 0)
    );
    if ((int)($class->groupid ?? 0) > 0 && (
        $class->instructorid !== $classOldInstructorId
        || (int)($class->supportinstructorid ?? 0) !== $classOldSupportInstructorId
        || $groupIdentityChanged
    )) {
        update_class_group($class, $classOldInstructorId, $classOldSupportInstructorId);
    }

    // When the support teacher changes, ensure they're enrolled in the Moodle
    // course as editingteacher so they pick up all the same capabilities as the
    // main instructor (attendance grading, BBB, group membership is handled in
    // update_class_group above).
    if ((int)($class->supportinstructorid ?? 0) !== $classOldSupportInstructorId) {
        gmk_sync_support_teacher_enrollment($class, $classOldSupportInstructorId);
    }

    // Keep schedule rows aligned with classroom selected in editclass, even if
    // date/time did not change (no activity rebuild needed for room-only updates).
    if ((int)($class->classroomid ?? 0) !== (int)($oldClass->classroomid ?? 0)) {
        $DB->execute(
            "UPDATE {gmk_class_schedules}
                SET classroomid = :rid, timemodified = :tm, usermodified = :um
              WHERE classid = :cid",
            [
                'rid' => !empty($class->classroomid) ? (int)$class->classroomid : null,
                'tm' => time(),
                'um' => (int)$USER->id,
                'cid' => (int)$class->id
            ]
        );
    }
    
    // Performance Optimization: Only recreate activities if schedule parameters changed
    // Activities creation involves nuking old modules and creating new ones (very slow).
    // Note: a teacher change (main OR support) is NOT here either — it does not
    // change the schedule or the activity set, only the BBB moderator rules, which
    // gmk_sync_bbb_moderator_rules_for_class() already updates above, and the group
    // membership (update_class_group). Counting it as a schedule change queued a
    // full rebuild that deleted sessions not yet given (class 9835, 2026-10-28).
    $scheduleChanged = (
        $class->type != $oldClass->type ||
        $class->periodid != $oldClass->periodid ||
        $class->inittime != $oldClass->inittime ||
        $class->endtime != $oldClass->endtime ||
        $class->initdate != $oldClass->initdate ||
        $class->enddate != $oldClass->enddate ||
        $class->classdays != $oldClass->classdays
    );

    // Always create if it's a new class (not covered here) or if critical params changed.
    // If only name changed, we SKIP the heavy activity rebuild.
    if ($scheduleChanged) {
        // Keep schedule rows in sync with editclass before regenerating Moodle sessions.
        gmk_sync_class_schedules_for_class_update($class, $oldClass);

        $task = new \local_grupomakro_core\task\update_class_activities();
        $task->set_custom_data(['classId' => $class->id, 'updating' => true, 'userId' => $USER->id]);
        \core\task\manager::queue_adhoc_task($task);
    }
}

function update_class_group($class, $oldInstructorId, $oldSupportInstructorId = 0)
{
    global $DB;

    $groupReason = '';
    if (!gmk_is_valid_class_group($class, $groupReason)) {
        $newGroupId = create_class_group($class);
        $class->groupid = (int)$newGroupId;
        if (!empty($class->id)) {
            $DB->set_field('gmk_class', 'groupid', (int)$newGroupId, ['id' => (int)$class->id]);
        }
        gmk_log("INFO: update_class_group repaired group for class {$class->id}: groupid={$newGroupId} reason={$groupReason}");
    }

    if (empty($class->groupid)) {
        throw new Exception('Error updating class group: missing groupid');
    }

    $updatedClassGroup = new stdClass();
    $updatedClassGroup->id = (int)$class->groupid;
    $updatedClassGroup->name = $class->name . '-' . $class->id;
    $updatedClassGroup->courseid = $class->corecourseid;
    $updatedClassGroup->description = 'Group for the ' . $updatedClassGroup->name . ' class';
    $updatedClassGroup->descriptionformat = 1;
    $updatedClassGroup->updatedGroup = groups_update_group($updatedClassGroup);

    if (!$updatedClassGroup->updatedGroup) {
        throw new Exception('Error updating class group');
    }

    //Remove/add instructor only when instructor actually changed.
    if ((int)$oldInstructorId !== (int)$class->instructorid) {
        if (!empty($oldInstructorId) && (int)$oldInstructorId > 0) {
            groups_remove_member((int)$class->groupid, (int)$oldInstructorId);
        }
        if (!empty($class->instructorid) && (int)$class->instructorid > 0) {
            groups_add_member((int)$class->groupid, (int)$class->instructorid);
        }
    }

    // Same handling for support teacher. The main instructor is intentionally
    // re-added (idempotent) if the support change accidentally targets them —
    // groups_add_member handles deduplication internally.
    $newSupportId = (int)($class->supportinstructorid ?? 0);
    if ((int)$oldSupportInstructorId !== $newSupportId) {
        if ($oldSupportInstructorId > 0 && $oldSupportInstructorId !== (int)$class->instructorid) {
            groups_remove_member((int)$class->groupid, (int)$oldSupportInstructorId);
        }
        if ($newSupportId > 0 && $newSupportId !== (int)$class->instructorid) {
            groups_add_member((int)$class->groupid, $newSupportId);
        }
    }

    return $updatedClassGroup->updatedGroup;
}

/**
 * Sync course enrollment for the support teacher of a class.
 *
 * Ensures the support teacher is enrolled in the class's Moodle course as
 * editingteacher, matching the main instructor's role. Group membership is
 * handled separately by update_class_group(); BBB moderator sync by
 * gmk_sync_bbb_moderator_rules_for_class().
 *
 * @param stdClass $class gmk_class row (must include supportinstructorid + corecourseid).
 * @param int $oldSupportInstructorId Previous supportinstructorid (0 if none).
 * @return array{enrolled:int,unenrolled:int,skipped:int,errors:array<int,string>}
 */
function gmk_sync_support_teacher_enrollment(stdClass $class, int $oldSupportInstructorId = 0): array {
    global $DB;
    $result = ['enrolled' => 0, 'unenrolled' => 0, 'skipped' => 0, 'errors' => []];

    $coreCourseId = (int)($class->corecourseid ?? 0);
    $newSupportId = (int)($class->supportinstructorid ?? 0);
    $mainId       = (int)($class->instructorid ?? 0);

    if ($coreCourseId <= 0) {
        $result['errors'][] = 'missing_corecourseid';
        return $result;
    }

    $enrolplugin   = enrol_get_plugin('manual');
    $teacherRoleId = $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
    if (!$enrolplugin || !$teacherRoleId) {
        $result['errors'][] = 'missing_enrol_or_role';
        return $result;
    }

    // Unenroll the previous support teacher (if any) — leaving them enrolled
    // as editingteacher of the course is OK (they can keep access to other
    // classes), but if they're suspended/removed we don't want a dangling
    // role assignment. We leave the choice conservative: only unenroll when
    // the user explicitly opted out (i.e. they were support and now are not).
    if ($oldSupportInstructorId > 0
        && $oldSupportInstructorId !== $mainId
        && $oldSupportInstructorId !== $newSupportId) {
        // No-op unenroll: editingteacher is a per-course capability; if the
        // user is support for OTHER classes of the same course, they should
        // remain enrolled. We therefore do NOT actively unenroll — only flag
        // via gmk_log that the previous support lost the class.
        gmk_log("INFO: support teacher {$oldSupportInstructorId} removed from class {$class->id} (course {$coreCourseId})");
    }

    if ($newSupportId <= 0 || $newSupportId === $mainId) {
        $result['skipped']++;
        return $result;
    }

    $coreUser = core_user::get_user($newSupportId);
    if (!$coreUser || $coreUser->suspended === '1' || $coreUser->deleted === '1') {
        $result['errors'][] = 'support_teacher_invalid:' . $newSupportId;
        $result['skipped']++;
        return $result;
    }

    $courseInstance = get_manual_enroll($coreCourseId);
    if (!$courseInstance) {
        $result['errors'][] = 'no_manual_enrol_instance:' . $coreCourseId;
        return $result;
    }

    $enrolplugin->enrol_user($courseInstance, $newSupportId, $teacherRoleId);
    $result['enrolled']++;
    gmk_log("INFO: support teacher {$newSupportId} enrolled as editingteacher in course {$coreCourseId} (class {$class->id})");

    return $result;
}

function fill_computed_class_values($class, $classParams)
{
    global $DB;
    //Let's fill the computed fields ----------------------------------------------------------------------------------------------------------------------

    //Type label
    $classLabels = ['1' => 'Virtual', '0' => 'Presencial', '2' => 'Mixta'];
    $class->typelabel = $classLabels[$classParams["type"]];

    //Core course ID
    $learningCourseId = $DB->get_field('local_learning_courses', 'courseid', ['id' => $classParams["courseId"]]);
    $course = get_course($learningCourseId);
    $class->corecourseid = $course->id;

    //Instructor learning plan ID
    $class->instructorlpid = $DB->get_field('local_learning_users', 'id', ['userid' => $classParams["instructorId"], 'learningplanid' => $classParams["learningPlanId"]]);

    //Hours formatted, hours timestamps (seconds after midnight) and classduration (seconds)
    $class->inithourformatted = date('h:i A', strtotime($classParams["initTime"]));
    $class->endhourformatted = date('h:i A', strtotime($classParams["endTime"]));
    $classTimestamps = convert_time_range_to_timestamp_range([$classParams["initTime"], $classParams["endTime"]]);
    $class->inittimets = $classTimestamps["initTS"];
    $class->endtimets = $classTimestamps["endTS"];
    $class->classduration = $classTimestamps["endTS"] - $classTimestamps["initTS"];

    return $class;
}

function get_class_participants($class)
{
    global $DB;

    $instructorId = (int)($class->instructorid ?? 0);

    $classParticipants = new stdClass();

    // enroledStudents: group members excluding the instructor.
    // For classes without a Moodle group (groupid=0), use gmk_course_progre as the enrolled list
    // only when the class is approved Ã¢â‚¬â€ before approval the group is the source of truth.
    if (empty($class->groupid) && !empty($class->approved)) {
        $classParticipants->enroledStudents = $instructorId
            ? $DB->get_records_select('gmk_course_progre', 'classid = :cid AND userid != :uid', ['cid' => $class->id, 'uid' => $instructorId])
            : $DB->get_records('gmk_course_progre', ['classid' => $class->id]);
    } else if ($instructorId) {
        $classParticipants->enroledStudents = $DB->get_records_select(
            'groups_members', 'groupid = :gid AND userid != :uid',
            ['gid' => $class->groupid, 'uid' => $instructorId]
        );
    } else {
        $classParticipants->enroledStudents = $DB->get_records('groups_members', ['groupid' => $class->groupid]);
    }

    // preRegisteredStudents: exclude instructor
    if ($instructorId) {
        $classParticipants->preRegisteredStudents = $DB->get_records_select(
            'gmk_class_pre_registration', 'classid = :cid AND userid != :uid',
            ['cid' => $class->id, 'uid' => $instructorId]
        );
    } else {
        $classParticipants->preRegisteredStudents = $DB->get_records('gmk_class_pre_registration', ['classid' => $class->id]);
    }

    // queuedStudents: exclude instructor
    if ($instructorId) {
        $classParticipants->queuedStudents = $DB->get_records_select(
            'gmk_class_queue', 'classid = :cid AND userid != :uid',
            ['cid' => $class->id, 'uid' => $instructorId]
        );
    } else {
        $classParticipants->queuedStudents = $DB->get_records('gmk_class_queue', ['classid' => $class->id]);
    }

    $classParticipants->progreStudents = $DB->get_records('gmk_course_progre', ['classid' => $class->id]);

    // 1. Remove from pre_registration and queue anyone already in enroledStudents.
    $enrolledUserIds = [];
    foreach ((array)$classParticipants->enroledStudents as $e) {
        if (!empty($e->userid)) {
            $enrolledUserIds[] = (int)$e->userid;
        }
    }
    if (!empty($enrolledUserIds)) {
        $enrolledSet = array_flip($enrolledUserIds);
        $classParticipants->preRegisteredStudents = array_filter(
            (array)$classParticipants->preRegisteredStudents,
            fn($s) => !isset($enrolledSet[(int)$s->userid])
        );
        $classParticipants->queuedStudents = array_filter(
            (array)$classParticipants->queuedStudents,
            fn($s) => !isset($enrolledSet[(int)$s->userid])
        );
    }

    // 2. If the same student is in both pre_registration AND queue, keep only pre_registration.
    //    This prevents double-counting when both tables have the same userid for the same class.
    $preRegUserIds = [];
    foreach ((array)$classParticipants->preRegisteredStudents as $s) {
        if (!empty($s->userid)) {
            $preRegUserIds[] = (int)$s->userid;
        }
    }
    if (!empty($preRegUserIds)) {
        $preRegSet = array_flip($preRegUserIds);
        $classParticipants->queuedStudents = array_filter(
            (array)$classParticipants->queuedStudents,
            fn($s) => !isset($preRegSet[(int)$s->userid])
        );
    }

    return $classParticipants;
}

function get_enrolled_students_by_courseid($corecourseid)
{
    global $DB;

    $sql = "SELECT u.id, u.firstname, u.lastname, u.email, u.username, u.idnumber
            FROM {user} u
            JOIN {user_enrolments} ue ON u.id = ue.userid
            JOIN {enrol} e ON ue.enrolid = e.id
            WHERE e.courseid = :courseid
            AND u.deleted = 0
            ORDER BY u.lastname, u.firstname";

    $users = $DB->get_records_sql($sql, ['courseid' => $corecourseid]);

    // Format to match existing structure (with userid field for compatibility)
    return array_map(function ($u) {
        return (object)[
            'id' => $u->id,
            'userid' => $u->id,  // Add userid for compatibility with existing frontend code
            'firstname' => $u->firstname,
            'lastname' => $u->lastname,
            'email' => $u->email,
            'username' => $u->username,
            'idnumber' => $u->idnumber
        ];
    }, $users);
}

function check_course_alternative_schedules($selectedClass, $userId)
{
    global $DB;

    $alternatives = student_get_active_classes($userId, $selectedClass->corecourseid);

    unset($alternatives[$selectedClass->corecourseid]['schedules'][$selectedClass->id]);

    $alternatives[$selectedClass->corecourseid]['schedules'] = array_filter($alternatives[$selectedClass->corecourseid]['schedules'], function ($courseClass) {
        return !$courseClass->classFull;
    });
    return $alternatives;
}

function add_user_to_class_queue($userId, $class)
{
    global $DB, $USER;

    if ($DB->record_exists('gmk_class_queue', ['classid' => $class->id, 'userid' => $userId])) {
        return true;
    }

    $classQueueRecord = new stdClass();
    $classQueueRecord->timecreated = time();
    $classQueueRecord->timemodified = time();
    $classQueueRecord->usermodified = $USER->id;
    $classQueueRecord->userid = $userId;
    $classQueueRecord->classid = $class->id;
    $classQueueRecord->courseid = $class->corecourseid;

    return !!$DB->insert_record('gmk_class_queue', $classQueueRecord);
}

function add_user_to_class_pre_registry($userId, $class)
{
    global $DB, $USER;

    if ($DB->record_exists('gmk_class_pre_registration', ['classid' => $class->id, 'userid' => $userId])) {
        return true;
    }

    $classPreRegistryRecord = new stdClass();
    $classPreRegistryRecord->timecreated = time();
    $classPreRegistryRecord->timemodified = time();
    $classPreRegistryRecord->usermodified = $USER->id;
    $classPreRegistryRecord->userid = $userId;
    $classPreRegistryRecord->classid = $class->id;
    $classPreRegistryRecord->courseid = $class->corecourseid;

    return !!$DB->insert_record('gmk_class_pre_registration', $classPreRegistryRecord);
}

function get_class_schedules_overview($params)
{
    global $DB;

    $learningPlansCoursesSchedules = get_learning_plan_course_schedules($params);


    $learningPlansCoursesSchedules = array_map(function ($course) {
        $course->numberOfClasses = count($course->schedules);
        $course->totalParticipants = 0;
        $course->totalQueued = 0;
        $course->totalCapacity = 0;
        foreach ($course->schedules as $schedule) {
            $capacity = (int)($schedule->classroomcapacity ?? 0);
            $approved = (int)($schedule->approved ?? 0) > 0;
            $enrolled = (int)($schedule->enroledStudents ?? 0);
            $preregistered = (int)($schedule->preRegisteredStudents ?? 0);
            $queued = (int)($schedule->queuedStudents ?? 0);

            // Keep the same semantics shown in scheduleapproval cards:
            // approved class -> users = enrolled
            // non-approved class -> users = preregistered
            $schedule->displayUsers = $approved ? $enrolled : $preregistered;

            $course->totalCapacity += $capacity;
            $course->totalParticipants += (int)$schedule->displayUsers;
            $course->totalQueued += $queued;
        }
        $course->remainingCapacity = $course->totalCapacity - $course->totalParticipants;
        $course->capacityPercent = $course->totalCapacity > 0
            ? ($course->remainingCapacity / $course->totalCapacity)
            : 1;

        $course->capacityColor = '#FFECB3';
        $course->capacityPercent === 1 ? $course->capacityColor = '#00E676' : ($course->capacityPercent < 0.20 ? '#FF5252' : null);
        return $course;
    }, $learningPlansCoursesSchedules);

    return $learningPlansCoursesSchedules;
}

function get_learning_plan_course_schedules($params)
{
    global $DB;

    error_log("DEBUG get_learning_plan_course_schedules: params=" . json_encode($params));

    //Set the filters if provided
    $filters = construct_course_schedules_filter($params);

    error_log("DEBUG get_learning_plan_course_schedules: filters=" . json_encode($filters));

    $openClasses = [];
    foreach ($filters as $filter) {
        $found = list_classes($filter);
        error_log("DEBUG get_learning_plan_course_schedules: filter=" . json_encode($filter) . " found=" . count($found) . " classes");
        
        // Also check: how many total classes exist for this corecourseid regardless of closed/period?
        if (empty($found) && !empty($filter['corecourseid'])) {
            $allForCourse = $DB->count_records('gmk_class', ['corecourseid' => $filter['corecourseid']]);
            $closedForCourse = $DB->count_records('gmk_class', ['corecourseid' => $filter['corecourseid'], 'closed' => 1]);
            $periodForCourse = !empty($filter['periodid']) ? $DB->count_records('gmk_class', ['corecourseid' => $filter['corecourseid'], 'periodid' => $filter['periodid']]) : 0;
            error_log("DEBUG: For corecourseid={$filter['corecourseid']}: total=$allForCourse, closed=$closedForCourse, with periodid={$filter['periodid']}=$periodForCourse");
        }
        
        $openClasses = array_merge($openClasses, $found);
    }

    error_log("DEBUG get_learning_plan_course_schedules: total openClasses=" . count($openClasses));

    $classesByCoursePeriodAndLearningPlan = [];

    foreach ($openClasses as $class) {

        $containerKey = $class->coreCourseName . '-' . $class->periodName . '-' . ($class->course->tc ? 'tc' : $class->learningplanid);

        if (!array_key_exists($containerKey, $classesByCoursePeriodAndLearningPlan)) {
            $course = new stdClass();
            $course->courseId = $class->corecourseid;
            $course->courseName = $class->coreCourseName;
            $course->periodNames = [$class->periodName];
            $course->periodIds = [$class->periodid];
            $course->learningPlanIds = [$class->learningplanid];
            $course->learningPlanNames = [$class->learningPlanName];
            $course->tc =  $class->course->tc;
            $course->schedules = [$class];

            $classesByCoursePeriodAndLearningPlan[$containerKey] = $course;
            continue;
        }
        if ($class->course->tc && !in_array($class->learningPlanName, $classesByCoursePeriodAndLearningPlan[$containerKey]->learningPlanNames)) {
            $classesByCoursePeriodAndLearningPlan[$containerKey]->learningPlanNames[] = $class->learningPlanName;
            $classesByCoursePeriodAndLearningPlan[$containerKey]->learningPlanIds[] = $class->learningplanid;
        }
        if ($class->course->tc && !in_array($class->periodid, $classesByCoursePeriodAndLearningPlan[$containerKey]->periodIds)) {
            $classesByCoursePeriodAndLearningPlan[$containerKey]->periodIds[] = $class->periodid;
            !in_array($class->periodName, $classesByCoursePeriodAndLearningPlan[$containerKey]->periodNames) ? $classesByCoursePeriodAndLearningPlan[$containerKey]->periodNames[] = $class->periodName : null;
        }
        $classesByCoursePeriodAndLearningPlan[$containerKey]->schedules[] = $class;
    }

    $classesByCoursePeriodAndLearningPlan = array_map(function ($course) {
        $course->learningPlanNames = implode(',', $course->learningPlanNames);
        $course->periodIds = implode(',', $course->periodIds);
        $course->periodNames = implode(',', $course->periodNames);
        $course->learningPlanIds = implode(',', $course->learningPlanIds);
        return $course;
    }, $classesByCoursePeriodAndLearningPlan);

    return $classesByCoursePeriodAndLearningPlan;
}

function construct_course_schedules_filter($params)
{
    global $DB;

    $filtersArray = [];
    $filters = ['closed' => 0];

    $params['skipApproved'] ? $filters['approved'] = '0' : null;
    $params['courseId'] ? $filters['corecourseid'] = $params['courseId'] : null;

    if ($params['periodIds']) {
        $periods = explode(",", $params['periodIds']);
        
        // The periodIds from the schedule panel are academic-level IDs
        // (from local_learning_courses.periodid), but gmk_class.periodid stores 
        // the institutional period ID (from gmk_academic_periods).
        // We need to resolve them: find the institutional periods for these classes.
        $resolvedPeriods = [];
        
        if (!empty($params['courseId'])) {
            foreach ($periods as $period) {
                $period = trim($period);
                
                // First, try direct match (works if periodid IS the institutional period)
                $directCount = $DB->count_records('gmk_class', array_merge($filters, ['periodid' => $period]));
                if ($directCount > 0) {
                    $resolvedPeriods[] = $period;
                    continue;
                }
                
                // If no direct match, this is likely an academic-level periodid.
                // Find the subjects in local_learning_courses for this academicPeriodId + courseId,
                // then look up what institutional period their classes belong to.
                $subjects = $DB->get_records('local_learning_courses', [
                    'courseid' => $params['courseId'],
                    'periodid' => $period
                ], '', 'id');
                
                if (!empty($subjects)) {
                    $subjectIds = array_keys($subjects);
                    foreach ($subjectIds as $sid) {
                        $classesForSubj = $DB->get_records('gmk_class', array_merge($filters, ['courseid' => $sid]), '', 'DISTINCT periodid');
                        foreach ($classesForSubj as $cls) {
                            if (!in_array($cls->periodid, $resolvedPeriods)) {
                                $resolvedPeriods[] = $cls->periodid;
                            }
                        }
                    }
                }
                
                // If still nothing found, keep the original period as fallback
                if (empty($resolvedPeriods)) {
                    $resolvedPeriods[] = $period;
                }
            }
        } else {
            $resolvedPeriods = $periods;
        }
        
        error_log("DEBUG construct_course_schedules_filter: input periods=[" . implode(',', $periods) . "] resolved=[" . implode(',', $resolvedPeriods) . "]");
        
        foreach ($resolvedPeriods as $period) {
            $filtersCopy = $filters;
            $filtersCopy['periodid'] = $period;
            $filtersArray[] = $filtersCopy;
        }
    } else {
        $filtersArray[] = $filters;
    }
    return $filtersArray;
}

function approve_course_schedules($approvingSchedules)
{
    global $DB, $USER;

    $approveResults = [];
    foreach ($approvingSchedules as $schedule) {
        // Get the class record with all fields
        $class = $DB->get_record('gmk_class', ['id' => $schedule['classId']], '*', MUST_EXIST);

        // If already approved, still process any pending students (idempotent re-enrolment).
        $alreadyApproved = (bool)$class->approved;

        $schedulePreRegisteredStudents = $DB->get_records('gmk_class_pre_registration', ['classid' => $schedule['classId']]);
        $scheduleQueuedStudents = $DB->get_records('gmk_class_queue', ['classid' => $schedule['classId']]);

        gmk_log("approve_course_schedules: classId={$schedule['classId']} groupid={$class->groupid} corecourseid={$class->corecourseid} approved={$class->approved} alreadyApproved=" . ($alreadyApproved ? 'true' : 'false'));
        gmk_log("approve_course_schedules: preReg=" . count($schedulePreRegisteredStudents) . " queued=" . count($scheduleQueuedStudents));

        // Deduplicate by userid Ã¢â‚¬â€ a student may appear in both tables
        $allStudents = [];
        foreach (array_merge($schedulePreRegisteredStudents, $scheduleQueuedStudents) as $s) {
            $allStudents[$s->userid] = $s;
        }

        gmk_log("approve_course_schedules: deduped students=" . count($allStudents) . " userids=" . implode(',', array_keys($allStudents)));

        $enrolmentResults = enrolApprovedScheduleStudents($allStudents, $class);
        gmk_log("approve_course_schedules: enrolmentResults=" . json_encode($enrolmentResults));

        // Make sure the id field is set before updating
        if (!isset($class->id)) {
            throw new Exception('Class ID is missing from the record');
        }

        if (!$alreadyApproved) {
            $class->approved = 1;
            $classApproved = $DB->update_record('gmk_class', $class);
        } else {
            $classApproved = true;
        }

        // NOTE: queue/pre_reg records are intentionally preserved Ã¢â‚¬â€ they represent
        // the academic plan (who is assigned to this class) and must persist so that
        // the student list reappears correctly if the enrollment dialog is reopened.

        // Create Moodle attendance & BBB activities if not yet created.
        // Validate module ownership to avoid reusing stale cmids from other classes.
        $attReason = '';
        if (!gmk_is_valid_class_attendance_module($class, $attReason)) {
            create_class_activities($class);
        }

        // Only insert approval message if one was provided
        $approvalMessageSaved = false;
        if (!empty($schedule['approvalMessage'])) {
            $classApprovedMessage = new stdClass();
            $classApprovedMessage->classid = $schedule['classId'];
            $classApprovedMessage->approvalmessage = $schedule['approvalMessage'];
            $classApprovedMessage->usermodified = $USER->id;
            $classApprovedMessage->timecreated = time();
            $classApprovedMessage->timemodified = time();

            $approvalMessageSaved = !!$DB->insert_record('gmk_class_approval_message', $classApprovedMessage);
        }

        $approveResults[$schedule['classId']] = [
            "enrolmentResults" => $enrolmentResults,
            'classApproved' => $classApproved,
            'approvalMessageSaved' => $approvalMessageSaved
        ];
    }
    return $approveResults;
}

function enrolApprovedScheduleStudents($students, $class)
{
    global $DB;
    $enrolmentResults = [];
    $studentRoleId = $DB->get_record('role', ['shortname' => 'student'])->id;
    $enrolplugin = enrol_get_plugin('manual');
    $courseInstance = get_manual_enroll($class->corecourseid);

    gmk_log("enrolApprovedScheduleStudents: classid={$class->id} groupid={$class->groupid} corecourseid={$class->corecourseid} studentRoleId={$studentRoleId} courseInstance=" . ($courseInstance ? $courseInstance->id : 'NULL'));

    foreach ($students as $student) {
        // Enrol user in Moodle course first to avoid groups_add_member failure
        if ($courseInstance && $enrolplugin && $studentRoleId) {
            $enrolplugin->enrol_user($courseInstance, $student->userid, $studentRoleId);
            gmk_log("enrolApprovedScheduleStudents: enrol_user courseid={$class->corecourseid} userid={$student->userid}");
        } else {
            gmk_log("enrolApprovedScheduleStudents: SKIP enrol_user - courseInstance=" . ($courseInstance ? 'ok' : 'NULL') . " enrolplugin=" . ($enrolplugin ? 'ok' : 'NULL') . " studentRoleId=$studentRoleId");
        }

        // Only add to group if the class has a valid Moodle group
        if (!empty($class->groupid)) {
            $enrolmentResults[$student->userid] = groups_add_member($class->groupid, $student->userid);
        } else {
            $enrolmentResults[$student->userid] = true; // No group Ã¢â‚¬â€ enrolment to course is sufficient
        }

        if ($enrolmentResults[$student->userid]) {
            gmk_log("enrolApprovedScheduleStudents: calling assign_class_to_course_progress userid={$student->userid} classid={$class->id}");
            local_grupomakro_progress_manager::assign_class_to_course_progress($student->userid, $class, true);
        } else {
            gmk_log("enrolApprovedScheduleStudents: enrolment FAILED for userid={$student->userid}");
        }
    }
    return $enrolmentResults;
}

function change_students_schedules($movingStudents)
{
    global $DB, $USER;
    $changeResults = [];
    $fetchedClasses = [];

    foreach ($movingStudents as $changeInfo) {
        $isPreregisteredStudent = $DB->get_record('gmk_class_pre_registration', ['classid' => $changeInfo["currentClassId"], 'userid' => $changeInfo["studentId"]]);

        $newClass = list_classes(['id' => $changeInfo["newClassId"]])[$changeInfo["newClassId"]];
        if ($isPreregisteredStudent) {
            if ($newClass->classFull) {
                $newClassQueueStudent = createSchedulePreregistryOrQueueObject($changeInfo["studentId"], $newClass->id, $newClass->corecourseid);
                $newClassQueueStudent->id = $DB->insert_record('gmk_class_queue', $newClassQueueStudent);
                $DB->delete_records('gmk_class_pre_registration', ['id' => $isPreregisteredStudent->id]);

                $changeResults[$changeInfo["studentId"]] = ['changedSchedule' => !!$newClassQueueStudent->id, 'sendedTo' => 'Queue'];
                continue;
            }

            $isPreregisteredStudent->classid = $changeInfo["newClassId"];
            $isPreregisteredStudent->timemodified = time();
            $isPreregisteredStudent->usermodified = $USER->id;
            $changeResults[$changeInfo["studentId"]] = ['changedSchedule' => $DB->update_record('gmk_class_pre_registration', $isPreregisteredStudent), 'sendedTo' => 'Preregistry'];
        }

        $isQueuedStudent = $DB->get_record('gmk_class_queue', ['classid' => $changeInfo["currentClassId"], 'userid' => $changeInfo["studentId"]]);
        if ($isQueuedStudent) {
            if (!$newClass->classFull) {
                $newClassPreregistryStudent = createSchedulePreregistryOrQueueObject($changeInfo["studentId"], $newClass->id, $newClass->corecourseid);
                $newClassPreregistryStudent->id = $DB->insert_record('gmk_class_pre_registration', $newClassPreregistryStudent);
                $DB->delete_records('gmk_class_queue', ['id' => $isQueuedStudent->id]);

                $changeResults[$changeInfo["studentId"]] = ['changedSchedule' => !!$newClassPreregistryStudent->id, 'sendedTo' => 'Preregistry'];
                continue;
            }

            $isQueuedStudent->classid = $changeInfo["newClassId"];
            $isQueuedStudent->timemodified = time();
            $isQueuedStudent->usermodified = $USER->id;
            $changeResults[$changeInfo["studentId"]] = ['changedSchedule' => $DB->update_record('gmk_class_queue', $isQueuedStudent), 'sendedTo' => 'Queue'];
        }
    }
    return $changeResults;
}

function createSchedulePreregistryOrQueueObject($userId, $classId, $courseId)
{
    global $USER;
    $preregistryOrQueueObject = new stdClass();
    $preregistryOrQueueObject->userid = $userId;
    $preregistryOrQueueObject->classid = $classId;
    $preregistryOrQueueObject->courseid = $courseId;
    $preregistryOrQueueObject->timecreated = time();
    $preregistryOrQueueObject->timemodified = time();
    $preregistryOrQueueObject->usermodified = $USER->id;

    return $preregistryOrQueueObject;
}

function deleteStudentFromClassSchedule($deletedStudents)
{
    global $DB;

    foreach ($deletedStudents as $student) {
        $deletedFromPreregistry = $DB->delete_records('gmk_class_pre_registration', ['classid' => $student['classId'], 'userid' => $student['studentId']]);
        $deletedFromQueue = $DB->delete_records('gmk_class_queue', ['classid' => $student['classId'], 'userid' => $student['studentId']]);
    }

    return;
}

function get_course_students_by_class_schedule($classId, $activePeriodId = null)
{
    global $DB;
    $class = $DB->get_record('gmk_class', ['id' => $classId]);

    // Determine if external class
    $isExternal = false;
    if ($activePeriodId && $class->periodid != $activePeriodId) {
        $isExternal = true;
    }

    // EXTERNAL CLASS WITHOUT GROUP: use queue/progre records (source of truth for this class).
    // Do NOT fall back to get_enrolled_students_by_courseid Ã¢â‚¬â€ that returns ALL students enrolled
    // in the Moodle course (could be hundreds from other plans/periods).
    if ($isExternal && !$class->groupid) {
        $classStudents = get_class_participants($class);
        // Resolve user names for each student list (same as the normal path below)
        $resolveExternal = function($student) use ($DB) {
            if (empty($student->userid)) return $student;
            $u = $DB->get_record('user', ['id' => $student->userid, 'deleted' => 0], 'id,firstname,lastname,email,idnumber', IGNORE_MISSING);
            if ($u) {
                $student->firstname = $u->firstname;
                $student->lastname  = $u->lastname;
                $student->email     = $u->email;
                $student->idnumber  = $u->idnumber;
            }
            $student->profilePicture = get_user_picture_url($student->userid);
            return $student;
        };
        $classStudents->queuedStudents         = array_map($resolveExternal, (array)$classStudents->queuedStudents);
        $classStudents->progreStudents         = array_map($resolveExternal, (array)$classStudents->progreStudents);
        $classStudents->enroledStudents        = array_map($resolveExternal, (array)$classStudents->enroledStudents);
        $classStudents->preRegisteredStudents  = array_map($resolveExternal, (array)$classStudents->preRegisteredStudents);
        return $classStudents;
    }

    // NORMAL CLASS OR EXTERNAL CLASS WITH GROUP: Use existing logic
    // External classes with groupid will use groups_members table
    $classStudents = get_class_participants($class);

    // Helper function to resolve a userid that might be an idnumber string
    $resolveUser = function($userid) use ($DB) {
        // If userid is numeric, use the standard lookup
        if (is_numeric($userid)) {
            $result = user_get_users_by_id([$userid]);
            return isset($result[$userid]) ? $result[$userid] : null;
        }
        // Otherwise, it's an idnumber string Ã¢â‚¬â€ look up by idnumber
        return $DB->get_record('user', ['idnumber' => $userid, 'deleted' => 0]);
    };

    $classStudents->enroledStudents = array_map(function ($student) use ($resolveUser) {
        $studentInfo = $resolveUser($student->userid);
        if ($studentInfo) {
            $student->email = $studentInfo->email;
            $student->firstname = $studentInfo->firstname;
            $student->lastname = $studentInfo->lastname;
        }
        $student->profilePicture = get_user_picture_url($studentInfo ? $studentInfo->id : 0);
        return $student;
    }, $classStudents->enroledStudents);

    $classStudents->preRegisteredStudents = array_map(function ($student) use ($resolveUser) {
        $studentInfo = $resolveUser($student->userid);
        if ($studentInfo) {
            $student->email = $studentInfo->email;
            $student->firstname = $studentInfo->firstname;
            $student->lastname = $studentInfo->lastname;
        }
        $student->profilePicture = get_user_picture_url($studentInfo ? $studentInfo->id : 0);
        return $student;
    }, $classStudents->preRegisteredStudents);

    $classStudents->queuedStudents = array_map(function ($student) use ($resolveUser) {
        $studentInfo = $resolveUser($student->userid);
        if ($studentInfo) {
            $student->email = $studentInfo->email;
            $student->firstname = $studentInfo->firstname;
            $student->lastname = $studentInfo->lastname;
        }
        $student->profilePicture = get_user_picture_url($studentInfo ? $studentInfo->id : 0);
        return $student;
    }, $classStudents->queuedStudents);

    $classStudents->progreStudents = array_map(function ($student) use ($resolveUser) {
        $studentInfo = $resolveUser($student->userid);
        if ($studentInfo) {
            $student->email = $studentInfo->email;
            $student->firstname = $studentInfo->firstname;
            $student->lastname = $studentInfo->lastname;
        }
        $student->profilePicture = get_user_picture_url($studentInfo ? $studentInfo->id : 0);
        return $student;
    }, $classStudents->progreStudents);

    return $classStudents;
}

function get_scheduleless_students($params)
{
    global $DB;

    // Get all students who have this course in their learning plan with specific statuses:
    // Status 0 = No Disponible (Prerequisites not met)
    // Status 1 = Disponible (Available to take)
    // Status 5 = Reprobada (Failed - needs to retake)
    // Status 99 = MigraciÃƒÂ³n Pendiente (Migration Pending)
    $sql = "SELECT DISTINCT gcp.userid, gcp.status
            FROM {gmk_course_progre} gcp
            WHERE gcp.courseid = :courseid
              AND gcp.status IN (0, 1, 5, 99)
              AND NOT EXISTS (
                  SELECT 1 FROM {gmk_class_pre_registration} pr
                  WHERE pr.userid = gcp.userid AND pr.courseid = :courseid_pr
              )
              AND NOT EXISTS (
                  SELECT 1 FROM {gmk_class_queue} q
                  WHERE q.userid = gcp.userid AND q.courseid = :courseid_q
              )";

    $params_sql = [
        'courseid' => $params['courseId'],
        'courseid_pr' => $params['courseId'],
        'courseid_q' => $params['courseId']
    ];

    $usersWithCourseStatus = $DB->get_records_sql($sql, $params_sql);

    // Format the results
    $schedulelessUsers = array_map(function ($record) {
        $studentInfo = user_get_users_by_id([$record->userid])[$record->userid];
        $student = new stdClass();
        $student->id = $record->userid;
        $student->email = $studentInfo->email;
        $student->firstname = $studentInfo->firstname;
        $student->lastname = $studentInfo->lastname;
        $student->profilePicture = get_user_picture_url($student->id);
        $student->course_status = $record->status; // Include status for debugging if needed
        return $student;
    }, $usersWithCourseStatus);

    return $schedulelessUsers;
}

function add_teacher_disponibility($params)
{
    global $DB, $USER;
    $errors = [];
    if ($DB->get_record('gmk_teacher_disponibility', ['userid' => $params['instructorId']])) {
        $errors[] = 'Disponibility already defined for the user with id ' . $params['instructorId'] . '.';
    }
    $dayENLabels = array(
        'lunes' => 'disp_monday',
        'martes' => 'disp_tuesday',
        'miercoles' => 'disp_wednesday',
        'jueves' => 'disp_thursday',
        'viernes' => 'disp_friday',
        'sabado' => 'disp_saturday',
        'domingo' => 'disp_sunday'
    );

    $fetchedSkills = [];
    foreach ($params['skills'] as $skillId) {
        if (!$skill = $DB->get_record('gmk_teacher_skill', ['id' => $skillId])) {
            $errors[] = 'Invalid skill id: ' . $skillId . '.';
        }
        $fectchedSkills[$skillId] = $skill;
    }

    $teacherDisponibility = new stdClass();
    $teacherDisponibility->userid = $params['instructorId'];

    foreach ($params['newDisponibilityRecords'] as $newDisponibilityRecord) {
        $day = cleanString((string)$newDisponibilityRecord['day']);
        if (!array_key_exists($day, $dayENLabels)) {
            $errors[] = 'Día inválido en disponibilidad: ' . $newDisponibilityRecord['day'];
            continue;
        }
        $teacherDisponibility->{$dayENLabels[$day]} = json_encode(calculate_disponibility_range($newDisponibilityRecord['timeslots']));
    }
    foreach ($dayENLabels as $dayLabel) {
        !property_exists($teacherDisponibility, $dayLabel) ? $teacherDisponibility->{$dayLabel} = "[]" : null;
    }
    if (!empty($errors)) {
        throw new Exception(json_encode($errors));
    }
    $disponibilityRecordId = $DB->insert_record('gmk_teacher_disponibility', $teacherDisponibility);
    foreach ($params['skills'] as $skillId) {
        $teacherSkillRelation = new stdClass();
        $teacherSkillRelation->skillid = $skillId;
        $teacherSkillRelation->userid = $params['instructorId'];
        $teacherSkillRelation->usermodified = $USER->id;
        $teacherSkillRelation->timecreated = time();
        $teacherSkillRelation->timemodified = time();

        $DB->insert_record('gmk_teacher_skill_relation', $teacherSkillRelation);
    }

    return $disponibilityRecordId;
}

function update_teacher_disponibility($params)
{
    global $DB, $USER;
    $errors = [];
    $dayENLabels = array(
        'lunes' => 'disp_monday',
        'martes' => 'disp_tuesday',
        'miercoles' => 'disp_wednesday',
        'jueves' => 'disp_thursday',
        'viernes' => 'disp_friday',
        'sabado' => 'disp_saturday',
        'domingo' => 'disp_sunday'
    );
    $weekdays = [
        "Monday" => "Lunes",
        "Tuesday" => "Martes",
        "Wednesday" => "Miércoles",
        "Thursday" => "Jueves",
        "Friday" => "Viernes",
        "Saturday" => "Sábado",
        "Sunday" => "Domingo"
    ];
    foreach ($params['skills'] as $skillId) {
        if (!$DB->get_record('gmk_teacher_skill', ['id' => $skillId])) {
            $errors[] = 'Invalid skill id: ' . $skillId . '.';
        }
    }
    $teacherDisponibilityId = $DB->get_record('gmk_teacher_disponibility', ['userid' => $params['instructorId']])->id;
    $teacherDisponibility = new stdClass();
    $teacherDisponibility->id = $teacherDisponibilityId;
    $teacherDisponibility->userid = $params['instructorId'];

    if ($params['newDisponibilityRecords']) {

        $disponibilityDays = array();
        foreach ($params['newDisponibilityRecords'] as $newDisponibilityRecord) {
            $day = cleanString((string)$newDisponibilityRecord['day']);
            if (!array_key_exists($day, $dayENLabels)) {
                $errors[] = 'Día inválido en disponibilidad: ' . $newDisponibilityRecord['day'];
                continue;
            }
            $teacherDisponibility->{$dayENLabels[$day]} = calculate_disponibility_range($newDisponibilityRecord['timeslots']);
            $disponibilityDays[] = explode('_', $dayENLabels[$day])[1];
        }

        $instructorAsignedClasses = list_classes(['instructorid' => $params['instructorId']]);
        $classLearningPlans = array();

        foreach ($instructorAsignedClasses as $instructorAsignedClass) {

            if (!in_array($instructorAsignedClass->learningplanid, $classLearningPlans)) {
                $classLearningPlans[] = $instructorAsignedClass->learningplanid;
            }

            // Check if a day that is already defined for a class is missing in the new disponibility
            foreach ($instructorAsignedClass->selectedDaysEN as $classDay) {
                if (!in_array(strtolower($classDay), $disponibilityDays)) {
                    $errorString = "El horario de la clase " . $instructorAsignedClass->coreCourseName . " (" . $weekdays[$classDay] . " " . $instructorAsignedClass->inithourformatted . '-' . $instructorAsignedClass->endhourformatted . "), no esta definido en la nueva disponibilidad; no se puede actualizar.";
                    $errors[] = $errorString;
                }

                $foundedRange = false;
                $dayDisponibilities = $teacherDisponibility->{'disp_' . strtolower($classDay)};
                foreach ($dayDisponibilities as $dayDisponibility) {
                    if ($instructorAsignedClass->inittimets >= $dayDisponibility->st &&  $instructorAsignedClass->endtimets  <= $dayDisponibility->et) {
                        $foundedRange = true;
                        break;
                    }
                }
                if (!$foundedRange) {
                    $errorString = "El horario de la clase " . $instructorAsignedClass->coreCourseName . " (" . $weekdays[$classDay] . " " . $instructorAsignedClass->inithourformatted . '-' . $instructorAsignedClass->endhourformatted . "), no esta definido en la nueva disponibilidad; no se puede actualizar.";
                    $errors[] = $errorString;
                }
            }
        }


        //Check if there is a change in the user availability owner
        if ($params['newInstructorId'] && $params['newInstructorId'] !== $params['instructorId'] && empty($errors)) {
            $validNewInstructor = true;
            if ($DB->get_record('gmk_teacher_disponibility', array('userid' => $params['newInstructorId']))) {
                $errorString = 'El nuevo instructor ya tiene una disponibilidad definida.';
                $errors[] = $errorString;
                $validNewInstructor = false;
            }

            foreach ($classLearningPlans as $classLearningPlan) {
                if (!$DB->get_record('local_learning_users', array('userid' => $params['newInstructorId'], 'learningplanid' => $classLearningPlan, 'userrolename' => 'teacher'))) {
                    $errorString = 'El nuevo instructor no esta en el plan de aprendizaje ' . $DB->get_record('local_learning_plans', array('id' => $classLearningPlan))->name . '.';
                    $errors[] = $errorString;
                    $validNewInstructor = false;
                }
            }

            if ($validNewInstructor) {
                foreach ($instructorAsignedClasses as $instructorAsignedClass) {
                    $classRecord = $DB->get_record('gmk_class', array('id' => $instructorAsignedClass->id));
                    $classRecord->instructorid = $params['newInstructorId'];
                    $updateClassInstructor = $DB->update_record('gmk_class', $classRecord);
                    if ($updateClassInstructor) {
                        gmk_sync_bbb_moderator_rules_for_class((int)$classRecord->id);
                    }

                    //Update the group with the new instructor
                    $classGroupId = $instructorAsignedClass->groupid;

                    $groupInstructorRemoved = groups_remove_member($classGroupId, $params['instructorId']);
                    $groupInstructorAdded = groups_add_member($classGroupId, $params['newInstructorId']);
                }
                $teacherDisponibility->userid = $params['newInstructorId'];
            }
        }
        foreach ($teacherDisponibility as $columnKey => $columnValue) {
            if (strpos($columnKey, 'disp_') !== false) {
                $teacherDisponibility->{$columnKey} = json_encode($columnValue);
            }
        }
        foreach ($dayENLabels as $dayLabel) {
            !property_exists($teacherDisponibility, $dayLabel) ? $teacherDisponibility->{$dayLabel} = "[]" : null;
        }
    }

    if (!empty($errors)) {
        throw new Exception(json_encode($errors));
    }
    if ($params['newDisponibilityRecords']) {
        $disponibilityRecordUpdated = $DB->update_record('gmk_teacher_disponibility', $teacherDisponibility);
    }

    $DB->delete_records('gmk_teacher_skill_relation', ['userid' => $params['instructorId']]);
    foreach ($params['skills'] as $skillId) {

        // if($DB->get_record('gmk_teacher_skill_relation',['userid'=>$teacherDisponibility->userid,'skillid'=>$skillId])){
        //     continue;
        // }
        $teacherSkillRelation = new stdClass();
        $teacherSkillRelation->skillid = $skillId;
        $teacherSkillRelation->userid = $teacherDisponibility->userid;
        $teacherSkillRelation->usermodified = $USER->id;
        $teacherSkillRelation->timecreated = time();
        $teacherSkillRelation->timemodified = time();
        $DB->insert_record('gmk_teacher_skill_relation', $teacherSkillRelation);
    }

    return true;
}

function bulk_update_teachers_disponibilities($disponibilityRecords)
{
    $results = [];

    global $DB;
    $userDocumentCustomFieldId = $DB->get_record('user_info_field', ['shortname' => 'documentnumber'])->id;
    foreach ($disponibilityRecords as $disponibilityRecord) {
        $instructorDocument = $disponibilityRecord['instructorId'];

        $results[$instructorDocument] = [];
        $results[$instructorDocument]['instructorId'] = $instructorDocument;

        $disponibilityRecord['instructorId'] = $DB->get_record_sql(
            "SELECT userid FROM {user_info_data} WHERE fieldid = ? AND " . $DB->sql_compare_text('data') . " = ?",
            [$userDocumentCustomFieldId, $disponibilityRecord['instructorId']]
        )->userid;
        try {
            if (!$disponibilityRecord['instructorId']) {
                throw new Exception(json_encode(['No hay usuario con el número de documento ' . $instructorDocument]));
            }
            if (!$DB->get_record('gmk_teacher_disponibility', ['userid' => $disponibilityRecord['instructorId']])) {
                $newDisponibilityId = add_teacher_disponibility($disponibilityRecord);
                $results[$instructorDocument]['status'] = 1;
                $results[$instructorDocument]['message'] = 'Disponibilidad creada con id ' . $newDisponibilityId;
                continue;
            }
            $disponibilityUpdated = update_teacher_disponibility($disponibilityRecord);
            $results[$instructorDocument]['status'] = 1;
            $results[$instructorDocument]['message'] = 'Disponibilidad actualizada';
        } catch (Exception $e) {
            $results[$instructorDocument]['status'] = -1;
            $results[$instructorDocument]['message'] = $e->getMessage();
        }
    }
    return $results;
}

function get_academic_calendar_period($filters)
{
    global $DB;

    $calendarRecords = $DB->get_records('gmk_academic_calendar', $filters);
    // print_object($calendarRecords);
    $calendarRecordsFormatted = [];
    foreach ($calendarRecords as $calendarRecord) {
        if (!array_key_exists($calendarRecord->period, $calendarRecordsFormatted)) {
            $periodRecordFormatted = new stdClass();
            $calendarRecordsFormatted[$calendarRecord->period] = $periodRecordFormatted;
        } else {
            $periodRecordFormatted = $calendarRecordsFormatted[$calendarRecord->period];
        }
        $bimesterNumber = $calendarRecord->bimesternumber;

        $periodRecordFormatted->period = $calendarRecord->period;
        $periodRecordFormatted->bimesters[$bimesterNumber] = $calendarRecord->bimester;


        $periodRecordFormatted->start[$bimesterNumber] = date('d-m-Y', $calendarRecord->periodstart);
        $periodRecordFormatted->end[$bimesterNumber] = date('d-m-Y', $calendarRecord->periodend);
        $periodRecordFormatted->induction = date('d-m-Y', $calendarRecord->induction);

        $finalExamRangeStrData = new stdClass();
        $finalExamRangeStrData->examFrom = date('d-m-y', $calendarRecord->finalexamfrom);
        $finalExamRangeStrData->examUntil = date('d-m-y', $calendarRecord->finalexamuntil);

        $periodRecordFormatted->finalExamRange[$bimesterNumber] = get_string('academiccalendar:academic_calendar_table:final_exam_cell', 'local_grupomakro_core', $finalExamRangeStrData);

        $periodRecordFormatted->loadnotesandclosesubjects[$bimesterNumber] = date('d-m-Y', $calendarRecord->loadnotesandclosesubjects);
        $periodRecordFormatted->delivoflistforrevalbyteach[$bimesterNumber] = date('d-m-Y', $calendarRecord->delivoflistforrevalbyteach);
        $periodRecordFormatted->notiftostudforrevalidations[$bimesterNumber] = date('d-m-Y', $calendarRecord->notiftostudforrevalidations);
        $periodRecordFormatted->deadlforpayofrevalidations[$bimesterNumber] = date('d-m-Y', $calendarRecord->deadlforpayofrevalidations);
        $periodRecordFormatted->revalidationprocess[$bimesterNumber] = $calendarRecord->revalidationprocess === "0" ? '' : date('d-m-Y', $calendarRecord->revalidationprocess);

        if ($calendarRecord->registrationsfrom === '0' || $calendarRecord->registrationsuntil === '0') {
            $periodRecordFormatted->registrationRange[$bimesterNumber] = '';
        } else {
            $registrationRangeStrData = new stdClass();
            $registrationRangeStrData->registrationFrom = date('d-m-y', $calendarRecord->registrationsfrom);
            $registrationRangeStrData->registrationUntil = date('d-m-y', $calendarRecord->registrationsuntil);
            $periodRecordFormatted->registrationRange[$bimesterNumber] = get_string('academiccalendar:academic_calendar_table:registration_cell', 'local_grupomakro_core', $registrationRangeStrData);
        }
        $periodRecordFormatted->graduationdate[$bimesterNumber] = $calendarRecord->graduationdate === "0" ? '' : date('d-m-Y', $calendarRecord->graduationdate);
    }
    return $calendarRecordsFormatted;
}

function parse_academic_calendar_period_excel($academicCalendarPeriod)
{

    if (!defined('COLUMN_PERIOD')) define('COLUMN_PERIOD', 'A');
    if (!defined('COLUMN_BIMESTER')) define('COLUMN_BIMESTER', 'B');
    if (!defined('COLUMN_PERIOD_START')) define('COLUMN_PERIOD_START', 'C');
    if (!defined('COLUMN_PERIOD_END')) define('COLUMN_PERIOD_END', 'D');
    if (!defined('COLUMN_INDUCTION')) define('COLUMN_INDUCTION', 'E');
    if (!defined('COLUMN_FINAL_EXAM_FROM')) define('COLUMN_FINAL_EXAM_FROM', 'F');
    if (!defined('COLUMN_FINAL_EXAM_UNTIL')) define('COLUMN_FINAL_EXAM_UNTIL', 'G');
    if (!defined('COLUMN_LOAD_NOTES')) define('COLUMN_LOAD_NOTES', 'H');
    if (!defined('COLUMN_DELIVERY_LIST')) define('COLUMN_DELIVERY_LIST', 'I');
    if (!defined('COLUMN_NOTIFICATION')) define('COLUMN_NOTIFICATION', 'J');
    if (!defined('COLUMN_DEADLINES')) define('COLUMN_DEADLINES', 'K');
    if (!defined('COLUMN_REVALIDATION')) define('COLUMN_REVALIDATION', 'L');
    if (!defined('COLUMN_REGISTRATIONS_FROM')) define('COLUMN_REGISTRATIONS_FROM', 'M');
    if (!defined('COLUMN_REGISTRATIONS_UNTIL')) define('COLUMN_REGISTRATIONS_UNTIL', 'N');
    if (!defined('COLUMN_GRADUATION_DATE')) define('COLUMN_GRADUATION_DATE', 'O');

    $romanNumerals = [
        'I' => 1,
        'II' => 2,
        'III' => 3,
        'IV' => 4,
        'V' => 5,
        'VI' => 6,
    ];


    $content = $academicCalendarPeriod->get_content();
    // Create a temporary file to load the content
    $tempFilePath = tempnam(sys_get_temp_dir(), 'xlsx');
    file_put_contents($tempFilePath, $content);

    // Load the XLSX file using PhpSpreadsheet
    $spreadsheet = IOFactory::load($tempFilePath);

    // Process the sheet with ranges
    $rangeSheet = $spreadsheet->getSheet(0);

    $bimesterDatesRecords = [];
    $createdBimesterDatesRecordsIds = [];
    $updatedBimesterDatesRecordsIds = [];

    global $DB, $USER;

    try {
        foreach ($rangeSheet->getRowIterator(2) as $row) {

            // Create an instance of stdClass
            $bimesterDates = new stdClass();
            $bimesterDates->period = $rangeSheet->getCell(COLUMN_PERIOD . $row->getRowIndex())->getValue();

            if (!$bimesterDates->period) {
                continue;
            }

            $periodExploded = explode('-', $bimesterDates->period);
            $bimesterDates->year = $periodExploded[0];
            $bimesterDates->yearquarter = $romanNumerals[$periodExploded[1]];
            $bimesterDates->bimester = $rangeSheet->getCell(COLUMN_BIMESTER . $row->getRowIndex())->getValue();
            $bimesterDates->bimesternumber = $romanNumerals[explode(' ', $bimesterDates->bimester)[0]];
            $bimesterDates->periodstart = Date::excelToDateTimeObject($rangeSheet->getCell(COLUMN_PERIOD_START . $row->getRowIndex())->getValue())->getTimestamp();
            $bimesterDates->periodend = Date::excelToDateTimeObject($rangeSheet->getCell(COLUMN_PERIOD_END . $row->getRowIndex())->getValue())->getTimestamp();
            $bimesterDates->induction = Date::excelToDateTimeObject($rangeSheet->getCell(COLUMN_INDUCTION . $row->getRowIndex())->getValue())->getTimestamp();
            $bimesterDates->finalexamfrom = Date::excelToDateTimeObject($rangeSheet->getCell(COLUMN_FINAL_EXAM_FROM . $row->getRowIndex())->getValue())->getTimestamp();
            $bimesterDates->finalexamuntil = Date::excelToDateTimeObject($rangeSheet->getCell(COLUMN_FINAL_EXAM_UNTIL . $row->getRowIndex())->getValue())->getTimestamp();
            $bimesterDates->loadnotesandclosesubjects = Date::excelToDateTimeObject($rangeSheet->getCell(COLUMN_LOAD_NOTES . $row->getRowIndex())->getValue())->getTimestamp();
            $bimesterDates->delivoflistforrevalbyteach = Date::excelToDateTimeObject($rangeSheet->getCell(COLUMN_DELIVERY_LIST . $row->getRowIndex())->getValue())->getTimestamp();
            $bimesterDates->notiftostudforrevalidations = Date::excelToDateTimeObject($rangeSheet->getCell(COLUMN_NOTIFICATION . $row->getRowIndex())->getValue())->getTimestamp();
            $bimesterDates->deadlforpayofrevalidations = Date::excelToDateTimeObject($rangeSheet->getCell(COLUMN_DEADLINES . $row->getRowIndex())->getValue())->getTimestamp();
            $bimesterDates->revalidationprocess = Date::excelToDateTimeObject($rangeSheet->getCell(COLUMN_REVALIDATION . $row->getRowIndex())->getValue())->getTimestamp();
            $bimesterDates->registrationsfrom = Date::excelToDateTimeObject($rangeSheet->getCell(COLUMN_REGISTRATIONS_FROM . $row->getRowIndex())->getValue())->getTimestamp();
            $bimesterDates->registrationsuntil = Date::excelToDateTimeObject($rangeSheet->getCell(COLUMN_REGISTRATIONS_UNTIL . $row->getRowIndex())->getValue())->getTimestamp();
            $bimesterDates->graduationdate = Date::excelToDateTimeObject($rangeSheet->getCell(COLUMN_GRADUATION_DATE . $row->getRowIndex())->getValue())->getTimestamp();
            $bimesterDates->academicperiodid = $bimesterDates->year . $bimesterDates->yearquarter . $bimesterDates->bimesternumber;

            $bimesterDatesRecords[] = $bimesterDates;
        }

        foreach ($bimesterDatesRecords as $bimesterDates) {
            $bimesterDates->timemodified = time();
            $bimesterDates->usermodified = $USER->id;
            if ($bimerterDateId = $DB->get_field('gmk_academic_calendar', 'id', ['academicperiodid' => $bimesterDates->academicperiodid])) {
                $bimesterDates->id = $bimerterDateId;
                $DB->update_record('gmk_academic_calendar', $bimesterDates);
                $updatedBimesterDatesRecordsIds[] = $bimesterDates->id;
                continue;
            }
            $bimesterDates->timecreated = time();
            $createdBimesterDatesRecordsIds[] = $DB->insert_record('gmk_academic_calendar', $bimesterDates);
        }

        $academicCalendarPeriod->delete();
        return ['created' => $createdBimesterDatesRecordsIds, 'updatded' => $updatedBimesterDatesRecordsIds];
    } catch (Exception $e) {
        $academicCalendarPeriod->delete();
        $DB->delete_records_list('gmk_academic_calendar', 'id', $createdBimesterDatesRecordsIds);
        throw $e;
    }
}

function parse_bulk_disponibilities_CSV($bulkDisponibilitiesFile)
{
    global $DB;

    $teacherSkills = $DB->get_records('gmk_teacher_skill');
    $teacherSkillsMinimized = [];
    foreach ($teacherSkills as $teacherSkill) {
        $teacherSkillsMinimized[cleanString($teacherSkill->name)] = $teacherSkill->id;
    }
    $disponibilityRecords = [];

    $days = [
        'lunes',
        'martes',
        'miercoles',
        'jueves',
        'viernes',
        'sabado',
        'domingo',
    ];

    $errors = [];
    // Get the file content
    $content = $bulkDisponibilitiesFile->get_content();

    // Create a temporary file to load the content
    $tempFilePath = tempnam(sys_get_temp_dir(), 'xlsx');
    file_put_contents($tempFilePath, $content);

    // Load the XLSX file using PhpSpreadsheet
    $spreadsheet = IOFactory::load($tempFilePath);

    // Process the sheet with ranges
    $rangeSheet = $spreadsheet->getSheet(0);
    foreach ($rangeSheet->getRowIterator(2) as $row) {
        $instructorId = $rangeSheet->getCell('A' . $row->getRowIndex())->getValue();
        if (!$instructorId) {
            // $errors[]='Error en hoja horario: columna A, fila '.$row->getRowIndex().'. El nÃƒÂºmero de documento es requerido.';
            continue;
        }

        $day = cleanString($rangeSheet->getCell('B' . $row->getRowIndex())->getValue());
        if (!in_array($day, $days)) {
            $errors[] = 'Error en hoja horario: columna B, fila ' . $row->getRowIndex() . '. Día ' . $day . ' no definido.';
            continue;
        }

        $schedule = $rangeSheet->getCell('C' . $row->getRowIndex())->getValue();
        if (!isValidTimeRange($schedule)) {
            $errors[] = 'Error en hoja horario: columna C, fila ' . $row->getRowIndex() . '. El rango ' . $schedule . ' tiene mal formato.';
            continue;
        }
        $timeRange = '[' . $schedule . ']';

        if (!isset($disponibilityRecords[$instructorId])) {
            $disponibilityRecords[$instructorId]['instructorId'] = $instructorId;
            $disponibilityRecords[$instructorId]['newDisponibilityRecords'][$day]['day'] = $day;
            $disponibilityRecords[$instructorId]['newDisponibilityRecords'][$day]['timeslots'] = $timeRange;
            $disponibilityRecords[$instructorId]['skills'] = [];
            continue;
        }
        if (!isset($disponibilityRecords[$instructorId]['newDisponibilityRecords'][$day])) {
            $disponibilityRecords[$instructorId]['newDisponibilityRecords'][$day]['day'] = $day;
            $disponibilityRecords[$instructorId]['newDisponibilityRecords'][$day]['timeslots'] = $timeRange;
            continue;
        }
        $disponibilityRecords[$instructorId]['newDisponibilityRecords'][$day]['timeslots'] .= $timeRange;
    }

    // Process the sheet with skills
    $skillsSheet = $spreadsheet->getSheet(1);

    foreach ($skillsSheet->getRowIterator(2) as $row) {
        $instructorId = $skillsSheet->getCell('A' . $row->getRowIndex())->getValue();
        if (!$instructorId) {
            // $errors[]='Error en hoja habilidades: columna A, fila '.$row->getRowIndex().'. El nÃƒÂºmero de documento es requerido.';
            continue;
        }

        $skill = $skillsSheet->getCell('B' . $row->getRowIndex())->getValue();
        // $teacherSkills
        if (!$skill) {
            // $errors[]='Error en hoja habilidades: columna B, fila '.$row->getRowIndex().'. El ID debe ser nÃƒÂºmerico.';
            continue;
        }
        $skill = cleanString($skill);
        if (!array_key_exists($skill, $teacherSkillsMinimized)) {
            $errors[] = 'Error en hoja habilidades: columna B, fila ' . $row->getRowIndex() . '. La competencia ' . $skill . ' no es valida.';
            continue;
        }

        if (!isset($disponibilityRecords[$instructorId])) {
            $disponibilityRecords[$instructorId]['instructorId'] = $instructorId;
            $disponibilityRecords[$instructorId]['newDisponibilityRecords'] = [];
            $disponibilityRecords[$instructorId]['skills'] = [$teacherSkillsMinimized[$skill]];
            continue;
        }
        $disponibilityRecords[$instructorId]['skills'][] = $teacherSkillsMinimized[$skill];
    }

    unlink($tempFilePath);

    $bulkDisponibilitiesFile->delete();

    if (!empty($errors)) {

        throw new Exception(json_encode($errors));
    }

    $disponibilityRecords = array_map(function ($disponibilityRecord) {
        $disponibilityRecord['newDisponibilityRecords'] = array_map(function ($dayRange) {
            $dayRange['timeslots'] = parse_bulk_time_ranges($dayRange['timeslots']);
            return $dayRange;
        }, $disponibilityRecord['newDisponibilityRecords']);
        return $disponibilityRecord;
    }, $disponibilityRecords);
    return $disponibilityRecords;
}

function isValidTimeRange($timeString)
{
    // Regular expression to match 'HH:MM' format
    $pattern = '/^(?:2[0-3]|[01][0-9]):[0-5][0-9]-(?:2[0-3]|[01][0-9]):[0-5][0-9]$/';

    // Check if the string matches the pattern
    return preg_match($pattern, $timeString) === 1;
}

function parse_bulk_time_ranges($timeRanges)
{
    $pattern = '/\[(\d{2}:\d{2}-\d{2}:\d{2})\]/';
    preg_match_all($pattern, $timeRanges, $matches);
    $timeslots = [];
    foreach ($matches[1] as $match) {
        $range = str_replace('-', ', ', $match);
        $timeslots[] = $range;
    }
    return $timeslots;
}

function close_current_period()
{
    global $DB, $USER;

    $prerequisiteCustomFieldId = $DB->get_record('customfield_field', ['shortname' => 'pre'])->id;
    $studentRoleId = $DB->get_record('role', ['shortname' => 'student'])->id;
    $enrolplugin = enrol_get_plugin('manual');
    $learningPlans = $DB->get_records('local_learning_plans');

    $learningPlans = ['35' => $learningPlans['35']];

    foreach ($learningPlans as $learningPlan) {

        $learningPlanPeriods = $DB->get_records('local_learning_periods', ['learningplanid' => $learningPlan->id]);
        $learningPlanCourses = $DB->get_records('local_learning_courses', ['learningplanid' => $learningPlan->id]);

        foreach ($learningPlanPeriods as $learningPlanPeriod) {

            $LPPeriodStudents = $DB->get_records('local_learning_users', ['learningplanid' => $learningPlan->id, 'currentperiodid' => $learningPlanPeriod->id, 'userroleid' => 5]);
            if (!$LPPeriodStudents) {
                continue;
            }
            $nextPeriod = $learningPlanPeriods[$learningPlanPeriod->id + 1];
            if (!$nextPeriod) {
                continue;
            }
            $nextPeriodCourses = array_filter($learningPlanCourses, function ($course) use ($learningPlanPeriod) {
                return $course->periodid == $learningPlanPeriod->id + 1;
            });

            $DB->get_records('local_learning_courses', ['learningplanid' => $learningPlan->id, 'periodid' => $learningPlanPeriod->id]);
            $nextPeriodCourses =  $DB->get_records('local_learning_courses', ['learningplanid' => $learningPlan->id, 'periodid' => $nextPeriod->id]);

            foreach ($nextPeriodCourses as $nextPeriodCourse) {
                $course = get_course($nextPeriodCourse->courseid);
                $coursePreRequisites = explode(',', $DB->get_record('customfield_data', ['fieldid' => $prerequisiteCustomFieldId, 'instanceid' => $nextPeriodCourse->courseid])->value);

                foreach ($LPPeriodStudents as $LPPeriodStudent) {
                    $LPPeriodStudent->currentperiodid = $nextPeriod->id;
                    $DB->update_record('local_learning_users', $LPPeriodStudent);

                    if ($coursePreRequisites) {
                        $preRequisitesComplete = true;

                        foreach ($coursePreRequisites as $coursePreRequisite) {
                            $preRequisiteCourse = $DB->get_record('course', ['shortname' => $coursePreRequisite]);
                            $preRequisiteCourseCompletion = new completion_info($preRequisiteCourse);
                            $preRequisiteCourseComplete = $preRequisiteCourseCompletion->is_course_complete($LPPeriodStudent->userid);

                            if (!$preRequisiteCourseComplete) {
                                $preRequisitesComplete = false;
                                break;
                            }
                        }
                        if (!$preRequisitesComplete) {
                            continue;
                        }
                    }
                    $courseInstance = get_manual_enroll($course->id);
                    $enrolled = $enrolplugin->enrol_user($courseInstance, $LPPeriodStudent->userid, $studentRoleId);
                }
            }
        }
    }

    die;
}

function get_teacher_available_courses($params)
{
    global $DB;

    $teacherSkills = $DB->get_records('gmk_teacher_skill_relation', ['userid' => $params['instructorId']]);

    $learningPlanPeriodCourses = $DB->get_records('local_learning_courses', ['learningplanid' => $params['learningPlanId'], 'periodid' => $params['periodId']]);
    $learningPlanPeriodCourses = array_filter(array_map(function ($course) use ($DB, $teacherSkills) {
        $course->name = $DB->get_record('course', ['id' => $course->courseid])->fullname;
        $foundedRequiredSkill = false;
        foreach ($teacherSkills as $teacherSkill) {
            $teacherSkillName = $DB->get_record('gmk_teacher_skill', ['id' => $teacherSkill->skillid])->name;
            $foundedRequiredSkill = containsSubstringIgnoringCaseAndTildes($teacherSkillName, $course->name);
            if ($foundedRequiredSkill) {
                return $course;
            }
        }
        return null;
    }, $learningPlanPeriodCourses));
    return $learningPlanPeriodCourses;
}

function check_reschedule_conflicts($params)
{

    global $DB;

    $errors = [];
    $weekdays = array(
        'Monday' => 'Lunes',
        'Tuesday' => 'Martes',
        'Wednesday' => 'Miércoles',
        'Thursday' => 'Jueves',
        'Friday' => 'Viernes',
        'Saturday' => 'Sábado',
        'Sunday' => 'Domingo'
    );

    $classInfo = list_classes(['id' => $params['classId']])[$params['classId']];

    //Check the instructor availability
    $instructorUserId = $classInfo->instructorid;

    //Get the day of the week in English from the Unix timestamp
    $incomingWeekDay = $weekdays[date('l', strtotime($params['date']))];
    $incomingTimeRangeTS = convert_time_range_to_timestamp_range([$params['initTime'], $params['endTime']]);

    // Only validate instructor availability if there IS an instructor assigned AND they have a
    // disponibility record configured. Otherwise get_teacher_disponibility_calendar() throws a
    // MUST_EXIST exception (e.g. classes with no instructor -> userid=0, or teachers who never set
    // their availability), which aborted the whole reschedule. In those cases there is no instructor
    // constraint to check, so we skip it and still run the student conflict check below.
    if (!empty($instructorUserId)
            && $DB->record_exists('gmk_teacher_disponibility', ['userid' => $instructorUserId])) {
        $instructorEvents = get_teacher_disponibility_calendar($instructorUserId);
        $incomingDayAvailableTime = $instructorEvents->daysFree[$params['date']] ?? [];

        $foundedAvailableRange = false;
        for ($i = 0; $i < count($incomingDayAvailableTime); $i += 2) {
            $freeTimeRangeTS = convert_time_range_to_timestamp_range([$incomingDayAvailableTime[$i], $incomingDayAvailableTime[$i + 1]]);
            if ($incomingTimeRangeTS['initTS'] >= $freeTimeRangeTS['initTS'] && $incomingTimeRangeTS['endTS'] <= $freeTimeRangeTS['endTS']) {
                $foundedAvailableRange = true;
                break;
            }
        }
        if (!$foundedAvailableRange) {
            $errors[] = "El instructor no esta disponible el día " . $incomingWeekDay . " en el horario " . $params['initTime'] . " - " . $params['endTime'] . '.';
        }
    }

    //Check the group members and count how many students are in conflict with the new date and time

    $groupMembers = $DB->get_records('groups_members', array('groupid' => $classInfo->groupid));

    // Only fetch events on the proposed date — fetching the full year for every
    // student is O(students × events) and causes PHP timeouts on large groups.
    $proposedDate = $params['date'];

    foreach ($groupMembers as $key => $groupMember) {
        if ($groupMember->userid == $instructorUserId) {
            unset($groupMembers[$key]);
            continue;
        }
        $studentEvents = get_class_events($groupMember->userid, $proposedDate, $proposedDate);
        foreach ($studentEvents as $studentEvent) {
            $eventStart = explode(' ', $studentEvent->start);
            $eventEnd   = explode(' ', $studentEvent->end);
            $eventTimeRangeTS = convert_time_range_to_timestamp_range([$eventStart[1], $eventEnd[1]]);

            if (($incomingTimeRangeTS['initTS'] >= $eventTimeRangeTS['initTS'] && $incomingTimeRangeTS['endTS'] <= $eventTimeRangeTS['endTS'])
                || ($incomingTimeRangeTS['initTS'] < $eventTimeRangeTS['initTS'] && $incomingTimeRangeTS['endTS'] > $eventTimeRangeTS['initTS'])
                || ($incomingTimeRangeTS['initTS'] < $eventTimeRangeTS['endTS'] && $incomingTimeRangeTS['endTS'] > $eventTimeRangeTS['endTS'])
            ) {
                $userInfo = $DB->get_record('user', ['id' => $groupMember->userid]);
                $errors[] = 'El estudiante ' . $userInfo->firstname . ' ' . $userInfo->lastname . ' presenta conflictos con el horario de la clase ' . $studentEvent->className;
                break;
            }
        }
    }
    // --------------------------------------------------------------------
    $rescheduleConflicts = !empty($errors);

    return ['hasConflicts' => $rescheduleConflicts, 'conflicts' => $errors];
}

/**
 * DATA-LOSS GUARD: deletes a course module only if it really is a BigBlueButton room.
 *
 * The reschedule flow deletes and recreates the BBB room of a session. Every code path that
 * does so must be certain the cmid it received is a BBB: passing an attendance cmid here
 * (which is exactly what the calendar sends when the event comes from an attendance session)
 * used to delete the whole Attendance activity with all its sessions and its grade item.
 *
 * @param int    $cmid    course_modules.id to delete
 * @param string $context short label for the log line
 * @return bool true if the module was deleted
 */
function gmk_delete_bbb_module_safely(int $cmid, string $context = ''): bool {
    global $DB;

    if ($cmid <= 0) {
        return false;
    }
    $modname = $DB->get_field_sql(
        "SELECT m.name FROM {course_modules} cm JOIN {modules} m ON m.id = cm.module WHERE cm.id = :cmid",
        ['cmid' => $cmid]
    );
    if ($modname === false) {
        gmk_log("INFO: gmk_delete_bbb_module_safely cmid={$cmid} ya no existe ({$context}).");
        return false;
    }
    if ($modname !== 'bigbluebuttonbn') {
        gmk_log("ERROR: gmk_delete_bbb_module_safely BLOQUEO borrado de cmid={$cmid} "
            . "porque es '{$modname}', no 'bigbluebuttonbn' ({$context}).");
        return false;
    }
    course_delete_module($cmid);
    return true;
}

function reschedule_class_activity($params)
{
    global $DB;

    //First we get the modules id defined in the modules table, this can vary between moodle installations, so we make sure we hace the correct ids
    $attendanceModuleId = $DB->get_record('modules', array('name' => 'attendance'), '*', MUST_EXIST)->id;
    $bigBlueButtonModuleId = $DB->get_record('modules', array('name' => 'bigbluebuttonbn'), '*', MUST_EXIST)->id;

    //Get the module activity and the class type
    $moduleInfo =  $DB->get_record('course_modules', array('id' => $params['moduleId']), '*', MUST_EXIST);
    $courseModule = $DB->get_record('modules', array('id' => $moduleInfo->module), '*', MUST_EXIST);
    $moduleActivity =  $DB->get_record('modules', array('id' => $moduleInfo->module), '*', MUST_EXIST)->name;
    $classInfo = list_classes(['id' => $params['classId']])[$params['classId']];
    $classSectionNumber = $DB->get_record('course_sections', ['id' => $classInfo->coursesectionid])->section;

    $initDateTime = $params['date'] . ' ' . $params['initTime'];
    $endDateTime = $params['date'] . ' ' . $params['endTime'];
    $initTimestamp = strtotime($initDateTime);
    $endTimestamp = strtotime($endDateTime);
    $classDurationInSeconds = $endTimestamp - $initTimestamp;

    $BBBmoduleId = $DB->get_record('modules', ['name' => 'bigbluebuttonbn'])->id;

    // Capture the OLD session date (Y-m-d) BEFORE replacing anything, so at the end we can also
    // update the planning layer (gmk_class_schedules.assigned_dates). The student schedule view
    // reads that table, so it must be kept in sync with the rescheduled session — otherwise the
    // teacher (attendance view) sees the new date but students keep seeing the original one.
    $oldSessionDateStr = null;
    if (!empty($params['sessionId'])) {
        $oldsd = $DB->get_field('attendance_sessions', 'sessdate', ['id' => (int)$params['sessionId']]);
        if ($oldsd) {
            $oldSessionDateStr = date('Y-m-d', (int)$oldsd);
        }
    }
    if ($oldSessionDateStr === null && !empty($params['moduleId'])) {
        $modrec = $DB->get_record('course_modules', ['id' => (int)$params['moduleId']], 'module,instance');
        if ($modrec && (int)$modrec->module === (int)$bigBlueButtonModuleId) {
            $oldot = $DB->get_field('bigbluebuttonbn', 'openingtime', ['id' => (int)$modrec->instance]);
            if ($oldot) {
                $oldSessionDateStr = date('Y-m-d', (int)$oldot);
            }
        }
    }
    $newSessionDateStr = date('Y-m-d', $initTimestamp);

    // A session that was already given cannot be rescheduled: every branch below
    // deletes its BBB room (orphaning the recording) and replace_attendance_session()
    // deletes its attendance logs. 2026-10-13: rescheduling the 10/10 session of class
    // 9906 from Horarios de clases wiped attendance already taken and its recording.
    // A session where everybody is absent and the room was never used is a class that
    // did not happen (the automatic process marks everyone absent): that one can move.
    $guardSessionId = (int)($params['sessionId'] ?? 0);
    $guardBbbCm = 0;
    if ((int)$moduleInfo->module === (int)$bigBlueButtonModuleId) {
        $guardBbbCm = (int)$moduleInfo->id;
        if ($guardSessionId <= 0) {
            $guardSessionId = (int)$DB->get_field('gmk_bbb_attendance_relation', 'attendancesessionid',
                ['bbbmoduleid' => $guardBbbCm], IGNORE_MULTIPLE);
        }
    } else if ($guardSessionId > 0) {
        $guardBbbCm = (int)$DB->get_field('gmk_bbb_attendance_relation', 'bbbmoduleid',
            ['attendancesessionid' => $guardSessionId], IGNORE_MULTIPLE);
    }
    $guardAttended = $guardSessionId > 0 && $DB->record_exists_sql(
        "SELECT 1 FROM {attendance_log} l
           JOIN {attendance_statuses} st ON st.id = l.statusid
          WHERE l.sessionid = :sid AND st.grade > 0", ['sid' => $guardSessionId]);
    if ($guardAttended || ($guardBbbCm > 0 && gmk_bbb_cm_is_frozen($guardBbbCm, time()))) {
        throw new \moodle_exception('generalexceptionmessage', 'error', '',
            'Esta sesión ya se dictó (tiene asistencia registrada, o su sala virtual tuvo reunión o grabación). '
            . 'No se puede reprogramar: para recuperar contenido agregue una sesión nueva.');
    }

    // If the class type is 0 (presencial), just replace the session on the attendance module.
    // Exception: when triggered from a BBB calendar event the class has a linked BBB activity
    // (e.g. migrated from type '2'). In that case we must also replace the BBB module so the
    // calendar shows the correct new time and the relation stays consistent.
    if ($classInfo->type === '0') {
        $oldSessionId = $params['sessionId'];

        if ($moduleActivity === 'bigbluebuttonbn') {
            // --- type '0' triggered from BBB: replace BOTH attendance session AND BBB module ---
            $oldBbbModuleId = (int)$params['moduleId'];
            $bbbRelation = $DB->get_record('gmk_bbb_attendance_relation', ['bbbmoduleid' => $oldBbbModuleId]);

            // Resolve attendance CM.
            if ($bbbRelation && !empty($bbbRelation->attendancemoduleid)) {
                $attendanceCmId = (int)$bbbRelation->attendancemoduleid;
                if (empty($oldSessionId) && !empty($bbbRelation->attendancesessionid)) {
                    $oldSessionId = (int)$bbbRelation->attendancesessionid;
                }
            } else {
                $attCm = $DB->get_record('course_modules', ['section' => $classInfo->coursesectionid, 'module' => $attendanceModuleId]);
                $attendanceCmId = $attCm ? (int)$attCm->id : 0;
            }

            // Mirror the publish flow in create_class_activities:
            // 1. Create the new BBB module FIRST so we can pass its info to the attendance session.
            // 2. Delete the old BBB module.
            // 3. Replace the attendance session WITH the new BBB info (description links them).
            $bigBluebuttonActivityRescheduled = create_big_blue_button_activity($classInfo, $initTimestamp, $endTimestamp, $BBBmoduleId, $classSectionNumber);
            gmk_delete_bbb_module_safely($oldBbbModuleId, "reschedule type0/bbb class {$classInfo->id}");

            $newAttendanceSessionId = null;
            if ($attendanceCmId) {
                $newAttendanceSessionId = replace_attendance_session($attendanceCmId, $oldSessionId, $initTimestamp, $classDurationInSeconds, $classInfo, $bigBluebuttonActivityRescheduled);
            }

            // Resolve the attendance instance ID (needed by complete_class_event_information
            // which looks up gmk_bbb_attendance_relation by attendanceid + attendancesessionid).
            $attendanceInstance = $attendanceCmId
                ? (int)$DB->get_field('course_modules', 'instance', ['id' => $attendanceCmId])
                : 0;

            // Update or recreate the relation with the new IDs.
            if ($bigBluebuttonActivityRescheduled) {
                if ($bbbRelation) {
                    if ($newAttendanceSessionId) {
                        $bbbRelation->attendancesessionid = $newAttendanceSessionId;
                    }
                    $bbbRelation->bbbmoduleid        = (int)$bigBluebuttonActivityRescheduled->coursemodule;
                    $bbbRelation->bbbid              = (int)$bigBluebuttonActivityRescheduled->instance;
                    // Always repair attendanceid/attendancemoduleid in case they were 0
                    // (e.g. relation was originally created for a virtual-only class).
                    if ($attendanceCmId) {
                        $bbbRelation->attendancemoduleid = $attendanceCmId;
                        $bbbRelation->attendanceid       = $attendanceInstance;
                    }
                    $DB->update_record('gmk_bbb_attendance_relation', $bbbRelation);
                } else {
                    $newRelation = new stdClass();
                    $newRelation->classid             = (int)$classInfo->id;
                    $newRelation->bbbmoduleid         = (int)$bigBluebuttonActivityRescheduled->coursemodule;
                    $newRelation->bbbid               = (int)$bigBluebuttonActivityRescheduled->instance;
                    $newRelation->attendancesessionid = $newAttendanceSessionId ? $newAttendanceSessionId : 0;
                    $newRelation->attendancemoduleid  = $attendanceCmId;
                    $newRelation->attendanceid        = $attendanceInstance;
                    $newRelation->sectionid           = (int)$classInfo->coursesectionid;
                    $DB->insert_record('gmk_bbb_attendance_relation', $newRelation);
                }
            }
        } else {
            // --- presencial triggered from attendance event ---
            // A presencial class can still have a BBB room linked per session. The old code only
            // replaced the attendance session, leaving the BBB module at its original time: it then
            // showed up as a duplicated session in schedules.php and the recreated attendance
            // session lost its "bbbModule:" description link. We now mirror the BBB-triggered branch:
            // recreate the BBB at the new time, delete the old one, and pass the new BBB info to the
            // attendance session so description + relation stay consistent.
            $attendanceCmId = (int)$params['moduleId'];
            if ($attendanceCmId) {
                $oldRelation = $DB->get_record('gmk_bbb_attendance_relation', ['attendancesessionid' => (int)$oldSessionId]);
                $oldBbbModuleId = ($oldRelation && !empty($oldRelation->bbbmoduleid)) ? (int)$oldRelation->bbbmoduleid : 0;

                // Capture relation metadata before any deletion: the course_module_deleted observer
                // removes relation rows referencing the deleted BBB cm.
                $relAttendanceCmId = $oldRelation ? (int)$oldRelation->attendancemoduleid : 0;
                $relAttendanceId   = $oldRelation ? (int)$oldRelation->attendanceid : 0;
                $relSectionId      = $oldRelation ? (int)$oldRelation->sectionid : (int)$classInfo->coursesectionid;

                // Recreate the linked BBB room at the new time (create first, then delete old).
                $bbbModuleInfo = null;
                if ($oldBbbModuleId > 0) {
                    $bbbModuleInfo = create_big_blue_button_activity($classInfo, $initTimestamp, $endTimestamp, $BBBmoduleId, $classSectionNumber);
                    gmk_delete_bbb_module_safely($oldBbbModuleId, "reschedule type0/attendance class {$classInfo->id}");
                }

                $newAttendanceSessionId = replace_attendance_session($attendanceCmId, $oldSessionId, $initTimestamp, $classDurationInSeconds, $classInfo, $bbbModuleInfo);

                // Re-link the relation with the new session (and new BBB cm if recreated).
                if ($newAttendanceSessionId) {
                    $relation = $DB->get_record('gmk_bbb_attendance_relation', ['attendancesessionid' => (int)$oldSessionId]);
                    if (!$relation && $bbbModuleInfo) {
                        $relation = $DB->get_record('gmk_bbb_attendance_relation', ['bbbmoduleid' => (int)$bbbModuleInfo->coursemodule]);
                    }
                    if ($relation) {
                        $relation->attendancesessionid = (int)$newAttendanceSessionId;
                        if ($bbbModuleInfo) {
                            $relation->bbbmoduleid = (int)$bbbModuleInfo->coursemodule;
                            $relation->bbbid       = (int)$bbbModuleInfo->instance;
                        }
                        $DB->update_record('gmk_bbb_attendance_relation', $relation);
                    } else if ($oldRelation) {
                        // Old row was removed by the course_module_deleted observer: recreate it.
                        $newRelation = new stdClass();
                        $newRelation->classid             = (int)$classInfo->id;
                        $newRelation->attendancesessionid = (int)$newAttendanceSessionId;
                        $newRelation->bbbmoduleid         = $bbbModuleInfo ? (int)$bbbModuleInfo->coursemodule : null;
                        $newRelation->bbbid               = $bbbModuleInfo ? (int)$bbbModuleInfo->instance : null;
                        $newRelation->attendancemoduleid  = $relAttendanceCmId ?: $attendanceCmId;
                        $newRelation->attendanceid        = $relAttendanceId ?: (int)$DB->get_field('course_modules', 'instance', ['id' => $attendanceCmId]);
                        $newRelation->sectionid           = $relSectionId;
                        $DB->insert_record('gmk_bbb_attendance_relation', $newRelation);
                    }

                    // Keep gmk_class.bbbmoduleids in sync after swapping the BBB cm (the observer
                    // recomputed it during course_delete_module, before the new cm was linked).
                    if ($bbbModuleInfo) {
                        $relRows = $DB->get_records('gmk_bbb_attendance_relation', ['classid' => (int)$classInfo->id], '', 'bbbmoduleid');
                        $cmids = [];
                        foreach ($relRows as $r) {
                            $bbcmid = (int)($r->bbbmoduleid ?? 0);
                            if ($bbcmid > 0) {
                                $cmids[$bbcmid] = $bbcmid;
                            }
                        }
                        $DB->set_field('gmk_class', 'bbbmoduleids', empty($cmids) ? null : implode(',', array_values($cmids)), ['id' => (int)$classInfo->id]);
                    }
                }
            }
        }
    }

    // If the class type is 1 (virtual), we need to replace the big blue button module
    else if ($classInfo->type === '1') {
        // A virtual class has a BBB room *and* an attendance activity: create_class_activities
        // builds attendance for every class type, so schedules.php shows both the attendance
        // event and the BBB event for each session, and the reschedule can be triggered from
        // either one. The previous version assumed $params['moduleId'] was always the BBB and
        // ran course_delete_module() on it: when the event came from the attendance session
        // that DELETED the whole Attendance activity (all its sessions, its calendar events and
        // its grade item) and then created an orphan BBB. We now resolve both modules
        // explicitly and mirror the mixed-class (type '2') flow.
        $attendanceCmId = 0;
        $oldBbbModuleId = 0;
        $oldSessionId   = !empty($params['sessionId']) ? (int)$params['sessionId'] : 0;

        if ($moduleActivity === 'attendance') {
            $attendanceCmId = (int)$params['moduleId'];
        } else if ($moduleActivity === 'bigbluebuttonbn') {
            $oldBbbModuleId = (int)$params['moduleId'];
        }

        // The relation table is the primary source to complete whichever module did not arrive
        // in the request.
        $oldRelation = null;
        if ($oldSessionId > 0) {
            $oldRelation = $DB->get_record('gmk_bbb_attendance_relation', ['attendancesessionid' => $oldSessionId]);
        }
        if (!$oldRelation && $oldBbbModuleId > 0) {
            $oldRelation = $DB->get_record('gmk_bbb_attendance_relation', ['bbbmoduleid' => $oldBbbModuleId]);
        }
        if ($oldRelation) {
            if ($oldBbbModuleId <= 0) {
                $oldBbbModuleId = (int)$oldRelation->bbbmoduleid;
            }
            if ($attendanceCmId <= 0) {
                $attendanceCmId = (int)$oldRelation->attendancemoduleid;
            }
            if ($oldSessionId <= 0) {
                $oldSessionId = (int)$oldRelation->attendancesessionid;
            }
        }

        // Capture relation metadata before any deletion: the course_module_deleted observer
        // removes relation rows referencing the deleted BBB cm.
        $relSectionId = $oldRelation ? (int)$oldRelation->sectionid : (int)$classInfo->coursesectionid;

        // Fallback for the attendance cm: class pointer first, then the section lookup.
        if ($attendanceCmId <= 0) {
            $attendanceCmId = (int)($classInfo->attendancemoduleid ?? 0);
        }
        if ($attendanceCmId > 0) {
            $attCmCheck = $DB->get_record('course_modules', ['id' => $attendanceCmId], 'id,module');
            if (!$attCmCheck || (int)$attCmCheck->module !== (int)$attendanceModuleId) {
                $attendanceCmId = 0; // stale pointer
            }
        }
        if ($attendanceCmId <= 0) {
            $attCm = $DB->get_record('course_modules', ['section' => $classInfo->coursesectionid, 'module' => $attendanceModuleId]);
            $attendanceCmId = $attCm ? (int)$attCm->id : 0;
        }

        $attendanceInstance = $attendanceCmId
            ? (int)$DB->get_field('course_modules', 'instance', ['id' => $attendanceCmId])
            : 0;

        // Triggered from BBB without a sessionId: the BBB name encodes the session sessdate
        // (see create_big_blue_button_activity), so use it to find the attendance session.
        if ($oldSessionId <= 0 && $oldBbbModuleId > 0 && $attendanceInstance > 0) {
            $oldBbbName = $DB->get_field_sql(
                "SELECT b.name FROM {course_modules} cm JOIN {bigbluebuttonbn} b ON b.id = cm.instance WHERE cm.id = :cmid",
                ['cmid' => $oldBbbModuleId]
            );
            if ($oldBbbName && preg_match('/-(\d+)$/', $oldBbbName, $m)) {
                $oldSessionId = (int)$DB->get_field('attendance_sessions', 'id',
                    ['attendanceid' => $attendanceInstance, 'sessdate' => (int)$m[1]]);
            }
        }

        // Triggered from attendance without a relation row: find the BBB by the name pattern
        // that encodes this session's sessdate.
        if ($oldBbbModuleId <= 0 && $oldSessionId > 0) {
            $oldSessdate = (int)$DB->get_field('attendance_sessions', 'sessdate', ['id' => $oldSessionId]);
            if ($oldSessdate > 0) {
                $bbbRec = $DB->get_record('bigbluebuttonbn',
                    ['name' => $classInfo->name . '-' . $classInfo->id . '-' . $oldSessdate]);
                if (!$bbbRec) {
                    $bbbRec = $DB->get_record_sql(
                        "SELECT b.* FROM {bigbluebuttonbn} b
                          WHERE b.name LIKE ?
                       ORDER BY b.id DESC LIMIT 1",
                        ['%-' . $classInfo->id . '-' . $oldSessdate]
                    );
                }
                if ($bbbRec) {
                    $oldBbbModuleId = (int)$DB->get_field('course_modules', 'id',
                        ['instance' => $bbbRec->id, 'module' => $bigBlueButtonModuleId]);
                }
            }
        }

        // Recreate the BBB room at the new time (create first, then delete the old one) so the
        // attendance session description can link to it, exactly as the publish flow does.
        $bigBluebuttonActivityRescheduled = create_big_blue_button_activity($classInfo, $initTimestamp, $endTimestamp, $BBBmoduleId, $classSectionNumber);
        if ($oldBbbModuleId > 0) {
            gmk_delete_bbb_module_safely($oldBbbModuleId, "reschedule virtual class {$classInfo->id}");
        }

        // Replace the attendance session so the teacher/student views move with the BBB room.
        // NEVER delete the attendance module itself here.
        $newAttendanceSessionId = null;
        if ($attendanceCmId > 0 && $oldSessionId > 0) {
            $newAttendanceSessionId = replace_attendance_session($attendanceCmId, $oldSessionId, $initTimestamp, $classDurationInSeconds, $classInfo, $bigBluebuttonActivityRescheduled);
        } else {
            gmk_log("WARNING: reschedule virtual class {$classInfo->id} sin sesion de asistencia asociada "
                . "(attendanceCmId={$attendanceCmId}, sessionId={$oldSessionId}); solo se reprogramo el BBB.");
        }

        // Update relation with new BBB IDs so the calendar event is visible again.
        if ($bigBluebuttonActivityRescheduled) {
            $relation = null;
            if ($oldSessionId > 0) {
                $relation = $DB->get_record('gmk_bbb_attendance_relation', ['attendancesessionid' => $oldSessionId]);
            }
            if (!$relation && $oldRelation) {
                $relation = $DB->get_record('gmk_bbb_attendance_relation', ['id' => (int)$oldRelation->id]);
            }
            if ($relation) {
                if ($newAttendanceSessionId) {
                    $relation->attendancesessionid = (int)$newAttendanceSessionId;
                }
                $relation->bbbmoduleid = (int)$bigBluebuttonActivityRescheduled->coursemodule;
                $relation->bbbid       = (int)$bigBluebuttonActivityRescheduled->instance;
                if ($attendanceCmId > 0) {
                    $relation->attendancemoduleid = $attendanceCmId;
                    $relation->attendanceid       = $attendanceInstance;
                }
                $DB->update_record('gmk_bbb_attendance_relation', $relation);
            } else {
                // Old row was removed by the course_module_deleted observer: recreate it.
                $newRelation = new stdClass();
                $newRelation->bbbmoduleid       = (int)$bigBluebuttonActivityRescheduled->coursemodule;
                $newRelation->bbbid             = (int)$bigBluebuttonActivityRescheduled->instance;
                $newRelation->classid           = (int)$classInfo->id;
                $newRelation->attendancesessionid = $newAttendanceSessionId ? (int)$newAttendanceSessionId : 0;
                $newRelation->attendancemoduleid  = $attendanceCmId;
                $newRelation->attendanceid        = $attendanceInstance;
                $newRelation->sectionid           = $relSectionId;
                $DB->insert_record('gmk_bbb_attendance_relation', $newRelation);
            }

            // Keep gmk_class.bbbmoduleids in sync after swapping the BBB cm (the observer
            // recomputed it during course_delete_module, before the new cm was linked).
            $relRows = $DB->get_records('gmk_bbb_attendance_relation', ['classid' => (int)$classInfo->id], '', 'bbbmoduleid');
            $cmids = [];
            foreach ($relRows as $r) {
                $bbcmid = (int)($r->bbbmoduleid ?? 0);
                if ($bbcmid > 0) {
                    $cmids[$bbcmid] = $bbcmid;
                }
            }
            $DB->set_field('gmk_class', 'bbbmoduleids', empty($cmids) ? null : implode(',', array_values($cmids)), ['id' => (int)$classInfo->id]);
        }
    }
    // If the class type is 2 (mixta), we need to reschedule both big blue button activity and attendance session
    else if ($classInfo->type === '2') {

        if ($moduleActivity === 'bigbluebuttonbn') {
            $bigBlueButtonInstanceModuleId = $moduleInfo->id;
            $bigBlueButtonActivityInfo =  $DB->get_record('bigbluebuttonbn', ['id' => $moduleInfo->instance]);

            $classAttendanceModule = $DB->get_record('course_modules', ['section' => $classInfo->coursesectionid, 'module' => $attendanceModuleId]);
            $classAttendanceModuleId = $classAttendanceModule->id;

            // Resolve the linked attendance session. BBB opens -600s before session (see
            // create_big_blue_button_activity line 3286), so openingtime != sessdate — the
            // legacy query 'sessdate = openingtime' never matched and left $classAttendanceSessionId
            // null, which caused attendance duplication on reschedule. Prefer the explicit
            // sessionId passed by the caller; otherwise look up by the BBB name pattern
            // (which encodes sessdate, not openingtime).
            $classAttendanceSessionId = null;
            if (!empty($params['sessionId']) && ctype_digit((string)$params['sessionId'])) {
                $candidate = $DB->get_record('attendance_sessions', ['id' => (int)$params['sessionId']], 'id, attendanceid, sessdate');
                if ($candidate && (int)$candidate->attendanceid === (int)$classAttendanceModule->instance) {
                    $classAttendanceSessionId = (int)$candidate->id;
                }
            }
            if (empty($classAttendanceSessionId) && preg_match('/-(\d+)$/', $bigBlueButtonActivityInfo->name, $m)) {
                // BBB name encodes sessdate (e.g. "classname-9571-1782427500").
                $expectedSessdate = (int)$m[1];
                $classAttendanceSessionId = $DB->get_field('attendance_sessions', 'id',
                    ['attendanceid' => $classAttendanceModule->instance, 'sessdate' => $expectedSessdate]);
            }
            if (empty($classAttendanceSessionId)) {
                throw new \moodle_exception('error_reschedule_no_attendance_session',
                    'local_grupomakro_core',
                    '', 'BBB cmid=' . $moduleInfo->id . ' (instance=' . $moduleInfo->instance . ')');
            }
        } else if ($moduleActivity === 'attendance') {
            $classAttendanceModuleId = $moduleInfo->id;
            $classAttendanceSessionId = $params['sessionId'];

            $classAttendanceSessionInitTS = $DB->get_record('attendance_sessions', ['id' => $classAttendanceSessionId])->sessdate;

            // Find the BBB activity. The legacy search used openingtime = sessdate, but BBB
            // openingtime = sessdate - 600 (see create_big_blue_button_activity line 3286),
            // so the legacy lookup never matched. Match by name instead (name encodes sessdate).
            $bigBlueButtonActivityInfo = null;
            $expectedBbbName = $classInfo->name . '-' . $classInfo->id . '-' . $classAttendanceSessionInitTS;
            $bigBlueButtonActivityInfo = $DB->get_record('bigbluebuttonbn', ['name' => $expectedBbbName]);
            if (!$bigBlueButtonActivityInfo) {
                // Last-resort fallback: any BBB in this section whose name encodes the same sessdate.
                $bigBlueButtonActivityInfo = $DB->get_record_sql(
                    "SELECT b.* FROM {bigbluebuttonbn} b
                     WHERE b.name LIKE ? AND b.name LIKE ?
                  ORDER BY b.id DESC LIMIT 1",
                    ['%-' . $classInfo->id . '-' . $classAttendanceSessionInitTS, '%-' . $classAttendanceSessionInitTS]
                );
            }
            if (!$bigBlueButtonActivityInfo) {
                throw new \moodle_exception('error_reschedule_no_bbb_activity',
                    'local_grupomakro_core',
                    '', 'attendance session id=' . $classAttendanceSessionId . ' (sessdate=' . $classAttendanceSessionInitTS . ')');
            }
            $bigBlueButtonInstanceModuleId = $DB->get_record('course_modules',
                ['instance' => $bigBlueButtonActivityInfo->id, 'module' => $bigBlueButtonModuleId])->id;
        }

        // Capture old relation before modifying anything.
        $oldRelation = $DB->get_record('gmk_bbb_attendance_relation', ['attendancesessionid' => (int)$classAttendanceSessionId]);
        if (!$oldRelation) {
            $oldRelation = $DB->get_record('gmk_bbb_attendance_relation', ['bbbmoduleid' => (int)$bigBlueButtonInstanceModuleId]);
        }

        //For attendance — returns the new session ID
        $newAttendanceSessionId = replace_attendance_session($classAttendanceModuleId, $classAttendanceSessionId, $initTimestamp, $classDurationInSeconds, $classInfo);

        //For BBB — returns new coursemodule and instance IDs
        gmk_delete_bbb_module_safely((int)$bigBlueButtonInstanceModuleId, "reschedule type2 class {$classInfo->id}");
        $bigBluebuttonActivityRescheduled = create_big_blue_button_activity($classInfo, $initTimestamp, $endTimestamp, $BBBmoduleId, $classSectionNumber);

        // Patch the new attendance session description to reference the newly-created BBB module.
        // replace_attendance_session was called BEFORE the BBB existed, so its description
        // defaulted to "Sesión de clase presencial." (since BBBCourseModuleInfo was null). For
        // mixed (type 2) classes this leaves the session appearing as presencial and hides the
        // BBB link from the calendar UI. Update now that the BBB exists.
        if ($newAttendanceSessionId && $bigBluebuttonActivityRescheduled && $classInfo->type === '2') {
            $patchedDescription = 'Sesión de asistencia - bbbModule:' . $bigBluebuttonActivityRescheduled->name . '.';
            $DB->set_field('attendance_sessions', 'description', $patchedDescription, ['id' => (int)$newAttendanceSessionId]);
            gmk_log("INFO: reschedule patched attendance session {$newAttendanceSessionId} description -> '{$patchedDescription}' for mixed class.");
        }

        // Update gmk_bbb_attendance_relation with the new IDs so students can see the session.
        // Without this, complete_class_event_information[_bbb] filters the event and the session
        // becomes invisible in the student calendar.
        if ($newAttendanceSessionId && $bigBluebuttonActivityRescheduled) {
            if ($oldRelation) {
                $oldRelation->attendancesessionid = (int)$newAttendanceSessionId;
                $oldRelation->bbbmoduleid         = (int)$bigBluebuttonActivityRescheduled->coursemodule;
                $oldRelation->bbbid               = (int)$bigBluebuttonActivityRescheduled->instance;
                $DB->update_record('gmk_bbb_attendance_relation', $oldRelation);
            } else {
                // No pre-existing relation (legacy or first reschedule on a class without one).
                $attendanceInstance = $DB->get_field('course_modules', 'instance', ['id' => (int)$classAttendanceModuleId]);
                $newRelation = new stdClass();
                $newRelation->attendancesessionid = (int)$newAttendanceSessionId;
                $newRelation->bbbmoduleid         = (int)$bigBluebuttonActivityRescheduled->coursemodule;
                $newRelation->bbbid               = (int)$bigBluebuttonActivityRescheduled->instance;
                $newRelation->classid             = (int)$classInfo->id;
                $newRelation->attendancemoduleid  = (int)$classAttendanceModuleId;
                $newRelation->attendanceid        = (int)$attendanceInstance;
                $newRelation->sectionid           = (int)$classInfo->coursesectionid;
                $DB->insert_record('gmk_bbb_attendance_relation', $newRelation);
            }
        }
    }
    // Sync the planning layer (gmk_class_schedules.assigned_dates) so the student schedule view
    // reflects the new date too. Without this, only the execution layer (attendance + BBB +
    // relation) is updated and students keep seeing the original date.
    if (!empty($oldSessionDateStr) && !empty($newSessionDateStr) && $oldSessionDateStr !== $newSessionDateStr) {
        gmk_sync_schedule_dates_after_reschedule((int)$params['classId'], $oldSessionDateStr, $newSessionDateStr);
    }

    // Drop the cached calendar/dashboard payloads so the new date shows up immediately instead of
    // after the 120s TTL.
    gmk_invalidate_schedule_caches((int)$params['classId']);

    return true;
}

/**
 * Replaces a rescheduled date inside gmk_class_schedules.assigned_dates for a class so the planning
 * layer (what the student schedule view reads) stays in sync with the rescheduled session.
 *
 * @param int    $classid
 * @param string $olddate Y-m-d of the original session date
 * @param string $newdate Y-m-d of the new session date
 */
function gmk_sync_schedule_dates_after_reschedule(int $classid, string $olddate, string $newdate): void {
    global $DB;
    foreach ($DB->get_records('gmk_class_schedules', ['classid' => $classid]) as $row) {
        if (empty($row->assigned_dates)) {
            continue;
        }
        $dates = json_decode($row->assigned_dates, true);
        if (!is_array($dates)) {
            continue;
        }
        $idx = array_search($olddate, $dates, true);
        if ($idx === false) {
            continue; // old date not present in this schedule row
        }
        $dates[$idx] = $newdate;
        $dates = array_values(array_unique($dates));
        sort($dates);
        $row->assigned_dates = json_encode($dates);
        $DB->update_record('gmk_class_schedules', $row);
        gmk_log("INFO: reschedule synced gmk_class_schedules sched={$row->id} class={$classid} {$olddate}->{$newdate}");
    }
}

//Por revisar

function get_class_events($userId = null, $initDate = null, $endDate = null)
{
    global $DB;

    // Set the date range to look for the events (should be required always from arguments).
    // PERFORMANCE: frontend now sends only the visible window; clamp at 12 months
    // max to bound cost of calendar_get_events().
    $initDate = $initDate ? $initDate : date('Y-01-01');
    $endDate = $endDate ? $endDate : date('Y-12-31', strtotime('+1 year'));

    $initTs = strtotime($initDate);
    $endTs = strtotime($endDate);
    $maxRangeSeconds = 366 * 24 * 60 * 60; // 12 months.
    if (($endTs - $initTs) > $maxRangeSeconds) {
        $endTs = $initTs + $maxRangeSeconds;
    }

    //Initialize events array
    $events = [];

    //If the user is provided, get the events that corresponds to the classes he/she is enrolled to
    if ($userId) {
        //First, we get the groups and the courses of the user
        $userGroups = $DB->get_records_sql('SELECT gm.groupid, g.courseid
        FROM {groups_members} gm
        JOIN {groups} g ON (gm.groupid = g.id)
        WHERE gm.userid = :userid', ['userid' => $userId]);

        // Get the user group ids and course ids arrays of the user.
        $userGroupIds = array_unique(array_map(function ($group) {
            return $group->groupid;
        }, $userGroups));
        $userCourseIds = array_unique(array_map(function ($group) {
            return $group->courseid;
        }, $userGroups));

        // Teachers are typically enrolled in their courses via role_assignments
        // (editingteacher / teacher) but NOT as group members, so groups_members
        // returns an empty array and calendar_get_events returns nothing. Merge
        // the role-assigned course ids so a teacher who isn't in any group still
        // gets back the events for the courses they actually teach.
        $roleCourseRows = $DB->get_records_sql(
            "SELECT DISTINCT ctx.instanceid AS courseid
               FROM {role_assignments} ra
               JOIN {role} r ON r.id = ra.roleid
               JOIN {context} ctx ON ctx.id = ra.contextid
              WHERE ra.userid = :uid
                AND ctx.contextlevel = :lvl
                AND r.shortname IN ('teacher', 'editingteacher')",
            ['uid' => (int)$userId, 'lvl' => CONTEXT_COURSE]
        );
        if (!empty($roleCourseRows)) {
            $roleCourseIds = array_map(function ($row) {
                return (int)$row->courseid;
            }, $roleCourseRows);
            $userCourseIds = array_values(array_unique(array_merge($userCourseIds, $roleCourseIds)));
        }

        //Get the events filtered by date range, groups and courses.
        $events = calendar_get_events($initTs, $endTs, false, $userGroupIds, $userCourseIds, true);

        // Build a Set of groupIds the user actually belongs to, for post-fetch filtering.
        // calendar_get_events returns events for ALL groups in a course when courseIds are passed,
        // so we must filter down to only the groups the student is enrolled in.
        $userGroupIdSet = array_flip($userGroupIds);

        // Student strict scope:
        // only courses/classes currently "in progress" (status=2) in gmk_course_progre.
        // This avoids showing events for approved/failed/non-enrolled subjects.
        $studentHasProgreData = false;
        $studentActiveCourseIdSet = [];
        $studentActiveClassIdSet = [];

        $learningplanusers = $DB->get_records(
            'local_learning_users',
            ['userid' => (int)$userId],
            '',
            'id, learningplanid, currentperiodid'
        );

        $studentprogrerows = $DB->get_records_select(
            'gmk_course_progre',
            'userid = :userid',
            ['userid' => (int)$userId],
            '',
            'id, learningplanid, periodid, courseid, classid, status'
        );

        if (!empty($studentprogrerows)) {
            $studentHasProgreData = true;
            foreach ($studentprogrerows as $prow) {
                if ((int)$prow->status !== 2) {
                    continue;
                }
                if (!empty($prow->courseid)) {
                    $studentActiveCourseIdSet[(int)$prow->courseid] = true;
                }
                if (!empty($prow->classid)) {
                    $studentActiveClassIdSet[(int)$prow->classid] = true;
                }
            }
        }
    }
    // If the user is null, let's get all the class events.
    else {
        // Fetch active classes to get their course and group IDs.
        $classes = $DB->get_records('gmk_class', ['closed' => 0], '', 'corecourseid, groupid');
        $courseIds = array_unique(array_filter(array_column($classes, 'corecourseid')));
        $groupIds = array_unique(array_filter(array_column($classes, 'groupid')));

        if (!empty($courseIds) || !empty($groupIds)) {
            // Fetch events for these specific courses and groups.
            $events = calendar_get_events($initTs, $endTs, false, $groupIds ?: false, $courseIds ?: false, true);
        }
    }

    // =====================================================================
    // PERFORMANCE: bulk pre-fetch of attendance_sessions and
    // gmk_bbb_attendance_relation rows for the whole event set in O(1)
    // SQL, instead of the previous 1-3 SQL queries per event. (Added 2026-08.)
    // =====================================================================

    // Collect the (attendanceid, instance) ids we need by event type.
    $attendanceInstanceIds = [];
    $bbbInstanceIds = [];
    $bbbCmCache = []; // instance => cm (cached bulk fetch)
    foreach ($events as $event) {
        if (!empty($event->instance)) {
            if ($event->modulename === 'attendance') {
                $attendanceInstanceIds[(int)$event->instance] = (int)$event->instance;
            } else if ($event->modulename === 'bigbluebuttonbn') {
                $bbbInstanceIds[(int)$event->instance] = (int)$event->instance;
            }
        }
    }

    // Bulk attendance_sessions: one query for all (attendanceid, caleventid) pairs we care about.
    $sessionCache = []; // attendanceid|caleventid => sessionid
    if (!empty($attendanceInstanceIds) && !empty($events)) {
        [$ainInsql, $ainInparams] = $DB->get_in_or_equal(
            array_values($attendanceInstanceIds),
            SQL_PARAMS_NAMED,
            'asid'
        );
        // Caleventid from matching event.
        $eventIds = [];
        foreach ($events as $event) {
            if ($event->modulename === 'attendance' && !empty($event->id)) {
                $eventIds[(int)$event->id] = (int)$event->id;
            }
        }
        if (!empty($eventIds)) {
            [$evInsql, $evInparams] = $DB->get_in_or_equal(
                array_values($eventIds),
                SQL_PARAMS_NAMED,
                'evid'
            );
            $sessionRows = $DB->get_records_sql(
                "SELECT id, attendanceid, caleventid
                   FROM {attendance_sessions}
                  WHERE attendanceid $ainInsql
                    AND caleventid $evInsql",
                array_merge($ainInparams, $evInparams)
            );
            foreach ($sessionRows as $sr) {
                $sessionCache[(int)$sr->attendanceid . '|' . (int)$sr->caleventid] = (int)$sr->id;
            }
        }
    }

    // Bulk gmk_bbb_attendance_relation: one query for all attendanceid/attendancesessionid pairs.
    $relationCache = []; // key: attendanceid|sessionid => relation row
    $classIdToRelations = []; // classid => [relations] for BBB lookup fallback
    $relationByAttendance = []; // attendanceid => [relations]
    if (!empty($attendanceInstanceIds)) {
        [$ainInsql, $ainInparams] = $DB->get_in_or_equal(
            array_values($attendanceInstanceIds),
            SQL_PARAMS_NAMED,
            'arid'
        );
        $relationRows = $DB->get_records_sql(
            "SELECT id, classid, bbbmoduleid, attendancemoduleid, attendancesessionid,
                    attendanceid, bbbid
               FROM {gmk_bbb_attendance_relation}
              WHERE attendanceid $ainInsql
           ORDER BY id DESC",
            $ainInparams
        );
        foreach ($relationRows as $rr) {
            $key1 = (int)$rr->attendanceid . '|' . (int)$rr->attendancesessionid;
            if (!isset($relationCache[$key1])) {
                $relationCache[$key1] = $rr; // latest wins (ORDER BY id DESC).
            }
            $relationByAttendance[(int)$rr->attendanceid][(int)$rr->id] = $rr;
            if (!empty($rr->classid)) {
                $classIdToRelations[(int)$rr->classid][] = $rr;
            }
        }
    }

    // Bulk gmk_bbb_attendance_relation: one query for all bbbid (BBB events).
    $relationByBbbid = []; // bbbid => [relations]
    if (!empty($bbbInstanceIds)) {
        [$binInsql, $binInparams] = $DB->get_in_or_equal(
            array_values($bbbInstanceIds),
            SQL_PARAMS_NAMED,
            'brid'
        );
        $bbbRelRows = $DB->get_records_sql(
            "SELECT id, classid, bbbmoduleid, attendancemoduleid, attendancesessionid,
                    attendanceid, bbbid
               FROM {gmk_bbb_attendance_relation}
              WHERE bbbid $binInsql
           ORDER BY id DESC",
            $binInparams
        );
        foreach ($bbbRelRows as $rr) {
            $relationByBbbid[(int)$rr->bbbid][(int)$rr->id] = $rr;
        }
    }

    // Bulk course_modules for BBB instances (single query).
    $bbbCmByInstance = []; // instance => cm
    if (!empty($bbbInstanceIds) && !empty($events)) {
        $cmCourseIds = [];
        foreach ($events as $event) {
            if ($event->modulename === 'bigbluebuttonbn' && !empty($event->courseid)) {
                $cmCourseIds[(int)$event->courseid] = (int)$event->courseid;
            }
        }
        if (!empty($cmCourseIds)) {
            [$binInsql, $binInparams] = $DB->get_in_or_equal(
                array_values($bbbInstanceIds),
                SQL_PARAMS_NAMED,
                'bmi'
            );
            [$cInsql, $cInparams] = $DB->get_in_or_equal(
                array_values($cmCourseIds),
                SQL_PARAMS_NAMED,
                'cmc'
            );
            $cmRows = $DB->get_records_sql(
                "SELECT cm.id AS cmid, cm.instance, cm.course, cm.section
                   FROM {course_modules} cm
                   JOIN {modules} m ON m.id = cm.module
                  WHERE cm.instance $binInsql
                    AND cm.course $cInsql
                    AND m.name = 'bigbluebuttonbn'",
                array_merge($binInparams, $cInparams)
            );
            foreach ($cmRows as $cr) {
                $bbbCmByInstance[(int)$cr->instance] = (object)[
                    'id' => (int)$cr->cmid,
                    'instance' => (int)$cr->instance,
                    'course' => (int)$cr->course,
                    'section' => (int)$cr->section,
                ];
            }
        }
    }

    // Bulk user roles for the user across all courses that show up in events.
    // (Replaces 1 SQL per event.)
    $userRolesByCourse = [];
    if ($userId && !empty($events)) {
        $courseIdsForRoles = [];
        foreach ($events as $event) {
            if (!empty($event->courseid)) {
                $courseIdsForRoles[(int)$event->courseid] = (int)$event->courseid;
            }
        }
        if (!empty($courseIdsForRoles)) {
            [$cInsql, $cInparams] = $DB->get_in_or_equal(
                array_values($courseIdsForRoles),
                SQL_PARAMS_NAMED,
                'ctx'
            );
            $params = array_merge($cInparams, ['userid' => (int)$userId]);
            $roleRows = $DB->get_records_sql(
                "SELECT c.id AS contextid, c.instanceid AS courseid, r.shortname
                   FROM {role_assignments} ra
                   JOIN {role} r ON r.id = ra.roleid
                   JOIN {context} c ON c.id = ra.contextid
                  WHERE ra.userid = :userid
                    AND c.contextlevel = :ctxlvl
                    AND c.instanceid $cInsql",
                array_merge($params, ['ctxlvl' => CONTEXT_COURSE])
            );
            foreach ($roleRows as $rr) {
                $cid = (int)$rr->courseid;
                if (!isset($userRolesByCourse[$cid])) {
                    $userRolesByCourse[$cid] = [];
                }
                $userRolesByCourse[$cid][(string)$rr->shortname] = true;
            }
        }
    }

    // Pre-declare caches used by the per-event handlers.
    $fetchedClasses = [];
    $sessionsCacheById = []; // for bbb session lookups

    $eventsFiltered = [];

    foreach ($events as $event) {
        if ($event->modulename === 'attendance') {
            $eventComplete = gmk_complete_class_event_information_fast(
                $event,
                $fetchedClasses,
                $sessionCache,
                $relationCache
            );
        } elseif ($event->modulename === 'bigbluebuttonbn') {
            $eventComplete = gmk_complete_class_event_information_bbb_fast(
                $event,
                $fetchedClasses,
                $relationByBbbid,
                $bbbCmByInstance,
                $sessionsCacheById
            );
        } elseif (in_array($event->eventtype, ['due', 'gradingdue', 'close', 'open'])) {
            $eventComplete = gmk_complete_generic_module_event_information_fast(
                $event,
                $fetchedClasses,
                $bbbCmByInstance
            );
        } else {
            continue;
        }

        if (!$eventComplete) {
            continue;
        }

        // Student strict scope (if applicable).
        if ($userId && !empty($studentHasProgreData)) {
            $eventcourseid = !empty($eventComplete->courseid) ? (int)$eventComplete->courseid : 0;
            if (empty($studentActiveCourseIdSet)) {
                continue;
            }
            if (!isset($studentActiveCourseIdSet[$eventcourseid])) {
                continue;
            }
        }

        if ($userId && !empty($studentHasProgreData) && !empty($studentActiveClassIdSet)) {
            $eventclassid = !empty($eventComplete->classId) ? (int)$eventComplete->classId : 0;
            if ($eventclassid <= 0 || !isset($studentActiveClassIdSet[$eventclassid])) {
                continue;
            }
        }

        // Group scope filter.
        // Only meaningful for users who actually belong to groups (typically
        // students). For teachers whose classes have groupids but who are not
        // group members themselves, $userGroupIdSet is empty and this filter
        // would drop every event. Skip it when the user has no group memberships.
        if ($userId && !empty($userGroupIdSet) && !empty($eventComplete->groupid)) {
            if (!isset($userGroupIdSet[(int)$eventComplete->groupid])) {
                continue;
            }
        }

        // Role assignment (bulk).
        if ($userId) {
            $courseId = (int)$eventComplete->courseid;
            $roles = $userRolesByCourse[$courseId] ?? [];
            if (isset($roles['student'])) {
                $eventComplete->role = 'student';
                unset($eventComplete->attendanceActivityUrl);
                unset($eventComplete->sessionId);
            } else if (isset($roles['teacher']) || isset($roles['editingteacher'])) {
                $eventComplete->role = 'teacher';
            }
        }
        $eventsFiltered[] = $eventComplete;
    }

    // Filter out BBB events if an Attendance event exists for the same Class and nearby Start Time.
    $attendanceEvents = [];
    foreach ($eventsFiltered as $event) {
        if ($event->modulename === 'attendance' && !empty($event->classId)) {
            $attendanceEvents[$event->classId][] = $event->timestart;
        }
    }

    $finalEvents = [];
    foreach ($eventsFiltered as $event) {
        if ($event->modulename === 'bigbluebuttonbn' && !empty($event->classId)) {
            $isDuplicate = false;
            if (isset($attendanceEvents[$event->classId])) {
                foreach ($attendanceEvents[$event->classId] as $attTime) {
                    if (abs($attTime - $event->timestart) <= 601) {
                        $isDuplicate = true;
                        break;
                    }
                }
            }
            if ($isDuplicate) {
                continue;
            }
        }
        $finalEvents[] = $event;
    }

    // Defensive dedupe: keep only one BBB event per class + start time + duration.
    $dedupedEvents = [];
    $seenBBB = [];
    foreach ($finalEvents as $event) {
        if (($event->modulename ?? '') === 'bigbluebuttonbn') {
            $dedupeClassId = !empty($event->classId) ? (int)$event->classId : 0;
            $dedupeStart = !empty($event->timestart) ? (int)$event->timestart : 0;
            $dedupeDur = !empty($event->timeduration) ? (int)$event->timeduration : 0;
            if ($dedupeClassId > 0) {
                $bbbKey = 'class|' . $dedupeClassId . '|' . $dedupeStart . '|' . $dedupeDur;
            } else {
                $dedupeInstance = !empty($event->instance) ? (int)$event->instance : 0;
                $bbbKey = 'instance|' . $dedupeInstance . '|' . $dedupeStart . '|' . $dedupeDur;
            }
            if (isset($seenBBB[$bbbKey])) {
                continue;
            }
            $seenBBB[$bbbKey] = true;
        }
        $dedupedEvents[] = $event;
    }

    return $dedupedEvents;
}

/**
 * Sync BBB participants rules for all BBB modules linked to a class.
 * Sets current class instructor as explicit moderator and all users as viewer.
 * If the class has a support teacher (gmk_class.supportinstructorid), they are
 * added as an additional moderator — they receive the same BBB privileges as
 * the main instructor for sessions of this class only.
 *
 * @param int $classid
 * @return array{updated:int,skipped:int,errors:array<int,string>}
 */
function gmk_build_bbb_participants_json(stdClass $class): string {
    $moderators = [];
    $mainId = (int)($class->instructorid ?? 0);
    if ($mainId > 0) {
        $moderators[] = ['selectiontype' => 'user', 'selectionid' => $mainId, 'role' => 'moderator'];
    }
    $supportId = (int)($class->supportinstructorid ?? 0);
    if ($supportId > 0 && $supportId !== $mainId) {
        $moderators[] = ['selectiontype' => 'user', 'selectionid' => $supportId, 'role' => 'moderator'];
    }
    $moderators[] = ['selectiontype' => 'all', 'selectionid' => 'all', 'role' => 'viewer'];
    return json_encode($moderators);
}

/**
 * Sync BBB participants rules for all BBB modules linked to a class.
 * Sets current class instructor as explicit moderator and all users as viewer.
 * If the class has a support teacher (gmk_class.supportinstructorid), they are
 * added as an additional moderator — they receive the same BBB privileges as
 * the main instructor for sessions of this class only.
 *
 * @param int $classid
 * @return array{updated:int,skipped:int,errors:array<int,string>}
 */
function gmk_sync_bbb_moderator_rules_for_class(int $classid): array
{
    global $DB;

    $result = [
        'updated' => 0,
        'skipped' => 0,
        'errors' => [],
    ];

    if ($classid <= 0) {
        $result['errors'][] = 'invalid_classid';
        return $result;
    }

    $class = $DB->get_record('gmk_class', ['id' => $classid], '*', IGNORE_MISSING);
    if (!$class) {
        $result['errors'][] = 'class_not_found';
        return $result;
    }
    if ((int)$class->instructorid <= 0) {
        $result['errors'][] = 'class_without_instructor';
        return $result;
    }

    $cmids = [];
    foreach (explode(',', (string)($class->bbbmoduleids ?? '')) as $part) {
        $cmid = (int)trim($part);
        if ($cmid > 0) {
            $cmids[$cmid] = $cmid;
        }
    }
    $relations = $DB->get_records('gmk_bbb_attendance_relation', ['classid' => (int)$classid], '', 'id,bbbmoduleid');
    foreach ($relations as $rel) {
        $cmid = (int)($rel->bbbmoduleid ?? 0);
        if ($cmid > 0) {
            $cmids[$cmid] = $cmid;
        }
    }
    $cmids = array_values($cmids);
    if (empty($cmids)) {
        $result['errors'][] = 'no_bbb_cmids';
        return $result;
    }

    // Build reverse map cmid -> classes to avoid editing shared/cross class BBB modules.
    $cmclassmap = [];
    $allrels = $DB->get_records_sql(
        "SELECT id, classid, bbbmoduleid
           FROM {gmk_bbb_attendance_relation}
          WHERE classid > 0
            AND bbbmoduleid > 0"
    );
    foreach ($allrels as $rr) {
        $rid = (int)($rr->classid ?? 0);
        $rcmid = (int)($rr->bbbmoduleid ?? 0);
        if ($rid > 0 && $rcmid > 0) {
            if (!isset($cmclassmap[$rcmid])) {
                $cmclassmap[$rcmid] = [];
            }
            $cmclassmap[$rcmid][$rid] = 1;
        }
    }
    $classrows = $DB->get_records_select(
        'gmk_class',
        'bbbmoduleids IS NOT NULL AND bbbmoduleids <> :empty',
        ['empty' => ''],
        '',
        'id,bbbmoduleids'
    );
    foreach ($classrows as $crow) {
        $cid = (int)$crow->id;
        if ($cid <= 0) {
            continue;
        }
        foreach (explode(',', (string)($crow->bbbmoduleids ?? '')) as $part) {
            $rcmid = (int)trim((string)$part);
            if ($rcmid <= 0) {
                continue;
            }
            if (!isset($cmclassmap[$rcmid])) {
                $cmclassmap[$rcmid] = [];
            }
            $cmclassmap[$rcmid][$cid] = 1;
        }
    }

    $participants = gmk_build_bbb_participants_json($class);

    foreach ($cmids as $cmid) {
        $cm = $DB->get_record_sql(
            "SELECT cm.id, cm.instance, m.name AS modulename, b.name AS bbbname
               FROM {course_modules} cm
               JOIN {modules} m ON m.id = cm.module
          LEFT JOIN {bigbluebuttonbn} b ON b.id = cm.instance
              WHERE cm.id = :cmid",
            ['cmid' => (int)$cmid],
            IGNORE_MISSING
        );
        if (!$cm || (string)$cm->modulename !== 'bigbluebuttonbn' || (int)$cm->instance <= 0) {
            $result['skipped']++;
            $result['errors'][] = 'cmid=' . (int)$cmid . ' invalid_non_bbb';
            continue;
        }

        // Enforce ownership by name token "<name>-<classid>-<timestamp>" when present.
        $bbbname = trim((string)($cm->bbbname ?? ''));
        if ($bbbname !== '' && preg_match('/-(\d+)-(\d{6,})$/', $bbbname, $m)) {
            $tokenclassid = (int)$m[1];
            if ($tokenclassid > 0 && $tokenclassid !== (int)$classid) {
                $result['skipped']++;
                $result['errors'][] = 'cmid=' . (int)$cmid . ' skipped_cross_mapping tokenclassid=' . $tokenclassid . ' classid=' . (int)$classid;
                continue;
            }
        }

        // Do not edit shared BBB modules (referenced by multiple classes).
        $sharedwith = [];
        foreach (($cmclassmap[(int)$cmid] ?? []) as $cid => $v) {
            $cid = (int)$cid;
            if ($cid > 0 && $cid !== (int)$classid) {
                $sharedwith[$cid] = $cid;
            }
        }
        if (!empty($sharedwith)) {
            $result['skipped']++;
            ksort($sharedwith);
            $result['errors'][] = 'cmid=' . (int)$cmid . ' skipped_shared_ref shared_with=' . implode(',', array_values($sharedwith));
            continue;
        }

        $DB->set_field('bigbluebuttonbn', 'participants', $participants, ['id' => (int)$cm->instance]);
        $DB->set_field('bigbluebuttonbn', 'timemodified', time(), ['id' => (int)$cm->instance]);
        $result['updated']++;
    }

    if (!empty($result['errors'])) {
        gmk_log('WARNING: gmk_sync_bbb_moderator_rules_for_class classid=' . (int)$classid . ' errors=' . implode(' | ', $result['errors']));
    }

    return $result;
}

/**
 * Build a display range from event timestamps.
 */
function gmk_build_event_time_range(int $startts, int $duration): string
{
    if ($startts <= 0) {
        return '';
    }
    if ($duration < 0) {
        $duration = 0;
    }
    $endts = $startts + $duration;
    return userdate($startts, '%I:%M %p') . ' - ' . userdate($endts, '%I:%M %p');
}

/**
 * Resolve BBB event schedule from BBB activity record when available.
 * Returns [startts, duration].
 */
function gmk_resolve_bbb_event_schedule(int $bbbinstanceid, int $defaultstart, int $defaultduration, int $fallbackduration = 0): array
{
    global $DB;

    $startts = $defaultstart;
    $duration = $defaultduration;

    static $checkedcols = false;
    static $hasopeningtime = false;
    static $hasclosingtime = false;
    static $bbbrowcache = [];

    if (!$checkedcols) {
        $bbbcols = $DB->get_columns('bigbluebuttonbn');
        $bbckeys = array_map('strtolower', array_keys($bbbcols));
        $hasopeningtime = in_array('openingtime', $bbckeys, true);
        $hasclosingtime = in_array('closingtime', $bbckeys, true);
        $checkedcols = true;
    }

    if ($bbbinstanceid > 0 && ($hasopeningtime || $hasclosingtime)) {
        if (!array_key_exists($bbbinstanceid, $bbbrowcache)) {
            $fields = ['id'];
            if ($hasopeningtime) {
                $fields[] = 'openingtime';
            }
            if ($hasclosingtime) {
                $fields[] = 'closingtime';
            }
            $bbbrowcache[$bbbinstanceid] = $DB->get_record(
                'bigbluebuttonbn',
                ['id' => $bbbinstanceid],
                implode(',', $fields),
                IGNORE_MISSING
            );
        }

        $bbbrow = $bbbrowcache[$bbbinstanceid];
        if ($bbbrow) {
            $opening = $hasopeningtime ? (int)($bbbrow->openingtime ?? 0) : 0;
            $closing = $hasclosingtime ? (int)($bbbrow->closingtime ?? 0) : 0;

            if ($opening > 0) {
                $startts = $opening;
            }
            if ($closing > $startts) {
                $duration = $closing - $startts;
            }
        }
    }

    if ($duration <= 0 && $fallbackduration > 0) {
        $duration = $fallbackduration;
    }
    if ($duration < 0) {
        $duration = 0;
    }

    return [$startts, $duration];
}

if (!function_exists('gmk_complete_class_event_information_fast')) {
    /**
     * PERFORMANCE: drop-in faster replacement for complete_class_event_information()
     * that uses the bulk pre-fetched caches ($sessionCache, $relationCache) passed
     * by get_class_events(). Falls back to a single targeted SQL only on miss.
     *
     * Returns enriched event object or false to filter out the event.
     *
     * @param stdClass $event
     * @param array<int, stdClass> &$fetchedClasses
     * @param array<string, int> $sessionCache   key = "attendanceid|caleventid" => sessionid
     * @param array<string, stdClass> $relationCache key = "attendanceid|sessionid" => relation row
     */
    function gmk_complete_class_event_information_fast(
        $event,
        array &$fetchedClasses,
        array $sessionCache,
        array $relationCache
    ) {
        global $DB, $CFG;

        if (!defined('PRESENCIAL_CLASS_TYPE_INDEX')) define('PRESENCIAL_CLASS_TYPE_INDEX', '0');
        if (!defined('VIRTUAL_CLASS_TYPE_INDEX')) define('VIRTUAL_CLASS_TYPE_INDEX', '1');
        if (!defined('MIXTA_CLASS_TYPE_INDEX')) define('MIXTA_CLASS_TYPE_INDEX', '2');
        if (!defined('PRESENCIAL_CLASS_COLOR')) define('PRESENCIAL_CLASS_COLOR', '#00bcd4');
        if (!defined('VIRTUAL_CLASS_COLOR')) define('VIRTUAL_CLASS_COLOR', '#2196f3');
        if (!defined('MIXTA_CLASS_COLOR')) define('MIXTA_CLASS_COLOR', '#673ab7');

        $eventColors = [
            PRESENCIAL_CLASS_TYPE_INDEX => PRESENCIAL_CLASS_COLOR,
            VIRTUAL_CLASS_TYPE_INDEX => VIRTUAL_CLASS_COLOR,
            MIXTA_CLASS_TYPE_INDEX => MIXTA_CLASS_COLOR,
        ];

        $attendanceId = (int)$event->instance;
        $eventId = (int)$event->id;
        $sessionKey = $attendanceId . '|' . $eventId;

        $attendanceSessionId = $sessionCache[$sessionKey] ?? null;
        if ($attendanceSessionId === null) {
            $attendanceSessionId = $DB->get_field(
                'attendance_sessions',
                'id',
                ['attendanceid' => $attendanceId, 'caleventid' => $eventId]
            );
        }
        if (!$attendanceSessionId) {
            return false;
        }

        $relationKey = $attendanceId . '|' . (int)$attendanceSessionId;
        $eventModuleClassRelation = $relationCache[$relationKey] ?? null;
        if ($eventModuleClassRelation === null) {
            $eventModuleClassRelation = $DB->get_record(
                'gmk_bbb_attendance_relation',
                ['attendanceid' => $attendanceId, 'attendancesessionid' => (int)$attendanceSessionId],
                'classid,bbbmoduleid,attendancemoduleid,attendancesessionid'
            );
            if ($eventModuleClassRelation) {
                $relationCache[$relationKey] = $eventModuleClassRelation;
            }
        }
        if (!$eventModuleClassRelation) {
            return false;
        }

        $eventClassId = (int)$eventModuleClassRelation->classid;
        $eventAttendanceModuleId = (int)$eventModuleClassRelation->attendancemoduleid;

        if (!isset($fetchedClasses[$eventClassId]) || !isset($fetchedClasses[$eventClassId]->selectedDaysES)) {
            $fetchedClasses[$eventClassId] = list_classes(['id' => $eventClassId])[$eventClassId] ?? null;
        }
        $gmkClass = $fetchedClasses[$eventClassId] ?? null;
        if (!$gmkClass) {
            return false;
        }

        $event->instructorName = $gmkClass->instructorName;
        $duration = (int)($event->timeduration ?? 0);
        if ($duration <= 0) {
            $duration = (int)($gmkClass->classduration ?? 0);
        }
        if ($duration < 0) {
            $duration = 0;
        }
        $event->timeduration = $duration;
        $event->timeRange = gmk_build_event_time_range((int)$event->timestart, (int)$event->timeduration);
        $event->classDaysES = $gmkClass->selectedDaysES;
        $event->classDaysEN = $gmkClass->selectedDaysEN;
        $event->typelabel = $gmkClass->typelabel;
        $event->classType = $gmkClass->type;
        $event->className = $gmkClass->name;
        $event->classId = (int)$gmkClass->id;
        $event->instructorlpid = $gmkClass->instructorlpid;
        $event->instructorid = $gmkClass->instructorid;
        $event->groupid = $gmkClass->groupid;
        $event->groupname = gmk_group_name($event->groupid);
        $event->classroomid = !empty($gmkClass->classroomid) ? (int)$gmkClass->classroomid : 0;
        $event->classroomName = !empty($gmkClass->classroomName) ? (string)$gmkClass->classroomName : 'Sin aula';
        $event->room = $event->classroomName;
        $event->coursename = $gmkClass->course->fullname;
        $event->courseShortName = $gmkClass->course->shortname;
        if ($event->timeRange === '') {
            $event->timeRange = ($gmkClass->inithourformatted ?? '') . ' - ' . ($gmkClass->endhourformatted ?? '');
        }
        $event->color = $eventColors[$event->classType] ?? VIRTUAL_CLASS_COLOR;

        $event->moduleId = $eventAttendanceModuleId;
        $event->attendanceActivityUrl = $CFG->wwwroot . '/mod/attendance/view.php?id=' . $eventAttendanceModuleId;
        $event->sessionId = (int)$attendanceSessionId;
        $event->bigBlueButtonActivityUrl = $event->classType !== '0'
            ? $CFG->wwwroot . '/mod/bigbluebuttonbn/view.php?id=' . (int)$eventModuleClassRelation->bbbmoduleid
            : null;
        $event->start = date('Y-m-d H:i:s', (int)$event->timestart);
        $event->end = date('Y-m-d H:i:s', (int)$event->timestart + (int)$event->timeduration);

        return $event;
    }
}

if (!function_exists('gmk_complete_class_event_information_bbb_fast')) {
    /**
     * PERFORMANCE: drop-in faster replacement for complete_class_event_information_bbb()
     * using bulk pre-fetched relation/cm maps and an in-memory session cache.
     */
    function gmk_complete_class_event_information_bbb_fast(
        $event,
        array &$fetchedClasses,
        array $relationByBbbid,
        array $bbbCmByInstance,
        array &$sessionsCacheById
    ) {
        global $DB, $CFG;

        if (!defined('PRESENCIAL_CLASS_TYPE_INDEX')) define('PRESENCIAL_CLASS_TYPE_INDEX', '0');
        if (!defined('VIRTUAL_CLASS_TYPE_INDEX')) define('VIRTUAL_CLASS_TYPE_INDEX', '1');
        if (!defined('MIXTA_CLASS_TYPE_INDEX')) define('MIXTA_CLASS_TYPE_INDEX', '2');
        if (!defined('PRESENCIAL_CLASS_COLOR')) define('PRESENCIAL_CLASS_COLOR', '#00bcd4');
        if (!defined('VIRTUAL_CLASS_COLOR')) define('VIRTUAL_CLASS_COLOR', '#2196f3');
        if (!defined('MIXTA_CLASS_COLOR')) define('MIXTA_CLASS_COLOR', '#673ab7');

        $eventColors = [
            PRESENCIAL_CLASS_TYPE_INDEX => PRESENCIAL_CLASS_COLOR,
            VIRTUAL_CLASS_TYPE_INDEX => VIRTUAL_CLASS_COLOR,
            MIXTA_CLASS_TYPE_INDEX => MIXTA_CLASS_COLOR,
        ];

        $bbbId = (int)$event->instance;
        $cm = $bbbCmByInstance[$bbbId] ?? null;
        if (!$cm) {
            $cm = get_coursemodule_from_instance('bigbluebuttonbn', $bbbId, (int)$event->courseid);
            if ($cm) {
                $bbbCmByInstance[$bbbId] = (object)[
                    'id' => (int)$cm->id,
                    'instance' => $bbbId,
                    'course' => (int)$cm->course,
                    'section' => (int)$cm->section,
                ];
            }
        }
        if (!$cm) {
            return false;
        }
        $event->cmid = (int)$cm->id;

        $relations = $relationByBbbid[$bbbId] ?? [];
        $relation = null;
        if (!empty($relations)) {
            // Prefer match by (bbbid, bbbmoduleid).
            foreach ($relations as $r) {
                if ((int)$r->bbbmoduleid === (int)$cm->id) {
                    $relation = $r;
                    break;
                }
            }
            if (!$relation) {
                $relation = reset($relations); // most recent.
            }
        }
        if (!$relation || empty($relation->classid)) {
            return false;
        }

        $attendancesessionid = (int)($relation->attendancesessionid ?? 0);
        if ($attendancesessionid > 0) {
            if (!isset($sessionsCacheById[$attendancesessionid])) {
                $sessionsCacheById[$attendancesessionid] = $DB->get_record(
                    'attendance_sessions',
                    ['id' => $attendancesessionid],
                    'sessdate, duration',
                    IGNORE_MISSING
                );
            }
            $session_exists = !empty($sessionsCacheById[$attendancesessionid]);
            if (!$session_exists) {
                $DB->delete_records('gmk_bbb_attendance_relation', ['id' => (int)$relation->id]);
                return false;
            }
        } else {
            $session_exists = false;
        }

        $eventClassId = (int)$relation->classid;
        if (!isset($fetchedClasses[$eventClassId]) || !isset($fetchedClasses[$eventClassId]->selectedDaysES)) {
            $gmkClass = $DB->get_record('gmk_class', ['id' => $eventClassId, 'closed' => 0], '*', IGNORE_MISSING);
            if ($gmkClass) {
                $fetchedClasses[$eventClassId] = $gmkClass;
            } else {
                $fetchedClasses[$eventClassId] = null;
            }
        }
        $gmkClass = $fetchedClasses[$eventClassId] ?? null;
        if (!$gmkClass) {
            return false;
        }

        if (!empty($gmkClass->corecourseid) && (int)$gmkClass->corecourseid !== (int)$event->courseid) {
            return false;
        }
        if (!empty($event->groupid) && !empty($gmkClass->groupid) && (int)$event->groupid !== (int)$gmkClass->groupid) {
            return false;
        }

        if (!isset($gmkClass->selectedDaysES)) {
            $enrichedClasses = list_classes(['id' => $gmkClass->id]);
            if (!empty($enrichedClasses) && isset($enrichedClasses[$gmkClass->id])) {
                $gmkClass = $enrichedClasses[$gmkClass->id];
                $fetchedClasses[$gmkClass->id] = $gmkClass;
            }
        }

        $event->instructorName = $gmkClass->instructorName ?? '';
        $event->instructorid = $gmkClass->instructorid ?? 0;
        $defaultduration = (int)($event->timeduration ?? 0);
        $fallbackclassduration = !empty($gmkClass->classduration) ? (int)$gmkClass->classduration : 0;

        if ($session_exists && !empty($sessionsCacheById[$attendancesessionid]->sessdate)) {
            $event->timestart = (int)$sessionsCacheById[$attendancesessionid]->sessdate;
            $event->timeduration = !empty($sessionsCacheById[$attendancesessionid]->duration)
                ? (int)$sessionsCacheById[$attendancesessionid]->duration
                : ($fallbackclassduration ?: $defaultduration);
        } else {
            [$resolvedstart, $resolvedduration] = gmk_resolve_bbb_event_schedule(
                (int)$event->instance,
                (int)$event->timestart,
                $defaultduration,
                $fallbackclassduration
            );
            $event->timestart = $resolvedstart;
            $event->timeduration = $resolvedduration;
        }
        $event->timeRange = gmk_build_event_time_range((int)$event->timestart, (int)$event->timeduration);
        $event->classDaysES = $gmkClass->selectedDaysES ?? [];
        $event->classDaysEN = $gmkClass->selectedDaysEN ?? [];
        $event->typelabel = $gmkClass->typelabel ?? ($gmkClass->type == 1 ? 'VIRTUAL' : 'PRESENCIAL');
        $event->classType = $gmkClass->type ?? 1;
        $event->className = $gmkClass->name ?? '';
        $event->coursename = $event->className;
        if (!empty($gmkClass->course) && is_object($gmkClass->course) && !empty($gmkClass->course->fullname)) {
            $event->coursename = (string)$gmkClass->course->fullname;
        } else if (!empty($event->course) && is_object($event->course) && !empty($event->course->fullname)) {
            $event->coursename = (string)$event->course->fullname;
        }
        $event->classId = (int)$gmkClass->id;
        $event->groupid = (int)($gmkClass->groupid ?? 0);
        $event->groupname = gmk_group_name($event->groupid);
        $event->classroomid = !empty($gmkClass->classroomid) ? (int)$gmkClass->classroomid : 0;
        $event->classroomName = !empty($gmkClass->classroomName) ? (string)$gmkClass->classroomName : 'Sin aula';
        $event->room = $event->classroomName;
        $event->color = isset($eventColors[$event->classType]) ? $eventColors[$event->classType] : VIRTUAL_CLASS_COLOR;
        if ($event->timeRange === '') {
            $event->timeRange = ($gmkClass->inithourformatted ?? '') . ' - ' . ($gmkClass->endhourformatted ?? '');
        }
        $event->bigBlueButtonActivityUrl = $CFG->wwwroot . '/mod/bigbluebuttonbn/view.php?id=' . (int)$event->cmid;
        $event->moduleId  = (int)$event->cmid;
        $event->sessionId = !empty($relation->attendancesessionid) ? (int)$relation->attendancesessionid : 0;
        $event->start = date('Y-m-d H:i:s', (int)$event->timestart);
        $event->end = date('Y-m-d H:i:s', (int)$event->timestart + (int)$event->timeduration);

        return $event;
    }
}

if (!function_exists('gmk_complete_generic_module_event_information_fast')) {
    /**
     * PERFORMANCE: drop-in faster replacement for complete_generic_module_event_information().
     * The per-call course-module lookup is satisfied from $bbbCmByInstance when
     * the event is bigbluebuttonbn; for other modules a single bulk lookup of
     * gmk_class by course/section is performed on demand and memoised in
     * $fetchedClasses under a course|section key.
     */
    function gmk_complete_generic_module_event_information_fast(
        $event,
        array &$fetchedClasses,
        array $bbbCmByInstance
    ) {
        global $DB, $CFG;

        $gmkClass = null;
        $cm = null;

        if (!empty($event->modulename) && !empty($event->instance) && !empty($event->courseid)) {
            if ($event->modulename === 'bigbluebuttonbn' && isset($bbbCmByInstance[(int)$event->instance])) {
                $cm = $bbbCmByInstance[(int)$event->instance];
            } else {
                $cm = get_coursemodule_from_instance(
                    $event->modulename,
                    (int)$event->instance,
                    (int)$event->courseid
                );
            }
            if ($cm && !empty($cm->section)) {
                $cachekey = 'section_' . (int)$event->courseid . '_' . (int)$cm->section;
                if (array_key_exists($cachekey, $fetchedClasses)) {
                    $gmkClass = $fetchedClasses[$cachekey];
                } else {
                    $gmkClass = $DB->get_record_select(
                        'gmk_class',
                        'corecourseid = :courseid AND coursesectionid = :sectionid AND closed = 0',
                        ['courseid' => (int)$event->courseid, 'sectionid' => (int)$cm->section],
                        '*',
                        IGNORE_MULTIPLE
                    );
                    $fetchedClasses[$cachekey] = $gmkClass;
                }
            }
        }

        if (!$gmkClass && !empty($event->groupid)) {
            $key = 'group_' . $event->groupid;
            if (array_key_exists($key, $fetchedClasses)) {
                $gmkClass = $fetchedClasses[$key];
            } else {
                $gmkClass = $DB->get_record('gmk_class', ['groupid' => $event->groupid, 'closed' => 0], '*', IGNORE_MULTIPLE);
                $fetchedClasses[$key] = $gmkClass;
            }
        }

        if (!$gmkClass) {
            $key = 'course_' . $event->courseid;
            if (array_key_exists($key, $fetchedClasses)) {
                $gmkClass = $fetchedClasses[$key];
            } else {
                $classes = $DB->get_records('gmk_class', ['corecourseid' => $event->courseid, 'closed' => 0]);
                if (count($classes) == 1) {
                    $gmkClass = reset($classes);
                }
                $fetchedClasses[$key] = $gmkClass;
            }
        }

        if (!$gmkClass) {
            $course = $DB->get_record('course', ['id' => $event->courseid], 'id, fullname');
            $event->className = $course ? $course->fullname : 'Actividad';
            $event->coursename = $event->className;
            $event->classId = 0;
            $event->classroomid = 0;
            $event->classroomName = 'Sin aula';
            $event->room = 'Sin aula';
        } else {
            if (!isset($gmkClass->selectedDaysES) && !empty($gmkClass->id)) {
                $enrichedClasses = list_classes(['id' => $gmkClass->id]);
                if (!empty($enrichedClasses)) {
                    $gmkClass = $enrichedClasses[$gmkClass->id];
                    $fetchedClasses['group_' . $gmkClass->groupid] = $gmkClass;
                }
            }

            $event->instructorName = $gmkClass->instructorName ?? '';
            $event->instructorid = $gmkClass->instructorid ?? 0;
            $event->className = $gmkClass->name ?? '';
            $event->coursename = $gmkClass->course->fullname ?? $event->className;
            $event->courseShortName = $gmkClass->course->shortname ?? '';
            $event->classId = (int)$gmkClass->id;
            $event->groupid = (int)($gmkClass->groupid ?? 0);
            $event->groupname = gmk_group_name($event->groupid);
            $event->classroomid = !empty($gmkClass->classroomid) ? (int)$gmkClass->classroomid : 0;
            $event->classroomName = !empty($gmkClass->classroomName) ? (string)$gmkClass->classroomName : 'Sin aula';
            $event->room = $event->classroomName;
        }

        switch ($event->eventtype) {
            case 'due':
                $event->color = '#FF9800';
                $event->name = "Vencimiento: " . $event->name;
                break;
            case 'gradingdue':
                $event->color = '#E91E63';
                $event->name = "Por calificar: " . $event->name;
                $event->is_grading_task = true;
                break;
            case 'close':
                $event->color = '#F44336';
                $event->name = "Cierre: " . $event->name;
                break;
            default:
                $event->color = '#9E9E9E';
                break;
        }

        $event->classDaysES   = $event->classDaysES   ?? [];
        $event->classDaysEN   = $event->classDaysEN   ?? [];
        $event->timeRange     = $event->timeRange     ?? date('H:i', $event->timestart);
        $event->typelabel     = $event->typelabel     ?? 'Actividad';
        $event->instructorName = $event->instructorName ?? '';
        $event->classroomid = $event->classroomid ?? 0;
        $event->classroomName = $event->classroomName ?? 'Sin aula';
        $event->room = $event->room ?? $event->classroomName;

        if ($cm && !empty($cm->id)) {
            $event->cmid = (int)$cm->id;
        }

        $event->timeduration = 0;
        $event->start = date('Y-m-d H:i:s', $event->timestart);
        $event->end = $event->start;

        return $event;
    }
}

/**
 * Name of a Moodle group, resolved once per request.
 *
 * The schedule card detail shows which group a class session belongs to. Every
 * event-enrichment path calls this, and each of those runs once per calendar
 * event, so the lookup is memoised: a class repeats the same group across all
 * of its sessions and a week of calendar holds far more events than groups.
 *
 * @param int|string|null $groupid groups.id, 0 or null when the class has none.
 * @return string The group name, or '' when there is no group or it is gone.
 */
function gmk_group_name($groupid): string {
    global $DB;
    static $names = [];
    $id = (int)$groupid;
    if ($id <= 0) {
        return '';
    }
    if (!array_key_exists($id, $names)) {
        $name = $DB->get_field('groups', 'name', ['id' => $id]);
        $names[$id] = ($name === false) ? '' : (string)$name;
    }
    return $names[$id];
}

function complete_class_event_information($event, &$fetchedClasses)
{
    global $DB, $CFG;

    if (!defined('PRESENCIAL_CLASS_TYPE_INDEX')) define('PRESENCIAL_CLASS_TYPE_INDEX', '0');
    if (!defined('VIRTUAL_CLASS_TYPE_INDEX')) define('VIRTUAL_CLASS_TYPE_INDEX', '1');
    if (!defined('MIXTA_CLASS_TYPE_INDEX')) define('MIXTA_CLASS_TYPE_INDEX', '2');
    if (!defined('PRESENCIAL_CLASS_COLOR')) define('PRESENCIAL_CLASS_COLOR', '#00bcd4');
    if (!defined('VIRTUAL_CLASS_COLOR')) define('VIRTUAL_CLASS_COLOR', '#2196f3');
    if (!defined('MIXTA_CLASS_COLOR')) define('MIXTA_CLASS_COLOR', '#673ab7');

    $eventColors = [
        PRESENCIAL_CLASS_TYPE_INDEX => PRESENCIAL_CLASS_COLOR,
        VIRTUAL_CLASS_TYPE_INDEX => VIRTUAL_CLASS_COLOR,
        MIXTA_CLASS_TYPE_INDEX => MIXTA_CLASS_COLOR
    ];

    $attendanceSessionId = $DB->get_field('attendance_sessions', 'id', ['attendanceid' => $event->instance, 'caleventid' => $event->id]);

    gmk_log(sprintf('[att_trace] event_id=%d instance(attendanceid)=%d timestart=%s attendanceSessionId=%s',
        (int)$event->id, (int)$event->instance,
        date('Y-m-d H:i', (int)$event->timestart),
        $attendanceSessionId === false ? 'NOT_FOUND' : (int)$attendanceSessionId
    ));

    // No matching session → orphaned calendar event (session was deleted).
    // Without this check, PHP coerces false→0 in the next query, which matches
    // any gmk_bbb_attendance_relation row with attendancesessionid DEFAULT=0,
    // causing deleted sessions to appear as phantom events in the dashboard.
    if (!$attendanceSessionId) {
        gmk_log(sprintf('[att_trace] FILTER orphaned event_id=%d attendanceid=%d',
            (int)$event->id, (int)$event->instance));
        return false;
    }

    $eventModuleClassRelation = $DB->get_record(
        'gmk_bbb_attendance_relation',
        ['attendanceid' => $event->instance, 'attendancesessionid' => $attendanceSessionId],
        'classid,bbbmoduleid,attendancemoduleid,attendancesessionid'
    );

    gmk_log(sprintf('[att_trace] event_id=%d sessionId=%d relation=%s classid=%s',
        (int)$event->id, (int)$attendanceSessionId,
        $eventModuleClassRelation ? 'FOUND' : 'NOT_FOUND',
        $eventModuleClassRelation ? (int)$eventModuleClassRelation->classid : 'N/A'
    ));

    $gmkClass = null;
    //Save the fetched classes to minimize db queries
    if (!$eventModuleClassRelation) {
        return false;
    }

    $eventClassId = $eventModuleClassRelation->classid;
    $eventAttendanceModuleId = $eventModuleClassRelation->attendancemoduleid;

    if ($eventModuleClassRelation && array_key_exists($eventClassId, $fetchedClasses)) {
        $gmkClass = $fetchedClasses[$eventClassId];
    } else if ($eventModuleClassRelation && !array_key_exists($eventClassId, $fetchedClasses)) {
        $gmkClass = list_classes(["id" => $eventClassId])[$eventClassId];
        $fetchedClasses[$eventClassId] = $gmkClass;
    }

    //Set the class information for the event
    $event->instructorName = $gmkClass->instructorName;
    // Attendance is the authoritative source for schedule cards.
    $duration = (int)($event->timeduration ?? 0);
    if ($duration <= 0) {
        $duration = (int)($gmkClass->classduration ?? 0);
    }
    if ($duration < 0) {
        $duration = 0;
    }
    $event->timeduration = $duration;
    $event->timeRange = gmk_build_event_time_range((int)$event->timestart, (int)$event->timeduration);
    $event->classDaysES = $gmkClass->selectedDaysES;
    $event->classDaysEN = $gmkClass->selectedDaysEN;
    $event->typelabel = $gmkClass->typelabel;
    $event->classType = $gmkClass->type;
    $event->className = $gmkClass->name;
    $event->classId = $gmkClass->id;
    $event->instructorlpid = $gmkClass->instructorlpid;
    $event->instructorid = $gmkClass->instructorid;
    $event->groupid = $gmkClass->groupid;
    $event->groupname = gmk_group_name($event->groupid);
    $event->classroomid = !empty($gmkClass->classroomid) ? (int)$gmkClass->classroomid : 0;
    $event->classroomName = !empty($gmkClass->classroomName) ? (string)$gmkClass->classroomName : 'Sin aula';
    $event->room = $event->classroomName;
    $event->coursename = $gmkClass->course->fullname;
    $event->courseShortName = $gmkClass->course->shortname;
    if ($event->timeRange === '') {
        $event->timeRange = ($gmkClass->inithourformatted ?? '') . ' - ' . ($gmkClass->endhourformatted ?? '');
    }
    $event->color = $eventColors[$event->classType];

    //Add the attendance module info to the event.
    $event->moduleId = $eventAttendanceModuleId;
    $event->attendanceActivityUrl = $CFG->wwwroot . '/mod/attendance/view.php?id=' . $eventAttendanceModuleId;
    $event->sessionId = $attendanceSessionId;

    //If the class is virtual or mixed, set the BBB activity url
    $event->bigBlueButtonActivityUrl = $event->classType !== '0' ? $CFG->wwwroot . '/mod/bigbluebuttonbn/view.php?id=' . $eventModuleClassRelation->bbbmoduleid : null;

    //Set the initial date and the end date of the event
    $event->start = date('Y-m-d H:i:s', (int)$event->timestart);
    $event->end = date('Y-m-d H:i:s', (int)$event->timestart + (int)$event->timeduration);

    return $event;
}

function createClassroomReservations($classInfo)
{

    $initDate = '2023-08-01';
    $endDate = '2023-08-08';


    //Calculate the class session duration in seconds
    $initDateTime = DateTime::createFromFormat('H:i', $classInfo->inittime);
    $endDateTime = DateTime::createFromFormat('H:i', $classInfo->endtime);
    $classDurationInSeconds = strtotime($endDateTime->format('Y-m-d H:i:s')) - strtotime($initDateTime->format('Y-m-d H:i:s'));
    //

    //Get the period start date in seconds and the day name
    $startDate = DateTime::createFromFormat('Y-m-d H:i:s', $initDate . ' ' . $classInfo->inittime . ':00');
    $startDateTS = strtotime($startDate->format('Y-m-d H:i:s'));
    //

    //Get the period end date timestamp(seconds)
    $endDate = DateTime::createFromFormat('Y-m-d H:i:s', $endDate . ' ' . $classInfo->endtime . ':00');
    $endDateTS = strtotime($endDate->format('Y-m-d H:i:s'));
    //

    //Format the class days
    $classDaysNames = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    $classDaysList = array_combine($classDaysNames, explode('/', $classInfo->classdays));

    //Define some needed constants
    $currentDateTS = $startDateTS;
    $dayInSeconds = 86400;


    // Create a new cURL resource
    $curl = curl_init();

    // Set the request URL
    $url = 'https://isi-panama-staging-8577170.dev.odoo.com/api/classrooms/' . $classInfo->classroomid . '/reservations';

    // Set the options for the cURL request
    curl_setopt($curl, CURLOPT_URL, $url);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true); // Return the response as a string instead of outputting it
    // You can set additional options such as headers, request type, data, etc. if needed
    curl_setopt($curl, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/json',
        'Authorization: tokendepruebas123'
    ));


    $results = array('success' => [], 'failure' => []);

    while ($currentDateTS < $endDateTS) {
        $day =  $classDaysList[date('l', $currentDateTS)];
        if ($day === '1') {
            $data = array(
                'name' => $classInfo->name . '-' . $classInfo->id . '-' . $currentDateTS,
                'start_date' => $currentDateTS + 3600,
                'end_date' => $currentDateTS + $classDurationInSeconds + 3600,
                'classroom_id' => $classInfo->classroomid
            );
            $data_json = json_encode($data);
            curl_setopt($curl, CURLOPT_POSTFIELDS, $data_json);

            // Execute the cURL request and get the response
            $response = curl_exec($curl);
            // Check if an error occurred
            if (curl_errno($curl)) {
                $error = curl_error($curl);
                // Handle the error appropriately
                // For example, you can log the error or display a custom error message
                echo "cURL Error: " . $error;
            }

            // Process the response
            if ($response) {
                // var_dump($response);
            }
        }
        $currentDateTS += $dayInSeconds;
    }
    // Close the cURL resource
    curl_close($curl);

    return $url;
}

function get_teacher_disponibility_calendar($instructorId, $initDate = null, $endDate = null)
{
    global $DB;

    $gmkTeacherDisponibilityTableDayHeaders = array(
        'disp_monday' => 'monday',
        'disp_tuesday' => 'tuesday',
        'disp_wednesday' => 'wednesday',
        'disp_thursday' => 'thursday',
        'disp_friday' => 'friday',
        'disp_saturday' => 'saturday',
        'disp_sunday' => 'sunday'
    );

    $initDate = $initDate ? $initDate :  date('Y-m-d', strtotime('-1 months'));
    $endDate = $endDate ? $endDate : date('Y-m-d', strtotime('+1 months'));

    //Get the teacher disponibility record
    $teacherDisponibilityRecord = $DB->get_record('gmk_teacher_disponibility', ['userid' => $instructorId], '*', MUST_EXIST);

    //Initialize the disponibility calendar object and fill some basic information about the teacher.
    $teacherDisponibilityCalendar = new stdClass();
    $teacherInfo = core_user::get_user($instructorId, 'firstname,lastname', MUST_EXIST);
    $teacherDisponibilityCalendar->id = $instructorId;
    $teacherDisponibilityCalendar->name = $teacherInfo->firstname . ' ' . $teacherInfo->lastname;

    //Lets get the events created for the teacher.
    $teacherDisponibilityCalendar->events = get_class_events($instructorId, $initDate, $endDate);
    $eventsTimesToSubstractFromDisponibility = array();

    foreach ($teacherDisponibilityCalendar->events as $event) {
        $eventInitDateAndTime = explode(' ', $event->start);
        $eventEndDateAndTime = explode(' ', $event->end);

        $eventDate = $eventInitDateAndTime[0];
        $eventInitTime = substr($eventInitDateAndTime[1], 0, 5);
        $eventEndTime = substr($eventEndDateAndTime[1], 0, 5);

        $eventInitTimeTS = strtotime($eventInitTime) - strtotime('today');
        $eventEndTimeTS = strtotime($eventEndTime) - strtotime('today');

        $eventTimeRange = new stdClass();
        $eventTimeRange->st = $eventInitTimeTS;
        $eventTimeRange->et = $eventEndTimeTS;

        if (array_key_exists($eventInitDateAndTime[0], $eventsTimesToSubstractFromDisponibility)) {
            $eventsTimesToSubstractFromDisponibility[$eventInitDateAndTime[0]][] = $eventTimeRange;
            continue;
        }
        $eventsTimesToSubstractFromDisponibility[$eventInitDateAndTime[0]] = [$eventTimeRange];
    }

    $dayDisponibility = [];

    foreach ($gmkTeacherDisponibilityTableDayHeaders as $dayHeader => $day) {
        $dayAvailabilities = json_decode($teacherDisponibilityRecord->{$dayHeader});
        if (!is_array($dayAvailabilities)) {
            $dayAvailabilities = $dayAvailabilities instanceof \stdClass ? array_values((array) $dayAvailabilities) : [];
        }
        $dayDisponibilityHours = $dayAvailabilities;
        if (empty($dayDisponibilityHours)) {
            continue;
        };
        $dayDisponibility[$day] = $dayDisponibilityHours;
    }

    $currentDate = new DateTime($initDate);
    $lastDate = new DateTime($endDate);
    $teacherDayFreeRanges = [];

    while ($currentDate <= $lastDate) {
        $currentDateDay = $currentDate->format('Y-m-d');
        $currentDate->modify('+1 day');
        $currentDateDayLabel = strtolower(date('l', strtotime($currentDateDay)));
        if (!array_key_exists($currentDateDayLabel, $dayDisponibility)) {
            continue;
        }
        $teacherDayFreeRanges[$currentDateDay] = $dayDisponibility[$currentDateDayLabel];

        if (array_key_exists($currentDateDay, $eventsTimesToSubstractFromDisponibility)) {
            foreach ($eventsTimesToSubstractFromDisponibility[$currentDateDay] as $currentDayEvent) {
                $teacherDayFreeRanges[$currentDateDay] = substract_timerange_from_teacher_disponibility($teacherDayFreeRanges[$currentDateDay], $currentDayEvent);
            }
        }
        if (empty($teacherDayFreeRanges[$currentDateDay])) {
            unset($teacherDayFreeRanges[$currentDateDay]);
            continue;
        }

        $rangeHolder = [];
        foreach ($teacherDayFreeRanges[$currentDateDay] as $dayRange) {
            $rangeHolder[] = sprintf('%02d:%02d', floor($dayRange->st / 3600), floor(($dayRange->st % 3600) / 60));
            $rangeHolder[] = sprintf('%02d:%02d', floor($dayRange->et / 3600), floor(($dayRange->et % 3600) / 60));
        }
        $teacherDayFreeRanges[$currentDateDay] = $rangeHolder;
    }

    $teacherDisponibilityCalendar->daysFree = $teacherDayFreeRanges;
    return $teacherDisponibilityCalendar;
}

function list_instructors()
{

    global $DB;
    //Get the role ids related to teaching.
    $editingTeacherRoleId = $DB->get_field('role', 'id', ["shortname" => 'editingteacher']);
    $teacherRoleId = $DB->get_field('role', 'id', ["shortname" => 'teacher']);
    $scTeacherRoleId = $DB->get_field('role', 'id', ["shortname" => 'scteachrole']);

    //Get the ids of the users who have the roles.
    $editingTeacherUsers = $DB->get_fieldset_select('role_assignments', 'userid', 'roleid = :roleid', ['roleid' => $editingTeacherRoleId]);
    $teacherUsers = $DB->get_fieldset_select('role_assignments', 'userid', 'roleid = :roleid', ['roleid' => $teacherRoleId]);
    $scTeacherUsers = $DB->get_fieldset_select('role_assignments', 'userid', 'roleid = :roleid', ['roleid' => $scTeacherRoleId]);

    //If the usertype user customfield is defined in the platform, obtain the ids of the users who have 'Instructor' value in.
    $customFieldDefinedTeachers = [];
    if ($userTypeCustomFieldId = $DB->get_field('user_info_field', 'id', ['shortname' => 'usertype'])) {
        $userTypeTeacherValue = 'Instructor';
        $customFieldDefinedTeachers = $DB->get_fieldset_select(
            'user_info_data',
            'userid',
            'fieldid = :fieldid AND data = :usertypeteachervalue',
            ['fieldid' => $userTypeCustomFieldId, 'usertypeteachervalue' => $userTypeTeacherValue]
        );
    }

    //Merge all the arrays and get the unique values.
    $instructorIds = array_unique(array_merge($editingTeacherUsers, $teacherUsers, $scTeacherUsers, $customFieldDefinedTeachers));

    //Filter the suspended and unexisting users, and return an array with the necessary information.
    $instructors = array_filter(array_map(function ($instructorId) {
        $userInfo = core_user::get_user($instructorId, 'id,suspended,firstname,lastname');
        if (!$userInfo || $userInfo->suspended === '1') {
            return null;
        }
        $userInfo->fullname = $userInfo->firstname . ' ' . $userInfo->lastname;
        return $userInfo;
    }, $instructorIds));

    return $instructors;
}

function grupomakro_core_list_instructors_with_disponibility_flag()
{
    global $DB;
    $instructors = list_instructors();
    foreach ($instructors as $instructor) {
        $instructor->hasDisponibility = $DB->record_exists('gmk_teacher_disponibility', ["userid" => $instructor->id]);
    }
    return $instructors;
}

function calculate_disponibility_range($timeRanges)
{

    $ranges = [];

    foreach ($timeRanges as $range) {
        $times = explode(',', $range);
        $start = strtotime($times[0]);
        $end = strtotime($times[1]);

        $merged = false;
        foreach ($ranges as $key => $existing) {
            if ($start >= $existing->st && $end <= $existing->et) {
                // New range is completely contained in an existing range
                $merged = true;
                break;
            } elseif ($start <= $existing->st && $end >= $existing->et) {
                // New range completely contains an existing range
                $existing->st = $start;
                $existing->et = $end;
                $merged = true;
                break;
            } elseif ($start <= $existing->et && $end >= $existing->et) {
                // New range overlaps the end of an existing range
                $existing->et = $end;
                $merged = true;
                break;
            } elseif ($end >= $existing->st && $start <= $existing->st) {
                // New range overlaps the start of an existing range
                $existing->st = $start;
                $merged = true;
                break;
            }
        }

        if (!$merged) {
            $ranges[] = (object)['st' => $start, 'et' => $end];
        }
    }

    $result = [];
    foreach ($ranges as $range) {
        $result[] = (object)['st' => $range->st - strtotime('today'), 'et' => $range->et - strtotime('today')];
    }
    return ($result);
}

function getActivityInfo($moduleId, $sessionId = null)
{

    global $DB;

    //First we get the modules id defined in the modules table, this can vary between moodle installations, so we make sure we hace the correct ids
    $attendanceModuleId = $DB->get_record('modules', array('name' => 'attendance'), '*', MUST_EXIST)->id;
    $bigBlueButtonModuleId = $DB->get_record('modules', array('name' => 'bigbluebuttonbn'), '*', MUST_EXIST)->id;

    //Get the module info
    $moduleInfo = $DB->get_record('course_modules', array('id' => $moduleId), '*', MUST_EXIST);

    if ($moduleInfo->module === $bigBlueButtonModuleId) {

        $activityInfo = $DB->get_record('bigbluebuttonbn', array('id' => $moduleInfo->instance), '*', MUST_EXIST);
        // Prefer the linked attendance session's REAL time over the BBB openingtime. The BBB room
        // opens 10 min before class (openingtime = start - 600s), so using it here made editclass
        // pre-fill the reschedule form with the 10-min-early time instead of the real class start.
        $linkedsess = $DB->get_record_sql(
            "SELECT s.sessdate, s.duration
               FROM {gmk_bbb_attendance_relation} r
               JOIN {attendance_sessions} s ON s.id = r.attendancesessionid
              WHERE (r.bbbmoduleid = :cmid OR r.bbbid = :bbbid) AND r.attendancesessionid > 0
           ORDER BY r.id DESC",
            ['cmid' => (int)$moduleId, 'bbbid' => (int)$moduleInfo->instance],
            IGNORE_MULTIPLE
        );
        if ($linkedsess && !empty($linkedsess->sessdate)) {
            $activityInitTS = (int)$linkedsess->sessdate;
            $activityEndTS = (int)$linkedsess->sessdate + (int)$linkedsess->duration;
        } else {
            $activityInitTS = $activityInfo->openingtime;
            $activityEndTS = $activityInfo->closingtime;
        }
    } else if ($moduleInfo->module === $attendanceModuleId) {
        $sessionInfo = $DB->get_record('attendance_sessions', array('id' => $sessionId), '*', MUST_EXIST);
        $activityInitTS = $sessionInfo->sessdate;
        $activityEndTS = $sessionInfo->sessdate +  $sessionInfo->duration;
    }

    $activityInitDate = date('Y-m-d', $activityInitTS);
    $activityInitTime = date('H:i', $activityInitTS);
    $activityEndTime = date('H:i', $activityEndTS);

    $activityInfo = new stdClass();
    $activityInfo->activityInitDate = $activityInitDate;
    $activityInfo->activityInitTime = $activityInitTime;
    $activityInfo->activityEndTime = $activityEndTime;

    return $activityInfo;
}

function get_institutions($filters = null)
{
    global $DB; // Assuming $DB is a globally accessible database object

    // Retrieve records from the 'gmk_institution' table
    $institutions = $DB->get_records('gmk_institution', $filters);

    // Iterate through each institution
    foreach ($institutions as $institution) {
        // Count the number of contracts associated with the institution

        $institution->contracts = get_institution_contracts(['institutionid' => $institution->id]);
        $institution->numberOfContracts = count($institution->contracts);

        $institution->contractNames = [];
        foreach ($institution->contracts as $contract) {
            $institution->contractNames[] = ['id' => $contract->id, 'contractId' => $contract->contractid];
        }
    }

    // Return the updated array of institution objects
    return array_values($institutions);
}

function get_institution_contracts($filters = null)
{
    global $DB; // Assuming $DB is a globally accessible database object

    // Retrieve records from the 'gmk_institution' table
    $institutionContracts = $DB->get_records('gmk_institution_contract', $filters);


    foreach ($institutionContracts as $institutionContract) {
        $institutionContract->formattedInitDate = date('Y-m-d', $institutionContract->initdate);
        $institutionContract->formattedExpectedEndDate = date('Y-m-d', $institutionContract->expectedenddate);
        $institutionContract->formattedBudget = number_format($institutionContract->budget, 0, '.', '.');
        $institutionContract->formattedBillingCondition = $institutionContract->billingcondition . '%';

        $institutionContract->users = get_contract_users($institutionContract->contractid, ['contractid' => $institutionContract->id]);
        $institutionContract->usersCount = 0;
        foreach ($institutionContract->users as $institutionContractUser) {
            $institutionContract->usersCount += count($institutionContractUser->courses);
        }
    }
    // Return the updated array of institution objects
    return array_values($institutionContracts);
}

function get_contract_users($contractName, $filters = null)
{
    global $DB, $CFG; // Assuming $DB is a globally accessible database object
    $contractUserRecords = $DB->get_records('gmk_contract_user', $filters);
    $contractUsers = [];



    foreach ($contractUserRecords as $contractUserRecord) {
        $contractCourse = $DB->get_record('course', ['id' => $contractUserRecord->courseid]);
        $contractUserRecordInstance = clone $contractUserRecord;
        $contractUserRecordInstance->courseName = $contractCourse->fullname;
        $contractUserRecordInstance->contractName = $contractName;

        if (array_key_exists($contractUserRecord->userid, $contractUsers)) {
            $contractUsers[$contractUserRecord->userid]->contractInstances[] = $contractUserRecordInstance;
            $contractUsers[$contractUserRecord->userid]->courses[] = $contractCourse->fullname;
            continue;
        }
        $contractUserRecord->contractInstances = [$contractUserRecordInstance];
        $userInfo = $DB->get_record('user', ['id' => $contractUserRecord->userid]);
        $contractUserRecord->phone = $userInfo->phone1 ? $userInfo->phone1 : 'Sin definir';
        $contractUserRecord->email = $userInfo->email;
        $contractUserRecord->fullname = $userInfo->firstname . ' ' . $userInfo->lastname;
        $contractUserRecord->avatar = get_user_picture_url($userInfo->id);
        $contractUserRecord->profileUrl = $CFG->wwwroot . '/user/profile.php?id=' . $userInfo->id;
        $contractUserRecord->courses = [$contractCourse->fullname];

        $contractUsers[$contractUserRecord->userid] = $contractUserRecord;
    }
    return array_values($contractUsers);
}

function get_contract_users_by_institution($institutionContracts)
{

    $contractUsers = [];
    foreach ($institutionContracts as $institutionContract) {
        foreach ($institutionContract->users as $institutionContractUser) {
            if (!array_key_exists($institutionContractUser->userid, $contractUsers)) {
                $institutionContractUserInstance = new stdClass();
                $institutionContractUserInstance->userid = $institutionContractUser->userid;
                $institutionContractUserInstance->phone = $institutionContractUser->phone;
                $institutionContractUserInstance->email = $institutionContractUser->email;
                $institutionContractUserInstance->fullname = $institutionContractUser->fullname;
                $institutionContractUserInstance->avatar = $institutionContractUser->avatar;
                $institutionContractUserInstance->profileUrl = $institutionContractUser->profileUrl;
                $institutionContractUserInstance->courses = $institutionContractUser->courses;
                $institutionContractUserInstance->acquiredContracts = 1;
                $institutionContractUserInstance->contracts = [];
                foreach ($institutionContractUser->contractInstances as $contractInstance) {
                    $institutionContractUserInstance->contracts[] = ['id' => $contractInstance->id, 'contractId' => $contractInstance->contractName, 'courseName' => $contractInstance->courseName];
                }
                $contractUsers[$institutionContractUser->userid] = $institutionContractUserInstance;
                continue;
            }
            $contractUsers[$institutionContractUser->userid]->acquiredContracts += 1;
            foreach ($institutionContractUser->contractInstances as $contractInstance) {
                $contractUsers[$institutionContractUser->userid]->contracts[] = ['id' => $contractInstance->id, 'contractId' => $contractInstance->contractName, 'courseName' => $contractInstance->courseName];
            }
            foreach ($institutionContractUser->courses as $institutionContractUserCourse) {
                !in_array($institutionContractUserCourse, $contractUsers[$institutionContractUser->userid]->courses) ?
                    $contractUsers[$institutionContractUser->userid]->courses[] = $institutionContractUserCourse :
                    null;
            }
        }
    }

    foreach ($contractUsers as $contractUser) {
        $contractUser->coursesString = implode(', ', $contractUser->courses);
    }

    return $contractUsers;
}

function get_institution_contract_panel_info($institutionId, $institutionContractFilter = null, $institutionContractUserFilter = null)
{
    $institutionDetailedInfo = new stdClass();
    $institutionDetailedInfo->institutionInfo = get_institutions(['id' => $institutionId])[0];
    $institutionDetailedInfo->contractUsers = get_contract_users_by_institution($institutionDetailedInfo->institutionInfo->contracts);
    $institutionDetailedInfo->institutionInfo->numberOfUsers = count($institutionDetailedInfo->contractUsers);

    if ($institutionContractFilter) {
        $filteredContracts = [];
        foreach ($institutionDetailedInfo->institutionInfo->contracts as $institutionContract) {
            if (stripos($institutionContract->contractid, $institutionContractFilter) !== false) {
                $filteredContracts[] = $institutionContract;
            }
        }
        $institutionDetailedInfo->institutionInfo->contracts = $filteredContracts;
    }

    if ($institutionContractUserFilter) {
        $filteredContractUsers = [];
        foreach ($institutionDetailedInfo->contractUsers as $institutionContractUser) {
            if (stripos($institutionContractUser->fullname, $institutionContractUserFilter) !== false || stripos($institutionContractUser->email, $institutionContractUserFilter) !== false) {
                $filteredContractUsers[] = $institutionContractUser;
            }
        }
        $institutionDetailedInfo->contractUsers = $filteredContractUsers;
    }

    return $institutionDetailedInfo;
}

function check_enrol_link_validity($token)
{
    global $DB;
    $plugin_name = 'local_grupomakro_core';
    $enrolLinkRecord = $DB->get_record('gmk_contract_enrol_link', ['token' => $token]);
    if (!$enrolLinkRecord) {
        throw new Exception(get_string('invalidtoken', $plugin_name));
    } else if (time() > $enrolLinkRecord->expirationdate) {

        throw new Exception(get_string('contractenrollinkexpirated', $plugin_name));
    }

    $enrolLinkRecord->courseName = $DB->get_record('course', ['id' => $enrolLinkRecord->courseid])->fullname;
    $enrolLinkRecord->contractId = $DB->get_record('gmk_institution_contract', ['id' => $enrolLinkRecord->contractid])->contractid;

    return $enrolLinkRecord;
}

function create_contract_user($user)
{
    global $DB, $USER;
    $enrolplugin = enrol_get_plugin('manual');
    $userContractRecordsResult = array();

    $courseIds = explode(',', $user['courseIds']);
    $contractUserRecords = new stdClass();
    $contractUserRecords->failure = array();
    $contractUserRecords->success = array();
    //loop for each course id and try to enrol the user; if so, add the record to the user contract table
    foreach ($courseIds as $courseId) {
        if (!$DB->get_record('course', ['id' => $courseId])) {
            $contractUserRecords->failure[] = ['courseId' => $courseId, 'message' => 'El curso con el id ' . $courseId . ' no existe'];
        }

        $instance = get_manual_enroll($courseId);
        if ($DB->get_record('gmk_contract_user', ['userid' => $user['userId'], 'contractid' => $user['contractId'], 'courseid' => $courseId]) || !$instance) {
            $contractUserRecords->failure[] = ['courseId' => $courseId, 'message' => 'El curso ' . $DB->get_record('course', ['id' => $courseId])->fullname . ' con id ' . $courseId . ' ya esta matriculado para este contrato y este usuario'];
            continue;
        }
        $enrolled = $enrolplugin->enrol_user($instance, $user['userId'], 5);

        $newContractUserRecord = new stdClass();
        $newContractUserRecord->userid = $user['userId'];
        $newContractUserRecord->contractid = $user['contractId'];
        $newContractUserRecord->courseid = $courseId;
        $newContractUserRecord->timecreated = time();
        $newContractUserRecord->timemodified = time();
        $newContractUserRecord->usermodified = $USER->id;

        $newContractUserRecord->id = $DB->insert_record('gmk_contract_user', $newContractUserRecord);
        $contractUserRecords->success[] = ['courseId' => $courseId, 'message' => 'ok'];
    }
    $userContractRecordsResult[$user['userId']] = ['success' => $contractUserRecords->success, 'failure' => $contractUserRecords->failure];
    return $userContractRecordsResult;
}

function create_student_user($user)
{

    $user->mnethostid = 1;
    try {
        $newUserId = user_create_user($user);
        return $newUserId;
    } catch (Exception $e) {
        return $e;
    }
}

function get_classrooms()
{
    global $DB;
    $records = $DB->get_records('gmk_classrooms', ['active' => 1], 'name ASC');
    return array_values(array_map(function ($classroom) {
        return [
            'label'    => $classroom->name . ', Cap: ' . ($classroom->capacity ?? 0),
            'value'    => (int)$classroom->id,
            'capacity' => (int)($classroom->capacity ?? 0),
        ];
    }, $records));
}

/**
 * Whether students may pick schedules and enrol themselves from the LXP.
 *
 * Controlled by the admin setting local_grupomakro_core/enable_student_schedule_selection.
 * When off, enrolment is handled exclusively by the Academic Directorate: the LXP
 * "Selección de Horarios" section receives an empty class list and the enrolment
 * web service refuses every request. Defaults to OFF, including when the setting
 * has never been saved.
 *
 * @return bool True only when an admin has explicitly enabled LXP self-enrolment.
 */
function gmk_student_schedule_selection_enabled(): bool {
    $enabled = get_config('local_grupomakro_core', 'enable_student_schedule_selection');
    // Never configured yet => stay OFF. The flag ships disabled on purpose, so a
    // missing row must not silently hand enrolment back to the students.
    if ($enabled === false || $enabled === null || $enabled === '') {
        return false;
    }
    return (bool)(int)$enabled;
}

function student_get_active_classes($userId, $courseId = null)
{
    global $DB;
    $courseCustomFieldHandler = core_course\customfield\course_handler::create();
    $user = $DB->get_record('user', array('id' => $userId), '*', MUST_EXIST);
    profile_load_data($user);
    $userDayFilter = $user->profile_field_gmkjourney;

    $userLearningPlans = $DB->get_records('local_learning_users', array('userid' => $userId));
    $activeClasses = array();
    $activeClasses['userDayFilter'] = $userDayFilter;

    // TODO: Retrieve the final enrolment day from the academic calendar
    $finalEnrolmentDate = new DateTime();
    $finalEnrolmentDate = $finalEnrolmentDate->add(new DateInterval('P7D'));
    $finalEnrolmentDate = $finalEnrolmentDate->format('Y-m-d H:i:s');
    $activeClasses['finalEnrolmentDate'] = $finalEnrolmentDate;

    foreach ($userLearningPlans as $userLearningPlan) {
        $courseFilter = [
            'learningplanid' => $userLearningPlan->learningplanid,
            'userid' => (int)$userId,
        ];
        $courseId ? $courseFilter['courseid'] = $courseId : null;

        // BUGFIX 2026-08: previously the query omitted userid and pulled progress
        // rows from every student in the plan. We now scope to the current user.
        $learningPlanUserCourses = $DB->get_records('gmk_course_progre', $courseFilter);
        $learningPlanUserCoursesIndexed = [];
        foreach ($learningPlanUserCourses as $learningPlanUserCourse) {
            // Use the course ID as the index for the new array
            $learningPlanUserCourse->prerequisites = json_decode($learningPlanUserCourse->prerequisites);
            $learningPlanUserCoursesIndexed[$learningPlanUserCourse->courseid] = $learningPlanUserCourse;
        }
        $learningPlanUserCourses = $learningPlanUserCoursesIndexed;

        // Initialize an array to store failed prerequisites
        $neededCourses  = [];

        // Iterate over each course in the learning plan
        foreach ($learningPlanUserCourses as $courseId => $course) {
            // Check if the course belongs to the current period
            if ($course->periodid != $userLearningPlan->currentperiodid) {
                continue;
            }
            // Check the status of prerequisites
            $neededCourses = $neededCourses + checkPrerequisites($course, $learningPlanUserCourses);
        }
        // print_object($neededCourses);
        foreach ($neededCourses as $neededCourse) {
            $classFilter = ['corecourseid' => $neededCourse->courseid, 'approved' => '0', 'closed' => '0'];

            $courseCustomFields = $courseCustomFieldHandler->get_instance_data($neededCourse->courseid);
            $tc = 0;
            foreach ($courseCustomFields as $customField) {
                if ($customField->get_field()->get('shortname') === 'tc') {
                    $tc = $customField->get_value();
                }
            }
            if ((int)$tc === 0) {
                $classFilter['learningplanid'] = (int)$userLearningPlan->learningplanid;
            }
            $courseActiveClasses = list_classes($classFilter);

            foreach ($courseActiveClasses as $courseActiveClass) {
                $activeSchedule = construct_active_schedule_object($courseActiveClass, $userId);
                // print_object($activeSchedule);
                // die;
                if (!array_key_exists($neededCourse->courseid, $activeClasses['classes'])) {
                    $activeClasses['classes'][$neededCourse->courseid]["id"] = $neededCourse->courseid;
                    $activeClasses['classes'][$neededCourse->courseid]["name"] = $courseActiveClass->course->fullname;
                    $activeClasses['classes'][$neededCourse->courseid]["schedules"] = [$activeSchedule->classId => $activeSchedule];
                    $activeClasses['classes'][$neededCourse->courseid]["selected"] ?  null : $activeClasses['classes'][$neededCourse->courseid]["selected"] = $activeSchedule->selected;
                    continue;
                }
                $activeClasses['classes'][$neededCourse->courseid]["schedules"][$activeSchedule->classId] = $activeSchedule;
                $activeClasses['classes'][$neededCourse->courseid]["selected"] ?  null : $activeClasses['classes'][$neededCourse->courseid]["selected"] = $activeSchedule->selected;
            }
        }
    };
    return $activeClasses;
}

function checkPrerequisites($course, $learningPlanUserCourses)
{

    $neededCourses = [];
    $failedPrerequisites = [];

    foreach ($course->prerequisites as $prerequisite) {

        $prerequisiteCourseId = $prerequisite->id;
        if (!isset($learningPlanUserCourses[$prerequisiteCourseId])) {
            continue;
        }

        $prerequisiteCourse = $learningPlanUserCourses[$prerequisiteCourseId];

        if ($prerequisiteCourse->status == 4) {
            continue;
        }
        // Prerequisite not completed, recursively check its prerequisites
        $nestedFailedPrerequisites = checkPrerequisites($prerequisiteCourse, $learningPlanUserCourses);
        $failedPrerequisites = $failedPrerequisites + $nestedFailedPrerequisites;

        $courseInSamePeriod = true;
        foreach ($failedPrerequisites as $failedPrerequisite) {
            if ($failedPrerequisite->periodid !== $course->periodid) {
                $courseInSamePeriod = false;
            }
        }
        if ($courseInSamePeriod) {
            $failedPrerequisites = $failedPrerequisites + [$course->courseid => $course];
        }
    }
    $neededCourses = empty($failedPrerequisites) ? [$course->courseid => $course] : $failedPrerequisites;
    return $neededCourses;
}

function construct_active_schedule_object($class, $userId)
{

    global $DB;

    $learningPlanActiveSchedule = new stdClass();
    $learningPlanActiveSchedule->days = "";
    foreach ($class->selectedDaysES as $index => $classDay) {
        $learningPlanActiveSchedule->days .=  $classDay . ($index === count($class->selectedDaysES) - 1 ? "" : " - ");
    }
    $learningPlanActiveSchedule->start = $class->inithourformatted;
    $learningPlanActiveSchedule->end = $class->endhourformatted;
    $learningPlanActiveSchedule->instructor = $class->instructorName;
    $learningPlanActiveSchedule->type = $class->typelabel;
    $learningPlanActiveSchedule->groupId = $class->groupid;
    $learningPlanActiveSchedule->classId = $class->id;
    $learningPlanActiveSchedule->selected = !!$DB->get_record('gmk_class_pre_registration', ['classid' => $class->id, 'userid' => $userId]);;
    $learningPlanActiveSchedule->inQueue = !!$DB->get_record('gmk_class_queue', ['classid' => $class->id, 'userid' => $userId]);;
    $learningPlanActiveSchedule->available = $class->available;
    $learningPlanActiveSchedule->preRegisteredStudents = $class->preRegisteredStudents;
    $learningPlanActiveSchedule->queuedStudents = $class->queuedStudents;
    $learningPlanActiveSchedule->classFull = $class->classFull;
    $learningPlanActiveSchedule->daysFilters = $class->daysFilters;
    return $learningPlanActiveSchedule;
}

//Util functions------------------------------------------------------------------------------------------------------------------------------

function convert_time_range_to_timestamp_range($timeRange)
{
    $rangeInitHour = intval(substr($timeRange[0], 0, 2));
    $rangeInitMinutes = substr($timeRange[0], 3, 2);
    $rangeEndHour = intval(substr($timeRange[1], 0, 2));
    $rangeEndMinutes = substr($timeRange[1], 3, 2);
    $rangeInitTimeTS = $rangeInitHour * 3600 + $rangeInitMinutes * 60;
    $rangeEndTimeTS = $rangeEndHour * 3600 + $rangeEndMinutes * 60;

    return array("initTS" => $rangeInitTimeTS, "endTS" => $rangeEndTimeTS);
}

/**
 * Convert time ranges from input format to formatted time ranges.
 *
 * @param string $ranges_json The time ranges in JSON format.
 * @return array The time ranges as an array of formatted time ranges.
 */
function convert_timestamp_ranges_to_time_ranges($timestampRanges)
{
    // Parse the input as a JSON array
    $timestampRanges = json_decode($timestampRanges, true);

    $timeRanges = array();
    foreach ($timestampRanges as $range) {
        // Convert start and end times to DateTime objects
        $start = new DateTime('midnight');
        $start->add(new DateInterval('PT' . $range['st'] . 'S'));

        $end = new DateTime('midnight');
        $end->add(new DateInterval('PT' . $range['et'] . 'S'));

        // Format the start and end times as strings
        $startStr = $start->format('H:i');
        $endStr = $end->format('H:i');

        // Add the formatted time range to the result array
        $timeRanges[] = "$startStr, $endStr";
    }
    // Return the result array
    return $timeRanges;
}

/**
 * Get the URL for the user picture.
 *
 * @param int $userid The ID of the user.
 * @param int $size The size of the picture (in pixels).
 * @return string The URL of the user picture.
 */
function get_user_picture_url($userid, $size = 100)
{
    global $DB;
    try {
        $user = $DB->get_record('user', array('id' => $userid));
        if (!$user) {
            return '';
        }
        $context = \context_user::instance($user->id);
        $url = \moodle_url::make_pluginfile_url(
            $context->id,
            'user',
            'icon',
            null,
            null,
            null,
            $size
        );
        return $url->out();
    } catch (Exception $error) {
        return null;
    }
}

function get_learning_plan_image($learningPlanId)
{

    $fs = get_file_storage();
    $context = context_system::instance();
    $files = $fs->get_area_files($context->id, 'local_sc_learningplans', 'learningplan_image', $learningPlanId);
    $urlimg = '';
    foreach ($files as $file) {
        $imageurl = \moodle_url::make_pluginfile_url(
            $file->get_contextid(),
            $file->get_component(),
            $file->get_filearea(),
            $file->get_itemid(),
            $file->get_filepath(),
            $file->get_filename(),
            false
        );
        $urlimg = $imageurl->out(false);
    }
    return $urlimg;
}

function get_logged_user_token()
{
    global $DB;
    $service = $DB->get_record('external_services', array('shortname' => 'moodle_mobile_app', 'enabled' => 1));
    return json_encode(external_generate_token_for_current_user($service)->token);
}

function get_theme_token()
{
    global $DB, $USER;

    $themeExternalService = $DB->get_record('external_services', array('shortname' => 'Settings_Theme', 'enabled' => 1));
    if (!$themeExternalService) {
        return json_encode('');
    }

    $context = context_system::instance();
    $isAdmin = is_siteadmin() || has_capability('moodle/site:config', $context);

    // Ensure the user is in the authorized users list when the service restricts access.
    if (!empty($themeExternalService->restrictedusers) && $isAdmin) {
        $authorized = $DB->record_exists('external_services_users', array(
            'externalserviceid' => (int)$themeExternalService->id,
            'userid'            => (int)$USER->id,
        ));
        if (!$authorized) {
            $record = new stdClass();
            $record->externalserviceid = (int)$themeExternalService->id;
            $record->userid            = (int)$USER->id;
            $record->iprestriction     = null;
            $record->validuntil        = 0;
            $record->timecreated       = time();
            $DB->insert_record('external_services_users', $record);
        }
    }

    // Try the standard token generation (requires moodle/webservice:createtoken capability).
    try {
        return json_encode(external_generate_token_for_current_user($themeExternalService)->token);
    } catch (moodle_exception $e) {
        // Fallback only for admins lacking moodle/webservice:createtoken.
        if (!$isAdmin) {
            throw $e;
        }
    }

    // Admin fallback: reuse existing token or create one directly (bypasses capability check).
    $existingToken = $DB->get_record('external_tokens', array(
        'userid'            => (int)$USER->id,
        'externalserviceid' => (int)$themeExternalService->id,
        'tokentype'         => EXTERNAL_TOKEN_PERMANENT,
    ), 'token', IGNORE_MULTIPLE);

    if ($existingToken) {
        return json_encode($existingToken->token);
    }

    $token = external_generate_token(
        EXTERNAL_TOKEN_PERMANENT,
        $themeExternalService,
        (int)$USER->id,
        $context,
        0,
        ''
    );
    return json_encode($token);
}

function gmk_fix_mojibake_text($string)
{
    $string = (string)$string;
    if ($string === '') {
        return $string;
    }

    // Attempt to recover UTF-8 text that was interpreted as latin1/cp1252
    // (e.g., "MiÃ©rcoles" => "Miércoles", "SÃ¡bado" => "Sábado").
    for ($i = 0; $i < 2; $i++) {
        if (strpos($string, 'Ã') === false && strpos($string, 'Â') === false) {
            break;
        }
        $candidate = @mb_convert_encoding($string, 'ISO-8859-1', 'UTF-8');
        if (!is_string($candidate) || $candidate === '' || $candidate === $string) {
            break;
        }
        $string = $candidate;
    }

    // Remove residual artifacts.
    $string = str_replace("\xC2\xA0", ' ', $string); // NBSP.
    $string = str_replace('Â', '', $string);

    return $string;
}

function containsSubstringIgnoringCaseAndTildes($needle, $haystack)
{
    $needle = gmk_fix_mojibake_text($needle);
    $haystack = gmk_fix_mojibake_text($haystack);

    // Convert both strings to lowercase
    $needle = mb_strtolower($needle, 'UTF-8');
    $haystack = mb_strtolower($haystack, 'UTF-8');

    $transliterator = Transliterator::create('NFD;[:Nonspacing Mark:] Remove;NFC');

    // Remove diacritic marks (tildes).
    if ($transliterator) {
        $needle = $transliterator->transliterate($needle);
        $haystack = $transliterator->transliterate($haystack);
    }

    // Use strpos to check if $needle is in $haystack
    return strpos($haystack, $needle) !== false;
}

function cleanString($string)
{
    $string = gmk_fix_mojibake_text($string);
    $string = trim((string)$string);
    $string = mb_strtolower($string, 'UTF-8');

    $transliterator = Transliterator::create('NFD;[:Nonspacing Mark:] Remove;NFC');

    if ($transliterator) {
        $string = $transliterator->transliterate($string);
    }

    return $string;
}

function updateTimeByMinutes($timeString, $minutesToAdd = 1)
{
    list($hour, $minute) = explode(":", $timeString);

    // Convert hour and minute to integers
    $hour = intval($hour);
    $minute = intval($minute);

    // Check if we should add or subtract minutes
    if ($minutesToAdd >= 0) {
        $minute += $minutesToAdd;
    } else {
        $minute -= abs($minutesToAdd);
    }

    // Handle overflow and underflow
    while ($minute < 0) {
        $hour -= 1;
        $minute += 60;
    }

    while ($minute > 59) {
        $hour += 1;
        $minute -= 60;
    }

    // Format the updated time back into "HH:MM"
    $updatedTime = sprintf("%02d:%02d", $hour, $minute);

    return $updatedTime;
}

function check_if_time_range_is_contained($rangeArray, $inputRange)
{
    $rangeContained = false;
    foreach ($rangeArray as $key => $range) {
        if ($range->st <= $inputRange->st && $inputRange->et <= $range->et) {
            // input range is fully contained within the current range
            $rangeContained = true;
            break;
        }
    }
    return $rangeContained;
}

function substract_timerange_from_teacher_disponibility($rangeArray, $inputRange)
{
    if (!is_array($rangeArray)) {
        $rangeArray = array_values((array) $rangeArray);
    }
    foreach ($rangeArray as $rangeIndex => $range) {
        if ($range->st <= $inputRange->st && $inputRange->et <= $range->et) {
            // input range is fully contained within the current range
            if ($range->st == $inputRange->st && $range->et == $inputRange->et) {
                // input range is identical to current range, so remove it completely
                unset($rangeArray[$rangeIndex]);
            } else {
                // input range is within current range, so split it
                $newRange1 = new stdClass();
                $newRange1->st = $range->st;
                $newRange1->et = $inputRange->st; // - 1;

                $newRange2 = new stdClass();
                $newRange2->st = $inputRange->et; // + 1;
                $newRange2->et = $range->et;

                // remove the current range from the range array and add the two new ranges
                unset($rangeArray[$rangeIndex]);

                // if the input range is not completely contained in the beginning of the current range
                if ($newRange1->et > $newRange1->st) {
                    $rangeArray[] = $newRange1;
                }

                // if the input range is not completely contained in the end of the current range
                if ($newRange2->et > $newRange2->st) {
                    $rangeArray[] = $newRange2;
                }
            }
            return $rangeArray;
        }
    }
    return $rangeArray;
}

/**
 * Get instance of manual enrol
 *
 * @param int $courseid
 * @return stdClass instance
 */
function get_manual_enroll($courseid)
{
    $instances = enrol_get_instances($courseid, true);
    foreach ($instances as $instance) {
        if ($instance->enrol = 'manual') {
            return $instance;
        }
    }
    return false;
}

/**
 * Check if a class is closed.
 *
 * @param int $classId The class ID.
 * @return bool True if closed, false otherwise.
 */
function is_class_closed($classId) {
    global $DB;
    return (bool) $DB->get_field('gmk_class', 'closed', ['id' => $classId]);
}

/**
 * Toggle the lock status of the grade category associated with a class.
 *
 * Locking covers the category total AND every activity in it, so nobody can change
 * a grade of a closed class; reopening the class unlocks all of it again.
 *
 * Moodle refuses to lock an item whose final grades are not computed yet
 * (needsupdate=1) and says so only through the return value, which this function
 * used to ignore: classes in a course with a pending gradebook recalculation were
 * closed with their gradebook open. The course is now regraded first and the
 * result is checked.
 *
 * @param int $classId The class ID.
 * @param bool $locked True to lock, false to unlock.
 * @return bool true when the category and all its items ended in the requested state
 *              (also true when the class has no grade category: nothing to lock).
 */
function toggle_class_grade_lock($classId, $locked) {
    global $DB;

    $class = $DB->get_record('gmk_class', ['id' => $classId]);
    if (!$class || empty($class->gradecategoryid)) {
        return true;
    }

    require_once($GLOBALS['CFG']->libdir . '/gradelib.php');

    $grade_category = \grade_category::fetch(['id' => $class->gradecategoryid, 'courseid' => $class->corecourseid]);
    if (!$grade_category) {
        return true;
    }

    if ($locked && $DB->record_exists_select('grade_items', 'courseid = ? AND needsupdate = 1',
            [(int)$class->corecourseid])) {
        try {
            // grade_regrade_final_grades() returns early when the course total is not
            // flagged, leaving a flagged activity (seen with attendance items) stuck.
            $courseitem = \grade_item::fetch_course_item((int)$class->corecourseid);
            if ($courseitem && !$courseitem->needsupdate) {
                $courseitem->force_regrading();
            }
            grade_regrade_final_grades((int)$class->corecourseid);
        } catch (\Throwable $e) {
            gmk_log("toggle_class_grade_lock: regrade of course {$class->corecourseid} failed: " . $e->getMessage());
        }
    }

    // The category item plus every child item. Item level only, no cascade to the
    // individual grades: an item carries a grade row for every user enrolled in the
    // course (not only this class), so cascading meant hundreds of thousands of
    // writes, and a locked item already makes all its grades read-only
    // (grade_grade::is_locked() checks the item).
    $grade_category->load_grade_item();
    $items = \grade_item::fetch_all(['categoryid' => $grade_category->id]) ?: [];
    $items[] = $grade_category->grade_item;
    foreach ($items as $gi) {
        if ((bool)$gi->locked !== (bool)$locked) {
            $gi->set_locked($locked, false, true);
        }
    }

    // Verify: Moodle can refuse silently (see above).
    $catitem = $DB->get_record('grade_items',
        ['iteminstance' => $grade_category->id, 'itemtype' => 'category'], 'id, locked');
    $wrong = $DB->count_records_select('grade_items',
        'categoryid = ? AND ' . ($locked ? 'locked = 0' : 'locked > 0'), [$grade_category->id]);
    $ok = $catitem && ($locked ? (int)$catitem->locked > 0 : (int)$catitem->locked === 0) && $wrong === 0;
    if (!$ok) {
        gmk_log("toggle_class_grade_lock: class $classId could not be " . ($locked ? 'locked' : 'unlocked')
            . " ($wrong items left in the other state)");
    }
    return $ok;
}

/**
 * Close (or reopen) the quizzes of a class together with the class.
 *
 * Locking the gradebook (toggle_class_grade_lock) is what keeps students from
 * handing in assignments once a class is closed: mod_assign refuses a submission
 * when the student's grade is locked. mod_quiz does not look at the gradebook, so
 * a quiz with no closing date, or one that closes later, still accepted attempts
 * after the class was closed. On close, every quiz of the class (and every user or
 * group override) that is still open gets its closing time set to now; the original
 * values are kept in the plugin config so reopening the class puts them back.
 *
 * @param int  $classId
 * @param bool $closed true when the class is being closed, false when reopened.
 * @return int Number of quizzes changed.
 */
function gmk_set_class_quizzes_closed(int $classId, bool $closed): int {
    global $DB, $CFG;
    $class = $DB->get_record('gmk_class', ['id' => $classId], 'id, gradecategoryid, corecourseid');
    if (!$class || empty($class->gradecategoryid)) {
        return 0;
    }
    $quizids = $DB->get_fieldset_sql(
        "SELECT gi.iteminstance FROM {grade_items} gi
          WHERE gi.categoryid = ? AND gi.itemtype = 'mod' AND gi.itemmodule = 'quiz'",
        [(int)$class->gradecategoryid]);
    if (!$quizids) {
        return 0;
    }
    require_once($CFG->dirroot . '/mod/quiz/lib.php');
    $saved = json_decode((string)get_config('local_grupomakro_core', 'quiz_timeclose_before_close'), true);
    $saved = is_array($saved) ? $saved : [];
    $now = time();
    $changed = 0;
    foreach ($quizids as $qid) {
        $qid = (int)$qid;
        $quiz = $DB->get_record('quiz', ['id' => $qid], 'id, timeclose');
        if (!$quiz) {
            continue;
        }
        $touched = false;
        if ($closed) {
            // Keep the first original seen: a second close must not overwrite it with "now".
            $entry = $saved[$qid] ?? ['timeclose' => (int)$quiz->timeclose, 'overrides' => []];
            if ((int)$quiz->timeclose === 0 || (int)$quiz->timeclose > $now) {
                $DB->set_field('quiz', 'timeclose', $now, ['id' => $qid]);
                $touched = true;
            }
            foreach ($DB->get_records_select('quiz_overrides', 'quiz = ? AND timeclose > ?',
                    [$qid, $now], '', 'id, timeclose') as $ov) {
                if (!array_key_exists((string)$ov->id, $entry['overrides'])) {
                    $entry['overrides'][(string)$ov->id] = (int)$ov->timeclose;
                }
                $DB->set_field('quiz_overrides', 'timeclose', $now, ['id' => $ov->id]);
                $touched = true;
            }
            if ($touched) {
                $saved[$qid] = $entry;
            }
        } else {
            if (!isset($saved[$qid])) {
                continue;
            }
            $entry = $saved[$qid];
            $DB->set_field('quiz', 'timeclose', (int)$entry['timeclose'], ['id' => $qid]);
            foreach ((array)$entry['overrides'] as $oid => $tc) {
                if ($DB->record_exists('quiz_overrides', ['id' => (int)$oid])) {
                    $DB->set_field('quiz_overrides', 'timeclose', (int)$tc, ['id' => (int)$oid]);
                }
            }
            unset($saved[$qid]);
            $touched = true;
        }
        if ($touched) {
            $changed++;
            try {
                quiz_update_events($DB->get_record('quiz', ['id' => $qid]));
            } catch (\Throwable $e) {
                gmk_log("gmk_set_class_quizzes_closed: calendar events of quiz $qid not updated: " . $e->getMessage());
            }
        }
    }
    set_config('quiz_timeclose_before_close', json_encode($saved), 'local_grupomakro_core');
    if ($changed) {
        rebuild_course_cache((int)$class->corecourseid, true);
        gmk_log("gmk_set_class_quizzes_closed: class $classId " . ($closed ? 'closed' : 'reopened') . " $changed quiz(zes)");
    }
    return $changed;
}

/**
 * Counts past attendance sessions where at least one student in the group has no log entry.
 * More accurate than automarkcompleted < 2, which produces false positives for manual attendance.
 */
/**
 * @param int $classId  When > 0, only students with gmk_course_progre.classid = $classId
 *                      are considered. This excludes ghost group members (module students
 *                      added for section visibility, or students from other classes).
 */
/**
 * Queue a re-sync of the stored grade (gmk_course_progre) of every student of
 * a class. Used when attendance sessions are deleted: their logs vanish without
 * leaving a changed row, so the incremental attendance sync cannot see them.
 * The class is noted in the plugin config and picked up by the
 * sync_grades_after_attendance task (every 10 minutes), which does not depend on
 * the ad hoc queue.
 *
 * @param int $classid
 */
function gmk_queue_class_grade_sync(int $classid): void {
    if ($classid <= 0) {
        return;
    }
    try {
        $pending = array_filter(array_map('intval',
            explode(',', (string)get_config('local_grupomakro_core', 'grade_sync_pending_classes'))));
        $pending[] = $classid;
        set_config('grade_sync_pending_classes', implode(',', array_unique($pending)), 'local_grupomakro_core');
    } catch (\Throwable $e) {
        gmk_log('WARN: gmk_queue_class_grade_sync failed for class ' . $classid . ': ' . $e->getMessage());
    }
}

function gmk_count_pending_attendance_sessions(int $attendanceId, int $groupId, int $before, int $classId = 0): int {
    global $DB;
    if ($attendanceId <= 0 || $groupId <= 0) {
        return 0;
    }

    // When classId is provided, restrict to students enrolled (any status) in that class.
    $classFilter = $classId > 0
        ? "AND EXISTS (SELECT 1 FROM {gmk_course_progre} gcp2
                        WHERE gcp2.userid = gm.userid AND gcp2.classid = :classid1)"
        : '';

    $params = ['attid' => $attendanceId, 'now' => $before, 'gid' => $groupId];
    if ($classId > 0) {
        $params['classid1'] = $classId;
    }

    return (int)$DB->count_records_sql(
        "SELECT COUNT(s.id)
           FROM {attendance_sessions} s
          WHERE s.attendanceid = :attid
            AND COALESCE(s.is_revalida, 0) = 0
            AND s.sessdate + s.duration < :now
            AND s.lasttaken > 0
            AND EXISTS (
                SELECT 1 FROM {groups_members} gm
                 WHERE gm.groupid = :gid
                   $classFilter
                   AND NOT EXISTS (
                       SELECT 1 FROM {attendance_log} al
                        WHERE al.sessionid = s.id AND al.studentid = gm.userid
                   )
            )",
        $params
    );
}

/**
 * Inserts absent (setunmarked) logs for every student in $groupId who has no
 * attendance_log entry in past sessions of $attendanceId that were actually
 * started (lasttaken > 0). Sessions never started by a teacher are left
 * untouched — they should remain without attendance records.
 * Called automatically during class closure so unrecorded sessions don't block the close.
 *
 * @param int $attendanceId  attendance.id (not course_modules.id)
 * @param int $groupId       Moodle group id of the class
 * @param int $before        Unix timestamp; only sessions ending before this are processed
 * @param int $classId       When > 0, only process students enrolled in this gmk_class.id
 * @return int               Number of absent logs inserted
 */
function gmk_mark_pending_sessions_as_absent(int $attendanceId, int $groupId, int $before, int $classId = 0): int {
    global $DB;
    if ($attendanceId <= 0 || $groupId <= 0) {
        return 0;
    }

    // Resolve the absent status: prefer setunmarked=1, fall back to lowest grade.
    $absentStatus = $DB->get_record_select(
        'attendance_statuses',
        'attendanceid = :aid AND setunmarked = 1 AND deleted = 0',
        ['aid' => $attendanceId],
        'id, setnumber'
    );
    if (!$absentStatus) {
        $absentStatus = $DB->get_record_sql(
            "SELECT id, setnumber FROM {attendance_statuses}
              WHERE attendanceid = :aid AND deleted = 0
              ORDER BY grade ASC, id ASC
              LIMIT 1",
            ['aid' => $attendanceId]
        );
    }
    if (!$absentStatus) {
        return 0;
    }

    $setnumber    = (int)($absentStatus->setnumber ?? 0);
    $statusIds    = $DB->get_fieldset_select(
        'attendance_statuses',
        'id',
        'attendanceid = :aid AND deleted = 0 AND setnumber = :sn',
        ['aid' => $attendanceId, 'sn' => $setnumber]
    );
    $statussetStr = implode(',', $statusIds);

    // Restrict to enrolled students when classId is provided.
    $classFilter2 = $classId > 0
        ? "AND EXISTS (SELECT 1 FROM {gmk_course_progre} gcp2
                        WHERE gcp2.userid = gm.userid AND gcp2.classid = :classid2)"
        : '';
    $classFilter3 = $classId > 0
        ? "AND EXISTS (SELECT 1 FROM {gmk_course_progre} gcp3
                        WHERE gcp3.userid = gm.userid AND gcp3.classid = :classid3)"
        : '';

    $sessParams = ['attid' => $attendanceId, 'now' => $before, 'gid' => $groupId];
    if ($classId > 0) {
        $sessParams['classid2'] = $classId;
    }

    // Past sessions with at least one unrecorded enrolled student.
    $pendingSessions = $DB->get_records_sql(
        "SELECT s.id
           FROM {attendance_sessions} s
          WHERE s.attendanceid = :attid
            AND COALESCE(s.is_revalida, 0) = 0
            AND s.sessdate + s.duration < :now
            AND s.lasttaken > 0
            AND EXISTS (
                SELECT 1 FROM {groups_members} gm
                 WHERE gm.groupid = :gid
                   $classFilter2
                   AND NOT EXISTS (
                       SELECT 1 FROM {attendance_log} al
                        WHERE al.sessionid = s.id AND al.studentid = gm.userid
                   )
            )",
        $sessParams
    );

    if (empty($pendingSessions)) {
        return 0;
    }

    $inserted = 0;
    $now = time();
    foreach ($pendingSessions as $sess) {
        $unrecordedParams = ['gid' => $groupId, 'sid' => (int)$sess->id];
        if ($classId > 0) {
            $unrecordedParams['classid3'] = $classId;
        }
        $unrecorded = $DB->get_records_sql(
            "SELECT gm.userid
               FROM {groups_members} gm
              WHERE gm.groupid = :gid
                $classFilter3
                AND NOT EXISTS (
                    SELECT 1 FROM {attendance_log} al
                     WHERE al.sessionid = :sid AND al.studentid = gm.userid
                )",
            $unrecordedParams
        );
        if (empty($unrecorded)) {
            continue;
        }
        $logs = [];
        foreach ($unrecorded as $row) {
            $log            = new \stdClass();
            $log->sessionid = (int)$sess->id;
            $log->studentid = (int)$row->userid;
            $log->statusid  = (int)$absentStatus->id;
            $log->statusset = $statussetStr;
            $log->timetaken = $now;
            $log->takenby   = 0;
            $log->remarks   = '';
            $logs[]         = $log;
        }
        $DB->insert_records('attendance_log', $logs);
        $inserted += count($logs);
    }
    return $inserted;
}

/**
 * Computes the real weighted class grade for a student (0-100 scale).
 *
 * Navigates course_modules in the class section directly (no get_fast_modinfo).
 * Attendance grade is computed from session logs (not from grade_grades, which is always 100%
 * for absent students). All other items use grade_grades.finalgrade / grademax * 100.
 * Items with no grade count as 0 in the weighted average (correct for period closure).
 *
 * Returns null if there are no gradable items in the section or none have grades.
 */
/**
 * Batch-computes weighted grades for multiple students in a class.
 *
 * Uses log-based attendance (same as get_student_gradebook.php) instead of
 * grade_grades for attendance items. Moodle's grade_grades for attendance can
 * be stale or wrong (absent students without a log entry retain their old grade,
 * so grade_regrade_final_grades() would produce incorrect high values for them).
 *
 * @param int   $classId  gmk_class.id
 * @param int[] $userIds  User IDs to compute grades for
 * @return float[]        Map of userId => grade 0-100; absent from result = no grade
 */
function gmk_batch_weighted_grades(int $classId, array $userIds): array {
    global $DB;
    if (empty($userIds)) {
        return [];
    }

    $class = $DB->get_record('gmk_class', ['id' => $classId],
        'id, corecourseid, gradecategoryid');
    if (!$class || empty($class->gradecategoryid) || empty($class->corecourseid)) {
        return [];
    }

    $catId = (int)$class->gradecategoryid;

    // Aggregation method of the grade category.
    $cagg = (int)($DB->get_field('grade_categories', 'aggregation', ['id' => $catId]) ?? 13);

    // All gradable items in this category.
    $gitems = $DB->get_records_sql(
        "SELECT gi.id, gi.itemmodule, gi.iteminstance, gi.grademax,
                gi.aggregationcoef, gi.aggregationcoef2
           FROM {grade_items} gi
          WHERE gi.categoryid = :cat
            AND gi.itemtype IN ('mod', 'manual')
            AND gi.grademax > 0",
        ['cat' => $catId]
    );
    if (empty($gitems)) {
        return [];
    }

    // Weight per item (same normalisation as get_student_gradebook.php).
    $rawWeightSum = 0.0;
    if ($cagg === 10 || $cagg === 2) {
        foreach ($gitems as $gi) {
            $rawWeightSum += (float)$gi->aggregationcoef;
        }
    }
    $weightPctById = [];
    foreach ($gitems as $gi) {
        $gid = (int)$gi->id;
        if ($cagg === 10 || $cagg === 2) {
            // Weighted mean with every weight at 0 (many migrated classes): equal weights, a simple mean of the items
            // (Ramiro, 16-dic-2026: migrated groups close with Moodle's final grade).
            $weightPctById[$gid] = $rawWeightSum > 0
                ? ((float)$gi->aggregationcoef / $rawWeightSum) * 100
                : 100.0 / count($gitems);
        } else {
            $weightPctById[$gid] = (float)$gi->aggregationcoef2 * 100;
        }
    }

    // Batch-read grade_grades for all items × all users.
    $itemIds = array_map('intval', array_keys((array)$gitems));
    list($itemInSql, $itemInParams) = $DB->get_in_or_equal($itemIds, SQL_PARAMS_NAMED, 'bgii');
    list($userInSql, $userInParams) = $DB->get_in_or_equal($userIds, SQL_PARAMS_NAMED, 'buid');

    $gradeByUserItem = []; // [userid][itemid] = finalgrade
    // NOTE: gg.id must be the first column so get_records_sql keys by a UNIQUE value.
    // Keying by userid (non-unique: one row per item) silently collapses each student
    // to a single item, producing grossly wrong weighted totals.
    foreach ($DB->get_records_sql(
        "SELECT gg.id, gg.userid, gg.itemid, gg.finalgrade
           FROM {grade_grades} gg
          WHERE gg.itemid $itemInSql AND gg.userid $userInSql AND gg.finalgrade IS NOT NULL",
        $itemInParams + $userInParams
    ) as $gg) {
        $gradeByUserItem[(int)$gg->userid][(int)$gg->itemid] = (float)$gg->finalgrade;
    }

    // Override attendance grades with log-based calculation.
    $attNow = time();
    foreach ($gitems as $gi) {
        if (($gi->itemmodule ?? '') !== 'attendance') {
            continue;
        }
        $attid = (int)$gi->iteminstance;
        $gmax  = (float)$gi->grademax;
        if ($attid <= 0 || $gmax <= 0) {
            continue;
        }

        $attTotal = (int)$DB->count_records_sql(
            "SELECT COUNT(s.id)
               FROM {attendance_sessions} s
              WHERE s.attendanceid = :attid
                AND COALESCE(s.is_revalida, 0) = 0
                AND s.sessdate + s.duration < :now
                AND (EXISTS (SELECT 1 FROM {attendance_log} l WHERE l.sessionid = s.id)
                     OR COALESCE(s.lasttaken, 0) > 0)",
            ['attid' => $attid, 'now' => $attNow]
        );
        if ($attTotal <= 0) {
            continue;
        }

        $presentRows = $DB->get_records_sql(
            "SELECT al.studentid,
                    COUNT(DISTINCT CASE WHEN ast.grade > 0 THEN s.id END) AS present
               FROM {attendance_sessions} s
               JOIN {attendance_log} al
                    ON al.sessionid = s.id AND al.studentid $userInSql
               LEFT JOIN {attendance_statuses} ast ON ast.id = al.statusid
               WHERE s.attendanceid = :batt
                 AND COALESCE(s.is_revalida, 0) = 0
                 AND s.sessdate + s.duration < :bnow
                 AND (EXISTS (SELECT 1 FROM {attendance_log} l2 WHERE l2.sessionid = s.id)
                      OR COALESCE(s.lasttaken, 0) > 0)
            GROUP BY al.studentid",
            array_merge($userInParams, ['batt' => $attid, 'bnow' => $attNow])
        );

        $giId = (int)$gi->id;
        // "N retrasos = una falta": se descuentan del recuento de presentes, y
        // solo en las clases a las que la regla alcanza (ver gmk_late_rule_applies).
        $lateByUser = gmk_late_rule_applies($classId)
            ? gmk_count_lates_by_user($attid, $userIds, $attNow)
            : [];
        foreach ($presentRows as $pr) {
            $uidp = (int)$pr->studentid;
            $present = (int)$pr->present;
            if (!empty($lateByUser)) {
                $present = max(0, $present - gmk_late_rule_extra_absences($classId, (int)($lateByUser[$uidp] ?? 0)));
            }
            $gradeByUserItem[$uidp][$giId] = round(($present / $attTotal) * $gmax, 2);
        }
        // Students with no attendance log at all count as 0 present.
        foreach ($userIds as $uid) {
            if (!isset($gradeByUserItem[$uid][$giId])) {
                $gradeByUserItem[$uid][$giId] = 0.0;
            }
        }
    }

    // Weighted total per student.
    $result = [];
    foreach ($userIds as $uid) {
        $total  = 0.0;
        $hasAny = false;
        foreach ($gitems as $gi) {
            $gid  = (int)$gi->id;
            $wpct = $weightPctById[$gid] ?? 0.0;
            if ($wpct <= 0.0) {
                continue;
            }
            $raw   = $gradeByUserItem[$uid][$gid] ?? null;
            $grade = ($raw !== null) ? (float)$raw : 0.0;
            $gmax  = ((float)$gi->grademax > 0) ? (float)$gi->grademax : 100.0;
            if ($raw !== null) {
                $hasAny = true;
            }
            $total += ($grade / $gmax) * $wpct;
        }
        if ($hasAny) {
            $result[$uid] = round(min($total, 100.0), 2);
        }
    }
    return $result;
}

/**
 * Whether the "N lates make one absence" rule applies to a given class.
 *
 * The rule is dated on purpose: it only touches classes that START on or after
 * the configured effective date. That way past periods keep the grades they
 * were closed with, and no historical record has to be rewritten — the same
 * query returns the old number for an old class and the new one for a new class.
 *
 * @param int $classId
 * @return bool
 */
function gmk_late_rule_applies(int $classId): bool {
    global $DB;
    static $cache = [];

    if (isset($cache[$classId])) {
        return $cache[$classId];
    }

    $n = (int)get_config('local_grupomakro_core', 'late_to_absence_count');
    if ($n <= 0) {
        return $cache[$classId] = false;
    }
    $fromraw = trim((string)get_config('local_grupomakro_core', 'late_to_absence_from'));
    if ($fromraw === '') {
        return $cache[$classId] = false;
    }
    $from = strtotime($fromraw . ' 00:00:00');
    if ($from === false) {
        return $cache[$classId] = false;
    }
    $initdate = (int)$DB->get_field('gmk_class', 'initdate', ['id' => $classId]);
    // A class with no start date is treated as historical: never penalised
    // retroactively by a rule it could not have known about.
    if ($initdate <= 0) {
        return $cache[$classId] = false;
    }
    return $cache[$classId] = ($initdate >= $from);
}

/**
 * How many extra absences a number of lates produces for a class, under the
 * "N lates make one absence" rule. Returns 0 when the rule does not apply.
 *
 * @param int $classId
 * @param int $lateCount
 * @return int
 */
function gmk_late_rule_extra_absences(int $classId, int $lateCount): int {
    if ($lateCount <= 0 || !gmk_late_rule_applies($classId)) {
        return 0;
    }
    $n = (int)get_config('local_grupomakro_core', 'late_to_absence_count');
    if ($n <= 0) {
        return 0;
    }
    return (int)floor($lateCount / $n);
}

/**
 * Counts a student's lates in a class, over the sessions that count for
 * attendance (revalidation sessions excluded, same as everywhere else).
 *
 * A "late" is any status that still counts as attended (grade > 0) but is not
 * the presence status (the top grade of the set), excluding justified
 * absences: a Falta Justificada (or a holiday justified as FJ) has the same
 * grade as Retraso in most sets, but it is not a late and must never add up
 * to an absence. Only the student's latest record in each session counts, so
 * a late corrected to another status stops counting.
 *
 * @param int $attendanceId
 * @param array $userIds
 * @param int|null $before
 * @return array<int,int> userid => late count
 */
function gmk_count_lates_by_user(int $attendanceId, array $userIds, ?int $before = null): array {
    global $DB;

    $out = array_fill_keys(array_map('intval', $userIds), 0);
    if (empty($userIds) || $attendanceId <= 0) {
        return $out;
    }
    $before = $before ?? time();

    $maxgrade = $DB->get_field_sql(
        "SELECT MAX(grade) FROM {attendance_statuses}
          WHERE attendanceid = :aid AND visible = 1 AND deleted = 0",
        ['aid' => $attendanceId]
    );
    if ($maxgrade === false || $maxgrade === null) {
        return $out;
    }

    list($uinsql, $uinparams) = $DB->get_in_or_equal(array_map('intval', $userIds), SQL_PARAMS_NAMED, 'lt');
    $rows = $DB->get_records_sql(
        "SELECT al.studentid, COUNT(DISTINCT s.id) AS lates
           FROM {attendance_sessions} s
           JOIN (SELECT l.studentid, l.sessionid, MAX(l.id) AS maxid
                   FROM {attendance_log} l
                   JOIN {attendance_sessions} ls ON ls.id = l.sessionid AND ls.attendanceid = :aid2
                  WHERE l.studentid $uinsql
               GROUP BY l.studentid, l.sessionid) mx ON mx.sessionid = s.id
           JOIN {attendance_log} al ON al.id = mx.maxid
           JOIN {attendance_statuses} ast ON ast.id = al.statusid
          WHERE s.attendanceid = :aid
            AND COALESCE(s.is_revalida, 0) = 0
            AND s.sessdate + s.duration < :now
            AND ast.grade > 0
            AND ast.grade < :maxgrade
            AND UPPER(ast.acronym) <> 'FJ'
            AND LOWER(ast.description) NOT LIKE '%justific%'
       GROUP BY al.studentid",
        array_merge($uinparams, ['aid' => $attendanceId, 'aid2' => $attendanceId, 'now' => $before, 'maxgrade' => $maxgrade])
    );
    foreach ($rows as $r) {
        $out[(int)$r->studentid] = (int)$r->lates;
    }
    return $out;
}

/**
 * Returns the final grade for a student in a class using log-based attendance.
 * Delegates to gmk_batch_weighted_grades for a single student.
 */
function gmk_get_student_class_grade(int $classId, int $userId): ?float {
    $grades = gmk_batch_weighted_grades($classId, [$userId]);
    return isset($grades[$userId]) ? $grades[$userId] : null;
}

/**
 * Pre-close check: what is still ungraded for each student the close would process.
 *
 * The close itself never blocks on missing grades (a missing grade counts as 0), so
 * this is what lets the operator see, before closing, which activities still need a
 * grade. Same student scope as gmk_close_class_with_grade_recalc (progre rows of the
 * class not yet Aprobada/Reprobada) and same items as gmk_batch_weighted_grades.
 *
 * Each pending item carries a kind:
 *   - 'submitted'  the student handed it in and it has no grade (or was resubmitted
 *                  after the last grade): the teacher must grade it.
 *   - 'quiz_manual' a finished quiz attempt waiting for manual grading.
 *   - 'missing'    no grade and nothing handed in: it will count as 0.
 * and a url that opens the grading screen already filtered to that student.
 *
 * @return array ['students_total' => int, 'action_needed' => int, 'students' => [...]]
 */
function gmk_get_class_close_pending(int $classId): array {
    global $DB;
    $out = ['students_total' => 0, 'action_needed' => 0, 'students' => []];
    $class = $DB->get_record('gmk_class', ['id' => $classId], 'id, corecourseid, gradecategoryid');
    if (!$class) {
        return $out;
    }
    $students = $DB->get_records_sql(
        "SELECT gcp.userid, u.firstname, u.lastname
           FROM {gmk_course_progre} gcp
           JOIN {user} u ON u.id = gcp.userid AND u.deleted = 0
          WHERE gcp.classid = :classid AND gcp.status NOT IN (:approved, :failed)
       ORDER BY u.lastname, u.firstname",
        ['classid' => $classId, 'approved' => COURSE_APPROVED, 'failed' => COURSE_FAILED]
    );
    $out['students_total'] = count($students);
    if (!$students || empty($class->gradecategoryid)) {
        return $out;
    }
    $items = $DB->get_records_sql(
        "SELECT gi.id, gi.itemname, gi.itemtype, gi.itemmodule, gi.iteminstance, cm.id AS cmid
           FROM {grade_items} gi
      LEFT JOIN {modules} m ON m.name = gi.itemmodule
      LEFT JOIN {course_modules} cm ON cm.module = m.id AND cm.instance = gi.iteminstance
                                   AND cm.course = gi.courseid
          WHERE gi.categoryid = :cat AND gi.itemtype IN ('mod', 'manual')
            AND gi.grademax > 0 AND gi.itemnumber = 0
       ORDER BY gi.sortorder",
        ['cat' => (int)$class->gradecategoryid]
    );
    if (!$items) {
        return $out;
    }
    $userids = array_keys($students);
    list($uin, $uparams) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'pu');
    list($iin, $iparams) = $DB->get_in_or_equal(array_keys($items), SQL_PARAMS_NAMED, 'pi');
    $graded = [];
    foreach ($DB->get_records_sql(
        "SELECT gg.id, gg.userid, gg.itemid, gg.finalgrade, gg.excluded
           FROM {grade_grades} gg WHERE gg.userid $uin AND gg.itemid $iin",
        $uparams + $iparams) as $g) {
        if ($g->finalgrade !== null || !empty($g->excluded)) {
            $graded[$g->userid][$g->itemid] = true;
        }
    }

    // Assignments: latest submission per student, and whether it still needs grading.
    $assignsub = [];
    $assignids = [];
    foreach ($items as $it) {
        if ($it->itemmodule === 'assign') {
            $assignids[] = (int)$it->iteminstance;
        }
    }
    if ($assignids) {
        list($ain, $aparams) = $DB->get_in_or_equal($assignids, SQL_PARAMS_NAMED, 'pa');
        list($uin2, $uparams2) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'pv');
        foreach ($DB->get_records_sql(
            "SELECT s.id, s.assignment, s.userid, s.timemodified,
                    (SELECT MAX(ag.timemodified) FROM {assign_grades} ag
                      WHERE ag.assignment = s.assignment AND ag.userid = s.userid
                        AND ag.grade IS NOT NULL AND ag.grade >= 0) AS gradedat
               FROM {assign_submission} s
              WHERE s.assignment $ain AND s.userid $uin2 AND s.latest = 1 AND s.status = 'submitted'",
            $aparams + $uparams2) as $s) {
            if (empty($s->gradedat) || (int)$s->gradedat < (int)$s->timemodified) {
                $assignsub[$s->assignment][$s->userid] = empty($s->gradedat) ? 'new' : 'resubmitted';
            }
        }
    }
    // Quizzes: finished attempts with no total yet (manual grading pending).
    $quizmanual = [];
    $quizids = [];
    foreach ($items as $it) {
        if ($it->itemmodule === 'quiz') {
            $quizids[] = (int)$it->iteminstance;
        }
    }
    if ($quizids) {
        list($qin, $qparams) = $DB->get_in_or_equal($quizids, SQL_PARAMS_NAMED, 'pq');
        list($uin3, $uparams3) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'pw');
        foreach ($DB->get_records_sql(
            "SELECT qa.id, qa.quiz, qa.userid FROM {quiz_attempts} qa
              WHERE qa.quiz $qin AND qa.userid $uin3 AND qa.state = 'finished' AND qa.sumgrades IS NULL",
            $qparams + $uparams3) as $a) {
            $quizmanual[$a->quiz][$a->userid] = true;
        }
    }

    $courseid = (int)$class->corecourseid;
    foreach ($students as $uid => $stu) {
        $pending = [];
        foreach ($items as $it) {
            $cmid = (int)$it->cmid;
            $name = $it->itemname !== null && $it->itemname !== '' ? $it->itemname : 'Actividad';
            // Singleview of the student: every item of the course, editable in one page.
            $userview = (new moodle_url('/grade/report/singleview/index.php',
                ['id' => $courseid, 'item' => 'user', 'itemid' => $uid]))->out(false);
            if ($it->itemmodule === 'assign' && isset($assignsub[$it->iteminstance][$uid])) {
                // Submitted work counts even if the gradebook already holds an older grade.
                $pending[] = ['name' => $name, 'module' => 'assign',
                    'kind' => 'submitted',
                    'label' => $assignsub[$it->iteminstance][$uid] === 'resubmitted'
                        ? 'Reentregada después de calificar' : 'Entregada sin calificar',
                    'url' => $cmid ? (new moodle_url('/mod/assign/view.php',
                        ['id' => $cmid, 'action' => 'grader', 'userid' => $uid]))->out(false) : $userview];
                continue;
            }
            if (!empty($graded[$uid][$it->id])) {
                continue;
            }
            if ($it->itemmodule === 'quiz' && isset($quizmanual[$it->iteminstance][$uid])) {
                $pending[] = ['name' => $name, 'module' => 'quiz', 'kind' => 'quiz_manual',
                    'label' => 'Intento por calificar manualmente',
                    'url' => $cmid ? (new moodle_url('/mod/quiz/report.php',
                        ['id' => $cmid, 'mode' => 'grading']))->out(false) : $userview];
                continue;
            }
            if ($it->itemmodule === 'attendance') {
                // Not graded by hand: the grade comes from the attendance taken.
                $pending[] = ['name' => $name, 'module' => 'attendance', 'kind' => 'missing',
                    'label' => 'Sin asistencia registrada (contará como 0)',
                    'url' => $cmid ? (new moodle_url('/mod/attendance/view.php',
                        ['id' => $cmid, 'studentid' => $uid, 'view' => 5]))->out(false) : $userview];
                continue;
            }
            $url = $userview;
            if ($it->itemmodule === 'assign' && $cmid) {
                $url = (new moodle_url('/mod/assign/view.php',
                    ['id' => $cmid, 'action' => 'grader', 'userid' => $uid]))->out(false);
            }
            $pending[] = ['name' => $name, 'module' => (string)($it->itemmodule ?: 'manual'),
                'kind' => 'missing', 'label' => 'Sin nota (contará como 0)', 'url' => $url];
        }
        if (!$pending) {
            continue;
        }
        $needs = count(array_filter($pending, function($p) { return $p['kind'] !== 'missing'; }));
        if ($needs) {
            $out['action_needed']++;
        }
        $out['students'][] = [
            'userid' => (int)$uid,
            'name' => trim($stu->firstname . ' ' . $stu->lastname),
            'action_needed' => $needs,
            'items' => $pending,
        ];
    }
    // Students that need the teacher's action first.
    usort($out['students'], function($a, $b) {
        return ($b['action_needed'] <=> $a['action_needed']) ?: strcmp($a['name'], $b['name']);
    });
    return $out;
}

/**
 * Canonical business-rule classifier for a student's final course status.
 * Identical to the logic in progress_manager::close_class_grades_and_open_revalids().
 * MUST be kept in sync with that function if institutional thresholds change.
 *
 * @return int  COURSE_APPROVED | COURSE_FAILED | COURSE_PENDING_REVALID
 */
function gmk_classify_student_grade(float $grade, int $practicalHours = 0): int {
    if ($grade > 70.9) {
        return COURSE_APPROVED;
    }
    // Any subject with a final grade of 60.0-70.9 goes to revalidation; practical
    // hours no longer exclude it (rule changed 2026-11-30, ISI-AI 5.0 hour load).
    if ($grade >= 60.0 && $grade <= 70.9) {
        return COURSE_PENDING_REVALID;
    }
    return COURSE_FAILED;
}

/**
 * Returns dashboard stats for a single class (attendance, students, grades, BBB).
 */
function gmk_get_class_dashboard_stats(int $classId): array {
    global $CFG, $DB;

    $class = $DB->get_record('gmk_class', ['id' => $classId]);
    if (!$class) {
        return [];
    }
    $now = time();

    // ── 1. Attendance (log-based — avoids false positives from automarkcompleted) ──
    $att = ['total_past' => 0, 'pending' => 0, 'complete' => 0];
    if (!empty($class->attendancemoduleid)) {
        $attid = (int)$DB->get_field('course_modules', 'instance',
            ['id' => (int)$class->attendancemoduleid]);
        if ($attid) {
            $att['total_past'] = (int)$DB->count_records_select('attendance_sessions',
                'attendanceid = :a AND sessdate + duration < :n',
                ['a' => $attid, 'n' => $now]);
            $att['pending'] = !empty($class->groupid)
                ? gmk_count_pending_attendance_sessions($attid, (int)$class->groupid, $now, (int)$class->id)
                : 0;
            $att['complete'] = $att['total_past'] - $att['pending'];
        }
    }

    // ── 2. Students (from gmk_course_progre, grades batch-computed from items) ──
    $students = ['total' => 0, 'approved' => 0, 'failed' => 0, 'in_progress' => 0, 'list' => []];
    $statusMap = [0 => 'No disponible', 1 => 'Disponible', 2 => 'Cursando',
                  3 => 'Completado', 4 => 'Aprobada', 5 => 'Reprobada',
                  6 => 'Pend. Reválida', 7 => 'Revalidando'];

    $rows = $DB->get_records_sql(
        "SELECT u.id, u.firstname, u.lastname, u.idnumber, gcp.status, gcp.progress
           FROM {gmk_course_progre} gcp
           JOIN {user} u ON u.id = gcp.userid AND u.deleted = 0
          WHERE gcp.classid = :classid
          ORDER BY u.lastname, u.firstname",
        ['classid' => $classId]
    );

    // Compute grades using the same function as grademodal.js (get_student_gradebook)
    // and the same frontend formula (gradebookWeightedTotal): sum(grade/max * weight_pct).
    $gradeByUserId = [];
    if (!empty($rows) && !empty($class->corecourseid)) {
        require_once($CFG->dirroot .
            '/local/grupomakro_core/classes/external/student/get_student_gradebook.php');
        $corecourseid = (int)$class->corecourseid;
        foreach ($rows as $r) {
            $uid      = (int)$r->id;
            $gbResult = \local_grupomakro_core\external\student\get_student_gradebook
                ::execute($uid, $corecourseid);
            if (empty($gbResult['gradebook'])) {
                continue;
            }
            $gbCats = json_decode($gbResult['gradebook'], true) ?: [];
            $sum      = 0.0;
            $hasItems = false;
            foreach ($gbCats as $cat) {
                foreach ($cat['items'] ?? [] as $item) {
                    $wpct = (float)($item['weight_pct'] ?? 0);
                    if ($wpct <= 0) {
                        continue;
                    }
                    $grade = $item['grade'] !== null ? (float)$item['grade'] : 0.0;
                    $max   = isset($item['grade_max']) && $item['grade_max'] > 0
                        ? (float)$item['grade_max'] : 100.0;
                    $sum += ($grade / $max) * $wpct;
                    $hasItems = true;
                }
            }
            if ($hasItems) {
                $gradeByUserId[$uid] = round($sum * 10) / 10;
            }
        }
    }

    foreach ($rows as $r) {
        $uid = (int)$r->id;
        $st  = (int)$r->status;
        $students['total']++;
        if ($st === 4) $students['approved']++;
        if ($st === 5) $students['failed']++;
        if ($st === 2) $students['in_progress']++;
        $students['list'][] = [
            'id'           => $uid,
            'name'         => trim($r->firstname . ' ' . $r->lastname),
            'idnumber'     => $r->idnumber ?: '—',
            'status'       => $st,
            'status_label' => $statusMap[$st] ?? '—',
            'grade'        => $gradeByUserId[$uid] ?? null,
            'progress'     => round((float)$r->progress, 1),
        ];
    }

    // ── 3. Grade weights — averages filtered to this class's group only ───────
    $grades = ['total_weight' => 0.0, 'is_100' => false, 'item_count' => 0, 'items' => []];
    if (!empty($class->gradecategoryid)) {
        $gid = (int)($class->groupid ?? 0);
        $gitems = $DB->get_records_sql(
            "SELECT gi.id, gi.itemname, gi.grademax, gi.aggregationcoef,
                    gi.itemmodule, gi.itemtype,
                    AVG(gg.finalgrade) AS avg_raw,
                    COUNT(CASE WHEN gg.finalgrade IS NOT NULL THEN 1 END) AS graded_count
               FROM {grade_items} gi
               LEFT JOIN {groups_members} gm_f ON gm_f.groupid = :gid
               LEFT JOIN {grade_grades}   gg   ON gg.itemid = gi.id
                                               AND gg.userid = gm_f.userid
              WHERE gi.categoryid = :cat
                AND gi.itemtype IN ('mod','manual')
                AND gi.itemnumber = 0
           GROUP BY gi.id, gi.itemname, gi.grademax, gi.aggregationcoef,
                    gi.itemmodule, gi.itemtype
           ORDER BY gi.sortorder",
            ['cat' => $class->gradecategoryid, 'gid' => $gid]
        );
        $wsum = 0.0;
        foreach ($gitems as $gi) {
            $w    = (float)$gi->aggregationcoef;
            $wsum += $w;
            $gmax = max((float)$gi->grademax, 1.0);
            $avgPct = $gi->avg_raw !== null
                ? round((float)$gi->avg_raw / $gmax * 100, 1)
                : null;
            $grades['items'][] = [
                'id'           => (int)$gi->id,
                'name'         => $gi->itemname ?: ($gi->itemmodule ?: 'Item manual'),
                'grademax'     => (float)$gi->grademax,
                'weight'       => $w,
                'module'       => $gi->itemmodule ?: 'manual',
                'avg_pct'      => $avgPct,
                'graded_count' => (int)$gi->graded_count,
            ];
        }
        $grades['total_weight'] = round($wsum, 2);
        $grades['is_100']       = count($gitems) > 0 && abs($wsum - 100.0) < 0.5;
        $grades['item_count']   = count($gitems);
    }

    // ── 4. BBB recordings ────────────────────────────────────────────────────
    $bbb = ['total' => 0, 'with_recordings' => 0];
    if (!empty($class->coursesectionid)) {
        try {
            $bbbmodid = (int)$DB->get_field('modules', 'id', ['name' => 'bigbluebuttonbn']);
            if ($bbbmodid) {
                $bbbcms = $DB->get_records_sql(
                    "SELECT cm.id, bbb.id AS bbbid
                       FROM {course_modules} cm
                       JOIN {bigbluebuttonbn} bbb ON bbb.id = cm.instance
                      WHERE cm.section = :sec AND cm.module = :mod
                        AND cm.deletioninprogress = 0",
                    ['sec' => $class->coursesectionid, 'mod' => $bbbmodid]
                );
                $bbb['total'] = count($bbbcms);
                foreach ($bbbcms as $row) {
                    if ($DB->record_exists('bigbluebuttonbn_recordings',
                            ['bigbluebuttonbnid' => $row->bbbid])) {
                        $bbb['with_recordings']++;
                    }
                }
            }
        } catch (Throwable $e) {
            // BBB recordings table may not exist in all installations.
        }
    }

    return [
        'classid'    => $classId,
        'attendance' => $att,
        'students'   => $students,
        'grades'     => $grades,
        'bbb'        => $bbb,
    ];
}

/**
 * Validates pre-conditions and closes a class, recalculating student statuses.
 *
 * Validations:
 *  - Grade weights must sum to 100 %
 *  - No past attendance sessions with automarkcompleted < 2
 *
 * On success:
 *  - Updates gmk_course_progre.status (4=Aprobada, 5=Reprobada, 6=Pend. Reválida)
 *  - Sets gmk_class.closed = 1
 *  - Locks the grade category
 *
 * @return array ['ok' => bool, 'error' => string|null, 'summary' => array]
 */
function gmk_close_class_with_grade_recalc(int $classId, bool $allowEmpty = false): array {
    global $DB, $CFG, $USER;
    require_once($CFG->libdir . '/gradelib.php');
    if (!class_exists('local_grupomakro_progress_manager')) {
require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/progress_manager.php');
require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/academic_movement_manager.php');
    }

    $class = $DB->get_record('gmk_class', ['id' => $classId], '*', MUST_EXIST);
    $now   = time();

    // ── 1. Validate: grade category and weights ──────────────────────────────
    if (empty($class->gradecategoryid)) {
        return ['ok' => false, 'error' => 'La clase no tiene categoría de calificaciones configurada.'];
    }
    $gitems = $DB->get_records_select('grade_items',
        "categoryid = :cat AND itemtype IN ('mod','manual') AND itemnumber = 0",
        ['cat' => $class->gradecategoryid], '', 'id, aggregationcoef, aggregationcoef2');
    if (empty($gitems)) {
        return ['ok' => false, 'error' => 'No hay actividades calificables en esta clase.'];
    }
    // The weight check follows the category's aggregation, as gmk_batch_weighted_grades does: weighted mean (10) and
    // simple weighted mean (2) use aggregationcoef; natural (13) and the rest use aggregationcoef2 (a fraction of 1).
    // Before, it always summed aggregationcoef, so classes with natural aggregation (most migrated classes) read
    // "0 %" and the expired-class task never closed them (H6, 16-dic-2026).
    $cagg = (int)($DB->get_field('grade_categories', 'aggregation', ['id' => $class->gradecategoryid]) ?? 13);
    $wsum = ($cagg === 10 || $cagg === 2)
        ? array_sum(array_column((array)$gitems, 'aggregationcoef'))
        : 100.0 * array_sum(array_column((array)$gitems, 'aggregationcoef2'));
    // Weighted mean with every weight at 0: gmk_batch_weighted_grades uses equal weights, so the close is valid.
    if (($cagg === 10 || $cagg === 2) && abs($wsum) < 0.0001) {
        $wsum = 100.0;
    }
    if (abs($wsum - 100.0) > 0.5) {
        return ['ok' => false,
                'error' => "Las ponderaciones suman {$wsum}% — deben sumar exactamente 100%."];
    }

    // ── 1b. Block: work handed in that still has no grade ────────────────────
    // A missing grade counts as 0 at close, which is right for work the student
    // never handed in, but not for work they did hand in and nobody graded: that
    // 0 would be the teacher's omission, not the student's. So no close path (the
    // button, the period close or the expired-class task) may close a class while
    // a student has a submission, a resubmission or a quiz attempt waiting for a
    // grade. Checked before anything is written (attendance auto-mark included).
    $closePending = gmk_get_class_close_pending($classId);
    $blockedSubs = 0;
    foreach ($closePending['students'] as $ps) {
        $blockedSubs += (int)$ps['action_needed'];
    }
    if ($blockedSubs > 0) {
        return ['ok' => false, 'pending_grading' => true,
                'pending_students' => (int)$closePending['action_needed'],
                'pending_submissions' => $blockedSubs,
                'error' => "No se puede cerrar: {$closePending['action_needed']} estudiante(s) tienen "
                    . "{$blockedSubs} entrega(s) sin calificar. El docente debe calificarlas antes del cierre."];
    }

    // ── 2. Auto-mark unrecorded attendance sessions as absent before close ───
    // Only sessions that were actually started (lasttaken > 0) and ended
    // without a log for a given student are marked absent (setunmarked status),
    // so the close is never blocked by missing attendance records. Sessions
    // never started are intentionally left without any attendance record.
    if (!empty($class->attendancemoduleid) && !empty($class->groupid)) {
        $attid = (int)$DB->get_field('course_modules', 'instance',
            ['id' => (int)$class->attendancemoduleid]);
        if ($attid) {
            $pending = gmk_count_pending_attendance_sessions($attid, (int)$class->groupid, $now, (int)$class->id);
            if ($pending > 0) {
                gmk_mark_pending_sessions_as_absent($attid, (int)$class->groupid, $now, (int)$class->id);
            }
        }
    }

    // ── 3. Validate: group exists ────────────────────────────────────────────
    if (empty($class->groupid)) {
        return ['ok' => false, 'error' => 'La clase no tiene grupo asignado.'];
    }

    // ── 4. Fetch enrolled students from gmk_course_progre (classid-scoped) ────
    // Process all non-terminal statuses: IN_PROGRESS (2) and COMPLETED (3) are
    // both still open to grading. APPROVED (4), FAILED (5), and PENDING_REVALID
    // (6) are terminal and skipped to avoid double-processing.
    $students = $DB->get_records_sql(
        "SELECT gcp.id AS progreid, gcp.userid, gcp.practicalhours, gcp.progress
           FROM {gmk_course_progre} gcp
           JOIN {user} u ON u.id = gcp.userid AND u.deleted = 0
          WHERE gcp.classid = :classid
            AND gcp.status NOT IN (:approved, :failed)",
        [
            'classid'  => $classId,
            'approved' => COURSE_APPROVED,
            'failed'   => COURSE_FAILED,
        ]
    );
    // A class with nobody left to grade (no students, or all already Aprobada/
    // Reprobada) only closes from the manual button, after the operator confirms
    // it: $allowEmpty. The expired-class task and the period close leave it open
    // for review, as before.
    if (empty($students) && !$allowEmpty) {
        return ['ok' => false, 'empty' => true,
                'error' => 'Esta clase no tiene estudiantes por calificar: ninguno inscrito o todos ya tienen nota final.'];
    }
    $students = $students ?: [];

    // ── 5. Compute grades and build the update plan ──────────────────────────
    // Teacher-driven revalidations: the close is DEFINITIVE and no longer emits
    // status 6 (Pendiente Reválida). Eligible students that the teacher did not
    // schedule are closed as Reprobada. Students with a consolidated revalida
    // record have their result respected (approved → 71, failed → original).
    require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/revalida_manager.php');
    $revalidaRecords = \local_grupomakro_core\local\revalida_manager::get_for_class($classId);
    $passFinalGrade  = \local_grupomakro_core\local\revalida_manager::PASS_FINAL_GRADE;

    $updates     = [];
    $revalidList = [];
    $summary     = ['approved' => 0, 'failed' => 0, 'revalid' => 0, 'no_grade' => 0];

    foreach ($students as $stu) {
        $uid       = (int)$stu->userid;
        $realGrade = gmk_get_student_class_grade($classId, $uid);

        if ($realGrade === null) {
            // Sin nota final: marcar como Reprobado (grade=0) para que no quede
            // como Cursando. Se sigue contando en no_grade para trazabilidad.
            $summary['no_grade']++;
            $summary['failed']++;
            $updates[] = [
                'id'       => (int)$stu->progreid,
                'status'   => COURSE_FAILED,
                'grade'    => 0.0,
                'progress' => 100.0,
            ];
            continue;
        }

        // Consolidated revalida takes precedence over the raw classification.
        if (isset($revalidaRecords[$uid])) {
            $rev = $revalidaRecords[$uid];
            $summary['revalid']++;
            if ((string)$rev->result === 'approved') {
                $newStatus  = COURSE_APPROVED;
                $finalGrade = (float)$passFinalGrade;
                $summary['approved']++;
            } else {
                // failed or still pending → keep original grade, Reprobada.
                // (If pending, the grade can still be entered later via save_grade.)
                $newStatus  = COURSE_FAILED;
                $finalGrade = (float)$rev->originalgrade;
                $summary['failed']++;
            }
            $updates[] = [
                'id'       => (int)$stu->progreid,
                'status'   => $newStatus,
                'grade'    => $finalGrade,
                'progress' => 100.0,
            ];
            continue;
        }

        // No revalida record: classify, but remap eligible-but-unselected to Reprobada.
        $newStatus = gmk_classify_student_grade(
            $realGrade,
            (int)($stu->practicalhours ?? 0)
        );
        if ($newStatus === COURSE_PENDING_REVALID) {
            $newStatus = COURSE_FAILED;
        }

        if ($newStatus === COURSE_APPROVED) {
            $summary['approved']++;
        } else {
            $summary['failed']++;
        }

        $updates[] = [
            'id'       => (int)$stu->progreid,
            'status'   => $newStatus,
            'grade'    => $realGrade,
            'progress' => 100.0,
        ];
    }

    // ── 6. Persist all changes in a single atomic transaction ────────────────
    $transaction = $DB->start_delegated_transaction();
    try {
        foreach ($updates as $upd) {
            $DB->execute(
                "UPDATE {gmk_course_progre}
                    SET status = :s, grade = :g, progress = :p, timemodified = :t
                  WHERE id = :id",
                ['s' => $upd['status'], 'g' => $upd['grade'],
                 'p' => $upd['progress'], 't' => $now, 'id' => $upd['id']]
            );
        }

        // GUARD (wrong-plan closure): on a class shared across learning plans, the
        // enrollment can create the progre row under a plan other than the student's
        // active one, so the closure just marked a terminal status (4/5) there while
        // the pensum keeps reading the active-plan projection — shown as "Disponible".
        // Move each terminal result onto the student's active-plan row and drop the
        // wrong-plan duplicate so the transcript is consistent and closing is idempotent.
        foreach ($updates as $upd) {
            gmk_reconcile_closed_progre_to_active_plan((int)$class->corecourseid, (int)$upd['id']);
        }

        $DB->execute("UPDATE {gmk_class} SET closed = 1, timemodified = :t WHERE id = :id",
            ['t' => $now, 'id' => $classId]);

        // Audit log — preserves the grade state at closure time.
        $DB->insert_record('gmk_class_closure_log', (object)[
            'classid'    => $classId,
            'closedby'   => (int)($USER->id ?? 0),
            'timeclosed' => $now,
            'approved'   => $summary['approved'],
            'failed'     => $summary['failed'],
            'revalid'    => $summary['revalid'],
            'no_grade'   => $summary['no_grade'],
            'notes'      => $students ? null : 'Cerrada sin estudiantes por calificar.',
        ]);

        $transaction->allow_commit();
    } catch (Throwable $e) {
        $transaction->rollback($e);
        return ['ok' => false, 'error' => 'Error de base de datos al cerrar la clase: ' . $e->getMessage()];
    }

    // ── 6b. Academic movements: record a class_close movement per terminal
    // progre in the append-only audit trail of grade events (the displayed
    // grade comes from course_grade_resolver). Best-effort: a movement failure
    // must not abort the closure.
    foreach ($updates as $upd) {
        try {
            $progreRow = $DB->get_record('gmk_course_progre', ['id' => $upd['id']]);
            if (!$progreRow) {
                continue;
            }
            local_grupomakro_academic_movement_manager::record_movement([
                'userid'          => (int)$progreRow->userid,
                'learningplanid'  => (int)$progreRow->learningplanid,
                'corecourseid'    => (int)$progreRow->courseid,
                'classid'         => (int)$classId,
                'source'          => 'class_close',
                'source_record_id' => (int)$upd['id'],
                'grade'           => (float)$upd['grade'],
                'course_status'   => (int)$upd['status'],
                'effective_at'    => $now,
                'usermodified'    => (int)($USER->id ?? 0),
            ]);
        } catch (\Throwable $mvError) {
            gmk_log('WARN gmk_close_class_with_grade_recalc academic_movement insert failed: ' . $mvError->getMessage());
        }
    }

    // ── 7. Post-commit: lock grade category (non-critical, outside transaction) ─
    $gradelock = toggle_class_grade_lock($classId, true);
    // Quizzes do not honour the gradebook lock: close them with the class.
    try {
        gmk_set_class_quizzes_closed($classId, true);
    } catch (\Throwable $e) {
        gmk_log('WARN close quizzes of class ' . $classId . ': ' . $e->getMessage());
    }

    // ── 8. Post-commit: send revalidation messages (non-reversible, outside transaction) ─
    foreach ($revalidList as $stu) {
        try {
            local_grupomakro_progress_manager::send_revalidation_message(
                $class->corecourseid, (int)$stu->userid, (int)$stu->progreid);
        } catch (Throwable $e) {
            // Non-fatal — the grade update already committed.
        }
    }

    return ['ok' => true, 'error' => null, 'summary' => $summary, 'empty' => empty($students),
            'gradelock' => $gradelock];
}

/**
 * Reconcile a just-closed progre row onto the student's active-plan row for the same course.
 *
 * On classes shared across learning plans, enrollment can create the gmk_course_progre row
 * under a plan that is not the student's active one. The closure marks the terminal status
 * (Aprobada/Reprobada) on that wrong-plan row, but the student's pensum reads the row under
 * their active plan — which stayed as a "Disponible"/"Cursando" projection. This moves the
 * terminal result onto the active-plan projection and deletes the wrong-plan duplicate.
 *
 * Only acts when ALL of these hold (otherwise it is a no-op, so it is safe to call always):
 *   - the student has an active learning plan (local_learning_users.status='activo') that
 *     contains this course, and it differs from the closed row's plan;
 *   - under that active plan there is a stale projection (status 0/1, no classid) for the course.
 * Legitimate retakes (status 2 with a real classid) are never touched.
 *
 * @param int $corecourseid gmk_course_progre.courseid (the core course)
 * @param int $closedProgreId id of the row the closure just set terminal
 * @return bool true if a reconciliation was applied
 */
function gmk_reconcile_closed_progre_to_active_plan(int $corecourseid, int $closedProgreId): bool {
    global $DB;

    $closed = $DB->get_record('gmk_course_progre', ['id' => $closedProgreId], '*', IGNORE_MISSING);
    if (!$closed || (int)$closed->courseid !== $corecourseid) {
        return false;
    }
    // Only reconcile terminal results.
    if (!in_array((int)$closed->status, [COURSE_APPROVED, COURSE_FAILED], true)) {
        return false;
    }
    $userid = (int)$closed->userid;

    // Resolve the student's active plan that contains this course.
    $activePlan = $DB->get_field_sql(
        "SELECT lu.learningplanid
           FROM {local_learning_users} lu
           JOIN {local_learning_courses} lc
             ON lc.learningplanid = lu.learningplanid AND lc.courseid = :cc
          WHERE lu.userid = :uid AND lu.status = 'activo'
       ORDER BY lu.learningplanid ASC",
        ['uid' => $userid, 'cc' => $corecourseid],
        IGNORE_MULTIPLE
    );
    if (empty($activePlan) || (int)$activePlan === (int)$closed->learningplanid) {
        return false; // already on the active plan, or no active plan to reconcile to.
    }

    // Find a stale projection under the active plan (never a real/in-progress enrollment).
    $proj = $DB->get_record_sql(
        "SELECT * FROM {gmk_course_progre}
          WHERE userid = :uid AND courseid = :cc AND learningplanid = :plan
            AND id <> :cid AND status IN (0, 1) AND (classid IS NULL OR classid = 0)
       ORDER BY id ASC",
        ['uid' => $userid, 'cc' => $corecourseid, 'plan' => (int)$activePlan, 'cid' => $closedProgreId],
        IGNORE_MULTIPLE
    );
    if (!$proj) {
        return false;
    }

    // Move the terminal result onto the active-plan row, then drop the wrong-plan duplicate.
    $DB->execute(
        "UPDATE {gmk_course_progre}
            SET status = :s, grade = :g, progress = 100, classid = :cls, groupid = :grp, timemodified = :t
          WHERE id = :id",
        ['s' => (int)$closed->status, 'g' => $closed->grade, 'cls' => $closed->classid,
         'grp' => $closed->groupid, 't' => time(), 'id' => (int)$proj->id]
    );
    $DB->delete_records('gmk_course_progre', ['id' => $closedProgreId]);
    gmk_log("close reconcile: user $userid course $corecourseid moved terminal (status {$closed->status}) "
        . "from progre $closedProgreId plan {$closed->learningplanid} -> row {$proj->id} active plan $activePlan");
    return true;
}

/**
 * Ensures assign moduleinfo contains non-null defaults for required columns.
 *
 * Some forks/versions are strict on NOT NULL assign fields and can fail with:
 * "Column 'submissiondrafts' cannot be null".
 */
function local_grupomakro_apply_assign_defaults(stdClass &$moduleinfo, array $assigncols): void {
    $assigncols = array_change_key_case($assigncols, CASE_LOWER);
    $defaults = [
        'alwaysshowdescription' => 1,
        // In this fork, 0 can be normalized to NULL during module creation path.
        // Use 1 to keep NOT NULL constraints satisfied.
        'submissiondrafts' => 1,
        'requiresubmissionstatement' => 0,
        'sendnotifications' => 0,
        'sendlatenotifications' => 0,
        'sendstudentnotifications' => 1,
        'duedate' => 0,
        'cutoffdate' => 0,
        'gradingduedate' => 0,
        'allowsubmissionsfromdate' => 0,
        'grade' => 100,
        'completionsubmit' => 0,
        'teamsubmission' => 0,
        'requireallteammemberssubmit' => 0,
        'teamsubmissiongroupingid' => 0,
        'blindmarking' => 0,
        'hidegrader' => 0,
        'revealidentities' => 0,
        'attemptreopenmethod' => 'none',
        'maxattempts' => -1,
        'markingworkflow' => 0,
        'markingallocation' => 0,
        'preventsubmissionnotingroup' => 0,
    ];

    foreach ($defaults as $field => $value) {
        if (!array_key_exists($field, $assigncols)) {
            continue;
        }
        if (!property_exists($moduleinfo, $field) || $moduleinfo->{$field} === null) {
            $moduleinfo->{$field} = $value;
        }
    }
}

/**
 * Creates the first discussion topic in a forum if it has none yet.
 *
 * @param int $forumid
 * @param string $topic
 * @param string $message
 * @return int Discussion ID (0 when skipped/not created)
 */
function local_grupomakro_create_initial_forum_discussion(int $forumid, string $topic, string $message): int {
    global $CFG, $DB;
    require_once($CFG->dirroot . '/mod/forum/lib.php');

    $forum = $DB->get_record('forum', ['id' => $forumid], 'id,course,type', MUST_EXIST);

    // Avoid duplicate "first topics" if the module already has discussions.
    if ($DB->record_exists('forum_discussions', ['forum' => (int)$forum->id])) {
        return 0;
    }

    $topic = trim(clean_param($topic, PARAM_TEXT));
    if ($topic === '') {
        $topic = 'Tema inicial del foro';
    }

    $message = trim((string)$message);
    if ($message === '') {
        $message = 'Bienvenido al foro. Utiliza este espacio para iniciar la discusion.';
    }

    $discussion = new stdClass();
    $discussion->course = (int)$forum->course;
    $discussion->forum = (int)$forum->id;
    $discussion->name = $topic;
    $discussion->message = $message;
    $discussion->messageformat = FORMAT_HTML;
    $discussion->messagetrust = 0;
    $discussion->mailnow = 0;
    $discussion->groupid = -1;
    $discussion->timestart = 0;
    $discussion->timeend = 0;
    $discussion->pinned = 0;

    return (int)forum_add_discussion($discussion);
}

/**
 * Creates an activity (BBB, Assignment, etc.) with pre-calculated parameters.
 * Part of the innovative Teacher Experience.
 */
function local_grupomakro_create_express_activity($classid, $type, $name, $intro, $extra = []) {
    global $DB, $CFG;
    require_once($CFG->dirroot . '/course/modlib.php');
    
    // DEBUG LOG
    file_put_contents(__DIR__ . '/debug.log', date('Y-m-d H:i:s') . " - Creating activity: $name type: $type classid: $classid\n", FILE_APPEND);

    $class = null;
    $targetgradecat = 0;

    if ($classid == -1) {
        $course = get_course(SITEID); // Use Front Page
        // Get section 1 of front page or create if needed
        $modinfo = get_fast_modinfo($course);
        // Use first available section typically
        $section = $DB->get_record('course_sections', ['course' => $course->id, 'section' => 1]);
        if (!$section) {
            // Fallback to section 0 if 1 doesn't exist (unlikely on front page usually)
             $section = $DB->get_record('course_sections', ['course' => $course->id, 'section' => 0]);
        }
    } else {
        $class = $DB->get_record('gmk_class', ['id' => $classid], '*', MUST_EXIST);
        $course = get_course($class->corecourseid);

        // coursesectionid can legitimately be NULL for classes that were never
        // published to a Moodle course section (e.g. classes the director set
        // up via the importador but did not yet wire into a section). The
        // previous MUST_EXIST against id = NULL produced the user-facing error
        // "Backend Error [assign-fix-v5]: No se puede encontrar registro de
        // datos en la tabla course_sections ... WHERE id IS NULL". Fall back to
        // the first section of the course (mirrors the front-page branch
        // above) so the activity still saves. The subsequent
        // gmk_ensure_cmid_in_section_sequence() call (in the caller) is the
        // proper place to relocate the cmid once the class gets a real
        // coursesectionid; this fix only stops the crash.
        if (!empty($class->coursesectionid)) {
            $section = $DB->get_record('course_sections', ['id' => $class->coursesectionid], '*', MUST_EXIST);
        } else {
            $section = $DB->get_record_select(
                'course_sections',
                'course = :courseid AND section <> 0',
                ['courseid' => (int)$course->id],
                '*',
                IGNORE_MULTIPLE
            );
            if (!$section) {
                // Last resort: even section 0 will do, never NULL.
                $section = $DB->get_record('course_sections', ['course' => $course->id, 'section' => 0], '*', MUST_EXIST);
            }
            gmk_log('WARN: local_grupomakro_create_express_activity classid=' . (int)$classid
                . ' (corecourseid=' . (int)$course->id . ') tiene coursesectionid=NULL; usando seccion fallback id='
                . (int)$section->id . ' ordinal=' . (int)$section->section);
        }

        // Always keep an internal class category available for gradable activities.
        $targetgradecat = gmk_get_or_create_class_grade_category($class);
    }
    
    $module = (object)[
        'id' => gmk_get_module_id_by_name($type)
    ];
    
    $moduleinfo = new stdClass();
    $moduleinfo->modulename = $type;
    $moduleinfo->module     = $module->id;
    $moduleinfo->name       = $name;
    $moduleinfo->intro      = $intro;
    $moduleinfo->introformat = FORMAT_HTML;
    $moduleinfo->course     = $course->id;
    $moduleinfo->section    = $section->section;
    $moduleinfo->visible    = 1;
    $moduleinfo->groupmode  = 1; // Separate groups
    
    $requestedgradecat = !empty($extra['gradecat']) ? (int)$extra['gradecat'] : 0;
    if ($requestedgradecat > 0 && $DB->record_exists('grade_categories', ['id' => $requestedgradecat, 'courseid' => (int)$course->id])) {
        $targetgradecat = $requestedgradecat;
    }
    if ($targetgradecat > 0) {
        $moduleinfo->gradecat = $targetgradecat;
    }
    
    if ($type === 'bigbluebuttonbn') {
        $moduleinfo->type = 0; // All features
        $moduleinfo->participants = '[{"selectiontype":"all","selectionid":"all","role":"viewer"}]';
        $moduleinfo->record = 1;
        if (!empty($extra['guest'])) {
            // $moduleinfo->guest = 1; // Disabled: Column does not exist in this BBB version
        }
    } else if ($type === 'assign') {
        $moduleinfo->grade = 100;
        $moduleinfo->duedate = !empty($extra['duedate']) ? $extra['duedate'] : 0;
        $moduleinfo->allowsubmissionsfromdate = !empty($extra['allowsubmissionsfromdate']) ? $extra['allowsubmissionsfromdate'] : 0;
        $moduleinfo->assignsubmission_file_enabled = 1;
        $moduleinfo->assignsubmission_onlinetext_enabled = 1;
        // Keep assign defaults conservative and explicitly non-null.
        $assigncols = $DB->get_columns('assign');
        local_grupomakro_apply_assign_defaults($moduleinfo, $assigncols);
        if (array_key_exists('submissiondrafts', array_change_key_case($assigncols, CASE_LOWER))) {
            // Force non-empty truthy value so this fork does not convert it to NULL.
            $moduleinfo->submissiondrafts = 1;
        }

        // Preflight repair for known gradebook corruption that breaks assign/grade insert.
        try {
            $gbstats = gmk_repair_course_gradebook_duplicates((int)$course->id);
            gmk_log(
                "INFO: assign gradebook preflight courseid={$course->id} " .
                "roots={$gbstats['rootCandidates']} rootcats={$gbstats['rootcats']} " .
                "courseitems={$gbstats['courseitems']} canonical={$gbstats['canonicalRootId']} " .
                "merged={$gbstats['mergedRoots']} deleteditems={$gbstats['deletedCourseItems']} " .
                "relinked={$gbstats['relinkedCourseItems']} createdcourse={$gbstats['createdCourseItems']} " .
                "fixedorphan={$gbstats['fixedOrphanCategoryItems']} dedupcat={$gbstats['dedupedCategoryItems']} " .
                "mergedgrades={$gbstats['mergedGradeRows']}"
            );
        } catch (\Throwable $repairerr) {
            gmk_log("WARNING: assign gradebook preflight fallo courseid={$course->id}: " . $repairerr->getMessage());
        }
    } else if ($type === 'quiz') {
        $moduleinfo->grade = 100;
        $moduleinfo->timeopen = !empty($extra['timeopen']) ? $extra['timeopen'] : 0;
        $moduleinfo->timeclose = !empty($extra['timeclose']) ? $extra['timeclose'] : 0;
        $moduleinfo->timelimit = !empty($extra['timelimit']) ? intval($extra['timelimit']) : 0; // seconds
        $moduleinfo->attempts = !empty($extra['attempts']) ? intval($extra['attempts']) : 1;
        $moduleinfo->grademethod = !empty($extra['grademethod']) ? intval($extra['grademethod']) : 1; // 1 = Highest grade
        
        // Additional Quiz Defaults
        $moduleinfo->preferredbehaviour = 'deferredfeedback';
        $moduleinfo->attemptonlast = 0;
        $moduleinfo->browsersecurity = '-';
        $moduleinfo->shuffleanswers = 1;
        
        // Review Options (Default: Show everything after close)
        // Explicitly set bits for standard behavior if defaults aren't picked up
        $quiz_review_mask = 0x10000 | 0x01000 | 0x00100 | 0x00010 | 0x00001; // Example mask
        
        // Critical: Missing DB defaults
        // WORKAROUND: Moodle unsets empty passwords, but DB schema forbids NULL.
        // We set a dummy password, let it save, then clear it immediately via SQL.
        $moduleinfo->password = 'temp_pass'; 
        $moduleinfo->subnet = '';
        $moduleinfo->delay1 = 0;
        $moduleinfo->delay2 = 0;
        $moduleinfo->showuserpicture = 0;
        $moduleinfo->showblocks = 0;
        $moduleinfo->navmethod = 'free';
        $moduleinfo->overduehandling = 'autosubmit';
        $moduleinfo->graceperiod = 0;
        $moduleinfo->canredoquestions = 0;
        $moduleinfo->allowofflineattempts = 0;
        
        // Review options (during, immediately, open, closed)
        // 0 = none, or specific bitmask. We set 0 for now or standard.
        // Moodle 3.x/4.x requires these columns
        // 20261210070 (H7): Moodle 4.2+ lee estos dos campos al crear el cuestionario
        // (display_options::make_from_quiz); en 4.0 toman el mismo valor por defecto.
        $moduleinfo->decimalpoints = 2;
        $moduleinfo->questiondecimalpoints = -1;
        $moduleinfo->reviewattempt = 0;
        $moduleinfo->reviewcorrectness = 0;
        $moduleinfo->reviewmarks = 0;
        $moduleinfo->reviewspecificfeedback = 0;
        $moduleinfo->reviewgeneralfeedback = 0;
        $moduleinfo->reviewrightanswer = 0;
        $moduleinfo->reviewoverallfeedback = 0;
        
        // Completion defaults if enabled site-wide
        $moduleinfo->completionpass = 0;
        $moduleinfo->completionattemptsexhausted = 0;

        // Preflight repair for known gradebook corruption that can break quiz grade item creation.
        try {
            $gbstats = gmk_repair_course_gradebook_duplicates((int)$course->id);
            gmk_log(
                "INFO: quiz gradebook preflight courseid={$course->id} " .
                "roots={$gbstats['rootCandidates']} rootcats={$gbstats['rootcats']} " .
                "courseitems={$gbstats['courseitems']} canonical={$gbstats['canonicalRootId']} " .
                "merged={$gbstats['mergedRoots']} deleteditems={$gbstats['deletedCourseItems']} " .
                "relinked={$gbstats['relinkedCourseItems']} createdcourse={$gbstats['createdCourseItems']} " .
                "fixedorphan={$gbstats['fixedOrphanCategoryItems']} dedupcat={$gbstats['dedupedCategoryItems']} " .
                "mergedgrades={$gbstats['mergedGradeRows']}"
            );
        } catch (\Throwable $repairerr) {
            gmk_log("WARNING: quiz gradebook preflight fallo courseid={$course->id}: " . $repairerr->getMessage());
        }
    } else if ($type === 'forum') {
        $moduleinfo->type = 'general'; // Standard general forum
        $moduleinfo->forcesubscribe = 1; // Auto-subscribe
        $moduleinfo->maxbytes = 0; // Course limit
        $moduleinfo->maxattachments = 9;
    }
    
    
    // DEBUG: Force crash to see state
    // throw new Exception("DEBUG STOP: Type: $type. Pass: " . (isset($moduleinfo->password) ? $moduleinfo->password : 'UNSET'));

    // Try redundant mapping for Moodle form weirdness
    $moduleinfo->quizpassword = 'temp_pass';

    try {
        if ($type === 'assign') {
            file_put_contents(
                __DIR__ . '/gmk_debug.log',
                '[' . date('Y-m-d H:i:s') . '] INFO assign payload classid=' . $classid .
                ' submissiondrafts=' . (property_exists($moduleinfo, 'submissiondrafts') ? var_export($moduleinfo->submissiondrafts, true) : 'MISSING') .
                ' grade=' . (property_exists($moduleinfo, 'grade') ? var_export($moduleinfo->grade, true) : 'MISSING') .
                ' duedate=' . (property_exists($moduleinfo, 'duedate') ? var_export($moduleinfo->duedate, true) : 'MISSING') .
                PHP_EOL,
                FILE_APPEND
            );
        }
        $result = add_moduleinfo($moduleinfo, $course);
    } catch (\Throwable $e) {
        file_put_contents(
            __DIR__ . '/gmk_debug.log',
            '[' . date('Y-m-d H:i:s') . '] WARNING add_moduleinfo failed type=' . $type .
            ' classid=' . $classid . ' msg=' . $e->getMessage() .
            ' trace=' . str_replace(["\r", "\n"], ' | ', $e->getTraceAsString()) . PHP_EOL,
            FILE_APPEND
        );

        // Assign is the most version-sensitive module in this fork.
        // Retry with a minimal payload to maximize compatibility.
        if ($type !== 'assign') {
            throw $e;
        }

        // If Moodle reports duplicate-read corruption, repair gradebook and retry once.
        if (gmk_is_duplicate_read_error($e->getMessage())) {
            try {
                $gbstats = gmk_repair_course_gradebook_duplicates((int)$course->id);
                gmk_log(
                    "INFO: assign gradebook reactive-repair courseid={$course->id} " .
                    "roots={$gbstats['rootCandidates']} rootcats={$gbstats['rootcats']} " .
                    "courseitems={$gbstats['courseitems']} canonical={$gbstats['canonicalRootId']} " .
                    "merged={$gbstats['mergedRoots']} deleteditems={$gbstats['deletedCourseItems']} " .
                    "relinked={$gbstats['relinkedCourseItems']} createdcourse={$gbstats['createdCourseItems']} " .
                    "fixedorphan={$gbstats['fixedOrphanCategoryItems']} dedupcat={$gbstats['dedupedCategoryItems']} " .
                    "mergedgrades={$gbstats['mergedGradeRows']}"
                );
            } catch (\Throwable $repairerr2) {
                gmk_log("WARNING: assign reactive gradebook repair fallo courseid={$course->id}: " . $repairerr2->getMessage());
            }
        }

        $minimal = new stdClass();
        $minimal->modulename = 'assign';
        $minimal->module = $module->id;
        $minimal->name = $name;
        $minimal->intro = $intro;
        $minimal->introformat = FORMAT_HTML;
        $minimal->course = $course->id;
        $minimal->section = $section->section;
        $minimal->visible = 1;
        $minimal->groupmode = 1;
        $minimal->grade = 100;
        $minimal->duedate = !empty($extra['duedate']) ? $extra['duedate'] : 0;
        $minimal->assignsubmission_file_enabled = 1;
        $minimal->assignsubmission_onlinetext_enabled = 1;
        $minimalassigncols = $DB->get_columns('assign');
        local_grupomakro_apply_assign_defaults($minimal, $minimalassigncols);
        if (array_key_exists('submissiondrafts', array_change_key_case($minimalassigncols, CASE_LOWER))) {
            $minimal->submissiondrafts = 1;
        }
        if ($targetgradecat > 0) {
            $minimal->gradecat = $targetgradecat;
        }

        try {
            file_put_contents(
                __DIR__ . '/gmk_debug.log',
                '[' . date('Y-m-d H:i:s') . '] INFO assign retry payload classid=' . $classid .
                ' submissiondrafts=' . (property_exists($minimal, 'submissiondrafts') ? var_export($minimal->submissiondrafts, true) : 'MISSING') .
                ' grade=' . (property_exists($minimal, 'grade') ? var_export($minimal->grade, true) : 'MISSING') .
                ' duedate=' . (property_exists($minimal, 'duedate') ? var_export($minimal->duedate, true) : 'MISSING') .
                PHP_EOL,
                FILE_APPEND
            );
            $result = add_moduleinfo($minimal, $course);
        } catch (\Throwable $retrye) {
            file_put_contents(
                __DIR__ . '/gmk_debug.log',
                '[' . date('Y-m-d H:i:s') . '] ERROR add_moduleinfo retry failed type=assign classid=' . $classid .
                ' msg=' . $retrye->getMessage() . PHP_EOL,
                FILE_APPEND
            );
            throw $retrye;
        }
    }
    if (empty($result) || empty($result->coursemodule)) {
        throw new \moodle_exception('No se pudo crear la actividad en el curso.');
    }

    if ($type === 'forum' && !empty($result->instance)) {
        $result->forumdiscussionid = 0;
        $createinitial = !array_key_exists('forumcreateinitial', $extra) || !empty($extra['forumcreateinitial']);
        if ($createinitial) {
            $topic = isset($extra['forumtopic']) ? (string)$extra['forumtopic'] : '';
            if (trim($topic) === '') {
                $topic = (string)$name;
            }
            $message = isset($extra['forummessage']) ? (string)$extra['forummessage'] : '';
            if (trim($message) === '') {
                $message = (string)$intro;
            }
            try {
                $result->forumdiscussionid = local_grupomakro_create_initial_forum_discussion(
                    (int)$result->instance,
                    $topic,
                    $message
                );
            } catch (\Throwable $forumerr) {
                gmk_log(
                    'WARNING: create_express_activity forum initial discussion failed ' .
                    'classid=' . (int)$classid . ' forumid=' . (int)$result->instance .
                    ' msg=' . $forumerr->getMessage()
                );
            }
        }
    }

    // Enforce class grade category even if module internals ignored gradecat.
    if (!empty($class) && $targetgradecat > 0 && !empty($result->instance) && in_array($type, ['assign', 'quiz', 'attendance'], true)) {
        $moved = gmk_move_module_grade_items_to_class_category(
            (int)$course->id,
            (string)$type,
            (int)$result->instance,
            (int)$targetgradecat
        );
        if ($moved > 0) {
            gmk_log("INFO: express activity {$type} classid={$classid} instance={$result->instance} alineada a categoria {$targetgradecat} (rows={$moved})");
        }
    }
    
    // WORKAROUND: Clear the dummy password we set earlier
    if ($type === 'quiz' && !empty($result->instance) && isset($moduleinfo->password) && $moduleinfo->password === 'temp_pass') {
        $DB->set_field('quiz', 'password', '', array('id' => (int)$result->instance));
    }
    
    // Handle template saving if requested
    if (!empty($extra['save_as_template'])) {
        local_grupomakro_save_activity_template($name, $type, $moduleinfo);
    }
    
    return $result;
}

/**
 * Saves an activity configuration as a reusable template.
 */
function local_grupomakro_save_activity_template($name, $type, $configdata) {
    global $DB, $USER;
    $template = new stdClass();
    $template->name = $name;
    $template->module = $type;
    $template->configdata = json_encode($configdata);
    $template->usermodified = $USER->id;
    $template->timecreated = time();
    return $DB->insert_record('gmk_activity_templates', $template);
}

/**
 * Sets a break timer for a class, stored in cache for synchronization.
 * Innovative Feature 6: Break Manager.
 */
function local_grupomakro_set_break_timer($classid, $duration_minutes) {
    $cache = \cache::make('local_grupomakro_core', 'break_timers');
    $endtime = time() + ($duration_minutes * 60);
    $cache->set($classid, $endtime);
    return $endtime;
}

/**
 * Gets the current break status for a class.
 */
function local_grupomakro_get_break_status($classid) {
    $cache = \cache::make('local_grupomakro_core', 'break_timers');
    $endtime = $cache->get($classid);
    if (!$endtime || $endtime < time()) {
        return null;
    }
    return $endtime;
}

/**
 * Saves anonymous student feedback for a session.
 * Innovative Feature 8: Climate Surveys.
 */
function local_grupomakro_save_climate_feedback($sessionid, $rating) {
    global $DB;
    $feedback = new stdClass();
    $feedback->sessionid = $sessionid;
    $feedback->rating = $rating;
    $feedback->timecreated = time();
    return $DB->insert_record('gmk_climate_feedback', $feedback);
}

/**
 * Syncs student financial status from Odoo Proxy.
 *
 * @param array $userids Optional list of specific user IDs to sync. If empty, syncs a batch of oldest updated users.
 * @return array Result stats.
 */
function local_grupomakro_sync_financial_status($userids = []) {
    global $DB, $CFG;
    require_once($CFG->libdir . '/filelib.php');

    // 1. Identify users to sync
    $fieldDoc = $DB->get_record('user_info_field', array('shortname' => 'documentnumber'));
    if (!$fieldDoc) {
        return ['error' => 'Field documentnumber not found'];
    }

    $sql = "SELECT u.id, d.data as documentnumber
            FROM {user} u
            JOIN {user_info_data} d ON (d.userid = u.id AND d.fieldid = :fieldid)
            LEFT JOIN {gmk_financial_status} fs ON (fs.userid = u.id)
            WHERE u.deleted = 0 AND d.data IS NOT NULL AND d.data != ''";
    $params = ['fieldid' => $fieldDoc->id];

    if (!empty($userids)) {
        list($insql, $inparams) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $sql .= " AND u.id $insql";
        $params = array_merge($params, $inparams);
    } else {
        // Red de seguridad residual del cron (corre cada 6h): solo recoge
        // filas con lastupdated > 24h (o nunca actualizadas). Si pasaron < 24h
        // es porque el webhook Express->Moodle o el hook user_loggedin ya
        // las refrescaron y no hay que duplicar el trabajo contra el proxy.
        $cutoff = time() - 86400;
        $sql .= " AND (fs.lastupdated IS NULL OR fs.lastupdated < :cutoff)";
        $params['cutoff'] = $cutoff;

        // Prioritize those that have never been updated (fs.id IS NULL) or oldest update
        $sql .= " ORDER BY COALESCE(fs.lastupdated, 0) ASC";
    }

    // Limit batch size to avoid timeouts.
    // Q10 processes students sequentially (~1-3s each), so use a smaller batch.
    // Odoo processes in bulk so 50 is fine.
    $financialSource = get_config('local_grupomakro_core', 'odoo_proxy_url') ? 'odoo' : 'odoo'; // placeholder
    // Read actual source from proxy config file if accessible, default to safe small batch
    $limit = empty($userids) ? 15 : 0;
    
    $users = $DB->get_records_sql($sql, $params, 0, $limit);
    if (empty($users)) {
        return ['updated' => 0, 'message' => 'No users to update'];
    }

    $docNumbersMap = [];
    foreach ($users as $u) {
        $doc = trim($u->documentnumber);
        // Basic cleanup of doc number if needed
        if ($doc) {
            $docNumbersMap[$doc] = $u->id;
        }
    }

    if (empty($docNumbersMap)) {
         return ['updated' => 0, 'message' => 'No valid document numbers found in batch'];
    }

    // 2. Call Odoo Proxy (Native cURL to bypass Moodle localhost block)
    // TODO: Move to plugin settings
    $proxyUrl = get_config('local_grupomakro_core', 'odoo_proxy_url');
    if (empty($proxyUrl)) {
        $proxyUrl = 'https://lms.isi.edu.pa:4000'; // Hardcoded fallback
    }
    $endpoint = rtrim($proxyUrl, '/') . '/api/odoo/status/bulk';

    $payload = json_encode(['documentNumbers' => array_keys($docNumbersMap)]);
    
    $ch = curl_init($endpoint);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    $headers = ['Content-Type: application/json'];
    // Send X-Api-Key when configured so the new Express middleware doesn't
    // reject the request with 401. Same key as the status-change wizard
    // uses; see docs/X-API-KEY.md.
    $apiKey = get_config('local_grupomakro_core', 'odoo_proxy_api_key');
    if (!empty($apiKey)) {
        $headers[] = 'X-Api-Key: ' . $apiKey;
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 120);      // Q10 sequential processing needs more time
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        debugging("Odoo Proxy Connection Error: " . $curl_error, DEBUG_DEVELOPER);
        return ['error' => 'Proxy Connection Error: ' . $curl_error];
    }

    if ($http_code !== 200 && $http_code !== 201) {
        debugging("Odoo Proxy HTTP Error: " . $http_code . " - " . $response, DEBUG_DEVELOPER);
        return ['error' => 'Proxy Error: ' . $http_code, 'details' => substr($response, 0, 200)];
    }

    $data = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        return ['error' => 'Invalid JSON from Proxy', 'details' => substr($response, 0, 100)];
    }

    // 3. Update Status
    $updated = 0;
    $time = time();
    $transaction = $DB->start_delegated_transaction();

    foreach ($data as $doc => $statusInfo) {
        if (!isset($docNumbersMap[$doc])) continue;
        
        $userid = $docNumbersMap[$doc];
        
        $record = new stdClass();
        $record->userid = $userid;
        // Use 'status' if available from Odoo, otherwise fall back to 'reason'
        // This is safer if Odoo API changes or if 'reason' was being used as status incorrectly
        $newStatus = isset($statusInfo['status']) ? $statusInfo['status'] : (isset($statusInfo['reason']) ? $statusInfo['reason'] : 'none');
        $record->status = $newStatus;
        
        // Increase truncation to 255 to match new DB schema
        $record->reason = isset($statusInfo['reason']) ? substr($statusInfo['reason'], 0, 255) : '';
        $record->json_data = json_encode($statusInfo);
        $record->lastupdated = $time;
        $record->timemodified = $time;

        // DELETE all existing rows for this user (handles duplicates) then INSERT fresh.
        // Using DELETE+INSERT within the transaction is safe and guarantees exactly
        // one row per userid after each sync, regardless of how many stale duplicates exist.
        $DB->delete_records('gmk_financial_status', ['userid' => $userid]);
        $DB->insert_record('gmk_financial_status', $record);
        $updated++;
    }
    
    $transaction->allow_commit();

    return [
        'success' => true,
        'updated' => $updated, 
        'total_requested' => count($docNumbersMap),
        'total_fetched' => count($data)
    ];
}

function complete_class_event_information_bbb($event, &$fetchedClasses)
{
    global $DB, $CFG;

    // Define constants if not already defined in scope (safe to redefine or check defined)
    if (!defined('PRESENCIAL_CLASS_TYPE_INDEX')) define('PRESENCIAL_CLASS_TYPE_INDEX', '0');
    if (!defined('VIRTUAL_CLASS_TYPE_INDEX')) define('VIRTUAL_CLASS_TYPE_INDEX', '1');
    if (!defined('MIXTA_CLASS_TYPE_INDEX')) define('MIXTA_CLASS_TYPE_INDEX', '2');
    if (!defined('PRESENCIAL_CLASS_COLOR')) define('PRESENCIAL_CLASS_COLOR', '#00bcd4');
    if (!defined('VIRTUAL_CLASS_COLOR')) define('VIRTUAL_CLASS_COLOR', '#2196f3');
    if (!defined('MIXTA_CLASS_COLOR')) define('MIXTA_CLASS_COLOR', '#673ab7');

    $eventColors = [
        PRESENCIAL_CLASS_TYPE_INDEX => PRESENCIAL_CLASS_COLOR,
        VIRTUAL_CLASS_TYPE_INDEX => VIRTUAL_CLASS_COLOR,
        MIXTA_CLASS_TYPE_INDEX => MIXTA_CLASS_COLOR
    ];

    // Attempt to link BBB event to class using strict relation mapping.
    // If there is no valid relation, we skip the event to avoid stale/duplicated cards.
    $cm = get_coursemodule_from_instance('bigbluebuttonbn', $event->instance, $event->courseid);
    if (!$cm) {
        return false;
    }
    $event->cmid = (int)$cm->id;

    $picklatestrelation = static function(array $conditions) use ($DB) {
        $rows = $DB->get_records('gmk_bbb_attendance_relation', $conditions, 'id DESC', '*', 0, 1);
        if (empty($rows)) {
            return null;
        }
        return reset($rows);
    };

    $relation = $picklatestrelation(['bbbid' => (int)$event->instance, 'bbbmoduleid' => (int)$cm->id]);
    if (!$relation) {
        $relation = $picklatestrelation(['bbbid' => (int)$event->instance]);
    }
    if (!$relation) {
        $relation = $picklatestrelation(['bbbmoduleid' => (int)$cm->id]);
    }
    if (!$relation || empty($relation->classid)) {
        return false;
    }

    // Verify the linked attendance session still exists.
    // attendancesessionid = 0 means incomplete/legacy relation.
    // attendancesessionid > 0 but session missing means the attendance session was deleted
    // without deleting the BBB module, leaving an orphaned calendar event.
    // In both cases: remove the stale relation row and filter the event out.
    $attendancesessionid = (int)($relation->attendancesessionid ?? 0);
    $session_exists = ($attendancesessionid > 0) && $DB->record_exists('attendance_sessions', ['id' => $attendancesessionid]);
    gmk_log(sprintf('[phantom_debug] event_id=%d bbbmoduleid=%d relation_id=%d attendancesessionid=%d session_exists=%s => %s',
        (int)$event->id, (int)$cm->id, (int)$relation->id, $attendancesessionid,
        $session_exists ? 'YES' : 'NO',
        $session_exists ? 'PASS' : 'FILTER'
    ));
    if (!$session_exists) {
        $DB->delete_records('gmk_bbb_attendance_relation', ['id' => (int)$relation->id]);
        return false;
    }

    $eventClassId = (int)$relation->classid;
    $gmkClass = null;
    if (array_key_exists($eventClassId, $fetchedClasses)) {
        $gmkClass = $fetchedClasses[$eventClassId];
    } else {
        $gmkClass = $DB->get_record('gmk_class', ['id' => $eventClassId, 'closed' => 0], '*', IGNORE_MISSING);
        if ($gmkClass) {
            $fetchedClasses[$eventClassId] = $gmkClass;
        }
    }
    if (!$gmkClass) {
        return false;
    }

    if (!empty($gmkClass->corecourseid) && (int)$gmkClass->corecourseid !== (int)$event->courseid) {
        return false;
    }
    if (!empty($event->groupid) && !empty($gmkClass->groupid) && (int)$event->groupid !== (int)$gmkClass->groupid) {
        return false;
    }

    // Ensure helper fields if class was fetched raw.
    if (!isset($gmkClass->selectedDaysES)) {
        $enrichedClasses = list_classes(['id' => $gmkClass->id]);
        if (!empty($enrichedClasses) && isset($enrichedClasses[$gmkClass->id])) {
            $gmkClass = $enrichedClasses[$gmkClass->id];
            $fetchedClasses[$gmkClass->id] = $gmkClass;
        }
    }

    $event->instructorName = $gmkClass->instructorName ?? '';
    $event->instructorid = $gmkClass->instructorid ?? 0;
    $defaultduration = (int)($event->timeduration ?? 0);
    $fallbackclassduration = !empty($gmkClass->classduration) ? (int)$gmkClass->classduration : 0;
    // Prefer the linked attendance session's REAL start time (class start) over the BBB
    // openingtime. The BBB calendar event is created at openingtime (class start - 10 min) and is
    // course-level (groupid 0); the attendance event carries the real time but is group-scoped to
    // the student group. So when the viewer is not a member of that group (e.g. a teacher),
    // calendar_get_events returns this BBB event but not the attendance one, the dedup cannot drop
    // it, and the schedule would show the 10-min-early opening instead of the real class time.
    // Using the session's sessdate keeps teacher, student, session list and dashboard consistent.
    $linkedsession = $DB->get_record('attendance_sessions', ['id' => $attendancesessionid], 'sessdate, duration', IGNORE_MISSING);
    if ($linkedsession && !empty($linkedsession->sessdate)) {
        $event->timestart = (int)$linkedsession->sessdate;
        $event->timeduration = !empty($linkedsession->duration)
            ? (int)$linkedsession->duration
            : ($fallbackclassduration ?: $defaultduration);
    } else {
        list($resolvedstart, $resolvedduration) = gmk_resolve_bbb_event_schedule(
            (int)$event->instance,
            (int)$event->timestart,
            $defaultduration,
            $fallbackclassduration
        );
        $event->timestart = $resolvedstart;
        $event->timeduration = $resolvedduration;
    }
    $event->timeRange = gmk_build_event_time_range((int)$event->timestart, (int)$event->timeduration);
    $event->classDaysES = $gmkClass->selectedDaysES ?? [];
    $event->classDaysEN = $gmkClass->selectedDaysEN ?? [];
    $event->typelabel = $gmkClass->typelabel ?? ($gmkClass->type == 1 ? 'VIRTUAL' : 'PRESENCIAL');
    $event->classType = $gmkClass->type ?? 1;
    $event->className = $gmkClass->name ?? '';
    $event->coursename = $event->className;
    if (!empty($gmkClass->course) && is_object($gmkClass->course) && !empty($gmkClass->course->fullname)) {
        $event->coursename = (string)$gmkClass->course->fullname;
    } else if (!empty($event->course) && is_object($event->course) && !empty($event->course->fullname)) {
        $event->coursename = (string)$event->course->fullname;
    }
    $event->classId = (int)$gmkClass->id;
    $event->groupid = (int)($gmkClass->groupid ?? 0);
    $event->groupname = gmk_group_name($event->groupid);
    $event->classroomid = !empty($gmkClass->classroomid) ? (int)$gmkClass->classroomid : 0;
    $event->classroomName = !empty($gmkClass->classroomName) ? (string)$gmkClass->classroomName : 'Sin aula';
    $event->room = $event->classroomName;
    $event->color = isset($eventColors[$event->classType]) ? $eventColors[$event->classType] : VIRTUAL_CLASS_COLOR;
    if ($event->timeRange === '') {
        $event->timeRange = ($gmkClass->inithourformatted ?? '') . ' - ' . ($gmkClass->endhourformatted ?? '');
    }
    $event->bigBlueButtonActivityUrl = $CFG->wwwroot . '/mod/bigbluebuttonbn/view.php?id=' . (int)$event->cmid;
    // moduleId = BBB course-module ID so reschedule_class_activity can delete/replace the correct module.
    // sessionId = linked attendance session, needed for type-2 mixta reschedule path.
    $event->moduleId  = (int)$event->cmid;
    $event->sessionId = !empty($relation->attendancesessionid) ? (int)$relation->attendancesessionid : 0;
    $event->start = date('Y-m-d H:i:s', (int)$event->timestart);
    $event->end = date('Y-m-d H:i:s', (int)$event->timestart + (int)$event->timeduration);

    return $event;
}

/**
 * Completes event information for generic modules (assign, quiz, etc.) 
 * to show deadlines in the teacher calendar.
 */
function complete_generic_module_event_information($event, &$fetchedClasses) {
    global $DB, $CFG;

    // Try to link this activity to a Class
    $gmkClass = null;
    $cm = null;

    // 0. Most precise mapping: module section -> gmk_class.coursesectionid.
    if (!empty($event->modulename) && !empty($event->instance) && !empty($event->courseid)) {
        $cm = get_coursemodule_from_instance($event->modulename, $event->instance, $event->courseid);
        if ($cm && !empty($cm->section)) {
            $cachekey = 'section_' . (int)$event->courseid . '_' . (int)$cm->section;
            if (array_key_exists($cachekey, $fetchedClasses)) {
                $gmkClass = $fetchedClasses[$cachekey];
            } else {
                $gmkClass = $DB->get_record_select(
                    'gmk_class',
                    'corecourseid = :courseid AND coursesectionid = :sectionid AND closed = 0',
                    ['courseid' => (int)$event->courseid, 'sectionid' => (int)$cm->section],
                    '*',
                    IGNORE_MULTIPLE
                );
                if ($gmkClass) {
                    $fetchedClasses[$cachekey] = $gmkClass;
                }
            }
        }
    }

    // 1. Heuristic: Find class by Group ID if event has one
    if (!$gmkClass && !empty($event->groupid)) {
        if (array_key_exists('group_' . $event->groupid, $fetchedClasses)) {
             $gmkClass = $fetchedClasses['group_' . $event->groupid];
        } else {
             $gmkClass = $DB->get_record('gmk_class', ['groupid' => $event->groupid, 'closed' => 0], '*', IGNORE_MULTIPLE);
             if ($gmkClass) $fetchedClasses['group_' . $event->groupid] = $gmkClass;
        }
    }
    
    // 2. Fallback: Find class by Course ID (if only one active class exists for this course)
    if (!$gmkClass) {
         if (array_key_exists('course_' . $event->courseid, $fetchedClasses)) {
             $gmkClass = $fetchedClasses['course_' . $event->courseid];
         } else {
             $classes = $DB->get_records('gmk_class', ['corecourseid' => $event->courseid, 'closed' => 0]);
             if (count($classes) == 1) {
                 $gmkClass = reset($classes);
                 $fetchedClasses['course_' . $event->courseid] = $gmkClass;
             }
         }
    }

    if (!$gmkClass) {
        // If we can't link it to a specific Class, just provide basic course info
        $course = $DB->get_record('course', ['id' => $event->courseid], 'id, fullname');
        $event->className = $course ? $course->fullname : 'Actividad';
        $event->coursename = $event->className;
        $event->classId = 0;
        $event->classroomid = 0;
        $event->classroomName = 'Sin aula';
        $event->room = 'Sin aula';
    } else {
        // Populate from Class
        // Ensure class has helper fields
        if (!isset($gmkClass->selectedDaysES) && !empty($gmkClass->id)) {
             $enrichedClasses = list_classes(['id' => $gmkClass->id]);
             if (!empty($enrichedClasses)) {
                  $gmkClass = $enrichedClasses[$gmkClass->id];
                  $fetchedClasses['group_' . $gmkClass->groupid] = $gmkClass;
             }
        }

        $event->instructorName = $gmkClass->instructorName ?? '';
        $event->instructorid = $gmkClass->instructorid ?? 0;
        $event->className = $gmkClass->name ?? '';
        $event->coursename = $gmkClass->course->fullname ?? $event->className;
        $event->courseShortName = $gmkClass->course->shortname ?? '';
        $event->classId = $gmkClass->id;
        $event->groupid = $gmkClass->groupid;
        $event->groupname = gmk_group_name($event->groupid);
        $event->classroomid = !empty($gmkClass->classroomid) ? (int)$gmkClass->classroomid : 0;
        $event->classroomName = !empty($gmkClass->classroomName) ? (string)$gmkClass->classroomName : 'Sin aula';
        $event->room = $event->classroomName;
    }

    // Set specialized colors and prefixes based on event type
    switch ($event->eventtype) {
        case 'due':
            $event->color = '#FF9800'; // Orange
            $event->name = "Vencimiento: " . $event->name;
            break;
        case 'gradingdue':
            $event->color = '#E91E63'; // Pink/Red
            $event->name = "Por calificar: " . $event->name;
            $event->is_grading_task = true;
            break;
        case 'close':
            $event->color = '#F44336'; // Red
            $event->name = "Cierre: " . $event->name;
            break;
        default:
            $event->color = '#9E9E9E'; // Grey
            break;
    }

    // Ensure fields always present so the LXP frontend doesn't throw on missing properties
    $event->classDaysES   = $event->classDaysES   ?? [];
    $event->classDaysEN   = $event->classDaysEN   ?? [];
    $event->timeRange     = $event->timeRange     ?? date('H:i', $event->timestart);
    $event->typelabel     = $event->typelabel     ?? 'Actividad';
    $event->instructorName = $event->instructorName ?? '';
    $event->classroomid = $event->classroomid ?? 0;
    $event->classroomName = $event->classroomName ?? 'Sin aula';
    $event->room = $event->room ?? $event->classroomName;

    if ($cm && !empty($cm->id)) {
        $event->cmid = (int)$cm->id;
    }

    $event->timeduration = 0; // Deadlines are usually points in time
    $event->start = date('Y-m-d H:i:s', $event->timestart);
    $event->end = $event->start;

    return $event;
}

/**
 * Fetches all items pending for grading (Assignments and Quizzes).
 * 
 * @param int $userid The teacher ID.
 * @param int $classid Optional class ID to filter.
 * @return array List of pending items.
 */
function gmk_get_pending_grading_items($userid, $classid = 0, $status = 'pending') {
    global $DB;
    
    $results = [];
    $is_admin = is_siteadmin($userid);
    $class = null;

    if ($classid > 0) {
        $class = $DB->get_record('gmk_class', ['id' => $classid]);
        if (!$class) {
            return [];
        }
        // The support teacher grades the class too, same as the main instructor.
        if (!$is_admin && !gmk_user_is_class_instructor_or_support($class, (int)$userid)) {
            return [];
        }
    }
    
    // A. Assignments
    $assign_params = [];
    $assign_course_filter = "";
    $assign_group_filter = "";
    $assign_item_scope_filter = "";

    if ($classid > 0) {
        $cid = !empty($class->corecourseid) ? $class->corecourseid : $class->courseid;
        $assign_course_filter = " AND a.course = :courseid";
        $assign_params['courseid'] = $cid;
        if (!empty($class->groupid)) {
            // Use groups_members OR gmk_course_progre as fallback: suspended students may be
            // removed from the Moodle group but still enrolled in the class via course_progre.
            $assign_group_filter = " AND (
                EXISTS (SELECT 1 FROM {groups_members} gm WHERE gm.groupid = :groupid AND gm.userid = s.userid)
                OR EXISTS (SELECT 1 FROM {gmk_course_progre} cp_fb WHERE cp_fb.classid = :cpfbclassid AND cp_fb.userid = s.userid)
            )";
            $assign_params['groupid'] = $class->groupid;
            $assign_params['cpfbclassid'] = (int)$classid;
        } else {
            $assign_group_filter = " AND EXISTS (SELECT 1 FROM {gmk_course_progre} cp2 WHERE cp2.classid = :assignclassid AND cp2.userid = s.userid)";
            $assign_params['assignclassid'] = (int)$classid;
        }

        // Restrict to activities that belong to this class scope (section/category/name suffix).
        $scopes = [];
        if (!empty($class->coursesectionid)) {
            $scopes[] = "EXISTS (
                SELECT 1
                  FROM {course_modules} cm
                  JOIN {modules} m ON m.id = cm.module
                 WHERE m.name = 'assign'
                   AND cm.course = a.course
                   AND cm.instance = a.id
                   AND cm.section = :assignsectionid
            )";
            $assign_params['assignsectionid'] = (int)$class->coursesectionid;
        }
        if (!empty($class->gradecategoryid)) {
            $scopes[] = "EXISTS (
                SELECT 1
                  FROM {grade_items} gi
                 WHERE gi.courseid = a.course
                   AND gi.itemtype = 'mod'
                   AND gi.itemmodule = 'assign'
                   AND gi.iteminstance = a.id
                   AND gi.categoryid = :assigncatid
            )";
            $assign_params['assigncatid'] = (int)$class->gradecategoryid;
        }
        $scopes[] = $DB->sql_like('a.name', ':assignsuffix', false, false);
        $assign_params['assignsuffix'] = '%-' . (int)$classid;
        $assign_item_scope_filter = " AND (" . implode(" OR ", $scopes) . ")";
    } else if (!$is_admin) {
        // Global teacher view: only activities that belong to classes assigned in gmk_class.
        $assign_course_filter = " AND EXISTS (
            SELECT 1
              FROM {gmk_class} cls
             WHERE (cls.instructorid = :instructorid OR cls.supportinstructorid = :supportinstructorid)
               AND cls.closed = 0
               AND (cls.corecourseid = a.course OR cls.courseid = a.course)
               AND (
                    (cls.groupid > 0 AND (
                        EXISTS (
                            SELECT 1
                              FROM {groups_members} gm2
                             WHERE gm2.groupid = cls.groupid
                               AND gm2.userid = s.userid
                        )
                        OR EXISTS (
                            SELECT 1
                              FROM {gmk_course_progre} cp3
                             WHERE cp3.classid = cls.id
                               AND cp3.userid = s.userid
                        )
                    ))
                    OR
                    (cls.groupid = 0 AND EXISTS (
                        SELECT 1
                          FROM {gmk_course_progre} cp2
                         WHERE cp2.classid = cls.id
                           AND cp2.userid = s.userid
                    ))
               )
        )";
        $assign_params['instructorid'] = $userid;
        $assign_params['supportinstructorid'] = $userid;
    }

    // Pending: ungraded submitted items, plus reopened items that have files attached (orphaned reopenings awaiting grade).
    $assign_grade_condition = ($status === 'history') ? "(g.grade IS NOT NULL AND g.grade >= 0)" : "(g.grade IS NULL OR g.grade < 0)";
    // History: graded submitted items ('new' kept for backwards compat with old records) plus graded reopened items.
    $assign_status_condition = ($status === 'history')
        ? "s.status IN ('submitted', 'new', 'reopened')"
        : "(s.status = 'submitted' OR (s.status = 'reopened' AND EXISTS (SELECT 1 FROM {files} WHERE component = 'assignsubmission_file' AND itemid = s.id AND filename <> '.')))";

    $sql_assign = "SELECT s.id as submissionid, s.userid, s.assignment as itemid, s.timecreated as submissiontime,
                          s.status as submissionstatus,
                          a.name as itemname, a.course as courseid, a.duedate,
                          c.fullname as coursename,
                          u.firstname, u.lastname, u.email, u.picture, u.imagealt,
                          u.firstnamephonetic, u.lastnamephonetic, u.middlename, u.alternatename
                   FROM {assign_submission} s
                   JOIN {assign} a ON a.id = s.assignment
                   JOIN {course} c ON c.id = a.course
                   JOIN {user} u ON u.id = s.userid
                   LEFT JOIN {assign_grades} g ON g.assignment = a.id AND g.userid = s.userid AND g.attemptnumber = s.attemptnumber
                   WHERE $assign_status_condition AND s.latest = 1 AND $assign_grade_condition
                   $assign_course_filter $assign_group_filter $assign_item_scope_filter";
    
    // Store for debug if requested
    if (isset($GLOBALS['GMK_DEBUG'])) {
        $GLOBALS['GMK_DEBUG']['sql_assign'] = $sql_assign;
        $GLOBALS['GMK_DEBUG']['params_assign'] = $assign_params;
    }

    $assigns = $DB->get_records_sql($sql_assign, $assign_params);
    if ($assigns) {
        foreach ($assigns as $asgn) {
            $it = clone $asgn;
            $it->modname = 'assign';
            $results[] = $it;
        }
    }

    // B. Quizzes
    $quiz_params = [];
    $quiz_course_filter = "";
    $quiz_group_filter = "";
    $quiz_item_scope_filter = "";

    if ($classid > 0) {
        $cid = !empty($class->corecourseid) ? $class->corecourseid : $class->courseid;
        $quiz_course_filter = " AND q.course = :courseid";
        $quiz_params['courseid'] = $cid;
        if (!empty($class->groupid)) {
            // Fallback to gmk_course_progre: suspended students may lose group membership.
            $quiz_group_filter = " AND (
                EXISTS (SELECT 1 FROM {groups_members} gm WHERE gm.groupid = :groupid AND gm.userid = quiza.userid)
                OR EXISTS (SELECT 1 FROM {gmk_course_progre} cp_fb WHERE cp_fb.classid = :cpfbquizclassid AND cp_fb.userid = quiza.userid)
            )";
            $quiz_params['groupid'] = $class->groupid;
            $quiz_params['cpfbquizclassid'] = (int)$classid;
        } else {
            $quiz_group_filter = " AND EXISTS (SELECT 1 FROM {gmk_course_progre} cp2 WHERE cp2.classid = :quizclassid AND cp2.userid = quiza.userid)";
            $quiz_params['quizclassid'] = (int)$classid;
        }

        // Restrict to activities that belong to this class scope (section/category/name suffix).
        $scopes = [];
        if (!empty($class->coursesectionid)) {
            $scopes[] = "EXISTS (
                SELECT 1
                  FROM {course_modules} cm
                  JOIN {modules} m ON m.id = cm.module
                 WHERE m.name = 'quiz'
                   AND cm.course = q.course
                   AND cm.instance = q.id
                   AND cm.section = :quizsectionid
            )";
            $quiz_params['quizsectionid'] = (int)$class->coursesectionid;
        }
        if (!empty($class->gradecategoryid)) {
            $scopes[] = "EXISTS (
                SELECT 1
                  FROM {grade_items} gi
                 WHERE gi.courseid = q.course
                   AND gi.itemtype = 'mod'
                   AND gi.itemmodule = 'quiz'
                   AND gi.iteminstance = q.id
                   AND gi.categoryid = :quizcatid
            )";
            $quiz_params['quizcatid'] = (int)$class->gradecategoryid;
        }
        $scopes[] = $DB->sql_like('q.name', ':quizsuffix', false, false);
        $quiz_params['quizsuffix'] = '%-' . (int)$classid;
        $quiz_item_scope_filter = " AND (" . implode(" OR ", $scopes) . ")";
    } else if (!$is_admin) {
        // Global teacher view: only activities that belong to classes assigned in gmk_class.
        $quiz_course_filter = " AND EXISTS (
            SELECT 1
              FROM {gmk_class} cls
             WHERE (cls.instructorid = :instructorid OR cls.supportinstructorid = :supportinstructorid)
               AND cls.closed = 0
               AND (cls.corecourseid = q.course OR cls.courseid = q.course)
               AND (
                    (cls.groupid > 0 AND (
                        EXISTS (
                            SELECT 1
                              FROM {groups_members} gm2
                             WHERE gm2.groupid = cls.groupid
                               AND gm2.userid = quiza.userid
                        )
                        OR EXISTS (
                            SELECT 1
                              FROM {gmk_course_progre} cp3
                             WHERE cp3.classid = cls.id
                               AND cp3.userid = quiza.userid
                        )
                    ))
                    OR
                    (cls.groupid = 0 AND EXISTS (
                        SELECT 1
                          FROM {gmk_course_progre} cp2
                         WHERE cp2.classid = cls.id
                           AND cp2.userid = quiza.userid
                    ))
               )
        )";
        $quiz_params['instructorid'] = $userid;
        $quiz_params['supportinstructorid'] = $userid;
    }

    $quiz_needsgrading_condition = ($status === 'history') ? "NOT EXISTS" : "EXISTS";

    $sql_quiz = "SELECT quiza.id as submissionid, quiza.userid, quiza.quiz as itemid, quiza.timefinish as submissiontime,
                        q.name as itemname, q.course as courseid, q.timeclose as duedate,
                        c.fullname as coursename,
                        u.firstname, u.lastname, u.email, u.picture, u.imagealt,
                        u.firstnamephonetic, u.lastnamephonetic, u.middlename, u.alternatename
                 FROM {quiz_attempts} quiza
                 JOIN {quiz} q ON q.id = quiza.quiz
                 JOIN {course} c ON c.id = q.course
                 JOIN {user} u ON u.id = quiza.userid
                 WHERE quiza.state = 'finished'
                   AND quiza.attempt = (
                       SELECT MAX(inner_qa.attempt)
                       FROM {quiz_attempts} inner_qa
                       WHERE inner_qa.quiz = quiza.quiz
                         AND inner_qa.userid = quiza.userid
                         AND inner_qa.state = 'finished'
                   )
                   AND $quiz_needsgrading_condition (
                       SELECT 1 FROM {question_attempts} qa
                       JOIN {question_attempt_steps} qas ON qas.questionattemptid = qa.id
                       WHERE qa.questionusageid = quiza.uniqueid
                         AND qas.sequencenumber = (
                             SELECT MAX(inner_qas.sequencenumber)
                             FROM {question_attempt_steps} inner_qas
                             WHERE inner_qas.questionattemptid = qa.id
                         )
                         AND qas.state = 'needsgrading'
                   )
                   $quiz_course_filter $quiz_group_filter $quiz_item_scope_filter";
    
    // Store for debug if requested
    if (isset($GLOBALS['GMK_DEBUG'])) {
        $GLOBALS['GMK_DEBUG']['sql_quiz'] = $sql_quiz;
        $GLOBALS['GMK_DEBUG']['params_quiz'] = $quiz_params;
    }

    $quizzes = $DB->get_records_sql($sql_quiz, $quiz_params);
    if ($quizzes) {
        foreach ($quizzes as $qz) {
            $it = clone $qz;
            $it->modname = 'quiz';
            $results[] = $it;
        }
    }

    // Sort by submission time
    usort($results, function($a, $b) {
        return $a->submissiontime - $b->submissiontime;
    });

    return $results;
}

// =============================================================================
// Calificacion grupal - helpers
// =============================================================================
//
// Estas funciones dan soporte al sistema de grupos POR ACTIVIDAD introducido
// en la version 20261001057. Es INDEPENDIENTE de Moodle groups/groups_members:
// nunca tocamos assign.groupid ni quiz.groupid, asi que no colisiona con
// gmk_class.groupid (que es el grupo de la clase, no de la actividad).
//
// Modelo:
//   gmk_activity_group        -> cabecera del grupo (cmid, name, maxmembers, mode)
//   gmk_activity_group_member -> pertenencia estudiante-grupo (snapshot)
//   gmk_activity_grading_flag -> flag de habilitacion por cmid (solo lectura)

/**
 * Devuelve el flag de habilitacion de calificacion grupal para un cmid,
 * o null si la actividad NO fue creada con esa opcion.
 *
 * @param int $cmid
 * @return stdClass|null
 */
function gmk_get_activity_grading_flag(int $cmid): ?stdClass {
    global $DB;
    if ($cmid <= 0) {
        return null;
    }
    try {
        $row = $DB->get_record('gmk_activity_grading_flag', ['cmid' => $cmid], '*', IGNORE_MISSING);
    } catch (\Exception $e) {
        $row = null;
    }
    return $row ?: null;
}

/**
 * Lightweight boolean variant of gmk_get_activity_grading_flag() for
 * call sites that only need the enabled bit (e.g. the activities-list
 * endpoint which builds the payload for every visible activity).
 *
 * Cheaper than fetching the full row and avoids leaking any other
 * field of the flag to the client.
 *
 * @param int $cmid
 * @return bool
 */
function gmk_get_activity_grading_flag_is_enabled(int $cmid): bool {
    if ($cmid <= 0) {
        return false;
    }
    global $DB;
    try {
        return (int)$DB->get_field('gmk_activity_grading_flag', 'enabled',
            ['cmid' => $cmid], IGNORE_MISSING) === 1;
    } catch (\Exception $e) {
        return false;
    }
}

/**
 * Lista los grupos definidos para una actividad, con sus miembros ya
 * resueltos (userid, fullname, email, picture, avatar url). Pensada para
 * alimentar tanto el panel docente como la UI del estudiante.
 *
 * @param int $cmid
 * @param string $modname 'assign' | 'quiz'
 * @param int|null $foruserid Si se pasa, se rellena ademas el campo
 *                           'current_user_is_member' para cada grupo y se
 *                           marca 'user_current_group_id' a nivel del array.
 * @return array
 */
function gmk_get_activity_groups(int $cmid, string $modname, ?int $foruserid = null): array {
    global $DB, $PAGE;

    $cmid = (int)$cmid;
    if ($cmid <= 0 || !in_array($modname, ['assign', 'quiz'], true)) {
        return [];
    }

    $groups = $DB->get_records('gmk_activity_group',
        ['cmid' => $cmid, 'modname' => $modname], 'timecreated ASC, id ASC');
    if (empty($groups)) {
        return [];
    }

    $groupids = array_keys($groups);

    // Traer todos los miembros de una sola vez (N+1 prevention).
    list($insql, $params) = $DB->get_in_or_equal($groupids, SQL_PARAMS_NAMED, 'gid');
    $members = $DB->get_records_sql(
        "SELECT m.id AS memberid, m.groupid, m.userid, m.joined_at,
                u.firstname, u.lastname, u.email, u.picture, u.imagealt,
                u.firstnamephonetic, u.lastnamephonetic, u.middlename, u.alternatename
           FROM {gmk_activity_group_member} m
           JOIN {user} u ON u.id = m.userid
          WHERE m.groupid $insql",
        $params
    );

    // Indexar por groupid para asignacion rapida.
    $membersbygroup = [];
    foreach ($members as $m) {
        $membersbygroup[(int)$m->groupid][] = $m;
    }

    $usercurrentgroupid = null;
    $out = [];
    foreach ($groups as $g) {
        $memberlist = $membersbygroup[(int)$g->id] ?? [];
        $memberpayload = [];
        foreach ($memberlist as $m) {
            $u = new stdClass();
            $u->id = (int)$m->userid;
            $u->userid = (int)$m->userid;
            $u->fullname = fullname($m);
            $u->email = $m->email;
            $u->joined_at = (int)$m->joined_at;

            // Avatar: misma logica que get_pending_grading.php
            $userobj = new stdClass();
            $userobj->id = (int)$m->userid;
            $userobj->picture = $m->picture;
            $userobj->firstname = $m->firstname;
            $userobj->lastname = $m->lastname;
            $userobj->imagealt = $m->imagealt;
            $userobj->email = $m->email;
            $userpicture = new \user_picture($userobj);
            $userpicture->size = 1;
            $u->avatar = $userpicture->get_url($PAGE)->out(false);

            $memberpayload[] = $u;
            if ($foruserid !== null && (int)$m->userid === $foruserid) {
                $usercurrentgroupid = (int)$g->id;
            }
        }

        $entry = [
            'id'          => (int)$g->id,
            'cmid'        => (int)$g->cmid,
            'modname'     => (string)$g->modname,
            'classid'     => (int)($g->classid ?? 0),
            'name'        => (string)$g->name,
            'maxmembers'  => (int)$g->maxmembers,
            'mode'        => (string)$g->mode,
            'colorindex'  => (int)$g->colorindex,
            'membercount' => count($memberpayload),
            'members'     => $memberpayload,
            'isfull'      => count($memberpayload) >= (int)$g->maxmembers,
            'isempty'     => count($memberpayload) === 0,
        ];
        if ($foruserid !== null) {
            $entry['current_user_is_member'] = ($usercurrentgroupid === (int)$g->id);
        }
        $out[] = $entry;
    }

    return [
        'groups' => $out,
        'user_current_group_id' => $usercurrentgroupid,
    ];
}

/**
 * Resuelve el grupo al que pertenece un estudiante para una actividad dada,
 * o 0 si no pertenece a ninguno.
 *
 * Es el "espejo" de gmk_get_activity_groups cuando solo necesitamos el id.
 *
 * @param int $cmid
 * @param int $userid
 * @return int 0 si no pertenece a ninguno, >0 = gmk_activity_group.id
 */
function gmk_get_user_activity_group(int $cmid, int $userid): int {
    global $DB;
    if ($cmid <= 0 || $userid <= 0) {
        return 0;
    }
    $rec = $DB->get_record_sql(
        "SELECT ag.id
           FROM {gmk_activity_group_member} agm
           JOIN {gmk_activity_group} ag ON ag.id = agm.groupid
          WHERE ag.cmid = :cmid AND agm.userid = :userid",
        ['cmid' => $cmid, 'userid' => $userid],
        IGNORE_MISSING
    );
    return $rec ? (int)$rec->id : 0;
}

/**
 * Une a un estudiante a un grupo, validando cupo y modo. Pensada para el
 * flujo del estudiante; si el grupo esta en 'fixed' el servidor rechaza.
 *
 * Devuelve un array con 'status' ('ok'|'full'|'fixed'|'invalid'|'duplicate'|'error')
 * y, segun el caso, datos utiles para el frontend.
 *
 * @param int $groupid
 * @param int $userid
 * @return array
 */
function gmk_join_activity_group(int $groupid, int $userid): array {
    global $DB;

    $groupid = (int)$groupid;
    $userid  = (int)$userid;
    if ($groupid <= 0 || $userid <= 0) {
        return ['status' => 'invalid', 'message' => 'Parametros invalidos'];
    }

    $group = $DB->get_record('gmk_activity_group', ['id' => $groupid], '*', MUST_EXIST);
    if ((string)$group->mode === 'fixed') {
        return ['status' => 'fixed', 'message' => 'Este grupo lo asigna el docente.'];
    }

    // Ya esta en este grupo? idempotente.
    $already = $DB->get_record('gmk_activity_group_member',
        ['groupid' => $groupid, 'userid' => $userid], 'id', IGNORE_MISSING);
    if ($already) {
        return ['status' => 'duplicate', 'groupid' => $groupid];
    }

    // Ya pertenece a OTRO grupo de la misma actividad? -> sacar primero.
    $other = $DB->get_record_sql(
        "SELECT agm.groupid
           FROM {gmk_activity_group_member} agm
           JOIN {gmk_activity_group} ag ON ag.id = agm.groupid
          WHERE ag.cmid = :cmid AND agm.userid = :userid AND ag.id <> :gid",
        ['cmid' => (int)$group->cmid, 'userid' => $userid, 'gid' => $groupid],
        IGNORE_MISSING
    );
    if ($other) {
        $DB->delete_records('gmk_activity_group_member',
            ['groupid' => (int)$other->groupid, 'userid' => $userid]);
    }

    // Cupo: SELECT count + INSERT sin transaccion seria un race; usamos
    // count() bajo una transaccion corta para que dos inserciones
    // simultaneas no superen el cupo.
    $transaction = $DB->start_delegated_transaction();
    try {
        $count = $DB->count_records('gmk_activity_group_member', ['groupid' => $groupid]);
        if ($count >= (int)$group->maxmembers) {
            $DB->rollback_delegated_transaction($transaction);
            return ['status' => 'full', 'message' => 'El grupo ya esta completo.'];
        }
        $rec = new stdClass();
        $rec->groupid = $groupid;
        $rec->userid = $userid;
        $rec->joined_at = time();
        $DB->insert_record('gmk_activity_group_member', $rec);
        $DB->commit_delegated_transaction($transaction);
    } catch (\Throwable $e) {
        $DB->rollback_delegated_transaction($transaction);
        return ['status' => 'error', 'message' => $e->getMessage()];
    }

    return ['status' => 'ok', 'groupid' => $groupid];
}

/**
 * Saca a un estudiante de su grupo actual en una actividad.
 * Solo aplica si el grupo esta en modo 'open' (los fijos no se pueden
 * abandonar unilateralmente).
 *
 * @param int $cmid
 * @param int $userid
 * @return array
 */
function gmk_leave_activity_group(int $cmid, int $userid): array {
    global $DB;

    $cmid = (int)$cmid;
    $userid = (int)$userid;
    if ($cmid <= 0 || $userid <= 0) {
        return ['status' => 'invalid'];
    }

    $groupid = gmk_get_user_activity_group($cmid, $userid);
    if ($groupid <= 0) {
        return ['status' => 'not_member'];
    }

    $group = $DB->get_record('gmk_activity_group', ['id' => $groupid], 'id, mode', MUST_EXIST);
    if ((string)$group->mode === 'fixed') {
        return ['status' => 'fixed', 'message' => 'No puedes salir de un grupo fijo.'];
    }

    $DB->delete_records('gmk_activity_group_member',
        ['groupid' => $groupid, 'userid' => $userid]);

    return ['status' => 'ok'];
}

/**
 * Devuelve el resumen de notas de los miembros de un grupo para una tarea,
 * usado por save_group_grade para detectar re-calificaciones.
 *
 * @param int $assignmentid
 * @param int $groupid
 * @return array Lista de {userid, currentgrade (o null), timemodified}
 */
function gmk_get_group_existing_grades(int $assignmentid, int $groupid): array {
    global $DB;

    $members = $DB->get_records('gmk_activity_group_member',
        ['groupid' => $groupid], '', 'userid');
    if (empty($members)) {
        return [];
    }

    $userids = array_map('intval', array_keys($members));
    list($insql, $params) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'uid');
    $params['aid'] = (int)$assignmentid;

    // AUDIT FIX 2026-10-08: la query original consultaba {assign_grades},
    // pero save_grade() con attemptnumber=-1 (sin submission previa) NO
    // crea fila en {assign_grades} - solo en {grade_grades}. Eso hacia
    // que el pre-flight NUNCA detectara notas previas y siempre pasara
    // a success, sobrescribiendo sin avisar al docente.
    //
    // Cambio: consultar {grade_grades} via {grade_items}, que es donde
    // Moodle realmente persiste la nota final del assign.
    $rows = $DB->get_records_sql(
        "SELECT gg.userid, gg.finalgrade AS grade, gg.timemodified
           FROM {grade_items} gi
           JOIN {grade_grades} gg ON gg.itemid = gi.id
          WHERE gi.itemtype = 'mod'
            AND gi.itemmodule = 'assign'
            AND gi.iteminstance = :aid
            AND gg.userid $insql",
        $params
    );

    $out = [];
    foreach ($userids as $uid) {
        $out[] = [
            'userid'        => $uid,
            'currentgrade'  => isset($rows[$uid]) ? (float)$rows[$uid]->grade : null,
            'timemodified'  => isset($rows[$uid]) ? (int)$rows[$uid]->timemodified : 0,
        ];
    }
    return $out;
}

// =============================================================================
// Fin calificacion grupal - helpers
// =============================================================================

/**
 * Get student attendance summary (absence count).
 * @param int $userid
 * @param int $classid
 * @return array
 */
function gmk_get_student_attendance_summary($userid, $classid) {
    global $DB;

    try {
        $class = $DB->get_record('gmk_class', ['id' => $classid], '*', MUST_EXIST);
        
        // Find attendance instances
        $all_atts = $DB->get_records('attendance', ['course' => $class->courseid], '', 'id');
        if (empty($all_atts) && !empty($class->corecourseid)) {
            $all_atts = $DB->get_records('attendance', ['course' => $class->corecourseid], '', 'id');
        }
        
        if (empty($all_atts)) {
            return ['absences' => 0];
        }
        
        $att = reset($all_atts);
        
        // Get statuses that count as absence (grade 0 and not marked as 'Excused' if possible, but grade 0 is a good proxy)
        $statuses = $DB->get_records('attendance_statuses', ['attendanceid' => $att->id]);
        $absence_status_ids = [];
        foreach ($statuses as $s) {
            if ($s->grade <= 0) { // Absences typically have 0 grade
                $absence_status_ids[] = $s->id;
            }
        }
        
        if (empty($absence_status_ids)) {
            return ['absences' => 0];
        }
        
        list($insql, $inparams) = $DB->get_in_or_equal($absence_status_ids, SQL_PARAMS_NAMED, 'abs');
        // Revalidation-week sessions never count as an absence, the same rule
        // absd_get_class_past_session_ids() applies to the alert/blocking
        // system. Without this the teacher-facing counter reported one more
        // absence than the system that actually alerts and blocks.
        $sql = "SELECT COUNT(l.id)
                FROM {attendance_log} l
                JOIN {attendance_sessions} s ON s.id = l.sessionid
                WHERE l.studentid = :userid
                  AND s.attendanceid = :attid
                  AND s.groupid = :groupid
                  AND COALESCE(s.is_revalida, 0) = 0
                  AND l.statusid $insql";
                  
        $inparams['userid'] = $userid;
        $inparams['attid'] = $att->id;
        $inparams['groupid'] = $class->groupid;
        
        $absences = $DB->count_records_sql($sql, $inparams);
        
        return ['absences' => $absences];
    } catch (Exception $e) {
        \gmk_log("Error in gmk_get_student_attendance_summary: " . $e->getMessage());
        return ['absences' => 0];
    }
}
/**
 * Retrieves all unique tags assigned to course modules within a specific course.
 * Used for lesson/label autocomplete in activity creation.
 * 
 * @param int $courseid
 * @return array List of tag names
 */
function gmk_get_course_tags($courseid) {
    global $DB;
    
    $sql = "SELECT DISTINCT t.name
            FROM {tag} t
            JOIN {tag_instance} ti ON ti.tagid = t.id
            JOIN {course_modules} cm ON cm.id = ti.itemid
            WHERE ti.component = 'core'
              AND ti.itemtype = 'course_modules'
              AND cm.course = :courseid";
              
    $records = $DB->get_records_sql($sql, ['courseid' => $courseid]);
    
    $tags = [];
    foreach ($records as $r) {
        $tags[] = $r->name;
    }
    
    return $tags;
}

/**
 * Safely assign tags to a course module, avoiding duplicate key errors.
 *
 * Moodle's core_tag_tag::set_item_tags calls create_if_missing Ã¢â€ â€™ INSERT INTO mdl_tag,
 * which throws dml_write_exception when the tag already exists (duplicate key on tagcollid+name).
 * This wrapper pre-resolves each tag name to its existing rawname in the DB before calling
 * set_item_tags, so no INSERT is attempted for already-existing tags.
 *
 * @param int    $cmid     Course module id
 * @param object $context  context_module instance for $cmid
 * @param array  $tagnames Array of tag raw names (strings)
 */
function gmk_safe_set_item_tags(int $cmid, $context, array $tagnames) {
    global $DB, $USER;

    $tagcollid = $DB->get_field_sql(
        "SELECT tc.id FROM {tag_coll} tc
         JOIN {tag_area} ta ON ta.tagcollid = tc.id
         WHERE ta.component = 'core' AND ta.itemtype = 'course_modules'
         LIMIT 1"
    );

    // Safety net: detect whether the caller provided any non-empty tag.
    // An empty $tagnames array historically caused us to DELETE all existing
    // tag_instances and insert nothing, silently wiping lesson associations
    // when an edit (visibility toggle, name change, file upload) forgot to
    // send tags. Treat an empty payload as "no change" unless there are also
    // no pre-existing tags.
    $hasincoming = false;
    foreach ($tagnames as $_probe) {
        if (trim((string)$_probe) !== '') {
            $hasincoming = true;
            break;
        }
    }
    $existing = $DB->get_records('tag_instance', [
        'component' => 'core',
        'itemtype'  => 'course_modules',
        'itemid'    => $cmid,
        'contextid' => $context->id,
    ], '', 'tagid');
    $hasexisting = !empty($existing);
    if (!$hasincoming && $hasexisting) {
        // Caller did not provide any tag and there ARE existing ones:
        // leave them untouched (safer default for plugin edits).
        return;
    }

    $DB->delete_records('tag_instance', [
        'component' => 'core',
        'itemtype'  => 'course_modules',
        'itemid'    => $cmid,
        'contextid' => $context->id,
    ]);

    $cleaned = [];
    foreach ($tagnames as $rawtag) {
        $rawtag = trim((string)$rawtag);
        if ($rawtag === '') {
            continue;
        }
        $rawtag = preg_replace('/\s+/', ' ', $rawtag);
        $normalizedtag = core_text::strtolower($rawtag);
        $cleaned[$normalizedtag] = $rawtag;
    }

    $now = time();
    $tagcolumns = $DB->get_columns('tag');
    $fallbackcollid = (int)($tagcollid ?: 1);

    foreach ($cleaned as $normalized => $raw) {
        $tag = null;
        if ($tagcollid) {
            $tag = $DB->get_record('tag', ['tagcollid' => $tagcollid, 'name' => $normalized], 'id', IGNORE_MISSING);
        }
        if (!$tag) {
            $tag = $DB->get_record('tag', ['name' => $normalized], 'id', IGNORE_MISSING);
        }

        if (!$tag) {
            $newrec = new stdClass();
            if (isset($tagcolumns['isstandard'])) {
                $newrec->isstandard = 0;
            }
            if (isset($tagcolumns['userid'])) {
                $newrec->userid = !empty($USER->id) ? (int)$USER->id : 0;
            }
            if (isset($tagcolumns['usermodified'])) {
                $newrec->usermodified = !empty($USER->id) ? (int)$USER->id : 0;
            }
            if (isset($tagcolumns['tagcollid'])) {
                $newrec->tagcollid = $fallbackcollid;
            }
            if (isset($tagcolumns['rawname'])) {
                $newrec->rawname = $raw;
            }
            if (isset($tagcolumns['name'])) {
                $newrec->name = $normalized;
            }
            if (isset($tagcolumns['description'])) {
                $newrec->description = '';
            }
            if (isset($tagcolumns['descriptionformat'])) {
                $newrec->descriptionformat = FORMAT_HTML;
            }
            if (isset($tagcolumns['flag'])) {
                $newrec->flag = 0;
            }
            if (isset($tagcolumns['timecreated'])) {
                $newrec->timecreated = $now;
            }
            if (isset($tagcolumns['timemodified'])) {
                $newrec->timemodified = $now;
            }

            try {
                $tagid = $DB->insert_record('tag', $newrec);
            } catch (dml_write_exception $e) {
                $msg = core_text::strtolower((string)$e->getMessage());
                $isduplicate = (strpos($msg, 'duplicate') !== false || strpos($msg, 'duplicado') !== false);
                if ($isduplicate) {
                    $tag = $DB->get_record('tag', ['tagcollid' => $fallbackcollid, 'name' => $normalized], 'id', IGNORE_MISSING);
                    $tagid = $tag ? $tag->id : null;
                } else {
                    throw $e;
                }
            }
        } else {
            $tagid = $tag->id;
        }

        if (!$tagid) {
            continue;
        }

        $ti = new stdClass();
        $ti->tagid        = $tagid;
        $ti->component    = 'core';
        $ti->itemtype     = 'course_modules';
        $ti->itemid       = $cmid;
        $ti->contextid    = $context->id;
        $ti->ordering     = 0;
        $ti->timecreated  = $now;
        $ti->timemodified = $now;
        try {
            $DB->insert_record('tag_instance', $ti);
        } catch (dml_write_exception $e) {
            $msg = strtolower((string)$e->getMessage());
            if (strpos($msg, 'duplicate') === false && strpos($msg, 'duplicado') === false) {
                throw $e;
            }
        }
    }
}

/**
 * Returns the Moodle file storage component and filearea for a given module name.
 * Used to store teacher-attached files on the activity intro/description.
 *
 * @param string $modname  e.g. 'resource', 'assign', 'quiz', 'forum'
 * @return array|null  ['component' => '...', 'filearea' => '...', 'itemid' => 0] or null if unsupported
 */
function gmk_get_module_fileinfo(string $modname): ?array {
    $map = [
        'resource' => ['component' => 'mod_resource', 'filearea' => 'content',           'itemid' => 0],
        'assign'   => ['component' => 'mod_assign',   'filearea' => 'introattachment',    'itemid' => 0],
        'quiz'     => ['component' => 'mod_quiz',     'filearea' => 'introattachment',    'itemid' => 0],
        'forum'    => ['component' => 'mod_forum',    'filearea' => 'attachment',         'itemid' => 0],
    ];
    return $map[$modname] ?? null;
}

/**
 * Sanitizes a "ratio" admin setting into a normalized float in [0, 1].
 *
 * Why this exists: admin_setting_configtext with PARAM_FLOAT was rejecting
 * valid decimals (e.g. "0,70" sent from locales using comma as decimal
 * separator, or just the strict regex match failing in some Moodle versions).
 * The fix is to store the raw string and normalize here. This helper:
 *
 *  - Accepts ".", "," and locale-style "0,70" / "0.70"
 *  - Treats values strictly greater than 1 (and <= 100) as percentages
 *    (e.g. "70" -> 0.70). Values > 100 are kept as-is and clamped downstream.
 *  - Clamps to the [0, 1] range
 *  - Falls back to the supplied default when the value cannot be parsed
 *
 * @param mixed $raw Raw stored value (string|int|float|null).
 * @param float $default Fallback used when value is empty/invalid.
 * @return float Normalized ratio in [0, 1].
 */
function local_grupomakro_core_bbb_ratio($raw, float $default): float {
    if ($raw === null || $raw === '') {
        return $default;
    }
    // Normalize decimal separator: turn "0,70" or " 0.70 " into "0.70".
    $s = trim((string)$raw);
    // Strip thousands separators if the user typed something like "1.234,56".
    // Heuristic: if there's both "." and ",", the rightmost one is the decimal.
    if (strpos($s, ',') !== false && strpos($s, '.') !== false) {
        $s = str_replace('.', '', $s);
        $s = str_replace(',', '.', $s);
    } else {
        // Only one kind of separator; treat "," as decimal separator too.
        $s = str_replace(',', '.', $s);
    }
    // Reject anything that isn't a number.
    if (!is_numeric($s)) {
        return $default;
    }
    $value = (float)$s;
    // Heuristic: a value in (1, 100] is almost certainly an admin typing a
    // percentage without the decimal (e.g. "70" for 70%). Anything > 100 is
    // either a typo or already meant as a fraction we cannot repair, so we
    // let the clamp handle it.
    if ($value > 1.0 && $value <= 100.0) {
        $value = $value / 100.0;
    }
    // Clamp to a sane range. A ratio cannot be negative; 1 means full duration.
    if ($value < 0.0) {
        $value = 0.0;
    }
    if ($value > 1.0) {
        $value = 1.0;
    }
    return $value;
}

/**
 * Helper: tells whether a gmk_class_schedules row "matches" a given ISO weekday (1=Mon..7=Sun).
 *
 * The `day` column may be stored as:
 *   - numeric: '1'..'7' (ISO) or '0'..'6' (legacy bitmask)
 *   - text:    'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'
 *   - text:    'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'
 *
 * @param stdClass $schedule Row with at least a `day` field.
 * @param int      $isoDay   ISO weekday 1..7 (date('N', $timestamp)).
 * @return bool
 */
function gmk_schedule_day_matches_iso(stdClass $schedule, int $isoDay): bool {
    $dayKey = strtolower(trim((string)($schedule->day ?? '')));
    if ($dayKey === '') {
        return false;
    }
    // Numeric ISO (1..7).
    if (is_numeric($dayKey) && (int)$dayKey >= 1 && (int)$dayKey <= 7) {
        return (int)$dayKey === $isoDay;
    }
    // Legacy bitmask (0..6, Mon=0). Skip: a single bitmask cannot match a single weekday reliably
    // (it represents a set of weekdays). We only treat it as a match if it has exactly one bit
    // and that bit corresponds to the ISO day.
    if (is_numeric($dayKey) && (int)$dayKey >= 0 && (int)$dayKey <= 6) {
        $bit = (int)$dayKey;
        $isoFromBit = $bit + 1;
        return $isoFromBit === $isoDay;
    }
    static $textToIso = [
        'lunes' => 1, 'martes' => 2, 'miercoles' => 3, 'jueves' => 4,
        'viernes' => 5, 'sabado' => 6, 'domingo' => 7,
        'miércoles' => 3, 'sábado' => 6,
        'mon' => 1, 'tue' => 2, 'wed' => 3, 'thu' => 4, 'fri' => 5, 'sat' => 6, 'sun' => 7,
        'monday' => 1, 'tuesday' => 2, 'wednesday' => 3, 'thursday' => 4,
        'friday' => 5, 'saturday' => 6, 'sunday' => 7,
    ];
    if (isset($textToIso[$dayKey])) {
        return $textToIso[$dayKey] === $isoDay;
    }
    // Strip diacritics and retry.
    $noAccents = strtr($dayKey, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);
    if (isset($textToIso[$noAccents])) {
        return $textToIso[$noAccents] === $isoDay;
    }
    return false;
}

/**
 * Copy an existing attendance_sessions row to one or more user-supplied target
 * dates/hours. Each copy creates its own attendance_sessions row, its own BBB
 * module (when the source had one and/or the class is virtual/mixed), and its
 * own gmk_bbb_attendance_relation row.
 *
 * Strictly additive: the source session is never modified or deleted.
 * Extends gmk_class.enddate if any target date is beyond it.
 * Appends each target date to gmk_class_schedules.assigned_dates for the
 * matching weekday schedule row.
 *
 * @param array $params {
 *   @var int    $classId         gmk_class.id
 *   @var int    $sourceSessionId attendance_sessions.id
 *   @var array  $dates           list of ['date'=>'YYYY-MM-DD','initTime'=>'HH:MM','endTime'=>'HH:MM']
 * }
 * @return array  ['created' => [['date','sessId','bbbCmid']], 'enddate' => int]
 * @throws moodle_exception
 */
function gmk_copy_class_activity(array $params): array {
    global $DB, $USER, $CFG;

    date_default_timezone_set('America/Panama');

    $classId       = (int)($params['classId'] ?? 0);
    $sourceSessId  = (int)($params['sourceSessionId'] ?? 0);
    $dates         = $params['dates'] ?? [];

    if ($classId <= 0 || $sourceSessId <= 0) {
        throw new moodle_exception('error_invalid_parameters', 'local_grupomakro_core');
    }
    if (!is_array($dates) || empty($dates)) {
        throw new moodle_exception('error_invalid_dates_count', 'local_grupomakro_core');
    }
    if (count($dates) > 20) {
        throw new moodle_exception('error_too_many_dates', 'local_grupomakro_core', '', 20);
    }

    if (is_class_closed($classId)) {
        throw new moodle_exception('error_class_closed_modification', 'local_grupomakro_core');
    }

    // Load enriched class.
    $classes = list_classes(['id' => $classId]);
    if (empty($classes[$classId])) {
        throw new moodle_exception('error_class_not_found', 'local_grupomakro_core');
    }
    $class = $classes[$classId];
    $class->course  = get_course($class->corecourseid);
    $class->courseid = $class->corecourseid;
    // Columns this function really changes (see the targeted save at the end).
    $classBbbTouched = false;
    $classEndTouched = false;

    // Resolve modules + section number.
    $BBBmoduleId        = (int)$DB->get_field('modules', 'id', ['name' => 'bigbluebuttonbn']);
    $attendanceCm       = get_coursemodule_from_id('attendance', $class->attendancemoduleid, 0, false, MUST_EXIST);
    $attendanceRecord   = $DB->get_record('attendance', ['id' => $attendanceCm->instance], '*', MUST_EXIST);
    $classSectionNumber = (int)$DB->get_field('course_sections', 'section', ['id' => $class->coursesectionid]);

    // Source session must belong to this class.
    $sourceSession = $DB->get_record('attendance_sessions', ['id' => $sourceSessId], '*', MUST_EXIST);
    if ((int)$sourceSession->attendanceid !== (int)$attendanceRecord->id) {
        // The session is not part of this class. Refuse.
        throw new moodle_exception('error_invalid_source_session', 'local_grupomakro_core');
    }

    // Source relation (does source BBB exist?).
    $sourceRelation = $DB->get_record('gmk_bbb_attendance_relation', ['attendancesessionid' => $sourceSessId]);
    $sourceHasBBB   = !empty($sourceRelation) && !empty($sourceRelation->bbbmoduleid);
    $classNeedsBBB  = ((string)$class->type !== '0') || $sourceHasBBB;

    // Pre-validate every requested date.
    $todayTs = strtotime(date('Y-m-d') . ' 00:00:00');
    $prepared = [];
    $duplicates = [];
    foreach ($dates as $d) {
        if (empty($d['date']) || empty($d['initTime']) || empty($d['endTime'])) {
            throw new moodle_exception('error_invalid_dates_count', 'local_grupomakro_core');
        }
        $dateStr = trim((string)$d['date']);
        $initStr = trim((string)$d['initTime']);
        $endStr  = trim((string)$d['endTime']);

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)) {
            throw new moodle_exception('error_invalid_date_format', 'local_grupomakro_core', '', $dateStr);
        }
        if (!preg_match('/^\d{2}:\d{2}$/', $initStr) || !preg_match('/^\d{2}:\d{2}$/', $endStr)) {
            throw new moodle_exception('error_invalid_time_format', 'local_grupomakro_core');
        }
        $startTS = strtotime($dateStr . ' ' . $initStr);
        $endTS   = strtotime($dateStr . ' ' . $endStr);
        if (!$startTS || !$endTS) {
            throw new moodle_exception('error_invalid_date_format', 'local_grupomakro_core', '', $dateStr);
        }
        if ($startTS >= $endTS) {
            throw new moodle_exception('error_invalid_time_range', 'local_grupomakro_core', '', $dateStr);
        }
        // NOTE: past dates are intentionally allowed — copying/creating sessions on dates that
        // already passed is a valid use case (backfilling attendance for a session that was held).
        if ($DB->record_exists('attendance_sessions', [
            'attendanceid' => $attendanceRecord->id,
            'groupid'      => $class->groupid,
            'sessdate'     => $startTS,
        ])) {
            $duplicates[] = $dateStr;
            continue;
        }
        $prepared[] = [
            'dateStr' => $dateStr,
            'initStr' => $initStr,
            'endStr'  => $endStr,
            'startTS' => $startTS,
            'endTS'   => $endTS,
        ];
    }

    if (!empty($duplicates)) {
        throw new moodle_exception('error_duplicate_sessions', 'local_grupomakro_core', '', implode(', ', $duplicates));
    }
    if (empty($prepared)) {
        throw new moodle_exception('error_invalid_dates_count', 'local_grupomakro_core');
    }

    $attendanceStructure = new \mod_attendance_structure($attendanceRecord, $attendanceCm, $class->course);

    $transaction = $DB->start_delegated_transaction();
    $created = [];
    try {
        foreach ($prepared as $p) {
            $startTS  = $p['startTS'];
            $endTS    = $p['endTS'];
            $duration = $endTS - $startTS;

            // (a) Create BBB if needed.
            $bbbInfo = null;
            if ($classNeedsBBB) {
                $bbbInfo = create_big_blue_button_activity($class, $startTS, $endTS, $BBBmoduleId, $classSectionNumber);
                // Defensive: ensure the new cm sits in the correct course section
                // (add_moduleinfo can create an orphan section if cache is stale).
                if (!empty($class->coursesectionid) && function_exists('gmk_ensure_cmid_in_section_sequence')) {
                    gmk_ensure_cmid_in_section_sequence((int)$class->coursesectionid, (int)$bbbInfo->coursemodule);
                }
            }

            // (b) Create attendance_sessions row.
            $sessionObj = create_attendance_session_object($class, $startTS, $duration, $bbbInfo);
            $newSessId  = $attendanceStructure->add_session($sessionObj);

            // (c) Insert relation if there is a BBB.
            if ($bbbInfo) {
                $rel = new stdClass();
                $rel->attendancesessionid = $newSessId;
                $rel->bbbmoduleid         = $bbbInfo->coursemodule;
                $rel->bbbid               = $bbbInfo->instance;
                $rel->classid             = $class->id;
                $rel->attendancemoduleid  = $attendanceCm->id;
                $rel->attendanceid        = $attendanceRecord->id;
                $rel->sectionid           = $class->coursesectionid;
                $rel->usermodified        = $USER->id ?? 0;
                $rel->timecreated         = time();
                $rel->timemodified        = time();
                $DB->insert_record('gmk_bbb_attendance_relation', $rel);
            }

            // (d) APPEND cmid to gmk_class.bbbmoduleids (CSV).
            if ($bbbInfo) {
                $cmids = $class->bbbmoduleids ? array_filter(explode(',', $class->bbbmoduleids)) : [];
                $cmids[] = (int)$bbbInfo->coursemodule;
                $cmids   = array_values(array_unique(array_map('intval', $cmids)));
                $class->bbbmoduleids = implode(',', $cmids);
                $classBbbTouched = true;
            }

            // (e) Extend enddate if needed.
            if ($endTS > (int)$class->enddate) {
                $class->enddate = $endTS;
                $classEndTouched = true;
            }

            // (f) Append date to gmk_class_schedules.assigned_dates for the matching weekday.
            $isoDay = (int)date('N', $startTS);
            $schedules = $DB->get_records('gmk_class_schedules', ['classid' => $class->id]);
            foreach ($schedules as $s) {
                if (!gmk_schedule_day_matches_iso($s, $isoDay)) {
                    continue;
                }
                $assigned = !empty($s->assigned_dates) ? json_decode($s->assigned_dates, true) : [];
                if (!is_array($assigned)) {
                    $assigned = [];
                }
                if (!in_array($p['dateStr'], $assigned, true)) {
                    $assigned[] = $p['dateStr'];
                    sort($assigned);
                    $s->assigned_dates = json_encode(array_values($assigned));
                    $s->timemodified   = time();
                    $DB->update_record('gmk_class_schedules', $s);
                }
            }

            $created[] = [
                'date'    => $p['dateStr'],
                'sessId'  => (int)$newSessId,
                'bbbCmid' => $bbbInfo ? (int)$bbbInfo->coursemodule : null,
            ];
        }

        $class->timemodified = time();
        // Persist ONLY the columns this function changes. $class is the enriched
        // object from list_classes(): there periodid is remapped to the plan level
        // and courseid was just set to the Moodle course id, both for display.
        // Saving the whole object wrote those values over the real columns (22
        // classes lost their institutional period on 2026-10-23).
        $classUpd = new \stdClass();
        $classUpd->id = (int)$class->id;
        if ($classBbbTouched) {
            $classUpd->bbbmoduleids = $class->bbbmoduleids;
        }
        if ($classEndTouched) {
            $classUpd->enddate = $class->enddate;
        }
        $classUpd->timemodified = $class->timemodified;
        $DB->update_record('gmk_class', $classUpd);
        $transaction->allow_commit();
    } catch (\Throwable $e) {
        $transaction->rollback($e);
        throw $e;
    }

    // Invalidate course cache (best-effort).
    if (!empty($class->corecourseid) && function_exists('rebuild_course_cache')) {
        rebuild_course_cache((int)$class->corecourseid, true);
    }
    // Invalidate the caches that actually serve the calendar and the dashboard.
    gmk_invalidate_schedule_caches((int)$class->id);

    gmk_log('INFO: gmk_copy_class_activity class ' . $class->id
        . ' copied session ' . $sourceSessId . ' into ' . count($created) . ' new sessions');

    return [
        'created' => $created,
        'enddate' => (int)$class->enddate,
        'classId' => $class->id,
    ];
}

/**
 * Delete an attendance_sessions row and, when present, its associated BBB
 * course_module + bigbluebuttonbn instance + gmk_bbb_attendance_relation row.
 *
 * Refuses when the session has attendance_log records unless force=true.
 * Always writes a JSON backup to $CFG->dataroot/local_grupomakro_core/deleted_sessions/
 * before mutating anything.
 *
 * @param array $params {
 *   @var int $classId   gmk_class.id
 *   @var int $sessionId attendance_sessions.id
 *   @var bool $force    Delete attendance_log rows if present.
 * }
 * @return array ['deleted' => ['sessionId','bbbCmid','logsDeleted'], 'backupPath' => string]
 * @throws moodle_exception
 */
function gmk_delete_class_activity(array $params): array {
    global $DB, $CFG, $USER;

    date_default_timezone_set('America/Panama');

    $classId   = (int)($params['classId'] ?? 0);
    $sessionId = (int)($params['sessionId'] ?? 0);
    $force     = !empty($params['force']);

    if ($classId <= 0 || $sessionId <= 0) {
        throw new moodle_exception('error_invalid_parameters', 'local_grupomakro_core');
    }

    if (is_class_closed($classId)) {
        throw new moodle_exception('error_class_closed_modification', 'local_grupomakro_core');
    }

    // Load class + attendance context.
    $classes = list_classes(['id' => $classId]);
    if (empty($classes[$classId])) {
        throw new moodle_exception('error_class_not_found', 'local_grupomakro_core');
    }
    $class = $classes[$classId];

    $attendanceCm     = get_coursemodule_from_id('attendance', $class->attendancemoduleid, 0, false, MUST_EXIST);
    $attendanceRecord = $DB->get_record('attendance', ['id' => $attendanceCm->instance], '*', MUST_EXIST);

    $session = $DB->get_record('attendance_sessions', ['id' => $sessionId], '*', MUST_EXIST);
    if ((int)$session->attendanceid !== (int)$attendanceRecord->id) {
        throw new moodle_exception('error_invalid_source_session', 'local_grupomakro_core');
    }

    // Pre-check: refuse if logs exist and force=false.
    $logCount = (int)$DB->count_records('attendance_log', ['sessionid' => $sessionId]);
    if ($logCount > 0 && !$force) {
        throw new moodle_exception('error_session_has_logs', 'local_grupomakro_core', '', $logCount);
    }

    // Capture relations BEFORE the transaction (we need the bbbmoduleid for cleanup).
    $relations = $DB->get_records('gmk_bbb_attendance_relation', ['attendancesessionid' => $sessionId]);
    $bbbCmid   = null;
    foreach ($relations as $rel) {
        if (!empty($rel->bbbmoduleid)) {
            $bbbCmid = (int)$rel->bbbmoduleid;
            break;
        }
    }

    // Backup to JSON file in dataroot.
    $backupDir = $CFG->dataroot . '/local_grupomakro_core/deleted_sessions';
    if (!is_dir($backupDir)) {
        @mkdir($backupDir, 0777, true);
    }
    $backupPath = $backupDir . '/deleted_session_' . $sessionId . '_' . date('Ymd_His') . '.json';
    $backupData = [
        'deleted_at'    => date('c'),
        'deleted_by'    => $USER->id ?? 0,
        'session'       => $session,
        'logs'          => $DB->get_records('attendance_log', ['sessionid' => $sessionId]),
        'relations'     => $relations,
        'bbb_module'    => $bbbCmid
            ? $DB->get_record_sql(
                "SELECT b.*, cm.section AS cm_section
                   FROM {bigbluebuttonbn} b
                   JOIN {course_modules} cm ON cm.instance = b.id
                  WHERE cm.id = ?",
                [$bbbCmid]
            )
            : null,
        'class'         => ['id' => $class->id, 'name' => $class->name],
    ];
    file_put_contents($backupPath, json_encode($backupData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

    // Mutate inside a delegated transaction.
    $transaction = $DB->start_delegated_transaction();
    try {
        // 1) Logs.
        if ($logCount > 0) {
            $DB->delete_records('attendance_log', ['sessionid' => $sessionId]);
        }

        // 2) Calendar event for the attendance session (use the helper that
        //    sidesteps the broken mod_attendance session_deleted event).
        require_once($CFG->dirroot . '/mod/attendance/classes/calendar_helpers.php');
        if (function_exists('attendance_delete_calendar_events')) {
            attendance_delete_calendar_events([$sessionId]);
        }

        // 3) Relation rows.
        $DB->delete_records('gmk_bbb_attendance_relation', ['attendancesessionid' => $sessionId]);

        // 4) Attendance session row.
        $DB->delete_records('attendance_sessions', ['id' => $sessionId]);
        // Its logs are gone: re-sync the stored grade of the class students.
        gmk_queue_class_grade_sync((int)$classId);

        // 5) BBB module (if any). course_delete_module handles events, completion,
        //    grade items and the course_sections sequence.
        if ($bbbCmid) {
            // Wrap in try/catch: course_delete_module can throw if the meeting is
            // still active on BBB server; we still want to remove the row from
            // course_modules so the UI is consistent.
            try {
                course_delete_module($bbbCmid);
            } catch (\Throwable $e) {
                gmk_log('WARN: gmk_delete_class_activity course_delete_module failed for cmid=' . $bbbCmid
                    . ': ' . $e->getMessage() . '. Falling back to raw SQL.');
                // Manual cleanup as a safety net.
                if (function_exists('attendance_delete_calendar_events')) {
                    $DB->delete_records('event', ['instance' => $bbbCmid, 'modulename' => 'bigbluebuttonbn']);
                }
                $otherSection = (int)$DB->get_field('course_modules', 'section', ['id' => $bbbCmid]);
                if ($otherSection) {
                    $otherSec = $DB->get_record('course_sections', ['id' => $otherSection], 'id,sequence');
                    if ($otherSec && !empty($otherSec->sequence)) {
                        $arr = array_filter(explode(',', $otherSec->sequence), fn($x) => (int)$x !== $bbbCmid);
                        $DB->set_field('course_sections', 'sequence', implode(',', $arr), ['id' => $otherSection]);
                    }
                }
                $DB->delete_records('course_modules', ['id' => $bbbCmid]);
                $DB->delete_records('bigbluebuttonbn', ['id' => $DB->get_field('course_modules', 'instance', ['id' => $bbbCmid])]);
            }

            // Pull cmid from gmk_class.bbbmoduleids (CSV).
            $current = $DB->get_field('gmk_class', 'bbbmoduleids', ['id' => $classId]);
            $cmids = $current ? array_filter(explode(',', $current)) : [];
            $cmids = array_values(array_filter(array_map('intval', $cmids), fn($c) => $c !== $bbbCmid));
            $class->bbbmoduleids = $cmids ? implode(',', $cmids) : null;
            $class->timemodified = time();
            // Only the columns this function changes: $class is the enriched list_classes()
            // object (periodid remapped to the plan level), saving it whole corrupted the
            // institutional period of every class a session was deleted from.
            $DB->update_record('gmk_class', (object)[
                'id'            => (int)$class->id,
                'bbbmoduleids'  => $class->bbbmoduleids,
                'timemodified'  => $class->timemodified,
            ]);

            // If no remaining session exists for the deleted date in this class,
            // drop the date from assigned_dates so the planning layer stays consistent.
            $deletedDateStr = date('Y-m-d', $session->sessdate);
            $remainingOnDate = $DB->count_records_sql(
                "SELECT COUNT(*) FROM {attendance_sessions}
                  WHERE attendanceid = ? AND groupid = ? AND sessdate = ?",
                [$attendanceRecord->id, $class->groupid, $session->sessdate]
            );
            if ($remainingOnDate === 0) {
                $deletedIsoDay = (int)date('N', $session->sessdate);
                $schedules = $DB->get_records('gmk_class_schedules', ['classid' => $class->id]);
                foreach ($schedules as $s) {
                    if (!gmk_schedule_day_matches_iso($s, $deletedIsoDay)) {
                        continue;
                    }
                    $assigned = !empty($s->assigned_dates) ? json_decode($s->assigned_dates, true) : [];
                    if (!is_array($assigned)) $assigned = [];
                    $newAssigned = array_values(array_filter($assigned, fn($d) => $d !== $deletedDateStr));
                    if (count($newAssigned) !== count($assigned)) {
                        $s->assigned_dates = json_encode($newAssigned);
                        $s->timemodified = time();
                        $DB->update_record('gmk_class_schedules', $s);
                    }
                }
            }
        }

        $transaction->allow_commit();
    } catch (\Throwable $e) {
        $transaction->rollback($e);
        throw $e;
    }

    // Cache invalidation.
    if (!empty($class->corecourseid) && function_exists('rebuild_course_cache')) {
        rebuild_course_cache((int)$class->corecourseid, true);
    }
    gmk_invalidate_schedule_caches((int)$classId);

    gmk_log('INFO: gmk_delete_class_activity class=' . $classId . ' session=' . $sessionId
        . ' bbbcmid=' . ($bbbCmid ?? 'null') . ' logs=' . $logCount);

    return [
        'deleted' => [
            'sessionId'   => $sessionId,
            'bbbCmid'     => $bbbCmid,
            'logsDeleted' => $logCount,
        ],
        'backupPath' => $backupPath,
    ];
}

