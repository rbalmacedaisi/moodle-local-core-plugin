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

// Admin Menú Strings
$string['pluginname'] = 'Grupo Makro Core';
$string['plugin'] = 'Grupo Makro';
$string['admin_category_label'] = 'Academic Management';
$string['emailtemplates_settingspage'] = 'Email templates';
$string['class_management'] = 'Class Management';
$string['class_schedules'] = 'Class Schedules';
$string['availability_panel'] = 'Availability Panel';
$string['academic_calendar'] = 'Academic calendar';
$string['availability_calendar'] = 'Availability Calendar';
$string['schedules_panel'] = 'Schedules Panel';
$string['institution_management'] = 'Institution Management';
$string['academic_director_panel'] = 'Academic Panel';
$string['admin_teachers_management'] = 'Manage Teachers';
$string['teachers'] = 'Teachers';
$string['active_students_by_class_page'] = 'Active students by class';
$string['absence_dashboard'] = 'Absences and dropouts';

// Letter requests.
$string['grupomakro_core:manageletters'] = 'Manage letter catalog';
$string['grupomakro_core:managerequests'] = 'Manage letter requests';
$string['grupomakro_core:viewallletterrequests'] = 'View all letter requests';
$string['grupomakro_core:viewabsencedashboard'] = 'View absences dashboard';

$string['messageprovider:payment_link'] = 'Letter payment link notification';
$string['messageprovider:letter_generated'] = 'Letter generated notification';
$string['messageprovider:ready_for_pickup'] = 'Letter ready for pickup notification';
$string['messageprovider:status_changed'] = 'Letter request status changed notification';

$string['letters_catalog_title'] = 'Letter catalog';
$string['letters_catalog_list'] = 'Configured letters';
$string['letters_requests_title'] = 'Letter requests inbox';
$string['letters_manage_request'] = 'Manage request';
$string['letters_filter_status'] = 'Filter by status';
$string['letters_filter'] = 'Filter';
$string['letters_all'] = 'All';
$string['letters_actions'] = 'Actions';
$string['letters_col_id'] = 'ID';
$string['letters_col_created'] = 'Creation date';
$string['letters_manage'] = 'Manage';
$string['letters_generate_doc'] = 'Generate document';
$string['letters_doc_generated'] = 'Document generated successfully';
$string['letters_status_updated'] = 'Status updated successfully';
$string['letters_new_status'] = 'New status';
$string['letters_status_note'] = 'Management note';
$string['letters_update_status'] = 'Update status';
$string['letters_save'] = 'Save letter';
$string['letters_saved'] = 'Letter saved successfully';
$string['letters_deleted'] = 'Letter deleted successfully';
$string['letters_delete_request'] = 'Delete request';
$string['letters_delete_request_confirm'] = 'Do you want to permanently delete this letter request? This action cannot be undone.';
$string['letters_request_deleted'] = 'Request deleted permanently';
$string['letters_cancel_edit'] = 'Cancel edit';

$string['letters_field_code'] = 'Code';
$string['letters_field_name'] = 'Letter name';
$string['letters_field_warning'] = 'Student warning';
$string['letters_field_cost'] = 'Cost';
$string['letters_field_active'] = 'Active';
$string['letters_field_deliverymode'] = 'Delivery mode';
$string['letters_field_generationmode'] = 'Generation mode';
$string['letters_field_autostamp'] = 'Apply automatic stamp';
$string['letters_field_autosignature'] = 'Apply automatic signature';
$string['letters_field_stampimageurl'] = 'Stamp image URL/path';
$string['letters_field_signatureimageurl'] = 'Signature image URL/path';
$string['letters_field_odoo_product'] = 'Odoo product ID';
$string['letters_field_template'] = 'HTML template';
$string['letters_field_datasets'] = 'Enabled datasets';
$string['letters_delivery_digital'] = 'Digital';
$string['letters_delivery_fisica'] = 'Physical';
$string['letters_generation_auto'] = 'Automatic';
$string['letters_generation_manual'] = 'Manual';

$string['letter_status_solicitada'] = 'Requested';
$string['letter_status_pendiente_pago'] = 'Pending payment';
$string['letter_status_pagada'] = 'Paid';
$string['letter_status_generada_digital'] = 'Ready to download';
$string['letter_status_pendiente_gestion'] = 'In progress';
$string['letter_status_pendiente_recoleccion'] = 'Ready for pickup';
$string['letter_status_entregada'] = 'Delivered';
$string['letter_status_rechazada'] = 'Rejected';
$string['letter_status_cancelada'] = 'Cancelled';

$string['letter_type_not_found'] = 'Requested letter type was not found.';
$string['letter_invalid_transition'] = 'Invalid status transition: {$a}.';
$string['letter_document_not_found'] = 'Generated letter document was not found.';
$string['letter_documentnumber_required'] = 'Student document number is required for billing.';
$string['letter_invoice_error'] = 'Unable to create invoice for letter request: {$a}.';

$string['letter_payment_subject'] = 'Letter request pending payment: {$a}';
$string['letter_payment_body'] = 'Your letter request "{$a->lettername}" (request ID: {$a->requestid}) requires payment. Amount: {$a->amount}. Payment link: {$a->paymentlink}';
$string['letter_generated_subject'] = 'Letter generated: {$a}';
$string['letter_generated_body'] = 'Your letter "{$a->lettername}" (request ID: {$a->requestid}) has been generated and is available for download on the platform.';
$string['letter_pickup_subject'] = 'Letter ready for pickup: {$a}';
$string['letter_pickup_body'] = 'Your letter "{$a->lettername}" (request ID: {$a->requestid}) is ready for pickup at the institute facilities.';
$string['letter_status_subject'] = 'Letter request status updated: {$a}';
$string['letter_status_body'] = 'Your letter request "{$a->lettername}" (ID: {$a->requestid}) changed to status: {$a->status}.';
$string['letter_context_url_name'] = 'View letter request detail';
$string['letter_verify_page_title'] = 'Letter verification';
$string['letter_verify_page_heading'] = 'Public verification of generated letter';
$string['letter_verify_intro'] = 'Scan the QR code included in the letter or open the verification URL to validate authenticity.';
$string['letter_verify_missing_token'] = 'Verification token was not provided.';
$string['letter_verify_invalid'] = 'Invalid verification token. No generated letter matches this code.';
$string['letter_verify_valid'] = 'Valid document: this letter was generated by the institute.';
$string['letter_verify_field_requestid'] = 'Request ID';
$string['letter_verify_field_documentid'] = 'Document ID';
$string['letter_verify_field_letter'] = 'Letter type';
$string['letter_verify_field_student'] = 'Student';
$string['letter_verify_field_status'] = 'Current status';
$string['letter_verify_field_generated'] = 'Generated on';
$string['letter_verify_field_version'] = 'Document version';

// Capabilities.
$string['grupomakro_core:seeallorders'] = 'See all orders';

// Email template sent when a new student is registrered.
$string['emailtemplates_welcomemessage_student'] = 'Welcome message new student';
$string['emailtemplates_welcomemessage_student_desc'] = 'This is the template used to send the welcome message to new students. You can use the following placeholders: {firstname}, {lastname}, {username}, {email}, {sitename}, {siteurl}, {password}';
$string['emailtemplates_welcomemessage_student_default'] = 'Welcome {firstname} {lastname}!';

// Email template sent when a new caregiver is registrered.
$string['emailtemplates_welcomemessage_caregiver'] = 'Welcome message new student';
$string['emailtemplates_welcomemessage_caregiver_desc'] = 'This is the template used to send the welcome message to new caregivers. You can use the following placeholders: {firstname}, {lastname}, {username}, {email}, {sitename}, {siteurl}, {password}';
$string['emailtemplates_welcomemessage_caregiver_default'] = 'Welcome {firstname} {lastname}!';

// Subject of the email sent when a new user is registrered.
$string['emailtemplates_welcomemessage_subject'] = 'Welcome to Grupo Makro';

// Settings page: Financial settings.
$string['financial_settingspage'] = 'Financial Details';
$string['tuitionfee'] = 'Tuition Fee';
$string['tuitionfee_desc'] = 'This is the price of the tuition fee defined for all the users across the site.';
$string['tuitionfee_discount'] = 'Tuition Fee Discount';
$string['tuitionfee_discount_desc'] = 'This is the % of discount applied to the tuition fee defined for all the users across the site.';
$string['currency'] = 'Currency';
$string['currency_desc'] = 'This is the currency used across the site.';
$string['USD'] = 'USD - United States Dollar';
$string['EUR'] = 'EUR - Euro';
$string['COP'] = 'COP - Colombian Peso';
$string['MXN'] = 'MXN - Mexican Peso';
$string['PEN'] = 'PEN - Peruvian Sol';
$string['decsep'] = 'Decimal separator';
$string['thousandssep'] = 'Thousands separator';
$string['decsep_dot'] = 'Dot (.)';
$string['decsep_comma'] = 'Comma (,)';
$string['thousandssep_comma'] = 'Comma (,)';
$string['thousandssep_dot'] = 'Dot (.)';
$string['thousandssep_space'] = 'Space ( )';
$string['thousandssep_none'] = 'None';

// Orders page.
$string['orders'] = 'Orders';
$string['oid'] = 'Order ID';
$string['fullname'] = 'Full Name';
$string['itemtype'] = 'Item Type';
$string['itemname'] = 'Item Name';
$string['order_date'] = 'Order Date';
$string['order_status'] = 'Order Status';
$string['order_total'] = 'Order Total';
$string['order_dateupdated'] = 'Updated Date';

// Contract Management Page.
$string['contract_management'] = 'Contract management';
$string['cid'] = 'Contract';
$string['careers'] = 'Careers';
$string['user'] = 'User';
$string['state'] = 'State';
$string['payment_link'] = 'Payment link';
$string['options'] = 'Options';
$string['create_contract'] = 'Create Contract';
$string['generate'] = 'Generate';
$string['visualize'] = 'Visualize';
$string['modify'] = 'Modify';
$string['remove'] = 'Remove';
$string['download'] = 'Download';
$string['adviser'] = 'Adviser';
$string['msgconfirm'] = 'Are you sure to remove the final form of this contract and all related information?';
$string['titleconfirm'] = 'Contractonfirm deletion';
$string['search'] = 'Search';
$string['payment_link_message'] = 'A payment link has been generated for the order, the user associated with the contract will be notified.';
$string['approve_message'] = 'The contract has been approved, the user will be notified that they have a contract ready to sign.';
$string['fixes_message'] = 'The user associated with the contract will be notified about the corrections to be made.';

// Contract Creation Page.
$string['title_add_users'] = 'Manage Users';
$string['select_user'] = 'Select a user';
$string['periodicityPayments'] = 'Periodicity Payments';
$string['general_terms'] = 'General Terms';
$string['manage_careers'] = 'Manage Careers';
$string['select_careers'] = 'Select Careers';
$string['payment_type'] = 'Payment Type';
$string['select_payment_type'] = 'Select Payment type';


$string['select'] = 'Select';
$string['credit_terms'] = 'Credit Terms';
$string['select_periodicity'] = 'Select the periodicity';
$string['number_quotas'] = 'Number of Quotas';
$string['payment_date'] = 'Payment date';
$string['need_co-signer'] = 'Do you need a co-signer?';
$string['cosigner_information'] = 'Co-signer Information';
$string['name_co_signer'] = 'Name of the co-signer';
$string['identification_number'] = 'Identification number';
$string['phone'] = 'Phone';
$string['workplace'] = 'Workplace';
$string['msgcreatecontract'] = 'A new contract has been created, the associated user will be notified and will be able to see the new contract in their dashboard.';
$string['upload_documents'] = 'Upload Documents';
$string['identification_document'] = 'Identification document';
$string['photo_profile_picture'] = 'Photo (profile picture)';
$string["bachelor's_diploma"] = "Bachelor's or expert's diploma";
$string["personal_reference_letter"] = 'Personal Reference Letter';
$string["medical_certificate"] = 'Medical certificate';
$string["diving_certificate"] = 'Diving Certificate';
$string["work_letter"] = 'Work Letter';
$string["select_date"] = 'Select a date';
$string["scheduled_installments"] = 'Scheduled Installments';
$string['step'] = 'Step';

// General settings page.
$string['general_settingspage'] = 'General Settings';
$string['inactiveafter_x_hours'] = 'Inactive after "X" number of hours';
$string['inactiveafter_x_hours_desc'] = '
<p>This is the number of hours after which a user is considered inactive.</p>
<p>For example, if you set this value to 24, then a user will be considered inactive if he/she has not logged in for 24 hours, and that user will be deleted.</p>
<p><strong>NOTE:</strong> This setting is used to keep the platform clean of users that are not really interested in taking any course or career in the system.</p>';

// Absence alert system (staged per-class notifications).
$string['enable_absence_alerts'] = 'Enable staged absence alert system';
$string['enable_absence_alerts_desc'] = 'Replaces the global auto-suspend (3 absences) with a staged system: 1 absence = info chip, 2 = warning popup, 3 = per-class block. The student goes globally inactive only when every cursando class is blocked.';
$string['enable_absence_blocking'] = 'Enable per-class absence blocking';
$string['enable_absence_blocking_desc'] = 'When on, students that reach the threshold are blocked from the affected class. Keep this off while deploying mid-period and turn it on at the start of the next academic period. While off, students only see the visual alerts (orange icon, warning popup) without losing access.';
$string['absence_block_threshold'] = 'Absence block threshold';
$string['absence_block_threshold_desc'] = 'Number of absences in a single class that triggers the block. Defaults to 3.';
$string['overdue_grace_days'] = 'Overdue grace days';
$string['overdue_grace_days_desc'] = 'Number of days after the due date before restricting LXP access. Invoices due on the current day are never counted as overdue. Defaults to 3. Must match days_overdue in the Odoo overdue cron.';
$string['absence_alert_planids'] = 'Learning plans that generate absence alerts';
$string['absence_alert_planids_desc'] = 'Select the learning plans from which absence alerts should be generated. If none are selected, alerts are generated for all plans (default behaviour). Excluded plans will not produce visual alerts, notifications, or cron recomputations for their classes.';

