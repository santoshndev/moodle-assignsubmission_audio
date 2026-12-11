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
 * File serving for audio assignment submissions.
 *
 * @package   assignsubmission_audio
 * @copyright  2026 Santosh Nagargoje <santosh.nag2217@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Serve a submitted audio file after checking access to its assignment submission.
 *
 * @param stdClass $course Course record.
 * @param stdClass $cm Course module record.
 * @param context $context Module context.
 * @param string $filearea File area name.
 * @param array $args Remaining path components.
 * @param bool $forcedownload Whether the file should be downloaded.
 * @param array $options File serving options.
 * @return bool False when the file is unavailable.
 */
function assignsubmission_audio_pluginfile(
    $course,
    $cm,
    context $context,
    $filearea,
    $args,
    $forcedownload,
    array $options = []
) {
    global $DB, $CFG;

    if ($context->contextlevel !== CONTEXT_MODULE || $filearea !== 'submission_audio' || empty($args)) {
        return false;
    }

    require_login($course, false, $cm);
    $submissionid = (int)array_shift($args);
    if (!$submissionid || empty($args)) {
        return false;
    }

    $submission = $DB->get_record('assign_submission', ['id' => $submissionid], 'userid, assignment, groupid');
    if (!$submission) {
        return false;
    }

    require_once($CFG->dirroot . '/mod/assign/locallib.php');
    $assign = new assign($context, $cm, $course);
    if ($assign->get_instance()->id != $submission->assignment) {
        return false;
    }

    if ($assign->get_instance()->teamsubmission) {
        if (!$assign->can_view_group_submission($submission->groupid)) {
            return false;
        }
    } else if (!$assign->can_view_submission($submission->userid)) {
        return false;
    }

    $filepath = implode('/', $args);
    $fullpath = "/{$context->id}/assignsubmission_audio/{$filearea}/{$submissionid}/{$filepath}";
    $file = get_file_storage()->get_file_by_hash(sha1($fullpath));
    if (!$file || $file->is_directory()) {
        return false;
    }

    send_stored_file($file, 0, 0, $forcedownload, $options);
}
