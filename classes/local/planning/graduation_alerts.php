<?php
// This file is part of Moodle - http://moodle.org/

namespace local_grupomakro_core\local\planning;

defined('MOODLE_INTERNAL') || die();

/**
 * Avisos (SOLO LECTURA) de estudiantes por graduarse a los que les falta una asignatura que no abre en el periodo.
 *
 * Una sola lista para la Proyeccion, el Tablero de horarios y Publicar. No cambia grupos, cupos ni a quien se proyecta:
 * usa el campo 'graduating' del motor, no 'finishing' (que decide prioridades). Motivos:
 *      sin_quorum     egresa y la asignatura no alcanza el minimo en su jornada
 *      nivel_anterior ultimo bimestre, pero le queda un seminario de un cuatrimestre que ya paso: el seminario y lo que no abre
 *      repite         reprobada que no abre en su jornada
 *      salida         necesita una salida al mar (planning_config::outing_subjects) y todavia no esta en ninguna
 *      no_obligatoria necesita para terminar una "no obligatoria" que no esta activada en el periodo
 * Lo que ya se decidio (no abrir, esperar) sale marcado con la decision y no cuenta en los totales.
 */
class graduation_alerts {

    const MOTIVES = ['sin_quorum', 'nivel_anterior', 'repite', 'salida', 'no_obligatoria'];