// LXP schedule selection (student self-enrolment).
$string['enable_student_schedule_selection'] = 'Allow students to pick schedules and enrol from the LXP';
$string['enable_student_schedule_selection_desc'] = 'Ships OFF: while enrolment is handled exclusively by the Academic Directorate, the "Schedule Selection" section does not appear in the student portal and the enrolment endpoint rejects any attempt, even when the web service is called directly. Turning it on lets students see planned subjects (classes not yet approved) again and self-enrol or join the queue.';
$string['schedule_selection_disabled'] = 'Self-enrolment from the student portal is disabled. Enrolment is handled by the Academic Directorate.';

$string['absence_info_subject'] = '{$a}: first absence recorded';
$string['absence_info_body'] = 'We recorded your first absence in the subject "{$a->coursename}". At the third absence you may lose access to the resources and tracking for this subject. If you have a justification, please visit the academic department to present it.';
$string['absence_warning_subject'] = '{$a}: second absence recorded';
$string['absence_warning_body'] = 'The subject "{$a->coursename}" has 2 absences. At the third absence you will lose access to the resources and tracking. If you have a justification for these absences, please visit the academic department to present it.';
$string['absence_block_subject'] = '{$a}: access restricted due to absences';
$string['absence_block_body'] = 'Your access to the subject "{$a->coursename}" is restricted because you reached the limit of 3 absences. Please visit the academic area to review your case if you have a justification.';
$string['absence_restricted_subject'] = 'Access restricted due to absences';
$string['absence_restricted_body'] = 'Your access to the platform is restricted because you reached the absence limit in all your current subjects ({$a}). While it lasts you cannot open your courses or register attendance. Please visit the academic area to review your absences; once a justification is recorded the restriction is lifted.';

$string['course_blocked_title'] = 'Access restricted to this subject';
$string['course_blocked_intro'] = 'Your access to the subject <strong>{$a}</strong> is restricted.';
$string['course_blocked_reason'] = 'Reason: you reached the limit of {$a} absences in this subject.';
$string['course_blocked_action'] = 'If you have a justification, please visit the academic area to review your case. Once reviewed and approved, your access will be restored.';
$string['course_blocked_back'] = 'Back to home';

$string['absence_unblock_class'] = 'Reactivate class';
$string['absence_unblock_class_confirm'] = 'Confirm the reactivation of this class for the student? This action lifts the absence block, records the audit trail, and where applicable reactivates the student globally.';
$string['absence_unblock_class_reason'] = 'Reactivation reason';
$string['absence_unblock_class_success'] = 'The class was reactivated successfully.';
$string['absence_unblock_class_noop'] = 'The class is not blocked, no changes were made.';
$string['absence_recompute_class'] = 'Recompute absences';
$string['absence_recompute_class_success'] = 'State recomputed: {$a->count} absences (level {$a->level}).';

// Attendance mark with support: tabs, file input and validation copy.
$string['absence_mark_support_title'] = 'Justify attendance';
$string['absence_mark_support_intro'] = 'Enter the justification and attach the support (photo or PDF) to register this attendance. <strong>Both fields are required.</strong>';
$string['absence_mark_support_label'] = 'Support (PDF, JPG or PNG · max. 10 MB)';
$string['absence_mark_support_help'] = 'Attach a photo of the justification or the scanned PDF. The file is stored alongside the attendance record.';
$string['absence_mark_support_required'] = 'The support file is required (PDF or image).';
$string['absence_mark_support_too_big'] = 'The file exceeds the 10 MB limit.';
$string['absence_mark_support_bad_type'] = 'File type not allowed. Only PDF, JPG or PNG.';
$string['absence_mark_support_bad_mime'] = 'The file contents do not match a valid PDF or image.';
$string['absence_mark_support_save_error'] = 'Could not save the support file. Please try again.';
$string['absence_sessions_tab_sessions'] = 'Sessions';
$string['absence_sessions_tab_history'] = 'Marks history';
$string['absence_history_empty'] = 'No marks with a justification or support for this student in this class yet.';
$string['absence_history_refresh'] = 'Refresh';
$string['absence_history_open_support'] = 'Open support';
$string['absence_history_no_support'] = 'No support attached';

$string['bulk_exempt_legacy_title'] = 'Exempt students with 3+ existing absences';
$string['bulk_exempt_legacy_desc'] = 'Marks as exempt from the new blocking system every student who already has 3 or more accumulated absences. Recommended when deploying mid-period so that only students who reach the threshold after the deploy are blocked. The action is reversible: the exemption list is cleared at the start of the next period.';
$string['bulk_exempt_legacy_confirm'] = 'Confirm the bulk exemption? This marks every student with 3 or more accumulated absences as NOT subject to the new blocking. Students will continue seeing the visual alerts (1 and 2 absences) normally. The operation is recorded in the audit log.';
$string['bulk_exempt_legacy_no_op'] = 'No students required exemption.';
$string['bulk_exempt_legacy_complete'] = 'Exempted {$a->users} students across {$a->classes} classes. The operation was recorded in the audit log.';

$string['clear_period_exemptions_title'] = 'Clear period exemptions';
$string['clear_period_exemptions_desc'] = 'Removes every exemption from the new absence blocking system. Run at the start of the next academic period so the rules apply from zero.';
$string['clear_period_exemptions_confirm'] = 'Confirm the cleanup? This will remove ALL exemptions from the new system. Students that still have 3+ absences will be blocked again by the next cron run.';
$string['clear_period_exemptions_complete'] = 'Removed {$a} exemptions.';

// Scheduled tasks.
$string['taskinactiveusers'] = 'Delete inactive users';
$string['taskcloseexpiredschedules'] = 'Close expired schedules';
$string['taskadvanceacademicprogress'] = 'Automatic term and sub-term progress';
$string['messageprovider:repeat_offer'] = 'Failed subject available to retake';
$string['tasknotifyrepeaters'] = 'Notify repeaters about approved classes';
$string['taskprocessperiodtransition'] = 'Process period transition';
$string['taskupdatefinancialstatus'] = 'Update financial status';
$string['error_class_closed_modification'] = 'This class is closed and cannot be modified.';
$string['error_reschedule_no_attendance_session'] = 'Could not find a matching attendance session for this BBB activity. {$a}';
$string['error_reschedule_no_bbb_activity'] = 'Could not find a matching BBB activity for this attendance session. {$a}';

// Edit contract page.
$string['editcontract'] = 'Edit Contract';
$string['defer'] = 'Defer';
$string['re_asign'] = 'Re asign';
$string['user'] = 'User';
$string['msndeferring'] = 'By deferring the contract, all related payments will be frozen and the contract inactive.';

$string['list_advisers'] = 'List of advisers';
$string['select_advisor'] = 'Select an advisor';
$string['reassign_contract'] = 'Reassign contract';
$string['cancel_contract'] = 'Cancel Contract';
$string['msncancel'] = "Are you sure you want to cancel the contract? <br>This action cannot be undone, both the financial information related to the contract and the student's status will change to inactive.";
$string['documents'] = 'Documents';
$string['approve'] = 'Approve';
$string['correct'] = 'Correct';
$string['fixes'] = 'Fixes';

// Institutions Management Page.
$string['institutionmanagement'] = 'Institution Management';
$string['edit'] = 'Edit';
$string['see'] = 'See';
$string['create_institution'] = 'Create Institution';
$string['update_institution'] = 'Update Institution';
$string['name_institution'] = 'Name of the Institution';
$string['delete_institution_title'] = 'Delete Institution Confirmation';
$string['delete_institution_message'] = 'Are you sure to permanently delete this institution and all related information?';

// Institutional Contracts Page.
$string['institutional_contracts'] = 'Institutional Contracts';
$string['contractnumber'] = 'Contract number';
$string['startdate'] = 'Start Date';
$string['enddate'] = 'End Date';
$string['budget'] = 'Budget';
$string['billing_condition'] = 'Billing condition';
$string['users'] = 'Users';
$string['contracts'] = 'Contracts';
$string['totalusers'] = 'Total Users';
$string['name'] = 'Name';
$string['email'] = 'Email';
$string['phone'] = 'Phone';
$string['courses'] = 'Courses';
$string['user'] = 'User';
$string['adduser'] = 'Add User';
$string['generateEnrolLink'] = 'Generate enrol Link';
$string['enrolLinkInfo'] = 'Enrol Link Information';
$string['enrolLinkExpirationDate'] = 'Expiration Date';
$string['enrolLinkUrl'] = 'Url';
$string['copyEnrolLink'] = 'Copy Url';
$string['viewActiveEnrolLinks'] = 'View Active Links';
$string['enrollUser'] = 'Enroll User';
$string['enrolLinkGeneration'] = 'Enrol Link Generation';
$string['userlist'] = 'User List';
$string['selectusers'] = 'Select user';
$string['select_courses'] = 'Select courses';
$string['select_course'] = 'Select course';
$string['actions'] = 'Actions';
$string['userinformation'] = 'User information';
$string['details'] = 'Details';
$string['profile'] = 'Profile';
$string['memessage'] = 'Memessage';
$string['selectcontract'] = 'Select a contract';
$string['bulkConfirmationMessage'] = 'Are you sure to upload the document and create the user contracts?';
$string['contractBulkConfirmTitle'] = 'Contract creation confirmation';
$string['bulkContractCreationReportTitle'] = 'Contract creation results';
$string['bulkUserIndex'] = 'CSV Index';
$string['bulkUserError'] = 'Error';
$string['apply_filter'] = 'Apply filter';
$string['remove_filter'] = 'Remove filter';
$string['active_users'] = 'Active users';
$string['active_students'] = 'Active students';
$string['active_courses'] = 'Active courses';
$string['my_active_classes'] = 'My active classes';
$string['pending_tasks'] = 'Pending tasks';
$string['next_session'] = 'Next session';
$string['no_groups'] = 'No groups assigned';

// Academic panel — financial breakdown cards.
$string['financial_up_to_date'] = 'Up to date (financial)';
$string['financial_in_arrears'] = 'In arrears';
$string['financial_pending'] = 'Pending / no contract';
$string['financial_breakdown_tooltip'] = 'Scholarships and special contracts count as "Up to date". "Pending" means the student has no row in gmk_financial_status or no contract in Odoo.';
$string['financial_refresh_indicator'] = 'Updating...';
$string['financial_indicator_offline'] = 'Indicator offline — retrying in {$a}s';

// Contract Enrol Page.
$string['contractenrol'] = 'Contract Enrol';
$string['contractenrollinkexpirated'] = 'This link has expired.';
$string['invalidtoken'] = 'Invalid Token.';
$string['enrol'] = 'Enrol';
$string['enrolUserNotFoundModalMessage'] = 'It seems the document provided is not registered, either create a new account or try again.';
$string['enrolCreateAccount'] = 'Create account';
$string['enrolTryAgain'] = 'Try again';
$string['enrolUserNotFound'] = 'User not found';
$string['enrolGeneralInformation'] = 'General information';
$string['enrolContractLabel'] = 'Contract: ';
$string['enrolCourseLabel'] = 'Course name: ';
$string['enrolUserDocumentLabel'] = 'Document Number';
$string['enrolUserFirstName'] = 'FirstName';
$string['enrolUserLastName'] = 'LastName';
$string['enrolUserEmail'] = 'Email';
$string['notassigned'] = 'Not assigned';

// Class Management Page.-------------------------------------------------------

//Class creation and edition labels and texts
$string['delete_class'] = 'Are you sure to permanently delete this class and all related information?';
$string['confirm_delete_class'] = 'Delete class confirmation';
$string['deleteselected'] = 'Delete selected';
$string['allclasses'] = 'All the classes';
$string['instructor'] = 'Instructor';
$string['class_management'] = 'Class Management';
$string['gridview'] = 'Grid view';
$string['listview'] = 'List view';
$string['noclasses'] = 'No classes available';
$string['create_class'] = 'Create Class';
$string['edit_class'] = 'Edit Class';
$string['class_general_data'] = 'General data';
$string['class_name'] = 'Class Name';
$string['class_type'] = 'Class Type';
$string['class_room'] = 'Classroom';
$string['class_learning_plan'] = 'Learning Plan';
$string['class_lective_period'] = 'Lective Period';
$string['class_period'] = 'Period';
$string['class_course'] = 'Course';
$string['class_date_time'] = 'Class schedule and days';
$string['class_start_time'] = 'Start Time';
$string['class_end_time'] = 'End Time';
$string['class_days'] = 'Class days';
$string['init_date'] = 'Start Date';
$string['end_date'] = 'End Date';
$string['class_available_instructors'] = 'Class available instructors';
$string['see_availability'] = 'See availability';
$string['support_teacher'] = 'Support teacher';
$string['support_teacher_help'] = 'Teacher with the same capabilities as the main instructor for this class (course editing, BBB moderator, attendance grading). Admin/director only.';
$string['select_no_support_teacher'] = 'No support teacher';
$string['support_teacher_invalid'] = 'The selected support teacher does not exist, is suspended, or has been deleted.';
$string['support_teacher_same_as_main'] = 'The support teacher cannot be the same as the main instructor.';

//Class creation and edition input placeholders

$string['class_name_placeholder'] = 'Enter a name';
$string['class_type_placeholder'] = 'Select Type';
$string['class_room_placeholder'] = 'Select Class Room';
$string['class_learningplan_placeholder'] = 'Select Learning Plan';
$string['class_lective_period_placeholder'] = 'Select Lective Period';
$string['class_period_placeholder'] = 'Select Period';
$string['class_course_placeholder'] = 'Select Course';

//Class activity reschedule labels and placeholders
$string['rescheduling_activity'] = 'Rescheduling activity of ';
$string['activity_new_date'] = 'New date';
$string['activity_start_time'] = 'Start Time';
$string['activity_end_time'] = 'End Time';
$string['reschedule'] = 'Reschedule';

//Class types labels
$string['classType_0'] = 'In site';
$string['classType_1'] = 'Virtual';
$string['classType_2'] = 'Mixed';


//------------------------------------------------------------------------------

