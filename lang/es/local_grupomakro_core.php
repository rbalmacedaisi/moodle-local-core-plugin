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
 * Solutto LMS Core is a plugin used by the various components developed by Solutto.
 *
 * @package    local_soluttolms_core
 * @copyright  2022 Solutto Consulting <dev@soluttoconsulting.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['pluginname'] = 'Grupo Makro Core';
$string['plugin'] = 'Grupo Makro';
$string['admin_category_label'] = 'Gestión Academica';
$string['emailtemplates_settingspage'] = 'Plantillas de correo electrónico';
$string['class_management'] = 'Administrar clases';
$string['class_schedules'] = 'Horarios de clases';
$string['availability_panel'] = 'Panel de disponibilidad';
$string['academic_calendar'] = 'Calendario académico';
$string['availability_calendar'] = 'Calendario de disponibilidad';
$string['schedules_panel'] = 'Panel de horarios';
$string['institution_management'] = 'Administrar instituciones';
$string['academic_director_panel'] = 'Panel del Director Académico';
$string['admin_teachers_management'] = 'Administrar Docentes';
$string['teachers'] = 'Docentes';
$string['active_students_by_class_page'] = 'Estudiantes activos por clase';
$string['absence_dashboard'] = 'Inasistencias y Deserciones';

// Capabilities.
$string['grupomakro_core:seeallorders'] = 'Ver todas las órdenes';

// Plantilla de correo electrónico enviada cuando se registra un nuevo estudiante.
$string['emailtemplates_welcomemessage_student'] = 'Mensaje de bienvenida al nuevo estudiante';
$string['emailtemplates_welcomemessage_student_desc'] = 'Esta es la plantilla utilizada para enviar el mensaje de bienvenida a los nuevos estudiantes. Puede usar los siguientes marcadores de posición: {firstname}, {lastname}, {username}, {email}, {sitename}, {siteurl}, {password}';
$string['emailtemplates_welcomemessage_student_default'] = '¡Bienvenido {nombre} {apellido}!';

// Plantilla de correo electrónico enviada cuando se registra un nuevo cuidador.
$string['emailtemplates_welcomemessage_caregiver'] = 'Mensaje de bienvenida al nuevo estudiante';
$string['emailtemplates_welcomemessage_caregiver_desc'] = 'Esta es la plantilla utilizada para enviar el mensaje de bienvenida a los nuevos cuidadores. Puede usar los siguientes marcadores de posición: {firstname}, {lastname}, {username}, {email}, {sitename}, {siteurl}, {password}';
$string['emailtemplates_welcomemessage_caregiver_default'] = '¡Bienvenido {nombre} {apellido}!';

// Asunto del correo electrónico enviado cuando se registra un nuevo usuario.
$string['emailtemplates_welcomemessage_subject'] = 'Bienvenido a Grupo Makro';

// Página de configuración: Configuración financiera.
$string['financial_settingspage'] = 'Detalles financieros';
$string['tuitionfee'] = 'Tarifa de matrícula';
$string['tuitionfee_desc'] = 'Este es el precio de la matrícula definido para todos los usuarios del sitio.';
$string['tuitionfee_discount'] = 'Descuento en la tarifa de matrícula';
$string['tuitionfee_discount_desc'] = 'Este es el % de descuento aplicado a la tasa de matrícula definida para todos los usuarios del sitio.';
$string['currency'] = 'Moneda';
$string['currency_desc'] = 'Esta es la moneda utilizada en toda la plataforma.';
$string['USD'] = 'USD - Dólar estadounidense';
$string['EUR'] = 'EUR - Euro';
$string['COP'] = 'COP - Peso colombiano';
$string['MXN'] = 'MXN - Peso mexicano';
$string['PEN'] = 'PEN - Nuevo sol peruano';
$string['decsep'] = 'Separador decimal';
$string['thousandssep'] = 'Separador de miles';
$string['decsep_dot'] = 'Punto (.)';
$string['decsep_comma'] = 'Coma (,)';
$string['thousandssep_comma'] = 'Coma (,)';
$string['thousandssep_dot'] = 'Punto (.)';
$string['thousandssep_space'] = 'Espacio ( )';
$string['thousandssep_none'] = 'Ninguno';

// Página de órdenes de compra.
$string['orders'] = 'Órdenes';
$string['oid'] = 'ID de pedido';
$string['fullname'] = 'Nombre completo';
$string['itemtype'] = 'Tipo de elemento';
$string['itemname'] = 'Nombre del elemento';
$string['order_date'] = 'Fecha de la pedido';
$string['order_dateupdated'] = 'Fecha de actualización';
$string['order_dateupdated'] = 'Updated Date';
$string['order_status'] = 'Estado del pedido';
$string['order_total'] = 'Total del pedido';

// Página de Gestión de contratos.
$string['contract_management'] = 'Gestión de contratos';
$string['cid'] = 'Contrato';
$string['careers'] = 'Carrera';
$string['user'] = 'Usuario';
$string['state'] = 'Estado';
$string['payment_link'] = 'Link de pago';
$string['options'] = 'Opciones';
$string['create_contract'] = 'Crear contrato';
$string['generate'] = 'Generar';
$string['visualize'] = 'Visualizar';
$string['modify'] = 'Modificar';
$string['remove'] = 'Eliminar';
$string['download'] = 'Descargar';
$string['adviser'] = 'Asesor';
$string['msgconfirm'] = '¿Está seguro de eliminar de forma definitiva este contrato y toda la información relacionada?';
$string['titleconfirm'] = 'Confirmar eliminación';
$string['search'] = 'Buscar';
$string['payment_link_message'] = 'Se ha generado un link de pago para la orden, el usuario asociado al contrato será notificado.';
$string['approve_message'] = 'El contrato ha sido aprobado, se le notificará al usuario que tiene un contrato listo para firmar.';
$string['fixes_message'] = 'El usuario asociado al contrato será notificado sobre las correcciones a realizar.';

// Página Creación de contrato.
$string['title_add_users'] = 'Gestionar usuarios';
$string['select_user'] = 'Selecciona un usuario';
$string['periodicityPayments'] = 'Periodicidad de los pagos';
$string['general_terms'] = 'Términos generales';
$string['manage_careers'] = 'Gestionar Carreras';
$string['select_careers'] = 'Seleccionar una carrera';
$string['payment_type'] = 'Tipo de Pago';
$string['select_payment_type'] = 'Seleccionar Tipo de pago';

$string['credit_terms'] = 'Términos del crédito';
$string['select'] = 'Seleccionar';
$string['select_periodicity'] = 'Selecciona la periodicidad';
$string['number_quotas'] = 'Número Cuotas';
$string['payment_date'] = 'Fecha de pago';
$string['need_co-signer'] = '¿Necesita codeudor?';
$string['cosigner_information'] = 'Información del Codeudor';
$string['name_co_signer'] = 'Nombre del codeudor';
$string['identification_number'] = 'Número de identificación';
$string['phone'] = 'Teléfono';
$string['workplace'] = 'Lugar de trabajo';
$string['msgcreatecontract'] = 'Se ha creado un nuevo contrato, el usuario asociado será notificado y podrá ver el nuevo contrato en su panel.';
$string['upload_documents'] = 'Subir Documentos';
$string['identification_document'] = 'Documento de identificación';
$string['photo_profile_picture'] = 'Foto (imagen de perfil)';
$string["bachelor's_diploma"] = 'Diploma de bachiller o perito';
$string["personal_reference_letter"] = 'Carta de referencia personal';
$string["medical_certificate"] = 'Certificado médico';
$string["diving_certificate"] = 'Certificado de buceo';
$string["work_letter"] = 'Carta de trabajo';
$string["select_date"] = 'Selecciona una fecha';
$string["scheduled_installments"] = 'Cuotas programadas';
$string['step'] = 'Paso';

// General settings page.
$string['general_settingspage'] = 'Configuración general';
$string['inactiveafter_x_hours'] = 'Inactivo después de "X" número de horas';
$cadena['inactivodespués_x_horas_desc'] = '
<p>Esta es la cantidad de horas después de las cuales un usuario se considera inactivo.</p>
<p>Por ejemplo, si establece este valor en 24, un usuario se considerará inactivo si no ha iniciado sesión durante 24 horas y ese usuario será eliminado.</p>
<p><strong>NOTA:</strong> Esta configuración se usa para mantener la plataforma limpia de usuarios que no están realmente interesados en tomar ningún curso o carrera en el sistema.</p>';

// Scheduled tasks.
$string['taskinactiveusers'] = 'Eliminar usuarios inactivos';
$string['taskcloseexpiredschedules'] = 'Cerrar horarios vencidos';
$string['enable_absence_alerts'] = 'Activar sistema escalonado de inasistencias';
$string['enable_absence_alerts_desc'] = 'Reemplaza el bloqueo global automático (3 inasistencias) por un sistema escalonado: 1 inasistencia = aviso, 2 inasistencias = popup, 3 inasistencias = bloqueo de la clase. El estudiante pasa a inactivo global solo cuando todas sus clases cursando estén bloqueadas.';
$string['enable_absence_blocking'] = 'Activar bloqueo real de clases por inasistencias';
$string['enable_absence_blocking_desc'] = 'Cuando está activo, los estudiantes que alcancen el umbral son bloqueados en la clase específica. Mantener desactivado durante el despliegue a mitad de período; activar al iniciar el siguiente período académico. Mientras esté desactivado, los estudiantes solo verán las alertas visuales (icono naranja, popup, banner) sin perder acceso.';
$string['absence_block_threshold'] = 'Umbral de inasistencias para bloquear';
$string['absence_block_threshold_desc'] = 'Número de inasistencias en una clase a partir del cual se bloquea el acceso. Por defecto 3.';
$string['overdue_grace_days'] = 'Días de gracia para bloqueo por mora';
$string['overdue_grace_days_desc'] = 'Número de días después del vencimiento antes de restringir el acceso al LXP. Las facturas que vencen el mismo día nunca cuentan como mora. Por defecto 3. Debe coincidir con days_overdue en el cron de mora de Odoo.';
$string['absence_alert_planids'] = 'Planes que generan alertas de inasistencia';
$string['absence_alert_planids_desc'] = 'Selecciona los planes de aprendizaje desde los cuales se generarán alertas de inasistencia. Si no se selecciona ninguno, se generan alertas para todos los planes (comportamiento por defecto). Los planes excluidos no producirán alertas visuales, ni notificaciones, ni recálculos por el cron para sus clases.';

// Selección de horarios en el LXP (auto-inscripción del estudiante).
$string['enable_student_schedule_selection'] = 'Permitir que el estudiante elija horario e inscriba clases desde el LXP';
$string['enable_student_schedule_selection_desc'] = 'Viene DESACTIVADO: mientras la matrícula la realiza únicamente la Dirección Académica, la sección "Selección de Horarios" no aparece en el portal del estudiante y el endpoint de inscripción rechaza cualquier intento, incluso si se llama directamente al web service. Al activarlo, el estudiante vuelve a ver las asignaturas planificadas (clases aún no aprobadas) y puede auto-inscribirse o entrar en la cola.';
$string['schedule_selection_disabled'] = 'La inscripción de asignaturas desde el portal del estudiante está deshabilitada. La matrícula la gestiona la Dirección Académica.';

// Bulk exempt / clear period exemptions (mid-period deploy mitigation).
$string['bulk_exempt_legacy_title'] = 'Eximir estudiantes con 3+ inasistencias acumuladas';
$string['bulk_exempt_legacy_desc'] = 'Marca como exentos del nuevo sistema de bloqueo a todos los estudiantes que ya tengan 3 o más inasistencias acumuladas. Se recomienda ejecutar este script al desplegar el sistema a mitad de período, para que solo los estudiantes que lleguen al umbral después del despliegue sean bloqueados. La acción es reversible: la lista de exentos se limpia al iniciar el siguiente período.';
$string['bulk_exempt_legacy_confirm'] = '¿Confirmas la exención masiva? Esta acción marca a todos los estudiantes con 3 o más inasistencias acumuladas para que NO sean bloqueados por el nuevo sistema. Los estudiantes seguirán viendo las alertas visuales (1 y 2 inasistencias) normalmente. Se registrará la operación en el log de auditoría.';
$string['bulk_exempt_legacy_no_op'] = 'No se encontraron estudiantes que requieran exención.';
$string['bulk_exempt_legacy_complete'] = 'Se eximieron {$a->users} estudiantes en {$a->classes} clases. Se registró la operación en el log de auditoría.';

$string['clear_period_exemptions_title'] = 'Limpiar exenciones de período';
$string['clear_period_exemptions_desc'] = 'Elimina todas las exenciones del nuevo sistema de bloqueo por inasistencias. Ejecutar al inicio del siguiente período académico para que las reglas apliquen desde cero.';
$string['clear_period_exemptions_confirm'] = '¿Confirmas la limpieza de exenciones? Esta acción eliminará TODAS las exenciones del nuevo sistema. Los estudiantes que tengan 3+ inasistencias al ejecutar el cron serán bloqueados nuevamente.';
$string['clear_period_exemptions_complete'] = 'Se eliminaron {$a} exenciones.';
$string['taskadvanceacademicprogress'] = 'Avance automático de cuatrimestre y bimestre';
$string['messageprovider:repeat_offer'] = 'Aviso de asignatura reprobada disponible para cursar';
$string['tasknotifyrepeaters'] = 'Aviso a repitentes de clases aprobadas';
$string['taskprocessperiodtransition'] = 'Procesar transición de periodo académico';
$string['taskupdatefinancialstatus'] = 'Actualizar estado financiero de estudiantes (Odoo)';
$string['error_class_closed_modification'] = 'Esta clase está cerrada y no se puede modificar.';

// Pagina editar contrato.
$string['editcontract'] = 'Editar Contrato';
$string['defer'] = 'Aplazar';
$string['re_asign'] = 'Reasignar';
$string['user'] = 'Usuario';
$string['msndeferring'] = 'Al aplazar el contrato, todos los pagos relacionados quedarán congelados y el contrato inactivo.';
$string['list_advisers'] = 'Lista de asesores';
$string['select_advisor'] = 'Selecciona un asesor';
$string['reassign_contract'] = 'Reasignar Contrato';
$string['cancel_contract'] = 'Cancelar Contrato';
$string['msncancel'] = '¿Está seguro que desea cancelar el contrato? <br>Esta acción no puede deshacerse, tanto la información financiera relacionada al contrato como el estado del estudiante cambiarán a inactivos.';
$string['documents'] = 'Documentos';
$string['approve'] = 'Aprobar';
$string['correct'] = 'Corregir';
$string['fixes'] = 'Correcciones';

// Pagina Gestión de Instituciones.
$string['institutionmanagement'] = 'Gestión de Instituciones';
$string['edit'] = 'Editar';
$string['see'] = 'Ver';
$string['create_institution'] = 'Crear Institución';
$string['update_institution'] = 'Actualizar Institución';
$string['delete_institution_title'] = 'Confirmación eliminación de institución';
$string['delete_institution_message'] = '¿Está seguro de eliminar de forma definitiva esta institución y toda la información relacionada?';

$string['name_institution'] = 'Nombre de la institución';

// Pagina Contratos Institucionales.
$string['institutional_contracts'] = 'Contratos Institucionales';
$string['contractnumber'] = 'Número de contrato';
$string['startdate'] = 'Fecha de inicio';
$string['enddate'] = 'Fecha de finalización';
$string['budget'] = 'Presupuesto';
$string['billing_condition'] = 'Condición de facturación';
$string['users'] = 'Usuarios';
$string['contracts'] = 'Contratos';
$string['totalusers'] = 'Total Usuarios';
$string['name'] = 'Nombre';
$string['email'] = 'Correo electrónico';
$string['phone'] = 'Teléfono';
$string['courses'] = 'Cursos';
$string['user'] = 'Usuario';
$string['adduser'] = 'Agregar Usuario';
$string['generateEnrolLink'] = 'Generar enlace de matrícula';
$string['enrolLinkInfo'] = 'Información enlace de matriculación';
$string['enrolLinkExpirationDate'] = 'Fecha de vencimiento';
$string['enrolLinkUrl'] = 'Enlace';
$string['copyEnrolLink'] = 'Copiar URL';
$string['viewActiveEnrolLinks'] = 'Ver enlaces activos';
$string['enrollUser'] = 'Matricular Usuario';
$string['enrolLinkGeneration'] = 'Generación de enlace de matrícula';
$string['userlist'] = 'Lista de Usuarios';
$string['selectusers'] = 'Seleccionar Usuario';
$string['select_courses'] = 'Seleccionar Cursos';
$string['select_course'] = 'Seleccionar Curso';
$string['actions'] = 'Acciones';
$string['userinformation'] = 'Información del usuario';
$string['details'] = 'Ver Detalle';
$string['profile'] = 'Perfil';
$string['memessage'] = 'Mensaje';

