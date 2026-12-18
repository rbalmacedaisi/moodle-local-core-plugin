<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Acciones de aprobacion de horarios que antes vivian solo en ajax.php (sesion del navegador) y ahora tambien se
 * usan por web service desde la interfaz v332 (H10). La logica es la misma, movida tal cual: ajax.php llama a estas
 * funciones y los web services de external\admin\planificacion_v332 tambien.
 *
 *  - planned_students: estudiantes planificados de una clase (pre-registro + cola + ya inscritos).
 *  - bulk_enroll: inscribe una seleccion de planificados en la clase (con aviso de cupo).
 *  - approve_period: aprueba todas las clases sin aprobar de un periodo e inscribe a sus planificados.
 *
 * @package    local_grupomakro_core
 * @copyright  2026 Grupo Makro
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_grupomakro_core\local\planning;

defined('MOODLE_INTERNAL') || die();

use stdClass;
use Exception;

class approval_actions {

    /** locallib trae enrolApprovedScheduleStudents, gmk_log y el progress_manager (clase global, sin autoload). */
    private static function boot(): void {
        global $CFG;
        require_once($CFG->dirroot . '/local/grupomakro_core/locallib.php');
        require_once($CFG->dirroot . '/group/lib.php');
    }

    /**
     * @param int $classid
     * @return array respuesta con status, students, already_enrolled y quota
     */
    public static function planned_students(int $classid): array {
        global $DB;
        self::boot();
        // Returns planned students for a class (for bulk enrollment UI).
        // Sources: gmk_class_pre_registration + gmk_class_queue + gmk_course_progre (already enrolled).
        // This ensures students always appear even after their queue records were cleared.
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
        return $response;
    }

    /**
     * @param int $classid
     * @param int[]|mixed $userids
     * @param int $force_over 1 = ampliar el cupo si hace falta
     * @return array respuesta con status (success | quota_exceeded | error) y el detalle
     */
    public static function bulk_enroll(int $classid, $userids, int $force_over = 0): array {
        global $DB;
        self::boot();
        // Enrolls a selection of planned students into their class group and Moodle course.
        // Accepts: classid, userids[] (array of user IDs), force_over_quota (0|1)
        if (!is_array($userids) || empty($userids)) {
            $response = ['status' => 'error', 'message' => 'No se proporcionaron estudiantes.'];
            return $response;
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
            return $response;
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

        $results = \enrolApprovedScheduleStudents($studentsToEnrol, $class);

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

            $alreadyInGroup = (!empty($class->groupid) && \groups_is_member((int)$class->groupid, $uid));
            $shouldSyncProgress = $alreadyInGroup || empty($class->groupid);
            if (!$shouldSyncProgress) {
                continue;
            }

            try {
                \local_grupomakro_progress_manager::assign_class_to_course_progress($uid, $class, true);
                $progresssynced++;
            } catch (\Throwable $t) {
                $progresssyncerrors[] = "userid {$uid}: " . $t->getMessage();
                \gmk_log('bulk_enroll_students progress sync error: userid=' . $uid . ' classid=' . (int)$class->id . ' error=' . $t->getMessage());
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
        return $response;
    }

    /**
     * @param int $periodid
     * @param int $force 1 = aprobar aunque haya clases sobre el quorum
     * @param int $quorumlimit
     * @return array respuesta con status (success | warning) y data
     */
    public static function approve_period(int $periodid, int $force = 0, int $quorumlimit = 40): array {
        global $DB;
        self::boot();
        raise_memory_limit(MEMORY_HUGE);
        \core_php_time_limit::raise(600);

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
            return $response;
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
                    $enrolresults = \enrolApprovedScheduleStudents(array_values($allstudents), $class);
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
        return $response;
    }
}
