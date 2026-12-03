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
 * Lista los módulos abiertos con estudiantes activos que no tienen actividad
 * calificable y, con --apply, les crea la tarea estándar
 * (module_grading::ensure_activity, lo mismo que hace enroll_module).
 *
 *   php cli/ensure_module_activities.php            # solo lista (dry-run)
 *   php cli/ensure_module_activities.php --apply    # crea las actividades
 *   php cli/ensure_module_activities.php --apply --classid=10003
 *
 * @package     local_grupomakro_core
 * @copyright   2026 Solutto Consulting
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);
require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

list($options) = cli_get_params(['apply' => false, 'classid' => 0], []);
\core\session\manager::set_user(get_admin());

$params = [];
$where = "c.is_module = 1 AND c.closed = 0";
if ((int)$options['classid'] > 0) {
    $where .= " AND c.id = :classid";
    $params['classid'] = (int)$options['classid'];
}
$classes = $DB->get_records_sql(
    "SELECT c.*,
            (SELECT COUNT(1) FROM {gmk_module_enrollment} me
              WHERE me.classid = c.id AND me.status = 'active') AS nactive
       FROM {gmk_class} c
      WHERE $where
   ORDER BY c.id", $params);

$pending = 0;
foreach ($classes as $class) {
    if ((int)$class->nactive === 0 && (int)$options['classid'] === 0) {
        continue;
    }
    if (!empty(\local_grupomakro_core\module_grading::get_items($class))) {
        continue;
    }
    $pending++;
    $line = "modulo {$class->id} ({$class->nactive} activos) {$class->name}";
    if (empty($options['apply'])) {
        cli_writeln("SIN ACTIVIDAD: $line");
        continue;
    }
    try {
        $r = \local_grupomakro_core\module_grading::ensure_activity((int)$class->id);
        cli_writeln(($r['created'] ? "CREADA cmid={$r['cmid']}: " : "YA TENIA: ") . $line);
    } catch (\Throwable $e) {
        cli_writeln("ERROR: $line -> " . $e->getMessage());
    }
}
cli_writeln("$pending modulo(s) sin actividad" . (empty($options['apply']) ? ' (dry-run; use --apply)' : ''));
