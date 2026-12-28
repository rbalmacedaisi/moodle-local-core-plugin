<?php
// This file is part of local_grupomakro_core. Aula virtual v332 (hilo H7).
//
// Módulos con una versión por carrera (Ramiro, 28-dic-2026: «cuando la carrera sea soldadura aparezca el módulo de
// buzos, cuando sea de otras carreras el que no dice para buzo»). El módulo es una sola clase con dos tareas en su
// sección: «INFORMÁTICA APLICADA (MÓDULO)» y «INFORMÁTICA APLICADA (MÓDULO) PARA BUZOS». En Moodle nada más que el
// nombre dice de quién es cada una, y así se reconoce: mismo nombre que la general más «PARA» y la carrera (el «PARA» sobra
// si la general dice MÓDULO). Los módulos nuevos de las materias de VERSIONES nacen con las dos (module_grading).
//
// Manda la carrera del estudiante, no la de la clase, que mezcla carreras. La bandeja del docente repite esta regla en
// isi-api (src/modulos/aula/carreras.js): si cambia aquí, cambia allá.

namespace local_grupomakro_core\aula;

defined('MOODLE_INTERNAL') || die();

class carrera {

    /** Cómo se nombra cada carrera en el título de la versión (sin tildes, en mayúsculas) → carreras v332. */
    const PALABRAS = [
        '/\b(BUZOS?|BUCEO|SOLDAD\w*)\b/' => ['SSA', 'BUC'],
        '/\bODONTOLOG\w*\b/' => ['ODO'],
        '/\bLOGISTICA\b/' => ['LCI'],
        '/\b(AZAFATAS?|TRIPULANTES?)\b/' => ['TCP'],
        '/\bTOPOGRAF\w*\b/' => ['TOP'],
        '/\bELECTRIC\w*\b/' => ['ELE'],
    ];

    /**
     * Materias (shortname del curso) cuyos módulos nuevos nacen con versiones por carrera → cómo termina su nombre.
     * Ramiro, 28-dic-2026: Informática, desde los próximos módulos; los que ya estaban abiertos quedan como están.
     */
    const VERSIONES = ['INFOA' => ['PARA BUZOS']];
    const VERSIONES_DESDE = 1798493700; // 28-dic-2026 21:35 UTC

    /** Plan de Moodle de las carreras que no están en modulos::PLANES_PROG, por si falta la configuración aula_planes_prog. */
    const PLANES = [9 => 'TOP', 10 => 'ODO', 11 => 'ELE'];

    /** Nombre comparable: mayúsculas, sin tildes ni signos. */
    public static function plano(string $nombre): string {
        $t = \core_text::strtoupper(\core_text::specialtoascii($nombre));
        return trim(preg_replace('/[^A-Z0-9]+/', ' ', $t));
    }

    /**
     * Versiones por carrera entre las tareas de un módulo.
     * @param array $nombres [cmid => nombre]
     * @return array [[cmid de la general => [], cmid de la versión => [carreras], ...], ...]
     */
    public static function familias(array $nombres): array {
        $planos = array_map([self::class, 'plano'], $nombres);
        $out = [];
        foreach ($planos as $cmid => $t) {
            $general = null;
            foreach ($planos as $otro => $o) {
                if ($otro !== $cmid && $o !== '' && strpos($t, $o . ' ') === 0
                        && (preg_match('/\bMODULO\b/', $o) || strpos($t, $o . ' PARA ') === 0)
                        && ($general === null || strlen($o) > strlen($planos[$general]))) {
                    $general = $otro;
                }
            }
            if ($general === null) {
                continue;
            }
            $progs = [];
            foreach (self::PALABRAS as $patron => $ps) {
                if (preg_match($patron, substr($t, strlen($planos[$general])))) {
                    $progs = array_merge($progs, $ps);
                }
            }
            if ($progs) {
                $out[$general] = ($out[$general] ?? [$general => []]) + [$cmid => $progs];
            }
        }
        return array_values($out);
    }

