<?php
// This file is part of local_grupomakro_core. Aula virtual v332 (hilo H7).
//
// acadComponentes: con tareas o evaluaciones publicadas, los componentes
// «tareas» y «pruebas» de la nota se calculan solos. Lo consume H6 (notas y acta).

namespace local_grupomakro_core\aula;

defined('MOODLE_INTERNAL') || die();

class componentes {

    /**
     * Por alumno: ['tareas' => 0–100|null, 'pruebas' => 0–100|null, 'auto' => ['tareas' => bool, 'pruebas' => bool],
     *              'detalle' => ['tareas' => [cmid => nota|null], 'pruebas' => [cmid => nota|null]]]
     */
    public static function de_clase(actor $a, int $classid, int $ahora = 0): array {
        global $DB;
        $ahora = $ahora ?: time();
        $clase = base::clase($classid);
        base::exigir_ver_grupo($clase, $a);
        $alumnos = base::alumnos($clase);

        $tareas = [];
        $cms = contenido::cms_de_clase($clase, 'assign');
        // La versión del módulo de otra carrera no es del estudiante: ni pendiente ni 0.
        $ajenas = carrera::ajenas($clase, $cms, $alumnos);
        foreach ($cms as $cm) {
            if (!$cm->visible) {
                continue; // Borrador del docente: aún no cuenta (acadPromTareas ignora borradores).
            }
            $as = $DB->get_record('assign', ['id' => $cm->instance], 'id, duedate, grade');
            $tareas[$cm->id] = $as;
        }
        foreach (tarea::anuladas(array_keys($tareas)) as $cmid) {
            unset($tareas[$cmid]); // Anulada: no cuenta aunque alguien la vuelva a mostrar en Moodle.
        }
        $evals = [];
        foreach (contenido::cms_de_clase($clase, 'quiz') as $cm) {
            if (!$cm->visible) {
                continue;
            }
            $evals[$cm->id] = $DB->get_record('quiz', ['id' => $cm->instance], 'id, timeclose, sumgrades, grade');
        }

        // Cada estudiante con su propio plazo: con el suyo activo, lo que no ha entregado sigue pendiente y no cuenta 0.
        $modinfo = get_fast_modinfo((int)$clase->corecourseid);
        $limites = [];
        foreach ($tareas as $cmid => $as) {
            $limites[$cmid] = plazo::de_tarea($modinfo->get_cm($cmid), $as, $alumnos);
        }
        foreach ($evals as $cmid => $q) {
            $limites[$cmid] = plazo::de_eval($modinfo->get_cm($cmid), $q, $alumnos);
        }

        $out = [];
        foreach ($alumnos as $uid) {
            $nt = [];
            foreach ($tareas as $cmid => $as) {
                if (isset($ajenas[$uid][$cmid])) {
                    continue;
                }
                $sub = $DB->get_record('assign_submission', ['assignment' => $as->id, 'userid' => $uid, 'latest' => 1], 'id, status');
                $entregada = $sub && $sub->status === 'submitted';
                $g = $DB->get_field('assign_grades', 'grade', ['assignment' => $as->id, 'userid' => $uid], IGNORE_MULTIPLE);
                $nota = ($g !== false && $g !== null && (float)$g >= 0) ? round((float)$g * 100 / ((float)$as->grade ?: 100), 2) : null;
                $nt[$cmid] = reglas::nota_tarea($nota, $entregada, $limites[$cmid][$uid], $ahora);
            }
            $ne = [];
            foreach ($evals as $cmid => $q) {
                $at = $DB->get_records('quiz_attempts', ['quiz' => $q->id, 'userid' => $uid, 'preview' => 0, 'state' => 'finished'],
                    'sumgrades DESC', 'id, sumgrades', 0, 1);
                $at = $at ? reset($at) : null;
                $nota = ($at && (float)$q->sumgrades > 0) ? round((float)$at->sumgrades / (float)$q->sumgrades * 100, 2) : null;
                $cerrada = $limites[$cmid][$uid] > 0 && $ahora >= $limites[$cmid][$uid];
                $ne[$cmid] = reglas::nota_eval($nota, $at !== null, $cerrada);
            }
            [$pt, $autot] = reglas::promedio(array_values($nt));
            [$pe, $autoe] = reglas::promedio(array_values($ne));
            $out[] = [
                'userid' => $uid, 'nombre' => base::nombre_usuario($uid),
                'tareas' => $pt, 'pruebas' => $pe, 'auto' => ['tareas' => $autot, 'pruebas' => $autoe],
                'detalle' => ['tareas' => $nt, 'pruebas' => $ne],
            ];
        }
        return ['classid' => (int)$classid, 'tareas' => count($tareas), 'evaluaciones' => count($evals), 'alumnos' => $out];
    }
}
