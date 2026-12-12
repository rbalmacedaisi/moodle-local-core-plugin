<?php
// H6 · Escritura de las tablas gmk_academico_* para la API ISI. Las reglas de negocio viven en la API
// (isi-api/src/modulos/academico); aquí solo se garantiza lo que la base debe cumplir aunque alguien
// se salte la API: lista blanca de tablas, historial que solo crece y actas selladas que no se reescriben.

namespace local_grupomakro_core\local;

defined('MOODLE_INTERNAL') || die();

class academico_store {

    /** Tablas y columnas escribibles. */
    const TABLAS = [
        'gmk_academico_materia' => ['prog', 'code', 'nombre', 'learningplanid', 'courseid', 'k', 'bim', 'tipo', 'origen', 'hof', 'pre', 'datos', 'activo'],
        'gmk_academico_grupo'   => ['classid', 'prog', 'jor', 'dia', 'bloque', 'cupo', 'estado', 'notas', 'retirados', 'datos'],
        'gmk_academico_clase'   => ['classid', 'fecha', 'n', 'fases', 'asist', 'tema', 'tarde', 'puntual', 'atrasada', 'hash', 'datos'],
        'gmk_academico_acta'    => ['classid', 'numero', 'version', 'estado', 'vigente', 'filas', 'hash', 'datos', 'invalidada'],
        'gmk_academico_doc'     => ['tipo', 'clave', 'userid', 'classid', 'estado', 'datos'],
        'gmk_academico_traza'   => ['userid', 'hecho', 'detalle', 'por', 'ts'],
        'gmk_academico_config'  => ['clave', 'valor'],
        // Aulas: TI las crea desde la v332 (POST /ti/aulas → academico.crearAula).
        'gmk_classrooms'        => ['name', 'capacity', 'type', 'active'],
    ];
    /** Columnas de auditoría que tiene cada tabla. */
    const META = [
        'gmk_academico_materia' => ['timemodified'],
        'gmk_academico_grupo'   => ['usermodified', 'timecreated', 'timemodified'],
        'gmk_academico_clase'   => ['timecreated', 'timemodified'],
        'gmk_academico_acta'    => ['timecreated', 'timemodified'],
        'gmk_academico_doc'     => ['usermodified', 'timecreated', 'timemodified'],
        'gmk_academico_traza'   => [],
        'gmk_academico_config'  => ['usermodified', 'timemodified'],
        'gmk_classrooms'        => ['usermodified', 'timecreated', 'timemodified'],
    ];
    /** En un acta sellada solo pueden cambiar estas columnas (estado, vigencia y metadatos de cierre/verificación). */
    const ACTA_MUTABLE = ['estado', 'vigente', 'datos', 'invalidada'];

