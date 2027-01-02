<?php
// Modulos independientes desde la ficha del alumno de la v332 (Ramiro, 28-dic-2026).
// Las reglas son las de Gestion de Modulos (enroll_module, module_invoice_manager y withdraw_student): aqui solo se
// exponen a la API ISI. La factura la crea la API en SU Odoo (no por el proxy Express): por eso la solicitud nace sin
// factura y se le anotan despues el id y el numero.
namespace local_grupomakro_core\external\academico;

use external_api;
use external_function_parameters;
use external_single_structure;
use external_value;
use context_system;
use local_grupomakro_core\local\module_invoice_manager;

defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/externallib.php');

class modulo extends external_api {
    /** Contexto y permiso comunes a los cinco WS. */
    private static function exigir(): void {
        $ctx = context_system::instance();
        self::validate_context($ctx);
        require_capability('local/grupomakro_core:academico_api', $ctx);
    }

    private static function retorno(array $extra = []): external_single_structure {
        return new external_single_structure([
            'ok' => new external_value(PARAM_BOOL, 'true si se hizo'),
            'mensaje' => new external_value(PARAM_TEXT, 'Resultado o motivo'),
        ] + $extra);
    }

    /** Solicitud de la que se habla, o rechazo claro. */
    private static function solicitud(int $id): \stdClass {
        global $DB;
        $r = $DB->get_record('gmk_module_invoice_requests', ['id' => $id]);
        if (!$r) {
            throw new \invalid_parameter_exception('No existe la solicitud de módulo ' . $id);
        }
        return $r;
    }

    // ---- 1. Inscribir -------------------------------------------------------------------------------------------
    public static function inscribir_parameters() {
        return new external_function_parameters([
            'userid' => new external_value(PARAM_INT, 'Alumno'),
            'courseid' => new external_value(PARAM_INT, 'Curso de la asignatura'),
            'learningplanid' => new external_value(PARAM_INT, 'Plan (0 = el activo que tenga el curso)', VALUE_DEFAULT, 0),
            'sinfactura' => new external_value(PARAM_BOOL, 'true = no se factura; false = exige una solicitud pagada', VALUE_DEFAULT, false),
        ]);
    }

    public static function inscribir($userid, $courseid, $learningplanid = 0, $sinfactura = false) {
        $p = self::validate_parameters(self::inscribir_parameters(),
            compact('userid', 'courseid', 'learningplanid', 'sinfactura'));
        self::exigir();
        $r = \local_grupomakro_core\external\schedule\enroll_module::execute(
            $p['userid'], $p['courseid'], $p['learningplanid'], $p['sinfactura']);
        return [
            'ok' => $r['status'] !== 'error',
            'mensaje' => trim(strip_tags((string)$r['message'])),
            'yaestaba' => $r['status'] === 'warning',
            'plazo' => (int)($r['duedate'] ?? 0),
        ];
    }

    public static function inscribir_returns() {
        return self::retorno([
            'yaestaba' => new external_value(PARAM_BOOL, 'Ya estaba inscrito'),
            'plazo' => new external_value(PARAM_INT, 'Fecha límite (unix), 0 si no aplica'),
        ]);
    }

    // ---- 2. Solicitar (con factura) -----------------------------------------------------------------------------
    public static function solicitar_parameters() {
        return new external_function_parameters([
            'userid' => new external_value(PARAM_INT, 'Alumno'),
            'courseid' => new external_value(PARAM_INT, 'Curso de la asignatura'),
            'learningplanid' => new external_value(PARAM_INT, 'Plan del alumno', VALUE_DEFAULT, 0),
            'tipo' => new external_value(PARAM_ALPHANUMEXT, 'tronco_comun | materias_especializadas'),
        ]);
    }

