<?php
// This file is part of local_grupomakro_core. Aula virtual v332 (hilo H7).
//
// Web services del aula (local_grupomakro_aula_*). Los consume la API ISI con su
// usuario de servicio, que actúa como el usuario de la v332 (actorid) y declara
// su rol v332 (rol). Todas devuelven {datos: JSON}. Las reglas de negocio están en
// classes/aula/* y fallan con un mensaje en español listo para mostrar.
// Cada función: <nombre>_parameters / <nombre> / <nombre>_returns, registrada en db/services.php.

namespace local_grupomakro_core\external\aula;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/externallib.php');

use external_api;
use external_function_parameters;
use external_single_structure;
use external_value;
use local_grupomakro_core\aula\actor;
use local_grupomakro_core\aula\componentes;
use local_grupomakro_core\aula\contenido;
use local_grupomakro_core\aula\cuestionario;
use local_grupomakro_core\aula\grupos;
use local_grupomakro_core\aula\modulos;
use local_grupomakro_core\aula\plan;
use local_grupomakro_core\aula\regla_exception;
use local_grupomakro_core\aula\tarea;
use local_grupomakro_core\aula\foro;

class api extends external_api {

    private static function comunes(): array {
        return [
            'actorid' => new external_value(PARAM_INT, 'Usuario de Moodle que actúa (solo con aula_actuar_como)', VALUE_DEFAULT, 0),
            'rol' => new external_value(PARAM_ALPHANUMEXT, 'Rol v332 del actor (solo con aula_actuar_como)', VALUE_DEFAULT, ''),
        ];
    }

    private static function salida(): external_single_structure {
        return new external_single_structure(['datos' => new external_value(PARAM_RAW, 'JSON')]);
    }

    private static function json(string $s): array {
        $d = json_decode($s, true);
        if (!is_array($d)) {
            throw new regla_exception('json', 'Datos inválidos');
        }
        return $d;
    }

    /** Valida, resuelve el actor y ejecuta. */
    private static function correr(string $metodo, array $args, callable $fn): array {
        $p = self::validate_parameters(call_user_func([self::class, $metodo . '_parameters']), $args);
        self::validate_context(\context_system::instance());
        $a = actor::resolver((int)$p['actorid'], (string)$p['rol']);
        if (!empty($p['actornombre']) && has_capability('local/grupomakro_core:aula_actuar_como', \context_system::instance())) {
            $a->nombre = \core_text::substr(clean_param($p['actornombre'], PARAM_TEXT), 0, 255);
        }
        return ['datos' => json_encode($fn($a, $p), JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION)];
    }

    // ---- local_grupomakro_aula_mis_grupos: Grupos del actor (docente: los suyos; alumno: donde está inscrito)
    public static function mis_grupos_parameters(): external_function_parameters {
        return new external_function_parameters([

        ] + self::comunes());
    }

    public static function mis_grupos($actorid = 0, $rol = ''): array {
        return self::correr('mis_grupos', ['actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return grupos::mios($a);
        });
    }

    public static function mis_grupos_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_contenido_arbol: Secciones, recursos y actividades del curso del grupo
    public static function contenido_arbol_parameters(): external_function_parameters {
        return new external_function_parameters([
            'classid' => new external_value(PARAM_INT, 'gmk_class.id'),
        ] + self::comunes());
    }

    public static function contenido_arbol($classid, $actorid = 0, $rol = ''): array {
        return self::correr('contenido_arbol', ['classid' => $classid, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return contenido::arbol($a, $p["classid"]);
        });
    }

    public static function contenido_arbol_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_contenido_detalle: Un recurso como datos (página, archivo, libro, SCORM, H5P...)
    public static function contenido_detalle_parameters(): external_function_parameters {
        return new external_function_parameters([
            'classid' => new external_value(PARAM_INT, 'gmk_class.id'),
            'cmid' => new external_value(PARAM_INT, 'course module'),
        ] + self::comunes() + [
            'vista' => new external_value(PARAM_INT, '1 = registra que el alumno la vio; 0 = solo leer (modo consulta de la v332)', VALUE_DEFAULT, 1),
        ]);
    }

