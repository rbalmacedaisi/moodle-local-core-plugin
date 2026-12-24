<?php
namespace local_grupomakro_core\external\odoo;

defined('MOODLE_INTERNAL') || die();

// Requirements moved inside execute() block to prevent fatal 500 crashes during route discovery

use external_api;
use external_function_parameters;
use external_value;
use external_single_structure;
use context_system;
use moodle_exception;
use stdClass;

// For sync_student_progress, moved inside execute() block

class enroll_student extends external_api {

    public static function execute_parameters() {
        return new external_function_parameters(
            array(
                'product_name' => new external_value(PARAM_TEXT, 'The name of the Odoo Product (Moodle Learning Plan Name)', VALUE_REQUIRED),
                'username'     => new external_value(PARAM_RAW, 'The username of the student', VALUE_REQUIRED),
                'role_id'      => new external_value(PARAM_INT, 'The Role ID (default to student)', VALUE_DEFAULT, 5),
                'period_name'  => new external_value(PARAM_TEXT, 'The name of the enrollment period (optional)', VALUE_DEFAULT, ''),
                'student_status' => new external_value(PARAM_TEXT, 'activo (default) or suspendido: status of the new learning plan rows. reactivar / suspender: only flips the existing row of this plan (and its dependent plans) suspendido to activo / activo to suspendido', VALUE_DEFAULT, 'activo'),
            )
        );
    }

