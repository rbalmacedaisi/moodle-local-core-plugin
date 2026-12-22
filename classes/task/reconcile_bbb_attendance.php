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
 * Scheduled task: reconciles BBB presence into attendance once a virtual session ends.
 *
 * For each session whose last presence sample is older than the grace window (meeting
 * ended), or whose room is still open long after the class (see bbb_session_window), computes ratio = present_seconds / effective_meeting_duration and marks each
 * student in tiers (>=70% Present, >=40% Late, else Absent). Respects manual marks and is
 * idempotent (reconciled flag). Students never seen in BBB are left untouched for the teacher.
 *
 * @package    local_grupomakro_core
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_grupomakro_core\task;

use core\task\scheduled_task;
use local_grupomakro_core\local\bbb_session_window;

defined('MOODLE_INTERNAL') || die();

class reconcile_bbb_attendance extends scheduled_task {

    /** @var int A meeting is considered ended when no sample arrived for this long. */
    const ENDED_GRACE_SECONDS = 600;

    /** @var int Skip auto-marking when the effective meeting was shorter than this (unreliable ratio). */
    const MIN_MEETING_SECONDS = 600;

    public function get_name() {
        return 'Reconciliar asistencia BBB (70% de permanencia)';
    }

    public function execute() {
        global $DB, $CFG;

        require_once($CFG->dirroot . '/local/grupomakro_core/locallib.php');

        $now = time();

        // Read ratios via the locale-safe sanitizer in locallib.php. The previous
        // direct cast broke for values like "0,70" sent from locales that use
        // comma as decimal separator.
        $presentratio = local_grupomakro_core_bbb_ratio(
            get_config('local_grupomakro_core', 'bbb_attendance_present_ratio'),
            0.70
        );
        $lateratio = local_grupomakro_core_bbb_ratio(
            get_config('local_grupomakro_core', 'bbb_attendance_late_ratio'),
            0.40
        );

        // Enforce ordering: late threshold must be strictly below the present
        // threshold, otherwise no student would ever be marked "late".
        if ($lateratio >= $presentratio) {
            $lateratio = max(0.0, $presentratio - 0.10);
        }

        // Sessions ready to reconcile: the room is empty (last sample past the grace window),
        // or it is still open long after the class ended because somebody never disconnected.
        $sessions = $DB->get_records_sql(
            "SELECT p.attendancesessionid,
                    MIN(p.first_seen) AS minfirst,
                    MAX(p.last_seen)  AS maxlast,
                    MAX(CASE WHEN p.ismoderator = 1 THEN p.last_seen ELSE 0 END) AS modlast,
                    MAX(s.sessdate) AS sessdate,
                    MAX(s.duration) AS duration
               FROM {gmk_bbb_presence} p
          LEFT JOIN {attendance_sessions} s ON s.id = p.attendancesessionid
              WHERE p.reconciled = 0
           GROUP BY p.attendancesessionid"
        );
        $sessions = array_filter($sessions, function ($s) use ($now) {
            if ((int)$s->maxlast < $now - self::ENDED_GRACE_SECONDS) {
                return true;
            }
            if ((int)$s->sessdate <= 0) {
                return false;
            }
            $plannedend = bbb_session_window::planned_end((int)$s->sessdate, (int)$s->duration, (int)$s->minfirst);
            return bbb_session_window::is_overdue($plannedend, $now);
        });
        if (empty($sessions)) {
            return;
        }

        foreach ($sessions as $s) {
            $sessionid = (int)$s->attendancesessionid;
            $end = (int)$s->maxlast;
            if ((int)$s->sessdate > 0) {
                $plannedend = bbb_session_window::planned_end((int)$s->sessdate, (int)$s->duration, (int)$s->minfirst);
                $end = bbb_session_window::effective_end($end, (int)$s->modlast, $plannedend);
            }
            $duration  = $end - (int)$s->minfirst;
            try {
                $this->reconcile_session($sessionid, $duration, $end, $presentratio, $lateratio, $now);
            } catch (\Throwable $e) {
                mtrace("reconcile_bbb_attendance: session $sessionid failed: " . $e->getMessage());
            }
        }
    }