    public static function contenido_detalle($classid, $cmid, $actorid = 0, $rol = '', $vista = 1): array {
        return self::correr('contenido_detalle', ['classid' => $classid, 'cmid' => $cmid, 'actorid' => $actorid, 'rol' => $rol, 'vista' => $vista], function(actor $a, array $p) {
            return contenido::detalle($a, $p["classid"], $p["cmid"], !empty($p["vista"]));
        });
    }

    public static function contenido_detalle_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_tareas_listar: Tareas del grupo
    public static function tareas_listar_parameters(): external_function_parameters {
        return new external_function_parameters([
            'classid' => new external_value(PARAM_INT, 'gmk_class.id'),
        ] + self::comunes());
    }

    public static function tareas_listar($classid, $actorid = 0, $rol = ''): array {
        return self::correr('tareas_listar', ['classid' => $classid, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return tarea::listar($a, $p["classid"]);
        });
    }

    public static function tareas_listar_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_tarea_detalle: Tarea con entregas (docente) o con la entrega propia (alumno)
    public static function tarea_detalle_parameters(): external_function_parameters {
        return new external_function_parameters([
            'classid' => new external_value(PARAM_INT, ''),
            'cmid' => new external_value(PARAM_INT, ''),
        ] + self::comunes());
    }

    public static function tarea_detalle($classid, $cmid, $actorid = 0, $rol = ''): array {
        return self::correr('tarea_detalle', ['classid' => $classid, 'cmid' => $cmid, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return tarea::detalle($a, $p["classid"], $p["cmid"]);
        });
    }

    public static function tarea_detalle_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_tarea_crear: Crea una tarea (regla v332 t-crear)
    public static function tarea_crear_parameters(): external_function_parameters {
        return new external_function_parameters([
            'classid' => new external_value(PARAM_INT, ''),
            'titulo' => new external_value(PARAM_TEXT, ''),
            'limite' => new external_value(PARAM_RAW, 'AAAA-MM-DD'),
            'descripcion' => new external_value(PARAM_RAW, '', VALUE_DEFAULT, ''),
            'minpalabras' => new external_value(PARAM_INT, '', VALUE_DEFAULT, 0),
        ] + self::comunes());
    }

    public static function tarea_crear($classid, $titulo, $limite, $descripcion = '', $minpalabras = 0, $actorid = 0, $rol = ''): array {
        return self::correr('tarea_crear', ['classid' => $classid, 'titulo' => $titulo, 'limite' => $limite, 'descripcion' => $descripcion, 'minpalabras' => $minpalabras, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return tarea::crear($a, $p["classid"], $p["titulo"], $p["limite"], $p["descripcion"], $p["minpalabras"]);
        });
    }

    public static function tarea_crear_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_tarea_entregar: El alumno entrega (regla v332 t-entregar)
    public static function tarea_entregar_parameters(): external_function_parameters {
        return new external_function_parameters([
            'classid' => new external_value(PARAM_INT, ''),
            'cmid' => new external_value(PARAM_INT, ''),
            'texto' => new external_value(PARAM_RAW, 'HTML o texto'),
            'archivos' => new external_value(PARAM_RAW, 'JSON [{nombre, contenido base64}]', VALUE_DEFAULT, '[]'),
        ] + self::comunes());
    }

    public static function tarea_entregar($classid, $cmid, $texto, $archivos = '[]', $actorid = 0, $rol = ''): array {
        return self::correr('tarea_entregar', ['classid' => $classid, 'cmid' => $cmid, 'texto' => $texto, 'archivos' => $archivos, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return tarea::entregar($a, $p["classid"], $p["cmid"], $p["texto"], self::json($p["archivos"]));
        });
    }

    public static function tarea_entregar_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_tarea_calificar: El docente del grupo califica 0-100
    public static function tarea_calificar_parameters(): external_function_parameters {
        return new external_function_parameters([
            'classid' => new external_value(PARAM_INT, ''),
            'cmid' => new external_value(PARAM_INT, ''),
            'userid' => new external_value(PARAM_INT, ''),
            'nota' => new external_value(PARAM_RAW, '0-100 o vacío'),
            'comentario' => new external_value(PARAM_RAW, '', VALUE_DEFAULT, ''),
        ] + self::comunes());
    }