// Letter requests.
$string['grupomakro_core:manageletters'] = 'Gestionar catálogo de cartas';
$string['grupomakro_core:managerequests'] = 'Gestionar solicitudes de cartas';
$string['grupomakro_core:viewallletterrequests'] = 'Ver todas las solicitudes de cartas';
$string['grupomakro_core:viewabsencedashboard'] = 'Ver panel de inasistencias';

// Absence alert system (staged per-class notifications).
$string['absence_info_subject'] = '{$a}: primera inasistencia registrada';
$string['absence_info_body'] = 'Hemos registrado tu primera inasistencia en la asignatura «{$a->coursename}». A la tercera inasistencia podrías perder el acceso a los recursos y al seguimiento de la misma. Si tienes una justificación, acércate al departamento académico para presentarla.';
$string['absence_warning_subject'] = '{$a}: segunda inasistencia registrada';
$string['absence_warning_body'] = 'La asignatura «{$a->coursename}» cuenta con 2 inasistencias. A la tercera inasistencia perderás el acceso a los recursos y seguimiento de la misma. Si tienes justificación de las inasistencias, acércate al departamento académico para presentar tu justificación.';
$string['absence_block_subject'] = '{$a}: acceso restringido por inasistencias';
$string['absence_block_body'] = 'Tu acceso a la asignatura «{$a->coursename}» se encuentra restringido debido a que alcanzaste el límite de 3 inasistencias. Debes acercarte al área académica para revisar tu caso en caso de tener justificación a las faltas.';
$string['absence_restricted_subject'] = 'Acceso restringido por inasistencias';
$string['absence_restricted_body'] = 'Tu acceso a la plataforma está restringido porque alcanzaste el límite de inasistencias en todas tus asignaturas en curso ({$a}). Mientras dure la restricción no puedes entrar a tus cursos ni registrar asistencia. Acércate al área académica para revisar tus faltas; si tienes justificación, al registrarla se levanta la restricción.';

$string['course_blocked_title'] = 'Acceso restringido a la asignatura';
$string['course_blocked_intro'] = 'Tu acceso a la asignatura <strong>{$a}</strong> se encuentra restringido.';
$string['course_blocked_reason'] = 'Motivo: alcanzaste el límite de {$a} inasistencias en esta asignatura.';
$string['course_blocked_action'] = 'Si cuentas con una justificación, acércate al área académica para revisar tu caso. Una vez revisado y aprobado, se restablecerá el acceso a la asignatura.';
$string['course_blocked_back'] = 'Volver al inicio';

// Admin reactivation controls in the absence dashboard.
$string['absence_unblock_class'] = 'Reactivar clase';
$string['absence_unblock_class_confirm'] = '¿Confirmas la reactivación de esta clase para el estudiante? Esta acción levanta el bloqueo por inasistencias, lo registra en el log de auditoría y, si corresponde, reactiva al estudiante a nivel global.';
$string['absence_unblock_class_reason'] = 'Motivo de la reactivación';
$string['absence_unblock_class_success'] = 'La clase fue reactivada correctamente.';
$string['absence_unblock_class_noop'] = 'La clase no se encuentra bloqueada, no se realizó ningún cambio.';
$string['absence_recompute_class'] = 'Recalcular inasistencias';
$string['absence_recompute_class_success'] = 'Estado recalculado: {$a->count} inasistencias (nivel {$a->level}).';

// Attendance mark with support: tabs, file input and validation copy.
$string['absence_mark_support_title'] = 'Justificar asistencia';
$string['absence_mark_support_intro'] = 'Ingrese la justificación y adjunte el soporte (foto o PDF) para registrar esta asistencia. <strong>Ambos campos son obligatorios.</strong>';
$string['absence_mark_support_label'] = 'Soporte (PDF, JPG o PNG · máx. 10 MB)';
$string['absence_mark_support_help'] = 'Adjunte una foto del justificante o el PDF escaneado. El archivo se almacena junto al registro de asistencia.';
$string['absence_mark_support_required'] = 'El archivo de soporte es obligatorio (PDF o imagen).';
$string['absence_mark_support_too_big'] = 'El archivo supera el límite de 10 MB.';
$string['absence_mark_support_bad_type'] = 'Tipo de archivo no permitido. Solo PDF, JPG o PNG.';
$string['absence_mark_support_bad_mime'] = 'El contenido del archivo no coincide con un PDF o imagen válidos.';
$string['absence_mark_support_save_error'] = 'No se pudo guardar el archivo de soporte. Inténtalo nuevamente.';
$string['absence_sessions_tab_sessions'] = 'Sesiones';
$string['absence_sessions_tab_history'] = 'Historial de marcaciones';
$string['absence_history_empty'] = 'Aún no hay marcaciones con justificación o soporte para este estudiante en esta clase.';
$string['absence_history_refresh'] = 'Actualizar';
$string['absence_history_open_support'] = 'Ver soporte';
$string['absence_history_no_support'] = 'Sin soporte adjunto';

$string['messageprovider:payment_link'] = 'Notificación de enlace de pago para cartas';
$string['messageprovider:letter_generated'] = 'Notificación de carta generada';
$string['messageprovider:ready_for_pickup'] = 'Notificación de carta lista para retirar';
$string['messageprovider:status_changed'] = 'Notificación de cambio de estado de solicitud';

$string['letters_catalog_title'] = 'Catálogo de cartas';
$string['letters_catalog_list'] = 'Cartas registradas';
$string['letters_requests_title'] = 'Bandeja de solicitudes de cartas';
$string['letters_manage_request'] = 'Gestionar solicitud';
$string['letters_filter_status'] = 'Filtrar por estado';
$string['letters_filter'] = 'Filtrar';
$string['letters_all'] = 'Todos';
$string['letters_actions'] = 'Acciones';
$string['letters_col_id'] = 'ID';
$string['letters_col_created'] = 'Fecha de creación';
$string['letters_manage'] = 'Gestionar';
$string['letters_generate_doc'] = 'Generar documento';
$string['letters_doc_generated'] = 'Documento generado correctamente';
$string['letters_status_updated'] = 'Estado actualizado';
$string['letters_new_status'] = 'Nuevo estado';
$string['letters_status_note'] = 'Observación de gestión';
$string['letters_update_status'] = 'Actualizar estado';
$string['letters_save'] = 'Guardar carta';
$string['letters_saved'] = 'Carta guardada correctamente';
$string['letters_deleted'] = 'Carta eliminada correctamente';
$string['letters_delete_request'] = 'Eliminar solicitud';
$string['letters_delete_request_confirm'] = 'Desea eliminar definitivamente esta solicitud de carta? Esta accion no se puede deshacer.';
$string['letters_request_deleted'] = 'Solicitud eliminada definitivamente';
$string['letters_cancel_edit'] = 'Cancelar edición';

$string['letters_field_code'] = 'Código';
$string['letters_field_name'] = 'Nombre de carta';
$string['letters_field_warning'] = 'Advertencia para estudiante';
$string['letters_field_cost'] = 'Costo';
$string['letters_field_active'] = 'Activa';
$string['letters_field_deliverymode'] = 'Modo de entrega';
$string['letters_field_generationmode'] = 'Modo de generación';
$string['letters_field_autostamp'] = 'Aplicar sello automático';
$string['letters_field_autosignature'] = 'Aplicar firma automática';
$string['letters_field_stampimageurl'] = 'URL/Path imagen de sello';
$string['letters_field_signatureimageurl'] = 'URL/Path imagen de firma';
$string['letters_field_odoo_product'] = 'ID producto Odoo';
$string['letters_field_template'] = 'Plantilla HTML';
$string['letters_field_datasets'] = 'Datasets habilitados';
$string['letters_delivery_digital'] = 'Digital';
$string['letters_delivery_fisica'] = 'Física';
$string['letters_generation_auto'] = 'Automática';
$string['letters_generation_manual'] = 'Manual';

$string['letter_status_solicitada'] = 'Solicitada';
$string['letter_status_pendiente_pago'] = 'Pendiente de pago';
$string['letter_status_pagada'] = 'Pagada';
$string['letter_status_generada_digital'] = 'Lista para descargar';
$string['letter_status_pendiente_gestion'] = 'En gestión';
$string['letter_status_pendiente_recoleccion'] = 'Lista para retirar';
$string['letter_status_entregada'] = 'Entregada';
$string['letter_status_rechazada'] = 'Rechazada';
$string['letter_status_cancelada'] = 'Cancelada';

$string['letter_type_not_found'] = 'No se encontró el tipo de carta solicitado.';
$string['letter_invalid_transition'] = 'Transición de estado inválida: {$a}.';
$string['letter_document_not_found'] = 'No se encontró el documento de carta generado.';
$string['letter_documentnumber_required'] = 'El estudiante no tiene número de documento para facturación.';
$string['letter_invoice_error'] = 'No se pudo crear la factura de la solicitud de carta: {$a}.';

$string['letter_payment_subject'] = 'Solicitud de carta con pago pendiente: {$a}';
$string['letter_payment_body'] = 'Su solicitud de carta "{$a->lettername}" (ID: {$a->requestid}) requiere pago. Monto: {$a->amount}. Enlace de pago: {$a->paymentlink}';
$string['letter_generated_subject'] = 'Carta generada: {$a}';
$string['letter_generated_body'] = 'Su carta "{$a->lettername}" (ID de solicitud: {$a->requestid}) ya fue generada y está disponible para descarga en la plataforma.';
$string['letter_pickup_subject'] = 'Carta lista para recolección: {$a}';
$string['letter_pickup_body'] = 'Su carta "{$a->lettername}" (ID de solicitud: {$a->requestid}) está lista para retirar en las instalaciones del instituto.';
$string['letter_status_subject'] = 'Actualización de estado de solicitud de carta: {$a}';
$string['letter_status_body'] = 'Su solicitud de carta "{$a->lettername}" (ID: {$a->requestid}) cambió al estado: {$a->status}.';
$string['letter_context_url_name'] = 'Ver detalle de solicitud de carta';
$string['letter_verify_page_title'] = 'Verificacion de carta';
$string['letter_verify_page_heading'] = 'Verificacion publica de carta generada';
$string['letter_verify_intro'] = 'Escanee el codigo QR incluido en la carta o abra el enlace de verificacion para validar su autenticidad.';
$string['letter_verify_missing_token'] = 'No se recibio el token de verificacion.';
$string['letter_verify_invalid'] = 'Token de verificacion invalido. No existe una carta generada con ese codigo.';
$string['letter_verify_valid'] = 'Documento valido: esta carta fue generada por el instituto.';
$string['letter_verify_field_requestid'] = 'ID de solicitud';
$string['letter_verify_field_documentid'] = 'ID de documento';
$string['letter_verify_field_letter'] = 'Tipo de carta';
$string['letter_verify_field_student'] = 'Estudiante';
$string['letter_verify_field_status'] = 'Estado actual';
$string['letter_verify_field_generated'] = 'Fecha de generacion';
$string['letter_verify_field_version'] = 'Version del documento';
$string['selectcontract'] = 'Seleccionar un contrato';
$string['bulkConfirmationMessage'] = '¿Esta seguro de subir el archivo y crear todos los contratos?';
$string['contractBulkConfirmTitle'] = 'Confirmación creación contratos';
$string['bulkContractCreationReportTitle'] = 'Resultados creación de contratos';
$string['bulkUserIndex'] = 'Indice CSV';
$string['bulkUserError'] = 'Error';
$string['apply_filter'] = 'Aplicar filtro';
$string['remove_filter'] = 'Remover filtro';
$string['active_users'] = 'Usuarios activos';
$string['active_students'] = 'Estudiantes activos';
$string['active_courses'] = 'Cursos activos';
$string['my_active_classes'] = 'Mis clases activas';
$string['pending_tasks'] = 'Tareas pendientes';
$string['next_session'] = 'Siguiente sesión';
$string['no_groups'] = 'No hay grupos asignados';

// Academic panel — financial breakdown cards.
$string['financial_up_to_date'] = 'Al día (financiero)';
$string['financial_in_arrears'] = 'En mora';
$string['financial_pending'] = 'Pendientes / sin contrato';
$string['financial_breakdown_tooltip'] = 'Becados y convenios cuentan como "Al día". "Pendientes" son estudiantes sin fila en gmk_financial_status o sin contrato en Odoo.';
$string['financial_refresh_indicator'] = 'Actualizando...';
$string['financial_indicator_offline'] = 'Indicador offline — reintentando en {$a}s';

// Contract Enrol Page.
$string['contractenrol'] = 'Matriculación contrato';
$string['contractenrollinkexpirated'] = 'Este link ha vencido.';
$string['invalidtoken'] = 'Token invalido.';
$string['enrol'] = 'Matricular';
$string['enrolUserNotFoundModalMessage'] = 'El documento que ingresaste no parece estar registrado, si te equivocaste puedes volver a intentarlo o tambien puedes crear una cuenta si no tienes una.';
$string['enrolCreateAccount'] = 'Crear cuenta';
$string['enrolTryAgain'] = 'Volver a intentar';
$string['enrolUserNotFound'] = 'No se ha encontrado el usuario';
$string['enrolGeneralInformation'] = 'Información general';
$string['enrolContractLabel'] = 'Contrato: ';
$string['enrolCourseLabel'] = 'Nombre del curso: ';
$string['enrolUserDocumentLabel'] = 'Número de documento';
$string['enrolUserFirstName'] = 'Nombre';
$string['enrolUserLastName'] = 'Apellidos';
$string['enrolUserEmail'] = 'Correo electrónico';
$string['notassigned'] = 'No asignado';

// Pagina Gestión de clases.----------------------------------------------------

//Class management pages labels and texts
$string['confirm_delete_class'] = 'Confirmación eliminación de clase';
$string['delete_class'] = '¿Está seguro de eliminar de forma definitiva esta clase y toda la información relacionada?';
$string['deleteselected'] = 'Eliminar seleccionados';
$string['allclasses'] = 'Todas las Clases';
$string['instructor'] = 'Instructor';
$string['class_management'] = 'Gestión de clases';
$string['gridview'] = 'Vista de cuadrícula';
$string['listview'] = 'Vista de lista';
$string['noclasses'] = 'No hay clases disponibles';
$string['create_class'] = 'Crear Clase';
$string['edit_class'] = 'Editar Clase';
$string['class_general_data'] = 'Datos Generales';
$string['class_name'] = 'Nombre de clase';
$string['class_type'] = 'Tipo de clase';
$string['class_room'] = 'Aula de clase';
$string['class_learning_plan'] = 'Plan de aprendizaje';
$string['class_lective_period'] = 'Período lectivo';
$string['class_period'] = 'Período';
$string['class_course'] = 'Curso';
$string['class_date_time'] = 'Horario y días de clase';
$string['class_start_time'] = 'Hora de inicio';
$string['class_end_time'] = 'Hora de finalización';
$string['class_days'] = 'Días de clase';
$string['init_date'] = 'Fecha de Inicio';
$string['end_date'] = 'Fecha de Finalización';
$string['class_available_instructors'] = 'Instructores disponibles para la clase';
$string['see_availability'] = 'Ver disponibilidad';
$string['support_teacher'] = 'Docente de apoyo';
$string['support_teacher_help'] = 'Docente con las mismas capacidades que el titular en esta clase (edita el curso, modera el BBB, marca asistencia y califica). Solo administradores/directores pueden asignarlo.';
$string['select_no_support_teacher'] = 'Sin docente de apoyo';
$string['support_teacher_invalid'] = 'El docente de apoyo seleccionado no existe, está suspendido o fue eliminado.';
$string['support_teacher_same_as_main'] = 'El docente de apoyo no puede ser el mismo que el titular.';

//Class creation and edition input placeholders

$string['class_name_placeholder'] = 'Ingrese un nombre';
$string['class_type_placeholder'] = 'Seleccionar Tipo de clase';
$string['class_room_placeholder'] = 'Seleccionar Aula de clase';
$string['class_learningplan_placeholder'] = 'Seleccionar Plan de aprendizaje';
$string['class_lective_period_placeholder'] = 'Seleccionar Período lectivo';
$string['class_period_placeholder'] = 'Seleccionar Período';
$string['class_course_placeholder'] = 'Seleccionar Curso';

