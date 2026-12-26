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

namespace assignsubmission_audio;

use mod_assign_test_generator;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/assign/tests/generator.php');

/**
 * Tests for the audio assignment submission plugin.
 *
 * @package    assignsubmission_audio
 * @copyright  2026 Santosh Nagargoje <santosh.nag2217@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversDefaultClass \assign_submission_audio
 */
final class locallib_test extends \advanced_testcase {
    use mod_assign_test_generator;

    /**
     * Existing assignments retain their configured file count as the form default.
     *
     * @covers ::get_settings
     */
    public function test_settings_default_to_existing_assignment_file_count(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $assign = $this->create_instance($course, [
            'assignsubmission_audio_enabled' => 1,
            'assignsubmission_audio_maxfiles' => 2,
            'assignsubmission_audio_maxsizebytes' => 1048576,
        ]);
        $plugin = $assign->get_submission_plugin_by_type('audio');
        $mform = new \MoodleQuickForm('test', 'post', '');

        $plugin->get_settings($mform);
        $mform->setDefaults([]);

        $this->assertSame([2], $mform->getElement('assignsubmission_audio_maxfiles')->getValue());
    }

    /**
     * Verify uploads are saved and exposed as playable audio to graders.
     *
     * @covers ::submission_is_empty
     * @covers ::save
     * @covers ::is_empty
     * @covers ::view
     * @covers ::remove
     */
    public function test_audio_submission_is_saved_rendered_and_removed(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $assign = $this->create_instance($course, [
            'assignsubmission_audio_enabled' => 1,
            'assignsubmission_audio_maxfiles' => 2,
            'assignsubmission_audio_maxsizebytes' => 1048576,
        ]);
        $this->setUser($student);

        $submission = $assign->get_user_submission($student->id, true);
        $draftitemid = file_get_unused_draft_itemid();
        $filestorage = get_file_storage();
        $filestorage->create_file_from_string((object)[
            'contextid' => \context_user::instance($student->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftitemid,
            'filepath' => '/',
            'filename' => 'recording.mp3',
            'mimetype' => 'audio/mpeg',
        ], 'test audio data');
        $filestorage->create_file_from_string((object)[
            'contextid' => \context_user::instance($student->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftitemid,
            'filepath' => '/',
            'filename' => 'recording-2.mp3',
            'mimetype' => 'audio/mpeg',
        ], 'second test audio data');

        $plugin = $assign->get_submission_plugin_by_type('audio');
        $this->assertFalse($plugin->submission_is_empty((object)['audio_filemanager' => $draftitemid]));
        $plugin->save($submission, (object)['audio_filemanager' => $draftitemid]);

        $this->assertFalse($plugin->is_empty($submission));
        $rendered = $plugin->view($submission);
        $this->assertStringContainsString('<audio', $rendered);
        $this->assertSame(2, substr_count($rendered, '<audio'));
        $this->assertSame(2, substr_count($rendered, 'preload="none"'));
        $this->assertStringContainsString('type="audio/mpeg"', $rendered);
        $this->assertStringContainsString('recording.mp3', $rendered);
        $this->assertStringContainsString('recording-2.mp3', $rendered);
        $this->assertStringContainsString('/pluginfile.php/', $rendered);

        $plugin->remove($submission);
        $this->assertTrue($plugin->is_empty($submission));
    }

    /**
     * Ensure a non-audio file cannot be saved through a direct plugin call.
     *
     * @covers ::save
     */
    public function test_non_audio_submission_file_is_rejected(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $assign = $this->create_instance($course, [
            'assignsubmission_audio_enabled' => 1,
            'assignsubmission_audio_maxfiles' => 1,
            'assignsubmission_audio_maxsizebytes' => 1048576,
        ]);
        $this->setUser($student);

        $submission = $assign->get_user_submission($student->id, true);
        $draftitemid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_string((object)[
            'contextid' => \context_user::instance($student->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftitemid,
            'filepath' => '/',
            'filename' => 'not-audio.txt',
        ], 'not audio');

        $plugin = $assign->get_submission_plugin_by_type('audio');
        $this->expectException(\moodle_exception::class);
        $plugin->save($submission, (object)['audio_filemanager' => $draftitemid]);
    }

    /**
     * Verify browser-recorded WebM audio can be saved and played as audio.
     *
     * @covers ::save
     * @covers ::view
     */
    public function test_webm_recording_is_saved_and_rendered_as_audio(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $assign = $this->create_instance($course, [
            'assignsubmission_audio_enabled' => 1,
            'assignsubmission_audio_maxfiles' => 1,
            'assignsubmission_audio_maxsizebytes' => 1048576,
        ]);
        $this->setUser($student);

        $submission = $assign->get_user_submission($student->id, true);
        $draftitemid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_string((object)[
            'contextid' => \context_user::instance($student->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftitemid,
            'filepath' => '/',
            'filename' => 'audio-recording.webm',
            'mimetype' => 'video/webm',
        ], 'test webm audio data');

        $plugin = $assign->get_submission_plugin_by_type('audio');
        $plugin->save($submission, (object)['audio_filemanager' => $draftitemid]);

        $this->assertStringContainsString('type="audio/webm"', $plugin->view($submission));
    }
}