    public static function tarea_calificar($classid, $cmid, $userid, $nota, $comentario = '', $actorid = 0, $rol = ''): array {
        return self::correr('tarea_calificar', ['classid' => $classid, 'cmid' => $cmid, 'userid' => $userid, 'nota' => $nota, 'comentario' => $comentario, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return tarea::calificar($a, $p["classid"], $p["cmid"], $p["userid"], $p["nota"], $p["comentario"]);
        });
    }

    public static function tarea_calificar_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_tarea_anular: anula una tarea publicada, con motivo (conserva entregas)
    public static function tarea_anular_parameters(): external_function_parameters {
        return new external_function_parameters([
            'classid' => new external_value(PARAM_INT, ''),
            'cmid' => new external_value(PARAM_INT, ''),
            'motivo' => new external_value(PARAM_TEXT, 'Motivo obligatorio (10–500)'),
            'actornombre' => new external_value(PARAM_TEXT, 'Nombre de la persona de la v332 que actúa', VALUE_DEFAULT, ''),
        ] + self::comunes());
    }

    public static function tarea_anular($classid, $cmid, $motivo, $actornombre = '', $actorid = 0, $rol = ''): array {
        return self::correr('tarea_anular', ['classid' => $classid, 'cmid' => $cmid, 'motivo' => $motivo, 'actornombre' => $actornombre, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return tarea::anular($a, $p["classid"], $p["cmid"], $p["motivo"]);
        });
    }

    public static function tarea_anular_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_plan_ver: Plan automático de tareas y evaluaciones del grupo
    public static function plan_ver_parameters(): external_function_parameters {
        return new external_function_parameters([
            'classid' => new external_value(PARAM_INT, 'gmk_class.id'),
        ] + self::comunes());
    }

    public static function plan_ver($classid, $actorid = 0, $rol = ''): array {
        return self::correr('plan_ver', ['classid' => $classid, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return plan::ver($a, $p["classid"]);
        });
    }

    public static function plan_ver_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_plan_activar: Activa el plan en un grupo que ya empezó (docente del grupo o Académico)
    public static function plan_activar_parameters(): external_function_parameters {
        return new external_function_parameters([
            'classid' => new external_value(PARAM_INT, 'gmk_class.id'),
        ] + self::comunes());
    }

    public static function plan_activar($classid, $actorid = 0, $rol = ''): array {
        return self::correr('plan_activar', ['classid' => $classid, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return plan::activar($a, $p["classid"]);
        });
    }

    public static function plan_activar_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_plan_ajustar: Cambia la fecha de una tarea o evaluación del grupo (docente del grupo o Académico)
    public static function plan_ajustar_parameters(): external_function_parameters {
        return new external_function_parameters([
            'classid' => new external_value(PARAM_INT, 'gmk_class.id'),
            'cmid' => new external_value(PARAM_INT, 'course module'),
            'datos' => new external_value(PARAM_RAW, 'JSON {limite} o {abre, cierra, minutos}'),
        ] + self::comunes());
    }

    public static function plan_ajustar($classid, $cmid, $datos, $actorid = 0, $rol = ''): array {
        return self::correr('plan_ajustar', ['classid' => $classid, 'cmid' => $cmid, 'datos' => $datos, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return plan::ajustar($a, $p["classid"], $p["cmid"], self::json($p["datos"]));
        });
    }

    public static function plan_ajustar_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_leccion_poner: el docente pone o quita la lección de una actividad de su grupo
    public static function leccion_poner_parameters(): external_function_parameters {
        return new external_function_parameters([
            'classid' => new external_value(PARAM_INT, ''),
            'cmid' => new external_value(PARAM_INT, ''),
            'leccion' => new external_value(PARAM_INT, 'Número de lección (1-99); 0 = sin lección'),
        ] + self::comunes());
    }

