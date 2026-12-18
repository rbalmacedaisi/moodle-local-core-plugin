<?php
// This file is part of local_grupomakro_core. Aula virtual v332 (hilo H7).

namespace local_grupomakro_core\aula;

defined('MOODLE_INTERNAL') || die();

/**
 * Quién actúa y con qué rol.
 */
class actor {
    /** @var int id de usuario de Moodle */
    public $userid;
    /** @var string rol v332 (docente, alumno, academico, gerencia, ti, registros...) o '' */
    public $rol;

    /** Roles que pueden ver (no operar) cualquier grupo. */
    const ROLES_SUPERVISION = ['academico', 'gerencia', 'ti', 'registros', 'dev'];

    /** @var string nombre de la persona de la v332 (solo lo fija el usuario de servicio) */
    public $nombre = '';

    public function __construct(int $userid, string $rol = '') {
        $this->userid = $userid;
        $this->rol = $rol;
    }

    /**
     * Resuelve el actor. Si el que llama es la API ISI (capacidad aula_actuar_como)
     * puede actuar como otro usuario y declarar el rol v332; si no, el actor es
     * el usuario de la sesión y su rol sale de sus capacidades.
     */
    public static function resolver(int $actorid = 0, string $rol = ''): actor {
        global $USER;
        $sys = \context_system::instance();
        $esservicio = has_capability('local/grupomakro_core:aula_actuar_como', $sys);
        if ($esservicio) {
            // Personal de la v332 sin usuario en Moodle (Académico, Gerencia): actúa el servicio con su rol.
            if ($actorid > 0 && !\core_user::get_user($actorid)) {
                throw new regla_exception('actor', 'El usuario que actúa no existe en Moodle');
            }
            return new actor($actorid > 0 ? $actorid : (int)$USER->id, clean_param($rol, PARAM_ALPHANUMEXT));
        }
        if ($actorid > 0 && (int)$actorid !== (int)$USER->id) {
            throw new \required_capability_exception($sys, 'local/grupomakro_core:aula_actuar_como', 'nopermissions', '');
        }
        $r = '';
        if (has_capability('local/grupomakro_core:aula_aprobar_modulos', $sys)) {
            $r = 'academico';
        }
        return new actor((int)$USER->id, $r);
    }

    public function supervisa(): bool {
        return in_array($this->rol, self::ROLES_SUPERVISION, true);
    }

    /**
     * Ejecuta $fn como el usuario del actor (permisos de Moodle incluidos) y
     * restaura el usuario original. Se usa para lo que el alumno hace en
     * persona (entregar una tarea), de modo que Moodle aplique sus propias reglas.
     */
    public function como(callable $fn) {
        global $USER;
        if ((int)$USER->id === (int)$this->userid) {
            return $fn();
        }
        $anterior = $USER;
        $usuario = \core_user::get_user($this->userid, '*', MUST_EXIST);
        \core\session\manager::set_user($usuario);
        try {
            return $fn();
        } finally {
            \core\session\manager::set_user($anterior);
        }
    }
}
