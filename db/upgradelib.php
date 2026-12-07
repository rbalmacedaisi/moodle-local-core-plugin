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
 * Library for the upgrade/install/uninstall scripts.
 *
 * @package    local_grupomakro_core
 * @copyright  2022 Solutto Consulting <dev@soluttoconsulting.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Require the accesslib.php file.
require_once($CFG->libdir . '/accesslib.php');

/**
 * Creating the new roles.
 *
 * @return void
 */
function create_roles() {
    global $DB;

    /** Defining the role "caregiver" */

    // Let's see if the "caregiver" role exists.
    $role = $DB->get_record('role', array('shortname' => 'caregiver'));

    // If it doesn't exist, let's create it.
    if (!$role) {
        $caregiver = create_role('Acudiente', 'caregiver', '', 'user');
    } else {
        $caregiver = $role->id;
    }

    // Set up the context levels where you can assign each role!
    set_role_contextlevels($caregiver, [CONTEXT_SYSTEM, CONTEXT_COURSE]);

    /** End of role "caregiver" definition */

    /** Defining the role "administrative" */
    // Let's see if the "administrative" role exists.
    $role = $DB->get_record('role', array('shortname' => 'administrative'));

    // If it doesn't exist, let's create it.
    if (!$role) {
        $administrative = create_role('Administrativo', 'administrative', '', 'user');
    } else {
        $administrative = $role->id;
    }

    // Set up the context levels where you can assign each role!
    set_role_contextlevels($administrative, [CONTEXT_SYSTEM]);

    /** End of role "administrative" definition */

    /**
     * Operational roles for the workflow matrix (added in 20261001000).
     *
     * Each role is scoped at CONTEXT_SYSTEM because all the admin pages they
     * gate are system-level. The 'user' archetype gives every holder basic
     * per-user permissions (login, edit own profile, view own grades) — the
     * GMK-specific capabilities are layered on top by
     * assign_capabilities_to_internal_roles() (filled in a later PR).
     *
     * Idempotent: get_record() before create_role() so re-running this on
     * an existing installation is a no-op for roles that are already there.
     */
    $operational_roles = [
        'gmk_director_academico'  => 'Director Académico',
        'gmk_secretaria_academica' => 'Secretaría Académica',
        'gmk_registros_academicos' => 'Registros Académicos',
        'gmk_soporte_ti'           => 'Soporte TI',
        'gmk_bienestar'            => 'Coordinador de Bienestar',
        'gmk_psicologo'            => 'Psicólogo/a',
        // Director General del ISI (anadido en 20261001080): solo consume la
        // bandeja administrativa del modulo de Retiro del Programa (RET-01),
        // no comparte las demas capacidades de los directores de area.
        'gmk_director_general'     => 'Director General del ISI',
        // Gerencia de la mesa de ayuda (20261001120): alertas de desatencion,
        // resumen diario y tickets confidenciales, sin los permisos de otros roles.
        'gmk_gerencia'             => 'Gerencia (mesa de ayuda)',
    ];
    foreach ($operational_roles as $shortname => $name) {
        $role = $DB->get_record('role', ['shortname' => $shortname]);
        if (!$role) {
            create_role($name, $shortname, '', 'user');
            $role = $DB->get_record('role', ['shortname' => $shortname]);
        }
        if ($role) {
            set_role_contextlevels($role->id, [CONTEXT_SYSTEM]);
        }
    }

    // Assign all needed capabilities to the custom roles needed by this plugin.
    assign_capabilities_to_internal_roles();
}

/**
 * Creating the new custom user fields.
 *
 * @return void
 */