// Schedules page.
$string['schedules'] = 'Schedules';
$string['availability'] = 'Availability';
$string['today'] = 'Today';
$string['add'] = 'Add';
$string['day'] = 'Day';
$string['week'] = 'Week';
$string['month'] = 'Month';
$string['instructors'] = 'Instructors';
$string['scheduledclasses'] = 'Scheduled classes';
$string['reschedule'] = 'Reschedule';
$string['desc_rescheduling'] = 'Describe the reason for rescheduling';
$string['available_hours'] = 'Available Hours';
$string['available'] = 'Available';
$string['delete_available'] = 'Are you sure you want to remove this availability?';
$string['delete_available_confirm'] = 'By clicking accept, all related data will be deleted.';
$string['add_availability'] = 'Add Availability.';
$string['days'] = 'Days';
$string['field_required'] = 'This field is required';
$string['add_schedule'] = 'Add Schedule';
$string['competences'] = 'Competences';
$string['causes_rescheduling'] = 'Causes of rescheduling';
$string['select_possible_date'] = 'Select possible date';
$string['new_class_time'] = 'New class time';
$string['activity'] = 'Activity';
$string['unable_complete_action'] = 'Unable to complete action. The range selected for editing has scheduled classes.';
$string['create'] = 'Create';

// Copy session labels
$string['copySession'] = 'Copy session';
$string['copySessionTitle'] = 'Copy session to other dates';
$string['copySessionHelp'] = 'Creates new sessions with the same parameters as the source session at the dates and times you specify.';
$string['sourceSession'] = 'Source session';
$string['targetDates'] = 'Target dates';
$string['targetDate'] = 'Date';
$string['targetInitTime'] = 'Start time';
$string['targetEndTime'] = 'End time';
$string['addDate'] = '+ Add another date';
$string['removeDate'] = 'Remove';
$string['verifyConflicts'] = 'Verify conflicts';
$string['forceCopy'] = 'Copy anyway';
$string['maxDatesReached'] = 'Maximum 20 dates per operation';
$string['copySuccess'] = 'Sessions copied successfully: {$a}';
$string['copySuccessTitle'] = 'Copy successful';
$string['copyConflictsTitle'] = 'Conflicts detected';
$string['copyNoConflicts'] = 'No conflicts. Ready to copy.';
$string['copyConfirmTitle'] = 'Confirm copy';

// Schedule Panel page.
$string['schedule_panel'] = 'Schedule Panel';
$string['scheduleapproval'] = 'Schedule approval';
$string['waitingusers'] = 'Waiting users';
$string['selection_schedules'] = 'Selection of Schedules';
$string['nodata'] = 'There is no data';
$string['approve_schedules'] = 'Approve Schedules';
$string['registered_users'] = 'Registered Users';
$string['waitinglist'] = 'Waiting list';
$string['approved'] = 'Approved';
$string['class_schedule'] = 'Class schedule';
$string['quotas_enabled'] = 'Quotas Enabled';
$string['approve_users'] = 'Approve Users';
$string['move_to'] = 'Move to:';
$string['current_location'] = 'Current location:';
$string['student'] = 'Student';
$string['message_approved'] = 'The user list for this class has been approved.';
$string['maximum_quota_message'] = 'The selected class exceeds the maximum quota allowed.';
$string['want_to_approve'] = 'Are you sure you want to approve it?';
$string['mminimum_quota_message'] = 'The selected class does not have the minimum number of students allowed.';
$string['write_reason'] = 'Write the reason';
$string['add_schedules'] = 'Add Schedules';
$string['deleteusersclass'] = 'The selected class has enrolled students.  Are you sure you want to delete the selected class?';
$string['deleteclassMessage'] = 'Are you sure you want to delete the selected class?';
$string['waitinglists'] = 'waitinglists';
$string['selectall'] = 'Select all';
$string['deleteusersmessage'] = 'Are you sure you want to delete the selected users?';
$string['class'] = 'Class';
$string['approval_message_title'] = 'Approval message';
$string['course'] = 'Course';
$string['no_users_message'] = 'It does not have the number of students allowed.';
$string['aproved_message_hinit'] = 'Message to justify schedule approval.';
$string['onhold'] = 'On hold';
$string['noschedule'] = 'No schedule';
$string['nouserswaitinglist'] = 'There are no Users on the Waiting List.';
$string['deletion_message'] = 'Deletion message';

//Message providers names
$string['messageprovider:send_reschedule_message'] = 'Send reschedule message';

//Reschedule Message Body.
$string['msg:send_reschedule_message:body'] = '
<h2>The teacher <strong>{$a->instructorFullName}</strong> has requested a rescheduling for the following reasons:</h2>
<q>{$a->causeNames}</q>
<h3>Class Information:</h3>
<ul>
    <li><strong>Name: </strong>{$a->name}</li>
    <li><strong>Schedule: </strong>{$a->originalDate} ({$a->originalHour})</li>
    <li><strong>Course: </strong>{$a->coreCourseName}</li>
    <li><strong>Type: </strong>{$a->typelabel}</li>
</ul>
<h3>Proposed schedule:</h3>
<ul>
    <li><strong>Day: </strong>{$a->proposedDate}</li>
    <li><strong>Hour: </strong>{$a->proposedHour}</li>
</ul>
<p>To reschedule the session click <a href="{a->rescheduleUrl}">here.</a></p>';

$string['msg:send_reschedule_message:subject'] = 'New reschedule request';
$string['msg:send_reschedule_message:contexturlname'] = 'Reschedule session';

// Copy session error messages
$string['error_invalid_dates_count'] = 'You must specify between 1 and {$a} dates.';
$string['error_too_many_dates'] = 'Maximum {$a} dates per operation.';
$string['error_invalid_time_range'] = 'Start time must be earlier than end time ({$a}).';
$string['error_invalid_date_format'] = 'Invalid date format ({$a}).';
$string['error_invalid_time_format'] = 'Invalid time format. Use HH:MM.';
$string['error_date_in_past'] = 'Date cannot be in the past ({$a}).';
$string['error_duplicate_sessions'] = 'A session already exists on: {$a}';
$string['error_class_not_found'] = 'Class not found.';
$string['error_invalid_source_session'] = 'The source session does not belong to this class.';
$string['error_invalid_parameters'] = 'Invalid parameters.';

// Delete session labels
$string['deleteSession'] = 'Delete session';
$string['deleteSessionTitle'] = 'Delete session permanently';
$string['deleteSessionConfirm'] = 'Are you sure you want to delete this session? This action cannot be undone.';
$string['deleteSessionHasBBB'] = 'The associated BigBlueButton room will also be deleted.';
$string['deleteSessionHasLogs'] = 'This session has {$a} attendance record(s). If you continue, they will also be deleted.';
$string['deleteSessionForceLabel'] = 'Yes, also delete attendance records';
$string['deleteSessionNoBBB'] = 'This session has no associated BigBlueButton room.';
$string['deleteSuccess'] = 'Session deleted successfully.';
$string['error_session_has_logs'] = 'Session has {$a} attendance record(s). Use force=1 to delete them.';

//Revalidation Message Body.
$string['msg:send_revalidation_message:body'] = '
<h2>The course<strong>{$a->courseName}</strong> can be revalidated.</h2>
<p>Click <a href={$a->payRevalidUrl}>here</a> to pay the revalid.</p>';
$string['msg:send_revalidation_message:subject'] = 'New pending revalid';
$string['msg:send_revalidation_message:contexturlname'] = 'Pay revalid';
$string['enter_name'] = 'Enter a name';

// Availability Panel Page.
$string['availability_bulk_load'] = 'Availability Bulk Load';
$string['start_time'] = 'Start time';
$string['end_time'] = 'End time';

// Academic Dashboard Page
$string['academic_panel'] = 'Dashboard';
$string['academic_record'] = 'Academic record';
$string['prerequisites'] = 'Prerequisites';
$string['hours'] = 'Hours';
$string['quarters'] = 'Quarters';
$string['courses'] = 'Courses';
$string['see_curriculum'] = 'See Curriculum';
$string['students_per_page'] = 'Students per Page';
$string['students_list'] = 'Students list';
$string['revalidation'] = 'Revalidation';
$string['there_no_data'] = 'There is no data';
$string['grades'] = 'Grades';
$string['pensum'] = 'Pensum';

//Academic Calendar Table.
$string['academiccalendar:academic_calendar_title'] = 'Academic Calendar';
$string['academiccalendar:upload_calendar_label'] = 'Upload Calendar';
$string['academiccalendar:calendar_table_title'] = 'Academic Periods';
$string['academiccalendar:upload_modal_title'] = 'Upload Excel file and update Calendar Periods?';
$string['academiccalendar:academic_calendar_breadcrumb:academic_panel'] = 'Academic Panel';
$string['academiccalendar:academic_calendar_breadcrumb:academic_calendar'] = 'Calendar';

$string['academiccalendar:academic_calendar_table:period_header'] = 'Periods';
$string['academiccalendar:academic_calendar_table:bimesters_header'] = 'Bimesters';
$string['academiccalendar:academic_calendar_table:period_init_header'] = 'Start';
$string['academiccalendar:academic_calendar_table:period_end_header'] = 'End';
$string['academiccalendar:academic_calendar_table:induction_header'] = 'Induction';
$string['academiccalendar:academic_calendar_table:final_exam_header'] = 'Final Exam';
$string['academiccalendar:academic_calendar_table:loadnotesandclosesubjects_header'] = 'Notes and closing of Subjects';
$string['academiccalendar:academic_calendar_table:delivoflistforrevalbyteach_header'] = 'Delivery of Teacher Revalidation Lists';
$string['academiccalendar:academic_calendar_table:notiftostudforrevalidations_header'] = 'Notification for Revalidations';
$string['academiccalendar:academic_calendar_table:deadlforpayofrevalidations_header'] = 'Revalidation Payment';
$string['academiccalendar:academic_calendar_table:revalidationprocess_header'] = 'Conducting Revalidations';
$string['academiccalendar:academic_calendar_table:registration_header'] = 'Registration';
$string['academiccalendar:academic_calendar_table:graduationdate_header'] = 'Graduation date';

$string['academiccalendar:academic_calendar_table:final_exam_cell'] = 'From {$a->examFrom} To {$a->examUntil}';
$string['academiccalendar:academic_calendar_table:registration_cell'] = 'From {$a->registrationFrom} To {$a->registrationUntil}';

//Utils

////Error
$string['nopermissiontoseeschedules'] = "The user don't have the required role to see the schedules.";

////Days
$string['monday'] = 'Monday';
$string['tuesday'] = 'Tuesday';
$string['wednesday'] = 'Wednesday';
$string['thursday'] = 'Thursday';
$string['friday'] = 'Friday';
$string['saturday'] = 'Saturday';
$string['sunday'] = 'Sunday';

////Button Labels
$string['accept'] = 'Accept';
$string['cancel'] = 'Cancel';
$string['continue'] = 'Continue';
$string['next'] = 'Next';
$string['save'] = 'Save';
$string['back'] = 'Back';
$string['close'] = 'Close';
$string['not_add_schedules'] = 'There are currently no classes available. Please create a new class to assign to users who do not have schedules.';
$string['academic_level'] = 'Academic Level';
$string['update_class_period'] = 'Update academic period';
$string['new_academic_period'] = 'New academic period';
$string['update_class_period_warning'] = 'This will update the academic period of all enrolled students in the class. Cuatrimestre and bimestre are not affected.';
$string['enrolled_students'] = 'Enrolled students';
$string['update'] = 'Update';

////BBB Live Attendance
$string['fix_bbb_live_attendance'] = 'Fix BBB Live Attendance';

////Capabilities
$string['grupomakro_core:manage_classes'] = 'Manage classes';

