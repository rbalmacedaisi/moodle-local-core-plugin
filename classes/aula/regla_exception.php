<?php
// This file is part of local_grupomakro_core. Aula virtual v332 (hilo H7).

namespace local_grupomakro_core\aula;

defined('MOODLE_INTERNAL') || die();

/**
 * Error de regla de negocio: la API ISI lo traduce a 409/403 con el mensaje tal cual.
 */
class regla_exception extends \moodle_exception {
    /** @var string código corto para la API */
    public $codigo;

    public function __construct(string $codigo, string $mensaje) {
        $this->codigo = $codigo;
        parent::__construct('generalexceptionmessage', 'error', '', $mensaje, $codigo);
        // Los web services devuelven errorcode y message: la API ISI lee aula_<codigo> sin depender del modo depuración.
        $this->errorcode = 'aula_' . $codigo;
        // Sin el prefijo «Excepción - » de generalexceptionmessage: el mensaje de la regla v332 tal cual.
        $this->message = $mensaje;
    }
}
