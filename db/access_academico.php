<?php
// H6 · Capacidad del usuario de servicio de la API ISI. db/access.php la incorpora con una línea:
//   $capabilities = array_merge($capabilities, require(__DIR__ . '/access_academico.php'));
defined('MOODLE_INTERNAL') || die();
return [
    'local/grupomakro_core:academico_api' => [
        'riskbitmask' => RISK_DATALOSS | RISK_PERSONAL,
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => ['manager' => CAP_ALLOW],
    ],
];