    public static function execute($product_name, $username, $role_id = 5, $period_name = '', $student_status = 'activo') {
        global $DB, $CFG;

        // Defence-in-depth: Odoo integration WS. See unenroll_student.php
        // for the rationale. Enrols the user into a learning plan, which
        // is a state-changing operation. Require `manage_debug` at function
        // level so a future change to the service config cannot bypass it.
        require_capability('local/grupomakro_core:manage_debug', context_system::instance());

        $logfile = $CFG->dirroot . '/local/grupomakro_core/odoo_sync_debug.log';
        $logmsg = date('Y-m-d H:i:s') . " - Enroll request: username=$username, product=$product_name, role=$role_id, period=$period_name\n";

        // Safe Includes to prevent fatal 500 during WS discovery
        require_once($CFG->libdir . '/externallib.php');
        
        $add_learning_user_path_1 = $CFG->dirroot . '/local/sc_learningplans/external/user/add_learning_user.php';
        $add_learning_user_path_2 = $CFG->dirroot . '/sc_learningplans/external/user/add_learning_user.php';
        
        if (file_exists($add_learning_user_path_1)) {
            require_once($add_learning_user_path_1);
        } elseif (file_exists($add_learning_user_path_2)) {
            require_once($add_learning_user_path_2);
        } else {
            file_put_contents($logfile, $logmsg . " - ERROR: add_learning_user.php not found in typical plugin paths\n", FILE_APPEND);
            return ['status' => 'error', 'message' => 'Missing dependency: add_learning_user.php', 'learning_user_id' => 0, 'plan_id' => 0];
        }

        $progress_manager_path = $CFG->dirroot . '/local/grupomakro_core/classes/local/progress_manager.php';
        if (file_exists($progress_manager_path)) {
            require_once($progress_manager_path);
        }
        
        // Validation of parameters
        try {
            $params = self::validate_parameters(self::execute_parameters(), array(
                'product_name' => $product_name,
                'username'     => $username,
                'role_id'      => $role_id,
                'period_name'  => $period_name,
                'student_status' => $student_status
            ));
            // Se valida antes de escribir nada.
            if (!in_array($params['student_status'], ['activo', 'suspendido', 'reactivar', 'suspender'], true)) {
                throw new \invalid_parameter_exception('student_status debe ser activo, suspendido, reactivar o suspender');
            }
        } catch (\Throwable $e) {
            file_put_contents($logfile, $logmsg . " - VALIDATION ERROR: " . $e->getMessage() . "\n", FILE_APPEND);
            throw $e;
        }

        if (in_array($params['student_status'], ['reactivar', 'suspender'], true)) {
            $result = self::{$params['student_status'] === 'suspender' ? 'suspend' : 'reactivate'}($params['product_name'], $params['username']);
            file_put_contents($logfile, $logmsg . " - REACTIVAR: " . $result['message'] . "\n", FILE_APPEND);
            return $result;
        }

        $lookupUsername = \core_text::strtolower($params['username']);
        $user = $DB->get_record('user', ['username' => $lookupUsername, 'deleted' => 0, 'suspended' => 0]);
        if (!$user) {
            file_put_contents($logfile, $logmsg . " - ERROR: User not found ($lookupUsername)\n", FILE_APPEND);
            throw new moodle_exception('invaliduser', 'error', '', $params['username'] . " (mapped to $lookupUsername)");
        }

        // Status guard: block new enrolments when the student is in a
        // retirado/aplazado state. Operators must run the Renovar / reactivation
        // flow from the academic panel before they can be enrolled again.
        $blockingStatuses = $DB->get_records('local_learning_users',
            ['userid' => $user->id],
            '',
            'status'
        );
        $blockingCodes = [];
        foreach ($blockingStatuses as $lpu) {
            if (in_array($lpu->status, ['retirado', 'aplazado'], true)) {
                $blockingCodes[] = $lpu->status;
            }
        }
        if (!empty($blockingCodes)) {
            $stateLabel = implode('/', array_unique($blockingCodes));
            file_put_contents($logfile, $logmsg . " - ERROR: blocked by status ($stateLabel)\n", FILE_APPEND);
            return [
                'status' => 'error',
                'message' => get_string_manager()->get_string(
                    'enroll_blocked_retired_or_deferred',
                    'local_grupomakro_core',
                    (object)['name' => fullname($user), 'status' => $stateLabel],
                    'en'
                ) ?: "Cannot enroll student: their academic status is '$stateLabel'. They must be reactivated from the academic panel before being enrolled in new courses.",
                'learning_user_id' => 0,
                'plan_id' => 0,
            ];
        }

        // 1.1 Save the incoming period as "periodo_ingreso" custom profile field
        if (!empty($params['period_name'])) {
            $fieldid = $DB->get_field('user_info_field', 'id', ['shortname' => 'periodo_ingreso']);
            if ($fieldid) {
                $existingdata = $DB->get_record('user_info_data', ['userid' => $user->id, 'fieldid' => $fieldid]);
                if ($existingdata) {
                    $existingdata->data = trim($params['period_name']);
                    $DB->update_record('user_info_data', $existingdata);
                } else {
                    $newdata = new \stdClass();
                    $newdata->userid = $user->id;
                    $newdata->fieldid = $fieldid;
                    $newdata->data = trim($params['period_name']);
                    $newdata->dataformat = 0; // plain text
                    $DB->insert_record('user_info_data', $newdata);
                }
                file_put_contents($logfile, $logmsg . " - SUCCESS: Updated profile field periodo_ingreso for user $user->id\n", FILE_APPEND);
            }
        }

        // 2. Resolve Learning Plan
        // Using 'gmk_learning_plans' based on analysis, but it's an alias for 'local_learning_plans'
        // We query local_learning_plans directly.
        $plan = $DB->get_record('local_learning_plans', ['name' => $params['product_name']]);
        if (!$plan) {
            file_put_contents($logfile, $logmsg . " - ERROR: Plan not found (" . $params['product_name'] . ")\n", FILE_APPEND);
            // Try partial match or handle "Course Name" vs "Plan Name" mismatch if strictly needed.
            // For now, strict name match is assumed per requirements.
            throw new moodle_exception('invalidlearningplan', 'local_grupomakro_core', '', $params['product_name']);
        }

        // 3. Resolve Period (Try to match period_name if provided)
        $current_period_id = 0;
        if (!empty($params['period_name'])) {
            // Check if period name exists (case insensitive)
            $sql = "SELECT id FROM {local_learning_periods} WHERE learningplanid = ? AND LOWER(name) = LOWER(?)";
            $named_period = $DB->get_record_sql($sql, [$plan->id, \core_text::strtolower(trim($params['period_name']))]);
            if ($named_period) {
                $current_period_id = $named_period->id;
                file_put_contents($logfile, $logmsg . " - SUCCESS: Matched requested period (" . $params['period_name'] . ") with ID $current_period_id\n", FILE_APPEND);
            } else {
                file_put_contents($logfile, $logmsg . " - WARNING: Requested period (" . $params['period_name'] . ") not found for plan $plan->id. Falling back to active period.\n", FILE_APPEND);
            }
        }

        // 3.1 Fallback to Active Period in Course (within first 2 months / 60 days)
        $academic_period_id = 0;
        
        // Find academic period by name if provided (e.g., 2026-I)
        if (!empty($params['period_name'])) {
            $acad = $DB->get_record('gmk_academic_periods', ['name' => trim($params['period_name'])]);
            if ($acad) {
                $academic_period_id = $acad->id;
            }
        }

        $now = time();
        $twomonths = 60 * 24 * 3600;
        $sql_active = "SELECT * FROM {gmk_academic_periods} WHERE status = 1 AND startdate <= ? AND ? <= (startdate + ?) ORDER BY startdate DESC";
        $active_acad_period = $DB->get_records_sql($sql_active, [$now, $now, $twomonths], 0, 1);
        $active_name = '';

        if ($active_acad_period) {
            $active_record = reset($active_acad_period);
            $active_name = $active_record->name;
            
            // If we didn't find the academic period by the requested name, fallback to the active one
            if (!$academic_period_id) {
                $academic_period_id = $active_record->id;
            }
        }

        if (!$current_period_id && $active_name) {
            $sql = "SELECT id FROM {local_learning_periods} WHERE learningplanid = ? AND LOWER(name) = LOWER(?)";
            $active_period = $DB->get_record_sql($sql, [$plan->id, \core_text::strtolower(trim($active_name))]);
            
            if ($active_period) {
                $current_period_id = $active_period->id;
                file_put_contents($logfile, $logmsg . " - INFO: Handled active fallback period (" . $active_name . ") with ID $current_period_id\n", FILE_APPEND);
            }
        }

        // 3.2 Ultimate Fallback: First period of the plan
        if (!$current_period_id) {
            $first_period = $DB->get_records('local_learning_periods', ['learningplanid' => $plan->id], 'id ASC', '*', 0, 1);
            if (!$first_period) {
                file_put_contents($logfile, $logmsg . " - ERROR: No periods found for plan (" . $plan->id . ")\n", FILE_APPEND);
                throw new moodle_exception('noperiodsfound', 'local_grupomakro_core', '', $params['product_name']);
            }
            $current_period_id = reset($first_period)->id;
            file_put_contents($logfile, $logmsg . " - INFO: Handled default first period with ID $current_period_id\n", FILE_APPEND);
        }

        // Filas que el alumno ya tenia: el estado pedido solo se aplica a las que cree esta alta.
        $previous_ids = $DB->get_fieldset_select('local_learning_users', 'id', 'userid = ?', [$user->id]);

        // 4. Enroll User using sc_learningplans logic
        // This ensures all event triggers (progress creation, etc.) happen correctly.
        try {
            // We use the external class from sc_learningplans directly
            // \add_learning_user_external is defined in the included file.
            $result = \add_learning_user_external::add_learning_user(
                $plan->id,
                $user->id,
                $params['role_id'],
                $current_period_id,
                '' // Group name (optional)
            );
            
            // 4.1 Alta de un alumno con contrato suspendido: conserva el portal, pero su inscripcion no debe contar como
            // activa (planificacion academica). Incluye las filas de planes dependientes (p. ej. TPC) creadas por esta alta.
            if ($params['student_status'] === 'suspendido') {
                $all_ids = $DB->get_fieldset_select('local_learning_users', 'id', 'userid = ?', [$user->id]);
                foreach (array_diff($all_ids, $previous_ids) as $new_id) {
                    $DB->set_field('local_learning_users', 'status', 'suspendido', ['id' => $new_id]);
                }
                file_put_contents($logfile, $logmsg . " - INFO: New learning plan rows created as suspendido\n", FILE_APPEND);
            }

            // 5. Explicitly initialize the progress grid via the new progress_manager architecture
            if (class_exists('local_grupomakro_progress_manager')) {
                \local_grupomakro_progress_manager::create_learningplan_user_progress($user->id, $plan->id, $params['role_id']);
                file_put_contents($logfile, $logmsg . " - SUCCESS: Progress grid initialized\n", FILE_APPEND);
            } else {
                file_put_contents($logfile, $logmsg . " - WARNING: local_grupomakro_progress_manager not found, grid might be empty\n", FILE_APPEND);
            }

            // 6. Explicitly set currentsubperiodid to the first subperiod (Bimestre 1) and academicperiodid
            $first_subperiod = $DB->get_records('local_learning_subperiods', ['learningplanid' => $plan->id], 'position ASC, id ASC', '*', 0, 1);
            $llu_record = $DB->get_record('local_learning_users', ['id' => $result['id']]);
            if ($llu_record) {
                if ($first_subperiod) {
                    $subperiod = reset($first_subperiod);
                    $llu_record->currentsubperiodid = $subperiod->id;
                    file_put_contents($logfile, $logmsg . " - SUCCESS: Assigned subperiod " . $subperiod->name . " (ID: $subperiod->id)\n", FILE_APPEND);
                }
                
                if ($academic_period_id) {
                    $llu_record->academicperiodid = $academic_period_id;
                    file_put_contents($logfile, $logmsg . " - SUCCESS: Assigned academic period $academic_period_id\n", FILE_APPEND);
                }
                
                $DB->update_record('local_learning_users', $llu_record);
            }
            
            file_put_contents($logfile, $logmsg . " - SUCCESS: User enrolled, learning_user_id=" . $result['id'] . "\n", FILE_APPEND);
            
            return [
                'status' => 'success',
                'message' => 'User enrolled successfully',
                'learning_user_id' => $result['id'],
                'plan_id' => $plan->id
            ];

        } catch (\coding_exception $e) {
            // Moodle throws coding_exception when a component's version.php is missing.
            // Log the full trace so we know exactly which component is the culprit.
            $trace = $e->getTraceAsString();
            $detail = $e->getMessage() . ' | Trace: ' . substr($trace, 0, 800);
            file_put_contents($logfile, $logmsg . " - ERROR: CODING EXCEPTION (version.php?) " . $detail . "\n", FILE_APPEND);
            return [
                'status' => 'error',
                'message' => 'Moodle component error: ' . $e->getMessage() . ' (check odoo_sync_debug.log for the component name)',
                'learning_user_id' => 0,
                'plan_id' => 0
            ];
        } catch (moodle_exception $e) {
            if ($e->errorcode == 'learninguserexist') {
                file_put_contents($logfile, $logmsg . " - WARNING: learninguserexist\n", FILE_APPEND);
                return [
                    'status' => 'warning',
                    'message' => 'User already enrolled in this plan',
                    'learning_user_id' => 0,
                    'plan_id' => $plan->id
                ];
            }
            file_put_contents($logfile, $logmsg . " - ERROR: MOODLE EXCEPTION " . $e->getMessage() . "\n", FILE_APPEND);
            return [
                'status' => 'error',
                'message' => $e->getMessage(),
                'learning_user_id' => 0,
                'plan_id' => 0
            ];
        } catch (\Throwable $e) {
            $trace = $e->getTraceAsString();
            file_put_contents($logfile, $logmsg . " - ERROR: FATAL THROWABLE " . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine() . ' | Trace: ' . substr($trace, 0, 800) . "\n", FILE_APPEND);
            return [
                'status' => 'error',
                'message' => 'PHP Fatal Error: ' . $e->getMessage(),
                'learning_user_id' => 0,
                'plan_id' => 0
            ];
        }
    }

