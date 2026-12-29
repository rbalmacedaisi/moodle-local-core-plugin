<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Publicacion del tablero de horarios de la linea de tiempo (fase D). SOLO AGREGA:
 *
 *  - Grupos del tablero: crea cada clase como la crea el Planificador Academico al publicar (gmk_class sin aprobar,
 *    estudiantes en la cola gmk_class_queue, sesion en gmk_class_schedules con sus fechas, y luego grupo, seccion y
 *    actividades de Moodle). La aprobacion (que inscribe a los estudiantes) sigue siendo del area academica.
 *    Nunca modifica ni borra clases existentes. Si falla la creacion de las estructuras de Moodle de una clase, esa
 *    clase se borra completa (como create_class) y se informa.
 *  - Modulos decididos en la proyeccion y asignaturas sin horario (practica profesional): por el mismo flujo de
 *    modulos (enroll_module) sin pago, en el periodo planificado y con plazo al fin del bloque de clases.
 *
 * Lo publicado queda registrado en gmk_academic_periods.configsettings['board_published'] para no repetirlo.
 * Antes de escribir se recalcula todo en el servidor (choques duros incluidos) y se exige que el borrador del tablero
 * sea exactamente la version que el usuario reviso.
 *
 * @package    local_grupomakro_core
 * @copyright  2026 Grupo Makro
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_grupomakro_core\local\planning;

use local_grupomakro_core\local\scheduler_settings;

defined('MOODLE_INTERNAL') || die();

class publisher {

    /** Nombres de dia como los guarda gmk_class_schedules (sin tilde). */
    /** Modalidades de clase (gmk_class.type): 0 presencial, 1 virtual, 2 mixta. */
    const MODES = [0 => 'Presencial', 1 => 'Virtual', 2 => 'Mixta'];
    const DAYKEY = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miercoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sabado', 7 => 'Domingo'];

    /** Modalidad elegida en una ficha: 0, 1 o 2; null si no se definio. Nunca se supone presencial (Ramiro, 29-dic-2026). */
    public static function mode_of($it) {
        $m = is_array($it) ? ($it['mode'] ?? null) : null;
        return is_numeric($m) && isset(self::MODES[(int)$m]) ? (int)$m : null;
    }

    /**
     * Lo que le falta a una clase para publicarse: su modalidad, y el aula si es presencial o mixta (salvo que se marque
     * que se da fuera del instituto). El docente no: se puede publicar sin docente y asignarlo despues.
     *
     * @return array [] o alguno de 'modalidad', 'aula'
     */
    public static function missing($mode, $offsite, array $roomids) {
        if ($mode === null) {
            return ['modalidad'];
        }
        return $mode !== 1 && !$offsite && in_array(0, array_map('intval', $roomids), true) ? ['aula'] : [];
    }

    /** Texto de lo que falta, para la pantalla y los mensajes. */
    const MISSING = ['modalidad' => 'Falta definir la modalidad (presencial, virtual o mixta).',
        'aula' => 'Falta el aula (o marcar que se da fuera del instituto).'];

    /** Tiempo maximo de trabajo por llamada (el servidor corta las peticiones a los 120 s). */
    const TIME_BUDGET = 70;

    /**
     * Lo ya publicado: ['groups' => [key => classid], 'modules' => [courseid => [userid => classid]],
     * 'pending' => [key => classid]] ('pending': clase empezada y aun no terminada; si queda ahi, la publicacion se corto a medias).
     */
    public static function published($periodid) {
        global $DB;
        $cfg = json_decode((string)$DB->get_field('gmk_academic_periods', 'configsettings', ['id' => $periodid]), true);
        $p = is_array($cfg) && !empty($cfg['board_published']) ? $cfg['board_published'] : [];
        return ['groups' => (array)($p['groups'] ?? []), 'modules' => (array)($p['modules'] ?? []), 'pending' => (array)($p['pending'] ?? [])];
    }

    protected static function save_published($periodid, array $pub) {
        global $DB, $USER;
        $cfg = json_decode((string)$DB->get_field('gmk_academic_periods', 'configsettings', ['id' => $periodid]), true);
        if (!is_array($cfg)) {
            $cfg = [];
        }
        $cfg['board_published'] = ['groups' => (object)$pub['groups'], 'modules' => (object)$pub['modules'],
            'pending' => (object)($pub['pending'] ?? []), 'updated' => time()];
        $DB->update_record('gmk_academic_periods', (object)['id' => $periodid,
            'configsettings' => json_encode($cfg, JSON_UNESCAPED_UNICODE), 'usermodified' => $USER->id, 'timemodified' => time()]);
    }

    /** Fechas de clase por jornada: inicio de la jornada y fin del bloque (o de los dos bloques si es cuatrimestral). */
    public static function dates($period, $calendar, $jornada, $long) {
        $js = planning_config::jornada_starts($period);
        $start = (int)($js[$jornada] ?? 0);
        if (!$start) {
            $start = $calendar && $calendar->block1start ? (int)$calendar->block1start : (int)$period->startdate;
        }
        if ($long) {
            $end = $calendar && $calendar->block2end ? (int)$calendar->block2end : $start + 16 * 7 * 86400 - 1;
        } else {
            $end = $calendar && $calendar->block1end ? (int)$calendar->block1end : $start + 8 * 7 * 86400 - 1;
        }
        return [usergetmidnight($start), usergetmidnight($end) + 86399];
    }

    /**
     * Calendario de clases de una jornada: por dia de la semana, las primeras N semanas academicas (planning_config::
     * class_weeks, 7 por defecto) sin contar festivos, desde el inicio de la jornada y antes de la ultima semana del
     * bloque, que es de revalidas. Las de cuatrimestre completo suman las del segundo bloque.
     *
     * @return array [desde, hasta, [dia => [Y-m-d, ...]]]
     */
    public static function class_calendar($period, $calendar, $jornada, $long, array $holidays) {
        $weeks = planning_config::class_weeks();
        list($from) = self::dates($period, $calendar, $jornada, false);
        $b1end = $calendar && $calendar->block1end ? (int)$calendar->block1end : $from + 8 * 7 * 86400 - 1;
        $blocks = [[$from, $b1end - 7 * 86400]];
        if ($long) {
            $b2start = $calendar && $calendar->block2start ? (int)$calendar->block2start : $b1end + 1;
            $b2end = $calendar && $calendar->block2end ? (int)$calendar->block2end : $b2start + 8 * 7 * 86400 - 1;
            $blocks[] = [$b2start, $b2end - 7 * 86400];
        }
        $days = [];
        foreach ([1, 2, 3, 4, 5, 6, 7] as $dn) {
            $days[$dn] = [];
            foreach ($blocks as $b) {
                $days[$dn] = array_merge($days[$dn], array_slice(self::session_dates($dn, $b[0], $b[1], 0, 0, $holidays), 0, $weeks));
            }
        }
        $all = array_merge(...array_values($days));
        sort($all);
        $to = $all ? strtotime(end($all) . ' 23:59:59') : $b1end;
        return [$from, $to, $days];
    }

    /** Fechas (Y-m-d) del dia de la semana entre inicio y fin, sin festivos, hasta cubrir las horas de la carga. */
    /** Fechas de la semana de revalidas (ultima semana del bloque 1) para un dia de la semana. */
    public static function revalida_dates($period, $calendar, $jornada, $day, array $holidays) {
        list($from) = self::dates($period, $calendar, $jornada, false);
        $b1end = $calendar && $calendar->block1end ? (int)$calendar->block1end : $from + 8 * 7 * 86400 - 1;
        return self::session_dates($day, $b1end - 7 * 86400 + 1, $b1end, 0, 0, $holidays);
    }

    public static function session_dates($day, $from, $to, $minutes, $hours, array $holidays) {
        $out = [];
        $d = usergetmidnight($from);
        while ((int)date('N', $d) !== (int)$day) {
            $d = strtotime('+1 day', $d);
        }
        for (; $d <= $to; $d = strtotime('+7 days', $d)) {
            $ymd = date('Y-m-d', $d);
            if (!isset($holidays[$ymd])) {
                $out[] = $ymd;
            }
        }
        if ($hours > 0 && $minutes > 0) {
            $need = (int)ceil($hours * 60 / $minutes);
            if ($need > 0 && count($out) > $need) {
                $out = array_slice($out, 0, $need);
            }
        }
        return $out;
    }

