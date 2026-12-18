<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Access definitions for the local_grupomakro_core plugin.
 *
 * @package     local_grupomakro_core
 * @category    string
 * @copyright   2022 Solutto Consulting <dev@soluttoconsulting.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$capabilities = array(
    'local/grupomakro_core:seeallorders' => array(
        'captype' => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(),
    ),
    'local/grupomakro_core:manageletters' => array(
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(),
    ),
    'local/grupomakro_core:managerequests' => array(
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(),
    ),
    'local/grupomakro_core:viewallletterrequests' => array(
        'captype' => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(),
    ),
    // Cartas (20261001130): metricas de pendientes y ANS (dashboard administrativo).
    'local/grupomakro_core:letters_viewmetrics' => array(
        'captype' => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:viewabsencedashboard' => array(
        'captype' => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(),
    ),
    'local/grupomakro_core:manage_classes' => array(
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(
            'editingteacher' => CAP_ALLOW,
            'manager' => CAP_ALLOW,
        ),
    ),
    'local/grupomakro_core:managediplomas' => array(
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(
            'manager' => CAP_ALLOW,
        ),
    ),
    'local/grupomakro_core:viewdiplomas' => array(
        'captype' => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(
            'manager' => CAP_ALLOW,
            'editingteacher' => CAP_ALLOW,
        ),
    ),
    'local/grupomakro_core:verifydiplomas' => array(
        'captype' => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(
            'guest' => CAP_ALLOW,
            'user' => CAP_ALLOW,
        ),
    ),
    // Director-level dashboard: lists revalidations across every class in the
    // institute, so it stays with management roles. Teachers manage their own
    // revalidations from the grades grid of their class instead.
    'local/grupomakro_core:view_revalidations_dashboard' => array(
        'captype' => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(
            'manager' => CAP_ALLOW,
        ),
    ),
    'local/grupomakro_core:create_extemporaneous_revalidations' => array(
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(
            'manager' => CAP_ALLOW,
        ),
    ),
    'local/grupomakro_core:view_failed_subjects_report' => array(
        'captype' => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(
            'manager' => CAP_ALLOW,
            'editingteacher' => CAP_ALLOW,
        ),
    ),
    'local/grupomakro_core:enrol_from_failed_subjects_report' => array(
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(
            'manager' => CAP_ALLOW,
        ),
    ),
    'local/grupomakro_core:manageannouncements' => array(
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(
            'manager' => CAP_ALLOW,
        ),
    ),
    'local/grupomakro_core:viewannouncements' => array(
        'captype' => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(
            'manager' => CAP_ALLOW,
            'editingteacher' => CAP_ALLOW,
        ),
    ),
    // Homologations: applying a homologated grade to a student, reverting one,
    // and managing the homologation rule catalogue. These flows used to be
    // gated on moodle/site:config directly in ajax.php and in the external
    // classes, which meant only site admins could run them regardless of what
    // the role matrix said.
    'local/grupomakro_core:manage_homologations' => array(
        'riskbitmask' => RISK_DATALOSS,
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(
            'manager' => CAP_ALLOW,
        ),
    ),
    'local/grupomakro_core:view_movement_audit' => array(
        'captype' => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(
            'manager' => CAP_ALLOW,
            'editingteacher' => CAP_ALLOW,
        ),
    ),
    'local/grupomakro_core:annul_movement' => array(
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(
            'manager' => CAP_ALLOW,
        ),
    ),
    'local/grupomakro_core:manageacademicstatus' => array(
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(
            'manager' => CAP_ALLOW,
        ),
    ),
    'local/grupomakro_core:editsupportteacher' => array(
        'riskbitmask' => RISK_PERSONAL,
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(
            'manager' => CAP_ALLOW,
        ),
    ),
    // ── Wellness module (RF-01..06, RF-09.1, RF-09.2) ────────────────────
    'local/grupomakro_core:view_wellness' => array(
        'captype' => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(
            'user' => CAP_ALLOW,
        ),
    ),
    'local/grupomakro_core:manage_wellness' => array(
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(
            'manager' => CAP_ALLOW,
        ),
    ),
    // ── Wellness psychology (RF-03, RF-09.3) ───────────────────────────────
    // Manager + custom 'psicologo' archetype (created via admin/roles).
    // Holders can manage the agenda and the staff roster.
    'local/grupomakro_core:manage_psychology_appointments' => array(
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(
            'manager' => CAP_ALLOW,
        ),
    ),

    // ── Credit report (informe de créditos) ────────────────────────────────
    // Required by pages/credit_report.php. Default to 'manager' so existing
    // siteadmins keep their level of access; per-role bundle for the
    // gmk_* operational roles will be assigned in a later upgrade.
    'local/grupomakro_core:view_credit_report' => array(
        'captype' => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(
            'manager' => CAP_ALLOW,
        ),
    ),

    // ── WORKFLOW MATRIX PR2: capabilities for the gmk_* operational roles ──
    // Added here so create_roles()/assign_capabilities_to_internal_roles()
    // (db/upgradelib.php) can hand each one to its owning role. All are
    // 'manager' archetype by retrocompatibility: siteadmins keep the same
    // level of access they had under moodle/site:config, and the role-by-role
    // bundle is applied by PR2. PR3+ then gates the pages with these caps.
    'local/grupomakro_core:manage_users' => array(
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:manage_courses' => array(
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:manage_schedules' => array(
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    // Lectura del calendario global de clases (schedules.php) y de los web
    // services de solo lectura que lo alimentan. NO habilita los de
    // escritura (copy_activity, check_copy_conflicts, delete_session,
    // approve_course_class_schedules, save_generation_result, ...): esos
    // siguen exigiendo manage_schedules. Usado por el Psicologo/a para
    // ver y filtrar horarios de las clases sin capacidad de modificarlos.
    'local/grupomakro_core:view_schedules' => array(
        'captype' => 'read', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('user' => CAP_ALLOW),
    ),
    'local/grupomakro_core:manage_teachers' => array(
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:manage_teacher_availability' => array(
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:manage_institutions' => array(
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:manage_institutional_contracts' => array(
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:manage_meetings' => array(
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:manage_modules' => array(
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:manage_orders' => array(
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:manage_academic_calendar' => array(
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:manage_academic_planning' => array(
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:manage_student_timeline' => array(
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:manage_financial_config' => array(
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:manage_financial_webhooks' => array(
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:manage_debug' => array(
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:import_users' => array(
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:bulk_enroll' => array(
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    // Import grades (Q10): bulk write of final grades from an Excel file.
    // Risk: DATA LOSS + PERSONAL — overrides the "Nota Final Integrada" grade
    // item per row and rewrites gmk_course_progre + status. Kept as its own
    // cap so import_grades.php and the two AJAX endpoints can be granted
    // independently of grade:manage (which also rewrites weights/categories).
    'local/grupomakro_core:import_grades' => array(
        'riskbitmask' => RISK_DATALOSS | RISK_PERSONAL,
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:bulk_attendance_actions' => array(
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:export_students' => array(
        'captype' => 'read', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:view_academic_panel' => array(
        'captype' => 'read', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:view_classmanagement' => array(
        'captype' => 'read', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:view_student_timeline' => array(
        'captype' => 'read', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:view_student_population' => array(
        'captype' => 'read', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:view_active_students_by_class' => array(
        'captype' => 'read', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:view_attendance_pdf' => array(
        'captype' => 'read', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:view_overlap_analytics' => array(
        'captype' => 'read', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:view_academic_demand_gaps' => array(
        'captype' => 'read', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:view_log' => array(
        'captype' => 'read', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    // Ver el estado financiero de cada estudiante (columna y filtro de la tabla de
    // estudiantes del panel academico) sin poder cambiar su estado academico.
    'local/grupomakro_core:view_student_financial_status' => array(
        'captype' => 'read', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:view_financial_health' => array(
        'captype' => 'read', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:view_financial_planning' => array(
        'captype' => 'read', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:view_grade_report' => array(
        'captype' => 'read', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    // RET-01 (20261001080): Solicitud de Retiro del Programa. create es para
    // estudiantes (archetype 'user') y los admin caps son de tipo manager.
    'local/grupomakro_core:create_wdr_request' => array(
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('user' => CAP_ALLOW),
    ),
    'local/grupomakro_core:view_wdr_requests' => array(
        'captype' => 'read', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:manage_wdr_requests' => array(
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    // Etapa final del retiro: checklist RET-01 y ejecucion del retiro formal
    // (Odoo + Moodle). Secretaria Academica y Registros Academicos.
    'local/grupomakro_core:process_wdr_formal' => array(
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    // Mesa de ayuda con tickets (20261001120). Ver docs/planning/PLAN_TICKETS_SOPORTE.md §3.
    // support_create: cualquier usuario autenticado abre tickets. El resto se
    // reparte por rol en db/upgradelib.php (assign_capabilities_to_internal_roles).
    'local/grupomakro_core:support_create' => array(
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('user' => CAP_ALLOW),
    ),
    'local/grupomakro_core:support_agent' => array(
        'riskbitmask' => RISK_PERSONAL,
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:support_supervise' => array(
        'riskbitmask' => RISK_PERSONAL,
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    // Sin archetype a proposito: los tickets confidenciales (Psicologia) solo
    // los ven sus agentes y gerencia. El codigo la evalua sin "doanything",
    // asi que ser administrador del sitio no basta.
    'local/grupomakro_core:support_viewconfidential' => array(
        'riskbitmask' => RISK_PERSONAL,
        'captype' => 'read', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(),
    ),
    'local/grupomakro_core:support_manage' => array(
        'riskbitmask' => RISK_CONFIG,
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    // 20261001126: sugerencias del asistente semanal (anadir, descartar). Los
    // mismos roles que support_manage (upgradelib.php); la pagina de
    // configuracion exige ademas support_manage.
    'local/grupomakro_core:support_assistant' => array(
        'riskbitmask' => RISK_CONFIG,
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    'local/grupomakro_core:support_receive_escalations' => array(
        'captype' => 'read', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(),
    ),
    // 20261001122: reasignar cualquier ticket no confidencial (incluso a otra
    // area). Supervisores, gerencia y TI (gmk_soporte_ti); ver upgradelib.php.
    // Los confidenciales solo los reasignan Psicologia y gerencia (codigo).
    'local/grupomakro_core:support_reassign' => array(
        'riskbitmask' => RISK_PERSONAL,
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    // 20261001129: dashboard administrativo "Mis pendientes" (pages/admin_dashboard.php).
    // Roles en upgradelib.php (local_grupomakro_core_assign_dashboard_caps).
    'local/grupomakro_core:view_admin_dashboard' => array(
        'captype' => 'read', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    // Vista "Mi equipo": la cola completa de todas las fuentes (supervisores y gerencia).
    'local/grupomakro_core:view_admin_dashboard_team' => array(
        'riskbitmask' => RISK_PERSONAL,
        'captype' => 'read', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    // Configurar ANS, horario, alertas y que el dashboard sea el inicio.
    'local/grupomakro_core:dashboard_manage' => array(
        'riskbitmask' => RISK_CONFIG,
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    // Recibe las alertas criticas del dashboard ademas del rol gmk_gerencia.
    'local/grupomakro_core:dashboard_receive_escalations' => array(
        'captype' => 'read', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(),
    ),
    // 20261001131: seguimiento de inasistencias (pages/absence_cases.php).
    // Registrar gestiones de contacto en los casos (Bienestar).
    'local/grupomakro_core:manage_absence_cases' => array(
        'riskbitmask' => RISK_PERSONAL,
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    // Pestana de supervision con indicadores (gerencia y administradores).
    'local/grupomakro_core:supervise_absence_cases' => array(
        'riskbitmask' => RISK_PERSONAL,
        'captype' => 'read', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
    // 20261210070 · Aula v332 (H7). La API ISI (usuario de servicio) actúa como el
    // usuario de la v332 que pidió la acción y declara su rol v332.
    'local/grupomakro_core:aula_actuar_como' => array(
        'riskbitmask' => RISK_CONFIG | RISK_PERSONAL | RISK_XSS,
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(),
    ),
    // 20261210140 · Mesa de ayuda v332 (H14). La API ISI (usuario de servicio) ejecuta la mesa de
    // ayuda de Moodle como la persona de la v332 que pidió la acción.
    'local/grupomakro_core:mesa_actuar_como' => array(
        'riskbitmask' => RISK_CONFIG | RISK_PERSONAL | RISK_XSS,
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(),
    ),
    // Aprobar o devolver módulos de contenido (Académico) cuando se entra directo a Moodle.
    'local/grupomakro_core:aula_aprobar_modulos' => array(
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array('manager' => CAP_ALLOW),
    ),
);

// H6 · Académico y Registros v332.
$capabilities = array_merge($capabilities, require(__DIR__ . '/access_academico.php'));
