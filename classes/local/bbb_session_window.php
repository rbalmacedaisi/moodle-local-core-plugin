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
 * Time limits of a virtual session, shared by the BBB presence sampler and its reconcile.
 *
 * A BBB room stays open while anybody is connected. On 2026-12-18 one participant
 * never left, so the session was not reconciled for days and the whole group stayed
 * absent. The class ends when its schedule (or its teacher) says so, not when the
 * last browser disconnects.
 *
 * @package    local_grupomakro_core
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_grupomakro_core\local;

defined('MOODLE_INTERNAL') || die();

class bbb_session_window {

    /** @var int After the planned end, how long an open room is still taken as class time. */
    const MAX_OVERRUN_SECONDS = 3600;

    /** @var int Overrun tolerated without trimming the window (people saying goodbye). */
    const TRIM_TOLERANCE_SECONDS = 600;

    /**
     * Planned end of the class. A room first used after its scheduled time (class
     * held later than planned) gets the session duration from its real start.
     *
     * @param int $sessdate
     * @param int $duration
     * @param int $firstseen First presence sample, 0 when there is none.
     * @return int
     */
    public static function planned_end(int $sessdate, int $duration, int $firstseen): int {
        $end = $sessdate + $duration;
        return $firstseen >= $end ? $firstseen + $duration : $end;
    }

    /**
     * Whether the room has been open so long after the planned end that the
     * session must be closed for attendance anyway.
     *
     * @param int $plannedend
     * @param int $now
     * @return bool
     */
    public static function is_overdue(int $plannedend, int $now): bool {
        return $now > $plannedend + self::MAX_OVERRUN_SECONDS;
    }

    /**
     * End of the class for the permanence ratio. Normal rooms: the last sample.
     * Rooms that outlived the class: the later of the planned end and the
     * teacher's last sample; if the teacher is the one still connected, the planned end.
     *
     * @param int $lastseen Last sample of anybody.
     * @param int $moderatorlastseen Last sample of a moderator, 0 when there was none.
     * @param int $plannedend
     * @return int
     */
    public static function effective_end(int $lastseen, int $moderatorlastseen, int $plannedend): int {
        $limit = $plannedend;
        if ($moderatorlastseen > $plannedend && !self::is_overdue($plannedend, $moderatorlastseen + self::TRIM_TOLERANCE_SECONDS)) {
            $limit = $moderatorlastseen;
        }
        return $lastseen > $limit + self::TRIM_TOLERANCE_SECONDS ? $limit : $lastseen;
    }

    /**
     * Seconds of class credited to a student: never more than what fits between
     * their arrival and the end of the class.
     *
     * @param int $presentseconds
     * @param int $firstseen
     * @param int $end
     * @return int
     */
    public static function credited_seconds(int $presentseconds, int $firstseen, int $end): int {
        return max(0, min($presentseconds, $end - $firstseen));
    }
}