function create_custom_user_fields() {
    global $DB;

    // Is there a record in the user_info_category table with the name "Grupo Makro"?
    $category = $DB->get_record('user_info_category', ['name' => 'Grupo Makro']);

    // If not, create it.
    if (!$category) {
        // Get the highest sortorder in the user_info_category table.
        $sortorder = $DB->get_field_sql('SELECT MAX(sortorder) FROM {user_info_category}');
        $sortorder++;

        $category = new stdClass();
        $category->name = 'Grupo Makro';
        $category->sortorder = $sortorder;
        $category->id = $DB->insert_record('user_info_category', $category);
    }

    // Get the maximum sortorder in the user_info_field table.
    $sortorderfield = $DB->get_field_sql('SELECT MAX(sortorder) FROM {user_info_field}');
    $sortorderfield++;

    // Let's create a new field in the user_info_field table for:
        // - usertype: menu with the options "Estudiante", "Acudiente / Codeudor"
        // - accountmanager: text
        // - birthdate: datetime
        // - documenttype: menu with the options "Cédula de Ciudadanía", "Cédula de Extranjería", "Pasaporte"
        // - documentnumber: text
        // - needfirsttuition: text
        // - personalemail: text
    $usertype = new stdClass();
    $usertype->shortname = 'usertype';
    $usertype->name = 'Tipo de usuario';
    $usertype->datatype = 'menu';
    $usertype->description = '';
    $usertype->descriptionformat = FORMAT_HTML;
    $usertype->categoryid = $category->id;
    $usertype->sortorder = $sortorderfield;
    $usertype->required = 0;
    $usertype->locked = 0;
    $usertype->visible = 3;
    $usertype->forceunique = 0;
    $usertype->signup = 0;
    $usertype->defaultdata = '';
    $usertype->defaultdataformat = FORMAT_PLAIN;
    $usertype->param1 = "Estudiante\n\rAcudiente / Codeudor";

    $sortorderfield++;

    $accountmanager = new stdClass();
    $accountmanager->shortname = 'accountmanager';
    $accountmanager->name = 'Asesor comercial (E-mail)';
    $accountmanager->datatype = 'text';
    $accountmanager->description = '';
    $accountmanager->descriptionformat = FORMAT_HTML;
    $accountmanager->categoryid = $category->id;
    $accountmanager->sortorder = $sortorderfield;
    $accountmanager->required = 0;
    $accountmanager->locked = 0;
    $accountmanager->visible = 3;
    $accountmanager->forceunique = 0;
    $accountmanager->signup = 0;
    $accountmanager->defaultdata = '';
    $accountmanager->defaultdataformat = FORMAT_PLAIN;
    $accountmanager->param1 = '';

    $sortorderfield++;

    $birthdate = new stdClass();
    $birthdate->shortname = 'birthdate';
    $birthdate->name = 'Fecha de nacimiento';
    $birthdate->datatype = 'datetime';
    $birthdate->description = '';
    $birthdate->descriptionformat = FORMAT_HTML;
    $birthdate->categoryid = $category->id;
    $birthdate->sortorder = $sortorderfield;
    $birthdate->required = 0;
    $birthdate->locked = 0;
    $birthdate->visible = 3;
    $birthdate->forceunique = 0;
    $birthdate->signup = 1;
    $birthdate->defaultdata = '';
    $birthdate->defaultdataformat = FORMAT_PLAIN;
    $birthdate->param1 = '';

    $sortorderfield++;

    $documenttype = new stdClass();
    $documenttype->shortname = 'documenttype';
    $documenttype->name = 'Tipo de documento';
    $documenttype->datatype = 'menu';
    $documenttype->description = '';
    $documenttype->descriptionformat = FORMAT_HTML;
    $documenttype->categoryid = $category->id;
    $documenttype->sortorder = $sortorderfield;
    $documenttype->required = 0;
    $documenttype->locked = 0;
    $documenttype->visible = 3;
    $documenttype->forceunique = 0;
    $documenttype->signup = 1;
    $documenttype->defaultdata = '';
    $documenttype->defaultdataformat = FORMAT_PLAIN;
    $documenttype->param1 = "Cédula de Ciudadanía\n\rCédula de Extranjería\n\rPasaporte";

    $sortorderfield++;

    $documentnumber = new stdClass();
    $documentnumber->shortname = 'documentnumber';
    $documentnumber->name = 'Número de documento';
    $documentnumber->datatype = 'text';
    $documentnumber->description = '';
    $documentnumber->descriptionformat = FORMAT_HTML;
    $documentnumber->categoryid = $category->id;
    $documentnumber->sortorder = $sortorderfield;
    $documentnumber->required = 0;
    $documentnumber->locked = 0;
    $documentnumber->visible = 3;
    $documentnumber->forceunique = 0;
    $documentnumber->signup = 1;
    $documentnumber->defaultdata = '';
    $documentnumber->defaultdataformat = FORMAT_PLAIN;
    $documentnumber->param1 = '';

    $sortorderfield++;

    $needfirsttuition = new stdClass();
    $needfirsttuition->shortname = 'needfirsttuition';
    $needfirsttuition->name = 'Debe pagar primera matricula';
    $needfirsttuition->datatype = 'menu';
    $needfirsttuition->description = 'Este será un campo oculto, si el valor es "si" se mostrará el mensaje de que debe pagar la primera matrícula';
    $needfirsttuition->descriptionformat = FORMAT_HTML;
    $needfirsttuition->categoryid = $category->id;
    $needfirsttuition->sortorder = $sortorderfield;
    $needfirsttuition->required = 0;
    $needfirsttuition->locked = 0;
    $needfirsttuition->visible = 3;
    $needfirsttuition->forceunique = 0;
    $needfirsttuition->signup = 0;
    $needfirsttuition->defaultdata = '';
    $needfirsttuition->defaultdataformat = FORMAT_PLAIN;
    $needfirsttuition->param1 = "si" . PHP_EOL . "no";

    $personalemail = new stdClass();
    $personalemail->shortname = 'personalemail';
    $personalemail->name = 'Correo personal';
    $personalemail->datatype = 'text';
    $personalemail->description = '';
    $personalemail->descriptionformat = FORMAT_HTML;
    $personalemail->categoryid = $category->id;
    $personalemail->sortorder = $sortorderfield;
    $personalemail->required = 0;
    $personalemail->locked = 0;
    $personalemail->visible = 3;
    $personalemail->forceunique = 0;
    $personalemail->signup = 0;
    $personalemail->defaultdata = '';
    $personalemail->defaultdataformat = FORMAT_PLAIN;
    $personalemail->param1 = '';

    $sortorderfield++;

    $periodoingreso = new stdClass();
    $periodoingreso->shortname = 'periodo_ingreso';
    $periodoingreso->name = 'Periodo de Ingreso';
    $periodoingreso->datatype = 'text';
    $periodoingreso->description = '';
    $periodoingreso->descriptionformat = FORMAT_HTML;
    $periodoingreso->categoryid = $category->id;
    $periodoingreso->sortorder = $sortorderfield;
    $periodoingreso->required = 0;
    $periodoingreso->locked = 0;
    $periodoingreso->visible = 3;
    $periodoingreso->forceunique = 0;
    $periodoingreso->signup = 0;
    $periodoingreso->defaultdata = '';
    $periodoingreso->defaultdataformat = FORMAT_PLAIN;
    $periodoingreso->param1 = 30; // Display size
    $periodoingreso->param2 = 100; // Max length

    $sortorderfield++;

    $gmkjourney = new stdClass();
    $gmkjourney->shortname = 'gmkjourney';
    $gmkjourney->name = 'Jornada';
    $gmkjourney->datatype = 'text';
    $gmkjourney->description = '';
    $gmkjourney->descriptionformat = FORMAT_HTML;
    $gmkjourney->categoryid = $category->id;
    $gmkjourney->sortorder = $sortorderfield;
    $gmkjourney->required = 0;
    $gmkjourney->locked = 0;
    $gmkjourney->visible = 3;
    $gmkjourney->forceunique = 0;
    $gmkjourney->signup = 0;
    $gmkjourney->defaultdata = '';
    $gmkjourney->defaultdataformat = FORMAT_PLAIN;
    $gmkjourney->param1 = 30; 

    $sortorderfield++;

    try {
        // Verify if the field already exists.
        $record = $DB->get_record('user_info_field', array('shortname' => $usertype->shortname));

        if (!isset($record->id)) {
            $DB->insert_record('user_info_field', $usertype);
        }
    } catch (Exception $e) {
    }

    try {
        // Verify if the field already exists.
        $record = $DB->get_record('user_info_field', array('shortname' => $accountmanager->shortname));

        if (!isset($record->id)) {
            $DB->insert_record('user_info_field', $accountmanager);
        }
    } catch (Exception $e) {
    }

    try {
        // Verify if the field already exists.
        $record = $DB->get_record('user_info_field', array('shortname' => $birthdate->shortname));

        if (!isset($record->id)) {
            $DB->insert_record('user_info_field', $birthdate);
        }
    } catch (Exception $e) {
    }

    try {
        // Verify if the field already exists.
        $record = $DB->get_record('user_info_field', array('shortname' => $documenttype->shortname));

        if (!isset($record->id)) {
            $DB->insert_record('user_info_field', $documenttype);
        }
    } catch (Exception $e) {
    }

    try {
        // Verify if the field already exists.
        $record = $DB->get_record('user_info_field', array('shortname' => $documentnumber->shortname));

        if (!isset($record->id)) {
            $DB->insert_record('user_info_field', $documentnumber);
        }
    } catch (Exception $e) {
    }

    try {// Verify if the field already exists.
        $record = $DB->get_record('user_info_field', array('shortname' => $needfirsttuition->shortname));

        if (!isset($record->id)) {
            $DB->insert_record('user_info_field', $needfirsttuition);
        }
    } catch (Exception $e) {
    }

    try {// Verify if the field already exists.
        $record = $DB->get_record('user_info_field', array('shortname' => $personalemail->shortname));

        if (!isset($record->id)) {
            $DB->insert_record('user_info_field', $personalemail);
        }
    } catch (Exception $e) {
    }

    try {// Verify if the field already exists.
        $record = $DB->get_record('user_info_field', array('shortname' => $periodoingreso->shortname));

        if (!isset($record->id)) {
            $DB->insert_record('user_info_field', $periodoingreso);
        }
    } catch (Exception $e) {
    }

    try {// Verify if the field already exists.
        $record = $DB->get_record('user_info_field', array('shortname' => $gmkjourney->shortname));

        if (!isset($record->id)) {
            $DB->insert_record('user_info_field', $gmkjourney);
        }
    } catch (Exception $e) {
    }
}

/**
 * Assign all needed capabilities to the custom roles needed by this plugin.
 *
 * Idempotent: re-running on an existing install (a) applies any new
 * capability definitions declared in db/access.php via update_capabilities(),
 * (b) re-applies the assignment to the legacy 'administrative' role, and
 * (c) re-applies the bundle for each of the 5 operational roles created
 * in 20261001000. assign_capability() is itself idempotent.
 *
 * @return void
 */
