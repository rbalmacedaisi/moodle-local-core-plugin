<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * CLI: importa módulos de contenido del aula (formato ACAD_MOD_DEF de la v332) en lote.
 *
 * USO:
 *   php aula_importar_modulos.php --origen=/ruta/carpeta            (un .json por módulo; clave = nombre del archivo)
 *   php aula_importar_modulos.php --origen=/ruta/modulos.json       (objeto {clave: definición})
 * OPCIONES:
 *   --estado=enviado|borrador   enviado = «por aprobar» en Académico (por defecto: enviado)
 *   --cursos=/ruta/cursos.json  {clave: courseid}; la clave puede ser la del módulo (TCP-DP-1) o la de la materia
 *                               sin el número de clase (TCP-DP). Vincula el curso de Moodle (necesario para aprobar)
 *   --actualizar                reemplaza la definición de los que siguen en borrador/enviado sin redacción del docente
 *   --ejecutar                  sin esto solo simula e informa
 *
 * @package    local_grupomakro_core
 * @copyright  2026 Grupo Makro
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);
require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

list($o, $sobran) = cli_get_params(
    ['origen' => '', 'estado' => 'enviado', 'cursos' => '', 'actualizar' => false, 'ejecutar' => false, 'help' => false],
    ['h' => 'help']);
if ($o['help'] || !$o['origen']) {
    echo "php aula_importar_modulos.php --origen=<carpeta|archivo.json> [--estado=enviado|borrador] [--cursos=cursos.json] [--actualizar] [--ejecutar]\n";
    exit($o['help'] ? 0 : 1);
}

$defs = [];
$ignorados = [];
if (is_dir($o['origen'])) {
    foreach (glob(rtrim($o['origen'], '/') . '/*.json') as $f) {
        $nombre = basename($f, '.json');
        $d = json_decode(file_get_contents($f), true);
        // Solo módulos: se ignoran el mapa de cursos y cualquier JSON sin bloques ni preguntas.
        if (realpath($f) === realpath((string)$o['cursos']) || preg_match('/^cursos/i', $nombre)
                || !is_array($d) || (!isset($d['blocks']) && !isset($d['test']))) {
            $ignorados[] = basename($f);
            continue;
        }
        $defs[$nombre] = $d;
    }
} else if (is_readable($o['origen'])) {
    $defs = json_decode(file_get_contents($o['origen']), true) ?: [];
} else {
    cli_error('No existe ' . $o['origen']);
}
$cursos = $o['cursos'] ? (json_decode(file_get_contents($o['cursos']), true) ?: []) : [];

$admin = get_admin();
$r = \local_grupomakro_core\aula\modulos::importar($defs, $o['estado'], (bool)$o['actualizar'], $cursos,
    (int)$admin->id, !$o['ejecutar']);

echo ($o['ejecutar'] ? 'IMPORTADO' : 'SIMULACIÓN (usa --ejecutar)') . "\n";
echo 'Leídos: ' . count($defs) . ' · creados: ' . count($r['creados']) . ' · actualizados: ' . count($r['actualizados'])
    . ' · omitidos: ' . count($r['omitidos']) . ' · errores: ' . count($r['errores'])
    . ' · sin curso: ' . count($r['sinCurso']) . ' · archivos ignorados: ' . count($ignorados) . "\n";
foreach ($ignorados as $f) {
    echo "  [ignorado] $f (no es un módulo)\n";
}
if ($r['sinCurso']) {
    echo "  [aviso] quedan sin curso de Moodle (Académico no podrá aprobarlos hasta vincularlos): "
        . implode(', ', $r['sinCurso']) . "\n";
}
foreach (['omitidos', 'errores'] as $k) {
    foreach ($r[$k] as $clave => $motivo) {
        echo "  [$k] $clave: $motivo\n";
    }
}
exit($r['errores'] ? 2 : 0);
