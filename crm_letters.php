<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Cartas pedidas por el CRM (Sofia, asesora virtual) a nombre del estudiante (20261001143).
 *
 * POST JSON, cabecera X-Webhook-Token = crm_letters_token:
 *  - {"action":"create","username":"8-123-456","type":"credito_ifarhu","observation":"...","crm_ref":"lead:220463"}
 *    Crea la solicitud como si la hubiera hecho el estudiante: entra a la bandeja de cartas, al tablero
 *    y a sus plazos. Si ya hay una abierta del mismo tipo devuelve esa (idempotente).
 *  - {"action":"status","ids":[12,13]} -> estado de cada solicitud, para que el CRM avise a la persona.
 *
 * @package    local_grupomakro_core
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('AJAX_SCRIPT', true);
define('NO_MOODLE_COOKIES', true);
require_once(__DIR__ . '/../../config.php');

use local_grupomakro_core\local\letters\manager;

header('Content-Type: application/json');

/**
 * Responde y termina.
 *
 * @param int $code
 * @param array $body
 */
function local_grupomakro_core_crm_letters_out(int $code, array $body): void {
    http_response_code($code);
    echo json_encode($body);
    exit;
}

try {
    $headers = function_exists('getallheaders') ? array_change_key_case(getallheaders(), CASE_LOWER) : [];
    $provided = trim((string)($headers['x-webhook-token'] ?? ''));
    $configured = (string)get_config('local_grupomakro_core', 'crm_letters_token');
    if ($configured === '' || $provided === '' || !hash_equals($configured, $provided)) {
        local_grupomakro_core_crm_letters_out(401, ['success' => false, 'error' => 'invalid_token']);
    }
    $payload = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($payload)) {
        local_grupomakro_core_crm_letters_out(400, ['success' => false, 'error' => 'invalid_payload']);
    }
    $action = (string)($payload['action'] ?? '');

    if ($action === 'status') {
        $ids = array_values(array_filter(array_map('intval', (array)($payload['ids'] ?? []))));
        $out = [];
        if ($ids) {
            [$in, $params] = $DB->get_in_or_equal(array_slice($ids, 0, 200));
            $labels = manager::get_status_labels();
            foreach ($DB->get_records_select('gmk_letter_request', "id $in", $params, '',
                    'id, status, rejection_reason, cancel_reason, timemodified') as $r) {
                $out[] = [
                    'id' => (int)$r->id,
                    'status' => (string)$r->status,
                    'statuslabel' => (string)($labels[$r->status] ?? $r->status),
                    'reason' => (string)($r->rejection_reason ?: $r->cancel_reason ?: ''),
                    'timemodified' => (int)$r->timemodified,
                ];
            }
        }
        local_grupomakro_core_crm_letters_out(200, ['success' => true, 'requests' => $out]);
    }

    if ($action !== 'create') {
        local_grupomakro_core_crm_letters_out(400, ['success' => false, 'error' => 'invalid_action']);
    }
    $username = core_text::strtolower(trim((string)($payload['username'] ?? '')));
    $code = trim((string)($payload['type'] ?? ''));
    $crmref = core_text::substr(trim((string)($payload['crm_ref'] ?? '')), 0, 100);
    if ($username === '' || $code === '') {
        local_grupomakro_core_crm_letters_out(400, ['success' => false, 'error' => 'missing_fields']);
    }
    $user = $DB->get_record('user', ['username' => $username, 'deleted' => 0, 'mnethostid' => $CFG->mnet_localhost_id],
        'id, suspended');
    if (!$user) {
        local_grupomakro_core_crm_letters_out(404, ['success' => false, 'error' => 'user_not_found']);
    }
    $type = $DB->get_record('gmk_letter_type', ['code' => $code, 'active' => 1], 'id');
    if (!$type) {
        local_grupomakro_core_crm_letters_out(404, ['success' => false, 'error' => 'letter_type_not_found']);
    }

    // Abierta del mismo tipo: se devuelve esa (el CRM puede reintentar sin duplicar).
    [$openin, $openparams] = $DB->get_in_or_equal(manager::OPEN_STATUSES, SQL_PARAMS_NAMED, 'os');
    $open = $DB->get_records_select('gmk_letter_request', "userid = :u AND lettertypeid = :t AND status $openin",
        ['u' => (int)$user->id, 't' => (int)$type->id] + $openparams, 'id DESC', 'id, status', 0, 1);
    if ($open) {
        $r = reset($open);
        local_grupomakro_core_crm_letters_out(200, ['success' => true, 'existing' => true, 'id' => (int)$r->id,
            'status' => (string)$r->status]);
    }

    $observation = trim('Solicitada por Sofía (asesora virtual, CRM). ' . (string)($payload['observation'] ?? ''));
    $detail = manager::create_request((int)$user->id, (int)$type->id, $observation);
    $requestid = (int)$detail['id'];
    $DB->set_field('gmk_letter_request', 'extra_data', json_encode(['crm_ref' => $crmref, 'via' => 'crm']),
        ['id' => $requestid]);
    manager::log('crm_created', $requestid, null, (string)$detail['status'],
        'Solicitud creada por el CRM (Sofía) a nombre del estudiante', 0, ['crm_ref' => $crmref]);
    local_grupomakro_core_crm_letters_out(200, ['success' => true, 'existing' => false, 'id' => $requestid,
        'status' => (string)$detail['status']]);
} catch (Throwable $e) {
    local_grupomakro_core_crm_letters_out(500, ['success' => false, 'error' => $e->getMessage()]);
}
