<?php
// H6 · Web services del módulo académico de la API ISI. db/services.php los incorpora con una línea:
//   $functions = array_merge($functions, require(__DIR__ . '/services_academico.php'));
defined('MOODLE_INTERNAL') || die();

$base = ['methodname' => 'execute', 'capabilities' => 'local/grupomakro_core:academico_api', 'ajax' => false];
return [
    'local_grupomakro_academico_guardar' => $base + ['classname' => 'local_grupomakro_core\external\academico\guardar', 'type' => 'write', 'description' => 'H6: alta/cambio en gmk_academico_* (actas selladas inmutables, historial solo crece)'],
    'local_grupomakro_academico_registrar_nota' => $base + ['classname' => 'local_grupomakro_core\external\academico\registrar_nota', 'type' => 'write', 'description' => 'H6: nota del acta vigente al récord (gmk_course_progre + gmk_academic_movements acta_isi)'],
    'local_grupomakro_academico_retirar' => $base + ['classname' => 'local_grupomakro_core\external\academico\retirar', 'type' => 'write', 'description' => 'H6: retira al alumno del grupo sin borrar notas'],
    'local_grupomakro_academico_emitir_folio' => $base + ['classname' => 'local_grupomakro_core\external\academico\emitir_folio', 'type' => 'write', 'description' => 'H6: folio consecutivo atómico (PREF-AAAA-NNNN) y alta del documento'],
    'local_grupomakro_academico_situacion' => $base + ['classname' => 'local_grupomakro_core\external\academico\situacion', 'type' => 'write', 'description' => 'H6: aplica la situación del alumno aprobada por la Gerencia'],
    // A322 (18-dic): suspender o reactivar las inscripciones de alumno (5.13c) sin asignar roles, con cualquier método.
    'local_grupomakro_academico_cursos_estado' => $base + ['classname' => 'local_grupomakro_core\external\academico\cursos_estado', 'type' => 'write', 'description' => 'H6 A322: suspende o reactiva las inscripciones de alumno de un usuario (sin asignar roles ni desmatricular)'],
    // A295 (16-dic): TI agrega o quita materias del plan de estudios desde la v332.
    'local_grupomakro_academico_plan_agregar' => ['classname' => 'local_grupomakro_core\\external\\academico\\plan_materia', 'methodname' => 'agregar', 'type' => 'write', 'capabilities' => 'local/grupomakro_core:academico_api', 'ajax' => false, 'description' => 'A295: agrega una materia al plan (catálogo, plan de aprendizaje y avance de los alumnos)'],
    'local_grupomakro_academico_plan_quitar' => ['classname' => 'local_grupomakro_core\\external\\academico\\plan_materia', 'methodname' => 'quitar', 'type' => 'write', 'capabilities' => 'local/grupomakro_core:academico_api', 'ajax' => false, 'description' => 'A295: quita una materia del plan; conserva el historial de notas'],
    // Inscripción anticipada (Ramiro, 17-dic-2026): preinscripción con prioridad sobre la asignación de Planificación.
    'local_grupomakro_academico_preinscribir' => $base + ['classname' => 'local_grupomakro_core\\external\\academico\\preinscribir', 'type' => 'write', 'description' => 'Inscripción anticipada: preinscribe en una clase sin aprobar y reemplaza la asignación automática de la materia'],
    'local_grupomakro_academico_quitar_preinscripcion' => $base + ['classname' => 'local_grupomakro_core\\external\\academico\\quitar_preinscripcion', 'type' => 'write', 'description' => 'Inscripción anticipada: quita la preinscripción (y con todo, la asignación) en una clase sin aprobar'],
    // Practica profesional <-> Planificacion (Ramiro, 23-dic-2026).
    'local_grupomakro_academico_cerrar_practica' => $base + ['classname' => 'local_grupomakro_core\\external\\academico\\cerrar_practica', 'type' => 'write', 'description' => 'Al cerrar la practica en la v332 completa el modulo de practica y deja la nota en gmk_course_progre'],
    // Diplomas desde la v332 (Ramiro, 29-dic-2026).
    'local_grupomakro_academico_diploma_emitir' => $base + ['classname' => 'local_grupomakro_core\\external\\academico\\diploma_emitir', 'type' => 'write', 'description' => 'Genera el diploma de un estudiante que cumplio todos los requisitos, con el consecutivo que sigue'],
    'local_grupomakro_academico_diploma_pdf' => $base + ['classname' => 'local_grupomakro_core\\external\\academico\\diploma_pdf', 'type' => 'read', 'description' => 'PDF de un diploma ya emitido'],
];
