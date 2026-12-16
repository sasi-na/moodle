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
 * "Go to" search index for the top-bar search box (newtheme/navsearch.js).
 *
 * Returns the places the signed-in person may open: common Moodle pages, the
 * Site administration pages they have access to, and courses. Read only.
 *
 * @package   theme_baz
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('NO_DEBUG_DISPLAY', true);

require_once(dirname(__DIR__, 2) . '/config.php');

require_login(null, false, null, false, true);
if (isguestuser()) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['items' => []]);
    die;
}

// Release the session lock at once: this request only reads, so other page
// requests from the same person are never kept waiting behind it.
\core\session\manager::write_close();

$items = [];
$add = function(string $name, $url, string $group, string $kind, string $keys = '') use (&$items) {
    $name = trim(html_entity_decode(strip_tags($name), ENT_QUOTES, 'UTF-8'));
    if ($name === '') {
        return;
    }
    $items[] = [
        'n' => $name,
        'u' => ($url instanceof moodle_url) ? $url->out(false) : (string) $url,
        'g' => $group,
        't' => $kind,
        'k' => $keys,
    ];
};

// 1. Everyday Moodle pages.
$pages = 'Pages';
$add(get_string('myhome'), new moodle_url('/my/'), $pages, 'page', 'home dashboard');
$add(get_string('mycourses'), new moodle_url('/my/courses.php'), $pages, 'page', 'courses my courses');
$add(get_string('calendar', 'calendar'), new moodle_url('/calendar/view.php', ['view' => 'month']), $pages, 'page',
    'calendar events schedule');
$add(get_string('grades', 'grades'), new moodle_url('/grade/report/overview/index.php'), $pages, 'page', 'grades marks');
$add(get_string('messages', 'message'), new moodle_url('/message/index.php'), $pages, 'page', 'messages chat inbox');
$add(get_string('notifications', 'message'), new moodle_url('/message/output/popup/notifications.php'), $pages, 'page',
    'notifications alerts bell');
$add(get_string('profile'), new moodle_url('/user/profile.php'), $pages, 'page', 'profile my profile account');
$add(get_string('preferences'), new moodle_url('/user/preferences.php'), $pages, 'page', 'preferences settings account');
$add(get_string('privatefiles'), new moodle_url('/user/files.php'), $pages, 'page', 'files private files uploads');
$add(get_string('reports'), new moodle_url('/reportbuilder/index.php'), $pages, 'page', 'reports custom reports');
$add(get_string('courses'), new moodle_url('/course/index.php'), $pages, 'page', 'all courses categories course list');

// 2. Site administration pages this person can open (admins, managers ...).
$systemcontext = context_system::instance();
if (has_capability('moodle/site:config', $systemcontext) || has_capability('moodle/category:manage', $systemcontext)
        || has_capability('moodle/user:update', $systemcontext)) {
    $cachekey = 'admin2_' . current_language() . '_' . (is_siteadmin() ? 'site' : 'u' . $USER->id);
    $cache = cache::make_from_params(cache_store::MODE_APPLICATION, 'theme_baz', 'navsearch');
    $hit = $cache->get($cachekey);
    if (is_array($hit) && isset($hit['t'], $hit['v']) && (time() - $hit['t']) < HOURSECS) {
        $adminitems = $hit['v'];
    } else {
        require_once($CFG->libdir . '/adminlib.php');
        $adminitems = [];
        $walk = function($node, array $path) use (&$walk, &$adminitems) {
            if (!$node->check_access()) {
                return;
            }
            // A hidden category (e.g. Appearance > Themes, replaced by the theme selector) is not
            // listed itself, but the pages inside it (BAZ, Boost ... settings) still are.
            $hidden = $node->is_hidden();
            $name = (string) $node->visiblename;
            if ($node instanceof admin_externalpage) {
                $url = $node->url;
            } else if ($node instanceof admin_settingpage) {
                $url = new moodle_url('/admin/settings.php', ['section' => $node->name]);
            } else if ($node instanceof admin_category) {
                $url = new moodle_url('/admin/category.php', ['category' => $node->name]);
            } else {
                return;
            }
            if ($node->name !== 'root' && !$hidden) {
                $adminitems[] = [
                    'n' => trim(html_entity_decode(strip_tags($name), ENT_QUOTES, 'UTF-8')),
                    'u' => ($url instanceof moodle_url) ? $url->out(false) : (string) $url,
                    'g' => $path ? implode(' › ', $path) : get_string('administrationsite'),
                    't' => ($node instanceof admin_category) ? 'category' : 'admin',
                    'k' => $node->name,
                ];
            }
            if ($node instanceof admin_category) {
                $sub = $node->name === 'root' ? [] : array_merge($path, [trim(strip_tags($name))]);
                foreach ($node->get_children() as $child) {
                    $walk($child, $sub);
                }
            }
        };
        $walk(admin_get_root(false, false), []);
        $cache->set($cachekey, ['t' => time(), 'v' => $adminitems]);
    }
    // Each theme's own settings page (BAZ, Boost, Classic ...): not part of the lightweight admin tree.
    if (has_capability('moodle/site:config', $systemcontext)) {
        $have = [];
        foreach ($adminitems as $ai) {
            $have[$ai['u']] = true;
        }
        $themegroup = get_string('appearance', 'admin') . ' › ' . get_string('themes');
        foreach (core_component::get_plugin_list('theme') as $tname => $tdir) {
            if (!file_exists($tdir . '/settings.php')) {
                continue;
            }
            $turl = (new moodle_url('/admin/settings.php', ['section' => 'themesetting' . $tname]))->out(false);
            if (isset($have[$turl])) {
                continue;
            }
            $tlabel = get_string_manager()->string_exists('pluginname', 'theme_' . $tname)
                ? get_string('pluginname', 'theme_' . $tname) : $tname;
            $adminitems[] = ['n' => trim(strip_tags($tlabel)), 'u' => $turl, 'g' => $themegroup, 't' => 'admin',
                'k' => $tname . ' theme settings themesetting' . $tname];
        }
    }

    // The theme selector is the page people mean by "themes"; make sure it is findable by that word.
    foreach ($adminitems as &$ai) {
        if (strpos($ai['u'], '/admin/themeselector.php') !== false) {
            $ai['k'] .= ' themes theme selector change theme';
        }
    }
    unset($ai);
    $items = array_merge($items, $adminitems);
    $add(get_string('administrationsite'), new moodle_url('/admin/search.php'), $pages, 'page', 'admin site administration');
}

// 3. Courses: the person's own courses; for those who can see every course, all of them.
$coursegroup = get_string('courses');
if (has_capability('moodle/course:viewhiddencourses', $systemcontext) || is_siteadmin()) {
    $rs = $DB->get_recordset_select('course', 'id <> :site', ['site' => SITEID], 'fullname ASC',
        'id, fullname, shortname, visible', 0, 5000);
    foreach ($rs as $c) {
        $add(format_string($c->fullname, true, ['context' => $systemcontext]),
            new moodle_url('/course/view.php', ['id' => $c->id]), $coursegroup, 'course', $c->shortname);
    }
    $rs->close();
} else {
    foreach (enrol_get_my_courses(['shortname'], 'fullname ASC', 500) as $c) {
        $add(format_string($c->fullname, true, ['context' => context_course::instance($c->id)]),
            new moodle_url('/course/view.php', ['id' => $c->id]), $coursegroup, 'course', $c->shortname);
    }
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, max-age=600');
echo json_encode(['items' => $items], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