    public static function solicitar($userid, $courseid, $learningplanid, $tipo) {
        global $USER;
        $p = self::validate_parameters(self::solicitar_parameters(), compact('userid', 'courseid', 'learningplanid', 'tipo'));
        self::exigir();
        require_capability('local/grupomakro_core:manage_modules', context_system::instance());
        $r = module_invoice_manager::create_request($p['userid'], $p['courseid'], $p['learningplanid'], $p['tipo'],
            (int)$USER->id, false);
        $s = $r['request'];
        // Una solicitud que se quedo sin factura (Odoo no respondio) se retoma en vez de rechazarse.
        $retomada = !$r['ok'] && $s && $s->status === 'pending_payment' && empty($s->invoice_id);
        $tipofinal = $s ? (string)$s->module_type : $p['tipo'];
        return [
            'ok' => $r['ok'] || $retomada,
            'mensaje' => $r['ok'] || $retomada ? '' : (string)$r['error'],
            'solicitudid' => $s ? (int)$s->id : 0,
            'monto' => $s ? (float)$s->amount : 0.0,
            'producto' => module_invoice_manager::product_id_for_type($tipofinal),
            'tipo' => $tipofinal,
        ];
    }

    public static function solicitar_returns() {
        return self::retorno([
            'solicitudid' => new external_value(PARAM_INT, 'gmk_module_invoice_requests.id (0 si no hay)'),
            'monto' => new external_value(PARAM_FLOAT, 'Monto por facturar'),
            'producto' => new external_value(PARAM_INT, 'Producto de Odoo'),
            'tipo' => new external_value(PARAM_ALPHANUMEXT, 'Tipo de módulo'),
        ]);
    }

    // ---- 3. Anotar la factura -----------------------------------------------------------------------------------
    public static function factura_parameters() {
        return new external_function_parameters([
            'solicitudid' => new external_value(PARAM_INT, 'Solicitud'),
            'facturaid' => new external_value(PARAM_INT, 'account.move.id de Odoo'),
            'numero' => new external_value(PARAM_TEXT, 'Número de la factura'),
            'enlace' => new external_value(PARAM_RAW_TRIMMED, 'Enlace del portal de pago', VALUE_DEFAULT, ''),
        ]);
    }

    public static function factura($solicitudid, $facturaid, $numero, $enlace = '') {
        global $DB;
        $p = self::validate_parameters(self::factura_parameters(), compact('solicitudid', 'facturaid', 'numero', 'enlace'));
        self::exigir();
        $s = self::solicitud($p['solicitudid']);
        if (!empty($s->invoice_id) && (string)$s->invoice_id !== (string)$p['facturaid']) {
            return ['ok' => false, 'mensaje' => 'La solicitud ya tiene la factura ' . $s->invoice_number];
        }
        $DB->update_record('gmk_module_invoice_requests', (object)[
            'id' => $s->id,
            'invoice_extref' => module_invoice_manager::MODULE_REF_PREFIX . $s->id,
            'invoice_id' => (string)$p['facturaid'],
            'invoice_number' => \core_text::substr($p['numero'], 0, 64),
            'payment_link' => \core_text::substr($p['enlace'], 0, 1333),
            'timemodified' => time(),
        ]);
        return ['ok' => true, 'mensaje' => ''];
    }

    public static function factura_returns() {
        return self::retorno();
    }

    // ---- 4. Pagada ----------------------------------------------------------------------------------------------
    public static function pagada_parameters() {
        return new external_function_parameters(['solicitudid' => new external_value(PARAM_INT, 'Solicitud')]);
    }

    public static function pagada($solicitudid) {
        $p = self::validate_parameters(self::pagada_parameters(), compact('solicitudid'));
        self::exigir();
        $s = self::solicitud($p['solicitudid']);
        if (in_array($s->status, ['paid', 'enrolled'], true)) {
            return ['ok' => true, 'mensaje' => 'Ya estaba pagada'];
        }
        if (!in_array($s->status, ['pending_payment', 'expired'], true)) {
            return ['ok' => false, 'mensaje' => 'La solicitud está cancelada'];
        }
        // Mismo camino que el aviso de pago de Odoo.
        $r = module_invoice_manager::handle_payment_webhook(
            ['external_request_id' => (string)$s->id, 'payment_state' => 'paid']);
        return ['ok' => !empty($r['success']), 'mensaje' => (string)$r['message']];
    }

