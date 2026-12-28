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
 * Settings page for the local_grupomakro_core plugin.
 *
 * @package    package_subpackage
 * @copyright  2022 Solutto Consulting <dev@soluttoconsulting.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// The admin tree entries below are registered for every logged-in user, not
// only for holders of moodle/site:config. Each admin_externalpage already
// declares the capability its page needs and Moodle hides the ones the user
// cannot open. While this block was wrapped in `if ($hassiteconfig)` the tree
// was never built at all for the workflow-matrix roles, so
// admin_externalpage_setup() -- which locates the page inside that tree --
// threw "Acceso denegado" on every page that calls it, even after the page's
// own require_capability() had already passed.
//
// The settings pages further down stay behind $hassiteconfig: those write
// site configuration and are genuinely admin-only.
if (isloggedin() && !isguestuser()) {
    $ADMIN->add('courses', new admin_category('grupomakrocore_plugin', new lang_string('admin_category_label', 'local_grupomakro_core')));
    $emojititle = static function(string $emoji, string $label): string {
        return $emoji . ' ' . $label;
    };
    $classManagementPage =new admin_externalpage(
        'grupomakro_core_class_management',
        $emojititle("\u{1F4D8}", get_string('class_management', 'local_grupomakro_core')),
        new moodle_url('/local/grupomakro_core/pages/classmanagement.php'),
        'local/grupomakro_core:view_classmanagement'
    );
    $classSchedulesPage =new admin_externalpage(
        'grupomakro_core_class_schedule',
        $emojititle("\u{1F5D3}\u{FE0F}", get_string('class_schedules', 'local_grupomakro_core')),
        new moodle_url('/local/grupomakro_core/pages/schedules.php'),
        'local/grupomakro_core:manage_schedules'
    );
    $availabilityPanelPage =new admin_externalpage(
        'grupomakro_core_availability_panel',
        $emojititle("\u{1F9D1}\u{200D}\u{1F3EB}", get_string('availability_panel', 'local_grupomakro_core')),
        new moodle_url('/local/grupomakro_core/pages/availabilitypanel.php'),
        'local/grupomakro_core:manage_teacher_availability'
    );
    $availabilityCalendarPage =new admin_externalpage(
        'grupomakro_core_availability_calendar',
        $emojititle("\u{1F4C5}", get_string('availability_calendar', 'local_grupomakro_core')),
        new moodle_url('/local/grupomakro_core/pages/availability.php'),
        'local/grupomakro_core:manage_teacher_availability'
    );
    $schedulesPanelPage =new admin_externalpage(
        'grupomakro_core_schedules_panel',
        $emojititle("\u{1F552}", get_string('schedules_panel', 'local_grupomakro_core')),
        new moodle_url('/local/grupomakro_core/pages/schedulepanel.php'),
        'local/grupomakro_core:manage_schedules'
    );
    $institutionManagementPage =new admin_externalpage(
        'grupomakro_core_institution_management',
        $emojititle("\u{1F3EB}", get_string('institution_management', 'local_grupomakro_core')),
        new moodle_url('/local/grupomakro_core/pages/institutionmanagement.php'),
        'local/grupomakro_core:manage_institutions'
    );
    $academicDirectorPanelPage = new admin_externalpage(
        'grupomakro_core_academic_director_panel',
        $emojititle("\u{1F3AF}", get_string('academic_director_panel', 'local_grupomakro_core')),
        new moodle_url('/local/grupomakro_core/pages/academicpanel.php'),
        'local/grupomakro_core:view_academic_panel'
    );
    $studentTimelinePage = new admin_externalpage(
        'grupomakro_core_student_timeline',
        $emojititle("\u{1F4CA}", 'Línea de Tiempo Estudiantes'),
        new moodle_url('/local/grupomakro_core/pages/student_timeline.php'),
        'local/grupomakro_core:view_student_timeline'
    );
    $moduleManagementPage = new admin_externalpage(
        'grupomakro_core_module_management',
        $emojititle("\u{1F4DA}", 'Gestión de Módulos Independientes'),
        new moodle_url('/local/grupomakro_core/pages/module_management.php'),
        'local/grupomakro_core:manage_modules'
    );
    $teachersManagementPage = new admin_externalpage(
        'grupomakro_core_teachers_management',
        $emojititle("\u{1F469}\u{200D}\u{1F3EB}", get_string('admin_teachers_management', 'local_grupomakro_core')),
        new moodle_url('/local/grupomakro_core/pages/teachers.php'),
        'local/grupomakro_core:manage_teachers'
    );

    // -- IMPORTADORES MASIVOS --
    $importUsersPage = new admin_externalpage(
        'grupomakro_core_import_users',
        $emojititle("\u{1F465}", 'Importar Usuarios (Masivo)'),
        new moodle_url('/local/grupomakro_core/pages/import_users.php'),
        'local/grupomakro_core:import_users'
    );
    $importGradesPage = new admin_externalpage(
        'grupomakro_core_import_grades',
        $emojititle("\u{1F4DD}", 'Importar Notas (Q10)'),
        new moodle_url('/local/grupomakro_core/pages/import_grades.php'),
        'local/grupomakro_core:import_grades'
    );
    $bulkDeletePage = new admin_externalpage(
        'grupomakro_core_bulk_delete_users',
        $emojititle("\u{1F5D1}\u{FE0F}", 'Eliminacion Masiva'),
        new moodle_url('/local/grupomakro_core/pages/bulk_delete_users.php')
    );
    $manageCoursesPage = new admin_externalpage(
        'grupomakro_core_manage_courses',
        $emojititle("\u{1F4C2}", 'Gestor de Cursos'),
        new moodle_url('/local/grupomakro_core/pages/manage_courses.php'),
        'local/grupomakro_core:manage_courses'
    );
    $manageMeetingsPage = new admin_externalpage(
        'grupomakro_core_manage_meetings',
        $emojititle("\u{1F3A5}", 'Gestor de Sesiones Virtuales'),
        new moodle_url('/local/grupomakro_core/pages/manage_meetings.php'),
        'local/grupomakro_core:manage_meetings'
    );
    $bypassFinancialPage = new admin_externalpage(
        'grupomakro_core_bypass_financial',
        $emojititle("\u{1F4B3}", 'Ignorar Estado Financiero en Login'),
        new moodle_url('/local/grupomakro_core/pages/bypass_financial.php'),
        'local/grupomakro_core:manage_financial_config'
    );
    $gracePeriodPage = new admin_externalpage(
        'grupomakro_core_grace_period',
        $emojititle("\u{23F3}", 'Periodo de Gracia en Primer Login'),
        new moodle_url('/local/grupomakro_core/pages/grace_period.php'),
        'local/grupomakro_core:manage_financial_config'
    );
    $debugPublishStatusPage = new admin_externalpage(
        'grupomakro_core_debug_publish_status',
        $emojititle("\u{1F9EA}", 'Debug Publicacion Horarios'),
        new moodle_url('/local/grupomakro_core/pages/debug_publish_status.php'),
        'local/grupomakro_core:manage_debug'
    );
    $fixOrphanedClassidPage = new admin_externalpage(
        'grupomakro_core_fix_orphaned_classid',
        $emojititle("\u{1F527}", 'Fix: Clases Eliminadas (classid huerfano)'),
        new moodle_url('/local/grupomakro_core/pages/fix_orphaned_classid.php'),
        'local/grupomakro_core:manage_debug'
    );
    $resetPeriodPublishPage = new admin_externalpage(
        'grupomakro_core_reset_period_publish',
        $emojititle("\u{1F9F9}", 'Reset: Limpiar Publicacion de Periodo'),
        new moodle_url('/local/grupomakro_core/pages/reset_period_publish.php'),
        'local/grupomakro_core:manage_debug'
    );
    $debugFixDraftPage = new admin_externalpage(
        'grupomakro_core_debug_fix_draft',
        $emojititle("\u{1F50D}", 'Debug: Fix Draft & Grupos Huerfanos'),
        new moodle_url('/local/grupomakro_core/pages/debug_fix_draft.php'),
        'local/grupomakro_core:manage_debug'
    );
    $debugPublishDraftPage = new admin_externalpage(
        'grupomakro_core_debug_publish_draft',
        $emojititle("\u{1F9ED}", 'Debug: Draft Publish Inspector'),
        new moodle_url('/local/grupomakro_core/pages/debug_publish_draft.php'),
        'local/grupomakro_core:manage_debug'
    );
    $overlapAnalyticsPage = new admin_externalpage(
        'grupomakro_core_overlap_analytics',
        $emojititle("\u{1F4C8}", 'Analitica de Solapamientos'),
        new moodle_url('/local/grupomakro_core/pages/overlap_analytics.php'),
        'local/grupomakro_core:view_overlap_analytics'
    );
    $debugOverlapStudentPage = new admin_externalpage(
        'grupomakro_core_debug_overlap_student',
        $emojititle("\u{1F9EA}", 'Debug: Overlap Student Trace'),
        new moodle_url('/local/grupomakro_core/pages/debug_overlap_student_trace.php'),
        'local/grupomakro_core:manage_debug'
    );
    $academicDemandGapsPage = new admin_externalpage(
        'grupomakro_core_academic_demand_gaps',
        $emojititle("\u{1F9E0}", 'Brechas de Demanda Academica'),
        new moodle_url('/local/grupomakro_core/pages/academic_demand_gaps.php'),
        'local/grupomakro_core:view_academic_demand_gaps'
    );
    $scheduleWeeklyViewPage = new admin_externalpage(
        'grupomakro_core_schedule_weekly_view',
        $emojititle("\u{1F5D3}\u{FE0F}", 'Vista Semanal de Horarios'),
        new moodle_url('/local/grupomakro_core/pages/schedule_weekly_view.php'),
        'local/grupomakro_core:manage_schedules'
    );
    $activeStudentsByClassPage = new admin_externalpage(
        'grupomakro_core_active_students_by_class',
        $emojititle("\u{1F393}", get_string('active_students_by_class_page', 'local_grupomakro_core')),
        new moodle_url('/local/grupomakro_core/pages/active_students_by_class.php'),
        'local/grupomakro_core:view_active_students_by_class'
    );
    $debugBbbTeacherJoinPage = new admin_externalpage(
        'grupomakro_core_debug_bbb_teacher_join',
        $emojititle("\u{1F9EA}", 'Debug BBB Join Docente'),
        new moodle_url('/local/grupomakro_core/pages/debug_bbb_teacher_join.php'),
        'local/grupomakro_core:manage_debug'
    );
    $financialPlanningPage = new admin_externalpage(
        'grupomakro_core_financial_planning',
        $emojititle("\u{1F4B0}", 'Analisis Financiero Docente'),
        new moodle_url('/local/grupomakro_core/pages/financial_planning.php'),
        'local/grupomakro_core:view_financial_planning'
    );
    $debugStudentActivityVisibilityPage = new admin_externalpage(
        'grupomakro_core_debug_student_activity_visibility',
        $emojititle("\u{1F9EA}", 'Debug: Student Activity Visibility'),
        new moodle_url('/local/grupomakro_core/pages/debug_student_activity_visibility.php'),
        'local/grupomakro_core:manage_debug'
    );
    $syncBbbRecordingsPage = new admin_externalpage(
        'grupomakro_core_sync_bbb_recordings',
        $emojititle("\u{1F399}\u{FE0F}", 'Sincronizar Grabaciones BBB'),
        new moodle_url('/local/grupomakro_core/pages/sync_bbb_recordings.php'),
        'local/grupomakro_core:manage_meetings'
    );
    $debugProgreApprovedOrphansPage = new admin_externalpage(
        'grupomakro_core_debug_progre_approved_orphans',
        $emojititle("\u{1F9EC}", 'Inconsistencias Progreso: aprobado + huerfano'),
        new moodle_url('/local/grupomakro_core/pages/debug_progre_approved_orphans.php'),
        'local/grupomakro_core:manage_debug'
    );
    $debugApprovedZeroGradePage = new admin_externalpage(
        'grupomakro_core_debug_approved_zero_grade',
        $emojititle("\u{1F9EA}", 'Debug: Aprobada con nota 0'),
        new moodle_url('/local/grupomakro_core/pages/debug_approved_zero_grade.php'),
        'local/grupomakro_core:manage_debug'
    );
    $debugAssignSubmissionVisibilityPage = new admin_externalpage(
        'grupomakro_core_debug_assign_submission_visibility',
        $emojititle("\u{1F9EA}", 'Debug: Entrega Tarea (texto/adjuntos)'),
        new moodle_url('/local/grupomakro_core/pages/debug_assign_submission_visibility.php'),
        'local/grupomakro_core:manage_debug'
    );
    $fixBbbLiveAttendancePage = new admin_externalpage(
        'grupomakro_core_fix_bbb_live_attendance',
        $emojititle("\u{1F3A5}", get_string('fix_bbb_live_attendance', 'local_grupomakro_core')),
        new moodle_url('/local/grupomakro_core/pages/fix_bbb_live_attendance.php'),
        'local/grupomakro_core:manage_classes'
    );
    $debugStudentSubjectStatusPage = new admin_externalpage(
        'grupomakro_core_debug_student_subject_status',
        $emojititle("\u{1F9EA}", 'Debug: Estado materia estudiante'),
        new moodle_url('/local/grupomakro_core/pages/debug_student_subject_status.php'),
        'local/grupomakro_core:manage_debug'
    );
    $studentPopulationPage = new admin_externalpage(
        'grupomakro_core_student_population',
        $emojititle("\u{1F465}", 'Poblacion Estudiantil'),
        new moodle_url('/local/grupomakro_core/pages/student_population.php'),
        'local/grupomakro_core:view_student_population'
    );
    $absenceDashboardPage = new admin_externalpage(
        'grupomakro_core_absence_dashboard',
        $emojititle("\u{1F4CA}", get_string('absence_dashboard', 'local_grupomakro_core')),
        new moodle_url('/local/grupomakro_core/pages/absence_dashboard.php'),
        'local/grupomakro_core:viewabsencedashboard'
    );
    $classCourseidAuditPage = new admin_externalpage(
        'grupomakro_core_class_courseid_audit',
        $emojititle("\u{1F50D}", 'Auditor\u00eda: courseid mal asignado en gmk_class'),
        new moodle_url('/local/grupomakro_core/pages/debug_class_courseid_mismatch.php'),
        'local/grupomakro_core:manage_debug'
    );
    $letterTypesPage = new admin_externalpage(
        'grupomakro_core_letter_types',
        $emojititle("\u{1F4C4}", 'Catalogo de Cartas'),
        new moodle_url('/local/grupomakro_core/pages/lettertypes.php'),
        'local/grupomakro_core:manageletters'
    );
    $letterRequestsPage = new admin_externalpage(
        'grupomakro_core_letter_requests',
        $emojititle("\u{1F4EC}", 'Bandeja Solicitudes de Cartas'),
        new moodle_url('/local/grupomakro_core/pages/letter_desk.php'),
        'local/grupomakro_core:managerequests'
    );
    $bulkEnrollPage = new admin_externalpage(
        'grupomakro_core_bulk_enroll',
        $emojititle("\u{1F4CB}", 'Matrícula Masiva a Plan'),
        new moodle_url('/local/grupomakro_core/pages/bulk_enroll.php'),
        'local/grupomakro_core:bulk_enroll'
    );
    $diplomaGenerationPage = new admin_externalpage(
        'grupomakro_core_diploma_generation',
        $emojititle("\u{1F393}", get_string('diploma_generation', 'local_grupomakro_core')),
        new moodle_url('/local/grupomakro_core/pages/diplomageneration.php'),
        'local/grupomakro_core:viewdiplomas'
    );
    $diplomaTemplatesPage = new admin_externalpage(
        'grupomakro_core_diploma_templates',
        $emojititle("\u{1F3A8}", get_string('diploma_templates', 'local_grupomakro_core')),
        new moodle_url('/local/grupomakro_core/pages/diplomatemplates.php'),
        'local/grupomakro_core:managediplomas'
    );
    $ADMIN->add('grupomakrocore_plugin', $classManagementPage);
    $ADMIN->add('grupomakrocore_plugin', $classSchedulesPage);
    $ADMIN->add('grupomakrocore_plugin', $availabilityPanelPage);
    $ADMIN->add('grupomakrocore_plugin', $availabilityCalendarPage);
    $ADMIN->add('grupomakrocore_plugin', $schedulesPanelPage);
    $ADMIN->add('grupomakrocore_plugin', $institutionManagementPage);
    $ADMIN->add('grupomakrocore_plugin', $academicDirectorPanelPage);
    $ADMIN->add('grupomakrocore_plugin', $studentTimelinePage);
    $ADMIN->add('grupomakrocore_plugin', $moduleManagementPage);
    $ADMIN->add('grupomakrocore_plugin', $teachersManagementPage);
    $ADMIN->add('grupomakrocore_plugin', $importUsersPage);
    $ADMIN->add('grupomakrocore_plugin', $importGradesPage);
    $ADMIN->add('grupomakrocore_plugin', $bulkDeletePage);
    $ADMIN->add('grupomakrocore_plugin', $manageCoursesPage);
    $ADMIN->add('grupomakrocore_plugin', $manageMeetingsPage);
    $ADMIN->add('grupomakrocore_plugin', $bypassFinancialPage);
    $ADMIN->add('grupomakrocore_plugin', $gracePeriodPage);
    $ADMIN->add('grupomakrocore_plugin', $debugPublishStatusPage);
    $ADMIN->add('grupomakrocore_plugin', $fixOrphanedClassidPage);
    $ADMIN->add('grupomakrocore_plugin', $resetPeriodPublishPage);
    $ADMIN->add('grupomakrocore_plugin', $debugFixDraftPage);
    $ADMIN->add('grupomakrocore_plugin', $debugPublishDraftPage);
    $ADMIN->add('grupomakrocore_plugin', $overlapAnalyticsPage);
    $ADMIN->add('grupomakrocore_plugin', $debugOverlapStudentPage);
    $ADMIN->add('grupomakrocore_plugin', $academicDemandGapsPage);
    $ADMIN->add('grupomakrocore_plugin', $scheduleWeeklyViewPage);
    $ADMIN->add('grupomakrocore_plugin', $activeStudentsByClassPage);
    $ADMIN->add('grupomakrocore_plugin', $studentPopulationPage);
    $ADMIN->add('grupomakrocore_plugin', $absenceDashboardPage);
    $ADMIN->add('grupomakrocore_plugin', $classCourseidAuditPage);
    $ADMIN->add('grupomakrocore_plugin', $letterTypesPage);
    $ADMIN->add('grupomakrocore_plugin', $letterRequestsPage);
    $ADMIN->add('grupomakrocore_plugin', $bulkEnrollPage);
    $ADMIN->add('grupomakrocore_plugin', $diplomaGenerationPage);
    $ADMIN->add('grupomakrocore_plugin', $diplomaTemplatesPage);

    // Wellness admin dashboard (RF-09). Gated by manage_wellness capability
    // so it can be assigned to a custom "Bienestar" role without granting
    // full siteadmin rights.
    $wellnessDashboardPage = new admin_externalpage(
        'grupomakro_core_wellness_dashboard',
        // Etiqueta propia, no la del string: dentro de la categoria
        // "Bienestar Estudiantil" repetir ese mismo nombre confundia
        // (se veia Bienestar Estudiantil > Bienestar Estudiantil). El
        // string sigue usandose tal cual en lib.php para el aterrizaje
        // del personal y la navegacion.
        $emojititle("\u{1F91D}", 'Convenios, eventos y carnets'),
        new moodle_url('/local/grupomakro_core/pages/wellness_dashboard.php'),
        'local/grupomakro_core:manage_wellness'
    );

    // Wellness psychology panel (RF-09.3)
    $wellnessPsychologyPanelPage = new admin_externalpage(
        'grupomakro_core_wellness_psychology_panel',
        $emojititle("\u{1F9E0}", 'Psicología (agenda)'),
        new moodle_url('/local/grupomakro_core/pages/wellness_psychology_panel.php'),
        'local/grupomakro_core:manage_psychology_appointments'
    );

    // Wellness staff roster panel (RF-03 / RF-09.3)
    $wellnessStaffPanelPage = new admin_externalpage(
        'grupomakro_core_wellness_staff_panel',
        $emojititle("\u{1F465}", 'Personal asignado'),
        new moodle_url('/local/grupomakro_core/pages/wellness_staff_panel.php'),
        'local/grupomakro_core:manage_psychology_appointments'
    );

    // Bienestar vive en su propia subcategoria. Antes sus pantallas quedaban
    // sueltas entre las casi 70 entradas planas de Gestion Academica, asi que
    // encontrarlas era cuestion de suerte. Agrupadas, el equipo de Bienestar
    // ve su area de un vistazo y el resto del menu deja de crecer.
    $ADMIN->add('grupomakrocore_plugin', new admin_category(
        'grupomakrocore_wellness',
        $emojititle("\u{1F91D}", 'Bienestar Estudiantil')
    ));

    $ADMIN->add('grupomakrocore_wellness', $wellnessDashboardPage);
    $ADMIN->add('grupomakrocore_wellness', $wellnessPsychologyPanelPage);
    $ADMIN->add('grupomakrocore_wellness', $wellnessStaffPanelPage);

    // RF-08: reportes de evaluación docente (Coordinación Académica).
    $wellnessTeacherEvalsPage = new admin_externalpage(
        'grupomakro_core_wellness_teacher_evals',
        $emojititle("\u{1F4CB}", 'Evaluación docente'),
        new moodle_url('/local/grupomakro_core/pages/wellness_teacher_evals.php'),
        'local/grupomakro_core:manage_wellness'
    );
    $ADMIN->add('grupomakrocore_wellness', $wellnessTeacherEvalsPage);

    // ------------------------------------------------------------------
    // Paginas que ya existian pero no estaban enlazadas en ningun menu:
    // solo se podia llegar a ellas escribiendo la URL a mano. Se registran
    // aqui, cada una con la misma capability que la propia pagina exige,
    // para que aparezcan a quien corresponde y no a los demas.
    // ------------------------------------------------------------------
    // academic_planning.php (Planificador Academico) esta DEPRECADA desde el
    // 19-nov-2026: la planificacion se hace en la linea de tiempo. No se enlaza.
    $gmkAcademicCalendarPage = new admin_externalpage(
        'grupomakro_core_academic_calendar',
        $emojititle("\u{1F4C5}", 'Calendario Académico'),
        new moodle_url('/local/grupomakro_core/pages/academiccalendar.php'),
        'local/grupomakro_core:manage_academic_calendar'
    );
    $ADMIN->add('grupomakrocore_plugin', $gmkAcademicCalendarPage);
    $gmkScheduleApprovalPage = new admin_externalpage(
        'grupomakro_core_schedule_approval',
        $emojititle("\u{2705}", 'Aprobación de Horarios'),
        new moodle_url('/local/grupomakro_core/pages/scheduleapproval.php'),
        'local/grupomakro_core:manage_schedules'
    );
    $ADMIN->add('grupomakrocore_plugin', $gmkScheduleApprovalPage);
    $gmkAnnouncementsPage = new admin_externalpage(
        'grupomakro_core_announcements',
        $emojititle("\u{1F4E2}", 'Mensajes a Estudiantes'),
        new moodle_url('/local/grupomakro_core/pages/announcements.php'),
        'local/grupomakro_core:manageannouncements'
    );
    $ADMIN->add('grupomakrocore_plugin', $gmkAnnouncementsPage);
    $gmkRevalidationsDirectorPage = new admin_externalpage(
        'grupomakro_core_revalidations_director',
        $emojititle("\u{1F501}", 'Reválidas (Dirección Académica)'),
        new moodle_url('/local/grupomakro_core/pages/revalidations_director.php'),
        'local/grupomakro_core:view_revalidations_dashboard'
    );
    $ADMIN->add('grupomakrocore_plugin', $gmkRevalidationsDirectorPage);
    $gmkFailedSubjectsPage = new admin_externalpage(
        'grupomakro_core_failed_subjects',
        $emojititle("\u{1F4C9}", 'Informe de Materias Reprobadas'),
        new moodle_url('/local/grupomakro_core/pages/failed_subjects_report.php'),
        'local/grupomakro_core:view_failed_subjects_report'
    );
    $ADMIN->add('grupomakrocore_plugin', $gmkFailedSubjectsPage);
    $gmkCreditReportPage = new admin_externalpage(
        'grupomakro_core_credit_report',
        $emojititle("\u{1F393}", 'Informe de Créditos'),
        new moodle_url('/local/grupomakro_core/pages/credit_report.php'),
        'local/grupomakro_core:view_credit_report'
    );
    $ADMIN->add('grupomakrocore_plugin', $gmkCreditReportPage);
    $gmkHomologationManagerPage = new admin_externalpage(
        'grupomakro_core_homologation_manager',
        $emojititle("\u{1F501}", 'Homologaciones'),
        new moodle_url('/local/grupomakro_core/pages/homologation_manager.php'),
        'local/grupomakro_core:manage_homologations'
    );
    $ADMIN->add('grupomakrocore_plugin', $gmkHomologationManagerPage);
    $gmkOrdersPage = new admin_externalpage(
        'grupomakro_core_orders',
        $emojititle("\u{1F4C4}", 'Contratos / Órdenes'),
        new moodle_url('/local/grupomakro_core/pages/orders.php'),
        'local/grupomakro_core:manage_orders'
    );
    $ADMIN->add('grupomakrocore_plugin', $gmkOrdersPage);
    $gmkContractManagementPage = new admin_externalpage(
        'grupomakro_core_contract_management',
        $emojititle("\u{1F3E2}", 'Contratos Institucionales'),
        new moodle_url('/local/grupomakro_core/pages/contractmanagement.php'),
        'local/grupomakro_core:manage_institutional_contracts'
    );
    $ADMIN->add('grupomakrocore_plugin', $gmkContractManagementPage);
    $gmkFinancialSourcePage = new admin_externalpage(
        'grupomakro_core_financial_source',
        $emojititle("\u{1F4B3}", 'Fuente de Datos Financieros'),
        new moodle_url('/local/grupomakro_core/pages/financial_source.php'),
        'local/grupomakro_core:manage_financial_config'
    );
    $ADMIN->add('grupomakrocore_plugin', $gmkFinancialSourcePage);
    $gmkFinancialDlqPage = new admin_externalpage(
        'grupomakro_core_financial_dlq',
        $emojititle("\u{26A0}", 'Webhooks Financieros Fallidos'),
        new moodle_url('/local/grupomakro_core/pages/financial_webhook_dlq.php'),
        'local/grupomakro_core:manage_financial_webhooks'
    );
    $ADMIN->add('grupomakrocore_plugin', $gmkFinancialDlqPage);
    $gmkExportStudentsPage = new admin_externalpage(
        'grupomakro_core_export_students',
        $emojititle("\u{1F4E4}", 'Exportar Estudiantes'),
        new moodle_url('/local/grupomakro_core/pages/export_students.php'),
        'local/grupomakro_core:export_students'
    );
    $ADMIN->add('grupomakrocore_plugin', $gmkExportStudentsPage);
    $gmkExportGradesPage = new admin_externalpage(
        'grupomakro_core_export_grades',
        $emojititle("\u{1F4E4}", 'Exportar Notas Consolidadas'),
        new moodle_url('/local/grupomakro_core/pages/export_consolidated_grades.php'),
        'local/grupomakro_core:export_students'
    );
    $ADMIN->add('grupomakrocore_plugin', $gmkExportGradesPage);
    $gmkBulkJourneyPage = new admin_externalpage(
        'grupomakro_core_bulk_journey',
        $emojititle("\u{1F504}", 'Actualización Masiva de Jornada'),
        new moodle_url('/local/grupomakro_core/pages/bulk_update_journey.php'),
        'local/grupomakro_core:manage_users'
    );
    $ADMIN->add('grupomakrocore_plugin', $gmkBulkJourneyPage);
    $gmkViewLogPage = new admin_externalpage(
        'grupomakro_core_view_log',
        $emojititle("\u{1F4DC}", 'Visor de Logs'),
        new moodle_url('/local/grupomakro_core/pages/view_log.php'),
        'local/grupomakro_core:view_log'
    );
    $ADMIN->add('grupomakrocore_plugin', $gmkViewLogPage);

    // RET-01 (20261001080): Bandeja administrativa de Solicitudes de Retiro.
    // La consumen Director Academico, Secretaria Academica y Director General.
    // Se registra en la categoria plana (igual que revalidations_director y
    // failed_subjects) y desde lib.php se enlaza al menu superior.
    $gmkWithdrawalRequestsPage = new admin_externalpage(
        'grupomakro_core_withdrawal_requests',
        $emojititle("\u{1F3E2}", 'Solicitudes de Retiro (RET-01)'),
        new moodle_url('/local/grupomakro_core/pages/withdrawal_requests.php'),
        'local/grupomakro_core:view_wdr_requests'
    );
    $ADMIN->add('grupomakrocore_plugin', $gmkWithdrawalRequestsPage);

    $ADMIN->add('grupomakrocore_plugin', $financialPlanningPage);
    $ADMIN->add('grupomakrocore_plugin', $debugStudentActivityVisibilityPage);
    $ADMIN->add('grupomakrocore_plugin', $debugBbbTeacherJoinPage);
    $ADMIN->add('grupomakrocore_plugin', $syncBbbRecordingsPage);
    $ADMIN->add('grupomakrocore_plugin', $debugProgreApprovedOrphansPage);
    $ADMIN->add('grupomakrocore_plugin', $debugApprovedZeroGradePage);
    $ADMIN->add('grupomakrocore_plugin', $debugAssignSubmissionVisibilityPage);
    $ADMIN->add('grupomakrocore_plugin', $fixBbbLiveAttendancePage);
    $ADMIN->add('grupomakrocore_plugin', $debugStudentSubjectStatusPage);
    $ADMIN->add('grupomakrocore_plugin', new admin_externalpage(
        'grupomakro_core_debug_module_enrollment',
        '🔬 Debug: Módulos Independientes',
        new moodle_url('/local/grupomakro_core/pages/debug_module_enrollment.php'),
        'local/grupomakro_core:manage_debug'
    ));

    // grade_report.php used to call admin_externalpage_setup() with the
    // import_grades node, which is admin-only, so view_grade_report holders got
    // "Acceso denegado" from the tree even though the page itself let them in.
    $ADMIN->add('grupomakrocore_plugin', new admin_externalpage(
        'grupomakro_core_grade_report',
        $emojititle("\u{1F4C8}", 'Informe de Calificaciones'),
        new moodle_url('/local/grupomakro_core/pages/grade_report.php'),
        'local/grupomakro_core:view_grade_report'
    ));
}

