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
 * Site settings for audio submissions.
 *
 * @package   assignsubmission_audio
 * @copyright  2026 Santosh Nagargoje <santosh.nag2217@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$settings->add(new admin_setting_configcheckbox(
    'assignsubmission_audio/default',
    new lang_string('default', 'assignsubmission_audio'),
    new lang_string('default_help', 'assignsubmission_audio'),
    0
));

$settings->add(new admin_setting_configtext(
    'assignsubmission_audio/maxfiles',
    new lang_string('maxfiles', 'assignsubmission_audio'),
    new lang_string('maxfiles_help', 'assignsubmission_audio'),
    1,
    PARAM_INT
));

if (isset($CFG->maxbytes)) {
    $maxbytes = get_config('assignsubmission_audio', 'maxbytes');
    $maxbytes = $maxbytes ? $maxbytes : $CFG->maxbytes;
    $settings->add(new admin_setting_configselect(
        'assignsubmission_audio/maxbytes',
        new lang_string('maximumsubmissionsize', 'assignsubmission_audio'),
        new lang_string('maximumsubmissionsize_help', 'assignsubmission_audio'),
        $maxbytes,
        get_max_upload_sizes($CFG->maxbytes, 0, 0, $maxbytes)
    ));
}