function assign_capabilities_to_internal_roles() {
    global $DB;

    // First we need tu update the capabilities definition for this plugin.
    update_capabilities('local_grupomakro_core');

    $context = context_system::instance();
    $permission = CAP_ALLOW;

    // Legacy 'administrative' role: kept for backward compatibility with
    // users already assigned to it. The bundle is narrow (5 caps) and is
    // not affected by the workflow matrix.
    $administrative = $DB->get_record('role', array('shortname' => 'administrative'));
    if ($administrative) {
        $legacy_caps = [
            'local/grupomakro_core:seeallorders',
            'local/grupomakro_core:manageletters',
            'local/grupomakro_core:managerequests',
            'local/grupomakro_core:viewallletterrequests',
            'local/grupomakro_core:viewabsencedashboard',
            // Same landing rule as the operational roles above.
            'local/grupomakro_core:view_academic_panel',
        ];
        foreach ($legacy_caps as $capability) {
            assign_capability($capability, $permission, $administrative->id, $context->id);
        }
    }

    // Workflow matrix: capability bundle per operational role (added in
    // 20261001001). Each entry is the complete target state for that
    // role; future PRs that add new caps just append to the relevant
    // role(s) here. The matrix itself is the source of truth for
    // per-role access — db/access.php only declares defaults.
    //
    // Bulk_delete_users stays deliberately out of every operational role
    // (product decision PR1 Q4). import_grades was siteadmin-only through Q6;
    // 20261001065 opens it to gmk_director_academico via the dedicated
    // local/grupomakro_core:import_grades cap declared in db/access.php.
    $role_caps = [
        'gmk_director_academico' => [
            // Cartas (20261001143): ve la bandeja de cartas y su cola en el tablero,
            // como Secretaria y Registros (pedidos de Sofia para el credito IFARHU).
            'local/grupomakro_core:managerequests',
            // Mesa de ayuda (20261001120): atiende y tiene vista constante de todas
            // las bandejas, salvo los tickets confidenciales de Psicologia.
            'local/grupomakro_core:support_agent',
            'local/grupomakro_core:support_supervise',
            'local/grupomakro_core:support_reassign',
            'local/grupomakro_core:support_manage',
            'local/grupomakro_core:support_assistant',
            // CORE: cada clase vive en una seccion restringida a SU grupo
            // (create_class_activities escribe availability {"type":"group"} en
            // las 141 secciones de clase abiertas). Quien no pertenece al grupo
            // no supera la restriccion: cm_info marca available=false y Moodle
            // responde "esta actividad esta actualmente oculta y no la puede ver"
            // aunque la actividad este visible y sin restriccion propia. Esta
            // capability es justo la que permite ver el contenido sin cumplir las
            // restricciones de acceso; es de lectura y no salta las de capability.
            'moodle/course:ignoreavailabilityrestrictions',
            // CORE: modo de edicion del curso. manageactivities es lo que
            // enciende el boton de Modo de edicion -moodle_page::user_allowed_editing()
            // lo consulta- y permite crear, editar y borrar actividades.
            'moodle/course:manageactivities',
            'moodle/course:activityvisibility',
            'moodle/course:viewhiddenactivities',
            // CORE: libro de calificaciones nativo de Moodle, ahora con EDICION.
            // course:view es lo que permite entrar al curso sin estar matriculado
            // -sin ella el gradebook ni siquiera se abre-; grade:viewall destapa
            // las notas de todos; los dos gradereport son los informes en si.
            // Edicion: moodle/grade:edit + gradereport/singleview:view permiten
            // MODIFICAR notas (singleview abre la UX moderna para editar por
            // estudiante); moodle/grade:manage + moodle/grade:manageletters permiten
            // reestructurar categorias, ponderaciones y escalas. AVISO: cambiar
            // un peso recalcula la nota final de TODOS los alumnos del curso.
            // La importacion masiva (Q10) va por su propia cap -ver Workflow 4-
            // para no exigir grade:manage solo para importar.
            'moodle/course:view',
            'moodle/course:viewparticipants',
            'moodle/grade:viewall',
            'gradereport/grader:view',
            'gradereport/user:view',
            'gradereport/singleview:view',
            'moodle/grade:edit',
            'moodle/grade:manage',
            'moodle/grade:manageletters',
            // CORE: calificar entregas del modulo Assign (tareas). mod/assign:grade
            // es la que pide save_grade.php y reopen_assignment.php a nivel de
            // context_module, y la que abre la UI nativa de /mod/assign/view.php
            // y /mod/assign/submissions.php. mod/assign:viewgrades es su pareja
            // de lectura: permite ver las notas que otros docentes ya pusieron.
            // mod/assign:view ya viene por el loop modcaps de mas abajo; editothersubmission
            // se deja fuera a proposito porque edita el archivo subido por el alumno,
            // no era lo pedido. NO incluye mod/quiz:grade: el flujo de "entregas"
            // es de Assign, los quizzes son "intentos" y un flujo distinto.
            'mod/assign:grade',
            'mod/assign:viewgrades',
            // CORE: ver TODOS los envios. 1109 de las 1175 tareas estan en modo
            // "grupos separados" (cada clase es un grupo) y el Director no es
            // miembro de ninguno: sin accessallgroups groups_get_activity_allowed_groups()
            // le devuelve 0 grupos y la tabla de calificacion de Assign sale vacia
            // aunque tenga mod/assign:grade. Aplica a todos los modulos con grupos
            // (foros, quizzes, asistencia), no solo a Assign.
            'moodle/site:accessallgroups',
            'moodle/site:viewfullnames',
            // CORE: modo de edicion fuera de course/view.php. Esa pagina registra
            // manageactivities como cap de edicion, pero en las paginas de la
            // actividad y del gradebook moodle_page::user_allowed_editing() solo
            // mira moodle/site:manageblocks, asi que el switch desaparecia.
            'moodle/site:manageblocks',
            'moodle/course:viewhiddensections',
            'moodle/course:viewscales',
            // CORE: modificar calificaciones ya puestas. viewhidden deja ver notas
            // ocultas en el grader report; lock/unlock permiten corregir una nota
            // bloqueada; hide oculta/muestra items; managegradingforms define y
            // edita rubricas/guias de evaluacion de la actividad; history:view es
            // el informe de auditoria de cambios de notas.
            'moodle/grade:viewhidden',
            'moodle/grade:hide',
            'moodle/grade:lock',
            'moodle/grade:unlock',
            'moodle/grade:managegradingforms',
            'gradereport/history:view',
            // CORE Assign: prorrogas, anular/modificar notas y fechas por alumno.
            // Fuera a proposito: editothersubmission (edita el archivo del alumno),
            // revealidentities (ninguna tarea usa blindmarking) y
            // receivegradernotifications (en contexto sistema le llegaria un
            // correo por cada envio del sitio).
            'mod/assign:grantextension',
            'mod/assign:managegrades',
            'mod/assign:releasegrades',
            'mod/assign:manageoverrides',
            'mod/assign:showhiddengrader',
            // CORE Quiz (124 en el sitio): ver intentos, calificar preguntas de
            // ensayo, recalificar y editar el cuestionario. Editar un quiz exige
            // mod/quiz:manage + preview y las caps del banco de preguntas.
            // Fuera: deleteattempts (destructivo) y los emailnotify*.
            'mod/quiz:viewreports',
            'mod/quiz:grade',
            'mod/quiz:regrade',
            'mod/quiz:manage',
            'mod/quiz:preview',
            'mod/quiz:viewoverrides',
            'mod/quiz:manageoverrides',
            'moodle/question:add',
            'moodle/question:viewall',
            'moodle/question:useall',
            'moodle/question:editall',
            'moodle/question:viewmine',
            'moodle/question:usemine',
            'moodle/question:editmine',
            'moodle/question:flag',
            // CORE: calificar el resto de actividades evaluables del sitio.
            'mod/forum:grade',
            'mod/lesson:grade',
            'mod/lesson:viewreports',
            'mod/lesson:edit',
            'mod/lesson:manage',
            'mod/h5pactivity:reviewattempts',
            // CORE Asistencia nativa (20261001076). Con solo mod/attendance:view
            // view.php le mostraba la vista de estudiante y mode=2 ("todos los
            // cursos") reventaba con codingerror al no estar matriculado. Con
            // estas caps view.php lo redirige a manage.php (sesiones) o al
            // reporte. Mismo bloque que Bienestar desde 20261001068.
            'mod/attendance:takeattendances',
            'mod/attendance:changeattendances',
            'mod/attendance:manageattendances',
            'mod/attendance:viewreports',
            // CORE BigBlueButton: instance::can_join() exige bigbluebuttonbn:join
            // (y grupo visible, que ya cubre accessallgroups). Sin ella view.php
            // corta con "Usted no tiene rol con permiso para unirse a esta
            // sesion" y esconde tambien las grabaciones. Entra como espectador:
            // el moderador sigue siendo el docente de la lista de participantes.
            'mod/bigbluebuttonbn:join',
            // CORE: crear una actividad dispara add_moduleinfo(), que crea el
            // evento de calendario del modulo y para eso exige
            // moodle/calendar:manageentries. Sin ella la publicacion del tablero
            // muere a media transaccion: la instancia de bigbluebuttonbn queda
            // creada SIN su course_module y la fila de
            // gmk_bbb_attendance_relation se queda con bbbmoduleid NULL, que es
            // lo que el docente ve como "no hay sesion vinculada".
            'moodle/calendar:manageentries',
            // Homologations: the Director already ran these through
            // manage_classes before they got their own capability.
            'local/grupomakro_core:manage_homologations',
            // Workflow 1 — Academic structure (full)
            'local/grupomakro_core:manage_academic_calendar',
            'local/grupomakro_core:manage_academic_planning',
            'local/grupomakro_core:view_academic_demand_gaps',
            'local/grupomakro_core:view_overlap_analytics',
            'local/grupomakro_core:view_student_timeline',
            'local/grupomakro_core:manage_student_timeline',
            'local/grupomakro_core:manage_schedules',
            'local/grupomakro_core:manage_teacher_availability',
            // Workflow 2 — Classes and teachers (full)
            'local/grupomakro_core:view_classmanagement',
            'local/grupomakro_core:manage_classes',
            'local/grupomakro_core:manage_courses',
            'local/grupomakro_core:manage_meetings',
            'local/grupomakro_core:manage_teachers',
            'local/grupomakro_core:editsupportteacher',
            'local/grupomakro_core:manage_modules',
            // Workflow 3 — Students and enrollment
            'local/grupomakro_core:manage_users',
            'local/grupomakro_core:bulk_enroll',
            'local/grupomakro_core:import_users',
            'local/grupomakro_core:export_students',
            'local/grupomakro_core:view_student_population',
            'local/grupomakro_core:view_active_students_by_class',
            'local/grupomakro_core:view_academic_panel',
            'local/grupomakro_core:view_revalidations_dashboard',
            'local/grupomakro_core:create_extemporaneous_revalidations',
            // Workflow 4 — Attendance, grades, movements
            'local/grupomakro_core:viewabsencedashboard',
            'local/grupomakro_core:view_attendance_pdf',
            'local/grupomakro_core:bulk_attendance_actions',
            'local/grupomakro_core:view_grade_report',
            'local/grupomakro_core:view_failed_subjects_report',
            'local/grupomakro_core:enrol_from_failed_subjects_report',
            'local/grupomakro_core:view_movement_audit',
            'local/grupomakro_core:annul_movement',
            'local/grupomakro_core:manageacademicstatus',
            // Importacion masiva de notas (Q10) — antes siteadmin-only (Q6),
            // ahora una cap propia. La propia cap cubre import_grades.php y las
            // dos acciones AJAX local_grupomakro_import_grade_{chunk,cleanup}.
            'local/grupomakro_core:import_grades',
            // Workflow 5 — Letters, contracts, institutions
            'local/grupomakro_core:seeallorders',
            'local/grupomakro_core:viewallletterrequests',
            'local/grupomakro_core:view_credit_report',
            'local/grupomakro_core:view_financial_planning',
            'local/grupomakro_core:manage_orders',
            'local/grupomakro_core:manage_institutional_contracts',
            'local/grupomakro_core:manage_institutions',
            // Workflow 6 — Diplomas (manage + view)
            'local/grupomakro_core:managediplomas',
            'local/grupomakro_core:viewdiplomas',
            // Workflow 7 — Announcements. 20261001082: el Director tambien
            // administra los mensajes a estudiantes (announcements.php exige
            // manageannouncements; con solo view la pagina le negaba el acceso).
            // manageannouncements cubre la pagina, crear mensajes,
            // activar/desactivar, estadisticas y lista de destinatarios.
            'local/grupomakro_core:manageannouncements',
            'local/grupomakro_core:viewannouncements',
            // Workflow 8 — selective oversight (config + health read)
            'local/grupomakro_core:manage_financial_config',
            'local/grupomakro_core:view_financial_health',
            // RET-01: bandeja administrativa del modulo de Retiro del Programa
            // (anadido en 20261001080). El Director Academico ve y gestiona
            // todas las solicitudes porque firma el recibido academico del PDF.
            'local/grupomakro_core:view_wdr_requests',
            'local/grupomakro_core:manage_wdr_requests',
        ],
        'gmk_secretaria_academica' => [
            // Mesa de ayuda (20261001120): atiende y tiene vista constante de todas
            // las bandejas, salvo los tickets confidenciales de Psicologia.
            'local/grupomakro_core:support_agent',
            'local/grupomakro_core:support_supervise',
            'local/grupomakro_core:support_reassign',
            // CORE: cada clase vive en una seccion restringida a SU grupo
            // (create_class_activities escribe availability {"type":"group"} en
            // las 141 secciones de clase abiertas). Quien no pertenece al grupo
            // no supera la restriccion: cm_info marca available=false y Moodle
            // responde "esta actividad esta actualmente oculta y no la puede ver"
            // aunque la actividad este visible y sin restriccion propia. Esta
            // capability es justo la que permite ver el contenido sin cumplir las
            // restricciones de acceso; es de lectura y no salta las de capability.
            'moodle/course:ignoreavailabilityrestrictions',
            // CORE: libro de calificaciones, actividades y entregas, con edicion.
            // Hasta 20261001060 el bloque era solo grade:edit + singleview:view
            // + manageactivities; 20261001067 lo iguala al Director y anade
            // grade:manage y grade:manageletters (reestructurar categorias y
            // letras del gradebook) y mod/assign:grade + mod/assign:viewgrades
            // (calificar entregas individuales de tareas). AVISO: grade:manage
            // recalcula la nota final de TODOS los alumnos del curso al cambiar
            // un peso o categoria - lo que se revirtio aqui respecto a la
            // politica original del 20261001060 es que sin el poder de
            // reestructurar el gradebook, homologar notas (manage_homologations)
            // tenia que pedirselo al Director cada vez. course:view sigue
            // siendo la que deja entrar al curso sin estar matriculado;
            // grade:edit + singleview:view permiten MODIFICAR notas.
            // Siguen fuera a proposito: course:update (ajustes del curso),
            // sectionvisibility/movesections (estructura de secciones)
            // ni backup:backuptargetimport.
            'moodle/course:view',
            'moodle/course:viewparticipants',
            'moodle/grade:viewall',
            'gradereport/grader:view',
            'gradereport/user:view',
            'gradereport/singleview:view',
            'moodle/grade:edit',
            'moodle/grade:manage',
            'moodle/grade:manageletters',
            'mod/assign:grade',
            'mod/assign:viewgrades',
            // 20261001071: mismo bundle que el Director en 20261001069 -ver los
            // comentarios de alla-. Sin accessallgroups la Secretaria tampoco
            // veia envios en las tareas de grupos separados aunque tuviera
            // mod/assign:grade. Mismas exclusiones: quiz:deleteattempts,
            // assign:editothersubmission, revealidentities y notificaciones.
            'moodle/site:accessallgroups',
            'moodle/site:viewfullnames',
            'moodle/site:manageblocks',
            'moodle/course:viewhiddensections',
            'moodle/course:viewscales',
            'moodle/grade:viewhidden',
            'moodle/grade:hide',
            'moodle/grade:lock',
            'moodle/grade:unlock',
            'moodle/grade:managegradingforms',
            'gradereport/history:view',
            'mod/assign:grantextension',
            'mod/assign:managegrades',
            'mod/assign:releasegrades',
            'mod/assign:manageoverrides',
            'mod/assign:showhiddengrader',
            'mod/quiz:viewreports',
            'mod/quiz:grade',
            'mod/quiz:regrade',
            'mod/quiz:manage',
            'mod/quiz:preview',
            'mod/quiz:viewoverrides',
            'mod/quiz:manageoverrides',
            'moodle/question:add',
            'moodle/question:viewall',
            'moodle/question:useall',
            'moodle/question:editall',
            'moodle/question:viewmine',
            'moodle/question:usemine',
            'moodle/question:editmine',
            'moodle/question:flag',
            'mod/forum:grade',
            'mod/lesson:grade',
            'mod/lesson:viewreports',
            'mod/lesson:edit',
            'mod/lesson:manage',
            'mod/h5pactivity:reviewattempts',
            // 20261001074: mismos accesos que el Director. Estas 11 caps del
            // plugin eran las unicas del Director que la Secretaria no tenia y
            // son las que arman sus entradas del menu (ordenes, contratos,
            // instituciones, diplomas, finanzas, movimientos, revalidaciones
            // extemporaneas, linea de tiempo). category:manage abre
            // /course/management.php y su acceso directo del menu, igual que
            // a Bienestar en 20261001073.
            'local/grupomakro_core:annul_movement',
            'local/grupomakro_core:create_extemporaneous_revalidations',
            'local/grupomakro_core:manage_financial_config',
            'local/grupomakro_core:manage_institutional_contracts',
            'local/grupomakro_core:manage_institutions',
            'local/grupomakro_core:manage_orders',
            'local/grupomakro_core:manage_student_timeline',
            'local/grupomakro_core:managediplomas',
            'local/grupomakro_core:seeallorders',
            'local/grupomakro_core:view_financial_health',
            'local/grupomakro_core:view_financial_planning',
            'moodle/category:manage',
            'moodle/course:manageactivities',
            'moodle/course:activityvisibility',
            'moodle/course:viewhiddenactivities',
            // CORE: crear una actividad dispara add_moduleinfo(), que crea el
            // evento de calendario del modulo y para eso exige
            // moodle/calendar:manageentries. Sin ella la publicacion del tablero
            // muere a media transaccion: la instancia de bigbluebuttonbn queda
            // creada SIN su course_module y la fila de
            // gmk_bbb_attendance_relation se queda con bbbmoduleid NULL, que es
            // lo que el docente ve como "no hay sesion vinculada".
            'moodle/calendar:manageentries',
            // Student/user profile: view and edit the Moodle user record. These are
            // CORE capabilities; no gmk_* role held any until now, which is why
            // profile links failed for this role. moodle/user:update is what
            // /user/editadvanced.php checks and it reaches any non-siteadmin
            // account, not only students - Moodle keeps site admins out of reach
            // but there is no way to narrow this to a single role.
            'moodle/site:viewparticipants',
            'moodle/user:viewdetails',
            'moodle/user:viewalldetails',
            'moodle/user:editprofile',
            'moodle/user:update',
            // Academic planner: Secretaria already held manage_schedules (the
            // board's web services) but not the capability academic_planning.php
            // itself requires, so the page was closed to her.
            'local/grupomakro_core:manage_academic_planning',
            // Full academic panel: schedule download and credit report were
            // gated on moodle/site:config and are now on their own
            // capabilities, plus the homologation button inside the grade modal.
            'local/grupomakro_core:view_credit_report',
            'local/grupomakro_core:manage_homologations',
            // Workflow 1 — Operational scheduling (no structural decisions)
            'local/grupomakro_core:manage_academic_calendar',
            'local/grupomakro_core:view_academic_demand_gaps',
            'local/grupomakro_core:view_overlap_analytics',
            'local/grupomakro_core:view_student_timeline',
            'local/grupomakro_core:manage_schedules',
            'local/grupomakro_core:manage_teacher_availability',
            // Workflow 2 — Classes and teachers (full)
            'local/grupomakro_core:view_classmanagement',
            'local/grupomakro_core:manage_classes',
            'local/grupomakro_core:manage_courses',
            'local/grupomakro_core:manage_meetings',
            'local/grupomakro_core:manage_teachers',
            'local/grupomakro_core:editsupportteacher',
            'local/grupomakro_core:manage_modules',
            // Workflow 3 — Students (operational)
            'local/grupomakro_core:manage_users',
            'local/grupomakro_core:bulk_enroll',
            'local/grupomakro_core:import_users',
            'local/grupomakro_core:export_students',
            'local/grupomakro_core:view_student_population',
            'local/grupomakro_core:view_active_students_by_class',
            'local/grupomakro_core:view_academic_panel',
            'local/grupomakro_core:view_revalidations_dashboard',
            'local/grupomakro_core:manageacademicstatus',
            // Workflow 4 — Attendance, grades (no annul_movement, no create_extemporaneous_revalidations)
            'local/grupomakro_core:viewabsencedashboard',
            'local/grupomakro_core:view_attendance_pdf',
            'local/grupomakro_core:bulk_attendance_actions',
            'local/grupomakro_core:view_grade_report',
            'local/grupomakro_core:view_failed_subjects_report',
            'local/grupomakro_core:enrol_from_failed_subjects_report',
            'local/grupomakro_core:view_movement_audit',
            // Importacion masiva de notas (Q10) — igualada al Director desde
            // 20261001067. Antes solo el Director y manager la tenian.
            'local/grupomakro_core:import_grades',
            // Workflow 5 — Letters (request management, no orders/contracts)
            'local/grupomakro_core:viewallletterrequests',
            'local/grupomakro_core:managerequests',
            // Workflow 6 — Diplomas (view only, per Q1)
            'local/grupomakro_core:viewdiplomas',
            // Workflow 7 — View announcements only
            'local/grupomakro_core:viewannouncements',
            // RET-01: bandeja administrativa del modulo de Retiro del Programa
            // (anadido en 20261001080). La Secretaria ve y gestiona las
            // mismas solicitudes que el Director Academico: firma el sello
            // y registra el recibido de Direccion Academica.
            'local/grupomakro_core:view_wdr_requests',
            'local/grupomakro_core:manage_wdr_requests',
        ],
        'gmk_registros_academicos' => [
            // CORE: crear una actividad dispara add_moduleinfo(), que crea el
            // evento de calendario del modulo y para eso exige
            // moodle/calendar:manageentries. Sin ella la publicacion del tablero
            // muere a media transaccion: la instancia de bigbluebuttonbn queda
            // creada SIN su course_module y la fila de
            // gmk_bbb_attendance_relation se queda con bbbmoduleid NULL, que es
            // lo que el docente ve como "no hay sesion vinculada".
            'moodle/calendar:manageentries',
            // CORE: ver y editar el perfil del estudiante (20261001075), el mismo
            // bloque que Secretaria. viewdetails/viewalldetails abren
            // /user/profile.php de cualquier usuario (user_can_view_profile);
            // site:viewparticipants las listas de participantes. user:update es
            // lo que exige /user/editadvanced.php para editar a otro usuario.
            // AVISO: user:update llega a cualquier cuenta no-siteadmin -tambien
            // personal y docentes- y permite cambiar su contrasena; Moodle no
            // deja acotarla a estudiantes.
            'moodle/site:viewparticipants',
            'moodle/user:viewdetails',
            'moodle/user:viewalldetails',
            'moodle/user:editprofile',
            'moodle/user:update',
            // Academic planner, with every function. An audit of the 38 actions
            // the board calls showed it needs four capabilities, not just the
            // one the page checks: manage_academic_planning (page + planning
            // web services + "Publicar Todo"), manage_schedules (the board's
            // scheduler services), manage_teacher_availability
            // (get_teachers_disponibility) and view_classmanagement
            // (get_course_students_by_class_schedule). bulk_enroll, needed by
            // enroll_period_pending, this role already had.
            'local/grupomakro_core:manage_academic_planning',
            'local/grupomakro_core:manage_teacher_availability',
            'local/grupomakro_core:view_classmanagement',
            // Class schedules page. manage_schedules opens schedules.php and its
            // calendar; the edit actions on that page (copy activity, reschedule,
            // delete session, reschedule notice) are gated on manage_classes, so
            // both are needed for the page to be usable.
            'local/grupomakro_core:manage_schedules',
            'local/grupomakro_core:manage_classes',
            // Same academic-panel bundle as Secretaria (status changes, manual
            // enrolment, independent modules, revalidations dashboard, movement
            // audit, homologations) plus the Course Manager. manage_courses also
            // covers reverting an approval and toggling a class through
            // require_any_capability, so manage_classes/manage_schedules are not
            // handed over with it.
            'local/grupomakro_core:manageacademicstatus',
            'local/grupomakro_core:bulk_enroll',
            'local/grupomakro_core:manage_modules',
            'local/grupomakro_core:view_revalidations_dashboard',
            'local/grupomakro_core:view_movement_audit',
            'local/grupomakro_core:manage_homologations',
            'local/grupomakro_core:manage_courses',
            // Everyone on staff lands on the academic panel after login, so the
            // view capability goes to every operational role even when the rest
            // of that workflow does not.
            'local/grupomakro_core:view_academic_panel',
            // Workflow 3 — Student record management
            'local/grupomakro_core:manage_users',
            'local/grupomakro_core:export_students',
            'local/grupomakro_core:view_student_population',
            'local/grupomakro_core:view_active_students_by_class',
            // Workflow 4 — View attendance and grades (read-only)
            'local/grupomakro_core:viewabsencedashboard',
            'local/grupomakro_core:view_attendance_pdf',
            'local/grupomakro_core:view_grade_report',
            // Workflow 5 — Letters, contracts (full — this is the workflow)
            'local/grupomakro_core:seeallorders',
            'local/grupomakro_core:viewallletterrequests',
            'local/grupomakro_core:manageletters',
            'local/grupomakro_core:managerequests',
            'local/grupomakro_core:view_credit_report',
            'local/grupomakro_core:view_financial_planning',
            'local/grupomakro_core:manage_orders',
            'local/grupomakro_core:manage_institutional_contracts',
            // Workflow 6 — Diplomas (full)
            'local/grupomakro_core:managediplomas',
            'local/grupomakro_core:viewdiplomas',
            // Workflow 7 — View announcements only
            'local/grupomakro_core:viewannouncements',
            // RET-01: bandeja administrativa del modulo de Retiro del Programa
            // (anadido en 20261001080). Registros Academicos ve y gestiona
            // las solicitudes como Secretaria y Director Academico.
            'local/grupomakro_core:view_wdr_requests',
            'local/grupomakro_core:manage_wdr_requests',
        ],
        'gmk_soporte_ti' => [
            // Mesa de ayuda (20261001120): atiende sus temas (TI).
            'local/grupomakro_core:support_agent',
            // 20261001122: reasigna tickets no confidenciales de cualquier area
            // (sin volverse supervisor: no recibe las alertas de 1 h y 3 h).
            'local/grupomakro_core:support_reassign',
            // Everyone on staff lands on the academic panel after login, so the
            // view capability goes to every operational role even when the rest
            // of that workflow does not.
            'local/grupomakro_core:view_academic_panel',
            // Workflow 8 — Infrastructure and integrations (full)
            'local/grupomakro_core:view_log',
            'local/grupomakro_core:view_financial_health',
            'local/grupomakro_core:manage_financial_webhooks',
            'local/grupomakro_core:manage_financial_config',
            'local/grupomakro_core:manage_debug',
            // Workflow 2 — BBB reset only (limited support for virtual classes)
            'local/grupomakro_core:manage_meetings',
        ],
        'gmk_bienestar' => [
            // Mesa de ayuda (20261001120): atiende y tiene vista constante de todas
            // las bandejas, salvo los tickets confidenciales de Psicologia.
            'local/grupomakro_core:support_agent',
            'local/grupomakro_core:support_supervise',
            'local/grupomakro_core:support_reassign',
            // Export the student list from the academic panel. The same
            // capability also covers export_consolidated_grades.php, the other
            // export button on that table - both pages check export_students,
            // so there is no way to grant one without the other. Bienestar
            // already reads grades through view_grade_report.
            'local/grupomakro_core:export_students',
            // Read the student's Moodle profile. The absence dashboard links to
            // /user/profile.php and Bienestar follows up on the students it
            // flags there, but no gmk_* role held a single CORE capability, so
            // those links failed. These three are READ ONLY: viewing a profile
            // and the participant lists. Editing a profile needs
            // moodle/user:update, which is deliberately NOT granted here.
            'moodle/site:viewparticipants',
            'moodle/user:viewdetails',
            'moodle/user:viewalldetails',
            // Class schedules, read only. manage_schedules opens schedules.php
            // and its calendar; the edit actions there (reschedule, copy,
            // delete session) are gated on manage_classes, which Bienestar does
            // not get - they follow the timetable, they do not change it.
            'local/grupomakro_core:manage_schedules',
            // CORE: entrar a cursos individuales y modificar asistencia desde la
            // UI nativa de Moodle (/mod/attendance/view.php y sub-paginas como
            // take.php / sessions.php). Hasta 20261001067 Bienestar solo veia el
            // dashboard del plugin; a partir de 20261001068 entra a cursos sin
            // estar matriculado (course:view + course:viewparticipants) y opera
            // sobre la actividad de asistencia de cualquier curso. Las caps de
            // mod/attendance:* permiten: view (abrir la actividad),
            // takeattendances (registrar asistencia, incluyendo nuevos registros),
            // changeattendances (modificar registros ya tomados por otros),
            // manageattendances (gestionar la actividad: sesiones, agrupar) y
            // viewreports (ver reportes nativos). Decisiones de producto: NO se
            // da addinstance (Bienestar no crea nuevas actividades de asistencia,
            // eso sigue siendo del docente al crear la clase) ni export (la cap
            // del plugin view_attendance_pdf ya cubre la salida PDF). La regla
            // institucional de "no marcar presente" (PR 20261001009) es del
            // flujo del teacher dashboard, NO de la UI nativa de Moodle: aqui
            // Bienestar puede marcar cualquier estado, incluido presente.
            // NOTA: en este sitio la cap se llama mod/attendance:manageattendances,
            // NO mod/attendance:manage (esta ultima no existe en {capabilities}).
            'moodle/course:view',
            'moodle/course:viewparticipants',
            'mod/attendance:view',
            'mod/attendance:takeattendances',
            'mod/attendance:changeattendances',
            'mod/attendance:manageattendances',
            'mod/attendance:viewreports',
            // CORE: sin estas dos, las caps de asistencia de arriba no servian
            // (20261001070). Las 270 asistencias viven en secciones restringidas
            // al grupo de su clase y en modo "grupos separados"; Bienestar no es
            // miembro de ningun grupo, asi que cm_info marcaba la actividad como
            // oculta (ignoreavailabilityrestrictions) y el modulo le mostraba 0
            // sesiones (accessallgroups). viewfullnames muestra el nombre
            // completo del alumno en take.php y en los reportes.
            'moodle/course:ignoreavailabilityrestrictions',
            'moodle/site:accessallgroups',
            'moodle/site:viewfullnames',
            // CORE: modo de edicion y edicion de actividades (20261001072), el
            // mismo bloque de edicion que Director y Secretaria pero SIN
            // calificacion (grade:edit, mod/assign:grade, quiz:grade no van).
            // manageactivities enciende el switch en course/view.php y deja
            // crear/editar/borrar actividades; site:manageblocks lo enciende en
            // las paginas de la actividad; calendar:manageentries evita que
            // add_moduleinfo() muera a media transaccion. Las
            // mod/<modname>:addinstance y :view llegan por $editactivityroles.
            'moodle/course:manageactivities',
            'moodle/course:activityvisibility',
            'moodle/course:viewhiddenactivities',
            'moodle/course:viewhiddensections',
            'moodle/calendar:manageentries',
            'moodle/site:manageblocks',
            // CORE: /course/management.php (20261001073). Esa pagina redirige a
            // course/index.php a quien no tenga category:manage ni course:create
            // en alguna categoria; no hay cap de solo lectura. Decision de
            // producto: category:manage -crear, mover, ocultar y borrar
            // categorias y reordenar/ocultar cursos-, nivel de gestor. El acceso
            // directo del menu vive en lib.php (entrada '@moodle/category:manage').
            'moodle/category:manage',
            // Workflow 4 — Attendance and grades, read only. Bienestar follows
            // absences, dropouts and academic performance as part of student
            // welfare. Acting on those reports is deliberately left out:
            // enrol_from_failed_subjects_report and the revalidations
            // dashboard stay with Direccion Academica. Las caps del core para
            // MODIFICAR asistencia estan en el bloque de arriba (mod/attendance:*);
            // aqui siguen las caps del plugin (vistas).
            'local/grupomakro_core:viewabsencedashboard',
            // 20261001106: descargar la lista de asistencia en PDF
            // (pages/attendance_pdf.php, boton del dashboard de ausencias). El
            // comentario del 20261001068 daba por hecho que Bienestar ya la tenia,
            // pero nunca estuvo en este array: la pagina le negaba el acceso.
            'local/grupomakro_core:view_attendance_pdf',
            // 20261001139: Gestion de Modulos Independientes
            // (pages/module_management.php). Una sola cap abre la pagina, sus 16
            // acciones AJAX (matricular, solicitar factura, cancelar, calificar,
            // borrar, etc.), el servicio enroll_module y el entry del menu.
            // Tambien activa en el dashboard administrativo las colas de modulos
            // pagados y en mora, que usan esta misma cap.
            'local/grupomakro_core:manage_modules',
            'local/grupomakro_core:view_grade_report',
            'local/grupomakro_core:view_failed_subjects_report',
            // Everyone on staff lands on the academic panel after login, so the
            // view capability goes to every operational role even when the rest
            // of that workflow does not.
            'local/grupomakro_core:view_academic_panel',
            // Workflow 7 — Wellness (full)
            'local/grupomakro_core:manage_wellness',
            'local/grupomakro_core:manage_psychology_appointments',
            'local/grupomakro_core:manageannouncements',
            'local/grupomakro_core:viewannouncements',
            // view_wellness is granted to the 'user' archetype so every
            // logged-in student can read the wellness feed; this role
            // covers the management side only.
        ],
        'gmk_psicologo' => [
            // Mesa de ayuda (20261001120): atiende y tiene vista constante de todas
            // las bandejas, salvo los tickets confidenciales de Psicologia.
            'local/grupomakro_core:support_agent',
            'local/grupomakro_core:support_supervise',
            'local/grupomakro_core:support_reassign',
            // Everyone on staff lands on the academic panel after login, so the
            // view capability goes to every operational role even when the rest
            // of that workflow does not.
            'local/grupomakro_core:view_academic_panel',
            // Acceso de SOLO LECTURA a schedules.php y al calendario global
            // que la pagina pinta. El Psicologo/a entra a ver y filtrar los
            // horarios de las clases (acompanamiento de estudiantes) sin
            // capacidad de modificarlos: copy_activity, check_copy_conflicts,
            // delete_session, approve_course_class_schedules,
            // save_generation_result, etc. siguen exigiendo manage_schedules
            // en db/services.php y en el require_capability() de cada WS.
            'local/grupomakro_core:view_schedules',
            // Workflow 7 — Psicología: solo la agenda psicológica. No
            // puede crear eventos, convenios ni gestionar el resto del
            // módulo (eso queda en manos del Coordinador de Bienestar).
            'local/grupomakro_core:manage_psychology_appointments',
        ],
        'gmk_director_general' => [
            // Roll-out 20261001080: bandeja administrativa del modulo de
            // Retiro del Programa (RET-01). Solo esta vista + escritura.
            // No comparte el resto del bundle de Director Academico porque
            // el alcance del Director General sobre Moodle es especificamente
            // este flujo. Si en el futuro necesita mas superficie, se
            // amplia aqui.
            'local/grupomakro_core:view_wdr_requests',
            'local/grupomakro_core:manage_wdr_requests',
        ],
        'gmk_gerencia' => [
            'local/grupomakro_core:support_agent',
            'local/grupomakro_core:support_supervise',
            'local/grupomakro_core:support_reassign',
            'local/grupomakro_core:support_viewconfidential',
            'local/grupomakro_core:support_receive_escalations',
            'local/grupomakro_core:support_manage',
            'local/grupomakro_core:support_assistant',
        ],
    ];

    foreach ($role_caps as $shortname => $caps) {
        $role = $DB->get_record('role', ['shortname' => $shortname]);
        if (!$role) {
            // Role not yet created (e.g. partial upgrade). create_roles()
            // runs in the previous upgrade step (20261001000), so this
            // should not happen, but skip silently rather than abort
            // the whole upgrade.
            continue;
        }
        foreach ($caps as $capability) {
            assign_capability($capability, $permission, $role->id, $context->id);
        }
    }
    // Dashboard administrativo (20261001129).
    local_grupomakro_core_assign_dashboard_caps();
    // Seguimiento de inasistencias (20261001131).
    local_grupomakro_core_assign_absence_case_caps();

    // The "Add an activity or resource" picker is filled from the
    // mod/<modname>:addinstance capabilities, one per installed module. They are
    // independent of moodle/course:manageactivities: with manageactivities alone
    // the edit mode switches on but the picker comes up EMPTY, which is what the
    // roles below hit. editingteacher and manager hold all of them.
    //
    // Resolved from the database rather than listed here so a module installed
    // later is covered without touching this file.
    //
    // mod/<modname>:view is the twin trap. cm_info::update_user_visible() calls
    // is_user_access_restricted_by_capability(), which turns uservisible off for
    // anyone lacking mod/<modname>:view -- so these roles could CREATE an activity
    // and then be told "esta actividad esta actualmente oculta y no la puede ver".
    $editactivityroles = ['gmk_director_academico', 'gmk_secretaria_academica', 'gmk_bienestar'];
    $modcaps = $DB->get_fieldset_sql(
        "SELECT name FROM {capabilities}
          WHERE name LIKE :addinstance OR name LIKE :view
       ORDER BY name",
        ['addinstance' => 'mod/%:addinstance', 'view' => 'mod/%:view']
    );
    foreach ($editactivityroles as $shortname) {
        $role = $DB->get_record('role', ['shortname' => $shortname]);
        if (!$role) {
            continue;
        }
        foreach ($modcaps as $capability) {
            assign_capability($capability, $permission, $role->id, $context->id);
        }
    }
}