// Settings pages: these write site configuration, so they stay admin-only.
if ($hassiteconfig) {
    $ADMIN->add('localplugins', new admin_category('grupomakrocore', new lang_string('pluginname', 'local_grupomakro_core')));

    // ── Wellness settings page (RF-09.4 carnet parameters) ────────────────────
    $wellnessSettingsPage = new admin_settingpage(
        'wellness_settingspage',
        'Bienestar: parámetros'
    );
    if ($ADMIN->fulltree) {
        $wellnessSettingsPage->add(new admin_setting_configtext(
            'local_grupomakro_core/wellness_carnet_validity_months',
            'Carnet digital: meses de vigencia',
            'Vigencia por defecto cuando se emite un carnet (RF-07). Mínimo 1, recomendado 12.',
            '12',
            PARAM_INT
        ));
        $wellnessSettingsPage->add(new admin_setting_configtext(
            'local_grupomakro_core/wellness_carnet_logo_url',
            'Carnet digital: logo institucional (URL)',
            'URL pública del logo que se mostrará en el carnet. Vacío = sin logo.',
            '',
            PARAM_URL
        ));
        $wellnessSettingsPage->add(new admin_setting_configcheckbox(
            'local_grupomakro_core/wellness_carnet_auto_issue_on_login',
            'Carnet digital: emitir automáticamente al primer inicio de sesión',
            'Si está activo, el carnet se emite en el primer login del estudiante sin necesidad de que lo pida desde el LXP.',
            1
        ));

        // -- RF-08 Evaluacion docente post-sesion --------------------------------
        // Feature flag maestro. Apagado por defecto para que el primer
        // lanzamiento se haga de forma controlada por la coordinacion academica.
        $wellnessSettingsPage->add(new admin_setting_configcheckbox(
            'local_grupomakro_core/wellness_eval_enabled',
            'Evaluación docente: habilitada',
            'Activa el popup de evaluación post-clase (RF-08). Si se apaga, los endpoints siguen existiendo pero el LXP no los muestra.',
            0
        ));
        // Tiempo minimo entre el fin de la sesion y el momento en que se
        // muestra el popup. Evita que el estudiante reciba el popup durante
        // el descanso o antes de salir del aula.
        $wellnessSettingsPage->add(new admin_setting_configtext(
            'local_grupomakro_core/wellness_eval_delay_minutes',
            'Evaluación docente: minutos de espera tras la sesión',
            'Minutos que deben pasar entre la hora de la sesión y el momento en que el popup aparece. 0 = inmediato al volver al LXP.',
            '60',
            PARAM_INT
        ));
    }
    $ADMIN->add('grupomakrocore', $wellnessSettingsPage);

    /********
     * Settings page: General Settings.
     */
    // Let's add a settings page called "general_settingspage" to the "localplugins" category.
    $settingspage = new admin_settingpage('general_settingspage', new lang_string('general_settingspage', 'local_grupomakro_core'));

    if ($ADMIN->fulltree) {
    
        // Add a setting to indicate the inactivity period.
        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/inactiveafter_x_hours',
            new lang_string('inactiveafter_x_hours', 'local_grupomakro_core'),
            new lang_string('inactiveafter_x_hours_desc', 'local_grupomakro_core'),
            48,
            PARAM_INT)
        );

        // Automatic class close: nothing closes on its own before this date; the
        // academic area closes classes by hand from the teachers' reports until then.
        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/autoclose_not_before',
            'Cierre automático de clases: no antes de',
            'Fecha AAAA-MM-DD. Antes de esa fecha la tarea "Cerrar horarios vencidos" no cierra ninguna clase '
                . '(se cierran a mano según el reporte de los docentes). Ese día cierra todas las clases ya '
                . 'terminadas hasta esa fecha; las que terminen después siguen la regla normal de 7 días. '
                . 'Vacío = solo la regla de 7 días.',
            '',
            '/^(\d{4}-\d{2}-\d{2})?$/'
        ));

        // Student app URL used by QR attendance bridge redirections.
        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/student_app_url',
            'URL base de la interfaz de estudiantes (LXP)',
            'URL base para redirigir al estudiante despues de escanear QR de asistencia.',
            'https://students.isi.edu.pa',
            PARAM_URL
        ));

        // Name printed under the Academic Director signature line of the credit report.
        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/academic_director_name',
            'Nombre del Director Académico',
            'Aparece bajo la línea de firma del Informe de Créditos (PDF y Excel). Vacío = solo el cargo.',
            '',
            PARAM_TEXT
        ));

        // Lifetime in seconds for QR attendance tokens generated by the QR bridge.
        // Controls both the token expiry written into the signed JWT payload
        // (attendance_manager::qr_bridge_ttl) and the grace margin accepted
        // by attendance_qr_bridge.php. Minimum 30s; default 40s to keep the
        // QR realistically scannable on phones.
        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/attendance_qr_ttl_seconds',
            'Duración del QR de asistencia (segundos)',
            'Tiempo de vida del token firmado del QR de asistencia. Default 40. Mínimo recomendado 30.',
            '40',
            PARAM_INT
        ));

        // Feature flag: LXP "Selección de Horarios" section + student self-enrolment.
        // Ships OFF: enrolment is handled exclusively by the Academic Directorate,
        // so get_student_active_classes returns no classes and student_class_enrol
        // rejects every request (defence in depth against direct WS calls).
        // Tick the box to hand schedule picking back to students.
        $settingspage->add(new admin_setting_configcheckbox(
            'local_grupomakro_core/enable_student_schedule_selection',
            new lang_string('enable_student_schedule_selection', 'local_grupomakro_core'),
            new lang_string('enable_student_schedule_selection_desc', 'local_grupomakro_core'),
            0
        ));

        // Geofencing del QR de asistencia: el QR solo es valido si el
        // REMOTE_ADDR del estudiante esta dentro del perimetro del instituto.
        // Ships OFF para no romper nada hasta que TI configure las IPs.
        $settingspage->add(new admin_setting_configcheckbox(
            'local_grupomakro_core/attendance_qr_restrict_to_institute',
            new lang_string('attendance_qr_restrict_to_institute', 'local_grupomakro_core'),
            new lang_string('attendance_qr_restrict_to_institute_desc', 'local_grupomakro_core'),
            0
        ));

        // Allowlist estatica de IPs/CIDRs del instituto. Coma o nueva linea.
        // Si esta vacia, la capa estatica no restringe; solo aplica la capa
        // dinamica (gmk_institute_ip_registry).
        $settingspage->add(new admin_setting_configtextarea(
            'local_grupomakro_core/attendance_qr_ip_allowlist',
            new lang_string('attendance_qr_ip_allowlist', 'local_grupomakro_core'),
            new lang_string('attendance_qr_ip_allowlist_desc', 'local_grupomakro_core'),
            '',
            PARAM_TEXT
        ));

        // TTL en horas de cada IP registrada dinamicamente. El script on-site,
        // el boton del docente y el recordatorio diario vencen a este plazo.
        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/attendance_qr_dynamic_ip_ttl_hours',
            new lang_string('attendance_qr_dynamic_ip_ttl_hours', 'local_grupomakro_core'),
            new lang_string('attendance_qr_dynamic_ip_ttl_hours_desc', 'local_grupomakro_core'),
            '48',
            PARAM_INT
        ));

        // Email al que llega el recordatorio diario con el link one-time para
        // registrar la IP desde un dispositivo del instituto.
        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/attendance_qr_admin_email',
            new lang_string('attendance_qr_admin_email', 'local_grupomakro_core'),
            new lang_string('attendance_qr_admin_email_desc', 'local_grupomakro_core'),
            '',
            PARAM_EMAIL
        ));

        // Token compartido para que el endpoint publico register_institute_ip.php
        // acepte peticiones del script on-site. Se genera automaticamente la
        // primera vez que se lee y queda fijo hasta rotacion manual.
        $gmkQrInstituteToken = (string)get_config('local_grupomakro_core', 'attendance_qr_institute_token');
        if ($gmkQrInstituteToken === '') {
            $gmkQrInstituteToken = bin2hex(random_bytes(32));
            set_config('attendance_qr_institute_token', $gmkQrInstituteToken, 'local_grupomakro_core');
        }
        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/attendance_qr_institute_token',
            new lang_string('attendance_qr_institute_token', 'local_grupomakro_core'),
            new lang_string('attendance_qr_institute_token_desc', 'local_grupomakro_core'),
            $gmkQrInstituteToken,
            PARAM_RAW_TRIMMED
        ));

        // Hora (24h, TZ Panama) a la que se envia el recordatorio diario.
        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/attendance_qr_reminder_time',
            new lang_string('attendance_qr_reminder_time', 'local_grupomakro_core'),
            new lang_string('attendance_qr_reminder_time_desc', 'local_grupomakro_core'),
            '06:00',
            PARAM_TEXT
        ));

        // Feature flag: enables the staged per-class absence alert system.
        // When disabled, the legacy 3-absence auto-suspend cron keeps running.
        $settingspage->add(new admin_setting_configcheckbox(
            'local_grupomakro_core/enable_absence_alerts',
            new lang_string('enable_absence_alerts', 'local_grupomakro_core'),
            new lang_string('enable_absence_alerts_desc', 'local_grupomakro_core'),
            0
        ));

        // Sub-setting: enable the actual class-level block (separate from
        // the alert UI). Keep off during the soft-launch period so students
        // mid-period aren't blocked immediately.
        $settingspage->add(new admin_setting_configcheckbox(
            'local_grupomakro_core/enable_absence_blocking',
            new lang_string('enable_absence_blocking', 'local_grupomakro_core'),
            new lang_string('enable_absence_blocking_desc', 'local_grupomakro_core'),
            0
        ));

        // Number of absences that triggers the class block (default 3).
        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/absence_block_threshold',
            new lang_string('absence_block_threshold', 'local_grupomakro_core'),
            new lang_string('absence_block_threshold_desc', 'local_grupomakro_core'),
            3,
            PARAM_INT
        ));

