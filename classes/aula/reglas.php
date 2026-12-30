<?php
// This file is part of local_grupomakro_core. Aula virtual v332 (hilo H7).
//
// Reglas de negocio de la v332 para tareas y evaluaciones (doc 86 §5.7, §5.11).
// Funciones puras: se prueban sin base de datos (tests/aula_reglas_test.php).

namespace local_grupomakro_core\aula;

defined('MOODLE_INTERNAL') || die();

class reglas {

    /** Etapas de evaluación de la v332 (acadEtapas): 25/50/75/100 % de las clases. */
    const ETAPAS = [25, 50, 75, 100];

    /** Estados de un módulo de contenido (acadModSet). */
    const MOD_ESTADOS = ['borrador', 'enviado', 'aprobado', 'devuelto'];

    /** Mínimo de palabras de una tarea (regla TI «tareaMin», 80 por defecto). */
    public static function tarea_min_palabras(): int {
        $v = (int)get_config('local_grupomakro_core', 'aula_tarea_min_palabras');
        return $v > 0 ? $v : 80;
    }

    /** Cuenta palabras como la v332: texto plano partido por espacios. */
    public static function contar_palabras(string $texto): int {
        $plano = trim(html_entity_decode(strip_tags(str_replace(['<br', '</p>', '</div>', '</li>'], [' <br', ' </p>', ' </div>', ' </li>'], $texto)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($plano === '') {
            return 0;
        }
        return count(preg_split('/\s+/u', $plano));
    }

    /** t-crear: título y fecha límite obligatorios; la fecha no puede haber pasado. */
    public static function validar_tarea_nueva(string $titulo, string $limite, string $hoy): void {
        if (trim($titulo) === '' || trim($limite) === '') {
            throw new regla_exception('tarea_datos', 'Título y fecha límite');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $limite)) {
            throw new regla_exception('fecha', 'Fecha inválida (use AAAA-MM-DD)');
        }
        if ($limite < $hoy) {
            throw new regla_exception('tarea_vencida', 'La fecha límite ya pasó: elige hoy o una fecha futura');
        }
    }

    /** Anular una tarea publicada: motivo obligatorio (mín. 10 caracteres, máx. 500). Devuelve el motivo limpio. */
    public static function validar_motivo_anulacion(string $motivo): string {
        $m = trim(preg_replace('/\s+/u', ' ', $motivo));
        if (\core_text::strlen($m) < 10) {
            throw new regla_exception('motivo', 'Escribe el motivo de la anulación (al menos 10 caracteres)');
        }
        if (\core_text::strlen($m) > 500) {
            throw new regla_exception('motivo_largo', 'El motivo no puede pasar de 500 caracteres');
        }
        return $m;
    }

    /**
     * t-entregar: mínimo de palabras, una sola entrega, dentro del plazo.
     * (La pertenencia al grupo se valida aparte.)
     */
    public static function validar_entrega(string $texto, bool $yaentregada, int $limite, int $ahora, int $minimo): void {
        $n = self::contar_palabras($texto);
        if ($n < $minimo) {
            throw new regla_exception('tarea_palabras', 'Mínimo ' . $minimo . ' palabras (llevas ' . $n . ')');
        }
        if ($yaentregada) {
            throw new regla_exception('tarea_ya_entregada', 'Ya la entregaste');
        }
        if ($limite > 0 && $ahora > $limite) {
            throw new regla_exception('tarea_fuera_plazo', 'La fecha límite de esta tarea ya pasó');
        }
    }

    /** Nota 0–100 entera (acadDocCambio2) o null para borrar. */
    public static function normalizar_nota($nota): ?int {
        if ($nota === null || $nota === '') {
            return null;
        }
        if (!is_numeric($nota) || (float)$nota < 0 || (float)$nota > 100) {
            throw new regla_exception('tarea_nota', 'La nota va de 0 a 100');
        }
        return (int)round((float)$nota);
    }

    /** acadTareaNota: la nota puesta vale, aunque el docente haya reabierto la entrega; sin entrega y vencida = 0; si no, pendiente. */
    public static function nota_tarea(?float $nota, bool $entregada, int $limite, int $ahora): ?float {
        if ($nota !== null) {
            return $nota;
        }
        if (!$entregada && $limite > 0 && $limite < $ahora) {
            return 0.0;
        }
        return null;
    }

    /** acadEvalNota: nota del intento; cerrada sin presentar = 0; si no, pendiente. */
    public static function nota_eval(?float $nota, bool $presentada, bool $cerrada): ?float {
        if ($presentada) {
            return $nota;
        }
        return $cerrada ? 0.0 : null;
    }

    /**
     * acadPromTareas / acadPromEvals: sin actividades → null con auto=false (el componente se
     * escribe a mano); con alguna pendiente → null con auto=true; si no, promedio redondeado.
     * @return array [valor|null, auto]
     */
    public static function promedio(array $notas): array {
        if (!$notas) {
            return [null, false];
        }
        foreach ($notas as $n) {
            if ($n === null) {
                return [null, true];
            }
        }
        return [(int)round(array_sum($notas) / count($notas)), true];
    }

    /** acadEtapas: tras qué clase toca cada evaluación (n = sesiones del grupo). */
    public static function etapas(int $sesiones): array {
        $n = max(1, $sesiones);
        $out = [];
        foreach (self::ETAPAS as $p) {
            $out[] = ['pct' => $p, 'tras' => max(1, (int)round($n * $p / 100))];
        }
        return $out;
    }

    /** Sesión en que se ve el módulo n de una materia de $total módulos en un grupo de $sesiones sesiones (7 y 7: la misma). */
    public static function sesion_de_modulo(int $n, int $total, int $sesiones): int {
        return min($sesiones, max(1, (int)ceil($n * $sesiones / max(1, $total))));
    }

    /**
     * Plazo de lo que se deja en una sesión: hasta la víspera de la siguiente. Como mínimo, el día después de la clase
     * (grupos de varios días seguidos); tras la última sesión, dos días.
     * @param array $sesiones [['ini' => ts, 'fin' => ts], ...] en orden; $s desde 1
     */
    public static function cierre_tras_sesion(array $sesiones, int $s): int {
        $dia = function(int $ts, string $mover): int {
            $d = (new \DateTime('@' . $ts))->setTimezone(\core_date::get_server_timezone_object());
            return $d->modify($mover)->setTime(23, 59, 59)->getTimestamp();
        };
        $ini = $sesiones[$s - 1]['ini'];
        return isset($sesiones[$s]) ? max($dia($ini, '+1 day'), $dia($sesiones[$s]['ini'], '-1 day')) : $dia($ini, '+2 days');
    }

    public static function validar_etapa(int $etapa): void {
        if (!in_array($etapa, self::ETAPAS, true)) {
            throw new regla_exception('etapa', 'La etapa debe ser 25, 50, 75 o 100 %');
        }
    }

    /** acadResponderEval: no se responde cerrada; una presentación por alumno. */
    public static function validar_presentar(bool $abierta, bool $yapresentada): void {
        if (!$abierta) {
            throw new regla_exception('eval_cerrada', 'La evaluación está cerrada');
        }
        if ($yapresentada) {
            throw new regla_exception('eval_ya_presentada', 'Ya la presentaste');
        }
    }

    /**
     * Transiciones de un módulo de contenido (acadModSet, 5.11):
     * docente o académico: borrador|devuelto → enviado; académico: enviado → aprobado | devuelto (con nota).
     */
    public static function validar_transicion_modulo(string $de, string $a, string $rol, bool $esdocente, string $nota): void {
        $ok = false;
        if ($a === 'enviado') {
            // Académico también lo pasa a revisión: hay materias sin docente asignado (Ramiro, 26-dic-2026).
            if (!$esdocente && $rol !== 'academico') {
                throw new regla_exception('modulo_permiso', 'Solo un docente o Académico envía módulos a revisión');
            }
            $ok = in_array($de, ['borrador', 'devuelto'], true);
        } else if ($a === 'aprobado' || $a === 'devuelto') {
            if ($rol !== 'academico') {
                throw new regla_exception('modulo_permiso', 'Solo Académico aprueba o devuelve módulos');
            }
            $ok = $de === 'enviado';
            if ($a === 'devuelto' && trim($nota) === '') {
                throw new regla_exception('modulo_nota', 'Escribe qué debe corregir el docente');
            }
        }
        if (!$ok) {
            throw new regla_exception('modulo_estado', 'No se puede pasar de «' . $de . '» a «' . $a . '»');
        }
    }

    /** El docente edita un módulo en borrador o devuelto; Académico, además, el que tiene por aprobar. */
    public static function puede_editar_modulo(string $estado, bool $academico = false): bool {
        return in_array($estado, $academico ? ['borrador', 'devuelto', 'enviado'] : ['borrador', 'devuelto'], true);
    }
}
