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
 * A two column layout for the baz theme.
 *
 * @package   theme_baz
 * @copyright 2022 - 2023 Marcin Czaja (https://rosea.io)
 * @license   Commercial https://themeforest.net/licenses
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/behat/lib.php');
require_once($CFG->dirroot . '/course/lib.php');

global $USER;

$draweropenright = false;
$extraclasses = [];

// Moodle 4. - Add block button in editing mode.
$addblockbutton = $OUTPUT->addblockbutton();
if (isloggedin()) {
    $blockdraweropen = (get_user_preferences('drawer-open-block') == true);
} else {
    $blockdraweropen = false;
}

if (defined('BEHAT_SITE_RUNNING')) {
    $blockdraweropen = true;
}

$extraclasses = ['uses-drawers'];
// End.

// Dark mode.
if (isloggedin()) {
    $navdraweropen = get_user_preferences('drawer-open-nav', true);
    $draweropenright = (get_user_preferences('sidepre-open', 'true') == 'true');

    if (theme_baz_get_setting('darkmodetheme') == '1') {
        $darkmodeon = get_user_preferences('darkmode-on');
        if ($darkmodeon) {
            $extraclasses[] = 'theme-dark';
        }
    } else {
        $darkmodeon = false;
    }
} else {
    $navdraweropen = false;
}

if (theme_baz_get_setting('darkmodefirst') == '1') {
    $extraclasses[] = 'theme-dark';
    $darkmodetheme = false;
    $darkmodeon = true;
}

// Bespoke account pages (Preferences hub, Edit profile, Change password) — all
// use the 'admin' pagelayout, so they are matched by pagetype here and wrapped
// in the navy/gold shell (their moodleform / links + all JS preserved). The
// CSS restyle of the wrapped content is scoped by the wrapclass.
$accountwraps = [
    'user-preferences' => 'preferences',
    'user-edit' => 'editprofile',
    'login-change_password' => 'password',
    // Preference sub-pages (all 'admin' layout) — reached from the Preferences hub.
    'user-language' => 'settings',
    'user-forum' => 'settings',
    'user-editor' => 'settings',
    'user-calendar' => 'settings',
    'user-contentbank' => 'settings',
    'message-edit' => 'settings',
    'message-notificationpreferences' => 'settings',
    'blog-preferences' => 'settings',
    'blog-external_blog_edit' => 'settings',
];
if (isset($accountwraps[$PAGE->pagetype])
        && \theme_baz\local\experience::is_on('account', $USER->id)) {
    try {
        $themesettings = new \theme_baz\util\theme_settings();
        $studentwrap = new \theme_baz\output\student_wrap($accountwraps[$PAGE->pagetype]);
        $templatecontext = array_merge([
            'sitename' => format_string($SITE->shortname, true,
                ['context' => context_course::instance(SITEID), 'escape' => false]),
            'output' => $OUTPUT,
            'bodyattributes' => $OUTPUT->body_attributes($extraclasses),
            'siteurl' => $CFG->wwwroot,
            'navdraweropen' => false,
            'darkmodeon' => !empty($darkmodeon),
            'darkmodetheme' => !empty($darkmodetheme),
        ], $themesettings->global_settings(), $studentwrap->export_for_template($OUTPUT));
        echo $OUTPUT->render_from_template('theme_baz/student-wrap', $templatecontext);
        return;
    } catch (\Throwable $e) {
        debugging('theme_baz student account wrap: ' . $e->getMessage(), DEBUG_DEVELOPER);
    }
}

// Bespoke Notifications page — the full notifications list wrapped in the
// navy/gold shell (all mark-read / load-more JS preserved). Reached from the
// redesigned notification popover's "See all".
if ($PAGE->pagetype === 'message-output-popup-notifications'
        && \theme_baz\local\experience::is_on('notifications', $USER->id)) {
    try {
        $themesettings = new \theme_baz\util\theme_settings();
        $studentwrap = new \theme_baz\output\student_wrap('notifications');
        $templatecontext = array_merge([
            'sitename' => format_string($SITE->shortname, true,
                ['context' => context_course::instance(SITEID), 'escape' => false]),
            'output' => $OUTPUT,
            'bodyattributes' => $OUTPUT->body_attributes($extraclasses),
            'siteurl' => $CFG->wwwroot,
            'navdraweropen' => false,
            'darkmodeon' => !empty($darkmodeon),
            'darkmodetheme' => !empty($darkmodetheme),
        ], $themesettings->global_settings(), $studentwrap->export_for_template($OUTPUT));
        echo $OUTPUT->render_from_template('theme_baz/student-wrap', $templatecontext);
        return;
    } catch (\Throwable $e) {
        debugging('theme_baz student notifications wrap: ' . $e->getMessage(), DEBUG_DEVELOPER);
    }
}

// Bespoke shell for the administration pages. Everyone except students, gated
// behind admin_view_pages (off / pilot accounts / all; off by default). The page's own content, forms, filters and
// JS are untouched -- core still renders them into main_content; this only swaps
// the chrome. Any failure falls through to the classic layout below.
if (\theme_baz\output\admin_wrap::maybe_render($extraclasses, !empty($darkmodeon), !empty($darkmodetheme))) {
    return;
}

// Non-admin users (students, teachers) who reach an 'admin'-layout page -- e.g.
// Reports (/reportbuilder/index.php), which uses admin_externalpage_setup() --
// get the same navy/gold shell as the rest of their experience, instead of the
// classic layout. Mirrors the generic wrap at the end of tmpl-columns2.php; falls
// through to the classic layout on any error. Site admins keep the admin layout.
if (isloggedin() && !isguestuser() && !is_siteadmin()
        && \theme_baz\local\experience::is_on('generic', $USER->id)) {
    try {
        $themesettings = new \theme_baz\util\theme_settings();
        $genericwrap = new \theme_baz\output\student_wrap('generic');
        $gnextraclasses = ['uses-drawers'];
        if (theme_baz_get_setting('darkmodefirst') == '1') {
            $gnextraclasses[] = 'theme-dark';
        }
        $templatecontext = array_merge([
            'sitename' => format_string($SITE->shortname, true,
                ['context' => context_course::instance(SITEID), 'escape' => false]),
            'output' => $OUTPUT,
            'bodyattributes' => $OUTPUT->body_attributes($gnextraclasses),
            'siteurl' => $CFG->wwwroot,
            'navdraweropen' => false,
            'darkmodeon' => !empty($darkmodeon),
            'darkmodetheme' => !empty($darkmodetheme),
        ], $themesettings->global_settings(), $genericwrap->export_for_template($OUTPUT));
        echo $OUTPUT->render_from_template('theme_baz/student-wrap', $templatecontext);
        return;
    } catch (\Throwable $e) {
        debugging('theme_baz generic wrap (admin layout): ' . $e->getMessage(), DEBUG_DEVELOPER);
    }
}

$siteurl = $CFG->wwwroot;

$blockshtml = $OUTPUT->blocks('side-pre');
$hasblocks = (strpos($blockshtml, 'data-block=') !== false || !empty($addblockbutton));
if (!$hasblocks) {
    $blockdraweropen = false;
}

$sidecourseblocks = $OUTPUT->blocks('sidecourseblocks');
$hassidecourseblocks = strpos($sidecourseblocks, 'data-block=') !== false;

if ($draweropenright && $hasblocks) {
    $extraclasses[] = 'drawer-open-right';
}

if ($PAGE->course->enablecompletion == '1') {
    $extraclasses[] = 'rui-course--enablecompletion';
}

if ($PAGE->course->showactivitydates == '1') {
    $extraclasses[] = 'rui-course--showactivitydates';
}

if ($PAGE->course->visible == '1') {
    $extraclasses[] = 'rui-course--visible';
}

// Moodle 4.
$forceblockdraweropen = $OUTPUT->firstview_fakeblocks();

$secondarynavigation = false;
$overflow = '';
if ($PAGE->has_secondary_navigation()) {
    $tablistnav = $PAGE->has_tablist_secondary_navigation();
    $moremenu = new \core\navigation\output\more_menu($PAGE->secondarynav, 'nav-tabs', true, $tablistnav);
    $secondarynavigation = $moremenu->export_for_template($OUTPUT);
    $overflowdata = $PAGE->secondarynav->get_overflow_menu_data();
    if (!is_null($overflowdata)) {
        $overflow = $overflowdata->export_for_template($OUTPUT);
    }
}

$primary = new core\navigation\output\primary($PAGE);
$renderer = $PAGE->get_renderer('core');
$primarymenu = $primary->export_for_template($renderer);
$buildregionmainsettings = !$PAGE->include_region_main_settings_in_header_actions() && !$PAGE->has_secondary_navigation();
// If the settings menu will be included in the header then don't add it here.
$regionmainsettingsmenu = $buildregionmainsettings ? $OUTPUT->region_main_settings_menu() : false;

$header = $PAGE->activityheader;
$headercontent = $header->export_for_template($renderer);

// RUI.
$iscoursepage = true;

if ($hassidecourseblocks) {
    $extraclasses[] = 'page-has-blocks';
}

if (!isloggedin() || isguestuser()) {
    $isnotloggedin = true;
} else {
    $isnotloggedin = false;
}

// Check if guest user.
if (isguestuser()) {
    $extraclasses[] = 'moodle-guest-user';
}

if (theme_baz_get_setting('backtotop') == '1') {
    $extraclasses[] = 'back-to-top-on';
}

$bodyattributes = $OUTPUT->body_attributes($extraclasses);

$templatecontext = [
    'sitename' => format_string($SITE->shortname, true, ['context' => context_course::instance(SITEID), "escape" => false]),
    'output' => $OUTPUT,
    'bodyattributes' => $bodyattributes,
    'darkmodeon' => !empty($darkmodeon),
    'darkmodetheme' => !empty($darkmodetheme),
    'siteurl' => $siteurl,
    'sidepreblocks' => $blockshtml,
    'hasblocks' => $hasblocks,
    'navdraweropen' => $navdraweropen,
    'draweropenright' => $draweropenright,
    // Moodle 4.
    'blockdraweropen' => $blockdraweropen,
    'primarymoremenu' => $primarymenu['moremenu'],
    'secondarymoremenu' => $secondarynavigation ?: false,
    'forceblockdraweropen' => $forceblockdraweropen,
    'regionmainsettingsmenu' => $regionmainsettingsmenu,
    'hasregionmainsettingsmenu' => !empty($regionmainsettingsmenu),
    'overflow' => $overflow,
    'headercontent' => $headercontent,
    'addblockbutton' => $addblockbutton
];

// Get and use the course page information banners HTML code, if any course page hints are configured.
$coursepageinformationbannershtml = theme_baz_get_course_information_banners();
if ($coursepageinformationbannershtml) {
    $templatecontext['coursepageinformationbanners'] = $coursepageinformationbannershtml;
}
// End.

// Load theme settings.
$themesettings = new \theme_baz\util\theme_settings();

$templatecontext = array_merge($templatecontext, $themesettings->global_settings());

$PAGE->requires->js_call_amd('theme_baz/rui', 'init');
if (theme_baz_get_setting('backtotop') == '1') {
    $PAGE->requires->js_call_amd('theme_baz/backtotop', 'init');
}

echo $OUTPUT->render_from_template('theme_baz/tmpl-admin', $templatecontext);