    public static function guardar(string $tabla, array $reg, int $userid): int {
        global $DB;
        if (!isset(self::TABLAS[$tabla])) {
            throw new \invalid_parameter_exception("Tabla no permitida: $tabla");
        }
        $cols = self::TABLAS[$tabla];
        $now = time();
        $id = isset($reg['id']) ? (int)$reg['id'] : 0;
        $o = new \stdClass();
        foreach ($cols as $c) {
            if (array_key_exists($c, $reg)) {
                $v = $reg[$c];
                $o->$c = (is_array($v) || is_object($v)) ? json_encode($v, JSON_UNESCAPED_UNICODE) : $v;
            }
        }
        $meta = self::META[$tabla];
        $tiene = function($c) use ($meta) { return in_array($c, $meta, true); };
        foreach (['usermodified' => $userid, 'timemodified' => $now] as $c => $v) {
            if ($tiene($c)) { $o->$c = $v; }
        }

        if ($tabla === 'gmk_academico_traza') {
            if ($id) {
                throw new \moodle_exception('error', 'local_grupomakro_core', '', null, 'El historial académico no se edita');
            }
            return (int)$DB->insert_record($tabla, $o);
        }

        if ($id) {
            $prev = $DB->get_record($tabla, ['id' => $id], '*', MUST_EXIST);
            if ($tabla === 'gmk_academico_acta' && $prev->hash !== '') {
                foreach ($cols as $c) {
                    if (!in_array($c, self::ACTA_MUTABLE, true) && isset($o->$c) && (string)$o->$c !== (string)$prev->$c) {
                        throw new \moodle_exception('error', 'local_grupomakro_core', '', null,
                            "El acta {$prev->numero} está sellada: '$c' no se puede cambiar (emite un acta nueva)");
                    }
                }
                if ((int)$prev->vigente === 0 && isset($o->vigente) && (int)$o->vigente === 1) {
                    throw new \moodle_exception('error', 'local_grupomakro_core', '', null, 'Un acta invalidada no vuelve a estar vigente');
                }
            }
            $o->id = $id;
            $DB->update_record($tabla, $o);
            return $id;
        }
        if ($tiene('timecreated')) { $o->timecreated = $now; }
        return (int)$DB->insert_record($tabla, $o);
    }
    /**
     * Folio consecutivo atómico (PREF-AAAA-NNNN) y alta del documento en la misma operación, con bloqueo por
     * prefijo y año: sin repetidos ni huecos aunque emitan varias personas a la vez. El contador vive en
     * gmk_academico_config (clave folio:PREF:AAAA) y arranca del folio más alto ya emitido, que se conserva.
     */
    public static function emitir_folio(string $tipo, string $prefijo, int $anio, array $datos, int $userid): array {
        global $DB;
        if (!preg_match('/^[A-Z]{2,6}$/', $prefijo) || $anio < 2000 || $anio > 2999) {
            throw new \invalid_parameter_exception('prefijo o año inválido');
        }
        $factory = \core\lock\lock_config::get_lock_factory('local_grupomakro_core');
        $lock = $factory->get_lock("academico_folio_{$prefijo}_{$anio}", 15);
        if (!$lock) {
            throw new \moodle_exception('error', 'local_grupomakro_core', '', null, 'Hay otra emisión en curso: intenta de nuevo');
        }
        try {
            $tx = $DB->start_delegated_transaction();
            $clave = "folio:{$prefijo}:{$anio}";
            $cont = $DB->get_record('gmk_academico_config', ['clave' => $clave]);
            $max = 0;
            $sql = "SELECT clave FROM {gmk_academico_doc} WHERE " . $DB->sql_like('clave', ':p');
            foreach ($DB->get_fieldset_sql($sql, ['p' => "{$prefijo}-{$anio}-%"]) as $c) {
                if (preg_match('/-(\d+)$/', $c, $m)) { $max = max($max, (int)$m[1]); }
            }
            $n = max($cont ? (int)json_decode($cont->valor) : 0, $max) + 1;
            $folio = sprintf('%s-%d-%04d', $prefijo, $anio, $n);
            $datos['id'] = $folio;
            $now = time();
            $id = $DB->insert_record('gmk_academico_doc', (object)[
                'tipo' => $tipo, 'clave' => $folio, 'userid' => (int)($datos['sid'] ?? 0), 'classid' => 0, 'estado' => '',
                'datos' => json_encode($datos, JSON_UNESCAPED_UNICODE), 'usermodified' => $userid, 'timecreated' => $now, 'timemodified' => $now,
            ]);
            if ($cont) {
                $DB->update_record('gmk_academico_config', (object)['id' => $cont->id, 'valor' => json_encode($n), 'usermodified' => $userid, 'timemodified' => $now]);
            } else {
                $DB->insert_record('gmk_academico_config', (object)['clave' => $clave, 'valor' => json_encode($n), 'usermodified' => $userid, 'timemodified' => $now]);
            }
            $tx->allow_commit();
            return ['folio' => $folio, 'id' => (int)$id];
        } finally {
            $lock->release();
        }
    }
}
