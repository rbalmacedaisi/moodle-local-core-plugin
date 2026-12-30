<?php
// This file is part of local_grupomakro_core. Aula virtual v332 (hilo H7).
// Una prueba por regla de la v332 portada (doc 86 §5.7 y §5.11).

namespace local_grupomakro_core;

use local_grupomakro_core\aula\plazo;
use local_grupomakro_core\aula\reglas;
use local_grupomakro_core\aula\regla_exception;

/**
 * @covers \local_grupomakro_core\aula\reglas
 */
final class aula_reglas_test extends \basic_testcase {

    private function falla(callable $fn, string $codigo): void {
        try {
            $fn();
            $this->fail('Se esperaba la regla ' . $codigo);
        } catch (regla_exception $e) {
            $this->assertSame($codigo, $e->codigo);
        }
    }

    public function test_tarea_nueva_exige_titulo_y_fecha_no_vencida(): void {
        $this->falla(fn() => reglas::validar_tarea_nueva('', '2026-12-20', '2026-12-10'), 'tarea_datos');
        $this->falla(fn() => reglas::validar_tarea_nueva('T', '', '2026-12-10'), 'tarea_datos');
        $this->falla(fn() => reglas::validar_tarea_nueva('T', '2026-12-09', '2026-12-10'), 'tarea_vencida');
        reglas::validar_tarea_nueva('T', '2026-12-10', '2026-12-10'); // hoy vale.
        $this->assertTrue(true);
    }

    public function test_contar_palabras_como_la_v332(): void {
        $this->assertSame(0, reglas::contar_palabras('   '));
        $this->assertSame(3, reglas::contar_palabras('uno  dos tres'));
        $this->assertSame(4, reglas::contar_palabras('<p>uno dos</p><p>tres&nbsp;cuatro</p>'));
    }

    public function test_entrega_minimo_palabras_una_vez_y_en_plazo(): void {
        $txt = str_repeat('palabra ', 80);
        $this->falla(fn() => reglas::validar_entrega('pocas palabras', false, 0, 0, 80), 'tarea_palabras');
        $this->falla(fn() => reglas::validar_entrega($txt, true, 0, 0, 80), 'tarea_ya_entregada');
        $this->falla(fn() => reglas::validar_entrega($txt, false, 100, 101, 80), 'tarea_fuera_plazo');
        reglas::validar_entrega($txt, false, 100, 100, 80);
        $this->assertTrue(true);
    }

    public function test_nota_tarea_no_entregada_vencida_es_cero(): void {
        $this->assertSame(0.0, reglas::nota_tarea(null, false, 100, 200));
        $this->assertNull(reglas::nota_tarea(null, false, 300, 200));
        $this->assertNull(reglas::nota_tarea(null, true, 100, 200));
        $this->assertSame(85.0, reglas::nota_tarea(85.0, true, 100, 200));
        $this->assertSame(85.0, reglas::nota_tarea(85.0, false, 100, 200), 'entrega reabierta: conserva su nota');
    }

    public function test_plazo_del_estudiante(): void {
        $this->assertSame(100, plazo::calcular(100, null, 0, 0));
        $this->assertSame(300, plazo::calcular(100, null, 0, 300));
        $this->assertSame(100, plazo::calcular(100, null, 50, 60), 'nunca acorta');
        $this->assertSame(80, plazo::calcular(100, 80, 0, 0), 'la excepción reemplaza la fecha general');
        $this->assertSame(200, plazo::calcular(100, 80, 200, 150));
        $this->assertSame(0, plazo::calcular(0, null, 200, 300), 'sin fecha sigue sin fecha');
    }

    public function test_nota_eval_cerrada_sin_presentar_es_cero(): void {
        $this->assertSame(0.0, reglas::nota_eval(null, false, true));
        $this->assertNull(reglas::nota_eval(null, false, false));
        $this->assertSame(70.0, reglas::nota_eval(70.0, true, true));
    }

    public function test_promedio_componente(): void {
        $this->assertSame([null, false], reglas::promedio([]));
        $this->assertSame([null, true], reglas::promedio([80.0, null]));
        $this->assertSame([75, true], reglas::promedio([70.0, 80.0]));
        $this->assertSame([67, true], reglas::promedio([100.0, 100.0, 0.0]));
    }