    /**
     * El alumno suspendido volvió: sus filas de ESTE plan y de sus planes dependientes (p. ej. TPC) pasan de
     * suspendido a activo. Ningún otro estado cambia, no se crean filas ni se tocan matrículas, cursos o la cuenta.
     */
    private static function reactivate($product_name, $username) {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/local/grupomakro_core/pages/absence_helpers.php');

        $user = $DB->get_record('user', ['username' => \core_text::strtolower($username), 'deleted' => 0]);
        if (!$user) {
            throw new moodle_exception('invaliduser', 'error', '', $username);
        }
        $plan = $DB->get_record('local_learning_plans', ['name' => $product_name]);
        if (!$plan) {
            throw new moodle_exception('invalidlearningplan', 'local_grupomakro_core', '', $product_name);
        }

        $planids = self::with_dependents((int)$plan->id);
        // El contrato volvió: si además está inactivo por inasistencia, al levantarse esa restricción vuelve también este plan.
        absd_set_contract_suspended_plans((int)$user->id,
            array_diff(absd_contract_suspended_plans((int)$user->id), $planids));

        $rows = $DB->get_records('local_learning_users', ['userid' => $user->id, 'learningplanid' => $plan->id], 'id');
        $own = reset($rows);
        // Los dependientes solo vuelven junto con su carrera: si ella no estaba suspendida, no se toca nada.
        if (!$own || $own->status !== 'suspendido') {
            return [
                'status' => 'warning',
                'message' => $own ? "Sin cambios: la inscripción está en '{$own->status}'" : 'Sin cambios: no está inscrito en este plan',
                'learning_user_id' => $own ? (int)$own->id : 0,
                'plan_id' => (int)$plan->id,
            ];
        }

        // Inactivo por inasistencia: volver a tener contrato no levanta esa restriccion. La levanta la revision diaria
        // de ausencias cuando el alumno tiene otra vez una clase en curso sin bloqueo (absd_lift_absence_restriction_if_due).
        if (absd_is_absence_restricted((int)$user->id)) {
            return [
                'status' => 'warning',
                'message' => 'Sin cambios: el alumno está inactivo por inasistencia; vuelve a activo cuando tenga una clase en curso sin bloqueo',
                'learning_user_id' => (int)$own->id,
                'plan_id' => (int)$plan->id,
            ];
        }

        [$insql, $inparams] = $DB->get_in_or_equal($planids);
        $select = "userid = ? AND userrolename = 'student' AND status = 'suspendido' AND learningplanid $insql";
        $ids = $DB->get_fieldset_select('local_learning_users', 'id', $select, array_merge([$user->id], $inparams));
        $transaction = $DB->start_delegated_transaction();
        foreach ($ids as $id) {
            $DB->update_record('local_learning_users', (object)['id' => $id, 'status' => 'activo', 'timemodified' => time()]);
        }
        $transaction->allow_commit();

        return [
            'status' => 'success',
            'message' => count($ids) . ' inscripción(es) de suspendido a activo'
                . ($user->suspended ? '; ojo: la cuenta de Moodle sigue suspendida' : ''),
            'learning_user_id' => (int)$own->id,
            'plan_id' => (int)$plan->id,
        ];
    }

