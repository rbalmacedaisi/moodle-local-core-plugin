<?php
namespace local_grupomakro_core\task;

use core\task\scheduled_task;
use moodle_url;

defined('MOODLE_INTERNAL') || die();

class close_expired_schedules extends scheduled_task {

    /**
     * Get the name of the task.
     *
     * @return string
     */
    public function get_name() {
        // In a real plugin, this should be a language string.
        // For now we return a direct string or use get_string if we had it.
        return get_string('taskcloseexpiredschedules', 'local_grupomakro_core');
    }

    /**
     * Execute the task.
     */
    public function execute() {
        global $DB, $CFG;

        mtrace('Starting close_expired_schedules task...');

        // Canonical closure logic (grade recalc + academic status + audit log + grade lock).
        require_once($CFG->dirroot . '/local/grupomakro_core/locallib.php');

        // Current timestamp
        $now = time();

        // Before the "no antes de" date nothing closes on its own: the academic area
        // closes classes by hand from the teachers' reports (2026-VI: 8-ene-2027).
        $notbefore = self::autoclose_not_before();
        if ($notbefore > 0 && $now < $notbefore) {
            mtrace('Automatic close paused until ' . userdate($notbefore, '%Y-%m-%d')
                . ' (autoclose_not_before); classes are closed by hand until then.');
            $this->seal_closed_classes();
            mtrace('Task completed.');
            return;
        }

        // A class is expired once its real end (last day / last session, see
        // course_grade_resolver::class_effective_end) is 7 days behind, or, on the
        // "no antes de" date, once it ended on or before that day (a class with a
        // session that same day closes on the next run, once the session is over).
        $threshold = $now - (7 * DAYSECS);
        $candidates = $DB->get_records_sql(
            "SELECT id, corecourseid, enddate FROM {gmk_class} WHERE closed = 0 AND enddate > 0 AND enddate < :now",
            ['now' => $now]);
        $expired_classes = [];
        foreach ($candidates as $c) {
            $end = \local_grupomakro_core\course_grade_resolver::class_effective_end($DB, $c);
            if ($end < $threshold || ($notbefore > 0 && $end < $notbefore + DAYSECS && $end < $now)) {
                $expired_classes[(int)$c->id] = $c;
            }
        }
        $count = count($expired_classes);

        if ($count === 0) {
            mtrace("No expired schedules found to close.");
            self::save_blocked([]);
            $this->seal_closed_classes();
            mtrace('Task completed.');
            return;
        }

        mtrace("Found $count expired classes. Closing with full grade recalculation + academic status...");

        $closed = 0; $skipped = 0; $failed = 0;
        $blocked = [];
        foreach ($expired_classes as $class) {
            try {
                // Same closure path as manage_courses.php (local_grupomakro_close_class_period):
                // validates weights, auto-marks pending attendance absent, computes final grades,
                // sets academic status in gmk_course_progre, writes gmk_class_closure_log, locks grades.
                $res = gmk_close_class_with_grade_recalc((int)$class->id);

                if (!empty($res['ok'])) {
                    $s = isset($res['summary']) ? $res['summary'] : [];
                    mtrace(sprintf("  class %d: CLOSED — approved=%d failed=%d revalid=%d no_grade=%d",
                        $class->id, $s['approved'] ?? 0, $s['failed'] ?? 0, $s['revalid'] ?? 0, $s['no_grade'] ?? 0));
                    $closed++;
                } else {
                    // Validation failed (e.g. weights != 100%, no gradable items, no CURSANDO students,
                    // or work handed in that still has no grade).
                    // Leave the class OPEN for manual review — never force a wrong close.
                    mtrace("  class {$class->id}: SKIPPED — " . ($res['error'] ?? 'unknown'));
                    $skipped++;
                    if (!empty($res['pending_grading'])) {
                        $blocked[(int)$class->id] = [
                            'students'    => (int)($res['pending_students'] ?? 0),
                            'submissions' => (int)($res['pending_submissions'] ?? 0),
                            'at'          => $now,
                        ];
                    }
                }
            } catch (\Throwable $e) {
                mtrace("  class {$class->id}: ERROR — " . $e->getMessage());
                $failed++;
            }
        }

        self::save_blocked($blocked);
        $notified = $this->notify_teachers($blocked);
        $this->seal_closed_classes();
        mtrace("Finished. closed=$closed skipped=$skipped errors=$failed of $count."
            . " blocked_by_ungraded=" . count($blocked) . " teachers_notified=$notified.");
        mtrace('Task completed.');
    }