////Diplomas
$string['diploma_management'] = 'Diploma Management';
$string['diploma_templates'] = 'Diploma Templates';
$string['diploma_templates_title'] = 'Diploma Template Editor';
$string['diploma_generation_title'] = 'Diploma Generation';
$string['diploma_template_name'] = 'Template name';
$string['diploma_template_name_desc'] = 'Internal name to identify this template.';
$string['diploma_template_description'] = 'Description';
$string['diploma_template_description_desc'] = 'Optional description for context.';
$string['diploma_template_status'] = 'Status';
$string['diploma_template_active'] = 'Active';
$string['diploma_template_inactive'] = 'Inactive';
$string['diploma_template_orientation'] = 'Orientation';
$string['diploma_orientation_landscape'] = 'Landscape (A4 297x210 mm)';
$string['diploma_orientation_portrait'] = 'Portrait (A4 210x297 mm)';
$string['diploma_paper_a4_h'] = 'A4 Landscape (297×210 mm)';
$string['diploma_paper_a4_v'] = 'A4 Portrait (210×297 mm)';
$string['diploma_paper_letter_h'] = 'Letter Landscape (11×8.5")';
$string['diploma_paper_letter_v'] = 'Letter Portrait (8.5×11")';
$string['diploma_paper_warn_mismatch'] = 'The current background was designed for {$a->old}; switching to {$a->new} will stretch or shrink it. Continue?';
$string['diploma_bundle_title'] = 'Consecutive bundles';
$string['diploma_bundle_help'] = 'Group templates that share the same consecutive number. Every template in a bundle uses the same optional prefix and starting number, so the system can keep an external sequence alive without knowing the exact number of diplomas to issue per template.';
$string['diploma_bundle_name'] = 'Bundle name';
$string['diploma_bundle_prefix'] = 'Prefix (optional)';
$string['diploma_bundle_next'] = 'Next number';
$string['diploma_bundle_active'] = 'Active';
$string['diploma_bundle_assign'] = 'Consecutive bundle';
$string['diploma_bundle_none'] = 'No bundle (default format)';
$string['diploma_bundle_new'] = 'Create bundle';
$string['diploma_bundle_save'] = 'Save bundle';
$string['diploma_bundle_delete'] = 'Delete';
$string['diploma_bundle_created'] = 'Bundle created.';
$string['diploma_bundle_updated'] = 'Bundle updated.';
$string['diploma_bundle_deleted'] = 'Bundle deleted.';
$string['diploma_bundle_name_required'] = 'Bundle name is required.';
$string['diploma_bundle_delete_confirm'] = 'Delete bundle "{$a}"? Templates assigned to this bundle will fall back to the default format.';
$string['diploma_bundle_reset'] = 'Reset counter';
$string['diploma_bundle_reset_confirm'] = 'Reset the counter of bundle "{$a}" to {$a->next}? Diplomas already issued with this bundle keep their current number.';
$string['diploma_bundle_reset_help'] = 'Set the next number of the bundle. Useful after running tests or reassigning templates.';
$string['diploma_bundle_reset_prompt'] = 'New next number';
$string['diploma_bundle_reset_invalid'] = 'Enter a positive integer.';
$string['diploma_bundle_reset_done'] = 'Bundle counter updated to {$a}.';
$string['diploma_background'] = 'Background image';
$string['diploma_background_help'] = 'Upload the artwork that will be used as the diploma background. High resolution is recommended (minimum 3508x2480 px for A4 landscape at 300 DPI).';
$string['diploma_upload_background'] = 'Upload background image';
$string['diploma_no_background'] = 'No background image uploaded yet.';
$string['diploma_replace_background'] = 'Replace image';
$string['diploma_canvas'] = 'Design canvas';
$string['diploma_canvas_help'] = 'Click "Add element" to insert text or a QR code. Drag to move, use the handles to resize and the top handle to rotate.';
$string['diploma_fields'] = 'Elements in template';
$string['diploma_add_element'] = 'Add element';
$string['diploma_element_type'] = 'Element type';
$string['diploma_element_type_variable'] = 'Student variable';
$string['diploma_element_type_custom'] = 'Custom text';
$string['diploma_element_type_qr'] = 'Verification QR code';
$string['diploma_element_type_static'] = 'Static text (no variable)';
$string['diploma_variable'] = 'Variable';
$string['diploma_custom_text'] = 'Text';
$string['diploma_static_text'] = 'Static text';
$string['diploma_position'] = 'Position (mm)';
$string['diploma_position_x'] = 'X';
$string['diploma_position_y'] = 'Y';
$string['diploma_size'] = 'Size';
$string['diploma_size_width'] = 'Width';
$string['diploma_size_height'] = 'Height';
$string['diploma_rotation'] = 'Rotation';
$string['diploma_rotation_deg'] = '°';
$string['diploma_font'] = 'Font';
$string['diploma_font_size'] = 'Font size';
$string['diploma_font_weight'] = 'Weight';
$string['diploma_font_weight_normal'] = 'Normal';
$string['diploma_font_weight_bold'] = 'Bold';
$string['diploma_font_color'] = 'Color';
$string['diploma_text_align'] = 'Alignment';
$string['diploma_align_left'] = 'Left';
$string['diploma_align_center'] = 'Center';
$string['diploma_align_right'] = 'Right';
$string['diploma_line_height'] = 'Line height';
$string['diploma_z_index'] = 'Order (depth)';
$string['diploma_save_template'] = 'Save template';
$string['diploma_save_template_success'] = 'Template saved successfully.';
$string['diploma_delete_template'] = 'Delete template';
$string['diploma_delete_template_confirm'] = 'Are you sure you want to delete this template? Already issued diplomas will not be affected.';
$string['diploma_template_deleted'] = 'Template deleted.';
$string['diploma_no_templates'] = 'No templates registered yet. Create a new one to start.';
$string['diploma_select_template'] = 'Select a template';
$string['diploma_duplicate_template'] = 'Duplicate template';
$string['diploma_template_duplicated'] = 'Template duplicated.';
$string['diploma_editor_loading'] = 'Loading editor...';
$string['diploma_no_fields'] = 'No elements yet. Add variables, custom text or a QR code.';

$string['diploma_var_fullname'] = 'Full name';
$string['diploma_var_reverse_fullname'] = 'Surnames and names';
$string['diploma_var_firstname'] = 'First name';
$string['diploma_var_lastname'] = 'Last name';
$string['diploma_var_idnumber'] = 'ID number';
$string['diploma_var_documentnumber'] = 'Document number';
$string['diploma_var_email'] = 'Email';
$string['diploma_var_phone'] = 'Phone';
$string['diploma_var_address'] = 'Address';
$string['diploma_var_career'] = 'Career';
$string['diploma_var_learningplan'] = 'Learning plan';
$string['diploma_var_period'] = 'Current period';
$string['diploma_var_subperiod'] = 'Current subperiod';
$string['diploma_var_issue_date'] = 'Issue date';
$string['diploma_var_diploma_number'] = 'Diploma number';
$string['diploma_var_diploma_version'] = 'Document version';
$string['diploma_var_institution'] = 'Institution name';
$string['diploma_var_campus'] = 'Campus';
$string['diploma_var_course_name'] = 'Course name';
$string['diploma_var_course_shortname'] = 'Course shortname';
$string['diploma_var_course_idnumber'] = 'Course ID number';
$string['diploma_var_course_grade'] = 'Course grade';
$string['diploma_var_course_completed_at'] = 'Course completion date';
$string['diploma_var_course_progress'] = 'Course progress';

$string['diploma_generation'] = 'Diploma generation';
$string['diploma_filter_career'] = 'Filter by career';
$string['diploma_all_careers'] = 'All careers';
$string['diploma_eligible_count'] = '{$a} eligible students without a generated diploma.';
$string['diploma_selected_count'] = '{$a} selected';
$string['diploma_search_student'] = 'Search student (name, document number or id)';
$string['diploma_no_graduands'] = 'No students meet graduation requirements without a generated diploma for the current filter.';
$string['diploma_generate_selected'] = 'Generate diplomas';
$string['diploma_generate_for'] = 'Generate diploma for {$a} student(s)';
$string['diploma_generation_in_progress'] = 'Generating diplomas, please wait...';
$string['diploma_generation_done'] = 'Generated {$a->success} diploma(s). Errors: {$a->errors}.';
$string['diploma_generation_partial'] = 'Generated {$a->success} diploma(s), but {$a->errors} failed.';
$string['diploma_download_all'] = 'Download all as ZIP';
$string['diploma_download_pdf'] = 'Download PDF';
$string['diploma_no_template_selected'] = 'You must select a template before generating.';
$string['diploma_no_students_selected'] = 'You must select at least one student.';
$string['diploma_generated_records'] = 'Generated diplomas';
$string['diploma_generated_at'] = 'Issued';
$string['diploma_generated_for'] = 'For';
$string['diploma_template_used'] = 'Template';
$string['diploma_status_generated'] = 'Generated';
$string['diploma_status_revoked'] = 'Revoked';
$string['diploma_course_tab'] = 'Course certificates';
$string['diploma_course_filter'] = 'Filter by course';
$string['diploma_course_all'] = 'All eligible courses';
$string['diploma_course_param_title'] = 'Courses eligible for a diploma';
$string['diploma_course_param_help'] = 'Toggle the individual courses that can issue a per-student certificate. Students with Activo / Egresado academic status who have the course approved (status 4) appear in the "Course certificates" section.';
$string['diploma_course_enable'] = 'Enable';
$string['diploma_course_disable'] = 'Disable';
$string['diploma_course_already_enabled'] = 'This course is already enabled for individual certificates.';
$string['diploma_course_not_approved'] = 'Course not yet approved (progress: {$a->progress}%, grade: {$a->grade}).';
$string['diploma_course_ready'] = 'Approved: ready to issue the certificate.';
$string['diploma_course_has_diploma'] = 'This course already has a generated certificate.';
$string['diploma_course_approved_at'] = 'Approved on';
$string['diploma_course_grade'] = 'Grade';
$string['diploma_course_progress'] = 'Progress';
$string['diploma_course_no_students'] = 'No students have this course approved with Activo / Egresado academic status.';
$string['diploma_course_status'] = 'Status';
$string['diploma_view_certificate'] = 'View public certificate';
$string['diploma_revoke'] = 'Revoke';
$string['diploma_revoke_confirm'] = 'Are you sure you want to revoke this diploma? The public URL will stop working.';
$string['diploma_revoked_ok'] = 'Diploma revoked.';
$string['diploma_delete'] = 'Delete record';
$string['diploma_delete_confirm'] = 'Are you sure you want to delete this diploma record? This action CANNOT be undone and will also remove the generated PDF file.';
$string['diploma_deleted_ok'] = 'Diploma record deleted.';
$string['diploma_regenerated_ok'] = 'Diploma regenerated successfully.';
$string['diploma_regenerate'] = 'Regenerate PDF';
$string['diploma_regenerate_confirm'] = 'Regenerate this diploma PDF with the current template?';
$string['diploma_filter_status'] = 'Status';
$string['diploma_all_status'] = 'All';
$string['diploma_list_only_pending'] = 'Pending only';
$string['diploma_list_generated'] = 'Generated';

$string['diploma_verify_page_title'] = 'Diploma Verification';
$string['diploma_verify_page_heading'] = 'Diploma verified';
$string['diploma_verify_invalid_token'] = 'Invalid token. No diploma found with this code.';
$string['diploma_verify_revoked'] = 'This diploma was revoked and is no longer valid.';
$string['diploma_verify_student'] = 'Student';
$string['diploma_verify_career'] = 'Career';
$string['diploma_verify_plan'] = 'Learning plan';
$string['diploma_verify_issued_at'] = 'Issue date';
$string['diploma_verify_diploma_number'] = 'Diploma number';
$string['diploma_verify_version'] = 'Document version';
$string['diploma_verify_institution'] = 'Institution';
$string['diploma_verify_status'] = 'Status';
$string['diploma_verify_status_valid'] = 'Valid';
$string['diploma_verify_status_revoked'] = 'Revoked';
$string['diploma_verify_share'] = 'Share this diploma';
$string['diploma_verify_legend'] = 'This certificate has been issued by the institution and is verifiable through its QR code.';
$string['diploma_verify_back_to_site'] = 'Back to institutional site';
$string['diploma_verify_loading'] = 'Verifying diploma...';
$string['diploma_certified_to'] = 'It is hereby certified that';
$string['diploma_certified_career_prefix'] = 'has successfully completed the career of';
$string['diploma_certified_career_suffix'] = '.';

$string['diploma_cap:manage'] = 'Manage diplomas and templates';
$string['diploma_cap:view'] = 'View generated diplomas';
$string['diploma_cap:verify'] = 'Verify diplomas publicly';
$string['diploma_no_file'] = 'No image was received. Please try again.';
$string['diploma_too_large'] = 'The image exceeds the maximum allowed size (10 MB).';

// Revalidations director dashboard
$string['revalidations_director_title'] = 'Revalidations Dashboard — Academic Director';
$string['revalidations_director_menu'] = '🎯 Revalidations Dashboard (Academic Director)';
$string['revalidations_director:navlink'] = 'Revalidations Dashboard';
$string['revalidations_director:counts:unpaid'] = 'Pending payment';
$string['revalidations_director:counts:paid_ungraded'] = 'Paid (ungraded)';
$string['revalidations_director:counts:graded'] = 'Graded';
$string['revalidations_director:counts:total'] = 'Total';
$string['revalidations_director:create_extemp'] = 'Create extemporaneous request';
$string['revalidations_director:filter:origin'] = 'Origin';
$string['revalidations_director:filter:origin_all'] = 'All origins';
$string['revalidations_director:filter:origin_director'] = 'Only director-created';
$string['revalidations_director:filter:include_extemp'] = 'Include extemporaneous';
$string['revalidations_director:status:unpaid'] = 'Unpaid';
$string['revalidations_director:status:paid'] = 'Paid';
$string['revalidations_director:status:scheduled'] = 'Scheduled';
$string['revalidations_director:status:consolidated_approved'] = 'Approved';
$string['revalidations_director:status:consolidated_failed'] = 'Failed';
$string['revalidations_director:extemp_badge'] = 'Extemp.';
$string['revalidations_director:modal_title'] = 'Extemporaneous revalidation request';
$string['revalidations_director:step1'] = 'Select the class';
$string['revalidations_director:step2'] = 'Select the student';
$string['revalidations_director:step3'] = 'Request details';
$string['revalidations_director:reason'] = 'Reason for extemporaneous request';
$string['revalidations_director:reason_help'] = 'Briefly explain why this request is being made outside the regular window.';
$string['revalidations_director:reason_min'] = 'Reason must be at least 20 characters.';
$string['revalidations_director:reason_max'] = 'Reason cannot exceed 500 characters.';
$string['revalidations_director:session_date'] = 'Session date (optional)';
$string['revalidations_director:session_date_hint'] = 'If left empty, next-week same weekday/time of the class is used.';
$string['revalidations_director:created'] = 'Request created successfully.';
$string['revalidations_director:created_invoice'] = 'Odoo invoice generated';
$string['revalidations_director:ineligible'] = 'Not eligible';
$string['revalidations_director:eligible'] = 'Eligible';
$string['revalidations_director:already_consolidated'] = 'Already consolidated';
$string['revalidations_director:already_scheduled'] = 'Has request';
$string['revalidations_director:reason_modal_title'] = 'Request details';
$string['revalidations_director:created_by'] = 'Created by';
$string['revalidations_director:reason_label'] = 'Reason';
$string['revalidations_director:extemp_yes'] = 'Yes';
$string['revalidations_director:window_closed_banner'] = 'The revalidation window for this class is currently closed.';
$string['revalidations_director:window_closed_help'] = 'If you need to schedule a revalidation outside the window, contact the Academic Director.';
$string['revalidations_director:activities_pending_short'] = '{$a} pending';
$string['revalidations_director:activities_pending_tooltip'] = '{$a->missing} of {$a->total} activities still pending. The revalidation request will be enabled once every activity is graded.';
$string['revalidations_director:ineligibility_missing_activities'] = '{$a->missing} of {$a->total} activities still pending';
$string['revalidations:info_banner_title'] = 'How students are flagged for revalidation';
$string['revalidations:info_banner_intro'] = 'Students in this list are flagged for revalidation because their <strong>final grade is between 60.0 and 70.9</strong>. Before scheduling the session, verify that:';
$string['revalidations:info_banner_weights_item'] = 'The <strong>gradebook weights sum to 100%</strong> (currently: <strong>{$a}%</strong>).';
$string['revalidations:info_banner_weights_warning'] = 'Fix this before scheduling.';
$string['revalidations:info_banner_activities_item'] = 'Every student in the class (not just the eligible ones) has <strong>submitted and been graded on every activity</strong> for the term.';
$string['revalidations:info_banner_incomplete_class'] = 'Currently <strong>{$a->students} student(s)</strong> across the whole class have <strong>{$a->activities} ungraded activity entries</strong> in total. Review the gradebook before scheduling.';
$string['revalidations:info_banner_window_item'] = 'The academic calendar revalidation window is <strong>open</strong>.';
$string['revalidations:info_banner_window_closed'] = '<strong class="amber--text text--darken-4">closed</strong>';
$string['revalidations:info_banner_window_open'] = '<strong>open</strong>';
$string['revalidations:info_banner_window_range'] = '({$a->start} – {$a->end})';