    /**
     * Plan de publicacion (SOLO LECTURA): que se crearia, que esta bloqueado y por que.
     *
     * @return array ['ok', 'message', 'version', 'groups' => [...], 'modules' => [...], 'unscheduled' => [...], 'totals' => [...]]
     */
    public static function plan($periodid) {
        global $DB;
        $period = $DB->get_record('gmk_academic_periods', ['id' => $periodid]);
        if (!$period) {
            return ['ok' => false, 'message' => 'El periodo no existe.'];
        }
        $saved = planning_config::saved_proposal($periodid);
        if (!$saved) {
            return ['ok' => false, 'message' => 'No hay propuesta de grupos guardada.'];
        }
        $draft = schedule_board::draft($periodid);
        if (!$draft['version']) {
            return ['ok' => false, 'message' => 'El tablero de horarios no tiene un borrador guardado.'];
        }
        $calendar = $DB->get_record('gmk_academic_calendar', ['academicperiodid' => $periodid]);
        $res = (new demand_engine($periodid))->compute();
        if (!empty($res['error'])) {
            return ['ok' => false, 'message' => $res['error']];
        }
        $res['exceptions'] = array_values(planning_config::exceptions($periodid));
        $res['costing'] = planning_config::costing($periodid, (int)$res['period']['start']);
        $board = schedule_board::load($periodid, $res);
        $draft['items'] = $board['draft']['items'];   // con lo publicado ubicado segun la clase real
        $pub = self::published($periodid);
        $cfg = $board['config'];
        $pad = max(0, (int)$cfg['interval']);
        $holidays = [];
        foreach (scheduler_settings::get_holidays() as $h) {
            $holidays[date('Y-m-d', (int)$h->date)] = $h->name;
        }
        $teachers = [];
        foreach ($board['teachers'] as $t) {
            $teachers[$t['id']] = $t;
        }
        $rooms = [];
        foreach ($board['rooms'] as $r) {
            $rooms[$r['id']] = $r;
        }
        $students = [];
        foreach ($res['students'] as $s) {
            $students[(int)$s['userid']][] = $s;
        }
        // Ocupacion: clases existentes (menos las que publico este tablero, que se cuentan como grupos) + grupos.
        $pubclass = array_flip(array_map('intval', array_values($pub['groups'])));
        $occ = [];
        foreach ($board['fixed'] as $f) {
            if (isset($pubclass[(int)$f['id']])) {
                continue;
            }
            foreach ($f['sessions'] as $x) {
                $occ[] = ['id' => 'c' . $f['id'], 'courseid' => (int)$f['courseid'], 'name' => $f['name'], 'day' => $x['day'], 'start' => $x['start'], 'end' => $x['end'],
                    'teacherid' => (int)$f['teacherid'], 'roomid' => (int)$x['roomid'], 'users' => array_flip($f['userids']),
                    'from' => (int)$f['initdate'], 'to' => (int)$f['enddate']];
            }
        }
        // Cada grupo tiene una o varias fichas (partes semanales); cada ficha, sus fechas exactas (semana de inicio + sesiones).
        $rows = [];
        $cards = [];
        $today = date('Y-m-d');
        $mingroup = (int)planning_config::rules()['min_group'];
        foreach ($board['groups'] as $g) {
            list($from, $to) = self::dates($period, $calendar, $g['jornada'], $g['long']);
            $cal = $board['calendars'][$g['cal']]['days'] ?? [];
            $row = ['key' => $g['key'], 'courseid' => $g['courseid'], 'name' => $g['name'], 'jornada' => $g['jornada'],
                'number' => $g['number'], 'of' => $g['of'], 'size' => $g['size'], 'userids' => $g['userids'], 'levels' => $g['levels'],
                'plans' => $g['plans'], 'long' => $g['long'], 'hours' => $g['hours'], 'from' => $from, 'to' => $to,
                'cards' => [], 'day' => 0, 'start' => 0, 'end' => 0, 'teacherid' => 0, 'roomid' => 0, 'teacher' => '', 'room' => '',
                'dates' => [], 'classid' => (int)($pub['groups'][$g['key']] ?? 0), 'blocks' => [], 'warnings' => [],
                'event' => (string)($g['event'] ?? ''), 'yields' => !empty($g['yields']), 'student_conflicts' => [],
                'extra' => !empty($g['extra']), 'planid' => (int)($g['planid'] ?? 0), 'isolated_plan' => (int)($g['isolated_plan'] ?? 0)];
            if (!empty($g['noprereq'])) {
                $row['warnings'][] = $g['noprereq'] . ' estudiante(s) de la propuesta no se cargan: tienen la prelación pendiente.';
            }
            $rk = (int)$g['courseid'] . '|' . trim((string)$g['jornada']) . '|' . (int)($g['isolated_plan'] ?? 0);
            foreach ($res['exceptions'] as $e) {
                if ($e['key'] === $rk && in_array($e['mode'], ['cerrar', 'modulo'], true) && !$row['classid']) {
                    $row['blocks'][] = $e['mode'] === 'cerrar' ? 'Se decidió no abrir esta asignatura en esta jornada (Próximo periodo).'
                        : 'Se decidió como módulo sin horario (Próximo periodo): no se crea como clase.';
                }
            }
            // v332 (H10, A295): TI puede quitar una materia del plan; el borrador del tablero la conserva. No se publica
            // (create_group_class la colgaría de otro plan que tenga el mismo curso).
            $gplans = array_values(array_unique(array_filter(array_map('intval', array_merge((array)($g['plans'] ?? []), [(int)($g['planid'] ?? 0)])))));
            if ($gplans && !$row['classid']) {
                list($insql, $inp) = $DB->get_in_or_equal($gplans, SQL_PARAMS_NAMED, 'pl');
                if (!$DB->record_exists_select('local_learning_courses', "courseid = :cid AND learningplanid $insql", ['cid' => (int)$g['courseid']] + $inp)) {
                    $row['blocks'][] = 'La asignatura ya no está en el plan de su carrera (la quitaron del plan): quite este grupo del tablero o vuelva a agregarla al plan.';
                }
            }
            $half = (int)($pub['pending'][$g['key']] ?? 0);
            if ($half && !$row['classid'] && $DB->record_exists('gmk_class', ['id' => $half])) {
                $row['blocks'][] = 'La publicación anterior de este grupo se cortó a medias (clase ' . $half . ', incompleta). '
                    . 'Hay que revisarla y limpiarla antes de volver a publicarlo.';
                $row['half'] = $half;
            }
            if ($row['classid'] && !$DB->record_exists('gmk_class', ['id' => $row['classid']])) {
                $row['warnings'][] = 'Se había publicado como clase ' . $row['classid'] . ' pero esa clase ya no existe (fue borrada); no se vuelve a crear sola.';
            }
            $tids = [];
            // Modalidad del grupo (0 presencial, 1 virtual, 2 mixta): la de sus fichas (el tablero la pone igual en todas). null = sin definir.
            $gmode = null;
            $offsite = false;
            foreach ($g['parts'] as $pt) {
                $gmode = $gmode ?? self::mode_of($draft['items'][$pt['key']] ?? null);
                $offsite = $offsite || !empty($draft['items'][$pt['key']]['offsite']);
            }
            $offsite = $offsite && $gmode !== 1;
            $row['mode'] = $gmode;
            $row['modelabel'] = $gmode === null ? 'Sin definir' : self::MODES[$gmode];
            $row['offsite'] = $offsite;
            foreach ($g['parts'] as $pi => $pt) {
                $it = $draft['items'][$pt['key']] ?? null;
                $day = (int)($it['day'] ?? 0);
                $nses = (int)($it['sessions'] ?? 0) ?: (int)$pt['sessions'];
                $week = (int)($it['week'] ?? 0);
                $all = $day ? array_values((array)($cal[$day] ?? ($cal[(string)$day] ?? []))) : [];
                $dates = $nses > 0 ? array_slice($all, $week, $nses) : $all;
                if (isset($pt['dates'])) {
                    $dates = $pt['dates'];   // publicado: las fechas reales de la clase
                }
                $card = ['key' => $pt['key'], 'part' => $pi + 1, 'parts' => count($g['parts']), 'day' => $day,
                    'start' => (int)($it['start'] ?? 0), 'end' => (int)($it['end'] ?? 0), 'week' => $week, 'sessions' => $nses,
                    'teacherid' => (int)($it['teacherid'] ?? 0), 'roomid' => $gmode === 1 || $offsite ? 0 : (int)($it['roomid'] ?? 0), 'dates' => $dates];
                if (!$day) {
                    $row['blocks'][] = (count($g['parts']) > 1 ? 'La parte ' . ($pi + 1) . ' no tiene' : 'No tiene') . ' horario en el tablero.';
                } else if ($nses > 0 && count($dates) < $nses) {
                    $row['blocks'][] = 'Desde la semana ' . ($week + 1) . ' solo caben ' . count($dates) . ' de ' . $nses . ' sesiones.';
                }
                // Lo que se publica con el periodo en curso solo programa fechas desde hoy (nunca sesiones en el pasado).
                if ($day && !$row['classid'] && $dates) {
                    $future = array_values(array_filter($dates, function ($x) use ($today) {
                        return $x >= $today;
                    }));
                    if (count($future) < count($dates)) {
                        $row['warnings'][] = (count($dates) - count($future)) . ' fecha(s) ya pasaron: se programan solo las '
                            . count($future) . ' sesión(es) que quedan' . ($future ? ' (desde el ' . $future[0] . ').' : '.');
                        $dates = $future;
                        $card['dates'] = $dates;
                    }
                }
                if ($card['teacherid']) {
                    $tids[$card['teacherid']] = true;
                }
                $row['cards'][] = $card;
                $cards[] = ['row' => $g['key'], 'card' => $card];
            }
            $row['missing'] = $row['classid'] ? [] : self::missing($gmode, $offsite, array_column($row['cards'], 'roomid'));
            foreach ($row['missing'] as $m) {
                $row['blocks'][] = self::MISSING[$m];
            }
            if (count($tids) > 1) {
                $row['blocks'][] = 'Las partes de la asignatura tienen docentes distintos: debe ser el mismo docente.';
            }
            $first = $row['cards'][0];
            $row['day'] = $first['day'];
            $row['start'] = $first['start'];
            $row['end'] = $first['end'];
            $row['teacherid'] = $tids ? (int)array_key_first($tids) : 0;
            $row['roomid'] = $first['roomid'];
            $row['teacher'] = $row['teacherid'] && isset($teachers[$row['teacherid']]) ? $teachers[$row['teacherid']]['name'] : '';
            $row['room'] = $row['roomid'] && isset($rooms[$row['roomid']]) ? $rooms[$row['roomid']]['name'] : '';
            $alldates = [];
            foreach ($row['cards'] as $c) {
                $alldates = array_merge($alldates, $c['dates']);
            }
            sort($alldates);
            $row['dates'] = $alldates;
            $rows[$g['key']] = $row;
        }
        // Choques duros (servidor, independiente de la pantalla), ficha por ficha con sus fechas exactas.
        $ymd = function ($d) {
            return (int)strtotime($d . ' 00:00:00');
        };
        $entries = $occ;
        foreach ($cards as $x) {
            $c = $x['card'];
            if ($c['day'] && $c['dates']) {
                $r = $rows[$x['row']];
                $entries[] = ['id' => $c['key'], 'row' => $x['row'], 'card' => true, 'courseid' => (int)$r['courseid'], 'name' => $r['name'] . ' G' . $r['number']
                    . ($c['parts'] > 1 ? ' (' . $c['part'] . '/' . $c['parts'] . ')' : ''), 'day' => $c['day'], 'start' => $c['start'], 'end' => $c['end'],
                    'teacherid' => $c['teacherid'], 'roomid' => $c['roomid'], 'users' => array_flip($r['userids']),
                    'from' => $ymd($c['dates'][0]), 'to' => $ymd(end($c['dates'])) + 86400, 'dates' => $c['dates']];
            }
        }
        $sw = json_decode(json_encode($cfg['shiftWindows']), true) ?: [];
        // Las del tablero: las configuradas mas las de los seminarios de un dia (su dia y hora salen de su configuracion).
        $prefs = $board['preferences']['subjects'] ?? planning_config::subject_prefs();
        $rulefor = function ($cid, $plans, $jornada) use ($prefs) {
            $best = null;
            $bestscore = -1;
            foreach ($prefs as $rp) {
                if ($rp['courseid'] !== (int)$cid || ($rp['planid'] && !in_array($rp['planid'], $plans, true))
                        || ($rp['jornada'] !== '' && $rp['jornada'] !== $jornada)) {
                    continue;
                }
                $score = ($rp['jornada'] !== '' ? 2 : 0) + ($rp['planid'] ? 1 : 0);
                if ($score > $bestscore) {
                    $best = $rp;
                    $bestscore = $score;
                }
            }
            return $best;
        };
        foreach ($cards as $x) {
            $k = $x['row'];
            $r = $rows[$k];
            $c = $x['card'];
            if (!$c['day'] || !$c['dates']) {
                continue;
            }
            $rule = $rulefor($r['courseid'], $r['plans'], $r['jornada']);
            $w = isset($sw[$r['jornada']]) ? (array)$sw[$r['jornada']] : null;
            $days = stripos($r['jornada'], 'sab') !== false ? [6] : [1, 2, 3, 4, 5];
            // Regla de la asignatura cuya franja vale para todas las jornadas: dias y franja de la regla.
            if ($rule && $rule['override_window'] && $rule['start'] !== '') {
                $w = ['start' => $rule['start'], 'end' => $rule['end']];
                $days = ($rule['strict'] && $rule['days']) ? $rule['days'] : array_values(array_unique(array_merge($days, $rule['days'])));
            }
            if (!in_array($c['day'], $days, true)) {
                $rows[$k]['blocks'][] = 'El día no corresponde a la jornada ' . $r['jornada'] . ' ni a la regla de la asignatura.';
            } else if ($w && ($c['start'] < schedule_board::to_min($w['start']) || $c['end'] > schedule_board::to_min($w['end']))) {
                $rows[$k]['blocks'][] = 'Fuera de la franja permitida.';
            }
            // Las que van a primera hora por las reglas de los sabados son una guia: no impiden publicar a otra hora.
            $guide = $rule && $rule['start'] === '' && stripos($r['jornada'], 'sab') === 0
                && in_array((int)$r['courseid'], (array)($board['config']['saturdayFirst'] ?? []), true);
            if ($rule && $rule['strict'] && $rule['first_slot'] && !$guide) {
                $fs = $rule['start'] !== '' ? schedule_board::to_min($rule['start']) : ($w ? schedule_board::to_min($w['start']) : -1);
                if ($fs >= 0 && $c['start'] !== $fs) {
                    $rows[$k]['blocks'][] = 'La regla de la asignatura pide empezar a primera hora (' . schedule_board::to_hhmm($fs) . ').';
                }
            }
            if ($rule && $rule['strict'] && !$rule['override_window']) {
                if ($rule['days'] && !in_array($c['day'], $rule['days'], true)) {
                    $rows[$k]['blocks'][] = 'Fuera de los días obligatorios de la asignatura.';
                }
                if ($rule['start'] !== '' && ($c['start'] < schedule_board::to_min($rule['start']) || $c['end'] > schedule_board::to_min($rule['end']))) {
                    $rows[$k]['blocks'][] = 'Fuera de la franja obligatoria de la asignatura.';
                }
            }
            $parallel = [];
            $cfrom = $ymd($c['dates'][0]);
            $cto = $ymd(end($c['dates'])) + 86400;
            foreach ($entries as $o) {
                if ($o['id'] === $c['key'] || $o['day'] !== $c['day'] || !($c['start'] < $o['end'] + $pad && $o['start'] < $c['end'] + $pad)) {
                    continue;
                }
                if (!empty($o['card'])) {
                    if (!($cfrom < $o['to'] && $o['from'] < $cto)) {
                        continue; // fichas en semanas distintas de la misma franja: no chocan
                    }
                    if (!empty($o['dates']) && !array_intersect($c['dates'], $o['dates'])) {
                        continue; // sin fechas en comun (p. ej. seminario del sabado de revalidas y una cuatrimestral)
                    }
                } else if ($o['from'] && $o['to'] && !($cfrom < $o['to'] - 7 * 86400 && $o['from'] < $cto - 7 * 86400)) {
                    continue;
                }
                $n = count(array_intersect_key(array_flip($r['userids']), $o['users']));
                $orow = !empty($o['card']) ? ($rows[$o['row']] ?? null) : null;
                if ($n && $orow && (($r['yields'] && $orow['event'] !== '') || ($r['event'] !== '' && $orow['yields']))) {
                    // Natacion cede ese dia (se quita la fecha mas abajo): no hay choque de estudiantes, docente ni aula,
                    // igual que en el tablero.
                    continue;
                }
                if ($n) {
                    $rows[$k]['blocks'][] = $n . ' estudiante(s) también tienen ' . $o['name'] . ' a esa hora.';
                    // Detalle para resolverlo excluyendo estudiantes de una de las dos clases.
                    $okey = !empty($o['card']) ? (string)$o['row'] : '';
                    $rows[$k]['student_conflicts'][$okey !== '' ? $okey : (string)$o['id']] = ['with' => $o['name'], 'with_key' => $okey,
                        'with_published' => $okey !== '' && !empty($rows[$okey]['classid']),
                        'userids' => array_values(array_map('intval', array_keys(array_intersect_key(array_flip($r['userids']), $o['users']))))];
                }
                if ($c['teacherid'] && $o['teacherid'] === $c['teacherid']) {
                    if ($rule && (in_array((int)($o['courseid'] ?? 0), $rule['parallel'], true) || (int)($o['courseid'] ?? 0) === (int)$r['courseid'])) {
                        $parallel[] = $o['name']; // mismo docente en paralelo, permitido por la regla
                    } else {
                        $rows[$k]['blocks'][] = 'El docente ya dicta ' . $o['name'] . ' a esa hora.';
                    }
                }
                if ($c['roomid'] && $o['roomid'] === $c['roomid']) {
                    $rows[$k]['blocks'][] = 'El aula está ocupada por ' . $o['name'] . ' a esa hora.';
                }
            }
            if ($parallel && count($parallel) + 1 > $rule['parallel_max']) {
                $rows[$k]['blocks'][] = 'El docente tendría ' . (count($parallel) + 1) . ' grupos a la vez y la regla permite ' . $rule['parallel_max'] . '.';
            } else if ($parallel) {
                $rows[$k]['warnings'][] = 'En paralelo con el mismo docente: ' . implode(', ', $parallel) . '.';
            }
        }
        foreach ($rows as $k => $r) {
            if (!$r['classid']) {
                if (!$r['size']) {
                    $rows[$k]['warnings'][] = 'Grupo sin estudiantes: se crea con su horario y la cola vacía; los estudiantes se matriculan '
                        . 'después (Sugerencias de matrícula en Próximo periodo).';
                } else if ($r['size'] < $mingroup) {
                    $rows[$k]['warnings'][] = 'Grupo de ' . $r['size'] . ' estudiante(s), bajo el mínimo de ' . $mingroup . '.';
                }
            }
            if (!$r['day']) {
                continue;
            }
            if (!$r['teacherid']) {
                $rows[$k]['warnings'][] = 'Sin docente: se asigna después en la clase.';
            } else {
                $t = $teachers[$r['teacherid']] ?? null;
                if ($t && !in_array($r['courseid'], $t['skills'], true)) {
                    $rows[$k]['warnings'][] = $r['teacher'] . ' no tiene registrada la habilidad.';
                }
            }
            $mins = 0;
            foreach ($r['cards'] as $c) {
                if ($r['mode'] === 1) {
                    // virtual: no lleva aula
                } else if ($r['offsite']) {
                    $rows[$k]['warnings'][] = 'Se da fuera del instituto: sin aula.';
                } else if (!$c['roomid']) {
                    // sin aula: ya esta en lo que falta para publicar
                } else if (isset($rooms[$c['roomid']]) && $rooms[$c['roomid']]['capacity'] < $r['size']) {
                    $rows[$k]['warnings'][] = 'El aula es chica para el grupo.';
                }
                $mins += count($c['dates']) * ($c['end'] - $c['start']);
            }
            if (!$r['dates']) {
                $rows[$k]['blocks'][] = 'No hay fechas de clase para ese día en el periodo.';
            } else if ($r['hours'] > 0 && $mins < $r['hours'] * planning_config::hour_minutes()) {
                $rows[$k]['warnings'][] = 'Las sesiones suman ' . round($mins / planning_config::hour_minutes(), 1) . ' h académicas y la carga es de '
                    . $r['hours'] . ' h.';
            }
        }
        // Asignaturas que ceden (natacion): no tienen sesion el dia de un seminario de un dia de sus mismos estudiantes.
        foreach ($rows as $k => $r) {
            if (empty($r['yields'])) {
                continue;
            }
            $users = array_flip($r['userids']);
            $drop = [];
            foreach ($rows as $o) {
                if ($o['event'] === '' || !array_intersect_key(array_flip($o['userids']), $users)) {
                    continue;
                }
                foreach ($o['cards'] as $oc) {
                    foreach ($oc['dates'] as $d) {
                        $drop[$d] = $o['name'];
                    }
                }
            }
            if (!$drop) {
                continue;
            }
            foreach ($rows[$k]['cards'] as $ci => $c) {
                $keep = array_values(array_filter($c['dates'], function ($d) use ($drop) {
                    return !isset($drop[$d]);
                }));
                foreach (array_diff($c['dates'], $keep) as $d) {
                    $rows[$k]['warnings'][] = 'El ' . $d . ' no hay sesión: sus estudiantes tienen ' . $drop[$d] . '.';
                }
                $rows[$k]['cards'][$ci]['dates'] = $keep;
            }
            $rows[$k]['dates'] = $rows[$k]['cards'][0]['dates'] ?? [];
        }
        foreach ($rows as $k => $r) {
            $rows[$k]['blocks'] = array_values(array_unique($r['blocks']));
            $rows[$k]['warnings'] = array_values(array_unique($r['warnings']));
            $rows[$k]['student_conflicts'] = array_values($r['student_conflicts']);
            $rows[$k]['status'] = $r['classid'] ? 'publicado' : ($rows[$k]['blocks'] ? 'bloqueado' : 'listo');
        }

        // Modulos (decididos en la proyeccion) y asignaturas sin horario.
        $modules = [];
        // Con prelacion pendiente no se carga: ni como modulo ni sin horario.
        $noprereq = demand_engine::prereq_blocked($res);
        $can = function ($cid, array $uids) use ($noprereq) {
            return array_values(array_filter($uids, function ($u) use ($cid, $noprereq) {
                return !isset($noprereq[(int)$cid . '|' . (int)$u]);
            }));
        };
        $lack = function ($cid, array $uids) use ($can) {
            $n = count($uids) - count($can($cid, $uids));
            return $n ? $n . ' no se carga(n): prelación pendiente.' : '';
        };
        list(, $modend) = self::dates($period, $calendar, '', false);
        foreach (planning_config::exceptions($periodid) as $e) {
            if ($e['mode'] !== 'modulo') {
                continue;
            }
            $modules[] = self::module_row('modulo', (int)$e['courseid'], $e['course'], $e['jornada'],
                $can($e['courseid'], $e['userids']), $pub, $modend, trim($e['note'] . ' ' . $lack($e['courseid'], $e['userids'])));
        }
        $unsched = [];
        foreach ($saved['groups'] as $g) {
            if (($g['type'] ?? '') === 'sin_horario') {
                $unsched[] = self::module_row('sin_horario', (int)$g['courseid'], $g['name'], '',
                    $can($g['courseid'], $g['userids']), $pub, $modend, $lack($g['courseid'], $g['userids']));
            }
        }
        $tot = ['listo' => 0, 'bloqueado' => 0, 'publicado' => 0, 'queue' => 0];
        foreach ($rows as $r) {
            $tot[$r['status']]++;
            if ($r['status'] === 'listo') {
                $tot['queue'] += $r['size'];
            }
        }
        return ['ok' => true, 'message' => '', 'version' => $draft['version'], 'groups' => array_values($rows),
            'modules' => $modules, 'unscheduled' => $unsched, 'totals' => $tot, 'module_due' => $modend,
            'exclusions' => $board['exclusions'] ?? [], 'students' => $board['students'] ?? (object)[],
            'graduation' => graduation_alerts::build($periodid, $res)];
    }