// Whitelist of learning plans that should generate absence alerts.
// Empty (default) = alerts for ALL plans (backward compatible).
// Any selection = alerts ONLY for the listed plans.
        $planoptions = [];
        $planrecords = $DB->get_records('local_learning_plans', null, 'name ASC', 'id, name');
        foreach ($planrecords as $pl) {
            $planoptions[(string)(int)$pl->id] = format_string($pl->name);
        }
        if (empty($planoptions)) {
            $planoptions = ['0' => '(No hay planes configurados)'];
        }
        $settingspage->add(new admin_setting_configmultiselect(
            'local_grupomakro_core/absence_alert_planids',
            new lang_string('absence_alert_planids', 'local_grupomakro_core'),
            new lang_string('absence_alert_planids_desc', 'local_grupomakro_core'),
            [],
            $planoptions
        ));
    }

    // Add the page to the settings tree.
    $ADMIN->add('grupomakrocore', $settingspage);

    /**
     * End of settings page: General Settings.
     */

    /********
     * Settings page: Email Templates.
     */
    // Let's add a settings page called "emailtemplates_settingspage" to the "localplugins" category.
    $settingspage = new admin_settingpage('emailtemplates_settingspage', new lang_string('emailtemplates_settingspage', 'local_grupomakro_core'));

    if ($ADMIN->fulltree) {
    
        // Add the "welcomemessage" setting, which is an html editor.
        $settingspage->add(new admin_setting_confightmleditor(
            'local_grupomakro_core/emailtemplates_welcomemessage_student',
            new lang_string('emailtemplates_welcomemessage_student', 'local_grupomakro_core'),
            new lang_string('emailtemplates_welcomemessage_student_desc', 'local_grupomakro_core'),
            new lang_string('emailtemplates_welcomemessage_student_default', 'local_grupomakro_core'),
            PARAM_RAW
        ));

        // Add the "welcomemessage" setting, which is an html editor.
        $settingspage->add(new admin_setting_confightmleditor(
            'local_grupomakro_core/emailtemplates_welcomemessage_caregiver',
            new lang_string('emailtemplates_welcomemessage_caregiver', 'local_grupomakro_core'),
            new lang_string('emailtemplates_welcomemessage_caregiver_desc', 'local_grupomakro_core'),
            new lang_string('emailtemplates_welcomemessage_caregiver_default', 'local_grupomakro_core'),
            PARAM_RAW
        ));
    }

    // Add the page to the settings tree.
    $ADMIN->add('grupomakrocore', $settingspage);

    /**
     * End of settings page: Email Templates.
     */

    /********
     * Settings page: Financial settings.
     */
    // Let's add a settings page called "financial_settingspage" to the "localplugins" category.
    $settingspage = new admin_settingpage('financial_settingspage', new lang_string('financial_settingspage', 'local_grupomakro_core'));

    if ($ADMIN->fulltree) {

        // URL del servidor proxy Express (para bypass financiero)
        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/odoo_proxy_url',
            'URL del Proxy Odoo (Express Server)',
            'URL base del servidor Express que gestiona la validación financiera. Ej: https://lms.isi.edu.pa:4000',
            'https://lms.isi.edu.pa:4000',
            PARAM_URL
        ));

        // Secret de administración del proxy
        $settingspage->add(new admin_setting_configpasswordunmask(
            'local_grupomakro_core/odoo_proxy_admin_secret',
            'Secreto Admin del Proxy (Bypass Financiero)',
            'Token secreto para autenticar solicitudes de administración al proxy Express. Debe coincidir con ADMIN_SECRET en server.js.',
            'gmk_admin_bypass_2026',
            PARAM_TEXT
        ));

        // API Key para autenticacion X-Api-Key contra Express (rutas /api/odoo/students/*).
        // Debe coincidir con ODOO_PROXY_API_KEY en server.js (si esta seteado).
        // Si esta vacio, Moodle no envia el header y Express queda en modo abierto
        // (compatible con el legacy /api/odoo/status/bulk).
        $settingspage->add(new admin_setting_configpasswordunmask(
            'local_grupomakro_core/odoo_proxy_api_key',
            'API Key Odoo Proxy (X-Api-Key a Express)',
            'Token compartido enviado en header X-Api-Key a Express en /api/odoo/students/{pending-invoices,aplazar,retirar,reactivar}. Debe coincidir con ODOO_PROXY_API_KEY en server.js. Vacio = no envia header (modo abierto).',
            '',
            PARAM_TEXT
        ));

        // Habilitar/deshabilitar periodo de gracia en primer login
        $settingspage->add(new admin_setting_configcheckbox(
            'local_grupomakro_core/grace_period_enabled',
            'Periodo de gracia en primer login',
            'Si está activo, los estudiantes que inicien sesión por primera vez tendrán acceso hasta el final del mes sin restricciones financieras.',
            0
        ));

        // Token compartido para la consulta server-to-server (Express -> Moodle)
        $settingspage->add(new admin_setting_configpasswordunmask(
            'local_grupomakro_core/grace_period_token',
            'Token de consulta de periodo de gracia',
            'Token secreto compartido entre el Express Server y Moodle. Debe coincidir con MOODLE_GRACE_TOKEN en server.js.',
            'gmk_grace_check_2026',
            PARAM_TEXT
        ));

        // Días de gracia para bloqueo por mora (overdue)
        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/overdue_grace_days',
            'Días de gracia para bloqueo por mora',
            'Número de días después del vencimiento antes de restringir el acceso al LXP. '
            . 'Las facturas que vencen el mismo día nunca cuentan como mora. '
            . 'Por defecto 3. Debe coincidir con days_overdue en el cron de mora de Odoo.',
            '3',
            PARAM_INT
        ));

        $settingspage->add(new admin_setting_configpasswordunmask(
            'local_grupomakro_core/letter_webhook_token',
            'Token webhook de cartas (Express -> Moodle)',
            'Token secreto para autenticar webhook de pagos de cartas desde Express.',
            'gmk_letter_webhook_2026',
            PARAM_TEXT
        ));

        // Shared secret for the Odoo -> Moodle status-change webhook
        // (odoo_status_webhook.php). Must match ir.config_parameter
        // `subscription_oca.moodle_sync_token` in Odoo. Leave blank to
        // disable the reverse sync.
        $settingspage->add(new admin_setting_configpasswordunmask(
            'local_grupomakro_core/odoo_incoming_webhook_secret',
            'Secreto webhook entrante desde Odoo',
            'Token compartido que Odoo envía en X-Odoo-Webhook-Token al ejecutar wizard.aplazar.estudiante.do_aplazo / do_retiro / do_reactivacion desde la UI directa de Odoo. Debe coincidir con subscription_oca.moodle_sync_token en Odoo. Vacío = deshabilitado.',
            '',
            PARAM_TEXT
        ));

        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/letters_default_odoo_product_id',
            'Producto Odoo por defecto para cartas',
            'ID de producto en Odoo a usar cuando una carta no tenga producto configurado.',
            '0',
            PARAM_INT
        ));

        // ── Revalidations (reválida) ────────────────────────────────────────
        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/revalida_default_odoo_product_id',
            'Producto Odoo para reválidas',
            'ID de producto en Odoo a facturar al programar una reválida.',
            '0',
            PARAM_INT
        ));

        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/revalida_cost',
            'Costo de reválida',
            'Monto a facturar por reválida (si el producto Odoo no fija el precio).',
            '0',
            PARAM_FLOAT
        ));

        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/revalida_fixed_date',
            'Fecha fija de reválidas',
            'AAAA-MM-DD. Mientras sea una fecha futura, toda reválida que se programe se aplica ese día, a la hora de inicio de su clase y con sala virtual. Vacío = una semana después de terminar la clase.',
            '',
            PARAM_TEXT
        ));

        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/schedule_hide_from',
            'Ocultar horarios desde',
            'AAAA-MM-DD. Mientras tenga una fecha, docentes y estudiantes no ven en el calendario las sesiones desde ese día (p. ej. la parte de las clases de continuidad que cae en el siguiente periodo), hasta que se publiquen los nuevos horarios. Quien gestiona horarios sigue viéndolo todo. Vacío = se ve todo.',
            '',
            PARAM_TEXT
        ));

        $settingspage->add(new admin_setting_configpasswordunmask(
            'local_grupomakro_core/revalida_webhook_token',
            'Token webhook de pago de reválidas',
            'Token compartido para validar el webhook de pago de reválidas (si vacío, usa el de cartas).',
            ''
        ));

        // ── Módulos independientes (facturación Odoo) ──────────────────────────
        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/module_tc_odoo_product_id',
            'Producto Odoo para Módulo Tronco Común',
            'ID de producto en Odoo a facturar al solicitar un módulo de tipo Tronco Común.',
            '0',
            PARAM_INT
        ));

        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/module_me_odoo_product_id',
            'Producto Odoo para Módulo Materias Especializadas',
            'ID de producto en Odoo a facturar al solicitar un módulo de tipo Materias Especializadas.',
            '0',
            PARAM_INT
        ));

        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/module_tc_cost',
            'Costo Módulo Tronco Común',
            'Monto a facturar por un módulo de tipo Tronco Común (si el producto Odoo no fija el precio).',
            '0',
            PARAM_FLOAT
        ));

        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/module_me_cost',
            'Costo Módulo Materias Especializadas',
            'Monto a facturar por un módulo de tipo Materias Especializadas (si el producto Odoo no fija el precio).',
            '0',
            PARAM_FLOAT
        ));

        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/module_request_expiry_days',
            'Caducidad solicitudes de módulo (días)',
            'Número de días tras los cuales una solicitud pendiente de pago se marca automáticamente como expirada.',
            '30',
            PARAM_INT
        ));

        $settingspage->add(new admin_setting_configpasswordunmask(
            'local_grupomakro_core/module_webhook_token',
            'Token webhook de pago de módulos',
            'Token compartido para validar el webhook de pago de módulos desde Express (si vacío, usa el de reválidas o cartas).',
            ''
        ));

        // Asistencia virtual automática (BBB) por % de permanencia.
        // Usamos PARAM_RAW para no romper con locales que envían coma decimal; el
        // helper local_grupomakro_core_bbb_ratio() normaliza el valor al leerlo.
        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/bbb_attendance_present_ratio',
            'Asistencia BBB: umbral Presente',
            'Fracción mínima de la duración de la clase virtual para marcar Presente (ej. 0.70 = 70%). ' .
            'Use punto como separador decimal. Si ingresa un número mayor que 1 (ej. 70), se interpretará como porcentaje (0.70).',
            '0.70',
            PARAM_RAW
        ));

        // ── Regla: N retrasos equivalen a una falta ───────────────────────────
        // La regla se aplica SOLO a clases que empiezan en/después de la fecha
        // de vigencia, de modo que los períodos ya cursados conservan sus notas
        // sin necesidad de tocar un solo registro histórico.
        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/late_to_absence_count',
            'Retrasos que equivalen a una falta',
            'Cada N retrasos se descuenta una asistencia en el cálculo del porcentaje y en el conteo de '
            . 'inasistencias. Use 0 para desactivar la regla. Solo aplica a las clases que inician en o después '
            . 'de la fecha de vigencia configurada abajo.',
            '3',
            PARAM_INT
        ));

        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/late_to_absence_from',
            'Retrasos: fecha de vigencia',
            'Fecha (AAAA-MM-DD) desde la que aplica la regla anterior, comparada contra la fecha de inicio de '
            . 'cada clase. Las clases que empezaron antes conservan el cálculo histórico (el retraso cuenta '
            . 'como asistencia). Vacío = la regla no se aplica a ninguna clase.',
            '2026-09-15',
            PARAM_TEXT
        ));

        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/bbb_attendance_late_ratio',
            'Asistencia BBB: umbral Retraso',
            'Fracción mínima para marcar Retraso (por debajo del umbral de Presente). Debajo de este valor se marca Falta. Ej. 0.40 = 40%. ' .
            'Use punto como separador decimal. Si ingresa un número mayor que 1 (ej. 40), se interpretará como porcentaje (0.40).',
            '0.40',
            PARAM_RAW
        ));

        // Escala de puntos del índice académico acumulado que se imprime en el informe de
        // créditos. Las bandas de letras (A/B/C/D/F) están fijadas por la normativa y viven
        // en \local_grupomakro_core\local\grade_scale; lo único que cambia entre
        // instituciones es cuántos puntos vale cada letra.
        $settingspage->add(new admin_setting_configselect(
            'local_grupomakro_core/credit_index_scale',
            'Índice académico: escala de puntos',
            'Escala usada para el índice acumulado del informe de créditos. ' .
            '0.00–3.00 (A=3, B=2, C=1, D=0, F=0) es la convención de los institutos y universidades panameñas; ' .
            '0.00–4.00 (A=4, B=3, C=2, D=1, F=0) es la escala tipo GPA. La escala elegida se imprime junto al índice.',
            '3',
            array(
                '3' => '0.00 – 3.00 (A=3, B=2, C=1, D=0, F=0)',
                '4' => '0.00 – 4.00 (A=4, B=3, C=2, D=1, F=0)',
            )
        ));

        // Add the "tuitionfee" setting, which is an text field.
        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/tuitionfee',
            new lang_string('tuitionfee', 'local_grupomakro_core'),
            new lang_string('tuitionfee_desc', 'local_grupomakro_core'),
            '',
            PARAM_TEXT
        ));

        // Add the "tuitionfee_discount" setting, which is an text field.
        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/tuitionfee_discount',
            new lang_string('tuitionfee_discount', 'local_grupomakro_core'),
            new lang_string('tuitionfee_discount_desc', 'local_grupomakro_core'),
            '',
            PARAM_TEXT
        ));

        // Add the "currency" setting, which is an dropdown.
        $settingspage->add(new admin_setting_configselect(
            'local_grupomakro_core/currency',
            new lang_string('currency', 'local_grupomakro_core'),
            new lang_string('currency_desc', 'local_grupomakro_core'),
            '840',
            array(
                '840' => new lang_string('USD', 'local_grupomakro_core'),
                '170' => new lang_string('COP', 'local_grupomakro_core'),
                '484' => new lang_string('MXN', 'local_grupomakro_core'),
                '604' => new lang_string('PEN', 'local_grupomakro_core'),
            )
        ));

        // Add a setting for the decimal separator.
        $settingspage->add(new admin_setting_configselect(
            'local_grupomakro_core/decsep',
            new lang_string('decsep', 'local_grupomakro_core'),
            '',
            '.',
            array(
                '.' => new lang_string('decsep_dot', 'local_grupomakro_core'),
                ',' => new lang_string('decsep_comma', 'local_grupomakro_core'),
            )
        ));

        // Add a setting for the thousands separator.
        $settingspage->add(new admin_setting_configselect(
            'local_grupomakro_core/thousandssep',
            new lang_string('thousandssep', 'local_grupomakro_core'),
            '',
            ',',
            array(
                ',' => new lang_string('thousandssep_comma', 'local_grupomakro_core'),
                '.' => new lang_string('thousandssep_dot', 'local_grupomakro_core'),
                ' ' => new lang_string('thousandssep_space', 'local_grupomakro_core'),
                '' => new lang_string('thousandssep_none', 'local_grupomakro_core'),
            )
        ));

        // ── RET-01: Solicitud de Retiro del Programa (20261001080) ─────────────
        // El correlativo se imprime arriba a la derecha del PDF en formato
        // {prefix}-{YYYY}-{NNNN}. Cambiar el prefijo no afecta correlativos ya
        // emitidos: gmk_wdr_seq guarda un snapshot del prefijo por ano.
        // El pad_length es el numero de ceros a la izquierda del correlativo
        // (4 -> "0001", 5 -> "00001").
        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/retirement_request_prefix',
            new lang_string('retirement_request_prefix', 'local_grupomakro_core'),
            new lang_string('retirement_request_prefix_desc', 'local_grupomakro_core'),
            'RET',
            PARAM_TEXT
        ));
        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/retirement_request_pad_length',
            new lang_string('retirement_request_pad_length', 'local_grupomakro_core'),
            new lang_string('retirement_request_pad_length_desc', 'local_grupomakro_core'),
            '4',
            PARAM_INT
        ));
        $settingspage->add(new admin_setting_configtext(
            'local_grupomakro_core/retirement_template_version',
            new lang_string('retirement_template_version', 'local_grupomakro_core'),
            new lang_string('retirement_template_version_desc', 'local_grupomakro_core'),
            '2026.3',
            PARAM_TEXT
        ));
        $settingspage->add(new admin_setting_configcheckbox(
            'local_grupomakro_core/retirement_block_when_has_balance',
            new lang_string('retirement_block_when_has_balance', 'local_grupomakro_core'),
            new lang_string('retirement_block_when_has_balance_desc', 'local_grupomakro_core'),
            1
        ));
    }

    // Add the page to the settings tree.
    $ADMIN->add('grupomakrocore', $settingspage);

    /**
     * End of settings page: Email Templates.
     */
}
