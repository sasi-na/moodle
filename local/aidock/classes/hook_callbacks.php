<?php
/**
 * Adds the AI Dock (four round buttons, bottom-left) to every page.
 *
 * @package    local_aidock
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
namespace local_aidock;

defined('MOODLE_INTERNAL') || die();

class hook_callbacks {

    public static function before_footer(\core\hook\output\before_footer_html_generation $hook): void {
        global $PAGE, $COURSE;
        try {
            if (during_initial_install() || !empty($GLOBALS['CFG']->upgraderunning)) {
                return;
            }
            if (get_config('local_aidock', 'enabled') === '0' || !isloggedin() || isguestuser()) {
                return;
            }
            if (in_array($PAGE->pagelayout, ['embedded', 'popup', 'frametop', 'maintenance', 'print', 'secure', 'redirect', 'login'], true)) {
                return;
            }
            if (strpos((string)$PAGE->pagetype, 'mod-quiz-attempt') === 0) {
                return; // Never during a quiz attempt.
            }
            $isadmin = is_siteadmin();
            $courseid = (!empty($COURSE->id) && $COURSE->id > 1) ? (int)$COURSE->id : 0;
            $buttons = [];
            foreach (tools::all() as $key => $t) {
                $buttons[] = [
                    'key' => $key,
                    'name' => get_string($key, 'local_aidock'),
                    'icon' => $t['icon'], 'color' => $t['color'],
                    'ready' => $t['ready'],
                    'status' => get_string($t['ready'] ? 'statuson' : 'statusoff', 'local_aidock'),
                    'url' => isset($t['url'])
                        ? (new \moodle_url($t['url'], $courseid ? ['courseid' => $courseid] : []))->out(false)
                        : (new \moodle_url('/local/aidock/tool.php', ['t' => $key, 'courseid' => $courseid]))->out(false),
                    'setup' => $isadmin && !$t['ready'] ? $t['setup']->out(false) : '',
                ];
            }
            if (!$buttons) {
                return;
            }
            // External tool (LTI, e.g. EduGears) pages: no Summarise button (the tool's content is not readable by Moodle)
            // and let the tool window use the full screen height.
            if (strpos((string) $PAGE->pagetype, 'mod-lti-') === 0) {
                $hook->add_html('<style>.ai-course-summarise-controls,'
                    . '.path-mod-lti .activity-header{display:none !important}'
                    . '#contentframe{height:calc(100vh - 80px) !important;min-height:640px;width:100% !important}</style>'
                    . '<script>document.addEventListener("DOMContentLoaded",function(){var f=document.getElementById("contentframe");'
                    . 'if(!f){return;}var p=f.parentElement;while(p&&p.previousElementSibling===null&&p.id!=="region-main"){p=p.parentElement;}'
                    . 'for(var e=p&&p.previousElementSibling;e;e=e.previousElementSibling){if(!e.innerText.trim()&&!e.querySelector("img,iframe,button,a")){e.style.display="none";}}'
                    . 'if(f.getBoundingClientRect().top>200){f.scrollIntoView({block:"start"});window.scrollBy(0,-70);}});</script>');
            }
            $hook->add_html(self::html($buttons, $courseid));
        } catch (\Throwable $e) {
            debugging('local_aidock: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    protected static function html(array $buttons, int $courseid): string {
        $h = '<nav class="aidock" aria-label="AI assistants">';
        foreach ($buttons as $b) {
            $h .= '<a href="' . s($b['url']) . '" class="aidock-btn" data-aidock="' . s($b['key']) . '" data-ready="' . ($b['ready'] ? 1 : 0)
                . '" data-setup="' . s($b['setup']) . '" style="--aidock-c:' . s($b['color']) . '" title="' . s($b['name'] . ' – ' . $b['status']) . '">'
                . '<i class="fa ' . s($b['icon']) . '" aria-hidden="true"></i><span class="aidock-dot' . ($b['ready'] ? ' on' : '') . '"></span>'
                . '<span class="aidock-label">' . s($b['name']) . '<small>' . s($b['status']) . '</small></span></a>';
        }
        $h .= '</nav>';
        // Keep the dock clear of the theme's floating "Need help?" button (BAZ layouts).
        $h .= '<style>body:has(.cv-help-fab) nav.aidock{bottom:96px !important}'
            . '@media (max-width:576px){body:has(.cv-help-fab) nav.aidock{bottom:80px !important}}'
            // Assistive touch: one round button; the assistants open above it when it is clicked.
            . 'nav.aidock.aidock-assist{align-items:center;gap:12px}'
            . 'nav.aidock.aidock-assist .aidock-items{display:flex;flex-direction:column;align-items:center;gap:12px;max-height:420px;'
            . 'transition:max-height .25s ease,opacity .2s ease,transform .2s ease}'
            . 'nav.aidock.aidock-assist.aidock-collapsed .aidock-items{max-height:0;opacity:0;transform:translateY(12px);pointer-events:none;overflow:hidden}'
            . '.aidock-toggle{position:relative;width:56px;height:56px;border-radius:50%;border:0;padding:0;flex:none;cursor:pointer;'
            . 'background:linear-gradient(135deg,#0F2A44,#2B5CC4);color:#fff;display:grid;place-items:center;'
            . 'box-shadow:0 8px 22px rgba(15,31,61,.35),inset 0 0 0 3px rgba(255,255,255,.15);transition:transform .2s ease}'
            . '.aidock-toggle:hover,.aidock-toggle:focus-visible{transform:scale(1.05);outline:none}'
            . '.aidock-dots{display:grid;grid-template-columns:repeat(2,9px);gap:5px;transition:opacity .15s,transform .2s}'
            . '.aidock-dots i{display:block;width:9px;height:9px;border-radius:3px}'
            . '.aidock-dots i:nth-child(1){background:#a78bfa}.aidock-dots i:nth-child(2){background:#38bdf8}'
            . '.aidock-dots i:nth-child(3){background:#4ade80}.aidock-dots i:nth-child(4){background:#f4b23e}'
            . '.aidock-x{position:absolute;width:22px;height:22px;fill:none;stroke:#fff;stroke-width:2.4;stroke-linecap:round;opacity:0;'
            . 'transform:rotate(-90deg);transition:opacity .15s,transform .2s}'
            . 'nav.aidock-assist:not(.aidock-collapsed) .aidock-dots{opacity:0;transform:rotate(90deg) scale(.6)}'
            . 'nav.aidock-assist:not(.aidock-collapsed) .aidock-x{opacity:1;transform:none}'
            . '@media (max-width:576px){.aidock-toggle{width:48px;height:48px}nav.aidock.aidock-assist .aidock-items{gap:8px}}</style>';
        $h .= <<<JS
<script>
(function(){
  function hideNative(){ /* keep the dock as the single entry point on the left */ }
  // Some theme layouts (e.g. the BAZ student course view) hide Moodle's main region, where these widgets
  // are printed. Move the dock and the AI chat widgets to <body> so they stay visible and clickable.
  function inHidden(el){
    for (var e = el.parentElement; e && e !== document.body; e = e.parentElement) {
      if (getComputedStyle(e).display === 'none') { return true; }
    }
    return false;
  }
  function rescue(){
    ['#geniai-chat', '.tutor-ia-toggle-button', '.tutor-ia-drawer', '#ctutor', '#coursetutor-launcher', 'nav.aidock'].forEach(function(s){
      document.querySelectorAll(s).forEach(function(el){ if (inHidden(el)) { document.body.appendChild(el); } });
    });
  }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', rescue); } else { rescue(); }
  // Always sit above the theme's floating "Need help?" button, wherever it is drawn.
  function clearFab(){
    var dock = document.querySelector('nav.aidock'), fab = document.querySelector('.cv-help-fab');
    if (!dock) { return; }
    if (fab && fab.getClientRects().length) {
      var r = fab.getBoundingClientRect();
      if (r.left < 120) { dock.style.setProperty('bottom', Math.max(18, Math.round(window.innerHeight - r.top + 14)) + 'px', 'important'); }
    } else {
      dock.style.removeProperty('bottom');
    }
  }
  // Assistive touch on every theme: the buttons fold into one round button and open above it on click.
  // (The BAZ top-bar design, body.ednxt-dock-right, does this itself, so it is left to the theme there.)
  function assist(){
    var dock = document.querySelector('nav.aidock');
    if (!dock || dock.dataset.aidockAssist || dock.dataset.ntAssist || document.body.classList.contains('ednxt-dock-right')) { return; }
    var btns = dock.querySelectorAll('.aidock-btn');
    if (!btns.length) { return; }
    dock.dataset.aidockAssist = '1';
    dock.classList.add('aidock-assist', 'aidock-collapsed');
    var items = document.createElement('div');
    items.className = 'aidock-items';
    items.id = 'aidock-items';
    Array.prototype.forEach.call(btns, function(b){ items.appendChild(b); });
    var t = document.createElement('button');
    t.type = 'button';
    t.className = 'aidock-toggle';
    t.title = 'AI assistants';
    t.setAttribute('aria-label', 'AI assistants');
    t.setAttribute('aria-controls', 'aidock-items');
    t.setAttribute('aria-expanded', 'false');
    t.innerHTML = '<span class="aidock-dots" aria-hidden="true"><i></i><i></i><i></i><i></i></span>' +
      '<svg class="aidock-x" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>';
    dock.innerHTML = '';
    dock.appendChild(items);
    dock.appendChild(t);
    function set(open){
      dock.classList.toggle('aidock-collapsed', !open);
      t.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    t.addEventListener('click', function(e){ e.stopPropagation(); set(dock.classList.contains('aidock-collapsed')); });
    document.addEventListener('click', function(e){ if (!dock.contains(e.target)) { set(false); } });
    document.addEventListener('keydown', function(e){ if (e.key === 'Escape') { set(false); } });
  }
  function place(){ rescue(); assist(); clearFab(); }
  window.addEventListener('load', function(){ place(); setTimeout(place, 800); setTimeout(place, 2500); });
  window.addEventListener('resize', clearFab);
  place();
  document.addEventListener('click', function(e){
    var a = e.target.closest && e.target.closest('.aidock-btn'); if (!a) { return; }
    var k = a.getAttribute('data-aidock'), btn = null;
    if (k === 'geniai') { btn = document.querySelector('#geniai-chat-btn'); }
    if (k === 'tutorai') { btn = document.querySelector('.tutor-ia-toggle-button'); }
    if (k === 'raison') { btn = document.querySelector('#corolair-launcher, .raison-launcher'); }
    if (k === 'coursetutor') { btn = document.querySelector('#coursetutor-launcher'); }
    if (btn) { e.preventDefault(); btn.click(); return; }
    if (a.getAttribute('data-ready') !== '1' && a.getAttribute('data-setup')) { e.preventDefault(); window.location.href = a.getAttribute('data-setup'); }
  });
})();
</script>
JS;
        return $h;
    }
}