    /**
     * Revision (SOLO LECTURA) para revertir la publicacion de un grupo del tablero: lo que se borraria y si se puede.
     * No se puede si la clase ya se dio: asistencia tomada, sala virtual usada, notas o avance, o clase cerrada.
     */
    public static function revert_check($periodid, $key) {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/local/grupomakro_core/locallib.php');
        $pub = self::published($periodid);
        $cid = (int)($pub['groups'][$key] ?? 0);
        if (!$cid) {
            return ['ok' => false, 'message' => 'Ese grupo no está publicado desde el tablero.'];
        }
        $c = $DB->get_record('gmk_class', ['id' => $cid]);
        if (!$c) {
            return ['ok' => true, 'message' => '', 'classid' => $cid, 'missing' => true, 'blocks' => [], 'name' => '',
                'students' => 0, 'queue' => 0, 'sessions' => 0, 'past' => 0];
        }
        $members = $c->groupid ? array_diff(array_map('intval', $DB->get_fieldset_select('groups_members', 'userid', 'groupid = ?',
            [(int)$c->groupid])), [(int)$c->instructorid]) : [];
        $sess = [];
        $logs = 0;
        $cm = $c->attendancemoduleid ? $DB->get_record('course_modules', ['id' => (int)$c->attendancemoduleid]) : null;
        if ($cm) {
            $sess = $DB->get_records('attendance_sessions', ['attendanceid' => (int)$cm->instance, 'groupid' => (int)$c->groupid], 'sessdate', 'id, sessdate');
            if ($sess) {
                list($ssql, $sparams) = $DB->get_in_or_equal(array_keys($sess));
                $logs = $DB->count_records_select('attendance_log', "sessionid $ssql", $sparams);
            }
        }
        $used = 0;
        foreach ($DB->get_records('gmk_bbb_attendance_relation', ['classid' => $cid]) as $r) {
            if ((int)$r->bbbmoduleid > 0 && gmk_bbb_cm_is_frozen((int)$r->bbbmoduleid, time())) {
                $used++;
            }
        }
        $graded = $DB->count_records_select('gmk_course_progre', 'classid = ? AND (grade > 0 OR progress > 0)', [$cid]);
        $past = count(array_filter($sess, function ($s) {
            return (int)$s->sessdate < time();
        }));
        $blocks = [];
        if ($c->closed) {
            $blocks[] = 'La clase está cerrada.';
        }
        if ($logs) {
            $blocks[] = 'Ya tiene asistencia tomada (' . $logs . ' marca(s)).';
        }
        if ($used) {
            $blocks[] = 'Su sala virtual ya se usó (' . $used . ' sesión(es) con reunión o grabación).';
        }
        if ($graded) {
            $blocks[] = $graded . ' estudiante(s) ya tienen nota o avance en esta clase.';
        }
        return ['ok' => true, 'message' => '', 'classid' => $cid, 'missing' => false, 'name' => $c->name, 'approved' => (int)$c->approved,
            'students' => count($members), 'queue' => $DB->count_records('gmk_class_queue', ['classid' => $cid]),
            'sessions' => count($sess), 'past' => $past, 'blocks' => $blocks];
    }