//Class activity reschedule labels and placeholders
$string['rescheduling_activity'] = 'Reprogramando actividad de ';
$string['activity_new_date'] = 'Nueva fecha';
$string['activity_start_time'] = 'Hora de inicio';
$string['activity_end_time'] = 'Hora de finalización';
$string['reschedule'] = 'Reprogramar';

//Class types labels
$string['classType_0'] = 'Presencial';
$string['classType_1'] = 'Virtual';
$string['classType_2'] = 'Mixta';

//------------------------------------------------------------------------------

// Pagina de Horarios.
$string['schedules'] = 'Horarios';
$string['availability'] = 'Disponibilidad';
$string['availability_panel'] = 'Panel de Disponibilidad';
$string['today'] = 'Hoy';
$string['add'] = 'Agregar';
$string['day'] = 'Día';
$string['week'] = 'Semana';
$string['month'] = 'Mes';
$string['instructors'] = 'Instructores';
$string['scheduledclasses'] = 'Clases Programadas';
$string['reschedule'] = 'Reprogramar';
$string['desc_rescheduling'] = 'Describa el motivo de la reprogramación';
$string['available_hours'] = 'Horas Disponibles';
$string['available'] = 'Disponible';
$string['delete_available'] = '¿Está seguro que desea eliminar esta disponibilidad?';
$string['delete_available_confirm'] = 'Al dar clic en aceptar, se eliminarán todos los datos relacionados.';
$string['add_availability'] = 'Agregar Disponibilidad.';
$string['days'] = 'Días';
$string['field_required'] = 'Este campo es obligatorio';
$string['add_schedule'] = 'Agregar Horario';
$string['competences'] = 'Competencias';
$string['causes_rescheduling'] = 'Causales de reprogramación';
$string['select_possible_date'] = 'Seleccionar posible fecha';
$string['new_class_time'] = 'Hora de la nueva clase';
$string['activity'] = 'Actividad';
$string['unable_complete_action'] = 'No es posible completar la acción. El rango seleccionado para edición tiene clases programadas.';
$string['create'] = 'Crear';

// Copy session labels
$string['copySession'] = 'Copiar sesión';
$string['copySessionTitle'] = 'Copiar sesión a otras fechas';
$string['copySessionHelp'] = 'Crea nuevas sesiones con los mismos parámetros de la sesión origen en las fechas y horas que indiques.';
$string['sourceSession'] = 'Sesión origen';
$string['targetDates'] = 'Fechas destino';
$string['targetDate'] = 'Fecha';
$string['targetInitTime'] = 'Hora inicio';
$string['targetEndTime'] = 'Hora fin';
$string['addDate'] = '+ Agregar otra fecha';
$string['removeDate'] = 'Quitar';
$string['verifyConflicts'] = 'Verificar conflictos';
$string['forceCopy'] = 'Copiar de todos modos';
$string['maxDatesReached'] = 'Máximo 20 fechas por operación';
$string['copySuccess'] = 'Sesiones copiadas exitosamente: {$a}';
$string['copySuccessTitle'] = 'Copia exitosa';
$string['copyConflictsTitle'] = 'Conflictos detectados';
$string['copyNoConflicts'] = 'Sin conflictos. Listo para copiar.';
$string['copyConfirmTitle'] = 'Confirmar copia';

// Pagina Panel de Horarios.
$string['schedule_panel'] = 'Panel de Horarios';
$string['scheduleapproval'] = 'Aprobación de horarios';
$string['waitingusers'] = 'Usuarios en Espera';
$string['selection_schedules'] = 'Selección de Horarios';
$string['nodata'] = 'No hay datos';
$string['approve_schedules'] = 'Aprobar Horarios';
$string['registered_users'] = 'Usuarios Inscritos';
$string['waitinglist'] = 'Lista de Espera';
$string['approved'] = 'Aprobado';
$string['class_schedule'] = 'Horario de Clase';
$string['quotas_enabled'] = 'Cupos Habilitados';
$string['approve_users'] = 'Aprobar Usuarios';
$string['move_to'] = 'Mover';
$string['current_location'] = 'Ubicación actual:';
$string['student'] = 'Estudiante';
$string['message_approved'] = 'La lista de usuarios para esta clase ha sido aprobada.';
$string['maximum_quota_message'] = 'La clase seleccionada supera el cupo máximo permitido.';
$string['want_to_approve'] = '¿Está seguro que desea aprobarla?';
$string['mminimum_quota_message'] = 'La clase seleccionada no cuenta con el número de estudiantes permitidos.';
$string['write_reason'] = 'Escribe el motivo';
$string['users'] = 'Usuarios';
$string['add_schedules'] = 'Agregar Horarios';
$string['deleteusersclass'] = 'La clase seleccionada tiene estudiantes inscritos. ¿Está seguro que desea eliminarla?';
$string['deleteclassMessage'] = '¿Está seguro que desea eliminar la clase seleccionada?';
$string['waitinglists'] = 'Listas de espera';
$string['selectall'] = 'Seleccionar todo';
$string['deleteusersmessage'] = '¿Está seguro que desea eliminar los usuarios seleccionados?';
$string['class'] = 'Clases';
$string['approval_message_title'] = 'Mensaje de Aprobación';
$string['course'] = 'Curso';
$string['no_users_message'] = 'no cuenta con el número de estudiantes permitidos.';
$string['aproved_message_hinit'] = 'Mensaje para justificar aprobación de horario.';
$string['onhold'] = 'En espera';
$string['noschedule'] = 'Sin horario';
$string['nouserswaitinglist'] = 'No hay Usurios en Lista de espera.';
$string['deletion_message'] = 'Mensaje de Eliminación';

//Message providers names
$string['messageprovider:send_reschedule_message'] = 'Envio mensaje de reagendamiento';

//Reschedule Message Body.
$string['msg:send_reschedule_message:body'] = '
<h2>El instructor <strong>{$a->instructorFullName}</strong> ha solicitado una reprogramación con los siguientes causales:</h2>
<q>{$a->causeNames}</q>
<h3>Informacipon de la clase:</h3>
<ul>
    <li><strong>Nombre: </strong>{$a->name}</li>
    <li><strong>Horario: </strong>{$a->originalDate} ({$a->originalHour})</li>
    <li><strong>Curso: </strong>{$a->coreCourseName}</li>
    <li><strong>Modalidad: </strong>{$a->typelabel}</li>
</ul>
<h3>Horario Propuesto:</h3>
<ul>
    <li><strong>Día: </strong>{$a->proposedDate}</li>
    <li><strong>Hora: </strong>{$a->proposedHour}</li>
</ul>
<p>Para reprogramar la sesión haz click <a href="{$a->rescheduleUrl}">aquí.</a></p>';
$string['msg:send_reschedule_message:subject'] = 'Solicitud de reprogramación nueva';
$string['msg:send_reschedule_message:contexturlname'] = 'Reprogramar sesión';

// Copy session error messages
$string['error_invalid_dates_count'] = 'Debe especificar entre 1 y {$a} fechas.';
$string['error_too_many_dates'] = 'Máximo {$a} fechas por operación.';
$string['error_invalid_time_range'] = 'La hora de inicio debe ser menor que la hora de fin ({$a}).';
$string['error_invalid_date_format'] = 'Formato de fecha inválido ({$a}).';
$string['error_invalid_time_format'] = 'Formato de hora inválido. Use HH:MM.';
$string['error_date_in_past'] = 'La fecha no puede estar en el pasado ({$a}).';
$string['error_duplicate_sessions'] = 'Ya existe una sesión en: {$a}';
$string['error_class_not_found'] = 'Clase no encontrada.';
$string['error_invalid_source_session'] = 'La sesión origen no pertenece a esta clase.';
$string['error_invalid_parameters'] = 'Parámetros inválidos.';

// Delete session labels
$string['deleteSession'] = 'Eliminar sesión';
$string['deleteSessionTitle'] = 'Eliminar sesión de forma permanente';
$string['deleteSessionConfirm'] = '¿Está seguro que desea eliminar esta sesión? Esta acción no se puede deshacer.';
$string['deleteSessionHasBBB'] = 'También se eliminará la sala de BigBlueButton asociada.';
$string['deleteSessionHasLogs'] = 'Esta sesión tiene {$a} marca(s) de asistencia registrada(s). Si continúa, también se eliminarán.';
$string['deleteSessionForceLabel'] = 'Sí, eliminar también las marcas de asistencia';
$string['deleteSessionNoBBB'] = 'Esta sesión no tiene una sala de BigBlueButton asociada.';
$string['deleteSuccess'] = 'Sesión eliminada correctamente.';
$string['error_session_has_logs'] = 'La sesión tiene {$a} marca(s) de asistencia registrada(s). Use force=1 para eliminarlas.';

//Revalidation Message Body.
$string['msg:send_revalidation_message:body'] = '
<h2>El curso <strong>{$a->courseName}</strong> puede ser revalidado.</h2>
<p>Haz click <a href="{$a->payRevalidUrl}">aquí</a> para pagar la revalida.</p>';
$string['msg:send_revalidation_message:subject'] = 'Nueva revalida pendiente';
$string['msg:send_revalidation_message:contexturlname'] = 'Pagar revalida.';

// Pagina Panel de Disponivilidad.
$string['availability_bulk_load'] = 'Carga masiva de disponibilidad';
$string['start_time'] = 'Hora de inicio';
$string['end_time'] = 'Hora de finalización';

// Pagina del Panel Academico
$string['academic_panel'] = 'Panel académico';
$string['academic_record'] = 'Historial Académico';
$string['prerequisites'] = 'Prerrequisitos';
$string['hours'] = 'Horas';
$string['quarters'] = 'Cuatrimestres';
$string['courses'] = 'Cursos';
$string['see_curriculum'] = 'Ver Malla';
$string['students_per_page'] = 'Estudiantes por Página';
$string['students_list'] = 'Lista de estudiantes';
$string['revalidation'] = 'Revalida';
$string['there_no_data'] = 'No hay datos';
$string['grades'] = 'Calificaciones';
$string['pensum'] = 'Pénsum';

//Academic Calendar Table.
$string['academiccalendar:academic_calendar_title'] = 'Calendario Académico';
$string['academiccalendar:upload_calendar_label'] = 'Cargar calendario';
$string['academiccalendar:calendar_table_title'] = 'Períodos Académicos';
$string['academiccalendar:upload_modal_title'] = '¿Cargar archivo de Excel y actualizar períodos académicos?';
$string['academiccalendar:academic_calendar_breadcrumb:academic_panel'] = 'Panel Académico';
$string['academiccalendar:academic_calendar_breadcrumb:academic_calendar'] = 'Calendario';

$string['academiccalendar:academic_calendar_table:period_header'] = 'Períodos';
$string['academiccalendar:academic_calendar_table:bimesters_header'] = 'Bimestres';
$string['academiccalendar:academic_calendar_table:period_init_header'] = 'Inicio';
$string['academiccalendar:academic_calendar_table:period_end_header'] = 'Fin';
$string['academiccalendar:academic_calendar_table:induction_header'] = 'Inducción';
$string['academiccalendar:academic_calendar_table:final_exam_header'] = 'Examen Final';
$string['academiccalendar:academic_calendar_table:loadnotesandclosesubjects_header'] = 'Notas y cierre de Materias';
$string['academiccalendar:academic_calendar_table:delivoflistforrevalbyteach_header'] = 'Entrega Listados Revalidas Docente';
$string['academiccalendar:academic_calendar_table:notiftostudforrevalidations_header'] = 'Notificación para Revalidas';
$string['academiccalendar:academic_calendar_table:deadlforpayofrevalidations_header'] = 'Pago de Revalidas';
$string['academiccalendar:academic_calendar_table:revalidationprocess_header'] = 'Realización de Revalidas';
$string['academiccalendar:academic_calendar_table:registration_header'] = 'Matriculación';
$string['academiccalendar:academic_calendar_table:graduationdate_header'] = 'Fecha de Graduación';

$string['academiccalendar:academic_calendar_table:final_exam_cell'] = 'Del {$a->examFrom} Al {$a->examUntil}';
$string['academiccalendar:academic_calendar_table:registration_cell'] = 'Del {$a->registrationFrom} Al {$a->registrationUntil}';

//Utils

////Error
$string['nopermissiontoseeschedules'] = "El usuario no tiene el rol requerido para ver los horarios.";

////Days
$string['monday'] = 'Lunes';
$string['tuesday'] = 'Martes';
$string['wednesday'] = 'Miércoles';
$string['thursday'] = 'Jueves';
$string['friday'] = 'Viernes';
$string['saturday'] = 'Sábado';
$string['sunday'] = 'Domingo';

////Button Labels
$string['accept'] = 'Aceptar';
$string['cancel'] = 'Cancelar';
$string['continue'] = 'Continuar';
$string['next'] = 'Siguiente';
$string['save'] = 'Guardar';
$string['back'] = 'Atrás';
$string['close'] = 'Cerrar';
$string['not_add_schedules'] = 'Actualmente no hay clases disponibles. Por favor, cree una nueva clase para asignar a los usuarios que no tienen horarios.';
$string['errorproxy'] = 'Error al conectar con el proxy de Odoo: {$a}';
$string['academic_level'] = 'Nivel Académico';
$string['update_class_period'] = 'Actualizar periodo lectivo';
$string['new_academic_period'] = 'Nuevo periodo lectivo';
$string['update_class_period_warning'] = 'Esto actualizará el periodo lectivo de todos los estudiantes matriculados en la clase. El cuatrimestre y bimestre no se ven afectados.';
$string['enrolled_students'] = 'Estudiantes matriculados';
$string['update'] = 'Actualizar';

////BBB Live Attendance
$string['fix_bbb_live_attendance'] = 'Corregir Asistencia BBB en Vivo';

////Capabilities
$string['grupomakro_core:manage_classes'] = 'Gestionar clases';

