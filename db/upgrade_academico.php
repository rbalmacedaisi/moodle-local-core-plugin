<?php
// H6 · Académico y Registros (v332). Bloque de versiones 20261210020–20261210049 (asignado por H0).
// Se llama desde db/upgrade.php con una sola línea:
//   require_once(__DIR__ . '/upgrade_academico.php'); local_grupomakro_core_upgrade_academico($oldversion, $dbman);
// No toca tablas existentes: todo lo nuevo vive en gmk_academico_*.

defined('MOODLE_INTERNAL') || die();

function local_grupomakro_core_upgrade_academico($oldversion, $dbman) {
    global $DB;

    if ($oldversion < 20261210020) {
        $I = XMLDB_TYPE_INTEGER; $C = XMLDB_TYPE_CHAR; $T = XMLDB_TYPE_TEXT; $NN = XMLDB_NOTNULL;

        // Catálogo de materias de la v332 (9 programas, 175 materias) confirmado por Ramiro vía H1, enlazado a course.
        $t = new xmldb_table('gmk_academico_materia');
        if (!$dbman->table_exists($t)) {
            $t->add_field('id', $I, '10', null, $NN, XMLDB_SEQUENCE, null);
            $t->add_field('prog', $C, '16', null, $NN, null, '');
            $t->add_field('code', $C, '32', null, $NN, null, '');
            $t->add_field('nombre', $C, '255', null, $NN, null, '');
            $t->add_field('learningplanid', $I, '10', null, $NN, null, '0');
            $t->add_field('courseid', $I, '10', null, $NN, null, '0');
            $t->add_field('k', $I, '4', null, $NN, null, '0');
            $t->add_field('bim', $I, '4', null, $NN, null, '0');
            $t->add_field('tipo', $C, '16', null, $NN, null, 'tecnica');
            $t->add_field('origen', $C, '16', null, $NN, null, 'meduca');
            $t->add_field('hof', $I, '6', null, null, null, null);
            $t->add_field('pre', $T, null, null, null, null, null);
            $t->add_field('datos', $T, null, null, null, null, null);
            $t->add_field('activo', $I, '1', null, $NN, null, '1');
            $t->add_field('timemodified', $I, '10', null, $NN, null, '0');
            $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $t->add_index('progcode_uix', XMLDB_INDEX_UNIQUE, ['prog', 'code']);
            $t->add_index('course_idx', XMLDB_INDEX_NOTUNIQUE, ['courseid']);
            $dbman->create_table($t);
        }

        // Datos v332 del grupo que gmk_class no tiene (jornada, día, bloque, cupo, notas manuales, retirados).
        $t = new xmldb_table('gmk_academico_grupo');
        if (!$dbman->table_exists($t)) {
            $t->add_field('id', $I, '10', null, $NN, XMLDB_SEQUENCE, null);
            $t->add_field('classid', $I, '10', null, $NN, null, '0');
            $t->add_field('prog', $C, '16', null, $NN, null, '');
            $t->add_field('jor', $C, '1', null, $NN, null, 'D');
            $t->add_field('dia', $C, '1', null, $NN, null, 'L');
            $t->add_field('bloque', $C, '8', null, $NN, null, '');
            $t->add_field('cupo', $I, '4', null, $NN, null, '30');
            $t->add_field('estado', $C, '16', null, $NN, null, 'abierto');
            $t->add_field('notas', $T, null, null, null, null, null);
            $t->add_field('retirados', $T, null, null, null, null, null);
            $t->add_field('datos', $T, null, null, null, null, null);
            $t->add_field('usermodified', $I, '10', null, $NN, null, '0');
            $t->add_field('timecreated', $I, '10', null, $NN, null, '0');
            $t->add_field('timemodified', $I, '10', null, $NN, null, '0');
            $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $t->add_index('class_uix', XMLDB_INDEX_UNIQUE, ['classid']);
            $dbman->create_table($t);
        }

        // Clase en cinco fases (una fila por sesión dictada) con su huella.
        $t = new xmldb_table('gmk_academico_clase');
        if (!$dbman->table_exists($t)) {
            $t->add_field('id', $I, '10', null, $NN, XMLDB_SEQUENCE, null);
            $t->add_field('classid', $I, '10', null, $NN, null, '0');
            $t->add_field('fecha', $C, '10', null, $NN, null, '');
            $t->add_field('n', $I, '4', null, $NN, null, '0');
            $t->add_field('fases', $T, null, null, null, null, null);
            $t->add_field('asist', $T, null, null, null, null, null);
            $t->add_field('tema', $T, null, null, null, null, null);
            $t->add_field('tarde', $I, '6', null, null, null, null);
            $t->add_field('puntual', $I, '1', null, null, null, null);
            $t->add_field('atrasada', $I, '1', null, $NN, null, '0');
            $t->add_field('hash', $C, '64', null, null, null, null);
            $t->add_field('datos', $T, null, null, null, null, null);
            $t->add_field('timecreated', $I, '10', null, $NN, null, '0');
            $t->add_field('timemodified', $I, '10', null, $NN, null, '0');
            $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $t->add_index('classfecha_uix', XMLDB_INDEX_UNIQUE, ['classid', 'fecha']);
            $dbman->create_table($t);
        }

        // Actas numeradas e inmutables: una fila por versión. vigente=0 cuando se invalida (devuelta o reemplazada).
        $t = new xmldb_table('gmk_academico_acta');
        if (!$dbman->table_exists($t)) {
            $t->add_field('id', $I, '10', null, $NN, XMLDB_SEQUENCE, null);
            $t->add_field('classid', $I, '10', null, $NN, null, '0');
            $t->add_field('numero', $C, '40', null, $NN, null, '');
            $t->add_field('version', $I, '4', null, $NN, null, '1');
            $t->add_field('estado', $C, '16', null, $NN, null, 'remitida');
            $t->add_field('vigente', $I, '1', null, $NN, null, '1');
            $t->add_field('filas', $T, null, null, $NN, null, null);
            $t->add_field('hash', $C, '64', null, $NN, null, '');
            $t->add_field('datos', $T, null, null, null, null, null);
            $t->add_field('invalidada', $T, null, null, null, null, null);
            $t->add_field('timecreated', $I, '10', null, $NN, null, '0');
            $t->add_field('timemodified', $I, '10', null, $NN, null, '0');
            $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $t->add_index('numero_uix', XMLDB_INDEX_UNIQUE, ['numero']);
            $t->add_index('classvig_idx', XMLDB_INDEX_NOTUNIQUE, ['classid', 'vigente']);
            $dbman->create_table($t);
        }

        // Documentos del flujo: excusa, ajuste, reválida (espejo), práctica, excepción, situación, certificación, constancia, pqrs.
        $t = new xmldb_table('gmk_academico_doc');
        if (!$dbman->table_exists($t)) {
            $t->add_field('id', $I, '10', null, $NN, XMLDB_SEQUENCE, null);
            $t->add_field('tipo', $C, '20', null, $NN, null, '');
            $t->add_field('clave', $C, '40', null, $NN, null, '');
            $t->add_field('userid', $I, '10', null, $NN, null, '0');
            $t->add_field('classid', $I, '10', null, $NN, null, '0');
            $t->add_field('estado', $C, '24', null, $NN, null, '');
            $t->add_field('datos', $T, null, null, $NN, null, null);
            $t->add_field('usermodified', $I, '10', null, $NN, null, '0');
            $t->add_field('timecreated', $I, '10', null, $NN, null, '0');
            $t->add_field('timemodified', $I, '10', null, $NN, null, '0');
            $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $t->add_index('tipoclave_uix', XMLDB_INDEX_UNIQUE, ['tipo', 'clave']);
            $t->add_index('tipouser_idx', XMLDB_INDEX_NOTUNIQUE, ['tipo', 'userid']);
            $t->add_index('tipoclass_idx', XMLDB_INDEX_NOTUNIQUE, ['tipo', 'classid']);
            $dbman->create_table($t);
        }

        // Historial académico del alumno (acadTraza): solo se agrega, nunca se edita ni se borra.
        $t = new xmldb_table('gmk_academico_traza');
        if (!$dbman->table_exists($t)) {
            $t->add_field('id', $I, '10', null, $NN, XMLDB_SEQUENCE, null);
            $t->add_field('userid', $I, '10', null, $NN, null, '0');
            $t->add_field('hecho', $C, '120', null, $NN, null, '');
            $t->add_field('detalle', $T, null, null, null, null, null);
            $t->add_field('por', $C, '120', null, $NN, null, '');
            $t->add_field('ts', $I, '13', null, $NN, null, '0');
            $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $t->add_index('userts_idx', XMLDB_INDEX_NOTUNIQUE, ['userid', 'ts']);
            $dbman->create_table($t);
        }

        // Reglas, bloques, días, ponderación por carrera y delegación a Secretaría (cfg.academico de la v332).
        $t = new xmldb_table('gmk_academico_config');
        if (!$dbman->table_exists($t)) {
            $t->add_field('id', $I, '10', null, $NN, XMLDB_SEQUENCE, null);
            $t->add_field('clave', $C, '40', null, $NN, null, '');
            $t->add_field('valor', $T, null, null, $NN, null, null);
            $t->add_field('usermodified', $I, '10', null, $NN, null, '0');
            $t->add_field('timemodified', $I, '10', null, $NN, null, '0');
            $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $t->add_index('clave_uix', XMLDB_INDEX_UNIQUE, ['clave']);
            $dbman->create_table($t);
        }

        upgrade_plugin_savepoint(true, 20261210020, 'local', 'grupomakro_core');
    }

    return true;
}
