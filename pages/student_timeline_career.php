<?php
require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->dirroot . '/local/grupomakro_core/locallib.php');
require_once($CFG->libdir . '/externallib.php');

$plugin_name = 'local_grupomakro_core';
$assetversion = !empty($CFG->themerev) ? (int)$CFG->themerev : 1;
// Tambien cambia con cada despliegue: fecha del JS/CSS mas reciente del plugin (si no, el navegador usa la version vieja).
$assetfiles = array_merge(glob(__DIR__ . '/../js/components/*/*.js') ?: [], glob(__DIR__ . '/../js/*.js') ?: [], glob(__DIR__ . '/../styles/*.css') ?: []);
$assetversion .= '-' . ($assetfiles ? max(array_map('filemtime', $assetfiles)) : 0);
require_login();
require_capability('local/grupomakro_core:view_student_timeline', context_system::instance());

$career_id = required_param('career_id', PARAM_INT);

$PAGE->set_url($CFG->wwwroot . '/local/grupomakro_core/pages/student_timeline_career.php', ['career_id' => $career_id]);
$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_title('Línea de Tiempo — Carrera');
$PAGE->set_heading('Línea de Tiempo de Estudiantes');
$PAGE->set_pagelayout('admin');

$token    = get_logged_user_token();
$back_url = json_encode($CFG->wwwroot . '/local/grupomakro_core/pages/student_timeline.php');

echo $OUTPUT->header();
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/@mdi/font@7.x/css/materialdesignicons.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/vuetify@2.x/dist/vuetify.min.css" rel="stylesheet">
<link href="<?php echo $CFG->wwwroot; ?>/local/grupomakro_core/styles/timeline.css?v=<?php echo $assetversion; ?>" rel="stylesheet">

<div id="gmk-career-timeline-app">
  <v-app class="transparent">
    <v-main>
      <intake-timeline
        :career-id="careerId"
        :back-url="backUrl"
        @toggle-courses="showSubjectsPanel = !showSubjectsPanel"
        @lp-selected="selectedLearningPlanId = $event"
        @cohort-selected="selectedCohort = $event">
      </intake-timeline>

      <subjects-panel
        v-if="selectedLearningPlanId"
        :learning-plan-id="selectedLearningPlanId || 2"
        :cohort="selectedCohort"
        :jornada="selectedJornada"
        :visible="showSubjectsPanel"
        @close="showSubjectsPanel = false">
      </subjects-panel>
    </v-main>
  </v-app>
</div>

<script src="https://cdn.jsdelivr.net/npm/vue@2.x/dist/vue.js"></script>
<script src="https://cdn.jsdelivr.net/npm/vuetify@2.x/dist/vuetify.js"></script>
<script src="https://unpkg.com/axios/dist/axios.min.js"></script>

<script>
  var userToken = <?php echo $token; ?>;
  var backUrl   = <?php echo $back_url; ?>;
  // Planificacion del periodo dentro de la linea de tiempo (solo lectura): requiere permiso de planificacion.
  window.gmkCanPlan = <?php echo has_capability('local/grupomakro_core:manage_academic_planning', context_system::instance()) ? 'true' : 'false'; ?>;
</script>

<script src="<?php echo $CFG->wwwroot; ?>/local/grupomakro_core/js/components/modals/studentlistmodal.js?v=<?php echo $assetversion; ?>"></script>
<script src="<?php echo $CFG->wwwroot; ?>/local/grupomakro_core/js/components/modals/bulk_reassign_modal.js?v=<?php echo $assetversion; ?>"></script>
<script src="<?php echo $CFG->wwwroot; ?>/local/grupomakro_core/js/components/modals/renewal_modal.js?v=<?php echo $assetversion; ?>"></script>
<script src="<?php echo $CFG->wwwroot; ?>/local/grupomakro_core/js/components/panels/subjectspanel.js?v=<?php echo $assetversion; ?>"></script>
<script src="<?php echo $CFG->wwwroot; ?>/local/grupomakro_core/js/components/panels/cohort_plan_panel.js?v=<?php echo $assetversion; ?>"></script>
<script src="<?php echo $CFG->wwwroot; ?>/local/grupomakro_core/js/components/timeline/board_engine.js?v=<?php echo $assetversion; ?>"></script>
<script src="<?php echo $CFG->wwwroot; ?>/local/grupomakro_core/js/components/timeline/graduation_alerts.js?v=<?php echo $assetversion; ?>"></script>
<script src="<?php echo $CFG->wwwroot; ?>/local/grupomakro_core/js/components/timeline/schedule_board.js?v=<?php echo $assetversion; ?>"></script>
<?php
// Logo de los informes impresos: el mismo del Reporte de Notas (logo del tema); si no hay, el del plugin.
$reportlogo = $OUTPUT->get_logo_url();
if (!$reportlogo) {
    try {
        $th = theme_config::load($CFG->theme);
        if (!empty($th->settings->logo)) {
            $reportlogo = new moodle_url('/theme/' . $CFG->theme . '/pix/static/' . basename($th->settings->logo));
        }
    } catch (\Throwable $e) {
        $reportlogo = null;
    }
}
$reportlogo = $reportlogo ? $reportlogo->out(false) : $CFG->wwwroot . '/local/grupomakro_core/pix/institute-logo.png';
?>
<script>window.gmkReportLogo = <?php echo json_encode($reportlogo); ?>;</script>
<script src="<?php echo $CFG->wwwroot; ?>/local/grupomakro_core/js/components/timeline/board_report.js?v=<?php echo $assetversion; ?>"></script>
<script src="<?php echo $CFG->wwwroot; ?>/local/grupomakro_core/js/components/timeline/loaded_schedules.js?v=<?php echo $assetversion; ?>"></script>
<script src="<?php echo $CFG->wwwroot; ?>/local/grupomakro_core/js/components/timeline/complementary_course.js?v=<?php echo $assetversion; ?>"></script>
<script src="<?php echo $CFG->wwwroot; ?>/local/grupomakro_core/js/components/timeline/period_projection.js?v=<?php echo $assetversion; ?>"></script>
<script src="<?php echo $CFG->wwwroot; ?>/local/grupomakro_core/js/components/timeline/intake_timeline.js?v=<?php echo $assetversion; ?>"></script>