    /**
     * Revierte la publicacion de un grupo: borra la clase con delete_class (sesiones, salas, grupo, seccion, cola y
     * vinculo de avance) y la quita de lo publicado. El grupo vuelve al tablero sin publicar. Respaldo completo antes.
     * $d = ['periodid', 'key', 'classid' (confirmacion), 'note']
     */
    public static function revert(array $d) {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/local/grupomakro_core/locallib.php');
        $pid = (int)($d['periodid'] ?? 0);
        $key = (string)($d['key'] ?? '');
        $note = trim((string)($d['note'] ?? ''));
        if ($note === '') {
            return ['ok' => false, 'message' => 'Indique el motivo para revertir la publicación.', 'saved' => null];
        }
        $chk = self::revert_check($pid, $key);
        if (!$chk['ok']) {
            return ['ok' => false, 'message' => $chk['message'], 'saved' => null];
        }
        if ((int)($d['classid'] ?? 0) !== (int)$chk['classid']) {
            return ['ok' => false, 'message' => 'La clase publicada cambió. Recargue el tablero.', 'saved' => null];
        }
        if ($chk['blocks']) {
            return ['ok' => false, 'message' => 'No se puede revertir: ' . implode(' ', $chk['blocks']), 'saved' => null];
        }
        $cid = (int)$chk['classid'];
        if (!$chk['missing']) {
            $c = $DB->get_record('gmk_class', ['id' => $cid], '*', MUST_EXIST);
            planning_config::log_backup('revertir_grupo_' . $pid . '_' . $cid, ['motivo' => $note, 'clave' => $key, 'revision' => $chk,
                'gmk_class' => $c,
                'gmk_class_queue' => array_values($DB->get_records('gmk_class_queue', ['classid' => $cid])),
                'gmk_class_pre_registration' => array_values($DB->get_records('gmk_class_pre_registration', ['classid' => $cid])),
                'gmk_class_schedules' => array_values($DB->get_records('gmk_class_schedules', ['classid' => $cid])),
                'groups_members' => $c->groupid ? array_values($DB->get_records('groups_members', ['groupid' => (int)$c->groupid])) : [],
                'gmk_course_progre' => array_values($DB->get_records('gmk_course_progre', ['classid' => $cid])),
                'gmk_bbb_attendance_relation' => array_values($DB->get_records('gmk_bbb_attendance_relation', ['classid' => $cid]))]);
            try {
                delete_class($cid, 'Revertir publicación del tablero de horarios: ' . $note);
            } catch (\Throwable $e) {
                return ['ok' => false, 'message' => 'No se pudo borrar la clase ' . $cid . ': ' . $e->getMessage(), 'saved' => null];
            }
            if ($DB->record_exists('gmk_class', ['id' => $cid])) {
                return ['ok' => false, 'message' => 'La clase ' . $cid . ' no se borró. No se cambió lo publicado.', 'saved' => null];
            }
        }
        $pub = self::published($pid);
        unset($pub['groups'][$key], $pub['pending'][$key]);
        self::save_published($pid, $pub);
        return ['ok' => true, 'message' => $chk['missing'] ? 'La clase ya no existía: se quitó de lo publicado y el grupo vuelve al tablero.'
            : 'Publicación revertida: se borró la clase ' . $cid . ' (' . $chk['sessions'] . ' sesiones, ' . $chk['students']
                . ' estudiante(s) desvinculados). El grupo vuelve al tablero sin publicar.', 'saved' => ['classid' => $cid]];
    }