    /**
     * @param int $periodid
     * @param array $res resultado de demand_engine::compute() con 'exceptions' y 'costing'
     * @param array|null $grouping resultado de group_builder::build(); si falta, se calcula
     * @return array ['min', 'people', 'motives' => [motivo => ['people', 'rows' => [...]]]]
     */
    public static function build($periodid, array $res, array $grouping = null) {
        $rules = planning_config::rules();
        $grouping = $grouping ?? (new group_builder($res, $rules))->build();
        $students = $res['students'];
        // Ya empezado: cuentan las clases reales. Por empezar: tambien los grupos que se proponen hoy.
        $started = (int)($res['period']['start'] ?? 0) > 0 && (int)$res['period']['start'] <= time();
        $real = self::real_classes($periodid);
        $ingroup = [];
        $opens = [];
        if (!$started) {
            foreach ($grouping['groups'] as $g) {
                foreach ($g['students'] as $k) {
                    $ingroup[$k][(int)$g['courseid']] = true;
                }
                if ($g['type'] !== 'modulo') {
                    $opens[(int)$g['courseid'] . '|' . (int)$g['isolated_plan']][$g['jornada']] = true;
                }
            }
        }
        $joined = [];
        foreach ((array)($res['exceptions'] ?? []) as $e) {
            if (($e['mode'] ?? '') === 'juntar') {
                foreach ((array)($e['jornadas'] ?? []) as $j) {
                    $joined[(int)$e['courseid'] . '|' . (int)$e['isolated_plan'] . '|' . $j] = $e['jornada'];
                }
            }
        }
        $special = planning_config::special_subjects();
        $unsched = array_flip(array_map('intval', (array)($res['costing']['unscheduled'] ?? [])));
        $outing = array_flip(array_map('intval', (array)($res['costing']['outing'] ?? [])));
        // Decisiones y cuantos la necesitan, segun el armado de grupos (con las jornadas ya juntadas).
        $isoof = [];
        foreach ($res['demand'] as $d) {
            foreach ($d['students'] as $x) {
                $isoof[$x['key']][(int)$d['courseid']] = (int)$d['isolated_plan'];
            }
        }
        $need = [];
        $alertof = [];
        foreach ($grouping['alerts'] as $a) {
            if (!in_array($a['type'], ['egresa_sin_quorum', 'sin_quorum', 'no_abre', 'espera'], true)) {
                continue;
            }
            $ak = (int)$a['courseid'] . '|' . $a['jornada'] . '|' . ($isoof[$a['key']][(int)$a['courseid']] ?? 0);
            $need[$ak] = ($need[$ak] ?? 0) + 1;
            $alertof[$a['key']][(int)$a['courseid']] = $a + ['ak' => $ak];
        }

        $rows = [];
        $add = function ($motive, $courseid, $name, $jornada, $iso, $need, $k, $decision, $detail) use (&$rows, $students) {
            $s = $students[$k];
            $rk = $courseid . '|' . $jornada . '|' . $iso . '|' . $decision;
            if (!isset($rows[$motive][$rk])) {
                $rows[$motive][$rk] = ['key' => $rk, 'courseid' => $courseid, 'name' => $name, 'jornada' => $jornada ?: 'Sin jornada',
                    'need' => $need, 'decision' => $decision, 'detail' => $detail, 'students' => []];
            }
            $rows[$motive][$rk]['students'][] = ['key' => $k, 'userid' => (int)$s['userid'], 'name' => $s['name'],
                'documento' => $s['documento'], 'planid' => (int)$s['planid'], 'plan' => $s['plan'], 'level' => $s['level']];
        };

        // Salidas al mar: ni jornada ni minimo; falta mientras el estudiante no este en una (aunque ya haya otra programada).
        $trip = [];
        foreach ($res['demand'] as $d) {
            foreach (isset($outing[(int)$d['courseid']]) ? $d['students'] : [] as $x) {
                if (isset($students[$x['key']]) && empty($x['loaded']) && $x['prereq'] !== 'no' && $x['category'] !== 'adelanto') {
                    $trip[(int)$d['courseid']][$x['key']] = $d['name'];
                }
            }
        }
        foreach ($trip as $cid => $list) {
            foreach ($list as $k => $name) {
                if (!empty($students[$k]['graduating'])) {
                    $add('salida', $cid, $name, 'Todas', 0, count($list), $k, '', 'Falta incluirlos en una salida al mar.');
                }
            }
        }
        foreach ($res['demand'] as $d) {
            if (isset($outing[(int)$d['courseid']])) {
                continue;
            }
            $cid = (int)$d['courseid'];
            $iso = (int)$d['isolated_plan'];
            $jor = (string)$d['jornada'];
            $isreal = self::is_open($real, $cid, $iso, $jor);
            $open = $isreal;
            if (!$open && !empty($opens[$cid . '|' . $iso])) {
                $o = $opens[$cid . '|' . $iso];
                $to = $joined[$cid . '|' . $iso . '|' . $jor] ?? $jor;
                $open = isset($o[$jor]) || isset($o[$to]) || isset($o['Sin horario']) || (isset($special[$cid]) && $special[$cid]['merge'] !== 'none');
            }
            $repeaters = count(array_filter($d['students'], function ($x) {
                return $x['category'] === 'repite' && empty($x['loaded']);
            }));
            foreach ($d['students'] as $x) {
                $k = $x['key'];
                $s = $students[$k] ?? null;
                if (!$s || empty($s['graduating']) || !empty($x['loaded']) || $x['prereq'] === 'no' || isset($ingroup[$k][$cid])) {
                    continue;
                }
                if ($x['category'] === 'repite') {
                    if (!$open) {
                        $add('repite', $cid, $d['name'], $jor, $iso, (int)$d['ready'] + $repeaters, $k, '',
                            'Les toca a ' . (int)$d['ready'] . ' y la repiten ' . $repeaters . '.');
                    }
                } else if (!empty($x['flex'])) {
                    if (!$isreal) {
                        $add('no_obligatoria', $cid, $d['name'], $jor, $iso, (int)$d['flex_waiting'], $k, '',
                            'Marcada «no obligatoria»: no se carga si no se activa en este periodo.');
                    }
                } else if (in_array($x['category'], ['nivel', 'atrasada'], true) && !$isreal) {
                    $a = $alertof[$k][$cid] ?? null;
                    $n = $a ? $need[$a['ak']] : (int)$d['ready'];
                    $decided = $a && in_array($a['type'], ['no_abre', 'espera'], true) ? (string)$a['detail'] : '';
                    $why = isset($unsched[$cid]) ? 'No lleva horario: falta cargársela.' : ($n < (int)$rules['min_group']
                        ? 'No alcanza el mínimo de ' . (int)$rules['min_group'] . '.' : 'No tiene clase en este periodo.');
                    $add(empty($s['finishing']) ? 'nivel_anterior' : 'sin_quorum', $cid, $d['name'], $a ? (string)$a['jornada'] : $jor, $iso, $n, $k,
                        $decided, $why);
                }
            }
        }
        // El seminario del cuatrimestre que ya paso: no se programa para ellos, pero sin el no terminan.
        $late = [];
        foreach ($students as $k => $s) {
            foreach (!empty($s['graduating']) ? (array)($s['past_special'] ?? []) : [] as $p) {
                $late[(int)$p['courseid']][] = [$k, $p['name']];
            }
        }
        foreach ($late as $cid => $list) {
            foreach ($list as $x) {
                $add('nivel_anterior', $cid, $x[1], 'Todas', 0, count($list), $x[0], '',
                    'Era de un cuatrimestre anterior y no se programa para ellos: el área académica les carga el registro.');
            }
        }

        $all = [];
        $motives = [];
        foreach (self::MOTIVES as $m) {
            $people = [];
            $list = array_values($rows[$m] ?? []);
            foreach ($list as &$r) {
                usort($r['students'], function ($a, $b) {
                    return strcmp($a['name'], $b['name']);
                });
                foreach ($r['decision'] === '' ? $r['students'] : [] as $s) {
                    $people[$s['userid']] = true;
                    $all[$s['userid']] = true;
                }
            }
            unset($r);
            usort($list, function ($a, $b) {
                return [$a['decision'] !== '', -count($a['students']), $a['name'], $a['jornada']]
                    <=> [$b['decision'] !== '', -count($b['students']), $b['name'], $b['jornada']];
            });
            $motives[$m] = ['people' => count($people), 'rows' => $list];
        }
        return ['min' => (int)$rules['min_group'], 'started' => $started, 'people' => count($all), 'motives' => $motives];
    }

    /** Clases reales del periodo (sin modulos): curso => [[jornada, plan]]. */
    protected static function real_classes($periodid) {
        global $DB;
        $out = [];
        foreach ($DB->get_records_select('gmk_class', 'periodid = ? AND is_module = 0', [(int)$periodid], '',
                'id, corecourseid, shift, learningplanid') as $c) {
            $out[(int)$c->corecourseid][] = [demand_engine::normalize_jornada($c->shift), (int)$c->learningplanid];
        }
        return $out;
    }

    /** Hay una clase real de la asignatura para esa jornada (y esa carrera, si no se mezcla). Sin jornada: vale para todas. */
    protected static function is_open(array $real, $courseid, $iso, $jornada) {
        foreach ($real[$courseid] ?? [] as $c) {
            if (($c[0] === '' || $c[0] === $jornada) && (!$iso || !$c[1] || $c[1] === $iso)) {
                return true;
            }
        }
        return false;
    }
}