////Diplomas
$string['diploma_management'] = 'Gestión de Diplomas';
$string['diploma_templates'] = 'Plantillas de Diplomas';
$string['diploma_templates_title'] = 'Editor de Plantillas de Diploma';
$string['diploma_generation_title'] = 'Generación de Diplomas';
$string['diploma_template_name'] = 'Nombre de la plantilla';
$string['diploma_template_name_desc'] = 'Nombre interno para identificar esta plantilla.';
$string['diploma_template_description'] = 'Descripción';
$string['diploma_template_description_desc'] = 'Descripción opcional para contextualizar la plantilla.';
$string['diploma_template_status'] = 'Estado';
$string['diploma_template_active'] = 'Activa';
$string['diploma_template_inactive'] = 'Inactiva';
$string['diploma_template_orientation'] = 'Orientación';
$string['diploma_orientation_landscape'] = 'Horizontal (A4 297x210 mm)';
$string['diploma_orientation_portrait'] = 'Vertical (A4 210x297 mm)';
$string['diploma_paper_a4_h'] = 'A4 Horizontal (297×210 mm)';
$string['diploma_paper_a4_v'] = 'A4 Vertical (210×297 mm)';
$string['diploma_paper_letter_h'] = 'Carta Horizontal (11×8.5")';
$string['diploma_paper_letter_v'] = 'Carta Vertical (8.5×11")';
$string['diploma_paper_warn_mismatch'] = 'El fondo actual se diseñó para {$a->old}; al cambiar a {$a->new} el fondo se estirará o encogerá. ¿Continuar?';
$string['diploma_bundle_title'] = 'Bundles de consecutivo';
$string['diploma_bundle_help'] = 'Agrupa plantillas que comparten un mismo consecutivo. Todas las plantillas dentro de un bundle usan el mismo prefijo (opcional) y número inicial, de modo que el sistema continúa una secuencia existente aunque no sepas cuántos diplomas se emitirán por plantilla.';
$string['diploma_bundle_name'] = 'Nombre del bundle';
$string['diploma_bundle_prefix'] = 'Prefijo (opcional)';
$string['diploma_bundle_next'] = 'Siguiente número';
$string['diploma_bundle_active'] = 'Activo';
$string['diploma_bundle_assign'] = 'Bundle de consecutivo';
$string['diploma_bundle_none'] = 'Sin bundle (formato por defecto)';
$string['diploma_bundle_new'] = 'Crear bundle';
$string['diploma_bundle_save'] = 'Guardar bundle';
$string['diploma_bundle_delete'] = 'Eliminar';
$string['diploma_bundle_created'] = 'Bundle creado.';
$string['diploma_bundle_updated'] = 'Bundle actualizado.';
$string['diploma_bundle_deleted'] = 'Bundle eliminado.';
$string['diploma_bundle_name_required'] = 'El nombre del bundle es obligatorio.';
$string['diploma_bundle_delete_confirm'] = '¿Eliminar el bundle "{$a}"? Las plantillas asignadas a este bundle pasarán al formato por defecto.';
$string['diploma_bundle_reset'] = 'Restablecer consecutivo';
$string['diploma_bundle_reset_confirm'] = '¿Restablecer el consecutivo del bundle "{$a}" a {$a->next}? Los diplomas ya emitidos con este bundle conservan su número actual.';
$string['diploma_bundle_reset_help'] = 'Establece el siguiente número del bundle. Útil cuando ya realizaste pruebas o reasignaste plantillas.';
$string['diploma_bundle_reset_prompt'] = 'Nuevo siguiente número';
$string['diploma_bundle_reset_invalid'] = 'Ingresa un entero positivo.';
$string['diploma_bundle_reset_done'] = 'Consecutivo del bundle actualizado a {$a}.';
$string['diploma_background'] = 'Imagen de fondo';
$string['diploma_background_help'] = 'Sube la imagen que servirá como arte del diploma. Se recomienda alta resolución (mínimo 3508x2480 px para A4 horizontal a 300 DPI).';
$string['diploma_upload_background'] = 'Subir imagen de fondo';
$string['diploma_no_background'] = 'Aún no se ha cargado una imagen de fondo.';
$string['diploma_replace_background'] = 'Reemplazar imagen';
$string['diploma_canvas'] = 'Lienzo de diseño';
$string['diploma_canvas_help'] = 'Haz clic en "Añadir elemento" para insertar textos o el código QR. Arrastra para mover, usa los handles para redimensionar y el handle superior para rotar.';
$string['diploma_fields'] = 'Elementos en la plantilla';
$string['diploma_add_element'] = 'Añadir elemento';
$string['diploma_element_type'] = 'Tipo de elemento';
$string['diploma_element_type_variable'] = 'Variable del estudiante';
$string['diploma_element_type_custom'] = 'Texto personalizado';
$string['diploma_element_type_qr'] = 'Código QR de verificación';
$string['diploma_element_type_static'] = 'Texto estático (sin variable)';
$string['diploma_variable'] = 'Variable';
$string['diploma_custom_text'] = 'Texto';
$string['diploma_static_text'] = 'Texto fijo';
$string['diploma_position'] = 'Posición (mm)';
$string['diploma_position_x'] = 'X';
$string['diploma_position_y'] = 'Y';
$string['diploma_size'] = 'Tamaño';
$string['diploma_size_width'] = 'Ancho';
$string['diploma_size_height'] = 'Alto';
$string['diploma_rotation'] = 'Rotación';
$string['diploma_rotation_deg'] = '°';
$string['diploma_font'] = 'Fuente';
$string['diploma_font_size'] = 'Tamaño de fuente';
$string['diploma_font_weight'] = 'Peso';
$string['diploma_font_weight_normal'] = 'Normal';
$string['diploma_font_weight_bold'] = 'Negrita';
$string['diploma_font_color'] = 'Color';
$string['diploma_text_align'] = 'Alineación';
$string['diploma_align_left'] = 'Izquierda';
$string['diploma_align_center'] = 'Centro';
$string['diploma_align_right'] = 'Derecha';
$string['diploma_line_height'] = 'Altura de línea';
$string['diploma_z_index'] = 'Orden (profundidad)';
$string['diploma_save_template'] = 'Guardar plantilla';
$string['diploma_save_template_success'] = 'Plantilla guardada correctamente.';
$string['diploma_delete_template'] = 'Eliminar plantilla';
$string['diploma_delete_template_confirm'] = '¿Está seguro de eliminar esta plantilla? Los diplomas ya emitidos no se verán afectados.';
$string['diploma_template_deleted'] = 'Plantilla eliminada.';
$string['diploma_no_templates'] = 'Aún no hay plantillas registradas. Cree una nueva para comenzar.';
$string['diploma_select_template'] = 'Seleccione una plantilla';
$string['diploma_duplicate_template'] = 'Duplicar plantilla';
$string['diploma_template_duplicated'] = 'Plantilla duplicada.';
$string['diploma_editor_loading'] = 'Cargando editor...';
$string['diploma_no_fields'] = 'Aún no hay elementos. Añada variables, texto personalizado o un código QR.';

$string['diploma_var_fullname'] = 'Nombre completo';
$string['diploma_var_reverse_fullname'] = 'Apellidos y nombres';
$string['diploma_var_firstname'] = 'Nombre';
$string['diploma_var_lastname'] = 'Apellido';
$string['diploma_var_idnumber'] = 'Identificación';
$string['diploma_var_documentnumber'] = 'Cédula / Documento';
$string['diploma_var_email'] = 'Correo electrónico';
$string['diploma_var_phone'] = 'Teléfono';
$string['diploma_var_address'] = 'Dirección';
$string['diploma_var_career'] = 'Carrera';
$string['diploma_var_learningplan'] = 'Plan de aprendizaje';
$string['diploma_var_period'] = 'Periodo actual';
$string['diploma_var_subperiod'] = 'Bloque actual';
$string['diploma_var_issue_date'] = 'Fecha de emisión';
$string['diploma_var_diploma_number'] = 'Número de diploma';
$string['diploma_var_diploma_version'] = 'Versión del documento';
$string['diploma_var_institution'] = 'Nombre de la institución';
$string['diploma_var_campus'] = 'Sede / Recinto';
$string['diploma_var_course_name'] = 'Nombre del curso';
$string['diploma_var_course_shortname'] = 'Código corto del curso';
$string['diploma_var_course_idnumber'] = 'ID del curso';
$string['diploma_var_course_grade'] = 'Nota del curso';
$string['diploma_var_course_completed_at'] = 'Fecha de aprobación del curso';
$string['diploma_var_course_progress'] = 'Progreso del curso';

$string['diploma_generation'] = 'Generación de diplomas';
$string['diploma_filter_career'] = 'Filtrar por carrera';
$string['diploma_all_careers'] = 'Todas las carreras';
$string['diploma_eligible_count'] = '{$a} estudiantes elegibles sin diploma generado.';
$string['diploma_selected_count'] = '{$a} seleccionados';
$string['diploma_search_student'] = 'Buscar estudiante (nombre, cédula o identificación)';
$string['diploma_no_graduands'] = 'No hay estudiantes que cumplan los requisitos de grado sin diploma generado para el filtro actual.';
$string['diploma_generate_selected'] = 'Generar diplomas';
$string['diploma_generate_for'] = 'Generar diploma para {$a} estudiante(s)';
$string['diploma_generation_in_progress'] = 'Generando diplomas, por favor espere...';
$string['diploma_generation_done'] = 'Se generaron {$a->success} diploma(s). Errores: {$a->errors}.';
$string['diploma_generation_partial'] = 'Se generaron {$a->success} diploma(s), pero {$a->errors} fallaron.';
$string['diploma_download_all'] = 'Descargar ZIP con todos';
$string['diploma_download_pdf'] = 'Descargar PDF';
$string['diploma_no_template_selected'] = 'Debe seleccionar una plantilla antes de generar.';
$string['diploma_no_students_selected'] = 'Debe seleccionar al menos un estudiante.';
$string['diploma_generated_records'] = 'Diplomas generados';
$string['diploma_generated_at'] = 'Emitido';
$string['diploma_generated_for'] = 'Para';
$string['diploma_template_used'] = 'Plantilla';
$string['diploma_status_generated'] = 'Generado';
$string['diploma_course_tab'] = 'Certificados por curso';
$string['diploma_course_filter'] = 'Filtrar por curso';
$string['diploma_course_all'] = 'Todos los cursos elegibles';
$string['diploma_course_param_title'] = 'Cursos elegibles para diploma';
$string['diploma_course_param_help'] = 'Active los cursos individuales que pueden generar un certificado por estudiante. Los estudiantes activos o egresados con esa asignatura aprobada (status 4) aparecerán en la sección "Certificados por curso".';
$string['diploma_course_enable'] = 'Habilitar';
$string['diploma_course_disable'] = 'Deshabilitar';
$string['diploma_course_already_enabled'] = 'Este curso ya está habilitado para certificados individuales.';
$string['diploma_course_not_approved'] = 'Asignatura aún no aprobada (progreso: {$a->progress}%, nota: {$a->grade}).';
$string['diploma_course_ready'] = 'Aprobada: lista para generar certificado.';
$string['diploma_course_has_diploma'] = 'Ya tiene un diploma generado para este curso.';
$string['diploma_course_approved_at'] = 'Aprobada el';
$string['diploma_course_grade'] = 'Nota';
$string['diploma_course_progress'] = 'Progreso';
$string['diploma_course_no_students'] = 'No hay estudiantes con esta asignatura aprobada y estado académico Activo o Egresado.';
$string['diploma_course_status'] = 'Estado';
$string['diploma_status_revoked'] = 'Revocado';
$string['diploma_view_certificate'] = 'Ver certificado público';
$string['diploma_revoke'] = 'Revocar';
$string['diploma_revoke_confirm'] = '¿Está seguro de revocar este diploma? La URL pública dejará de funcionar.';
$string['diploma_revoked_ok'] = 'Diploma revocado.';
$string['diploma_delete'] = 'Eliminar registro';
$string['diploma_delete_confirm'] = '¿Está seguro de eliminar este registro de diploma? Esta acción NO se puede deshacer y borrará también el archivo PDF generado.';
$string['diploma_deleted_ok'] = 'Registro de diploma eliminado.';
$string['diploma_regenerated_ok'] = 'Diploma regenerado correctamente.';
$string['diploma_regenerate'] = 'Regenerar PDF';
$string['diploma_regenerate_confirm'] = '¿Regenerar el PDF de este diploma con la plantilla actual?';
$string['diploma_filter_status'] = 'Estado';
$string['diploma_all_status'] = 'Todos';
$string['diploma_list_only_pending'] = 'Solo pendientes';
$string['diploma_list_generated'] = 'Generados';

$string['diploma_verify_page_title'] = 'Verificación de Diploma';
$string['diploma_verify_page_heading'] = 'Diploma verificado';
$string['diploma_verify_invalid_token'] = 'Token inválido. No se encontró un diploma con este código.';
$string['diploma_verify_revoked'] = 'Este diploma fue revocado y la verificación ya no es válida.';
$string['diploma_verify_student'] = 'Estudiante';
$string['diploma_verify_career'] = 'Carrera';
$string['diploma_verify_plan'] = 'Plan de aprendizaje';
$string['diploma_verify_issued_at'] = 'Fecha de emisión';
$string['diploma_verify_diploma_number'] = 'Número de diploma';
$string['diploma_verify_version'] = 'Versión del documento';
$string['diploma_verify_institution'] = 'Institución';
$string['diploma_verify_status'] = 'Estado';
$string['diploma_verify_status_valid'] = 'Válido';
$string['diploma_verify_status_revoked'] = 'Revocado';
$string['diploma_verify_share'] = 'Compartir este diploma';
$string['diploma_verify_legend'] = 'Este certificado ha sido emitido por la institución y es verificable mediante el código QR.';
$string['diploma_verify_back_to_site'] = 'Volver al sitio institucional';
$string['diploma_verify_loading'] = 'Verificando diploma...';
$string['diploma_certified_to'] = 'Se certifica que';
$string['diploma_certified_career_prefix'] = 'ha culminado satisfactoriamente la carrera de';
$string['diploma_certified_career_suffix'] = '.';

$string['diploma_cap:manage'] = 'Gestionar diplomas y plantillas';
$string['diploma_cap:view'] = 'Ver diplomas generados';
$string['diploma_cap:verify'] = 'Verificar diplomas públicamente';
$string['diploma_no_file'] = 'No se recibió la imagen. Intente nuevamente.';
$string['diploma_too_large'] = 'La imagen excede el tamaño máximo permitido (10 MB).';

// Revalidations director dashboard
$string['revalidations_director_title'] = 'Panel de Reválidas — Director Académico';
$string['revalidations_director_menu'] = '🎯 Panel de Reválidas (Director Académico)';
$string['revalidations_director:navlink'] = 'Panel de Reválidas';
$string['revalidations_director:counts:unpaid'] = 'Pendientes de pago';
$string['revalidations_director:counts:paid_ungraded'] = 'Pagadas (sin calificar)';
$string['revalidations_director:counts:graded'] = 'Calificadas';
$string['revalidations_director:counts:total'] = 'Total';
$string['revalidations_director:create_extemp'] = 'Crear solicitud extemporánea';
$string['revalidations_director:filter:origin'] = 'Origen';
$string['revalidations_director:filter:origin_all'] = 'Todos los orígenes';
$string['revalidations_director:filter:origin_director'] = 'Solo creadas por director';
$string['revalidations_director:filter:include_extemp'] = 'Incluir extemporáneas';
$string['revalidations_director:status:unpaid'] = 'Sin pagar';
$string['revalidations_director:status:paid'] = 'Pagada';
$string['revalidations_director:status:scheduled'] = 'Programada';
$string['revalidations_director:status:consolidated_approved'] = 'Aprobada';
$string['revalidations_director:status:consolidated_failed'] = 'Reprobada';
$string['revalidations_director:extemp_badge'] = 'Extemp.';
$string['revalidations_director:modal_title'] = 'Solicitud de reválida extemporánea';
$string['revalidations_director:step1'] = 'Seleccione la clase';
$string['revalidations_director:step2'] = 'Seleccione el estudiante';
$string['revalidations_director:step3'] = 'Datos de la solicitud';
$string['revalidations_director:reason'] = 'Motivo de la solicitud extemporánea';
$string['revalidations_director:reason_help'] = 'Explique brevemente por qué esta solicitud se realiza fuera de la ventana ordinaria.';
$string['revalidations_director:reason_min'] = 'El motivo debe tener al menos 20 caracteres.';
$string['revalidations_director:reason_max'] = 'El motivo no puede exceder 500 caracteres.';
$string['revalidations_director:session_date'] = 'Fecha de la sesión (opcional)';
$string['revalidations_director:session_date_hint'] = 'Si se deja vacía, se usa la próxima semana con el mismo día/hora de la clase.';
$string['revalidations_director:created'] = 'Solicitud creada correctamente.';
$string['revalidations_director:created_invoice'] = 'Factura generada en Odoo';
$string['revalidations_director:ineligible'] = 'No elegible';
$string['revalidations_director:eligible'] = 'Elegible';
$string['revalidations_director:already_consolidated'] = 'Ya consolidada';
$string['revalidations_director:already_scheduled'] = 'Ya tiene solicitud';
$string['revalidations_director:reason_modal_title'] = 'Detalle de solicitud';
$string['revalidations_director:created_by'] = 'Creado por';
$string['revalidations_director:reason_label'] = 'Motivo';
$string['revalidations_director:extemp_yes'] = 'Sí';
$string['revalidations_director:window_closed_banner'] = 'La ventana de reválidas para esta clase no está abierta.';
$string['revalidations_director:window_closed_help'] = 'Si necesita programar una reválida fuera de la ventana, contacte al Director Académico.';
$string['revalidations_director:activities_pending_short'] = '{$a} pendientes';
$string['revalidations_director:activities_pending_tooltip'] = 'Faltan {$a->missing} actividad(es) por calificar de {$a->total}. La solicitud de reválida se habilitará cuando todas las actividades estén calificadas.';
$string['revalidations_director:ineligibility_missing_activities'] = 'faltan {$a->missing} actividad(es) por calificar de {$a->total}';
$string['revalidations:info_banner_title'] = 'Información sobre la selección de estudiantes para reválida';
$string['revalidations:info_banner_intro'] = 'Los estudiantes de esta lista están marcados para reválida porque su <strong>nota final está entre 60.0 y 70.9</strong>. Antes de programar la sesión, verifique que:';
$string['revalidations:info_banner_weights_item'] = 'Las <strong>ponderaciones del libro de calificaciones sumen 100%</strong> (actualmente: <strong>{$a}%</strong>).';
$string['revalidations:info_banner_weights_warning'] = 'Corrija esto antes de programar.';
$string['revalidations:info_banner_activities_item'] = 'Todos los estudiantes de la clase (no solo los elegibles) hayan <strong>entregado y se hayan calificado todas las actividades</strong> del periodo.';
$string['revalidations:info_banner_incomplete_class'] = 'Actualmente <strong>{$a->students} estudiante(s)</strong> de toda la clase tienen <strong>{$a->activities} actividad(es) sin calificar</strong> en total. Revise el libro antes de programar.';
$string['revalidations:info_banner_window_item'] = 'La ventana de reválidas del calendario académico esté <strong>abierta</strong>.';
$string['revalidations:info_banner_window_closed'] = '<strong class="amber--text text--darken-4">cerrada</strong>';
$string['revalidations:info_banner_window_open'] = '<strong>abierta</strong>';
$string['revalidations:info_banner_window_range'] = '({$a->start} – {$a->end})';