/**
 * This function deletes all the custom fields created by this plugin.
 * 
 * @return void
 * 
 */
function delete_custom_fields() {
    global $DB;

    // Let's get the ID of each individaul custom fiel:
    $fields = [];

    $fields[] = $DB->get_record('user_info_field', array('shortname' => 'usertype'));
    $fields[] = $DB->get_record('user_info_field', array('shortname' => 'accountmanager'));
    $fields[] = $DB->get_record('user_info_field', array('shortname' => 'birthdate'));
    $fields[] = $DB->get_record('user_info_field', array('shortname' => 'documenttype'));
    $fields[] = $DB->get_record('user_info_field', array('shortname' => 'documentnumber'));
    $fields[] = $DB->get_record('user_info_field', array('shortname' => 'needfirsttuition'));

    // Let's delete each custom field and the data lreated to it.
    foreach ($fields as $field) {
        if (isset($field->id)) {
            $DB->delete_records('user_info_data', array('fieldid' => $field->id));
            $DB->delete_records('user_info_field', array('id' => $field->id));
        }
    }

    return true;
}

/**
 * 20261001127: quita lo que usaba el agente semanal en la nube de 20261001126
 * (decision de Ramiro, 19-nov-2026: el analisis es una tarea programada local
 * de la app de Claude por SSH + CLI, sin token ni servicio web).
 *
 * Borra SOLO: el servicio gmk_support_ai de este plugin, sus tokens, usuarios
 * autorizados y funciones; las funciones support_ai_export_closed / submit /
 * token; los tokens del usuario tecnico gmk_ia_asistente. El usuario se borra
 * con delete_user si no dejo datos en la mesa de ayuda; si dejo, se suspende.
 * El rol gmk_ia_asistente se borra si no lo tiene nadie mas. Ningun otro
 * servicio ni token se toca. Idempotente: la segunda vez no hace nada y no
 * deja evento. Deja un evento ai_service_removed en gmk_tkt_event con el detalle.
 *
 * @param int $actorid Quien lo corre (0 = actualizacion del sitio).
 * @return array Que se quito.
 */