$string['fsr_title'] = 'Failed Subjects vs Projected Classes';
$string['fsr_menu'] = 'Failed Subjects Report';
$string['fsr:subtitle'] = 'Students with failed subjects (status 5/7) and the classes projected to open in the selected period. Matched by jornada and quota.';
$string['fsr:filter_period'] = 'Academic period';
$string['fsr:filter_period_all'] = 'All periods (no class match)';
$string['fsr:filter_search'] = 'Search (name, cedula, course)';
$string['fsr:filter_learningplan'] = 'Career / learning plan';
$string['fsr:filter_learningplan_all'] = 'All careers';
$string['fsr:filter_jornada'] = 'Student jornada';
$string['fsr:filter_jornada_all'] = 'All';
$string['fsr:filter_hasclass'] = 'Class status';
$string['fsr:filter_hasclass_all'] = 'Any';
$string['fsr:filter_hasclass_yes'] = 'With projected class';
$string['fsr:filter_hasclass_no'] = 'No projected class';
$string['fsr:filter_hasquota'] = 'Quota';
$string['fsr:filter_hasquota_all'] = 'Any';
$string['fsr:filter_hasquota_yes'] = 'With free quota';
$string['fsr:filter_hasquota_no'] = 'Full or no class';
$string['fsr:filter_financial'] = 'Financial status';
$string['fsr:filter_financial_all'] = 'Any';
$string['fsr:summary_students'] = 'Students';
$string['fsr:summary_failed'] = 'Failed subjects';
$string['fsr:summary_with_class'] = 'With projected class';
$string['fsr:summary_with_quota'] = 'With free quota';
$string['fsr:summary_full'] = 'Full classes';
$string['fsr:col_cedula'] = 'Cedula';
$string['fsr:col_student'] = 'Student';
$string['fsr:col_course'] = 'Course';
$string['fsr:col_grade'] = 'Last grade';
$string['fsr:col_failed_at'] = 'Failed at';
$string['fsr:col_jornada'] = 'Jornada';
$string['fsr:col_class'] = 'Class';
$string['fsr:col_quota'] = 'Quota';
$string['fsr:col_contact'] = 'Contact';
$string['fsr:col_action'] = 'Action';
$string['fsr:contact_phone'] = 'Phone';
$string['fsr:contact_mobile'] = 'Mobile';
$string['fsr:contact_email'] = 'Email';
$string['fsr:action_enrol'] = 'Enrol';
$string['fsr:action_force_enrol'] = 'Force enrol (override quota)';
$string['fsr:action_no_class'] = 'No class in jornada';
$string['fsr:action_already'] = 'Already enrolled';
$string['fsr:action_jornada_mismatch'] = 'Class only in {$a}';
$string['fsr:confirm_force_title'] = 'Force enrolment?';
$string['fsr:confirm_force_text'] = 'The class is at full quota ({$a->count}/{$a->quota}). The student will be enrolled anyway and the action will be logged.';
$string['fsr:enrol_ok'] = 'Student enrolled successfully.';
$string['fsr:enrol_already'] = 'Student was already enrolled.';
$string['fsr:enrol_quota'] = 'Class is full. Confirm to force enrolment.';
$string['fsr:enrol_error'] = 'Could not enrol the student: {$a}';
$string['fsr:no_period'] = 'No period selected — showing failures only (no class match).';
$string['fsr:loading'] = 'Loading report...';
$string['fsr:empty'] = 'No data for the current filters.';
$string['fsr:clear_cache'] = 'Refresh data';
$string['fsr:drawer_title'] = 'Student detail';
$string['fsr:drawer_history'] = 'Failed / revalidating subjects';
$string['fsr:drawer_plans'] = 'Career plans';
$string['fsr:open_profile'] = 'Open Moodle profile';
$string['fsr:full'] = 'FULL';
$string['fsr:ok'] = 'OK';
$string['fsr:warn'] = 'WARN';
$string['fsr:no_class'] = 'NO CLASS';
$string['fsr:rev'] = 'Revalidating';
$string['fsr:fail'] = 'Failed';
$string['announcements_menu'] = '📣 Student Announcements';
$string['announcements_title'] = 'Student Announcements';
$string['announcements:info'] = 'Informational';
$string['announcements:warning'] = 'Warning';
$string['announcements:require_ack'] = 'Show acknowledgement checkbox';
$string['announcements:ack_label'] = 'Acknowledgement label';
$string['announcements:audience'] = 'Recipients';
$string['announcements:audience_all'] = 'All students';
$string['announcements:audience_career'] = 'By career';
$string['announcements:audience_group'] = 'By group';
$string['announcements:priority'] = 'Priority';
$string['announcements:priority_help'] = 'Higher values take precedence over absence alerts (default absence priority: 10).';
$string['announcements:priority_high'] = 'Critical';
$string['announcements:priority_normal'] = 'High';
$string['announcements:priority_low'] = 'Low';
$string['announcements:stats_title'] = 'Acknowledgement by career';
$string['announcements:recipients_title'] = 'Recipients';
$string['announcements:recipients_acked'] = 'Acknowledged';
$string['announcements:recipients_pending'] = 'Pending';
$string['announcements:recipients_viewed'] = 'Viewed';
$string['announcements:created'] = 'Announcement published successfully.';
$string['announcements:create_failed'] = 'Could not publish the announcement.';

$string["fsr:filter_student_status"] = "Academic status";
$string["fsr:filter_student_status_all"] = "All";
$string["fsr:academic_activo"] = "Active";
$string["fsr:academic_aplazado"] = "Deferred";
$string["fsr:academic_retirado"] = "Withdrawn";
$string["fsr:academic_suspendido"] = "Suspended";
$string["fsr:academic_desertor"] = "Deserter";
$string["fsr:academic_graduado"] = "Graduated";
$string["fsr:academic_egresado"] = "Alumni";
$string["fsr:col_academic"] = "Academic";
$string["fsr:col_last_grade"] = "Failed grade";
$string["fsr:col_computed_grade"] = "Recomputed";
$string["fsr:btn_view_classes"] = "View groups";
$string["fsr:btn_refresh_financial"] = "Refresh financial status";
$string["fsr:btn_refresh_financial_tooltip"] = "Refresh from Odoo";
$string["fsr:financial_updated"] = 'Financial status updated: {$a}';
$string["fsr:picker_title"] = 'Available groups — {$a}';
$string["fsr:picker_no_classes"] = "No groups are projected for this course in the selected period.";
$string["fsr:picker_match_badge"] = "Match";

// Attendance: reválida (revalidation / makeup) session marker.
// When a session is flagged as reválida it does NOT contribute to the
// attendance % used for grades (course_grade_resolver, gmk_batch_weighted_grades,
// get_student_gradebook, ...) NOR to the absence counter that drives the
// 3-strikes inactivation rule.
$string["attendance:is_revalida:chip"] = 'Reválida';
$string["attendance:is_revalida:tooltip"] = 'This session does not count toward the attendance % nor toward absences.';
$string["attendance:is_revalida:switch_label"] = 'Mark as revalidation session';
$string["attendance:is_revalida:switch_help"] = 'When on, this session is excluded from the attendance % and from the 3-strikes absence counter.';
$string["attendance:is_revalida:menu_mark"] = 'Mark as revalidation session';
$string["attendance:is_revalida:menu_unmark"] = 'Unmark as revalidation';
$string["attendance:is_revalida:snackbar_marked"] = 'Session marked as revalidation. It no longer counts toward attendance % or absences.';
$string["attendance:is_revalida:snackbar_unmarked"] = 'Session unmarked. It now counts toward attendance % again.';

// Class management: paginated view filter bar (version 20260807001).
$string['classmgmt:search_placeholder'] = 'Search by class name, instructor, plan, course or shift';
$string['classmgmt:filter_period'] = 'Period';
$string['classmgmt:filter_period_all'] = 'All periods';
$string['classmgmt:filter_course'] = 'Course';
$string['classmgmt:filter_course_all'] = 'All courses';
$string['classmgmt:filter_status'] = 'Status';
$string['classmgmt:status_active'] = 'Active';
$string['classmgmt:status_closed'] = 'Closed';
$string['classmgmt:status_all'] = 'All';
$string['classmgmt:per_page'] = 'Per page';
$string['classmgmt:per_page_option'] = '{$a} per page';
$string['classmgmt:clear_filters'] = 'Clear filters';
$string['classmgmt:results_count'] = '{$a->from}-{$a->to} of {$a->total} classes';
$string['classmgmt:results_count_single'] = '{$a->total} classes';
$string['classmgmt:no_results_for_filters'] = 'No classes match the current filters.';
$string['classmgmt:loading'] = 'Loading...';
$string['classmgmt:previous_page'] = 'Previous';
$string['classmgmt:next_page'] = 'Next';
$string['classmgmt:page_x_of_y'] = 'Page {$a->page} of {$a->total}';
$string['classmgmt:sort_by'] = 'Sort by';
$string['classmgmt:sort_name'] = 'Name';
$string['classmgmt:sort_timecreated'] = 'Newest';
$string['classmgmt:sort_timemodified'] = 'Recently modified';
$string['classmgmt:sort_startdate'] = 'Start date';
$string['classmgmt:sort_enddate'] = 'End date';
$string['classmgmt:sort_periodid'] = 'Period';
$string['classmgmt:sort_instructor'] = 'Instructor';
$string['classmgmt:sort_asc'] = 'Ascending';
$string['classmgmt:sort_desc'] = 'Descending';
$string['classmgmt:closed_badge'] = 'Closed';

$string['enroll_blocked_retired_or_deferred'] = 'Cannot enrol {$a->name}: their academic status is "{$a->status}". They must be reactivated from the academic panel before being assigned to new courses.';
$string['statuschange_wizard_title'] = 'Change academic status';
$string['statuschange_action_aplazar'] = 'Postpone';
$string['statuschange_action_retirar'] = 'Withdraw';
$string['statuschange_step_diagnostic'] = 'Diagnosis';
$string['statuschange_step_action'] = 'Action';
$string['statuschange_step_target_period'] = 'Target period';
$string['statuschange_step_reason'] = 'Reason';
$string['statuschange_step_confirm'] = 'Confirm';
$string['statuschange_reason_required'] = 'You must enter a reason of at least 10 characters.';
$string['statuschange_drop_warning'] = '{$a} active course(s) will be unenrolled. The student will lose the academic progress of the courses they are currently taking.';
$string['statuschange_odoo_unavailable_warning'] = 'Could not reach Odoo to obtain the pending invoices detail. Financial information may be out of date.';
$string['statuschange_invoices_overdue_block_aplazar'] = 'There are overdue invoices. The student cannot be postponed until they are settled.';
$string['statuschange_confirm_irreversible'] = 'This action cannot be undone.';
$string['statuschange_confirm_logged'] = 'It will be recorded in the student\'s academic history with your username.';
$string['statuschange_history_title'] = 'Academic history';

// ── Incomplete gradebook weights ─────────────────────────────────────────────
$string['task:warn_incomplete_gradebook_weights'] = 'Warn teachers about incomplete gradebook weights';
$string['messageprovider:gradebook_weights_incomplete'] = 'Incomplete gradebook weights warning';
$string['msg:gradebook_weights_incomplete:subject'] = 'Pending weights in {$a} of your classes';
$string['msg:gradebook_weights_incomplete:intro'] = 'The gradebook weights of {$a} of your classes do not total 100%. Until they do, the system cannot compute your students\' final grade nor identify who is entitled to a revalidation. Fix them from each class gradebook:';
$string['msg:gradebook_weights_incomplete:contexturlname'] = 'Go to my class dashboard';
$string['messageprovider:class_close_blocked'] = 'Class that cannot be closed because of ungraded submissions';
$string['msg:class_close_blocked:subject'] = 'Ungraded submissions: {$a} of your classes cannot be closed';
$string['msg:class_close_blocked:intro'] = '{$a} of your classes have ended but cannot be closed because some students have ungraded submissions. Until you grade them, those students do not get their final grade. Grade them from each course:';
$string['msg:class_close_blocked:contexturlname'] = 'Go to my class dashboard';
$string['gradebook_weights_incomplete_title'] = 'Incomplete weights';
$string['gradebook_weights_incomplete_hint'] = 'Without 100% the final grade is not computed and revalidations cannot be scheduled.';
$string['gradebook_weights_open_link'] = 'Open gradebook';

// ── Revalidation notice to the student ───────────────────────────────────────
$string['messageprovider:revalidation_scheduled'] = 'Revalidation scheduled notice';
$string['msg:revalidation_scheduled:subject'] = 'Revalidation scheduled: {$a}';
$string['msg:revalidation_scheduled:body'] = 'Your teacher scheduled a revalidation for «{$a->coursename}» on {$a->sessiondate}. To sit it you must pay the revalidation fee (B/. {$a->cost}) before the session. If you already paid, ignore this message.';
$string['msg:revalidation_scheduled:paylink'] = 'Pay the revalidation';
$string['msg:revalidation_scheduled:nopaylink'] = 'Your revalidation invoice is being generated. Contact the finance desk if you do not receive the payment link.';
$string['msg:revalidation_scheduled:contexturlname'] = 'View my revalidations';

// -- Wellness module (student wellness + teacher evaluation) ---------------
$string['wellness_dashboard_menu'] = 'Student wellness';
$string['wellness_partners_menu'] = 'Wellness: Partners';
$string['wellness_events_menu'] = 'Wellness: Events';
$string['wellness_dynamic_forms_menu'] = 'Wellness: Dynamic forms';

$string['wellness_partner_name_required'] = 'Partner name is required.';
$string['wellness_partner_category_required'] = 'Please select a valid category.';
$string['wellness_partner_benefit_required'] = 'Please describe the benefit or discount.';
$string['wellness_partner_not_found'] = 'Partner not found.';

$string['wellness_event_title_required'] = 'Event title is required.';
$string['wellness_event_start_required'] = 'Event start date is required.';
$string['wellness_event_end_before_start'] = 'End date cannot be before start date.';
$string['wellness_event_not_found'] = 'Event not found.';

