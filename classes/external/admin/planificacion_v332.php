<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Web services de aprobacion de horarios para la interfaz v332 (H10). Exponen las mismas acciones que ajax.php
 * (que exige la sesion del navegador) para que la API ISI las use con su token de servicio. Devuelven el mismo
 * JSON que ajax.php, como texto en 'data'.
 *
 * @package    local_grupomakro_core
 * @copyright  2026 Grupo Makro
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_grupomakro_core\external\admin;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/externallib.php');

use external_api;
use external_function_parameters;
use external_single_structure;
use external_value;
use local_grupomakro_core\local\planning\approval_actions;

class planificacion_v332 extends external_api {

    private static function check(array $caps): void {
        $context = \context_system::instance();
        self::validate_context($context);
        foreach ($caps as $c) {
            require_capability($c, $context);
        }
    }

    private static function out(array $r): array {
        return ['data' => json_encode($r, JSON_UNESCAPED_UNICODE)];
    }

    public static function data_returns() {
        return new external_single_structure(['data' => new external_value(PARAM_RAW, 'JSON igual al de ajax.php')]);
    }

    // ---- estudiantes planificados de una clase ----
    public static function planned_students_parameters() {
        return new external_function_parameters(['classid' => new external_value(PARAM_INT, 'Clase (gmk_class.id)')]);
    }
    public static function planned_students($classid) {
        $p = self::validate_parameters(self::planned_students_parameters(), ['classid' => $classid]);
        self::check(['local/grupomakro_core:manage_schedules']);
        return self::out(approval_actions::planned_students((int)$p['classid']));
    }
    public static function planned_students_returns() {
        return self::data_returns();
    }

    // ---- inscribir una seleccion de planificados ----
    public static function bulk_enroll_parameters() {
        return new external_function_parameters([
            'classid' => new external_value(PARAM_INT, 'Clase (gmk_class.id)'),
            'userids' => new external_value(PARAM_RAW, 'JSON con los ids de usuario'),
            'force_over_quota' => new external_value(PARAM_INT, '1 = ampliar el cupo', VALUE_DEFAULT, 0),
        ]);
    }
    public static function bulk_enroll($classid, $userids, $force_over_quota = 0) {
        $p = self::validate_parameters(self::bulk_enroll_parameters(),
            ['classid' => $classid, 'userids' => $userids, 'force_over_quota' => $force_over_quota]);
        self::check(['local/grupomakro_core:manage_schedules', 'local/grupomakro_core:bulk_enroll']);
        return self::out(approval_actions::bulk_enroll((int)$p['classid'], json_decode($p['userids'], true),
            (int)$p['force_over_quota']));
    }
    public static function bulk_enroll_returns() {
        return self::data_returns();
    }

    // ---- aprobar todas las clases sin aprobar de un periodo ----
    public static function approve_period_parameters() {
        return new external_function_parameters([
            'periodid' => new external_value(PARAM_INT, 'Periodo academico'),
            'force' => new external_value(PARAM_INT, '1 = aprobar aunque haya clases sobre el quorum', VALUE_DEFAULT, 0),
            'quorumlimit' => new external_value(PARAM_INT, 'Quorum maximo por clase', VALUE_DEFAULT, 40),
        ]);
    }
    public static function approve_period($periodid, $force = 0, $quorumlimit = 40) {
        $p = self::validate_parameters(self::approve_period_parameters(),
            ['periodid' => $periodid, 'force' => $force, 'quorumlimit' => $quorumlimit]);
        self::check(['local/grupomakro_core:manage_schedules', 'local/grupomakro_core:bulk_enroll']);
        return self::out(approval_actions::approve_period((int)$p['periodid'], (int)$p['force'], (int)$p['quorumlimit']));
    }
    public static function approve_period_returns() {
        return self::data_returns();
    }

    // ---- v332 (H10): publicar una cohorte intensiva como clases del periodo ----
    public static function publish_intensive_parameters() {
        return new external_function_parameters([
            'data' => new external_value(PARAM_RAW, 'JSON {periodid, planid, force, groups:[{courseid, teacherid, roomid, mode, userids, cards}]}'),
        ]);
    }
    public static function publish_intensive($data) {
        $p = self::validate_parameters(self::publish_intensive_parameters(), ['data' => $data]);
        self::check(['local/grupomakro_core:manage_schedules']);
        $d = json_decode($p['data'], true);
        if (!is_array($d)) {
            return self::out(['ok' => false, 'message' => 'Datos inválidos.']);
        }
        return self::out(!empty($d['outing']) ? \local_grupomakro_core\local\planning\publisher::publish_outing($d)
            : \local_grupomakro_core\local\planning\publisher::publish_intensive($d));
    }
    public static function publish_intensive_returns() {
        return self::data_returns();
    }
}