    /** @return int[] el plan y sus planes dependientes (p. ej. TPC). */
    private static function with_dependents($planid) {
        global $DB;
        $planids = [(int)$planid];
        for ($i = 0; $i < count($planids); $i++) {
            $deps = $DB->get_fieldset_select('local_learningplan_deps', 'dependentplanid', 'learningplanid = ?', [$planids[$i]]);
            $planids = array_values(array_unique(array_merge($planids, array_map('intval', $deps))));
        }
        return $planids;
    }

    /**
     * El contrato de esta carrera quedó suspendido en Odoo: su fila, y las de sus planes dependientes que ninguna otra
     * carrera activa use, pasan de activo a suspendido. No toca la cuenta, el perfil, las matrículas, las clases ni
     * las notas, ni pisa otros estados (retirado, egresado...).
     */
    private static function suspend($product_name, $username) {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/local/grupomakro_core/pages/absence_helpers.php');

        $user = $DB->get_record('user', ['username' => \core_text::strtolower($username), 'deleted' => 0]);
        if (!$user) {
            throw new moodle_exception('invaliduser', 'error', '', $username);
        }
        $plan = $DB->get_record('local_learning_plans', ['name' => $product_name]);
        if (!$plan) {
            throw new moodle_exception('invalidlearningplan', 'local_grupomakro_core', '', $product_name);
        }

        $rows = $DB->get_records('local_learning_users', ['userid' => $user->id, 'userrolename' => 'student'], 'id');
        $active = [];
        $own = null;
        foreach ($rows as $row) {
            if ((int)$row->learningplanid === (int)$plan->id && !$own) {
                $own = $row;
            }
            if ((string)$row->status === '' || $row->status === 'activo') {
                $active[(int)$row->id] = (int)$row->learningplanid;
            }
        }
        if (!$own || !in_array($own->status, ['', null, 'activo', 'suspendido'], true)) {
            return [
                'status' => 'warning',
                'message' => $own ? "Sin cambios: la inscripción está en '{$own->status}'" : 'Sin cambios: no está inscrito en este plan',
                'learning_user_id' => $own ? (int)$own->id : 0,
                'plan_id' => (int)$plan->id,
            ];
        }

        $planids = self::with_dependents((int)$plan->id);
        foreach (array_diff($active, $planids) as $otherplan) {
            $planids = array_diff($planids, self::with_dependents($otherplan));
        }
        $ids = array_keys(array_intersect($active, $planids));
        $transaction = $DB->start_delegated_transaction();
        // Marca para que levantar una inasistencia no reactive por error lo que suspendió el contrato.
        absd_set_contract_suspended_plans((int)$user->id,
            array_merge(absd_contract_suspended_plans((int)$user->id), $planids));
        foreach ($ids as $id) {
            $DB->update_record('local_learning_users', (object)['id' => $id, 'status' => 'suspendido', 'timemodified' => time()]);
        }
        $transaction->allow_commit();

        return [
            'status' => $ids ? 'success' : 'warning',
            'message' => $ids ? count($ids) . ' inscripción(es) de activo a suspendido' : 'Sin cambios: la inscripción ya estaba suspendida',
            'learning_user_id' => (int)$own->id,
            'plan_id' => (int)$plan->id,
        ];
    }

    public static function execute_returns() {
        return new external_single_structure(
            array(
                'status' => new external_value(PARAM_TEXT, 'Status of the operation (success, warning, error)'),
                'message' => new external_value(PARAM_TEXT, 'Result message'),
                'learning_user_id' => new external_value(PARAM_INT, 'ID of the learning user record created'),
                'plan_id' => new external_value(PARAM_INT, 'ID of the learning plan')
            )
        );
    }
}
