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
 * Restore support for submitted audio files.
 *
 * @package   assignsubmission_audio
 * @copyright  2026 Santosh Nagargoje <santosh.nag2217@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Restore audio files into the submission file area.
 *
 * @package   assignsubmission_audio
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_assignsubmission_audio_subplugin extends restore_subplugin {
    /**
     * Declare the audio submission structure.
     *
     * @return array
     */
    protected function define_submission_subplugin_structure() {
        $elementname = $this->get_namefor('submission');
        $elementpath = $this->get_pathfor('/submission_audio');
        return [new restore_path_element($elementname, $elementpath)];
    }

    /**
     * Restore the audio file area for a submission.
     *
     * @param array $data Backup data.
     */
    public function process_assignsubmission_audio_submission($data) {
        $data = (object)$data;
        $this->add_related_files('assignsubmission_audio', 'submission_audio', 'submission', null, $data->submission);
    }
}
