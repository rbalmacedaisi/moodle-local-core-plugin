// Avisos de estudiantes por graduarse a los que les falta una asignatura que no abre (solo lectura).
// La lista la calcula el servidor (graduation_alerts.php) y es la misma en la Proyección, el Tablero de horarios y Publicar.
(function () {
    const MOTIVES = [
        { key: 'sin_quorum', label: 'No alcanzan el mínimo', help: 'Se gradúan con este periodo y la asignatura no abre en su jornada. Se decide en Proyección → Próximo periodo (grupo, módulo o no abrir).' },
        { key: 'nivel_anterior', label: 'Les falta un seminario anterior', help: 'Están en el último bimestre y deben un seminario de un cuatrimestre que ya pasó. Aquí sale el seminario y, si la hay, la asignatura que no abre.' },
        { key: 'repite', label: 'Reprobada que no abre', help: 'Deben repetir una asignatura que no abre en su jornada. Es gestión aparte: la solicitan en el área académica.' },
        { key: 'salida', label: 'Salida al mar por programar', help: 'La necesitan para terminar y todavía no están en ninguna salida. Se programa en «Salida al mar».' },
        { key: 'no_obligatoria', label: 'No obligatoria sin activar', help: 'La necesitan para terminar, pero está marcada «no obligatoria» y no se carga si no se activa en el periodo.' },
    ];
    // Filtra por carrera y jornada, y cuenta a cada persona una sola vez aunque tenga dos carreras.
    function resume(data, career, jornada) {
        const all = {};
        const motives = MOTIVES.map(m => {
            const people = {};
            const rows = ((data && data.motives && data.motives[m.key]) || { rows: [] }).rows.map(r => Object.assign({}, r, {
                students: r.students.filter(s => !career || Number(s.planid) === Number(career)) }))
                .filter(r => r.students.length && (!jornada || r.jornada === jornada || r.jornada === 'Todas'));
            rows.forEach(r => { if (!r.decision) r.students.forEach(s => { people[s.userid] = true; all[s.userid] = true; }); });
            return Object.assign({ rows, people: Object.keys(people).length }, m);
        });
        return { motives: motives.filter(m => m.rows.length), people: Object.keys(all).length,
            byKey: motives.reduce((o, m) => { o[m.key] = m.people; return o; }, {}) };
    }
    window.GmkGraduation = { resume };

    Vue.component('graduation-alerts', {
        template: `
        <div v-if="sum.motives.length" class="tl-grad" data-grad>
            <button type="button" class="tl-grad-head" @click="show = !show" :aria-expanded="show ? 'true' : 'false'">
                <v-icon size="16" color="#B91C1C">mdi-school</v-icon>
                <b>{{ title }}</b>
                <span class="tl-grad-toggle">{{ show ? 'Ocultar' : 'Ver quiénes y por qué' }}</span>
            </button>
            <div v-if="note" class="tl-cfg-help">{{ note }}</div>
            <div v-if="show">
                <div v-for="m in sum.motives" :key="m.key" class="tl-grad-motive" :data-grad-motivo="m.key">
                    <div class="tl-grad-title"><b>{{ m.label }}</b> · {{ m.people }} {{ m.people === 1 ? 'estudiante' : 'estudiantes' }}</div>
                    <div class="tl-cfg-help">{{ m.help }}</div>
                    <div v-for="r in m.rows" :key="m.key + r.key" class="tl-grad-row" :class="{ 'tl-grad-decided': r.decision }">
                        <div><b>{{ r.name }}</b> · {{ r.jornada }}</div>
                        <div class="tl-cfg-help">{{ r.students.length }} por graduarse<template v-if="r.need > r.students.length"> · la necesitan {{ r.need }}</template>.
                            {{ r.detail }} <b v-if="r.decision">Decidido: {{ r.decision }}</b></div>
                        <ul><li v-for="s in r.students" :key="s.key">{{ s.name }} <span class="tl-cfg-help">{{ s.plan }} · {{ s.level }}</span></li></ul>
                    </div>
                </div>
                <button type="button" class="tl-cfg-btn tl-cfg-btn-ghost" @click="download">Descargar la lista (CSV)</button>
            </div>
        </div>`,
        props: { data: { type: Object, default: null }, career: { default: 0 }, jornada: { type: String, default: '' }, periodName: { type: String, default: '' },
            opened: { type: Boolean, default: false }, note: { type: String, default: '' } },
        data() { return { show: this.opened }; },
        computed: {
            sum() { return resume(this.data, this.career, this.jornada); },
            title() {
                const n = this.sum.people;
                if (!n) return 'Por graduarse: todo lo que no abre ya tiene una decisión';
                return n + (n === 1 ? ' estudiante por graduarse tiene' : ' estudiantes por graduarse tienen') + ' asignaturas que no abren o están sin programar';
            },
        },
        methods: {
            download() {
                const esc = v => '"' + String(v == null ? '' : v).replace(/"/g, '""') + '"';
                const lines = [['Motivo', 'Asignatura', 'Jornada', 'La necesitan', 'Por graduarse', 'Estudiante', 'Documento', 'Carrera', 'Nivel', 'Detalle', 'Decisión'].map(esc).join(',')];
                this.sum.motives.forEach(m => m.rows.forEach(r => r.students.forEach(s => lines.push([m.label, r.name, r.jornada, r.need, r.students.length,
                    s.name, s.documento, s.plan, s.level, r.detail, r.decision].map(esc).join(',')))));
                const url = URL.createObjectURL(new Blob(['\ufeff' + lines.join('\n')], { type: 'text/csv;charset=utf-8' }));
                const a = document.createElement('a');
                a.href = url; a.download = 'por_graduarse_' + this.periodName + '.csv';
                document.body.appendChild(a); a.click(); a.remove(); URL.revokeObjectURL(url);
            },
        },
    });
})();