$string['wellness_form_title_required'] = 'Form title is required.';
$string['wellness_form_schema_required'] = 'Form schema is required.';
$string['wellness_form_schema_empty'] = 'Schema must include at least one field.';
$string['wellness_form_field_invalid'] = 'A field in the schema is invalid (check name, label and type).';
$string['wellness_form_field_duplicate'] = 'Two fields share the same name in the schema.';
$string['wellness_form_field_options_required'] = 'Selection fields must include options.';
$string['wellness_form_not_found'] = 'Form not found.';

$string['wellness:lxp:hub_title'] = 'Student Wellness';
$string['wellness:lxp:partners_title'] = 'Partners and Benefits';
$string['wellness:lxp:events_title'] = 'Sports, recreational and integration events';
$string['wellness:lxp:my_registrations'] = 'My registrations';
$string['wellness:lxp:search_partners'] = 'Search by name or benefit';
$string['wellness:lxp:filter_all_categories'] = 'All categories';
$string['wellness:lxp:no_partners'] = 'No partners are currently active.';
$string['wellness:lxp:no_events'] = 'No upcoming events.';
$string['wellness:lxp:register_button'] = 'Register';
$string['wellness:lxp:registered_button'] = 'Registered';
$string['wellness:lxp:waitlist_button'] = 'On waitlist';
$string['wellness:lxp:cancel_button'] = 'Cancel registration';
$string['wellness:lxp:registration_full'] = 'The event is full and does not accept a waitlist.';
$string['wellness:lxp:registration_closed'] = 'Registration is closed.';
$string['wellness:lxp:view_details'] = 'View details';
$string['wellness:lxp:category_deportivo'] = 'Sports';
$string['wellness:lxp:category_feria']      = 'Fair';
$string['wellness:lxp:category_taller']    = 'Workshop';
$string['wellness:lxp:category_charla']    = 'Talk';
$string['wellness:lxp:category_otro']      = 'Other';
$string['wellness:lxp:modality_presencial'] = 'In person';
$string['wellness:lxp:modality_virtual']    = 'Virtual';
$string['wellness:lxp:modality_mixto']      = 'Hybrid';
$string['wellness:lxp:validity_permanent'] = 'Permanently valid';
$string['wellness:lxp:validity_window']    = 'Valid from {$a->from} to {$a->to}';
$string['wellness:lxp:validity_from']       = 'Valid since {$a}';
$string['wellness:lxp:validity_until']      = 'Valid until {$a}';
$string['wellness:lxp:capacity_unlimited']  = 'Unlimited capacity';
$string['wellness:lxp:capacity_remaining']  = '{$a->remaining} of {$a->total} spots left';
$string['wellness:lxp:capacity_full']       = 'Full';
$string['wellness:lxp:registration_open']   = 'Registration open';
$string['wellness:lxp:registration_closed_state'] = 'Registration closed';
$string['wellness:lxp:open_virtual_room']   = 'Open virtual room';
$string['wellness:lxp:download_handout']    = 'Download material';
$string['wellness:lxp:status_pendiente']        = 'Pending';
$string['wellness:lxp:status_confirmada']       = 'Confirmed';
$string['wellness:lxp:status_modificada']       = 'Modified';
$string['wellness:lxp:status_cancelada']        = 'Cancelled';
$string['wellness:lxp:status_atendida']         = 'Attended';
$string['wellness:lxp:status_no_asistio']       = 'Did not attend';
$string['wellness:lxp:status_lista_de_espera']  = 'Waitlist';
$string['wellness:lxp:calendar_title']      = 'Wellness calendar';
$string['wellness:lxp:dynamic_form_required'] = 'Please fill all required fields before submitting.';
$string['wellness:lxp:dynamic_form_submitted'] = 'Form submitted successfully.';
$string['wellness:lxp:dynamic_form_updated']  = 'Your answers have been updated.';

// -- Teacher evaluation (RF-08) ------------------------------------------
$string['eval:popup_title']    = 'Rate the class';
$string['eval:popup_subtitle'] = 'Please rate {$a->coursename} taught by {$a->teacher} on {$a->classdate}.';
$string['eval:stars_label']     = 'Rating';
$string['eval:stars_help']      = 'Select 1 to 5 stars.';
$string['eval:comment_label']   = 'Comment (optional)';
$string['eval:comment_help']    = 'Maximum {$a} characters.';
$string['eval:submit']          = 'Submit evaluation';
$string['eval:skip']            = 'Skip';
$string['eval:thanks']          = 'Thank you for your evaluation!';
$string['eval:already_done']    = 'You already evaluated this class.';
$string['eval:skipped']         = 'Got it. We will remind you next time.';
$string['eval:must_pick_stars']  = 'Pick at least one star before submitting.';

// -- Wellness psychology (RF-03, RF-09.3) --------------------------------
$string['wellness_psychologist_required'] = 'Please select a valid specialist.';
$string['wellness_weekday_invalid']       = 'Invalid weekday.';
$string['wellness_time_required']          = 'Start and end times are required and must be HH:MM.';
$string['wellness_end_before_start']       = 'End time must be later than start time.';
$string['wellness_slot_not_found']         = 'Selected slot no longer exists.';
$string['wellness_slot_inactive']          = 'Selected slot is no longer available.';
$string['wellness_slot_not_yet_valid']      = 'This slot is not yet in effect.';
$string['wellness_slot_expired']            = 'This slot is no longer in effect.';
$string['wellness_slot_in_past']            = 'Cannot book slots in the past.';

$string['wellness_staff_rolekey_required']  = 'rolekey is required.';
$string['wellness_staff_email_invalid']     = 'Email override is invalid.';
$string['wellness_staff_user_invalid']      = 'Selected user does not exist or was deleted.';
$string['wellness_staff_duplicate_active']  = 'Another active row already exists for this rolekey.';
$string['wellness_staff_no_target']         = 'Bind a Moodle user or an explicit email override. Only leaving both empty is invalid.';

$string['wellness:psychology:hub_title']              = 'Psychology and Support';
$string['wellness:psychology:request_title']           = 'Request a psychology appointment';
$string['wellness:psychology:my_appointments']        = 'My psychology appointments';
$string['wellness:psychology:available_slots']        = 'Available slots';
$string['wellness:psychology:step_pick']              = 'Choose a slot';
$string['wellness:psychology:step_confirm']           = 'Confirm your request';
$string['wellness:psychology:reason_label']           = 'Reason for the appointment';
$string['wellness:psychology:reason_help']            = 'Briefly tell the specialist why you are requesting the appointment. Only the Psychology team and you will see this message.';
$string['wellness:psychology:modality_label']         = 'Modality';
$string['wellness:psychology:duration_label']         = 'Duration';
$string['wellness:psychology:minutes']                = '{$a} minutes';
$string['wellness:psychology:location_label']         = 'Location / room';
$string['wellness:psychology:cancel_by_student']      = 'Cancel appointment';
$string['wellness:psychology:cancel_confirm']         = 'Do you want to cancel this appointment? This action cannot be undone.';
$string['wellness:psychology:no_slots']               = 'No slots are available right now.';
$string['wellness:psychology:request_ok']             = 'Appointment requested. We will confirm by email shortly.';
$string['wellness:psychology:request_ok_duplicate']   = 'You already had a pending request for that slot.';
$string['wellness:psychology:status_pendiente']       = 'Pending confirmation';
$string['wellness:psychology:status_confirmada']      = 'Confirmed';
$string['wellness:psychology:status_modificada']      = 'Modified';
$string['wellness:psychology:status_cancelada']       = 'Cancelled';
$string['wellness:psychology:status_atendida']        = 'Attended';
$string['wellness:psychology:status_no_asistio']      = 'No show';

$string['messageprovider:wellness_appointment_received']             = 'Psychology appointment: request received';
$string['messageprovider:wellness_appointment_staff_notification']  = 'Psychology appointment: staff notification (HR / Wellness)';
$string['messageprovider:wellness_appointment_confirmed']            = 'Psychology appointment: confirmed / modified';
$string['messageprovider:wellness_appointment_cancelled']            = 'Psychology appointment: cancelled';

$string['msg:wellness_appointment_received:subject'] = 'We received your Psychology appointment request';
$string['msg:wellness_appointment_received:body']    = 'Hi {$a->studentname},<br><br>We received your request for an appointment with the Psychology team.<br><strong>Date and time:</strong> {$a->date} at {$a->time}<br><strong>Modality:</strong> {$a->modality}<br><strong>Estimated duration:</strong> {$a->duration} minutes<br><strong>Reason:</strong> {$a->reason}<br><br>We will email you a confirmation as soon as the team validates availability.';

$string['msg:wellness_appointment_staff_notification:subject'] = 'New Psychology appointment request';
$string['msg:wellness_appointment_staff_notification:body']    = 'Student <strong>{$a->studentname}</strong> requested a Psychology appointment.<br><br><strong>Date and time:</strong> {$a->date} at {$a->time}<br><strong>Modality:</strong> {$a->modality}<br><strong>Estimated duration:</strong> {$a->duration} minutes<br><strong>Reason:</strong> {$a->reason}<br><br>Manage the appointment from the Psychology panel.';

$string['msg:wellness_appointment_confirmed:subject'] = 'Your Psychology appointment was {$a->newstatus}';
$string['msg:wellness_appointment_confirmed:body']    = 'Hi {$a->studentname},<br><br>Your Psychology appointment was <strong>{$a->newstatus}</strong>.<br><strong>Date and time:</strong> {$a->date} at {$a->time}<br><strong>Modality:</strong> {$a->modality}<br><strong>Estimated duration:</strong> {$a->duration} minutes<br><br>Previous status: {$a->oldstatus}. If you need to modify or cancel, please contact us.';

$string['msg:wellness_appointment_cancelled:subject'] = 'Your Psychology appointment was cancelled';
$string['msg:wellness_appointment_cancelled:body']    = 'Hi {$a->studentname},<br><br>Your Psychology appointment scheduled for {$a->date} at {$a->time} was cancelled.<br><strong>Reason:</strong> {$a->cancelreason}<br><br>If you need to reschedule, request a new appointment from the Psychology section of your student portal.';

$string['wellness:staff:panel_title']      = 'Wellness staff';
$string['wellness:staff:role_label']       = 'Role';
$string['wellness:staff:user_label']       = 'Moodle user';
$string['wellness:staff:email_label']      = 'Destination email';
$string['wellness:staff:override_help']    = 'If set, notifications go to this address (useful for shared mailboxes). If empty, the user\'s Moodle email is used.';
$string['wellness:staff:notify_request']    = 'Notify on new requests';
$string['wellness:staff:notify_change']     = 'Notify on status changes';
$string['wellness:staff:history_title']     = 'Change history';

// -- Wellness carnet (RF-07, RF-09.4) ---------------------------------------
$string['wellness_carnet_user_invalid'] = 'User does not exist or was deleted.';
$string['wellness_carnet_egresado']     = 'Cannot issue a carnet to a graduated student.';

$string['wellness:lxp:carnet_title']           = 'My digital ID card';
$string['wellness:lxp:carnet_subtitle']        = 'Official credential issued by the Instituto Superior de Ingenier�a. The QR can be scanned by anyone to verify validity.';
$string['wellness:lxp:carnet_status_activo']   = 'Active';
$string['wellness:lxp:carnet_status_vencido']  = 'Expired';
$string['wellness:lxp:carnet_status_suspendido'] = 'Suspended';
$string['wellness:lxp:carnet_status_egresado'] = 'Graduated';
$string['wellness:lxp:carnet_field_name']       = 'Name';
$string['wellness:lxp:carnet_field_document']   = 'ID number';
$string['wellness:lxp:carnet_field_program']    = 'Academic programme';
$string['wellness:lxp:carnet_field_admission']  = 'Admission date';
$string['wellness:lxp:carnet_field_valid_from'] = 'Valid from';
$string['wellness:lxp:carnet_field_valid_until'] = 'Valid until';
$string['wellness:lxp:carnet_qr_help']          = 'Ask someone to scan this code to validate your carnet. Only your name and programme are shown to the verifier.';
$string['wellness:lxp:carnet_no_photo']         = 'No photo uploaded � using your Moodle profile picture.';

$string['carnet:verify:title']           = '{$id} � Carnet verifier';
$string['carnet:verify:brand']           = 'Instituto Superior de Ingenier�a';
$string['carnet:verify:plan']            = 'Programme';
$string['carnet:verify:valid_until']     = 'Valid until';
$string['carnet:verify:was_valid_until'] = 'Expired on';
$string['carnet:verify:result:active']    = 'Carnet valid';
$string['carnet:verify:result:expired']   = 'Carnet expired';
$string['carnet:verify:result:suspended'] = 'Carnet suspended';
$string['carnet:verify:result:egresado']  = 'Student graduated';
$string['carnet:verify:result:invalid']   = 'Carnet invalid';
$string['carnet:verify:invalid_title']   = 'Could not verify';
$string['carnet:verify:invalid_help']    = 'Make sure the QR code is complete and the carnet has not been revoked.';
$string['carnet:verify:footer']          = 'Public verifier of {$id} � no personal information is stored.';

// Wellness: cover image upload (RF-01/02/06).
$string['wellness_image_kind_invalid'] = 'Invalid cover kind.';
$string['wellness_image_item_invalid'] = 'Target record does not exist; save it first, then upload the cover.';
$string['wellness_image_format_invalid'] = 'Invalid format. Use JPG, PNG or WebP.';
$string['wellness_image_too_big'] = 'The image exceeds the 3 MB limit.';
$string['wellness_image_too_small'] = 'The image is too small ({$a->w}x{$a->h} px). Minimum is {$a->minw}x{$a->minh} px.';

$string['wellness_slot_has_appointments'] = 'Cannot delete: this slot has {$a} upcoming booked appointment(s). Deactivate it instead to stop offering it without affecting those bookings.';