    /** Filas de avance (gmk_course_progre) de una asignatura, para comparar antes/despues. */
    protected static function progress_rows($courseid) {
        global $DB;
        $out = [];
        foreach ($DB->get_records('gmk_course_progre', ['courseid' => (int)$courseid], 'id') as $r) {
            $out[(int)$r->id] = ['userid' => (int)$r->userid, 'status' => (int)$r->status, 'grade' => (string)$r->grade,
                'progress' => (string)$r->progress, 'classid' => (int)$r->classid, 'groupid' => (int)$r->groupid,
                'grade_at' => (int)($r->grade_at ?? 0), 'grade_source' => (string)($r->grade_source ?? '')];
        }
        return $out;
    }

    protected static function module_row($kind, $courseid, $name, $jornada, array $userids, array $pub, $due, $note) {
        $done = (array)($pub['modules'][$courseid] ?? []);
        $pending = array_values(array_filter(array_map('intval', $userids), function ($u) use ($done) {
            return !isset($done[$u]) && !isset($done[(string)$u]);
        }));
        return ['kind' => $kind, 'courseid' => $courseid, 'name' => $name, 'jornada' => $jornada, 'userids' => array_map('intval', $userids),
            'pending' => $pending, 'done' => count($userids) - count($pending), 'due' => $due, 'note' => $note];
    }

