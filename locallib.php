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
 * Audio submission plugin implementation.
 *
 * @package   assignsubmission_audio
 * @copyright  2026 Santosh Nagargoje <santosh.nag2217@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core_external\external_value;

/**
 * Submission plugin for student audio uploads.
 *
 * @package   assignsubmission_audio
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class assign_submission_audio extends assign_submission_plugin {
    /**
     * Return the plugin name.
     *
     * @return string
     */
    public function get_name() {
        return get_string('pluginname', 'assignsubmission_audio');
    }

    /**
     * Add assignment-level upload limits.
     *
     * @param MoodleQuickForm $mform The assignment settings form.
     */
    public function get_settings(MoodleQuickForm $mform) {
        global $CFG, $COURSE;

        if ($this->assignment->has_instance()) {
            $maxfiles = $this->get_config('maxfilesubmissions');
        } else {
            $maxfiles = get_config('assignsubmission_audio', 'maxfiles');
        }
        $maxfiles = max(1, (int)$maxfiles);
        $options = [];
        for ($count = 1; $count <= get_config('assignsubmission_audio', 'maxfiles'); $count++) {
            $options[$count] = $count;
        }

        $mform->addElement(
            'select',
            'assignsubmission_audio_maxfiles',
            get_string('maxfilessubmission', 'assignsubmission_audio'),
            $options
        );
        $mform->addHelpButton('assignsubmission_audio_maxfiles', 'maxfilessubmission', 'assignsubmission_audio');
        $mform->setDefault('assignsubmission_audio_maxfiles', $maxfiles);
        $mform->hideIf('assignsubmission_audio_maxfiles', 'assignsubmission_audio_enabled', 'notchecked');

        $sitebytes = get_config('assignsubmission_audio', 'maxbytes');
        $sitebytes = $sitebytes ? $sitebytes : $CFG->maxbytes;
        $choices = get_max_upload_sizes($CFG->maxbytes, $COURSE->maxbytes, $sitebytes);
        $maxbytes = $this->assignment->has_instance() ? $this->get_config('maxsubmissionsizebytes') : null;
        if (!$maxbytes) {
            $maxbytes = $sitebytes;
        }

        $mform->addElement(
            'select',
            'assignsubmission_audio_maxsizebytes',
            get_string('maximumsubmissionsize', 'assignsubmission_audio'),
            $choices
        );
        $mform->addHelpButton('assignsubmission_audio_maxsizebytes', 'maximumsubmissionsize', 'assignsubmission_audio');
        $mform->setDefault('assignsubmission_audio_maxsizebytes', $maxbytes);
        $mform->hideIf('assignsubmission_audio_maxsizebytes', 'assignsubmission_audio_enabled', 'notchecked');
    }

    /**
     * Save assignment-level upload limits.
     *
     * @param stdClass $data Form data.
     * @return bool
     */
    public function save_settings(stdClass $data) {
        $this->set_config('maxfilesubmissions', $data->assignsubmission_audio_maxfiles);
        $this->set_config('maxsubmissionsizebytes', $data->assignsubmission_audio_maxsizebytes);
        return true;
    }

    /**
     * Get the file manager options for the configured limits.
     *
     * @return array
     */
    private function get_file_options(): array {
        global $CFG;

        $maxbytes = $this->get_config('maxsubmissionsizebytes');
        if (!$maxbytes) {
            $maxbytes = get_config('assignsubmission_audio', 'maxbytes');
        }
        if (!$maxbytes) {
            $maxbytes = get_max_upload_file_size($CFG->maxbytes, $this->assignment->get_course()->maxbytes);
        }

        return [
            'subdirs' => 0,
            'maxbytes' => $maxbytes,
            'maxfiles' => max(1, (int)$this->get_config('maxfilesubmissions')),
            'accepted_types' => ['audio', '.webm'],
            'return_types' => (FILE_INTERNAL | FILE_CONTROLLED_LINK),
        ];
    }

    /**
     * Add the audio file manager to the student submission form.
     *
     * @param stdClass|null $submission The submission being edited.
     * @param MoodleQuickForm $mform The submission form.
     * @param stdClass $data Form data.
     * @return bool
     */
    public function get_form_elements($submission, MoodleQuickForm $mform, stdClass $data) {
        global $PAGE, $USER;

        $fileoptions = $this->get_file_options();
        $submissionid = $submission ? $submission->id : 0;
        $filemanagerid = html_writer::random_id('assignsubmission_audio_filemanager_');

        file_prepare_standard_filemanager(
            $data,
            'audio',
            $fileoptions,
            $this->assignment->get_context(),
            'assignsubmission_audio',
            'submission_audio',
            $submissionid
        );
        $mform->addElement('filemanager', 'audio_filemanager', $this->get_name(), ['id' => $filemanagerid], $fileoptions);
        $mform->addHelpButton('audio_filemanager', 'audio_submission', 'assignsubmission_audio');

        $pickerargs = (object)[
            'accepted_types' => $fileoptions['accepted_types'],
            'return_types' => $fileoptions['return_types'],
            'context' => $this->assignment->get_context(),
        ];
        $pickeroptions = initialise_filepicker($pickerargs);
        $uploadrepositoryid = 0;
        foreach ($pickeroptions->repositories as $repositoryid => $repository) {
            if ($repository->type === 'upload') {
                $uploadrepositoryid = (int)$repositoryid;
                break;
            }
        }

        if (!$uploadrepositoryid) {
            $mform->addElement('html', html_writer::div(
                get_string('recordingnotavailable', 'assignsubmission_audio'),
                'alert alert-info'
            ));
            return true;
        }

        $containerid = html_writer::random_id('assignsubmission_audio_recorder_');
        $draftfiles = get_file_storage()->get_area_files(
            context_user::instance($USER->id)->id,
            'user',
            'draft',
            $data->audio_filemanager,
            'id',
            false
        );
        $recorderoptions = [
            'clientid' => $filemanagerid,
            'itemid' => (int)$data->audio_filemanager,
            'contextid' => $this->assignment->get_context()->id,
            'repositoryid' => $uploadrepositoryid,
            'acceptedtypes' => $pickeroptions->accepted_types,
            'maxbytes' => (int)$fileoptions['maxbytes'],
            'maxfiles' => (int)$fileoptions['maxfiles'],
            'filecount' => count($draftfiles),
            'strings' => [
                'recording' => get_string('recording', 'assignsubmission_audio'),
                'recordinginsecure' => get_string('recordinginsecure', 'assignsubmission_audio'),
                'recordingready' => get_string('recordingready', 'assignsubmission_audio'),
                'recordinguploaded' => get_string('recordinguploaded', 'assignsubmission_audio'),
                'recordingtoolarge' => get_string('recordingtoolarge', 'assignsubmission_audio'),
                'recordingfailed' => get_string('recordingfailed', 'assignsubmission_audio'),
                'recordingunsupported' => get_string('recordingunsupported', 'assignsubmission_audio'),
                'uploading' => get_string('uploading', 'assignsubmission_audio'),
                'uploadfailed' => get_string('uploadfailed', 'assignsubmission_audio'),
                'maxfilesreached' => get_string('maxfilesreached', 'assignsubmission_audio'),
            ],
        ];
        $recordingcontrols = html_writer::tag(
            'div',
            html_writer::tag('p', get_string('recordinginstructions', 'assignsubmission_audio')) .
                html_writer::tag('button', get_string('startrecording', 'assignsubmission_audio'), [
                    'type' => 'button',
                    'class' => 'btn btn-secondary',
                    'data-action' => 'start',
                ]) .
                html_writer::tag('button', get_string('stoprecording', 'assignsubmission_audio'), [
                    'type' => 'button',
                    'class' => 'btn btn-secondary',
                    'data-action' => 'stop',
                    'hidden' => 'hidden',
                ]) .
                html_writer::tag('audio', '', [
                    'controls' => 'controls',
                    'class' => 'assignsubmission-audio-recording-preview',
                    'hidden' => 'hidden',
                ]) .
                html_writer::tag('button', get_string('saverecording', 'assignsubmission_audio'), [
                    'type' => 'button',
                    'class' => 'btn btn-primary',
                    'data-action' => 'save',
                    'hidden' => 'hidden',
                ]) .
                html_writer::tag('button', get_string('discardrecording', 'assignsubmission_audio'), [
                    'type' => 'button',
                    'class' => 'btn btn-secondary',
                    'data-action' => 'discard',
                    'hidden' => 'hidden',
                ]) .
                html_writer::tag('p', '', [
                    'class' => 'assignsubmission-audio-recorder-status',
                    'role' => 'status',
                    'aria-live' => 'polite',
                ]),
            [
                    'class' => 'assignsubmission-audio-recorder',
                    'id' => $containerid,
                    'data-options' => json_encode($recorderoptions),
                    'aria-label' => get_string('recordaudio', 'assignsubmission_audio'),
            ]
        );
        $mform->addElement('html', $recordingcontrols);

        $PAGE->requires->js_call_amd('assignsubmission_audio/recorder', 'init', [$containerid]);
        return true;
    }

    /**
     * Save uploaded audio files into the submission file area.
     *
     * @param stdClass $submission The submission record.
     * @param stdClass $data Form data.
     * @return bool
     */
    public function save(stdClass $submission, stdClass $data) {
        $this->validate_audio_files($data->audio_filemanager ?? 0);
        file_postupdate_standard_filemanager(
            $data,
            'audio',
            $this->get_file_options(),
            $this->assignment->get_context(),
            'assignsubmission_audio',
            'submission_audio',
            $submission->id
        );
        return true;
    }

    /**
     * Remove the audio files associated with a submission.
     *
     * @param stdClass $submission The submission record.
     * @return bool
     */
    public function remove(stdClass $submission) {
        get_file_storage()->delete_area_files(
            $this->assignment->get_context()->id,
            'assignsubmission_audio',
            'submission_audio',
            $submission->id
        );
        return true;
    }

    /**
     * Return submitted audio files for export.
     *
     * @param stdClass $submission The submission record.
     * @param stdClass $user User record, unused.
     * @return array
     */
    public function get_files(stdClass $submission, stdClass $user) {
        $result = [];
        $files = get_file_storage()->get_area_files(
            $this->assignment->get_context()->id,
            'assignsubmission_audio',
            'submission_audio',
            $submission->id,
            'timemodified, id',
            false
        );
        foreach ($files as $file) {
            if (isset($submission->exportfullpath) && $submission->exportfullpath === false) {
                $result[$file->get_filename()] = $file;
            } else {
                $result[$file->get_filepath() . $file->get_filename()] = $file;
            }
        }
        return $result;
    }

    /**
     * Display a compact list of submitted audio files.
     *
     * @param stdClass $submission The submission record.
     * @param bool $showviewlink Whether to show a link to the full view.
     * @return string
     */
    public function view_summary(stdClass $submission, &$showviewlink) {
        $count = $this->count_files($submission->id);
        $showviewlink = $count > 0;
        if (!$count) {
            return '';
        }
        return get_string('countaudio', 'assignsubmission_audio', $count);
    }

    /**
     * Render submitted audio with HTML5 players in the grading view.
     *
     * @param stdClass $submission The submission record.
     * @return string
     */
    public function view(stdClass $submission) {
        $output = '';
        $files = get_file_storage()->get_area_files(
            $this->assignment->get_context()->id,
            'assignsubmission_audio',
            'submission_audio',
            $submission->id,
            'id',
            false
        );
        foreach ($files as $file) {
            $url = moodle_url::make_pluginfile_url(
                $this->assignment->get_context()->id,
                'assignsubmission_audio',
                'submission_audio',
                $submission->id,
                $file->get_filepath(),
                $file->get_filename()
            );
            $mimetype = $file->get_mimetype();
            if (strtolower(pathinfo($file->get_filename(), PATHINFO_EXTENSION)) === 'webm') {
                $mimetype = 'audio/webm';
            }
            $source = html_writer::empty_tag('source', [
                'src' => $url->out(false),
                'type' => $mimetype,
            ]);
            $player = html_writer::tag('audio', $source . get_string('audionotsupported', 'assignsubmission_audio'), [
                'controls' => 'controls',
                'preload' => 'none',
                'class' => 'assignsubmission-audio-player',
                'aria-label' => $file->get_filename(),
            ]);
            $downloadurl = moodle_url::make_pluginfile_url(
                $this->assignment->get_context()->id,
                'assignsubmission_audio',
                'submission_audio',
                $submission->id,
                $file->get_filepath(),
                $file->get_filename(),
                true
            );
            $output .= html_writer::div($player . html_writer::div(
                html_writer::link($downloadurl, get_string('downloadaudio', 'assignsubmission_audio')),
                'assignsubmission-audio-download'
            ), 'assignsubmission-audio-item');
        }
        return $output;
    }

    /**
     * Return whether this submission has no audio files.
     *
     * @param stdClass $submission The submission record.
     * @return bool
     */
    public function is_empty(stdClass $submission) {
        return $this->count_files($submission->id) === 0;
    }

    /**
     * Determine whether a pending submission contains an uploaded audio file.
     *
     * @param stdClass $data Submission form data.
     * @return bool
     */
    public function submission_is_empty(stdClass $data) {
        global $USER;

        if (empty($data->audio_filemanager)) {
            return true;
        }
        $files = get_file_storage()->get_area_files(
            context_user::instance($USER->id)->id,
            'user',
            'draft',
            $data->audio_filemanager,
            'id',
            false
        );
        return empty($files);
    }

    /**
     * Copy audio files when a student starts a new attempt based on the previous attempt.
     *
     * @param stdClass $sourcesubmission The previous submission.
     * @param stdClass $destsubmission The new submission.
     * @return bool
     */
    public function copy_submission(stdClass $sourcesubmission, stdClass $destsubmission) {
        $contextid = $this->assignment->get_context()->id;
        $files = get_file_storage()->get_area_files(
            $contextid,
            'assignsubmission_audio',
            'submission_audio',
            $sourcesubmission->id,
            'id',
            false
        );
        foreach ($files as $file) {
            get_file_storage()->create_file_from_storedfile(['itemid' => $destsubmission->id], $file);
        }
        return true;
    }

    /**
     * List the file areas used by this plugin.
     *
     * @return array
     */
    public function get_file_areas() {
        return ['submission_audio' => $this->get_name()];
    }

    /**
     * Return the web service parameters for an audio submission.
     *
     * @return array
     */
    public function get_external_parameters() {
        return [
            'audio_filemanager' => new external_value(
                PARAM_INT,
                'The id of a draft area containing audio files for this submission.',
                VALUE_OPTIONAL
            ),
        ];
    }

    /**
     * Return plugin configuration for web services.
     *
     * @return array
     */
    public function get_config_for_external() {
        return (array)$this->get_config();
    }

    /**
     * Count files in a submission's audio area.
     *
     * @param int $submissionid Submission ID.
     * @return int
     */
    private function count_files(int $submissionid): int {
        return count(get_file_storage()->get_area_files(
            $this->assignment->get_context()->id,
            'assignsubmission_audio',
            'submission_audio',
            $submissionid,
            'id',
            false
        ));
    }

    /**
     * Reject non-audio files even when submissions are saved outside the web form.
     *
     * @param int $draftitemid Draft area ID.
     */
    private function validate_audio_files(int $draftitemid): void {
        global $USER;

        if (!$draftitemid) {
            return;
        }

        $filetypes = new \core_form\filetypes_util();
        $files = get_file_storage()->get_area_files(
            context_user::instance($USER->id)->id,
            'user',
            'draft',
            $draftitemid,
            'id',
            false
        );
        foreach ($files as $file) {
            if (!$filetypes->is_allowed_file_type($file->get_filename(), ['audio', '.webm'])) {
                throw new moodle_exception('invalidfiletype', 'error', '', $file->get_filename());
            }
        }
    }
}