// Capability names shown by Moodle in the roles UI and in permission error
// messages. Without these, required_capability_exception renders the raw
// identifier ([[grupomakro_core:view_academic_panel]]) and emits an
// "Invalid get_string() identifier" debugging warning on screen.
$string['grupomakro_core:annul_movement'] = 'Annul a registered academic movement';
$string['grupomakro_core:bulk_attendance_actions'] = 'Run bulk attendance actions';
$string['grupomakro_core:bulk_enroll'] = 'Bulk enrol into a learning plan';
$string['grupomakro_core:create_extemporaneous_revalidations'] = 'Create revalidations outside the time window';
$string['grupomakro_core:editsupportteacher'] = 'Edit the support teacher of a class';
$string['grupomakro_core:enrol_from_failed_subjects_report'] = 'Enrol from the failed subjects report';
$string['grupomakro_core:export_students'] = 'Export student data';
$string['grupomakro_core:import_users'] = 'Import users';
$string['grupomakro_core:manage_academic_calendar'] = 'Manage the academic calendar';
$string['grupomakro_core:manage_academic_planning'] = 'Manage academic planning';
$string['grupomakro_core:manage_courses'] = 'Manage courses';
$string['grupomakro_core:manage_debug'] = 'Access debug and diagnostic pages';
$string['grupomakro_core:manage_financial_config'] = 'Manage financial configuration';
$string['grupomakro_core:manage_financial_webhooks'] = 'Manage financial webhooks';
$string['grupomakro_core:manage_institutional_contracts'] = 'Manage institutional contracts';
$string['grupomakro_core:manage_institutions'] = 'Manage institutions';
$string['grupomakro_core:manage_meetings'] = 'Manage virtual sessions';
$string['grupomakro_core:manage_modules'] = 'Manage independent modules';
$string['grupomakro_core:manage_orders'] = 'Manage orders';
$string['grupomakro_core:manage_psychology_appointments'] = 'Manage the psychology schedule';
$string['grupomakro_core:manage_schedules'] = 'Manage schedules';
$string['grupomakro_core:manage_student_timeline'] = 'Manage the student timeline';
$string['grupomakro_core:manage_teacher_availability'] = 'Manage teacher availability';
$string['grupomakro_core:manage_teachers'] = 'Manage teachers';
$string['grupomakro_core:manage_users'] = 'Manage users';
$string['grupomakro_core:manage_wellness'] = 'Manage the wellness module';
$string['grupomakro_core:manageacademicstatus'] = 'Manage student academic status';
$string['grupomakro_core:manageannouncements'] = 'Manage announcements';
$string['grupomakro_core:managediplomas'] = 'Manage diplomas and templates';
$string['grupomakro_core:verifydiplomas'] = 'Verify diplomas';
$string['grupomakro_core:view_academic_demand_gaps'] = 'View academic demand gaps';
$string['grupomakro_core:view_academic_panel'] = 'View the academic panel';
$string['grupomakro_core:view_active_students_by_class'] = 'View active students by class';
$string['grupomakro_core:view_attendance_pdf'] = 'View the attendance PDF report';
$string['grupomakro_core:view_classmanagement'] = 'View class management';
$string['grupomakro_core:view_credit_report'] = 'View the credit report';
$string['grupomakro_core:view_failed_subjects_report'] = 'View the failed subjects report';
$string['grupomakro_core:view_financial_health'] = 'View financial health';
$string['grupomakro_core:view_student_financial_status'] = 'View the financial status of each student';
$string['grupomakro_core:process_wdr_formal'] = 'Execute the formal withdrawal (RET-01 final stage)';
$string['wdr_flow_error'] = '{$a}';
$string['grupomakro_core:view_financial_planning'] = 'View teacher financial planning';
$string['grupomakro_core:view_grade_report'] = 'View the grade report';
$string['grupomakro_core:view_log'] = 'View the system log';
$string['grupomakro_core:view_movement_audit'] = 'View the academic movement audit';
$string['grupomakro_core:view_overlap_analytics'] = 'View overlap analytics';
$string['grupomakro_core:view_revalidations_dashboard'] = 'View the revalidations dashboard';
$string['grupomakro_core:view_student_population'] = 'View the student population';
$string['grupomakro_core:view_student_timeline'] = 'View the student timeline';
$string['grupomakro_core:view_wellness'] = 'View the wellness module';
$string['grupomakro_core:viewannouncements'] = 'View announcements';
$string['grupomakro_core:viewdiplomas'] = 'View diplomas';
$string['grupomakro_core:manage_homologations'] = 'Manage homologations';

// ── RET-01: Programme withdrawal request (20261001080) ──────────────────────
$string['grupomakro_core:create_wdr_request'] = 'Create programme withdrawal request (RET-01)';
$string['grupomakro_core:view_wdr_requests'] = 'View the administrative inbox of withdrawal requests (RET-01)';
$string['grupomakro_core:manage_wdr_requests'] = 'Manage the administrative inbox of withdrawal requests (RET-01)';
$string['retirement_request_prefix'] = 'RET-01 request number prefix';
$string['retirement_request_prefix_desc'] = 'Prefix that appears on the PDF (top-right) and in the database before the year and the counter (e.g. "RET"). Numbers already issued keep their own prefix snapshot in gmk_wdr_seq.prefix per year, so changing this only affects new requests.';
$string['retirement_request_pad_length'] = 'Zero-padding of the request number';
$string['retirement_request_pad_length_desc'] = 'Total digits of the request number: 4 -> "0001", 5 -> "00001". Minimum 1, recommended 4.';
$string['retirement_template_version'] = 'RET-01 template version';
$string['retirement_template_version_desc'] = 'Version label that appears below the identifier on the PDF (e.g. "2026.3").';
$string['retirement_block_when_has_balance'] = 'Block Procesar when balance is pending';
$string['retirement_block_when_has_balance_desc'] = 'If enabled (recommended), the Procesar button in the admin inbox refuses to invoke the Odoo withdrawal while the student still has pending balance (posted invoices with payment_state not_paid/partial). Admins can force the closure with a written justification. Disable only for bulk cleanups where you know balances are zero.';
$string['wdr_title'] = 'Programme withdrawal request';
$string['wdr_menu_title'] = 'Administrative requests';
$string['wdr_submenu_cartas'] = 'Letter requests';
$string['wdr_submenu_retiros'] = 'Withdrawal requests';
$string['invalidwdrstatus'] = 'This request cannot be processed in its current state (state: {$a}). Only requests that have been received by the Academic Office or the Administrative Office are eligible.';
$string['wdr_missing_document_number'] = 'The student has no document number on file. Sync from Odoo before processing the withdrawal.';
$string['wdr_balance_check_failed'] = 'Could not query the pending balance in Odoo: {$a}. Verify the proxy and connectivity.';
$string['wdr_pending_balance'] = 'The student has a pending balance in Odoo. To process the withdrawal you must enable "Force with justification" and provide a reason (at least 10 characters). Detail: {$a}';
$string['wdr_force_reason_required'] = 'When forcing a withdrawal with a pending balance, the justification is required and must be at least 10 characters long.';
$string['wdr_process_failed'] = 'The proxy refused to process the withdrawal (error={$a}). Check the log for the full detail.';
$string['wdr_submenu_retiro'] = 'Programme withdrawal';
$string['wdr_step_notice'] = 'Important notice';
$string['wdr_step_notice_text'] = 'This request is a formal step towards withdrawing from the programme. Please read the points below before continuing: the withdrawal only takes effect once both the Academic Directorate and the Administrative Directorate stamp and sign the receipt, and ISI does not refund tuition or monthly payments, except for the options listed in section 3 of the form.';
$string['wdr_step_personal'] = 'Student data';
$string['wdr_step_reason'] = 'Reason for withdrawal';
$string['wdr_step_payment'] = 'Choice about payments already made';
$string['wdr_step_declaration'] = 'Student declaration';
$string['wdr_step_confirm'] = 'Confirmation';
$string['wdr_reason_economic'] = 'A. Economic';
$string['wdr_reason_laboral'] = 'B. Work-related';
$string['wdr_reason_personal'] = 'C. Personal / family';
$string['wdr_reason_health'] = 'D. Health';
$string['wdr_reason_residence'] = 'E. Change of residence';
$string['wdr_reason_other'] = 'F. Other';
$string['wdr_reason_detail_label'] = 'Detail / observation';
$string['wdr_reason_other_detail_label'] = 'Please specify';
$string['wdr_payment_change'] = 'Transfer to another ISI programme';
$string['wdr_payment_transfer'] = 'Transfer of rights to a third party';
$string['wdr_payment_none'] = 'Not applicable';
$string['wdr_payment_change_detail'] = 'Destination programme';
$string['wdr_payment_transfer_detail'] = 'Third party ID number';
$string['wdr_observations_label'] = 'Observations (optional)';
$string['wdr_no_refund_warning'] = 'ISI does not refund tuition or monthly payments. If you paid for the full term or the full programme, the next term will be invoiced unless you choose one of the alternatives above.';
$string['wdr_deadline_warning'] = 'This request only takes effect when it is received at least 30 calendar days before the official start of the next term (Clause Six of the Educational Services Agreement). Otherwise ISI will invoice the next term. A verbal, telephone, WhatsApp or email notice does NOT replace this form.';
$string['wdr_irreversible_warning'] = 'By withdrawing I lose my student status and the academic rights associated with it. This decision can only be reversed by a new enrolment process.';
$string['wdr_30day_attention_warning'] = 'The student must keep their signed copy. Without both received stamps (Academic Directorate and Administrative Directorate) this document has no validity.';
$string['wdr_signed_warning'] = 'The information in this form is true. Any inconsistency may be reviewed by the Academic Directorate.';
$string['wdr_form_version'] = 'Form version';
$string['wdr_form_version_label'] = 'Institutional version';
$string['wdr_created_ok'] = 'Request {$a} created. Download the PDF and submit it at the Academic Directorate.';
$string['wdr_create_error'] = 'We could not create the request. Please try again or contact the Academic Directorate.';
$string['wdr_download_btn'] = 'Download RET-01';
$string['wdr_download_error'] = 'We could not generate the PDF. Please retry or contact the Academic Directorate.';
$string['wdr_my_requests'] = 'My withdrawal requests';
$string['wdr_no_requests'] = 'You have not created any withdrawal request yet.';
$string['wdr_status_solicitada'] = 'Submitted';
$string['wdr_status_pendiente_firma_presencial'] = 'Pending in-person signature';
$string['wdr_status_firmada_digital'] = 'Digitally signed';
$string['wdr_status_recibida_direccion_academica'] = 'Received by Academic Directorate';
$string['wdr_status_recibida_direccion_administrativa'] = 'Received by Administrative Directorate';
$string['wdr_status_procesada'] = 'Processed';
$string['wdr_status_rechazada'] = 'Rejected';
$string['wdr_status_cancelada'] = 'Cancelled';
$string['wdr_bandeja_title'] = 'Administrative inbox of withdrawal requests (RET-01)';
$string['wdr_bandeja_subtitle'] = 'Academic Directorate · Academic Secretariat · General Director';
$string['wdr_bandeja_filter_status'] = 'Status';
$string['wdr_bandeja_filter_search'] = 'Search (request id, name, ID number)';
$string['wdr_bandeja_filter_from'] = 'From';
$string['wdr_bandeja_filter_to'] = 'To';
$string['wdr_bandeja_action_record_da'] = 'Record Academic Directorate receipt';
$string['wdr_bandeja_action_record_admin'] = 'Record Administrative Directorate receipt';
$string['wdr_bandeja_action_upload'] = 'Upload signed PDF';
$string['wdr_bandeja_action_view_scanned'] = 'View signed copy';
$string['wdr_bandeja_action_reject'] = 'Reject';
$string['wdr_bandeja_action_process'] = 'Mark as processed';
$string['wdr_bandeja_action_download_pdf'] = 'Download RET-01';
$string['wdr_bandeja_reject_reason'] = 'Reason for rejection';
$string['wdr_bandeja_upload_help'] = 'Signed PDF, max. 12 MB. Only one file per request.';
$string['wdr_bandeja_uploaded_ok'] = 'Signed copy archived.';
$string['wdr_bandeja_status_updated_ok'] = 'Status updated.';
$string['wdr_decl_1'] = 'I understand that this withdrawal is formal and only takes effect when the form is received with the signature and dated stamp of both the Academic Directorate and the Administrative Directorate.';
$string['wdr_decl_2'] = 'I understand that this request must be received at least 30 calendar days before the official start of the next term, and that otherwise ISI will invoice the next term (Clause Six of the Educational Services Agreement).';
$string['wdr_decl_3'] = 'I commit to pay any pending balance at the date of this request, including late fees (10% after 3 days past the cut-off date).';
$string['wdr_decl_4'] = 'I understand that by withdrawing I lose my student status, and that ISI does not refund tuition or monthly payments, except for the options listed in section 3 of the form.';
$string['wdr_decl_5'] = 'I declare that the information in this form is true.';

// Geofencing of the attendance QR.
$string['attendance_qr_restrict_to_institute'] = 'Restrict the attendance QR to the institute perimeter';
$string['attendance_qr_restrict_to_institute_desc'] = 'When enabled, the QR is only valid if the student\'s REMOTE_ADDR is in the static allowlist or in the dynamic institute IP registry. Ships OFF until IT configures the IPs.';
$string['attendance_qr_ip_allowlist'] = 'Static allowlist of institute IPs/CIDRs';
$string['attendance_qr_ip_allowlist_desc'] = 'Comma- or newline-separated list. Examples: 200.34.224.173, 192.168.1.0/24, 2001:db8::/32. If empty the static layer does not gate; only the dynamic registry applies.';
$string['attendance_qr_dynamic_ip_ttl_hours'] = 'Dynamic layer TTL (hours)';
$string['attendance_qr_dynamic_ip_ttl_hours_desc'] = 'How long each dynamically-registered IP stays valid (teacher button, on-site script, daily reminder). Default 48.';
$string['attendance_qr_admin_email'] = 'Admin email for the daily reminder';
$string['attendance_qr_admin_email_desc'] = 'Address that receives the daily one-time link to register the institute\'s current IP.';
$string['attendance_qr_institute_token'] = 'Token for the register_institute_ip.php endpoint';
$string['attendance_qr_institute_token_desc'] = 'Shared token expected by the on-site script and the email link via header X-Institute-Token or ?token=. Auto-generated on first read; rotate manually to revoke the old one.';
$string['attendance_qr_reminder_time'] = 'Daily reminder time (Panama TZ)';
$string['attendance_qr_reminder_time_desc'] = 'HH:MM 24h format. The cron runs every 30 min and only fires inside the configured hour. Default 06:00.';
$string['task:send_institute_ip_reminder'] = 'Daily reminder of the institute IP (QR geofencing)';
$string['msg:institute_ip_reminder:subject'] = 'Institute IP registration - ISI';
$string['msg:institute_ip_reminder:body'] = 'Hi,

