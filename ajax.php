<?php

define('AJAX_SCRIPT', true);

// Try multiple levels up to find config.php
$config_path = __DIR__ . '/../../config.php';
if (!file_exists($config_path)) {
    $config_path = __DIR__ . '/../../../config.php';
}

require_once($config_path);
require_once($CFG->dirroot . '/local/grupomakro_core/locallib.php');

use local_grupomakro_core\external\teacher\create_express_activity;
use local_grupomakro_core\external\teacher\get_pending_grading;
use local_grupomakro_core\external\teacher\save_grade;
use local_grupomakro_core\external\teacher\save_group_grade;
use local_grupomakro_core\external\teacher\save_group_quiz_grade;
use local_grupomakro_core\external\teacher\activity_group_list;
use local_grupomakro_core\external\teacher\activity_group_create;
use local_grupomakro_core\external\teacher\activity_group_update_members;
use local_grupomakro_core\external\teacher\activity_group_delete;
use local_grupomakro_core\external\teacher\activity_group_set_mode;
use local_grupomakro_core\external\teacher\activity_grading_flag_set;
use local_grupomakro_core\external\student\activity_group_join;
use local_grupomakro_core\external\student\activity_group_leave;
use local_grupomakro_core\external\student\activity_group_list_for_student;
use local_grupomakro_core\external\student\get_student_info;
use local_grupomakro_core\external\student\update_status;
use local_grupomakro_core\external\student\sync_progress;
use local_grupomakro_core\external\teacher\get_dashboard_data;
use PhpOffice\PhpSpreadsheet\IOFactory;


if (!function_exists('gmk_log')) {
    // Defined in locallib.php
}

$action = optional_param('action', '', PARAM_ALPHANUMEXT);
header('Content-Type: application/json'); // Enforce JSON for this AJAX script

// JSON Request Handling (for Axios).
// Parseamos el body SIEMPRE que llegue application/json, independiente de
// si $action viene en la URL o en el body. Antes este bloque estaba
// dentro de `if (empty($action))` lo que SKIPEABA el parseo cuando el
// JS enviaba la action en el query string (patron usado por TODOS los
// componentes Vue de este plugin: ajax.php?action=local_grupomakro_xxx).
// Resultado: las keys del body (incluido sesskey) nunca llegaban a
// $_POST, external_api::call_external_function() lanzaba
// "Un parametro necesario (sesskey) faltaba" y el JS fallaba con
// "Cannot read properties of undefined (reading 'M_ID')" porque la
// respuesta era un HTML de error de Moodle en vez de JSON.
$rawInput = file_get_contents('php://input');
if (!empty($rawInput)) {
    $jsonData = json_decode($rawInput, true);
    if (is_array($jsonData)) {
        // Si action viene en el body (legacy), usarlo como fallback solo
        // si el param URL estaba vacio.
        if (empty($action) && isset($jsonData['action']) && is_string($jsonData['action'])) {
            $action = clean_param($jsonData['action'], PARAM_ALPHANUMEXT);
        }
        // Extraer todas las root keys a $_POST/$_REQUEST para que
        // optional_param/required_param las encuentre.
        foreach ($jsonData as $key => $value) {
            $_POST[$key] = $_REQUEST[$key] = $value;
        }
        // Flatten 'args' por compatibilidad con WS que esperan args anidados.
        if (isset($jsonData['args']) && is_array($jsonData['args'])) {
            foreach ($jsonData['args'] as $key => $value) {
                $_POST[$key] = $_REQUEST[$key] = $value;
            }
        }
    }
}

require_login();
$context = context_system::instance();
$PAGE->set_context($context);

$response = [
    'status' => 'error',
    'message' => 'Invalid action.'
];

if (!function_exists('call_announcement_ajax')) {
    /**
     * Bridge helper used by the announcement AJAX actions. Reads the raw
     * JSON payload (POST body) and forwards the args to the corresponding
     * external WS class execute() method, mirroring the generic dispatcher
     * at the bottom of this file but living inline so it works for write
     * operations too.
     *
     * @param string $kind One of: create_message, admin_list_messages,
     *                     get_message_stats, list_message_recipients,
     *                     set_message_active, get_pending_admin_messages,
     *                     acknowledge_admin_message.
     * @return array{
     *     status: 'success'|'error',
     *     data: mixed,
     *     message: ?string
     * }
     */
    function call_announcement_ajax(string $kind): array {
        try {
            $rawInput = file_get_contents('php://input');
            $jsonData = $rawInput ? json_decode($rawInput, true) : null;
            $args = ($jsonData && isset($jsonData['args']) && is_array($jsonData['args']))
                ? $jsonData['args']
                : [];
            switch ($kind) {
                case 'create_message':
                    $res = \local_grupomakro_core\external\admin\announcement\create_message::execute(
                        (string)($args['title']             ?? ''),
                        (string)($args['messagetext']       ?? ''),
                        (string)($args['messagetype']       ?? 'info'),
                        (string)($args['audience_scope']    ?? 'all'),
                        (int)($args['audience_careerid']     ?? 0),
                        (int)($args['audience_groupid']      ?? 0),
                        (bool)($args['require_ack']         ?? true),
                        (string)($args['ack_label']         ?? ''),
                        (int)($args['priority']              ?? 50),
                        (int)($args['starts_at']             ?? 0),
                        (int)($args['ends_at']               ?? 0)
                    );
                    return ['status' => 'success', 'data' => $res, 'message' => null];
                case 'admin_list_messages':
                    $res = \local_grupomakro_core\external\admin\announcement\admin_list_messages::execute();
                    return ['status' => 'success', 'data' => $res, 'message' => null];
                case 'get_message_stats':
                    $res = \local_grupomakro_core\external\admin\announcement\get_message_stats::execute(
                        (int)($args['messageid'] ?? 0)
                    );
                    return ['status' => 'success', 'data' => $res, 'message' => null];
                case 'list_message_recipients':
                    $res = \local_grupomakro_core\external\admin\announcement\list_message_recipients::execute(
                        (int)($args['messageid'] ?? 0)
                    );
                    return ['status' => 'success', 'data' => $res, 'message' => null];
                case 'set_message_active':
                    $res = \local_grupomakro_core\external\admin\announcement\set_message_active::execute(
                        (int)($args['messageid'] ?? 0),
                        (bool)($args['active'] ?? false)
                    );
                    return ['status' => 'success', 'data' => $res, 'message' => null];
                case 'get_pending_admin_messages':
                    $res = \local_grupomakro_core\external\student\get_pending_admin_messages::execute(
                        (int)($args['userid'] ?? 0)
                    );
                    return ['status' => 'success', 'data' => $res, 'message' => null];
                case 'acknowledge_admin_message':
                    $res = \local_grupomakro_core\external\student\acknowledge_admin_message::execute(
                        (int)($args['userid'] ?? 0),
                        (int)($args['messageid'] ?? 0),
                        (bool)($args['accept'] ?? true)
                    );
                    return ['status' => 'success', 'data' => $res, 'message' => null];
                default:
                    return ['status' => 'error', 'data' => null, 'message' => 'unknown_kind'];
            }
        } catch (\Throwable $e) {
            return ['status' => 'error', 'data' => null, 'message' => $e->getMessage()];
        }
    }
}

if (!function_exists('gmk_forum_manage_context')) {
    /**
     * Resolves and validates forum context for teacher-side forum management.
     *
     * @param int $classid
     * @param int $cmid
     * @return array [$class, $course, $cm, $forum, $coursecontext, $cmcontext]
     * @throws Exception
     */
    function gmk_forum_manage_context(int $classid, int $cmid): array {
        global $DB, $USER;

        $class = $DB->get_record('gmk_class', ['id' => $classid], '*', MUST_EXIST);
        $course = get_course((int)$class->corecourseid);
        $cm = get_coursemodule_from_id('forum', $cmid, $course->id, false, MUST_EXIST);
        $forum = $DB->get_record('forum', ['id' => (int)$cm->instance, 'course' => $course->id], '*', MUST_EXIST);

        if (!empty($class->coursesectionid) && (int)$cm->section !== (int)$class->coursesectionid) {
            throw new Exception('El foro no pertenece a la seccion de esta clase.');
        }

        $coursecontext = context_course::instance($course->id);
        $cmcontext = context_module::instance($cm->id);
        $canmanage = is_siteadmin()
            || gmk_user_is_class_instructor_or_support($class, (int)$USER->id)
            || has_capability('moodle/course:manageactivities', $coursecontext);

        if (!$canmanage) {
            throw new Exception('No tienes permiso para administrar este foro.');
        }

        return [$class, $course, $cm, $forum, $coursecontext, $cmcontext];
    }
}

if (!function_exists('gmk_ajax_normalize_lesson_tag')) {
    /**
     * Normalize lesson/tag values sent from teacher dashboard forms.
     * Converts numeric values like "8" into "Leccion 8".
     */
    function gmk_ajax_normalize_lesson_tag($raw): string {
        $value = trim((string)$raw);
        if ($value === '') {
            return '';
        }
        $value = preg_replace('/\s+/', ' ', $value);

        if (preg_match('/^(\d{1,3})$/', $value, $m)) {
            return 'Leccion ' . $m[1];
        }
        if (preg_match('/^lecci(?:o|\x{00F3})n?\s*[-:]*\s*(\d{1,3})$/iu', $value, $m)) {
            return 'Leccion ' . $m[1];
        }
        return $value;
    }
}

if (!function_exists('gmk_ajax_extract_tags_from_request')) {
    /**
     * Extract tag values from string/array/object payloads and return unique normalized tags.
     */
    function gmk_ajax_extract_tags_from_request($raw): array {
        $queue = [$raw];
        $normalized = [];

        while (!empty($queue)) {
            $current = array_shift($queue);

            if (is_array($current)) {
                foreach ($current as $item) {
                    $queue[] = $item;
                }
                continue;
            }

            if (is_object($current)) {
                $obj = (array)$current;
                if (isset($obj['value'])) {
                    $queue[] = $obj['value'];
                } else if (isset($obj['text'])) {
                    $queue[] = $obj['text'];
                } else if (isset($obj['title'])) {
                    $queue[] = $obj['title'];
                } else if (isset($obj['name'])) {
                    $queue[] = $obj['name'];
                }
                continue;
            }

            if (is_string($current)) {
                $trimmed = trim($current);
                if ($trimmed !== '' && (
                    (substr($trimmed, 0, 1) === '[' && substr($trimmed, -1) === ']') ||
                    (substr($trimmed, 0, 1) === '{' && substr($trimmed, -1) === '}')
                )) {
                    $decoded = json_decode($trimmed, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $queue[] = $decoded;
                        continue;
                    }
                }
                if (strpos($current, ',') !== false) {
                    foreach (explode(',', $current) as $part) {
                        $queue[] = $part;
                    }
                    continue;
                }
            }

            if ($current === null) {
                continue;
            }

            $tag = gmk_ajax_normalize_lesson_tag($current);
            if ($tag !== '') {
                $normalized[$tag] = $tag;
            }
        }

        return array_values($normalized);
    }
}

if (!function_exists('gmk_ajax_make_unique_filename')) {
    /**
     * Ensures filename uniqueness in a target filearea by suffixing " (N)".
     */
    function gmk_ajax_make_unique_filename($fs, int $contextid, string $component, string $filearea, int $itemid, string $filepath, string $filename): string {
        $clean = clean_filename($filename);
        if ($clean === '' || $clean === '.') {
            $clean = 'archivo';
        }

        if (!$fs->file_exists($contextid, $component, $filearea, $itemid, $filepath, $clean)) {
            return $clean;
        }

        $dot = strrpos($clean, '.');
        $base = ($dot === false) ? $clean : substr($clean, 0, $dot);
        $ext = ($dot === false) ? '' : substr($clean, $dot);

        for ($i = 1; $i < 1000; $i++) {
            $candidate = $base . ' (' . $i . ')' . $ext;
            if (!$fs->file_exists($contextid, $component, $filearea, $itemid, $filepath, $candidate)) {
                return $candidate;
            }
        }

        return $base . ' (' . time() . ')' . $ext;
    }
}

// Ensure we don't have any output before header
ob_start();

try {
    switch ($action) {
        case 'local_grupomakro_sync_progress':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/student/sync_progress.php');
            $phase = optional_param('phase', 'init', PARAM_ALPHA);
            $offset = optional_param('offset', 0, PARAM_INT);
            $limit = optional_param('limit', 50, PARAM_INT);
            $response = \local_grupomakro_core\external\student\sync_progress::execute($phase, $offset, $limit);
            break;
        
        case 'local_grupomakro_sync_financial_status_single':
            // Renamed from the ambiguous 'local_grupomakro_update_student_status'
            // to avoid the name clash with the WS REST external function of the
            // same name (which is a status-change action — completely different).
            // The legacy action name is kept as an alias below for backwards
            // compatibility.
            $userid = required_param('userid', PARAM_INT);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/student/update_status.php');
            $result = \local_grupomakro_core\external\student\update_status::execute($userid);
            $response = [
                'status' => 'success',
                'data' => $result
            ];
            break;

        case 'local_grupomakro_update_student_status':
            // DEPRECATED alias for 'local_grupomakro_sync_financial_status_single'
            // above. Same logic. Kept for backwards compatibility because the
            // studenttable.js uses this name. New callers should use the
            // new name to avoid the name clash with the WS REST status-change
            // endpoint in db/services.php.
            $userid = required_param('userid', PARAM_INT);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/student/update_status.php');
            $result = \local_grupomakro_core\external\student\update_status::execute($userid);
            $response = [
                'status' => 'success',
                'data' => $result
            ];
            break;

        case 'local_grupomakro_sync_financial_bulk':
            raise_memory_limit(MEMORY_HUGE);
            core_php_time_limit::raise(180);
            $userids_raw = optional_param_array('userids', [], PARAM_INT);
            $result = local_grupomakro_sync_financial_status($userids_raw);
            if (isset($result['error'])) {
                $response = [
                    'status' => 'error',
                    'message' => $result['error'],
                    'data' => $result
                ];
            } else {
                $response = [
                    'status' => 'success',
                    'data' => $result
                ];
            }
            break;

        case 'local_grupomakro_get_financial_user_ids':
            $fieldDoc = $DB->get_record('user_info_field', ['shortname' => 'documentnumber']);
            if (!$fieldDoc) {
                $response = ['status' => 'error', 'message' => 'Field documentnumber not found'];
                break;
            }
            $rows = $DB->get_records_sql(
                "SELECT u.id FROM {user} u
                 JOIN {user_info_data} d ON d.userid = u.id AND d.fieldid = :fieldid
                 WHERE u.deleted = 0 AND d.data IS NOT NULL AND d.data != ''
                 ORDER BY u.id ASC",
                ['fieldid' => $fieldDoc->id]
            );
            $response = ['status' => 'success', 'userids' => array_keys($rows), 'total' => count($rows)];
            break;

        case 'local_grupomakro_get_pending_grading':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/teacher/get_pending_grading.php');
            $classid = optional_param('classid', 0, PARAM_INT);
            $status = optional_param('status', 'pending', PARAM_ALPHA);
            $result = \local_grupomakro_core\external\teacher\get_pending_grading::execute($USER->id, $classid, $status);
            $response = ['status' => 'success', 'tasks' => $result];
            break;

        case 'local_grupomakro_get_assign_submission_details':
            require_once($CFG->dirroot . '/mod/assign/locallib.php');
            require_once($CFG->dirroot . '/group/lib.php');

            $assignmentid = required_param('assignmentid', PARAM_INT);
            $studentid = required_param('studentid', PARAM_INT);
            $courseid = optional_param('courseid', 0, PARAM_INT);
            $submissionid = optional_param('submissionid', 0, PARAM_INT);

            $assignrecord = $DB->get_record('assign', ['id' => $assignmentid], '*', MUST_EXIST);
            $course = $DB->get_record('course', ['id' => (int)$assignrecord->course], '*', MUST_EXIST);
            $assignmoduleid = (int)$DB->get_field('modules', 'id', ['name' => 'assign'], MUST_EXIST);
            $cmrecords = $DB->get_records(
                'course_modules',
                ['module' => $assignmoduleid, 'instance' => (int)$assignmentid, 'course' => (int)$course->id],
                'id ASC',
                'id,course,section'
            );
            if (empty($cmrecords)) {
                throw new Exception('No se encontro course_module para esta tarea.');
            }

            $cmcontexts = [];
            $usablecmid = 0;
            $usablecontext = null;
            foreach ($cmrecords as $cmrow) {
                $ctx = context_module::instance((int)$cmrow->id, IGNORE_MISSING);
                if (!$ctx) {
                    continue;
                }
                $cmcontexts[] = $ctx;
                if ($usablecmid <= 0 && has_capability('mod/assign:grade', $ctx)) {
                    $usablecmid = (int)$cmrow->id;
                    $usablecontext = $ctx;
                }
            }
            if ($usablecmid <= 0 || !$usablecontext) {
                throw new Exception('No tienes permiso para calificar esta tarea.');
            }

            $cm = get_coursemodule_from_id('assign', $usablecmid, (int)$course->id, false, MUST_EXIST);
            $assign = new \assign($usablecontext, $cm, $course);
            $flatgroupids = [];
            $usergroups = groups_get_user_groups((int)$course->id, (int)$studentid);
            if (is_array($usergroups)) {
                foreach ($usergroups as $groupbucket) {
                    if (!is_array($groupbucket)) {
                        continue;
                    }
                    foreach ($groupbucket as $gid) {
                        $gid = (int)$gid;
                        if ($gid > 0 && !in_array($gid, $flatgroupids, true)) {
                            $flatgroupids[] = $gid;
                        }
                    }
                }
            }

            $requestedsubmission = null;
            $requestedsubmissionvalid = false;
            if ((int)$submissionid > 0) {
                $requestedsubmission = $DB->get_record(
                    'assign_submission',
                    ['id' => (int)$submissionid, 'assignment' => (int)$assignmentid],
                    'id,assignment,userid,groupid,attemptnumber,status,latest,timemodified,timecreated',
                    IGNORE_MISSING
                );
                if ($requestedsubmission) {
                    $requesteduid = (int)$requestedsubmission->userid;
                    $requestedgid = (int)$requestedsubmission->groupid;
                    $requestedsubmissionvalid = (
                        ($requesteduid > 0 && $requesteduid === (int)$studentid) ||
                        ($requestedgid > 0 && in_array($requestedgid, $flatgroupids, true))
                    );
                }
            }

            $usersubmission = null;
            $selectionstrategy = 'none';

            if ($requestedsubmission && $requestedsubmissionvalid) {
                $usersubmission = $requestedsubmission;
                $selectionstrategy = 'requested_submissionid';
            }

            $assignusersubmission = $assign->get_user_submission((int)$studentid, false);
            if (!$usersubmission && $assignusersubmission) {
                $usersubmission = $assignusersubmission;
                $selectionstrategy = 'assign_get_user_submission';
            }

            if (!$usersubmission && !empty($flatgroupids)) {
                list($ginsql, $ginparams) = $DB->get_in_or_equal($flatgroupids, SQL_PARAMS_NAMED, 'gid');
                $groupsub = $DB->get_record_sql(
                    "SELECT id, assignment, userid, groupid, attemptnumber, status, latest, timemodified, timecreated
                       FROM {assign_submission}
                      WHERE assignment = :assignmentid
                        AND groupid {$ginsql}
                   ORDER BY latest DESC, timemodified DESC, id DESC",
                    ['assignmentid' => (int)$assignmentid] + $ginparams,
                    IGNORE_MULTIPLE
                );
                if ($groupsub) {
                    $usersubmission = $groupsub;
                    $selectionstrategy = 'group_submission_fallback';
                }
            }

            $candidateids = [];
            if ($requestedsubmission) {
                $candidateids[] = (int)$requestedsubmission->id;
            }
            if ($assignusersubmission) {
                $candidateids[] = (int)$assignusersubmission->id;
            }
            if ($usersubmission) {
                $candidateids[] = (int)$usersubmission->id;
            }

            $allsubparams = [
                'assignmentid' => (int)$assignmentid,
                'userid' => (int)$studentid,
            ];
            $allsubwhere = 's.assignment = :assignmentid AND s.userid = :userid';
            if (!empty($flatgroupids)) {
                list($allsubgsql, $allsubgparams) = $DB->get_in_or_equal($flatgroupids, SQL_PARAMS_NAMED, 'allgid');
                $allsubwhere = "s.assignment = :assignmentid AND (s.userid = :userid OR s.groupid {$allsubgsql})";
                $allsubparams += $allsubgparams;
            }
            $allsubmissions = $DB->get_records_sql(
                "SELECT s.id
                   FROM {assign_submission} s
                  WHERE {$allsubwhere}
               ORDER BY s.latest DESC, s.timemodified DESC, s.id DESC",
                $allsubparams,
                0,
                30
            );
            foreach ($allsubmissions as $allsub) {
                $candidateids[] = (int)$allsub->id;
            }

            $candidateids = array_values(array_unique(array_filter(array_map('intval', $candidateids))));
            $fs = get_file_storage();

            $collectsubmissionpayload = function(int $subid) use ($DB, $fs, $cmcontexts, $assignmentid): array {
                $row = $DB->get_record(
                    'assign_submission',
                    ['id' => $subid, 'assignment' => (int)$assignmentid],
                    'id,assignment,userid,groupid,attemptnumber,status,latest,timemodified,timecreated',
                    IGNORE_MISSING
                );
                if (!$row) {
                    return [
                        'submissionid' => (int)$subid,
                        'status' => 'missing',
                        'timemodified' => 0,
                        'timecreated' => 0,
                        'submissiontext' => '',
                        'submissiontexthtml' => '',
                        'submissiontextplain' => '',
                        'files' => [],
                        'hascontent' => false,
                        'onlinetextlen' => 0,
                    ];
                }

                $rawtext = '';
                $formattedtext = '';
                $plaintext = '';
                $onlinetextlen = 0;
                $hascontent = false;
                $usedcontextid = !empty($cmcontexts) ? (int)$cmcontexts[0]->id : 0;
                $seenhash = [];
                $files = [];
                $resolvedinlineitemid = (int)$row->id;
                $resolvedinlinefilearea = 'submissions_onlinetext';
                // Moodle core uses "submissions_onlinetext"; keep legacy "onlinetext" fallback.
                $onlinetextfileareas = ['submissions_onlinetext', 'onlinetext'];

                $onlinetextrows = $DB->get_records(
                    'assignsubmission_onlinetext',
                    ['assignment' => (int)$assignmentid, 'submission' => (int)$row->id],
                    'id DESC',
                    'id,onlinetext,onlineformat'
                );
                $onlinetext = !empty($onlinetextrows) ? reset($onlinetextrows) : null;
                if (!empty($onlinetextrows)) {
                    foreach ($onlinetextrows as $candidateot) {
                        if (trim((string)$candidateot->onlinetext) !== '') {
                            $onlinetext = $candidateot;
                            break;
                        }
                    }
                }
                $onlinetextfileitemids = [(int)$row->id];
                $tokenfilenames = [];
                if (!empty($onlinetextrows)) {
                    foreach ($onlinetextrows as $otrow) {
                        if ((int)$otrow->id > 0) {
                            $onlinetextfileitemids[] = (int)$otrow->id;
                        }
                    }
                } else if ($onlinetext && (int)$onlinetext->id > 0) {
                    $onlinetextfileitemids[] = (int)$onlinetext->id;
                }
                $onlinetextfileitemids = array_values(array_unique(array_filter(array_map('intval', $onlinetextfileitemids))));
                if ($onlinetext && trim((string)$onlinetext->onlinetext) !== '') {
                    $tokenmatches = [];
                    if (preg_match_all('/@@PLUGINFILE@@\/([^"\'\s>]+)/', (string)$onlinetext->onlinetext, $tokenmatches)) {
                        foreach ((array)($tokenmatches[1] ?? []) as $tokpath) {
                            $tokpath = trim((string)$tokpath);
                            if ($tokpath === '') {
                                continue;
                            }
                            $basename = basename(rawurldecode($tokpath));
                            if ($basename !== '' && $basename !== '.') {
                                $tokenfilenames[$basename] = $basename;
                            }
                        }
                    }
                }
                $tokenfilenames = array_values($tokenfilenames);

                $addfileentry = function(\stored_file $file, string $source) use (&$files, &$seenhash): void {
                    $hash = (string)$file->get_pathnamehash();
                    if ($hash !== '' && isset($seenhash[$hash])) {
                        return;
                    }
                    if ($hash !== '') {
                        $seenhash[$hash] = true;
                    }
                    $url = moodle_url::make_pluginfile_url(
                        $file->get_contextid(),
                        $file->get_component(),
                        $file->get_filearea(),
                        $file->get_itemid(),
                        $file->get_filepath(),
                        $file->get_filename()
                    );
                    $files[] = [
                        'filename' => $file->get_filename(),
                        'fileurl' => $url->out(false),
                        'mimetype' => $file->get_mimetype(),
                        'filesize' => (int)$file->get_filesize(),
                        'source' => $source,
                    ];
                };

                $resolvedinlinecontextid = $usedcontextid;
                $foundinlinefiles = false;
                foreach ($cmcontexts as $ctxcandidate) {
                    foreach ($onlinetextfileitemids as $candidateitemid) {
                        foreach ($onlinetextfileareas as $candidatefilearea) {
                            $candidatefiles = $fs->get_area_files(
                                (int)$ctxcandidate->id,
                                'assignsubmission_onlinetext',
                                $candidatefilearea,
                                (int)$candidateitemid,
                                'sortorder',
                                false
                            );
                            if (!empty($candidatefiles)) {
                                $foundinlinefiles = true;
                                $resolvedinlineitemid = (int)$candidateitemid;
                                $resolvedinlinecontextid = (int)$ctxcandidate->id;
                                $resolvedinlinefilearea = $candidatefilearea;
                                foreach ($candidatefiles as $candidatefile) {
                                    $addfileentry($candidatefile, 'onlinetext');
                                }
                            }
                        }
                    }
                }

                // Fallback for corrupted references: search files globally by known itemids.
                if (!$foundinlinefiles && !empty($onlinetextfileitemids)) {
                    list($inlineinsql, $inlineinparams) = $DB->get_in_or_equal(
                        $onlinetextfileitemids,
                        SQL_PARAMS_NAMED,
                        'oi'
                    );
                    $globalinline = $DB->get_records_sql(
                        "SELECT f.id, f.contextid, f.itemid
                           FROM {files} f
                          WHERE f.component = 'assignsubmission_onlinetext'
                            AND f.filearea IN ('submissions_onlinetext','onlinetext')
                            AND f.filename <> '.'
                            AND f.itemid {$inlineinsql}
                       ORDER BY f.timemodified DESC, f.id DESC",
                        $inlineinparams,
                        0,
                        100
                    );
                    foreach ($globalinline as $inlinefilerow) {
                        $stored = $fs->get_file_by_id((int)$inlinefilerow->id);
                        if (!$stored) {
                            continue;
                        }
                        $resolvedinlinecontextid = (int)$stored->get_contextid();
                        $resolvedinlineitemid = (int)$stored->get_itemid();
                        $resolvedinlinefilearea = (string)$stored->get_filearea();
                        $addfileentry($stored, 'onlinetext');
                        $foundinlinefiles = true;
                    }
                }

                // Secondary fallback: resolve by token filename when itemid references are broken.
                if (!$foundinlinefiles && !empty($tokenfilenames)) {
                    $timefrom = max(0, ((int)$row->timecreated > 0 ? (int)$row->timecreated : time()) - (60 * DAYSECS));
                    $timeto = ((int)$row->timemodified > 0 ? (int)$row->timemodified : time()) + (60 * DAYSECS);
                    list($nameinsql, $nameinparams) = $DB->get_in_or_equal($tokenfilenames, SQL_PARAMS_NAMED, 'tfn');
                    $filenameparams = [
                        'fuserid' => (int)$row->userid,
                        'timefrom' => (int)$timefrom,
                        'timeto' => (int)$timeto,
                    ] + $nameinparams;
                    $filenamefallbackrows = $DB->get_records_sql(
                        "SELECT f.id
                           FROM {files} f
                          WHERE f.component = 'assignsubmission_onlinetext'
                            AND f.filearea IN ('submissions_onlinetext','onlinetext')
                            AND f.filename {$nameinsql}
                            AND f.filename <> '.'
                            AND f.userid = :fuserid
                            AND f.timemodified BETWEEN :timefrom AND :timeto
                       ORDER BY f.timemodified DESC, f.id DESC",
                        $filenameparams,
                        0,
                        100
                    );
                    foreach ($filenamefallbackrows as $ffrow) {
                        $stored = $fs->get_file_by_id((int)$ffrow->id);
                        if (!$stored) {
                            continue;
                        }
                        $resolvedinlinecontextid = (int)$stored->get_contextid();
                        $resolvedinlineitemid = (int)$stored->get_itemid();
                        $resolvedinlinefilearea = (string)$stored->get_filearea();
                        $addfileentry($stored, 'onlinetext');
                        $foundinlinefiles = true;
                    }
                }

                if ($onlinetext && trim((string)$onlinetext->onlinetext) !== '') {
                    $rawtext = (string)$onlinetext->onlinetext;
                    $onlinetextlen = core_text::strlen(trim(strip_tags($rawtext)));
                    $rewriteitemid = (int)$resolvedinlineitemid;
                    $rewritecontextid = (int)$resolvedinlinecontextid;
                    if ($rewritecontextid <= 0 && !empty($cmcontexts)) {
                        $rewritecontextid = (int)$cmcontexts[0]->id;
                    }
                    $usedcontextid = (int)$rewritecontextid;
                    $rewrittentext = file_rewrite_pluginfile_urls(
                        $rawtext,
                        'pluginfile.php',
                        (int)$rewritecontextid,
                        'assignsubmission_onlinetext',
                        (string)$resolvedinlinefilearea,
                        $rewriteitemid
                    );
                    $formatcontext = context::instance_by_id((int)$rewritecontextid, IGNORE_MISSING);
                    if (!$formatcontext) {
                        $formatcontext = context_system::instance();
                    }
                    $formattedtext = format_text(
                        $rewrittentext,
                        (int)$onlinetext->onlineformat,
                        [
                            'context' => $formatcontext,
                            'overflowdiv' => true,
                            'para' => false,
                        ]
                    );
                    $plaintext = trim(strip_tags($formattedtext));
                    if ($plaintext !== '' || strpos($formattedtext, '<img') !== false) {
                        $hascontent = true;
                    }
                }

                foreach ($cmcontexts as $ctxcandidate) {
                    $submissionfiles = $fs->get_area_files(
                        (int)$ctxcandidate->id,
                        'assignsubmission_file',
                        'submission_files',
                        (int)$row->id,
                        'sortorder',
                        false
                    );
                    foreach ($submissionfiles as $file) {
                        $addfileentry($file, 'submission_file');
                    }
                }

                // Fallback for corrupted submission_file refs outside expected CM context.
                if (empty($files)) {
                    $globalsubfiles = $DB->get_records_sql(
                        "SELECT f.id
                           FROM {files} f
                          WHERE f.component = 'assignsubmission_file'
                            AND f.filearea = 'submission_files'
                            AND f.filename <> '.'
                            AND f.itemid = :itemid
                       ORDER BY f.timemodified DESC, f.id DESC",
                        ['itemid' => (int)$row->id],
                        0,
                        100
                    );
                    foreach ($globalsubfiles as $globalsubfile) {
                        $stored = $fs->get_file_by_id((int)$globalsubfile->id);
                        if (!$stored) {
                            continue;
                        }
                        $addfileentry($stored, 'submission_file');
                    }
                }

                if (!empty($files)) {
                    $hascontent = true;
                }

                return [
                    'submissionid' => (int)$row->id,
                    'status' => (string)$row->status,
                    'timemodified' => (int)$row->timemodified,
                    'timecreated' => (int)$row->timecreated,
                    'submissiontext' => (string)$rawtext,
                    'submissiontexthtml' => (string)$formattedtext,
                    'submissiontextplain' => (string)$plaintext,
                    'files' => $files,
                    'hascontent' => $hascontent,
                    'onlinetextlen' => (int)$onlinetextlen,
                    'contextid' => (int)$usedcontextid,
                    'tokenfilenames' => $tokenfilenames,
                ];
            };

            $payloads = [];
            foreach ($candidateids as $subid) {
                $payloads[(int)$subid] = $collectsubmissionpayload((int)$subid);
            }

            $effectivesubmissionid = $usersubmission ? (int)$usersubmission->id : 0;
            $selectedpayload = null;
            if ($effectivesubmissionid > 0 && isset($payloads[$effectivesubmissionid])) {
                $selectedpayload = $payloads[$effectivesubmissionid];
            }
            if (!$selectedpayload && !empty($candidateids)) {
                $firstcandidateid = (int)$candidateids[0];
                $selectedpayload = $payloads[$firstcandidateid] ?? null;
                if ($selectedpayload && $selectionstrategy === 'none') {
                    $selectionstrategy = 'first_candidate_fallback';
                }
            }
            if ($selectedpayload && !$selectedpayload['hascontent']) {
                foreach ($candidateids as $subid) {
                    $subid = (int)$subid;
                    if (!empty($payloads[$subid]['hascontent'])) {
                        $selectedpayload = $payloads[$subid];
                        $selectionstrategy .= '+content_fallback';
                        break;
                    }
                }
            }
            if (!$selectedpayload) {
                $selectedpayload = [
                    'submissionid' => 0,
                    'status' => 'new',
                    'timemodified' => 0,
                    'timecreated' => 0,
                    'submissiontext' => '',
                    'submissiontexthtml' => '',
                    'submissiontextplain' => '',
                    'files' => [],
                    'hascontent' => false,
                    'onlinetextlen' => 0,
                ];
            }

            // Fetch the latest saved grade and feedback for this student/assignment.
            $_ag = $DB->get_record(
                'assign_grades',
                ['assignment' => (int)$assignmentid, 'userid' => (int)$studentid],
                'id, grade',
                IGNORE_MISSING
            );
            $_currentgrade = ($_ag && $_ag->grade !== null && (float)$_ag->grade >= 0)
                ? (float)$_ag->grade
                : null;
            // Read existing feedback comment from grade_grades for UI display.
            // Primary source: grade_grades.feedback (always populated by save_grade)
            $_currentfeedback = '';
            if ($_ag) {
                // Get gradeitem for this assignment to find the grade_grades record
                $gradeitem = $DB->get_record_sql(
                    "SELECT id FROM {grade_items}
                      WHERE itemtype = 'mod' AND itemmodule = 'assign'
                        AND iteminstance = :assignid AND courseid = :courseid",
                    ['assignid' => (int)$assignmentid, 'courseid' => (int)$course->id],
                    IGNORE_MISSING
                );
                if ($gradeitem) {
                    $gg = $DB->get_record(
                        'grade_grades',
                        ['itemid' => $gradeitem->id, 'userid' => (int)$studentid],
                        'feedback',
                        IGNORE_MISSING
                    );
                    if ($gg && !empty($gg->feedback)) {
                        $_currentfeedback = strip_tags((string)$gg->feedback);
                    }
                }
            }

            $response = [
                'status' => 'success',
                'data' => [
                    'submissionid' => (int)$selectedpayload['submissionid'],
                    'status' => (string)$selectedpayload['status'],
                    'timemodified' => (int)$selectedpayload['timemodified'],
                    'timecreated' => (int)$selectedpayload['timecreated'],
                    'submissiontext' => (string)$selectedpayload['submissiontext'],
                    'submissiontexthtml' => (string)$selectedpayload['submissiontexthtml'],
                    'submissiontextplain' => (string)$selectedpayload['submissiontextplain'],
                    'files' => (array)$selectedpayload['files'],
                    'currentgrade'    => $_currentgrade,
                    'currentfeedback' => $_currentfeedback,
                    'debug' => [
                        'selectionstrategy' => (string)$selectionstrategy,
                        'requestedsubmissionid' => (int)$submissionid,
                        'requestedsubmissionvalid' => $requestedsubmissionvalid ? 1 : 0,
                        'assignusersubmissionid' => $assignusersubmission ? (int)$assignusersubmission->id : 0,
                        'candidateids' => $candidateids,
                        'cmidschecked' => array_values(array_map('intval', array_keys($cmrecords))),
                        'primarycmid' => (int)$cm->id,
                        'primarycontextid' => (int)$usablecontext->id,
                        'selectedcontextid' => (int)($selectedpayload['contextid'] ?? 0),
                        'tokenfilenames' => (array)($selectedpayload['tokenfilenames'] ?? []),
                    ],
                ],
            ];

            // Calificacion grupal (introducida en 20261001057): enriquecer
            // la respuesta con el grupo al que pertenece este estudiante y
            // el flag de habilitacion de la actividad. Solo si la actividad
            // admite calificacion grupal.
            try {
                $flag = gmk_get_activity_grading_flag((int)$cm->id);
                if ($flag && (int)$flag->enabled === 1) {
                    $payload['data']['enableGroupGrading'] = true;
                    $payload['data']['groupMode'] = (string)$flag->mode;
                    $payload['data']['groupMaxmembers'] = (int)$flag->maxmembers;
                    $gid = gmk_get_user_activity_group((int)$cm->id, (int)$studentid);
                    if ($gid > 0) {
                        $groups = gmk_get_activity_groups((int)$cm->id, 'assign', (int)$studentid);
                        foreach ($groups['groups'] as $g) {
                            if ((int)$g['id'] === $gid) {
                                $payload['data']['groupinfo'] = [
                                    'id'          => (int)$g['id'],
                                    'name'        => (string)$g['name'],
                                    'colorindex'  => (int)$g['colorindex'],
                                    'mode'        => (string)$g['mode'],
                                    'membercount' => (int)$g['membercount'],
                                    'members'     => $g['members'],
                                ];
                                break;
                            }
                        }
                    }
                }
            } catch (\Throwable $e) {
                // No fallamos la respuesta por no tener info de grupo.
            }

            break;

        case 'local_grupomakro_save_grade':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/teacher/save_grade.php');
            $args = required_param('args', PARAM_RAW);
            $data = json_decode($args, true);
            
            if (!$data) {
                throw new moodle_exception('invalidjson');
            }
            
            $result = \local_grupomakro_core\external\teacher\save_grade::execute(
                $data['assignmentid'], 
                $data['studentid'], 
                $data['grade'], 
                isset($data['feedback']) ? $data['feedback'] : ''
            );
            $response = [
                'status' => (isset($result['status']) && $result['status'] === 'error') ? 'error' : 'success',
                'message' => isset($result['message']) ? $result['message'] : '',
                'data' => $result
            ];
            break;

        case 'local_grupomakro_get_quiz_attempt_data':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/teacher/get_quiz_attempt_data.php');
            $attemptid = required_param('attemptid', PARAM_INT);
            $result = \local_grupomakro_core\external\teacher\get_quiz_attempt_data::execute($attemptid);
            $response = ['status' => 'success', 'data' => $result];
            break;

        case 'local_grupomakro_save_quiz_grading':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/teacher/save_quiz_grading.php');
            $args = required_param('args', PARAM_RAW);
            $data = json_decode($args, true);
            if (!$data) throw new moodle_exception('invalidjson');

            $result = \local_grupomakro_core\external\teacher\save_quiz_grading::execute(
                $data['attemptid'],
                $data['slot'],
                $data['mark'],
                isset($data['comment']) ? $data['comment'] : ''
            );
            $response = [
                'status' => (isset($result['status']) && $result['status'] === 'error') ? 'error' : 'success',
                'message' => isset($result['message']) ? $result['message'] : '',
                'data' => $result
            ];
            break;

        case 'local_grupomakro_reopen_assignment':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/teacher/reopen_assignment.php');
            $args = required_param('args', PARAM_RAW);
            $data = json_decode($args, true);
            if (!$data) throw new moodle_exception('invalidjson');

            $result = \local_grupomakro_core\external\teacher\reopen_assignment::execute(
                (int)$data['assignmentid'],
                (int)$data['studentid']
            );
            $response = [
                'status'  => $result['status'],
                'message' => $result['message'],
            ];
            break;

        // =====================================================================
        // PRORROGAS INDIVIDUALES DE ENTREGA (introducidas en 20261001092)
        // =====================================================================
        // El componente AssignmentExtensions.js envia estas acciones desde
        // TeacherDashboard.js, donde window.wsUrl apunta a ajax.php. Hay
        // que despacharlas aqui aunque tambien esten registradas en
        // db/services.php (para el endpoint estandar webservice/rest).
        case 'local_grupomakro_set_assignment_user_override':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/teacher/assignment_extensions.php');
            $args = required_param('args', PARAM_RAW);
            $data = json_decode($args, true);
            if (!$data) throw new moodle_exception('invalidjson');
            $result = \local_grupomakro_core\external\teacher\assignment_extensions::set(
                (int)$data['assignid'],
                (int)$data['userid'],
                (int)$data['duedate'],
                (string)($data['reason'] ?? ''),
                (string)($data['modname'] ?? 'assign')
            );
            $response = [
                'status'      => $result['status']      ?? 'success',
                'message'     => $result['message']     ?? '',
                'override_id' => $result['override_id'] ?? 0,
                'old_duedate' => $result['old_duedate'] ?? 0,
                'new_duedate' => $result['new_duedate'] ?? 0,
            ];
            break;

        case 'local_grupomakro_list_assignment_extensions':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/teacher/assignment_extensions.php');
            // AssignmentExtensions.js manda {assignid, modname} dentro de args
            // (JSON); se acepta tambien el parametro suelto por compatibilidad.
            // Antes solo se leia assignid suelto y la lista de prorrogas vigentes
            // nunca cargaba desde el modal.
            $listargs = json_decode(optional_param('args', '', PARAM_RAW), true) ?: [];
            $assignid = !empty($listargs['assignid']) ? (int)$listargs['assignid'] : required_param('assignid', PARAM_INT);
            $modname = (string)($listargs['modname'] ?? optional_param('modname', 'assign', PARAM_ALPHA));
            $result = \local_grupomakro_core\external\teacher\assignment_extensions::list_overrides($assignid, $modname);
            $response = [
                'status' => 'success',
                'data'   => [
                    'overrides'       => $result['overrides']   ?? [],
                    'history'         => $result['history']     ?? [],
                    'default_duedate' => $result['default_duedate'] ?? 0,
                ],
            ];
            break;

        case 'local_grupomakro_delete_assignment_user_override':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/teacher/assignment_extensions.php');
            $args = required_param('args', PARAM_RAW);
            $data = json_decode($args, true);
            if (!$data) throw new moodle_exception('invalidjson');
            $result = \local_grupomakro_core\external\teacher\assignment_extensions::delete_override(
                (int)$data['assignid'],
                (int)$data['userid'],
                (string)($data['modname'] ?? 'assign')
            );
            $response = [
                'status'  => $result['status']  ?? 'success',
                'message' => $result['message'] ?? '',
            ];
            break;

        case 'local_grupomakro_list_course_assignments':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/teacher/assignment_extensions.php');
            $args = required_param('args', PARAM_RAW);
            $data = json_decode($args, true);
            if (!$data) throw new moodle_exception('invalidjson');
            $result = \local_grupomakro_core\external\teacher\assignment_extensions::list_course_assignments(
                (int)$data['courseid']
            );
            $response = [
                'status'      => 'success',
                'assignments' => $result['assignments'] ?? [],
            ];
            break;

        case 'local_grupomakro_list_course_students_for_overrides':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/teacher/assignment_extensions.php');
            $args = required_param('args', PARAM_RAW);
            $data = json_decode($args, true);
            if (!$data) throw new moodle_exception('invalidjson');
            $result = \local_grupomakro_core\external\teacher\assignment_extensions::list_course_students(
                (int)$data['courseid'],
                (int)($data['assignid'] ?? 0),
                (string)($data['modname'] ?? 'assign')
            );
            $response = [
                'status' => 'success',
                'data'   => [
                    'students' => $result['students'] ?? [],
                ],
            ];
            break;

        // =====================================================================
        // CALIFICACION GRUPAL (introducida en 20261001057)
        // =====================================================================

        case 'local_grupomakro_activity_group_list':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/teacher/activity_group_list.php');
            $cmid    = required_param('cmid', PARAM_INT);
            $modname = required_param('modname', PARAM_ALPHA);
            $result  = \local_grupomakro_core\external\teacher\activity_group_list::execute($cmid, $modname);
            $response = [
                'status'  => $result['status'] ?? 'success',
                'message' => $result['message'] ?? '',
                'flag'    => $result['flag'] ?? null,
                'groups'  => $result['groups'] ?? [],
            ];
            break;

        // Lista los estudiantes matriculados en el curso de la actividad
        // (con capacidad de submit/attempt). Es la lista que se muestra
        // en el ActivityGroupsPanel al crear o editar un grupo.
        // Introducida en 20261001080: antes el docente tenia que tipear
        // los nombres manualmente, lo cual no escalaba.
        case 'local_grupomakro_activity_group_list_students':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/teacher/activity_group_list_students.php');
            $args = required_param('args', PARAM_RAW);
            $result = \local_grupomakro_core\external\teacher\activity_group_list_students::execute($args);
            $response = [
                'status'   => $result['status'] ?? 'success',
                'message'  => $result['message'] ?? '',
                'students' => $result['students'] ?? [],
            ];
            break;

        case 'local_grupomakro_activity_group_list_for_student':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/student/activity_group_list_for_student.php');
            $cmid    = required_param('cmid', PARAM_INT);
            $modname = required_param('modname', PARAM_ALPHA);
            $result  = \local_grupomakro_core\external\student\activity_group_list_for_student::execute($cmid, $modname);
            $response = [
                'flag'                  => $result['flag'] ?? null,
                'groups'                => $result['groups'] ?? [],
                'user_current_group_id' => $result['user_current_group_id'] ?? 0,
            ];
            break;

        case 'local_grupomakro_activity_group_create':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/teacher/activity_group_create.php');
            $args = required_param('args', PARAM_RAW);
            $data = json_decode($args, true);
            if (!$data) throw new moodle_exception('invalidjson');
            $result = \local_grupomakro_core\external\teacher\activity_group_create::execute(
                (int)$data['cmid'],
                (string)$data['modname'],
                (string)$data['name'],
                isset($data['maxmembers']) ? (int)$data['maxmembers'] : 5,
                isset($data['mode']) ? (string)$data['mode'] : 'open',
                isset($data['memberids']) && is_array($data['memberids']) ? $data['memberids'] : []
            );
            $response = [
                'status'  => $result['status'],
                'message' => $result['message'],
                'groupid' => $result['groupid'],
            ];
            break;

        case 'local_grupomakro_activity_group_update_members':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/teacher/activity_group_update_members.php');
            $args = required_param('args', PARAM_RAW);
            $data = json_decode($args, true);
            if (!$data) throw new moodle_exception('invalidjson');
            $result = \local_grupomakro_core\external\teacher\activity_group_update_members::execute(
                (int)$data['groupid'],
                isset($data['add']) && is_array($data['add']) ? $data['add'] : [],
                isset($data['remove']) && is_array($data['remove']) ? $data['remove'] : []
            );
            $response = [
                'status'   => $result['status'],
                'message'  => $result['message'],
                'added'    => $result['added'],
                'removed'  => $result['removed'],
                'rejected' => $result['rejected'],
            ];
            break;

        case 'local_grupomakro_activity_group_delete':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/teacher/activity_group_delete.php');
            $args = required_param('args', PARAM_RAW);
            $data = json_decode($args, true);
            if (!$data) throw new moodle_exception('invalidjson');
            $result = \local_grupomakro_core\external\teacher\activity_group_delete::execute(
                (int)$data['groupid'],
                !empty($data['force'])
            );
            $response = [
                'status'  => $result['status'],
                'message' => $result['message'],
            ];
            break;

        case 'local_grupomakro_activity_group_set_mode':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/teacher/activity_group_set_mode.php');
            $args = required_param('args', PARAM_RAW);
            $data = json_decode($args, true);
            if (!$data) throw new moodle_exception('invalidjson');
            $result = \local_grupomakro_core\external\teacher\activity_group_set_mode::execute(
                (int)$data['groupid'],
                (string)$data['mode'],
                isset($data['maxmembers']) ? (int)$data['maxmembers'] : 0
            );
            $response = [
                'status'  => $result['status'],
                'message' => $result['message'],
            ];
            break;

        case 'local_grupomakro_save_group_grade':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/teacher/save_group_grade.php');
            $args = required_param('args', PARAM_RAW);
            $data = json_decode($args, true);
            if (!$data) throw new moodle_exception('invalidjson');
            $result = \local_grupomakro_core\external\teacher\save_group_grade::execute(
                (int)$data['assignmentid'],
                (int)$data['groupid'],
                (float)$data['grade'],
                isset($data['feedback']) ? (string)$data['feedback'] : '',
                !empty($data['confirm'])
            );
            $response = [
                'status'             => $result['status'],
                'message'            => $result['message'],
                'alreadygradedcount' => $result['alreadygradedcount'],
                'alreadygraded'      => $result['alreadygraded'],
                'pendingmembers'     => $result['pendingmembers'],
                'gradedcount'        => $result['gradedcount'],
            ];
            break;

        case 'local_grupomakro_save_group_quiz_grade':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/teacher/save_group_quiz_grade.php');
            $args = required_param('args', PARAM_RAW);
            $data = json_decode($args, true);
            if (!$data) throw new moodle_exception('invalidjson');
            $result = \local_grupomakro_core\external\teacher\save_group_quiz_grade::execute(
                (int)$data['groupid'],
                (int)$data['slot'],
                (float)$data['mark'],
                isset($data['comment']) ? (string)$data['comment'] : '',
                !empty($data['confirm'])
            );
            $response = [
                'status'             => $result['status'],
                'message'            => $result['message'],
                'alreadygradedcount' => $result['alreadygradedcount'],
                'alreadygraded'      => $result['alreadygraded'],
                'pendingmembers'     => $result['pendingmembers'],
                'gradedcount'        => $result['gradedcount'],
            ];
            break;

        case 'local_grupomakro_activity_group_join':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/student/activity_group_join.php');
            $groupid = required_param('groupid', PARAM_INT);
            $result  = \local_grupomakro_core\external\student\activity_group_join::execute($groupid);
            $response = [
                'status'  => $result['status'],
                'message' => $result['message'] ?? '',
                'groupid' => $result['groupid'] ?? 0,
            ];
            break;

        case 'local_grupomakro_activity_group_leave':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/student/activity_group_leave.php');
            $cmid = required_param('cmid', PARAM_INT);
            $result = \local_grupomakro_core\external\student\activity_group_leave::execute($cmid);
            $response = [
                'status'  => $result['status'],
                'message' => $result['message'] ?? '',
            ];
            break;

        case 'local_grupomakro_activity_grading_flag_set':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/teacher/activity_grading_flag_set.php');
            $args = required_param('args', PARAM_RAW);
            $data = json_decode($args, true);
            if (!$data) throw new moodle_exception('invalidjson');
            $result = \local_grupomakro_core\external\teacher\activity_grading_flag_set::execute(
                (int)$data['cmid'],
                (string)$data['modname'],
                isset($data['enabled']) ? (int)$data['enabled'] : 1,
                isset($data['mode']) ? (string)$data['mode'] : 'open',
                isset($data['maxmembers']) ? (int)$data['maxmembers'] : 5
            );
            $response = [
                'status'  => $result['status'],
                'message' => $result['message'],
            ];
            break;

        case 'local_grupomakro_update_period':
            $userid = required_param('userid', PARAM_INT);
            $planid = required_param('planid', PARAM_INT);
            $periodid = required_param('periodid', PARAM_INT);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/progress_manager.php');
            $success = \local_grupomakro_progress_manager::update_student_period($userid, $planid, $periodid);
            if ($success) {
                $response = ['status' => 'success', 'message' => 'Periodo actualizado correctamente.'];
            } else {
                $response = ['status' => 'error', 'message' => 'No se pudo actualizar el periodo.'];
            }
            break;

        case 'local_grupomakro_update_academic_period':
            $userid = required_param('userid', PARAM_INT);
            $planid = required_param('planid', PARAM_INT);
            $academicperiodid = required_param('academicperiodid', PARAM_INT);
            
            $lpUser = $DB->get_record('local_learning_users', ['userid' => $userid, 'learningplanid' => $planid]);
            if ($lpUser) {
                $lpUser->academicperiodid = $academicperiodid;
                $lpUser->timemodified = time();
                if ($DB->update_record('local_learning_users', $lpUser)) {
                    $response = ['status' => 'success', 'message' => 'Periodo Lectivo actualizado correctamente.'];
                } else {
                    $response = ['status' => 'error', 'message' => 'Error al actualizar base de datos.'];
                }
            } else {
                $response = ['status' => 'error', 'message' => 'InscripciÃƒÆ’Ã‚Â³n no encontrada.'];
            }
            break;

        case 'local_grupomakro_get_all_academic_periods':
            $periods = $DB->get_records('gmk_academic_periods', [], 'startdate DESC', 'id, name, status, startdate, enddate');
            // Format dates for UI
            $data = [];
            foreach ($periods as $p) {
                $p->formatted_start = userdate($p->startdate, get_string('strftimedate', 'langconfig'));
                $p->formatted_end = userdate($p->enddate, get_string('strftimedate', 'langconfig'));
                $data[] = $p;
            }
            $response = ['status' => 'success', 'data' => array_values($data)];
            break;

        case 'local_grupomakro_bulk_update_periods_json':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/progress_manager.php');
            $data = required_param('data', PARAM_RAW);
            $items = json_decode($data, true);
            
            if (!$items) {
                $response = ['status' => 'error', 'message' => 'Invalid JSON data'];
                break;
            }

            $log = [];
            $successCount = 0;
            $failCount = 0;
            
            // Cache period names to IDs map
            $allPeriods = $DB->get_records('local_learning_periods');
            $periodMap = []; // Name -> ID
            foreach ($allPeriods as $p) {
                $periodMap[strtoupper(trim($p->name))] = $p;
            }
            
            foreach ($items as $row) {
                $idnumber = trim($row['idnumber']);
                $periodName = strtoupper(trim($row['period']));
                
                if (empty($idnumber) || empty($periodName)) continue;
                
                // Find User
                $user = $DB->get_record('user', ['idnumber' => $idnumber, 'deleted' => 0], 'id, firstname, lastname');
                if (!$user) {
                    $log[] = "Error: Usuario con ID $idnumber no encontrado.";
                    $failCount++;
                    continue;
                }
                
                // Find Period
                if (!isset($periodMap[$periodName])) {
                     $log[] = "Error: Periodo '$periodName' no existe.";
                     $failCount++;
                     continue;
                }
                $targetPeriod = $periodMap[$periodName];
                
                // Find Learning Plan for User (Assuming active student)
                $lpUser = $DB->get_record('local_learning_users', ['userid' => $user->id, 'userrolename' => 'student']);
                if (!$lpUser) {
                    $log[] = "Error: Usuario $idnumber no estÃƒÆ’Ã‚Â¡ inscrito en plan de estudio.";
                    $failCount++;
                    continue;
                }
                
                // Check if period belongs to plan? (Optional safety check)
                if ($targetPeriod->learningplanid != $lpUser->learningplanid) {
                     $log[] = "Error: Periodo '$periodName' no pertenece al plan del usuario $idnumber.";
                     $failCount++;
                     continue;
                }
                
                // Update
                if (\local_grupomakro_progress_manager::update_student_period($user->id, $lpUser->learningplanid, $targetPeriod->id)) {
                    $successCount++;
                } else {
                    $log[] = "Aviso: No se requiriÃƒÆ’Ã‚Â³ cambio para $idnumber.";
                    $successCount++; // Count as handled
                }
            }
            
            $response = [
                'status' => 'success',
                'message' => "Proceso finalizado. Actualizados/Verificados: $successCount. Errores: $failCount.",
                'log' => implode("\n", $log)
            ];
            break;

        case 'local_grupomakro_bulk_update_periods_excel':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/progress_manager.php');
            
            // Check file upload
            if (empty($_FILES['import_file'])) {
                $response = ['status' => 'error', 'message' => 'No se recibiÃƒÆ’Ã‚Â³ ningÃƒÆ’Ã‚Âºn archivo.'];
                break;
            }
            
            $file = $_FILES['import_file'];
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $response = ['status' => 'error', 'message' => 'Error al subir el archivo.'];
                break;
            }

            $tmpFilePath = $file['tmp_name'];
            
            try {
                $spreadsheet = \local_grupomakro_core\local\importer_helper::load_spreadsheet($tmpFilePath);
                $sheet = $spreadsheet->getSheet(0);
                $rows = $sheet->toArray();
                
                if (count($rows) < 2) {
                    $response = ['status' => 'error', 'message' => 'El archivo parece estar vacÃƒÆ’Ã‚Â­o (o solo tiene cabecera).'];
                    break;
                }
                
                $headers = array_map('trim', array_map('strtolower', $rows[0]));
                $idIdx = -1;
                $bloqueIdx = -1;
                
                // Flexible header search
                foreach ($headers as $idx => $h) {
                    if (strpos($h, 'id number') !== false || strpos($h, 'identificaciÃƒÆ’Ã‚Â³n') !== false || $h === 'idnumber') $idIdx = $idx;
                    // Look for Bloque, Bimestre, Subperiodo
                    if (strpos($h, 'bloque') !== false || strpos($h, 'bimestre') !== false || strpos($h, 'subperiod') !== false) $bloqueIdx = $idx;
                }
                
                if ($idIdx === -1 || $bloqueIdx === -1) {
                    $response = ['status' => 'error', 'message' => 'No se encontraron las columnas necesarias (ID Number, Bloque).'];
                    break;
                }
                
                $log = [];
                $successCount = 0;
                $failCount = 0;
                
                // Cache Subperiods Map: [PlanID][NormalizedName] => SubperiodObject
                // This is efficient.
                // Join Periods to get PlanID
                $sql = "SELECT sp.id, sp.name, sp.periodid, p.learningplanid
                        FROM {local_learning_subperiods} sp
                        JOIN {local_learning_periods} p ON p.id = sp.periodid";
                $allSubperiods = $DB->get_records_sql($sql);
                
                $subperiodMap = []; // [planid][UPPER(name)] = sp
                foreach ($allSubperiods as $sp) {
                    $nameKey = strtoupper(trim($sp->name));
                    $subperiodMap[$sp->learningplanid][$nameKey] = $sp;
                }
                
                // Start from row 1 (second row)
                for ($i = 1; $i < count($rows); $i++) {
                    $row = $rows[$i];
                    $idnumber = trim($row[$idIdx]);
                    $bloqueName = strtoupper(trim($row[$bloqueIdx] ?? ''));
                    
                    if (empty($idnumber)) continue;
                    if (empty($bloqueName)) {
                         // Maybe clearing bloque? For now skip
                         continue;
                    }
                    
                     // Find User
                    $user = $DB->get_record('user', ['idnumber' => $idnumber, 'deleted' => 0], 'id, firstname, lastname');
                    
                    // Fallback: Check documentnumber profile field
                    if (!$user) {
                        $sql = "SELECT u.id, u.firstname, u.lastname 
                                FROM {user} u
                                JOIN {user_info_data} uid ON uid.userid = u.id
                                JOIN {user_info_field} uif ON uif.id = uid.fieldid
                                WHERE uif.shortname = 'documentnumber' 
                                AND uid.data = :docnum 
                                AND u.deleted = 0";
                        $user = $DB->get_record_sql($sql, ['docnum' => $idnumber]);
                    }

                    if (!$user) {
                        $log[] = "Fila " . ($i+1) . ": Usuario con ID/CÃƒÆ’Ã‚Â©dula $idnumber no encontrado.";
                        $failCount++;
                        continue;
                    }
                    
                    // Find Learning Plan for User (Assuming active student)
                    $lpUser = $DB->get_record('local_learning_users', ['userid' => $user->id, 'userrolename' => 'student']);
                    if (!$lpUser) {
                        $log[] = "Fila " . ($i+1) . ": Usuario $idnumber no estÃƒÆ’Ã‚Â¡ inscrito en plan de estudio.";
                        $failCount++;
                        continue;
                    }
                    
                    $planid = $lpUser->learningplanid;
                    
                    // Find Target Subperiod
                    if (!isset($subperiodMap[$planid][$bloqueName])) {
                         $log[] = "Fila " . ($i+1) . ": Bloque '$bloqueName' no existe para el plan del usuario.";
                         $failCount++;
                         continue;
                    }
                    
                    $targetSubperiod = $subperiodMap[$planid][$bloqueName];
                    
                    // Update Subperiod (and Period)
                    // Use new helper method
                    if (\local_grupomakro_progress_manager::update_student_subperiod($user->id, $planid, $targetSubperiod->id)) {
                        $successCount++;
                    } else {
                        // Could be no change or error, assume success/no-op
                        $successCount++;
                    }
                }
                
                $response = [
                    'status' => 'success',
                    'message' => "Proceso finalizado. Filas procesadas: $successCount. Errores: $failCount.",
                    'log' => implode("\n", $log)
                ];

            } catch (Exception $e) {
                $response = ['status' => 'error', 'message' => 'ExcepciÃƒÆ’Ã‚Â³n procesando archivo: ' . $e->getMessage()];
            }
            break;

        case 'local_grupomakro_get_planning_data':
            $periodid = required_param('periodid', PARAM_INT);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/planning_manager.php');
            $data = \local_grupomakro_core\local\planning_manager::get_planning_data($periodid);
            $response = ['status' => 'success', 'data' => $data];
            break;

        case 'local_grupomakro_save_planning':
            $academicperiodid = required_param('academicperiodid', PARAM_INT);
            $selections = required_param('selections', PARAM_RAW);
            $deferredGroups = optional_param('deferredGroups', '{}', PARAM_RAW);
            $clearStudentDeferrals = optional_param('clearStudentDeferrals', '[]', PARAM_RAW);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/admin/planning.php');
            $res = \local_grupomakro_core\external\admin\planning::save_planning($academicperiodid, $selections, $deferredGroups, $clearStudentDeferrals);
            $response = ['status' => 'success', 'data' => $res];
            break;

        case 'local_grupomakro_save_period_mappings':
            $baseperiodid = required_param('baseperiodid', PARAM_INT);
            $mappings = required_param('mappings', PARAM_RAW);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/admin/planning.php');
            $res = \local_grupomakro_core\external\admin\planning::save_period_mappings($baseperiodid, $mappings);
            $response = ['status' => 'success', 'data' => $res];
            break;

        case 'local_grupomakro_release_period_target':
            $periodid = required_param('periodid', PARAM_INT);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/admin/planning.php');
            $res = \local_grupomakro_core\external\admin\planning::release_period_target($periodid);
            $response = ['status' => 'success', 'data' => $res];
            break;

        case 'local_grupomakro_get_academic_periods':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/admin/planning.php');
            $periods = \local_grupomakro_core\external\admin\planning::get_periods();
            $response = ['status' => 'success', 'data' => $periods];
            break;

        // ── Admin broadcast messages (info / warning to student LXP) ──────
        case 'local_grupomakro_create_admin_message':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/admin/announcement/create_message.php');
            $response = call_announcement_ajax('create_message');
            break;

        case 'local_grupomakro_admin_list_messages':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/admin/announcement/admin_list_messages.php');
            $response = call_announcement_ajax('admin_list_messages');
            break;

        case 'local_grupomakro_get_admin_message_stats':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/admin/announcement/get_message_stats.php');
            $response = call_announcement_ajax('get_message_stats');
            break;

        case 'local_grupomakro_list_admin_message_recipients':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/admin/announcement/list_message_recipients.php');
            $response = call_announcement_ajax('list_message_recipients');
            break;

        case 'local_grupomakro_set_admin_message_active':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/admin/announcement/set_message_active.php');
            $response = call_announcement_ajax('set_message_active');
            break;

        // Student-side endpoints (no capability beyond auth, validated inside
        // the WS class).
        case 'local_grupomakro_get_pending_admin_messages':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/student/get_pending_admin_messages.php');
            $response = call_announcement_ajax('get_pending_admin_messages');
            break;

        case 'local_grupomakro_acknowledge_admin_message':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/student/acknowledge_admin_message.php');
            $response = call_announcement_ajax('acknowledge_admin_message');
            break;


        case 'local_grupomakro_save_academic_period':
            $id = optional_param('id', 0, PARAM_INT);
            $name = required_param('name', PARAM_TEXT);
            $startdate = required_param('startdate', PARAM_INT);
            $enddate = required_param('enddate', PARAM_INT);
            $status = optional_param('status', 1, PARAM_INT);
            $learningplans = optional_param('learningplans', '', PARAM_RAW); // Expecting JSON array string
            $detailsParam = optional_param('details', '', PARAM_RAW); // Expecting JSON object
            
            $lpArray = json_decode($learningplans, true) ?: [];
            $detailsArray = json_decode($detailsParam, true) ?: [];
            
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/admin/planning.php');
            $resId = \local_grupomakro_core\external\admin\planning::save_period($id, $name, $startdate, $enddate, $status, $lpArray, $detailsArray);
            $response = ['status' => 'success', 'data' => ['id' => $resId]];
            break;

        case 'local_grupomakro_delete_academic_period':
            $id = required_param('id', PARAM_INT);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/admin/planning.php');
            \local_grupomakro_core\external\admin\planning::delete_period($id);
            $response = ['status' => 'success', 'data' => true];
            break;

        case 'local_grupomakro_get_periods':
            $planid = optional_param('planid', 0, PARAM_INT);
            if ($planid > 0) {
                $periods = $DB->get_records('local_learning_periods', ['learningplanid' => $planid], 'id ASC', 'id, name');
            } else {
                $periods = $DB->get_records('local_learning_periods', [], 'name ASC', 'id, name');
            }
            $response = ['status' => 'success', 'periods' => array_values($periods)];
            break;

        case 'local_grupomakro_odoo_status_sync':
            $userIdOrVat = optional_param('userid', null, PARAM_INT);
            if (!$userIdOrVat) {
                $userIdOrVat = required_param('document_number', PARAM_RAW);
            }
            $action = required_param('action', PARAM_ALPHA);
            $reason = optional_param('reason', '', PARAM_TEXT);
            $targetPeriodId = optional_param('target_period_id', null, PARAM_INT);

            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/progress_manager.php');
            $res = \local_grupomakro_progress_manager::update_external_status($userIdOrVat, $action, $reason, $targetPeriodId);
            $response = $res;
            break;

        case 'local_grupomakro_get_all_learning_plans':
            $plans = $DB->get_records('local_learning_plans', [], 'name ASC', 'id, name');
            $response = ['status' => 'success', 'data' => array_values($plans)];
            break;

        case 'local_grupomakro_get_plan_subperiods':
            $planid = required_param('planid', PARAM_INT);
            $sql = "SELECT sp.id, sp.name, sp.periodid, p.name as periodname
                    FROM {local_learning_subperiods} sp
                    JOIN {local_learning_periods} p ON p.id = sp.periodid
                    WHERE p.learningplanid = :planid
                    ORDER BY p.id ASC, sp.id ASC";
            $subperiods = $DB->get_records_sql($sql, ['planid' => $planid]);
            $response = ['status' => 'success', 'subperiods' => array_values($subperiods)];
            break;

        case 'local_grupomakro_update_subperiod':
            $userid = required_param('userid', PARAM_INT);
            $planid = required_param('planid', PARAM_INT);
            $subperiodid = required_param('subperiodid', PARAM_INT);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/progress_manager.php');
            
            $errorMsg = '';
            $success = \local_grupomakro_progress_manager::update_student_subperiod($userid, $planid, $subperiodid, null, $errorMsg);
            if ($success) {
                $response = ['status' => 'success', 'message' => 'Bloque actualizado correctamente.'];
            } else {
                $response = ['status' => 'error', 'message' => 'No se pudo actualizar el bloque: ' . $errorMsg];
            }
            break;

        case 'local_grupomakro_get_plans':
            $plans = $DB->get_records('local_learning_plans', [], 'name ASC', 'id, name');
            $response = ['status' => 'success', 'plans' => array_values($plans)];
            break;
        
        case 'local_grupomakro_import_grade_chunk':
            require_capability('local/grupomakro_core:import_grades', context_system::instance());
            require_once($CFG->libdir . '/gradelib.php');
            raise_memory_limit(MEMORY_HUGE);
            set_time_limit(300);

            $tmpfilename = required_param('filename', PARAM_FILE);
            $offset = required_param('offset', PARAM_INT);
            $limit = required_param('limit', PARAM_INT);
            
            $filepath = make_temp_directory('grupomakro_imports') . '/' . $tmpfilename;
            if (!file_exists($filepath)) {
                throw new Exception("Archivo temporal no encontrado ($tmpfilename).");
            }
            
            $jsonfilepath = $filepath . '.json';
            $dataRows = [];
            
            if (!file_exists($jsonfilepath)) {
                // First time: Load Excel and cache as JSON for performance
                $spreadsheet = \local_grupomakro_core\local\importer_helper::load_spreadsheet($filepath);
                $sheet = $spreadsheet->getSheet(0);
                $highestRow = $sheet->getHighestDataRow();
                
                for ($row = 2; $row <= $highestRow; $row++) {
                    $rowData = [
                        'row'      => $row,
                        'username' => strtolower(trim($sheet->getCellByColumnAndRow(1, $row)->getValue())),
                        'planName' => trim($sheet->getCellByColumnAndRow(2, $row)->getValue()),
                        'course'   => trim($sheet->getCellByColumnAndRow(3, $row)->getValue()),
                        'grade'    => floatval($sheet->getCellByColumnAndRow(4, $row)->getValue()),
                        'feedback' => trim($sheet->getCellByColumnAndRow(5, $row)->getValue())
                    ];
                    if (!empty($rowData['username']) && !empty($rowData['planName'])) {
                        $dataRows[] = $rowData;
                    }
                }
                file_put_contents($jsonfilepath, json_encode($dataRows));
            } else {
                // Subsequent calls: Read from faster JSON cache
                $dataRows = json_decode(file_get_contents($jsonfilepath), true);
            }

            $totalCount = count($dataRows);
            $chunk = array_slice($dataRows, $offset, $limit);
            
            $results = [];
            $toSyncPeriods = [];
            
            $rowLogFile = make_temp_directory('grupomakro_imports') . '/last_import_rows.log';
            file_put_contents($rowLogFile, "--- Procesando Chunk: Offset $offset, Limit $limit ---\n", FILE_APPEND);

            foreach ($chunk as $rowItem) {
                 $username      = $rowItem['username'];
                 $planName      = $rowItem['planName'];
                 $courseShort   = $rowItem['course'];
                 $gradeVal      = $rowItem['grade'];
                 $feedback      = $rowItem['feedback'];
                 $rowIndex      = $rowItem['row'];

                 if (empty($username) || empty($planName)) continue;

                 file_put_contents($rowLogFile, "[ROW $rowIndex] User: $username, Plan: $planName, Course: $courseShort\n", FILE_APPEND);

                 $res = [
                     'row' => $rowIndex,
                     'username' => $username,
                     'course' => $courseShort,
                     'status' => 'OK',
                     'error' => ''
                 ];

                 try {
                    // 1. Enroll
                    $enrollResult = \local_grupomakro_core\external\odoo\enroll_student::execute($planName, $username);
                    
                    // 2. Resolve Course
                    $acc_course = $DB->get_record('course', ['shortname' => $courseShort]);
                    if (!$acc_course) throw new Exception("Curso '$courseShort' no existe");

                    if (empty($feedback)) $feedback = 'Nota migrada de Q10';

                    // 3. Update Grade
                    $grade_item = \grade_item::fetch(array('courseid' => $acc_course->id, 'itemtype' => 'manual', 'itemname' => 'Nota Final Integrada'));
                    if (!$grade_item) {
                         $grade_item = new \grade_item(array('courseid' => $acc_course->id, 'itemtype' => 'manual', 'itemname' => 'Nota Final Integrada', 'grademin'=>0, 'grademax'=>100));
                         $grade_item->insert('manual');
                    }

                    $lookupUsername = \core_text::strtolower($username);
                    $user = $DB->get_record('user', ['username' => $lookupUsername, 'deleted' => 0], 'id');
                    if (!$user) throw new Exception("Usuario '$username' (mapeado a $lookupUsername) no encontrado");
                    
                    $grade_item->update_final_grade($user->id, $gradeVal, 'import', $feedback, FORMAT_HTML);
                    
                    // 4. Update Progress
                    \local_grupomakro_progress_manager::update_course_progress($acc_course->id, $user->id);

                    // 5. Track for period sync
                    $userPlanKey = $user->id . '_' . $enrollResult['plan_id'];
                    $toSyncPeriods[$userPlanKey] = ['userid' => $user->id, 'planid' => $enrollResult['plan_id']];

                 } catch (\Throwable $e) {
                     $res['status'] = 'ERROR';
                     $res['error'] = get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine();
                     file_put_contents($rowLogFile, "[ERROR ROW $rowIndex] " . $res['error'] . "\n", FILE_APPEND);
                 }
                 $results[] = $res;
            }
            
            // Sync periods for this chunk
            foreach ($toSyncPeriods as $syncData) {
                try {
                    \local_grupomakro_progress_manager::sync_student_period($syncData['userid'], $syncData['planid']);
                } catch (\Throwable $e) {
                     file_put_contents($rowLogFile, "[ERROR SYNC User " . $syncData['userid'] . "] " . $e->getMessage() . "\n", FILE_APPEND);
                }
            }
            
            $response = [
                'status' => 'success',
                'results' => $results,
                'progress' => [
                    'offset' => $offset,
                    'processed' => count($results),
                    'total' => $totalCount,
                    'finished' => ($offset + count($results) >= $totalCount)
                ]
            ];
            break;

        case 'local_grupomakro_import_grade_cleanup':
            require_capability('local/grupomakro_core:import_grades', context_system::instance());
            $tmpfilename = required_param('filename', PARAM_FILE);
            $filepath = make_temp_directory('grupomakro_imports') . '/' . $tmpfilename;
            if (file_exists($filepath)) {
                @unlink($filepath);
            }
            $jsonfilepath = $filepath . '.json';
            if (file_exists($jsonfilepath)) {
                @unlink($jsonfilepath);
            }
            $response = ['status' => 'success'];
            break;

        case 'local_grupomakro_get_teacher_dashboard_data':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/teacher/get_dashboard_data.php');
            $userid = optional_param('userid', $USER->id, PARAM_INT);
            $response = [
                'status' => 'success',
                'data' => \local_grupomakro_core\external\teacher\get_dashboard_data::execute($userid)
            ];
            break;

        case 'local_grupomakro_calendar_get_calendar_events':
            // Lazy-loaded by the TeacherDashboard 'Ver Calendario Completo'
            // dialog after the initial dashboard render. Delegates to the same
            // WS handler that schedules.php uses, then applies the same strict
            // class-scope filter the old dashboard payload used so teachers only
            // see events for their currently-active classes (not for every
            // course where they happen to hold a role assignment).
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/event/get_calendar_events.php');
            $userid = optional_param('userid', 0, PARAM_INT);
            $initdate = optional_param('initDate', null, PARAM_TEXT);
            $enddate = optional_param('endDate', null, PARAM_TEXT);
            $result = \local_grupomakro_core\external\event\get_calendar_events::execute($userid, $initdate, $enddate);
            if (is_array($result) && isset($result['events']) && is_string($result['events'])) {
                $events = json_decode($result['events']);

                // Build the active-class id set for the target user so we can
                // strip out events that belong to courses the teacher is merely
                // role-assigned to but does not currently teach (very common
                // case: a teacher who is editingteacher on 60+ courses but only
                // owns 2 active gmk_class rows — without this filter the
                // calendar shows events for all 60+ courses).
                $scopeUserid = $userid > 0 ? $userid : (int)$USER->id;
                $isScopeAdmin = is_siteadmin($scopeUserid);
                // Support teachers (gmk_class.supportinstructorid) see the same
                // calendar scope as the main instructor. Match either column so
                // a user with the support role is filtered to "their" classes.
                $scopeWhere = $isScopeAdmin
                    ? ''
                    : ' AND (c.instructorid = :instructorid OR c.supportinstructorid = :instructorid2)';
                $scopeParams = [];
                if (!$isScopeAdmin) {
                    $scopeParams['instructorid']  = $scopeUserid;
                    $scopeParams['instructorid2'] = $scopeUserid;
                }
                $activeClasses = $DB->get_records_sql(
                    "SELECT c.id FROM {gmk_class} c WHERE c.closed = 0 $scopeWhere",
                    $scopeParams
                );
                $activeclassset = array_flip(array_map(function ($c) {
                    return (int)$c->id;
                }, $activeClasses));

                $filtered = [];
                if (is_array($events)) {
                    foreach ($events as $ev) {
                        $evclassid = !empty($ev->classId) ? (int)$ev->classId : 0;
                        // Only keep events whose classId matches one of the
                        // teacher's currently-active classes. Events with no
                        // class mapping are dropped (strict scope, matches the
                        // behaviour the dashboard used before lazy-loading).
                        if ($evclassid > 0 && isset($activeclassset[$evclassid])) {
                            $filtered[] = $ev;
                        }
                    }
                }

                $response = [
                    'status' => 'success',
                    'events' => $filtered
                ];
            } else {
                $response = $result;
            }
            break;

        case 'local_grupomakro_get_student_learning_plan_pensum':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/student/get_student_learning_plan_pensum.php');
            $userid = required_param('userId', PARAM_INT);
            $learningplanid = required_param('learningPlanId', PARAM_INT);
            
            $result = \local_grupomakro_core\external\student\get_student_learning_plan_pensum::execute($userid, $learningplanid);
            
            $response = [
                'status' => 'success',
                'data' => $result
            ];
            break;

        case 'local_grupomakro_get_active_classes_for_course':
            require_capability('local/grupomakro_core:bulk_enroll', $context);
            $userid = required_param('userId', PARAM_INT);
            $corecourseid = required_param('coreCourseId', PARAM_INT);
            $learningcourseid = optional_param('learningCourseId', 0, PARAM_INT);
            $learningplanid = optional_param('learningPlanId', 0, PARAM_INT);

            $now = time();
            $baseWhere = "c.approved = 1 AND c.closed = 0 AND c.enddate >= :now";
            $baseParams = ['now' => $now];

            $buildClasses = function($whereSql, $params) use ($DB, $userid) {
                $sql = "SELECT
                            c.id,
                            c.name,
                            c.type,
                            c.typelabel,
                            c.classdays,
                            c.inithourformatted,
                            c.endhourformatted,
                            c.classroomcapacity,
                            c.groupid,
                            c.instructorid,
                            c.initdate,
                            c.enddate,
                            c.corecourseid,
                            c.learningplanid,
                            c.courseid,
                            CONCAT(COALESCE(u.firstname, ''), ' ', COALESCE(u.lastname, '')) AS instructorname
                        FROM {gmk_class} c
                        LEFT JOIN {user} u ON u.id = c.instructorid
                        WHERE $whereSql
                        ORDER BY c.initdate ASC, c.inittimets ASC, c.id ASC";
                $rows = $DB->get_records_sql($sql, $params);
                $result = [];
                foreach ($rows as $row) {
                    $enrolled = 0;
                    $alreadyenrolled = false;
                    if (!empty($row->groupid)) {
                        $enrolled = (int)$DB->count_records_select(
                            'groups_members',
                            'groupid = :gid AND userid <> :instructorid',
                            ['gid' => (int)$row->groupid, 'instructorid' => (int)$row->instructorid]
                        );
                        $alreadyenrolled = groups_is_member((int)$row->groupid, $userid);
                    } else {
                        $enrolled = (int)$DB->count_records_select(
                            'gmk_course_progre',
                            'classid = :classid AND userid <> :instructorid',
                            ['classid' => (int)$row->id, 'instructorid' => (int)$row->instructorid]
                        );
                        $alreadyenrolled = $DB->record_exists('gmk_course_progre', ['classid' => (int)$row->id, 'userid' => $userid]);
                    }

                    $result[] = [
                        'id' => (int)$row->id,
                        'name' => $row->name,
                        'type' => (int)$row->type,
                        'typelabel' => !empty($row->typelabel) ? $row->typelabel : ((string)$row->type === '2' ? 'Mixta' : ((string)$row->type === '1' ? 'Virtual' : 'Presencial')),
                        'classdays' => $row->classdays,
                        'inithourformatted' => $row->inithourformatted,
                        'endhourformatted' => $row->endhourformatted,
                        'classroomcapacity' => (int)$row->classroomcapacity,
                        'enrolled' => $enrolled,
                        'alreadyenrolled' => $alreadyenrolled,
                        'instructorname' => trim($row->instructorname),
                        'initdate' => (int)$row->initdate,
                        'enddate' => (int)$row->enddate,
                        'initdateformatted' => !empty($row->initdate) ? userdate($row->initdate, get_string('strftimedate', 'langconfig')) : '',
                        'enddateformatted' => !empty($row->enddate) ? userdate($row->enddate, get_string('strftimedate', 'langconfig')) : '',
                    ];
                }
                return $result;
            };

            // Return all active classes for the subject, regardless of plan.
            // We merge multiple strategies and dedupe by class id.
            $activeclasses = [];
            $activeclassids = [];
            $mergeclasses = function(array $rows) use (&$activeclasses, &$activeclassids) {
                foreach ($rows as $row) {
                    $cid = (int)($row['id'] ?? 0);
                    if ($cid <= 0 || isset($activeclassids[$cid])) {
                        continue;
                    }
                    $activeclassids[$cid] = true;
                    $activeclasses[] = $row;
                }
            };

            // Strategy 1: exact learning-course map (most precise, plan-linked id).
            if ($learningcourseid > 0) {
                $where = $baseWhere . " AND c.courseid = :learningcourseid";
                $params = $baseParams + ['learningcourseid' => $learningcourseid];
                $mergeclasses($buildClasses($where, $params));
            }

            // Strategy 2: any active class for the same core subject (no plan restriction).
            // This is required so the Academic Director modal can show classes across plans.
            $where = $baseWhere . " AND c.corecourseid = :corecourseid";
            $params = $baseParams + ['corecourseid' => $corecourseid];
            $mergeclasses($buildClasses($where, $params));

            // Strategy 3: student's current period in selected plan (kept for legacy data).
            if ($learningplanid > 0) {
                $currentperiodid = (int)$DB->get_field_sql(
                    "SELECT MAX(lu.currentperiodid)
                       FROM {local_learning_users} lu
                      WHERE lu.userid = :userid
                        AND lu.learningplanid = :learningplanid
                        AND (lu.userroleid = :studentrole OR lu.userrolename = :studentrolename)",
                    [
                        'userid' => $userid,
                        'learningplanid' => $learningplanid,
                        'studentrole' => 5,
                        'studentrolename' => 'student',
                    ]
                );
                if ($currentperiodid > 0) {
                    $where = $baseWhere . " AND c.corecourseid = :corecourseid AND c.periodid = :periodid";
                    $params = $baseParams + [
                        'corecourseid' => $corecourseid,
                        'periodid' => $currentperiodid,
                    ];
                    $mergeclasses($buildClasses($where, $params));
                }
            }

            usort($activeclasses, function($a, $b) {
                $ai = (int)($a['initdate'] ?? 0);
                $bi = (int)($b['initdate'] ?? 0);
                if ($ai === $bi) {
                    return (int)($a['id'] ?? 0) <=> (int)($b['id'] ?? 0);
                }
                return $ai <=> $bi;
            });

            $response = [
                'status' => 'success',
                'classes' => $activeclasses,
            ];
            break;

        case 'local_grupomakro_manual_enroll':
            require_sesskey();
            require_capability('local/grupomakro_core:bulk_enroll', $context);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/schedule/manual_enroll.php');
            $classid = required_param('classId', PARAM_INT);
            $userid = required_param('userId', PARAM_INT);
            $learningplanid = optional_param('learningPlanId', 0, PARAM_INT);
            $allowapproved = optional_param('allowApproved', 0, PARAM_BOOL);
            $result = \local_grupomakro_core\external\schedule\manual_enroll::execute($classid, $userid, $learningplanid, $allowapproved);
            $response = [
                'status' => 'success',
                'data' => $result,
            ];
            break;

        case 'local_grupomakro_enroll_module':
            require_sesskey();
            require_capability('local/grupomakro_core:manage_modules', $context);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/schedule/enroll_module.php');
            $userid         = required_param('userId',       PARAM_INT);
            $corecourseid   = required_param('coreCourseId', PARAM_INT);
            $learningplanid = optional_param('learningPlanId', 0, PARAM_INT);
            $bypass         = optional_param('bypassPayment', 0, PARAM_BOOL);
            $result = \local_grupomakro_core\external\schedule\enroll_module::execute(
                $userid,
                $corecourseid,
                $learningplanid,
                (bool)$bypass
            );
            $response = [
                'status' => 'success',
                'data'   => $result,
            ];
            break;

        case 'local_grupomakro_request_module_invoice':
            require_sesskey();
            require_capability('local/grupomakro_core:manage_modules', $context);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/module_invoice_manager.php');
            $userid         = required_param('userId',          PARAM_INT);
            $corecourseid   = required_param('coreCourseId',    PARAM_INT);
            $learningplanid = optional_param('learningPlanId',  0, PARAM_INT);
            $moduletype     = required_param('moduleType',      PARAM_ALPHAEXT);
            $result = \local_grupomakro_core\local\module_invoice_manager::create_request(
                $userid,
                $corecourseid,
                $learningplanid,
                $moduletype,
                (int)$USER->id
            );
            $response = [
                'status' => $result['ok'] ? 'success' : 'error',
                'data'   => $result,
            ];
            break;

        case 'local_grupomakro_refresh_module_payment':
            require_sesskey();
            require_capability('local/grupomakro_core:manage_modules', $context);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/module_invoice_manager.php');
            $requestid = required_param('requestId', PARAM_INT);
            $result    = \local_grupomakro_core\local\module_invoice_manager::refresh_payment($requestid);
            $response  = [
                'status' => $result['ok'] ? 'success' : 'error',
                'data'   => $result,
            ];
            break;

        case 'local_grupomakro_cancel_module_request':
            require_sesskey();
            require_capability('local/grupomakro_core:manage_modules', $context);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/module_invoice_manager.php');
            $requestid = required_param('requestId', PARAM_INT);
            $result    = \local_grupomakro_core\local\module_invoice_manager::cancel($requestid, (int)$USER->id);
            $response  = [
                'status' => $result['ok'] ? 'success' : 'error',
                'data'   => $result,
            ];
            break;

        case 'local_grupomakro_get_module_requests':
            require_capability('local/grupomakro_core:manage_modules', $context);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/module_invoice_manager.php');
            $statusfilter = optional_param('statusFilter', '', PARAM_TEXT);
            $usersearch   = optional_param('userSearch',  '', PARAM_TEXT);
            $rows = \local_grupomakro_core\local\module_invoice_manager::list_requests(
                $statusfilter !== '' ? $statusfilter : null,
                $usersearch   !== '' ? $usersearch   : null
            );
            $response = [
                'status' => 'success',
                'data'   => array_map(function ($r) {
                    return [
                        'id'               => (int)$r->id,
                        'userid'           => (int)$r->userid,
                        'corecourseid'     => (int)$r->corecourseid,
                        'learningplanid'   => (int)$r->learningplanid,
                        'module_type'      => (string)$r->module_type,
                        'module_type_label'=> \local_grupomakro_core\local\module_invoice_manager::module_type_label((string)$r->module_type),
                        'invoice_id'       => (string)$r->invoice_id,
                        'invoice_number'   => (string)$r->invoice_number,
                        'payment_link'     => (string)$r->payment_link,
                        'amount'           => (float)$r->amount,
                        'payment_state'    => (string)$r->payment_state,
                        'status'           => (string)$r->status,
                        'expires_at'       => (int)$r->expires_at,
                        'paidat'           => (int)$r->paidat,
                        'enrolled_classid' => (int)$r->enrolled_classid,
                        'timecreated'      => (int)$r->timecreated,
                        'fullname'         => trim((string)$r->firstname . ' ' . (string)$r->lastname),
                        'email'            => (string)$r->email,
                        'coursename'       => (string)$r->coursename,
                    ];
                }, $rows),
            ];
            break;

        case 'local_grupomakro_get_student_module_requests':
            require_sesskey();
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/module_invoice_manager.php');
            $userid = required_param('userId', PARAM_INT);
            $rows   = \local_grupomakro_core\local\module_invoice_manager::get_pending_for_user($userid);
            $response = [
                'status' => 'success',
                'data'   => [
                    'requests' => array_map(function ($r) {
                        return [
                            'id'              => (int)$r->id,
                            'corecourseid'    => (int)$r->corecourseid,
                            'coursename'      => (string)$r->coursename,
                            'module_type'     => (string)$r->module_type,
                            'module_type_label' => \local_grupomakro_core\local\module_invoice_manager::module_type_label((string)$r->module_type),
                            'invoice_number'  => (string)$r->invoice_number,
                            'payment_link'    => (string)$r->payment_link,
                            'amount'          => (float)$r->amount,
                            'expires_at'      => (int)$r->expires_at,
                            'payment_state'   => (string)$r->payment_state,
                        ];
                    }, $rows),
                ],
            ];
            break;

        case 'local_grupomakro_get_student_period':
            require_capability('local/grupomakro_core:manageacademicstatus', $context);
            required_param('userId', PARAM_INT); // Mantener compatibilidad con el caller actual.
            $now = time();
            $sp_period = $DB->get_record_sql(
                "SELECT id, name
                   FROM {gmk_academic_periods}
                  WHERE status = 1
                    AND startdate > 0
                    AND startdate <= :now
                    AND (enddate = 0 OR enddate >= :now)
                  ORDER BY startdate DESC, id DESC
                  LIMIT 1",
                ['now' => $now]
            );
            if (!$sp_period) {
                $sp_period = $DB->get_record_sql(
                    "SELECT id, name
                       FROM {gmk_academic_periods}
                      WHERE status = 1
                        AND startdate > 0
                        AND startdate <= :now
                      ORDER BY startdate DESC, id DESC
                      LIMIT 1",
                    ['now' => $now]
                );
            }
            if (!$sp_period) {
                $sp_period = $DB->get_record_sql(
                    "SELECT id, name
                       FROM {gmk_academic_periods}
                      WHERE status = 1
                      ORDER BY startdate DESC, id DESC
                      LIMIT 1"
                );
            }
            $response = [
                'status' => 'success',
                'data'   => ['periodname' => $sp_period ? (string)$sp_period->name : ''],
            ];
            break;

        case 'local_grupomakro_get_student_modules':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/student/get_student_modules.php');
            $userid = required_param('userid', PARAM_INT);
            $modules = \local_grupomakro_core\external\student\get_student_modules::execute($userid);
            $response = [
                'status'  => 'success',
                'modules' => $modules,
            ];
            break;

        case 'local_grupomakro_get_module_list':
            require_capability('local/grupomakro_core:manage_modules', $context);
            $periodid = optional_param('periodId', 0, PARAM_INT);
            $where    = 'gc.is_module = 1';
            $params_q = [];
            if ($periodid > 0) {
                $where   .= ' AND gc.periodid = :periodid';
                $params_q = ['periodid' => $periodid];
            }
            $module_list = $DB->get_records_sql(
                "SELECT gc.id, gc.corecourseid, c.fullname AS coursename, gc.name, gc.module_deadline_days, gc.groupid, gc.periodid,
                        gap.name AS periodcode,
                        COUNT(gme.id) AS enrolled_count
                   FROM {gmk_class} gc
                   JOIN {course} c ON c.id = gc.corecourseid
                   JOIN {gmk_academic_periods} gap ON gap.id = gc.periodid
                   LEFT JOIN {gmk_module_enrollment} gme ON gme.classid = gc.id AND gme.status = 'active'
                  WHERE $where
                  GROUP BY gc.id, gc.corecourseid, c.fullname, gc.name, gc.module_deadline_days, gc.groupid,
                           gc.periodid, gap.name
                  ORDER BY gap.id DESC, c.fullname ASC",
                $params_q
            );
            // Estudiantes de cada módulo (cualquier estado) para el filtro por cédula o nombre.
            foreach ($module_list as $ml) {
                $ml->students = [];
            }
            if ($module_list) {
                list($in_ml, $p_ml) = $DB->get_in_or_equal(array_keys($module_list), SQL_PARAMS_NAMED, 'mlc');
                $ml_students = $DB->get_recordset_sql(
                    "SELECT gme.id, gme.classid, gme.userid, gme.status, u.username, u.firstname, u.lastname
                       FROM {gmk_module_enrollment} gme
                       JOIN {user} u ON u.id = gme.userid AND u.deleted = 0
                      WHERE gme.classid $in_ml
                      ORDER BY u.lastname, u.firstname",
                    $p_ml
                );
                foreach ($ml_students as $mls) {
                    $module_list[$mls->classid]->students[] = [
                        'userid'   => (int)$mls->userid,
                        'username' => (string)$mls->username,
                        'fullname' => trim($mls->firstname . ' ' . $mls->lastname),
                        'status'   => (string)$mls->status,
                    ];
                }
                $ml_students->close();
            }
            $response = ['status' => 'success', 'data' => array_values($module_list)];
            break;

        case 'local_grupomakro_get_module_students':
            require_capability('local/grupomakro_core:manage_modules', $context);
            $classid_m = required_param('classId', PARAM_INT);
            $module_students = $DB->get_records_sql(
                "SELECT gme.id, gme.userid, gme.enrolldate, gme.duedate, gme.status,
                        u.firstname, u.lastname, u.email, u.username,
                        c.fullname AS coursename
                   FROM {gmk_module_enrollment} gme
                   JOIN {user} u ON u.id = gme.userid
                   JOIN {gmk_class} gc ON gc.id = gme.classid
                   JOIN {course} c ON c.id = gc.corecourseid
                  WHERE gme.classid = :classid
                  ORDER BY u.lastname ASC, u.firstname ASC",
                ['classid' => $classid_m]
            );
            $response = ['status' => 'success', 'data' => array_values($module_students)];
            break;

        // ── Revisión y calificación de entregas de módulos (module_management) ──
        case 'local_grupomakro_get_module_submissions':
            // Con classId: estado de entrega por inscripción de ese módulo.
            // Sin classId: cantidad de entregas por calificar por módulo.
            require_capability('local/grupomakro_core:manage_modules', $context);
            $classid_s = optional_param('classId', 0, PARAM_INT);
            $response = ['status' => 'success', 'data' => $classid_s > 0
                ? ['enrollments' => \local_grupomakro_core\module_grading::class_overview($classid_s)]
                : ['pending' => \local_grupomakro_core\module_grading::pending_counts()]];
            break;

        case 'local_grupomakro_get_module_submission_detail':
            require_capability('local/grupomakro_core:manage_modules', $context);
            $response = ['status' => 'success', 'data' =>
                \local_grupomakro_core\module_grading::enrollment_detail(required_param('enrollmentId', PARAM_INT))];
            break;

        case 'local_grupomakro_save_module_grades':
            require_sesskey();
            require_capability('local/grupomakro_core:manage_modules', $context);
            $grades_s = json_decode(required_param('grades', PARAM_RAW), true);
            if (!is_array($grades_s) || !$grades_s) {
                $response = ['status' => 'error', 'data' => ['message' => 'No se recibieron notas para guardar.']];
                break;
            }
            $response = ['status' => 'success', 'data' =>
                \local_grupomakro_core\module_grading::save_grades(required_param('enrollmentId', PARAM_INT), $grades_s)];
            break;

        // ── Informe de evaluación de práctica profesional (lo sube Académica) ──
        case 'local_grupomakro_upload_practice_report':
            require_sesskey();
            require_capability('local/grupomakro_core:manage_modules', $context);
            $response = ['status' => 'success', 'data' => ['report' =>
                \local_grupomakro_core\module_grading::save_report(required_param('enrollmentId', PARAM_INT),
                    $_FILES['report'] ?? [])]];
            break;

        case 'local_grupomakro_delete_practice_report':
            require_sesskey();
            require_capability('local/grupomakro_core:manage_modules', $context);
            \local_grupomakro_core\module_grading::delete_report(required_param('enrollmentId', PARAM_INT));
            $response = ['status' => 'success', 'data' => ['report' => null]];
            break;

        case 'local_grupomakro_get_student_practice_reports':
            // Ficha del estudiante (academicpanel → grademodal).
            if (!has_capability('local/grupomakro_core:view_academic_panel', $context)) {
                require_capability('local/grupomakro_core:manage_modules', $context);
            }
            $response = ['status' => 'success', 'data' =>
                \local_grupomakro_core\module_grading::student_reports(required_param('userId', PARAM_INT))];
            break;

        case 'local_grupomakro_get_module_activities':
            // Returns the gradable activities of a module (course/grade category) with the
            // student's current grade normalized to 0-100. Used to decide whether the grading
            // dialog must be shown when marking the enrollment as completed.
            require_capability('local/grupomakro_core:manage_modules', $context);
            require_once($CFG->libdir . '/gradelib.php');
            $enrollment_id = required_param('enrollmentId', PARAM_INT);
            $enr = $DB->get_record('gmk_module_enrollment', ['id' => $enrollment_id], '*', MUST_EXIST);
            $mclass = $DB->get_record('gmk_class', ['id' => $enr->classid],
                'id, corecourseid, gradecategoryid, coursesectionid', MUST_EXIST);

            // Shared builder: turns grade_items rows into the payload the dialog expects.
            $build_module_activities = function($items) use ($DB, $enr) {
                $out = [];
                foreach ($items as $it) {
                    $name = trim((string)$it->itemname);
                    if ($name === '' && $it->itemtype === 'mod' && !empty($it->itemmodule)) {
                        $name = (string)$DB->get_field($it->itemmodule, 'name',
                            ['id' => (int)$it->iteminstance]);
                    }
                    $current = null;
                    if ((float)$it->grademax > 0) {
                        $gg = $DB->get_record('grade_grades',
                            ['itemid' => (int)$it->id, 'userid' => (int)$enr->userid], 'finalgrade');
                        if ($gg && $gg->finalgrade !== null) {
                            $current = min(round(((float)$gg->finalgrade / (float)$it->grademax) * 100, 2), 100.0);
                        }
                    }
                    $out[] = [
                        'itemid'        => (int)$it->id,
                        'name'          => ($name !== '' ? $name : 'Actividad'),
                        'grademax'      => (float)$it->grademax,
                        'current_grade' => $current,
                    ];
                }
                return $out;
            };

            $activities = [];
            if ((int)$mclass->corecourseid > 0) {
                $act_params = ['cid' => (int)$mclass->corecourseid];
                $cat_sql = '';
                if ((int)$mclass->gradecategoryid > 0) {
                    $cat_sql = ' AND gi.categoryid = :catid';
                    $act_params['catid'] = (int)$mclass->gradecategoryid;
                }
                $items = $DB->get_records_sql(
                    "SELECT gi.id, gi.itemname, gi.itemtype, gi.itemmodule, gi.iteminstance,
                            gi.grademax, gi.grademin
                       FROM {grade_items} gi
                      WHERE gi.courseid = :cid
                        AND gi.itemtype IN ('mod', 'manual')
                        $cat_sql
                   ORDER BY gi.sortorder ASC, gi.id ASC",
                    $act_params
                );
                $activities = $build_module_activities($items);
            }

            // FALLBACK: the module's own grade category is usually EMPTY, because the activity is
            // created in the class section but its grade item stays in the course root category
            // instead of being moved to the class category. The lookup above then returns nothing
            // and the UI reports "el modulo no tiene actividades calificables configuradas", even
            // though the activity exists and is graded.
            //
            // The activities of a class always live in its own course section, so resolve them from
            // there. Scoping by section (not by course) is what keeps this correct on courses shared
            // by many classes, where the course-wide list would return every activity of the course.
            if (empty($activities) && (int)$mclass->coursesectionid > 0) {
                $items = $DB->get_records_sql(
                    "SELECT gi.id, gi.itemname, gi.itemtype, gi.itemmodule, gi.iteminstance,
                            gi.grademax, gi.grademin
                       FROM {course_modules} cm
                       JOIN {modules} m ON m.id = cm.module
                       JOIN {grade_items} gi ON gi.itemmodule = m.name
                                            AND gi.iteminstance = cm.instance
                                            AND gi.courseid = cm.course
                      WHERE cm.section = :sectionid
                        AND cm.deletioninprogress = 0
                        AND gi.itemtype = 'mod'
                   ORDER BY gi.sortorder ASC, gi.id ASC",
                    ['sectionid' => (int)$mclass->coursesectionid]
                );
                $activities = $build_module_activities($items);
            }

            $response = ['status' => 'success', 'data' => ['activities' => $activities]];
            break;

        case 'local_grupomakro_delete_module':
            require_sesskey();
            require_capability('local/grupomakro_core:manage_modules', $context);
            $classid_m = required_param('classId', PARAM_INT);
            $module_class = $DB->get_record('gmk_class', ['id' => $classid_m, 'is_module' => 1], '*', MUST_EXIST);
            $deleted_enrollments = (int)$DB->count_records('gmk_module_enrollment', ['classid' => (int)$module_class->id]);

            delete_class((int)$module_class->id, 'Independent module deleted from module management');
            $DB->delete_records('gmk_module_enrollment', ['classid' => (int)$module_class->id]);

            $response = ['status' => 'success', 'data' => [
                'message' => 'MÃ³dulo eliminado correctamente.',
                'deletedenrollments' => $deleted_enrollments,
            ]];
            break;

        case 'local_grupomakro_update_module_enrollment':
            require_sesskey();
            require_capability('local/grupomakro_core:manage_modules', $context);
            $enrollment_id  = required_param('enrollmentId', PARAM_INT);
            $update_action  = required_param('updateAction',  PARAM_ALPHA);
            $enrollment_rec = $DB->get_record('gmk_module_enrollment', ['id' => $enrollment_id], '*', MUST_EXIST);
            $now_t = time();
            if ($update_action === 'extend') {
                $extra_days = required_param('days', PARAM_INT);
                $extra_days = max(1, min(365, $extra_days));
                $new_due = (int)$enrollment_rec->duedate + ($extra_days * DAYSECS);
                $DB->set_field('gmk_module_enrollment', 'duedate',      $new_due, ['id' => $enrollment_id]);
                $DB->set_field('gmk_module_enrollment', 'timemodified', $now_t,   ['id' => $enrollment_id]);
                $due_fmt = userdate($new_due, get_string('strftimedatefullshort', 'langconfig'));
                $response = ['status' => 'success', 'data' => [
                    'duedate' => $new_due,
                    'message' => 'Plazo extendido. Nueva fecha lÃ­mite: ' . $due_fmt,
                ]];
            } else if ($update_action === 'complete') {
                require_once($CFG->libdir . '/gradelib.php');
                // The enrollment is closed at the very end, once the grade is resolved. Closing
                // it up front used to shut ungraded submissions out of the panel with no grade
                // ever recorded.
                $mod_class = $DB->get_record('gmk_class', ['id' => $enrollment_rec->classid],
                    'id, corecourseid, gradecategoryid, coursesectionid');
                $module_grade = null;

                // Práctica profesional: no se completa sin el informe de evaluación de Académica.
                if ($mod_class && \local_grupomakro_core\module_grading::is_practice_course((int)$mod_class->corecourseid)
                        && !\local_grupomakro_core\module_grading::get_report_file((int)$enrollment_rec->id)) {
                    $response = ['status' => 'error', 'message' => 'Falta el informe de evaluación de la práctica. '
                        . 'Súbalo en "Revisar" antes de completar.', 'data' => ['message' => 'Falta el informe de '
                        . 'evaluación de la práctica. Súbalo en "Revisar" antes de completar.', 'needsreport' => true]];
                    break;
                }

                // Grade items that belong to this module. The module's grade category is often
                // empty (the activity's grade item stays in the course root category), so the
                // class section is the reliable source. Used both to validate submitted grades and
                // to auto-resolve the grade when none are submitted.
                $module_section_items = [];
                if ($mod_class && (int)$mod_class->coursesectionid > 0) {
                    $module_section_items = $DB->get_records_sql(
                        "SELECT gi.id, gi.grademax
                           FROM {course_modules} cm
                           JOIN {modules} m ON m.id = cm.module
                           JOIN {grade_items} gi ON gi.itemmodule = m.name
                                                AND gi.iteminstance = cm.instance
                                                AND gi.courseid = cm.course
                          WHERE cm.section = :sectionid
                            AND cm.deletioninprogress = 0
                            AND gi.itemtype = 'mod'
                       ORDER BY gi.id ASC",
                        ['sectionid' => (int)$mod_class->coursesectionid]
                    );
                }

                // ── Manual entry path ──────────────────────────────────────────────
                // The admin may submit grades (0-100) and weights for the module's
                // activities. Each grade is written back to its grade_item as a manual
                // override, and the weighted average (on a 0-100 scale) becomes the
                // module's final grade.
                $grades_raw = optional_param('grades', '', PARAM_RAW);
                $grades_in  = $grades_raw !== '' ? json_decode($grades_raw, true) : null;

                if ($mod_class && (int)$mod_class->corecourseid > 0
                        && is_array($grades_in) && count($grades_in) > 0) {
                    // Restrict writable items to this module's course (+category when set).
                    $allow_params = ['cid' => (int)$mod_class->corecourseid];
                    $allow_cat_sql = '';
                    if ((int)$mod_class->gradecategoryid > 0) {
                        $allow_cat_sql = ' AND categoryid = :catid';
                        $allow_params['catid'] = (int)$mod_class->gradecategoryid;
                    }
                    $allowed_items = $DB->get_records_sql(
                        "SELECT id FROM {grade_items}
                          WHERE courseid = :cid AND itemtype IN ('mod', 'manual') $allow_cat_sql",
                        $allow_params
                    );
                    // The dialog may legitimately offer items resolved from the class section when
                    // the grade category is empty; accept those too or the save would silently skip
                    // every row.
                    foreach ($module_section_items as $sid => $sitem) {
                        if (!isset($allowed_items[$sid])) {
                            $allowed_items[$sid] = (object)['id' => $sid];
                        }
                    }

                    $sum_w = 0.0; $sum_gw = 0.0;
                    foreach ($grades_in as $g) {
                        $itemid = isset($g['itemid']) ? (int)$g['itemid'] : 0;
                        if ($itemid <= 0 || !isset($allowed_items[$itemid]) || !isset($g['grade'])) {
                            continue;
                        }
                        $gval = (float)$g['grade'];
                        $gval = max(0.0, min(100.0, $gval));
                        $wval = isset($g['weight']) ? max(0.0, (float)$g['weight']) : 0.0;

                        $gi = \grade_item::fetch(['id' => $itemid]);
                        if ($gi && (float)$gi->grademax > 0) {
                            $finalg = ($gval / 100.0) * (float)$gi->grademax;
                            $gi->update_final_grade((int)$enrollment_rec->userid, $finalg, 'manual', '', FORMAT_MOODLE);
                        }
                        $sum_w  += $wval;
                        $sum_gw += $gval * $wval;
                    }
                    if ($sum_w > 0) {
                        $module_grade = min(round($sum_gw / $sum_w, 2), 100.0);
                    }
                }

                // ── Auto-resolve fallback ──────────────────────────────────────────
                // No grades submitted: resolve from the module's activities (its category, or
                // the class section when the category is empty, otherwise the enrollment would be
                // closed without registering the grade the student actually has). A module can
                // hold several activities: read the one this student was graded on, the most
                // recently graded if more than one.
                if ($module_grade === null && $mod_class && (int)$mod_class->corecourseid > 0) {
                    $candidate_items = [];
                    if ((int)$mod_class->gradecategoryid > 0) {
                        $candidate_items = array_keys($DB->get_records_sql(
                            "SELECT gi.id
                               FROM {grade_items} gi
                              WHERE gi.categoryid = :catid
                                AND gi.courseid   = :cid
                                AND gi.itemtype  IN ('mod', 'manual')
                                AND COALESCE(gi.itemmodule, '') <> 'attendance'",
                            ['catid' => (int)$mod_class->gradecategoryid, 'cid' => (int)$mod_class->corecourseid]
                        ));
                    }
                    $candidate_items = array_values(array_unique(array_merge(
                        $candidate_items, array_map('intval', array_keys($module_section_items)))));
                    if ($candidate_items) {
                        list($ci_sql, $ci_params) = $DB->get_in_or_equal($candidate_items, SQL_PARAMS_NAMED, 'mci');
                        $gg = $DB->get_record_sql(
                            "SELECT gg.finalgrade, gi.grademax
                               FROM {grade_grades} gg
                               JOIN {grade_items} gi ON gi.id = gg.itemid
                              WHERE gg.itemid $ci_sql
                                AND gg.userid = :uid
                                AND gg.finalgrade IS NOT NULL
                                AND gi.grademax > 0
                                AND COALESCE(gi.itemmodule, '') <> 'attendance'
                           ORDER BY gg.timemodified DESC, gi.id DESC",
                            $ci_params + ['uid' => (int)$enrollment_rec->userid],
                            IGNORE_MULTIPLE
                        );
                        if ($gg) {
                            $module_grade = min(
                                round(((float)$gg->finalgrade / (float)$gg->grademax) * 100, 2),
                                100.0
                            );
                        }
                    }
                }

                // No grade resolved but the student did submit: refuse to close. A closed
                // enrollment disappears from the panel and the grade can never be registered
                // afterwards, which is how students ended up showing "Disponible" while holding
                // a delivered assignment.
                if ($module_grade === null && !empty($module_section_items)) {
                    $pending_activity = '';
                    foreach ($module_section_items as $sitemid => $sitem) {
                        $gi_rec = $DB->get_record('grade_items', ['id' => $sitemid],
                            'id, itemmodule, iteminstance, itemname');
                        if (!$gi_rec || $gi_rec->itemmodule !== 'assign') {
                            continue;
                        }
                        if ($DB->record_exists('assign_submission', [
                                'assignment' => (int)$gi_rec->iteminstance,
                                'userid'     => (int)$enrollment_rec->userid,
                                'status'     => 'submitted'])) {
                            $pending_activity = (string)$gi_rec->itemname;
                            break;
                        }
                    }
                    if ($pending_activity !== '') {
                        $response = ['status' => 'error', 'data' => ['message' =>
                            'El estudiante entregó «' . $pending_activity . '» y la actividad '
                            . 'aún no está calificada. Califíquela y vuelva a completar el '
                            . 'módulo: la inscripción sigue activa y la asignatura queda en '
                            . '"Cursando".']];
                        break;
                    }
                }

                $DB->set_field('gmk_module_enrollment', 'status',       'completed', ['id' => $enrollment_id]);
                $DB->set_field('gmk_module_enrollment', 'timemodified', $now_t,      ['id' => $enrollment_id]);

                // Close the module class only once NO student remains active in it. The class
                // is shared by every student of the subject in the period (enroll_module reuses
                // it), so closing it on the first completion made the grade resolver treat the
                // module as finished for the students still working on it.
                if ($mod_class && (int)$mod_class->id > 0 && empty($mod_class->closed)
                        && !$DB->record_exists('gmk_module_enrollment',
                            ['classid' => (int)$mod_class->id, 'status' => 'active'])) {
                    $DB->set_field('gmk_class', 'closed', 1, ['id' => (int)$mod_class->id]);
                }

                // Update gmk_course_progre with the resolved status and grade. The row is
                // normally the one bound to this class. If none exists, fall back to the
                // student's row in their REAL plan (a row with learningplanid=0 is an
                // orphan from the old enroll_module bug and must NOT be updated).
                $progre = $DB->get_record('gmk_course_progre',
                    ['userid' => (int)$enrollment_rec->userid, 'classid' => (int)$enrollment_rec->classid],
                    'id, status');
                if (!$progre && $mod_class && (int)$mod_class->corecourseid > 0) {
                    // Prefer the row that belongs to the student's real plan (matches
                    // local_learning_users.status='activo' for the same user). Rows with
                    // learningplanid=0 are orphan side-effects of the pre-2026-09-08
                    // enroll_module bug — they must NOT receive the resolved grade.
                    $progre = $DB->get_record_sql(
                        "SELECT p.id, p.status
                           FROM {gmk_course_progre} p
                           JOIN {local_learning_users} lu ON lu.userid = p.userid
                                AND lu.learningplanid = p.learningplanid
                                AND lu.status = 'activo'
                          WHERE p.userid = :uid AND p.courseid = :cid
                            AND p.learningplanid > 0
                       ORDER BY p.id ASC",
                        ['uid' => (int)$enrollment_rec->userid, 'cid' => (int)$mod_class->corecourseid],
                        IGNORE_MULTIPLE
                    );
                    if (!$progre) {
                        // Student isn't active in any plan for this subject — keep the
                        // legacy fallback to any non-zero-planid row to avoid losing the
                        // grade write, but still skip the orphan (learningplanid=0).
                        $progre = $DB->get_record_sql(
                            "SELECT p.id, p.status
                               FROM {gmk_course_progre} p
                              WHERE p.userid = :uid AND p.courseid = :cid
                                AND p.learningplanid > 0
                           ORDER BY p.id ASC",
                            ['uid' => (int)$enrollment_rec->userid, 'cid' => (int)$mod_class->corecourseid],
                            IGNORE_MULTIPLE
                        );
                    }
                }
                if ($progre && $module_grade !== null) {
                    $new_status = gmk_classify_student_grade($module_grade, 0);
                    $DB->execute(
                        "UPDATE {gmk_course_progre}
                            SET status = :s, grade = :g, progress = 100, timemodified = :t
                          WHERE id = :id",
                        ['s' => $new_status, 'g' => $module_grade, 't' => $now_t, 'id' => $progre->id]
                    );
                    // Now that the canonical row carries the resolved grade, drop any
                    // orphan side-effect rows for the same (user, course) that the old
                    // enroll_module bug left behind.
                    $DB->delete_records('gmk_course_progre',
                        ['userid' => (int)$enrollment_rec->userid,
                         'courseid' => (int)$mod_class->corecourseid,
                         'learningplanid' => 0]);
                }

                $grade_msg = $module_grade !== null
                    ? ' Nota registrada: ' . $module_grade . '/100.'
                    : ' No se encontró nota calificada para el estudiante.';
                $response = ['status' => 'success', 'data' => ['message' => 'Inscripción marcada como completada.' . $grade_msg]];
            } else if ($update_action === 'remove') {
                // Get class info to remove from group
                $class_rec = $DB->get_record('gmk_class', ['id' => $enrollment_rec->classid], 'id, groupid, corecourseid, learningplanid');
                // Remove from Moodle group
                if ($class_rec && !empty($class_rec->groupid)) {
                    require_once($CFG->dirroot . '/group/lib.php');
                    groups_remove_member((int)$class_rec->groupid, (int)$enrollment_rec->userid);
                }
                // Restore original course progress status if available.
                if (isset($enrollment_rec->original_status) && $enrollment_rec->original_status !== null) {
                    $progress = $DB->get_record('gmk_course_progre', [
                        'userid' => $enrollment_rec->userid,
                        'courseid' => $class_rec->corecourseid,
                        'learningplanid' => $class_rec->learningplanid,
                    ]);
                    if ($progress) {
                        $DB->set_field('gmk_course_progre', 'status', $enrollment_rec->original_status, ['id' => $progress->id]);
                    }
                }
                // Delete the enrollment record
                $DB->delete_records('gmk_module_enrollment', ['id' => $enrollment_id]);
                $response = ['status' => 'success', 'data' => [
                    'message'    => 'Estudiante desvinculado del mÃ³dulo correctamente.',
                    'was_active' => ($enrollment_rec->status === 'active'),
                ]];
            } else {
                $response = ['status' => 'error', 'data' => ['message' => 'AcciÃ³n no reconocida.']];
            }
            break;

        case 'local_grupomakro_withdraw_student':
            require_sesskey();
            require_capability('local/grupomakro_core:manageacademicstatus', $context);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/schedule/withdraw_student.php');
            $classid = required_param('classId', PARAM_INT);
            $userid  = required_param('userId', PARAM_INT);
            $learningplanid = optional_param('learningPlanId', 0, PARAM_INT);
            $result  = \local_grupomakro_core\external\schedule\withdraw_student::execute($classid, $userid, $learningplanid);
            $response = [
                'status' => 'success',
                'data'   => $result,
            ];
            break;

        case 'local_grupomakro_withdraw_from_course':
            require_sesskey();
            require_capability('local/grupomakro_core:manageacademicstatus', $context);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/schedule/withdraw_from_course.php');
            $corecourseid = required_param('coreCourseId', PARAM_INT);
            $userid       = required_param('userId', PARAM_INT);
            $confirmmodules = optional_param('confirmModules', 0, PARAM_INT);
            $result = \local_grupomakro_core\external\schedule\withdraw_from_course::execute($userid, $corecourseid, $confirmmodules);
            $response = [
                'status' => 'success',
                'data'   => $result,
            ];
            break;

        case 'local_grupomakro_homologate_course_grade':
            require_sesskey();
            require_capability('local/grupomakro_core:manage_homologations', $context);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/student/homologate_course_grade.php');
            $userid         = required_param('userId',         PARAM_INT);
            $learningplanid = required_param('learningPlanId', PARAM_INT);
            $corecourseid   = required_param('coreCourseId',   PARAM_INT);
            $grade          = required_param('grade',          PARAM_FLOAT);
            $type           = required_param('type',           PARAM_TEXT);
            $observation    = required_param('observation',    PARAM_RAW);
            $result = \local_grupomakro_core\external\student\homologate_course_grade::execute(
                $userid,
                $learningplanid,
                $corecourseid,
                $grade,
                $type,
                $observation
            );
            $response = [
                'status' => $result['status'] === 'error' ? 'error' : 'success',
                'data'   => $result,
            ];
            break;

        // ---- Homologation Manager ------------------------------------------------
        case 'local_grupomakro_homolmgr_get_form_data':
            require_capability('local/grupomakro_core:manage_homologations', $context);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/homologation/get_form_data.php');
            $response = ['status' => 'success', 'data' => \local_grupomakro_core\external\homologation\get_form_data::execute()];
            break;

        case 'local_grupomakro_homolmgr_list_rules':
            require_capability('local/grupomakro_core:manage_homologations', $context);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/homologation/list_rules.php');
            $response = ['status' => 'success', 'data' => \local_grupomakro_core\external\homologation\list_rules::execute()];
            break;

        case 'local_grupomakro_homolmgr_save_rule':
            require_sesskey();
            require_capability('local/grupomakro_core:manage_homologations', $context);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/homologation/save_rule.php');
            $result = \local_grupomakro_core\external\homologation\save_rule::execute(
                required_param('originPlanId', PARAM_INT),
                required_param('originCourseId', PARAM_INT),
                required_param('destPlanId', PARAM_INT),
                required_param('destCourseId', PARAM_INT),
                optional_param('type', 'homologacion', PARAM_TEXT)
            );
            $response = ['status' => $result['status'] === 'error' ? 'error' : 'success', 'data' => $result];
            break;

        case 'local_grupomakro_homolmgr_delete_rule':
            require_sesskey();
            require_capability('local/grupomakro_core:manage_homologations', $context);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/homologation/delete_rule.php');
            $result = \local_grupomakro_core\external\homologation\delete_rule::execute(required_param('id', PARAM_INT));
            $response = ['status' => $result['status'] === 'error' ? 'error' : 'success', 'data' => $result];
            break;

        case 'local_grupomakro_homolmgr_preview':
            require_capability('local/grupomakro_core:manage_homologations', $context);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/homologation/preview.php');
            $rulesraw = optional_param('rules', '', PARAM_RAW);
            $rules = $rulesraw !== '' ? json_decode($rulesraw, true) : [];
            if (!is_array($rules)) {
                $rules = [];
            }
            $result = \local_grupomakro_core\external\homologation\preview::execute($rules);
            $response = ['status' => 'success', 'data' => $result];
            break;

        case 'local_grupomakro_homolmgr_apply':
            require_sesskey();
            require_capability('local/grupomakro_core:manage_homologations', $context);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/homologation/apply.php');
            $rulesraw = optional_param('rules', '', PARAM_RAW);
            $rules = $rulesraw !== '' ? json_decode($rulesraw, true) : [];
            if (!is_array($rules)) {
                $rules = [];
            }
            $result = \local_grupomakro_core\external\homologation\apply::execute($rules);
            $response = ['status' => 'success', 'data' => $result];
            break;

        case 'local_grupomakro_get_course_absences_detail':
            require_capability('local/grupomakro_core:viewabsencedashboard', $context);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/student/get_course_absences_detail.php');
            $userid       = required_param('userId',       PARAM_INT);
            $corecourseid = required_param('coreCourseId', PARAM_INT);
            $result = \local_grupomakro_core\external\student\get_course_absences_detail::execute($userid, $corecourseid);
            $response = [
                'status' => 'success',
                'data'   => $result,
            ];
            break;

        case 'local_grupomakro_revert_homologation':
            require_sesskey();
            require_capability('local/grupomakro_core:manage_homologations', $context);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/student/revert_homologation.php');
            $userid         = required_param('userId',         PARAM_INT);
            $learningplanid = required_param('learningPlanId', PARAM_INT);
            $corecourseid   = required_param('coreCourseId',   PARAM_INT);
            $reason         = optional_param('reason', '',    PARAM_RAW);
            $result = \local_grupomakro_core\external\student\revert_homologation::execute(
                $userid,
                $learningplanid,
                $corecourseid,
                $reason
            );
            $response = [
                'status' => $result['status'] === 'error' ? 'error' : 'success',
                'data'   => $result,
            ];
            break;

        case 'local_grupomakro_get_homologation_audit':
            require_capability('local/grupomakro_core:view_movement_audit', $context);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/student/get_homologation_audit.php');
            $userid         = required_param('userId',         PARAM_INT);
            $corecourseid   = required_param('coreCourseId',   PARAM_INT);
            $learningplanid = optional_param('learningPlanId', 0,    PARAM_INT);
            $limit          = optional_param('limit',         50,   PARAM_INT);
            $result = \local_grupomakro_core\external\student\get_homologation_audit::execute(
                $userid,
                $corecourseid,
                $learningplanid,
                $limit
            );
            $response = [
                'status' => 'success',
                'data'   => $result,
            ];
            break;

        case 'local_grupomakro_get_student_course_pensum_activities':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/student/get_student_course_pensum_activities.php');
            $userid = required_param('userId', PARAM_INT);
            $classid = required_param('classId', PARAM_INT);
            
            // We need courseId from classId
            $courseid = $DB->get_field('gmk_class', 'courseid', ['id' => $classid]);
            
            if (!$courseid) {
                $response = ['status' => 'error', 'message' => 'Class not found'];
                break;
            }

            $result = \local_grupomakro_core\external\student\get_student_course_pensum_activities::execute($userid, $courseid);
            
            $response = [
                'status' => 'success',
                'data' => $result
            ];
            break;

        case 'local_grupomakro_get_student_gradebook':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/student/get_student_gradebook.php');
            $userid   = required_param('userId',  PARAM_INT);
            $classid  = required_param('classId', PARAM_INT);
            $courseid = $DB->get_field('gmk_class', 'corecourseid', ['id' => $classid]);
            if (!$courseid) {
                $response = ['status' => 'error', 'message' => 'Clase no encontrada o sin curso vinculado.'];
                break;
            }
            $result   = \local_grupomakro_core\external\student\get_student_gradebook::execute($userid, $courseid);
            $response = ['status' => 'success', 'data' => $result];
            break;

        case 'local_grupomakro_get_class_stats':
            require_sesskey();
            require_capability('local/grupomakro_core:manage_courses', $context);
            $classid = required_param('classId', PARAM_INT);
            $stats   = gmk_get_class_dashboard_stats($classid);
            $response = ['status' => 'success', 'data' => $stats];
            break;

        case 'local_grupomakro_get_credit_report':
            require_sesskey();
            require_capability('local/grupomakro_core:view_credit_report', $context);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/credit_report.php');
            $userid = required_param('userId', PARAM_INT);
            $planid = optional_param('planId', 0, PARAM_INT);
            $scope  = optional_param('scope', 'all', PARAM_ALPHA);
            $report = \local_grupomakro_core\local\credit_report::build($userid, $planid, $scope);
            $response = ['status' => 'success', 'data' => $report];
            break;

        case 'local_grupomakro_close_class_period':
            require_sesskey();
            require_capability('local/grupomakro_core:manage_courses', $context);
            $classid = required_param('classId', PARAM_INT);
            // allowEmpty=1 only after the operator confirmed closing a class with
            // no students left to grade (see manage_courses.js).
            $allowempty = (bool)optional_param('allowEmpty', 0, PARAM_INT);
            $result  = gmk_close_class_with_grade_recalc($classid, $allowempty);
            $response = ['status' => 'success', 'data' => $result];
            break;

        case 'local_grupomakro_get_class_close_pending':
            require_sesskey();
            require_capability('local/grupomakro_core:manage_courses', $context);
            $classid = required_param('classId', PARAM_INT);
            $response = ['status' => 'success', 'data' => gmk_get_class_close_pending($classid)];
            break;

        case 'local_grupomakro_fix_attendance_setunmarked':
            require_sesskey();
            require_capability('local/grupomakro_core:manage_courses', $context);
            $attendances = $DB->get_records('attendance', [], '', 'id');
            $fixed = 0;
            foreach ($attendances as $att) {
                gmk_attendance_ensure_setunmarked((int)$att->id);
                $fixed++;
            }
            $response = ['status' => 'success', 'fixed' => $fixed];
            break;

        case 'local_grupomakro_close_period':
            require_sesskey();
            require_capability('local/grupomakro_core:manage_courses', $context);
            $periodid = required_param('periodId', PARAM_INT);
            $fp = $DB->get_record('gmk_academic_periods', ['id' => $periodid]);
            if (!$fp) {
                $response = ['status' => 'error', 'message' => 'Período académico no encontrado.'];
                break;
            }
            // Find all open (non-closed, approved) classes whose initdate falls within the period.
            $openClasses = $DB->get_records_sql(
                "SELECT id, name FROM {gmk_class}
                  WHERE closed = 0
                    AND approved = 1
                    AND initdate >= :fp_start
                    AND initdate <= :fp_end
                  ORDER BY id ASC",
                ['fp_start' => (int)$fp->startdate, 'fp_end' => (int)$fp->enddate]
            );
            $results = [];
            foreach ($openClasses as $cl) {
                $r = gmk_close_class_with_grade_recalc((int)$cl->id);
                $results[] = [
                    'classid'  => (int)$cl->id,
                    'name'     => $cl->name,
                    'ok'       => (bool)$r['ok'],
                    'error'    => $r['error'] ?? null,
                    'summary'  => $r['summary'] ?? null,
                ];
            }
            $response = ['status' => 'success', 'data' => [
                'period_name' => $fp->name,
                'total'       => count($openClasses),
                'results'     => $results,
            ]];
            break;

        case 'local_grupomakro_get_course_activities_for_student':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/student/get_student_course_pensum_activities.php');
            $userid   = required_param('userId',   PARAM_INT);
            $courseid = required_param('courseId', PARAM_INT);
            $result   = \local_grupomakro_core\external\student\get_student_course_pensum_activities::execute($userid, $courseid);
            $response = ['status' => 'success', 'data' => $result];
            break;

        case 'local_grupomakro_get_student_schedule_pdf_data':
            require_sesskey();
            require_capability('local/grupomakro_core:view_academic_panel', $context);
            $userid = required_param('userId', PARAM_INT);
            $periodfilter = optional_param('periodId', 0, PARAM_INT);
            $includeoverlapping = optional_param('includeOverlapping', 1, PARAM_INT) ? 1 : 0;

            $student = $DB->get_record(
                'user',
                ['id' => $userid, 'deleted' => 0],
                'id,firstname,lastname,email,idnumber',
                MUST_EXIST
            );

            $periodtable = '';
            foreach (['gmk_academic_periods', 'gmk_periods', 'local_learning_periods'] as $candidateperiodtable) {
                try {
                    $cols = $DB->get_columns($candidateperiodtable);
                    if (is_array($cols) && isset($cols['id']) && isset($cols['name'])) {
                        $periodtable = $candidateperiodtable;
                        break;
                    }
                } catch (Throwable $periodtableerror) {
                    // Continue with fallback tables.
                }
            }

            $periodnames = [];
            $periodslist = [];
            $selectedperiod = null;
            if ($periodtable !== '') {
                $periodrows = $DB->get_records_sql(
                    "SELECT id, name, startdate, enddate, status FROM {" . $periodtable . "} ORDER BY startdate DESC, id DESC"
                );
                foreach ($periodrows as $periodrow) {
                    $pid = (int)$periodrow->id;
                    $periodnames[$pid] = (string)$periodrow->name;
                    $periodslist[] = [
                        'id' => $pid,
                        'name' => (string)$periodrow->name,
                        'startdate' => (int)$periodrow->startdate,
                        'enddate' => (int)$periodrow->enddate,
                        'status' => isset($periodrow->status) ? (int)$periodrow->status : 1,
                    ];
                }
                if ($periodfilter > 0 && isset($periodnames[$periodfilter])) {
                    $selectedperiod = $periodslist[$periodfilter] ?? null;
                    if ($selectedperiod === null) {
                        foreach ($periodslist as $p) {
                            if ((int)$p['id'] === $periodfilter) {
                                $selectedperiod = $p;
                                break;
                            }
                        }
                    }
                }
            }

            $params = [
                'userid_group' => $userid,
                'userid_progre' => $userid,
                'userid_queue' => $userid,
                'userid_prereg' => $userid,
            ];
            $whereperiod = '';
            if ($periodfilter > 0) {
                $params['periodfilter'] = $periodfilter;
                $periodclauses = ['c.periodid = :periodfilter'];
                if ($includeoverlapping && is_array($selectedperiod)) {
                    $pstart = (int)($selectedperiod['startdate'] ?? 0);
                    $pend = (int)($selectedperiod['enddate'] ?? 0);
                    if ($pstart > 0 || $pend > 0) {
                        // Use unique placeholder names per occurrence to keep the
                        // placeholder count in sync with the bound parameters
                        // (mysqli requires one value per ? placeholder).
                        $params['overlapend'] = $pend;
                        $params['overlapstart'] = $pstart;
                        $params['periodfilter_excl'] = $periodfilter;
                        // Course from another period overlaps with the selected
                        // period when: course.initdate <= period.enddate AND
                        // (course.enddate = 0 OR course.enddate >= period.startdate).
                        $periodclauses[] = "(c.periodid <> :periodfilter_excl "
                            . "AND c.initdate > 0 AND c.initdate <= :overlapend "
                            . "AND (c.enddate = 0 OR c.enddate >= :overlapstart))";
                    }
                }
                $whereperiod = ' AND (' . implode(' OR ', $periodclauses) . ')';
            }

            $classsql = "SELECT
                            c.id,
                            c.name,
                            c.periodid,
                            c.shift,
                            c.type,
                            c.typelabel,
                            c.initdate,
                            c.enddate,
                            c.inithourformatted,
                            c.endhourformatted,
                            c.classdays,
                            c.groupid,
                            c.learningplanid,
                            c.corecourseid,
                            c.classroomid,
                            COALESCE(room.name, 'Sin aula') AS classroomname,
                            CONCAT(COALESCE(tu.firstname, ''), ' ', COALESCE(tu.lastname, '')) AS instructorname,
                            COALESCE(core.fullname, c.name) AS subjectname,
                            COALESCE(lp.name, '') AS learningplanname,
                            MAX(CASE WHEN gm.id IS NOT NULL THEN 1 ELSE 0 END) AS in_group,
                            MAX(CASE WHEN gcp.id IS NOT NULL AND gcp.status = 2 THEN 1 ELSE 0 END) AS in_progre,
                            MAX(CASE WHEN cq.id IS NOT NULL THEN 1 ELSE 0 END) AS in_queue,
                            MAX(CASE WHEN cpr.id IS NOT NULL THEN 1 ELSE 0 END) AS in_prereg
                        FROM {gmk_class} c
                        LEFT JOIN {groups_members} gm ON gm.groupid = c.groupid AND gm.userid = :userid_group
                        LEFT JOIN {gmk_course_progre} gcp ON gcp.classid = c.id AND gcp.userid = :userid_progre
                        LEFT JOIN {gmk_class_queue} cq ON cq.classid = c.id AND cq.userid = :userid_queue
                        LEFT JOIN {gmk_class_pre_registration} cpr ON cpr.classid = c.id AND cpr.userid = :userid_prereg
                        LEFT JOIN {user} tu ON tu.id = c.instructorid
                        LEFT JOIN {gmk_classrooms} room ON room.id = c.classroomid
                        LEFT JOIN {course} core ON core.id = c.corecourseid
                        LEFT JOIN {local_learning_plans} lp ON lp.id = c.learningplanid
                        WHERE c.closed = 0
                          AND (
                            gm.id IS NOT NULL
                            OR (gcp.id IS NOT NULL AND gcp.status = 2)
                          )
                          {$whereperiod}
                        GROUP BY
                            c.id, c.name, c.periodid, c.shift, c.type, c.typelabel, c.initdate, c.enddate,
                            c.inithourformatted, c.endhourformatted, c.classdays, c.groupid, c.learningplanid,
                            c.corecourseid, c.classroomid, room.name, tu.firstname, tu.lastname, core.fullname, lp.name
                        ORDER BY c.periodid DESC, c.initdate ASC, c.inittimets ASC, c.id ASC";

            $classrows = $DB->get_records_sql($classsql, $params);
            $classids = array_map(static function($row) {
                return (int)$row->id;
            }, array_values($classrows));

            $schedulemap = [];
            $schedulestructmap = [];
            if (!empty($classids)) {
                list($classinsql, $classinparams) = $DB->get_in_or_equal($classids, SQL_PARAMS_NAMED, 'cid');
                $schedulerows = $DB->get_records_sql(
                    "SELECT id, classid, day, start_time, end_time
                       FROM {gmk_class_schedules}
                      WHERE classid {$classinsql}
                   ORDER BY classid ASC, id ASC",
                    $classinparams
                );

                $daymeta = [
                    'lunes' => ['label' => 'Lunes', 'index' => 1],
                    'monday' => ['label' => 'Lunes', 'index' => 1],
                    'martes' => ['label' => 'Martes', 'index' => 2],
                    'tuesday' => ['label' => 'Martes', 'index' => 2],
                    'miercoles' => ['label' => 'Miercoles', 'index' => 3],
                    'wednesday' => ['label' => 'Miercoles', 'index' => 3],
                    'jueves' => ['label' => 'Jueves', 'index' => 4],
                    'thursday' => ['label' => 'Jueves', 'index' => 4],
                    'viernes' => ['label' => 'Viernes', 'index' => 5],
                    'friday' => ['label' => 'Viernes', 'index' => 5],
                    'sabado' => ['label' => 'Sabado', 'index' => 6],
                    'saturday' => ['label' => 'Sabado', 'index' => 6],
                    'domingo' => ['label' => 'Domingo', 'index' => 7],
                    'sunday' => ['label' => 'Domingo', 'index' => 7],
                ];

                $normalizetime = static function($value) {
                    $value = trim((string)$value);
                    if ($value === '') {
                        return '--';
                    }
                    if (preg_match('/^(\d{1,2}):(\d{2})/', $value, $matches)) {
                        return sprintf('%02d:%02d', (int)$matches[1], (int)$matches[2]);
                    }
                    return $value;
                };

                foreach ($schedulerows as $schedulerow) {
                    $classidkey = (int)$schedulerow->classid;
                    if (!isset($schedulemap[$classidkey])) {
                        $schedulemap[$classidkey] = [];
                    }
                    if (!isset($schedulestructmap[$classidkey])) {
                        $schedulestructmap[$classidkey] = [];
                    }
                    $daytoken = cleanString((string)$schedulerow->day);
                    $meta = $daymeta[$daytoken] ?? ['label' => ((string)$schedulerow->day ?: 'Dia'), 'index' => 0];
                    $daylabel = (string)$meta['label'];
                    $dayindex = (int)$meta['index'];
                    $start = $normalizetime($schedulerow->start_time);
                    $end = $normalizetime($schedulerow->end_time);
                    $piece = trim($daylabel . ' ' . $start . '-' . $end);
                    if ($piece !== '' && !in_array($piece, $schedulemap[$classidkey], true)) {
                        $schedulemap[$classidkey][] = $piece;
                    }
                    $alreadyexists = false;
                    foreach ($schedulestructmap[$classidkey] as $existingentry) {
                        if (
                            ((int)$existingentry['dayindex']) === $dayindex &&
                            ((string)$existingentry['start']) === $start &&
                            ((string)$existingentry['end']) === $end
                        ) {
                            $alreadyexists = true;
                            break;
                        }
                    }
                    if (!$alreadyexists) {
                        $schedulestructmap[$classidkey][] = [
                            'day' => $daylabel,
                            'dayindex' => $dayindex,
                            'start' => $start,
                            'end' => $end,
                        ];
                    }
                }
            }

            $bitdaylabels = ['Dom', 'Lun', 'Mar', 'Mie', 'Jue', 'Vie', 'Sab'];
            $types = ['Presencial', 'Virtual', 'Mixta'];
            $outputclasses = [];

            foreach ($classrows as $classrow) {
                $cid = (int)$classrow->id;
                $schedulepieces = $schedulemap[$cid] ?? [];
                $schedulestruct = $schedulestructmap[$cid] ?? [];
                if (empty($schedulepieces) && !empty($classrow->classdays)) {
                    $parts = explode('/', (string)$classrow->classdays);
                    foreach ($parts as $idx => $flag) {
                        if ((string)$flag === '1' && isset($bitdaylabels[$idx])) {
                            $startfallback = $classrow->inithourformatted ?: '--';
                            $endfallback = $classrow->endhourformatted ?: '--';
                            $schedulepieces[] = $bitdaylabels[$idx] . ' ' . $startfallback . '-' . $endfallback;
                            $schedulestruct[] = [
                                'day' => $bitdaylabels[$idx],
                                'dayindex' => ($idx === 0 ? 7 : $idx),
                                'start' => $startfallback,
                                'end' => $endfallback,
                            ];
                        }
                    }
                }
                if (empty($schedulepieces) && (!empty($classrow->inithourformatted) || !empty($classrow->endhourformatted))) {
                    $schedulepieces[] = ($classrow->inithourformatted ?: '--') . '-' . ($classrow->endhourformatted ?: '--');
                }

                $statuslabel = 'Relacionado';
                if (!empty($classrow->in_group) || !empty($classrow->in_progre)) {
                    $statuslabel = 'Inscrito';
                } else if (!empty($classrow->in_queue)) {
                    $statuslabel = 'Pendiente';
                } else if (!empty($classrow->in_prereg)) {
                    $statuslabel = 'Pre-registrado';
                }

                $typelabel = trim((string)$classrow->typelabel);
                if ($typelabel === '') {
                    $typeidx = (int)$classrow->type;
                    $typelabel = $types[$typeidx] ?? 'Presencial';
                }

                $outputclasses[] = [
                    'id' => $cid,
                    'name' => (string)$classrow->name,
                    'subjectname' => (string)$classrow->subjectname,
                    'periodid' => (int)$classrow->periodid,
                    'periodname' => (string)($periodnames[(int)$classrow->periodid] ?? ''),
                    'isoverlapping' => ($periodfilter > 0 && (int)$classrow->periodid !== $periodfilter),
                    'shift' => (string)$classrow->shift,
                    'typelabel' => $typelabel,
                    'classroomname' => (string)$classrow->classroomname,
                    'instructorname' => trim((string)$classrow->instructorname),
                    'learningplanname' => (string)$classrow->learningplanname,
                    'initdate' => (int)$classrow->initdate,
                    'enddate' => (int)$classrow->enddate,
                    'initdateformatted' => !empty($classrow->initdate) ? userdate((int)$classrow->initdate, get_string('strftimedate', 'langconfig')) : '',
                    'enddateformatted' => !empty($classrow->enddate) ? userdate((int)$classrow->enddate, get_string('strftimedate', 'langconfig')) : '',
                    'schedulepieces' => array_values($schedulepieces),
                    'schedules' => array_values($schedulestruct),
                    'schedulelabel' => implode(' | ', $schedulepieces),
                    'enrollmentstatus' => $statuslabel,
                ];
            }

            $response = [
                'status' => 'success',
                'student' => [
                    'id' => (int)$student->id,
                    'name' => trim((string)$student->firstname . ' ' . (string)$student->lastname),
                    'email' => (string)$student->email,
                    'idnumber' => (string)$student->idnumber,
                ],
                'classes' => $outputclasses,
                'periods' => $periodslist,
                'selectedperiod' => $selectedperiod,
                'includeoverlapping' => $includeoverlapping,
                'generatedat' => userdate(time(), '%Y-%m-%d %H:%M'),
            ];
            break;

        case 'local_grupomakro_get_student_attendance_details':
            $userid = required_param('userId', PARAM_INT);
            $classid = required_param('classId', PARAM_INT);

            // New robust path: reuse attendance_manager resolver.
            // This avoids false "no sessions" when class has multiple/legacy attendance mappings.
            $DB->get_record('gmk_class', ['id' => $classid], 'id', MUST_EXIST);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/teacher/attendance_manager.php');
            $sessionspayload = \local_grupomakro_core\external\teacher\attendance_manager::get_sessions($classid);

            if (($sessionspayload['status'] ?? 'error') !== 'success') {
                $response = [
                    'status' => 'error',
                    'message' => (string)($sessionspayload['message'] ?? 'No se encontro actividad de asistencia para la clase.')
                ];
                break;
            }

            $attendanceid = (int)($sessionspayload['attendance_id'] ?? 0);
            $sessionrows = $sessionspayload['sessions'] ?? [];
            if (!is_array($sessionrows) || empty($sessionrows)) {
                $response = ['status' => 'success', 'details' => []];
                break;
            }

            $sessionids = [];
            foreach ($sessionrows as $sessionrow) {
                $sid = (int)(is_array($sessionrow) ? ($sessionrow['id'] ?? 0) : ($sessionrow->id ?? 0));
                if ($sid > 0) {
                    $sessionids[$sid] = $sid;
                }
            }
            $sessionids = array_values($sessionids);

            if ($attendanceid <= 0 && !empty($sessionids)) {
                list($sessinsqlatt, $sessparamsatt) = $DB->get_in_or_equal($sessionids, SQL_PARAMS_NAMED, 'sidatt');
                $attendanceid = (int)$DB->get_field_sql(
                    "SELECT attendanceid
                       FROM {attendance_sessions}
                      WHERE id $sessinsqlatt
                   ORDER BY id ASC",
                    $sessparamsatt,
                    IGNORE_MULTIPLE
                );
            }

            $statuses = [];
            if ($attendanceid > 0) {
                $statuses = $DB->get_records(
                    'attendance_statuses',
                    ['attendanceid' => $attendanceid],
                    '',
                    'id, acronym, description, grade'
                );
            }

            $logsbysession = [];
            if (!empty($sessionids)) {
                list($sessinsql, $sessparams) = $DB->get_in_or_equal($sessionids, SQL_PARAMS_NAMED, 'sid');
                $logsql = "SELECT l.id, l.sessionid, l.statusid
                             FROM {attendance_log} l
                            WHERE l.studentid = :studentid
                              AND l.sessionid $sessinsql
                         ORDER BY l.sessionid ASC, l.id DESC";
                $logparams = array_merge(['studentid' => $userid], $sessparams);
                $recordset = $DB->get_recordset_sql($logsql, $logparams);
                foreach ($recordset as $logrow) {
                    $sessid = (int)$logrow->sessionid;
                    if ($sessid > 0 && !isset($logsbysession[$sessid])) {
                        $logsbysession[$sessid] = $logrow;
                    }
                }
                $recordset->close();
            }

            $details = [];
            foreach ($sessionrows as $sessionrow) {
                $sid = (int)(is_array($sessionrow) ? ($sessionrow['id'] ?? 0) : ($sessionrow->id ?? 0));
                if ($sid <= 0) {
                    continue;
                }

                $sessdate = (int)(is_array($sessionrow) ? ($sessionrow['sessdate'] ?? 0) : ($sessionrow->sessdate ?? 0));
                $description = (string)(is_array($sessionrow)
                    ? ($sessionrow['description'] ?? '')
                    : ($sessionrow->description ?? ''));
                $datevalue = (string)(is_array($sessionrow)
                    ? ($sessionrow['date'] ?? '')
                    : ($sessionrow->date ?? ''));
                $timevalue = (string)(is_array($sessionrow)
                    ? ($sessionrow['time'] ?? '')
                    : ($sessionrow->time ?? ''));

                if ($datevalue === '') {
                    $datevalue = userdate($sessdate, get_string('strftimedatefullshort', 'langconfig'));
                }
                if ($timevalue === '') {
                    $timevalue = userdate($sessdate, '%H:%M');
                }

                $statusid = isset($logsbysession[$sid]) ? (int)$logsbysession[$sid]->statusid : 0;
                $statusobj = ($statusid > 0 && isset($statuses[$statusid])) ? $statuses[$statusid] : null;

                $details[] = [
                    'id' => $sid,
                    'date' => $datevalue,
                    'time' => $timevalue,
                    'description' => $description,
                    'status' => $statusobj ? (string)$statusobj->description : 'Sin registrar',
                    'acronym' => $statusobj ? (string)$statusobj->acronym : '-',
                    'grade' => $statusobj ? (float)$statusobj->grade : null,
                    'is_absence' => $statusobj ? ((float)$statusobj->grade <= 0.0) : ($sessdate > 0 && $sessdate < time())
                ];
            }

            $response = ['status' => 'success', 'details' => array_values($details)];
            break;
            

        case 'local_grupomakro_get_student_info':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/student/get_student_info.php');
            
            // Map params from request
            $page = optional_param('page', 0, PARAM_INT);
            $resultsperpage = optional_param('resultsperpage', 15, PARAM_INT);
            $search = optional_param('search', '', PARAM_RAW);
            $planid = optional_param('planid', '', PARAM_RAW);
            $periodid = optional_param('periodid', '', PARAM_RAW);
            $status = optional_param('status', '', PARAM_TEXT);
            $financial_status = optional_param('financial_status', '', PARAM_TEXT);
            $classid = optional_param('classid', 0, PARAM_INT);

            // Execute
            $result = \local_grupomakro_core\external\student\get_student_info::execute(
                $page, $resultsperpage, $search, $planid, $periodid, $status, $classid, $financial_status
            );
            
            // Retrieve actual values from external_value structure if needed, or if array is returned directly
            // Moodle external functions return arrays/stdClasses.
            
            $response = [
                'status' => 'success',
                'data' => $result
            ];
            break;

        case 'local_grupomakro_get_class_details':
            $classid = required_param('classid', PARAM_INT);
            $class = $DB->get_record('gmk_class', ['id' => $classid]);
            if (!$class) throw new Exception("Clase no encontrada.");

            // Prefer strict event scope using the class activity instances.
            // This avoids leaking stale events from previous republishes that reused the same group.
            $classAttendanceInstance = 0;
            if (!empty($class->attendancemoduleid)) {
                $attcm = $DB->get_record('course_modules', ['id' => (int)$class->attendancemoduleid], 'id,course,instance', IGNORE_MISSING);
                if ($attcm && (int)$attcm->course === (int)$class->corecourseid) {
                    $classAttendanceInstance = (int)$attcm->instance;
                }
            }

            $classBbbInstanceIds = [];
            if (!empty($class->bbbmoduleids)) {
                foreach (explode(',', (string)$class->bbbmoduleids) as $bbbcmidraw) {
                    $bbbcmid = (int)trim((string)$bbbcmidraw);
                    if ($bbbcmid <= 0) continue;
                    $bbbinstance = $DB->get_field_sql(
                        "SELECT cm.instance
                           FROM {course_modules} cm
                           JOIN {modules} m ON m.id = cm.module
                          WHERE cm.id = :cmid
                            AND m.name = 'bigbluebuttonbn'",
                        ['cmid' => $bbbcmid]
                    );
                    if (!empty($bbbinstance)) {
                        $classBbbInstanceIds[(int)$bbbinstance] = (int)$bbbinstance;
                    }
                }
            }
            // Relation fallback (covers cases where bbbmoduleids is stale/empty).
            $relBbbIds = $DB->get_fieldset_select('gmk_bbb_attendance_relation', 'bbbid', 'classid = :cid AND bbbid > 0', ['cid' => (int)$classid]);
            foreach ($relBbbIds as $rid) {
                $rid = (int)$rid;
                if ($rid > 0) $classBbbInstanceIds[$rid] = $rid;
            }

            $events = [];
            $eventParts = [];
            $eventParams = ['courseid' => (int)$class->corecourseid];
            if ($classAttendanceInstance > 0) {
                $eventParts[] = "(e.modulename = 'attendance' AND e.instance = :attinstance)";
                $eventParams['attinstance'] = $classAttendanceInstance;
            }
            if (!empty($classBbbInstanceIds)) {
                list($bbbInSql, $bbbInParams) = $DB->get_in_or_equal(array_values($classBbbInstanceIds), SQL_PARAMS_NAMED, 'bbinst');
                $eventParts[] = "(e.modulename = 'bigbluebuttonbn' AND e.instance {$bbbInSql})";
                $eventParams = array_merge($eventParams, $bbbInParams);
            }

            if (!empty($eventParts)) {
                $sql = "SELECT e.*
                          FROM {event} e
                         WHERE e.courseid = :courseid
                           AND (" . implode(' OR ', $eventParts) . ")
                      ORDER BY e.timestart ASC";
                $events = $DB->get_records_sql($sql, $eventParams);
            } else {
                // Fallback for legacy rows with missing linkage fields.
                $sql = "SELECT e.*
                          FROM {event} e
                         WHERE e.courseid = :courseid
                           AND e.groupid = :groupid
                           AND e.modulename IN ('attendance','bigbluebuttonbn')
                      ORDER BY e.timestart ASC";
                $events = $DB->get_records_sql($sql, [
                    'courseid' => $class->corecourseid,
                    'groupid'  => $class->groupid,
                ]);
            }

            // Pre-scan: attendance timestamps for de-duplication and BBB instance IDs for batched lookup.
            $attendanceTimes = [];
            $attendanceEventIds = [];
            $bbbInstanceIds = [];
            foreach ($events as $e) {
                if ($e->modulename === 'attendance') {
                    $attendanceTimes[] = (int)$e->timestart;
                    $attendanceEventIds[(int)$e->id] = (int)$e->id;
                    continue;
                }
                if ($e->modulename === 'bigbluebuttonbn' && !empty($e->instance)) {
                    $bbbInstanceIds[(int)$e->instance] = (int)$e->instance;
                }
            }

            // Map attendance calendar event -> linked BBB instance in one query.
            $attendanceEventToBbb = [];
            if (!empty($attendanceEventIds)) {
                list($eventInSql, $eventParams) = $DB->get_in_or_equal(array_values($attendanceEventIds), SQL_PARAMS_NAMED, 'ev');
                $relSql = "SELECT sess.caleventid AS eventid, rel.bbbid
                             FROM {attendance_sessions} sess
                             JOIN {gmk_bbb_attendance_relation} rel ON rel.attendancesessionid = sess.id
                            WHERE rel.classid = :classid
                              AND rel.bbbid > 0
                              AND sess.caleventid $eventInSql";
                $relRows = $DB->get_records_sql($relSql, array_merge(['classid' => $classid], $eventParams));
                foreach ($relRows as $rel) {
                    $eventid = (int)$rel->eventid;
                    $bbbid = (int)$rel->bbbid;
                    if ($eventid > 0 && $bbbid > 0) {
                        $attendanceEventToBbb[$eventid] = $bbbid;
                        $bbbInstanceIds[$bbbid] = $bbbid;
                    }
                }
            }

            // Preload BBB metadata in one query.
            $bbbcols = $DB->get_columns('bigbluebuttonbn');
            $hasbbbguest = isset($bbbcols['guest']);
            $bbbguestselect = $hasbbbguest ? 'COALESCE(b.guest, 0)' : '0';
            $hasguestlogin = file_exists($CFG->dirroot . '/mod/bigbluebuttonbn/guest_login.php');
            $bbbMetaByInstance = [];
            if (!empty($bbbInstanceIds)) {
                list($bbbInSql, $bbbParams) = $DB->get_in_or_equal(array_values($bbbInstanceIds), SQL_PARAMS_NAMED, 'bb');
                $bbbSql = "SELECT cm.instance AS instanceid, cm.id AS cmid, {$bbbguestselect} AS guest
                             FROM {course_modules} cm
                             JOIN {modules} m ON m.id = cm.module AND m.name = 'bigbluebuttonbn'
                        LEFT JOIN {bigbluebuttonbn} b ON b.id = cm.instance
                            WHERE cm.course = :courseid
                              AND cm.instance $bbbInSql";
                $bbbRows = $DB->get_records_sql($bbbSql, array_merge(['courseid' => $class->corecourseid], $bbbParams));
                foreach ($bbbRows as $bbbRow) {
                    $instanceid = (int)$bbbRow->instanceid;
                    if ($instanceid <= 0 || isset($bbbMetaByInstance[$instanceid])) {
                        continue;
                    }
                    $bbbMetaByInstance[$instanceid] = [
                        'cmid' => (int)$bbbRow->cmid,
                        'guest' => !empty($bbbRow->guest),
                    ];
                }
            }

            // Build set of BBB instance IDs that have at least one valid (non-deleted) attendance session.
            // Used below to filter out orphaned BBB events whose attendance session was deleted
            // but whose BBB module (and calendar event) still exists (e.g. hidden but not deleted).
            $bbbInstancesWithValidSession = [];
            $bbbInstanceSessionEventId = [];
            if (!empty($classBbbInstanceIds)) {
                list($bbbValidInSql, $bbbValidParams) = $DB->get_in_or_equal(array_values($classBbbInstanceIds), SQL_PARAMS_NAMED, 'bvld');
                $validRelRows = $DB->get_records_sql(
                    "SELECT rel.bbbid, MAX(asess.caleventid) AS caleventid
                       FROM {gmk_bbb_attendance_relation} rel
                       JOIN {attendance_sessions} asess ON asess.id = rel.attendancesessionid
                      WHERE rel.classid = :classid
                        AND rel.bbbid $bbbValidInSql
                   GROUP BY rel.bbbid",
                    array_merge(['classid' => (int)$classid], $bbbValidParams)
                );
                foreach ($validRelRows as $vr) {
                    $bbbInstancesWithValidSession[(int)$vr->bbbid] = true;
                    $bbbInstanceSessionEventId[(int)$vr->bbbid] = (int)$vr->caleventid;
                }
            }

            $formatted_sessions = [];
            foreach ($events as $e) {
                try {
                    // Deduplicate standalone BBB events that overlap attendance by ~10 minutes.
                    if ($e->modulename === 'bigbluebuttonbn') {
                        $isDuplicate = false;
                        foreach ($attendanceTimes as $attTime) {
                            if (abs($attTime - (int)$e->timestart) <= 601) {
                                $isDuplicate = true;
                                break;
                            }
                        }
                        if ($isDuplicate) {
                            continue;
                        }
                        // Skip BBB events whose linked attendance session no longer exists.
                        // This filters orphaned BBB calendar events left behind when the
                        // attendance session was deleted but the BBB module was only hidden.
                        if (!isset($bbbInstancesWithValidSession[(int)$e->instance])) {
                            continue;
                        }
                        // Skip BBB events whose session is already represented by its own
                        // attendance calendar event: the ±10-min overlap check above misses
                        // them when BBB opening and attendance times drifted apart, and the
                        // timeline would then list the same session twice.
                        $linkedcaleventid = $bbbInstanceSessionEventId[(int)$e->instance] ?? 0;
                        if ($linkedcaleventid > 0 && isset($attendanceEventIds[$linkedcaleventid])) {
                            continue;
                        }
                    }

                    $session_data = new stdClass();
                    $session_data->id = (int)$e->id;
                    $session_data->startdate = (int)$e->timestart;
                    $session_data->enddate = (int)$e->timestart + (int)$e->timeduration;
                    $session_data->name = $e->name;
                    $session_data->type = ((int)$class->type === 1 ? 'virtual' : 'physical');
                    $session_data->join_url = '';

                    $linkedBbbId = 0;
                    if ($e->modulename === 'attendance') {
                        $linkedBbbId = (int)($attendanceEventToBbb[(int)$e->id] ?? 0);
                        if ($linkedBbbId > 0) {
                            $session_data->type = 'virtual';
                        }
                    } else if ($e->modulename === 'bigbluebuttonbn') {
                        $session_data->type = 'virtual';
                        $linkedBbbId = (int)$e->instance;
                    }

                    $session_data->bbb_cmid = 0;
                    if ($linkedBbbId > 0 && isset($bbbMetaByInstance[$linkedBbbId])) {
                        $cmid = (int)$bbbMetaByInstance[$linkedBbbId]['cmid'];
                        if ($cmid > 0) {
                            $session_data->bbb_cmid = $cmid;
                            $session_data->join_url = $CFG->wwwroot . '/mod/bigbluebuttonbn/view.php?id=' . $cmid;
                            if ($hasguestlogin && !empty($bbbMetaByInstance[$linkedBbbId]['guest'])) {
                                $session_data->guest_url = $CFG->wwwroot . '/mod/bigbluebuttonbn/guest_login.php?id=' . $cmid;
                            }
                        }
                    }

                    $formatted_sessions[] = $session_data;
                } catch (\Throwable $t) {
                    // Keep response resilient: skip malformed event rows.
                }
            }
            
            // Sort by start date ASC
            usort($formatted_sessions, function($a, $b) {
                return $a->startdate - $b->startdate;
            });

            $response = [
                'status' => 'success',
                'data' => [
                    'class' => $class,
                    'sessions' => array_values($formatted_sessions) // Send as 'sessions' like ManageClass.js expects
                ]
            ];
            break;

        case 'local_grupomakro_get_class_grades':
            $classid = required_param('classid', PARAM_INT);
            $class = $DB->get_record('gmk_class', ['id' => $classid]);
            if (!$class) throw new Exception("Clase no encontrada.");
            
            $courseid = $class->corecourseid;
            $groupid = $class->groupid;

            // Build class scope for grade items:
            // - activities that belong to this class section
            // - items that belong to this class grade category
            $classmodkeys = [];
            if (!empty($class->coursesectionid)) {
                $cmscope = $DB->get_records_sql(
                    "SELECT m.name AS modname, cm.instance
                       FROM {course_modules} cm
                       JOIN {modules} m ON m.id = cm.module
                      WHERE cm.course = :courseid
                        AND cm.section = :sectionid",
                    ['courseid' => (int)$courseid, 'sectionid' => (int)$class->coursesectionid]
                );
                foreach ($cmscope as $cmrow) {
                    if (!empty($cmrow->modname) && !empty($cmrow->instance)) {
                        $classmodkeys[$cmrow->modname . ':' . (int)$cmrow->instance] = true;
                    }
                }
            }

            // Hard include class attendance module if set (robust against section inconsistencies).
            if (!empty($class->attendancemoduleid)) {
                $attcm = $DB->get_record_sql(
                    "SELECT cm.instance, m.name AS modname
                       FROM {course_modules} cm
                       JOIN {modules} m ON m.id = cm.module
                      WHERE cm.id = :cmid",
                    ['cmid' => (int)$class->attendancemoduleid]
                );
                if ($attcm && !empty($attcm->modname) && !empty($attcm->instance)) {
                    $classmodkeys[$attcm->modname . ':' . (int)$attcm->instance] = true;
                }
            }

            // Fallbacks via relation table when class.attendancemoduleid is missing.
            $relattid = (int)$DB->get_field('gmk_bbb_attendance_relation', 'attendanceid', ['classid' => (int)$classid]);
            if ($relattid > 0) {
                $classmodkeys['attendance:' . $relattid] = true;
            }
            $relattcmid = (int)$DB->get_field('gmk_bbb_attendance_relation', 'attendancemoduleid', ['classid' => (int)$classid]);
            if ($relattcmid > 0) {
                $relattcm = $DB->get_record_sql(
                    "SELECT cm.instance, m.name AS modname
                       FROM {course_modules} cm
                       JOIN {modules} m ON m.id = cm.module
                      WHERE cm.id = :cmid",
                    ['cmid' => $relattcmid]
                );
                if ($relattcm && !empty($relattcm->modname) && !empty($relattcm->instance)) {
                    $classmodkeys[$relattcm->modname . ':' . (int)$relattcm->instance] = true;
                }
            }

            $classcategoryid = !empty($class->gradecategoryid) ? (int)$class->gradecategoryid : 0;

            // 1. Fetch Students (Rows)
            // Primary source: same service used by TeacherStudentTable, to keep parity across tabs.
            $students = [];
            try {
                require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/student/get_student_info.php');
                $studentinfo = \local_grupomakro_core\external\student\get_student_info::execute(
                    0, 5000, '', '', '', '', (int)$classid, ''
                );
                $datausers = $studentinfo['dataUsers'] ?? [];
                if (is_string($datausers)) {
                    $decoded = json_decode($datausers, true);
                    $datausers = is_array($decoded) ? $decoded : [];
                }
                if (is_array($datausers)) {
                    foreach ($datausers as $du) {
                        $uid = (int)($du['userid'] ?? 0);
                        if ($uid <= 0) {
                            continue;
                        }
                        $fullname = trim((string)($du['nameuser'] ?? ''));
                        $firstname = $fullname;
                        $lastname = '';
                        if ($fullname !== '') {
                            $parts = preg_split('/\s+/', $fullname, 2);
                            $firstname = (string)($parts[0] ?? $fullname);
                            $lastname = (string)($parts[1] ?? '');
                        }
                        $u = new stdClass();
                        $u->id = $uid;
                        $u->firstname = $firstname;
                        $u->lastname = $lastname;
                        $u->email = (string)($du['email'] ?? '');
                        $u->idnumber = (string)($du['documentnumber'] ?? '');
                        $u->fullname = $fullname;
                        $students[$uid] = $u;
                    }
                }
            } catch (\Throwable $studentex) {
                // Silent fallback to legacy query path below.
            }

            // Fallback source if external student service returns no rows.
            if (empty($students)) {
                // Keep parity with Student tab behavior:
                // - Use Moodle group roster when available.
                // - If group is empty/missing, fallback to class roster in gmk_course_progre.
                $studentids = [];
                if (!empty($groupid)) {
                    $studentids = $DB->get_fieldset_select('groups_members', 'userid', 'groupid = :gid', ['gid' => (int)$groupid]);
                    $studentids = array_values(array_map('intval', $studentids));
                }

                if (empty($studentids)) {
                    $studentids = $DB->get_fieldset_select('gmk_course_progre', 'userid', 'classid = :cid', ['cid' => (int)$classid]);
                    $studentids = array_values(array_map('intval', $studentids));
                }

                if (!empty($class->instructorid)) {
                    $studentids = array_values(array_filter($studentids, function($uid) use ($class) {
                        return (int)$uid !== (int)$class->instructorid;
                    }));
                }

                if (!empty($studentids)) {
                    list($stuinsql, $stuparams) = $DB->get_in_or_equal($studentids, SQL_PARAMS_NAMED, 'stu');
                    $students = $DB->get_records_sql("
                        SELECT u.id, u.firstname, u.lastname, u.email, u.idnumber
                          FROM {user} u
                         WHERE u.id $stuinsql
                      ORDER BY u.lastname, u.firstname
                    ", $stuparams);
                }
            }

            $userids = array_keys($students);

            // 2. Fetch Grade Items (Columns)
            require_once($CFG->libdir . '/gradelib.php');
            $grade_items = \grade_item::fetch_all(['courseid' => $courseid]);

            // Map categoryid → aggregation type so we read the correct weight field.
            // WEIGHTED_MEAN2 (10) uses aggregationcoef; NATURAL (13) uses aggregationcoef2.
            $categoryaggmap_grades = [];
            $catrows_grades = $DB->get_records('grade_categories', ['courseid' => $courseid], '', 'id,aggregation');
            foreach ($catrows_grades as $crow) {
                $categoryaggmap_grades[(int)$crow->id] = (int)$crow->aggregation;
            }

            $columns = [];
            $item_ids = [];
            $attendance_item_map = []; // grade_item_id => ['instance' => attid, 'grademax' => float]

            // Sort items so total is at the end
            usort($grade_items, function($a, $b) {
                if ($a->itemtype === 'course') return 1;
                if ($b->itemtype === 'course') return -1;
                return $a->sortorder - $b->sortorder;
            });

            foreach ($grade_items as $gi) {
                // Class-scoped totals:
                // - exclude course total (shared across many classes in the same course shell)
                // - include only the class category total (if available)
                $is_total = false;
                $includeitem = false;
                if ($gi->itemtype === 'course') {
                    $includeitem = false;
                } else if ($gi->itemtype === 'category') {
                    if ($classcategoryid > 0 && (int)$gi->iteminstance === $classcategoryid) {
                        $includeitem = true;
                        $is_total = true;
                    }
                }

                // Include manual items only if they belong to this class category.
                if (!$includeitem && $gi->itemtype === 'manual') {
                    if ($classcategoryid > 0 && (int)$gi->categoryid === $classcategoryid) {
                        $includeitem = true;
                    }
                }

                // Include module items if they belong to class section scope or class category.
                if (!$includeitem && $gi->itemtype === 'mod') {
                    $modkey = ($gi->itemmodule ?: '') . ':' . (int)$gi->iteminstance;
                    $inclasssection = isset($classmodkeys[$modkey]);
                    $inclasscategory = ($classcategoryid > 0 && (int)$gi->categoryid === $classcategoryid);
                    $insuffix = (!empty($gi->itemname) && preg_match('/-' . preg_quote((string)$classid, '/') . '$/', trim($gi->itemname)));
                    if ($classcategoryid > 0) {
                        // When a class grade category is configured, only include items from that
                        // category. Accepting items from other categories via inclasssection alone
                        // causes their weights to be normalised independently, so the grand total
                        // can exceed 100 (each category independently sums to 100 %).
                        if ($inclasscategory || $insuffix) {
                            $includeitem = true;
                        }
                    } else {
                        if ($inclasssection || $inclasscategory || $insuffix) {
                            $includeitem = true;
                        }
                    }
                }

                if (!$includeitem) {
                    continue;
                }
                
                $cagg_item = (int)($categoryaggmap_grades[(int)$gi->categoryid] ?? 13);
                // WEIGHTED_MEAN2 (10) and WEIGHTED_MEAN (2) store explicit weights in aggregationcoef.
                // NATURAL (13) stores a 0-1 fraction in aggregationcoef2.
                $raw_weight = ($cagg_item === 10 || $cagg_item === 2) ? (float)$gi->aggregationcoef : (float)$gi->aggregationcoef2;

                $columns[] = [
                    'id' => $gi->id,
                    'title' => $gi->itemname ?: ($gi->itemtype === 'course' ? "Total del Curso" : $gi->itemtype),
                    'max_grade' => (float)$gi->grademax % 1 === 0 ? (int)$gi->grademax : round($gi->grademax, 1),
                    'weight' => $raw_weight,
                    'weight_pct' => 0,
                    'is_total' => $is_total,
                    'itemtype' => $gi->itemtype,
                    '_categoryid' => (int)$gi->categoryid,
                    '_cagg' => $cagg_item
                ];
                $item_ids[] = (int)$gi->id;
                if (($gi->itemmodule ?? '') === 'attendance') {
                    $attendance_item_map[(int)$gi->id] = [
                        'instance' => (int)$gi->iteminstance,
                        'grademax' => (float)$gi->grademax,
                    ];
                }
            }

            // Compute weight_pct per column.
            // For WEIGHTED_MEAN2/2: normalize within category (sum of raw weights = 100 %).
            // For NATURAL (13): aggregationcoef2 is already a 0-1 fraction.
            $catWeightSums = [];
            foreach ($columns as $col) {
                if ($col['is_total']) continue;
                if ($col['_cagg'] === 10 || $col['_cagg'] === 2) {
                    $catWeightSums[$col['_categoryid']] = ($catWeightSums[$col['_categoryid']] ?? 0.0) + $col['weight'];
                }
            }
            foreach ($columns as &$col) {
                if ($col['is_total']) {
                    $col['weight_pct'] = 100;
                } elseif ($col['_cagg'] === 10 || $col['_cagg'] === 2) {
                    $sum = $catWeightSums[$col['_categoryid']] ?? 0;
                    $col['weight_pct'] = $sum > 0 ? round(($col['weight'] / $sum) * 100, 1) : 0;
                } else {
                    $col['weight_pct'] = round($col['weight'] * 100, 1);
                }
                unset($col['_categoryid'], $col['_cagg']);
            }
            unset($col);

            if (empty($item_ids)) {
                $grades_data = [];
                foreach ($students as $student) {
                    $grades_data[] = [
                        'id' => $student->id,
                        'fullname' => $student->firstname . ' ' . $student->lastname,
                        'email' => $student->email,
                        'grades' => []
                    ];
                }
                $response = [
                    'status' => 'success',
                    'data' => [
                        'columns' => $columns,
                        'students' => $grades_data
                    ]
                ];
                break;
            }

            $grades_map = [];
            // 3. Fetch Grades (Cells) - BULK QUERY for performance
            if (!empty($userids) && !empty($item_ids)) {
                list($userinsql, $userparams) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'u');
                list($iteminsql, $itemparams) = $DB->get_in_or_equal($item_ids, SQL_PARAMS_NAMED, 'i');
                
                $sql = "SELECT id, itemid, userid, finalgrade 
                        FROM {grade_grades} 
                        WHERE userid $userinsql AND itemid $iteminsql";
                
                $all_grades = $DB->get_records_sql($sql, array_merge($userparams, $itemparams));
                
                // Map grades to [userid][itemid]
                foreach ($all_grades as $g) {
                    $grades_map[$g->userid][$g->itemid] = $g->finalgrade;
                }
            }

            // Override attendance grades with log-based recalculation (same formula as student view).
            // Sessions with no logs and lasttaken=0 are ignored ("phantom" sessions).
            if (!empty($attendance_item_map) && !empty($userids)) {
                $att_now = time();
                foreach ($attendance_item_map as $att_itemid => $attinfo) {
                    $att_attid    = $attinfo['instance'];
                    $att_grademax = $attinfo['grademax'];
                    if ($att_grademax <= 0) continue;

                    // Revalidation-week sessions are excluded from BOTH the
                    // denominator and the numerator, exactly like
                    // gmk_batch_weighted_grades() (the function the class close
                    // uses) and the student gradebook already do. Without this
                    // filter the teacher's grid quoted a different attendance %
                    // than the grade that actually gets consolidated.
                    $att_totalrow = $DB->get_record_sql(
                        "SELECT COUNT(s.id) AS total
                           FROM {attendance_sessions} s
                          WHERE s.attendanceid = :attid
                            AND COALESCE(s.is_revalida, 0) = 0
                            AND s.sessdate + s.duration < :now
                            AND (
                                EXISTS (SELECT 1 FROM {attendance_log} l WHERE l.sessionid = s.id)
                                OR COALESCE(s.lasttaken, 0) > 0
                            )",
                        ['attid' => $att_attid, 'now' => $att_now]
                    );
                    $att_total = $att_totalrow ? (int)$att_totalrow->total : 0;
                    if ($att_total <= 0) continue;

                    list($att_stuinsql, $att_stuparams) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'attstu');
                    $att_presentrows = $DB->get_records_sql(
                        "SELECT al.studentid,
                                COUNT(DISTINCT CASE WHEN ast.grade > 0 THEN s.id END) AS present
                           FROM {attendance_sessions} s
                           JOIN {attendance_log} al ON al.sessionid = s.id AND al.studentid $att_stuinsql
                           LEFT JOIN {attendance_statuses} ast ON ast.id = al.statusid
                          WHERE s.attendanceid = :attid2
                            AND COALESCE(s.is_revalida, 0) = 0
                            AND s.sessdate + s.duration < :now2
                            AND (
                                EXISTS (SELECT 1 FROM {attendance_log} l2 WHERE l2.sessionid = s.id)
                                OR COALESCE(s.lasttaken, 0) > 0
                            )
                          GROUP BY al.studentid",
                        array_merge(['attid2' => $att_attid, 'now2' => $att_now], $att_stuparams)
                    );

                    foreach ($userids as $uid) {
                        $present = isset($att_presentrows[$uid]) ? (int)$att_presentrows[$uid]->present : 0;
                        $grades_map[$uid][$att_itemid] = round(($present / $att_total) * $att_grademax, 2);
                    }
                }
            }

            // ── Revalidation enrichment (eligibility + existing records) ──────────
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/revalida_manager.php');
            $revalida_records = \local_grupomakro_core\local\revalida_manager::get_for_class((int)$classid);
            $revalida_practical = [];
            if (!empty($userids)) {
                list($rpinsql, $rpparams) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'rp');
                $rprows = $DB->get_records_sql(
                    "SELECT userid, MAX(practicalhours) AS ph
                       FROM {gmk_course_progre}
                      WHERE classid = :cid AND userid $rpinsql
                   GROUP BY userid",
                    array_merge(['cid' => (int)$classid], $rpparams)
                );
                foreach ($rprows as $rpr) {
                    $revalida_practical[(int)$rpr->userid] = (int)$rpr->ph;
                }
            }
            // Compute the eligibility grade EXACTLY as the teacher's gradebook total
            // (frontend weightedTotals): reuse the same $columns (weight_pct, max_grade)
            // and $grades_map (incl. the log-based attendance override above), missing = 0,
            // rounded to 1 decimal. This guarantees the number marked for revalida matches
            // what the teacher sees in the gradebook.
            $revalida_gradeable_cols = array_filter($columns, function ($c) {
                return empty($c['is_total']) && (float)($c['weight_pct'] ?? 0) > 0;
            });
            // Two numbers per student, on purpose:
            //   final_grade     — every column counts, ungraded ones as 0. This is
            //                     the gradebook total the teacher already sees.
            //   projected_grade — only the columns that actually have a grade,
            //                     with their weights renormalised to 100%. This is
            //                     where the student is heading if the rest is graded
            //                     at the same level.
            // Mid-period the first one is depressed by pending grading, so
            // eligibility is decided on final_grade AND a complete gradebook,
            // while the projection is what tells the teacher who is coming.
            $revalida_grades = [];
            $revalida_projected = [];
            foreach ($userids as $guid) {
                $has = false;
                $sum = 0.0;
                $gradedweight = 0.0;
                $gradedsum = 0.0;
                foreach ($revalida_gradeable_cols as $col) {
                    $raw = $grades_map[$guid][$col['id']] ?? null;
                    $weight = (float)$col['weight_pct'];
                    $max = (float)($col['max_grade'] ?? 0);
                    if ($max <= 0) {
                        $max = 100.0;
                    }
                    if ($raw !== null && $raw !== '-') {
                        $has = true;
                        $gradedweight += $weight;
                        $gradedsum += ((float)$raw / $max) * $weight;
                    }
                    $grade = ($raw === null || $raw === '-') ? 0.0 : (float)$raw;
                    $sum += ($grade / $max) * $weight;
                }
                $revalida_grades[$guid] = $has ? round($sum * 10) / 10 : null;
                $revalida_projected[$guid] = ($has && $gradedweight > 0)
                    ? round(($gradedsum / $gradedweight) * 100 * 10) / 10
                    : null;
            }

            $grades_data = [];
            foreach ($students as $student) {
                $studentfullname = trim(($student->fullname ?? '') !== '' ? $student->fullname : (($student->firstname ?? '') . ' ' . ($student->lastname ?? '')));
                $student_row = [
                    'id' => $student->id,
                    'fullname' => $studentfullname,
                    'email' => $student->email,
                    'grades' => []
                ];

                foreach ($item_ids as $iid) {
                    $val = isset($grades_map[$student->id][$iid]) ? $grades_map[$student->id][$iid] : '-';
                    $student_row['grades'][$iid] = $val;
                }

                $rv_uid = (int)$student->id;
                $rv_grade = isset($revalida_grades[$rv_uid]) ? (float)$revalida_grades[$rv_uid] : null;
                $rv_projected = isset($revalida_projected[$rv_uid]) ? (float)$revalida_projected[$rv_uid] : null;
                $rv_ph = $revalida_practical[$rv_uid] ?? 0;
                $student_row['final_grade'] = $rv_grade;
                $student_row['projected_grade'] = $rv_projected;
                $student_row['practicalhours'] = (int)$rv_ph;

                // Eligibility is based ONLY on the institutional rule
                // (grade in [60, 70.9], any subject). The frontend
                // shows an info banner reminding the teacher to verify the
                // weights (must sum to 100%) and ensure every activity was
                // submitted and graded before scheduling. We still expose
                // activities_graded below so the banner can quote real
                // numbers per student.
                $gradeablecols = array_values($revalida_gradeable_cols);
                $activitiesgraded = \local_grupomakro_core\local\revalida_manager::all_activities_graded(
                    (int)$classid, $rv_uid, $gradeablecols);
                $student_row['activities_graded'] = $activitiesgraded;

                $matchesrule = ($rv_grade !== null)
                    && \local_grupomakro_core\local\revalida_manager::is_eligible($rv_grade, (int)$rv_ph);
                $projectedmatches = ($rv_projected !== null)
                    && \local_grupomakro_core\local\revalida_manager::is_eligible($rv_projected, (int)$rv_ph);
                $allgraded = !empty($activitiesgraded['all_graded']);

                // Eligible = meets the institutional rule AND the gradebook is
                // complete. With grading still pending the total is depressed by
                // the zeros, so a student is only offered for scheduling once
                // every activity has a grade.
                $student_row['revalid_eligible'] = $matchesrule && $allgraded;

                // Watch list: the rule matches on either number but the gradebook
                // isn't complete yet. Shown to the teacher as "pendiente de
                // calificar" — visible, but not selectable.
                $student_row['revalid_watch'] = !$allgraded && ($matchesrule || $projectedmatches);
                if (isset($revalida_records[$rv_uid])) {
                    $rvr = $revalida_records[$rv_uid];
                    $student_row['revalidation'] = [
                        'id' => (int)$rvr->id,
                        'status' => (string)$rvr->status,
                        'result' => (string)$rvr->result,
                        'revalidgrade' => ($rvr->revalidgrade !== null) ? (float)$rvr->revalidgrade : null,
                        'originalgrade' => (float)$rvr->originalgrade,
                        'payment_state' => (string)$rvr->payment_state,
                        'payment_link' => (string)$rvr->payment_link,
                        'invoice_number' => (string)$rvr->invoice_number,
                        'sessionstart' => (int)$rvr->sessionstart,
                        'bbb_url' => (string)($rvr->bbb_url ?? ''),
                    ];
                } else {
                    $student_row['revalidation'] = null;
                }

                $grades_data[] = $student_row;
            }

            // Gradebook deep link + weight status travel with the payload so the
            // grid can point the teacher straight at the screen where the
            // weights are fixed, instead of just telling them they're wrong.
            $gradeclass = $DB->get_record('gmk_class', ['id' => (int)$classid],
                'id, courseid, corecourseid', IGNORE_MISSING);
            $weightstatus = \local_grupomakro_core\local\revalida_manager::get_weights_status((int)$classid);

            $response = [
                'status' => 'success',
                'data' => [
                    'columns' => $columns,
                    'students' => $grades_data,
                    'gradebook_url' => $gradeclass
                        ? \local_grupomakro_core\local\revalida_manager::gradebook_setup_url($gradeclass)
                        : '',
                    'weights' => [
                        'pct' => (float)$weightstatus['pct'],
                        'ok' => !empty($weightstatus['ok']),
                        'applicable' => !empty($weightstatus['applicable']),
                    ],
                ]
            ];
            break;

        case 'local_grupomakro_save_manual_grade':
            require_once($CFG->libdir . '/gradelib.php');

            $gradeitemid = required_param('gradeitemid', PARAM_INT);
            $studentid   = required_param('studentid', PARAM_INT);
            $grade       = required_param('grade', PARAM_FLOAT);

            $gi = \grade_item::fetch(['id' => $gradeitemid]);
            if (!$gi) throw new Exception("Item de calificaciÃ³n no encontrado.");
            // Teachers usually hold grade permissions at course level, not system level.
            $gradecontext = context_course::instance((int)$gi->courseid);
            require_capability('moodle/grade:edit', $gradecontext);
            if ($gi->itemtype !== 'manual') throw new Exception("Solo se pueden editar Ã­tems manuales.");

            if ($grade < (float)$gi->grademin || $grade > (float)$gi->grademax) {
                throw new Exception("La nota debe estar entre {$gi->grademin} y {$gi->grademax}.");
            }

            $result = $gi->update_final_grade($studentid, $grade, 'manual', '', FORMAT_MOODLE);
            if ($result === false) throw new Exception("No se pudo guardar la calificaciÃ³n.");

            $response = ['status' => 'success', 'message' => 'Nota guardada.'];
            break;

        case 'local_grupomakro_schedule_revalidations':
            require_sesskey();
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/revalida_manager.php');
            $classid = required_param('classId', PARAM_INT);
            $useridsraw = required_param('userIds', PARAM_SEQUENCE);
            $class = $DB->get_record('gmk_class', ['id' => $classid], '*', MUST_EXIST);
            require_capability('moodle/grade:edit', context_course::instance((int)$class->corecourseid));
            $userids = array_values(array_filter(array_map('intval', explode(',', $useridsraw))));
            // Gate by academic calendar window. Extemporaneous requests go
            // through the create_extemporaneous_revalidation WS instead, which
            // requires a different capability.
            $window = \local_grupomakro_core\local\revalida_manager::get_window_info($classid);
            if (!$window['open']) {
                $response = [
                    'status' => 'error',
                    'data' => ['window' => $window],
                    'message' => 'La ventana de reválidas para esta clase no está abierta. Use la creación extemporánea desde el Panel del Director Académico.',
                ];
                break;
            }
            $result = \local_grupomakro_core\local\revalida_manager::schedule($classid, $userids, (int)$USER->id);
            $response = ['status' => $result['ok'] ? 'success' : 'error', 'data' => $result + ['window' => $window], 'message' => $result['error']];
            break;

        case 'local_grupomakro_get_revalidation_window':
            require_sesskey();
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/revalida_manager.php');
            $classid = required_param('classId', PARAM_INT);
            $window = \local_grupomakro_core\local\revalida_manager::get_window_info($classid);
            $response = ['status' => 'success', 'data' => $window, 'message' => null];
            break;

        case 'local_grupomakro_save_revalid_grade':
            require_sesskey();
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/revalida_manager.php');
            $revalidationid = required_param('revalidationId', PARAM_INT);
            $grade = required_param('grade', PARAM_FLOAT);
            $rev = $DB->get_record('gmk_revalidations', ['id' => $revalidationid], '*', MUST_EXIST);
            require_capability('moodle/grade:edit', context_course::instance((int)$rev->corecourseid));
            $result = \local_grupomakro_core\local\revalida_manager::save_grade($revalidationid, (float)$grade, (int)$USER->id);
            $response = ['status' => $result['ok'] ? 'success' : 'error', 'data' => $result, 'message' => $result['error']];
            break;

        case 'local_grupomakro_retry_revalid_invoice':
            require_sesskey();
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/revalida_manager.php');
            $revalidationid = required_param('revalidationId', PARAM_INT);
            $rev = $DB->get_record('gmk_revalidations', ['id' => $revalidationid], '*', MUST_EXIST);
            require_capability('moodle/grade:edit', context_course::instance((int)$rev->corecourseid));
            $result = \local_grupomakro_core\local\revalida_manager::retry_invoice($revalidationid);
            $response = [
                'status' => $result['ok'] ? 'success' : 'error',
                'data' => $result,
                'message' => $result['error'],
            ];
            break;

        case 'local_grupomakro_verify_revalid_payment':
            require_sesskey();
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/revalida_manager.php');
            $revalidationid = required_param('revalidationId', PARAM_INT);
            $rev = $DB->get_record('gmk_revalidations', ['id' => $revalidationid], '*', MUST_EXIST);
            require_capability('moodle/grade:edit', context_course::instance((int)$rev->corecourseid));
            $paid = \local_grupomakro_core\local\revalida_manager::verify_payment($rev);
            $response = ['status' => 'success', 'data' => ['paid' => $paid]];
            break;

        case 'local_grupomakro_get_revalidations_for_user':
            require_sesskey();
            require_capability('local/grupomakro_core:view_revalidations_dashboard', $context);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/revalida_manager.php');
            $userid = required_param('userId', PARAM_INT);
            $records = \local_grupomakro_core\local\revalida_manager::get_for_user($userid);
            $response = ['status' => 'success', 'data' => array_values($records)];
            break;

        case 'local_grupomakro_get_gradebook_structure':
            $classid = required_param('classid', PARAM_INT);
            $class = $DB->get_record('gmk_class', ['id' => $classid]);
            if (!$class) throw new Exception("Clase no encontrada.");
            
            $courseid = $class->corecourseid;
            $classcategoryid = !empty($class->gradecategoryid) ? (int)$class->gradecategoryid : 0;
            
            require_once($CFG->libdir . '/gradelib.php');
            
            // Get course category to determine aggregation method
            $target_cat = \grade_category::fetch_course_category($courseid);
            // If class has a specific category, use it for aggregation context
            if (!empty($class->gradecategoryid)) {
                $class_cat = \grade_category::fetch(['id' => $class->gradecategoryid]);
                if ($class_cat) $target_cat = $class_cat;
            }
            $aggregation = $target_cat->aggregation; 

            // Build class scope (section modules + class attendance module fallback).
            $classmodkeys = [];
            if (!empty($class->coursesectionid)) {
                $cmscope = $DB->get_records_sql(
                    "SELECT m.name AS modname, cm.instance
                       FROM {course_modules} cm
                       JOIN {modules} m ON m.id = cm.module
                      WHERE cm.course = :courseid
                        AND cm.section = :sectionid",
                    ['courseid' => (int)$courseid, 'sectionid' => (int)$class->coursesectionid]
                );
                foreach ($cmscope as $cmrow) {
                    if (!empty($cmrow->modname) && !empty($cmrow->instance)) {
                        $classmodkeys[$cmrow->modname . ':' . (int)$cmrow->instance] = true;
                    }
                }
            }
            if (!empty($class->attendancemoduleid)) {
                $attcm = $DB->get_record_sql(
                    "SELECT cm.instance, m.name AS modname
                       FROM {course_modules} cm
                       JOIN {modules} m ON m.id = cm.module
                      WHERE cm.id = :cmid",
                    ['cmid' => (int)$class->attendancemoduleid]
                );
                if ($attcm && !empty($attcm->modname) && !empty($attcm->instance)) {
                    $classmodkeys[$attcm->modname . ':' . (int)$attcm->instance] = true;
                }
            }

            // Fallbacks via relation table when class.attendancemoduleid is missing.
            $relattid = (int)$DB->get_field('gmk_bbb_attendance_relation', 'attendanceid', ['classid' => (int)$classid]);
            if ($relattid > 0) {
                $classmodkeys['attendance:' . $relattid] = true;
            }
            $relattcmid = (int)$DB->get_field('gmk_bbb_attendance_relation', 'attendancemoduleid', ['classid' => (int)$classid]);
            if ($relattcmid > 0) {
                $relattcm = $DB->get_record_sql(
                    "SELECT cm.instance, m.name AS modname
                       FROM {course_modules} cm
                       JOIN {modules} m ON m.id = cm.module
                      WHERE cm.id = :cmid",
                    ['cmid' => $relattcmid]
                );
                if ($relattcm && !empty($relattcm->modname) && !empty($relattcm->instance)) {
                    $classmodkeys[$relattcm->modname . ':' . (int)$relattcm->instance] = true;
                }
            }

            // Fetch items in course and filter to class scope.
            $grade_items = \grade_item::fetch_all(['courseid' => $courseid]);
            $categoryaggmap = [];
            $categoryrows = $DB->get_records('grade_categories', ['courseid' => $courseid], '', 'id,aggregation');
            foreach ($categoryrows as $crow) {
                $categoryaggmap[(int)$crow->id] = (int)$crow->aggregation;
            }
            
            $items = [];
            $total_weight = 0;
            $items_for_calc = [];

            foreach ($grade_items as $gi) {
                if ($gi->itemtype == 'course' || $gi->itemtype == 'category') continue;

                $inclasscategory = ($classcategoryid > 0 && (int)$gi->categoryid === $classcategoryid);
                $includeitem = false;

                if ($gi->itemtype === 'manual') {
                    // Manual items must belong to this class category.
                    $includeitem = $inclasscategory;
                } else if ($gi->itemtype === 'mod') {
                    // Module items must be in this class section scope OR class category.
                    $modkey = ($gi->itemmodule ?: '') . ':' . (int)$gi->iteminstance;
                    $inclasssection = isset($classmodkeys[$modkey]);
                    $insuffix = (!empty($gi->itemname) && preg_match('/-' . preg_quote((string)$classid, '/') . '$/', trim($gi->itemname)));
                    $includeitem = ($inclasssection || $inclasscategory || $insuffix);
                }

                if (!$includeitem) continue;
                
                // HIDE "Nota Final Integrada" from the UI list as requested.
                // It will be managed automatically in the backend.
                if ($gi->itemname && strpos($gi->itemname, 'Nota Final Integrada') !== false) {
                    continue;
                }

                $weight = 0;
                $parentagg = $categoryaggmap[(int)$gi->categoryid] ?? (int)$aggregation;
                $is_natural = ($parentagg === 13);
                
                if ($is_natural) {
                   $weight = (float)$gi->aggregationcoef2;
                } else {
                   $weight = (float)$gi->aggregationcoef;
                }

                $items[] = [
                    'id' => $gi->id,
                    'itemname' => $gi->itemname ?: ($gi->itemtype . ' ' . $gi->itemmodule),
                    'itemtype' => $gi->itemtype,
                    'itemmodule' => $gi->itemmodule,
                    'weight' => $weight,
                    'grademax' => (float)$gi->grademax,
                    'locked' => $gi->locked,
                    'hidden' => (int)$gi->hidden,
                    'aggregationcoef2' => (float)$gi->aggregationcoef2, // For debugging/reference
                    'is_natural' => $is_natural
                ];
            }

            // If Natural and total weight is 0 (all auto), or mixed, we might want to 
            // return the calculated weights?
            // Actually, frontend calculates total. If it returns 0s, frontend shows 0s.
            // If the user wants to EDIT, they set a value.
            // But user says "Moodle shows 19.231".
            // That means Moodle is calculating it.
            // We should try to provide that calculated value for reference or init.
            
            // Calculate referential percentage for initial display
            $sum_max = 0;
            $sum_weights = 0;
            foreach ($items as $it) {
                $sum_max += $it['grademax'];
                $sum_weights += $it['weight'];
            }

            foreach ($items as &$it) {
                if ($sum_weights > 0) {
                    $it['percentage'] = ($it['weight'] / $sum_weights) * 100;
                } else if ($sum_max > 0) {
                    // Estimate if all weights are zero
                    $it['percentage'] = ($it['grademax'] / $sum_max) * 100;
                } else {
                    $it['percentage'] = 0;
                }
            }

            $response = [
                'status' => 'success',
                'items' => $items,
                'total_weight' => ($sum_weights > 0) ? 100 : 0, // Total refers to percentage sum
                'aggregation' => $aggregation
            ];
            break;

        case 'local_grupomakro_update_grade_weights':
            $classid = required_param('classid', PARAM_INT);
            $weights_json = required_param('weights', PARAM_RAW);
            $weights = json_decode($weights_json, true);
            
            // New: Optional sort order
            $sort_order_json = optional_param('sortorder', '', PARAM_RAW);
            $sort_order = !empty($sort_order_json) ? json_decode($sort_order_json, true) : null;

            if (!is_array($weights)) throw new Exception("Datos invÃƒÆ’Ã‚Â¡lidos.");

            $class = $DB->get_record('gmk_class', ['id' => $classid]);
            if (!$class) throw new Exception("Clase no encontrada.");

            require_once($CFG->libdir . '/gradelib.php');

            // Build class scope to avoid editing unrelated grade items.
            $classcategoryid = !empty($class->gradecategoryid) ? (int)$class->gradecategoryid : 0;
            $classmodkeys = [];
            if (!empty($class->coursesectionid)) {
                $cmscope = $DB->get_records_sql(
                    "SELECT m.name AS modname, cm.instance
                       FROM {course_modules} cm
                       JOIN {modules} m ON m.id = cm.module
                      WHERE cm.course = :courseid
                        AND cm.section = :sectionid",
                    ['courseid' => (int)$class->corecourseid, 'sectionid' => (int)$class->coursesectionid]
                );
                foreach ($cmscope as $cmrow) {
                    if (!empty($cmrow->modname) && !empty($cmrow->instance)) {
                        $classmodkeys[$cmrow->modname . ':' . (int)$cmrow->instance] = true;
                    }
                }
            }
            if (!empty($class->attendancemoduleid)) {
                $attcm = $DB->get_record_sql(
                    "SELECT cm.instance, m.name AS modname
                       FROM {course_modules} cm
                       JOIN {modules} m ON m.id = cm.module
                      WHERE cm.id = :cmid",
                    ['cmid' => (int)$class->attendancemoduleid]
                );
                if ($attcm && !empty($attcm->modname) && !empty($attcm->instance)) {
                    $classmodkeys[$attcm->modname . ':' . (int)$attcm->instance] = true;
                }
            }

            // Fallbacks via relation table when class.attendancemoduleid is missing.
            $relattid = (int)$DB->get_field('gmk_bbb_attendance_relation', 'attendanceid', ['classid' => (int)$classid]);
            if ($relattid > 0) {
                $classmodkeys['attendance:' . $relattid] = true;
            }
            $relattcmid = (int)$DB->get_field('gmk_bbb_attendance_relation', 'attendancemoduleid', ['classid' => (int)$classid]);
            if ($relattcmid > 0) {
                $relattcm = $DB->get_record_sql(
                    "SELECT cm.instance, m.name AS modname
                       FROM {course_modules} cm
                       JOIN {modules} m ON m.id = cm.module
                      WHERE cm.id = :cmid",
                    ['cmid' => $relattcmid]
                );
                if ($relattcm && !empty($relattcm->modname) && !empty($relattcm->instance)) {
                    $classmodkeys[$relattcm->modname . ':' . (int)$relattcm->instance] = true;
                }
            }

            // Determine aggregation method using same logic as fetch
            $target_cat = \grade_category::fetch_course_category($class->corecourseid);
            if (!empty($class->gradecategoryid)) {
                $class_cat = \grade_category::fetch(['id' => $class->gradecategoryid]);
                if ($class_cat) $target_cat = $class_cat;
            }
            $aggregation = $target_cat->aggregation; 
            $is_natural = ($aggregation == 13);
            $categoryaggmap = [];
            $categoryrows = $DB->get_records('grade_categories', ['courseid' => $class->corecourseid], '', 'id,aggregation');
            foreach ($categoryrows as $crow) {
                $categoryaggmap[(int)$crow->id] = (int)$crow->aggregation;
            }

            $tx = $DB->start_delegated_transaction();
            $needsregrade = false;
            try {
                // 1. Update Weights and Visibility
                foreach ($weights as $w) {
                    $gi = \grade_item::fetch(['id' => $w['id'], 'courseid' => $class->corecourseid]);
                    if ($gi) {
                        $inclasscategory = ($classcategoryid > 0 && (int)$gi->categoryid === $classcategoryid);
                        $inclasssection = false;
                        if ($gi->itemtype === 'mod') {
                            $modkey = ($gi->itemmodule ?: '') . ':' . (int)$gi->iteminstance;
                            $inclasssection = isset($classmodkeys[$modkey]);
                        }
                        $insuffix = (!empty($gi->itemname) && preg_match('/-' . preg_quote((string)$classid, '/') . '$/', trim($gi->itemname)));
                        // Allow updates only for class-scoped manual/mod/category total items.
                        $allowed = false;
                        if ($gi->itemtype === 'manual') {
                            $allowed = $inclasscategory;
                        } else if ($gi->itemtype === 'mod') {
                            $allowed = ($inclasssection || $inclasscategory || $insuffix);
                        } else if ($gi->itemtype === 'category') {
                            $allowed = ($classcategoryid > 0 && (int)$gi->iteminstance === $classcategoryid);
                        }
                        if (!$allowed) {
                            continue;
                        }

                        // Update weight using cached parent category aggregation (avoid repeated grade tree lookups).
                        $parentagg = $categoryaggmap[(int)$gi->categoryid] ?? (int)$aggregation;
                        $is_natural = ($parentagg === 13);

                        $newweight = (float)$w['weight'];
                        if ($is_natural) {
                            $currentcoef2 = (float)$gi->aggregationcoef2;
                            $currentoverride = (int)$gi->weightoverride;
                            if (abs($currentcoef2 - $newweight) > 0.00001 || $currentoverride !== 1) {
                                $gi->aggregationcoef2 = $newweight;
                                $gi->weightoverride = 1; 
                                $gi->update('aggregationcoef2');
                                $gi->update('weightoverride');
                                $needsregrade = true;
                            }
                        } else {
                            $currentcoef = (float)$gi->aggregationcoef;
                            if (abs($currentcoef - $newweight) > 0.00001) {
                                $gi->aggregationcoef = $newweight;
                                $gi->update('aggregationcoef');
                                $needsregrade = true;
                            }
                        }

                        // Update Visibility if provided
                        if (isset($w['hidden'])) {
                            $gi->set_hidden($w['hidden'] ? 1 : 0);
                        }

                        // ENFORCE Grademax = 100 (Except for "Nota Final Integrada" which is migrated data)
                        $is_migrated = ($gi->itemname && strpos($gi->itemname, 'Nota Final Integrada') !== false);
                        if (!$is_migrated && $gi->grademax != 100) {
                            $gi->grademax = 100;
                            $gi->update('grademax');
                            $needsregrade = true;
                        }
                    }
                }

                // 2. AUTOMATIC AGGREGATION FOR MIGRATED GRADES
                // If "Nota Final Integrada" exists, enforce "Highest Grade" (8) at the root
                // so migrated grades act as a competitor/alternative to the current category.
                $all_gi = \grade_item::fetch_all(['courseid' => $class->corecourseid]);
                foreach ($all_gi as $gi) {
                    if ($gi->itemname && strpos($gi->itemname, 'Nota Final Integrada') !== false) {
                        // Ensure it has a weight so it's not and-ed out if we were in Weighted Mean
                        if ($gi->aggregationcoef <= 0) {
                            $gi->aggregationcoef = 1.0;
                            $gi->update('aggregationcoef');
                        }
                        if ($gi->aggregationcoef2 <= 0) {
                            $gi->aggregationcoef2 = 1.0;
                            $gi->update('aggregationcoef2');
                        }
                        
                        // Set Root to Highest Grade
                        $root_cat = \grade_category::fetch_course_category($class->corecourseid);
                        if ($root_cat && $root_cat->aggregation != 8) {
                            $root_cat->aggregation = 8;
                            $root_cat->update();
                            $needsregrade = true;
                        }
                        break;
                    }
                }

                // 3. Update Sort Order if provided
                if (is_array($sort_order)) {
                    $anchor_sortorder = 0; // Move to beginning of course sequence
                    foreach ($sort_order as $itemid) {
                        $gi = \grade_item::fetch(['id' => $itemid, 'courseid' => $class->corecourseid]);
                        if ($gi) {
                            $inclasscategory = ($classcategoryid > 0 && (int)$gi->categoryid === $classcategoryid);
                            $inclasssection = false;
                            if ($gi->itemtype === 'mod') {
                                $modkey = ($gi->itemmodule ?: '') . ':' . (int)$gi->iteminstance;
                                $inclasssection = isset($classmodkeys[$modkey]);
                            }
                            $insuffix = (!empty($gi->itemname) && preg_match('/-' . preg_quote((string)$classid, '/') . '$/', trim($gi->itemname)));
                            $allowed = false;
                            if ($gi->itemtype === 'manual') {
                                $allowed = $inclasscategory;
                            } else if ($gi->itemtype === 'mod') {
                                $allowed = ($inclasssection || $inclasscategory || $insuffix);
                            } else if ($gi->itemtype === 'category') {
                                $allowed = ($classcategoryid > 0 && (int)$gi->iteminstance === $classcategoryid);
                            }
                            if (!$allowed) {
                                continue;
                            }

                            $gi->move_after_sortorder($anchor_sortorder);
                            // After move, the item's sortorder is updated. Use it as next anchor.
                            $anchor_sortorder = $gi->sortorder;
                        }
                    }
                }

                $tx->allow_commit();
                
                // Performance: avoid synchronous full regrade on each save.
                // Mark as needs regrading so Moodle recalculates lazily when required.
                if ($needsregrade) {
                    if (function_exists('grade_force_full_regrading')) {
                        \grade_force_full_regrading($class->corecourseid);
                    } else {
                        \grade_regrade_final_grades($class->corecourseid);
                    }
                }

                $response = ['status' => 'success', 'message' => 'ConfiguraciÃƒÆ’Ã‚Â³n actualizada.'];
            } catch (Exception $e) {
                $tx->rollback($e);
                throw $e;
            }
            break;

        case 'local_grupomakro_create_manual_grade_item':
            $classid = required_param('classid', PARAM_INT);
            $name = required_param('name', PARAM_TEXT);
            $maxmark = optional_param('maxmark', 100, PARAM_INT); // Default to 100 as requested

            $class = $DB->get_record('gmk_class', ['id' => $classid]);
            if (!$class) throw new Exception("Clase no encontrada.");

            require_once($CFG->libdir . '/gradelib.php');

            // Find the class grade category to put this item in
            // We usually put it in the main course category or a specific one?
            // The logic in create_class creates a category for the class (gradecategoryid)
            // Let's use that if available to keep things organized.
            
            $parent_category_id = null;
            if (!empty($class->gradecategoryid)) {
                $parent_category_id = $class->gradecategoryid;
            } else {
                // Fallback to course default
                 $course_cat = \grade_category::fetch_course_category($class->corecourseid);
                 $parent_category_id = $course_cat->id;
            }

            $grade_item = new \grade_item();
            $grade_item->courseid = $class->corecourseid;
            $grade_item->categoryid = $parent_category_id;
            $grade_item->itemname = $name;
            $grade_item->itemtype = 'manual';
            $grade_item->grademax = $maxmark;
            $grade_item->grademin = 0;
            $grade_item->aggregationcoef = 0; // Default 0 weight
            $grade_item->insert();

            $response = ['status' => 'success', 'message' => 'Columna creada.', 'id' => $grade_item->id];
            break;

        case 'local_grupomakro_delete_grade_item':
            $itemid = required_param('itemid', PARAM_INT);
            require_once($CFG->libdir . '/gradelib.php');

            $gi = \grade_item::fetch(['id' => $itemid]);
            if (!$gi) throw new Exception("ÃƒÆ’Ã‚Âtem no encontrado.");
            
            // Security check: Only manual items? Or allow deleting activities?
            // Safer to allow only manual for now, deleting activities deletes the module which is dangerous here.
            if ($gi->itemtype !== 'manual') {
                throw new Exception("Solo se pueden eliminar ÃƒÆ’Ã‚Â­tems manuales desde aquÃƒÆ’Ã‚Â­.");
            }

            $gi->delete();
            $response = ['status' => 'success', 'message' => 'ÃƒÆ’Ã‚Âtem eliminado.'];
            break;

        case 'local_grupomakro_get_all_activities':
            $classid = required_param('classid', PARAM_INT);
            $class = $DB->get_record('gmk_class', ['id' => $classid]);
            if (!$class) throw new Exception("Clase no encontrada.");
            
            // Set context for get_icon_url and other core functions
            $context = context_course::instance($class->corecourseid);
            $PAGE->set_context($context);
            
            require_once($CFG->libdir . '/modinfolib.php');
            $modinfo = get_fast_modinfo($class->corecourseid);

            // Only show activities belonging to this class's course section
            $cms = [];
            if (!empty($class->coursesectionid)) {
                $section_info = $modinfo->get_section_info_by_id($class->coursesectionid);
                if ($section_info) {
                    $section_num = $section_info->__get('section');
                    $all_sections = $modinfo->get_sections();
                    if (isset($all_sections[$section_num])) {
                        foreach ($all_sections[$section_num] as $cmid) {
                            $cms[] = $modinfo->get_cm($cmid);
                        }
                    }
                }
            }
            // If no section found, $cms stays empty ÃƒÂ¢Ã¢â€šÂ¬Ã¢â‚¬Â avoids leaking other classes' activities

            $activities = [];

            foreach ($cms as $cm) {
                // Exclude label -- no grading or content to manage
                if ($cm->modname === 'label') continue;
                // Management endpoint: show ALL activities including hidden ones so the teacher
                // can see and restore accidentally-hidden activities without leaving the plugin.

                // Attendance and BBB are default activities -- always placed in General (no tags)
                $is_general = ($cm->modname === 'attendance' || $cm->modname === 'bigbluebuttonbn');

                if ($is_general) {
                    $tagNames = [];
                } else {
                    $tags = \core_tag_tag::get_item_tags('core', 'course_modules', $cm->id);
                    $tagNames = array_map(function($t) { return $t->rawname; }, $tags);
                }

                $activities[] = [
                    'id'         => $cm->id,
                    'name'       => $cm->name,
                    'modname'    => $cm->modname,
                    'modicon'    => $cm->get_icon_url()->out(),
                    'url'        => $cm->url ? $cm->url->out(false) : '',
                    'tags'       => array_values($tagNames),
                    'is_general' => $is_general,
                    'visible'    => (bool)$cm->visible,
                    // Para Assign: mdl_assign.id (instance del course_module).
                    // El modal de prorrogas lo necesita para fijar el contexto
                    // de la actividad al abrirlo desde el card individual.
                    'instance'   => (int)$cm->instance,
                    // Flag de calificacion grupal (20261001080). Solo es
                    // relevante para assign y quiz. El frontend lo usa para
                    // mostrar/ocultar el boton "Gestionar grupos" en la
                    // tarjeta de la actividad.
                    'enableGroupGrading' => in_array($cm->modname, ['assign', 'quiz'], true)
                        ? (bool)gmk_get_activity_grading_flag_is_enabled((int)$cm->id)
                        : false,
                ];
            }
            
            $response = ['status' => 'success', 'activities' => $activities];
            break;

        case 'local_grupomakro_get_available_modules':
            $modules = $DB->get_records('modules', ['visible' => 1], 'name ASC');
            $available = [];
            $exclude = ['label', 'forum', 'quiz']; // These are already handled or special? 
            // Actually user wants "Others" to show the rest. If we show all, we duplicate.
            // But having a full list is safer for "Generic" selector. 
            // Let's just return all and let frontend decide or just show all in the dropdown.
            
            foreach ($modules as $m) {
                try {
                    $label = get_string('modulename', $m->name);
                } catch (Exception $e) {
                    $label = $m->name;
                }
                $available[] = [
                    'name' => $m->name,
                    'label' => $label
                ];
            }
            
            usort($available, function($a, $b) {
                return strcmp($a['label'], $b['label']);
            });
            
            $response = ['status' => 'success', 'modules' => $available];
            break;

        case 'local_grupomakro_get_question_details':
            $questionid = required_param('questionid', PARAM_INT);
            try {
                require_once($CFG->libdir . '/questionlib.php');
                $qdata = question_bank::load_question_data($questionid);
                if (!$qdata) throw new Exception("Pregunta no encontrada.");

                // Map to frontend structure
                $details = [
                    'id' => $qdata->id,
                    'type' => $qdata->qtype,
                    'name' => $qdata->name,
                    'questiontext' => $qdata->questiontext,
                    'defaultmark' => (float)$qdata->defaultmark,
                    'answers' => [],
                    'subquestions' => [],
                    'draggables' => [],
                    'drops' => [],
                    'dataset' => []
                ];

                // Type Specific Mapping
                $raw_answers = [];
                if (($qdata->qtype === 'ddwtos' || $qdata->qtype === 'gapselect') && isset($qdata->options->choices)) {
                    $raw_answers = $qdata->options->choices;
                } elseif (isset($qdata->answers) && !empty($qdata->answers)) {
                    $raw_answers = $qdata->answers;
                } elseif (isset($qdata->options->answers)) {
                    $raw_answers = $qdata->options->answers;
                } elseif (isset($qdata->options->choices)) {
                    $raw_answers = $qdata->options->choices;
                }

                foreach ($raw_answers as $ans) {
                    $group = 1;
                    $infinite = 0;
                    
                    // Try standard fields first
                    if (isset($ans->draggroup)) $group = (int)$ans->draggroup;
                    elseif (isset($ans->choicegroup)) $group = (int)$ans->choicegroup;
                    elseif (isset($ans->selectgroup)) $group = (int)$ans->selectgroup;
                    elseif (isset($ans->group)) $group = (int)$ans->group;
                    
                    // Fallback for objects returned by load_question_data
                    if ($group === 1) {
                         if (isset($ans->options) && isset($ans->options->selectgroup)) $group = (int)$ans->options->selectgroup;
                         elseif (isset($ans->selectgroup)) $group = (int)$ans->selectgroup;
                         elseif (isset($ans->choicegroup)) $group = (int)$ans->choicegroup;
                         elseif (isset($ans->draggroup)) $group = (int)$ans->draggroup;
                    }

                    // Fallback: Check for serialized data in feedback
                    if (isset($ans->feedback) && ($qdata->qtype === 'ddwtos' || $qdata->qtype === 'gapselect')) {
                         $fb_text = is_string($ans->feedback) ? $ans->feedback : ($ans->feedback->text ?? '');
                         if (!empty($fb_text)) {
                              if (($settings = @unserialize($fb_text)) !== false) {
                                   if (isset($settings->draggroup)) $group = (int)$settings->draggroup;
                                   if (isset($settings->selectgroup)) $group = (int)$settings->selectgroup;
                                   if (isset($settings->choicegroup)) $group = (int)$settings->choicegroup;
                                   if (isset($settings->infinite)) $infinite = (int)$settings->infinite;
                              } elseif (is_numeric($fb_text)) {
                                   // GapSelect usually stores the group number directly in feedback text in some cases
                                   $group = (int)$fb_text;
                              }
                         }
                    }

                    $ans_text = (string)($ans->answer ?? ($ans->text ?? ''));

                    $details['answers'][] = [
                        'id' => $ans->id,
                        'text' => $ans_text,
                        'fraction' => (float)($ans->fraction ?? 0),
                        'tolerance' => isset($ans->tolerance) ? (float)$ans->tolerance : 0,
                        'feedback' => '', 
                        'group' => $group,
                        'infinite' => $infinite
                    ];
                }

                if ($qdata->qtype === 'match' && isset($qdata->options->subquestions)) {
                    foreach ($qdata->options->subquestions as $sub) {
                        $details['subquestions'][] = [
                            'text' => $sub->questiontext,
                            'answer' => $sub->answertext
                        ];
                    }
                }

                if ($qdata->qtype === 'ddimageortext' || $qdata->qtype === 'ddmarker') {
                    // Background Image URL
                    $fs = get_file_storage();
                    $filearea = 'bgimage';
                    $component = 'qtype_' . $qdata->qtype;
                    $files = $fs->get_area_files($qdata->contextid, $component, $filearea, $qdata->id, 'itemid, filepath, filename', false);
                    if (!empty($files)) {
                        $file = reset($files);
                        $content = $file->get_content();
                        $mimetype = $file->get_mimetype();
                        $details['ddbase64'] = 'data:' . $mimetype . ';base64,' . base64_encode($content);
                    }

                    if (isset($qdata->options->drags)) {
                        foreach ($qdata->options->drags as $drag) {
                            $details['draggables'][] = [
                                'type' => $drag->dragitemtype ?? 'text',
                                'text' => $drag->label ?? '',
                                'group' => (int)($drag->draggroup ?? 1),
                                'infinite' => isset($drag->noofdrags) ? ((int)$drag->noofdrags === 0) : (bool)($drag->infinite ?? true)
                            ];
                        }
                    }
                    if (isset($qdata->options->drops)) {
                        foreach ($qdata->options->drops as $drop) {
                            $x = 0; $y = 0;
                            if ($qdata->qtype === 'ddmarker' && !empty($drop->coords)) {
                                $parts = explode(';', $drop->coords);
                                $coords = explode(',', $parts[0]);
                                $x = (int)$coords[0];
                                $y = (int)$coords[1];
                            } else {
                                $x = (int)($drop->xleft ?? $drop->x ?? 0);
                                $y = (int)($drop->ytop ?? $drop->y ?? 0);
                            }
                            $details['drops'][] = [
                                'choice' => (int)$drop->choice,
                                'x' => $x,
                                'y' => $y
                            ];
                        }
                    }
                }

                // Reconstruct Cloze text if applicable (Moodle stores markers like {#1})
                if ($qdata->qtype === 'multianswer' && isset($qdata->options->questions)) {
                    $text = $qdata->questiontext;
                    foreach ($qdata->options->questions as $seq => $subq) {
                        $text = str_replace('{#'.$seq.'}', $subq->questiontext, $text);
                    }
                    $details['questiontext'] = $text;
                }

                // For truefalse: derive correctAnswer ('1'=True, '0'=False).
                // Primary: use options->trueanswer (the ID of the 'True' answer) and check its fraction.
                // Raw answers are keyed by answer ID when returned by load_question_data.
                if ($qdata->qtype === 'truefalse') {
                    $details['correctAnswer'] = '1'; // default
                    if (isset($qdata->options->trueanswer) && isset($raw_answers[$qdata->options->trueanswer])) {
                        $true_ans = $raw_answers[$qdata->options->trueanswer];
                        $details['correctAnswer'] = ((float)($true_ans->fraction ?? 0) >= 1.0) ? '1' : '0';
                    } else {
                        // Fallback: scan for the answer with fraction=1 and check its text
                        foreach ($raw_answers as $_ans) {
                            if ((float)($_ans->fraction ?? 0) >= 1.0) {
                                $_ans_text = strtolower(trim((string)($_ans->answer ?? $_ans->text ?? '')));
                                $details['correctAnswer'] = ($_ans_text === 'true') ? '1' : '0';
                                break;
                            }
                        }
                    }
                }

                // Detect if question belongs to a course-level category
                $cat_context = context::instance_by_id($qdata->contextid);
                $details['save_to_course'] = ($cat_context->contextlevel == CONTEXT_COURSE);

                $response = ['status' => 'success', 'question' => $details];
            } catch (Exception $e) {
                $response = ['status' => 'error', 'message' => $e->getMessage()];
            }
            break;

        case 'local_grupomakro_get_quiz_questions':
            $cmid = required_param('cmid', PARAM_INT);
            $cm = get_coursemodule_from_id('quiz', $cmid, 0, false, MUST_EXIST);
            $quiz = $DB->get_record('quiz', array('id' => $cm->instance), '*', MUST_EXIST);
            
            // Validate context (teacher)
            $context = context_module::instance($cmid);

            // Permission Logic with Fallback
            if (!has_capability('mod/quiz:manage', $context)) {
                $course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
                $is_gmk_instructor = $DB->record_exists_sql(
                    "SELECT 1 FROM {gmk_class}
                      WHERE corecourseid = :cid
                        AND (instructorid = :uid OR supportinstructorid = :uid2)",
                    ['cid' => (int)$course->id, 'uid' => (int)$USER->id, 'uid2' => (int)$USER->id]
                );
                if (!$is_gmk_instructor) {
                    require_capability('mod/quiz:manage', $context);
                }
            }
            
            // Moodle 4.0+ Compatible Query (quiz_slots -> references -> versions -> question)
            $sql = "SELECT q.id, q.name, q.questiontext, q.qtype, s.slot, s.maxmark
                    FROM {quiz_slots} s
                    JOIN {question_references} qr ON qr.itemid = s.id
                    JOIN {question_bank_entries} qbe ON qbe.id = qr.questionbankentryid
                    JOIN {question_versions} qv ON qv.questionbankentryid = qbe.id
                    JOIN {question} q ON q.id = qv.questionid
                    WHERE s.quizid = :quizid
                    AND qr.component = 'mod_quiz'
                    AND qr.questionarea = 'slot'
                    AND qv.version = (
                        SELECT MAX(v.version)
                        FROM {question_versions} v
                        WHERE v.questionbankentryid = qbe.id
                    )
                    ORDER BY s.slot";
            
            $questions = $DB->get_records_sql($sql, ['quizid' => $quiz->id]);
            
            // Clean up content
            $clean_questions = [];
            foreach ($questions as $q) {
                $clean_questions[] = [
                    'id' => $q->id,
                    'name' => $q->name,
                    'questiontext' => strip_tags($q->questiontext), // Plain text preview
                    'qtype' => $q->qtype,
                    'slot' => $q->slot,
                    'maxmark' => (float)$q->maxmark
                ];
            }
            
            $response = ['status' => 'success', 'questions' => $clean_questions];
            break;

        case 'local_grupomakro_add_question':
            try {
                global $USER, $CFG; // Ensure $CFG is available
                require_once($CFG->libdir . '/questionlib.php');
                require_once($CFG->dirroot . '/mod/quiz/locallib.php');
                // FIXED: Missing includes for question editing functions
                require_once($CFG->dirroot . '/question/editlib.php'); 
                require_once($CFG->dirroot . '/question/lib.php');

                $cmid = required_param('cmid', PARAM_INT);
                $qjson = required_param('question_data', PARAM_RAW);
                $data = json_decode($qjson);

                if (!$data) {
                    error_log("GMK_QUIZ_ERROR: Invalid JSON received: " . $qjson);
                    throw new Exception('Invalid JSON data');
                }
                
                // DEBUG: Log the type and indices for GapSelect investigation
                if ($data->type === 'gapselect' || $data->type === 'ddwtos') {
                    error_log("GMK_QUIZ_DEBUG: Saving {$data->type}. Question text: " . ($data->questiontext ?? 'EMPTY'));
                }

                $cm = get_coursemodule_from_id('quiz', $cmid, 0, false, MUST_EXIST);
                $quiz = $DB->get_record('quiz', array('id' => $cm->instance), '*', MUST_EXIST);
                $context = context_module::instance($cmid);
                
                // Permission Logic with Fallback
                if (!has_capability('mod/quiz:manage', $context)) {
                    $course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
                    // FIXED: Removed closed => 0 constraint to allow editing in closed classes if needed by instructor
                    $is_gmk_instructor = $DB->record_exists_sql(
                        "SELECT 1 FROM {gmk_class}
                          WHERE corecourseid = :cid
                            AND (instructorid = :uid OR supportinstructorid = :uid2)",
                        ['cid' => (int)$course->id, 'uid' => (int)$USER->id, 'uid2' => (int)$USER->id]
                    );
                    if (!$is_gmk_instructor) {
                        require_capability('mod/quiz:manage', $context);
                    }
                }
                
                // Get target category based on 'save_to_course' flag
                $course_context = context_course::instance($cm->course);
                $save_to_course = isset($data->save_to_course) && $data->save_to_course;
                
                if ($save_to_course) {
                    $cat = question_get_default_category($course_context->id);
                    if (!$cat) {
                        $qecontexts = new question_edit_contexts($course_context);
                        question_make_default_categories($qecontexts->all());
                        $cat = question_get_default_category($course_context->id);
                    }
                } else {
                    $cat = question_get_default_category($context->id);
                    if (!$cat) {
                        $cat = question_get_default_category($course_context->id);
                    }
                    if (!$cat) {
                        // Categories not yet initialized â€” create them now
                        $qecontexts = new question_edit_contexts($context);
                        question_make_default_categories($qecontexts->all());
                        $cat = question_get_default_category($context->id);
                        if (!$cat) {
                            $cat = question_get_default_category($course_context->id);
                        }
                    }
                }

                if (!$cat) throw new Exception('No question category found for the selected context.');

                // Prepare Question Object
                $question = new stdClass();
                if (!empty($data->id)) {
                    $question->id = (int)$data->id;
                    $old_question = question_bank::load_question_data($question->id);
                    $question->stamp = $old_question->stamp;
                    $question->version = $old_question->version;
                } else {
                    $question->stamp = make_unique_id_code();
                    $question->version = make_unique_id_code();
                }

                $question->qtype = $data->type;
                $question->questiontext = ['text' => isset($data->questiontext) ? $data->questiontext : (isset($data->text) ? $data->text : ''), 'format' => FORMAT_HTML];
                // Empty name: Moodle would build it from the first BYTE of the text (we pass the
                // same object as question and form), so a text starting with "¿" yields an invalid
                // UTF-8 name and the insert fails ("Error escribiendo a la base de datos").
                $question->name = trim((string)($data->name ?? ''));
                if ($question->name === '') {
                    $plain = trim(preg_replace('/\s+/u', ' ',
                        html_entity_decode(strip_tags((string)$question->questiontext['text']), ENT_QUOTES, 'UTF-8')));
                    $question->name = $plain !== '' ? shorten_text($plain, 60) : 'Pregunta';
                }
                // Errors the teacher can fix go out with code 4220 and are shown as-is.
                $qtextraw = (string)$question->questiontext['text'];
                if (trim(strip_tags($qtextraw)) === '' && stripos($qtextraw, '<img') === false) {
                    throw new \Exception('Falta el enunciado. Escribe el texto de la pregunta y vuelve a guardar.', 4220);
                }
                if (in_array($data->type, ['shortanswer', 'numerical'], true)) {
                    $accepted = [];
                    foreach (($data->answers ?? []) as $ans) {
                        if (trim(strip_tags((string)($ans->text ?? ''))) !== '') {
                            $accepted[] = (float)($ans->fraction ?? 0);
                        }
                    }
                    if (!$accepted) {
                        throw new \Exception('Falta la respuesta correcta. Escribe al menos una respuesta aceptada.', 4220);
                    }
                    if (max($accepted) < 0.9999) {
                        throw new \Exception('Una de las respuestas aceptadas debe valer 100%. '
                            . 'Cambia la calificación de la respuesta correcta a 100%.', 4220);
                    }
                }
                $question->defaultmark = isset($data->defaultmark) ? $data->defaultmark : 1;
                $question->category = $cat->id;
                $question->timecreated = time();
                $question->timemodified = time();
                $question->contextid = $cat->contextid;
                $question->context = context::instance_by_id($cat->contextid);
                $question->createdby = $USER->id;
                $question->modifiedby = $USER->id;

                $form_data = $question;

                // Type Specific Handling
                if ($data->type === 'truefalse') {
                    $question->correctanswer = $data->correctAnswer; 
                    $question->feedbacktrue = ['text' => '', 'format' => FORMAT_HTML];
                    $question->feedbackfalse = ['text' => '', 'format' => FORMAT_HTML];
                } 
                elseif ($data->type === 'multichoice') {
                    $question->single = isset($data->single) && $data->single ? 1 : 0;
                    $question->shuffleanswers = 1;
                    $question->answernumbering = 'abc';
                    
                    $question->answer = [];
                    $question->fraction = [];
                    $question->feedback = [];
                    
                    foreach ($data->answers as $ans) {
                        $question->answer[] = ['text' => $ans->text, 'format' => FORMAT_HTML];
                        $question->fraction[] = $ans->fraction;
                        $question->feedback[] = ['text' => '', 'format' => FORMAT_HTML];
                    }

                    // Combined Feedback Defaults
                    $question->correctfeedback = ['text' => '', 'format' => FORMAT_HTML];
                    $question->partiallycorrectfeedback = ['text' => '', 'format' => FORMAT_HTML];
                    $question->incorrectfeedback = ['text' => '', 'format' => FORMAT_HTML];
                    $question->shownumcorrect = 1;

                    // Moodle rejects these with a coding exception ("noticeyesno no longer
                    // supported"); explain the grading rule to the teacher instead.
                    $mcfractions = [];
                    foreach ($data->answers as $ans) {
                        if (trim(strip_tags((string)($ans->text ?? ''))) !== '') {
                            $mcfractions[] = (float)($ans->fraction ?? 0);
                        }
                    }
                    if (count($mcfractions) < 2) {
                        throw new \Exception('Una pregunta de opción múltiple necesita al menos 2 opciones con texto. '
                            . 'Agrega las opciones que faltan.', 4220);
                    }
                    if ($question->single) {
                        if (empty($mcfractions) || max($mcfractions) < 0.9999) {
                            throw new \Exception('Con "Solo una respuesta correcta", una de las opciones debe valer 100%. '
                                . 'Si la pregunta tiene varias respuestas correctas, elige "Se permiten varias respuestas" '
                                . 'y reparte el puntaje entre ellas hasta sumar 100%.', 4220);
                        }
                    } else {
                        $mcpositive = array_sum(array_filter($mcfractions, function($f) { return $f > 0; }));
                        if (abs($mcpositive - 1) > 0.0001) {
                            throw new \Exception('Con "Se permiten varias respuestas", las opciones correctas deben sumar 100% '
                                . '(ahora suman ' . round($mcpositive * 100, 2) . '%). Ajusta la calificación de cada opción.', 4220);
                        }
                    }
                }
                elseif ($data->type === 'shortanswer') {
                     $question->usecase = 0; // Case insensitive
                     $question->answer = [];
                     $question->fraction = [];
                     $question->feedback = [];
 
                     foreach ($data->answers as $ans) {
                         $question->answer[] = $ans->text; // Plain string for shortanswer
                         $question->fraction[] = $ans->fraction;
                         $question->feedback[] = ['text' => '', 'format' => FORMAT_HTML];
                     }
                }
                elseif ($data->type === 'essay') {
                    $question->responseformat = 'editor';
                    $question->responsefieldlines = 15;
                    $question->attachments = 0;
                    $question->responserequired = 0; // Optional by default
                    $question->attachmentsrequired = 0;
                    $question->graderinfo = ['text' => '', 'format' => FORMAT_HTML];
                    $question->responsetemplate = ['text' => '', 'format' => FORMAT_HTML];
                }
                elseif ($data->type === 'numerical') {
                    $question->answer = [];
                    $question->fraction = [];
                    $question->tolerance = [];
                    $question->feedback = [];

                    foreach ($data->answers as $ans) {
                        $question->answer[] = $ans->text; // Numerical value
                        $question->fraction[] = $ans->fraction;
                        $question->tolerance[] = isset($ans->tolerance) ? $ans->tolerance : 0;
                        $question->feedback[] = ['text' => '', 'format' => FORMAT_HTML];
                    }
                    if (!empty($data->unit)) {
                        $question->unit = [$data->unit]; // Basic unit support
                        $question->multiplier = [1.0];
                    }
                }
                elseif ($data->type === 'match') {
                    $question->shuffleanswers = isset($data->shuffleanswers) && $data->shuffleanswers ? 1 : 0;
                    $question->subquestions = [];
                    $question->subanswers = [];
                    
                    foreach ($data->subquestions as $sub) {
                        if (!empty($sub->text) && !empty($sub->answer)) {
                            $question->subquestions[] = ['text' => $sub->text, 'format' => FORMAT_HTML];
                            $question->subanswers[] = $sub->answer;
                        }
                    }

                    // Combined Feedback Defaults (Required for Match)
                    $question->correctfeedback = ['text' => '', 'format' => FORMAT_HTML];
                    $question->partiallycorrectfeedback = ['text' => '', 'format' => FORMAT_HTML];
                    $question->incorrectfeedback = ['text' => '', 'format' => FORMAT_HTML];
                    $question->shownumcorrect = 1;
                }
                elseif ($data->type === 'gapselect' || $data->type === 'ddwtos') {
                    $question->shuffleanswers = isset($data->shuffleanswers) && $data->shuffleanswers ? 1 : 0;
                    
                    // Create $form_data following Moodle's internal form structure
                    $form_data = clone $question;
                    $form_data->choices = [];
                    // Flattened arrays for compatibility with internal save_question transformations
                    $form_data->draglabel = [];
                    $form_data->draggroup = [];
                    $form_data->infinite = [];

                    if (isset($data->answers) && is_array($data->answers)) {
                        $question->answer = [];
                        $question->feedback = [];
                        $question->fraction = [];
                        $question->selectgroup = []; // Added for 0-indexed gapselect groups
                        $question->draggroup = [];   // Added for 0-indexed ddwtos groups

                        foreach ($data->answers as $idx => $ans) {
                            $no = $idx + 1; // Moodle forms usually use 1-based indexing
                            $text = is_string($ans->text) ? $ans->text : ($ans->text->text ?? '');
                            $group = isset($ans->group) ? (int)$ans->group : 1;

                            $choice_entry = [
                                'answer' => $text,
                                'choicegroup' => $group,
                                'selectgroup' => $group,
                                'draggroup' => $group,
                                'infinite' => 0,
                                'choiceno' => $no
                            ];
                            if (!empty($ans->id)) $choice_entry['id'] = $ans->id;

                            // Debug log choice
                            error_log("GMK_QUIZ_DEBUG: Choice #$no (Group $group): $text");

                            // Extensive mapping for all qtype variations
                            // CRITICAL FIX: Use 0-based indexing for form_data arrays to match question->answer
                            // This prevents Moodle from corrupting [[n]] markers during save_question validation.
                            $form_data->choices[$idx] = $choice_entry; // Was $no
                            $form_data->choice[$idx] = $choice_entry;
                            $form_data->drags[$idx] = [
                                'label' => $text,
                                'draggroup' => $group,
                                'infinite' => 0
                            ];

                            $form_data->selectgroup[$idx] = $group; // Was $no
                            $form_data->draggroup[$idx] = $group;   // Was $no
                            $form_data->choicegroup[$idx] = $group; // Was $no
                            $form_data->draglabel[$idx] = $text;    // Was $no

                            if ($data->type === 'gapselect') {
                                $question->answer[] = $text;
                                $question->feedback[] = $group; // GapSelect expects the group number directly
                                $question->selectgroup[] = $group; // 0-indexed for Moodle's loop
                            } else {
                                $extra_settings = new stdClass();
                                $extra_settings->draggroup = $group;
                                $extra_settings->selectgroup = $group;
                                $extra_settings->infinite = 0;
                                $question->answer[] = $text;
                                $question->feedback[] = serialize($extra_settings);
                                $question->draggroup[] = $group; // 0-indexed
                            }
                            $question->fraction[] = 0.0;
                        }
                    }
                    
                    // Specific fields to ensure save_question sees EVERYTHING
                    $question->choices = $form_data->choices;
                    $question->shuffleanswers = $form_data->shuffleanswers;
                    
                    // Combined Feedback Defaults
                    $question->correctfeedback = ['text' => '', 'format' => FORMAT_HTML];
                    $question->partiallycorrectfeedback = ['text' => '', 'format' => FORMAT_HTML];
                    $question->incorrectfeedback = ['text' => '', 'format' => FORMAT_HTML];
                    $question->shownumcorrect = 1;

                    $form_data->correctfeedback = $question->correctfeedback;
                    $form_data->partiallycorrectfeedback = $question->partiallycorrectfeedback;
                    $form_data->incorrectfeedback = $question->incorrectfeedback;
                    $form_data->shownumcorrect = 1;
                }
                elseif ($data->type === 'multianswer') {
                     // No specific extra fields, code is in questiontext
                }
                elseif ($data->type === 'randomsamatch') {
                    $question->choose = isset($data->choose) ? $data->choose : 2;
                    $question->subcats = isset($data->subcats) && $data->subcats ? 1 : 0;
                    $question->shuffleanswers = 1;
                    
                    // Combined Feedback Defaults (Required to avoid NULL errors in DB)
                    $question->correctfeedback = ['text' => '', 'format' => FORMAT_HTML];
                    $question->partiallycorrectfeedback = ['text' => '', 'format' => FORMAT_HTML];
                    $question->incorrectfeedback = ['text' => '', 'format' => FORMAT_HTML];
                    $question->shownumcorrect = 1;
                }
                elseif (strpos($data->type, 'calculated') === 0) {
                     // Basic support for Calculated types
                     $question->answers = [];
                     $question->fraction = [];
                     $question->tolerance = [];
                     $question->tolerancetype = [];
                     $question->correctanswerlength = [];
                     $question->correctanswerformat = [];
                     $question->feedback = [];
                     
                     if (isset($data->answers) && is_array($data->answers)) {
                        foreach ($data->answers as $ans) {
                            $question->answer[] = $ans->text; // Formula
                            $question->fraction[] = isset($ans->fraction) ? (float)$ans->fraction : 1.0;
                            $question->tolerance[] = isset($ans->tolerance) ? $ans->tolerance : 0.01;
                            $question->tolerancetype[] = 1; // Relative
                            $question->correctanswerlength[] = 2; 
                            $question->correctanswerformat[] = 1; // Decimals
                            $question->feedback[] = ['text' => isset($ans->feedback) ? $ans->feedback : '', 'format' => FORMAT_HTML];
                        }
                     }
                     // Unit support
                     $question->unit = [isset($data->unit) ? $data->unit : ''];
                     $question->multiplier = [1.0];
                     
                     // Dataset Mapping (FIX: prevent corruption/missing items)
                     // Always initialize dataset array to avoid "undefined" behavior in save_question
                     $form_data->dataset = [];
                     
                     // 1. Auto-detect wildcards in formulas AND question text ALWAYS
                     // We merge this with any existing data to ensure nothing is lost during edits.
                     $detected_wildcards = [];
                     
                     // Scan Answer Formulas
                     foreach ($question->answer as $formula) {
                         if (preg_match_all('~\{([a-zA-Z0-9_]+)\}~', $formula, $matches)) {
                             foreach ($matches[1] as $wildcard) {
                                 $detected_wildcards[$wildcard] = true;
                             }
                         }
                     }
                     // Scan Question Text (Crucial so students can see the variables)
                     if (isset($question->questiontext['text'])) {
                         if (preg_match_all('~\{([a-zA-Z0-9_]+)\}~', $question->questiontext['text'], $matches)) {
                             foreach ($matches[1] as $wildcard) {
                                 $detected_wildcards[$wildcard] = true;
                             }
                         }
                     }
                     
                     // Merge detected wildcards into $data->dataset
                     if (!isset($data->dataset) || !is_array($data->dataset)) {
                         $data->dataset = [];
                     }
                     
                     // Map existing dataset names to avoid duplicates
                     $existing_names = [];
                     foreach ($data->dataset as $ds) {
                         if (isset($ds->name)) $existing_names[$ds->name] = true;
                     }
                     
                     // Add any newly detected wildcards that aren't in the dataset list
                     foreach (array_keys($detected_wildcards) as $wc) {
                         if (!isset($existing_names[$wc])) {
                             $ds = new stdClass();
                             $ds->name = $wc;
                             $ds->min = 1;
                             $ds->max = 10;
                             $ds->items = []; 
                             $data->dataset[] = $ds;
                             $existing_names[$wc] = true; // Mark as added
                         }
                     }

                     // Now process the dataset array to populate form_data
                     if (isset($data->dataset) && is_array($data->dataset)) {
                         foreach ($data->dataset as $ds) {
                              $name = $ds->name; // e.g. {x}
                              $form_data->dataset[] = $name;
                              
                              // We simulate the form data properties Moodle expects for each wildcard
                              $form_data->{"dataset_$name"} = '0'; // 0 = Reuse existing
                              $form_data->{"number_$name"} = (isset($ds->items) && !empty($ds->items)) ? count($ds->items) : 10;
                              $form_data->{"options_$name"} = 'uniform'; 
                              $form_data->{"calcmin_$name"} = isset($ds->min) ? $ds->min : 1;
                              $form_data->{"calcmax_$name"} = isset($ds->max) ? $ds->max : 10;
                              $form_data->{"calclength_$name"} = 1;
                              $form_data->{"calcdistribution_$name"} = isset($ds->distribution) ? $ds->distribution : 'uniform';
                         }
                     }
                     
                     // Options fields (FIXED: Required by qtype_calculated_options table)
                     $question->synchronize = 0;
                     $question->single = ($data->type === 'calculatedmulti') ? (isset($data->single) ? ($data->single ? 1 : 0) : 1) : 1;
                     $question->answernumbering = 'abc';
                     $question->shuffleanswers = isset($data->shuffleanswers) ? ($data->shuffleanswers ? 1 : 0) : 0;
                     
                     // Combined Feedback (Required fields for calculated_options)
                     $question->correctfeedback = ['text' => '', 'format' => FORMAT_HTML];
                     $question->partiallycorrectfeedback = ['text' => '', 'format' => FORMAT_HTML];
                     $question->incorrectfeedback = ['text' => '', 'format' => FORMAT_HTML];
                     $question->shownumcorrect = 1;
                }
                elseif ($data->type === 'ddimageortext' || $data->type === 'ddmarker') {
                    $question->shuffleanswers = 1;
                    
                    // Create $form_data following Moodle's internal form structure
                    $form_data = clone $question;
                    $form_data->drags = [];
                    $form_data->drops = [];
                    $form_data->draglabel = []; // Specific for ddimageortext
                    $form_data->dragitem = [];  // Specific for ddimageortext

                    // Ensure context compatibility
                    if (!empty($data->id)) {
                        $question->contextid = $old_question->contextid;
                        $form_data->contextid = $old_question->contextid;
                    }

                    // Background Image
                    if (!empty($_FILES['bgimage'])) {
                        $draftitemid = file_get_unused_draft_itemid();
                        $usercontext = context_user::instance($USER->id);
                        $fs = get_file_storage();
                        $filerecord = array(
                            'contextid' => $usercontext->id, 'component' => 'user', 'filearea' => 'draft',
                            'itemid' => $draftitemid, 'filepath' => '/', 'filename' => $_FILES['bgimage']['name']
                        );
                        $fs->create_file_from_pathname($filerecord, $_FILES['bgimage']['tmp_name']);
                        $question->bgimage = $draftitemid;
                        $form_data->bgimage = $draftitemid;
                    } elseif (!empty($data->id)) {
                        // Keep existing image if editing
                        $fs = get_file_storage();
                        $old_files = $fs->get_area_files($old_question->contextid, 'qtype_'.$data->type, 'bgimage', $old_question->id, 'id, itemid, filepath, filename', false);
                        if (!empty($old_files)) {
                            $old_file = reset($old_files);
                            $draftitemid = file_get_unused_draft_itemid();
                            $usercontext = context_user::instance($USER->id);
                            $filerecord = array(
                                'contextid' => $usercontext->id, 'component' => 'user', 'filearea' => 'draft',
                                'itemid' => $draftitemid, 'filepath' => '/', 'filename' => $old_file->get_filename()
                            );
                            $fs->create_file_from_storedfile($filerecord, $old_file);
                            $question->bgimage = $draftitemid;
                            $form_data->bgimage = $draftitemid;
                        }
                    }

                    // Process Draggables
                    if (isset($data->draggables) && is_array($data->draggables)) {
                        foreach ($data->draggables as $idx => $drag) {
                            $no = $idx;
                            $label = !empty($drag->text) ? (string)$drag->text : ' ';
                            
                            if ($data->type === 'ddimageortext') {
                                $form_data->draglabel[$no] = $label;
                                $form_data->dragitem[$no] = 0;
                                $form_data->drags[$no] = [
                                    'draggroup' => isset($drag->group) ? (int)$drag->group : 1,
                                    'infinite' => !empty($drag->infinite) ? 1 : 0,
                                    'dragitemtype' => 'text'
                                ];
                            } else {
                                $form_data->drags[$no] = [
                                    'label' => $label,
                                    'noofdrags' => !empty($drag->infinite) ? 0 : 1
                                ];
                            }
                        }
                    }

                    // Process Drops
                    if (isset($data->drops) && is_array($data->drops)) {
                        foreach ($data->drops as $idx => $d) {
                            $no = $idx;
                            if ($data->type === 'ddimageortext') {
                                $form_data->drops[$no] = [
                                    'choice' => (int)$d->choice,
                                    'xleft' => (int)$d->x,
                                    'ytop' => (int)$d->y,
                                    'droplabel' => 'drop' . ($no + 1)
                                ];
                            } else {
                                $form_data->drops[$no] = [
                                    'choice' => (int)$d->choice,
                                    'shape' => 'circle',
                                    'coords' => sprintf('%d,%d;15', (int)$d->x, (int)$d->y)
                                ];
                            }
                        }
                    }
                    
                    $question->correctfeedback = ['text' => '', 'format' => FORMAT_HTML];
                    $question->partiallycorrectfeedback = ['text' => '', 'format' => FORMAT_HTML];
                    $question->incorrectfeedback = ['text' => '', 'format' => FORMAT_HTML];
                    $question->shownumcorrect = 1;

                    $form_data->correctfeedback = $question->correctfeedback;
                    $form_data->partiallycorrectfeedback = $question->partiallycorrectfeedback;
                    $form_data->incorrectfeedback = $question->incorrectfeedback;
                    $form_data->shownumcorrect = 1;
                    
                    if ($data->type === 'ddmarker') {
                        $form_data->showmisplaced = 1;
                    }
                }
                // ADD LOGGING: Final state of questiontext before saving
                error_log("GMK_QUIZ_DEBUG: Final Question Text to DB: " . (isset($question->questiontext['text']) ? $question->questiontext['text'] : 'NOT SET'));

                // SAVE or USE EXISTING (Duplicate detection)
                $newq = null;
                if (empty($data->id)) {
                    // Search for identical question in the target category (Duplicate detection)
                    $existing = $DB->get_record_sql("
                        SELECT q.id 
                        FROM {question} q
                        JOIN {question_versions} qv ON qv.questionid = q.id
                        JOIN {question_bank_entries} qbe ON qbe.id = qv.questionbankentryid
                        WHERE qbe.questioncategoryid = :categoryid
                        AND q.qtype = :qtype
                        AND q.questiontext = :questiontext
                        AND q.parent = 0
                        ORDER BY qv.version DESC
                        LIMIT 1", [
                            'categoryid' => $question->category,
                            'qtype' => $question->qtype,
                            'questiontext' => $question->questiontext['text']
                        ]);

                    if ($existing) {
                        $newq = $existing;
                    }
                }

                if (!$newq) {
                    gmk_log("Calling save_question for type: " . $question->qtype);
                    $qtypeobj = question_bank::get_qtype($question->qtype);
                    $newq = $qtypeobj->save_question($question, $form_data);
                    gmk_log("save_question returned ID: " . ($newq ? $newq->id : 'NULL'));
                }

                // Post-Save: Generate Items for Calculated Questions
                // SELF-HEALING LOGIC: Detects what SHOULD be there and ensures it exists in DB.
                // Relaxed condition: Check question object type OR input data type
                $is_calculated = (isset($question->qtype) && strpos($question->qtype, 'calculated') === 0) 
                              || (isset($data->type) && strpos($data->type, 'calculated') === 0);
                
                gmk_log("Checking Self-Healing Condition: IsCalculated=" . ($is_calculated ? 'YES' : 'NO') . ", NewQ=" . ($newq ? 'YES' : 'NO'));

                if ($newq && $is_calculated) {
                    gmk_log("GMK_QUIZ_DEBUG: Entering Calculated Self-Healing for QID " . $newq->id);
                    
                    // STRATEGY: Find ALL versions of this question (siblings) and fix them ALL.
                    // This handles cases where Moodle creates a new version (ID+1) that we missed.
                    $all_versions = [];
                    $all_versions[] = $newq->id; // Always include the current one
                    
                    try {
                        // Find Question Bank Entry ID AND Category (Moodle 4.x)
                        $entry_data = $DB->get_record_sql("
                            SELECT qv.questionbankentryid, qbe.questioncategoryid 
                            FROM {question_versions} qv 
                            JOIN {question_bank_entries} qbe ON qbe.id = qv.questionbankentryid
                            WHERE qv.questionid = :qid", ['qid' => $newq->id]);
                            
                        if ($entry_data) {
                            $entry_id = $entry_data->questionbankentryid;
                            $master_category = $entry_data->questioncategoryid;
                            
                            $siblings = $DB->get_records_sql("
                                SELECT questionid 
                                FROM {question_versions} 
                                WHERE questionbankentryid = :entryid
                                ORDER BY version DESC
                                LIMIT 5", ['entryid' => $entry_id]); 
                                
                            foreach ($siblings as $sib) {
                                $all_versions[] = $sib->questionid;
                            }
                        } else {
                            $master_category = $newq->category; // Fallback
                        }
                    } catch (Exception $e) {
                        gmk_log("Error fetching siblings/category: " . $e->getMessage());
                        $master_category = $newq->category; // Fallback
                    }
                    
                    $all_versions = array_unique($all_versions);
                    gmk_log("Targeting Versions for Repair: " . implode(', ', $all_versions) . " (Category: $master_category)");

                    // LOOP THROUGH ALL VERSIONS
                    foreach ($all_versions as $target_qid) {
                        gmk_log("--- Repairing QID: $target_qid ---");
                        
                        // DIRECT DB QUERY STRATEGY
                        $expected_wildcards = [];
                        
                        // 1. Scan Answers directly from DB (Answer + Feedback)
                        $db_answers = $DB->get_records('question_answers', ['question' => $target_qid]);
                        
                        if ($db_answers) {
                            foreach ($db_answers as $ans) {
                                 // Check Answer Formula
                                 if (preg_match_all('~\{([a-zA-Z0-9_]+)\}~', $ans->answer, $matches)) {
                                     foreach ($matches[1] as $wc) $expected_wildcards[$wc] = true;
                                 }
                                 // Check Feedback (Crucial for Calculated Multi)
                                 if (isset($ans->feedback) && preg_match_all('~\{([a-zA-Z0-9_]+)\}~', $ans->feedback, $matches)) {
                                     foreach ($matches[1] as $wc) $expected_wildcards[$wc] = true;
                                 }
                            }
                        }
                        
                        // 2. Scan Question Text + General Feedback directly from DB
                        // corrected: 'category' is NOT in {question} table in Moodle 4+
                        $db_q = $DB->get_record('question', ['id' => $target_qid], 'questiontext, generalfeedback'); 
                        if ($db_q) {
                             if (isset($db_q->questiontext) && preg_match_all('~\{([a-zA-Z0-9_]+)\}~', $db_q->questiontext, $matches)) {
                                 foreach ($matches[1] as $wc) $expected_wildcards[$wc] = true;
                             }
                             if (isset($db_q->generalfeedback) && preg_match_all('~\{([a-zA-Z0-9_]+)\}~', $db_q->generalfeedback, $matches)) {
                                 foreach ($matches[1] as $wc) $expected_wildcards[$wc] = true;
                             }
                        }
                        
                        // Log detection for debugging
                        gmk_log("Detected wildcards for QID {$target_qid}: " . implode(', ', array_keys($expected_wildcards)));
    
                        foreach (array_keys($expected_wildcards) as $name) {
                             // 1. Find Definition
                             $def = $DB->get_record_sql("
                                SELECT * FROM {question_dataset_definitions} 
                                WHERE name = ? AND (category = 0 OR category = ?)
                                ORDER BY id DESC LIMIT 1
                             ", [$name, $master_category]);
                             
                             // 2. Create Definition if missing
                             if (!$def) {
                                 $def = new stdClass();
                                 $def->xmlid = '';
                                 $def->category = 0; 
                                 $def->name = $name;
                                 $def->type = 1; 
                                 $def->options = 'uniform'; 
                                 $def->itemcount = 0;
                                 $def->id = $DB->insert_record('question_dataset_definitions', $def);
                                 gmk_log("Created NEW Definition '{$name}' (ID: {$def->id})");
                             }
                             
                             // 3. Ensure Link exists
                             if (!$DB->record_exists('question_datasets', ['question' => $target_qid, 'datasetdefinition' => $def->id])) {
                                $link = new stdClass();
                                $link->question = $target_qid;
                                $link->datasetdefinition = $def->id;
                                $DB->insert_record('question_datasets', $link);
                                gmk_log("Restored Link Q {$target_qid} -> Def {$def->id}");
                             }
                             
                             // 4. Ensure Items exist
                             if ($DB->count_records('question_dataset_items', ['definition' => $def->id]) == 0) {
                                 // ... (Generation logic) ...
                                 // Simplified generation for siblings (using defaults)
                                 for ($i = 1; $i <= 10; $i++) {
                                     $val = 1.0 + (9.0 * (mt_rand() / mt_getrandmax()));
                                     $val = round($val, 1);
                                     $item = new stdClass();
                                     $item->definition = $def->id;
                                     $item->itemnumber = $i;
                                     $item->value = $val;
                                     $DB->insert_record('question_dataset_items', $item);
                                 }
                                 $DB->set_field('question_dataset_definitions', 'itemcount', 10, ['id' => $def->id]);
                                 gmk_log("Generated items for '{$name}'");
                             }
                        }
                    } // End foreach version
                    
                    // Force refresh main question instance
                    $newq = question_bank::load_question($newq->id);
                }

                // If editing (id is present), ensure the question_bank_entry is moved if category changed
                if (!empty($data->id)) {
                    // In Moodle 4.0+, the category is in question_bank_entries
                    $entryid = $DB->get_field_sql("
                        SELECT qv.questionbankentryid 
                        FROM {question_versions} qv 
                        WHERE qv.questionid = :questionid", ['questionid' => $newq->id]);
                    
                    if ($entryid) {
                        $DB->set_field('question_bank_entries', 'questioncategoryid', $question->category, ['id' => $entryid]);
                    }
                }
                
                // ADD TO QUIZ (Only if new to the quiz)
                if (empty($data->id)) {
                    // Moodle 4.0+: Check if question is already in the quiz
                    $already_in_quiz = $DB->record_exists_sql("
                        SELECT s.id 
                        FROM {quiz_slots} s
                        JOIN {question_references} qr ON qr.itemid = s.id
                        JOIN {question_bank_entries} qbe ON qbe.id = qr.questionbankentryid
                        JOIN {question_versions} qv ON qv.questionbankentryid = qbe.id
                        WHERE s.quizid = :quizid 
                        AND qv.questionid = :questionid
                        AND qr.component = 'mod_quiz'
                        AND qr.questionarea = 'slot'
                    ", ['quizid' => $quiz->id, 'questionid' => $newq->id]);

                    if (!$already_in_quiz) {
                        quiz_add_quiz_question($newq->id, $quiz, 0, $question->defaultmark);

                        // Force update sumgrades
                        quiz_update_sumgrades($quiz);
                    }
                } else {
                    // EDITING a question that is already in the quiz.
                    //
                    // Saving the question only writes defaultmark into a NEW VERSION of the question
                    // in the question bank. The points that actually count inside the quiz live in
                    // quiz_slots.maxmark, and that is also what the editor displays. Without the
                    // block below the teacher changes the points, the save succeeds, and the value
                    // shown never moves.
                    $slotrec = $DB->get_record_sql("
                        SELECT s.*
                        FROM {quiz_slots} s
                        JOIN {question_references} qr ON qr.itemid = s.id
                        JOIN {question_bank_entries} qbe ON qbe.id = qr.questionbankentryid
                        JOIN {question_versions} qv ON qv.questionbankentryid = qbe.id
                        WHERE s.quizid = :quizid
                        AND qv.questionid = :questionid
                        AND qr.component = 'mod_quiz'
                        AND qr.questionarea = 'slot'
                        ORDER BY s.slot ASC
                    ", ['quizid' => $quiz->id, 'questionid' => $newq->id], IGNORE_MULTIPLE);

                    if ($slotrec && abs((float)$question->defaultmark - (float)$slotrec->maxmark) > 1e-7) {
                        $course = $DB->get_record('course', ['id' => $quiz->course], '*', MUST_EXIST);
                        $quizobj = new quiz($quiz, $cm, $course);
                        $structure = $quizobj->get_structure();
                        $slot = $structure->get_slot_by_id($slotrec->id);

                        // Same sequence mod_quiz itself runs in edit_rest.php ('updatemaxmark').
                        // update_slot_maxmark() also pushes the new max mark into the attempts that
                        // already exist (question_engine::set_max_mark_in_attempts), and the calls
                        // after it recompute totals and the gradebook.
                        if ($structure->update_slot_maxmark($slot, (float)$question->defaultmark)) {
                            quiz_delete_previews($quiz);
                            quiz_update_sumgrades($quiz);
                            quiz_update_all_attempt_sumgrades($quiz);
                            quiz_update_all_final_grades($quiz);
                            quiz_update_grades($quiz, 0, true);
                        }
                    }
                }

                $response = ['status' => 'success', 'id' => $newq->id];

            } catch (Throwable $e) {
                // Tell the teacher what to do; technical text only goes in 'detail' for support.
                $dbg = ($e instanceof moodle_exception && !empty($e->debuginfo)) ? (string)$e->debuginfo : '';
                $detail = get_class($e) . ': ' . $e->getMessage() . ($dbg !== '' ? ' | ' . $dbg : '');
                if ($e->getCode() === 4220) {
                    $response = ['status' => 'error', 'kind' => 'validation', 'message' => $e->getMessage()];
                } else if ($e instanceof dml_write_exception && stripos($dbg, 'Incorrect string value') !== false) {
                    $response = ['status' => 'error', 'kind' => 'validation', 'message' =>
                        'La pregunta tiene un símbolo que el sistema no acepta (suele pasar con emojis o símbolos '
                        . 'copiados de Word o PDF). Bórralo o escríbelo de nuevo y vuelve a guardar.'];
                } else if ($e instanceof dml_write_exception && stripos($dbg, 'Data too long') !== false) {
                    $response = ['status' => 'error', 'kind' => 'validation', 'message' =>
                        'Uno de los textos es demasiado largo (el "Nombre identificador" admite hasta 255 caracteres). '
                        . 'Acórtalo y vuelve a guardar.'];
                } else if ($e instanceof moodle_exception && in_array($e->errorcode, ['invalidsesskey', 'requireloginerror'], true)) {
                    $response = ['status' => 'error', 'kind' => 'system', 'message' =>
                        'Tu sesión se cerró. Copia el texto de la pregunta, recarga la página, inicia sesión de nuevo y vuelve a crearla.'];
                } else if ($e instanceof required_capability_exception) {
                    $response = ['status' => 'error', 'kind' => 'system', 'message' =>
                        'Tu usuario no tiene permiso para editar este examen. Si eres el docente de la clase, avisa a coordinación o a soporte.'];
                } else {
                    $response = ['status' => 'error', 'kind' => 'system', 'message' =>
                        'No se pudo guardar la pregunta por un error del sistema; no es algo que tengas que corregir tú. '
                        . 'Copia el detalle de abajo y envíalo a soporte. La pregunta sigue en pantalla.'];
                }
                $response['detail'] = core_text::substr($detail, 0, 600);
                error_log('GMK_QUIZ_SAVE_ERROR cmid=' . ($cmid ?? 0) . ' user=' . $USER->id . ' ' . $detail);
            }
            break;

        case 'local_grupomakro_sync_quiz_grades':
            $cmid = required_param('cmid', PARAM_INT);
            try {
                require_once($CFG->dirroot . '/mod/quiz/locallib.php');
                $cm = get_coursemodule_from_id('quiz', $cmid, 0, false, MUST_EXIST);
                $quiz = $DB->get_record('quiz', array('id' => $cm->instance), '*', MUST_EXIST);
                
                // Get all slots and their questions
                $sql = "SELECT s.id as slotid, q.defaultmark
                        FROM {quiz_slots} s
                        JOIN {question_references} qr ON qr.itemid = s.id
                        JOIN {question_bank_entries} qbe ON qbe.id = qr.questionbankentryid
                        JOIN {question_versions} qv ON qv.questionbankentryid = qbe.id
                        JOIN {question} q ON q.id = qv.questionid
                        WHERE s.quizid = :quizid
                        AND qr.component = 'mod_quiz'
                        AND qr.questionarea = 'slot'
                        AND qv.version = (SELECT MAX(v.version) FROM {question_versions} v WHERE v.questionbankentryid = qbe.id)";
                
                $slots = $DB->get_records_sql($sql, ['quizid' => $quiz->id]);
                foreach ($slots as $s) {
                    $DB->set_field('quiz_slots', 'maxmark', $s->defaultmark, ['id' => $s->slotid]);
                }
                
                quiz_update_sumgrades($quiz);
                
                $response = ['status' => 'success'];
            } catch (Exception $e) {
                $response = ['status' => 'error', 'message' => $e->getMessage()];
            }
            break;

        case 'local_grupomakro_get_categories':
            try {
                $cmid = required_param('cmid', PARAM_INT);
                $cm = get_coursemodule_from_id('quiz', $cmid, 0, false, MUST_EXIST);
                $course_context = context_course::instance($cm->course);
                $system_context = context_system::instance();
                
                // Fetch categories from course and system contexts
                $sql = "SELECT id, name, parent FROM {question_categories} 
                        WHERE contextid IN (:coursecontext, :systemcontext)
                        ORDER BY name ASC";
                $categories = $DB->get_records_sql($sql, [
                    'coursecontext' => $course_context->id,
                    'systemcontext' => $system_context->id
                ]);
                
                // Add question count for each category
                foreach ($categories as $cat) {
                    $cat->questioncount = $DB->count_records('question_bank_entries', ['questioncategoryid' => $cat->id]);
                }
                
                $response = ['status' => 'success', 'categories' => array_values($categories)];
            } catch (Exception $e) {
                $response = ['status' => 'error', 'message' => $e->getMessage()];
            }
            break;

        case 'local_grupomakro_get_bank_questions':
            try {
                $categoryid = required_param('categoryid', PARAM_INT);
                
                // Moodle 4.0 Query for questions in category
                $sql = "SELECT q.id, q.name, q.questiontext, q.qtype
                        FROM {question} q
                        JOIN {question_versions} qv ON qv.questionid = q.id
                        JOIN {question_bank_entries} qbe ON qbe.id = qv.questionbankentryid
                        WHERE qbe.questioncategoryid = :categoryid
                        AND qv.version = (
                            SELECT MAX(v.version)
                            FROM {question_versions} v
                            WHERE v.questionbankentryid = qbe.id
                        )
                        AND q.parent = 0
                        ORDER BY q.name ASC";
                
                $questions = $DB->get_records_sql($sql, ['categoryid' => $categoryid]);
                
                $clean_questions = [];
                foreach ($questions as $q) {
                    $clean_questions[] = [
                        'id' => $q->id,
                        'name' => $q->name,
                        'questiontext' => strip_tags($q->questiontext),
                        'qtype' => $q->qtype
                    ];
                }
                
                $response = ['status' => 'success', 'questions' => $clean_questions];
            } catch (Exception $e) {
                $response = ['status' => 'error', 'message' => $e->getMessage()];
            }
            break;

        case 'local_grupomakro_add_bank_question':
            try {
                require_once($CFG->dirroot . '/mod/quiz/locallib.php');
                $cmid = required_param('cmid', PARAM_INT);
                $questionid = required_param('questionid', PARAM_INT);
                
                $cm = get_coursemodule_from_id('quiz', $cmid, 0, false, MUST_EXIST);
                $quiz = $DB->get_record('quiz', array('id' => $cm->instance), '*', MUST_EXIST);
                
                // Add to quiz using standard API
                quiz_add_quiz_question($questionid, $quiz);
                
                quiz_update_sumgrades($quiz);
                
                $response = ['status' => 'success'];
            } catch (Exception $e) {
                $response = ['status' => 'error', 'message' => $e->getMessage()];
            }
            break;

        case 'local_grupomakro_remove_quiz_question':
            $cmid = required_param('cmid', PARAM_INT);
            $slot = required_param('slot', PARAM_INT);
            try {
                require_once($CFG->dirroot . '/mod/quiz/locallib.php');
                $cm = get_coursemodule_from_id('quiz', $cmid, 0, false, MUST_EXIST);
                $quiz = $DB->get_record('quiz', array('id' => $cm->instance), '*', MUST_EXIST);
                $course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
                
                // Moodle 4.0+ Compatible Slot Removal: Requires a 'quiz' object wrapper
                $quizobj = new quiz($quiz, $cm, $course);
                $structure = \mod_quiz\structure::create_for_quiz($quizobj);
                $structure->remove_slot($slot);
                
                $response = ['status' => 'success'];
            } catch (Exception $e) {
                $response = ['status' => 'error', 'message' => $e->getMessage()];
            }
            break;


        case 'local_grupomakro_create_express_activity':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/teacher/create_express_activity.php');
            $classid = required_param('classid', PARAM_INT);
            $type = required_param('type', PARAM_ALPHA);
            $name = required_param('name', PARAM_TEXT);
            $intro = optional_param('intro', '', PARAM_RAW);
            $duedate = optional_param('duedate', 0, PARAM_INT);
            $allowsubmissionsfromdate = optional_param('allowsubmissionsfromdate', 0, PARAM_INT);
            $save_as_template = optional_param('save_as_template', false, PARAM_BOOL);
            $gradecat = optional_param('gradecat', 0, PARAM_INT);
            $guest = optional_param('guest', false, PARAM_BOOL);
            $timeopen = optional_param('timeopen', 0, PARAM_INT);
            $timeclose = optional_param('timeclose', 0, PARAM_INT);
            $timelimit = optional_param('timelimit', 0, PARAM_INT);
            $attempts = optional_param('attempts', 1, PARAM_INT);
            $grademethod = optional_param('grademethod', 1, PARAM_INT);
            $forumtopic = optional_param('forumtopic', '', PARAM_TEXT);
            $forummessage = optional_param('forummessage', '', PARAM_RAW);
            $forumcreateinitial = optional_param('forumcreateinitial', true, PARAM_BOOL);
            // Calificacion grupal (introducida en 20261001057). El frontend
            // del wizard envia estos 3 campos cuando el switch esta
            // prendido. El WS los recibe como opcionales (default = no
            // persistir flag) para no romper compatibilidad con otros
            // call sites que no los envian.
            $enableGroupGrading = optional_param('enableGroupGrading', 0, PARAM_INT);
            $groupMode = optional_param('groupMode', 'open', PARAM_TEXT);
            $groupMaxmembers = optional_param('groupMaxmembers', 5, PARAM_INT);

            // Normalize tags  may arrive as string (FormData/JSON) or array (JSON flattened)
            $raw_tags = isset($_POST['tags']) ? $_POST['tags'] : '';
            $tagList = gmk_ajax_extract_tags_from_request($raw_tags);
            // Preserve all provided tags. Previous behaviour kept only
            // [reset($tagList)], which silently dropped multi-lesson
            // associations on save.

            try {
                $result = \local_grupomakro_core\external\teacher\create_express_activity::execute(
                    $classid,
                    $type,
                    $name,
                    $intro,
                    $duedate,
                    $allowsubmissionsfromdate,
                    $save_as_template,
                    [],
                    $gradecat,
                    $guest,
                    $timeopen,
                    $timeclose,
                    $timelimit,
                    $attempts,
                    $grademethod,
                    $forumtopic,
                    $forummessage,
                    $forumcreateinitial,
                    // Parametros de calificacion grupal (20261001057). Si
                    // el frontend los envia, el WS persiste el flag.
                    (int)$enableGroupGrading,
                    (string)$groupMode,
                    (int)$groupMaxmembers
                );

                // Propagate nested backend errors instead of reporting false success.
                if (!is_array($result) || ($result['status'] ?? 'error') !== 'success' || empty($result['cmid'])) {
                    $response = [
                        'status' => 'error',
                        'message' => is_array($result) ? ($result['message'] ?? 'No se pudo crear la actividad.') : 'Respuesta invalida al crear actividad.',
                        'data' => $result
                    ];
                    break;
                }

                // Apply tags from ajax.php directly (avoids validate_parameters type issues)
                if (!empty($result['cmid']) && !empty($tagList)) {
                    $new_cm_tags = get_coursemodule_from_id('', (int)$result['cmid'], 0, false, MUST_EXIST);
                    $new_ctx_tags = context_module::instance($new_cm_tags->id);
                    gmk_safe_set_item_tags($new_cm_tags->id, $new_ctx_tags, $tagList);
                }

                // Handle file attachments for supported module types
                $modname_create = ($type === 'assignment') ? 'assign' : $type;
                $fileinfo_new = gmk_get_module_fileinfo($modname_create);
                if ($fileinfo_new && !empty($result['cmid'])) {
                    $new_cmid = (int)$result['cmid'];
                    $new_cm = get_coursemodule_from_id('', $new_cmid, 0, false, MUST_EXIST);
                    $new_ctx = context_module::instance($new_cm->id);
                    $fs_new = get_file_storage();
                    $fi_comp = $fileinfo_new['component'];
                    $fi_area = $fileinfo_new['filearea'];
                    $fi_item = $fileinfo_new['itemid'];

                    // Draft-based uploads (new flow via local_grupomakro_upload_draft_file)
                    $raw_drafts = isset($_POST['draftitemids']) ? $_POST['draftitemids'] : '';
                    $draftitemids_create = [];
                    if (is_array($raw_drafts)) {
                        $draftitemids_create = array_map('intval', $raw_drafts);
                    } elseif (!empty($raw_drafts)) {
                        $draftitemids_create = array_map('intval', explode(',', (string)$raw_drafts));
                    }
                    if (!empty($draftitemids_create)) {
                        $usercontext_create = context_user::instance($USER->id);
                        foreach ($draftitemids_create as $draftid) {
                            if (!$draftid) continue;
                            $draft_files = $fs_new->get_area_files($usercontext_create->id, 'user', 'draft', $draftid, 'id', false);
                            foreach ($draft_files as $draft_file) {
                                $fname = gmk_ajax_make_unique_filename(
                                    $fs_new,
                                    (int)$new_ctx->id,
                                    (string)$fi_comp,
                                    (string)$fi_area,
                                    (int)$fi_item,
                                    '/',
                                    (string)$draft_file->get_filename()
                                );
                                $fs_new->create_file_from_storedfile([
                                    'contextid' => $new_ctx->id,
                                    'component' => $fi_comp,
                                    'filearea'  => $fi_area,
                                    'itemid'    => $fi_item,
                                    'filepath'  => '/',
                                    'filename'  => $fname,
                                    'userid'    => $USER->id,
                                ], $draft_file);
                                $draft_file->delete();
                            }
                        }
                    }

                    // Fallback: direct $_FILES upload (legacy/compatibility)
                    foreach ($_FILES as $fkey => $finfo) {
                        if (strpos($fkey, 'resource_file_') !== 0) continue;
                        if ($finfo['error'] !== UPLOAD_ERR_OK) continue;
                        $fname = gmk_ajax_make_unique_filename(
                            $fs_new,
                            (int)$new_ctx->id,
                            (string)$fi_comp,
                            (string)$fi_area,
                            (int)$fi_item,
                            '/',
                            (string)$finfo['name']
                        );
                        $fs_new->create_file_from_pathname([
                            'contextid' => $new_ctx->id,
                            'component' => $fi_comp,
                            'filearea'  => $fi_area,
                            'itemid'    => $fi_item,
                            'filepath'  => '/',
                            'filename'  => $fname,
                            'userid'    => $USER->id,
                        ], $finfo['tmp_name']);
                    }

                    $cols_new = $DB->get_columns($new_cm->modname);
                    if (isset($cols_new['revision'])) {
                        $DB->set_field($new_cm->modname, 'revision', time(), ['id' => $new_cm->instance]);
                    }
                }

                $response = ['status' => 'success', 'data' => $result];
            } catch (\Throwable $e) {
                 $response = ['status' => 'error', 'message' => $e->getMessage()];
            }
            break;

        case 'local_grupomakro_get_attendance_sessions':
             require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/teacher/attendance_manager.php');
             $classid = required_param('classid', PARAM_INT);
             try {
                $response = \local_grupomakro_core\external\teacher\attendance_manager::get_sessions($classid);
             } catch (Exception $e) {
                $response = ['status' => 'error', 'message' => $e->getMessage()];
             }
             break;

        case 'local_grupomakro_get_class_attendance_matrix':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/teacher/attendance_manager.php');
            require_once($CFG->dirroot . '/local/grupomakro_core/pages/absence_helpers.php');
            $classid = required_param('classid', PARAM_INT);
            try {
                $class = $DB->get_record('gmk_class', ['id' => $classid], '*', MUST_EXIST);

                // Resolve attendance module via existing manager (handles all fallback strategies).
                $sess_payload = \local_grupomakro_core\external\teacher\attendance_manager::get_sessions($classid);
                $attendanceid = (int)($sess_payload['attendance_id'] ?? 0);

                if (!$attendanceid) {
                    $response = ['status' => 'error', 'message' => 'No se encontró módulo de asistencia para esta clase.'];
                    break;
                }

                // All session IDs (past + future) within the class window.
                $all_session_ids = absd_get_class_all_session_ids($class);
                if (empty($all_session_ids)) {
                    $response = ['status' => 'success', 'sessions' => [], 'students' => [], 'statuses' => [], 'matrix' => [], 'taken_count' => 0, 'total_count' => 0];
                    break;
                }

                // Taken session IDs (has logs or lasttaken > 0).
                $taken_session_ids = absd_get_taken_session_ids($all_session_ids);
                $taken_set = array_flip($taken_session_ids);
                $now_ts = time();

                // Full session rows ordered by date.
                $session_rows = $DB->get_records_list('attendance_sessions', 'id', $all_session_ids, 'sessdate ASC');
                $sessions_out = [];
                foreach ($session_rows as $sr) {
                    $sid = (int)$sr->id;
                    $sessdate = (int)$sr->sessdate;
                    $duration = (int)$sr->duration;
                    $end_ts = $sessdate + $duration;
                    $is_taken = isset($taken_set[$sid]);
                    $is_future = ($sessdate > $now_ts);
                    $sessions_out[] = [
                        'id'          => $sid,
                        'sessdate'    => $sessdate,
                        'date'        => userdate($sessdate, get_string('strftimedate', 'langconfig')),
                        'dateshort'   => date('d/m', $sessdate),
                        'time'        => ($duration > 0)
                                          ? date('H:i', $sessdate) . ' - ' . date('H:i', $end_ts)
                                          : date('H:i', $sessdate),
                        'description' => (string)($sr->description ?? ''),
                        'taken'       => $is_taken,
                        'future'      => $is_future,
                        'is_revalida' => isset($sr->is_revalida) ? (int)$sr->is_revalida : 0,
                    ];
                }

                // Enrolled students ordered by lastname.
                $userids = absd_get_class_enrolled_userids($classid);
                $students_out = [];
                if (!empty($userids)) {
                    $user_rows = $DB->get_records_list('user', 'id', $userids, 'lastname ASC', 'id,firstname,lastname,email');
                    foreach ($user_rows as $ur) {
                        $students_out[] = [
                            'id'       => (int)$ur->id,
                            'fullname' => trim($ur->firstname . ' ' . $ur->lastname),
                            'email'    => (string)$ur->email,
                        ];
                    }
                }

                // Attendance statuses for this module.
                $status_rows = $DB->get_records('attendance_statuses', ['attendanceid' => $attendanceid, 'deleted' => 0], 'grade DESC', 'id,acronym,description,grade');
                $statuses_out = [];
                foreach ($status_rows as $st) {
                    $statuses_out[] = [
                        'id'          => (int)$st->id,
                        'acronym'     => (string)$st->acronym,
                        'description' => (string)$st->description,
                        'grade'       => (float)$st->grade,
                    ];
                }

                // Matrix: [studentid][sessionid] = {acronym, description, grade}.
                $matrix_out = new stdClass();
                if (!empty($userids) && !empty($all_session_ids)) {
                    list($sessinsql, $sessparams) = $DB->get_in_or_equal($all_session_ids, SQL_PARAMS_NAMED, 'mxs');
                    list($uinsql, $uinparams)     = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'mxu');
                    $mx_params = array_merge($sessparams, $uinparams);

                    $mx_sql = "SELECT l.studentid, l.sessionid,
                                      COALESCE(ast.acronym, '-') AS acronym,
                                      COALESCE(ast.description, 'Sin registrar') AS description,
                                      COALESCE(ast.grade, 0) AS grade,
                                      COALESCE(l.takenby, 0) AS takenby
                                 FROM {attendance_log} l
                                 JOIN (
                                       SELECT studentid, sessionid, MAX(id) AS maxid
                                         FROM {attendance_log}
                                        WHERE sessionid $sessinsql
                                          AND studentid $uinsql
                                     GROUP BY studentid, sessionid
                                     ) ll ON ll.maxid = l.id
                            LEFT JOIN {attendance_statuses} ast ON ast.id = l.statusid";

                    $mx_rs = $DB->get_recordset_sql($mx_sql, $mx_params);
                    foreach ($mx_rs as $mx_row) {
                        $uid_key = (string)(int)$mx_row->studentid;
                        $sid_key = (string)(int)$mx_row->sessionid;
                        if (!isset($matrix_out->$uid_key)) {
                            $matrix_out->$uid_key = new stdClass();
                        }
                        $matrix_out->$uid_key->$sid_key = [
                            'acronym'     => (string)$mx_row->acronym,
                            'description' => (string)$mx_row->description,
                            'grade'       => (float)$mx_row->grade,
                            // Who recorded it: the grid only offers "deshacer" on
                            // marks made by the teacher looking at it.
                            'takenby'     => (int)$mx_row->takenby,
                            'mine'        => ((int)$mx_row->takenby === (int)$USER->id),
                        ];
                    }
                    $mx_rs->close();

                    // Scans refused for mora: the cell shows the absence as an
                    // attempt to mark while in arrears.
                    foreach (absd_get_mora_attempts($all_session_ids, $userids) as $mo_uid => $mo_sessions) {
                        $uid_key = (string)(int)$mo_uid;
                        if (!isset($matrix_out->$uid_key)) {
                            $matrix_out->$uid_key = new stdClass();
                        }
                        foreach ($mo_sessions as $mo_sid => $mo) {
                            $sid_key = (string)(int)$mo_sid;
                            if (!isset($matrix_out->$uid_key->$sid_key)) {
                                $matrix_out->$uid_key->$sid_key = [
                                    'acronym' => '–', 'description' => 'Sin registrar', 'grade' => 0.0,
                                    'takenby' => 0, 'mine' => false,
                                ];
                            }
                            $matrix_out->{$uid_key}->{$sid_key}['mora_at'] = userdate($mo['first'], '%H:%M');
                            $matrix_out->{$uid_key}->{$sid_key}['mora_count'] = $mo['count'];
                        }
                    }
                }

                // Statuses the teacher may actually set (everything but presence).
                require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/teacher_attendance.php');
                $selectable_out = [];
                foreach (\local_grupomakro_core\local\teacher_attendance::selectable_statuses($attendanceid) as $st) {
                    $selectable_out[] = [
                        'id'          => (int)$st->id,
                        'acronym'     => (string)$st->acronym,
                        'description' => (string)$st->description,
                        'grade'       => (float)$st->grade,
                    ];
                }
                $canmark = false;
                if (!empty($class->attendancemoduleid)) {
                    try {
                        $canmark = has_capability('mod/attendance:takeattendances',
                            context_module::instance((int)$class->attendancemoduleid));
                    } catch (Throwable $ignored) {
                        $canmark = false;
                    }
                }

                $response = [
                    'status'      => 'success',
                    'sessions'    => $sessions_out,
                    'students'    => $students_out,
                    'statuses'    => $statuses_out,
                    'selectable'  => $selectable_out,
                    'can_mark'    => $canmark,
                    'matrix'      => $matrix_out,
                    'taken_count' => count($taken_session_ids),
                    'total_count' => count($all_session_ids),
                ];
            } catch (Exception $e) {
                $response = ['status' => 'error', 'message' => $e->getMessage()];
            }
            break;

        case 'local_grupomakro_get_session_qr':
             require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/teacher/attendance_manager.php');
             $sessionid = required_param('sessionid', PARAM_INT);
             try {
                $response = \local_grupomakro_core\external\teacher\attendance_manager::get_qr($sessionid);
             } catch (Exception $e) {
                $response = ['status' => 'error', 'message' => $e->getMessage()];
             }
             break;

        case 'local_grupomakro_teacher_mark_attendance':
            // Teacher marks a student ABSENT or LATE in one session. Marking
            // present is rejected by teacher_attendance::mark() — presence only
            // comes from the QR scan or the BBB presence poll.
            require_sesskey();
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/teacher_attendance.php');
            try {
                $result = \local_grupomakro_core\local\teacher_attendance::mark(
                    required_param('classid', PARAM_INT),
                    required_param('sessionid', PARAM_INT),
                    required_param('studentid', PARAM_INT),
                    required_param('statusid', PARAM_INT),
                    trim((string)optional_param('remarks', '', PARAM_TEXT))
                );
                $response = ['status' => 'success', 'data' => $result];
            } catch (Throwable $e) {
                $response = ['status' => 'error', 'message' => $e->getMessage()];
            }
            break;

        case 'local_grupomakro_teacher_undo_attendance':
            // Reverts a mark the same teacher made, restoring the previous state
            // (including "present" or "no record"). It is a restoration, never a
            // new grant, so the no-marking-present rule stays intact.
            require_sesskey();
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/teacher_attendance.php');
            try {
                $result = \local_grupomakro_core\local\teacher_attendance::undo(
                    required_param('classid', PARAM_INT),
                    required_param('sessionid', PARAM_INT),
                    required_param('studentid', PARAM_INT)
                );
                $response = ['status' => 'success', 'data' => $result];
            } catch (Throwable $e) {
                $response = ['status' => 'error', 'message' => $e->getMessage()];
            }
            break;

        case 'local_grupomakro_toggle_session_revalida':
            // Flip the is_revalida flag on a single attendance_session row.
            // Requires 'mod/attendance:takeattendances' on the activity's course
            // (note the trailing 's' — the typo would silently fail for everyone).
            $rvSessionId   = required_param('sessionid', PARAM_INT);
            $rvDesired     = (int)required_param('value', PARAM_INT);
            try {
                $rvSession = $DB->get_record('attendance_sessions',
                    ['id' => $rvSessionId], 'id, attendanceid, sessdate, is_revalida', MUST_EXIST);
                $rvAtt = $DB->get_record('attendance',
                    ['id' => (int)$rvSession->attendanceid], 'id, course', MUST_EXIST);
                $rvCmid = $DB->get_field('course_modules', 'id',
                    ['module' => (int)$DB->get_field('modules', 'id', ['name' => 'attendance']),
                     'instance' => (int)$rvSession->attendanceid]);
                if (empty($rvCmid)) {
                    throw new moodle_exception('Attendance course_module not found.');
                }
                $rvCtx = context_module::instance($rvCmid);
                require_capability('mod/attendance:takeattendances', $rvCtx);
                $rvDesired = ($rvDesired === 1) ? 1 : 0;
                $rvNow = time();
                $DB->set_field('attendance_sessions', 'is_revalida', $rvDesired,
                    ['id' => $rvSessionId]);
                $DB->set_field('attendance_sessions', 'timemodified', $rvNow,
                    ['id' => $rvSessionId]);
                // Force Moodle to recompute the course total next time grades
                // are viewed, otherwise the cached course total keeps the old
                // attendance% in place.
                $DB->set_field('grade_items', 'needsupdate', 1,
                    ['courseid' => (int)$rvAtt->course, 'itemmodule' => 'attendance',
                     'iteminstance' => (int)$rvSession->attendanceid]);
                $response = [
                    'status'       => 'success',
                    'sessionid'    => $rvSessionId,
                    'currentValue' => $rvDesired,
                    'previousValue'=> (int)$rvSession->is_revalida,
                    'is_revalida'  => $rvDesired === 1,
                ];
            } catch (Throwable $rvE) {
                $response = ['status' => 'error', 'message' => $rvE->getMessage()];
            }
            break;

        case 'local_grupomakro_get_bbb_join_url':
            $cmid = optional_param('cmid', 0, PARAM_INT);
            $classid = optional_param('classid', 0, PARAM_INT);
            $sessionid = optional_param('sessionid', 0, PARAM_INT);
            $debug = [];
            $resolvedrelationid = 0;
            $resolvedrelationbbbid = 0;
            $resolvedrelationbbbcmid = 0;
            try {
                // Fallback resolver when frontend has no bbb_cmid for the session.
                if ($cmid <= 0 && $classid > 0 && $sessionid > 0) {
                    $debug[] = 'resolve_start classid=' . (int)$classid . ' sessionid=' . (int)$sessionid;
                    $rel = $DB->get_record_sql(
                        "SELECT id, bbbmoduleid, bbbid
                           FROM {gmk_bbb_attendance_relation}
                          WHERE classid = :classid
                            AND attendancesessionid = :sessionid
                       ORDER BY id DESC",
                        ['classid' => (int)$classid, 'sessionid' => (int)$sessionid],
                        IGNORE_MULTIPLE
                    );

                    if ($rel) {
                        $resolvedrelationid = (int)$rel->id;
                        $resolvedrelationbbbid = (int)($rel->bbbid ?? 0);
                        $resolvedrelationbbbcmid = (int)($rel->bbbmoduleid ?? 0);
                        $debug[] = 'relation_id=' . (int)$rel->id;
                        if (!empty($rel->bbbmoduleid)) {
                            $cand = (int)$rel->bbbmoduleid;
                            $cmrow = $DB->get_record_sql(
                                "SELECT cm.id, m.name AS modulename
                                   FROM {course_modules} cm
                                   JOIN {modules} m ON m.id = cm.module
                                  WHERE cm.id = :cmid",
                                ['cmid' => $cand],
                                IGNORE_MISSING
                            );
                            if ($cmrow && $cmrow->modulename === 'bigbluebuttonbn') {
                                $cmid = $cand;
                                $debug[] = 'resolved_by_relation_bbbmoduleid=' . $cmid;
                            } else {
                                $debug[] = 'relation_bbbmoduleid_invalid=' . $cand;
                            }
                        }
                        if ($cmid <= 0 && !empty($rel->bbbid)) {
                            $bbbid = (int)$rel->bbbid;
                            $cmrow = $DB->get_record_sql(
                                "SELECT cm.id
                                   FROM {course_modules} cm
                                   JOIN {modules} m ON m.id = cm.module
                                  WHERE m.name = 'bigbluebuttonbn'
                                    AND cm.instance = :instanceid
                               ORDER BY cm.id DESC",
                                ['instanceid' => $bbbid],
                                IGNORE_MULTIPLE
                            );
                            if ($cmrow) {
                                $cmid = (int)$cmrow->id;
                                $debug[] = 'resolved_by_relation_bbbid=' . $cmid;
                            } else {
                                $debug[] = 'relation_bbbid_not_found=' . $bbbid;
                            }
                        }
                    } else {
                        $debug[] = 'relation_not_found';
                    }

                    // Last fallback: use class.bbbmoduleids and closest event time.
                    if ($cmid <= 0) {
                        $classrow = $DB->get_record('gmk_class', ['id' => (int)$classid], 'id, corecourseid, bbbmoduleids', IGNORE_MISSING);
                        if ($classrow && !empty($classrow->bbbmoduleids)) {
                            $candcmids = [];
                            foreach (explode(',', (string)$classrow->bbbmoduleids) as $raw) {
                                $id = (int)trim((string)$raw);
                                if ($id > 0) {
                                    $candcmids[$id] = $id;
                                }
                            }
                            if (!empty($candcmids)) {
                                list($cminsql, $cmparams) = $DB->get_in_or_equal(array_values($candcmids), SQL_PARAMS_NAMED, 'cmidres');
                                $cmrows = $DB->get_records_sql(
                                    "SELECT cm.id, cm.instance, m.name AS modulename
                                       FROM {course_modules} cm
                                       JOIN {modules} m ON m.id = cm.module
                                      WHERE cm.id $cminsql",
                                    $cmparams
                                );
                                $valid = [];
                                foreach ($cmrows as $row) {
                                    if ($row->modulename === 'bigbluebuttonbn') {
                                        $valid[(int)$row->id] = (int)$row->instance;
                                    }
                                }
                                if (count($valid) === 1) {
                                    $cmid = (int)array_key_first($valid);
                                    $debug[] = 'resolved_by_class_single=' . $cmid;
                                } else if (count($valid) > 1) {
                                    $session = $DB->get_record('attendance_sessions', ['id' => (int)$sessionid], 'id, sessdate', IGNORE_MISSING);
                                    $target = (int)($session->sessdate ?? 0);
                                    if ($target > 0) {
                                        $instmap = [];
                                        foreach ($valid as $vcmid => $instanceid) {
                                            if ($instanceid > 0) {
                                                $instmap[(int)$instanceid] = (int)$vcmid;
                                            }
                                        }
                                        if (!empty($instmap)) {
                                            list($insql, $inparams) = $DB->get_in_or_equal(array_keys($instmap), SQL_PARAMS_NAMED, 'instres');
                                            $evrows = $DB->get_records_sql(
                                                "SELECT id, instance, timestart
                                                   FROM {event}
                                                  WHERE modulename = 'bigbluebuttonbn'
                                                    AND instance $insql
                                               ORDER BY timestart ASC",
                                                $inparams
                                            );
                                            $bestcmid = 0;
                                            $bestdiff = PHP_INT_MAX;
                                            foreach ($evrows as $ev) {
                                                $instanceid = (int)$ev->instance;
                                                if (!isset($instmap[$instanceid])) {
                                                    continue;
                                                }
                                                $diff = abs((int)$ev->timestart - $target);
                                                if ($diff < $bestdiff) {
                                                    $bestdiff = $diff;
                                                    $bestcmid = (int)$instmap[$instanceid];
                                                }
                                            }
                                            if ($bestcmid > 0) {
                                                $cmid = $bestcmid;
                                                $debug[] = 'resolved_by_class_event_match=' . $cmid . ' diff=' . $bestdiff;
                                            }
                                        }
                                    }
                                    if ($cmid <= 0) {
                                        $cmid = (int)array_key_first($valid);
                                        $debug[] = 'resolved_by_class_first=' . $cmid;
                                    }
                                }
                            }
                        }
                    }
                }

                if ($cmid <= 0) {
                    $response = [
                        'status' => 'error',
                        'message' => 'No BBB module linked to this session.',
                        'debug' => $debug
                    ];
                    break;
                }

                $cmcolumns = $DB->get_columns('course_modules');
                $hasdeletion = isset($cmcolumns['deletioninprogress']);
                $deletionselect = $hasdeletion ? ', cm.deletioninprogress AS deletioninprogress' : ', 0 AS deletioninprogress';
                $cm = $DB->get_record_sql(
                    "SELECT cm.id, cm.instance, m.name AS modulename{$deletionselect}
                       FROM {course_modules} cm
                       JOIN {modules} m ON m.id = cm.module
                      WHERE cm.id = :cmid",
                    ['cmid' => (int)$cmid],
                    IGNORE_MISSING
                );
                if (!$cm || $cm->modulename !== 'bigbluebuttonbn') {
                    $response = [
                        'status' => 'error',
                        'message' => 'Invalid BBB module reference.',
                        'debug' => array_merge($debug, ['cmid=' . (int)$cmid])
                    ];
                    break;
                }
                if (!empty($cm->deletioninprogress)) {
                    $response = [
                        'status' => 'error',
                        'message' => 'BBB module is being deleted.',
                        'debug' => array_merge($debug, ['cmid=' . (int)$cmid, 'deletioninprogress=1'])
                    ];
                    break;
                }

                // Persist repaired relation mapping when we resolved by session context.
                if ($resolvedrelationid > 0 && $sessionid > 0) {
                    $needsupdate = ((int)$resolvedrelationbbbcmid !== (int)$cmid);
                    if (!$needsupdate || $resolvedrelationbbbid <= 0) {
                        $instancerow = $DB->get_record('course_modules', ['id' => (int)$cmid], 'instance', IGNORE_MISSING);
                        $resolvedinstance = $instancerow ? (int)$instancerow->instance : 0;
                        if ($resolvedrelationbbbid <= 0 && $resolvedinstance > 0) {
                            $needsupdate = true;
                        }
                    }
                    if ($needsupdate) {
                        $instancerow = $DB->get_record('course_modules', ['id' => (int)$cmid], 'instance', IGNORE_MISSING);
                        $resolvedinstance = $instancerow ? (int)$instancerow->instance : 0;
                        $row = new stdClass();
                        $row->id = (int)$resolvedrelationid;
                        $row->bbbmoduleid = (int)$cmid;
                        if ($resolvedinstance > 0) {
                            $row->bbbid = (int)$resolvedinstance;
                        }
                        $row->timemodified = time();
                        $DB->update_record('gmk_bbb_attendance_relation', $row);
                        $debug[] = 'relation_updated id=' . (int)$resolvedrelationid . ' bbbmoduleid=' . (int)$cmid
                            . ($resolvedinstance > 0 ? (' bbbid=' . (int)$resolvedinstance) : '');
                    }
                } else if ($classid > 0 && $sessionid > 0) {
                    $existsrelation = $DB->record_exists('gmk_bbb_attendance_relation', [
                        'classid' => (int)$classid,
                        'attendancesessionid' => (int)$sessionid
                    ]);
                    if (!$existsrelation) {
                        $classforrel = $DB->get_record('gmk_class', ['id' => (int)$classid], 'id, attendancemoduleid, coursesectionid', IGNORE_MISSING);
                        $sessionforrel = $DB->get_record('attendance_sessions', ['id' => (int)$sessionid], 'id, attendanceid', IGNORE_MISSING);
                        $instancerow = $DB->get_record('course_modules', ['id' => (int)$cmid], 'instance', IGNORE_MISSING);
                        $newrel = new stdClass();
                        $newrel->classid = (int)$classid;
                        $newrel->attendancesessionid = (int)$sessionid;
                        $newrel->bbbmoduleid = (int)$cmid;
                        $newrel->bbbid = $instancerow ? (int)$instancerow->instance : 0;
                        $newrel->attendanceid = $sessionforrel ? (int)$sessionforrel->attendanceid : 0;
                        $newrel->attendancemoduleid = $classforrel ? (int)$classforrel->attendancemoduleid : 0;
                        $newrel->sectionid = $classforrel ? (int)$classforrel->coursesectionid : 0;
                        $newrel->usermodified = (int)$USER->id;
                        $newrel->timecreated = time();
                        $newrel->timemodified = time();
                        $newid = $DB->insert_record('gmk_bbb_attendance_relation', $newrel);
                        $debug[] = 'relation_inserted id=' . (int)$newid . ' bbbmoduleid=' . (int)$cmid;
                    }
                }

                try {
                    $result = \mod_bigbluebuttonbn\external\get_join_url::execute((int)$cmid);
                    $joinurl = trim((string)($result['join_url'] ?? ''));
                    $warnings = (isset($result['warnings']) && is_array($result['warnings'])) ? $result['warnings'] : [];
                    if ($joinurl !== '') {
                        $response = [
                            'status' => 'success',
                            'join_url' => $joinurl,
                            'source' => 'ws_join_url',
                            'debug' => $debug
                        ];
                    } else {
                        $warningtext = '';
                        if (!empty($warnings[0]['message'])) {
                            $warningtext = (string)$warnings[0]['message'];
                        } else if (!empty($warnings[0]['warningcode'])) {
                            $warningtext = (string)$warnings[0]['warningcode'];
                        }
                        $message = 'Join URL empty from BBB service.';
                        if ($warningtext !== '') {
                            $message .= ' ' . $warningtext;
                        }
                        $response = [
                            'status' => 'error',
                            'source' => 'ws_join_url_empty',
                            'message' => $message,
                            'warnings' => $warnings,
                            'debug' => $debug
                        ];
                    }
                } catch (\Throwable $t) {
                    $response = [
                        'status' => 'error',
                        'source' => 'ws_join_url_exception',
                        'message' => 'BBB join service failed. ' . $t->getMessage(),
                        'debug' => $debug
                    ];
                }
            } catch (\Throwable $e) {
                $response = ['status' => 'error', 'message' => $e->getMessage(), 'debug' => $debug];
            }
            break;

        case 'get_sync_log':
            $logFile = make_temp_directory('grupomakro') . '/sync_progress.log';
            if (file_exists($logFile)) {
                $response['status'] = 'success';
                $response['log'] = file_get_contents($logFile);
                $response['message'] = 'Log retrieved.';
            } else {
                $response['status'] = 'success';
                $response['log'] = 'No hay logs disponibles.';
            }
            break;

        case 'local_grupomakro_get_course_grade_categories':
            $classid = required_param('classid', PARAM_INT);
            $class = $DB->get_record('gmk_class', ['id' => $classid]);
            if (!$class) throw new Exception("Clase no encontrada.");
            
            require_once($CFG->libdir . '/gradelib.php');
            $categories = \grade_category::fetch_all(['courseid' => $class->corecourseid]);
            
            $formatted_cats = [];
            foreach ($categories as $cat) {
                 // Skip course total category itself if desired, or keep all
                 $formatted_cats[] = [
                     'id' => $cat->id,
                     'name' => $cat->get_name(),
                     'fullname' => $cat->get_formatted_name()
                 ];
            }
            // Sort by name
            usort($formatted_cats, function($a, $b) {
                return strcmp($a['fullname'], $b['fullname']);
            });

            $response = [
                'status' => 'success',
                'categories' => $formatted_cats
            ];
            break;

        case 'local_grupomakro_get_course_tags':
            $classid = required_param('classid', PARAM_INT);
            $class = $DB->get_record('gmk_class', ['id' => $classid]);
            if (!$class) throw new Exception("Clase no encontrada.");
            
            $tags = gmk_get_course_tags($class->corecourseid);
            $response = [
                'status' => 'success',
                'tags' => $tags
            ];
            break;

        case 'local_grupomakro_get_activity_details':
            $cmid = required_param('cmid', PARAM_INT);
            $cm = get_coursemodule_from_id('', $cmid, 0, false, MUST_EXIST);
            
            // Set context
            $context = context_module::instance($cm->id);
            $PAGE->set_context($context);

            $module_instance = $DB->get_record($cm->modname, ['id' => $cm->instance], '*', MUST_EXIST);
            
            $tags = core_tag_tag::get_item_tags('core', 'course_modules', $cm->id);
            $tagNames = array_map(function($t) { return $t->rawname; }, $tags);

            // Determine intro/description field (usually 'intro')
            $intro = isset($module_instance->intro) ? $module_instance->intro : '';
            
            $cm_vis = $DB->get_record('course_modules', ['id' => $cm->id], 'id,visible,visibleold', MUST_EXIST);
            $activity_data = [
                'id' => $cm->id,
                'name' => $cm->name,
                'modname' => $cm->modname,
                'intro' => $intro,
                'visible' => (bool)$cm_vis->visible,
                'visibleold' => (bool)$cm_vis->visibleold,
                'tags' => array_values($tagNames),
                'duedate' => isset($module_instance->duedate) ? (int)$module_instance->duedate : 0,
                'allowsubmissionsfromdate' => isset($module_instance->allowsubmissionsfromdate) ? (int)$module_instance->allowsubmissionsfromdate : 0,
                'timeopen' => isset($module_instance->timeopen) ? (int)$module_instance->timeopen : 0,
                'timeclose' => isset($module_instance->timeclose) ? (int)$module_instance->timeclose : 0,
                'attempts' => isset($module_instance->attempts) ? (int)$module_instance->attempts : 0,
                'files' => [],
            ];

            // Calificacion grupal (20261001080). El wizard re-monta en
            // modo edicion cuando creas con enableGroupGrading=1, y
            // para que el <activity-groups-panel> dentro del card se
            // renderice necesita ver enableGroupGrading=1 desde el
            // momento del re-mount (data() se reinicializa). Si el
            // endpoint no devuelve los flags, el formData empieza en
            // false y el panel no aparece.
            $gradingflag = gmk_get_activity_grading_flag($cmid);
            $activity_data['enableGroupGrading'] = $gradingflag
                && (int)$gradingflag->enabled === 1;
            $activity_data['groupMode'] = $gradingflag
                ? (string)$gradingflag->mode : 'open';
            $activity_data['groupMaxmembers'] = $gradingflag
                ? (int)$gradingflag->maxmembers : 5;

            // Include attached files for supported module types
            $fileinfo_detail = gmk_get_module_fileinfo($cm->modname);
            if ($fileinfo_detail) {
                $fs_detail = get_file_storage();
                $res_files = $fs_detail->get_area_files(
                    $context->id,
                    $fileinfo_detail['component'],
                    $fileinfo_detail['filearea'],
                    $fileinfo_detail['itemid'],
                    'filename',
                    false
                );
                foreach ($res_files as $rf) {
                    $activity_data['files'][] = [
                        'filename' => $rf->get_filename(),
                        'url'      => moodle_url::make_pluginfile_url(
                            $context->id,
                            $fileinfo_detail['component'],
                            $fileinfo_detail['filearea'],
                            $fileinfo_detail['itemid'],
                            '/',
                            $rf->get_filename()
                        )->out(false),
                        'filesize' => $rf->get_filesize(),
                        'mimetype' => $rf->get_mimetype(),
                    ];
                }
            }

            $response = ['status' => 'success', 'activity' => $activity_data];
            break;

        case 'local_grupomakro_get_guest_meetings':
            require_capability('local/grupomakro_core:manage_meetings', context_system::instance());
            
            // Get all BBB activities with guest=1
            // We assume they are in site context (course 1) usually, but we can list all.
            // Joining course_modules to ensure they exist and get cmid
            // Get all BBB activities in Site Course (ID 1) as proxy for "Guest Meetings"
            // Since guest column is missing, we assume Admin created meetings are on Front Page
            $sql = "SELECT b.id, b.name, b.intro, b.timecreated, cm.id as cmid
                    FROM {bigbluebuttonbn} b
                    JOIN {course_modules} cm ON cm.instance = b.id
                    JOIN {modules} m ON m.id = cm.module
                    WHERE m.name = 'bigbluebuttonbn'
                    AND b.course = 1
                    ORDER BY b.timecreated DESC";
            
            $meetings = $DB->get_records_sql($sql);
            $result = [];
            foreach ($meetings as $m) {
                // Construct guest link using standard BBB plugin logic if guestlink is empty or just standard pattern
                // The pattern is usually /mod/bigbluebuttonbn/guest_login.php?id=[cmid]
                // OR checking if secret is used. But internal guest=1 usually enables the route.
                // CORRECTION: Plugin version is old and lacks guest_login.php. We typically redirect to our custom handler.
                $guest_url = $CFG->wwwroot . '/local/grupomakro_core/pages/guest_join.php?id=' . $m->cmid;
                
                $result[] = [
                    'id' => $m->id,
                    'cmid' => $m->cmid,
                    'name' => $m->name,
                    'timecreated' => $m->timecreated,
                    'guest_url' => $guest_url
                ];
            }
            $response = ['status' => 'success', 'meetings' => $result];
            break;

        case 'local_grupomakro_get_meeting_recordings':
            require_capability('local/grupomakro_core:manage_meetings', context_system::instance());
            $cmid = required_param('cmid', PARAM_INT);

            // Reuse mod_bigbluebuttonbn's own recording API so meetingID resolution,
            // BBB credentials and the access-controlled playback proxy are handled for us.
            $bbbinstance = \mod_bigbluebuttonbn\instance::get_from_cmid($cmid);
            if (!$bbbinstance) {
                $response = ['status' => 'error', 'message' => 'Reunión no encontrada'];
                break;
            }

            $meetingname = (string)$DB->get_field('bigbluebuttonbn', 'name',
                ['id' => $bbbinstance->get_instance_id()]);

            $recordings = \mod_bigbluebuttonbn\recording::get_recordings_for_instance($bbbinstance);
            $reclist = [];
            foreach ($recordings as $rec) {
                $playbacks = [];
                $length = 0;
                $rawplaybacks = $rec->get('playbacks');
                if (!empty($rawplaybacks)) {
                    foreach ($rawplaybacks as $pb) {
                        // Skip protected/restricted playbacks (same rule as recording_data).
                        if (array_key_exists('restricted', $pb) && strtolower((string)$pb['restricted']) === 'true') {
                            continue;
                        }
                        $pburl = $pb['url'] ?? null;
                        $playbacks[] = [
                            'type' => $pb['type'] ?? 'presentation',
                            'url'  => ($pburl instanceof \moodle_url) ? $pburl->out(false) : (string)$pburl,
                        ];
                        if (!$length && !empty($pb['length'])) {
                            $length = (int)$pb['length'];
                        }
                    }
                }

                // Only expose recordings that actually have a playback to watch.
                if (empty($playbacks)) {
                    continue;
                }

                $name = trim((string)$rec->get('name'));
                if ($name === '') {
                    $name = $meetingname !== '' ? $meetingname : 'Grabación';
                }

                $starttime = $rec->get('starttime');
                $reclist[] = [
                    'id'        => (int)$rec->get('id'),
                    'name'      => $name,
                    'date'      => !is_null($starttime) ? (float)$starttime : 0,
                    'duration'  => $length,
                    'published' => (bool)$rec->get('published'),
                    'playbacks' => $playbacks,
                ];
            }

            // Newest first.
            usort($reclist, function ($a, $b) {
                return $b['date'] <=> $a['date'];
            });

            $response = ['status' => 'success', 'recordings' => $reclist];
            break;

        case 'local_grupomakro_sync_meeting_recordings':
            require_capability('local/grupomakro_core:manage_meetings', context_system::instance());
            $cmid = required_param('cmid', PARAM_INT);

            $bbbinstance = \mod_bigbluebuttonbn\instance::get_from_cmid($cmid);
            if (!$bbbinstance) {
                $response = ['status' => 'error', 'message' => 'Reunión no encontrada'];
                break;
            }

            // Ask the BBB server directly for the recordings of this meeting and upsert the local
            // cache, so newly processed recordings show up without waiting for the scheduled task.
            // Mirrors mod_bigbluebuttonbn\task\upgrade_recordings_task discovery logic.
            //
            // IMPORTANT: our custom guest_join.php opens the BBB meeting using the bare meetingid
            // (the GUID stored in bigbluebuttonbn.meetingid), NOT the standard mod_bigbluebuttonbn
            // format "{meetingid}-{courseid}-{instanceid}[{groupid}]". So recordings are stored
            // under the bare GUID. We query BOTH ids to cover guest meetings and standard ones.
            $meetingids = array_values(array_unique(array_filter([
                (string)$bbbinstance->get_instance_var('meetingid'), // bare GUID (custom guest_join flow)
                $bbbinstance->get_meeting_id(),                       // standard mod_bigbluebuttonbn format
            ])));
            $fetched = \mod_bigbluebuttonbn\local\proxy\recording_proxy::fetch_recording_by_meeting_id($meetingids);

            $created = 0;
            $updated = 0;
            foreach ($fetched as $recordingid => $metadata) {
                $existing = $DB->get_record('bigbluebuttonbn_recordings', [
                    'recordingid' => $recordingid,
                    'bigbluebuttonbnid' => $bbbinstance->get_instance_id(),
                ]);
                if ($existing) {
                    // Make sure it is flagged as processed so it becomes visible.
                    if ((int)$existing->status !== \mod_bigbluebuttonbn\recording::RECORDING_STATUS_PROCESSED) {
                        $DB->set_field('bigbluebuttonbn_recordings', 'status',
                            \mod_bigbluebuttonbn\recording::RECORDING_STATUS_PROCESSED, ['id' => $existing->id]);
                        $updated++;
                    }
                    continue;
                }
                $rec = new \mod_bigbluebuttonbn\recording(0, (object)[
                    'courseid' => $bbbinstance->get_course_id(),
                    'bigbluebuttonbnid' => $bbbinstance->get_instance_id(),
                    'groupid' => $bbbinstance->get_group_id(),
                    'recordingid' => $recordingid,
                    'status' => \mod_bigbluebuttonbn\recording::RECORDING_STATUS_PROCESSED,
                ], is_array($metadata) ? $metadata : null);
                $rec->create();
                $created++;
            }

            $response = ['status' => 'success', 'created' => $created, 'updated' => $updated];
            break;

        case 'local_grupomakro_delete_guest_meeting':
            require_capability('local/grupomakro_core:manage_meetings', context_system::instance());
            $cmid = required_param('cmid', PARAM_INT);
            course_delete_module($cmid);
            $response = ['status' => 'success'];
            break;

        case 'local_grupomakro_delete_activity':
            $cmid = required_param('cmid', PARAM_INT);
            $classid = required_param('classid', PARAM_INT);

            $class = $DB->get_record('gmk_class', ['id' => $classid], '*', MUST_EXIST);
            $cm = get_coursemodule_from_id('', $cmid, 0, false, MUST_EXIST);

            if ((int)$cm->course !== (int)$class->corecourseid) {
                throw new Exception('La actividad no pertenece al curso de la clase.');
            }
            if ((int)$cm->section !== (int)$class->coursesectionid) {
                throw new Exception('La actividad no pertenece a la secciÃƒÂ³n de esta clase.');
            }

            if ($cm->modname === 'attendance' || $cm->modname === 'bigbluebuttonbn') {
                $response = [
                    'status' => 'error',
                    'message' => 'No se permite eliminar actividades de asistencia o BigBlueButton desde esta vista.'
                ];
                break;
            }

            $coursecontext = context_course::instance($class->corecourseid);
            require_capability('moodle/course:manageactivities', $coursecontext);

            course_delete_module($cmid);
            $response = ['status' => 'success', 'message' => 'Actividad eliminada correctamente.'];
            break;

        case 'local_grupomakro_update_activity':
            $cmid = required_param('cmid', PARAM_INT);
            $name = required_param('name', PARAM_TEXT);
            $intro = optional_param('intro', '', PARAM_RAW);
            // Normalize tags ÃƒÂ¢Ã¢â€šÂ¬Ã¢â‚¬Â may arrive as string (FormData/JSON) or array (JSON flattened)
            $raw_tags_upd = isset($_POST['tags']) ? $_POST['tags'] : '';
            $tags = gmk_ajax_extract_tags_from_request($raw_tags_upd);
            // Preserve all provided tags. Previous behaviour kept only
            // [reset($tags)], which silently dropped multi-lesson
            // associations on save.
            // visible is optional — if not sent, keep the module's current intended visibility.
            // We use visibleold when available because section-hiding cascades set visible=0
            // on modules temporarily; visibleold preserves the intended state. This prevents
            // the edit form from permanently hiding a module when it was only section-hidden.
            $cm_row = $DB->get_record('course_modules', ['id' => $cmid], 'id,visible,visibleold', MUST_EXIST);
            $intended_visible = ($cm_row->visible || $cm_row->visibleold) ? 1 : 0;
            $visible_raw = isset($_POST['visible']) ? optional_param('visible', $intended_visible, PARAM_BOOL) : null;
            $visible = ($visible_raw !== null) ? (bool)$visible_raw : (bool)$intended_visible;

            // New optional params
            $duedate = optional_param('duedate', null, PARAM_INT);
            $allowsubmissionsfromdate = optional_param('allowsubmissionsfromdate', null, PARAM_INT);
            $timeopen = optional_param('timeopen', null, PARAM_INT);
            $timeclose = optional_param('timeclose', null, PARAM_INT);
            $attempts = optional_param('attempts', null, PARAM_INT);

            $cm = get_coursemodule_from_id('', $cmid, 0, false, MUST_EXIST);
            $context = context_module::instance($cm->id);
            $PAGE->set_context($context);

            // Update specific module table (name, intro)
            $module_record = new stdClass();
            $module_record->id = $cm->instance;
            $module_record->name = $name;

            // Check columns to avoid errors
            $columns = $DB->get_columns($cm->modname);
            if (isset($columns['intro'])) {
                $module_record->intro = $intro;
            }
            if (isset($columns['timemodified'])) {
                $module_record->timemodified = time();
            }

            // Specific fields
            if ($cm->modname === 'assign' && $duedate !== null) {
                $module_record->duedate = $duedate;
            }
            if ($cm->modname === 'assign' && $allowsubmissionsfromdate !== null) {
                $module_record->allowsubmissionsfromdate = $allowsubmissionsfromdate;
            }
            if ($cm->modname === 'quiz') {
                if ($timeopen !== null) $module_record->timeopen = $timeopen;
                if ($timeclose !== null) $module_record->timeclose = $timeclose;
                if ($attempts !== null) $module_record->attempts = $attempts;
            }

            $DB->update_record($cm->modname, $module_record);

            // Update visibility
            set_coursemodule_visible($cmid, $visible ? 1 : 0);

            // Update Tags (already normalized to array above)
            gmk_safe_set_item_tags($cm->id, $context, $tags);

            // Rebuild cache
            rebuild_course_cache($cm->course);

            // Handle file attachments
            $fileinfo_upd = gmk_get_module_fileinfo($cm->modname);
            if ($fileinfo_upd) {
                $fs_upd = get_file_storage();
                $fi_comp = $fileinfo_upd['component'];
                $fi_area = $fileinfo_upd['filearea'];
                $fi_item = $fileinfo_upd['itemid'];

                // Delete files marked for removal
                $delete_files = isset($_POST['delete_files']) ? (array)$_POST['delete_files'] : [];
                foreach ($delete_files as $fname) {
                    $fname = clean_filename(trim($fname));
                    if ($fname === '') continue;
                    $existing_file = $fs_upd->get_file($context->id, $fi_comp, $fi_area, $fi_item, '/', $fname);
                    if ($existing_file) {
                        $existing_file->delete();
                    }
                }

                // Draft-based uploads (new flow via local_grupomakro_upload_draft_file)
                $raw_drafts_upd = isset($_POST['draftitemids']) ? $_POST['draftitemids'] : '';
                $draftitemids_upd = [];
                if (is_array($raw_drafts_upd)) {
                    $draftitemids_upd = array_map('intval', $raw_drafts_upd);
                } elseif (!empty($raw_drafts_upd)) {
                    $draftitemids_upd = array_map('intval', explode(',', (string)$raw_drafts_upd));
                }
                if (!empty($draftitemids_upd)) {
                    $usercontext_upd = context_user::instance($USER->id);
                    foreach ($draftitemids_upd as $draftid) {
                        if (!$draftid) continue;
                        $draft_files_upd = $fs_upd->get_area_files($usercontext_upd->id, 'user', 'draft', $draftid, 'id', false);
                        foreach ($draft_files_upd as $draft_file) {
                            $fname = gmk_ajax_make_unique_filename(
                                $fs_upd,
                                (int)$context->id,
                                (string)$fi_comp,
                                (string)$fi_area,
                                (int)$fi_item,
                                '/',
                                (string)$draft_file->get_filename()
                            );
                            $fs_upd->create_file_from_storedfile([
                                'contextid' => $context->id,
                                'component' => $fi_comp,
                                'filearea'  => $fi_area,
                                'itemid'    => $fi_item,
                                'filepath'  => '/',
                                'filename'  => $fname,
                                'userid'    => $USER->id,
                            ], $draft_file);
                            $draft_file->delete();
                        }
                    }
                }

                // Fallback: direct $_FILES upload (legacy/compatibility)
                foreach ($_FILES as $fkey => $finfo) {
                    if (strpos($fkey, 'resource_file_') !== 0) continue;
                    if ($finfo['error'] !== UPLOAD_ERR_OK) continue;
                    $fname = gmk_ajax_make_unique_filename(
                        $fs_upd,
                        (int)$context->id,
                        (string)$fi_comp,
                        (string)$fi_area,
                        (int)$fi_item,
                        '/',
                        (string)$finfo['name']
                    );
                    $fs_upd->create_file_from_pathname([
                        'contextid' => $context->id,
                        'component' => $fi_comp,
                        'filearea'  => $fi_area,
                        'itemid'    => $fi_item,
                        'filepath'  => '/',
                        'filename'  => $fname,
                        'userid'    => $USER->id,
                    ], $finfo['tmp_name']);
                }

                // Bump revision if supported
                $columns_rev = $DB->get_columns($cm->modname);
                if (isset($columns_rev['revision'])) {
                    $DB->set_field($cm->modname, 'revision', time(), ['id' => $cm->instance]);
                }
            }

            // Calificacion grupal (introducida en 20261001057, extendido en
            // la auditoria): sincronizar el flag de habilitacion si el
            // docente lo cambio durante la edicion. Sin este codigo, el
            // flag quedaba stale: el create_express_activity lo creaba,
            // pero el path de edicion no lo actualizaba nunca.
            //
            // El flag se activa/desactiva pasando enableGroupGrading=1/0
            // (top-level POST field, igual que el resto del dispatch).
            // Si no se envia, no se toca. Si se envia, hacemos upsert
            // o delete segun el caso.
            if (in_array($cm->modname, ['assign', 'quiz'], true)
                && $DB->get_field('gmk_activity_grading_flag', 'cmid',
                    ['cmid' => $cmid]) !== false
                    || optional_param('enableGroupGrading', null, PARAM_INT) !== null) {
                // leer la intencion actual del cliente (si la mando)
                $enable = optional_param('enableGroupGrading', null, PARAM_INT);
                if ($enable !== null) {
                    $enable = (int)$enable;
                    $existingflag = $DB->get_record('gmk_activity_grading_flag',
                        ['cmid' => $cmid], '*', IGNORE_MISSING);
                    if ($enable === 1) {
                        if (!$existingflag) {
                            $rec = (object)[
                                'cmid'        => (int)$cmid,
                                'modname'     => (string)$cm->modname,
                                'enabled'     => 1,
                                'mode'        => in_array(optional_param('groupMode', 'open', PARAM_ALPHA), ['open','fixed'], true)
                                                  ? optional_param('groupMode', 'open', PARAM_ALPHA) : 'open',
                                'maxmembers'  => max(1, (int)optional_param('groupMaxmembers', 5, PARAM_INT)),
                                'timecreated' => time(),
                            ];
                            $DB->insert_record('gmk_activity_grading_flag', $rec);
                        } else {
                            // Update in place. Si los params no vienen, conserva
                            // el mode/maxmembers existentes.
                            $updates = (object)['id' => $existingflag->id, 'enabled' => 1];
                            $newmode = optional_param('groupMode', $existingflag->mode, PARAM_ALPHA);
                            if (in_array($newmode, ['open','fixed'], true)) {
                                $updates->mode = $newmode;
                            }
                            $newmax = optional_param('groupMaxmembers', $existingflag->maxmembers, PARAM_INT);
                            if ($newmax > 0) {
                                $updates->maxmembers = (int)$newmax;
                            }
                            $DB->update_record('gmk_activity_grading_flag', $updates);
                        }
                    } else {
                        // enable=0: eliminar el flag (los grupos existentes se
                        // preservan; el docente los puede borrar a mano o
                        // dejarlos inactivos porque sin flag no se usan).
                        if ($existingflag) {
                            $DB->delete_records('gmk_activity_grading_flag',
                                ['cmid' => $cmid]);
                        }
                    }
                }
            }

            $response = ['status' => 'success'];
            break;

        case 'local_grupomakro_get_learning_plan_list':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/learningPlan/get_learning_plan_list.php');
            $learningplanid = optional_param('learningPlanId', 0, PARAM_INT);
            $result = \local_grupomakro_core\external\learningPlan\get_learning_plan_list::execute($learningplanid);
            if (isset($result['learningPlans'])) {
                $response = ['status' => 'success', 'data' => json_decode($result['learningPlans'], true)];
            } else {
                $response = ['status' => 'error', 'message' => isset($result['message']) ? $result['message'] : 'Error loading plans'];
            }
            break;

        case 'local_grupomakro_get_planning_data':
            $periodid = required_param('periodid', PARAM_INT);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/planning_manager.php');
            $data = \local_grupomakro_core\local\planning_manager::get_planning_data($periodid);
            $response = ['data' => $data, 'error' => false];
            break;

        case 'local_grupomakro_get_student_documents':
            $usernames = required_param('usernames', PARAM_RAW);
            $usernameList = array_filter(array_map('trim', explode(',', $usernames)));
            
            $results = [];
            if (!empty($usernameList)) {
                $fieldDoc = $DB->get_record('user_info_field', ['shortname' => 'documentnumber']);
                if ($fieldDoc) {
                    foreach ($usernameList as $uname) {
                        $user = $DB->get_record('user', ['username' => strtolower($uname), 'deleted' => 0], 'id, username');
                        if ($user) {
                            $docData = $DB->get_record('user_info_data', ['userid' => $user->id, 'fieldid' => $fieldDoc->id], 'data');
                            $results[$uname] = $docData ? $docData->data : '';
                        }
                    }
                }
            }
            $response = ['status' => 'success', 'data' => $results];
            break;

        case 'local_grupomakro_get_scheduler_context':
            $periodid = required_param('periodid', PARAM_INT);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/planning_manager.php');
            $data = \local_grupomakro_core\local\planning_manager::get_scheduler_context($periodid);
            $response = ['status' => 'success', 'data' => $data];
            break;

        case 'local_grupomakro_get_teachers_disponibility':
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/disponibility/get_teachers_disponibility.php');
            $instructorId = optional_param('instructorId', null, PARAM_TEXT);
            $initTime = optional_param('initTime', null, PARAM_TEXT);
            $endTime = optional_param('endTime', null, PARAM_TEXT);

            $result = \local_grupomakro_core\external\disponibility\get_teachers_disponibility::execute($instructorId, $initTime, $endTime);
            if (isset($result['status']) && $result['status'] == 1) {
                // Return decoded json array
                $data = json_decode($result['teacherAvailabilityRecords'], true);
                $response = ['status' => 'success', 'data' => $data];
            } else {
                $response = ['status' => 'error', 'message' => isset($result['message']) ? $result['message'] : 'Error loading disponibility'];
            }
            break;

        case 'local_grupomakro_get_instructors_with_disponibility':
            // This feeds the instructor filter on schedules.php, which is gated by
            // view_schedules (lectura). manage_schedules (escritura) tambien cuenta
            // para mantener a los roles con escritura (Director, Bienestar,
            // Registros, Secretaria, Soporte TI) que ya tenian acceso antes de
            // anadirse view_schedules.
            if (!is_siteadmin()
                    && !has_capability('local/grupomakro_core:manage_schedules', $context)
                    && !has_capability('local/grupomakro_core:view_schedules', $context)) {
                $response = ['status' => 'error', 'message' => 'forbidden'];
                break;
            }
            $cache = \cache::make('local_grupomakro_core', 'instructors_with_disp');
            $cached = $cache->get('all');
            if ($cached !== false) {
                $response = ['status' => 'success', 'data' => $cached, 'cached' => true];
                break;
            }
            $instructors = grupomakro_core_list_instructors_with_disponibility_flag();
            $items = array_values(array_filter(array_map(function ($instructor) {
                if (empty($instructor->hasDisponibility)) {
                    return null;
                }
                return [
                    'id'    => (int)$instructor->id,
                    'text'  => $instructor->fullname,
                    'value' => $instructor->fullname,
                ];
            }, $instructors)));
            $cache->set('all', $items);
            $response = ['status' => 'success', 'data' => $items, 'cached' => false];
            break;

        case 'local_grupomakro_save_scheduler_config':
            $periodid = optional_param('periodid', 0, PARAM_INT);
            $configsettings = optional_param('configsettings', '', PARAM_RAW);
            // holidays/loads are no longer written here: they are global and have
            // their own endpoints. Anything the client sends is ignored.
            $holidays = [];
            $loads = [];
            
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/admin/scheduler.php');
            $result = \local_grupomakro_core\external\admin\scheduler::save_scheduler_config($periodid, $holidays, $loads, $configsettings);
            
            if ($result) {
                $response = ['status' => 'success'];
            } else {
                $response = ['status' => 'error', 'message' => 'Error al guardar la configuraciÃƒÆ’Ã‚Â³n'];
            }
            break;

        case 'local_grupomakro_get_demand_data':
            $periodid = required_param('periodid', PARAM_INT);
            $baseperiodid = optional_param('baseperiodid', 0, PARAM_INT);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/planning_manager.php');
            $data = \local_grupomakro_core\local\planning_manager::get_demand_data($periodid, $baseperiodid);
            $response = ['status' => 'success', 'data' => $data];
            break;

        case 'local_grupomakro_get_subject_projection_distribution':
            $periodid = required_param('periodid', PARAM_INT);
            $courseid = required_param('courseid', PARAM_INT);
            $career = optional_param('career', '', PARAM_RAW_TRIMMED);
            $shift = optional_param('shift', '', PARAM_RAW_TRIMMED);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/planning_manager.php');
            $data = \local_grupomakro_core\local\planning_manager::get_subject_projection_distribution($periodid, $courseid, $career, $shift);
            $response = ['status' => 'success', 'data' => $data];
            break;

        case 'local_grupomakro_move_student_subject_period':
            $periodid = required_param('periodid', PARAM_INT);
            $userid = required_param('userid', PARAM_INT);
            $courseid = required_param('courseid', PARAM_INT);
            $targetperiodindex = required_param('target_period_index', PARAM_INT);
            $career = optional_param('career', '', PARAM_RAW_TRIMMED);
            $shift = optional_param('shift', '', PARAM_RAW_TRIMMED);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/planning_manager.php');
            $move = \local_grupomakro_core\local\planning_manager::move_student_subject_period($periodid, $userid, $courseid, $targetperiodindex);
            $distribution = \local_grupomakro_core\local\planning_manager::get_subject_projection_distribution($periodid, $courseid, $career, $shift);
            $response = ['status' => 'success', 'data' => [
                'move' => $move,
                'distribution' => $distribution
            ]];
            break;

        case 'local_grupomakro_debug_demand_data':
            $periodid = required_param('periodid', PARAM_INT);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/planning_manager.php');
            $data = \local_grupomakro_core\local\planning_manager::get_debug_demand_data($periodid);
            $response = ['status' => 'success', 'data' => $data];
            break;

        case 'local_grupomakro_save_projections':
            $periodid = required_param('periodid', PARAM_INT);
            $projections_json = required_param('projections', PARAM_RAW);
            $projections = json_decode($projections_json, true);
            if (!is_array($projections)) $projections = [];

            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/admin/scheduler.php');
            $result = \local_grupomakro_core\external\admin\scheduler::save_projections($periodid, $projections);
            if ($result) {
                $response = ['status' => 'success'];
            } else {
                $response = ['status' => 'error', 'message' => 'Error al guardar proyecciones'];
            }
            break;

        case 'local_grupomakro_get_generated_schedules':
            $periodid = required_param('periodid', PARAM_INT);
            $includeoverlaps = optional_param('includeoverlaps', 0, PARAM_INT);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/admin/scheduler.php');
            $data = \local_grupomakro_core\external\admin\scheduler::get_generated_schedules($periodid, $includeoverlaps);
            $response = ['status' => 'success', 'data' => $data];
            break;

        case 'local_grupomakro_get_course_students_by_class_schedule':
            $classid = required_param('classid', PARAM_INT);
            $periodid = optional_param('periodid', 0, PARAM_INT);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/schedule/get_course_students_by_class_schedule.php');
            $data = \local_grupomakro_core\external\schedule\get_course_students_by_class_schedule::execute($classid, $periodid);
            $response = ['status' => 'success', 'data' => $data];
            break;

        case 'local_grupomakro_get_planned_students':
            // Returns planned students for a class (for bulk enrollment UI).
            // Sources: gmk_class_pre_registration + gmk_class_queue + gmk_course_progre (already enrolled).
            // This ensures students always appear even after their queue records were cleared.
            $classid = required_param('classid', PARAM_INT);
            $class = $DB->get_record('gmk_class', ['id' => $classid], '*', MUST_EXIST);
            $instructorId = (int)($class->instructorid ?? 0);
            $preReg = $DB->get_records('gmk_class_pre_registration', ['classid' => $classid]);
            $queued = $DB->get_records('gmk_class_queue', ['classid' => $classid]);
            // Also include students already enrolled via gmk_course_progre (classid link).
            // This ensures they reappear in the dialog even after queue records were cleared.
            $progreStudents = $DB->get_records('gmk_course_progre', ['classid' => $classid]);
            // Build a userid-keyed map for quick source lookup
            $preRegByUser  = array_column((array)$preReg,  null, 'userid');
            $queueByUser   = array_column((array)$queued,  null, 'userid');
            $allStudents = array_merge(array_values($preReg), array_values($queued), array_values($progreStudents));
            // Resolve user info, excluding instructor and deduplicating
            $result = [];
            $seen = [];
            foreach ($allStudents as $s) {
                if (isset($seen[$s->userid])) continue;
                if ($instructorId && $s->userid == $instructorId) continue;
                $seen[$s->userid] = true;
                $u = $DB->get_record('user', ['id' => $s->userid, 'deleted' => 0], 'id, firstname, lastname, email, idnumber');
                if (!$u) continue;
                $src = isset($preRegByUser[$s->userid]) ? 'prereg' : (isset($queueByUser[$s->userid]) ? 'queue' : 'enrolled');
                $result[] = [
                    'userid'    => (int)$u->id,
                    'fullname'  => fullname($u),
                    'email'     => $u->email,
                    'idnumber'  => $u->idnumber,
                    'source'    => $src,
                ];
            }
            // Already enrolled: group members for classes with a Moodle group.
            // For classes without a group, all students in the list are candidates (re-enrollable).
            if (!empty($class->groupid)) {
                $alreadyEnrolled = $DB->get_fieldset_select('groups_members', 'userid', 'groupid = :gid', ['gid' => $class->groupid]);
            } else {
                $alreadyEnrolled = [];
            }
            $response = [
                'status'           => 'success',
                'students'         => $result,
                'already_enrolled' => array_map('intval', $alreadyEnrolled),
                'quota'            => (int)$class->classroomcapacity,
            ];
            break;

        case 'local_grupomakro_bulk_enroll_students':
            // Enrolls a selection of planned students into their class group and Moodle course.
            // Accepts: classid, userids[] (array of user IDs), force_over_quota (0|1)
            $classid        = required_param('classid', PARAM_INT);
            $userids_raw    = required_param('userids', PARAM_RAW);   // JSON array
            $force_over     = optional_param('force_over_quota', 0, PARAM_INT);
            $userids        = json_decode($userids_raw, true);
            if (!is_array($userids) || empty($userids)) {
                $response = ['status' => 'error', 'message' => 'No se proporcionaron estudiantes.'];
                break;
            }
            $userids = array_map('intval', $userids);

            $class = $DB->get_record('gmk_class', ['id' => $classid], '*', MUST_EXIST);

            // Count current enrolled: group members if class has a Moodle group.
            // For classes without a group there is no authoritative "enrolled" count to check against quota.
            if (!empty($class->groupid)) {
                $currentCount = $DB->count_records('groups_members', ['groupid' => $class->groupid]);
            } else {
                $currentCount = 0;
            }
            $quota    = (int)$class->classroomcapacity;
            $newTotal = $currentCount + count($userids);

            // Only block on quota if quota is actually set (>0)
            if ($quota > 0 && $newTotal > $quota && !$force_over) {
                $response = [
                    'status'       => 'quota_exceeded',
                    'current'      => $currentCount,
                    'quota'        => $quota,
                    'requested'    => count($userids),
                    'new_total'    => $newTotal,
                    'message'      => "Al inscribir {$newTotal} estudiantes se superara el cupo de {$quota}. Desea aumentar el cupo automaticamente?",
                ];
                break;
            }

            // If force_over_quota, expand classroomcapacity to fit
            if ($force_over && $quota > 0 && $newTotal > $quota) {
                $class->classroomcapacity = $newTotal;
                $DB->update_record('gmk_class', $class);
            }

            // Build student objects compatible with enrolApprovedScheduleStudents()
            $studentsToEnrol = [];
            foreach ($userids as $uid) {
                $obj = new stdClass();
                $obj->userid = $uid;
                $studentsToEnrol[] = $obj;
            }

            $results = enrolApprovedScheduleStudents($studentsToEnrol, $class);

            $enrolled = count(array_filter($results));

            // Ensure progress is synced even if a student was already in the Moodle group.
            // In that case groups_add_member can return false, but we still need status "cursando".
            $progresssynced = 0;
            $progresssyncerrors = [];
            foreach ($userids as $uid) {
                $uid = (int)$uid;
                $hadEnrollSuccess = !empty($results[$uid]);
                if ($hadEnrollSuccess) {
                    // enrolApprovedScheduleStudents() already synced progress in this path.
                    $progresssynced++;
                    continue;
                }

                $alreadyInGroup = (!empty($class->groupid) && groups_is_member((int)$class->groupid, $uid));
                $shouldSyncProgress = $alreadyInGroup || empty($class->groupid);
                if (!$shouldSyncProgress) {
                    continue;
                }

                try {
                    local_grupomakro_progress_manager::assign_class_to_course_progress($uid, $class, true);
                    $progresssynced++;
                } catch (\Throwable $t) {
                    $progresssyncerrors[] = "userid {$uid}: " . $t->getMessage();
                    gmk_log('bulk_enroll_students progress sync error: userid=' . $uid . ' classid=' . (int)$class->id . ' error=' . $t->getMessage());
                }
            }

            // NOTE: We intentionally do NOT delete queue/pre_reg records after enrolment.
            // Those records represent the academic planning ("who is assigned to this class")
            // and must persist so the student list reappears correctly if the dialog is reopened.

            // Mark class as approved if not already
            if (!$class->approved) {
                $DB->set_field('gmk_class', 'approved', 1, ['id' => $class->id]);
            }

            $response = [
                'status'   => 'success',
                'enrolled' => $enrolled,
                'total'    => count($userids),
                'message'  => "Se inscribieron {$enrolled} de " . count($userids) . " estudiantes.",
                'new_quota'=> (int)$class->classroomcapacity,
                'progress_synced' => $progresssynced,
                'progress_sync_errors' => $progresssyncerrors,
            ];
            break;

        case 'local_grupomakro_enroll_period_pending':
            // Enrols the students that were PLANNED into an already-approved class but
            // never actually enrolled.
            //
            // Republishing the board rewrites a class roster (gmk_class_queue) even when
            // the class is already approved, but bulk_approve_period only ever looks at
            // classes with approved = 0, so anybody added after the approval was left
            // planned and never enrolled -- and stayed that way indefinitely.
            //
            // This is an EXPLICIT action: saving or publishing the board must never
            // enrol anybody. It only enrols; it never sets approved and never creates
            // Moodle activities.
            //
            // apply=0 (default) reports what would happen without touching anything.
            raise_memory_limit(MEMORY_HUGE);
            core_php_time_limit::raise(600);

            // Mass-enrolling a period's pending students is a bulk_enroll operation;
            // testing only for a site admin kept it out of reach of the roles that
            // actually run the planner.
            if (!is_siteadmin()
                    && !has_capability('local/grupomakro_core:bulk_enroll', $context)) {
                $response = ['status' => 'error', 'message' => 'Sin permisos para inscribir.'];
                break;
            }

            $periodid = required_param('periodid', PARAM_INT);
            $apply    = optional_param('apply', 0, PARAM_INT);
            $onlyclassid = optional_param('classid', 0, PARAM_INT);

            $params = ['periodid' => $periodid, 'approved' => 1, 'closed' => 0];
            if ($onlyclassid > 0) {
                $params['id'] = $onlyclassid;
            }
            $classes = $DB->get_records('gmk_class', $params);

            $report = [];
            $pendingtotal = 0;
            foreach ($classes as $class) {
                $instructorid = (int)($class->instructorid ?? 0);
                $prereg = $DB->get_fieldset_select('gmk_class_pre_registration', 'userid', 'classid = ?', [$class->id]);
                $queued = $DB->get_fieldset_select('gmk_class_queue', 'userid', 'classid = ?', [$class->id]);

                // Already enrolled: group membership or a progress row bound to this class.
                $enrolled = [];
                if (!empty($class->groupid)) {
                    foreach ($DB->get_fieldset_select('groups_members', 'userid', 'groupid = ?', [$class->groupid]) as $uid) {
                        $enrolled[(int)$uid] = true;
                    }
                }
                foreach ($DB->get_fieldset_select('gmk_course_progre', 'userid', 'classid = ?', [$class->id]) as $uid) {
                    $enrolled[(int)$uid] = true;
                }

                $pending = [];
                foreach (array_merge((array)$prereg, (array)$queued) as $uid) {
                    $uid = (int)$uid;
                    if (!$uid || isset($enrolled[$uid]) || ($instructorid && $uid === $instructorid)) {
                        continue;
                    }
                    if (!$DB->record_exists('user', ['id' => $uid, 'deleted' => 0])) {
                        continue;
                    }
                    $pending[$uid] = $uid;
                }
                if (empty($pending)) {
                    continue;
                }

                $names = [];
                foreach ($DB->get_records_list('user', 'id', array_values($pending), 'lastname ASC', 'id, firstname, lastname, idnumber') as $u) {
                    $names[] = ['userid' => (int)$u->id, 'name' => fullname($u), 'idnumber' => (string)$u->idnumber];
                }

                $entry = [
                    'classid'  => (int)$class->id,
                    'name'     => (string)$class->name,
                    'pending'  => count($pending),
                    'students' => $names,
                    'enrolled' => 0,
                ];
                $pendingtotal += count($pending);

                if ($apply) {
                    $objs = [];
                    foreach ($pending as $uid) {
                        $o = new stdClass();
                        $o->userid = $uid;
                        $objs[] = $o;
                    }
                    try {
                        $res = enrolApprovedScheduleStudents($objs, $class);
                        $entry['enrolled'] = count(array_filter($res));
                    } catch (Exception $e) {
                        $entry['error'] = $e->getMessage();
                        gmk_log('enroll_period_pending error classid=' . $class->id . ' ' . $e->getMessage());
                    }
                }
                $report[] = $entry;
            }

            $response = ['status' => 'success', 'data' => [
                'applied'        => (bool)$apply,
                'classes'        => $report,
                'classes_count'  => count($report),
                'pending_total'  => $pendingtotal,
                'enrolled_total' => array_sum(array_column($report, 'enrolled')),
            ]];
            break;

        case 'local_grupomakro_bulk_approve_period':
            raise_memory_limit(MEMORY_HUGE);
            core_php_time_limit::raise(600);

            $periodid = required_param('periodid', PARAM_INT);
            $force = optional_param('force', 0, PARAM_INT);
            $quorumlimit = optional_param('quorumlimit', 40, PARAM_INT);
            if ($quorumlimit <= 0) {
                $quorumlimit = 40;
            }

            // Note: gmk_class has no 'active' field - filter only by periodid and approved=0.
            $classes = $DB->get_records('gmk_class', ['periodid' => $periodid, 'approved' => 0]);

            $preparedclasses = [];
            $overquotaclasses = [];

            foreach ($classes as $class) {
                // Merge queue + pre_registration, deduplicate by userid, exclude instructor.
                $instructorid = (int)($class->instructorid ?? 0);
                $prereg = $DB->get_records('gmk_class_pre_registration', ['classid' => $class->id]);
                $queued = $DB->get_records('gmk_class_queue', ['classid' => $class->id]);
                $allstudents = [];

                foreach (array_merge(array_values($prereg), array_values($queued)) as $student) {
                    $userid = (int)($student->userid ?? 0);
                    if (!$userid) {
                        continue;
                    }
                    if ($instructorid && $userid === $instructorid) {
                        continue;
                    }

                    $entry = new stdClass();
                    $entry->userid = $userid;
                    $allstudents[$userid] = $entry;
                }

                $candidatecount = count($allstudents);
                if ($candidatecount > $quorumlimit) {
                    $overquotaclasses[] = [
                        'classid' => (int)$class->id,
                        'name' => (string)$class->name,
                        'candidates' => $candidatecount,
                        'quorumlimit' => $quorumlimit,
                        'overflow' => ($candidatecount - $quorumlimit),
                        'classroomcapacity' => (int)($class->classroomcapacity ?? 0),
                    ];
                }

                $preparedclasses[] = [
                    'class' => $class,
                    'students' => $allstudents,
                ];
            }

            // Dry-run warning mode: do not approve/enrol until user confirms.
            if (!$force && !empty($overquotaclasses)) {
                $response = [
                    'status' => 'warning',
                    'message' => 'Se detectaron clases que superan el quorum.',
                    'data' => [
                        'quorum_limit' => $quorumlimit,
                        'total_classes' => count($preparedclasses),
                        'over_quota_count' => count($overquotaclasses),
                        'over_quota_classes' => $overquotaclasses,
                    ],
                ];
                break;
            }

            $results = [
                'approved' => 0,
                'skipped' => 0,
                'errors' => [],
                'enrolled_total' => 0,
                'quorum_limit' => $quorumlimit,
                'over_quota_count' => count($overquotaclasses),
                'over_quota_classes' => $overquotaclasses,
            ];

            foreach ($preparedclasses as $entry) {
                $class = $entry['class'];
                $allstudents = $entry['students'];

                try {
                    if (!empty($allstudents)) {
                        $enrolresults = enrolApprovedScheduleStudents(array_values($allstudents), $class);
                        $results['enrolled_total'] += count(array_filter($enrolresults));
                        // NOTE: queue/pre_reg records are intentionally preserved - they represent
                        // the academic plan (who is assigned to this class) and must persist.
                    } else {
                        $results['skipped']++;
                    }

                    $DB->set_field('gmk_class', 'approved', 1, ['id' => $class->id]);
                    $results['approved']++;
                } catch (Exception $e) {
                    $results['errors'][] = [
                        'classid' => (int)$class->id,
                        'name' => (string)$class->name,
                        'error' => $e->getMessage(),
                    ];
                }
            }

            $response = ['status' => 'success', 'data' => $results];
            break;

        case 'local_grupomakro_save_generation_result':
            $periodid       = required_param('periodid', PARAM_INT);
            $schedules_json = required_param('schedules', PARAM_RAW);
            $phase1only     = optional_param('phase1only', 0, PARAM_INT); // 1 = skip Moodle structures
            $preserveexisting = optional_param('preserveexisting', 0, PARAM_INT); // 1 = do not delete other classes in period
            $schedules = json_decode($schedules_json, true);
            if (!is_array($schedules)) $schedules = [];

            // "Publicar Todo" = full publish (preserveexisting=0): destructive, may recreate/reconcile
            // the whole period. Individual publish (preserveexisting=1) stays open to coordinators.
            //
            // Gated on manage_academic_planning, which is what academic_planning.php
            // requires to open and what the button itself checks via
            // GMK_CAN_PUBLISH_BOARD. While this tested is_siteadmin() the two halves
            // disagreed: the Director saw the button and the server refused the write.
            if (!$preserveexisting
                    && !is_siteadmin()
                    && !has_capability('local/grupomakro_core:manage_academic_planning', $context)) {
                $response = ['status' => 'error',
                    'message' => 'Solo un Administrador puede usar "Publicar Todo". Publica las fichas de forma individual.'];
                break;
            }
            // Single-editor lock: refuse the write if another user is editing this period's board.
            try {
                gmk_board_lock_assert_writable($periodid, (int)$USER->id, fullname($USER));
            } catch (\Throwable $lockex) {
                $response = ['status' => 'error', 'message' => $lockex->getMessage()];
                break;
            }

            require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/admin/scheduler.php');
            $result = \local_grupomakro_core\external\admin\scheduler::save_generation_result(
                $periodid,
                $schedules,
                (bool)$phase1only,
                (bool)$preserveexisting
            );
            if ($result === true) {
                // Return the list of classids created/updated so the frontend can drive phase 2.
                $classids = $DB->get_fieldset_select('gmk_class', 'id', 'periodid = :pid', ['pid' => $periodid]);
                $response = ['status' => 'success', 'classids' => array_values(array_map('intval', $classids))];
            } else {
                $err = is_string($result) ? $result : 'Error al guardar estructura matricial';
                $response = ['status' => 'error', 'message' => $err];
            }
            break;

        // Phase 2: create Moodle structures (group + section + activities) for a single class.
        // Called once per class by the frontend so each call is short and there is no global timeout.
        case 'local_grupomakro_create_class_moodle_structures':
            $classid = required_param('classid', PARAM_INT);
            $forcerebuilddates = optional_param('forcerebuilddates', 0, PARAM_INT); // 1 = ignore assigned_dates and rebuild from day/range
            require_once($CFG->dirroot . '/local/grupomakro_core/locallib.php');
            core_php_time_limit::raise(120);
            $log   = [];

            // Defensive lookup to handle short cross-connection lag right after phase 1 writes.
            $class = null;
            $lookupattempts = 0;
            $maxlookupattempts = 4;
            while ($lookupattempts < $maxlookupattempts && !$class) {
                $lookupattempts++;
                $class = $DB->get_record('gmk_class', ['id' => $classid], '*', IGNORE_MISSING);
                if ($class) {
                    break;
                }
                // Short backoff before next attempt.
                usleep(350000);
            }

            if (!$class) {
                $log[] = "Clase {$classid} no existe en gmk_class despues de {$lookupattempts} intentos; se omite para no bloquear la publicacion.";
                $response = [
                    'status' => 'success',
                    'classid' => $classid,
                    'skipped' => 1,
                    'message' => 'Clase no encontrada; omitida.',
                    'log' => $log,
                ];
                break;
            }

            if (empty($class->corecourseid)) {
                $response = ['status' => 'error', 'message' => 'Sin corecourseid', 'log' => []];
                break;
            }

            // Group
            $groupReason = '';
            if (!gmk_is_valid_class_group($class, $groupReason)) {
                if (!empty($class->groupid)) {
                    $log[] = "Grupo invalido ({$groupReason}), recreando...";
                }
                try {
                    $gid = create_class_group($class);
                    $DB->set_field('gmk_class', 'groupid', $gid, ['id' => $classid]);
                    $class->groupid = $gid;
                    $log[] = "Grupo creado: id=$gid";
                } catch (Throwable $e) {
                    $response = ['status' => 'error', 'message' => 'Error creando grupo: ' . $e->getMessage(), 'log' => $log];
                    break;
                }
            } else {
                $log[] = "Grupo ya existe: id={$class->groupid}";
            }

            // Section
            $sectionReason = '';
            if (!gmk_is_valid_class_section($class, $sectionReason)) {
                if (!empty($class->coursesectionid)) {
                    $log[] = "Seccion invalida ({$sectionReason}), recreando...";
                }
                try {
                    $sid = create_class_section($class);
                    $DB->set_field('gmk_class', 'coursesectionid', $sid, ['id' => $classid]);
                    $class->coursesectionid = $sid;
                    $log[] = "SecciÃƒÆ’Ã‚Â³n creada: id=$sid";
                } catch (Throwable $e) {
                    $log[] = "WARN secciÃƒÆ’Ã‚Â³n: " . $e->getMessage();
                    // non-fatal ÃƒÂ¢Ã¢â€šÂ¬Ã¢â‚¬Â continue to activities
                }
            } else {
                $log[] = "SecciÃƒÆ’Ã‚Â³n ya existe: id={$class->coursesectionid}";
            }

            // Activities
            $attReason = '';
            $hasActivities = gmk_is_valid_class_attendance_module($class, $attReason);
            $crossPersistOk = true;
            $crossPersistMsg = '';
            if (!$hasActivities && !empty($class->attendancemoduleid)) {
                $log[] = "Attendance invalido ({$attReason}), recreando actividades...";
            }
            if (!empty($forcerebuilddates)) {
                $log[] = "Modo fechas: recalc forzado desde day/range (assigned_dates ignorado).";
            }
            try {
                create_class_activities($class, $hasActivities, !empty($forcerebuilddates));
                $commitok = gmk_best_effort_db_commit("ajax_create_class_moodle_structures_class_{$classid}");
                $log[] = "COMMIT best-effort " . ($commitok ? "OK" : "WARN");
                $class = $DB->get_record('gmk_class', ['id' => $classid]);
                $log[] = ($hasActivities ? "Actividades recreadas" : "Actividades creadas")
                       . ": attendanceid={$class->attendancemoduleid}";

                $attcmid = (int)($class->attendancemoduleid ?? 0);
                $extcheck = gmk_secondary_db_activity_check(
                    (int)$classid,
                    (int)$class->corecourseid,
                    (int)$class->coursesectionid,
                    $attcmid
                );
                if (!empty($extcheck['enabled'])) {
                    $log[] = "EXTCHECK class.attendancemoduleid={$extcheck['class_attendancemoduleid']}"
                        . " cm_exists={$extcheck['cm_exists']}"
                        . " section_modules(attendance|bbb)={$extcheck['section_modules_att_bbb']}"
                        . " ok=" . (($extcheck['ok'] ?? false) ? '1' : '0');
                    if (empty($extcheck['ok'])) {
                        // One extra commit + short wait for defensive convergence.
                        usleep(700000);
                        $commitok2 = gmk_best_effort_db_commit("ajax_create_class_moodle_structures_retry_class_{$classid}");
                        $log[] = "COMMIT retry " . ($commitok2 ? "OK" : "WARN");
                        $extcheck2 = gmk_secondary_db_activity_check(
                            (int)$classid,
                            (int)$class->corecourseid,
                            (int)$class->coursesectionid,
                            $attcmid
                        );
                        $log[] = "EXTCHECK retry class.attendancemoduleid={$extcheck2['class_attendancemoduleid']}"
                            . " cm_exists={$extcheck2['cm_exists']}"
                            . " section_modules(attendance|bbb)={$extcheck2['section_modules_att_bbb']}"
                            . " ok=" . (($extcheck2['ok'] ?? false) ? '1' : '0');
                        if (empty($extcheck2['ok'])) {
                            $crossPersistOk = false;
                            $crossPersistMsg = 'Persistencia cruzada fallida: los cambios no son visibles desde una segunda conexion DB.';
                        }
                    }
                }
            } catch (Throwable $e) {
                $log[] = "WARN actividades: " . $e->getMessage();
            }

            if (!$crossPersistOk) {
                $response = ['status' => 'error', 'classid' => $classid, 'log' => $log,
                    'message' => $crossPersistMsg,
                    'groupid' => $class->groupid, 'attendancemoduleid' => $class->attendancemoduleid];
                break;
            }

            $finalAttReason = '';
            if (!gmk_is_valid_class_attendance_module($class, $finalAttReason)) {
                $response = ['status' => 'error', 'classid' => $classid, 'log' => $log,
                    'message' => "La clase no quedo con attendance valido: {$finalAttReason}",
                    'groupid' => $class->groupid, 'attendancemoduleid' => $class->attendancemoduleid];
                break;
            }

            $response = ['status' => 'success', 'classid' => $classid, 'log' => $log,
                         'groupid' => $class->groupid, 'attendancemoduleid' => $class->attendancemoduleid];
            break;

        case 'local_grupomakro_get_classrooms':
            $classrooms = $DB->get_records('gmk_classrooms', [], 'name ASC');
            $response = ['status' => 'success', 'data' => array_values($classrooms)];
            break;

        case 'local_grupomakro_save_classroom':
            $id = optional_param('id', 0, PARAM_INT);
            $record = new stdClass();
            $record->name = required_param('name', PARAM_TEXT);
            $record->capacity = required_param('capacity', PARAM_INT);
            $record->type = optional_param('type', 'general', PARAM_TEXT);
            $record->active = optional_param('active', 1, PARAM_INT);
            $record->usermodified = $USER->id;
            $record->timemodified = time();

            if ($id > 0) {
                $record->id = $id;
                $DB->update_record('gmk_classrooms', $record);
            } else {
                $record->timecreated = time();
                $id = $DB->insert_record('gmk_classrooms', $record);
            }
            $response = ['status' => 'success', 'data' => ['id' => $id]];
            break;

        case 'local_grupomakro_delete_classroom':
            $id = required_param('id', PARAM_INT);
            $DB->delete_records('gmk_classrooms', ['id' => $id]);
            $response = ['status' => 'success'];
            break;

        case 'local_grupomakro_get_scheduler_context':
            $periodid = required_param('periodid', PARAM_INT);
            $ctxData = \local_grupomakro_core\external\admin\scheduler::get_scheduler_context($periodid);
            // Format holidays with formatted_date for calendar
            if (!empty($ctxData['holidays'])) {
                foreach ($ctxData['holidays'] as &$h) {
                    if (isset($h->date) && !isset($h->formatted_date)) {
                        $h->formatted_date = date('Y-m-d', $h->date);
                    }
                }
                unset($h);
            }
            $response = ['status' => 'success', 'data' => $ctxData];
            break;

        case 'local_grupomakro_get_holidays':
            // Holidays are GLOBAL: one list of dates, each period consumes the ones
            // inside its own range. academicperiodid is accepted but ignored.
            $data = \local_grupomakro_core\local\scheduler_settings::get_holidays();
            $response = ['status' => 'success', 'data' => $data];
            break;

        case 'local_grupomakro_save_holiday':
            $id = optional_param('id', 0, PARAM_INT);
            $record = new stdClass();
            $record->academicperiodid = \local_grupomakro_core\local\scheduler_settings::GLOBAL_SCOPE;
            $record->date = required_param('date', PARAM_INT); // Expecting timestamp
            $record->name = optional_param('name', '', PARAM_TEXT);
            $record->type = optional_param('type', 'feriado', PARAM_TEXT);
            $record->usermodified = $USER->id;
            $record->timemodified = time();

            if ($id > 0) {
                $record->id = $id;
                $DB->update_record('gmk_holidays', $record);
            } else {
                $record->timecreated = time();
                $id = $DB->insert_record('gmk_holidays', $record);
            }
            $response = ['status' => 'success', 'data' => ['id' => $id]];
            break;

        case 'local_grupomakro_delete_holiday':
            $id = required_param('id', PARAM_INT);
            $DB->delete_records('gmk_holidays', ['id' => $id]);
            $response = ['status' => 'success'];
            break;

        case 'local_grupomakro_save_subject_loads':
            // Subject loads are GLOBAL. academicperiodid is accepted but ignored.
            $periodid = \local_grupomakro_core\local\scheduler_settings::GLOBAL_SCOPE;
            $loadsJson = required_param('loads', PARAM_RAW);
            $loads = json_decode($loadsJson, true);
            
            if (!is_array($loads)) {
                throw new Exception('Formato de cargas invÃƒÆ’Ã‚Â¡lido.');
            }
            
            // Wipe existing loads for this period and insert new ones
            $DB->delete_records('gmk_subject_loads', ['academicperiodid' => $periodid]);
            $count = 0;
            foreach ($loads as $l) {
                $rec = new stdClass();
                $rec->academicperiodid = $periodid;
                $rec->subjectname = trim($l['subjectName'] ?? '');
                $rec->total_hours = floatval($l['totalHours'] ?? 0);
                $rec->intensity = floatval($l['intensity'] ?? 0);
                $rec->usermodified = $USER->id;
                $rec->timecreated = time();
                $rec->timemodified = time();
                if (!empty($rec->subjectname)) {
                    $DB->insert_record('gmk_subject_loads', $rec);
                    $count++;
                }
            }
            $response = ['status' => 'success', 'data' => ['saved' => $count]];
            break;

        // ----- Planning-board single-editor lock -----------------------------------
        case 'local_grupomakro_board_acquire_lock': {
            $periodid = required_param('periodid', PARAM_INT);
            $res = gmk_board_lock_acquire($periodid, (int)$USER->id, fullname($USER));
            $response = ['status' => 'success', 'data' => [
                'ok'            => (bool)$res['ok'],
                'mine'          => (bool)$res['mine'],
                'holder_userid' => (int)$res['holder']['userid'],
                'holder_name'   => (string)$res['holder']['name'],
                'ttl'           => gmk_board_lock_ttl(),
                'token'         => gmk_board_state_token($periodid),
            ]];
            break;
        }
        case 'local_grupomakro_board_heartbeat': {
            $periodid = required_param('periodid', PARAM_INT);
            $lock = gmk_board_lock_get($periodid);
            if ($lock && gmk_board_lock_active($lock) && (int)$lock['userid'] !== (int)$USER->id) {
                // Someone else took over (e.g. our lock expired). Report, do not steal.
                $response = ['status' => 'success', 'data' => [
                    'ok' => false, 'mine' => false,
                    'holder_userid' => (int)$lock['userid'], 'holder_name' => (string)$lock['name'],
                    'token' => gmk_board_state_token($periodid),
                ]];
            } else {
                $res = gmk_board_lock_acquire($periodid, (int)$USER->id, fullname($USER));
                $response = ['status' => 'success', 'data' => [
                    'ok' => true, 'mine' => true,
                    'holder_userid' => (int)$USER->id, 'holder_name' => fullname($USER),
                    'token' => gmk_board_state_token($periodid),
                ]];
            }
            break;
        }
        case 'local_grupomakro_board_release_lock': {
            $periodid = required_param('periodid', PARAM_INT);
            gmk_board_lock_release($periodid, (int)$USER->id);
            $response = ['status' => 'success', 'data' => ['released' => true]];
            break;
        }

        case 'local_grupomakro_save_draft':
            raise_memory_limit(MEMORY_HUGE);
            core_php_time_limit::raise(300);

            $periodid = required_param('periodid', PARAM_INT);
            $schedulesJson = isset($_POST['schedules']) ? $_POST['schedules'] : null;
            $source = 'POST';

            if ($schedulesJson === null && !empty($rawInput)) {
                $decoded = json_decode($rawInput, true);
                $schedulesJson = $decoded['schedules'] ?? null;
                $source = 'RAW_INPUT_VAR';
            }

            // When Content-Type is application/json, schedules may already be decoded as array ÃƒÂ¢Ã¢â€šÂ¬Ã¢â‚¬Â re-encode it
            if (is_array($schedulesJson)) {
                $schedulesJson = json_encode($schedulesJson);
                $source .= '_REENCODED';
            }

            $len = $schedulesJson ? strlen($schedulesJson) : 0;
            error_log("DEBUG: Save draft for period $periodid. Source: $source. Length: $len chars.");

            if (!$schedulesJson || $len < 2) {
                $response = [
                    'status' => 'error', 
                    'message' => 'No schedules data received', 
                    'source' => $source,
                    'input_len' => strlen($rawInput ?? '')
                ];
                break;
            }

            if (!$DB->record_exists('gmk_academic_periods', ['id' => $periodid])) {
                $response = ['status' => 'error', 'message' => 'Period not found'];
                break;
            }

            // Single-editor lock: refuse the draft save if another user holds the board.
            try {
                gmk_board_lock_assert_writable($periodid, (int)$USER->id, fullname($USER));
            } catch (\Throwable $lockex) {
                $response = ['status' => 'error', 'message' => $lockex->getMessage()];
                break;
            }

            try {
                $DB->set_field('gmk_academic_periods', 'draft_schedules', $schedulesJson, ['id' => $periodid]);
                $storedLen = $DB->get_field_sql("SELECT LENGTH(draft_schedules) FROM {gmk_academic_periods} WHERE id = ?", [$periodid]);
                
                $response = [
                    'status' => 'success',
                    'data' => [
                        'received_length' => $len,
                        'stored_length' => (int)$storedLen,
                        'source' => $source
                    ]
                ];
                error_log("DEBUG: Update result for $periodid. Stored length: $storedLen");
            } catch (Exception $e) {
                $response = ['status' => 'error', 'message' => $e->getMessage()];
            }
            break;

        case 'local_grupomakro_load_draft':
            $periodid = required_param('periodid', PARAM_INT);
            $draft = $DB->get_field('gmk_academic_periods', 'draft_schedules', ['id' => $periodid]);
            
            $data = [];
            if ($draft) {
                $decoded = json_decode($draft, true);
                if (is_array($decoded)) {
                    $data = $decoded;
                } else {
                    error_log("DEBUG: JSON DECODE FAILED for period $periodid. Error: " . json_last_error_msg());
                }
            }

            $response = [
                'status' => 'success',
                'data' => $data
            ];
            break;

        case 'local_grupomakro_upload_holidays_excel':
            // Holidays are GLOBAL. academicperiodid is accepted but ignored.
            $periodid = \local_grupomakro_core\local\scheduler_settings::GLOBAL_SCOPE;
            
            if (empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
                throw new Exception('No se recibiÃƒÆ’Ã‚Â³ un archivo vÃƒÆ’Ã‚Â¡lido.');
            }
            
            $tmpPath = $_FILES['file']['tmp_name'];
            $spreadsheet = IOFactory::load($tmpPath);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, true);
            
            // Detect header row and column mapping
            $headerRow = array_shift($rows);
            $colMap = [];
            foreach ($headerRow as $col => $val) {
                $normalized = mb_strtolower(trim($val ?? ''));
                if (strpos($normalized, 'fecha') !== false) $colMap['date'] = $col;
                if (strpos($normalized, 'festividad') !== false || strpos($normalized, 'nombre') !== false) $colMap['name'] = $col;
                if (strpos($normalized, 'tipo') !== false) $colMap['type'] = $col;
            }
            
            if (empty($colMap['date'])) {
                throw new Exception('No se encontrÃƒÆ’Ã‚Â³ la columna "Fecha" en el Excel.');
            }
            
            // Get existing dates to skip duplicates
            $existingHolidays = $DB->get_records('gmk_holidays', ['academicperiodid' => $periodid], '', 'id, date');
            $existingDates = [];
            foreach ($existingHolidays as $eh) {
                $existingDates[] = date('Y-m-d', $eh->date);
            }
            
            $imported = 0;
            $skipped = 0;
            
            foreach ($rows as $row) {
                $rawDate = trim($row[$colMap['date']] ?? '');
                if (empty($rawDate)) continue;
                
                // Try multiple date formats
                $ts = 0;
                if (is_numeric($rawDate)) {
                    // Excel serial date
                    $ts = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToTimestamp($rawDate);
                } else {
                    // Try common date string formats
                    $parsed = strtotime($rawDate);
                    if ($parsed !== false) {
                        $ts = $parsed;
                    } else {
                        // Try MM/DD/YYYY format
                        $parts = preg_split('/[\/\-]/', $rawDate);
                        if (count($parts) === 3) {
                            $ts = mktime(12, 0, 0, intval($parts[0]), intval($parts[1]), intval($parts[2]));
                        }
                    }
                }
                
                if ($ts <= 0) continue;
                
                // Normalize to noon to avoid timezone issues
                $dateStr = date('Y-m-d', $ts);
                $ts = strtotime($dateStr . ' 12:00:00');
                
                // Skip duplicates
                if (in_array($dateStr, $existingDates)) {
                    $skipped++;
                    continue;
                }
                
                $record = new stdClass();
                $record->academicperiodid = $periodid;
                $record->date = $ts;
                $record->name = trim($row[$colMap['name'] ?? ''] ?? 'Feriado');
                
                // Map type from Excel to short code
                $rawType = mb_strtolower(trim($row[$colMap['type'] ?? ''] ?? ''));
                if (strpos($rawType, 'nacional') !== false || strpos($rawType, 'feriado') !== false) {
                    $record->type = 'feriado';
                } else if (strpos($rawType, 'institucional') !== false) {
                    $record->type = 'institucional';
                } else if (strpos($rawType, 'duelo') !== false) {
                    $record->type = 'feriado';
                } else {
                    $record->type = 'otro';
                }
                
                $record->usermodified = $USER->id;
                $record->timecreated = time();
                $record->timemodified = time();
                
                $DB->insert_record('gmk_holidays', $record);
                $existingDates[] = $dateStr;
                $imported++;
            }
            
            $response = ['status' => 'success', 'data' => ['imported' => $imported, 'skipped' => $skipped]];
            break;

        case 'local_grupomakro_get_forum_posts':
            $classid = required_param('classid', PARAM_INT);
            $class = $DB->get_record('gmk_class', ['id' => $classid]);
            if (!$class) throw new Exception("Clase no encontrada.");

            require_once($CFG->dirroot . '/mod/forum/lib.php');

            // Try 'news' type first (Moodle announcements forum), then fallback to forum named "Avisos"
            $forum = forum_get_course_forum($class->corecourseid, 'news');
            if (!$forum) {
                $forum = $DB->get_record_select('forum',
                    "course = :courseid AND " . $DB->sql_like('name', ':name', false),
                    ['courseid' => $class->corecourseid, 'name' => 'Avisos%']
                );
            }

            if (!$forum) {
                $response = ['status' => 'success', 'posts' => [], 'forum_found' => false];
                break;
            }

            $discussions = [];
            if (!empty($class->groupid)) {
                $discussions = $DB->get_records_sql(
                    "SELECT id, name, userid, timemodified, groupid
                       FROM {forum_discussions}
                      WHERE forum = :forumid
                        AND (groupid = -1 OR groupid = 0 OR groupid = :classgroupid)
                   ORDER BY timemodified DESC",
                    ['forumid' => (int)$forum->id, 'classgroupid' => (int)$class->groupid],
                    0,
                    20
                );
            } else {
                $discussions = $DB->get_records_sql(
                    "SELECT id, name, userid, timemodified, groupid
                       FROM {forum_discussions}
                      WHERE forum = :forumid
                        AND (groupid = -1 OR groupid = 0)
                   ORDER BY timemodified DESC",
                    ['forumid' => (int)$forum->id],
                    0,
                    20
                );
            }

            $cm_forum = get_coursemodule_from_instance('forum', $forum->id, $class->corecourseid, false, MUST_EXIST);
            $forum_context = context_module::instance($cm_forum->id);
            $fs_read = get_file_storage();

            $forum_posts = [];
            foreach ($discussions as $disc) {
                $first_post = $DB->get_record('forum_posts',
                    ['discussion' => $disc->id, 'parent' => 0],
                    'id, message, messageformat, attachment'
                );
                $author = $DB->get_record('user', ['id' => $disc->userid], 'firstname, lastname');

                // Resolve attachments
                $attachments = [];
                if ($first_post && $first_post->attachment) {
                    $files = $fs_read->get_area_files(
                        $forum_context->id, 'mod_forum', 'attachment',
                        $first_post->id, 'filename', false
                    );
                    foreach ($files as $f) {
                        $attachments[] = [
                            'filename' => $f->get_filename(),
                            'url'      => moodle_url::make_pluginfile_url(
                                $forum_context->id, 'mod_forum', 'attachment',
                                $first_post->id, '/', $f->get_filename()
                            )->out(false),
                            'mimetype' => $f->get_mimetype(),
                            'filesize' => $f->get_filesize(),
                        ];
                    }
                }

                $forum_posts[] = [
                    'id'           => (int)$disc->id,
                    'subject'      => $disc->name,
                    'message'      => $first_post ? format_text($first_post->message, $first_post->messageformat) : '',
                    'author'       => $author ? fullname($author) : 'Desconocido',
                    'timemodified' => (int)$disc->timemodified,
                    'groupid'      => (int)($disc->groupid ?? 0),
                    'attachments'  => $attachments,
                ];
            }

            $response = ['status' => 'success', 'posts' => $forum_posts, 'forum_found' => true];
            break;

        case 'local_grupomakro_post_forum_announcement':
            $classid = required_param('classid', PARAM_INT);
            $subject = required_param('subject', PARAM_TEXT);
            $message = required_param('message', PARAM_RAW);

            $class = $DB->get_record('gmk_class', ['id' => $classid]);
            if (!$class) throw new Exception("Clase no encontrada.");

            require_once($CFG->dirroot . '/mod/forum/lib.php');

            $forum = forum_get_course_forum($class->corecourseid, 'news');
            if (!$forum) {
                $forum = $DB->get_record_select('forum',
                    "course = :courseid AND " . $DB->sql_like('name', ':name', false),
                    ['courseid' => $class->corecourseid, 'name' => 'Avisos%']
                );
            }
            if (!$forum) throw new Exception("No se encontrÃƒÆ’Ã‚Â³ el foro de avisos del curso.");

            $now = time();

            $cm = get_coursemodule_from_instance('forum', $forum->id, $class->corecourseid, false, MUST_EXIST);
            $context = context_module::instance($cm->id);

            // Insert the first post directly ÃƒÂ¢Ã¢â€šÂ¬Ã¢â‚¬Â forum_add_discussion() ignores $post->mailnow in Moodle 4.x
            $post_record = new stdClass();
            $post_record->discussion    = 0; // Will update after discussion is created
            $post_record->parent        = 0;
            $post_record->privatereplyto = 0;
            $post_record->userid        = $USER->id;
            $post_record->created       = $now;
            $post_record->modified      = $now;
            $post_record->mailed        = 0;
            $post_record->subject       = $subject;
            $post_record->message       = $message;
            $post_record->messageformat = FORMAT_HTML;
            $post_record->messagetrust  = 0;
            $post_record->attachment    = 0;
            $post_record->mailnow       = 0;
            $post_record->wordcount     = str_word_count(strip_tags($message));
            $post_record->charcount     = mb_strlen(strip_tags($message));

            $postid = $DB->insert_record('forum_posts', $post_record);
            if (!$postid) throw new Exception("No se pudo crear el post del aviso.");

            // Insert the discussion referencing the post
            $disc_record = new stdClass();
            $disc_record->course       = $class->corecourseid;
            $disc_record->forum        = $forum->id;
            $disc_record->name         = $subject;
            $disc_record->firstpost    = $postid;
            $disc_record->userid       = $USER->id;
            $disc_record->groupid      = !empty($class->groupid) ? (int)$class->groupid : -1;
            $disc_record->assessed     = 0;
            $disc_record->timemodified = $now;
            $disc_record->usermodified = $USER->id;
            $disc_record->timestart    = 0;
            $disc_record->timeend      = 0;
            $disc_record->pinned       = 0;
            $disc_record->timelocked   = 0;

            $discussionid = $DB->insert_record('forum_discussions', $disc_record);
            if (!$discussionid) throw new Exception("No se pudo crear la discusiÃƒÆ’Ã‚Â³n del aviso.");

            // Link post back to discussion
            $DB->set_field('forum_posts', 'discussion', $discussionid, ['id' => $postid]);

            // Update forum last post timestamp
            $DB->set_field('forum', 'timemodified', $now, ['id' => $forum->id]);

            // Handle file attachments (uploaded via multipart/form-data)
            if (!empty($_FILES)) {
                $fs = get_file_storage();
                $attachments_saved = 0;
                foreach ($_FILES as $file_info) {
                    if ($file_info['error'] !== UPLOAD_ERR_OK) continue;
                    $filename = clean_filename($file_info['name']);
                    $filerecord = [
                        'contextid' => $context->id,
                        'component' => 'mod_forum',
                        'filearea'  => 'attachment',
                        'itemid'    => $postid,
                        'filepath'  => '/',
                        'filename'  => $filename,
                        'userid'    => $USER->id,
                    ];
                    $fs->create_file_from_pathname($filerecord, $file_info['tmp_name']);
                    $attachments_saved++;
                }
                if ($attachments_saved > 0) {
                    $DB->set_field('forum_posts', 'attachment', 1, ['id' => $postid]);
                }
            }

            $response = ['status' => 'success', 'discussionid' => (int)$discussionid];
            break;

        case 'local_grupomakro_delete_forum_discussion':
            $discussionid = required_param('discussionid', PARAM_INT);
            $disc = $DB->get_record('forum_discussions', ['id' => $discussionid]);
            if (!$disc) throw new Exception("DiscusiÃƒÆ’Ã‚Â³n no encontrada.");

            // Verify the current user is the instructor of that course or site admin
            $class_del = $DB->get_record('gmk_class', ['corecourseid' => $disc->course, 'instructorid' => $USER->id]);
            if (!$class_del && !is_siteadmin()) {
                throw new Exception("No tienes permiso para eliminar este aviso.");
            }

            // Delete files attached to all posts in the discussion
            $cm_del  = get_coursemodule_from_instance('forum', $disc->forum, $disc->course, false, MUST_EXIST);
            $ctx_del = context_module::instance($cm_del->id);
            $fs_del  = get_file_storage();
            $posts_del = $DB->get_records('forum_posts', ['discussion' => $discussionid]);
            foreach ($posts_del as $p_del) {
                $fs_del->delete_area_files($ctx_del->id, 'mod_forum', 'post',       $p_del->id);
                $fs_del->delete_area_files($ctx_del->id, 'mod_forum', 'attachment', $p_del->id);
            }

            $DB->delete_records('forum_posts',       ['discussion' => $discussionid]);
            $DB->delete_records('forum_discussions', ['id'         => $discussionid]);

            $response = ['status' => 'success'];
            break;

        case 'local_grupomakro_get_forum_activity_data':
            $classid = required_param('classid', PARAM_INT);
            $cmid = required_param('cmid', PARAM_INT);
            list($class, $course, $cm, $forum, $coursecontext, $cmcontext) = gmk_forum_manage_context($classid, $cmid);

            $discussions = $DB->get_records(
                'forum_discussions',
                ['forum' => (int)$forum->id],
                'timemodified DESC, id DESC',
                'id, forum, name, firstpost, userid, timemodified',
                0,
                100
            );

            $firstpostids = [];
            $authors = [];
            foreach ($discussions as $d) {
                if (!empty($d->firstpost)) {
                    $firstpostids[] = (int)$d->firstpost;
                }
                if (!empty($d->userid)) {
                    $authors[] = (int)$d->userid;
                }
            }
            $firstpostids = array_values(array_unique($firstpostids));
            $authors = array_values(array_unique($authors));

            $firstposts = [];
            if (!empty($firstpostids)) {
                $firstposts = $DB->get_records_list(
                    'forum_posts',
                    'id',
                    $firstpostids,
                    '',
                    'id, discussion, userid, subject, message, messageformat, created'
                );
                foreach ($firstposts as $fp) {
                    if (!empty($fp->userid)) {
                        $authors[] = (int)$fp->userid;
                    }
                }
            }

            $authors = array_values(array_unique($authors));
            $users = [];
            if (!empty($authors)) {
                $users = $DB->get_records_list('user', 'id', $authors, '', 'id,firstname,lastname');
            }

            $rows = [];
            foreach ($discussions as $d) {
                $first = (!empty($d->firstpost) && isset($firstposts[(int)$d->firstpost])) ? $firstposts[(int)$d->firstpost] : null;
                $authorname = (!empty($d->userid) && isset($users[(int)$d->userid])) ? fullname($users[(int)$d->userid]) : 'Desconocido';
                $preview = '';
                if ($first) {
                    $plain = trim(strip_tags(format_text($first->message, $first->messageformat, ['context' => $cmcontext])));
                    if ($plain !== '') {
                        $preview = core_text::substr($plain, 0, 220);
                    }
                }
                $replies = max(0, (int)$DB->count_records('forum_posts', ['discussion' => (int)$d->id]) - 1);
                $rows[] = [
                    'id' => (int)$d->id,
                    'subject' => (string)$d->name,
                    'author' => (string)$authorname,
                    'timemodified' => (int)$d->timemodified,
                    'replies' => (int)$replies,
                    'preview' => (string)$preview
                ];
            }

            $response = [
                'status' => 'success',
                'forum' => [
                    'cmid' => (int)$cm->id,
                    'forumid' => (int)$forum->id,
                    'name' => (string)$cm->name,
                    'intro' => !empty($forum->intro) ? format_text($forum->intro, $forum->introformat, ['context' => $cmcontext]) : ''
                ],
                'discussions' => $rows
            ];
            break;

        case 'local_grupomakro_get_forum_discussion_posts':
            $classid = required_param('classid', PARAM_INT);
            $cmid = required_param('cmid', PARAM_INT);
            $discussionid = required_param('discussionid', PARAM_INT);
            list($class, $course, $cm, $forum, $coursecontext, $cmcontext) = gmk_forum_manage_context($classid, $cmid);

            $discussion = $DB->get_record(
                'forum_discussions',
                ['id' => (int)$discussionid, 'forum' => (int)$forum->id],
                'id, forum, name, firstpost, userid, timemodified',
                MUST_EXIST
            );

            $posts = $DB->get_records(
                'forum_posts',
                ['discussion' => (int)$discussion->id],
                'created ASC, id ASC',
                'id, discussion, parent, userid, subject, message, messageformat, created, modified'
            );

            $userids = [];
            foreach ($posts as $p) {
                if (!empty($p->userid)) {
                    $userids[] = (int)$p->userid;
                }
            }
            $userids = array_values(array_unique($userids));
            $users = [];
            if (!empty($userids)) {
                $users = $DB->get_records_list('user', 'id', $userids, '', 'id,firstname,lastname');
            }

            $rows = [];
            foreach ($posts as $p) {
                $author = (!empty($p->userid) && isset($users[(int)$p->userid])) ? fullname($users[(int)$p->userid]) : 'Desconocido';
                $rows[] = [
                    'id' => (int)$p->id,
                    'parent' => (int)$p->parent,
                    'userid' => (int)$p->userid,
                    'author' => (string)$author,
                    'subject' => (string)$p->subject,
                    'message' => format_text($p->message, $p->messageformat, ['context' => $cmcontext]),
                    'created' => (int)$p->created,
                    'modified' => (int)$p->modified,
                    'ismine' => ((int)$p->userid === (int)$USER->id)
                ];
            }

            $response = [
                'status' => 'success',
                'discussion' => [
                    'id' => (int)$discussion->id,
                    'subject' => (string)$discussion->name,
                    'timemodified' => (int)$discussion->timemodified
                ],
                'posts' => $rows
            ];
            break;

        case 'local_grupomakro_create_forum_discussion':
            require_sesskey();
            $classid = required_param('classid', PARAM_INT);
            $cmid = required_param('cmid', PARAM_INT);
            $subject = trim(required_param('subject', PARAM_TEXT));
            $message = trim(required_param('message', PARAM_RAW));
            list($class, $course, $cm, $forum, $coursecontext, $cmcontext) = gmk_forum_manage_context($classid, $cmid);

            if ($subject === '') {
                throw new Exception('El titulo del tema es obligatorio.');
            }
            if ($message === '') {
                throw new Exception('El mensaje del tema es obligatorio.');
            }
            if (!has_capability('mod/forum:startdiscussion', $cmcontext)) {
                throw new Exception('No tienes permiso para crear temas en este foro.');
            }

            $now = time();
            $postrecord = new stdClass();
            $postrecord->discussion = 0;
            $postrecord->parent = 0;
            $postrecord->privatereplyto = 0;
            $postrecord->userid = $USER->id;
            $postrecord->created = $now;
            $postrecord->modified = $now;
            $postrecord->mailed = 0;
            $postrecord->subject = $subject;
            $postrecord->message = $message;
            $postrecord->messageformat = FORMAT_HTML;
            $postrecord->messagetrust = 0;
            $postrecord->attachment = 0;
            $postrecord->mailnow = 0;
            $postrecord->wordcount = str_word_count(strip_tags($message));
            $postrecord->charcount = core_text::strlen(strip_tags($message));

            $postid = $DB->insert_record('forum_posts', $postrecord);
            if (!$postid) {
                throw new Exception('No se pudo crear el post inicial del tema.');
            }

            $discrecord = new stdClass();
            $discrecord->course = (int)$course->id;
            $discrecord->forum = (int)$forum->id;
            $discrecord->name = $subject;
            $discrecord->firstpost = (int)$postid;
            $discrecord->userid = (int)$USER->id;
            $discrecord->groupid = -1;
            $discrecord->assessed = 0;
            $discrecord->timemodified = $now;
            $discrecord->usermodified = (int)$USER->id;
            $discrecord->timestart = 0;
            $discrecord->timeend = 0;
            $discrecord->pinned = 0;
            $discrecord->timelocked = 0;

            $discussionid = $DB->insert_record('forum_discussions', $discrecord);
            if (!$discussionid) {
                throw new Exception('No se pudo crear la discusion del tema.');
            }

            $DB->set_field('forum_posts', 'discussion', (int)$discussionid, ['id' => (int)$postid]);
            $DB->set_field('forum', 'timemodified', $now, ['id' => (int)$forum->id]);

            $response = ['status' => 'success', 'discussionid' => (int)$discussionid];
            break;

        case 'local_grupomakro_create_forum_reply':
            require_sesskey();
            $classid = required_param('classid', PARAM_INT);
            $cmid = required_param('cmid', PARAM_INT);
            $discussionid = required_param('discussionid', PARAM_INT);
            $message = trim(required_param('message', PARAM_RAW));
            list($class, $course, $cm, $forum, $coursecontext, $cmcontext) = gmk_forum_manage_context($classid, $cmid);

            if ($message === '') {
                throw new Exception('El comentario es obligatorio.');
            }
            if (!has_capability('mod/forum:replypost', $cmcontext)) {
                throw new Exception('No tienes permiso para comentar en este foro.');
            }

            $discussion = $DB->get_record(
                'forum_discussions',
                ['id' => (int)$discussionid, 'forum' => (int)$forum->id],
                'id, forum, name, firstpost',
                MUST_EXIST
            );

            $now = time();
            $subjectbase = trim((string)$discussion->name);
            if ($subjectbase === '') {
                $subjectbase = 'Tema';
            }
            $subject = 'Re: ' . $subjectbase;

            $reply = new stdClass();
            $reply->discussion = (int)$discussion->id;
            $reply->parent = (int)$discussion->firstpost;
            $reply->privatereplyto = 0;
            $reply->userid = (int)$USER->id;
            $reply->created = $now;
            $reply->modified = $now;
            $reply->mailed = 0;
            $reply->subject = $subject;
            $reply->message = $message;
            $reply->messageformat = FORMAT_HTML;
            $reply->messagetrust = 0;
            $reply->attachment = 0;
            $reply->mailnow = 0;
            $reply->wordcount = str_word_count(strip_tags($message));
            $reply->charcount = core_text::strlen(strip_tags($message));

            $postid = $DB->insert_record('forum_posts', $reply);
            if (!$postid) {
                throw new Exception('No se pudo crear el comentario.');
            }

            $DB->set_field('forum_discussions', 'timemodified', $now, ['id' => (int)$discussion->id]);
            $DB->set_field('forum_discussions', 'usermodified', (int)$USER->id, ['id' => (int)$discussion->id]);
            $DB->set_field('forum', 'timemodified', $now, ['id' => (int)$forum->id]);

            $response = ['status' => 'success', 'postid' => (int)$postid];
            break;

        case 'local_grupomakro_check_grace_period':
            // Server-to-server endpoint: Express queries Moodle to check grace period.
            // Accepts a shared token; falls back to requiring a valid Moodle session.
            $token = optional_param('token', '', PARAM_TEXT);
            $expected_token = get_config('local_grupomakro_core', 'grace_period_token') ?: 'gmk_grace_check_2026';
            if ($token !== $expected_token) {
                require_login();
            }

            if (!get_config('local_grupomakro_core', 'grace_period_enabled')) {
                $response = ['status' => 'success', 'inGrace' => false];
                break;
            }

            $documentnumber = required_param('documentnumber', PARAM_TEXT);
            $now = time();
            $grace = $DB->get_record_select(
                'gmk_grace_period',
                'documentnumber = :doc AND graceuntil >= :now',
                ['doc' => $documentnumber, 'now' => $now],
                'id, graceuntil',
                IGNORE_MISSING
            );
            $response = [
                'status'     => 'success',
                'inGrace'    => !empty($grace),
                'graceuntil' => $grace ? (int)$grace->graceuntil : null,
            ];
            break;

        case 'local_grupomakro_get_overdue_grace_days':
            // Server-to-server: Express consulta a Moodle el valor del periodo
            // de gracia de mora (overdue_grace_days). Mismo token compartido que
            // local_grupomakro_check_grace_period. Devuelve el número de días
            // a respetar tras el vencimiento antes de restringir el acceso al
            // LXP. Si el setting no existe o es inválido, devuelve 3.
            $token = optional_param('token', '', PARAM_TEXT);
            $expected_token = get_config('local_grupomakro_core', 'grace_period_token') ?: 'gmk_grace_check_2026';
            if ($token !== $expected_token) {
                require_login();
            }

            $raw = get_config('local_grupomakro_core', 'overdue_grace_days');
            $days = is_numeric($raw) ? max(0, (int)$raw) : 3;
            $response = [
                'status' => 'success',
                'days'   => $days,
            ];
            break;

        case 'debug_inspect_post':
            // TEMPORARY DEBUG ÃƒÂ¢Ã¢â€šÂ¬Ã¢â‚¬Â remove after diagnosis
            require_capability('moodle/site:config', context_system::instance());
            $response = [
                'status' => 'success',
                'action_received' => $action,
                'post_keys' => array_keys($_POST),
                'post_action' => $_POST['action'] ?? '(not set)',
                'content_type' => $_SERVER['CONTENT_TYPE'] ?? '(not set)',
                'request_method' => $_SERVER['REQUEST_METHOD'] ?? '(not set)',
                'post_max_size' => ini_get('post_max_size'),
                'upload_max_filesize' => ini_get('upload_max_filesize'),
                'php_input_available' => !empty(file_get_contents('php://input')) ? 'yes (json path)' : 'no',
            ];
            break;

        case 'local_grupomakro_upload_draft_file':
            // Sube un archivo al draft area del usuario (paso previo a crear/editar actividad)
            if (empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
                $upload_error_code = !empty($_FILES['file']) ? (int)$_FILES['file']['error'] : -1;
                $upload_error_msgs = [
                    1 => 'El archivo supera el lÃ­mite de PHP (upload_max_filesize=' . ini_get('upload_max_filesize') . ', post_max_size=' . ini_get('post_max_size') . ').',
                    2 => 'El archivo supera el lÃ­mite del formulario.',
                    3 => 'El archivo se subiÃ³ de forma incompleta.',
                    4 => 'No se seleccionÃ³ ningÃºn archivo.',
                    6 => 'Falta la carpeta temporal del servidor.',
                    7 => 'No se pudo escribir el archivo en disco.',
                    8 => 'Una extensiÃ³n de PHP detuvo la subida.',
                ];
                $upload_msg = $upload_error_msgs[$upload_error_code] ?? ('Error al subir. CÃ³digo: ' . $upload_error_code);
                $response = ['status' => 'error', 'message' => $upload_msg];
                break;
            }
            $draftitemid = optional_param('draftitemid', 0, PARAM_INT);
            if (!$draftitemid) {
                $draftitemid = file_get_unused_draft_itemid();
            }
            $usercontext = context_user::instance($USER->id);
            $fs = get_file_storage();
            $fname = gmk_ajax_make_unique_filename(
                $fs,
                (int)$usercontext->id,
                'user',
                'draft',
                (int)$draftitemid,
                '/',
                (string)$_FILES['file']['name']
            );
            $fs->create_file_from_pathname([
                'contextid' => $usercontext->id,
                'component' => 'user',
                'filearea'  => 'draft',
                'itemid'    => $draftitemid,
                'filepath'  => '/',
                'filename'  => $fname,
                'userid'    => $USER->id,
            ], $_FILES['file']['tmp_name']);
            $response = [
                'status'      => 'success',
                'draftitemid' => $draftitemid,
                'filename'    => $fname,
            ];
            break;

        case 'local_grupomakro_get_status_change_preview':
            require_capability('local/grupomakro_core:manageacademicstatus', $context);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/status_change_manager.php');

            $userid = required_param('userid', PARAM_INT);
            $preview = \local_grupomakro_status_change_manager::build_preview($userid);
            $response = ['status' => 'success', 'data' => $preview];
            break;

        case 'local_grupomakro_execute_status_change':
            require_capability('local/grupomakro_core:manageacademicstatus', $context);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/status_change_manager.php');

            $userid = required_param('userid', PARAM_INT);
            $action = required_param('action_name', PARAM_ALPHANEXT); // 'aplazar' | 'retirar'
            $reason = (string)required_param('reason', PARAM_TEXT);
            $targetPeriodId = optional_param('target_period_id', 0, PARAM_INT);

            $result = \local_grupomakro_status_change_manager::execute(
                $userid,
                $action,
                $reason,
                $targetPeriodId ?: null
            );
            $response = $result;
            break;

        case 'local_grupomakro_get_status_change_history':
            require_capability('local/grupomakro_core:manageacademicstatus', $context);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/status_change_manager.php');

            $userid = required_param('userid', PARAM_INT);
            $history = \local_grupomakro_status_change_manager::get_history($userid);
            $response = ['status' => 'success', 'data' => $history];
            break;

        case 'local_grupomakro_renovar_student':
            require_capability('local/grupomakro_core:manageacademicstatus', $context);
            require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/progress_manager.php');

            $userid = required_param('userid', PARAM_INT);
            $planid = required_param('planid', PARAM_INT);
            $dryrun = optional_param('dryrun', 1, PARAM_INT); // 1=preview, 0=ejecutar

            $lpUser = $DB->get_record('local_learning_users',
                ['userid' => $userid, 'learningplanid' => $planid]);
            if (!$lpUser) {
                $response = ['status' => 'error', 'message' => 'InscripciÃ³n no encontrada.'];
                break;
            }

            // Detectar reactivaciÃ³n: estudiante retirado/aplazado/suspendido/desertor.
            // En ese caso Renovar funciona como reingreso: lo dejamos en activo y
            // proponemos el periodo lectivo en curso (no el siguiente).
            $reactivableStatuses = ['retirado', 'aplazado', 'suspendido', 'desertor'];
            $isReactivation = in_array($lpUser->status, $reactivableStatuses, true);
            $previousStatus = $isReactivation ? $lpUser->status : null;

            $currentSubperiod = $DB->get_record('local_learning_subperiods',
                ['id' => $lpUser->currentsubperiodid]);
            if (!$currentSubperiod) {
                $response = ['status' => 'error', 'message' => 'El bloque actual no estÃ¡ configurado.'];
                break;
            }

            // Buscar siguiente subperiodo en el mismo cuatrimestre (siguiente bimestre)
            $siblingsAfter = $DB->get_records_sql(
                "SELECT id, name, periodid, position
                   FROM {local_learning_subperiods}
                  WHERE periodid = :periodid AND position > :pos
                  ORDER BY position ASC, id ASC",
                ['periodid' => $currentSubperiod->periodid,
                 'pos'      => (int)($currentSubperiod->position ?? 0)],
                0, 1
            );

            $nextSubperiod = null;
            $nextPeriod    = null;
            $advanceType   = '';

            if (!empty($siblingsAfter)) {
                // Caso A: avance de bimestre (mismo cuatrimestre)
                $nextSubperiod = reset($siblingsAfter);
                $nextPeriod    = $DB->get_record('local_learning_periods', ['id' => $nextSubperiod->periodid]);
                $advanceType   = 'subperiod';
            } else {
                // Caso B: avance de cuatrimestre (siguiente periodo del plan)
                $nextPeriods = $DB->get_records_sql(
                    "SELECT id, name FROM {local_learning_periods}
                      WHERE learningplanid = :lpid AND id > :currentid
                      ORDER BY id ASC",
                    ['lpid' => $lpUser->learningplanid, 'currentid' => $lpUser->currentperiodid],
                    0, 1
                );
                if (empty($nextPeriods)) {
                    $response = ['status' => 'error',
                        'message' => 'El estudiante ya estÃ¡ en el Ãºltimo nivel del plan de estudios.'];
                    break;
                }
                $nextPeriod = reset($nextPeriods);
                $firstSubs  = $DB->get_records_sql(
                    "SELECT id, name, periodid, position FROM {local_learning_subperiods}
                      WHERE periodid = :periodid ORDER BY position ASC, id ASC",
                    ['periodid' => $nextPeriod->id],
                    0, 1
                );
                if (empty($firstSubs)) {
                    $response = ['status' => 'error',
                        'message' => "El siguiente nivel ({$nextPeriod->name}) no tiene bloques configurados."];
                    break;
                }
                $nextSubperiod = reset($firstSubs);
                $advanceType   = 'period';
            }

            // â”€â”€ Periodo lectivo sugerido â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
            // Si es reactivaciÃ³n usamos el algoritmo "ultimo que inicio / proximo si receso".
            // Si es avance normal: prioridad 1 = periodo que inicia en los proximos 30 dias,
            // prioridad 2 (fallback) = periodo en curso (el mas reciente que ya inicio).
            $now      = time();

            if ($isReactivation) {
                $suggestedAcPeriod = \local_grupomakro_progress_manager::suggest_reactivation_period($now);
            } else {
                $in30days = $now + (30 * 24 * 3600);

                $suggestedAcPeriod = $DB->get_record_sql(
                    "SELECT id, name, startdate, enddate, status FROM {gmk_academic_periods}
                      WHERE startdate > :now AND startdate <= :in30
                      ORDER BY startdate ASC",
                    ['now' => $now, 'in30' => $in30days],
                    0, 1
                );

                if (!$suggestedAcPeriod) {
                    $suggestedAcPeriod = $DB->get_record_sql(
                        "SELECT id, name, startdate, enddate, status FROM {gmk_academic_periods}
                          WHERE startdate <= :now
                          ORDER BY startdate DESC",
                        ['now' => $now],
                        0, 1
                    );
                }
            }

            if (!$suggestedAcPeriod) {
                $response = ['status' => 'error',
                    'message' => 'No hay Periodos Lectivos configurados en el sistema.'];
                break;
            }

            // Lista completa de periodos lectivos para el dropdown del dialog
            $allAcPeriods = array_values(array_map(function($ap) {
                return [
                    'id'        => (int)$ap->id,
                    'name'      => $ap->name,
                    'startdate' => (int)$ap->startdate,
                    'status'    => (int)$ap->status,
                ];
            }, $DB->get_records_sql(
                "SELECT id, name, startdate, enddate, status FROM {gmk_academic_periods}
                  ORDER BY startdate DESC"
            )));

            $currentAcPeriod = $lpUser->academicperiodid
                ? $DB->get_record('gmk_academic_periods', ['id' => $lpUser->academicperiodid])
                : null;

            $currentPeriod = $DB->get_record('local_learning_periods',
                ['id' => $lpUser->currentperiodid], 'id, name');

            $previewData = [
                'current' => [
                    'periodid'           => (int)$lpUser->currentperiodid,
                    'periodname'         => $currentPeriod ? $currentPeriod->name : '--',
                    'subperiodid'        => (int)$lpUser->currentsubperiodid,
                    'subperiodname'      => $currentSubperiod->name,
                    'academicperiodid'   => (int)$lpUser->academicperiodid,
                    'academicperiodname' => $currentAcPeriod ? $currentAcPeriod->name : '--',
                    'status'             => $lpUser->status,
                ],
                'next' => [
                    'periodid'           => (int)$nextPeriod->id,
                    'periodname'         => $nextPeriod->name,
                    'subperiodid'        => (int)$nextSubperiod->id,
                    'subperiodname'      => $nextSubperiod->name,
                    'academicperiodid'   => (int)$suggestedAcPeriod->id,
                    'academicperiodname' => $suggestedAcPeriod->name,
                ],
                'advancetype'      => $advanceType,
                'isreactivation'   => $isReactivation,
                'previousstatus'   => $previousStatus,
                'allAcademicPeriods' => $allAcPeriods,
            ];

            if ($dryrun) {
                $response = ['status' => 'success', 'data' => $previewData];
                break;
            }

            // En ejecuciÃ³n (dryrun=0): respetar el periodo lectivo elegido en el dialog
            $overrideAcId = optional_param('academicperiodid', 0, PARAM_INT);
            if ($overrideAcId && $overrideAcId !== (int)$suggestedAcPeriod->id) {
                $override = $DB->get_record('gmk_academic_periods', ['id' => $overrideAcId]);
                if ($override) {
                    $suggestedAcPeriod = $override;
                }
            }

            // Ejecutar actualizaciÃ³n atÃ³mica
            $transaction = $DB->start_delegated_transaction();
            try {
                $errorMsg = '';
                $ok = \local_grupomakro_progress_manager::update_student_subperiod(
                    $userid, $planid, $nextSubperiod->id, null, $errorMsg
                );
                if (!$ok) {
                    throw new Exception('Error al actualizar nivel/bloque: ' . $errorMsg);
                }
                $DB->set_field('local_learning_users', 'academicperiodid', $suggestedAcPeriod->id,
                    ['userid' => $userid, 'learningplanid' => $planid]);
                $DB->set_field('local_learning_users', 'timemodified', time(),
                    ['userid' => $userid, 'learningplanid' => $planid]);

                $droppedIds = [];
                $suspensionRow = null;
                $odooResult = null;
                if ($isReactivation) {
                    // 1) Des-matricular cualquier curso activo y registrar movimientos.
                    $droppedIds = \local_grupomakro_progress_manager::drop_active_courses_for_user(
                        $userid,
                        'student_reactivated',
                        $USER->id ?? 2
                    );
                    // 2) Flip status a activo en TODOS los planes del usuario.
                    $DB->set_field('local_learning_users', 'status', 'activo',
                        ['userid' => $userid]);
                    // 3) Reflejar en el profile field institucional.
                    require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/student/update_student_status.php');
                    \local_grupomakro_core\external\student\update_student_status::write_profile_field($userid, 'studentstatus', 'Activo');
                    // 4) Insertar fila de auditoria.
                    $suspensionRow = new stdClass();
                    $suspensionRow->userid                 = $userid;
                    $suspensionRow->status                 = 'renovacion';
                    $suspensionRow->reason                 = 'ReactivaciÃ³n automÃ¡tica al renovar (estado previo: ' . $previousStatus . ')';
                    $suspensionRow->targetperiodid         = $suggestedAcPeriod->id;
                    $suspensionRow->active_courses_dropped = json_encode($droppedIds);
                    $suspensionRow->usermodified           = $USER->id ?? 2;
                    $suspensionRow->timecreated            = time();
                    $suspensionRow->origin                 = 'lxp';
                    $suspensionRow->details                = json_encode([
                        'is_reactivation' => true,
                        'previous_status' => $previousStatus,
                        'academic_period' => [
                            'id'   => (int)$suggestedAcPeriod->id,
                            'name' => $suggestedAcPeriod->name,
                        ],
                        'plans_processed' => [(int)$planid],
                        'next_subperiod'  => [
                            'id'   => (int)$nextSubperiod->id,
                            'name' => $nextSubperiod->name,
                        ],
                    ]);
                    $suspensionId = $DB->insert_record('gmk_student_suspension', $suspensionRow);

                    // 5) Propagar la reactivación a Odoo via Express (best-effort,
                    //    post-commit). Same error envelope as the wizard's
                    //    dispatch_odoo_action so the result can be persisted on
                    //    the suspension row.
                    require_once($CFG->dirroot . '/local/grupomakro_core/classes/local/status_change_manager.php');
                    $reactivationReason = trim(($suspensionRow->reason ?? '') . ' | Plan: ' . ($currentPeriod->name ?? '') . ' | Periodo lectivo sugerido: ' . $suggestedAcPeriod->name);
                    $userRow = $DB->get_record('user', ['id' => $userid], 'id, username, firstname, lastname, email');
                    $userRow->vat = \local_grupomakro_status_change_manager::get_user_vat($userid);
                    $odooResult = \local_grupomakro_status_change_manager::dispatch_odoo_reactivation_public(
                        $userRow,
                        $reactivationReason,
                        $USER->id ?? 2
                    );
                    if (!empty($odooResult)) {
                        $row = $DB->get_record('gmk_student_suspension', ['id' => $suspensionId]);
                        $details = json_decode($row->details ?? '{}', true) ?: [];
                        $details['odoo_result'] = $odooResult;
                        $row->details = json_encode($details);
                        $DB->update_record('gmk_student_suspension', $row);
                    }
                }

                $transaction->allow_commit();
                $response = [
                    'status'  => 'success',
                    'message' => $isReactivation
                        ? 'Estudiante reactivado correctamente.'
                        : 'RenovaciÃ³n aplicada correctamente.',
                    'data'    => array_merge($previewData, [
                        'isreactivation' => $isReactivation,
                        'previousstatus' => $previousStatus,
                        'newstatus'      => 'activo',
                        'droppedcourses' => $droppedIds,
                    ]),
                ];
            } catch (Exception $e) {
                $transaction->rollback($e);
                $response = ['status' => 'error', 'message' => $e->getMessage()];
            }
            break;

        default:
            if (strpos($action, 'local_grupomakro_diploma_') === 0) {
                require_once($CFG->dirroot . '/local/grupomakro_core/classes/external/diploma/dispatcher.php');
                $sub = substr($action, strlen('local_grupomakro_diploma_'));
                $response = \local_grupomakro_core\external\diploma\dispatcher::dispatch($sub);
                break;
            }
            // Generic fallback: resolve local_grupomakro_* actions to their
            // registered external_functions class and invoke ::execute() with
            // the args posted by the Vue components. Capabilities are enforced
            // inside each WS class via require_capability() in its execute().
            if (strpos($action, 'local_grupomakro_') === 0) {
                $fn = $DB->get_record('external_functions', ['name' => $action]);
                if ($fn && !empty($fn->classname)) {
                    require_once($CFG->dirroot . '/local/grupomakro_core/locallib.php');
                    require_once($CFG->libdir . '/externallib.php');
                    $classname = $fn->classname;
                    if (class_exists($classname) && is_subclass_of($classname, 'external_api')) {
                        // Use the raw JSON payload so that parameter names and
                        // types (int / bool / string) are preserved exactly as
                        // the Vue component sent them.
                        $rawInput = file_get_contents('php://input');
                        $jsonData = $rawInput ? json_decode($rawInput, true) : null;
                        $args = ($jsonData && isset($jsonData['args']) && is_array($jsonData['args']))
                            ? $jsonData['args']
                            : [];
                        // Compat: algunos componentes Vue (notablemente
                        // withdrawalRequestsPanel.js) envian el body directo
                        // sin anidar bajo "args". En ese caso, las keys quedan
                        // en $_POST (lineas 52-54 de este archivo las copian
                        // ahi) y podemos reconstruir $args desde ahi. Excluimos
                        // 'action' y 'sesskey' que son del dispatcher, no del WS.
                        // Only when the body carried no "args" key at all: an
                        // explicit empty args ({}) is a WS without parameters
                        // (e.g. the Bienestar lists), and copying $_POST there
                        // injected 'args' itself -> "Unexpected keys (args)".
                        $hasargskey = is_array($jsonData) && array_key_exists('args', $jsonData);
                        if (empty($args) && !$hasargskey) {
                            foreach ($_POST as $k => $v) {
                                if ($k === 'action' || $k === 'sesskey' || $k === 'args') {
                                    continue;
                                }
                                $args[$k] = $v;
                            }
                        }
                        // external_api::call_external_function validates the
                        // parameter names and types against the WS's
                        // execute_parameters() definition, then invokes
                        // execute() correctly. Its return shape is always
                        // ['error' => bool, 'data' => <wsresult> | 'exception' => obj],
                        // so we unwrap here to expose just the WS result under
                        // r.data.data as the rest of ajax.php does.
                        $wrapper = external_api::call_external_function(
                            $action, $args, false);
                        if (!empty($wrapper['error'])) {
                            $exc = is_object($wrapper['exception'] ?? null)
                                ? $wrapper['exception'] : null;
                            // Prefer debuginfo when present so the admin sees the
                            // offending field name (validate_parameters throws
                            // invalid_parameter_exception with only a generic
                            // message in getMessage() and the param info in
                            // debuginfo).
                            $msg = $exc->message ?? 'unknown error';
                            if (!empty($exc->debuginfo) && $exc->debuginfo !== $exc->message) {
                                $msg = $msg . ' [' . $exc->debuginfo . ']';
                            }
                            $response = [
                                'status' => 'error',
                                'message' => $msg,
                                'data' => null,
                            ];
                        } else {
                            $response = [
                                'status' => 'success',
                                'data' => $wrapper['data'] ?? null,
                                'message' => null,
                            ];
                        }
                        break;
                    }
                }
            }
            $response['message'] = 'Action not found: ' . $action;
            break;
    }
} catch (Throwable $e) {
    $response['status'] = 'error';
    $response['message'] = $e->getMessage();
    if (function_exists('gmk_log')) {
        gmk_log("AJAX ERROR [{$action}]: " . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    }
}

$output = ob_get_clean();
// If there was some unexpected output, we might want to log it or ignore it.
// For now, prioritize returning clean JSON.

header('Content-Type: application/json');
echo json_encode($response);
die();