    /**
     * Publica. $d = ['periodid', 'version', 'keys' => [claves de grupos], 'modules' => [courseid,...],
     * 'unscheduled' => [courseid,...]]. Se llama por tandas desde la pantalla.
     */
    public static function publish(array $d) {
        global $DB, $USER, $CFG;
        require_once($CFG->dirroot . '/local/grupomakro_core/locallib.php');
        require_once($CFG->dirroot . '/group/lib.php');
        require_once($CFG->dirroot . '/course/lib.php');
        $pid = (int)($d['periodid'] ?? 0);
        $plan = self::plan($pid);
        if (!$plan['ok']) {
            return ['ok' => false, 'message' => $plan['message'], 'saved' => null];
        }
        if ((int)($d['version'] ?? -1) !== (int)$plan['version']) {
            return ['ok' => false, 'message' => 'El tablero cambió después de revisar la publicación. Revise de nuevo antes de publicar.', 'saved' => null];
        }
        $keys = array_values(array_unique(array_map('strval', (array)($d['keys'] ?? []))));
        $byKey = [];
        foreach ($plan['groups'] as $g) {
            $byKey[$g['key']] = $g;
        }
        // Validacion completa antes de escribir nada.
        foreach ($keys as $k) {
            if (!isset($byKey[$k])) {
                return ['ok' => false, 'message' => 'Un grupo pedido no está en el tablero (' . $k . ').', 'saved' => null];
            }
            if ($byKey[$k]['status'] !== 'listo') {
                return ['ok' => false, 'message' => $byKey[$k]['name'] . ' G' . $byKey[$k]['number'] . ' no está listo para publicar: '
                    . implode(' ', $byKey[$k]['blocks'] ?: ['ya publicado']), 'saved' => null];
            }
        }
        $modcourses = array_map('intval', (array)($d['modules'] ?? []));
        $unscourses = array_map('intval', (array)($d['unscheduled'] ?? []));
        if (($modcourses || $unscourses) && !has_capability('local/grupomakro_core:manage_modules', \context_system::instance())) {
            return ['ok' => false, 'message' => 'Para publicar módulos se necesita el permiso de gestión de módulos.', 'saved' => null];
        }
        $period = $DB->get_record('gmk_academic_periods', ['id' => $pid], '*', MUST_EXIST);
        $pub = self::published($pid);
        $report = ['created' => [], 'failed' => [], 'modules' => [], 'progress_changed' => []];
        $studentsall = [];
        foreach ((new demand_engine($pid))->compute()['students'] as $s) {
            $studentsall[(int)$s['userid']][] = $s;
        }
        $t0 = time();
        $report['more'] = false;   // true: quedo trabajo para la siguiente llamada (se corto por tiempo, sin dejar nada a medias)
        $report['skipped'] = [];
        foreach ($keys as $k) {
            $g = $byKey[$k];
            if ($report['created'] && time() - $t0 > self::TIME_BUDGET) {
                $report['skipped'][] = $k;   // no hay tiempo para otra clase completa: va en la siguiente llamada
                $report['more'] = true;
                continue;
            }
            try {
                // Control: crear la clase no inscribe a nadie, pero Moodle recalcula las notas del curso al crear sus
                // actividades y eso dispara la sincronizacion de "ultima nota". Se compara el avance de TODO el curso
                // antes y despues; si algo cambia se informa con detalle y queda en el respaldo.
                $before = self::progress_rows((int)$g['courseid']);
                // Marca 'pending' antes de crear las estructuras de Moodle: si el servidor corta la peticion a mitad,
                // el plan lo detecta y no se vuelve a crear el grupo encima.
                $classid = self::create_group_class($period, $g, $studentsall, function ($cid) use (&$pub, $pid, $k) {
                    $pub['pending'][$k] = $cid;
                    self::save_published($pid, $pub);
                });
                $after = self::progress_rows((int)$g['courseid']);
                $changed = [];
                foreach ($after as $id => $row) {
                    if (!isset($before[$id]) || $before[$id] !== $row) {
                        $changed[$id] = ['antes' => $before[$id] ?? null, 'despues' => $row];
                    }
                }
                foreach (array_diff_key($before, $after) as $id => $row) {
                    $changed[$id] = ['antes' => $row, 'despues' => null];
                }
                if ($changed) {
                    $report['progress_changed'][] = ['key' => $k, 'classid' => $classid, 'course' => $g['name'], 'rows' => $changed];
                }
                $pub['groups'][$k] = $classid;
                unset($pub['pending'][$k]);
                self::save_published($pid, $pub);
                $report['created'][] = ['key' => $k, 'classid' => $classid, 'name' => $DB->get_field('gmk_class', 'name', ['id' => $classid]),
                    'queue' => count($g['userids'])];
            } catch (\Throwable $e) {
                // create_group_class ya borro la clase incompleta: se quita la marca.
                if (isset($pub['pending'][$k]) && !$DB->record_exists('gmk_class', ['id' => (int)$pub['pending'][$k]])) {
                    unset($pub['pending'][$k]);
                    self::save_published($pid, $pub);
                }
                $report['failed'][] = ['key' => $k, 'name' => $g['name'] . ' G' . $g['number'], 'error' => $e->getMessage()];
            }
        }
        // Modulos y sin horario: flujo de modulos sin pago, en el periodo planificado.
        $rowsets = array_merge(
            array_filter($plan['modules'], function ($m) use ($modcourses) {
                return in_array((int)$m['courseid'], $modcourses, true);
            }),
            array_filter($plan['unscheduled'], function ($m) use ($unscourses) {
                return in_array((int)$m['courseid'], $unscourses, true);
            }));
        foreach ($rowsets as $m) {
            foreach ($m['pending'] as $uid) {
                if (time() - $t0 > self::TIME_BUDGET) {
                    $report['more'] = true;   // el resto de inscripciones va en la siguiente llamada
                    break 2;
                }
                $planid = 0;
                foreach ($studentsall[$uid] ?? [] as $s) {
                    foreach ($s['subjects'] as $x) {
                        if ((int)$x['courseid'] === (int)$m['courseid']) {
                            $planid = (int)$s['planid'];
                        }
                    }
                }
                try {
                    $r = \local_grupomakro_core\external\schedule\enroll_module::execute($uid, (int)$m['courseid'], $planid, true, $pid, (int)$m['due']);
                } catch (\Throwable $e) {
                    $r = ['status' => 'error', 'message' => $e->getMessage()];
                }
                if (($r['status'] ?? '') === 'ok') {
                    $cid = (int)$DB->get_field('gmk_class', 'id', ['is_module' => 1, 'corecourseid' => $m['courseid'], 'periodid' => $pid], IGNORE_MULTIPLE);
                    $pub['modules'][$m['courseid']][$uid] = $cid;
                    self::save_published($pid, $pub);
                }
                $u = $DB->get_record('user', ['id' => $uid], 'id, firstname, lastname');
                $report['modules'][] = ['courseid' => $m['courseid'], 'course' => $m['name'], 'userid' => $uid,
                    'name' => $u ? fullname($u) : ('#' . $uid), 'status' => $r['status'] ?? 'error', 'message' => strip_tags((string)($r['message'] ?? ''))];
            }
        }
        planning_config::log_backup('publicacion_periodo_' . $pid, $report);
        $okmods = count(array_filter($report['modules'], function ($x) {
            return $x['status'] === 'ok';
        }));
        $msg = count($report['created']) . ' clase(s) creada(s) pendientes de aprobación';
        if ($report['failed']) {
            $msg .= '; ' . count($report['failed']) . ' no se pudieron crear (no quedó nada a medias)';
        }
        if ($report['progress_changed']) {
            $n = array_sum(array_map(function ($x) {
                return count($x['rows']);
            }, $report['progress_changed']));
            $msg .= '; ATENCIÓN: al crear las actividades Moodle recalculó notas y cambió ' . $n
                . ' registro(s) de avance de esas asignaturas (detalle abajo y en el respaldo)';
        }
        if ($report['modules']) {
            $msg .= '; ' . $okmods . ' de ' . count($report['modules']) . ' inscripciones en módulos';
        }
        return ['ok' => true, 'message' => $msg . '.', 'saved' => $report];
    }

