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
 * Privacy support for assignment audio submissions.
 *
 * @package    assignsubmission_audio
 * @copyright  2026 Santosh Nagargoje <santosh.nag2217@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace assignsubmission_audio\privacy;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/assign/locallib.php');

use core_privacy\local\metadata\collection;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use mod_assign\privacy\assign_plugin_request_data;

/**
 * Privacy provider for audio submission files.
 *
 * @package    assignsubmission_audio
 * @copyright  2026 Santosh Nagargoje <santosh.nag2217@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \mod_assign\privacy\assignsubmission_provider,
    \mod_assign\privacy\assignsubmission_user_provider {
    /**
     * Describe the personal data stored by this plugin.
     *
     * @param collection $collection Metadata collection.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->link_subsystem('core_files', 'privacy:metadata:filepurpose');
        return $collection;
    }

    /**
     * Contexts are already discovered by mod_assign.
     *
     * @param int $userid User ID.
     * @param contextlist $contextlist Context list.
     */
    public static function get_context_for_userid_within_submission(int $userid, contextlist $contextlist) {
    }

    /**
     * User IDs are already discovered by mod_assign.
     *
     * @param \mod_assign\privacy\useridlist $useridlist User ID list.
     */
    public static function get_student_user_ids(\mod_assign\privacy\useridlist $useridlist) {
    }

    /**
     * The plugin stores no user IDs outside assignment submissions.
     *
     * @param userlist $userlist User list.
     */
    public static function get_userids_from_context(userlist $userlist) {
    }

    /**
     * Export submitted audio files for the specified user.
     *
     * @param assign_plugin_request_data $exportdata Export request data.
     */
    public static function export_submission_user_data(assign_plugin_request_data $exportdata) {
        if ($exportdata->get_user() !== null) {
            return;
        }

        $plugin = $exportdata->get_assign()->get_plugin_by_type('assignsubmission', 'audio');
        $files = $plugin->get_files($exportdata->get_pluginobject(), new \stdClass());
        foreach ($files as $file) {
            writer::with_context($exportdata->get_context())->export_file($exportdata->get_subcontext(), $file);
        }
    }

    /**
     * Delete all audio submissions in the assignment context.
     *
     * @param assign_plugin_request_data $requestdata Deletion request data.
     */
    public static function delete_submission_for_context(assign_plugin_request_data $requestdata) {
        get_file_storage()->delete_area_files($requestdata->get_context()->id, 'assignsubmission_audio', 'submission_audio');
    }

    /**
     * Delete the user's audio submission files.
     *
     * @param assign_plugin_request_data $deletedata Deletion request data.
     */
    public static function delete_submission_for_userid(assign_plugin_request_data $deletedata) {
        get_file_storage()->delete_area_files(
            $deletedata->get_context()->id,
            'assignsubmission_audio',
            'submission_audio',
            $deletedata->get_pluginobject()->id
        );
    }

    /**
     * Delete selected submission files.
     *
     * @param assign_plugin_request_data $deletedata Deletion request data.
     */
    public static function delete_submissions(assign_plugin_request_data $deletedata) {
        global $DB;

        $submissionids = $deletedata->get_submissionids();
        if (empty($submissionids)) {
            return;
        }

        [$sql, $params] = $DB->get_in_or_equal($submissionids, SQL_PARAMS_NAMED);
        get_file_storage()->delete_area_files_select(
            $deletedata->get_context()->id,
            'assignsubmission_audio',
            'submission_audio',
            $sql,
            $params
        );
    }
}