function local_grupomakro_core_remove_support_ai_service(int $actorid = 0): array {
    global $CFG, $DB;
    $done = ['service' => 0, 'tokens' => 0, 'serviceusers' => 0, 'functions' => 0, 'user' => '', 'userid' => 0,
        'role' => 0];
    $service = $DB->get_record('external_services', ['shortname' => 'gmk_support_ai',
        'component' => 'local_grupomakro_core']);
    if ($service) {
        $sid = (int)$service->id;
        $done['tokens'] = $DB->count_records('external_tokens', ['externalserviceid' => $sid]);
        $DB->delete_records('external_tokens', ['externalserviceid' => $sid]);
        $done['serviceusers'] = $DB->count_records('external_services_users', ['externalserviceid' => $sid]);
        $DB->delete_records('external_services_users', ['externalserviceid' => $sid]);
        $DB->delete_records('external_services_functions', ['externalserviceid' => $sid]);
        $DB->delete_records('external_services', ['id' => $sid]);
        $done['service'] = 1;
    }
    $names = ['local_grupomakro_support_ai_export_closed', 'local_grupomakro_support_ai_submit',
        'local_grupomakro_support_ai_token'];
    list($in, $params) = $DB->get_in_or_equal($names, SQL_PARAMS_NAMED);
    $done['functions'] = $DB->count_records_select('external_functions', "name $in", $params);
    $DB->delete_records_select('external_services_functions', "functionname $in", $params);
    $DB->delete_records_select('external_functions', "name $in", $params);

    $user = $DB->get_record('user', ['username' => 'gmk_ia_asistente', 'mnethostid' => $CFG->mnet_localhost_id,
        'deleted' => 0]);
    if ($user) {
        $uid = (int)$user->id;
        $done['userid'] = $uid;
        $n = $DB->count_records('external_tokens', ['userid' => $uid]);
        $DB->delete_records('external_tokens', ['userid' => $uid]);
        $done['tokens'] += $n;
        $dbman = $DB->get_manager();
        $hasdata = false;
        foreach (['gmk_tkt_ai_run' => 'importedby', 'gmk_tkt_ai_sugg' => 'resolvedby', 'gmk_tkt_event' => 'actorid'] as $t => $f) {
            if ($dbman->table_exists($t) && $DB->record_exists($t, [$f => $uid])) {
                $hasdata = true;
            }
        }
        if (!$hasdata) {
            delete_user($user);
            $done['user'] = 'deleted';
        } else if (!(int)$user->suspended) {
            $DB->set_field('user', 'suspended', 1, ['id' => $uid]);
            \core\session\manager::kill_user_sessions($uid);
            $done['user'] = 'suspended';
        } else if ($n) {
            $done['user'] = 'already_suspended';
        }
    }
    $role = $DB->get_record('role', ['shortname' => 'gmk_ia_asistente']);
    if ($role && !$DB->record_exists_select('role_assignments', 'roleid = ? AND userid <> ?',
            [$role->id, $user ? (int)$user->id : 0])) {
        delete_role((int)$role->id);
        $done['role'] = 1;
    }
    if ($done['service'] || $done['tokens'] || $done['serviceusers'] || $done['functions'] || $done['user'] !== ''
            || $done['role']) {
        $DB->insert_record('gmk_tkt_event', (object)['ticketid' => 0, 'eventtype' => 'ai_service_removed',
            'oldvalue' => 'gmk_support_ai', 'newvalue' => (string)$done['tokens'], 'actorid' => $actorid,
            'metadata' => json_encode($done), 'timecreated' => time()]);
    }
    return $done;
}