    /** Crea una clase del tablero como el Planificador Academico (sin aprobar, con cola), y sus estructuras de Moodle. */
    protected static function create_group_class($period, array $g, array $studentsall, callable $started = null) {
        global $DB, $USER;
        $pid = (int)$period->id;
        // Plan (local_learning_courses) de la mayoria del grupo que tiene la asignatura.
        $count = [];
        foreach ($g['userids'] as $u) {
            foreach ($studentsall[(int)$u] ?? [] as $s) {
                foreach ($s['subjects'] as $x) {
                    if ((int)$x['courseid'] === (int)$g['courseid'] && !empty($x['llcid'])) {
                        $count[(int)$x['llcid']] = ($count[(int)$x['llcid']] ?? 0) + 1;
                    }
                }
            }
        }
        arsort($count);
        $llcid = (int)key($count);
        $llc = $llcid ? $DB->get_record('local_learning_courses', ['id' => $llcid]) : null;
        if (!$llc && !empty($g['planid'])) {
            // Grupo sin estudiantes (adicional): la carrera elegida al crearlo.
            $llc = $DB->get_record('local_learning_courses', ['courseid' => $g['courseid'], 'learningplanid' => (int)$g['planid']],
                '*', IGNORE_MULTIPLE);
        }
        if (!$llc && empty($g['plans'])) {
            // v332 (H10, A295): solo sin carreras conocidas; si el grupo tiene carreras y ninguna tiene el curso, no se cuelga de otra.
            $llc = $DB->get_record('local_learning_courses', ['courseid' => $g['courseid']], '*', IGNORE_MULTIPLE);
        }
        if (!$llc) {
            throw new \moodle_exception('La asignatura no está en el plan de la carrera del grupo.');
        }
        $course = $DB->get_record('course', ['id' => $g['courseid']], 'id, fullname', MUST_EXIST);
        $planname = (string)$DB->get_field('local_learning_plans', 'name', ['id' => $llc->learningplanid]);
        $now = time();
        $a = schedule_board::to_hhmm($g['start']);
        $b = schedule_board::to_hhmm($g['end']);
        $mask = [0, 0, 0, 0, 0, 0, 0];
        foreach ($g['cards'] as $card) {
            $mask[$card['day'] - 1] = 1;
        }
        // La clase va de su primera a su ultima sesion (una asignatura corta no ocupa todo el bloque).
        $initdate = usergetmidnight(strtotime($g['dates'][0] . ' 00:00:00'));
        $enddate = usergetmidnight(strtotime(end($g['dates']) . ' 00:00:00')) + 86399;
        $levels = [];
        foreach ($g['levels'] as $l => $n) {
            $levels[] = $l . ' (' . $n . ')';
        }
        $c = new \stdClass();
        $c->name = $course->fullname;
        // Modalidad elegida en el tablero (obligatoria). Virtual: sin aula.
        $mode = self::mode_of($g);
        if ($mode === null) {
            throw new \moodle_exception('Falta definir la modalidad de la clase.');
        }
        $c->type = $mode;
        $c->typelabel = self::MODES[$mode];
        if ($mode === 1) {
            $g['roomid'] = 0;
            foreach ($g['cards'] as $ci => $card) {
                $g['cards'][$ci]['roomid'] = 0;
            }
        }
        $c->learningplanid = (int)$llc->learningplanid;
        $c->periodid = $pid;
        $c->courseid = (int)$llc->id;
        $c->corecourseid = (int)$course->id;
        $c->instructorid = (int)$g['teacherid'];
        $c->instructorlpid = $g['teacherid'] ? (int)$DB->get_field('local_learning_users', 'id',
            ['userid' => $g['teacherid'], 'learningplanid' => $llc->learningplanid], IGNORE_MULTIPLE) : 0;
        $c->inittime = $a;
        $c->endtime = $b;
        $c->inithourformatted = date('h:i A', strtotime($a));
        $c->endhourformatted = date('h:i A', strtotime($b));
        $c->inittimets = $g['start'] * 60;
        $c->endtimets = $g['end'] * 60;
        $c->classduration = ($g['end'] - $g['start']) * 60;
        $c->classdays = implode('/', $mask);
        $c->classroomid = $g['roomid'] ?: null;
        $c->classroomcapacity = !empty($g['cupo']) ? (int)$g['cupo'] : ($g['roomid'] ? (int)$DB->get_field('gmk_classrooms', 'capacity', ['id' => $g['roomid']]) : 0);
        $c->initdate = $initdate;
        $c->enddate = $enddate;
        $c->subperiodid = 0;
        $c->shift = $g['jornada'];
        $c->level_label = implode(', ', $levels);
        $c->career_label = count($g['plans']) > 1 ? $planname . ' y otras ' . (count($g['plans']) - 1) . ' carrera(s)' : $planname;
        $c->approved = 0;
        $c->closed = 0;
        $c->is_module = 0;
        $c->groupid = 0;
        $c->coursesectionid = 0;
        $c->usermodified = (int)$USER->id;
        $c->timecreated = $now;
        $c->timemodified = $now;
        $c->name = build_class_group_name($c);

        // Fase 1 (transaccion): clase, cola de estudiantes y sesion con sus fechas.
        $tx = $DB->start_delegated_transaction();
        $c->id = $DB->insert_record('gmk_class', $c);
        foreach ($g['userids'] as $u) {
            $DB->insert_record('gmk_class_queue', (object)['classid' => $c->id, 'userid' => (int)$u, 'courseid' => (int)$llc->id,
                'timecreated' => $now, 'timemodified' => $now, 'usermodified' => (int)$USER->id]);
        }
        // Una sesion semanal por ficha, con sus propias fechas.
        foreach ($g['cards'] as $card) {
            $DB->insert_record('gmk_class_schedules', (object)['classid' => $c->id, 'day' => self::DAYKEY[$card['day']],
                'start_time' => schedule_board::to_hhmm($card['start']), 'end_time' => schedule_board::to_hhmm($card['end']),
                'classroomid' => $card['roomid'] ?: null, 'excluded_dates' => null,
                'assigned_dates' => json_encode(array_values($card['dates'])), 'usermodified' => (int)$USER->id, 'timecreated' => $now,
                'timemodified' => $now]);
        }
        $tx->allow_commit();
        if ($started) {
            $started((int)$c->id);
        }

        // Fase 2: estructuras de Moodle (grupo, seccion, actividades). Si algo falla, la clase se borra completa.
        try {
            $c->groupid = create_class_group($c);
            $DB->set_field('gmk_class', 'groupid', $c->groupid, ['id' => $c->id]);
            $c->coursesectionid = create_class_section($c);
            $DB->set_field('gmk_class', 'coursesectionid', $c->coursesectionid, ['id' => $c->id]);
            $fresh = $DB->get_record('gmk_class', ['id' => $c->id], '*', MUST_EXIST);
            create_class_activities($fresh, false);
            $reason = '';
            if (!gmk_is_valid_class_attendance_module($DB->get_record('gmk_class', ['id' => $c->id]), $reason)) {
                throw new \moodle_exception('No se creó la asistencia de la clase: ' . $reason);
            }
        } catch (\Throwable $e) {
            try {
                delete_class($c->id, 'Publicación del tablero: falló la creación de estructuras');
            } catch (\Throwable $e2) {
                $DB->delete_records('gmk_class_queue', ['classid' => $c->id]);
                $DB->delete_records('gmk_class_schedules', ['classid' => $c->id]);
                $DB->delete_records('gmk_class', ['id' => $c->id]);
            }
            throw $e;
        }
        return (int)$c->id;
    }

    /**
     * Publica UNA salida al mar (planning_config::outing_subjects) como clase del periodo, con el mismo motor de las
     * cohortes intensivas: fechas sueltas, instructor y cola de alumnos, sin aprobar. Un alumno solo puede estar en una
     * salida abierta de la asignatura en el periodo: eso impide repetirla por doble clic y deja que dos salidas con
     * alumnos distintos empiecen el mismo dia. $d como publish_intensive, con un solo grupo y su 'cupo'.
     */
    public static function publish_outing(array $d) {
        global $DB;
        $pid = (int)($d['periodid'] ?? 0);
        $planid = (int)($d['planid'] ?? 0);
        $groups = array_values((array)($d['groups'] ?? []));
        if (count($groups) !== 1) {
            return ['ok' => false, 'message' => 'Se programa una salida a la vez.'];
        }
        $cid = (int)($groups[0]['courseid'] ?? 0);
        $cupo = (int)($groups[0]['cupo'] ?? 0);
        $uids = array_values(array_unique(array_filter(array_map('intval', (array)($groups[0]['userids'] ?? [])))));
        if (!isset(planning_config::outing_subjects()[$cid])) {
            return ['ok' => false, 'message' => 'La asignatura no está marcada como salida al mar en la configuración.'];
        }
        if ($cupo < 1) {
            return ['ok' => false, 'message' => 'Indique el cupo de la salida.'];
        }
        if (!$uids) {
            return ['ok' => false, 'message' => 'Elija al menos un alumno para la salida.'];
        }
        if (count($uids) > $cupo) {
            return ['ok' => false, 'message' => 'Eligió ' . count($uids) . ' alumnos y el cupo de la salida es ' . $cupo . '.'];
        }
        $lock = \core\lock\lock_config::get_lock_factory('local_grupomakro_core_salida')->get_lock($pid . '-' . $cid, 10);
        if (!$lock) {
            return ['ok' => false, 'message' => 'Se está publicando otra salida de esta asignatura. Intente de nuevo en un momento.'];
        }
        try {
            list($in, $params) = $DB->get_in_or_equal($uids, SQL_PARAMS_NAMED);
            $active = $DB->get_fieldset_sql("SELECT DISTINCT userid FROM {local_learning_users}
                WHERE learningplanid = :plan AND userrolename = 'student' AND status = 'activo' AND userid $in", $params + ['plan' => $planid]);
            if (count($active) !== count($uids)) {
                return ['ok' => false, 'message' => 'Hay alumnos elegidos que no están activos en la carrera. Actualice la lista.'];
            }
            $busy = $DB->get_records_sql("SELECT u.id, u.firstname, u.lastname FROM {user} u WHERE u.id $in AND (
                    EXISTS (SELECT 1 FROM {gmk_class_queue} q JOIN {gmk_class} c ON c.id = q.classid
                             WHERE q.userid = u.id AND c.corecourseid = :c1 AND c.periodid = :p1 AND c.closed = 0)
                 OR EXISTS (SELECT 1 FROM {gmk_course_progre} cp JOIN {gmk_class} c ON c.id = cp.classid
                             WHERE cp.userid = u.id AND c.corecourseid = :c2 AND c.periodid = :p2 AND c.closed = 0))",
                $params + ['c1' => $cid, 'p1' => $pid, 'c2' => $cid, 'p2' => $pid]);
            if ($busy) {
                $names = array_map(function ($u) {
                    return trim($u->firstname . ' ' . $u->lastname);
                }, array_values($busy));
                return ['ok' => false, 'message' => 'Ya están en una salida de esta asignatura: ' . implode(', ', array_slice($names, 0, 5))
                    . (count($names) > 5 ? ' y ' . (count($names) - 5) . ' más' : '') . '.'];
            }
            // Con prelacion pendiente no se puede cargar (la pantalla ya no los ofrece; aqui se comprueba con lo vigente).
            $noprereq = demand_engine::prereq_blocked((new demand_engine($pid))->compute());
            $lack = array_filter($uids, function ($u) use ($noprereq, $cid) {
                return isset($noprereq[$cid . '|' . $u]);
            });
            if ($lack) {
                return ['ok' => false, 'message' => count($lack) . ' alumno(s) elegidos tienen la prelación pendiente y no se pueden cargar. Actualice la lista.'];
            }
            $groups[0]['userids'] = $uids;
            return self::publish_intensive(['outing' => 1, 'groups' => $groups] + $d);
        } finally {
            $lock->release();
        }
    }