    /**
     * Reconcile a single attendance session from accumulated presence.
     */
    protected function reconcile_session(int $sessionid, int $duration, int $end, float $presentratio, float $lateratio, int $now): void {
        global $DB;

        $session = $DB->get_record('attendance_sessions', ['id' => $sessionid], 'id, attendanceid, groupid');
        if (!$session) {
            // Session no longer exists — mark rows reconciled to stop reprocessing.
            $DB->set_field('gmk_bbb_presence', 'reconciled', 1, ['attendancesessionid' => $sessionid]);
            return;
        }
        $attendanceid = (int)$session->attendanceid;

        $statuses = $this->resolve_statuses($attendanceid);
        if (empty($statuses['present'])) {
            mtrace("reconcile_bbb_attendance: no usable 'present' status for attendance $attendanceid (session $sessionid).");
            $DB->set_field('gmk_bbb_presence', 'reconciled', 1, ['attendancesessionid' => $sessionid]);
            return;
        }

        $members = (int)$session->groupid > 0
            ? array_flip(array_keys($DB->get_records('groups_members', ['groupid' => (int)$session->groupid], '', 'userid')))
            : [];

        $rows   = $DB->get_records('gmk_bbb_presence', ['attendancesessionid' => $sessionid]);
        $marked = 0;
        $overridden = 0;

        if ($duration >= self::MIN_MEETING_SECONDS) {
            foreach ($rows as $row) {
                if ((int)$row->ismoderator === 1) {
                    continue; // Teachers/moderators bound the window but are not marked.
                }
                $uid = (int)$row->userid;
                if (!empty($members) && !isset($members[$uid])) {
                    continue; // Only students of this class group.
                }

                $credited = bbb_session_window::credited_seconds((int)$row->present_seconds, (int)$row->first_seen, $end);
                $ratio = $duration > 0 ? min(1.0, $credited / $duration) : 0.0;
                if ($ratio >= $presentratio) {
                    $statusid = $statuses['present'];
                } else if ($ratio >= $lateratio) {
                    $statusid = $statuses['late'] ?: $statuses['present'];
                } else {
                    $statusid = $statuses['absent'];
                }
                if (empty($statusid)) {
                    continue; // No suitable status (e.g. absent tier missing) — leave for teacher.
                }

                $remarks = 'auto ' . round($presentratio * 100) . '%: '
                    . round($credited / 60) . 'min/'
                    . round($duration / 60) . 'min (' . round($ratio * 100) . '%)';

                $existing = $DB->get_record('attendance_log',
                    ['sessionid' => $sessionid, 'studentid' => $uid]);

                if ($existing) {
                    // Respect marks made by hand or by the reconcile itself (recognizable
                    // by their 'auto N%:' remarks), but OVERRIDE marks coming from the
                    // native mod_attendance absent cron ('sistema registrado automáticamente')
                    // when the student actually had enough presence to attend.
                    $isNativeCronMark = (strpos((string)$existing->remarks, 'sistema registrado') !== false);
                    $isOwnMark         = (strpos((string)$existing->remarks, 'auto ') === 0);

                    if ($isOwnMark) {
                        continue; // Already handled by this reconcile — no churn.
                    }
                    if (!$isNativeCronMark) {
                        continue; // A manual (teacher) mark — never touch it.
                    }

                    // Native cron mark + presence >= late threshold → upgrade to P/R.
                    if ($ratio >= $lateratio) {
                        $existing->statusid  = $statusid;
                        $existing->remarks   = $remarks;
                        $existing->timetaken = $now;
                        $existing->takenby   = 0;
                        $DB->update_record('attendance_log', $existing);
                        $overridden++;
                    }
                    continue;
                }

                $log = new \stdClass();
                $log->sessionid = $sessionid;
                $log->studentid = $uid;
                $log->statusid  = $statusid;
                $log->timetaken = $now;
                $log->remarks   = $remarks;
                $log->statusset = '0';
                $DB->insert_record('attendance_log', $log);
                $marked++;
            }

            if ($marked > 0 || $overridden > 0) {
                $lasttaken = $DB->get_field('attendance_sessions', 'lasttaken', ['id' => $sessionid]);
                if (empty($lasttaken)) {
                    $DB->set_field('attendance_sessions', 'lasttaken', $now, ['id' => $sessionid]);
                    $DB->set_field('attendance_sessions', 'lasttakenby', 0, ['id' => $sessionid]);
                }
            }
            mtrace("reconcile_bbb_attendance: session=$sessionid duration={$duration}s marked=$marked overridden=$overridden.");
        } else {
            mtrace("reconcile_bbb_attendance: session $sessionid effective duration {$duration}s < min; left for teacher.");
        }

        $DB->set_field('gmk_bbb_presence', 'reconciled', 1, ['attendancesessionid' => $sessionid]);
        mtrace("reconcile_bbb_attendance: session=$sessionid duration={$duration}s marked=$marked overridden=$overridden.");
    }

    /**
     * Resolve present / late / absent status ids for an attendance instance.
     * Prefers acronyms P / R / FI, with grade-based fallbacks. Excludes the "unmarked" status.
     *
     * @param int $attendanceid
     * @return array{present:?int, late:?int, absent:?int}
     */
    protected function resolve_statuses(int $attendanceid): array {
        global $DB;

        $all = $DB->get_records_select('attendance_statuses',
            "attendanceid = :aid AND deleted = 0 AND setnumber = 0
               AND (setunmarked = 0 OR setunmarked IS NULL OR setunmarked = '')",
            ['aid' => $attendanceid], 'grade DESC');

        $present = null;
        $late    = null;
        $absent  = null;

        foreach ($all as $st) {
            $ac = strtoupper(trim((string)$st->acronym));
            if ($present === null && $ac === 'P')  { $present = (int)$st->id; }
            if ($late === null && $ac === 'R')     { $late    = (int)$st->id; }
            if ($absent === null && $ac === 'FI')  { $absent  = (int)$st->id; }
        }

        if (!empty($all)) {
            $allv = array_values($all);
            if ($present === null) {
                foreach ($allv as $st) {
                    if ((float)$st->grade > 0) { $present = (int)$st->id; break; }
                }
                if ($present === null) {
                    $present = (int)$allv[0]->id;
                }
            }
            if ($absent === null) {
                $last = end($allv);
                $absent = (int)$last->id;
            }
            if ($late === null) {
                foreach ($allv as $st) {
                    $g = (float)$st->grade;
                    if ((int)$st->id !== $present && (int)$st->id !== $absent && $g > 0) {
                        $late = (int)$st->id;
                        break;
                    }
                }
            }
        }

        return ['present' => $present, 'late' => $late, 'absent' => $absent];
    }
}