    public static function pagada_returns() {
        return self::retorno();
    }

    // ---- 5. Cancelar la solicitud -------------------------------------------------------------------------------
    public static function cancelar_parameters() {
        return new external_function_parameters(['solicitudid' => new external_value(PARAM_INT, 'Solicitud')]);
    }

    public static function cancelar($solicitudid) {
        global $USER;
        $p = self::validate_parameters(self::cancelar_parameters(), compact('solicitudid'));
        self::exigir();
        $s = self::solicitud($p['solicitudid']);
        if ($s->status === 'cancelled') {
            return ['ok' => true, 'mensaje' => 'Ya estaba cancelada'];
        }
        $r = module_invoice_manager::cancel((int)$s->id, (int)$USER->id);
        return ['ok' => $r['ok'], 'mensaje' => (string)$r['error']];
    }

    public static function cancelar_returns() {
        return self::retorno();
    }

    // ---- 6. Quitar de un modulo ---------------------------------------------------------------------------------
    public static function quitar_parameters() {
        return new external_function_parameters([
            'userid' => new external_value(PARAM_INT, 'Alumno'),
            'classid' => new external_value(PARAM_INT, 'gmk_class.id del módulo'),
            'learningplanid' => new external_value(PARAM_INT, 'Plan del alumno', VALUE_DEFAULT, 0),
        ]);
    }

    public static function quitar($userid, $classid, $learningplanid = 0) {
        global $DB;
        $p = self::validate_parameters(self::quitar_parameters(), compact('userid', 'classid', 'learningplanid'));
        self::exigir();
        $e = $DB->get_record_sql(
            "SELECT e.id, e.status FROM {gmk_module_enrollment} e JOIN {gmk_class} c ON c.id = e.classid AND c.is_module = 1
              WHERE e.classid = :cid AND e.userid = :uid", ['cid' => $p['classid'], 'uid' => $p['userid']], IGNORE_MULTIPLE);
        if (!$e) {
            return ['ok' => false, 'mensaje' => 'El alumno no está en ese módulo'];
        }
        if ($e->status === 'completed') {
            return ['ok' => false, 'mensaje' => 'El módulo ya se completó y tiene nota: no se puede quitar'];
        }
        $r = \local_grupomakro_core\external\schedule\withdraw_student::execute($p['classid'], $p['userid'], $p['learningplanid']);
        return ['ok' => ($r['status'] ?? '') === 'ok', 'mensaje' => (string)($r['message'] ?? '')];
    }

    public static function quitar_returns() {
        return self::retorno();
    }

    // ---- 7. Completar con la nota que ya tiene (Ramiro, 2-ene-2027) ---------------------------------------------
    public static function completar_parameters() {
        return new external_function_parameters([
            'userid' => new external_value(PARAM_INT, 'Alumno'),
            'classid' => new external_value(PARAM_INT, 'gmk_class.id del módulo'),
        ]);
    }

    public static function completar($userid, $classid) {
        $p = self::validate_parameters(self::completar_parameters(), compact('userid', 'classid'));
        self::exigir();
        return \local_grupomakro_core\module_grading::completar($p['classid'], $p['userid']);
    }

    public static function completar_returns() {
        return self::retorno(['nota' => new external_value(PARAM_FLOAT, 'Nota con la que quedó, 0 si no se completó')]);
    }

    // ---- 8. Docente del modulo ----------------------------------------------------------------------------------
    public static function docente_parameters() {
        return new external_function_parameters([
            'classid' => new external_value(PARAM_INT, 'gmk_class.id del módulo'),
            'docid' => new external_value(PARAM_INT, 'Usuario del docente; 0 = sin docente'),
        ]);
    }

    public static function docente($classid, $docid) {
        $p = self::validate_parameters(self::docente_parameters(), compact('classid', 'docid'));
        self::exigir();
        return \local_grupomakro_core\module_grading::asignar_docente($p['classid'], $p['docid']);
    }

    public static function docente_returns() {
        return self::retorno();
    }
}
