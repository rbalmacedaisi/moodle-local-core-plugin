<?php
// H14 · Mesa de ayuda en la v332. Solo para el servicio de la API ISI (capacidad mesa_actuar_como):
// la API ejecuta la mesa de ayuda de Moodle (local_grupomakro_support_*) como la persona de la v332.
defined('MOODLE_INTERNAL') || die();

return [
    'local_grupomakro_mesa_paso' => [
        'classname' => 'local_grupomakro_core\external\mesa\paso',
        'methodname' => 'execute',
        'description' => 'H14 · ejecuta un WS local_grupomakro_support_* como el usuario de la v332 (API ISI).',
        'type' => 'write',
        'capabilities' => 'local/grupomakro_core:mesa_actuar_como',
        'ajax' => false,
    ],
    'local_grupomakro_mesa_usuario' => [
        'classname' => 'local_grupomakro_core\external\mesa\usuario',
        'methodname' => 'execute',
        'description' => 'H14 · usuario de Moodle del personal de la v332 (por correo; lo crea con nologin si se pide).',
        'type' => 'write',
        'capabilities' => 'local/grupomakro_core:mesa_actuar_como',
        'ajax' => false,
    ],
    'local_grupomakro_mesa_adjunto' => [
        'classname' => 'local_grupomakro_core\external\mesa\adjunto',
        'methodname' => 'execute',
        'description' => 'H14 · sube o quita un adjunto del chat de un ticket (como support_upload.php).',
        'type' => 'write',
        'capabilities' => 'local/grupomakro_core:mesa_actuar_como',
        'ajax' => false,
    ],
    'local_grupomakro_mesa_archivo' => [
        'classname' => 'local_grupomakro_core\external\mesa\archivo',
        'methodname' => 'execute',
        'description' => 'H14 · entrega un adjunto de un ticket si el usuario puede verlo (como support_file.php).',
        'type' => 'read',
        'capabilities' => 'local/grupomakro_core:mesa_actuar_como',
        'ajax' => false,
    ],
];