    public static function leccion_poner($classid, $cmid, $leccion, $actorid = 0, $rol = ''): array {
        return self::correr('leccion_poner', ['classid' => $classid, 'cmid' => $cmid, 'leccion' => $leccion, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return contenido::poner_leccion($a, $p["classid"], $p["cmid"], $p["leccion"]);
        });
    }

    public static function leccion_poner_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_evals_listar: Evaluaciones del grupo
    public static function evals_listar_parameters(): external_function_parameters {
        return new external_function_parameters([
            'classid' => new external_value(PARAM_INT, ''),
        ] + self::comunes());
    }

    public static function evals_listar($classid, $actorid = 0, $rol = ''): array {
        return self::correr('evals_listar', ['classid' => $classid, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return cuestionario::listar($a, $p["classid"]);
        });
    }

    public static function evals_listar_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_eval_crear: Crea una evaluación por etapa (banco de módulos aprobados o preguntas propias)
    public static function eval_crear_parameters(): external_function_parameters {
        return new external_function_parameters([
            'classid' => new external_value(PARAM_INT, ''),
            'datos' => new external_value(PARAM_RAW, 'JSON {titulo, etapa, cierra, fuente, n, preguntas, minutos}'),
        ] + self::comunes());
    }

    public static function eval_crear($classid, $datos, $actorid = 0, $rol = ''): array {
        return self::correr('eval_crear', ['classid' => $classid, 'datos' => $datos, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return cuestionario::crear($a, $p["classid"], self::json($p["datos"]));
        });
    }

    public static function eval_crear_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_eval_cerrar: Cierra la evaluación y envía los intentos abiertos
    public static function eval_cerrar_parameters(): external_function_parameters {
        return new external_function_parameters([
            'classid' => new external_value(PARAM_INT, ''),
            'cmid' => new external_value(PARAM_INT, ''),
        ] + self::comunes());
    }

    public static function eval_cerrar($classid, $cmid, $actorid = 0, $rol = ''): array {
        return self::correr('eval_cerrar', ['classid' => $classid, 'cmid' => $cmid, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return cuestionario::cerrar($a, $p["classid"], $p["cmid"]);
        });
    }

    public static function eval_cerrar_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_eval_iniciar: Inicia o retoma el único intento del alumno
    public static function eval_iniciar_parameters(): external_function_parameters {
        return new external_function_parameters([
            'classid' => new external_value(PARAM_INT, ''),
            'cmid' => new external_value(PARAM_INT, ''),
        ] + self::comunes());
    }

    public static function eval_iniciar($classid, $cmid, $actorid = 0, $rol = ''): array {
        return self::correr('eval_iniciar', ['classid' => $classid, 'cmid' => $cmid, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return cuestionario::iniciar($a, $p["classid"], $p["cmid"]);
        });
    }

    public static function eval_iniciar_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_eval_intento: Intento con sus preguntas como datos
    public static function eval_intento_parameters(): external_function_parameters {
        return new external_function_parameters([
            'attemptid' => new external_value(PARAM_INT, ''),
            'comodocente' => new external_value(PARAM_BOOL, 'revisión del docente', VALUE_DEFAULT, false),
        ] + self::comunes());
    }

    public static function eval_intento($attemptid, $comodocente = false, $actorid = 0, $rol = ''): array {
        return self::correr('eval_intento', ['attemptid' => $attemptid, 'comodocente' => $comodocente, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return cuestionario::intento($a, $p["attemptid"], $p["comodocente"]);
        });
    }

    public static function eval_intento_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_eval_calificar: El docente califica las preguntas abiertas de un intento
    public static function eval_calificar_parameters(): external_function_parameters {
        return new external_function_parameters([
            'attemptid' => new external_value(PARAM_INT, ''),
            'notas' => new external_value(PARAM_RAW, 'JSON {slot: {nota: 0-100, comentario}}'),
        ] + self::comunes());
    }

    public static function eval_calificar($attemptid, $notas, $actorid = 0, $rol = ''): array {
        return self::correr('eval_calificar', ['attemptid' => $attemptid, 'notas' => $notas, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return cuestionario::calificar($a, $p["attemptid"], self::json($p["notas"]));
        });
    }

