<?php
// This file is part of local_grupomakro_core. Aula virtual v332.
//
// Plazo de cada estudiante (Ramiro, 28-dic-2026: módulos con plazo activo que el aula daba por vencidos).
// La fecha de la actividad es la general; a un estudiante lo rige la suya cuando la tiene: excepción de usuario o de
// grupo, prórroga de la tarea o plazo de su inscripción al módulo (gmk_module_enrollment). Las prórrogas y el plazo
// del módulo solo alargan. Una actividad sin fecha general sigue sin fecha.

namespace local_grupomakro_core\aula;

defined('MOODLE_INTERNAL') || die();

class plazo {

    /**
     * Regla pura. $general = fecha de la actividad; $excepcion = fecha de la excepción o null si no tiene;
     * $prorroga y $modulo = 0 si no tiene. Devuelve 0 cuando no hay fecha límite.
     */
    public static function calcular(int $general, ?int $excepcion, int $prorroga, int $modulo): int {
        $base = $excepcion ?? $general;
        return $base > 0 ? max($base, $prorroga, $modulo) : 0;
    }

    /** Límite de la tarea por estudiante: [userid => ts]. */
    public static function de_tarea($cm, \stdClass $assign, array $userids): array {
        global $DB;
        if (!$userids) {
            return [];
        }
        [$in, $pr] = $DB->get_in_or_equal($userids);
        $prorrogas = $DB->get_records_select_menu('assign_user_flags', "assignment = ? AND extensionduedate > 0 AND userid $in",
            array_merge([(int)$assign->id], $pr), '', 'userid, extensionduedate');
        // Como Moodle: manda la excepción del usuario y, si no tiene, la primera de sus grupos.
        $propias = $DB->get_records_select_menu('assign_overrides', "assignid = ? AND groupid IS NULL AND userid $in",
            array_merge([(int)$assign->id], $pr), 'id', 'userid, duedate');
        $grupos = [];
        foreach (self::de_grupos('assign_overrides', 'assignid', 'duedate', (int)$assign->id, $userids, 'o.sortorder, o.id') as $f) {
            $grupos += [(int)$f->userid => $f];
        }
        $modulos = self::modulos($cm, $userids);
        $out = [];
        foreach ($userids as $u) {
            $e = array_key_exists($u, $propias) ? $propias[$u] : (isset($grupos[$u]) ? $grupos[$u]->fecha : null);
            $out[$u] = self::calcular((int)$assign->duedate, $e === null ? null : (int)$e, (int)($prorrogas[$u] ?? 0), $modulos[$u] ?? 0);
        }
        return $out;
    }

    /** Cierre de la evaluación por estudiante: [userid => ts]. Si el docente la cerró a mano, está cerrada para todos. */
    public static function de_eval($cm, \stdClass $quiz, array $userids): array {
        global $DB;
        if (!$userids) {
            return [];
        }
        if ($DB->record_exists('gmk_aula_eval', ['cmid' => (int)$cm->id, 'estado' => 'cerrada'])) {
            return array_fill_keys($userids, (int)$quiz->timeclose);
        }
        [$in, $pr] = $DB->get_in_or_equal($userids);
        $propias = $DB->get_records_select_menu('quiz_overrides', "quiz = ? AND groupid IS NULL AND timeclose IS NOT NULL AND userid $in",
            array_merge([(int)$quiz->id], $pr), 'id', 'userid, timeclose');
        // Como Moodle: entre varios grupos vale el cierre más tardío, y 0 es sin cierre.
        $grupos = [];
        foreach (self::de_grupos('quiz_overrides', 'quiz', 'timeclose', (int)$quiz->id, $userids, 'o.id') as $f) {
            if ($f->fecha !== null) {
                $grupos[(int)$f->userid][] = (int)$f->fecha;
            }
        }
        $modulos = self::modulos($cm, $userids);
        $out = [];
        foreach ($userids as $u) {
            $e = $propias[$u] ?? (isset($grupos[$u]) ? (min($grupos[$u]) === 0 ? 0 : max($grupos[$u])) : null);
            $out[$u] = self::calcular((int)$quiz->timeclose, $e === null ? null : (int)$e, 0, $modulos[$u] ?? 0);
        }
        return $out;
    }

    /** Copia de la evaluación con el cierre que rige a ese estudiante. */
    public static function eval_para(\stdClass $quiz, $cm, int $userid): \stdClass {
        $q = clone $quiz;
        $q->timeclose = self::de_eval($cm, $quiz, [$userid])[$userid];
        return $q;
    }

    /** Lleva a Moodle el plazo del módulo del estudiante (prórroga o excepción), sin esperar a la tarea horaria. */
    public static function llevar_a_moodle($cm, int $userid): void {
        global $DB;
        foreach ($DB->get_fieldset_sql(self::sql_modulos('e.id', '= ?'), [(int)$cm->section, time(), $userid]) as $id) {
            \local_grupomakro_core\module_grading::sync_user_deadline((int)$id);
        }
    }

    private static function sql_modulos(string $campos, string $quien): string {
        return "SELECT $campos FROM {gmk_module_enrollment} e JOIN {gmk_class} c ON c.id = e.classid AND c.is_module = 1
                 WHERE c.coursesectionid = ? AND e.status = 'active' AND e.duedate > ? AND e.userid $quien";
    }

    /** Plazo de la inscripción activa al módulo dueño de la sección: [userid => ts]. */
    private static function modulos($cm, array $userids): array {
        global $DB;
        if ((int)$cm->section <= 0) {
            return [];
        }
        [$in, $pr] = $DB->get_in_or_equal($userids);
        return array_map('intval', $DB->get_records_sql_menu(
            self::sql_modulos('e.userid, MAX(e.duedate) AS plazo', $in) . ' GROUP BY e.userid', array_merge([(int)$cm->section, 0], $pr)));
    }

    /** Excepciones de grupo que tocan a esos estudiantes: filas con userid y fecha. */
    private static function de_grupos(string $tabla, string $fk, string $campo, int $id, array $userids, string $orden): array {
        global $DB;
        [$in, $pr] = $DB->get_in_or_equal($userids);
        return $DB->get_records_sql("SELECT gm.id, gm.userid, o.$campo AS fecha FROM {{$tabla}} o JOIN {groups_members} gm ON gm.groupid = o.groupid
             WHERE o.$fk = ? AND o.userid IS NULL AND gm.userid $in ORDER BY $orden", array_merge([$id], $pr));
    }
}