    /**
     * Start (00:00, server timezone) of the day set in
     * local_grupomakro_core/autoclose_not_before (YYYY-MM-DD), or 0 when unset.
     */
    public static function autoclose_not_before(): int {
        $raw = trim((string)get_config('local_grupomakro_core', 'autoclose_not_before'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            return 0;
        }
        $d = \DateTime::createFromFormat('Y-m-d H:i:s', $raw . ' 00:00:00', \core_date::get_server_timezone_object());
        return $d ? (int)$d->getTimestamp() : 0;
    }

    /**
     * A closed class must not take work any more. The close locks the gradebook
     * (which stops assignment submissions) and closes the quizzes, but the lock can
     * fail (Moodle refuses to lock an item that still needs a regrade) and older
     * closes did not touch quizzes. Every run re-applies both to any closed class
     * that is still open to submissions.
     */
    protected function seal_closed_classes(): void {
        global $DB;
        $unlocked = $DB->get_fieldset_sql(
            "SELECT DISTINCT c.id FROM {gmk_class} c
               JOIN {grade_items} gi ON gi.categoryid = c.gradecategoryid
              WHERE c.closed = 1 AND c.gradecategoryid > 0 AND gi.locked = 0");
        foreach ($unlocked as $cid) {
            $ok = toggle_class_grade_lock((int)$cid, true);
            mtrace("  closed class $cid: gradebook re-locked " . ($ok ? 'OK' : 'FAILED'));
        }
        $openquiz = $DB->get_fieldset_sql(
            "SELECT DISTINCT c.id FROM {gmk_class} c
               JOIN {grade_items} gi ON gi.categoryid = c.gradecategoryid
                                    AND gi.itemtype = 'mod' AND gi.itemmodule = 'quiz'
               JOIN {quiz} q ON q.id = gi.iteminstance
              WHERE c.closed = 1 AND c.gradecategoryid > 0
                AND (q.timeclose = 0 OR q.timeclose > :now1
                     OR EXISTS (SELECT 1 FROM {quiz_overrides} o WHERE o.quiz = q.id AND o.timeclose > :now2))",
            ['now1' => time(), 'now2' => time()]);
        foreach ($openquiz as $cid) {
            $n = gmk_set_class_quizzes_closed((int)$cid, true);
            mtrace("  closed class $cid: $n quiz(zes) closed");
        }
    }

    /**
     * Classes the task could not close because of ungraded work, as last seen by
     * the task: classid => ['students' => int, 'submissions' => int, 'at' => int].
     * Read by the "Clases sin cerrar" dashboard source. Rewritten on every run, so
     * a class drops out once it is graded and closed.
     */
    public static function get_blocked(): array {
        $raw = get_config('local_grupomakro_core', 'close_blocked_ungraded');
        $map = $raw ? json_decode($raw, true) : [];
        return is_array($map) ? $map : [];
    }

    protected static function save_blocked(array $blocked): void {
        set_config('close_blocked_ungraded', json_encode($blocked), 'local_grupomakro_core');
    }

    /**
     * One message per teacher (main and support) listing their classes that the
     * task could not close because of ungraded work. Sent on every run while the
     * class stays blocked: it is the daily reminder until the work is graded.
     *
     * @return int Teachers the message was handed to.
     */
    protected function notify_teachers(array $blocked): int {
        global $DB;
        if (!$blocked) {
            return 0;
        }
        list($in, $params) = $DB->get_in_or_equal(array_keys($blocked));
        $classes = $DB->get_records_select('gmk_class', "id $in", $params, 'enddate ASC',
            'id, name, enddate, corecourseid, instructorid, supportinstructorid');
        $byTeacher = [];
        foreach ($classes as $c) {
            foreach ([(int)$c->instructorid, (int)($c->supportinstructorid ?? 0)] as $tid) {
                if ($tid > 0) {
                    $byTeacher[$tid][(int)$c->id] = $c;
                }
            }
        }
        $sent = 0;
        foreach ($byTeacher as $tid => $list) {
            $user = \core_user::get_user($tid);
            if (!$user || $user->deleted || $user->suspended) {
                continue;
            }
            $lines = [];
            $items = [];
            foreach ($list as $cid => $c) {
                $n = (int)$blocked[$cid]['submissions'];
                $url = (new moodle_url('/course/view.php', ['id' => (int)$c->corecourseid]))->out(false);
                $lines[] = '- ' . format_string($c->name) . ': ' . $n . ' entrega(s) sin calificar';
                $items[] = '<li>' . s(format_string($c->name)) . ' — <strong>' . $n
                    . ' entrega(s) sin calificar</strong> · <a href="' . s($url) . '">Abrir curso</a></li>';
            }
            $count = count($list);
            $subject = get_string('msg:class_close_blocked:subject', 'local_grupomakro_core', $count);
            $intro = get_string('msg:class_close_blocked:intro', 'local_grupomakro_core', $count);

            $message = new \core\message\message();
            $message->component = 'local_grupomakro_core';
            $message->name = 'class_close_blocked';
            $message->userfrom = \core_user::get_noreply_user();
            $message->userto = $user;
            $message->subject = $subject;
            $message->fullmessage = $intro . "\n\n" . implode("\n", $lines);
            $message->fullmessageformat = FORMAT_PLAIN;
            $message->fullmessagehtml = '<p>' . s($intro) . '</p><ul>' . implode('', $items) . '</ul>';
            $message->smallmessage = $subject;
            $message->notification = 1;
            $message->contexturl = (new moodle_url('/local/grupomakro_core/pages/teacher_dashboard.php'))->out(false);
            $message->contexturlname = get_string('msg:class_close_blocked:contexturlname', 'local_grupomakro_core');
            try {
                if (message_send($message)) {
                    $sent++;
                }
            } catch (\Throwable $e) {
                mtrace("  aviso al docente $tid falló: " . $e->getMessage());
            }
        }
        return $sent;
    }
}