/**
 * Dashboard administrativo (20261001129): capacidades por rol. Aparte del
 * bundle principal para no chocar con otras ramas que lo editan; tambien se
 * llama al final de assign_capabilities_to_internal_roles(). Idempotente.
 *
 * @return void
 */
function local_grupomakro_core_assign_dashboard_caps() {
    global $DB;
    $context = context_system::instance();
    $view = 'local/grupomakro_core:view_admin_dashboard';
    $team = 'local/grupomakro_core:view_admin_dashboard_team';
    $map = [
        'gmk_director_academico'   => [$view, $team],
        'gmk_secretaria_academica' => [$view, $team],
        'gmk_registros_academicos' => [$view],
        'gmk_soporte_ti'           => [$view],
        'gmk_bienestar'            => [$view],
        'gmk_psicologo'            => [$view],
        'gmk_director_general'     => [$view, $team],
        'gmk_gerencia'             => [$view, $team, 'local/grupomakro_core:dashboard_manage'],
        'administrative'           => [$view],
    ];
    foreach ($map as $shortname => $caps) {
        $role = $DB->get_record('role', ['shortname' => $shortname]);
        if (!$role) {
            continue;
        }
        foreach ($caps as $capability) {
            if ($DB->record_exists('capabilities', ['name' => $capability])) {
                assign_capability($capability, CAP_ALLOW, $role->id, $context->id);
            }
        }
    }
}

/**
 * Seguimiento de inasistencias (20261001131): gestionar casos = Bienestar;
 * supervisar = gerencia (los administradores del sitio ya lo tienen). Idempotente.
 *
 * @return void
 */
function local_grupomakro_core_assign_absence_case_caps() {
    global $DB;
    $context = context_system::instance();
    $map = [
        'gmk_bienestar' => ['local/grupomakro_core:manage_absence_cases'],
        'gmk_gerencia' => ['local/grupomakro_core:supervise_absence_cases'],
    ];
    foreach ($map as $shortname => $caps) {
        $role = $DB->get_record('role', ['shortname' => $shortname]);
        if (!$role) {
            continue;
        }
        foreach ($caps as $capability) {
            if ($DB->record_exists('capabilities', ['name' => $capability])) {
                assign_capability($capability, CAP_ALLOW, $role->id, $context->id);
            }
        }
    }
}
