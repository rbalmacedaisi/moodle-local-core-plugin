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
 * Task schedule configuration for the local_grupomakro_core plugin.
 *
 * @package    local_grupomakro_core
 * @copyright  2022 Solutto Consulting <dev@soluttoconsulting.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$tasks = [
    [
        // Monday 07:00: nudge teachers whose class gradebook weights still
        // don't total 100% after week 3. Weekly on purpose — the dashboard
        // banner is the always-on channel, this is the reminder.
        'classname' => 'local_grupomakro_core\task\warn_incomplete_gradebook_weights',
        'blocking' => 0,
        'minute' => '0',
        'hour' => '7',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '1',
    ],
    [
        'classname' => 'local_grupomakro_core\task\inactive_users',
        'blocking' => 0,
        'minute' => '0',
        'hour' => '0',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
    [
        'classname' => 'local_grupomakro_core\task\close_expired_schedules',
        'blocking' => 0,
        'minute' => '0',
        'hour' => '1',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
    [
        // Cron residual cada 6h. El flujo principal es tiempo real via
        // webhook Express -> Moodle y hook user_loggedin (throttle 6h).
        // Este cron solo limpia filas con lastupdated > 24h que se hayan
        // escapado de ambos caminos (pagos hechos offline, Odoo down, etc).
        'classname' => 'local_grupomakro_core\task\update_financial_status',
        'blocking' => 0,
        'minute' => '0',
        'hour' => '*/6',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
    [
        'classname' => 'local_grupomakro_core\task\process_period_transition',
        'blocking' => 0,
        'minute' => '30',
        'hour' => '3',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
    [
        // Aviso a repitentes cuando hay una clase aprobada de la asignatura que reprobaron (solo si
        // planning_notify_repeaters esta activo; idempotente: un aviso por estudiante, asignatura y periodo).
        'classname' => 'local_grupomakro_core\task\notify_repeaters',
        'blocking' => 0,
        'minute' => '15',
        'hour' => '7',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
    [
        // Avance automatico de cuatrimestre/bimestre de los estudiantes activos
        // (idempotente: solo escribe al iniciar una franja nueva de 2 meses).
        'classname' => 'local_grupomakro_core\task\advance_academic_progress',
        'blocking' => 0,
        'minute' => '45',
        'hour' => '3',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
    [
        'classname' => 'local_grupomakro_core\task\end_bbb_sessions',
        'blocking' => 0,
        'minute' => '*/5',
        'hour' => '*',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
    [
        'classname' => 'local_grupomakro_core\task\mark_absent_students_inactive',
        'blocking' => 0,
        'minute' => '0',
        'hour' => '4',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
    [
        // Samples live BBB meetings every 2 minutes to accumulate per-student presence time.
        'classname' => 'local_grupomakro_core\task\poll_bbb_attendance',
        'blocking' => 0,
        'minute' => '*/2',
        'hour' => '*',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
    [
        // Marks attendance (70% permanence) once a virtual session ends. Runs every 5 minutes.
        'classname' => 'local_grupomakro_core\task\reconcile_bbb_attendance',
        'blocking' => 0,
        'minute' => '*/5',
        'hour' => '*',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
    [
        // Auto-expire pending module invoice requests whose window has elapsed
        // (default 30 days). Runs once per hour to avoid choking the row lock.
        'classname' => 'local_grupomakro_core\task\expire_module_requests',
        'blocking' => 0,
        'minute' => '15',
        'hour' => '*',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
    [
        // Audita el vinculo BBB<->asistencia cada 6h. Borra relations cuyo
        // classid ya no existe (basura referencial de migraciones viejas),
        // re-sincroniza gmk_class.bbbmoduleids cuando esta desfasado de las
        // relaciones reales, y notifica al docente cuando su clase abierta
        // tiene sesiones con bbbmoduleid NULL (caso "no hay sesion
        // vinculada" reportado el 2026-09-17).
        'classname' => 'local_grupomakro_core\task\audit_bbb_linkage',
        'blocking' => 0,
        'minute' => '30',
        'hour' => '*/6',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
    [
        // Geofencing QR de asistencia: envia el recordatorio diario al admin
        // con el link one-time para registrar la IP actual del instituto. Solo
        // envia si el kill switch esta ON y si attendance_qr_admin_email esta
        // configurado. Tambien limpia filas expiradas del registro dinamico.
        // La hora exacta se controla con attendance_qr_reminder_time (default
        // 06:00 TZ Panama); aqui corre cada 30 min y el cron decide si toca.
        'classname' => 'local_grupomakro_core\task\send_institute_ip_reminder',
        'blocking' => 0,
        'minute' => '*/30',
        'hour' => '*',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
    [
        // Recalcula la nota guardada (gmk_course_progre) de los estudiantes cuya
        // asistencia cambio desde la corrida anterior: asistencia tomada o
        // corregida (QR, BBB, docente, Bienestar, faltas automaticas) y sesiones
        // eliminadas. La nota de clase incluye la asistencia pero solo se
        // resincronizaba al calificar. Cada 10 minutos.
        'classname' => 'local_grupomakro_core\task\sync_grades_after_attendance',
        'blocking' => 0,
        'minute' => '*/10',
        'hour' => '*',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
    [
        // Conciliacion semanal completa de la ultima nota (como
        // cli/sync_latest_grades.php --apply): red de seguridad para cambios que
        // no dejan rastro (scripts directos a BD, deshacer marcas).
        'classname' => 'local_grupomakro_core\task\sync_all_latest_grades',
        'blocking' => 0,
        'minute' => '30',
        'hour' => '3',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '0',
    ],
    [
        // Mesa de ayuda (20261001120): cierre por falta de respuesta del estudiante.
        'classname' => 'local_grupomakro_core\task\support_autoclose',
        'blocking' => 0,
        'minute' => '*/15',
        'hour' => '*',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
    [
        // Mesa de ayuda, fase 2 (20261001121): escalera de escalamiento y acuse.
        'classname' => 'local_grupomakro_core\task\support_escalate',
        'blocking' => 0,
        'minute' => '*/5',
        'hour' => '*',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
    [
        // Resumen diario: corre cada hora y envia una vez al dia desde tkt_digest_hour.
        'classname' => 'local_grupomakro_core\task\support_digest',
        'blocking' => 0,
        'minute' => '5',
        'hour' => '*',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
    [
        // Dashboard administrativo (20261001129): alertas de ANS (apagadas con dash_alerts_enabled = 0).
        'classname' => 'local_grupomakro_core\task\dashboard_escalate',
        'blocking' => 0,
        'minute' => '*/15',
        'hour' => '*',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
    [
        // Resumen diario: cada hora, envia una vez por dia habil desde dash_digest_hour.
        'classname' => 'local_grupomakro_core\task\dashboard_digest',
        'blocking' => 0,
        'minute' => '10',
        'hour' => '*',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
    [
        // Aula v332: tareas y evaluaciones de cada grupo desde sus modulos aprobados, con las fechas de sus clases.
        'classname' => 'local_grupomakro_core\task\aula_plan_grupos',
        'blocking' => 0,
        'minute' => '*/10',
        'hour' => '*',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
    [
        // Cartas (20261001130): asignacion, alertas de plazo, recordatorios y resumen diario.
        'classname' => 'local_grupomakro_core\task\letters_sla',
        'blocking' => 0,
        'minute' => '*/15',
        'hour' => '*',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
    [
        // Homologación automática entre planes (29-dic-2026): Buceo -> Soldadura y las demás reglas activas.
        'classname' => 'local_grupomakro_core\task\apply_homologation_rules',
        'blocking' => 0,
        'minute' => '*/30',
        'hour' => '*',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
];