    public static function eval_calificar_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_eval_guardar: Guarda respuestas y, si se pide, envía el intento
    public static function eval_guardar_parameters(): external_function_parameters {
        return new external_function_parameters([
            'attemptid' => new external_value(PARAM_INT, ''),
            'respuestas' => new external_value(PARAM_RAW, 'JSON {slot: valor}'),
            'terminar' => new external_value(PARAM_BOOL, '', VALUE_DEFAULT, false),
        ] + self::comunes());
    }

    public static function eval_guardar($attemptid, $respuestas, $terminar = false, $actorid = 0, $rol = ''): array {
        return self::correr('eval_guardar', ['attemptid' => $attemptid, 'respuestas' => $respuestas, 'terminar' => $terminar, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return cuestionario::guardar($a, $p["attemptid"], self::json($p["respuestas"]), $p["terminar"]);
        });
    }

    public static function eval_guardar_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_componentes: Componentes tareas y pruebas calculados por alumno (para la nota)
    public static function componentes_parameters(): external_function_parameters {
        return new external_function_parameters([
            'classid' => new external_value(PARAM_INT, ''),
        ] + self::comunes());
    }

    public static function componentes($classid, $actorid = 0, $rol = ''): array {
        return self::correr('componentes', ['classid' => $classid, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return componentes::de_clase($a, $p["classid"]);
        });
    }

    public static function componentes_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_modulos_listar: Módulos de contenido
    public static function modulos_listar_parameters(): external_function_parameters {
        return new external_function_parameters([
            'filtros' => new external_value(PARAM_RAW, 'JSON {prog, materia, estado, cursoId}', VALUE_DEFAULT, '{}'),
        ] + self::comunes());
    }

    public static function modulos_listar($filtros = '{}', $actorid = 0, $rol = ''): array {
        return self::correr('modulos_listar', ['filtros' => $filtros, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return modulos::listar($a, self::json($p["filtros"]));
        });
    }

    public static function modulos_listar_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_modulo_obtener: Un módulo de contenido completo
    public static function modulo_obtener_parameters(): external_function_parameters {
        return new external_function_parameters([
            'clave' => new external_value(PARAM_RAW, ''),
        ] + self::comunes());
    }

    public static function modulo_obtener($clave, $actorid = 0, $rol = ''): array {
        return self::correr('modulo_obtener', ['clave' => $clave, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return modulos::obtener($a, $p["clave"]);
        });
    }

    public static function modulo_obtener_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_modulo_guardar: El docente guarda su redacción
    public static function modulo_guardar_parameters(): external_function_parameters {
        return new external_function_parameters([
            'clave' => new external_value(PARAM_RAW, ''),
            'edicion' => new external_value(PARAM_RAW, 'JSON'),
            'actornombre' => new external_value(PARAM_TEXT, 'Nombre de la persona de la v332 que actúa', VALUE_DEFAULT, ''),
        ] + self::comunes());
    }

    public static function modulo_guardar($clave, $edicion, $actornombre = '', $actorid = 0, $rol = ''): array {
        return self::correr('modulo_guardar', ['clave' => $clave, 'edicion' => $edicion, 'actornombre' => $actornombre, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return modulos::guardar($a, $p["clave"], self::json($p["edicion"]));
        });
    }

    public static function modulo_guardar_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_modulo_crear: Académico guarda un módulo creado con IA; queda por aprobar
    public static function modulo_crear_parameters(): external_function_parameters {
        return new external_function_parameters([
            'clave' => new external_value(PARAM_RAW, 'PROG-CODIGO-CLASE'),
            'definicion' => new external_value(PARAM_RAW, 'JSON, formato ACAD_MOD_DEF'),
            'courseid' => new external_value(PARAM_INT, 'Curso de Moodle de la materia', VALUE_DEFAULT, 0),
            'rehacer' => new external_value(PARAM_BOOL, 'Reemplaza el módulo si ya existe y no está aprobado', VALUE_DEFAULT, false),
            'actornombre' => new external_value(PARAM_TEXT, 'Nombre de la persona de la v332 que actúa', VALUE_DEFAULT, ''),
        ] + self::comunes());
    }

