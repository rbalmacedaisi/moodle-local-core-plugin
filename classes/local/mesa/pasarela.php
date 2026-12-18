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

    /** Rol de sistema con el que el personal de la v332 que tiene mesa.ajustes (TI y Dirección Académica) configura la mesa. */
    const ROL_GESTOR = 'v332mesagestor';
    const CAPS_GESTOR = ['local/grupomakro_core:support_manage', 'local/grupomakro_core:support_assistant'];

    /**
     * Da o quita el rol de gestión de la mesa según el permiso mesa.ajustes de la v332 (la API lo manda en cada
     * vínculo). El rol se crea la primera vez. Solo toca este rol: los demás roles de la persona en Moodle no cambian.
     */
    public static function gestor(int $userid, bool $dar): void {
        global $DB;
        $ctx = \context_system::instance();
        $rolid = $DB->get_field('role', 'id', ['shortname' => self::ROL_GESTOR]);
        if (!$rolid) {
            if (!$dar) {
                return;
            }
            $rolid = create_role('Gestión de la mesa de ayuda (v332)', self::ROL_GESTOR,
                'Lo asigna la API ISI al personal con el permiso mesa.ajustes de la v332 (TI y Dirección Académica).');
            set_role_contextlevels($rolid, [CONTEXT_SYSTEM]);
            foreach (self::CAPS_GESTOR as $cap) {
                assign_capability($cap, CAP_ALLOW, $rolid, $ctx->id, true);
            }
            $ctx->mark_dirty();
        }
        $tiene = $DB->record_exists('role_assignments', ['roleid' => $rolid, 'contextid' => $ctx->id, 'userid' => $userid]);
        if ($dar && !$tiene) {
            role_assign($rolid, $userid, $ctx->id, 'local_grupomakro_core');
        } else if (!$dar && $tiene) {
            role_unassign($rolid, $userid, $ctx->id, 'local_grupomakro_core');
        }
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
