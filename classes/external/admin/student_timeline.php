<?php
namespace local_grupomakro_core\external\admin;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/externallib.php');
require_once($CFG->dirroot . '/local/grupomakro_core/locallib.php');
require_once($CFG->dirroot . '/local/sc_learningplans/classes/local/credit_resolver.php');

use external_api;
use external_function_parameters;
use external_value;
use external_single_structure;
use external_multiple_structure;
use local_sc_learningplans\local\credit_resolver;
use local_grupomakro_core\local\academic_progress;
use local_grupomakro_core\local\planning\demand_engine;

class student_timeline extends external_api {

    // --- Careers List ---

    public static function get_careers_list_parameters() {
        return new external_function_parameters([]);
    }

    public static function get_careers_list() {
        global $DB;
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/grupomakro_core:view_student_timeline', $context);

        // Exclude teacher-role accounts from the student count. Some users
        // (e.g. administrative and teaching staff like editingteacher /
        // scteachrole / teacher) end up with a row in local_learning_users
        // even though they are not students. The Acuicultura plan had 11
        // such "ghost" rows that made the dashboard show 11/11/100%.
        // v332: cada persona cuenta una vez. Las tarjetas son por programa; los totales, de personas distintas.
        $records = $DB->get_records_sql("SELECT id, name, shortname, COALESCE(coursecount, 0) AS coursecount,
                COALESCE(periodcount, 0) AS periodcount FROM {local_learning_plans} ORDER BY name ASC");
        $planned = demand_engine::planned_students(); // las mismas personas que la proyeccion del proximo periodo
        $by = [];
        foreach (self::student_rows() as $lu) {
            $by[(int)$lu->learningplanid][(int)$lu->userid] = self::situation($planned, $lu);
        }
        $careers = [];
        $all = [];      // userid => situacion, en las carreras (sin cursos complementarios)
        $active = [];   // personas activas en cualquier programa
        $ncareers = 0;
        foreach ($records as $r) {
            $list = $by[(int)$r->id] ?? [];
            $n = array_count_values($list);
            $compl = in_array((int)$r->id, academic_progress::EXCLUDED_PLANS, true);
            foreach ($list as $uid => $st) {
                if ($st === 'activo') {
                    $active[$uid] = true;
                }
                if (!$compl && (!isset($all[$uid]) || self::RANK[$st] > self::RANK[$all[$uid]])) {
                    $all[$uid] = $st;
                }
            }
            $ncareers += (!$compl && !empty($n['activo'])) ? 1 : 0;
            $careers[] = [
                'id'            => (int)$r->id,
                'name'          => $r->name,
                'shortname'     => $r->shortname ?? '',
                'coursecount'   => (int)$r->coursecount,
                'periodcount'   => (int)$r->periodcount,
                'active_count'  => (int)($n['activo'] ?? 0),
                'total_enrolled'=> count($list),
                'graduated_count' => (int)($n['graduado'] ?? 0),
                'left_count'    => (int)($n['fuera'] ?? 0),
                'complementary' => $compl,
            ];
        }
        $n = array_count_values($all);
        return ['careers' => $careers, 'totals' => ['people' => count($active), 'careers' => $ncareers, 'enrolled' => count($all),
            'active' => (int)($n['activo'] ?? 0), 'graduated' => (int)($n['graduado'] ?? 0), 'left' => (int)($n['fuera'] ?? 0)]];
    }

    /** Si alguien esta en dos carreras, vale su mejor situacion. */
    const RANK = ['fuera' => 1, 'graduado' => 2, 'activo' => 3];

    /**
     * Inscripciones de estudiantes (sin docentes ni cuentas borradas).
     *
     * @param int $planid 0 = todos los programas
     */
    protected static function student_rows($planid = 0) {
        global $DB;
        return $DB->get_records_sql(
            "SELECT lu.id, lu.userid, lu.learningplanid, lu.status, lu.currentperiodid, lu.currentsubperiodid, i.data AS intake_period,
                    (SELECT COUNT(1) FROM {gmk_diploma_generation} d WHERE d.userid = lu.userid AND d.learningplanid = lu.learningplanid
                        AND COALESCE(d.courseid, 0) = 0 AND d.status = 'generated') AS diploma
               FROM {local_learning_users} lu
               JOIN {user} u ON u.id = lu.userid AND u.deleted = 0
          LEFT JOIN {user_info_field} f ON f.shortname = 'periodo_ingreso'
          LEFT JOIN {user_info_data} i ON i.userid = lu.userid AND i.fieldid = f.id
              WHERE lu.userrolename = 'student'" . ($planid ? ' AND lu.learningplanid = :plan' : '') . "
                AND NOT EXISTS (SELECT 1 FROM {role_assignments} ra JOIN {role} r ON r.id = ra.roleid
                                 WHERE ra.userid = lu.userid AND r.shortname IN ('teacher','editingteacher','scteachrole'))",
            $planid ? ['plan' => $planid] : []);
    }

    /**
     * Situacion de una inscripcion: activo (el mismo criterio de la proyeccion), graduado (egreso, se graduo o ya tiene
     * el diploma del programa aunque su inscripcion siga con otro estado) o fuera (suspendido, retirado, inactivo, aplazado, desertor, o activo sin clases).
     */
    protected static function situation($planned, $lu) {
        if (demand_engine::counts_as_active($planned, $lu->userid, $lu->learningplanid, $lu->status)) {
            return 'activo';
        }
        return !empty($lu->diploma) || in_array(\core_text::strtolower(trim((string)$lu->status)), ['graduado', 'egresado'], true)
            ? 'graduado' : 'fuera';
    }

    public static function get_careers_list_returns() {
        return new external_single_structure([
            'careers' => new external_multiple_structure(
                new external_single_structure([
                    'id'            => new external_value(PARAM_INT, 'ID del plan de aprendizaje'),
                    'name'          => new external_value(PARAM_TEXT, 'Nombre de la carrera'),
                    'shortname'     => new external_value(PARAM_TEXT, 'Nombre corto'),
                    'coursecount'   => new external_value(PARAM_INT, 'Total de cursos'),
                    'periodcount'   => new external_value(PARAM_INT, 'Cantidad de cuatrimestres'),
                    'active_count'  => new external_value(PARAM_INT, 'Estudiantes activos'),
                    'total_enrolled'=> new external_value(PARAM_INT, 'Total matriculados'),
                    'graduated_count' => new external_value(PARAM_INT, 'Graduados o egresados', VALUE_OPTIONAL),
                    'left_count'    => new external_value(PARAM_INT, 'Ya no estudian y no se graduaron', VALUE_OPTIONAL),
                    'complementary' => new external_value(PARAM_BOOL, 'Curso complementario, no carrera', VALUE_OPTIONAL),
                ])
            ),
            'totals' => new external_single_structure([
                'people'    => new external_value(PARAM_INT, 'Personas distintas activas en cualquier programa'),
                'careers'   => new external_value(PARAM_INT, 'Carreras con estudiantes activos'),
                'enrolled'  => new external_value(PARAM_INT, 'Personas inscritas alguna vez en una carrera'),
                'active'    => new external_value(PARAM_INT, 'De ellas, activas'),
                'graduated' => new external_value(PARAM_INT, 'De ellas, graduadas o egresadas'),
                'left'      => new external_value(PARAM_INT, 'De ellas, ya no estudian y no se graduaron'),
            ], 'Totales de personas distintas', VALUE_OPTIONAL),
        ]);
    }

    // --- Career Timeline ---

    public static function get_career_timeline_parameters() {
        return new external_function_parameters([
            'learningplanid' => new external_value(PARAM_INT, 'ID del plan de aprendizaje'),
        ]);
    }

    public static function get_career_timeline($learningplanid) {
        global $DB, $CFG;
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/grupomakro_core:view_student_timeline', $context);

        // 1. Career info
        $career = $DB->get_record('local_learning_plans', ['id' => $learningplanid], 'id, name, shortname, periodcount');
        if (!$career) {
            return [
                'career'         => ['id' => 0, 'name' => '', 'shortname' => ''],
                'curriculum'     => [],
                'intake_periods' => [],
            ];
        }

        // 2. Curriculum structure (cuatrimestres + bimestres)
        // FIX: previously used a LEFT JOIN that produced duplicate 'id' columns (one row per
        // subperiod), which caused $DB->get_records_sql() to keep only the LAST row per period,
        // dropping BIMESTRE 1 and keeping only BIMESTRE 2. Now we query periods and subperiods
        // separately and merge in PHP.
        // local_learning_periods has no 'position' column — order by id (creation order = curriculum order)
        // local_learning_subperiods does have 'position'
        $periods_rows = $DB->get_records_sql(
            "SELECT lper.id, lper.name
             FROM {local_learning_periods} lper
             WHERE lper.learningplanid = :lp_id
             ORDER BY lper.id ASC",
            ['lp_id' => $learningplanid]
        );

        $subperiods_rows = $DB->get_records_sql(
            "SELECT sp.id as sp_id, sp.name as sp_name, sp.position as sp_pos, sp.periodid
             FROM {local_learning_subperiods} sp
             JOIN {local_learning_periods} lper ON lper.id = sp.periodid
             WHERE lper.learningplanid = :lp_id
             ORDER BY sp.periodid ASC, sp.position ASC",
            ['lp_id' => $learningplanid]
        );

        // Index subperiods by periodid
        $subs_by_period = [];
        foreach ($subperiods_rows as $sp) {
            $subs_by_period[(int)$sp->periodid][] = [
                'sp_id'   => (int)$sp->sp_id,
                'sp_name' => $sp->sp_name,
                'sp_pos'  => (int)($sp->sp_pos ?? 0),
            ];
        }

        $curriculum_map = [];
        foreach ($periods_rows as $row) {
            $pid = (int)$row->id;
            $curriculum_map[$pid] = [
                'id'         => $pid,
                'name'       => $row->name,
                'position'   => 0, // assigned below after sorting
                'subperiods' => $subs_by_period[$pid] ?? [],
            ];
        }
        // Assign sequential positions (1-based) by id order
        $curriculum = array_values($curriculum_map);
        foreach ($curriculum as $i => &$cp) {
            $cp['position'] = $i + 1;
        }
        unset($cp);

        // Build quick-lookup: period_id -> position
        $period_positions = [];
        foreach ($curriculum as $cp) {
            $period_positions[$cp['id']] = $cp['position'];
        }
        $max_period_pos = count($curriculum);

        // Build subperiod lookup: sp_id -> [period_id, period_position, sp_position]
        // This is needed for cumulative subperiod counting
        $subperiod_positions = [];
        foreach ($curriculum as $cp) {
            if (!empty($cp['subperiods'])) {
                foreach ($cp['subperiods'] as $sp) {
                    $subperiod_positions[$sp['sp_id']] = [
                        'period_id'        => $cp['id'],
                        'period_position'  => $cp['position'],
                        'sp_position'     => $sp['sp_pos'],
                    ];
                }
            }
        }

        // 3 y 4. Estudiantes de la carrera (los mismos de la tarjeta) por periodo de ingreso. Sin ingreso van aparte.
        $student_rows = [];
        $no_intake = [];
        foreach (self::student_rows($learningplanid) as $s) {
            if (trim((string)$s->intake_period) === '') {
                $no_intake[(int)$s->userid] = $s;
            } else {
                $student_rows[(int)$s->userid] = $s;
            }
        }
        $intake_periods_list = array_values(array_unique(array_map(function ($s) {
            return $s->intake_period;
        }, $student_rows)));
        rsort($intake_periods_list, SORT_STRING);

        $planned = demand_engine::planned_students(); // los mismos activos que la proyeccion

        // Group students by intake_period
        $students_by_period = [];
        foreach ($student_rows as $s) {
            $p = $s->intake_period;
            if (!isset($students_by_period[$p])) {
                $students_by_period[$p] = [];
            }
            $students_by_period[$p][] = $s;
        }

        // 5. Fetch Odoo counts per intake period via Express proxy
        $odoo_counts_by_period = [];
        foreach ($intake_periods_list as $ip) {
            $odoo_counts_by_period[$ip] = self::fetch_odoo_career_funnel($career->name, $ip);
        }

        // 6. Build intake_periods result
        $intake_periods_result = [];
        foreach ($intake_periods_list as $ip) {
            $students = $students_by_period[$ip] ?? [];

            $lxp_count  = count($students);
            $lxp_active = 0;
            $lxp_graduated = 0;
            // levels[period_id] = {active, inactive}
            $levels     = [];
            // sublevel_counts[subperiod_id] = {active, inactive}
            $sublevel_counts = [];

            foreach ($students as $s) {
                $situation = self::situation($planned, $s);
                $is_active = $situation === 'activo';
                $lxp_graduated += $situation === 'graduado' ? 1 : 0;
                if ($is_active) {
                    $lxp_active++;
                }

                $cpid = (int)($s->currentperiodid ?? 0);
                if ($cpid > 0) {
                    // DIRECT counting: a student counts ONLY in their current period (no
                    // accumulation across earlier periods). The dropout is shown separately
                    // as a derived metric, not by re-counting students in past periods.
                    if (!isset($levels[$cpid])) {
                        $levels[$cpid] = ['active' => 0, 'inactive' => 0, 'left' => 0];
                    }
                    if ($is_active) {
                        $levels[$cpid]['active']++;
                    } else {
                        $levels[$cpid]['inactive']++;
                    }
                    $levels[$cpid]['left'] += $situation === 'fuera' ? 1 : 0;
                }

                $cspid = (int)($s->currentsubperiodid ?? 0);
                // DIRECT counting: a student counts ONLY in their actual subperiod
                // (no accumulation). This is consistent with the student list filtered
                // by currentsubperiodid, so what the timeline shows equals what the
                // user sees when clicking a bimestre.
                if ($cspid > 0) {
                    if (!isset($sublevel_counts[$cspid])) {
                        $sublevel_counts[$cspid] = ['active' => 0, 'inactive' => 0];
                    }
                    if ($is_active) {
                        $sublevel_counts[$cspid]['active']++;
                    } else {
                        $sublevel_counts[$cspid]['inactive']++;
                    }
                }
            }

            $odoo = $odoo_counts_by_period[$ip];
            $odoo_count  = $odoo['odoo_count'];  // null if unavailable
            $odoo_active = $odoo['odoo_active'];

            // Use odoo count as CRM count (HubSpot integration pending)
            $crm_count  = $odoo_count;
            $crm_active = $odoo_active;

            // Desercion: de los que se matricularon, los que ya no estudian y no se graduaron. (Antes era contactos de Odoo
            // menos activos: contaba como desertores a los graduados y a quien nunca llego a tener cuenta.)
            $left = $lxp_count - $lxp_active - $lxp_graduated;
            $dropout_rate = $lxp_count > 0 ? round($left / $lxp_count * 100, 1) : null;

            // Serialize levels map
            $levels_arr = [];
            foreach ($levels as $pid => $cnt) {
                $levels_arr[] = [
                    'period_id' => $pid,
                    'active'    => $cnt['active'],
                    'inactive'  => $cnt['inactive'],
                    'left'      => $cnt['left'],
                ];
            }
            $sublevel_arr = [];
            foreach ($sublevel_counts as $spid => $cnt) {
                $sublevel_arr[] = [
                    'subperiod_id' => $spid,
                    'active'       => $cnt['active'],
                    'inactive'     => $cnt['inactive'],
                ];
            }

            $intake_periods_result[] = [
                'period'       => $ip,
                'crm_count'    => $crm_count,
                'crm_active'   => $crm_active,
                'odoo_count'   => $odoo_count,
                'odoo_active'  => $odoo_active,
                'lxp_count'    => $lxp_count,
                'lxp_active'   => $lxp_active,
                'lxp_graduated' => $lxp_graduated,
                'lxp_left'     => $left,
                'dropout_rate' => $dropout_rate,
                'levels'       => $levels_arr,
                'sublevel_counts' => $sublevel_arr,
            ];
        }

        $without = array_count_values(array_map(function ($s) use ($planned) {
            return self::situation($planned, $s);
        }, $no_intake));

        return [
            'career'         => [
                'id'        => (int)$career->id,
                'name'      => $career->name,
                'shortname' => $career->shortname ?? '',
            ],
            'curriculum'     => $curriculum,
            'intake_periods' => $intake_periods_result,
            'no_intake'      => ['active' => (int)($without['activo'] ?? 0), 'graduated' => (int)($without['graduado'] ?? 0),
                'left' => (int)($without['fuera'] ?? 0)],
        ];
    }

    public static function get_career_timeline_returns() {
        $subperiod_struct = new external_single_structure([
            'sp_id'   => new external_value(PARAM_INT, 'ID subperiodo'),
            'sp_name' => new external_value(PARAM_TEXT, 'Nombre bimestre'),
            'sp_pos'  => new external_value(PARAM_INT, 'Posición'),
        ]);

        $curriculum_struct = new external_single_structure([
            'id'         => new external_value(PARAM_INT, 'ID cuatrimestre'),
            'name'       => new external_value(PARAM_TEXT, 'Nombre cuatrimestre'),
            'position'   => new external_value(PARAM_INT, 'Posición'),
            'subperiods' => new external_multiple_structure($subperiod_struct, 'Bimestres', VALUE_OPTIONAL),
        ]);

        $level_struct = new external_single_structure([
            'period_id' => new external_value(PARAM_INT, 'ID periodo'),
            'active'    => new external_value(PARAM_INT, 'Activos'),
            'inactive'  => new external_value(PARAM_INT, 'No activos (incluye graduados)'),
            'left'      => new external_value(PARAM_INT, 'Ya no estudian y no se graduaron', VALUE_OPTIONAL),
        ]);

        $sublevel_struct = new external_single_structure([
            'subperiod_id' => new external_value(PARAM_INT, 'ID subperiodo'),
            'active'       => new external_value(PARAM_INT, 'Activos'),
            'inactive'     => new external_value(PARAM_INT, 'Inactivos'),
        ]);

        $intake_struct = new external_single_structure([
            'period'       => new external_value(PARAM_TEXT, 'Periodo de ingreso'),
            'crm_count'    => new external_value(PARAM_INT, 'CRM total', VALUE_OPTIONAL),
            'crm_active'   => new external_value(PARAM_INT, 'CRM activos', VALUE_OPTIONAL),
            'odoo_count'   => new external_value(PARAM_INT, 'Odoo total', VALUE_OPTIONAL),
            'odoo_active'  => new external_value(PARAM_INT, 'Odoo activos', VALUE_OPTIONAL),
            'lxp_count'    => new external_value(PARAM_INT, 'LXP total matriculados'),
            'lxp_active'   => new external_value(PARAM_INT, 'LXP activos'),
            'lxp_graduated' => new external_value(PARAM_INT, 'Graduados o egresados', VALUE_OPTIONAL),
            'lxp_left'     => new external_value(PARAM_INT, 'Ya no estudian y no se graduaron', VALUE_OPTIONAL),
            'dropout_rate' => new external_value(PARAM_FLOAT, 'Deserción %: ya no estudian ni se graduaron, entre matriculados', VALUE_OPTIONAL),
            'levels'       => new external_multiple_structure($level_struct, 'Conteo por cuatrimestre'),
            'sublevel_counts' => new external_multiple_structure($sublevel_struct, 'Conteo por bimestre'),
        ]);

        return new external_single_structure([
            'career' => new external_single_structure([
                'id'        => new external_value(PARAM_INT, 'ID carrera'),
                'name'      => new external_value(PARAM_TEXT, 'Nombre carrera'),
                'shortname' => new external_value(PARAM_TEXT, 'Nombre corto'),
            ]),
            'curriculum'     => new external_multiple_structure($curriculum_struct, 'Estructura curricular'),
            'intake_periods' => new external_multiple_structure($intake_struct, 'Periodos de ingreso'),
            'no_intake'      => new external_single_structure([
                'active'    => new external_value(PARAM_INT, 'Activos'),
                'graduated' => new external_value(PARAM_INT, 'Graduados'),
                'left'      => new external_value(PARAM_INT, 'Fuera'),
            ], 'Estudiantes sin periodo de ingreso', VALUE_OPTIONAL),
        ]);
    }

    // --- Get Students by Subperiod ---

    public static function get_students_by_subperiod_parameters() {
        return new external_function_parameters([
            'learningplanid' => new external_value(PARAM_INT, 'ID del plan de aprendizaje'),
            'subperiodid' => new external_value(PARAM_INT, 'ID del subperíodo (bimestre)'),
            'intake_period' => new external_value(PARAM_TEXT, 'Periodo de ingreso (cohorte)'),
        ]);
    }

    public static function get_students_by_subperiod($learningplanid, $subperiodid, $intake_period) {
        global $DB;
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/grupomakro_core:view_student_timeline', $context);

        // Get the subperiod info (position)
        $subperiod = $DB->get_record('local_learning_subperiods', ['id' => $subperiodid], 'id, periodid, position');
        if (!$subperiod) {
            return ['students' => [], 'available_periods' => []];
        }

        // Get students from this intake_period who are at this subperiod position or beyond
        // A student is "in" a subperiod if their currentsubperiodid >= that subperiod's position
        // within the same period structure
        $sql = "SELECT u.id as userid,
                       u.username,
                       u.firstname,
                       u.lastname,
                       u.email,
                       p.data as phone,
                       lu.status,
                       lu.currentperiodid,
                       lu.currentsubperiodid,
                       uid_periodo.data as intake_period
                FROM {local_learning_users} lu
                JOIN {user} u ON u.id = lu.userid
                JOIN {user_info_data} uid_periodo ON uid_periodo.userid = lu.userid
                JOIN {user_info_field} uif_periodo ON uif_periodo.id = uid_periodo.fieldid
                   AND uif_periodo.shortname = 'periodo_ingreso'
                LEFT JOIN {user_info_data} p ON p.userid = u.id
                LEFT JOIN {user_info_field} pf ON pf.id = p.fieldid AND pf.shortname = 'phone'
                WHERE lu.learningplanid = :lp_id
                  AND uid_periodo.data = :intake_period
                  AND lu.currentsubperiodid = :subperiodid
                ORDER BY u.lastname, u.firstname";

        $students = $DB->get_records_sql($sql, [
            'lp_id' => $learningplanid,
            'intake_period' => $intake_period,
            'subperiodid' => $subperiodid,
        ]);

        $planned = $students ? demand_engine::planned_students() : null;
        $result = [];
        foreach ($students as $s) {
            // Inscripcion activa que la proyeccion no cuenta: se distingue para que «activos» sume lo mismo que la cohorte.
            if ($s->status === 'activo' && !demand_engine::counts_as_active($planned, $s->userid, $learningplanid, $s->status)) {
                $s->status = 'sin planificar';
            }
            $result[] = [
                'userid' => (int)$s->userid,
                'username' => $s->username ?? '',
                'firstname' => $s->firstname,
                'lastname' => $s->lastname,
                'fullname' => fullname($s),
                'email' => $s->email ?? '',
                'phone' => $s->phone ?? '',
                'status' => $s->status,
                'intake_period' => $s->intake_period,
            ];
        }

        // Get available intake periods for reassignment dropdown
        $available_periods = $DB->get_fieldset_sql(
            "SELECT DISTINCT uid.data as periodo
             FROM {user_info_data} uid
             JOIN {user_info_field} uif ON uif.id = uid.fieldid AND uif.shortname = 'periodo_ingreso'
             WHERE uid.data IS NOT NULL AND uid.data != ''
             ORDER BY uid.data DESC"
        );

        return [
            'students' => $result,
            'available_periods' => $available_periods,
        ];
    }

    public static function get_students_by_subperiod_returns() {
        return new external_single_structure([
            'students' => new external_multiple_structure(
                new external_single_structure([
                    'userid' => new external_value(PARAM_INT, 'ID usuario'),
                    'username' => new external_value(PARAM_TEXT, 'Nombre de usuario'),
                    'firstname' => new external_value(PARAM_TEXT, 'Nombre'),
                    'lastname' => new external_value(PARAM_TEXT, 'Apellido'),
                    'fullname' => new external_value(PARAM_TEXT, 'Nombre completo'),
                    'email' => new external_value(PARAM_TEXT, 'Email'),
                    'phone' => new external_value(PARAM_TEXT, 'Teléfono'),
                    'status' => new external_value(PARAM_TEXT, 'Estado'),
                    'intake_period' => new external_value(PARAM_TEXT, 'Periodo de ingreso actual'),
                ])
            ),
            'available_periods' => new external_multiple_structure(
                new external_value(PARAM_TEXT, 'Periodo de ingreso')
            ),
        ]);
    }

    // --- Reassign Student Intake Period ---

    public static function reassign_student_intake_period_parameters() {
        return new external_function_parameters([
            'userid' => new external_value(PARAM_INT, 'ID del usuario'),
            'new_intake_period' => new external_value(PARAM_TEXT, 'Nuevo periodo de ingreso'),
        ]);
    }

    public static function reassign_student_intake_period($userid, $new_intake_period) {
        global $DB;
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/grupomakro_core:manage_student_timeline', $context);

        // Get the field ID for 'periodo_ingreso'
        $field = $DB->get_record('user_info_field', ['shortname' => 'periodo_ingreso']);
        if (!$field) {
            throw new \moodle_exception('Campo periodo_ingreso no encontrado');
        }

        // Update or insert the user_info_data record
        $existing = $DB->get_record('user_info_data', [
            'userid' => $userid,
            'fieldid' => $field->id
        ]);

        if ($existing) {
            $existing->data = $new_intake_period;
            $existing->datatype = $field->datatype;
            $DB->update_record('user_info_data', $existing);
        } else {
            $newrecord = new \stdClass();
            $newrecord->userid = $userid;
            $newrecord->fieldid = $field->id;
            $newrecord->data = $new_intake_period;
            $newrecord->datatype = $field->datatype;
            $DB->insert_record('user_info_data', $newrecord);
        }

        return ['success' => true, 'userid' => $userid, 'new_intake_period' => $new_intake_period];
    }

    public static function reassign_student_intake_period_returns() {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Éxito'),
            'userid' => new external_value(PARAM_INT, 'ID usuario'),
            'new_intake_period' => new external_value(PARAM_TEXT, 'Nuevo periodo'),
        ]);
    }

    // --- Get Courses by Learning Plan with pending student counts ---

    public static function get_courses_by_learning_plan_parameters() {
        return new external_function_parameters([
            'learningplanid' => new external_value(PARAM_INT, 'ID del plan de aprendizaje'),
        ]);
    }

    public static function get_courses_by_learning_plan($learningplanid) {
        global $DB;
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/grupomakro_core:view_student_timeline', $context);

        // Get all courses for this learning plan
        $sql = "SELECT lc.id, lc.courseid, lc.isrequired, lc.position, lc.credits,
                       lc.periodid, lc.subperiodid,
                       c.fullname, c.shortname,
                       sp.name as subperiod_name, sp.position as subperiod_position,
                       lper.name as period_name
                FROM {local_learning_courses} lc
                JOIN {course} c ON c.id = lc.courseid
                LEFT JOIN {local_learning_subperiods} sp ON sp.id = lc.subperiodid
                LEFT JOIN {local_learning_periods} lper ON lper.id = lc.periodid
                WHERE lc.learningplanid = :lp_id
                ORDER BY lc.position ASC";

        $courses = $DB->get_records_sql($sql, ['lp_id' => $learningplanid]);

        // Get student counts per course (enrolled in groups)
        $result = [];
        foreach ($courses as $c) {
            // Count students enrolled in this course's groups
            $enrolled_count = $DB->count_records_sql(
                "SELECT COUNT(DISTINCT gm.userid)
                 FROM {groups_members} gm
                 JOIN {groups} g ON g.id = gm.groupid
                 WHERE g.courseid = ?",
                [$c->courseid]
            );

            // Count students in this LP who should be in this course but aren't enrolled
            // A student needs this course if: their currentsubperiodid >= this course's subperiodid
            $pending_count = $DB->count_records_sql(
                "SELECT COUNT(DISTINCT lu.userid)
                 FROM {local_learning_users} lu
                 WHERE lu.learningplanid = :lp_id
                   AND lu.currentsubperiodid < :sp_id",
                ['lp_id' => $learningplanid, 'sp_id' => $c->subperiodid]
            );

            $result[] = [
                'id' => (int)$c->id,
                'courseid' => (int)$c->courseid,
                'fullname' => $c->fullname ?? '',
                'shortname' => $c->shortname ?? '',
                'isrequired' => (bool)$c->isrequired,
                'position' => (int)$c->position,
                // [CREDITS] Read from the canonical per-(plan, course) store,
                // falling back to the legacy junction column if absent.
                'credits' => (int)credit_resolver::resolve((int)$learningplanid, (int)$c->courseid),
                'periodid' => (int)$c->periodid,
                'period_name' => $c->period_name ?? '',
                'subperiodid' => (int)$c->subperiodid,
                'subperiod_name' => $c->subperiod_name ?? '',
                'subperiod_position' => (int)($c->subperiod_position ?? 0),
                'enrolled_count' => $enrolled_count,
                'pending_count' => $pending_count,
            ];
        }

        return ['courses' => $result];
    }

    public static function get_courses_by_learning_plan_returns() {
        return new external_single_structure([
            'courses' => new external_multiple_structure(
                new external_single_structure([
                    'id' => new external_value(PARAM_INT, 'ID local_learning_courses'),
                    'courseid' => new external_value(PARAM_INT, 'ID del curso Moodle'),
                    'fullname' => new external_value(PARAM_TEXT, 'Nombre completo'),
                    'shortname' => new external_value(PARAM_TEXT, 'Nombre corto'),
                    'isrequired' => new external_value(PARAM_BOOL, 'Es requerido'),
                    'position' => new external_value(PARAM_INT, 'Posición'),
                    'credits' => new external_value(PARAM_INT, 'Créditos'),
                    'periodid' => new external_value(PARAM_INT, 'ID periodo'),
                    'period_name' => new external_value(PARAM_TEXT, 'Nombre del periodo'),
                    'period_position' => new external_value(PARAM_INT, 'Posición del periodo'),
                    'subperiodid' => new external_value(PARAM_INT, 'ID subperiodo'),
                    'subperiod_name' => new external_value(PARAM_TEXT, 'Nombre del bimestre'),
                    'subperiod_position' => new external_value(PARAM_INT, 'Posición del bimestre'),
                    'enrolled_count' => new external_value(PARAM_INT, 'Estudiantes inscritos'),
                    'pending_count' => new external_value(PARAM_INT, 'Estudiantes pendientes'),
                ])
            ),
        ]);
    }

    /**
     * Calls Express proxy to get student funnel counts from Odoo.
     * Returns ['odoo_count' => int|null, 'odoo_active' => int|null].
     */
    private static function fetch_odoo_career_funnel(string $career_name, string $intake_period): array {
        $baseurl = get_config('local_grupomakro_core', 'odoo_proxy_url');
        if (empty($baseurl)) {
            $baseurl = 'https://lms.isi.edu.pa:4000';
        }
        $params = http_build_query(['lp_name' => $career_name, 'intake_period' => $intake_period], '', '&'); // Moodle pone arg_separator.output=&amp; y Express perdía el segundo parámetro (400)
        $url = rtrim($baseurl, '/') . '/api/odoo/students/career-funnel?' . $params;

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        // El proxy exige la misma clave que las demas consultas de Moodle; sin ella responde 401 y el embudo sale vacio.
        $apikey = \local_grupomakro_core\local\wdr_manager::odoo_proxy_api_key();
        if ($apikey !== '') {
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['X-Api-Key: ' . $apikey]);
        }
        $raw = curl_exec($ch);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false || $httpcode < 200 || $httpcode >= 300) {
            return ['odoo_count' => null, 'odoo_active' => null];
        }
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            return ['odoo_count' => null, 'odoo_active' => null];
        }
        return [
            'odoo_count'  => isset($data['odoo_count'])  ? (int)$data['odoo_count']  : null,
            'odoo_active' => isset($data['odoo_active']) ? (int)$data['odoo_active'] : null,
        ];
    }

    /**
     * Get courses with projections and semaphore status per cohort/jornada.
     * Returns courses that can be dragged to timeline blocks.
     *
     * @param int $learningplanid
     * @param int $cohort (intake period year, e.g. 2020)
     * @param string $jornada ('Diurna', 'Nocturna', 'Sabatina', or 'ALL')
     * @return array courses with status
     */
    public static function get_courses_with_projections($learningplanid, $cohort, $jornada = 'ALL') {
        global $DB;
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/grupomakro_core:view_student_timeline', $context);

        // Get all courses for this learning plan
        $sql = "SELECT lc.id, lc.courseid, lc.isrequired, lc.position, lc.credits,
                       lc.periodid, lc.subperiodid,
                       c.fullname, c.shortname,
                       sp.name as subperiod_name, sp.position as subperiod_position,
                       lper.name as period_name
                FROM {local_learning_courses} lc
                JOIN {course} c ON c.id = lc.courseid
                LEFT JOIN {local_learning_subperiods} sp ON sp.id = lc.subperiodid
                LEFT JOIN {local_learning_periods} lper ON lper.id = lc.periodid
                WHERE lc.learningplanid = :lp_id
                ORDER BY lc.position ASC";

        $courses = $DB->get_records_sql($sql, ['lp_id' => $learningplanid]);

        // Get jornada filter for students (use ? placeholder for consistency with other params)
        if ($jornada != 'ALL') {
            $jornada_filter = "AND uid_jornada.data = ?";
            $jornada_param = [$jornada];
        } else {
            $jornada_filter = "";
            $jornada_param = [];
        }

        // Get intake period string pattern
        // If cohort is just a year (e.g., "2026"), use LIKE for partial match
        // If cohort includes suffix (e.g., "2026-I"), use exact match
        if (preg_match('/^\d{4}$/', $cohort)) {
            $intake_pattern = $cohort . '%';
            $intake_operator = 'LIKE';
        } else {
            $intake_pattern = $cohort;
            $intake_operator = '=';
        }

        $result = [];
        foreach ($courses as $c) {
            // Count students by status for this specific course
            // A student is "approved" if they have a grade >= 7 in grade_grades for this course
            // A student is "failed" if they have a grade < 7
            // A student is "pending" if they are enrolled in the course but have no grade yet
            // Students from the cohort who are NOT enrolled in this course are NOT counted

            $approved_count = 0;
            $failed_count = 0;
            $pending_count = 0;
            $total_students = 0;

            // Get all grade items for this course
            $grade_items = $DB->get_records('grade_items', ['courseid' => $c->courseid]);
            $item_ids = array_keys($grade_items);

            if (!empty($item_ids)) {
                $item_placeholders = implode(',', array_fill(0, count($item_ids), '?'));

                // Get students with grades in this course who match cohort/jornada
                // This ensures we only count students actually enrolled in this course
                $graded_students_sql = "
                    SELECT gg.userid, AVG(COALESCE(gg.finalgrade, gg.rawgrade)) as avg_grade
                    FROM {grade_grades} gg
                    JOIN {local_learning_users} llu ON llu.userid = gg.userid
                    JOIN {user_info_data} uid_intake ON uid_intake.userid = gg.userid
                        AND uid_intake.fieldid = (SELECT id FROM {user_info_field} WHERE shortname = 'periodo_ingreso' LIMIT 1)
                    LEFT JOIN {user_info_data} uid_jornada ON uid_jornada.userid = gg.userid
                        AND uid_jornada.fieldid = (SELECT id FROM {user_info_field} WHERE shortname = 'gmkjourney' LIMIT 1)
                    WHERE gg.itemid IN ($item_placeholders)
                      AND llu.learningplanid = ?
                      AND uid_intake.data $intake_operator ?
                      $jornada_filter
                    GROUP BY gg.userid
                ";

                $sql_params = array_merge($item_ids, [$learningplanid, $intake_pattern], $jornada_param);
                $graded_students = $DB->get_records_sql($graded_students_sql, $sql_params);

                foreach ($graded_students as $gs) {
                    $total_students++;
                    if ($gs->avg_grade >= 7) {
                        $approved_count++;
                    } else {
                        $failed_count++;
                    }
                }

                // Get students enrolled in this course via user_enrolments but WITHOUT grades (pending)
                $enrolled_no_grade_sql = "
                    SELECT COUNT(DISTINCT ue.userid) as cnt
                    FROM {user_enrolments} ue
                    JOIN {enrol} e ON e.id = ue.enrolid
                    JOIN {local_learning_users} llu ON llu.userid = ue.userid
                    JOIN {user_info_data} uid_intake ON uid_intake.userid = ue.userid
                        AND uid_intake.fieldid = (SELECT id FROM {user_info_field} WHERE shortname = 'periodo_ingreso' LIMIT 1)
                    LEFT JOIN {user_info_data} uid_jornada ON uid_jornada.userid = ue.userid
                        AND uid_jornada.fieldid = (SELECT id FROM {user_info_field} WHERE shortname = 'gmkjourney' LIMIT 1)
                    WHERE e.courseid = ?
                      AND llu.learningplanid = ?
                      AND uid_intake.data $intake_operator ?
                      $jornada_filter
                      AND ue.userid NOT IN (
                          SELECT DISTINCT gg2.userid 
                          FROM {grade_grades} gg2 
                          WHERE gg2.itemid IN ($item_placeholders)
                      )
                ";

                $enroll_params = array_merge([$c->courseid, $learningplanid, $intake_pattern], $jornada_param, $item_ids);
                $pending_result = $DB->get_record_sql($enrolled_no_grade_sql, $enroll_params);
                $pending_count = $pending_result ? (int)$pending_result->cnt : 0;
                $total_students += $pending_count;
            }

            // Determine semaphore color
            if ($total_students == 0) {
                $semaphore = 'blue'; // No students yet
            } elseif ($approved_count > 0 && $failed_count == 0 && $pending_count == 0) {
                $semaphore = 'green'; // All approved
            } elseif ($failed_count > 0 && $pending_count == 0) {
                $semaphore = 'red'; // Has failures, no pending
            } elseif ($approved_count > 0 && $failed_count > 0) {
                $semaphore = 'orange'; // Mixed
            } else {
                $semaphore = 'blue'; // All pending or no data
            }

            // Check if this course has projections for this jornada.
            // When jornada is 'ALL' we omit the jornada filter entirely (column is NOT NULL,
            // so passing null would generate invalid SQL). Otherwise filter by the exact jornada.
            if ($jornada == 'ALL') {
                $projections = $DB->get_records('gmk_course_projections', [
                    'learning_courses_id' => $c->id,
                ]);
            } else {
                $projections = $DB->get_records('gmk_course_projections', [
                    'learning_courses_id' => $c->id,
                    'jornada' => $jornada,
                ]);
            }

            $result[] = [
                'id' => (int)$c->id,
                'courseid' => (int)$c->courseid,
                'fullname' => $c->fullname ?? '',
                'shortname' => $c->shortname ?? '',
                'isrequired' => (bool)$c->isrequired,
                'position' => (int)$c->position,
                // [CREDITS] Read from the canonical per-(plan, course) store,
                // falling back to the legacy junction column if absent.
                'credits' => (int)credit_resolver::resolve((int)$learningplanid, (int)$c->courseid),
                'periodid' => (int)$c->periodid,
                'period_name' => $c->period_name ?? '',
                'subperiodid' => (int)$c->subperiodid,
                'subperiod_name' => $c->subperiod_name ?? '',
                'subperiod_position' => (int)($c->subperiod_position ?? 0),
                'status' => [
                    'semaphore' => $semaphore,
                    'approved_count' => $approved_count,
                    'pending_count' => $pending_count,
                    'failed_count' => $failed_count,
                    'total_students' => $total_students
                ],
                'projections' => array_values(array_map(function($p) {
                    return [
                        'subperiodid' => (int)$p->subperiodid,
                        'jornada' => $p->jornada,
                        'status' => (int)$p->status,
                        'projected_opening_date' => $p->projected_opening_date ? (int)$p->projected_opening_date : null
                    ];
                }, $projections))
            ];
        }

        return ['courses' => $result];
    }

    /**
     * Returns definition of get_courses_with_projections().
     */
    public static function get_courses_with_projections_parameters() {
        return new external_function_parameters([
            'learningplanid' => new external_value(PARAM_INT, 'Learning plan ID'),
            'cohort' => new external_value(PARAM_TEXT, 'Cohort period (e.g. 2026-I, 2025-II)'),
            'jornada' => new external_value(PARAM_TEXT, 'Jornada filter (Diurna/Nocturna/Sabatina/ALL)', false, 'ALL')
        ]);
    }

    /**
     * Returns definition of get_courses_with_projections() response.
     */
    public static function get_courses_with_projections_returns() {
        return new external_single_structure([
            'courses' => new external_multiple_structure(
                new external_single_structure([
                    'id' => new external_value(PARAM_INT, 'ID'),
                    'courseid' => new external_value(PARAM_INT, 'Course ID'),
                    'fullname' => new external_value(PARAM_TEXT, 'Full name'),
                    'shortname' => new external_value(PARAM_TEXT, 'Short name'),
                    'isrequired' => new external_value(PARAM_BOOL, 'Is required'),
                    'position' => new external_value(PARAM_INT, 'Position'),
                    'credits' => new external_value(PARAM_INT, 'Credits'),
                    'periodid' => new external_value(PARAM_INT, 'Period ID'),
                    'period_name' => new external_value(PARAM_TEXT, 'Period name'),
                    'subperiodid' => new external_value(PARAM_INT, 'Subperiod ID'),
                    'subperiod_name' => new external_value(PARAM_TEXT, 'Subperiod name'),
                    'subperiod_position' => new external_value(PARAM_INT, 'Subperiod position'),
                    'status' => new external_single_structure([
                        'semaphore' => new external_value(PARAM_TEXT, 'green/orange/blue/red'),
                        'approved_count' => new external_value(PARAM_INT, 'Approved students'),
                        'pending_count' => new external_value(PARAM_INT, 'Pending students'),
                        'failed_count' => new external_value(PARAM_INT, 'Failed students'),
                        'total_students' => new external_value(PARAM_INT, 'Total students'),
                    ]),
                    'projections' => new external_multiple_structure(
                        new external_single_structure([
                            'subperiodid' => new external_value(PARAM_INT, 'Subperiod ID'),
                            'jornada' => new external_value(PARAM_TEXT, 'Jornada'),
                            'status' => new external_value(PARAM_INT, 'Status'),
                            'projected_opening_date' => new external_value(PARAM_INT, 'Opening date', false, null)
                        ])
                    )
                ])
            )
        ]);
    }

    /**
     * Save or update a course projection (drag-drop result).
     *
     * @param int $learning_courses_id
     * @param int $subperiodid
     * @param string $jornada
     * @param int|null $projected_opening_date
     * @param string|null $notes
     * @return array success message
     */
    public static function save_course_projection($learning_courses_id, $subperiodid, $jornada, $projected_opening_date = null, $notes = null) {
        global $DB, $USER;
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/grupomakro_core:manage_student_timeline', $context);

        // Check if record already exists
        $existing = $DB->get_record('gmk_course_projections', [
            'learning_courses_id' => $learning_courses_id,
            'subperiodid' => $subperiodid,
            'jornada' => $jornada
        ]);

        $now = time();

        if ($existing) {
            // Update existing
            $existing->subperiodid = $subperiodid;
            $existing->jornada = $jornada;
            if ($projected_opening_date !== null) {
                $existing->projected_opening_date = $projected_opening_date;
            }
            if ($notes !== null) {
                $existing->notes = $notes;
            }
            $existing->timemodified = $now;
            $existing->usermodified = (int)$USER->id;

            $DB->update_record('gmk_course_projections', $existing);
            $id = $existing->id;
            $action = 'updated';
        } else {
            // Create new
            $record = new \stdClass();
            $record->learning_courses_id = $learning_courses_id;
            $record->subperiodid = $subperiodid;
            $record->jornada = $jornada;
            $record->projected_opening_date = $projected_opening_date;
            $record->status = 0; // planned
            $record->notes = $notes;
            $record->usermodified = (int)$USER->id;
            $record->timecreated = $now;
            $record->timemodified = $now;

            $id = $DB->insert_record('gmk_course_projections', $record);
            $action = 'created';
        }

        return [
            'success' => true,
            'id' => $id,
            'action' => $action,
            'message' => "Proyección $action exitosamente"
        ];
    }

    /**
     * Returns definition of save_course_projection().
     */
    public static function save_course_projection_parameters() {
        return new external_function_parameters([
            'learning_courses_id' => new external_value(PARAM_INT, 'Local learning courses ID'),
            'subperiodid' => new external_value(PARAM_INT, 'Target subperiod ID'),
            'jornada' => new external_value(PARAM_TEXT, 'Jornada (Diurna/Nocturna/Sabatina)'),
            'projected_opening_date' => new external_value(PARAM_INT, 'Opening timestamp', false, null),
            'notes' => new external_value(PARAM_TEXT, 'Notes', false, null)
        ]);
    }

    /**
     * Returns definition of save_course_projection() response.
     */
    public static function save_course_projection_returns() {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Success'),
            'id' => new external_value(PARAM_INT, 'Projection ID'),
            'action' => new external_value(PARAM_TEXT, 'Action taken'),
            'message' => new external_value(PARAM_TEXT, 'Message')
        ]);
    }

    /**
     * Delete a course projection.
     *
     * @param int $learning_courses_id
     * @param int $subperiodid
     * @param string $jornada
     * @return array success message
     */
    public static function delete_course_projection($learning_courses_id, $subperiodid, $jornada) {
        global $DB;
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/grupomakro_core:manage_student_timeline', $context);

        $deleted = $DB->delete_records('gmk_course_projections', [
            'learning_courses_id' => $learning_courses_id,
            'subperiodid' => $subperiodid,
            'jornada' => $jornada
        ]);

        return [
            'success' => $deleted > 0,
            'deleted_count' => $deleted,
            'message' => $deleted > 0 ? 'Proyección eliminada' : 'No se encontró la proyección'
        ];
    }

    /**
     * Returns definition of delete_course_projection().
     */
    public static function delete_course_projection_parameters() {
        return new external_function_parameters([
            'learning_courses_id' => new external_value(PARAM_INT, 'Local learning courses ID'),
            'subperiodid' => new external_value(PARAM_INT, 'Subperiod ID'),
            'jornada' => new external_value(PARAM_TEXT, 'Jornada')
        ]);
    }

    /**
     * Returns definition of delete_course_projection() response.
     */
    public static function delete_course_projection_returns() {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Success'),
            'deleted_count' => new external_value(PARAM_INT, 'Number of deleted records'),
            'message' => new external_value(PARAM_TEXT, 'Message')
        ]);
    }

    // --- Get ALL Students by Intake Period (for bulk reassignment) ---

    public static function get_students_by_intake_period_parameters() {
        return new external_function_parameters([
            'learningplanid' => new external_value(PARAM_INT, 'ID del plan de aprendizaje'),
            'intake_period'  => new external_value(PARAM_TEXT, 'Periodo de ingreso (cohorte)'),
        ]);
    }

    /**
     * Returns all students in a given intake period (cohort) for a learning plan,
     * grouped by subperiod. Used for bulk reassignment.
     *
     * @param int $learningplanid
     * @param string $intake_period
     * @return array ['groups' => [...], 'available_periods' => [...], 'total' => int]
     */
    public static function get_students_by_intake_period($learningplanid, $intake_period) {
        global $DB;
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/grupomakro_core:view_student_timeline', $context);

        // Get all subperiods for the learning plan with their period info
        $sql_subperiods = "SELECT sp.id as sp_id, sp.name as sp_name, sp.position as sp_pos,
                                  lper.id as period_id, lper.name as period_name
                           FROM {local_learning_subperiods} sp
                           JOIN {local_learning_periods} lper ON lper.id = sp.periodid
                           WHERE sp.learningplanid = :lp_id
                           ORDER BY lper.id ASC, sp.position ASC";
        $subperiods = $DB->get_records_sql($sql_subperiods, ['lp_id' => $learningplanid]);

        // Get all students in the cohort
        $sql_students = "SELECT u.id as userid, u.username, u.firstname, u.lastname, u.email,
                                lu.status, lu.currentperiodid, lu.currentsubperiodid,
                                uid_periodo.data as intake_period,
                                p.data as phone
                         FROM {local_learning_users} lu
                         JOIN {user} u ON u.id = lu.userid
                         JOIN {user_info_data} uid_periodo ON uid_periodo.userid = lu.userid
                         JOIN {user_info_field} uif_periodo ON uif_periodo.id = uid_periodo.fieldid
                            AND uif_periodo.shortname = 'periodo_ingreso'
                         LEFT JOIN {user_info_data} p ON p.userid = u.id
                         LEFT JOIN {user_info_field} pf ON pf.id = p.fieldid AND pf.shortname = 'phone'
                         WHERE lu.learningplanid = :lp_id
                           AND uid_periodo.data = :intake_period
                         ORDER BY u.lastname, u.firstname";

        $rows = $DB->get_records_sql($sql_students, [
            'lp_id' => $learningplanid,
            'intake_period' => $intake_period,
        ]);

        // Group students by subperiod
        $groups_map = [];
        $unassigned = [];

        foreach ($rows as $s) {
            $item = [
                'userid'        => (int)$s->userid,
                'username'      => $s->username ?? '',
                'firstname'     => $s->firstname,
                'lastname'      => $s->lastname,
                'fullname'      => fullname($s),
                'email'         => $s->email ?? '',
                'phone'         => $s->phone ?? '',
                'status'        => $s->status,
                'intake_period' => $s->intake_period,
                'currentperiodid'    => (int)($s->currentperiodid ?? 0),
                'currentsubperiodid' => (int)($s->currentsubperiodid ?? 0),
            ];
            $cspid = (int)($s->currentsubperiodid ?? 0);
            if ($cspid > 0 && isset($subperiods[$cspid])) {
                $sp = $subperiods[$cspid];
                $key = $sp->period_id . '-' . $sp->sp_id;
                if (!isset($groups_map[$key])) {
                    $groups_map[$key] = [
                        'period_id'   => (int)$sp->period_id,
                        'period_name' => $sp->period_name,
                        'subperiod_id'   => (int)$sp->sp_id,
                        'subperiod_name' => $sp->sp_name,
                        'subperiod_pos'  => (int)$sp->sp_pos,
                        'students'       => [],
                    ];
                }
                $groups_map[$key]['students'][] = $item;
            } else {
                $unassigned[] = $item;
            }
        }

        if (!empty($unassigned)) {
            $groups_map['unassigned'] = [
                'period_id'      => 0,
                'period_name'    => 'Sin bimestre asignado',
                'subperiod_id'   => 0,
                'subperiod_name' => '—',
                'subperiod_pos'  => 0,
                'students'       => $unassigned,
            ];
        }

        // Sort groups by period_id, then subperiod_pos
        $groups = array_values($groups_map);
        usort($groups, function($a, $b) {
            if ($a['period_id'] !== $b['period_id']) {
                return $a['period_id'] - $b['period_id'];
            }
            return $a['subperiod_pos'] - $b['subperiod_pos'];
        });

        // Available periods (for destination dropdown)
        $available_periods = $DB->get_fieldset_sql(
            "SELECT DISTINCT uid.data as periodo
             FROM {user_info_data} uid
             JOIN {user_info_field} uif ON uif.id = uid.fieldid AND uif.shortname = 'periodo_ingreso'
             WHERE uid.data IS NOT NULL AND uid.data != ''
             ORDER BY uid.data DESC"
        );

        return [
            'groups'            => $groups,
            'available_periods' => $available_periods,
            'total'             => count($rows),
        ];
    }

    public static function get_students_by_intake_period_returns() {
        $student_struct = new external_single_structure([
            'userid'             => new external_value(PARAM_INT, 'ID usuario'),
            'username'           => new external_value(PARAM_TEXT, 'Identificación'),
            'firstname'          => new external_value(PARAM_TEXT, 'Nombre'),
            'lastname'           => new external_value(PARAM_TEXT, 'Apellido'),
            'fullname'           => new external_value(PARAM_TEXT, 'Nombre completo'),
            'email'              => new external_value(PARAM_TEXT, 'Email'),
            'phone'              => new external_value(PARAM_TEXT, 'Teléfono'),
            'status'             => new external_value(PARAM_TEXT, 'Estado'),
            'intake_period'      => new external_value(PARAM_TEXT, 'Periodo de ingreso'),
            'currentperiodid'    => new external_value(PARAM_INT, 'ID periodo actual'),
            'currentsubperiodid' => new external_value(PARAM_INT, 'ID subperiodo actual'),
        ]);

        $group_struct = new external_single_structure([
            'period_id'      => new external_value(PARAM_INT, 'ID periodo'),
            'period_name'    => new external_value(PARAM_TEXT, 'Nombre periodo'),
            'subperiod_id'   => new external_value(PARAM_INT, 'ID subperiodo'),
            'subperiod_name' => new external_value(PARAM_TEXT, 'Nombre subperiodo'),
            'subperiod_pos'  => new external_value(PARAM_INT, 'Posición subperiodo'),
            'students'       => new external_multiple_structure($student_struct, 'Estudiantes del grupo'),
        ]);

        return new external_single_structure([
            'groups'            => new external_multiple_structure($group_struct, 'Grupos por bimestre'),
            'available_periods' => new external_multiple_structure(
                new external_value(PARAM_TEXT, 'Periodo de ingreso')
            ),
            'total'             => new external_value(PARAM_INT, 'Total de estudiantes'),
        ]);
    }

    // --- Bulk Reassign Students Intake Period ---

    public static function bulk_reassign_students_intake_period_parameters() {
        return new external_function_parameters([
            'userids'           => new external_multiple_structure(
                new external_value(PARAM_INT, 'ID de usuario'),
                'IDs de los estudiantes a reasignar'
            ),
            'new_intake_period' => new external_value(PARAM_TEXT, 'Nuevo periodo de ingreso'),
        ]);
    }

    /**
     * Reassigns the intake period of multiple students at once.
     * Used for cohort reclassification (moving groups between cohorts).
     *
     * @param array $userids
     * @param string $new_intake_period
     * @return array success result with count of updated students
     */
    public static function bulk_reassign_students_intake_period($userids, $new_intake_period) {
        global $DB, $USER;
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/grupomakro_core:manage_student_timeline', $context);

        $parameters = self::validate_parameters(
            self::bulk_reassign_students_intake_period_parameters(),
            ['userids' => $userids, 'new_intake_period' => $new_intake_period]
        );

        if (empty($parameters['userids'])) {
            return [
                'success'        => false,
                'updated_count'  => 0,
                'failed_count'   => 0,
                'failed_userids' => [],
                'message'        => 'No se proporcionaron estudiantes para reasignar',
            ];
        }

        $field = $DB->get_record('user_info_field', ['shortname' => 'periodo_ingreso']);
        if (!$field) {
            throw new \moodle_exception('Campo periodo_ingreso no encontrado');
        }

        $updated = 0;
        $failed = [];
        $now = time();

        foreach ($parameters['userids'] as $userid) {
            $userid = (int)$userid;
            if ($userid <= 0) continue;

            // Verify user exists
            if (!$DB->record_exists('user', ['id' => $userid, 'deleted' => 0])) {
                $failed[] = $userid;
                continue;
            }

            try {
                $existing = $DB->get_record('user_info_data', [
                    'userid'  => $userid,
                    'fieldid' => $field->id,
                ]);

                if ($existing) {
                    $existing->data = $parameters['new_intake_period'];
                    $DB->update_record('user_info_data', $existing);
                } else {
                    $new = new \stdClass();
                    $new->userid   = $userid;
                    $new->fieldid  = $field->id;
                    $new->data     = $parameters['new_intake_period'];
                    $new->datatype = $field->datatype;
                    $DB->insert_record('user_info_data', $new);
                }
                $updated++;
            } catch (\Exception $e) {
                $failed[] = $userid;
                debugging('[bulk_reassign] Error userid=' . $userid . ': ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }

        return [
            'success'        => $updated > 0,
            'updated_count'  => $updated,
            'failed_count'   => count($failed),
            'failed_userids' => $failed,
            'message'        => "{$updated} estudiante(s) reasignado(s) a {$parameters['new_intake_period']}"
                . (count($failed) > 0 ? " ({count($failed)} fallaron)" : ''),
        ];
    }

    public static function bulk_reassign_students_intake_period_returns() {
        return new external_single_structure([
            'success'        => new external_value(PARAM_BOOL, 'Operación exitosa'),
            'updated_count'  => new external_value(PARAM_INT, 'Cantidad de estudiantes actualizados'),
            'failed_count'   => new external_value(PARAM_INT, 'Cantidad de fallos'),
            'failed_userids' => new external_multiple_structure(
                new external_value(PARAM_INT, 'ID usuario fallido')
            ),
            'message'        => new external_value(PARAM_TEXT, 'Mensaje descriptivo'),
        ]);
    }

    // --- Period Renewal (FASE 2) ---

    /**
     * Returns students who are "in" a given subperiod (currentperiodid + currentsubperiodid
     * match), with their course progress so we can detect pending courses.
     *
     * @return array
     */
    private static function _get_renewal_students($learningplanid, $intake_period = null, $periodid = null, $subperiodid = null) {
        global $DB;

        $params = ['lp_id' => $learningplanid];
        $where = ['lu.learningplanid = :lp_id'];
        $where[] = 'u.deleted = 0';
        if (!empty($intake_period)) {
            $where[] = 'uid.data = :intake';
            $params['intake'] = $intake_period;
        }
        if (!empty($periodid)) {
            $where[] = 'lu.currentperiodid = :cpid';
            $params['cpid'] = $periodid;
        }
        if (!empty($subperiodid)) {
            $where[] = 'lu.currentsubperiodid = :cspid';
            $params['cspid'] = $subperiodid;
        }

        $sql = "SELECT DISTINCT lu.userid, lu.status, lu.currentperiodid, lu.currentsubperiodid,
                       u.firstname, u.lastname, u.email
                FROM {local_learning_users} lu
                JOIN {user} u ON u.id = lu.userid
                JOIN {user_info_data} uid ON uid.userid = lu.userid
                JOIN {user_info_field} uif ON uif.id = uid.fieldid AND uif.shortname = 'periodo_ingreso'
                WHERE " . implode(' AND ', $where) . "
                ORDER BY u.lastname, u.firstname";
        return $DB->get_records_sql($sql, $params);
    }

    /**
     * Returns the list of pending courses (NOT approved, NOT 'practica profesional')
     * for a given set of userids in a learning plan.
     *
     * @return array  [userid => [courses: [{name, periodid, periodname}]]]
     */
    private static function _get_pending_courses_excluding_internship($userids, $learningplanid) {
        global $DB;
        if (empty($userids)) return [];

        // Build IN clause safely
        list($insql, $inparams) = $DB->get_in_or_equal(array_values($userids), SQL_PARAMS_NAMED, 'u');
        $inparams['lp'] = $learningplanid;

        // Pending = status NOT IN (3,4). Exclude "practica profesional / empresarial (profesional)"
        $sql = "SELECT c.userid, c.periodid, c.coursename, c.status, c.grade
                FROM {gmk_course_progre} c
                WHERE c.userid $insql
                  AND c.learningplanid = :lp
                  AND c.status NOT IN (3, 4)
                  AND LOWER(c.coursename) NOT LIKE '%pr%ctica profesional%'
                  AND LOWER(c.coursename) NOT LIKE '%pr%ctica empresarial (profesional)%'
                ORDER BY c.userid, c.periodid, c.id";
        $rows = $DB->get_records_sql($sql, $inparams);

        $grouped = [];
        foreach ($rows as $r) {
            if (!isset($grouped[$r->userid])) $grouped[$r->userid] = [];
            // Avoid duplicate courses per user (same course in different periods = different row)
            $key = $r->periodid . '-' . $r->coursename;
            $existing = array_filter($grouped[$r->userid], fn($c) => ($c['periodid'] . '-' . $c['name']) === $key);
            if (empty($existing)) {
                $grouped[$r->userid][] = [
                    'name'       => $r->coursename,
                    'periodid'   => (int)$r->periodid,
                    'status'     => (int)$r->status,
                    'grade'      => (float)$r->grade,
                ];
            }
        }
        return $grouped;
    }

    /**
     * Create or refresh a persistent academic alert for a student.
     *
     * Policy: if an alert of the same (userid, learningplanid, type) exists
     * with status='active', refresh its detail_json / messagetext and bump
     * timemodified. Otherwise insert a new alert. Resolved/acknowledged
     * alerts are left untouched so the historical trail is preserved.
     *
     * @param int    $userid          Student id.
     * @param int    $learningplanid  Learning plan id.
     * @param string $type            Alert type (e.g. 'finished_cycle_with_pending').
     * @param array  $pendingCourses  Structured list of pending courses.
     * @param int    $now             Current timestamp.
     * @param int    $usermodified    Acting user id.
     * @return int The id of the alert (new or refreshed). 0 on failure.
     */
    private static function _create_or_update_academic_alert(
        int $userid,
        int $learningplanid,
        string $type,
        array $pendingCourses,
        int $now,
        int $usermodified
    ): int {
        global $DB;

        $detail = [
            'pending_courses' => array_values($pendingCourses),
            'detected_at'     => $now,
        ];
        $detailJson = json_encode($detail, JSON_UNESCAPED_UNICODE);
        $courseCount = count($pendingCourses);
        $messageText = "El estudiante finalizó su ciclo académico con {$courseCount} asignatura(s) pendiente(s) (carga no realizada o reprobada).";

        $existing = $DB->get_record('gmk_academic_alerts', [
            'userid'         => $userid,
            'learningplanid' => $learningplanid,
            'type'           => $type,
            'status'         => 'active',
        ]);

        if ($existing) {
            $existing->detail_json      = $detailJson;
            $existing->messagetext      = $messageText;
            $existing->timemodified     = $now;
            $existing->usermodified     = $usermodified;
            try {
                $DB->update_record('gmk_academic_alerts', $existing);
                return (int)$existing->id;
            } catch (\Exception $e) {
                \gmk_log('Failed to refresh academic alert id=' . $existing->id . ': ' . $e->getMessage());
                return 0;
            }
        }

        $record = (object)[
            'userid'           => $userid,
            'learningplanid'   => $learningplanid,
            'type'             => $type,
            'detail_json'      => $detailJson,
            'messagetext'      => $messageText,
            'status'           => 'active',
            'timecreated'      => $now,
            'timeacknowledged' => null,
            'usermodified'     => $usermodified,
            'timemodified'     => $now,
        ];
        try {
            return (int)$DB->insert_record('gmk_academic_alerts', $record);
        } catch (\Exception $e) {
            \gmk_log('Failed to create academic alert for user=' . $userid . ': ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Returns the list of valid target cohorts (periodo_ingreso) for the renewal
     * destination dropdown and the recommended default based on gmk_academic_periods.
     *
     * Strategy:
     *   - Collect every distinct periodo_ingreso that is in use for any student in
     *     this learning plan (so the user always sees a sensible list).
     *   - Suggest the next academic period after `now` from gmk_academic_periods
     *     (status=1, startdate >= now). If there is none active, fall back to the
     *     most recent one. Finally, if no academic period is configured, suggest
     *     the next calendar year.
     *   - Exclude the current cohort from the suggestion.
     *
     * @param int    $learningplanid
     * @param string $current_intake_period  Current cohort, used to exclude it
     *                                        from the suggested default.
     * @return array {available_target_cohorts: [...], suggested_target_cohort: string|null}
     */
    private static function _suggest_next_intake_period($learningplanid, $current_intake_period = '') {
        global $DB;

        // Existing periodo_ingreso values tied to students of this LP.
        $existing = $DB->get_fieldset_sql(
            "SELECT DISTINCT uid.data
             FROM {user_info_data} uid
             JOIN {user_info_field} uif ON uif.id = uid.fieldid AND uif.shortname = 'periodo_ingreso'
             JOIN {local_learning_users} lu ON lu.userid = uid.userid AND lu.learningplanid = :lp_id
             WHERE uid.data IS NOT NULL AND uid.data != ''
             ORDER BY uid.data DESC",
            ['lp_id' => $learningplanid]
        );

        // Academic periods sorted ascending by startdate so the "next" one is
        // the first whose startdate is >= now.
        $now = time();
        $upcoming = $DB->get_records_sql(
            "SELECT id, name, startdate, enddate, status
             FROM {gmk_academic_periods}
             WHERE status = 1 AND startdate >= :now
             ORDER BY startdate ASC",
            ['now' => $now]
        );
        $recent = [];
        if (empty($upcoming)) {
            // Fallback: most recent period regardless of status (institution may
            // not have any upcoming period configured yet).
            $recent = $DB->get_records_sql(
                "SELECT id, name, startdate, enddate, status
                 FROM {gmk_academic_periods}
                 ORDER BY startdate DESC",
                [],
                0,
                1
            );
        }

        $suggested = null;
        if (!empty($upcoming)) {
            $first = reset($upcoming);
            $suggested = $first->name;
        } else if (!empty($recent)) {
            // If the most recent period's startdate is already past, suggest the
            // next calendar year (e.g. 2026-I -> 2027-I).
            $last = reset($recent);
            if (!empty($last->name) && preg_match('/(\d{4})/', $last->name, $m)) {
                $suggested = preg_replace('/\d{4}/', ((int)$m[1] + 1), $last->name, 1);
            }
        }
        if ($suggested === null && !empty($existing)) {
            // Last resort: bump the most recent existing cohorte by one year.
            $top = $existing[0];
            if (preg_match('/(\d{4})/', $top, $m)) {
                $suggested = preg_replace('/\d{4}/', ((int)$m[1] + 1), $top, 1);
            } else {
                $suggested = $top . ' (nuevo)';
            }
        }

        // Build the option list: union of existing cohorts + academic period names
        // (deduped, sorted desc, current cohort excluded so the user does not
        // "promote" students to the same cohorte).
        $options = $existing;
        foreach ($upcoming as $p) {
            $options[] = $p->name;
        }
        foreach ($recent as $p) {
            $options[] = $p->name;
        }
        $options = array_values(array_unique(array_filter($options, fn($v) => $v !== '' && $v !== null)));
        rsort($options, SORT_NATURAL | SORT_FLAG_CASE);

        if ($suggested !== null && $suggested === $current_intake_period) {
            // Never suggest the current cohort as the target.
            $suggested = null;
            // Try the next academic period after the current one.
            foreach ($upcoming as $p) {
                if ($p->name !== $current_intake_period) {
                    $suggested = $p->name;
                    break;
                }
            }
            // Final fallback: derive from existing cohorts.
            if ($suggested === null) {
                foreach ($options as $opt) {
                    if ($opt !== $current_intake_period) {
                        $suggested = $opt;
                        break;
                    }
                }
            }
        }

        // Make sure the suggested value is part of the option list so the
        // <select> can preselect it cleanly.
        if ($suggested !== null && !in_array($suggested, $options, true)) {
            array_unshift($options, $suggested);
        }

        return [
            'available_target_cohorts' => $options,
            'suggested_target_cohort'  => $suggested,
        ];
    }

    /**
     * Updates the periodo_ingreso (user_info_data) for a list of userids.
     * Used during period renewal when students are promoted to the next cuatrimestre.
     *
     * @param int[]  $userids
     * @param string $new_intake_period
     * @return int  Number of users successfully reassigned.
     */
    private static function _bulk_update_intake_period(array $userids, $new_intake_period) {
        global $DB;
        if (empty($userids) || $new_intake_period === '' || $new_intake_period === null) {
            return 0;
        }

        $field = $DB->get_record('user_info_field', ['shortname' => 'periodo_ingreso']);
        if (!$field) {
            return 0;
        }

        $updated = 0;
        foreach ($userids as $userid) {
            $userid = (int)$userid;
            if ($userid <= 0) continue;

            $existing = $DB->get_record('user_info_data', [
                'userid'  => $userid,
                'fieldid' => $field->id,
            ]);
            if ($existing) {
                if ((string)$existing->data === (string)$new_intake_period) {
                    // No-op: already in the target cohort.
                    $updated++;
                    continue;
                }
                $existing->data     = (string)$new_intake_period;
                $existing->datatype = $field->datatype;
                $DB->update_record('user_info_data', $existing);
            } else {
                $new = new \stdClass();
                $new->userid   = $userid;
                $new->fieldid  = $field->id;
                $new->data     = (string)$new_intake_period;
                $new->datatype = $field->datatype;
                $DB->insert_record('user_info_data', $new);
            }
            $updated++;
        }
        return $updated;
    }

    public static function get_period_renewal_preview_parameters() {
        return new external_function_parameters([
            'learningplanid' => new external_value(PARAM_INT, 'ID del plan de aprendizaje'),
            'intake_period'  => new external_value(PARAM_TEXT, 'Cohorte a renovar (vacío=todas)', VALUE_DEFAULT, ''),
            'periodid'       => new external_value(PARAM_INT, 'ID del periodo actual (0=todos)', VALUE_DEFAULT, 0),
            'subperiodid'    => new external_value(PARAM_INT, 'ID del subperiodo actual (0=todos)', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Returns a preview of the period renewal without modifying data.
     *
     * AUTOMATIC RULES (no user choice required):
     *  - Students at FIRST bimestre of any period  -> next bimestre (B1 -> B2)   ALL STUDENTS
     *  - Students at LAST bimestre, NOT last period -> first bimestre of next period
     *        Only ACTIVE students are promoted. INACTIVE students stay (dropout calculation).
     *  - Students at LAST bimestre of LAST period   -> "graduando"
     *        Only ACTIVE students. INACTIVE students stay.
     *        For active graduates, pending courses (excluding internship) are flagged
     *        so the UI can highlight them in red.
     */
    public static function get_period_renewal_preview($learningplanid, $intake_period = '', $periodid = 0, $subperiodid = 0) {
        global $DB;
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/grupomakro_core:manage_student_timeline', $context);

        $intake_period = ($intake_period === '' || $intake_period === null) ? null : $intake_period;
        $periodid      = (int)$periodid;
        $subperiodid   = (int)$subperiodid;

        // 1. Load curriculum
        $periods_rows = $DB->get_records_sql(
            "SELECT lper.id, lper.name FROM {local_learning_periods} lper
             WHERE lper.learningplanid = :lp ORDER BY lper.id ASC",
            ['lp' => $learningplanid]
        );
        $subperiods_rows = $DB->get_records_sql(
            "SELECT sp.id as sp_id, sp.name as sp_name, sp.position as sp_pos, sp.periodid
             FROM {local_learning_subperiods} sp
             JOIN {local_learning_periods} lper ON lper.id = sp.periodid
             WHERE lper.learningplanid = :lp
             ORDER BY sp.periodid ASC, sp.position ASC",
            ['lp' => $learningplanid]
        );

        $curriculum = [];
        foreach ($periods_rows as $p) {
            $curriculum[$p->id] = ['id' => (int)$p->id, 'name' => $p->name, 'subperiods' => []];
        }
        foreach ($subperiods_rows as $sp) {
            $curriculum[$sp->periodid]['subperiods'][] = [
                'sp_id'   => (int)$sp->sp_id,
                'sp_name' => $sp->sp_name,
                'sp_pos'  => (int)$sp->sp_pos,
            ];
        }
        $curriculum = array_values($curriculum);
        $last_period = end($curriculum);
        $last_period_id = $last_period['id'];
        $last_subperiod_id = end($last_period['subperiods'])['sp_id'];

        // 2. Load students
        $students = self::_get_renewal_students(
            $learningplanid,
            $intake_period,
            $periodid > 0 ? $periodid : null,
            $subperiodid > 0 ? $subperiodid : null
        );

        // 3. Index helpers
        $sp_by_id = [];
        foreach ($subperiods_rows as $sp) {
            $sp_by_id[$sp->sp_id] = ['periodid' => (int)$sp->periodid, 'sp_pos' => (int)$sp->sp_pos, 'sp_name' => $sp->sp_name];
        }
        $period_index = [];
        foreach ($curriculum as $idx => $cp) $period_index[$cp['id']] = $idx;

        // 4. Compute destination for each student
        $preview = [
            'to_next_bim'      => [],
            'to_next_cuatri'   => [],
            'to_graduate_ok'   => [],
            'to_graduate_warn' => [],
            'stays_inactive'   => [],
            'skipped'          => [],
            'intake_period'    => $intake_period,
            'period_id'        => $periodid,
            'subperiod_id'     => $subperiodid,
        ];

        foreach ($students as $s) {
            $sname = fullname($s);
            $cpid  = (int)($s->currentperiodid ?? 0);
            $cspid = (int)($s->currentsubperiodid ?? 0);
            $is_active = ((string)$s->status === 'activo');
            $cpid_idx = $cpid > 0 ? ($period_index[$cpid] ?? -1) : -1;

            if ($cpid === 0 || $cspid === 0 || $cpid_idx < 0) {
                $preview['skipped'][] = [
                    'userid' => (int)$s->userid,
                    'name'   => $sname,
                    'reason' => 'Sin periodo o bimestre actual definido',
                ];
                continue;
            }

            $cur_sp = $sp_by_id[$cspid];
            $subs = $curriculum[$cpid_idx]['subperiods'];
            $is_last_sub_of_period = end($subs)['sp_id'] === $cspid;
            $is_last_period = ($cpid === $last_period_id);

            if (!$is_last_sub_of_period) {
                // B1 -> B2 (or any non-last -> next subperiod). All students advance.
                $next_sub = null;
                foreach ($subs as $k => $sp) {
                    if ($sp['sp_id'] === $cspid && isset($subs[$k + 1])) {
                        $next_sub = $subs[$k + 1];
                        break;
                    }
                }
                if ($next_sub) {
                    $preview['to_next_bim'][] = [
                        'userid'             => (int)$s->userid,
                        'name'               => $sname,
                        'status'             => (string)$s->status,
                        'current_subperiod'  => $cur_sp['sp_name'],
                        'next_subperiod'     => $next_sub['sp_name'],
                        'next_subperiod_id'  => $next_sub['sp_id'],
                    ];
                } else {
                    $preview['skipped'][] = [
                        'userid' => (int)$s->userid,
                        'name'   => $sname,
                        'reason' => 'No se encontró bimestre siguiente',
                    ];
                }
            } else {
                // At last bimestre of period. Decide: next cuatrimestre or graduando.
                if (!$is_last_period) {
                    $next_period = $curriculum[$cpid_idx + 1] ?? null;
                    $first_sub = $next_period['subperiods'][0] ?? null;
                    if ($is_active) {
                        $preview['to_next_cuatri'][] = [
                            'userid'            => (int)$s->userid,
                            'name'              => $sname,
                            'status'            => (string)$s->status,
                            'current_period'    => $curriculum[$cpid_idx]['name'],
                            'next_period'       => $next_period['name'],
                            'next_period_id'    => (int)$next_period['id'],
                            'next_subperiod'    => $first_sub ? $first_sub['sp_name'] : '',
                            'next_subperiod_id' => $first_sub ? (int)$first_sub['sp_id'] : 0,
                        ];
                    } else {
                        $preview['stays_inactive'][] = [
                            'userid'    => (int)$s->userid,
                            'name'      => $sname,
                            'period'    => $curriculum[$cpid_idx]['name'],
                            'subperiod' => $cur_sp['sp_name'],
                            'reason'    => 'Inactivo: queda en este periodo para cálculo de deserción',
                        ];
                    }
                } else {
                    // B2 of LAST period -> graduando
                    if ($is_active) {
                        $preview['to_graduate_ok'][] = [
                            'userid' => (int)$s->userid,
                            'name'   => $sname,
                            'period' => $curriculum[$cpid_idx]['name'],
                        ];
                    } else {
                        $preview['stays_inactive'][] = [
                            'userid'    => (int)$s->userid,
                            'name'      => $sname,
                            'period'    => $curriculum[$cpid_idx]['name'],
                            'subperiod' => $cur_sp['sp_name'],
                            'reason'    => 'Inactivo en el último periodo: no se promueve a graduando',
                        ];
                    }
                }
            }
        }

        // 5. For graduates, check pending courses (exclude internship)
        $to_graduate_userids = array_column($preview['to_graduate_ok'], 'userid');
        if (!empty($to_graduate_userids)) {
            $pending_map = self::_get_pending_courses_excluding_internship($to_graduate_userids, $learningplanid);
            $new_ok = [];
            foreach ($preview['to_graduate_ok'] as $g) {
                $pending = $pending_map[$g['userid']] ?? [];
                if (!empty($pending)) {
                    $preview['to_graduate_warn'][] = array_merge($g, ['pending_courses' => $pending]);
                } else {
                    $new_ok[] = $g;
                }
            }
            $preview['to_graduate_ok'] = $new_ok;
        }

        // 6. Summary
        $preview['summary'] = [
            'to_next_bim_count'      => count($preview['to_next_bim']),
            'to_next_cuatri_count'   => count($preview['to_next_cuatri']),
            'to_graduate_ok_count'   => count($preview['to_graduate_ok']),
            'to_graduate_warn_count' => count($preview['to_graduate_warn']),
            'stays_inactive_count'   => count($preview['stays_inactive']),
            'skipped_count'          => count($preview['skipped']),
        ];

        // 7. Target cohort options for the renewal UI.
        //    Only meaningful when there are students that will be promoted to the
        //    next cuatrimestre, but we always return the list so the modal can
        //    preselect a sensible default.
        $targetOptions = self::_suggest_next_intake_period($learningplanid, $intake_period ?? '');
        $preview['available_target_cohorts'] = $targetOptions['available_target_cohorts'];
        $preview['suggested_target_cohort']  = $targetOptions['suggested_target_cohort'];

        return $preview;
    }

    public static function execute_period_renewal_parameters() {
        return new external_function_parameters([
            'learningplanid'      => new external_value(PARAM_INT, 'ID del plan de aprendizaje'),
            'intake_period'       => new external_value(PARAM_TEXT, 'Cohorte', VALUE_DEFAULT, ''),
            'periodid'            => new external_value(PARAM_INT, 'ID periodo filtro', VALUE_DEFAULT, 0),
            'subperiodid'         => new external_value(PARAM_INT, 'ID bimestre filtro', VALUE_DEFAULT, 0),
            'confirm_warnings'    => new external_value(PARAM_BOOL, 'Confirmar advertencia de graduandos con pendientes', VALUE_DEFAULT, false),
            'target_intake_period' => new external_value(PARAM_TEXT, 'Nuevo cohorte destino para los estudiantes promovidos al siguiente cuatrimestre (vacío = mantener cohorte actual)', VALUE_DEFAULT, ''),
            'userids'             => new external_multiple_structure(
                new external_value(PARAM_INT, 'ID usuario'),
                'IDs específicos a renovar. Vacío = todos los del cohorte (legacy).',
                VALUE_DEFAULT,
                []
            ),
        ]);
    }

    /**
     * Executes the period renewal in a single transaction.
     * Same automatic rules as the preview endpoint:
     *  - All students at non-last bimestre -> next bimestre (same period).
     *  - Only ACTIVE students at last bimestre of a non-last period -> first bimestre of next period.
     *    When target_intake_period is provided, those students also get their
     *    periodo_ingreso (user_info_data) updated so the cohort moves forward.
     *  - Only ACTIVE students at last bimestre of LAST period -> "graduando" (null period+subperiod).
     *  - INACTIVE students always stay (dropout calculation).
     */
    public static function execute_period_renewal($learningplanid, $intake_period = '', $periodid = 0, $subperiodid = 0, $confirm_warnings = false, $target_intake_period = '', $userids = []) {
        global $DB, $USER;
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/grupomakro_core:manage_student_timeline', $context);

        // Normalize target cohort.
        $target_intake_period = trim((string)$target_intake_period);
        if ($target_intake_period === '' || $target_intake_period === null) {
            $target_intake_period = '';
        }

        // Get the preview (which already does all the safety checks)
        $preview = self::get_period_renewal_preview($learningplanid, $intake_period, $periodid, $subperiodid);

        // Selective processing: when the UI provides a non-empty userids
        // list, only those students are touched. Empty = legacy "process
        // all in cohort" behavior.
        $selectedSet = [];
        if (!empty($userids)) {
            foreach ((array)$userids as $uid) {
                $uid = (int)$uid;
                if ($uid > 0) {
                    $selectedSet[$uid] = true;
                }
            }
        }
        $hasSelection = !empty($selectedSet);

        // Build a quick filter closure. When no selection was provided
        // the filter is a no-op and the entire cohort is processed.
        $filterBySelection = static function (array $students) use ($selectedSet, $hasSelection): array {
            if (!$hasSelection) {
                return $students;
            }
            $out = [];
            foreach ($students as $s) {
                if (isset($selectedSet[(int)($s['userid'] ?? 0)])) {
                    $out[] = $s;
                }
            }
            return $out;
        };

        $selectedBim       = $filterBySelection($preview['to_next_bim']      ?? []);
        $selectedCuatri    = $filterBySelection($preview['to_next_cuatri']   ?? []);
        $selectedGraduateOk  = $filterBySelection($preview['to_graduate_ok']  ?? []);
        $selectedGraduateWarn = $filterBySelection($preview['to_graduate_warn'] ?? []);

        // If a selection was provided but it matches nothing across all
        // sections, there's nothing to do. Surface a clear message.
        $totalSelected = count($selectedBim) + count($selectedCuatri) + count($selectedGraduateOk) + count($selectedGraduateWarn);
        if ($hasSelection && $totalSelected === 0) {
            return [
                'success'        => false,
                'updated_count'  => 0,
                'failed_count'   => 0,
                'message'        => 'Ninguno de los estudiantes seleccionados aplica a esta renovación (quizá ya fueron procesados).',
                'requires_confirmation' => false,
                'preview'        => $preview,
            ];
        }

        // The periodo_ingreso (cohorte) is the student's IDENTITY and is
        // never modified by the renewal. The $target_intake_period
        // parameter is kept in the signature for backward compatibility
        // with older callers but is intentionally ignored here. Cohort
        // changes are done through the separate "Reclasificar periodo
        // lectivo" WS (bulk_update_students_academic_period or the
        // user_info_data periodo_ingreso update path).
        $target_intake_period = '';

        // Safety: if there are graduates with warnings and user hasn't confirmed, abort
        if ($preview['summary']['to_graduate_warn_count'] > 0 && !$confirm_warnings) {
            return [
                'success'        => false,
                'updated_count'  => 0,
                'message'        => 'Hay ' . $preview['summary']['to_graduate_warn_count'] . ' graduando(s) con asignaturas pendientes. Debe confirmar explícitamente para continuar.',
                'requires_confirmation' => true,
                'preview'        => $preview,
            ];
        }

        $now = time();
        $updated = 0;
        $failed = 0;
        $graduates_warn = [];

        $transaction = $DB->start_delegated_transaction();
        try {
            // 1) Bimestre advances (all students, filtered by selection if any)
            foreach ($selectedBim as $s) {
                $ok = $DB->set_field('local_learning_users', 'currentsubperiodid', $s['next_subperiod_id'],
                    ['userid' => $s['userid'], 'learningplanid' => $learningplanid]);
                if ($ok) $updated++; else $failed++;
            }

            // 2) Cuatrimestre promotion (active only).
            //    NOTE: we explicitly do NOT touch periodo_ingreso here.
            //    The cohort is the student's identity and is preserved.
            foreach ($selectedCuatri as $s) {
                $record = $DB->get_record('local_learning_users',
                    ['userid' => $s['userid'], 'learningplanid' => $learningplanid]);
                if ($record) {
                    $record->currentperiodid = $s['next_period_id'];
                    $record->currentsubperiodid = $s['next_subperiod_id'];
                    $record->timemodified = $now;
                    $record->usermodified = (int)$USER->id;
                    $DB->update_record('local_learning_users', $record);
                    $updated++;
                } else {
                    $failed++;
                }
            }

            // 3a) Clean graduates (no pending courses) -> status = 'egresado'.
            //     currentperiodid / currentsubperiodid are PRESERVED on purpose:
            //     the student must stay anchored to the last period they actually
            //     took, as required by the academic record.
            foreach ($selectedGraduateOk as $g) {
                $record = $DB->get_record('local_learning_users',
                    ['userid' => $g['userid'], 'learningplanid' => $learningplanid]);
                if ($record) {
                    $record->status = 'egresado';
                    // DO NOT touch currentperiodid / currentsubperiodid.
                    $record->timemodified = $now;
                    $record->usermodified = (int)$USER->id;
                    $DB->update_record('local_learning_users', $record);
                    $updated++;
                } else {
                    $failed++;
                }
            }

            // 3b) Graduates with pending courses -> stay 'activo' (period +
            //     subperiod preserved too) and generate a persistent academic
            //     alert so the admin can review the case. The pending courses
            //     may be a missing grade load or a failed subject; the alert
            //     captures both possibilities in detail_json.
            $generated_alerts = [];
            foreach ($selectedGraduateWarn as $g) {
                $record = $DB->get_record('local_learning_users',
                    ['userid' => $g['userid'], 'learningplanid' => $learningplanid]);
                if (!$record) {
                    $failed++;
                    continue;
                }
                // status / currentperiodid / currentsubperiodid left untouched.
                $record->timemodified = $now;
                $record->usermodified = (int)$USER->id;
                $DB->update_record('local_learning_users', $record);

                $pendingCourses = $g['pending_courses'] ?? [];
                $alertId = self::_create_or_update_academic_alert(
                    (int)$g['userid'],
                    (int)$learningplanid,
                    'finished_cycle_with_pending',
                    $pendingCourses,
                    $now,
                    (int)$USER->id
                );

                $graduates_warn[] = [
                    'userid'          => (int)$g['userid'],
                    'name'            => $g['name'],
                    'pending_courses' => $pendingCourses,
                ];
                $generated_alerts[] = [
                    'userid'          => (int)$g['userid'],
                    'name'            => $g['name'],
                    'alert_id'        => (int)$alertId,
                    'pending_courses' => $pendingCourses,
                ];
                $updated++;
            }

            $transaction->allow_commit();
        } catch (\Exception $e) {
            $transaction->rollback($e);
            return [
                'success'        => false,
                'updated_count'  => 0,
                'message'        => 'Error durante la renovación: ' . $e->getMessage(),
                'requires_confirmation' => false,
                'preview'        => $preview,
            ];
        }

        $cohort_message = '';
        // No cohort changes performed. The cohorte (periodo_ingreso) is
        // identity and is preserved by design.

        return [
            'success'        => $updated > 0,
            'updated_count'  => $updated,
            'failed_count'   => $failed,
            'message'        => "Renovación completada: {$updated} estudiante(s) actualizado(s)"
                . ($failed > 0 ? " ({$failed} fallaron)" : '')
                . " (cohorte no modificado)",
            'requires_confirmation' => false,
            'preview'        => $preview,
            'graduates_warn' => $graduates_warn,
            'generated_alerts' => $generated_alerts ?? [],
        ];
    }

    public static function execute_period_renewal_returns() {
        // Re-uses the preview's return for the 'preview' field
        $bim_student = new external_single_structure([
            'userid'             => new external_value(PARAM_INT, 'ID'),
            'name'               => new external_value(PARAM_TEXT, 'Nombre'),
            'status'             => new external_value(PARAM_TEXT, 'Estado actual', VALUE_OPTIONAL),
            'current_subperiod'  => new external_value(PARAM_TEXT, 'Bimestre actual', VALUE_OPTIONAL),
            'next_subperiod'     => new external_value(PARAM_TEXT, 'Bimestre destino', VALUE_OPTIONAL),
            'next_subperiod_id'  => new external_value(PARAM_INT, 'ID bimestre destino', VALUE_OPTIONAL),
        ]);
        $cuatri_student = new external_single_structure([
            'userid'            => new external_value(PARAM_INT, 'ID'),
            'name'              => new external_value(PARAM_TEXT, 'Nombre'),
            'status'            => new external_value(PARAM_TEXT, 'Estado actual', VALUE_OPTIONAL),
            'current_period'    => new external_value(PARAM_TEXT, 'Periodo actual', VALUE_OPTIONAL),
            'next_period'       => new external_value(PARAM_TEXT, 'Periodo destino', VALUE_OPTIONAL),
            'next_period_id'    => new external_value(PARAM_INT, 'ID periodo destino', VALUE_OPTIONAL),
            'next_subperiod'    => new external_value(PARAM_TEXT, 'Bimestre destino', VALUE_OPTIONAL),
            'next_subperiod_id' => new external_value(PARAM_INT, 'ID bimestre destino', VALUE_OPTIONAL),
        ]);
        $graduate_warn = new external_single_structure([
            'userid' => new external_value(PARAM_INT, 'ID'),
            'name'   => new external_value(PARAM_TEXT, 'Nombre'),
            'period' => new external_value(PARAM_TEXT, 'Periodo', VALUE_OPTIONAL),
            'pending_courses' => new external_multiple_structure(
                new external_single_structure([
                    'name'     => new external_value(PARAM_TEXT, 'Nombre del curso'),
                    'periodid' => new external_value(PARAM_INT, 'ID periodo del curso'),
                    'status'   => new external_value(PARAM_INT, 'Estado'),
                    'grade'    => new external_value(PARAM_FLOAT, 'Calificación'),
                ])
            ),
        ]);
        $stays = new external_single_structure([
            'userid'    => new external_value(PARAM_INT, 'ID'),
            'name'      => new external_value(PARAM_TEXT, 'Nombre'),
            'period'    => new external_value(PARAM_TEXT, 'Periodo', VALUE_OPTIONAL),
            'subperiod' => new external_value(PARAM_TEXT, 'Bimestre', VALUE_OPTIONAL),
            'reason'    => new external_value(PARAM_TEXT, 'Razón'),
        ]);
        $skipped = new external_single_structure([
            'userid' => new external_value(PARAM_INT, 'ID'),
            'name'   => new external_value(PARAM_TEXT, 'Nombre'),
            'reason' => new external_value(PARAM_TEXT, 'Razón'),
        ]);
        $preview_struct = new external_single_structure([
            'to_next_bim'         => new external_multiple_structure($bim_student, ''),
            'to_next_cuatri'      => new external_multiple_structure($cuatri_student, ''),
            'to_graduate_ok'      => new external_multiple_structure(
                new external_single_structure([
                    'userid' => new external_value(PARAM_INT, ''),
                    'name'   => new external_value(PARAM_TEXT, ''),
                    'period' => new external_value(PARAM_TEXT, '', VALUE_OPTIONAL),
                ])
            ),
            'to_graduate_warn'    => new external_multiple_structure($graduate_warn, ''),
            'stays_inactive'      => new external_multiple_structure($stays, ''),
            'skipped'             => new external_multiple_structure($skipped, ''),
            'summary'             => new external_single_structure([
                'to_next_bim_count'      => new external_value(PARAM_INT, ''),
                'to_next_cuatri_count'   => new external_value(PARAM_INT, ''),
                'to_graduate_ok_count'   => new external_value(PARAM_INT, ''),
                'to_graduate_warn_count' => new external_value(PARAM_INT, ''),
                'stays_inactive_count'   => new external_value(PARAM_INT, ''),
                'skipped_count'          => new external_value(PARAM_INT, ''),
            ]),
            'intake_period'       => new external_value(PARAM_TEXT, ''),
            'period_id'           => new external_value(PARAM_INT, ''),
            'subperiod_id'        => new external_value(PARAM_INT, ''),
        ]);
        $grad_warn_struct = new external_single_structure([
            'userid' => new external_value(PARAM_INT, ''),
            'name'   => new external_value(PARAM_TEXT, ''),
            'pending_courses' => new external_multiple_structure(
                new external_single_structure([
                    'name'     => new external_value(PARAM_TEXT, ''),
                    'periodid' => new external_value(PARAM_INT, ''),
                    'status'   => new external_value(PARAM_INT, ''),
                    'grade'    => new external_value(PARAM_FLOAT, ''),
                ])
            ),
        ]);
        $generated_alerts_struct = new external_single_structure([
            'userid' => new external_value(PARAM_INT, ''),
            'name'   => new external_value(PARAM_TEXT, ''),
            'alert_id' => new external_value(PARAM_INT, 'ID de la alerta en gmk_academic_alerts'),
            'pending_courses' => new external_multiple_structure(
                new external_single_structure([
                    'name'     => new external_value(PARAM_TEXT, ''),
                    'periodid' => new external_value(PARAM_INT, ''),
                    'status'   => new external_value(PARAM_INT, ''),
                    'grade'    => new external_value(PARAM_FLOAT, ''),
                ])
            ),
        ]);
        return new external_single_structure([
            'success'        => new external_value(PARAM_BOOL, ''),
            'updated_count'  => new external_value(PARAM_INT, ''),
            'failed_count'   => new external_value(PARAM_INT, ''),
            'message'        => new external_value(PARAM_TEXT, ''),
            'requires_confirmation' => new external_value(PARAM_BOOL, ''),
            'preview'        => $preview_struct,
            'graduates_warn' => new external_multiple_structure($grad_warn_struct, 'Graduandos con pendientes'),
            'generated_alerts' => new external_multiple_structure($generated_alerts_struct, 'Alertas académicas persistentes generadas en esta corrida (estudiantes que finalizaron ciclo con pendientes)'),
        ]);
    }

    public static function get_period_renewal_preview_returns() {
        $bim_student = new external_single_structure([
            'userid'             => new external_value(PARAM_INT, 'ID'),
            'name'               => new external_value(PARAM_TEXT, 'Nombre'),
            'status'             => new external_value(PARAM_TEXT, 'Estado actual', VALUE_OPTIONAL),
            'current_subperiod'  => new external_value(PARAM_TEXT, 'Bimestre actual', VALUE_OPTIONAL),
            'next_subperiod'     => new external_value(PARAM_TEXT, 'Bimestre destino', VALUE_OPTIONAL),
            'next_subperiod_id'  => new external_value(PARAM_INT, 'ID bimestre destino', VALUE_OPTIONAL),
        ]);

        $cuatri_student = new external_single_structure([
            'userid'            => new external_value(PARAM_INT, 'ID'),
            'name'              => new external_value(PARAM_TEXT, 'Nombre'),
            'status'            => new external_value(PARAM_TEXT, 'Estado actual', VALUE_OPTIONAL),
            'current_period'    => new external_value(PARAM_TEXT, 'Periodo actual', VALUE_OPTIONAL),
            'next_period'       => new external_value(PARAM_TEXT, 'Periodo destino', VALUE_OPTIONAL),
            'next_period_id'    => new external_value(PARAM_INT, 'ID periodo destino', VALUE_OPTIONAL),
            'next_subperiod'    => new external_value(PARAM_TEXT, 'Bimestre destino', VALUE_OPTIONAL),
            'next_subperiod_id' => new external_value(PARAM_INT, 'ID bimestre destino', VALUE_OPTIONAL),
        ]);

        $graduate_warn = new external_single_structure([
            'userid' => new external_value(PARAM_INT, 'ID'),
            'name'   => new external_value(PARAM_TEXT, 'Nombre'),
            'period' => new external_value(PARAM_TEXT, 'Periodo', VALUE_OPTIONAL),
            'pending_courses' => new external_multiple_structure(
                new external_single_structure([
                    'name'     => new external_value(PARAM_TEXT, 'Nombre del curso'),
                    'periodid' => new external_value(PARAM_INT, 'ID periodo del curso'),
                    'status'   => new external_value(PARAM_INT, 'Estado'),
                    'grade'    => new external_value(PARAM_FLOAT, 'Calificación'),
                ])
            ),
        ]);

        $stays = new external_single_structure([
            'userid'    => new external_value(PARAM_INT, 'ID'),
            'name'      => new external_value(PARAM_TEXT, 'Nombre'),
            'period'    => new external_value(PARAM_TEXT, 'Periodo', VALUE_OPTIONAL),
            'subperiod' => new external_value(PARAM_TEXT, 'Bimestre', VALUE_OPTIONAL),
            'reason'    => new external_value(PARAM_TEXT, 'Razón'),
        ]);

        $skipped = new external_single_structure([
            'userid' => new external_value(PARAM_INT, 'ID'),
            'name'   => new external_value(PARAM_TEXT, 'Nombre'),
            'reason' => new external_value(PARAM_TEXT, 'Razón'),
        ]);

        return new external_single_structure([
            'to_next_bim'         => new external_multiple_structure($bim_student, 'Pasarán al siguiente bimestre'),
            'to_next_cuatri'      => new external_multiple_structure($cuatri_student, 'Pasarán al siguiente cuatrimestre'),
            'to_graduate_ok'      => new external_multiple_structure(
                new external_single_structure([
                    'userid' => new external_value(PARAM_INT, 'ID'),
                    'name'   => new external_value(PARAM_TEXT, 'Nombre'),
                    'period' => new external_value(PARAM_TEXT, 'Periodo', VALUE_OPTIONAL),
                ])
            ),
            'to_graduate_warn'    => new external_multiple_structure($graduate_warn, 'Graduarán con asignaturas pendientes (resaltado en rojo)'),
            'stays_inactive'      => new external_multiple_structure($stays, 'Inactivos que permanecen en su periodo'),
            'skipped'             => new external_multiple_structure($skipped, 'Estudiantes omitidos'),
            'summary'             => new external_single_structure([
                'to_next_bim_count'      => new external_value(PARAM_INT, ''),
                'to_next_cuatri_count'   => new external_value(PARAM_INT, ''),
                'to_graduate_ok_count'   => new external_value(PARAM_INT, ''),
                'to_graduate_warn_count' => new external_value(PARAM_INT, ''),
                'stays_inactive_count'   => new external_value(PARAM_INT, ''),
                'skipped_count'          => new external_value(PARAM_INT, ''),
            ]),
            'intake_period'       => new external_value(PARAM_TEXT, 'Cohorte'),
            'period_id'           => new external_value(PARAM_INT, 'ID periodo filtro'),
            'subperiod_id'        => new external_value(PARAM_INT, 'ID bimestre filtro'),
            'available_target_cohorts' => new external_multiple_structure(
                new external_value(PARAM_TEXT, 'Cohorte destino disponible'),
                'Cohortes disponibles como destino para los estudiantes promovidos al siguiente cuatrimestre'
            ),
            'suggested_target_cohort'  => new external_value(
                PARAM_TEXT,
                'Cohorte destino sugerido por defecto (calculado desde gmk_academic_periods)',
                VALUE_OPTIONAL
            ),
        ]);
    }

    // --- Get Students By Academic Period (for bulk academic-period reclassification) ---

    public static function get_students_by_academic_period_parameters() {
        return new external_function_parameters([
            'learningplanid'  => new external_value(PARAM_INT, 'ID del plan de aprendizaje'),
            'intake_period'    => new external_value(PARAM_TEXT, 'Periodo de ingreso (cohorte) para filtrar', VALUE_DEFAULT, ''),
            'only_active'      => new external_value(PARAM_BOOL, 'Solo estudiantes activos', VALUE_DEFAULT, true),
        ]);
    }

    /**
     * Returns students in a learning plan filtered by intake period
     * (cohorte), grouped by their current academic period
     * (periodo lectivo). Each student includes their academicperiodid
     * + academicperiodname so the modal can show
     * "Periodo lectivo: 2025-II" next to each row.
     *
     * Designed for the "Reclasificar periodo lectivo" modal: user clicks
     * a cohort on the timeline, modal opens scoped to that cohort,
     * user sees students grouped by their current periodo lectivo,
     * picks individuals, and bulk-reassigns them to a different
     * academic period from the dropdown.
     *
     * @param int    $learningplanid
     * @param string $intake_period  Optional cohort filter. When empty,
     *                               returns all students in the plan.
     * @param bool   $only_active    When true, excludes students whose
     *                               local learning user.status is not
     *                               'activo'.
     * @return array
     */
    public static function get_students_by_academic_period($learningplanid, $intake_period = '', $only_active = true) {
        global $DB;
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/grupomakro_core:view_student_timeline', $context);

        // Active status filter. The DB stores lowercase Spanish values
        // (activo, suspendido, retirado, egresado). We keep the same
        // string we read into the student record so the modal's
        // getStatusClass/getStatusLabel can pick it up.
        $statusFilter = '';
        $cohortFilter = '';
        $params = ['lp_id' => $learningplanid];
        if ($only_active) {
            $statusFilter = " AND LOWER(lu.status) = 'activo' ";
        }
        if (!empty($intake_period)) {
            // Filter on the periodo_ingreso user_info_field, same as
            // the intake-period-based counterpart.
            $cohortFilter = " AND uid_periodo.data = :intake_period ";
            $params['intake_period'] = $intake_period;
        }

        $sql_students = "SELECT u.id as userid, u.username, u.firstname, u.lastname, u.email,
                                lu.status, lu.academicperiodid, lu.currentperiodid, lu.currentsubperiodid,
                                uid_periodo.data as intake_period,
                                p.data as phone,
                                ap.name as academicperiodname
                         FROM {local_learning_users} lu
                         JOIN {user} u ON u.id = lu.userid
                         LEFT JOIN {user_info_data} uid_periodo
                                ON uid_periodo.userid = lu.userid
                         LEFT JOIN {user_info_field} uif_periodo
                                ON uif_periodo.id = uid_periodo.fieldid
                                AND uif_periodo.shortname = 'periodo_ingreso'
                         LEFT JOIN {user_info_data} p
                                ON p.userid = u.id
                         LEFT JOIN {user_info_field} pf
                                ON pf.id = p.fieldid AND pf.shortname = 'phone'
                         LEFT JOIN {gmk_academic_periods} ap
                                ON ap.id = lu.academicperiodid
                         WHERE lu.learningplanid = :lp_id
                           $statusFilter
                           $cohortFilter
                         ORDER BY u.lastname, u.firstname";

        $rows = $DB->get_records_sql($sql_students, $params);

        // Group by current academic period. Students with NULL
        // academicperiodid go into a "Sin periodo lectivo" bucket.
        $groups_map = [];
        $unassigned = [];

        foreach ($rows as $s) {
            $apid = (int)($s->academicperiodid ?? 0);
            $apname = $s->academicperiodname ?: 'Sin periodo lectivo';

            $item = [
                'userid'             => (int)$s->userid,
                'username'           => $s->username ?? '',
                'firstname'          => $s->firstname,
                'lastname'           => $s->lastname,
                'fullname'           => fullname($s),
                'email'              => $s->email ?? '',
                'phone'              => $s->phone ?? '',
                'status'             => $s->status,
                'intake_period'      => $s->intake_period ?? '',
                'currentperiodid'    => (int)($s->currentperiodid ?? 0),
                'currentsubperiodid' => (int)($s->currentsubperiodid ?? 0),
                'academicperiodid'   => $apid,
                'academicperiodname' => $apname,
            ];

            if ($apid > 0) {
                if (!isset($groups_map[$apid])) {
                    $groups_map[$apid] = [
                        'period_id'         => $apid,
                        'period_name'       => $apname,
                        'period_status'     => 1, // filled below
                        'students'          => [],
                    ];
                }
                $groups_map[$apid]['students'][] = $item;
            } else {
                $unassigned[] = $item;
            }
        }

        if (!empty($unassigned)) {
            $groups_map[0] = [
                'period_id'     => 0,
                'period_name'   => 'Sin periodo lectivo',
                'period_status' => 0,
                'students'      => $unassigned,
            ];
        }

        // Fill period_status (active/inactive) from gmk_academic_periods
        // for the groups that came from real ap records.
        if (!empty($groups_map)) {
            $apids = array_filter(array_keys($groups_map), fn($k) => $k > 0);
            if (!empty($apids)) {
                list($insql, $inparams) = $DB->get_in_or_equal($apids, SQL_PARAMS_NAMED, 'apid');
                $aprecs = $DB->get_records_sql(
                    "SELECT id, status FROM {gmk_academic_periods} WHERE id $insql",
                    $inparams
                );
                foreach ($aprecs as $ap) {
                    if (isset($groups_map[(int)$ap->id])) {
                        $groups_map[(int)$ap->id]['period_status'] = (int)$ap->status;
                    }
                }
            }
        }

        // Sort by period id desc (most recent first). The "Sin periodo
        // lectivo" bucket stays at the bottom.
        $groups = array_values($groups_map);
        usort($groups, function ($a, $b) {
            if ($a['period_id'] === 0) return 1;
            if ($b['period_id'] === 0) return -1;
            return $b['period_id'] - $a['period_id'];
        });

        // Available academic periods for the destination dropdown,
        // sorted newest first. Inactive periods are included so admins
        // can still see/reassign to them, but marked with status=0.
        $ap_records = $DB->get_records('gmk_academic_periods', null, 'name DESC', 'id, name, status');
        $available_periods = array_values(array_map(
            fn($ap) => [
                'id'     => (int)$ap->id,
                'name'   => $ap->name,
                'status' => (int)$ap->status,
            ],
            $ap_records
        ));

        return [
            'groups'             => $groups,
            'available_periods' => $available_periods,
            'total'              => count($rows),
        ];
    }

    public static function get_students_by_academic_period_returns() {
        $student_struct = new external_single_structure([
            'userid'             => new external_value(PARAM_INT, 'ID usuario'),
            'username'           => new external_value(PARAM_TEXT, 'Identificación'),
            'firstname'          => new external_value(PARAM_TEXT, 'Nombre'),
            'lastname'           => new external_value(PARAM_TEXT, 'Apellido'),
            'fullname'           => new external_value(PARAM_TEXT, 'Nombre completo'),
            'email'              => new external_value(PARAM_TEXT, 'Email'),
            'phone'              => new external_value(PARAM_TEXT, 'Teléfono'),
            'status'             => new external_value(PARAM_TEXT, 'Estado'),
            'intake_period'      => new external_value(PARAM_TEXT, 'Periodo de ingreso'),
            'currentperiodid'    => new external_value(PARAM_INT, 'ID periodo actual'),
            'currentsubperiodid' => new external_value(PARAM_INT, 'ID subperiodo actual'),
            'academicperiodid'   => new external_value(PARAM_INT, 'ID periodo lectivo actual'),
            'academicperiodname' => new external_value(PARAM_TEXT, 'Nombre periodo lectivo actual'),
        ]);

        $group_struct = new external_single_structure([
            'period_id'     => new external_value(PARAM_INT, 'ID periodo lectivo'),
            'period_name'   => new external_value(PARAM_TEXT, 'Nombre periodo lectivo'),
            'period_status' => new external_value(PARAM_INT, 'Status del periodo lectivo (1=activo)'),
            'students'      => new external_multiple_structure($student_struct, 'Estudiantes del grupo'),
        ]);

        $available_struct = new external_single_structure([
            'id'     => new external_value(PARAM_INT, 'ID periodo lectivo destino'),
            'name'   => new external_value(PARAM_TEXT, 'Nombre'),
            'status' => new external_value(PARAM_INT, '1=activo, 0=cerrado'),
        ]);

        return new external_single_structure([
            'groups'             => new external_multiple_structure($group_struct, 'Grupos por periodo lectivo actual'),
            'available_periods'  => new external_multiple_structure($available_struct, 'Periodos lectivos disponibles como destino'),
            'total'              => new external_value(PARAM_INT, 'Total de estudiantes'),
        ]);
    }

    // --- Bulk Update Students Academic Period ---

    public static function bulk_update_students_academic_period_parameters() {
        return new external_function_parameters([
            'userids'                  => new external_multiple_structure(
                new external_value(PARAM_INT, 'ID de usuario'),
                'IDs de los estudiantes a reasignar'
            ),
            'new_academic_periodid'   => new external_value(PARAM_INT, 'ID del nuevo periodo lectivo'),
        ]);
    }

    /**
     * Bulk-reassigns the academic period (periodo lectivo) of multiple
     * students at once. Updates local_learning_users.academicperiodid
     * for each user. Does NOT touch currentperiodid / currentsubperiodid
     * (cuatrimestre/bimestre stay the same — that's the whole point of
     * the academic period reclassification).
     *
     * @param array $userids
     * @param int   $new_academic_periodid
     * @return array success + counts
     */
    public static function bulk_update_students_academic_period($userids, $new_academic_periodid) {
        global $DB, $USER;
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/grupomakro_core:manage_student_timeline', $context);

        $parameters = self::validate_parameters(
            self::bulk_update_students_academic_period_parameters(),
            ['userids' => $userids, 'new_academic_periodid' => $new_academic_periodid]
        );

        if (empty($parameters['userids'])) {
            return [
                'success'        => false,
                'updated_count'  => 0,
                'failed_count'   => 0,
                'failed_userids' => [],
                'message'        => 'No se proporcionaron estudiantes para reasignar',
                'new_period_name'=> '',
            ];
        }

        // Verify the target academic period exists.
        $newap = $DB->get_record('gmk_academic_periods', ['id' => (int)$parameters['new_academic_periodid']], '*', MUST_EXIST);
        $now = time();
        $updated = 0;
        $failed = [];

        list($insql, $inparams) = $DB->get_in_or_equal($parameters['userids'], SQL_PARAMS_NAMED, 'uid');
        try {
            $DB->execute(
                "UPDATE {local_learning_users}
                    SET academicperiodid = :apid,
                        timemodified     = :now,
                        usermodified     = :userid
                  WHERE userid $insql",
                array_merge($inparams, [
                    'apid'   => (int)$newap->id,
                    'now'    => $now,
                    'userid' => (int)$USER->id,
                ])
            );
            $updated = $DB->count_records_sql(
                "SELECT COUNT(*) FROM {local_learning_users} WHERE academicperiodid = :apid",
                ['apid' => (int)$newap->id]
            );
            // Approximate: $updated reflects the total rows now at that period,
            // not just the ones we touched. For per-student failures we do
            // a fallback verification below.
        } catch (\Exception $e) {
            throw new \moodle_exception('Error al actualizar periodo lectivo: ' . $e->getMessage());
        }

        // Verify each userid was actually updated; flag missing ones.
        list($insql2, $inparams2) = $DB->get_in_or_equal($parameters['userids'], SQL_PARAMS_NAMED, 'uid');
        $rows = $DB->get_records_sql(
            "SELECT userid FROM {local_learning_users}
              WHERE academicperiodid = :apid AND userid $insql2",
            array_merge(['apid' => (int)$newap->id], $inparams2)
        );
        $success_ids = array_map('intval', array_keys($rows));
        $failed = array_values(array_diff(
            array_map('intval', $parameters['userids']),
            $success_ids
        ));
        $updated = count($success_ids);

        return [
            'success'        => $updated > 0,
            'updated_count'  => $updated,
            'failed_count'   => count($failed),
            'failed_userids' => $failed,
            'message'        => "{$updated} estudiante(s) reasignado(s) a periodo lectivo «{$newap->name}»"
                . (count($failed) > 0 ? ' (' . count($failed) . ' fallaron)' : ''),
            'new_period_name'=> $newap->name,
        ];
    }

    public static function bulk_update_students_academic_period_returns() {
        return new external_single_structure([
            'success'         => new external_value(PARAM_BOOL, 'true si al menos uno se actualizó'),
            'updated_count'   => new external_value(PARAM_INT, 'Cuántos se actualizaron'),
            'failed_count'    => new external_value(PARAM_INT, 'Cuántos fallaron'),
            'failed_userids'  => new external_multiple_structure(
                new external_value(PARAM_INT, 'IDs que fallaron'),
                'IDs que no se pudieron actualizar'
            ),
            'message'         => new external_value(PARAM_TEXT, 'Mensaje resumen'),
            'new_period_name' => new external_value(PARAM_TEXT, 'Nombre del periodo lectivo destino'),
        ]);
    }

    // ==================================================================
    // MALLA POR GRUPO (gmk_group_curriculum)
    //
    // Declara explicitamente que asignaturas ve cada cohorte en cada nivel.
    // Sustituye a deducirlo con una formula: esa formula esta implementada tres
    // veces (planning_manager::get_natural_period_index, su copia en JS y la
    // simulacion de oleada de la matriz) y las tres se han desincronizado.
    //
    // El grupo es DERIVADO: la tupla (learningplanid, intake_period, jornada).
    // jornada = '' significa "todas las jornadas de esa cohorte".
    // ==================================================================

    /**
     * Normaliza la jornada a la forma canonica que se guarda en la malla.
     *
     * El campo de perfil gmkjourney admite Diurna/Nocturna/Sabatina/Dominical, pero
     * en Odoo se ha visto llegar 'Sabatino' y variaciones de caja. Cualquier valor
     * no reconocido se guarda como cadena vacia = "aplica a todas".
     *
     * @param string|null $jornada
     * @return string
     */
    private static function normalize_jornada($jornada) {
        $j = trim((string)$jornada);
        if ($j === '' || strcasecmp($j, 'ALL') === 0 || strcasecmp($j, 'TODAS') === 0) {
            return '';
        }
        foreach (['Diurna', 'Nocturna', 'Sabatina', 'Dominical'] as $valid) {
            if (strcasecmp($j, $valid) === 0) {
                return $valid;
            }
        }
        // 'Sabatino' y demas variantes caen aqui: se normalizan por prefijo.
        foreach (['Diurna', 'Nocturna', 'Sabatina', 'Dominical'] as $valid) {
            if (stripos($j, substr($valid, 0, 5)) === 0) {
                return $valid;
            }
        }
        return '';
    }

    /**
     * Lee la malla declarada de un grupo, agrupada por nivel del plan.
     *
     * Devuelve tambien las asignaturas del plan que ese grupo tiene EXCLUIDAS
     * (source=2), porque la UI necesita poder volver a activarlas.
     *
     * @param int $learningplanid
     * @param string $intake_period
     * @param string $jornada
     * @return array
     */
    public static function get_group_curriculum($learningplanid, $intake_period, $jornada = '') {
        global $DB;
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/grupomakro_core:view_student_timeline', $context);

        $jornada = self::normalize_jornada($jornada);

        // Una sola consulta con los joins necesarios: la malla completa de una carrera
        // puede rondar el centenar de filas y no justifica un query por asignatura
        // (el error de get_courses_with_projections, que hace 2-3 por curso en un loop).
        $sql = "SELECT gc.id, gc.periodid, gc.subperiodid, gc.courseid, gc.academicperiodid,
                       gc.source, gc.status, gc.notes,
                       c.fullname AS coursename, c.shortname AS courseshortname,
                       lp.name AS levelname,
                       ap.name AS academicperiodname
                  FROM {gmk_group_curriculum} gc
                  JOIN {course} c ON c.id = gc.courseid
             LEFT JOIN {local_learning_periods} lp ON lp.id = gc.periodid
             LEFT JOIN {gmk_academic_periods} ap ON ap.id = gc.academicperiodid
                 WHERE gc.learningplanid = :lpid
                   AND gc.intake_period = :intake
                   AND gc.jornada = :jornada
              ORDER BY gc.periodid, c.fullname";

        $params = ['lpid' => $learningplanid, 'intake' => $intake_period, 'jornada' => $jornada];

        $levels = [];
        $total = 0;
        $excluded = 0;
        $rs = $DB->get_recordset_sql($sql, $params);
        foreach ($rs as $r) {
            $pid = (int)$r->periodid;
            if (!isset($levels[$pid])) {
                $levels[$pid] = [
                    'periodid'   => $pid,
                    'level_name' => $r->levelname !== null ? $r->levelname : "Nivel {$pid}",
                    'courses'    => [],
                ];
            }
            $levels[$pid]['courses'][] = [
                'id'                 => (int)$r->id,
                'courseid'           => (int)$r->courseid,
                'coursename'         => $r->coursename,
                'courseshortname'    => (string)$r->courseshortname,
                'subperiodid'        => $r->subperiodid !== null ? (int)$r->subperiodid : 0,
                'academicperiodid'   => $r->academicperiodid !== null ? (int)$r->academicperiodid : 0,
                'academicperiodname' => (string)($r->academicperiodname ?? ''),
                'source'             => (int)$r->source,
                'status'             => (int)$r->status,
                'credits'            => (int)credit_resolver::resolve((int)$learningplanid, (int)$r->courseid),
                'notes'              => (string)($r->notes ?? ''),
            ];
            $total++;
            if ((int)$r->source === 2) {
                $excluded++;
            }
        }
        $rs->close();

        return [
            'learningplanid' => (int)$learningplanid,
            'intake_period'  => $intake_period,
            'jornada'        => $jornada,
            'seeded'         => $total > 0,
            'total_courses'  => $total,
            'excluded_count' => $excluded,
            'levels'         => array_values($levels),
        ];
    }

    public static function get_group_curriculum_parameters() {
        return new external_function_parameters([
            'learningplanid' => new external_value(PARAM_INT, 'ID del plan de aprendizaje (carrera)'),
            'intake_period'  => new external_value(PARAM_TEXT, 'Cohorte (periodo_ingreso), p.ej. 2026-V'),
            'jornada'        => new external_value(PARAM_TEXT, 'Jornada; vacio = todas', false, ''),
        ]);
    }

    public static function get_group_curriculum_returns() {
        return new external_single_structure([
            'learningplanid' => new external_value(PARAM_INT, 'Plan'),
            'intake_period'  => new external_value(PARAM_TEXT, 'Cohorte'),
            'jornada'        => new external_value(PARAM_TEXT, 'Jornada normalizada'),
            'seeded'         => new external_value(PARAM_BOOL, 'true si el grupo ya tiene malla declarada'),
            'total_courses'  => new external_value(PARAM_INT, 'Total de filas'),
            'excluded_count' => new external_value(PARAM_INT, 'Cuantas estan excluidas (source=2)'),
            'levels'         => new external_multiple_structure(
                new external_single_structure([
                    'periodid'   => new external_value(PARAM_INT, 'Nivel del plan'),
                    'level_name' => new external_value(PARAM_TEXT, 'Nombre del nivel'),
                    'courses'    => new external_multiple_structure(
                        new external_single_structure([
                            'id'                 => new external_value(PARAM_INT, 'ID de la fila de malla'),
                            'courseid'           => new external_value(PARAM_INT, 'Curso'),
                            'coursename'         => new external_value(PARAM_TEXT, 'Nombre'),
                            'courseshortname'    => new external_value(PARAM_TEXT, 'Nombre corto'),
                            'subperiodid'        => new external_value(PARAM_INT, 'Bimestre (0 si no aplica)'),
                            'academicperiodid'   => new external_value(PARAM_INT, 'Periodo lectivo (0 si sin ubicar)'),
                            'academicperiodname' => new external_value(PARAM_TEXT, 'Nombre del periodo lectivo'),
                            'source'             => new external_value(PARAM_INT, '0=plan, 1=anadida, 2=excluida'),
                            'status'             => new external_value(PARAM_INT, '0=planificada, 1=confirmada, 2=cancelada'),
                            'credits'            => new external_value(PARAM_INT, 'Creditos resueltos'),
                            'notes'              => new external_value(PARAM_TEXT, 'Notas'),
                        ])
                    ),
                ])
            ),
        ]);
    }

    /**
     * Siembra la malla de un grupo copiando las asignaturas OBLIGATORIAS del plan.
     *
     * Es idempotente: no pisa ninguna fila existente, de modo que se puede volver a
     * llamar tras anadir asignaturas al plan sin perder los ajustes del grupo
     * (incluidas las exclusiones source=2).
     *
     * Solo siembra obligatorias. Las optativas del plan se matriculan hoy en bloque a
     * todo el mundo (libs/userlib.php:232-234), asi que meterlas por defecto en la
     * malla de todos los grupos falsearia la demanda; se anaden a mano si hacen falta.
     *
     * @param int $learningplanid
     * @param string $intake_period
     * @param string $jornada
     * @return array
     */
    public static function seed_group_curriculum($learningplanid, $intake_period, $jornada = '') {
        global $DB, $USER;
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/grupomakro_core:manage_student_timeline', $context);

        $jornada = self::normalize_jornada($jornada);
        $now = time();

        // Asignaturas obligatorias del plan que apuntan a un nivel real.
        $planrows = $DB->get_records_select(
            'local_learning_courses',
            'learningplanid = :lpid AND isrequired = 1 AND periodid IS NOT NULL AND periodid > 0',
            ['lpid' => $learningplanid],
            'periodid, position',
            'id, courseid, periodid, subperiodid'
        );

        // Lo ya declarado, para no pisarlo.
        $existing = [];
        $rs = $DB->get_recordset('gmk_group_curriculum',
            ['learningplanid' => $learningplanid, 'intake_period' => $intake_period, 'jornada' => $jornada],
            '', 'id, periodid, courseid');
        foreach ($rs as $e) {
            $existing[$e->periodid . '|' . $e->courseid] = true;
        }
        $rs->close();

        $inserted = 0;
        $skipped = 0;
        $records = [];
        foreach ($planrows as $p) {
            $key = ((int)$p->periodid) . '|' . ((int)$p->courseid);
            if (isset($existing[$key])) {
                $skipped++;
                continue;
            }
            $rec = new \stdClass();
            $rec->learningplanid   = (int)$learningplanid;
            $rec->intake_period    = $intake_period;
            $rec->jornada          = $jornada;
            $rec->periodid         = (int)$p->periodid;
            $rec->subperiodid      = !empty($p->subperiodid) ? (int)$p->subperiodid : null;
            $rec->courseid         = (int)$p->courseid;
            $rec->academicperiodid = null;   // se ubica en el calendario mas adelante
            $rec->source           = 0;      // heredada del plan
            $rec->status           = 0;      // planificada
            $rec->notes            = null;
            $rec->usermodified     = (int)$USER->id;
            $rec->timecreated      = $now;
            $rec->timemodified     = $now;
            $records[] = $rec;
            $existing[$key] = true;  // evita duplicados si el plan trae la misma pareja dos veces
            $inserted++;
        }

        if (!empty($records)) {
            $DB->insert_records('gmk_group_curriculum', $records);
        }

        return [
            'success'        => true,
            'inserted_count' => $inserted,
            'skipped_count'  => $skipped,
            'message'        => $inserted > 0
                ? "Malla sembrada: {$inserted} asignatura(s) copiada(s) del plan"
                    . ($skipped > 0 ? ", {$skipped} ya estaban declaradas" : '')
                : ($skipped > 0
                    ? "La malla ya estaba completa ({$skipped} asignaturas)"
                    : 'El plan no tiene asignaturas obligatorias con nivel asignado'),
        ];
    }

    public static function seed_group_curriculum_parameters() {
        return new external_function_parameters([
            'learningplanid' => new external_value(PARAM_INT, 'ID del plan (carrera)'),
            'intake_period'  => new external_value(PARAM_TEXT, 'Cohorte (periodo_ingreso)'),
            'jornada'        => new external_value(PARAM_TEXT, 'Jornada; vacio = todas', false, ''),
        ]);
    }

    public static function seed_group_curriculum_returns() {
        return new external_single_structure([
            'success'        => new external_value(PARAM_BOOL, 'Exito'),
            'inserted_count' => new external_value(PARAM_INT, 'Filas creadas'),
            'skipped_count'  => new external_value(PARAM_INT, 'Filas que ya existian'),
            'message'        => new external_value(PARAM_TEXT, 'Mensaje'),
        ]);
    }

    /**
     * Anade o actualiza una asignatura en la malla de un grupo.
     *
     * Si la asignatura no pertenece al plan, se marca source=1 (anadida a mano): asi el
     * plan deja de ser camisa de fuerza sin tocar local_learning_courses, cuya escritura
     * rematricula a todos los alumnos del plan y envia correo
     * (sc_learningplans/external/course/save_learning_course.php:144-157).
     *
     * Reactivar una asignatura excluida es llamar aqui de nuevo: pasa de source=2 a 0.
     *
     * @return array
     */
    public static function set_group_course($learningplanid, $intake_period, $jornada,
                                            $periodid, $courseid, $subperiodid = 0,
                                            $academicperiodid = 0, $status = 0, $notes = null) {
        global $DB, $USER;
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/grupomakro_core:manage_student_timeline', $context);

        $jornada = self::normalize_jornada($jornada);
        $now = time();

        if (!$DB->record_exists('course', ['id' => $courseid])) {
            throw new \moodle_exception('invalidcourseid', 'error', '', null, "courseid={$courseid}");
        }

        // ¿Pertenece al plan? Decide el valor de source al crear.
        $inplan = $DB->record_exists('local_learning_courses',
            ['learningplanid' => $learningplanid, 'courseid' => $courseid]);

        $existing = $DB->get_record('gmk_group_curriculum', [
            'learningplanid' => $learningplanid,
            'intake_period'  => $intake_period,
            'jornada'        => $jornada,
            'periodid'       => $periodid,
            'courseid'       => $courseid,
        ]);

        if ($existing) {
            $existing->subperiodid      = !empty($subperiodid) ? (int)$subperiodid : null;
            $existing->academicperiodid = !empty($academicperiodid) ? (int)$academicperiodid : null;
            $existing->status           = (int)$status;
            // Reactivar: una fila excluida vuelve a su origen real.
            if ((int)$existing->source === 2) {
                $existing->source = $inplan ? 0 : 1;
            }
            if ($notes !== null) {
                $existing->notes = $notes;
            }
            $existing->timemodified = $now;
            $existing->usermodified = (int)$USER->id;
            $DB->update_record('gmk_group_curriculum', $existing);
            $id = (int)$existing->id;
            $action = 'updated';
        } else {
            $rec = new \stdClass();
            $rec->learningplanid   = (int)$learningplanid;
            $rec->intake_period    = $intake_period;
            $rec->jornada          = $jornada;
            $rec->periodid         = (int)$periodid;
            $rec->subperiodid      = !empty($subperiodid) ? (int)$subperiodid : null;
            $rec->courseid         = (int)$courseid;
            $rec->academicperiodid = !empty($academicperiodid) ? (int)$academicperiodid : null;
            $rec->source           = $inplan ? 0 : 1;
            $rec->status           = (int)$status;
            $rec->notes            = $notes;
            $rec->usermodified     = (int)$USER->id;
            $rec->timecreated      = $now;
            $rec->timemodified     = $now;
            $id = (int)$DB->insert_record('gmk_group_curriculum', $rec);
            $action = 'created';
        }

        return [
            'success' => true,
            'id'      => $id,
            'action'  => $action,
            'source'  => $inplan ? 0 : 1,
            'message' => $action === 'created' ? 'Asignatura anadida a la malla del grupo'
                                               : 'Asignatura actualizada en la malla del grupo',
        ];
    }

    public static function set_group_course_parameters() {
        return new external_function_parameters([
            'learningplanid'   => new external_value(PARAM_INT, 'Plan'),
            'intake_period'    => new external_value(PARAM_TEXT, 'Cohorte'),
            'jornada'          => new external_value(PARAM_TEXT, 'Jornada; vacio = todas'),
            'periodid'         => new external_value(PARAM_INT, 'Nivel del plan'),
            'courseid'         => new external_value(PARAM_INT, 'Curso'),
            'subperiodid'      => new external_value(PARAM_INT, 'Bimestre (0 = ninguno)', false, 0),
            'academicperiodid' => new external_value(PARAM_INT, 'Periodo lectivo (0 = sin ubicar)', false, 0),
            'status'           => new external_value(PARAM_INT, '0=planificada, 1=confirmada, 2=cancelada', false, 0),
            'notes'            => new external_value(PARAM_TEXT, 'Notas', false, null),
        ]);
    }

    public static function set_group_course_returns() {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Exito'),
            'id'      => new external_value(PARAM_INT, 'ID de la fila'),
            'action'  => new external_value(PARAM_TEXT, 'created|updated'),
            'source'  => new external_value(PARAM_INT, '0=del plan, 1=anadida a mano'),
            'message' => new external_value(PARAM_TEXT, 'Mensaje'),
        ]);
    }

    /**
     * Quita una asignatura de la malla de un grupo.
     *
     * Si venia del plan (source=0) NO se borra: se marca source=2 (excluida), para que
     * una nueva siembra no la reintroduzca y para poder reactivarla. Si se habia anadido
     * a mano (source=1) se borra sin mas.
     *
     * @return array
     */
    public static function unset_group_course($learningplanid, $intake_period, $jornada, $periodid, $courseid) {
        global $DB, $USER;
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/grupomakro_core:manage_student_timeline', $context);

        $jornada = self::normalize_jornada($jornada);

        $existing = $DB->get_record('gmk_group_curriculum', [
            'learningplanid' => $learningplanid,
            'intake_period'  => $intake_period,
            'jornada'        => $jornada,
            'periodid'       => $periodid,
            'courseid'       => $courseid,
        ]);

        if (!$existing) {
            return [
                'success' => false,
                'action'  => 'none',
                'message' => 'La asignatura no estaba en la malla de este grupo',
            ];
        }

        if ((int)$existing->source === 1) {
            $DB->delete_records('gmk_group_curriculum', ['id' => $existing->id]);
            $action = 'deleted';
            $message = 'Asignatura anadida a mano: eliminada de la malla';
        } else {
            $existing->source       = 2;
            $existing->timemodified = time();
            $existing->usermodified = (int)$USER->id;
            $DB->update_record('gmk_group_curriculum', $existing);
            $action = 'excluded';
            $message = 'Asignatura del plan marcada como excluida para este grupo';
        }

        return ['success' => true, 'action' => $action, 'message' => $message];
    }

    public static function unset_group_course_parameters() {
        return new external_function_parameters([
            'learningplanid' => new external_value(PARAM_INT, 'Plan'),
            'intake_period'  => new external_value(PARAM_TEXT, 'Cohorte'),
            'jornada'        => new external_value(PARAM_TEXT, 'Jornada; vacio = todas'),
            'periodid'       => new external_value(PARAM_INT, 'Nivel del plan'),
            'courseid'       => new external_value(PARAM_INT, 'Curso'),
        ]);
    }

    public static function unset_group_course_returns() {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Exito'),
            'action'  => new external_value(PARAM_TEXT, 'excluded|deleted|none'),
            'message' => new external_value(PARAM_TEXT, 'Mensaje'),
        ]);
    }
}