    public function test_nota_normalizada_0_100(): void {
        foreach ([130, 101, -4, 'abc'] as $mala) {
            try {
                reglas::normalizar_nota($mala);
                $this->fail('Debió rechazar ' . $mala);
            } catch (regla_exception $e) {
                $this->assertSame('aula_tarea_nota', $e->errorcode);
                $this->assertSame('La nota va de 0 a 100', $e->getMessage());
            }
        }
        $this->assertSame(100, reglas::normalizar_nota(100));
        $this->assertSame(0, reglas::normalizar_nota('0'));
        $this->assertSame(87, reglas::normalizar_nota('86.6'));
        $this->assertNull(reglas::normalizar_nota(''));
    }

    public function test_etapas_25_50_75_100(): void {
        $this->assertSame([['pct' => 25, 'tras' => 2], ['pct' => 50, 'tras' => 4], ['pct' => 75, 'tras' => 5], ['pct' => 100, 'tras' => 7]],
            reglas::etapas(7));
        $this->falla(fn() => reglas::validar_etapa(30), 'etapa');
    }

    public function test_presentar_una_vez_y_abierta(): void {
        $this->falla(fn() => reglas::validar_presentar(false, false), 'eval_cerrada');
        $this->falla(fn() => reglas::validar_presentar(true, true), 'eval_ya_presentada');
        reglas::validar_presentar(true, false);
        $this->assertTrue(true);
    }

    public function test_flujo_de_modulos(): void {
        reglas::validar_transicion_modulo('borrador', 'enviado', 'docente', true, '');
        reglas::validar_transicion_modulo('devuelto', 'enviado', 'docente', true, '');
        reglas::validar_transicion_modulo('enviado', 'aprobado', 'academico', false, '');
        reglas::validar_transicion_modulo('enviado', 'devuelto', 'academico', false, 'corrige el bloque 2');
        $this->falla(fn() => reglas::validar_transicion_modulo('borrador', 'enviado', 'alumno', false, ''), 'modulo_permiso');
        $this->falla(fn() => reglas::validar_transicion_modulo('enviado', 'aprobado', 'docente', true, ''), 'modulo_permiso');
        $this->falla(fn() => reglas::validar_transicion_modulo('enviado', 'devuelto', 'academico', false, ''), 'modulo_nota');
        $this->falla(fn() => reglas::validar_transicion_modulo('aprobado', 'enviado', 'docente', true, ''), 'modulo_estado');
        $this->falla(fn() => reglas::validar_transicion_modulo('borrador', 'aprobado', 'academico', false, ''), 'modulo_estado');
        reglas::validar_transicion_modulo('borrador', 'enviado', 'academico', false, '');
        $this->assertTrue(reglas::puede_editar_modulo('enviado', true));
        $this->assertFalse(reglas::puede_editar_modulo('aprobado', true));
        $this->assertTrue(reglas::puede_editar_modulo('devuelto'));
        $this->assertFalse(reglas::puede_editar_modulo('enviado'));
    }

    public function test_plan_sesiones_y_plazos(): void {
        $this->assertSame([1, 2, 3, 4, 5, 6, 7], array_map(fn($n) => reglas::sesion_de_modulo($n, 7, 7), range(1, 7)));
        $this->assertSame([2, 4, 6, 8, 10, 12, 14], array_map(fn($n) => reglas::sesion_de_modulo($n, 7, 14), range(1, 7)));
        $this->assertSame([1, 1, 2, 2, 3, 3, 3], array_map(fn($n) => reglas::sesion_de_modulo($n, 7, 3), range(1, 7)));
        $s = fn(string $f) => ['ini' => strtotime("$f 08:00"), 'fin' => strtotime("$f 10:00")];
        $dia = fn(array $x, int $n) => date('Y-m-d H:i:s', reglas::cierre_tras_sesion($x, $n));
        $x = [$s('2027-01-04'), $s('2027-01-11'), $s('2027-01-12')];
        $this->assertSame('2027-01-10 23:59:59', $dia($x, 1)); // víspera de la siguiente
        $this->assertSame('2027-01-12 23:59:59', $dia($x, 2)); // días seguidos: al menos el día después
        $this->assertSame('2027-01-14 23:59:59', $dia($x, 3)); // la última: dos días
    }
}