$string['fsr_title'] = 'Asignaturas Perdidas vs Grupos Proyectados';
$string['fsr_menu'] = 'Reporte de Asignaturas Perdidas';
$string['fsr:subtitle'] = 'Estudiantes con asignaturas reprobadas (status 5/7) y los grupos que se proyecta abrir en el periodo seleccionado. Match por jornada y cupo.';
$string['fsr:filter_period'] = 'Periodo academico';
$string['fsr:filter_period_all'] = 'Todos los periodos (sin match de grupo)';
$string['fsr:filter_search'] = 'Buscar (nombre, cedula, asignatura)';
$string['fsr:filter_learningplan'] = 'Carrera / plan';
$string['fsr:filter_learningplan_all'] = 'Todas las carreras';
$string['fsr:filter_jornada'] = 'Jornada del estudiante';
$string['fsr:filter_jornada_all'] = 'Todas';
$string['fsr:filter_hasclass'] = 'Estado del grupo';
$string['fsr:filter_hasclass_all'] = 'Cualquiera';
$string['fsr:filter_hasclass_yes'] = 'Con grupo proyectado';
$string['fsr:filter_hasclass_no'] = 'Sin grupo proyectado';
$string['fsr:filter_hasquota'] = 'Cupo';
$string['fsr:filter_hasquota_all'] = 'Cualquiera';
$string['fsr:filter_hasquota_yes'] = 'Con cupo disponible';
$string['fsr:filter_hasquota_no'] = 'Lleno o sin grupo';
$string['fsr:filter_financial'] = 'Estado financiero';
$string['fsr:filter_financial_all'] = 'Cualquiera';
$string['fsr:summary_students'] = 'Estudiantes';
$string['fsr:summary_failed'] = 'Asignaturas reprobadas';
$string['fsr:summary_with_class'] = 'Con grupo proyectado';
$string['fsr:summary_with_quota'] = 'Con cupo disponible';
$string['fsr:summary_full'] = 'Grupos llenos';
$string['fsr:col_cedula'] = 'Cedula';
$string['fsr:col_student'] = 'Estudiante';
$string['fsr:col_course'] = 'Asignatura';
$string['fsr:col_grade'] = 'Ultima nota';
$string['fsr:col_failed_at'] = 'Reprobada el';
$string['fsr:col_jornada'] = 'Jornada';
$string['fsr:col_class'] = 'Grupo';
$string['fsr:col_quota'] = 'Cupo';
$string['fsr:col_contact'] = 'Contacto';
$string['fsr:col_action'] = 'Accion';
$string['fsr:contact_phone'] = 'Telefono';
$string['fsr:contact_mobile'] = 'Movil';
$string['fsr:contact_email'] = 'Correo';
$string['fsr:action_enrol'] = 'Matricular';
$string['fsr:action_force_enrol'] = 'Forzar matricula (exceder cupo)';
$string['fsr:action_no_class'] = 'Sin grupo en su jornada';
$string['fsr:action_already'] = 'Ya matriculado';
$string['fsr:action_jornada_mismatch'] = 'Grupo solo en {$a}';
$string['fsr:confirm_force_title'] = 'Forzar matricula?';
$string['fsr:confirm_force_text'] = 'El grupo esta en cupo lleno ({$a->count}/{$a->quota}). El estudiante sera matriculado de todos modos y la accion se registrara en la bitacora.';
$string['fsr:enrol_ok'] = 'Estudiante matriculado correctamente.';
$string['fsr:enrol_already'] = 'El estudiante ya estaba matriculado.';
$string['fsr:enrol_quota'] = 'El grupo esta lleno. Confirme para forzar la matricula.';
$string['fsr:enrol_error'] = 'No se pudo matricular: {$a}';
$string['fsr:no_period'] = 'Sin periodo seleccionado - solo se muestran reprobadas (sin match de grupo).';
$string['fsr:loading'] = 'Cargando reporte...';
$string['fsr:empty'] = 'No hay datos para los filtros actuales.';
$string['fsr:clear_cache'] = 'Refrescar datos';
$string['fsr:drawer_title'] = 'Detalle del estudiante';
$string['fsr:drawer_history'] = 'Asignaturas reprobadas / en revalida';
$string['fsr:drawer_plans'] = 'Planes de carrera';
$string['fsr:open_profile'] = 'Abrir perfil en Moodle';
$string['fsr:full'] = 'LLENO';
$string['fsr:ok'] = 'OK';
$string['fsr:warn'] = 'ALERTA';
$string['fsr:no_class'] = 'SIN GRUPO';
$string['announcements_menu'] = '📣 Mensajes a Estudiantes';
$string['announcements_title'] = 'Mensajes a Estudiantes';
$string['announcements:info'] = 'Informativo';
$string['announcements:warning'] = 'Advertencia';
$string['announcements:require_ack'] = 'Mostrar check de verificación de lectura';
$string['announcements:ack_label'] = 'Texto del check';
$string['announcements:audience'] = 'Destinatarios';
$string['announcements:audience_all'] = 'Todos los estudiantes';
$string['announcements:audience_career'] = 'Por carrera';
$string['announcements:audience_group'] = 'Por grupo';
$string['announcements:priority'] = 'Prioridad';
$string['announcements:priority_help'] = 'Mayor = toma precedencia sobre las alertas de inasistencias (10 por defecto).';
$string['announcements:priority_high'] = 'Crítica';
$string['announcements:priority_normal'] = 'Alta';
$string['announcements:priority_low'] = 'Baja';
$string['announcements:stats_title'] = 'Acuse de recibo por carrera';
$string['announcements:recipients_title'] = 'Destinatarios';
$string['announcements:recipients_acked'] = 'Aceptado';
$string['announcements:recipients_pending'] = 'Pendiente';
$string['announcements:recipients_viewed'] = 'Visto';
$string['announcements:created'] = 'Mensaje publicado correctamente.';
$string['announcements:create_failed'] = 'No se pudo publicar el mensaje.';
$string['fsr:rev'] = 'En revalida';
$string['fsr:fail'] = 'Reprobada';

$string["fsr:filter_student_status"] = "Estado academico";
$string["fsr:filter_student_status_all"] = "Todos";
$string["fsr:academic_activo"] = "Activo";
$string["fsr:academic_aplazado"] = "Aplazado";
$string["fsr:academic_retirado"] = "Retirado";
$string["fsr:academic_suspendido"] = "Suspendido";
$string["fsr:academic_desertor"] = "Desertor";
$string["fsr:academic_graduado"] = "Graduado";
$string["fsr:academic_egresado"] = "Egresado";
$string["fsr:col_academic"] = "Estado acad.";
$string["fsr:col_last_grade"] = "Nota reprob.";
$string["fsr:col_computed_grade"] = "Nota recalc.";
$string["fsr:btn_view_classes"] = "Ver grupos";
$string["fsr:btn_refresh_financial"] = "Refrescar estado financiero";
$string["fsr:btn_refresh_financial_tooltip"] = "Refrescar desde Odoo";
$string["fsr:financial_updated"] = 'Estado financiero actualizado: {$a}';
$string["fsr:picker_title"] = 'Grupos disponibles - {$a}';
$string["fsr:picker_no_classes"] = "No hay grupos proyectados para esta asignatura en el periodo seleccionado.";
$string["fsr:picker_match_badge"] = "Match";

// Attendance: reválida (makeup) session marker.
// When a session is flagged as reválida, it does NOT contribute to the
// attendance % used for grades (course_grade_resolver, gmk_batch_weighted_grades,
// get_student_gradebook, ...) NOR to the absence counter that drives the
// 3-strikes inactivation rule.
$string["attendance:is_revalida:chip"] = 'Reválida';
$string["attendance:is_revalida:tooltip"] = 'Esta sesión no se contabiliza en el % de asistencia ni en las faltas.';
$string["attendance:is_revalida:switch_label"] = 'Marcar como sesión de reválida';
$string["attendance:is_revalida:switch_help"] = 'Al activarlo, esta sesión se excluye del cálculo del % de asistencia y del conteo de inasistencias (umbral de 3 strikes).';
$string["attendance:is_revalida:menu_mark"] = 'Marcar como sesión de reválida';
$string["attendance:is_revalida:menu_unmark"] = 'Desmarcar como reválida';
$string["attendance:is_revalida:snackbar_marked"] = 'Sesión marcada como reválida. No se contabiliza en el % de asistencia ni en las faltas.';
$string["attendance:is_revalida:snackbar_unmarked"] = 'Sesión desmarcada como reválida. Vuelve a contar en el % de asistencia.';

// Class management: barra de filtros de la vista paginada (version 20260807001).
$string['classmgmt:search_placeholder'] = 'Buscar por nombre de ficha, instructor, plan, asignatura o jornada';
$string['classmgmt:filter_period'] = 'Periodo';
$string['classmgmt:filter_period_all'] = 'Todos los periodos';
$string['classmgmt:filter_course'] = 'Asignatura';
$string['classmgmt:filter_course_all'] = 'Todas las asignaturas';
$string['classmgmt:filter_status'] = 'Estado';
$string['classmgmt:status_active'] = 'Activos';
$string['classmgmt:status_closed'] = 'Cerrados';
$string['classmgmt:status_all'] = 'Todos';
$string['classmgmt:per_page'] = 'Por página';
$string['classmgmt:per_page_option'] = '{$a} por página';
$string['classmgmt:clear_filters'] = 'Limpiar filtros';
$string['classmgmt:results_count'] = '{$a->from}-{$a->to} de {$a->total} fichas';
$string['classmgmt:results_count_single'] = '{$a->total} fichas';
$string['classmgmt:no_results_for_filters'] = 'Ninguna ficha coincide con los filtros actuales.';
$string['classmgmt:loading'] = 'Cargando...';
$string['classmgmt:previous_page'] = 'Anterior';
$string['classmgmt:next_page'] = 'Siguiente';
$string['classmgmt:page_x_of_y'] = 'Página {$a->page} de {$a->total}';
$string['classmgmt:sort_by'] = 'Ordenar por';
$string['classmgmt:sort_name'] = 'Nombre';
$string['classmgmt:sort_timecreated'] = 'Más recientes';
$string['classmgmt:sort_timemodified'] = 'Modificadas recientemente';
$string['classmgmt:sort_startdate'] = 'Fecha de inicio';
$string['classmgmt:sort_enddate'] = 'Fecha de fin';
$string['classmgmt:sort_periodid'] = 'Periodo';
$string['classmgmt:sort_instructor'] = 'Instructor';
$string['classmgmt:sort_asc'] = 'Ascendente';
$string['classmgmt:sort_desc'] = 'Descendente';
$string['classmgmt:closed_badge'] = 'Cerrada';

$string['enroll_blocked_retired_or_deferred'] = 'No se puede matricular a {$a->name}: su estado acad�mico es "{$a->status}". Debe ser reactivado desde el panel acad�mico antes de asignarle nuevos cursos.';
$string['statuschange_wizard_title'] = 'Cambiar estado acad�mico';
$string['statuschange_action_aplazar'] = 'Aplazar';
$string['statuschange_action_retirar'] = 'Retirar';
$string['statuschange_step_diagnostic'] = 'Diagn�stico';
$string['statuschange_step_action'] = 'Acci�n';
$string['statuschange_step_target_period'] = 'Periodo destino';
$string['statuschange_step_reason'] = 'Motivo';
$string['statuschange_step_confirm'] = 'Confirmar';
$string['statuschange_reason_required'] = 'Debe ingresar un motivo de al menos 10 caracteres.';
$string['statuschange_drop_warning'] = '{$a} asignatura(s) activa(s) ser�n des-matriculadas. El estudiante perder� el progreso acad�mico de los cursos en los que est� cursando actualmente.';
$string['statuschange_odoo_unavailable_warning'] = 'No se pudo contactar a Odoo para obtener el detalle de facturas pendientes. La informaci�n financiera puede estar desactualizada.';
$string['statuschange_invoices_overdue_block_aplazar'] = 'Hay facturas en mora. No se puede aplazar al estudiante hasta que se regularicen.';
$string['statuschange_confirm_irreversible'] = 'Esta acci�n no se puede deshacer.';
$string['statuschange_confirm_logged'] = 'Se registrar� en el historial acad�mico del estudiante con tu nombre de usuario.';
$string['statuschange_history_title'] = 'Historial acad�mico';

// ── Ponderaciones incompletas del libro de calificaciones ────────────────────
$string['task:warn_incomplete_gradebook_weights'] = 'Avisar a docentes con ponderaciones incompletas';
$string['messageprovider:gradebook_weights_incomplete'] = 'Aviso de ponderaciones incompletas en el libro de calificaciones';
$string['msg:gradebook_weights_incomplete:subject'] = 'Ponderaciones pendientes en {$a} de tus clases';
$string['msg:gradebook_weights_incomplete:intro'] = 'Las ponderaciones del libro de calificaciones de {$a} de tus clases no suman 100%. Mientras no sumen 100%, el sistema no puede calcular la nota final de tus estudiantes ni identificar quiénes tienen derecho a reválida. Corrígelas desde el libro de calificaciones de cada clase:';
$string['msg:gradebook_weights_incomplete:contexturlname'] = 'Ir a mi panel de clases';
$string['messageprovider:class_close_blocked'] = 'Aviso de clase que no se puede cerrar por entregas sin calificar';
$string['msg:class_close_blocked:subject'] = 'Entregas sin calificar: {$a} de tus clases no se pueden cerrar';
$string['msg:class_close_blocked:intro'] = '{$a} de tus clases ya terminaron, pero no se pueden cerrar porque hay estudiantes con entregas sin calificar. Mientras no las califiques, esos estudiantes no reciben su nota final. Califícalas desde cada curso:';
$string['msg:class_close_blocked:contexturlname'] = 'Ir a mi panel de clases';
$string['gradebook_weights_incomplete_title'] = 'Ponderaciones incompletas';
$string['gradebook_weights_incomplete_hint'] = 'Sin el 100% no se calcula la nota final ni se pueden programar reválidas.';
$string['gradebook_weights_open_link'] = 'Abrir libro de calificaciones';

// ── Aviso de reválida al estudiante ─────────────────────────────────────────
$string['messageprovider:revalidation_scheduled'] = 'Aviso de reválida programada';
$string['msg:revalidation_scheduled:subject'] = 'Reválida programada: {$a}';
$string['msg:revalidation_scheduled:body'] = 'Tu docente programó una reválida de la asignatura «{$a->coursename}» para el {$a->sessiondate}. Para poder presentarla debes pagar la reválida (B/. {$a->cost}) antes de la sesión. Si ya pagaste, ignora este mensaje.';
$string['msg:revalidation_scheduled:paylink'] = 'Pagar la reválida';
$string['msg:revalidation_scheduled:nopaylink'] = 'La factura de tu reválida se está generando. Acércate al área de cobros si no recibes el enlace de pago.';
$string['msg:revalidation_scheduled:contexturlname'] = 'Ver mis reválidas';

// ── Wellness module (Bienestar Estudiantil) ──────────────────────────────────
$string['wellness_dashboard_menu'] = 'Bienestar Estudiantil';
$string['wellness_partners_menu'] = 'Bienestar: Convenios';
$string['wellness_events_menu'] = 'Bienestar: Eventos';
$string['wellness_dynamic_forms_menu'] = 'Bienestar: Formularios dinámicos';

$string['wellness_partner_name_required'] = 'El nombre del convenio es obligatorio.';
$string['wellness_partner_category_required'] = 'Debes seleccionar una categoría válida.';
$string['wellness_partner_benefit_required'] = 'Debes describir el beneficio o descuento.';
$string['wellness_partner_not_found'] = 'Convenio no encontrado.';

$string['wellness_event_title_required'] = 'El título del evento es obligatorio.';
$string['wellness_event_start_required'] = 'La fecha de inicio del evento es obligatoria.';
$string['wellness_event_end_before_start'] = 'La fecha de fin no puede ser anterior a la fecha de inicio.';
$string['wellness_event_not_found'] = 'Evento no encontrado.';

