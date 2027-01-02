<?php
// This file is part of local_grupomakro_core. Aula virtual v332 (hilo H7).
// Flujo completo sobre el motor real de Moodle: tareas, evaluaciones, contenido,
// componentes de nota y módulos de contenido con su banco de preguntas.

namespace local_grupomakro_core;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/local/grupomakro_core/locallib.php');

use local_grupomakro_core\aula\actor;
use local_grupomakro_core\aula\componentes;
use local_grupomakro_core\aula\contenido;
use local_grupomakro_core\aula\foro;
use local_grupomakro_core\aula\cuestionario;
use local_grupomakro_core\aula\modulos;
use local_grupomakro_core\aula\plan;
use local_grupomakro_core\aula\regla_exception;
use local_grupomakro_core\aula\tarea;

/**
 * @covers \local_grupomakro_core\aula\tarea
 * @covers \local_grupomakro_core\aula\carrera
 * @covers \local_grupomakro_core\aula\cuestionario
 * @covers \local_grupomakro_core\aula\componentes
 * @covers \local_grupomakro_core\aula\contenido
 * @covers \local_grupomakro_core\aula\modulos
 * @runTestsInSeparateProcesses
 */
final class aula_flujo_test extends \advanced_testcase {

    /** @var \stdClass */
    private $course, $doc, $doc2, $al1, $al2, $ajeno, $clase;

    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        // Moodle 4.5 (este entorno de pruebas) avisa de campos que la creación existente de
        // actividades del plugin no llena y que Moodle 4.0 (producción) no pide. Se ignoran
        // solo esos avisos fuera del código del aula; en classes/aula siguen fallando.
        $previo = null;
        $previo = set_error_handler(function($no, $str, $file = '', $line = 0) use (&$previo) {
            if ($no === E_WARNING && strpos($str, 'Undefined property') !== false && strpos($file, '/classes/aula/') === false
                    && (strpos($file, '/mod/') !== false || strpos($file, '/course/modlib.php') !== false)) {
                return true;
            }
            return $previo ? $previo($no, $str, $file, $line) : false;
        });
        $this->setAdminUser(); // La API ISI llega con su usuario de servicio.
        $gen = $this->getDataGenerator();
        $this->course = $gen->create_course(['numsections' => 2]);
        foreach (['doc', 'doc2', 'al1', 'al2', 'ajeno'] as $u) {
            $this->$u = $gen->create_user(['firstname' => $u]);
            $gen->enrol_user($this->$u->id, $this->course->id, 'student');
        }
        $g = $gen->create_group(['courseid' => $this->course->id]);
        $gen->create_group_member(['groupid' => $g->id, 'userid' => $this->al1->id]);
        $gen->create_group_member(['groupid' => $g->id, 'userid' => $this->al2->id]);
        $gen->create_group_member(['groupid' => $g->id, 'userid' => $this->doc->id]);
        $sec = $DB->get_record('course_sections', ['course' => $this->course->id, 'section' => 1]);
        $id = $DB->insert_record('gmk_class', (object)[
            'name' => 'FIS-A', 'type' => 1, 'learningplanid' => 0, 'periodid' => 0, 'courseid' => 0,
            'instructorid' => $this->doc->id, 'inittime' => '08:00', 'endtime' => '10:00', 'classdays' => '1/0/0/0/0/0/0',
            'corecourseid' => $this->course->id, 'groupid' => $g->id, 'coursesectionid' => $sec->id,
            'usermodified' => 2, 'timecreated' => time(), 'timemodified' => time(), 'closed' => 0,
        ]);
        $this->clase = $DB->get_record('gmk_class', ['id' => $id]);
        // Como en producción: la sección del grupo solo la ven los miembros del grupo.
        $DB->set_field('course_sections', 'availability',
            json_encode(['op' => '&', 'c' => [['type' => 'group', 'id' => (int)$g->id]], 'showc' => [false]]), ['id' => $sec->id]);
        rebuild_course_cache($this->course->id, true);
    }

    private function falla(callable $fn, string $codigo): void {
        try {
            $fn();
            $this->fail('Se esperaba la regla ' . $codigo);
        } catch (regla_exception $e) {
            $this->assertSame($codigo, $e->codigo, $e->getMessage());
        }
    }

    private function a(\stdClass $u, string $rol = ''): actor {
        return new actor((int)$u->id, $rol);
    }

    private function hoy(int $dias = 0): string {
        return date('Y-m-d', time() + $dias * DAYSECS);
    }

    public function test_tareas_reglas_v332(): void {
        $cid = (int)$this->clase->id;
        $this->falla(fn() => tarea::crear($this->a($this->doc2), $cid, 'T1', $this->hoy(3)), 'no_es_tuyo');
        $this->falla(fn() => tarea::crear($this->a($this->doc), $cid, 'T1', $this->hoy(-1)), 'tarea_vencida');
        $cmid = tarea::crear($this->a($this->doc), $cid, 'Investigación', $this->hoy(3), '<p>Ley de Boyle</p>')['cmid'];

        $lista = tarea::listar($this->a($this->doc), $cid);
        $this->assertCount(1, $lista);
        $this->assertSame(80, $lista[0]['minPalabras']);
        $this->assertSame(2, $lista[0]['alumnos']);

        $txt = str_repeat('presión ', 85);
        $this->falla(fn() => tarea::entregar($this->a($this->ajeno), $cid, $cmid, $txt), 'no_es_tu_grupo');
        $this->falla(fn() => tarea::entregar($this->a($this->al1), $cid, $cmid, 'muy corto'), 'tarea_palabras');
        tarea::entregar($this->a($this->al1), $cid, $cmid, $txt, [['nombre' => 'calculo.txt', 'contenido' => base64_encode('P1V1=P2V2')]]);
        // El observador existente assign_submission_created busca el assign con el id equivocado
        // (objectid es la entrega, no la tarea) y deja un debugging(); no es del aula.
        $this->resetDebugging();
        $this->falla(fn() => tarea::entregar($this->a($this->al1), $cid, $cmid, $txt), 'tarea_ya_entregada');

        $mia = tarea::listar($this->a($this->al1), $cid)[0]['miEntrega'];
        $this->assertTrue($mia['entregada']);
        $this->assertSame(85, $mia['palabras']);
        $this->assertCount(1, $mia['archivos']);
        $this->assertStringContainsString('/webservice/pluginfile.php/', $mia['archivos'][0]['url']);

        $this->falla(fn() => tarea::calificar($this->a($this->doc2), $cid, $cmid, $this->al1->id, 90), 'no_es_tuyo');
        $this->falla(fn() => tarea::calificar($this->a($this->doc), $cid, $cmid, $this->al2->id, 90), 'sin_entrega');
        $this->falla(fn() => tarea::calificar($this->a($this->doc), $cid, $cmid, $this->al1->id, 101), 'tarea_nota');
        $this->falla(fn() => tarea::calificar($this->a($this->doc), $cid, $cmid, $this->al1->id, -5), 'tarea_nota');
        tarea::calificar($this->a($this->doc), $cid, $cmid, $this->al1->id, 100, 'Bien');
        $mia = tarea::listar($this->a($this->al1), $cid)[0]['miEntrega'];
        $this->assertEquals(100, $mia['nota']);
        $this->assertStringContainsString('Bien', $mia['comentario'], 'el alumno ve el comentario del docente (P280)');

        $det = tarea::detalle($this->a($this->doc), $cid, $cmid);
        $this->assertCount(2, $det['filas']);

        // Componentes: al1 = 100; al2 pendiente hasta que venza; vencida sin entregar = 0.
        $c = componentes::de_clase($this->a($this->doc), $cid);
        $porid = array_column($c['alumnos'], null, 'userid');
        $this->assertSame(100, $porid[$this->al1->id]['tareas']);
        $this->assertNull($porid[$this->al2->id]['tareas']);
        $this->assertNull($porid[$this->al1->id]['pruebas']);
        $this->assertFalse($porid[$this->al1->id]['auto']['pruebas']);
        $c = componentes::de_clase($this->a($this->doc), $cid, time() + 5 * DAYSECS);
        $porid = array_column($c['alumnos'], null, 'userid');
        $this->assertSame(0, $porid[$this->al2->id]['tareas']);
    }

    /** Ramiro, 28-dic-2026: el módulo vencía por la fecha general aunque el estudiante tuviera su plazo activo. */
    public function test_plazo_de_cada_estudiante(): void {
        global $DB;
        $cid = (int)$this->clase->id;
        $cmid = tarea::crear($this->a($this->doc), $cid, 'Módulo', $this->hoy(3))['cmid'];
        $as = (int)$DB->get_field('course_modules', 'instance', ['id' => $cmid]);
        $ayer = time() - DAYSECS;
        $DB->update_record('assign', (object)['id' => $as, 'duedate' => $ayer, 'cutoffdate' => $ayer]);
        $txt = str_repeat('palabra ', 90);
        $notas = fn() => array_column(componentes::de_clase($this->a($this->doc), $cid)['alumnos'], 'tareas', 'userid');
        $this->assertSame(0, $notas()[$this->al1->id], 'sin plazo propio, vencida cuenta 0');
        $this->falla(fn() => tarea::entregar($this->a($this->al1), $cid, $cmid, $txt), 'tarea_fuera_plazo');

        // al1: inscripción al módulo con plazo activo (la prórroga aún no está en Moodle). al2 sigue con la fecha general.
        $plazo = time() + 20 * DAYSECS;
        $DB->set_field('gmk_class', 'is_module', 1, ['id' => $cid]);
        $ins = $DB->insert_record('gmk_module_enrollment', (object)['classid' => $cid, 'userid' => $this->al1->id,
            'enrolldate' => $ayer, 'duedate' => $plazo, 'status' => 'active', 'timecreated' => $ayer, 'timemodified' => $ayer, 'usermodified' => 2]);
        $this->assertSame($plazo, tarea::listar($this->a($this->al1), $cid)[0]['limite']);
        $this->assertSame($ayer, tarea::listar($this->a($this->al2), $cid)[0]['limite']);
        $this->assertSame($plazo, contenido::detalle($this->a($this->al1), $cid, $cmid, false)['tarea']['limite']);
        $this->assertSame($plazo, array_column(tarea::detalle($this->a($this->doc), $cid, $cmid)['filas'], 'limite', 'userid')[$this->al1->id]);
        $this->assertNull($notas()[$this->al1->id], 'con plazo activo sigue pendiente');
        $this->assertSame(0, $notas()[$this->al2->id]);
        $this->falla(fn() => tarea::entregar($this->a($this->al2), $cid, $cmid, $txt), 'tarea_fuera_plazo');
        tarea::entregar($this->a($this->al1), $cid, $cmid, $txt);
        $this->resetDebugging();
        $mia = tarea::listar($this->a($this->al1), $cid)[0]['miEntrega'];
        $this->assertTrue($mia['entregada']);
        $this->assertFalse($mia['tarde']);
        $this->assertEquals($plazo, $DB->get_field('assign_user_flags', 'extensionduedate', ['assignment' => $as, 'userid' => $this->al1->id]));

        // al2: excepción de la tarea que solo mueve la fecha de entrega; Moodle cortaría por el cierre general.
        $DB->insert_record('assign_overrides', (object)['assignid' => $as, 'userid' => $this->al2->id, 'sortorder' => 0, 'duedate' => $plazo]);
        tarea::entregar($this->a($this->al2), $cid, $cmid, $txt);
        $this->resetDebugging();
        $this->assertTrue(tarea::listar($this->a($this->al2), $cid)[0]['miEntrega']['entregada']);
    }

    /** Ramiro, 28-dic-2026: Informática tiene un módulo general y otro «PARA BUZOS»; cada quien ve el de su carrera. */
    public function test_modulo_segun_la_carrera(): void {
        global $DB;
        $dbman = $DB->get_manager();
        if (!$dbman->table_exists('local_learning_users')) { // tabla de otro plugin: en este entorno puede no estar
            $t = new \xmldb_table('local_learning_users');
            $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
            $t->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $t->add_field('learningplanid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $t->add_field('userrolename', XMLDB_TYPE_CHAR, '50');
            $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $dbman->create_table($t);
        }
        $cid = (int)$this->clase->id;
        $doc = $this->a($this->doc);
        [$az, $so] = [(int)$this->al1->id, (int)$this->al2->id];
        foreach ([[$az, 2], [$az, 30], [$so, 3], [$so, 14]] as [$u, $plan]) {
            $DB->insert_record('local_learning_users', (object)['userid' => $u, 'learningplanid' => $plan, 'userrolename' => 'student']);
        }
        $gen = tarea::crear($doc, $cid, 'INFORMÁTICA APLICADA (MÓDULO)', $this->hoy(3))['cmid'];
        $buz = tarea::crear($doc, $cid, 'INFORMÁTICA APLICADA (MÓDULO) PARA BUZOS', $this->hoy(3))['cmid'];
        $ve = fn($al) => array_column(tarea::listar($this->a($al), $cid), 'cmid');
        $this->assertSame([$gen, $buz], $ve($this->al1), 'solo se separan los módulos');

        $DB->set_field('gmk_class', 'is_module', 1, ['id' => $cid]);
        $this->assertSame([$gen], $ve($this->al1));
        $this->assertSame([$buz], $ve($this->al2));
        $enarbol = function($al) use ($cid) {
            $ids = [];
            foreach (contenido::arbol($this->a($al), $cid)['secciones'] as $s) {
                $ids = array_merge($ids, array_column($s['items'], 'cmid'));
            }
            return $ids;
        };
        $this->assertContains($gen, $enarbol($this->al1));
        $this->assertNotContains($buz, $enarbol($this->al1));
        $this->assertNotContains($gen, $enarbol($this->al2));

        // El docente ve en cada una solo a los suyos, y nadie entrega la de otra carrera.
        $this->assertSame([1, 1], array_column(tarea::listar($doc, $cid), 'alumnos'));
        $this->assertSame([$so], array_column(tarea::detalle($doc, $cid, $buz)['filas'], 'userid'));
        $txt = str_repeat('palabra ', 90);
        $this->falla(fn() => tarea::entregar($this->a($this->al1), $cid, $buz, $txt), 'tarea_otra_carrera');

        // La nota: azafata con 91 en el suyo; el de buzos vencido no le cuenta 0.
        tarea::entregar($this->a($this->al1), $cid, $gen, $txt);
        tarea::calificar($doc, $cid, $gen, $az, 91);
        $this->resetDebugging();
        $as = fn($cm) => (int)$DB->get_field('course_modules', 'instance', ['id' => $cm]);
        $DB->set_field('assign', 'duedate', time() - DAYSECS, ['id' => $as($buz)]);
        $notas = fn() => array_column(componentes::de_clase($doc, $cid)['alumnos'], null, 'userid');
        $this->assertEquals(91, $notas()[$az]['tareas']);
        $this->assertSame([$gen], array_keys($notas()[$az]['detalle']['tareas']));
        $this->assertEquals(0, $notas()[$so]['tareas']);

        // Soldadura que ya hizo la general y tiene nota: conserva esa y no se le pide la de buzos.
        $DB->insert_record('assign_submission', (object)['assignment' => $as($gen), 'userid' => $so, 'timecreated' => 1, 'timemodified' => 1,
            'status' => 'submitted', 'groupid' => 0, 'attemptnumber' => 0, 'latest' => 1]);
        $this->assertSame([$gen, $buz], $ve($this->al2), 'entregada sin nota: ve las dos');
        $DB->insert_record('assign_grades', (object)['assignment' => $as($gen), 'userid' => $so, 'timecreated' => 1, 'timemodified' => 1,
            'grader' => 2, 'grade' => 91, 'attemptnumber' => 0]);
        $this->assertSame([$gen], $ve($this->al2));
        $this->assertEquals(91, $notas()[$so]['tareas']);
    }

    /** Ramiro, 28-dic-2026 (tarjeta): los próximos módulos de Informática nacen con la versión de buzos. */
    public function test_modulo_nuevo_de_informatica_nace_con_buzos(): void {
        global $DB;
        $cid = (int)$this->clase->id;
        $curso = (int)$this->course->id;
        $nombres = fn($s) => array_values($DB->get_records_sql_menu("SELECT cm.id, a.name FROM {course_modules} cm JOIN {assign} a ON a.id = cm.instance
            JOIN {modules} m ON m.id = cm.module AND m.name = 'assign' WHERE cm.section = ? ORDER BY cm.id", [$s]));
        $DB->update_record('course', (object)['id' => $curso, 'shortname' => 'INFOA', 'fullname' => 'INFORMÁTICA APLICADA']);
        $sec = (int)$this->clase->coursesectionid;
        $DB->update_record('gmk_class', (object)['id' => $cid, 'is_module' => 1, 'timecreated' => \local_grupomakro_core\aula\carrera::VERSIONES_DESDE - 1]);

        // Ya estaba abierto: solo la general, como hasta ahora.
        module_grading::ensure_activity($cid);
        module_grading::ensure_activity($cid);
        $this->assertSame(['INFORMÁTICA APLICADA'], $nombres($sec));

        // El de buzos que ya existía en la materia, con sus indicaciones y su archivo.
        $modelo = $this->getDataGenerator()->create_module('assign', ['course' => $curso, 'section' => 2, 'name' => 'INFORMÁTICA APLICADA (MÓDULO) PARA BUZOS', 'intro' => 'Haz la bitácora']);
        get_file_storage()->create_file_from_string(['contextid' => \context_module::instance($modelo->cmid)->id, 'component' => 'mod_assign',
            'filearea' => 'introattachment', 'itemid' => 0, 'filepath' => '/', 'filename' => 'guia.pdf'], 'x');

        // Módulo nuevo: nace con las dos y no se repiten en la siguiente inscripción.
        $DB->set_field('gmk_class', 'timecreated', \local_grupomakro_core\aula\carrera::VERSIONES_DESDE + 1, ['id' => $cid]);
        module_grading::ensure_activity($cid);
        module_grading::ensure_activity($cid);
        $this->resetDebugging();
        $this->assertSame(['INFORMÁTICA APLICADA', 'INFORMÁTICA APLICADA PARA BUZOS'], $nombres($sec));
        $n = $DB->get_record_sql("SELECT a.id, a.intro, cm.id AS cmid FROM {assign} a JOIN {course_modules} cm ON cm.instance = a.id
            JOIN {modules} m ON m.id = cm.module AND m.name = 'assign' WHERE a.name = ?", ['INFORMÁTICA APLICADA PARA BUZOS']);
        $this->assertSame('Haz la bitácora', $n->intro);
        $this->assertTrue(get_file_storage()->file_exists(\context_module::instance($n->cmid)->id, 'mod_assign', 'introattachment', 0, '/', 'guia.pdf'));
        $fam = \local_grupomakro_core\aula\carrera::familias([1 => 'INFORMÁTICA APLICADA', 2 => 'INFORMÁTICA APLICADA PARA BUZOS', 3 => 'Taller', 4 => 'Taller de buceo']);
        $this->assertSame([[1 => [], 2 => ['SSA', 'BUC']]], $fam);

        // Otra materia no cambia.
        $DB->set_field('course', 'shortname', 'OTRA', ['id' => $curso]);
        $DB->delete_records('course_modules', ['id' => $n->cmid]);
        module_grading::ensure_activity($cid);
        $this->assertSame(['INFORMÁTICA APLICADA'], $nombres($sec));
    }

    /** Las tareas de los módulos solo reciben archivos: no se pide texto, que Moodle no guarda, y el archivo es obligatorio. */
    public function test_tarea_que_solo_recibe_archivos(): void {
        global $DB;
        $cid = (int)$this->clase->id;
        $cmid = tarea::crear($this->a($this->doc), $cid, 'Módulo', $this->hoy(3))['cmid'];
        $as = (int)$DB->get_field('course_modules', 'instance', ['id' => $cmid]);
        $DB->set_field('assign_plugin_config', 'value', '0', ['assignment' => $as, 'plugin' => 'onlinetext',
            'subtype' => 'assignsubmission', 'name' => 'enabled']);
        $t = tarea::listar($this->a($this->al1), $cid)[0];
        $this->assertSame([0, true], [$t['minPalabras'], $t['soloArchivos']]);
        $this->falla(fn() => tarea::entregar($this->a($this->al1), $cid, $cmid, ''), 'tarea_archivo');
        tarea::entregar($this->a($this->al1), $cid, $cmid, '', [['nombre' => 'modulo.pdf', 'contenido' => base64_encode('x')]]);
        $this->resetDebugging();
        $mia = tarea::listar($this->a($this->al1), $cid)[0]['miEntrega'];
        $this->assertTrue($mia['entregada']);
        $this->assertCount(1, $mia['archivos']);
    }

    /** Lo mismo en las evaluaciones; la que el docente cierra a mano queda cerrada para todos. */
    public function test_plazo_de_cada_estudiante_en_evaluacion(): void {
        global $DB;
        $cid = (int)$this->clase->id;
        $cmid = cuestionario::crear($this->a($this->doc), $cid, ['etapa' => 25, 'cierra' => $this->hoy(3), 'preguntas' => [
            ['q' => '¿2 + 2?', 'options' => ['4', '5'], 'answer' => 0]]])['cmid'];
        $quiz = (int)$DB->get_field('course_modules', 'instance', ['id' => $cmid]);
        $ayer = time() - DAYSECS;
        $DB->set_field('quiz', 'timeclose', $ayer, ['id' => $quiz]);
        $plazo = time() + 20 * DAYSECS;
        $DB->insert_record('quiz_overrides', (object)['quiz' => $quiz, 'userid' => $this->al1->id, 'timeclose' => $plazo]);
        $de = fn($u) => cuestionario::listar($this->a($u), $cid)[0];
        $this->assertTrue($de($this->al1)['abierta']);
        $this->assertSame($plazo, $de($this->al1)['cierra']);
        $this->assertFalse($de($this->al2)['abierta']);
        $notas = array_column(componentes::de_clase($this->a($this->doc), $cid)['alumnos'], 'pruebas', 'userid');
        $this->assertNull($notas[$this->al1->id]);
        $this->assertSame(0, $notas[$this->al2->id]);
        $this->falla(fn() => cuestionario::iniciar($this->a($this->al2), $cid, $cmid), 'eval_cerrada');
        $it = cuestionario::iniciar($this->a($this->al1), $cid, $cmid);
        $this->assertSame($plazo, $it['vence']);
        $slot = $it['preguntas'][0];
        $bien = array_values(array_filter($slot['opciones'], fn($o) => strpos($o['texto'], '4') !== false))[0]['valor'];
        $r = cuestionario::guardar($this->a($this->al1), $it['intentoId'], [$slot['slot'] => $bien], true);
        $this->assertArrayNotHasKey('fueraDeTiempo', $r);
        $this->assertEquals(100, $r['nota']);

        // Cerrada a mano: la excepción de al2 no la reabre.
        $DB->insert_record('quiz_overrides', (object)['quiz' => $quiz, 'userid' => $this->al2->id, 'timeclose' => $plazo]);
        $this->assertTrue($de($this->al2)['abierta']);
        cuestionario::cerrar($this->a($this->doc), $cid, $cmid);
        $this->assertFalse($de($this->al2)['abierta']);
    }

    /** A281: el docente entra a la sala «de ahora» del grupo sin elegir la actividad. */
    public function test_bbb_sala_de_ahora(): void {
        $gen = $this->getDataGenerator();
        $t = time();
        $this->falla(fn() => contenido::bbb_actual($this->clase, $t), 'sin_sala');
        $mk = function(int $abre, int $cierra) use ($gen) {
            return (int)$gen->create_module('bigbluebuttonbn', ['course' => $this->course->id, 'section' => 1,
                'openingtime' => $abre, 'closingtime' => $cierra])->cmid;
        };
        $vieja = $mk($t - 8 * DAYSECS, $t - 7 * DAYSECS);
        $manana = $mk($t + DAYSECS, $t + DAYSECS + 7200);
        $this->assertSame($manana, contenido::bbb_actual($this->clase, $t), 'sin sala abierta: la próxima');
        $hoy = $mk($t - 600, $t + 7200);
        $this->assertSame($hoy, contenido::bbb_actual($this->clase, $t), 'la que está abierta ahora');
        $this->assertSame($hoy, contenido::bbb_actual($this->clase, $t + 1800));
        $this->assertNotSame($vieja, contenido::bbb_actual($this->clase, $t));
        // Otra sección (otro grupo) no cuenta.
        $gen->create_module('bigbluebuttonbn', ['course' => $this->course->id, 'section' => 2, 'openingtime' => $t - 60, 'closingtime' => $t + 60]);
        $this->assertSame($hoy, contenido::bbb_actual($this->clase, $t));
    }

    /** T435: sin matrícula activa en el curso, la clase en vivo explica el porqué (antes «Curso o actividad no accesible»). */
    public function test_bbb_sin_matricula_activa(): void {
        global $DB;
        $t = time();
        $cm = (int)$this->getDataGenerator()->create_module('bigbluebuttonbn', ['course' => $this->course->id, 'section' => 1,
            'openingtime' => $t - 600, 'closingtime' => $t + 7200])->cmid;
        $ue = $DB->get_record_sql('SELECT ue.* FROM {user_enrolments} ue JOIN {enrol} e ON e.id = ue.enrolid
                                    WHERE e.courseid = ? AND ue.userid = ?', [$this->course->id, $this->al2->id], MUST_EXIST);
        $DB->set_field('user_enrolments', 'status', ENROL_USER_SUSPENDED, ['id' => $ue->id]);
        $this->falla(fn() => contenido::bbb($this->a($this->al2), (int)$this->clase->id, $cm), 'sin_matricula');
    }

    /** Doc 88 G.3 n.º 15 (A.5): una tarea publicada se anula con motivo, sin borrar entregas. */
    public function test_anular_tarea_publicada(): void {
        global $DB;
        $cid = (int)$this->clase->id;
        $cmid = tarea::crear($this->a($this->doc), $cid, 'Para anular', $this->hoy(3))['cmid'];
        $txt = str_repeat('palabra ', 90);
        tarea::entregar($this->a($this->al1), $cid, $cmid, $txt);
        $this->resetDebugging(); // observador previo (assign_submission_created), no es del aula

        $this->falla(fn() => tarea::anular($this->a($this->doc2), $cid, $cmid, 'Motivo suficientemente largo'), 'no_es_tuyo');
        $this->falla(fn() => tarea::anular($this->a($this->al1), $cid, $cmid, 'Motivo suficientemente largo'), 'no_es_tuyo');
        $this->falla(fn() => tarea::anular($this->a($this->doc), $cid, $cmid, 'corto'), 'motivo');
        $r = tarea::anular($this->a($this->doc), $cid, $cmid, '  Se publicó en el grupo equivocado  ');
        $this->assertTrue($r['anulada']);
        $this->falla(fn() => tarea::anular($this->a($this->doc), $cid, $cmid, 'Otra vez la misma tarea'), 'ya_anulada');

        // Entrega conservada; ya no recibe entregas ni calificaciones; el alumno no la ve.
        $as = $DB->get_field('course_modules', 'instance', ['id' => $cmid]);
        $this->assertTrue($DB->record_exists('assign_submission', ['assignment' => $as, 'userid' => $this->al1->id, 'status' => 'submitted']));
        $this->falla(fn() => tarea::entregar($this->a($this->al2), $cid, $cmid, $txt), 'tarea_anulada');
        $this->falla(fn() => tarea::calificar($this->a($this->doc), $cid, $cmid, $this->al1->id, 90), 'tarea_anulada');
        $this->assertNotContains($cmid, array_column(tarea::listar($this->a($this->al1), $cid), 'cmid'));
        $mia = array_column(tarea::listar($this->a($this->doc), $cid), null, 'cmid')[$cmid];
        $this->assertTrue($mia['anulada']);
        $this->assertSame('Se publicó en el grupo equivocado', $mia['anulacion']['motivo']);
        $this->assertSame(1, $mia['entregas']);
        $c = componentes::de_clase($this->a($this->doc), $cid);
        $this->assertArrayNotHasKey($cmid, $c['alumnos'][0]['detalle']['tareas']);

        // Académico también puede anular (otra tarea).
        $cm2 = tarea::crear($this->a($this->doc), $cid, 'Otra', $this->hoy(3))['cmid'];
        $ac = $this->a($this->doc2, 'academico');
        $ac->nombre = 'Coordinación Académica';
        tarea::anular($ac, $cid, $cm2, 'Duplicada con la tarea anterior');
        $fila = array_column(tarea::listar($this->a($this->doc), $cid), null, 'cmid')[$cm2];
        $this->assertSame('Coordinación Académica', $fila['anulacion']['por']);
    }

    /** Capacitación (16-dic): el docente escribe preguntas propias de todos los tipos; el alumno las responde y se califican solas. */
    public function test_preguntas_propias_de_todos_los_tipos(): void {
        $cid = (int)$this->clase->id;
        $doc = $this->a($this->doc);
        $this->falla(fn() => cuestionario::crear($doc, $cid, ['preguntas' => [['tipo' => 'vf', 'q' => 'x']]]), 'pregunta');
        $this->falla(fn() => cuestionario::crear($doc, $cid, ['preguntas' => [['tipo' => 'corta', 'q' => 'x', 'respuestas' => ['  ']]]]), 'pregunta');
        $this->falla(fn() => cuestionario::crear($doc, $cid, ['preguntas' => [['tipo' => 'numerica', 'q' => 'x', 'answer' => 'diez']]]), 'pregunta');
        $this->falla(fn() => cuestionario::crear($doc, $cid, ['preguntas' => [['tipo' => 'numerica', 'q' => 'x', 'answer' => 3, 'tolerancia' => -1]]]), 'pregunta');
        $this->falla(fn() => cuestionario::crear($doc, $cid, ['preguntas' => [['tipo' => 'emparejar', 'q' => 'x', 'pares' => [['a', '1'], ['b', '2']]]]]), 'pregunta');
        $this->falla(fn() => cuestionario::crear($doc, $cid, ['preguntas' => [['tipo' => 'emparejar', 'q' => 'x', 'pares' => [['a', '1'], ['b', ''], ['c', '3']]]]]), 'pregunta');
        $this->falla(fn() => cuestionario::crear($doc, $cid, ['preguntas' => [['tipo' => 'dibujo', 'q' => 'x']]]), 'pregunta');
        $r = cuestionario::crear($doc, $cid, ['etapa' => 50, 'titulo' => 'Tipos', 'preguntas' => [
            ['tipo' => 'vf', 'q' => 'El agua hierve a 100 °C a nivel del mar', 'answer' => 'verdadero'],
            ['tipo' => 'corta', 'q' => 'Gas que respiramos', 'respuestas' => ['oxígeno', 'oxigeno']],
            ['tipo' => 'numerica', 'q' => 'Atmósferas a 10 m', 'answer' => '2', 'tolerancia' => '0,1'],
            ['tipo' => 'emparejar', 'q' => 'Empareja', 'pares' => [['Panamá', 'Panamá'], ['Costa Rica', 'San José'], ['Colombia', 'Bogotá']]],
            ['tipo' => 'abierta', 'q' => 'Explica la ley de Boyle'],
        ]]);
        $this->assertSame(5, $r['preguntas']);
        $it = cuestionario::iniciar($this->a($this->al1), $cid, $r['cmid']);
        $tipos = array_column($it['preguntas'], 'tipo');
        sort($tipos);
        $this->assertSame(['essay', 'match', 'numerical', 'shortanswer', 'truefalse'], $tipos);
        $resp = [];
        foreach ($it['preguntas'] as $p) {
            switch ($p['tipo']) {
                case 'truefalse': $resp[$p['slot']] = 1; break;
                case 'shortanswer': $resp[$p['slot']] = 'Oxígeno'; break;
                case 'numerical': $resp[$p['slot']] = '2.05'; break;
                case 'essay': $resp[$p['slot']] = 'Presión por volumen constante'; break;
                case 'match':
                    $porTexto = [];
                    foreach ($p['opciones'] as $o) {
                        $porTexto[$o['texto']] = $o['valor'];
                    }
                    $quiere = ['Panamá' => 'Panamá', 'Costa Rica' => 'San José', 'Colombia' => 'Bogotá'];
                    $m = [];
                    foreach ($p['enunciados'] as $e) {
                        $m[$e['valor']] = $porTexto[$quiere[strip_tags($e['texto'])]];
                    }
                    $resp[$p['slot']] = $m;
                    break;
            }
        }
        $g = cuestionario::guardar($this->a($this->al1), $it['intentoId'], $resp, true);
        $this->assertSame('finished', $g['estado']);
        // La abierta espera al docente: sin nota todavía; las 4 automáticas quedan correctas.
        $this->assertNull($g['nota']);
        $quba = \question_engine::load_questions_usage_by_activity(
            $GLOBALS['DB']->get_field('quiz_attempts', 'uniqueid', ['id' => $it['intentoId']]));
        $bien = 0;
        foreach ($quba->get_slots() as $slot) {
            if ($quba->get_question($slot)->get_type_name() !== 'essay') {
                $this->assertEquals(1, $quba->get_question_mark($slot), $quba->get_question($slot)->get_type_name());
                $bien++;
            }
        }
        $this->assertSame(4, $bien);
    }

    /** Capacitación (16-dic): foros del grupo desde la v332 sobre mod_forum. */
    public function test_foros_crear_y_participar(): void {
        $cid = (int)$this->clase->id;
        $this->falla(fn() => foro::crear($this->a($this->al1), $cid, 'Debate'), 'no_es_tuyo');
        $this->falla(fn() => foro::crear($this->a($this->doc), $cid, '  '), 'titulo');
        $cm = foro::crear($this->a($this->doc), $cid, 'Debate de presión', "Comenta un ejemplo\n\nde tu oficio")['cmid'];
        $l = foro::listar($this->a($this->al1), $cid);
        $this->assertSame('alumno', $l['rol']);
        $this->assertSame([$cm], array_column($l['foros'], 'cmid'));
        $this->falla(fn() => foro::listar($this->a($this->ajeno), $cid), 'no_es_tuyo');

        $this->falla(fn() => foro::publicar($this->a($this->al1), $cid, $cm, 'Hola a todos', ''), 'foro_vacio');
        $this->falla(fn() => foro::publicar($this->a($this->al1), $cid, $cm, ' ', 'Tema'), 'foro_vacio');
        $this->falla(fn() => foro::publicar($this->a($this->ajeno), $cid, $cm, 'Hola', 'Tema'), 'no_es_tuyo');
        $this->falla(fn() => foro::publicar($this->a($this->doc2, 'academico'), $cid, $cm, 'Hola', 'Tema'), 'no_es_tuyo');
        $t = foro::publicar($this->a($this->al1), $cid, $cm, "En buceo <b>la presión</b> sube 1 ata cada 10 m", 'Mi ejemplo')['tema'];
        $det = foro::detalle($this->a($this->doc), $cid, $cm);
        $this->assertCount(1, $det['temas']);
        $primero = $det['temas'][0]['mensajes'][0];
        $this->assertSame((int)$this->al1->id, $primero['autorId']);
        $this->assertStringContainsString('&lt;b&gt;', $primero['mensaje'], 'el texto del alumno se guarda escapado');
        $r = foro::publicar($this->a($this->doc), $cid, $cm, 'Muy bien, ¿y a 30 m?', '', $primero['id']);
        $this->assertSame($t, $r['tema']);
        foro::publicar($this->a($this->al2), $cid, $cm, '4 ata en total', '', $r['id']);
        $det = foro::detalle($this->a($this->al2), $cid, $cm);
        $ms = $det['temas'][0]['mensajes'];
        $this->assertCount(3, $ms);
        $this->assertTrue($ms[1]['esDocente']);
        $this->assertSame($r['id'], $ms[2]['responde']);
        $this->assertTrue($ms[2]['mio']);
        $this->falla(fn() => foro::publicar($this->a($this->al1), $cid, $cm, 'x y', '', 999999), 'foro_mensaje');
        $sup = foro::detalle($this->a($this->doc2, 'academico'), $cid, $cm);
        $this->assertFalse($sup['puedeEscribir']);
        $l = foro::listar($this->a($this->doc), $cid);
        $this->assertSame([1, 3], [$l['foros'][0]['temas'], $l['foros'][0]['mensajes']]);
    }

    public function test_docente_califica_pregunta_abierta(): void {
        $cid = (int)$this->clase->id;
        $cmid = cuestionario::crear($this->a($this->doc), $cid, ['etapa' => 25, 'preguntas' => [
            ['tipo' => 'vf', 'q' => 'El agua moja', 'answer' => true],
            ['tipo' => 'abierta', 'q' => 'Explica por qué'],
        ]])['cmid'];
        $it = cuestionario::iniciar($this->a($this->al1), $cid, $cmid);
        $abierta = array_values(array_filter($it['preguntas'], fn($p) => $p['tipo'] === 'essay'))[0]['slot'];
        $vf = array_values(array_filter($it['preguntas'], fn($p) => $p['tipo'] === 'truefalse'))[0]['slot'];
        $id = $it['intentoId'];
        $this->falla(fn() => cuestionario::calificar($this->a($this->doc), $id, [$abierta => ['nota' => 80]]), 'eval_sin_terminar');
        $g = cuestionario::guardar($this->a($this->al1), $id, [$vf => 1, $abierta => 'Porque sí'], true);
        $this->assertNull($g['nota']); // falta que el docente califique
        $this->falla(fn() => cuestionario::calificar($this->a($this->doc2), $id, [$abierta => ['nota' => 80]]), 'no_es_tuyo');
        $this->falla(fn() => cuestionario::calificar($this->a($this->doc), $id, [$abierta => ['nota' => 101]]), 'tarea_nota');
        $this->falla(fn() => cuestionario::calificar($this->a($this->doc), $id, [99 => ['nota' => 80]]), 'pregunta');
        $r = cuestionario::calificar($this->a($this->doc), $id, [$abierta => ['nota' => 80, 'comentario' => 'Bien']]);
        $this->assertSame(0, $r['porCalificar']);
        $this->assertEquals(90, $r['nota']);
        $f = cuestionario::listar($this->a($this->doc), $cid)[0]['filas'];
        $this->assertContains(90.0, array_column($f, 'nota'));
    }

    public function test_evaluacion_con_preguntas_propias(): void {
        $cid = (int)$this->clase->id;
        $this->falla(fn() => cuestionario::crear($this->a($this->doc), $cid, ['etapa' => 30, 'preguntas' => [['q' => 'x', 'options' => ['a', 'b'], 'answer' => 0]]]), 'etapa');
        $this->falla(fn() => cuestionario::crear($this->a($this->doc), $cid, ['etapa' => 25]), 'eval_sin_preguntas');
        $r = cuestionario::crear($this->a($this->doc), $cid, ['etapa' => 25, 'titulo' => 'Parcial 1', 'preguntas' => [
            ['q' => '¿Cuántas ata a 10 m?', 'options' => ['1 ata', '2 ata', '3 ata'], 'answer' => 1],
            ['q' => '¿Cuántas ata a 20 m?', 'options' => ['1 ata', '2 ata', '3 ata'], 'answer' => 2],
        ]]);
        $cmid = $r['cmid'];
        $this->assertSame(2, $r['preguntas']);

        $this->falla(fn() => cuestionario::iniciar($this->a($this->ajeno), $cid, $cmid), 'no_es_tu_grupo');
        $it = cuestionario::iniciar($this->a($this->al1), $cid, $cmid);
        $this->assertCount(2, $it['preguntas']);
        $this->assertFalse($it['conRevision']);
        $this->assertSame('multichoice', $it['preguntas'][0]['tipo']);
        $this->assertCount(3, $it['preguntas'][0]['opciones']);
        // Retomar devuelve el mismo intento.
        $this->assertSame($it['intentoId'], cuestionario::iniciar($this->a($this->al1), $cid, $cmid)['intentoId']);

        // Responde la 1 bien y la 2 mal: busca la opción por su texto (el orden se baraja).
        $resp = [];
        foreach ($it['preguntas'] as $p) {
            $quiere = strpos($p['texto'], '10 m') !== false ? '2 ata' : '1 ata';
            foreach ($p['opciones'] as $o) {
                if (strip_tags($o['texto']) === $quiere) {
                    $resp[$p['slot']] = $o['valor'];
                }
            }
        }
        $this->assertCount(2, $resp);
        $this->falla(fn() => cuestionario::guardar($this->a($this->al2), $it['intentoId'], $resp), 'intento');
        $g = cuestionario::guardar($this->a($this->al1), $it['intentoId'], $resp);
        $this->assertSame('inprogress', $g['estado']);
        $re = cuestionario::intento($this->a($this->al1), $it['intentoId']);
        $this->assertNotNull($re['preguntas'][0]['respuesta']);
        $g = cuestionario::guardar($this->a($this->al1), $it['intentoId'], [], true);
        $this->assertSame('finished', $g['estado']);
        $this->assertEquals(50, $g['nota']);
        $this->falla(fn() => cuestionario::iniciar($this->a($this->al1), $cid, $cmid), 'eval_ya_presentada');

        // al2 abre y no envía; al cerrar se envía como está.
        cuestionario::iniciar($this->a($this->al2), $cid, $cmid);
        $this->falla(fn() => cuestionario::cerrar($this->a($this->doc2), $cid, $cmid), 'no_es_tuyo');
        $cerr = cuestionario::cerrar($this->a($this->doc), $cid, $cmid);
        $this->assertSame(1, $cerr['intentosEnviados']);
        $this->falla(fn() => cuestionario::iniciar($this->a($this->al2), $cid, $cmid), 'eval_cerrada');

        // Tras el cierre el alumno ve la corrección.
        $rev = cuestionario::intento($this->a($this->al1), $it['intentoId']);
        $this->assertTrue($rev['conRevision']);
        $this->assertNotSame('', $rev['preguntas'][0]['revision']['respuestaCorrecta']);

        $lista = cuestionario::listar($this->a($this->doc), $cid);
        $this->assertSame(25, $lista[0]['etapa']);
        $this->assertFalse($lista[0]['abierta']);
        $c = componentes::de_clase($this->a($this->doc), $cid);
        $porid = array_column($c['alumnos'], null, 'userid');
        $this->assertSame(50, $porid[$this->al1->id]['pruebas']);
        $this->assertSame(0, $porid[$this->al2->id]['pruebas']);
    }

    public function test_leccion_de_una_actividad(): void {
        $doc = $this->a($this->doc);
        $t = tarea::crear($doc, $this->clase->id, 'Taller', $this->hoy(5));
        $de = fn() => array_values(array_map(fn($x) => $x->rawname, \core_tag_tag::get_item_tags('core', 'course_modules', $t['cmid'])));
        contenido::poner_leccion($doc, $this->clase->id, $t['cmid'], 3);
        $this->assertSame(['Leccion 3'], $de());
        contenido::poner_leccion($doc, $this->clase->id, $t['cmid'], 4);
        $this->assertSame(['Leccion 4'], $de());
        $this->falla(fn() => contenido::poner_leccion($this->a($this->doc2), $this->clase->id, $t['cmid'], 1), 'no_es_tuyo');
        $this->falla(fn() => contenido::poner_leccion($doc, $this->clase->id, $t['cmid'], 100), 'leccion');
        $general = $this->getDataGenerator()->create_module('page', ['course' => $this->course->id, 'section' => 0]);
        $this->falla(fn() => contenido::poner_leccion($doc, $this->clase->id, $general->cmid, 1), 'leccion');
        contenido::poner_leccion($doc, $this->clase->id, $t['cmid'], 0);
        $this->assertSame([], $de());
    }

    public function test_contenido_como_datos(): void {
        $gen = $this->getDataGenerator();
        $page = $gen->create_module('page', ['course' => $this->course->id, 'section' => 1, 'name' => 'Ley de Boyle',
            'content' => '<p>P1·V1 = P2·V2</p>']);
        $url = $gen->create_module('url', ['course' => $this->course->id, 'section' => 0, 'externalurl' => 'https://isi.edu.pa']);
        $arbol = contenido::arbol($this->a($this->al1), (int)$this->clase->id);
        $this->assertSame('alumno', $arbol['rol']);
        $tipos = [];
        foreach ($arbol['secciones'] as $s) {
            foreach ($s['items'] as $i) {
                $tipos[$i['cmid']] = $i['tipo'];
            }
        }
        $this->assertSame('page', $tipos[$page->cmid]);
        $this->assertSame('url', $tipos[$url->cmid]);
        $d = contenido::detalle($this->a($this->al1), (int)$this->clase->id, (int)$page->cmid);
        $this->assertStringContainsString('P1·V1', $d['html']);
        $this->falla(fn() => contenido::arbol($this->a($this->ajeno), (int)$this->clase->id), 'no_es_tuyo');
        $sup = contenido::arbol($this->a($this->ajeno, 'academico'), (int)$this->clase->id);
        $this->assertSame('supervision', $sup['rol']);
    }

    public function test_modulos_flujo_y_banco(): void {
        global $DB;
        modulos::sembrar();
        $this->assertSame(46, $DB->count_records('gmk_aula_modulo'));
        $doc = $this->a($this->doc);
        $acad = $this->a($this->doc2, 'academico');

        $this->falla(fn() => modulos::guardar($this->a($this->al1), 'FIS-1', ['title' => 'x']), 'modulo_permiso');
        modulos::guardar($doc, 'FIS-1', ['title' => 'Física del buceo · Boyle', 'prog' => 'HACK']);
        $m = modulos::obtener($doc, 'FIS-1');
        $this->assertSame('Física del buceo · Boyle', $m['titulo']);
        $this->assertSame('BUC', $m['prog']);

        modulos::cambiar_estado($doc, 'FIS-1', 'enviado');
        $this->falla(fn() => modulos::guardar($doc, 'FIS-1', ['title' => 'y']), 'modulo_estado');
        $this->falla(fn() => modulos::cambiar_estado($doc, 'FIS-1', 'aprobado'), 'modulo_permiso');
        $this->falla(fn() => modulos::cambiar_estado($acad, 'FIS-1', 'devuelto'), 'modulo_nota');
        modulos::cambiar_estado($acad, 'FIS-1', 'devuelto', 'Falta el ejemplo de Panamá');
        $av = modulos::avisos($doc, true);
        $this->assertSame('Falta el ejemplo de Panamá', $av[0]['nota']);
        $this->assertTrue(modulos::avisos($doc)[0]['visto']);

        modulos::cambiar_estado($doc, 'FIS-1', 'enviado');
        $this->falla(fn() => modulos::cambiar_estado($acad, 'FIS-1', 'aprobado'), 'modulo_curso');
        modulos::vincular_curso($acad, 'FIS-1', (int)$this->course->id);
        $r = modulos::cambiar_estado($acad, 'FIS-1', 'aprobado');
        $def = json_decode($DB->get_field('gmk_aula_modulo', 'definicion', ['clave' => 'FIS-1']), true);
        $this->assertSame(count($def['test']), $r['banco']['creadas']);
        // Aprobar de nuevo no duplica (hash).
        $m = $DB->get_record('gmk_aula_modulo', ['clave' => 'FIS-1']);
        $this->assertSame(0, modulos::sincronizar_banco($m, $this->doc2->id)['creadas']);

        // El autor es quien envió; el alumno ve el módulo publicado sin las respuestas.
        $this->assertSame(fullname($this->doc), modulos::obtener($acad, 'FIS-1')['autor']);
        $pub = modulos::obtener($this->a($this->al1), 'FIS-1');
        $this->assertArrayNotHasKey('answer', $pub['definicion']['test'][0]);
        $this->falla(fn() => modulos::obtener($this->a($this->al1), 'SIO-1'), 'modulo_no_publicado');
        $this->assertCount(1, modulos::listar($this->a($this->al1)));

        // Evaluación del banco de la materia.
        $banco = modulos::banco_de_clase($this->clase);
        $this->assertGreaterThan(3, count($banco));
        $e = cuestionario::crear($doc, (int)$this->clase->id, ['etapa' => 50, 'fuente' => 'banco', 'n' => 3]);
        $this->assertSame(3, $e['preguntas']);
        $it = cuestionario::iniciar($this->a($this->al2), (int)$this->clase->id, $e['cmid']);
        $this->assertCount(3, $it['preguntas']);
        $this->assertCount(4, $it['preguntas'][0]['opciones']);
        $this->assertCount(4, modulos::historial('FIS-1') ? array_slice(modulos::historial('FIS-1'), 0, 4) : []);
    }

    private function definicion(string $prog, string $code, string $titulo = 'Clase 1'): array {
        return ['prog' => $prog, 'matCode' => $code, 'classNo' => 1, 'title' => $titulo,
            'blocks' => [['t' => 'p', 'h' => 'Intro', 'text' => 'Texto']],
            'test' => [['q' => '¿Uno?', 'options' => ['a', 'b', 'c'], 'answer' => 1], ['q' => 'Explica']]];
    }

    public function test_academico_crea_corrige_y_devuelve_modulos_sin_autor(): void {
        global $DB;
        $acad = $this->a($this->doc2, 'academico');
        $doc = $this->a($this->doc);
        $curso = (int)$this->course->id;
        $this->falla(fn() => modulos::crear($doc, 'TCP-MET-1', $this->definicion('TCP', 'MET')), 'modulo_permiso');
        $this->falla(fn() => modulos::crear($acad, 'TCP-MET-1', ['title' => 'x']), 'modulo_definicion');
        $this->assertSame('enviado', modulos::crear($acad, 'TCP-MET-1', $this->definicion('TCP', 'MET'), $curso)['estado']);
        $this->assertSame(0, (int)$DB->get_field('gmk_aula_modulo', 'autorid', ['clave' => 'TCP-MET-1']));
        $this->falla(fn() => modulos::crear($acad, 'TCP-MET-1', $this->definicion('TCP', 'MET')), 'modulo_existe');

        // Sin autor: el aviso de «devuelto» le sale a quien dicta la materia, y a nadie más.
        $r = modulos::cambiar_estado($acad, 'TCP-MET-1', 'devuelto', 'Falta un ejemplo');
        $this->assertSame(1, $r['docentes']);
        $this->assertSame(['TCP-MET-1'], array_column(modulos::avisos($doc), 'clave'));
        $this->assertSame([], modulos::avisos($this->a($this->ajeno)));

        // Académico lo corrige y lo pasa a revisión sin volverse el autor; el docente no edita uno «enviado».
        modulos::guardar($acad, 'TCP-MET-1', ['title' => 'Corregido']);
        modulos::cambiar_estado($acad, 'TCP-MET-1', 'enviado');
        $this->assertSame(0, (int)$DB->get_field('gmk_aula_modulo', 'autorid', ['clave' => 'TCP-MET-1']));
        modulos::guardar($acad, 'TCP-MET-1', ['title' => 'Corregido 2']);
        $this->falla(fn() => modulos::guardar($doc, 'TCP-MET-1', ['title' => 'y']), 'modulo_estado');

        // Rehacer reemplaza también la redacción; nunca un aprobado.
        modulos::crear($acad, 'TCP-MET-1', $this->definicion('TCP', 'MET', 'Rehecho'), 0, true);
        $this->assertSame('Rehecho', modulos::obtener($acad, 'TCP-MET-1')['titulo']);
        $this->assertSame($curso, (int)$DB->get_field('gmk_aula_modulo', 'corecourseid', ['clave' => 'TCP-MET-1']));
        modulos::cambiar_estado($acad, 'TCP-MET-1', 'aprobado');
        $this->falla(fn() => modulos::crear($acad, 'TCP-MET-1', $this->definicion('TCP', 'MET'), 0, true), 'modulo_estado');
    }

    public function test_vincular_modulos_sin_curso(): void {
        global $DB;
        $DB->delete_records('gmk_aula_modulo');
        modulos::importar(['BUC-FIS-1' => $this->definicion('BUC', 'FIS'), 'BUC-NO-1' => $this->definicion('BUC', 'NO'),
            'SSA-MAT_-1' => $this->definicion('SSA', 'Mat.')], 'borrador', false, [], 2);
        foreach ([['BUC', 'FIS'], ['SSA', 'Mat.']] as [$prog, $code]) {
            $DB->insert_record('gmk_academico_materia', (object)['prog' => $prog, 'code' => $code, 'nombre' => $code,
                'courseid' => $this->course->id, 'activo' => 1, 'timemodified' => time()]);
        }
        $this->assertSame([], modulos::avisos($this->a($this->doc)));
        $r = modulos::vincular_sin_curso();
        $this->assertSame(['BUC-NO-1'], $r['sinCurso']);
        $this->assertCount(2, $r['vinculados']);
        $this->assertSame(2, $DB->count_records('gmk_aula_modulo', ['corecourseid' => $this->course->id]));
        $this->assertSame([], modulos::vincular_sin_curso()['vinculados']); // idempotente
    }

    public function test_importar_modulos_en_lote(): void {
        global $DB;
        $def = fn(string $prog, string $code, int $answer = 1) => ['prog' => $prog, 'matCode' => $code, 'classNo' => 1,
            'title' => "$prog $code clase 1", 'blocks' => [['t' => 'p', 'h' => 'Intro', 'text' => 'Texto']],
            'test' => [['q' => '¿Uno?', 'options' => ['a', 'b', 'c'], 'answer' => $answer], ['q' => 'Explica']]];
        $defs = ['TCP-MET-1' => $def('TCP', 'MET'), 'AMB-MET-1' => $def('AMB', 'MET'), 'MAL-X-1' => $def('MAL', 'X', 7),
            'mal clave' => $def('A', 'B')];
        $acad = $this->a($this->doc2, 'academico');

        $antes = $DB->count_records('gmk_aula_modulo'); // los 46 sembrados al instalar
        // Simular no escribe nada.
        $r = modulos::importar($defs, 'enviado', false, ['TCP-MET-1' => (int)$this->course->id], 2, true);
        $this->assertSame(['TCP-MET-1', 'AMB-MET-1'], $r['creados']);
        $this->assertSame($antes, $DB->count_records('gmk_aula_modulo'));
        $this->assertArrayHasKey('MAL-X-1', $r['errores']);
        $this->assertArrayHasKey('mal clave', $r['errores']);
        $this->assertSame(['AMB-MET-1'], $r['sinCurso']);
        // El mapa de cursos también acepta la clave de la materia sin el número de clase.
        $r2 = modulos::importar(['AMB-MET-2' => $def('AMB', 'MET')], 'enviado', false, ['AMB-MET' => (int)$this->course->id], 2, true);
        $this->assertSame([], $r2['sinCurso']);

        // Mismo código de materia en dos carreras: dos módulos distintos, «por aprobar».
        modulos::importar($defs, 'enviado', false, ['TCP-MET-1' => (int)$this->course->id], 2);
        $this->assertSame(2, $DB->count_records('gmk_aula_modulo', ['estado' => 'enviado', 'matcode' => 'MET']));
        $this->assertCount(2, array_filter(modulos::listar($acad, ['estado' => 'enviado']), fn($x) => $x['materia'] === 'MET'));

        // Académico lo aprueba y sus preguntas pasan al banco.
        $ap = modulos::cambiar_estado($acad, 'TCP-MET-1', 'aprobado');
        $this->assertSame(2, $ap['banco']['creadas']); // cerrada y abierta

        // Reimportar: sin --actualizar se omite; con --actualizar nunca pisa un aprobado.
        $r = modulos::importar($defs, 'enviado', false, [], 2);
        $this->assertSame('ya existe', $r['omitidos']['TCP-MET-1']);
        $defs['AMB-MET-1']['title'] = 'Nuevo título';
        $r = modulos::importar($defs, 'enviado', true, [], 2);
        $this->assertSame(['AMB-MET-1'], $r['actualizados']);
        $this->assertStringContainsString('aprobado', $r['omitidos']['TCP-MET-1']);
        $this->assertSame('Nuevo título', $DB->get_field('gmk_aula_modulo', 'titulo', ['clave' => 'AMB-MET-1']));

        // Materia general compartida (mismo curso) entre TCP y AMB: cada grupo ve y evalúa solo lo de su carrera.
        $curso = (int)$this->course->id;
        modulos::importar(['AMB-MET-1' => $defs['AMB-MET-1']], 'enviado', true, ['AMB-MET' => $curso], 2);
        $acad->nombre = 'Ana Académica'; // personal de la v332 que actúa con el usuario de servicio
        modulos::cambiar_estado($acad, 'AMB-MET-1', 'aprobado');
        $this->assertSame('Ana Académica', modulos::obtener($acad, 'AMB-MET-1')['por']);
        $hist = modulos::historial('AMB-MET-1');
        $this->assertSame('Ana Académica', end($hist)['por']);
        $acad->nombre = '';
        $DB->set_field('gmk_class', 'learningplanid', 2, ['id' => $this->clase->id]); // plan 2 = TCP
        $clase = $DB->get_record('gmk_class', ['id' => $this->clase->id]);
        $tcp = $DB->get_fieldset_sql("SELECT p.questionid FROM {gmk_aula_pregunta} p JOIN {gmk_aula_modulo} m ON m.id = p.moduloid
            WHERE m.clave = 'TCP-MET-1' AND p.tipo = 'mc'");
        $this->assertEquals(array_map('intval', $tcp), modulos::banco_de_clase($clase));
        $vistos = array_column(modulos::listar($this->a($this->al1), ['cursoId' => $curso]), 'clave');
        $this->assertContains('TCP-MET-1', $vistos);
        $this->assertNotContains('AMB-MET-1', $vistos);
        // El docente solo ve los módulos de lo que dicta (curso y carrera de su grupo).
        $delDoc = array_column(modulos::listar($this->a($this->doc)), 'clave');
        $this->assertContains('TCP-MET-1', $delDoc);
        $this->assertNotContains('AMB-MET-1', $delDoc);
        $this->assertNotContains('SIO-1', $delDoc);
        $this->assertSame('Importación ISI', modulos::historial('TCP-MET-1')[0]['por']);
        // Con el mapa en la configuración manda la configuración.
        set_config('aula_planes_prog', json_encode(['AMB' => 2]), 'local_grupomakro_core');
        $this->assertSame(['AMB'], modulos::progs_de_plan(2));
    }

    public function test_evaluacion_invalida_no_crea_nada(): void {
        global $DB;
        $antes = $DB->count_records('quiz', ['course' => $this->course->id]);
        try {
            cuestionario::crear($this->a($this->doc), (int)$this->clase->id, ['etapa' => 25, 'preguntas' => [
                ['q' => 'Bien', 'options' => ['a', 'b'], 'answer' => 0], ['q' => 'Mal', 'options' => ['a', 'b'], 'answer' => 5]]]);
            $this->fail('Debió rechazarla');
        } catch (\local_grupomakro_core\aula\regla_exception $e) {
            $this->assertSame('aula_pregunta', $e->errorcode);
            $this->assertStringStartsWith('Marca la respuesta correcta', $e->getMessage());
        }
        $this->assertSame($antes, $DB->count_records('quiz', ['course' => $this->course->id]));
    }

    /** Grupo con lista de asistencia y sesiones semanales; $inicio = días desde hoy de la primera. */
    private function con_sesiones(int $inicio, int $n = 7, int $cada = 7): int {
        global $DB;
        $att = $this->getDataGenerator()->create_module('attendance', ['course' => $this->course->id]);
        for ($i = 0; $i < $n; $i++) {
            $DB->insert_record('attendance_sessions', (object)['attendanceid' => $att->id, 'groupid' => $this->clase->groupid,
                'sessdate' => strtotime('today 08:00') + ($inicio + $i * $cada) * DAYSECS, 'duration' => 7200, 'timemodified' => time(),
                'description' => '', 'descriptionformat' => 1]);
        }
        $DB->update_record('gmk_class', (object)['id' => $this->clase->id, 'attendancemoduleid' => $att->cmid, 'approved' => 1]);
        return (int)$att->id;
    }

    /** Siete módulos de la materia; los de $aprobados, publicados. */
    private function con_modulos(array $aprobados): void {
        $defs = [];
        for ($i = 1; $i <= 7; $i++) {
            $d = $this->definicion('TCP', 'MET');
            $d['classNo'] = $i;
            $d['blocks'] = [['t' => 'act', 'title' => 'Actividad 1. Calentar', 'text' => 'Una'],
                ['t' => 'act', 'title' => 'Actividad 2. Medir <b>', 'text' => 'Mide y explica.']];
            $defs['TCP-MET-' . $i] = $d;
        }
        modulos::importar($defs, 'enviado', false, ['TCP-MET' => (int)$this->course->id], 2);
        $this->aprobar($aprobados);
    }

    private function aprobar(array $clases): void {
        foreach ($clases as $i) {
            modulos::cambiar_estado(new actor(2, 'academico'), 'TCP-MET-' . $i, 'aprobado');
        }
    }

    public function test_plan_automatico_del_grupo(): void {
        global $DB;
        $cid = (int)$this->clase->id;
        $doc = $this->a($this->doc);
        $att = $this->con_sesiones(3);
        $this->con_modulos([1, 2, 3]);
        $r = plan::sincronizar($cid);
        $this->resetDebugging();
        // Tres tareas y la evaluación del 25 % (clases 1 y 2). La del 50 % espera el módulo 4.
        $this->assertSame([true, 4, 0], [$r['activo'], $r['creadas'], $r['movidas']]);
        $ts = tarea::listar($this->a($this->al1), $cid);
        $this->assertSame(['Clase 1 · Medir', 'Clase 2 · Medir', 'Clase 3 · Medir'],
            array_map(fn($t) => trim(strip_tags(html_entity_decode($t['titulo']))), $ts));
        $this->assertSame([$this->hoy(9), $this->hoy(16), $this->hoy(23)], array_column($ts, 'limiteIso')); // víspera de la siguiente
        $ev = cuestionario::listar($this->a($this->al1), $cid);
        $this->assertCount(1, $ev);
        $this->assertTrue($ev[0]['porAbrir'] && !$ev[0]['abierta']);
        $this->assertSame([25, strtotime('today 10:00') + 10 * DAYSECS, $this->hoy(16)],
            [$ev[0]['etapa'], $ev[0]['abre'], date('Y-m-d', $ev[0]['cierra'])]);
        $this->falla(fn() => cuestionario::iniciar($this->a($this->al1), $cid, $ev[0]['cmid']), 'eval_por_abrir');
        $peso = $DB->get_fieldset_select('grade_items', 'aggregationcoef', "itemtype = 'mod' AND itemmodule IN ('assign','quiz') AND courseid = ?", [$this->course->id]);
        $this->assertCount(4, $peso);
        $this->assertEquals(0, array_sum($peso), 'no altera las ponderaciones de Moodle');
        // Repetir no duplica.
        $this->assertSame([0, 0], array_values(array_intersect_key(plan::sincronizar($cid), ['creadas' => 1, 'movidas' => 1])));

        // El docente fija una fecha y anula una tarea; la clase 2 se mueve un día antes: se corre solo lo que sigue al plan.
        $this->falla(fn() => plan::ajustar($this->a($this->doc2), $cid, $ts[0]['cmid'], ['limite' => $this->hoy(5)]), 'no_es_tuyo');
        $this->falla(fn() => plan::ajustar($this->a($this->al1), $cid, $ts[0]['cmid'], ['limite' => $this->hoy(5)]), 'no_es_tuyo');
        $this->falla(fn() => plan::ajustar($doc, $cid, $ts[0]['cmid'], ['limite' => $this->hoy(-1)]), 'fecha');
        // Una tarea huérfana en el curso (sin course_module) no impide cambiar la fecha.
        $DB->insert_record('assign', (object)['course' => $this->course->id, 'name' => 'Huérfana', 'intro' => '', 'introformat' => FORMAT_HTML]);
        plan::ajustar($doc, $cid, $ts[0]['cmid'], ['limite' => $this->hoy(5)]);
        $this->assertSame(1, $DB->count_records('event', ['modulename' => 'assign', 'eventtype' => 'due',
            'instance' => $DB->get_field('course_modules', 'instance', ['id' => $ts[0]['cmid']]), 'timestart' => strtotime($this->hoy(5) . ' 23:59:59')]));
        tarea::anular($doc, $cid, $ts[1]['cmid'], 'La hacemos en clase con el grupo');
        $s = $DB->get_records('attendance_sessions', ['attendanceid' => $att], 'sessdate', 'id, sessdate');
        $segunda = array_values($s)[1];
        $DB->set_field('attendance_sessions', 'sessdate', $segunda->sessdate - DAYSECS, ['id' => $segunda->id]);
        $tercera = array_values($s)[2];
        $DB->set_field('attendance_sessions', 'sessdate', $tercera->sessdate + 2 * DAYSECS, ['id' => $tercera->id]);
        $this->assertSame([0, 1], array_values(array_intersect_key(plan::sincronizar($cid), ['creadas' => 1, 'movidas' => 1])));
        $lim = array_column(tarea::listar($doc, $cid), 'limiteIso', 'cmid');
        $this->assertSame([$this->hoy(5), $this->hoy(16), $this->hoy(23)], array_values($lim));
        $e = cuestionario::listar($doc, $cid)[0];
        $this->assertSame([strtotime('today 10:00') + 9 * DAYSECS, $this->hoy(18)], [$e['abre'], date('Y-m-d', $e['cierra'])]);

        // Al aprobar el resto llega lo que falta, sin tocar lo anterior; la evaluación que ya hizo el docente se respeta.
        cuestionario::crear($doc, $cid, ['titulo' => 'La mía', 'etapa' => 75, 'cierra' => $this->hoy(40), 'fuente' => 'banco', 'n' => 2]);
        $this->aprobar([4, 5, 6, 7]);
        $this->assertSame(6, plan::sincronizar($cid)['creadas']); // 4 tareas, 50 % y 100 %
        $this->assertSame([25, 50, 75, 100], (function($x) { sort($x); return $x; })(array_column(cuestionario::listar($doc, $cid), 'etapa')));
        $this->assertSame($this->hoy(47), max(array_column(tarea::listar($doc, $cid), 'limiteIso'))); // última clase + 2 días
        $this->resetDebugging();

        // Con intentos, la apertura no se mueve; y una evaluación se ajusta con cierre después de la apertura.
        $this->falla(fn() => plan::ajustar($doc, $cid, $e['cmid'], ['abre' => $this->hoy(12), 'cierra' => $this->hoy(11)]), 'fecha');
        plan::ajustar($doc, $cid, $e['cmid'], ['abre' => $this->hoy(), 'cierra' => $this->hoy(11), 'minutos' => 40]);
        $e2 = array_values(array_filter(cuestionario::listar($doc, $cid), fn($x) => $x['cmid'] === $e['cmid']))[0];
        $this->assertSame([true, 40, true, $this->hoy(11)], [$e2['abierta'], $e2['minutos'], $e2['plan']['fija'], date('Y-m-d', $e2['cierra'])]);
        cuestionario::iniciar($this->a($this->al1), $cid, $e['cmid']);
        $this->falla(fn() => plan::ajustar($doc, $cid, $e['cmid'], ['abre' => $this->hoy(5), 'cierra' => $this->hoy(11)]), 'eval_con_intentos');
        $this->assertSame(0, plan::sincronizar($cid)['movidas']);
    }

    public function test_plan_grupo_que_ya_empezo(): void {
        global $DB;
        $cid = (int)$this->clase->id;
        $this->con_sesiones(-10);
        $this->con_modulos([1, 2, 3, 4, 5, 6, 7]);
        $this->assertFalse(plan::sincronizar($cid)['activo'], 'no entra solo: ya tuvo clases');
        $v = plan::ver($this->a($this->doc), $cid);
        $this->assertTrue($v['puedeActivar'] && $v['empezo'] && !$v['activo']);
        $this->falla(fn() => plan::activar($this->a($this->doc2), $cid), 'no_es_tuyo');
        plan::activar($this->a($this->doc), $cid);
        $t = plan::sincronizar_todos();
        $this->resetDebugging();
        $this->assertSame([1, 0], [$t['grupos'], $t['fallos']]);
        // Clases en -10, -3, 4, 11…: la tarea de la clase 1 ya venció y no se crea.
        $this->assertCount(6, tarea::listar($this->a($this->doc), $cid));
        $this->assertCount(4, cuestionario::listar($this->a($this->doc), $cid));
        $this->falla(fn() => plan::activar($this->a($this->doc), $cid), 'plan');
        $DB->set_field('gmk_class', 'closed', 1, ['id' => $cid]);
        $this->assertFalse(plan::sincronizar($cid)['activo'], 'un grupo cerrado no recibe nada');
    }

    /** Ver el mínimo de la clase grabada deja presente a quien la vio, aunque tuviera falta (como en el LXP, 28-dic-2026). */
    public function test_grabacion_vista_marca_asistencia(): void {
        global $DB;
        $gen = $this->getDataGenerator();
        $t = time() - DAYSECS;
        $att = $gen->create_module('attendance', ['course' => $this->course->id, 'section' => 1]);
        $sala = $gen->create_module('bigbluebuttonbn', ['course' => $this->course->id, 'section' => 1, 'openingtime' => $t - 600, 'closingtime' => $t + 7200]);
        $ses = $DB->insert_record('attendance_sessions', (object)['attendanceid' => $att->id, 'groupid' => $this->clase->groupid, 'sessdate' => $t,
            'duration' => 7200, 'timemodified' => $t, 'description' => '', 'descriptionformat' => 1, 'statusset' => 0]);
        $marcar = function(\stdClass $u) use ($sala) {
            return contenido::grabacion_vista($this->a($u, 'alumno'), (int)$this->clase->id, (int)$sala->cmid);
        };
        $this->falla(function() use ($marcar) { $marcar($this->al1); }, 'grabacion'); // Sin asistencia enlazada.
        $DB->insert_record('gmk_bbb_attendance_relation', (object)['attendancesessionid' => $ses, 'bbbmoduleid' => $sala->cmid, 'bbbid' => $sala->id,
            'classid' => $this->clase->id, 'attendancemoduleid' => $att->cmid, 'attendanceid' => $att->id]);
        $this->falla(function() use ($marcar) { $marcar($this->al1); }, 'grabacion'); // Sin grabación.
        $DB->insert_record('bigbluebuttonbn_recordings', (object)['courseid' => $this->course->id, 'bigbluebuttonbnid' => $sala->id, 'groupid' => 0,
            'recordingid' => 'abc-1', 'headless' => 0, 'imported' => 0, 'status' => 2, 'timecreated' => $t, 'usermodified' => 2, 'timemodified' => $t]);
        $estados = $DB->get_records('attendance_statuses', ['attendanceid' => $att->id, 'setnumber' => 0], 'grade DESC');
        $mejor = reset($estados);
        $falta = end($estados);
        $DB->insert_record('attendance_log', (object)['sessionid' => $ses, 'studentid' => $this->al1->id, 'statusid' => $falta->id, 'statusset' => '',
            'timetaken' => $t, 'takenby' => 0, 'remarks' => '']);
        $this->assertFalse($marcar($this->al1)['ya']);
        $this->assertEquals($mejor->id, $DB->get_field('attendance_log', 'statusid', ['sessionid' => $ses, 'studentid' => $this->al1->id]));
        $this->assertSame(0, $DB->count_records('attendance_log', ['sessionid' => $ses, 'studentid' => $this->al2->id]), 'solo quien la vio');
        $this->assertTrue($marcar($this->al1)['ya'], 'repetirlo no cambia nada');
        $this->falla(function() use ($marcar) { $marcar($this->ajeno); }, 'no_es_tuyo');
        $this->falla(function() use ($marcar) { $marcar($this->doc); }, 'no_es_tuyo');
    }

    public function test_ws_actua_como_usuario_v332(): void {
        $r = \local_grupomakro_core\external\aula\api::mis_grupos($this->doc->id, 'docente');
        $d = json_decode($r['datos'], true);
        $this->assertSame('FIS-A', $d[0]['nombre']);
        $this->assertSame('docente', $d[0]['como']);
        $r = \local_grupomakro_core\external\aula\api::mis_grupos($this->al1->id, 'alumno');
        $this->assertSame('alumno', json_decode($r['datos'], true)[0]['como']);
        // Un usuario sin la capacidad no puede actuar como otro.
        $this->setUser($this->al1);
        $this->expectException(\required_capability_exception::class);
        \local_grupomakro_core\external\aula\api::mis_grupos($this->al2->id, 'docente');
    }

    /** Ramiro, 2-ene-2027: Académico califica y completa un módulo sin docente, y le asigna uno sin tocar fechas. */
    public function test_modulo_sin_docente_lo_resuelve_academico(): void {
        global $DB;
        $cid = (int)$this->clase->id;
        $doc = $this->a($this->doc);
        $acad = new actor((int)get_admin()->id, 'academico');
        $al = (int)$this->al1->id;
        $cmid = tarea::crear($doc, $cid, 'Módulo', $this->hoy(3))['cmid'];
        tarea::entregar($this->a($this->al1), $cid, $cmid, str_repeat('palabra ', 90));
        $this->falla(fn() => tarea::calificar($acad, $cid, $cmid, $al, 80), 'no_es_tuyo');

        $DB->update_record('gmk_class', (object)['id' => $cid, 'is_module' => 1, 'instructorid' => 0, 'enddate' => 0]);
        groups_remove_member((int)$this->clase->groupid, (int)$this->doc->id);
        $DB->insert_record('gmk_module_enrollment', (object)['classid' => $cid, 'userid' => $al, 'enrolldate' => time(), 'duedate' => time() + DAYSECS,
            'status' => 'active', 'timecreated' => time(), 'timemodified' => time(), 'usermodified' => 2]);
        $this->falla(fn() => tarea::calificar(new actor((int)get_admin()->id, 'registros'), $cid, $cmid, $al, 80), 'no_es_tuyo');
        $r = module_grading::completar($cid, $al);
        $this->assertFalse($r['ok'], 'con la entrega sin nota no se completa');
        $this->assertEquals(80, tarea::calificar($acad, $cid, $cmid, $al, 80)['nota']);

        $r = module_grading::asignar_docente($cid, (int)$this->doc->id);
        $this->assertTrue($r['ok'], $r['mensaje']);
        $c = $DB->get_record('gmk_class', ['id' => $cid]);
        $this->assertEquals([(int)$this->doc->id, 0], [(int)$c->instructorid, (int)$c->enddate]);
        $this->assertTrue(groups_is_member((int)$c->groupid, (int)$this->doc->id));
        $this->assertFalse(module_grading::asignar_docente($cid, $al)['ok'], 'un estudiante del módulo no es su docente');

        $r = module_grading::completar($cid, $al);
        $this->assertTrue($r['ok'], $r['mensaje']);
        $this->assertEquals(80, $r['nota']);
        $this->assertSame('completed', $DB->get_field('gmk_module_enrollment', 'status', ['classid' => $cid, 'userid' => $al]));
        $this->assertEquals(1, $DB->get_field('gmk_class', 'closed', ['id' => $cid]));
        $this->assertFalse(module_grading::asignar_docente($cid, 0)['ok'], 'cerrado: no se cambia');
        $this->resetDebugging();
    }
}