For the attendance QR to keep working, open this link from a device connected to the ISI network and let it capture the institute\'s current public IP. It stays active for {$a->ttl} hours.

{$a->url}

If you don\'t have access to the institute network right now, ask IT to use the teacher_dashboard button or the on-site script.
';

// Student-teacher messaging (20261001107).
$string['messageprovider:class_message'] = 'New message from a student or teacher in a class';
$string['msg_notification_subject'] = 'New message from {$a->sender} — {$a->classname}';
$string['msg_notification_body'] = '{$a->sender} wrote to you in {$a->classname}:

{$a->excerpt}

Reply here: {$a->url}';
$string['msg_notification_small'] = 'New message from {$a->sender}';
$string['msg_err_notfound'] = 'The conversation does not exist.';
$string['msg_err_noaccess'] = 'You do not have access to this conversation.';
$string['msg_err_readonly'] = 'This conversation is read-only because the class is closed.';
$string['msg_err_empty'] = 'The message is empty.';
$string['msg_err_toolong'] = 'The message exceeds the maximum of {$a} characters.';
$string['msg_err_ratelimit'] = 'You sent too many messages in a short time. Try again in a few minutes.';
$string['msg_err_noteacher'] = 'This class has no teacher assigned.';
$string['msg_err_notstudent'] = 'The user is not a student of this class.';

// Help desk tickets (20261001120).
$string['grupomakro_core:support_create'] = 'Open help desk requests';
$string['grupomakro_core:support_agent'] = 'Handle help desk tickets';
$string['grupomakro_core:support_supervise'] = 'Supervise every help desk queue';
$string['grupomakro_core:support_viewconfidential'] = 'View confidential help desk tickets';
$string['grupomakro_core:support_manage'] = 'Configure the help desk';
$string['grupomakro_core:support_assistant'] = 'Manage the help desk weekly assistant suggestions';
$string['grupomakro_core:support_receive_escalations'] = 'Receive help desk escalations and the daily digest';
$string['messageprovider:support_reply'] = 'Help desk: staff replied to your request';
$string['messageprovider:support_resolved'] = 'Help desk: your request was marked resolved';
$string['messageprovider:support_new_ticket'] = 'Help desk: new unassigned ticket';
$string['messageprovider:support_assigned'] = 'Help desk: a ticket was assigned to you';
$string['messageprovider:support_student_message'] = 'Help desk: the student wrote on a ticket';
$string['task_support_autoclose'] = 'Help desk: close tickets the student did not answer';
$string['tkt_desk_title'] = 'Help desk';
$string['tkt_settings_title'] = 'Help desk settings';
$string['tkt_err_noaccess'] = 'You do not have access to this request.';
$string['tkt_err_notfound'] = 'The request does not exist.';
$string['tkt_err_nostaff'] = 'You are not part of the help desk staff.';
$string['tkt_err_badcategory'] = 'The selected topic is not available.';
$string['tkt_err_empty'] = 'The message is empty.';
$string['tkt_err_toolong'] = 'The message exceeds {$a} characters.';
$string['tkt_err_maxopen'] = 'You already have {$a} open requests. Wait until one is resolved before opening another.';
$string['tkt_err_maxdaily'] = 'You reached the limit of {$a} requests per day.';
$string['tkt_err_ratelimit'] = 'Too many messages in a short time. Try again in a few minutes.';
$string['tkt_err_closed'] = 'The request is closed.';
$string['tkt_err_badstatus'] = 'This action is not available in the current status.';
$string['tkt_err_badtransition'] = 'Status change not allowed ({$a->from} → {$a->to}).';
$string['tkt_err_alreadyassigned'] = 'The ticket is already assigned. Only a supervisor can take it.';
$string['tkt_err_cannotassign'] = 'Only a supervisor or the assigned agent can reassign the ticket.';
$string['tkt_err_badagent'] = 'That person cannot handle this ticket.';
$string['tkt_err_noresponse'] = 'A ticket cannot be resolved or closed without at least one staff reply.';
$string['tkt_err_sequence'] = 'Could not generate the request number. Try again.';
$string['tkt_notif_support_reply_subject'] = '{$a->number}: {$a->area} replied';
$string['tkt_notif_support_reply_body'] = '{$a->area} replied to your request {$a->number}.

{$a->excerpt}

See the reply: {$a->url}';
$string['tkt_notif_support_resolved_subject'] = '{$a->number}: your request was marked resolved';
$string['tkt_notif_support_resolved_body'] = 'Your request {$a->number} was marked resolved. Tell us whether it was solved: {$a->url}';
$string['tkt_notif_support_new_ticket_subject'] = 'Unassigned ticket {$a->number} · {$a->category}';
$string['tkt_notif_support_new_ticket_body'] = 'There is an unassigned ticket in {$a->area} / {$a->category}: {$a->number} ({$a->student}).

{$a->excerpt}

Take it: {$a->url}';
$string['tkt_notif_support_assigned_subject'] = '{$a->number} assigned to you · {$a->category}';
$string['tkt_notif_support_assigned_body'] = 'Ticket {$a->number} from {$a->student} ({$a->area} / {$a->category}) was assigned to you.

{$a->excerpt}

Open it: {$a->url}';
$string['tkt_notif_support_student_message_subject'] = '{$a->number}: new message from {$a->student}';
$string['tkt_notif_support_student_message_body'] = '{$a->student} wrote on ticket {$a->number} ({$a->category}).

{$a->excerpt}

Open it: {$a->url}';

// Help desk, phase 2 (20261001121).
$string['messageprovider:support_sla_warning'] = 'Help desk: a requester has been waiting 20 min';
$string['messageprovider:support_sla_breach'] = 'Help desk: overdue ticket (supervisors)';
$string['messageprovider:support_escalation'] = 'Help desk: unattended ticket (management)';
$string['messageprovider:support_noack'] = 'Help desk: nobody acknowledged a ticket in time';
$string['messageprovider:support_daily_digest'] = 'Help desk: daily digest';
$string['messageprovider:support_low_rating'] = 'Help desk: low service rating';
$string['messageprovider:support_live'] = 'Help desk: on-screen notices (no e-mail, to avoid repeated e-mails about the same ticket)';
$string['task_support_escalate'] = 'Help desk: escalation by waiting time and missing acknowledgement';
$string['task_support_digest'] = 'Help desk: daily digest to management and supervisors';
$string['tkt_my_title'] = 'IT help';
$string['tkt_err_nosnooze'] = 'You already postponed this alert {$a} times: open or take it.';
$string['tkt_notif_support_sla_warning_subject'] = '{$a->number}: waiting {$a->minutes}';
$string['tkt_notif_support_sla_warning_body'] = 'Ticket {$a->number} ({$a->area} / {$a->category}, {$a->student}) has been waiting {$a->minutes} (business time) for a staff reply. Owner: {$a->agent}.

Open it: {$a->url}';
$string['tkt_notif_support_sla_breach_subject'] = 'Overdue ({$a->level}): {$a->number} · {$a->category}';
$string['tkt_notif_support_sla_breach_body'] = 'Ticket {$a->number} of {$a->area} / {$a->category} ({$a->student}) has had no staff reply for {$a->minutes} (business time). Level: {$a->level}. Owner: {$a->agent}.

Review it: {$a->url}';
$string['tkt_notif_support_escalation_subject'] = 'UNATTENDED: {$a->number} · {$a->minutes} without reply';
$string['tkt_notif_support_escalation_body'] = 'Ticket {$a->number} has had no staff reply for {$a->minutes} (business time, level {$a->level}).

Requester: {$a->student}
Area and topic: {$a->area} / {$a->category}
Owner: {$a->agent}

Review it: {$a->url}';
$string['tkt_notif_support_noack_subject'] = 'Not acknowledged: {$a->number} · {$a->category}';
$string['tkt_notif_support_noack_body'] = 'Nobody opened or took ticket {$a->number} ({$a->area} / {$a->category}, {$a->student}) within {$a->minutes} (business time). Owner: {$a->agent}. You get this as backup or administrator.

Open it: {$a->url}';
$string['tkt_notif_support_low_rating_subject'] = 'Low rating: {$a->number} ({$a->rating})';
$string['tkt_notif_support_low_rating_body'] = 'The requester rated ticket {$a->number} ({$a->area} / {$a->category}, {$a->student}) with {$a->rating}. Handled by: {$a->agent}.

Review the case: {$a->url}';
$string['grupomakro_core:support_reassign'] = 'Reassign help desk tickets (any area, except confidential ones)';

// Help desk: attachments (20261001124).
$string['tkt_err_attachtype'] = 'That file type cannot be attached. Allowed types: {$a}.';
$string['tkt_err_attachcontent'] = 'The file {$a} is not what its extension says (or it is damaged).';
$string['tkt_err_attachsize'] = '{$a->name} is larger than the maximum of {$a->max}.';
$string['tkt_err_attachempty'] = 'The file is empty or did not arrive.';
$string['tkt_err_attachcount'] = 'You can attach at most {$a} files per message.';
$string['tkt_err_attachdisabled'] = 'Attachments are disabled in the help desk.';
$string['tkt_err_attachserver'] = 'The file is larger than the server accepts ({$a}).';
$string['tkt_err_attachupload'] = 'The file could not be uploaded (code {$a}). Please try again.';

// Help desk: common problems (20261001125).
$string['tkt_err_faq'] = 'That common problem is no longer available.';

// Admin dashboard "My pending items" (20261001129).
$string['admindash_title'] = 'My pending items';
$string['admindash_settings_title'] = 'My pending items: settings';
$string['grupomakro_core:view_admin_dashboard'] = 'View the admin dashboard (my pending items)';
$string['grupomakro_core:view_admin_dashboard_team'] = 'View the whole team\'s pending items in the admin dashboard';
$string['grupomakro_core:dashboard_manage'] = 'Configure the admin dashboard (SLAs, hours, alerts and home page)';
$string['grupomakro_core:dashboard_receive_escalations'] = 'Receive the critical alerts of the admin dashboard';
$string['messageprovider:dashboard_sla_warning'] = 'Pending items: about to be overdue';
$string['messageprovider:dashboard_sla_breach'] = 'Pending items: overdue (owner and supervisors)';
$string['messageprovider:dashboard_escalation'] = 'Pending items: critical (management)';
$string['messageprovider:dashboard_daily_digest'] = 'Pending items: daily digest';
$string['task_dashboard_escalate'] = 'Pending items: SLA alerts';
$string['task_dashboard_digest'] = 'Pending items: daily digest';
$string['cachedef_admindash'] = 'Admin dashboard: cards per user';
// Letters: desk, deadlines, alerts and help desk link (20261001130).
$string['letters_desk_title'] = 'Letters desk';
$string['task_letters_sla'] = 'Letters: assignment, deadline alerts, reminders and daily digest';
$string['grupomakro_core:letters_viewmetrics'] = 'View letter metrics (pending and SLA)';
$string['messageprovider:letter_new_request'] = 'Letters: new or assigned request';
$string['messageprovider:letter_sla_alert'] = 'Letters: deadline alerts and daily digest';
$string['messageprovider:letter_student_reminder'] = 'Letters: payment and pickup reminders';
$string['letter_err_duplicate'] = 'You already have this letter in progress (request #{$a}).';
$string['letter_err_noteam'] = 'The help desk has no "Cartas y constancias" topic yet.';
$string['letter_err_notmanager'] = 'That person does not manage letters.';
$string['letter_err_cannotcancel'] = 'This request is already being handled and cannot be cancelled.';
$string['letter_err_filetype'] = 'Only PDF or Word files (.pdf, .docx, .doc) are accepted.';
$string['letter_err_filesize'] = 'The file is empty or larger than {$a} MB.';
$string['letter_err_action'] = 'That action does not apply to this request in its current status ({$a}).';
$string['letter_err_reason'] = 'Please write the reason or text.';
$string['letter_err_odoo'] = 'Odoo did not confirm document {$a}; it will be retried.';
$string['letter_payment_reminder_subject'] = 'Reminder: your letter "{$a->lettername}" is waiting for payment';
$string['letter_payment_reminder_body'] = 'Your letter request "{$a->lettername}" (#{$a->requestid}) is waiting for the payment of ${$a->amount}. It will be cancelled {$a->days} days after the request if not paid. Payment link: {$a->paymentlink}';
$string['letter_pickup_reminder_subject'] = 'Reminder: your letter "{$a->lettername}" is ready for pickup';
$string['letter_pickup_reminder_body'] = 'Your letter "{$a->lettername}" (#{$a->requestid}) is ready for pickup. {$a->pickup}';
$string['letter_student_status_solicitada'] = 'Received';
$string['letter_student_status_pendiente_pago'] = 'Waiting for your payment';
$string['letter_student_status_pagada'] = 'Payment received';
$string['letter_student_status_pendiente_gestion'] = 'Being prepared by the Academic Office';
$string['letter_student_status_generada_digital'] = 'Ready to download';
$string['letter_student_status_pendiente_recoleccion'] = 'Ready for pickup';
$string['letter_student_status_entregada'] = 'Delivered';
$string['letter_student_status_rechazada'] = 'Rejected';
$string['letter_student_status_cancelada'] = 'Cancelled';

// Seguimiento de inasistencias (20261001131).
$string['absence_cases_title'] = 'Absence follow-up';
$string['grupomakro_core:manage_absence_cases'] = 'Manage absence follow-up cases';
$string['grupomakro_core:supervise_absence_cases'] = 'Supervise absence follow-up (indicators)';
$string['event_absence_case_logged'] = 'Action logged on an absence case';
$string['grupomakro_core:academico_api'] = 'ISI API: academic records (v332)';
$string['grupomakro_core:aula_actuar_como'] = 'Aula v332: act as another user (ISI API service)';
$string['grupomakro_core:aula_aprobar_modulos'] = 'Aula v332: approve or return content modules';
$string['grupomakro_core:mesa_actuar_como'] = 'Help desk v332: act as another user (ISI API service)';
$string['task_apply_homologation_rules'] = 'Apply active homologation rules automatically';