$string['wellness_form_title_required'] = 'El título del formulario es obligatorio.';
$string['wellness_form_schema_required'] = 'El esquema del formulario es obligatorio.';
$string['wellness_form_schema_empty'] = 'El esquema del formulario debe incluir al menos un campo.';
$string['wellness_form_field_invalid'] = 'Hay un campo inválido en el esquema (revisa nombre, etiqueta y tipo).';
$string['wellness_form_field_duplicate'] = 'Hay campos con el mismo nombre en el esquema.';
$string['wellness_form_field_options_required'] = 'Los campos de selección deben incluir opciones.';
$string['wellness_form_not_found'] = 'Formulario no encontrado.';

// LXP strings (consumed by the Vue components via the lang endpoint).
$string['wellness:lxp:hub_title'] = 'Bienestar Estudiantil';
$string['wellness:lxp:partners_title'] = 'Convenios y Beneficios';
$string['wellness:lxp:events_title'] = 'Eventos Deportivos, Recreativos y de Integración';
$string['wellness:lxp:my_registrations'] = 'Mis inscripciones';
$string['wellness:lxp:search_partners'] = 'Buscar por nombre o beneficio';
$string['wellness:lxp:filter_all_categories'] = 'Todas las categorías';
$string['wellness:lxp:no_partners'] = 'No hay convenios vigentes por el momento.';
$string['wellness:lxp:no_events'] = 'No hay eventos próximos.';
$string['wellness:lxp:register_button'] = 'Inscribirme';
$string['wellness:lxp:registered_button'] = 'Inscrito';
$string['wellness:lxp:waitlist_button'] = 'En lista de espera';
$string['wellness:lxp:cancel_button'] = 'Cancelar inscripción';
$string['wellness:lxp:registration_full'] = 'El evento está lleno y no acepta lista de espera.';
$string['wellness:lxp:registration_closed'] = 'La inscripción ya cerró.';
$string['wellness:lxp:view_details'] = 'Ver detalle';
$string['wellness:lxp:category_deportivo'] = 'Deportivo';
$string['wellness:lxp:category_feria'] = 'Feria';
$string['wellness:lxp:category_taller'] = 'Taller';
$string['wellness:lxp:category_charla'] = 'Charla';
$string['wellness:lxp:category_otro'] = 'Otro';
$string['wellness:lxp:modality_presencial'] = 'Presencial';
$string['wellness:lxp:modality_virtual'] = 'Virtual';
$string['wellness:lxp:modality_mixto'] = 'Mixto';
$string['wellness:lxp:validity_permanent'] = 'Vigente permanentemente';
$string['wellness:lxp:validity_window'] = 'Vigente del {$a->from} al {$a->to}';
$string['wellness:lxp:validity_from'] = 'Vigente desde el {$a}';
$string['wellness:lxp:validity_until'] = 'Vigente hasta el {$a}';
$string['wellness:lxp:capacity_unlimited'] = 'Cupo ilimitado';
$string['wellness:lxp:capacity_remaining'] = 'Quedan {$a->remaining} cupos de {$a->total}';
$string['wellness:lxp:capacity_full'] = 'Cupo lleno';
$string['wellness:lxp:registration_open'] = 'Inscripciones abiertas';
$string['wellness:lxp:registration_closed_state'] = 'Inscripciones cerradas';
$string['wellness:lxp:open_virtual_room'] = 'Entrar a la sala virtual';
$string['wellness:lxp:download_handout'] = 'Descargar material';
$string['wellness:lxp:status_confirmada'] = 'Confirmada';
$string['wellness:lxp:status_lista_de_espera'] = 'Lista de espera';
$string['wellness:lxp:status_cancelada'] = 'Cancelada';
$string['wellness:lxp:status_asistio'] = 'Asistió';
$string['wellness:lxp:status_no_asistio'] = 'No asistió';
$string['wellness:lxp:calendar_title'] = 'Calendario de Bienestar';
$string['wellness:lxp:dynamic_form_required'] = 'Completa todos los campos obligatorios antes de enviar.';
$string['wellness:lxp:dynamic_form_submitted'] = 'Formulario enviado correctamente.';

// ── Wellness psychology (RF-03, RF-09.3) ──────────────────────────────────
$string['wellness_psychologist_required'] = 'Debe seleccionar un especialista válido.';
$string['wellness_weekday_invalid'] = 'El día de la semana es inválido.';
$string['wellness_time_required'] = 'Las horas de inicio y fin son obligatorias y deben estar en formato HH:MM.';
$string['wellness_end_before_start'] = 'La hora de fin debe ser posterior a la hora de inicio.';
$string['wellness_slot_not_found'] = 'El horario seleccionado ya no existe.';
$string['wellness_slot_inactive'] = 'El horario seleccionado ya no está disponible.';
$string['wellness_slot_not_yet_valid'] = 'Este horario aún no está vigente.';
$string['wellness_slot_expired'] = 'Este horario ya no está vigente.';
$string['wellness_slot_in_past'] = 'No se pueden reservar horarios en el pasado.';

$string['wellness_staff_rolekey_required'] = 'El rolekey del rol es obligatorio.';
$string['wellness_staff_email_invalid'] = 'El email override no es válido.';
$string['wellness_staff_user_invalid'] = 'El usuario seleccionado no existe o fue eliminado.';
$string['wellness_staff_duplicate_active'] = 'Ya existe otro rol activo con este rolekey.';
$string['wellness_staff_no_target'] = 'Debes vincular un usuario Moodle o un email override explícito. Solo no es válido.';

$string['wellness:psychology:hub_title'] = 'Psicología y Acompañamiento';
$string['wellness:psychology:request_title'] = 'Solicitar cita con Psicología';
$string['wellness:psychology:my_appointments'] = 'Mis citas de Psicología';
$string['wellness:psychology:available_slots'] = 'Horarios disponibles';
$string['wellness:psychology:step_pick'] = 'Elige un horario';
$string['wellness:psychology:step_confirm'] = 'Confirma tu solicitud';
$string['wellness:psychology:reason_label'] = 'Motivo de la cita';
$string['wellness:psychology:reason_help'] = 'Cuéntale brevemente al especialista por qué solicitas la cita. Solo el equipo de Psicología y tú verán este mensaje.';
$string['wellness:psychology:modality_label'] = 'Modalidad';
$string['wellness:psychology:duration_label'] = 'Duración';
$string['wellness:psychology:minutes'] = '{$a} minutos';
$string['wellness:psychology:location_label'] = 'Ubicación / sala';
$string['wellness:psychology:cancel_by_student'] = 'Cancelar cita';
$string['wellness:psychology:cancel_confirm'] = '¿Deseas cancelar esta cita? Esta acción no se puede deshacer.';
$string['wellness:psychology:no_slots'] = 'No hay horarios disponibles por ahora.';
$string['wellness:psychology:request_ok'] = 'Cita solicitada. Te confirmaremos por correo en breve.';
$string['wellness:psychology:request_ok_duplicate'] = 'Ya tenías una solicitud pendiente para ese horario.';
$string['wellness:psychology:status_pendiente'] = 'Pendiente de confirmación';
$string['wellness:psychology:status_confirmada'] = 'Confirmada';
$string['wellness:psychology:status_modificada'] = 'Modificada';
$string['wellness:psychology:status_cancelada'] = 'Cancelada';
$string['wellness:psychology:status_atendida'] = 'Atendida';
$string['wellness:psychology:status_no_asistio'] = 'No asististe';
// F-19: parallel set under the wellness:lxp namespace so the LXP can
// reuse the same canonical translation without depending on a
// psychology-specific key.
$string['wellness:lxp:status_pendiente']  = 'Pendiente de confirmación';
$string['wellness:lxp:status_confirmada'] = 'Confirmada';
$string['wellness:lxp:status_modificada'] = 'Modificada';
$string['wellness:lxp:status_cancelada']  = 'Cancelada';
$string['wellness:lxp:status_atendida']    = 'Atendida';
$string['wellness:lxp:status_no_asistio']  = 'No asististe';

$string['messageprovider:wellness_appointment_received'] = 'Cita de Psicología: solicitud recibida';
$string['messageprovider:wellness_appointment_staff_notification'] = 'Cita de Psicología: aviso al equipo (Talento Humano / Bienestar Estudiantil)';
$string['messageprovider:wellness_appointment_confirmed'] = 'Cita de Psicología: confirmada / modificada';
$string['messageprovider:wellness_appointment_cancelled'] = 'Cita de Psicología: cancelada';

$string['msg:wellness_appointment_received:subject'] = 'Recibimos tu solicitud de cita de Psicología';
$string['msg:wellness_appointment_received:body'] = 'Hola {$a->studentname},<br><br>Recibimos tu solicitud de cita con el equipo de Psicología.<br><strong>Fecha y hora:</strong> {$a->date} a las {$a->time}<br><strong>Modalidad:</strong> {$a->modality}<br><strong>Duración estimada:</strong> {$a->duration} minutos<br><strong>Motivo:</strong> {$a->reason}<br><br>Te enviaremos una confirmación en cuanto el equipo valide la disponibilidad.';

$string['msg:wellness_appointment_staff_notification:subject'] = 'Nueva solicitud de cita de Psicología';
$string['msg:wellness_appointment_staff_notification:body'] = 'El estudiante <strong>{$a->studentname}</strong> solicitó una cita de Psicología.<br><br><strong>Fecha y hora:</strong> {$a->date} a las {$a->time}<br><strong>Modalidad:</strong> {$a->modality}<br><strong>Duración estimada:</strong> {$a->duration} minutos<br><strong>Motivo:</strong> {$a->reason}<br><br>Gestiona la cita desde el panel de Psicología.';

$string['msg:wellness_appointment_confirmed:subject'] = 'Tu cita de Psicología fue {$a->newstatus}';
$string['msg:wellness_appointment_confirmed:body'] = 'Hola {$a->studentname},<br><br>Tu cita de Psicología fue <strong>{$a->newstatus}</strong>.<br><strong>Fecha y hora:</strong> {$a->date} a las {$a->time}<br><strong>Modalidad:</strong> {$a->modality}<br><strong>Duración estimada:</strong> {$a->duration} minutos<br><br>Estado anterior: {$a->oldstatus}. Si necesitas modificar o cancelar, escríbenos.';

$string['msg:wellness_appointment_cancelled:subject'] = 'Tu cita de Psicología fue cancelada';
$string['msg:wellness_appointment_cancelled:body'] = 'Hola {$a->studentname},<br><br>Tu cita de Psicología programada para el {$a->date} a las {$a->time} fue cancelada.<br><strong>Motivo:</strong> {$a->cancelreason}<br><br>Si necesitas reprogramar, vuelve a solicitarla desde la sección de Psicología en tu portal de estudiante.';

$string['wellness:staff:panel_title'] = 'Personal de Bienestar';
$string['wellness:staff:role_label'] = 'Rol';
$string['wellness:staff:user_label'] = 'Usuario Moodle';
$string['wellness:staff:email_label'] = 'Email destino';
$string['wellness:staff:override_help'] = 'Si se define, las notificaciones salen a esta dirección (por ejemplo una bandeja genérica del área). Si se deja vacío, se usa el email del usuario Moodle.';
$string['wellness:staff:notify_request'] = 'Notificar solicitudes nuevas';
$string['wellness:staff:notify_change'] = 'Notificar cambios de estado';
$string['wellness:staff:history_title'] = 'Historial de cambios';

// ── Wellness carnet digital (RF-07, RF-09.4) ─────────────────────────────
$string['wellness_carnet_user_invalid'] = 'El usuario no existe o fue eliminado.';
$string['wellness_carnet_egresado'] = 'No se puede emitir un carnet a un estudiante egresado.';

$string['wellness:lxp:carnet_title'] = 'Mi carnet digital';
$string['wellness:lxp:carnet_subtitle'] = 'Credencial oficial emitida por el Instituto Superior de Ingeniería. El código QR puede ser escaneado por cualquier persona para verificar su vigencia.';
$string['wellness:lxp:carnet_status_activo'] = 'Activo';
$string['wellness:lxp:carnet_status_vencido'] = 'Vencido';
$string['wellness:lxp:carnet_status_suspendido'] = 'Suspendido';
$string['wellness:lxp:carnet_status_egresado'] = 'Egresado';
$string['wellness:lxp:carnet_field_name'] = 'Nombre';
$string['wellness:lxp:carnet_field_document'] = 'Identificación';
$string['wellness:lxp:carnet_field_program'] = 'Programa académico';
$string['wellness:lxp:carnet_field_admission'] = 'Fecha de ingreso';
$string['wellness:lxp:carnet_field_valid_from'] = 'Vigente desde';
$string['wellness:lxp:carnet_field_valid_until'] = 'Válido hasta';
$string['wellness:lxp:carnet_qr_help'] = 'Pídele a alguien que escanee este código para validar tu carnet. Solo se muestra tu nombre y carrera al verificador.';
$string['wellness:lxp:carnet_no_photo'] = 'Sin foto cargada — se usa tu foto de perfil de Moodle.';

$string['carnet:verify:title'] = '{$a} — Verificador de carnet';
$string['carnet:verify:brand'] = 'Instituto Superior de Ingeniería';
$string['carnet:verify:plan'] = 'Programa';
$string['carnet:verify:valid_until'] = 'Válido hasta';
$string['carnet:verify:was_valid_until'] = 'Venció el';
$string['carnet:verify:result:active'] = 'Carnet vigente';
$string['carnet:verify:result:expired'] = 'Carnet vencido';
$string['carnet:verify:result:suspended'] = 'Carnet suspendido';
$string['carnet:verify:result:egresado'] = 'Estudiante egresado';
$string['carnet:verify:result:invalid'] = 'Carnet inválido';
$string['carnet:verify:invalid_title'] = 'No se pudo verificar';
$string['carnet:verify:invalid_help'] = 'Verifica que el código QR esté completo y que el carnet no haya sido revocado.';
$string['carnet:verify:footer'] = 'Verificador público de {$a} · no se almacena información personal.';
$string['wellness:lxp:dynamic_form_updated'] = 'Tus respuestas han sido actualizadas.';

// ── Teacher evaluation (RF-08) ──────────────────────────────────────────────
$string['eval:popup_title'] = 'Evalúa la clase';
$string['eval:popup_subtitle'] = 'Por favor evalúa la clase {$a->coursename} impartida por {$a->teacher} el {$a->classdate}.';
$string['eval:stars_label'] = 'Calificación';
$string['eval:stars_help'] = 'Selecciona de 1 a 5 estrellas.';
$string['eval:comment_label'] = 'Comentario (opcional)';
$string['eval:comment_help'] = 'Máximo {$a} caracteres.';
$string['eval:submit'] = 'Enviar evaluación';
$string['eval:skip'] = 'Saltar';
$string['eval:thanks'] = '¡Gracias por tu evaluación!';
$string['eval:already_done'] = 'Ya evaluaste esta clase.';
$string['eval:skipped'] = 'Entendido. Te recordaremos la próxima vez.';
$string['eval:must_pick_stars'] = 'Selecciona al menos una estrella antes de enviar.';

// Bienestar: subida de imagenes de portada (RF-01/02/06).
$string['wellness_image_kind_invalid'] = 'Tipo de portada no valido.';
$string['wellness_image_item_invalid'] = 'El registro destino no existe; guarda primero y vuelve a subir la portada.';
$string['wellness_image_format_invalid'] = 'Formato no valido. Usa JPG, PNG o WebP.';
$string['wellness_image_too_big'] = 'La imagen supera el maximo de 3 MB.';
$string['wellness_image_too_small'] = 'La imagen es demasiado pequena ({$a->w}x{$a->h} px). El minimo es {$a->minw}x{$a->minh} px.';

$string['wellness_slot_has_appointments'] = 'No se puede eliminar: el horario tiene {$a} cita(s) futura(s) reservada(s). Desactivalo para dejar de ofrecerlo sin afectar esas citas.';