    public static function modulo_crear($clave, $definicion, $courseid = 0, $rehacer = false, $actornombre = '', $actorid = 0, $rol = ''): array {
        return self::correr('modulo_crear', ['clave' => $clave, 'definicion' => $definicion, 'courseid' => $courseid, 'rehacer' => $rehacer, 'actornombre' => $actornombre, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return modulos::crear($a, $p["clave"], self::json($p["definicion"]), $p["courseid"], $p["rehacer"]);
        });
    }

    public static function modulo_crear_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_modulo_estado: Enviar (docente), aprobar o devolver (Académico)
    public static function modulo_estado_parameters(): external_function_parameters {
        return new external_function_parameters([
            'clave' => new external_value(PARAM_RAW, ''),
            'estado' => new external_value(PARAM_ALPHA, 'enviado|aprobado|devuelto'),
            'nota' => new external_value(PARAM_RAW, '', VALUE_DEFAULT, ''),
            'actornombre' => new external_value(PARAM_TEXT, 'Nombre de la persona de la v332 que actúa', VALUE_DEFAULT, ''),
        ] + self::comunes());
    }

    public static function modulo_estado($clave, $estado, $nota = '', $actornombre = '', $actorid = 0, $rol = ''): array {
        return self::correr('modulo_estado', ['clave' => $clave, 'estado' => $estado, 'nota' => $nota, 'actornombre' => $actornombre, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return modulos::cambiar_estado($a, $p["clave"], $p["estado"], $p["nota"]);
        });
    }

    public static function modulo_estado_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_modulo_vincular: Académico vincula el módulo con el curso de Moodle de la materia
    public static function modulo_vincular_parameters(): external_function_parameters {
        return new external_function_parameters([
            'clave' => new external_value(PARAM_RAW, ''),
            'courseid' => new external_value(PARAM_INT, ''),
            'actornombre' => new external_value(PARAM_TEXT, 'Nombre de la persona de la v332 que actúa', VALUE_DEFAULT, ''),
        ] + self::comunes());
    }

    public static function modulo_vincular($clave, $courseid, $actornombre = '', $actorid = 0, $rol = ''): array {
        return self::correr('modulo_vincular', ['clave' => $clave, 'courseid' => $courseid, 'actornombre' => $actornombre, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return modulos::vincular_curso($a, $p["clave"], $p["courseid"]);
        });
    }

    public static function modulo_vincular_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_modulo_avisos: Módulos devueltos al autor
    public static function modulo_avisos_parameters(): external_function_parameters {
        return new external_function_parameters([
            'marcarvisto' => new external_value(PARAM_BOOL, '', VALUE_DEFAULT, false),
        ] + self::comunes());
    }

    public static function modulo_avisos($marcarvisto = false, $actorid = 0, $rol = ''): array {
        return self::correr('modulo_avisos', ['marcarvisto' => $marcarvisto, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return modulos::avisos($a, $p["marcarvisto"]);
        });
    }

    public static function modulo_avisos_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_modulo_historial: Historial de estados de un módulo
    public static function modulo_historial_parameters(): external_function_parameters {
        return new external_function_parameters([
            'clave' => new external_value(PARAM_RAW, ''),
        ] + self::comunes());
    }

    public static function modulo_historial($clave, $actorid = 0, $rol = ''): array {
        return self::correr('modulo_historial', ['clave' => $clave, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return modulos::historial($p["clave"]);
        });
    }

    public static function modulo_historial_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_bbb_entrar: BigBlueButton: estado y enlace de entrada del actor
    public static function bbb_entrar_parameters(): external_function_parameters {
        return new external_function_parameters([
            'classid' => new external_value(PARAM_INT, 'gmk_class.id'),
            'cmid' => new external_value(PARAM_INT, 'course module (0 = la sala de ahora del grupo)', VALUE_DEFAULT, 0),
        ] + self::comunes());
    }

    public static function bbb_entrar($classid, $cmid = 0, $actorid = 0, $rol = ''): array {
        return self::correr('bbb_entrar', ['classid' => $classid, 'cmid' => $cmid, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return contenido::bbb($a, $p["classid"], $p["cmid"]);
        });
    }