    /**
     * v332 (H10): publica una cohorte intensiva (p. ej. Buceo, 8 h diarias L-V) como clases del periodo, una por
     * asignatura, con create_group_class (igual que el tablero: sin aprobar, con cola). La v332 calcula las fichas
     * (dia, hora y fechas) a partir del calendario de la cohorte. Idempotente: una asignatura del mismo plan, periodo
     * y fecha de inicio que ya tiene clase no se vuelve a crear. Corta por tiempo y devuelve more=true para seguir.
     *
     * $d = ['periodid', 'planid', 'force' (0/1), 'groups' => [['courseid', 'teacherid', 'roomid', 'mode', 'userids' => [],
     *        'cards' => [['day' 1-7, 'start' min, 'end' min, 'dates' => ['Y-m-d', ...]], ...]], ...]]
     */
    public static function publish_intensive(array $d) {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/local/grupomakro_core/locallib.php');
        require_once($CFG->dirroot . '/group/lib.php');
        require_once($CFG->dirroot . '/course/lib.php');
        $pid = (int)($d['periodid'] ?? 0);
        $planid = (int)($d['planid'] ?? 0);
        $period = $DB->get_record('gmk_academic_periods', ['id' => $pid]);
        if (!$period) {
            return ['ok' => false, 'message' => 'El periodo no existe.'];
        }
        if (!$planid || !$DB->record_exists('local_learning_plans', ['id' => $planid])) {
            return ['ok' => false, 'message' => 'La carrera (plan) no existe.'];
        }
        $groups = array_values((array)($d['groups'] ?? []));
        if (!$groups) {
            return ['ok' => false, 'message' => 'No hay asignaturas para publicar.'];
        }
        // Validacion completa antes de escribir nada.
        $norm = [];
        $warn = [];
        foreach ($groups as $i => $g) {
            $cid = (int)($g['courseid'] ?? 0);
            $llc = $DB->get_record('local_learning_courses', ['courseid' => $cid, 'learningplanid' => $planid], 'id', IGNORE_MULTIPLE);
            $cname = (string)$DB->get_field('course', 'fullname', ['id' => $cid]);
            if (!$llc || $cname === '') {
                return ['ok' => false, 'message' => 'La asignatura ' . ($cname ?: '#' . $cid) . ' no está en el plan de la carrera.'];
            }
            $cards = [];
            $dates = [];
            foreach ((array)($g['cards'] ?? []) as $card) {
                $day = (int)($card['day'] ?? 0);
                $a = (int)($card['start'] ?? -1);
                $b = (int)($card['end'] ?? -1);
                $ds = array_values(array_filter(array_map('strval', (array)($card['dates'] ?? [])), function ($x) {
                    return (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $x);
                }));
                if ($day < 1 || $day > 7 || $a < 0 || $b <= $a || $b > 24 * 60 || !$ds) {
                    return ['ok' => false, 'message' => $cname . ': hay un horario inválido.'];
                }
                foreach ($ds as $x) {
                    if ((int)date('N', strtotime($x . ' 12:00:00')) !== $day) {
                        return ['ok' => false, 'message' => $cname . ': la fecha ' . $x . ' no cae en el día indicado.'];
                    }
                }
                $cards[] = ['day' => $day, 'start' => $a, 'end' => $b, 'dates' => $ds, 'roomid' => (int)($g['roomid'] ?? 0)];
                $dates = array_merge($dates, $ds);
            }
            if (!$cards) {
                return ['ok' => false, 'message' => $cname . ': no tiene horario.'];
            }
            $dates = array_values(array_unique($dates));
            sort($dates);
            $roomid = (int)($g['roomid'] ?? 0);
            if ($roomid && !$DB->record_exists('gmk_classrooms', ['id' => $roomid])) {
                return ['ok' => false, 'message' => $cname . ': el aula no existe.'];
            }
            $userids = array_values(array_unique(array_map('intval', (array)($g['userids'] ?? []))));
            $teacherid = (int)($g['teacherid'] ?? 0);
            // Choques con otras clases del docente o del aula en las mismas fechas y horas.
            foreach (['instructorid' => $teacherid, 'classroomid' => $roomid] as $field => $val) {
                if (!$val) {
                    continue;
                }
                $others = $DB->get_records_select('gmk_class', "$field = :v AND closed = 0 AND enddate >= :ini AND initdate <= :fin",
                    ['v' => $val, 'ini' => strtotime($dates[0] . ' 00:00:00'), 'fin' => strtotime(end($dates) . ' 23:59:59')],
                    '', 'id, name');
                foreach ($others as $o) {
                    foreach ($DB->get_records('gmk_class_schedules', ['classid' => $o->id]) as $sc) {
                        $od = json_decode((string)$sc->assigned_dates, true) ?: [];
                        $oa = (int)substr($sc->start_time, 0, 2) * 60 + (int)substr($sc->start_time, 3, 2);
                        $ob = (int)substr($sc->end_time, 0, 2) * 60 + (int)substr($sc->end_time, 3, 2);
                        foreach ($cards as $card) {
                            if ($card['start'] < $ob && $oa < $card['end'] && array_intersect($card['dates'], $od)) {
                                $warn[] = $cname . ': ' . ($field === 'instructorid' ? 'el docente' : 'el aula') . ' ya tiene ' . $o->name;
                                break 2;
                            }
                        }
                    }
                }
            }
            $starts = array_column($cards, 'start');
            $ends = array_column($cards, 'end');
            $mode = self::mode_of($g);
            // La salida al mar siempre es presencial y fuera del instituto.
            $lack = self::missing($mode, !empty($g['offsite']) || !empty($d['outing']), [$roomid]);
            if ($lack) {
                return ['ok' => false, 'message' => $cname . ': ' . self::MISSING[$lack[0]]];
            }
            $norm[] = ['key' => 'int-' . $planid . '-' . $cid . '-' . $dates[0], 'courseid' => $cid, 'name' => $cname,
                'userids' => $userids, 'start' => min($starts), 'end' => max($ends), 'cards' => $cards, 'dates' => $dates,
                'levels' => [], 'plans' => [$planid], 'planid' => $planid, 'teacherid' => $teacherid, 'roomid' => $roomid,
                'mode' => $mode, 'jornada' => (string)($g['jornada'] ?? 'Diurna'), 'number' => 1, 'llcid' => (int)$llc->id,
                'cupo' => (int)($g['cupo'] ?? 0)];
        }
        $warn = array_values(array_unique($warn));
        if ($warn && empty($d['force'])) {
            return ['ok' => false, 'conflicts' => $warn, 'message' => 'Hay choques de horario; revíselos o publique de todos modos.'];
        }
        $report = ['created' => [], 'existing' => [], 'failed' => [], 'more' => false, 'conflicts' => $warn];
        $t0 = time();
        foreach ($norm as $g) {
            $ini = usergetmidnight(strtotime($g['dates'][0] . ' 00:00:00'));
            // Salidas al mar: dos pueden empezar el mismo dia; la repeticion la evita publish_outing (un alumno, una salida).
            $prev = !empty($d['outing']) ? false : $DB->get_record_select('gmk_class', 'corecourseid = :c AND learningplanid = :p AND periodid = :per AND initdate = :i',
                ['c' => $g['courseid'], 'p' => $planid, 'per' => $pid, 'i' => $ini], 'id, name', IGNORE_MULTIPLE);
            if ($prev) {
                $report['existing'][] = ['classid' => (int)$prev->id, 'name' => $prev->name];
                continue;
            }
            if (($report['created'] || $report['failed']) && time() - $t0 > self::TIME_BUDGET) {
                $report['more'] = true;   // la siguiente llamada sigue donde quedo (las ya creadas se saltan)
                break;
            }
            try {
                $classid = self::create_group_class($period, $g, []);
                $report['created'][] = ['classid' => $classid, 'name' => $DB->get_field('gmk_class', 'name', ['id' => $classid]),
                    'queue' => count($g['userids'])];
            } catch (\Throwable $e) {
                $report['failed'][] = ['name' => $g['name'], 'error' => $e->getMessage()];
            }
        }
        $msg = count($report['created']) . ' clase(s) creada(s)';
        if ($report['existing']) {
            $msg .= ', ' . count($report['existing']) . ' ya existían';
        }
        if ($report['failed']) {
            $msg .= ', ' . count($report['failed']) . ' con error';
        }
        return ['ok' => !$report['failed'], 'message' => $msg . ($report['more'] ? ' (continúa…)' : '.'), 'saved' => $report];
    }
}