// Capability names shown by Moodle in the roles UI and in permission error
// messages. Without these, required_capability_exception renders the raw
// identifier ([[grupomakro_core:view_academic_panel]]) and emits an
// "Invalid get_string() identifier" debugging warning on screen.
$string['grupomakro_core:annul_movement'] = 'Anular un movimiento académico registrado';
$string['grupomakro_core:bulk_attendance_actions'] = 'Ejecutar acciones masivas de asistencia';
$string['grupomakro_core:bulk_enroll'] = 'Matricular masivamente a un plan de estudios';
$string['grupomakro_core:create_extemporaneous_revalidations'] = 'Crear reválidas fuera de la ventana temporal';
$string['grupomakro_core:editsupportteacher'] = 'Editar el docente de apoyo de una clase';
$string['grupomakro_core:enrol_from_failed_subjects_report'] = 'Matricular desde el informe de asignaturas reprobadas';
$string['grupomakro_core:export_students'] = 'Exportar datos de estudiantes';
$string['grupomakro_core:import_users'] = 'Importar usuarios';
$string['grupomakro_core:manage_academic_calendar'] = 'Gestionar el calendario académico';
$string['grupomakro_core:manage_academic_planning'] = 'Gestionar la planificación académica';
$string['grupomakro_core:manage_courses'] = 'Gestionar cursos';
$string['grupomakro_core:manage_debug'] = 'Acceder a las páginas de depuración y diagnóstico';
$string['grupomakro_core:manage_financial_config'] = 'Gestionar la configuración financiera';
$string['grupomakro_core:manage_financial_webhooks'] = 'Gestionar los webhooks financieros';
$string['grupomakro_core:manage_institutional_contracts'] = 'Gestionar contratos institucionales';
$string['grupomakro_core:manage_institutions'] = 'Gestionar instituciones';
$string['grupomakro_core:manage_meetings'] = 'Gestionar sesiones virtuales';
$string['grupomakro_core:manage_modules'] = 'Gestionar módulos independientes';
$string['grupomakro_core:manage_orders'] = 'Gestionar órdenes';
$string['grupomakro_core:manage_psychology_appointments'] = 'Gestionar la agenda psicológica';
$string['grupomakro_core:manage_schedules'] = 'Gestionar horarios';
$string['grupomakro_core:manage_student_timeline'] = 'Gestionar la línea de tiempo del estudiante';
$string['grupomakro_core:manage_teacher_availability'] = 'Gestionar la disponibilidad docente';
$string['grupomakro_core:manage_teachers'] = 'Gestionar docentes';
$string['grupomakro_core:manage_users'] = 'Gestionar usuarios';
$string['grupomakro_core:manage_wellness'] = 'Gestionar el módulo de bienestar';
$string['grupomakro_core:manageacademicstatus'] = 'Gestionar el estado académico del estudiante';
$string['grupomakro_core:manageannouncements'] = 'Gestionar anuncios';
$string['grupomakro_core:managediplomas'] = 'Gestionar diplomas y plantillas';
$string['grupomakro_core:verifydiplomas'] = 'Verificar diplomas';
$string['grupomakro_core:view_academic_demand_gaps'] = 'Ver brechas de demanda académica';
$string['grupomakro_core:view_academic_panel'] = 'Ver el panel académico';
$string['grupomakro_core:view_active_students_by_class'] = 'Ver estudiantes activos por clase';
$string['grupomakro_core:view_attendance_pdf'] = 'Ver el informe de asistencia en PDF';
$string['grupomakro_core:view_classmanagement'] = 'Ver la gestión de clases';
$string['grupomakro_core:view_credit_report'] = 'Ver el informe de créditos';
$string['grupomakro_core:view_failed_subjects_report'] = 'Ver el informe de asignaturas reprobadas';
$string['grupomakro_core:view_financial_health'] = 'Ver la salud financiera';
$string['grupomakro_core:view_student_financial_status'] = 'Ver el estado financiero de cada estudiante';
$string['grupomakro_core:process_wdr_formal'] = 'Ejecutar el retiro formal (etapa final RET-01)';
$string['wdr_flow_error'] = '{$a}';
$string['grupomakro_core:view_financial_planning'] = 'Ver el análisis financiero docente';
$string['grupomakro_core:view_grade_report'] = 'Ver el informe de calificaciones';
$string['grupomakro_core:view_log'] = 'Ver el registro del sistema';
$string['grupomakro_core:view_movement_audit'] = 'Ver la auditoría de movimientos académicos';
$string['grupomakro_core:view_overlap_analytics'] = 'Ver la analítica de solapamientos';
$string['grupomakro_core:view_revalidations_dashboard'] = 'Ver el panel de reválidas';
$string['grupomakro_core:view_student_population'] = 'Ver la población estudiantil';
$string['grupomakro_core:view_student_timeline'] = 'Ver la línea de tiempo del estudiante';
$string['grupomakro_core:view_wellness'] = 'Ver el módulo de bienestar';
$string['grupomakro_core:viewannouncements'] = 'Ver anuncios';
$string['grupomakro_core:viewdiplomas'] = 'Ver diplomas';
$string['grupomakro_core:manage_homologations'] = 'Gestionar homologaciones';

// ── RET-01: Solicitud de Retiro del Programa (20261001080) ──────────────────
$string['grupomakro_core:create_wdr_request'] = 'Crear solicitud de retiro del programa (RET-01)';
$string['grupomakro_core:view_wdr_requests'] = 'Ver la bandeja administrativa de solicitudes de retiro (RET-01)';
$string['grupomakro_core:manage_wdr_requests'] = 'Gestionar la bandeja administrativa de solicitudes de retiro (RET-01)';
$string['retirement_request_prefix'] = 'Prefijo del correlativo RET-01';
$string['retirement_request_prefix_desc'] = 'Prefijo que aparece en el PDF arriba a la derecha y en la base de datos, antes del año y el correlativo (ej. "RET"). Los correlativos ya emitidos guardan su propio prefijo en gmk_wdr_seq.prefix por año, así que cambiar este valor solo afecta los nuevos.';
$string['retirement_request_pad_length'] = 'Ceros a la izquierda del correlativo';
$string['retirement_request_pad_length_desc'] = 'Cantidad de dígitos del correlativo: 4 = "0001", 5 = "00001". Mínimo 1, recomendado 4.';
$string['retirement_template_version'] = 'Versión del formato RET-01';
$string['retirement_template_version_desc'] = 'Etiqueta de versión que aparece debajo del identificador en el PDF (ej. "2026.3").';
$string['retirement_block_when_has_balance'] = 'Bloquear Procesar cuando hay deuda pendiente';
$string['retirement_block_when_has_balance_desc'] = 'Si está activo (recomendado), el botón Procesar de la bandeja administrativa se niega a invocar el retiro en Odoo mientras el estudiante tenga saldo pendiente (facturas posted y payment_state not_paid/partial). El admin puede forzar el cierre con justificación firmada. Desactívalo solo para limpiezas masivas donde ya sepas que los saldos son cero.';
$string['wdr_title'] = 'Solicitud de Retiro del Programa';
$string['wdr_menu_title'] = 'Gestiones Administrativas';
$string['wdr_submenu_cartas'] = 'Solicitudes de Cartas';
$string['wdr_submenu_retiros'] = 'Solicitudes de Retiro';
$string['invalidwdrstatus'] = 'Esta solicitud no se puede procesar en su estado actual (estado: {$a}). Solo se procesan solicitudes recibidas por la Dirección Académica o la Dirección Administrativa.';
$string['wdr_missing_document_number'] = 'El estudiante no tiene un número de documento registrado. Sincronízalo desde Odoo antes de procesar el retiro.';
$string['wdr_balance_check_failed'] = 'No se pudo consultar el saldo pendiente en Odoo: {$a}. Verifica el proxy y la conectividad.';
$string['wdr_pending_balance'] = 'El estudiante tiene saldo pendiente en Odoo. Para procesar el retiro debes marcar "Forzar con justificación" e indicar el motivo (mínimo 10 caracteres). Detalle: {$a}';
$string['wdr_force_reason_required'] = 'Cuando fuerzas un retiro con saldo pendiente, la justificación es obligatoria y debe tener al menos 10 caracteres.';
$string['wdr_process_failed'] = 'El proxy rechazó el procesamiento del retiro (error={$a}). Verifica el detalle en el log.';
$string['wdr_submenu_retiro'] = 'Solicitud de Retiro';
$string['wdr_step_notice'] = 'Aviso importante';
$string['wdr_step_notice_text'] = 'Esta solicitud es un paso formal para el retiro del programa. Lea los puntos siguientes antes de continuar: el retiro surte efecto solo cuando Dirección Académica y Dirección Administrativa registran la firma y el sello de recibido, y el ISI no realiza devoluciones de dinero por matrícula ni por mensualidades, salvo las opciones señaladas en la sección 3 del formulario.';
$string['wdr_step_personal'] = 'Datos del estudiante';
$string['wdr_step_reason'] = 'Motivo del retiro';
$string['wdr_step_payment'] = 'Opción sobre los pagos realizados';
$string['wdr_step_declaration'] = 'Declaración del estudiante';
$string['wdr_step_confirm'] = 'Confirmación';
$string['wdr_reason_economic'] = 'A. Económico';
$string['wdr_reason_laboral'] = 'B. Laboral';
$string['wdr_reason_personal'] = 'C. Personal / familiar';
$string['wdr_reason_health'] = 'D. Salud';
$string['wdr_reason_residence'] = 'E. Cambio de residencia';
$string['wdr_reason_other'] = 'F. Otro';
$string['wdr_reason_detail_label'] = 'Detalle / observación';
$string['wdr_reason_other_detail_label'] = 'Especifique el motivo';
$string['wdr_payment_change'] = 'Cambio a otra carrera del ISI';
$string['wdr_payment_transfer'] = 'Transferencia de derechos';
$string['wdr_payment_none'] = 'No aplica / no me acojo';
$string['wdr_payment_change_detail'] = 'Carrera de destino';
$string['wdr_payment_transfer_detail'] = 'Cédula del tercero';
$string['wdr_observations_label'] = 'Observaciones (opcional)';
$string['wdr_no_refund_warning'] = 'El ISI no realiza devoluciones de dinero por matrícula ni por mensualidades. Si pagó el cuatrimestre completo o la carrera completa, el siguiente período se factura salvo que opte por una de las alternativas anteriores.';
$string['wdr_deadline_warning'] = 'Esta solicitud solo surte efecto cuando se recibe al menos 30 días calendario antes del inicio oficial del siguiente período (Cláusula Sexta del Contrato). De lo contrario, el ISI facturará el siguiente período. Un aviso verbal, por teléfono, WhatsApp o correo electrónico no sustituye este formulario.';
$string['wdr_irreversible_warning'] = 'Al retirarme pierdo la calidad de estudiante y los derechos académicos asociados. Esta decisión puede revertirse solo mediante un nuevo proceso de matrícula.';
$string['wdr_30day_attention_warning'] = 'El estudiante debe conservar su copia firmada. Sin las dos firmas de recibido (Dirección Académica y Dirección Administrativa) este documento no tiene validez.';
$string['wdr_signed_warning'] = 'La información de este formulario es verdadera. Cualquier inconsistencia podrá ser revisada por la Dirección Académica.';
$string['wdr_form_version'] = 'Versión del formato';
$string['wdr_form_version_label'] = 'Versión institucional';
$string['wdr_created_ok'] = 'Solicitud {$a} creada. Descargue el PDF y preséntelo en Dirección Académica.';
$string['wdr_create_error'] = 'No pudimos crear la solicitud. Inténtelo nuevamente o contacte a la Dirección Académica.';
$string['wdr_download_btn'] = 'Descargar RET-01';
$string['wdr_download_error'] = 'No pudimos generar el PDF. Reintente o contacte a la Dirección Académica.';
$string['wdr_my_requests'] = 'Mis solicitudes de retiro';
$string['wdr_no_requests'] = 'Aún no ha generado solicitudes de retiro.';
$string['wdr_status_solicitada'] = 'Solicitada';
$string['wdr_status_pendiente_firma_presencial'] = 'Pendiente de firma presencial';
$string['wdr_status_firmada_digital'] = 'Firmada digitalmente';
$string['wdr_status_recibida_direccion_academica'] = 'Recibida por Dir. Académica';
$string['wdr_status_recibida_direccion_administrativa'] = 'Recibida por Dir. Administrativa';
$string['wdr_status_procesada'] = 'Procesada';
$string['wdr_status_rechazada'] = 'Rechazada';
$string['wdr_status_cancelada'] = 'Cancelada';
$string['wdr_bandeja_title'] = 'Bandeja administrativa de solicitudes de retiro (RET-01)';
$string['wdr_bandeja_subtitle'] = 'Director Académico · Secretaría Académica · Director General';
$string['wdr_bandeja_filter_status'] = 'Estado';
$string['wdr_bandeja_filter_search'] = 'Buscar (solicitud, nombre, cédula)';
$string['wdr_bandeja_filter_from'] = 'Desde';
$string['wdr_bandeja_filter_to'] = 'Hasta';
$string['wdr_bandeja_action_record_da'] = 'Registrar recibido Dir. Académica';
$string['wdr_bandeja_action_record_admin'] = 'Registrar recibido Dir. Administrativa';
$string['wdr_bandeja_action_upload'] = 'Subir PDF firmado';
$string['wdr_bandeja_action_view_scanned'] = 'Ver copia firmada';
$string['wdr_bandeja_action_reject'] = 'Rechazar';
$string['wdr_bandeja_action_process'] = 'Marcar procesada';
$string['wdr_bandeja_action_download_pdf'] = 'Descargar RET-01';
$string['wdr_bandeja_reject_reason'] = 'Motivo del rechazo';
$string['wdr_bandeja_upload_help'] = 'PDF firmado, máx. 12 MB. Solo se acepta un archivo por solicitud.';
$string['wdr_bandeja_uploaded_ok'] = 'Copia firmada archivada correctamente.';
$string['wdr_bandeja_status_updated_ok'] = 'Estado actualizado.';
$string['wdr_decl_1'] = 'Entiendo que este retiro es formal y que solo surte efecto cuando se recibe firmado con el sello y la fecha de recibido de Dirección Académica y Dirección Administrativa.';
$string['wdr_decl_2'] = 'Entiendo que esta solicitud debe ser recibida al menos 30 días calendario antes del inicio oficial del siguiente período, y que de lo contrario el ISI facturará el siguiente período (Cláusula Sexta del Contrato).';
$string['wdr_decl_3'] = 'Me comprometo a cancelar cualquier saldo pendiente a la fecha de la solicitud, incluidos los recargos por mora aplicados (10% después de 3 días de la fecha de corte).';
$string['wdr_decl_4'] = 'Entiendo que al retirarme pierdo la calidad de estudiante y que el ISI no devuelve dinero por matrícula ni por mensualidades, salvo las opciones indicadas en la sección 3 del formulario.';
$string['wdr_decl_5'] = 'Declaro que la información de este formulario es verdadera.';

// Geofencing del QR de asistencia.
$string['attendance_qr_restrict_to_institute'] = 'Restringir el QR de asistencia al per\u00edmetro del instituto';
$string['attendance_qr_restrict_to_institute_desc'] = 'Si est\u00e1 activo, el QR solo es v\u00e1lido si el REMOTE_ADDR del estudiante est\u00e1 dentro de la allowlist est\u00e1tica o del registro din\u00e1mico de IPs del instituto. Default OFF para no romper nada hasta que TI configure las IPs.';
$string['attendance_qr_ip_allowlist'] = 'Allowlist est\u00e1tica de IPs/CIDRs del instituto';
$string['attendance_qr_ip_allowlist_desc'] = 'Lista separada por comas o saltos de l\u00ednea. Ejemplos: 200.34.224.173, 192.168.1.0/24, 2001:db8::/32. Si est\u00e1 vac\u00eda la capa est\u00e1tica no restringe; solo aplica la capa din\u00e1mica.';
$string['attendance_qr_dynamic_ip_ttl_hours'] = 'TTL de la capa din\u00e1mica (horas)';
$string['attendance_qr_dynamic_ip_ttl_hours_desc'] = 'Horas que vive cada IP registrada din\u00e1micamente (bot\u00f3n del docente, script on-site, recordatorio diario). Default 48.';
$string['attendance_qr_admin_email'] = 'Email del admin para el recordatorio diario';
$string['attendance_qr_admin_email_desc'] = 'A esta direcci\u00f3n llega cada d\u00eda el link one-time para registrar la IP actual del instituto.';
$string['attendance_qr_institute_token'] = 'Token del endpoint register_institute_ip.php';
$string['attendance_qr_institute_token_desc'] = 'Token compartido que el script on-site y el link del email env\u00edan por header X-Institute-Token o ?token=. Se genera autom\u00e1ticamente la primera vez; rotar manualmente para revocar el anterior.';
$string['attendance_qr_reminder_time'] = 'Hora del recordatorio diario (TZ Panam\u00e1)';
$string['attendance_qr_reminder_time_desc'] = 'Formato HH:MM (24h). El cron corre cada 30 min y solo env\u00eda dentro de la hora exacta. Default 06:00.';
$string['task:send_institute_ip_reminder'] = 'Recordatorio diario de la IP del instituto (geofencing QR)';
$string['msg:institute_ip_reminder:subject'] = 'Registro de IP del instituto - ISI';
$string['msg:institute_ip_reminder:body'] = 'Hola,