<div id="gmk-js-error-overlay" style="display:none;position:fixed;top:0;left:0;right:0;z-index:99999;background:#B91C1C;color:#fff;padding:16px;font-family:monospace;font-size:12px;max-height:50vh;overflow:auto;white-space:pre-wrap;"></div>
<script>
  (function () {
    var overlay = document.getElementById('gmk-js-error-overlay');
    function show(tag, msg, extra) {
      overlay.style.display = 'block';
      var text = '[' + tag + '] ' + msg;
      if (extra) text += '\n' + extra;
      overlay.textContent += text + '\n\n';
      console.error('[gmk-error-overlay]', text);
    }
    window.addEventListener('error', function (ev) {
      show('window.error', (ev.message || (ev.error && ev.error.message) || String(ev.error)),
        '  at ' + (ev.filename || '?') + ':' + (ev.lineno || '?') + ':' + (ev.colno || '?') +
        (ev.error && ev.error.stack ? '\n  stack: ' + ev.error.stack : ''));
    });
    window.addEventListener('unhandledrejection', function (ev) {
      var r = ev.reason;
      show('unhandledrejection', (r && r.message ? r.message : String(r)),
        (r && r.stack ? '  stack: ' + r.stack : ''));
    });
    // Patch console.error too — captures Vuetify/Vue warnings that don't throw.
    var origErr = console.error;
    console.error = function () {
      var args = Array.prototype.slice.call(arguments);
      var msg = args.map(function (a) {
        if (a instanceof Error) return a.message + (a.stack ? '\n' + a.stack : '');
        if (typeof a === 'object') { try { return JSON.stringify(a); } catch (e) { return String(a); } }
        return String(a);
      }).join(' ');
      if (msg.indexOf && msg.indexOf('indexOf') !== -1) {
        show('console.error', msg, '  args: ' + msg.substring(0, 500));
      }
      origErr.apply(console, args);
    };
    var origWarn = console.warn;
    console.warn = function () {
      var args = Array.prototype.slice.call(arguments);
      var msg = args.map(function (a) {
        if (a instanceof Error) return a.message + (a.stack ? '\n' + a.stack : '');
        if (typeof a === 'object') { try { return JSON.stringify(a); } catch (e) { return String(a); } }
        return String(a);
      }).join(' ');
      if (msg.indexOf && msg.indexOf('indexOf') !== -1) {
        show('console.warn', msg, '  args: ' + msg.substring(0, 500));
      }
      origWarn.apply(console, args);
    };
    // Hook Vue's global error handler (set up later when Vue loads).
    document.addEventListener('DOMContentLoaded', function () {
      var orig = window.Vue && window.Vue.config && window.Vue.config.errorHandler;
      if (window.Vue) {
        window.Vue.config.errorHandler = function (err, vm, info) {
          show('Vue.error', (err && err.message ? err.message : String(err)),
            '  info: ' + info +
            (err && err.stack ? '\n  stack: ' + err.stack : '') +
            (vm && vm.$options && vm.$options._componentTag ? '\n  component: ' + vm.$options._componentTag : ''));
          if (typeof orig === 'function') orig.apply(this, arguments);
        };
        // Also patch Vue's internal warn handler.
        if (window.Vue.util && window.Vue.util.warn) {
          var origVueWarn = window.Vue.util.warn;
          window.Vue.util.warn = function (msg, vm) {
            if (msg && msg.indexOf && msg.indexOf('indexOf') !== -1) {
              show('Vue.util.warn', msg,
                '  vm: ' + (vm && vm.$options && vm.$options._componentTag ? vm.$options._componentTag : '?'));
            }
            origVueWarn.apply(this, arguments);
          };
        }
      }
    });
  })();
</script>

<script>
  new Vue({
    el: '#gmk-career-timeline-app',
    vuetify: new Vuetify({
      theme: {
        themes: {
          light: { primary: '#6366F1', success: '#10B981', warning: '#F59E0B', error: '#EF4444' }
        }
      }
    }),
    data: {
      careerId: <?php echo json_encode($career_id); ?>,
      backUrl:  backUrl,
      showSubjectsPanel: false,
      selectedLearningPlanId: null,
      selectedJornada: 'ALL',
      selectedCohort: '2026',
    },
  });
</script>
<?php
echo $OUTPUT->footer();
