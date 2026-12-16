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
 * Ednxt Top Bar settings (the gear on the Themes page).
 *
 * Logos, menus, fonts and the rest still come from Baz; this page holds what is
 * specific to the top bar design.
 *
 * @package   theme_ednxt
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// The "Ednxt Top Bar" entry under Site administration > Appearance > Themes was removed from the menu:
// core passes a hidden settings page, and leaving it hidden keeps it out of the admin tree.
// All top bar options are on the BAZ settings page, "Top Bar" tab.
