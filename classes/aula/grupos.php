<?php
// This file is part of local_grupomakro_core. Aula virtual v332 (hilo H7).
//
// Grupos que ve el actor en el aula: el docente, los suyos; el alumno, aquellos
// a los que pertenece; Académico y Gerencia, todos los abiertos.

namespace local_grupomakro_core\aula;

defined('MOODLE_INTERNAL') || die();

class grupos {

    public static function mios(actor $a): array {
        global $DB;
        $campos = 'c.id, c.name, c.corecourseid, c.groupid, c.instructorid, c.closed, c.initdate, c.enddate, c.shift, c.career_label';
        if ($a->supervisa()) {
            $rs = $DB->get_records_sql("SELECT $campos FROM {gmk_class} c WHERE c.closed = 0 AND c.corecourseid > 0 ORDER BY c.name");
            $comoalumno = [];
        } else {
            $rs = $DB->get_records_sql("SELECT $campos FROM {gmk_class} c
                 WHERE c.closed = 0 AND c.corecourseid > 0 AND (c.instructorid = :u1 OR c.supportinstructorid = :u2)
              ORDER BY c.name", ['u1' => $a->userid, 'u2' => $a->userid]);
            $comoalumno = $DB->get_records_sql("SELECT $campos FROM {gmk_class} c
                  JOIN {groups_members} gm ON gm.groupid = c.groupid AND gm.userid = :u
                 WHERE c.closed = 0 AND c.corecourseid > 0
              ORDER BY c.name", ['u' => $a->userid]);
        }
        $out = [];
        $cursos = [];
        foreach (['docente' => $rs, 'alumno' => $comoalumno] as $como => $lista) {
            foreach ($lista as $c) {
                if (isset($out[$c->id])) {
                    continue;
                }
                if (!isset($cursos[$c->corecourseid])) {
                    $cursos[$c->corecourseid] = (string)$DB->get_field('course', 'fullname', ['id' => $c->corecourseid]);
                }
                $out[$c->id] = [
                    'id' => (int)$c->id, 'nombre' => (string)$c->name, 'curso' => format_string($cursos[$c->corecourseid]),
                    'cursoId' => (int)$c->corecourseid, 'como' => $a->supervisa() ? 'supervision' : $como,
                    'docente' => base::nombre_usuario((int)$c->instructorid), 'jornada' => (string)$c->shift,
                    'carrera' => (string)$c->career_label, 'inicio' => (int)$c->initdate, 'fin' => (int)$c->enddate,
                ];
            }
        }
        return array_values($out);
    }
}
