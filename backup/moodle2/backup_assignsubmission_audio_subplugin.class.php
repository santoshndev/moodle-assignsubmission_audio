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
 * Backup support for submitted audio files.
 *
 * @package   assignsubmission_audio
 * @copyright  2026 Santosh Nagargoje <santosh.nag2217@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Backup structure for the audio file area.
 *
 * @package   assignsubmission_audio
 * @copyright  2026 Santosh Nagargoje <santosh.nag2217@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_assignsubmission_audio_subplugin extends backup_subplugin {
    /**
     * Add audio files to the assignment submission backup structure.
     *
     * @return backup_subplugin_element
     */
    protected function define_submission_subplugin_structure() {
        $subplugin = $this->get_subplugin_element();
        $wrapper = new backup_nested_element($this->get_recommended_name());
        $audio = new backup_nested_element('submission_audio', null, ['submission']);
        $subplugin->add_child($wrapper);
        $wrapper->add_child($audio);

        $audio->set_source_sql('SELECT id AS submission
                FROM {assign_submission}
                WHERE id = :submissionid', ['submissionid' => backup::VAR_PARENTID]);
        $audio->annotate_files('assignsubmission_audio', 'submission_audio', 'submission');
        return $subplugin;
    }
}