    public static function bbb_entrar_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_grabacion_vista: el alumno vio el mínimo de la clase grabada; queda presente en esa sesión
    public static function grabacion_vista_parameters(): external_function_parameters {
        return new external_function_parameters([
            'classid' => new external_value(PARAM_INT, 'gmk_class.id'),
            'cmid' => new external_value(PARAM_INT, 'course module de la sala'),
        ] + self::comunes());
    }

    public static function grabacion_vista($classid, $cmid, $actorid = 0, $rol = ''): array {
        return self::correr('grabacion_vista', ['classid' => $classid, 'cmid' => $cmid, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return contenido::grabacion_vista($a, $p["classid"], $p["cmid"]);
        });
    }

    public static function grabacion_vista_returns(): external_single_structure {
        return self::salida();
    }

    // ---- local_grupomakro_aula_foros_listar / foro_crear / foro_detalle / foro_publicar (capacitación 16-dic)
    public static function foros_listar_parameters(): external_function_parameters {
        return new external_function_parameters(['classid' => new external_value(PARAM_INT, '')] + self::comunes());
    }

    public static function foros_listar($classid, $actorid = 0, $rol = ''): array {
        return self::correr('foros_listar', ['classid' => $classid, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return foro::listar($a, $p["classid"]);
        });
    }

    public static function foros_listar_returns(): external_single_structure {
        return self::salida();
    }

    public static function foro_crear_parameters(): external_function_parameters {
        return new external_function_parameters([
            'classid' => new external_value(PARAM_INT, ''),
            'titulo' => new external_value(PARAM_TEXT, ''),
            'descripcion' => new external_value(PARAM_RAW, '', VALUE_DEFAULT, ''),
        ] + self::comunes());
    }

    public static function foro_crear($classid, $titulo, $descripcion = '', $actorid = 0, $rol = ''): array {
        return self::correr('foro_crear', ['classid' => $classid, 'titulo' => $titulo, 'descripcion' => $descripcion, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return foro::crear($a, $p["classid"], $p["titulo"], $p["descripcion"]);
        });
    }

    public static function foro_crear_returns(): external_single_structure {
        return self::salida();
    }

    public static function foro_detalle_parameters(): external_function_parameters {
        return new external_function_parameters([
            'classid' => new external_value(PARAM_INT, ''),
            'cmid' => new external_value(PARAM_INT, ''),
        ] + self::comunes());
    }

    public static function foro_detalle($classid, $cmid, $actorid = 0, $rol = ''): array {
        return self::correr('foro_detalle', ['classid' => $classid, 'cmid' => $cmid, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return foro::detalle($a, $p["classid"], $p["cmid"]);
        });
    }

    public static function foro_detalle_returns(): external_single_structure {
        return self::salida();
    }

    public static function foro_publicar_parameters(): external_function_parameters {
        return new external_function_parameters([
            'classid' => new external_value(PARAM_INT, ''),
            'cmid' => new external_value(PARAM_INT, ''),
            'mensaje' => new external_value(PARAM_RAW, 'texto plano'),
            'asunto' => new external_value(PARAM_TEXT, 'tema nuevo', VALUE_DEFAULT, ''),
            'respondea' => new external_value(PARAM_INT, 'id del mensaje al que responde (0 = tema nuevo)', VALUE_DEFAULT, 0),
        ] + self::comunes());
    }

    public static function foro_publicar($classid, $cmid, $mensaje, $asunto = '', $respondea = 0, $actorid = 0, $rol = ''): array {
        return self::correr('foro_publicar', ['classid' => $classid, 'cmid' => $cmid, 'mensaje' => $mensaje, 'asunto' => $asunto, 'respondea' => $respondea, 'actorid' => $actorid, 'rol' => $rol], function(actor $a, array $p) {
            return foro::publicar($a, $p["classid"], $p["cmid"], $p["mensaje"], $p["asunto"], $p["respondea"]);
        });
    }

    public static function foro_publicar_returns(): external_single_structure {
        return self::salida();
    }
}
