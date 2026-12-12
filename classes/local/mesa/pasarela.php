<?php
// This file is part of local_grupomakro_core. Mesa de ayuda en la v332 (hilo H14).

namespace local_grupomakro_core\local\mesa;

defined('MOODLE_INTERNAL') || die();

/**
 * La API ISI (usuario de servicio con la capacidad mesa_actuar_como) ejecuta la mesa de
 * ayuda de Moodle COMO el usuario de la v332 que pidió la acción. El motor (support\manager)
 * no cambia: decide acceso, estados, asignación, semáforo y avisos con ese usuario, igual
 * que cuando la persona usa el portal o la bandeja de Moodle.
 */
class pasarela {

    const CAPACIDAD = 'local/grupomakro_core:mesa_actuar_como';

    /** @var int usuario del personal de la v332 por el que actúa la API ahora (0 = ninguno) */
    private static $personal = 0;

    /** Si $userid es personal de la v332 en la llamada en curso (manager::is_teacher lo consulta). */
    public static function es_personal(int $userid): bool {
        return $userid > 0 && self::$personal === $userid;
    }

    /** Solo las funciones de la mesa de ayuda (local_grupomakro_support_*). */
    public static function funcion_permitida(string $fn): bool {
        return (bool)preg_match('/^local_grupomakro_support_[a-z_]+$/', $fn);
    }

    public static function exigir_servicio(): void {
        require_capability(self::CAPACIDAD, \context_system::instance());
    }

    /** Usuario de Moodle válido para actuar (existe, no borrado, no invitado). */
    public static function usuario(int $userid): \stdClass {
        $u = \core_user::get_user($userid);
        if (!$u || !empty($u->deleted) || isguestuser($u) || (int)$u->id <= 0) {
            throw new \moodle_exception('invaliduser');
        }
        return $u;
    }

    /** Ejecuta $fn con $USER = $userid y restaura el usuario de servicio. */
    public static function como(int $userid, callable $fn, bool $personal = false) {
        global $USER;
        $anterior = $USER;
        $usuario = self::usuario($userid);
        \core\session\manager::set_user($usuario);
        self::$personal = $personal ? (int)$usuario->id : 0;
        \local_grupomakro_core\local\support\manager::reset_caches();
        try {
            return $fn();
        } finally {
            self::$personal = 0;
            \core\session\manager::set_user($anterior);
            \local_grupomakro_core\local\support\manager::reset_caches();
        }
    }
}