Para que el QR de asistencia siga funcionando, abr\u00ed este enlace desde un dispositivo conectado a la red del ISI y deja que registre la IP p\u00fablica actual del instituto. Queda activa {$a->ttl} horas.

{$a->url}

Si no tienes acceso a la red del instituto ahora, avisale a TI para que use el bot\u00f3n del teacher_dashboard o el script on-site.
';

// Mensajeria estudiante-docente (20261001107).
$string['messageprovider:class_message'] = 'Mensaje nuevo de un estudiante o docente en una clase';
$string['msg_notification_subject'] = 'Nuevo mensaje de {$a->sender} — {$a->classname}';
$string['msg_notification_body'] = '{$a->sender} te escribió en {$a->classname}:

{$a->excerpt}

Responde aquí: {$a->url}';
$string['msg_notification_small'] = 'Nuevo mensaje de {$a->sender}';
$string['msg_err_notfound'] = 'La conversación no existe.';
$string['msg_err_noaccess'] = 'No tienes acceso a esta conversación.';
$string['msg_err_readonly'] = 'Esta conversación es de solo lectura porque la clase ya cerró.';
$string['msg_err_empty'] = 'El mensaje está vacío.';
$string['msg_err_toolong'] = 'El mensaje supera el máximo de {$a} caracteres.';
$string['msg_err_ratelimit'] = 'Enviaste demasiados mensajes en poco tiempo. Intenta de nuevo en unos minutos.';
$string['msg_err_noteacher'] = 'Esta clase no tiene docente asignado.';
$string['msg_err_notstudent'] = 'El usuario no es estudiante de esta clase.';

// Mesa de ayuda con tickets (20261001120).
$string['grupomakro_core:support_create'] = 'Abrir solicitudes en la mesa de ayuda';
$string['grupomakro_core:support_agent'] = 'Atender tickets de la mesa de ayuda';
$string['grupomakro_core:support_supervise'] = 'Supervisar todas las bandejas de la mesa de ayuda';
$string['grupomakro_core:support_viewconfidential'] = 'Ver tickets confidenciales de la mesa de ayuda';
$string['grupomakro_core:support_manage'] = 'Configurar la mesa de ayuda';
$string['grupomakro_core:support_assistant'] = 'Gestionar las sugerencias del asistente semanal de la mesa de ayuda';
$string['grupomakro_core:support_receive_escalations'] = 'Recibir escalamientos y el resumen diario de la mesa de ayuda';
$string['messageprovider:support_reply'] = 'Mesa de ayuda: respuesta del personal a tu solicitud';
$string['messageprovider:support_resolved'] = 'Mesa de ayuda: tu solicitud se marcó resuelta';
$string['messageprovider:support_new_ticket'] = 'Mesa de ayuda: ticket nuevo sin asignar';
$string['messageprovider:support_assigned'] = 'Mesa de ayuda: se te asignó un ticket';
$string['messageprovider:support_student_message'] = 'Mesa de ayuda: el estudiante escribió en un ticket';
$string['task_support_autoclose'] = 'Mesa de ayuda: cierre de tickets sin respuesta del estudiante';
$string['tkt_desk_title'] = 'Mesa de ayuda';
$string['tkt_settings_title'] = 'Configuración de la mesa de ayuda';
$string['tkt_err_noaccess'] = 'No tienes acceso a esta solicitud.';
$string['tkt_err_notfound'] = 'La solicitud no existe.';
$string['tkt_err_nostaff'] = 'No formas parte del personal de la mesa de ayuda.';
$string['tkt_err_badcategory'] = 'El tema elegido no está disponible.';
$string['tkt_err_empty'] = 'El mensaje está vacío.';
$string['tkt_err_toolong'] = 'El mensaje supera el máximo de {$a} caracteres.';
$string['tkt_err_maxopen'] = 'Ya tienes {$a} solicitudes abiertas. Espera a que se resuelva alguna antes de abrir otra.';
$string['tkt_err_maxdaily'] = 'Llegaste al máximo de {$a} solicitudes por día. Intenta mañana o escribe en una solicitud abierta.';
$string['tkt_err_ratelimit'] = 'Enviaste demasiados mensajes en poco tiempo. Intenta de nuevo en unos minutos.';
$string['tkt_err_closed'] = 'La solicitud está cerrada y no admite cambios.';
$string['tkt_err_badstatus'] = 'Esta acción no está disponible en el estado actual de la solicitud.';
$string['tkt_err_badtransition'] = 'Cambio de estado no permitido ({$a->from} → {$a->to}).';
$string['tkt_err_alreadyassigned'] = 'El ticket ya está asignado. Solo un supervisor puede tomarlo.';
$string['tkt_err_cannotassign'] = 'Solo un supervisor o el agente asignado puede reasignar el ticket.';
$string['tkt_err_badagent'] = 'Esa persona no puede atender este ticket.';
$string['tkt_err_noresponse'] = 'No se puede resolver ni cerrar un ticket sin al menos una respuesta del personal.';
$string['tkt_err_sequence'] = 'No se pudo generar el número de la solicitud. Intenta de nuevo.';
$string['tkt_notif_support_reply_subject'] = '{$a->number}: tienes una respuesta de {$a->area}';
$string['tkt_notif_support_reply_body'] = '{$a->area} respondió tu solicitud {$a->number}.

{$a->excerpt}

Ver la respuesta: {$a->url}';
$string['tkt_notif_support_resolved_subject'] = '{$a->number}: marcamos tu solicitud como resuelta';
$string['tkt_notif_support_resolved_body'] = 'Marcamos tu solicitud {$a->number} como resuelta. Cuéntanos si se resolvió tu caso: {$a->url}';
$string['tkt_notif_support_new_ticket_subject'] = 'Ticket sin asignar {$a->number} · {$a->category}';
$string['tkt_notif_support_new_ticket_body'] = 'Hay un ticket sin asignar en {$a->area} / {$a->category}: {$a->number} ({$a->student}).

{$a->excerpt}

Tomarlo: {$a->url}';
$string['tkt_notif_support_assigned_subject'] = 'Se te asignó {$a->number} · {$a->category}';
$string['tkt_notif_support_assigned_body'] = 'Se te asignó el ticket {$a->number} de {$a->student} ({$a->area} / {$a->category}).

{$a->excerpt}

Abrirlo: {$a->url}';
$string['tkt_notif_support_student_message_subject'] = '{$a->number}: mensaje nuevo de {$a->student}';
$string['tkt_notif_support_student_message_body'] = '{$a->student} escribió en el ticket {$a->number} ({$a->category}).

{$a->excerpt}

Abrirlo: {$a->url}';

// Mesa de ayuda, fase 2 (20261001121).
$string['messageprovider:support_sla_warning'] = 'Mesa de ayuda: un solicitante lleva 20 min esperando';
$string['messageprovider:support_sla_breach'] = 'Mesa de ayuda: ticket atrasado (supervisores)';
$string['messageprovider:support_escalation'] = 'Mesa de ayuda: ticket desatendido (gerencia)';
$string['messageprovider:support_noack'] = 'Mesa de ayuda: nadie acusó un ticket a tiempo';
$string['messageprovider:support_daily_digest'] = 'Mesa de ayuda: resumen diario';
$string['messageprovider:support_low_rating'] = 'Mesa de ayuda: calificación baja de la atención';
$string['messageprovider:support_live'] = 'Mesa de ayuda: avisos en pantalla (sin correo, para no repetir correos del mismo ticket)';
$string['task_support_escalate'] = 'Mesa de ayuda: escalamiento por tiempo de espera y falta de acuse';
$string['task_support_digest'] = 'Mesa de ayuda: resumen diario a gerencia y supervisores';
$string['tkt_my_title'] = 'Ayuda TI';
$string['tkt_err_nosnooze'] = 'Ya pospusiste este aviso {$a} veces: ábrelo o tómalo.';
$string['tkt_notif_support_sla_warning_subject'] = '{$a->number}: {$a->minutes} esperando respuesta';
$string['tkt_notif_support_sla_warning_body'] = 'El ticket {$a->number} ({$a->area} / {$a->category}, {$a->student}) lleva {$a->minutes} hábiles esperando una respuesta del personal. Responsable: {$a->agent}.

Abrirlo: {$a->url}';
$string['tkt_notif_support_sla_breach_subject'] = 'Atrasado ({$a->level}): {$a->number} · {$a->category}';
$string['tkt_notif_support_sla_breach_body'] = 'El ticket {$a->number} de {$a->area} / {$a->category} ({$a->student}) lleva {$a->minutes} hábiles sin respuesta del personal. Semáforo: {$a->level}. Responsable: {$a->agent}.

Revisarlo: {$a->url}';
$string['tkt_notif_support_escalation_subject'] = 'DESATENDIDO: {$a->number} · {$a->minutes} sin respuesta';
$string['tkt_notif_support_escalation_body'] = 'El ticket {$a->number} lleva {$a->minutes} hábiles sin respuesta del personal (semáforo {$a->level}).

Solicitante: {$a->student}
Área y tema: {$a->area} / {$a->category}
Responsable: {$a->agent}

Revisarlo: {$a->url}';
$string['tkt_notif_support_noack_subject'] = 'Sin acuse: {$a->number} · {$a->category}';
$string['tkt_notif_support_noack_body'] = 'Nadie abrió ni tomó el ticket {$a->number} ({$a->area} / {$a->category}, {$a->student}) en {$a->minutes} hábiles. Responsable: {$a->agent}. Te llega porque eres su respaldo o administrador.

Abrirlo: {$a->url}';
$string['tkt_notif_support_low_rating_subject'] = 'Calificación baja: {$a->number} ({$a->rating})';
$string['tkt_notif_support_low_rating_body'] = 'El solicitante calificó la atención del ticket {$a->number} ({$a->area} / {$a->category}, {$a->student}) con {$a->rating}. Atendió: {$a->agent}.

Revisar el caso: {$a->url}';
$string['grupomakro_core:support_reassign'] = 'Reasignar tickets de la mesa de ayuda (cualquier área, salvo confidenciales)';

// Mesa de ayuda: adjuntos (20261001124).
$string['tkt_err_attachtype'] = 'Ese tipo de archivo no se puede adjuntar. Tipos permitidos: {$a}.';
$string['tkt_err_attachcontent'] = 'El archivo {$a} no es lo que dice su extensión (o está dañado).';
$string['tkt_err_attachsize'] = '{$a->name} supera el máximo de {$a->max}.';
$string['tkt_err_attachempty'] = 'El archivo está vacío o no llegó.';
$string['tkt_err_attachcount'] = 'Puedes adjuntar como máximo {$a} archivos por mensaje.';
$string['tkt_err_attachdisabled'] = 'Los adjuntos están desactivados en la mesa de ayuda.';
$string['tkt_err_attachserver'] = 'El archivo supera el máximo que acepta el servidor ({$a}).';
$string['tkt_err_attachupload'] = 'No se pudo subir el archivo (código {$a}). Intenta de nuevo.';

// Mesa de ayuda: problemas comunes (20261001125).
$string['tkt_err_faq'] = 'Ese problema común ya no está disponible.';

// Dashboard administrativo "Mis pendientes" (20261001129).
$string['admindash_title'] = 'Mis pendientes';
$string['admindash_settings_title'] = 'Mis pendientes: configuración';
$string['grupomakro_core:view_admin_dashboard'] = 'Ver el dashboard administrativo (Mis pendientes)';
$string['grupomakro_core:view_admin_dashboard_team'] = 'Ver los pendientes de todo el equipo en el dashboard administrativo';
$string['grupomakro_core:dashboard_manage'] = 'Configurar el dashboard administrativo (ANS, horario, alertas e inicio)';
$string['grupomakro_core:dashboard_receive_escalations'] = 'Recibir las alertas críticas del dashboard administrativo';
$string['messageprovider:dashboard_sla_warning'] = 'Mis pendientes: pendiente por vencer';
$string['messageprovider:dashboard_sla_breach'] = 'Mis pendientes: pendiente vencido (responsable y supervisores)';
$string['messageprovider:dashboard_escalation'] = 'Mis pendientes: pendiente crítico (gerencia)';
$string['messageprovider:dashboard_daily_digest'] = 'Mis pendientes: resumen diario';
$string['task_dashboard_escalate'] = 'Mis pendientes: alertas de ANS';
$string['task_dashboard_digest'] = 'Mis pendientes: resumen diario';
$string['cachedef_admindash'] = 'Dashboard administrativo: tarjetas por usuario';
// Cartas: bandeja, plazos, alertas y vinculo con la mesa de ayuda (20261001130).
$string['letters_desk_title'] = 'Bandeja de cartas';
$string['task_letters_sla'] = 'Cartas: asignación, alertas de plazo, recordatorios y resumen diario';
$string['grupomakro_core:letters_viewmetrics'] = 'Ver métricas de cartas (pendientes y ANS)';
$string['messageprovider:letter_new_request'] = 'Cartas: nueva solicitud o carta asignada';
$string['messageprovider:letter_sla_alert'] = 'Cartas: alertas de plazo y resumen diario';
$string['messageprovider:letter_student_reminder'] = 'Cartas: recordatorios de pago y de retiro';
$string['letter_err_duplicate'] = 'Ya tienes esta carta en trámite (solicitud #{$a}). Puedes ver su estado o hablar de ella desde "Solicitudes de Cartas".';
$string['letter_err_noteam'] = 'La mesa de ayuda todavía no tiene el tema "Cartas y constancias".';
$string['letter_err_notmanager'] = 'Esa persona no gestiona cartas.';
$string['letter_err_cannotcancel'] = 'Esta solicitud ya se está gestionando y no se puede anular. Escríbenos desde "Hablar de esta carta".';
$string['letter_err_filetype'] = 'Solo se aceptan archivos PDF o Word (.pdf, .docx, .doc).';
$string['letter_err_filesize'] = 'El archivo está vacío o supera {$a} MB.';
$string['letter_err_action'] = 'Esa acción no aplica a esta solicitud en su estado actual ({$a}).';
$string['letter_err_reason'] = 'Escribe el motivo o el texto.';
$string['letter_err_odoo'] = 'Odoo no confirmó la copia del documento {$a}; se reintentará.';
$string['letter_payment_reminder_subject'] = 'Recordatorio: tu carta "{$a->lettername}" espera el pago';
$string['letter_payment_reminder_body'] = 'Tu solicitud de carta "{$a->lettername}" (#{$a->requestid}) está esperando el pago de ${$a->amount}. Si no se registra el pago, se anulará a los {$a->days} días de solicitada. Enlace de pago: {$a->paymentlink}';
$string['letter_pickup_reminder_subject'] = 'Recordatorio: tu carta "{$a->lettername}" está lista para retirar';
$string['letter_pickup_reminder_body'] = 'Tu carta "{$a->lettername}" (#{$a->requestid}) está lista para retirar. {$a->pickup}';
$string['letter_student_status_solicitada'] = 'Recibida';
$string['letter_student_status_pendiente_pago'] = 'Esperando tu pago';
$string['letter_student_status_pagada'] = 'Pago recibido';
$string['letter_student_status_pendiente_gestion'] = 'La está preparando Secretaría Académica';
$string['letter_student_status_generada_digital'] = 'Lista para descargar';
$string['letter_student_status_pendiente_recoleccion'] = 'Lista para retirar';
$string['letter_student_status_entregada'] = 'Entregada';
$string['letter_student_status_rechazada'] = 'Rechazada';
$string['letter_student_status_cancelada'] = 'Anulada';

// Seguimiento de inasistencias (20261001131).
$string['absence_cases_title'] = 'Seguimiento de inasistencias';
$string['grupomakro_core:manage_absence_cases'] = 'Gestionar los casos de seguimiento de inasistencias';
$string['grupomakro_core:supervise_absence_cases'] = 'Supervisar el seguimiento de inasistencias (indicadores)';
$string['event_absence_case_logged'] = 'Gestión registrada en un caso de inasistencia';
$string['grupomakro_core:academico_api'] = 'API ISI: registros académicos (v332)';
$string['grupomakro_core:aula_actuar_como'] = 'Aula v332: actuar como otro usuario (servicio de la API ISI)';
$string['grupomakro_core:aula_aprobar_modulos'] = 'Aula v332: aprobar o devolver módulos de contenido';
$string['grupomakro_core:mesa_actuar_como'] = 'Mesa de ayuda v332: actuar como otro usuario (servicio de la API ISI)';
$string['task_apply_homologation_rules'] = 'Homologar solas las asignaturas entre planes enlazados';