    /**
     * Tareas de una familia que NO son del estudiante.
     * La suya es la de su carrera o, si no hay, la general. Lo que ya entregó o tiene nota de otra versión se conserva; y si
     * esa otra ya está aprobada con nota y la suya está vacía, cumplió con ella y no se le pide la suya.
     * @param array $familia [cmid => [carreras]]; $progs carreras del estudiante; $hechas [cmid => nota|null] entregadas o con nota
     */
    public static function sobran(array $familia, array $progs, array $hechas): array {
        $suyas = array_keys(array_filter($familia, fn($ps) => (bool)array_intersect($ps, $progs)));
        if (!$suyas) {
            $suyas = array_keys(array_filter($familia, fn($ps) => !$ps));
        }
        $conotra = false;
        foreach ($hechas as $cmid => $nota) {
            $conotra = $conotra || (isset($familia[$cmid]) && !in_array($cmid, $suyas) && $nota !== null);
        }
        return array_values(array_filter(array_keys($familia), function($cmid) use ($suyas, $hechas, $conotra) {
            return !array_key_exists($cmid, $hechas) && (!in_array($cmid, $suyas) || $conotra);
        }));
    }

    /**
     * Tareas de la clase que no le tocan a cada estudiante.
     * @param \cm_info[] $cms tareas de la clase
     * @return array [userid => [cmid => true]]; vacío si el módulo no tiene versiones por carrera
     */
    public static function ajenas(\stdClass $clase, array $cms, array $userids): array {
        global $DB;
        if (empty($clase->is_module) || count($cms) < 2 || !$userids) {
            return [];
        }
        $nombres = [];
        $instancias = [];
        foreach ($cms as $cm) {
            if ($cm->visible && !$cm->deletioninprogress) {
                $nombres[(int)$cm->id] = (string)$cm->name;
                $instancias[(int)$cm->instance] = (int)$cm->id;
            }
        }
        $nombres = array_diff_key($nombres, array_flip(tarea::anuladas(array_keys($nombres)))); // anulada: no hay versión que hacer
        $familias = self::familias($nombres);
        if (!$familias) {
            return [];
        }
        $progs = self::carreras($userids);
        [$inu, $pu] = $DB->get_in_or_equal($userids);
        [$ina, $pa] = $DB->get_in_or_equal(array_keys($instancias));
        $hechas = [];
        foreach ($DB->get_records_select('assign_submission', "latest = 1 AND status = 'submitted' AND userid $inu AND assignment $ina",
                array_merge($pu, $pa), '', 'id, userid, assignment') as $s) {
            $hechas[(int)$s->userid][$instancias[(int)$s->assignment]] = null;
        }
        // Un 0 sin entrega no es trabajo hecho: es lo que se puso por no entregar la versión de otra carrera.
        foreach ($DB->get_records_select('assign_grades', "grade > 0 AND userid $inu AND assignment $ina",
                array_merge($pu, $pa), '', 'id, userid, assignment, grade') as $g) {
            $hechas[(int)$g->userid][$instancias[(int)$g->assignment]] = (float)$g->grade;
        }
        $out = [];
        foreach ($userids as $u) {
            foreach ($familias as $f) {
                foreach (self::sobran($f, $progs[$u] ?? [], $hechas[$u] ?? []) as $cmid) {
                    $out[$u][$cmid] = true;
                }
            }
        }
        return $out;
    }

    /** Carreras v332 de cada estudiante por todos sus planes de estudio: [userid => [prog, ...]]. */
    private static function carreras(array $userids): array {
        global $DB;
        [$in, $pr] = $DB->get_in_or_equal($userids);
        $out = [];
        foreach ($DB->get_records_select('local_learning_users', "userrolename = 'student' AND learningplanid > 0 AND userid $in",
                $pr, '', 'id, userid, learningplanid') as $r) {
            $plan = (int)$r->learningplanid;
            $ps = modulos::progs_de_plan($plan) ?: (isset(self::PLANES[$plan]) ? [self::PLANES[$plan]] : []);
            $out[(int)$r->userid] = array_merge($out[(int)$r->userid] ?? [], $ps);
        }
        return $out;
    }
}
