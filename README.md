# Moodle Audio Submission Plugin

The `assignsubmission_audio` plugin allows Moodle students to upload or record audio files for an Assignment submission. Submitted audio can be played directly in the submission and grading views and downloaded when needed.

## Features

- Upload one or more audio files.
- Record audio using the browser microphone.
- Preview recordings before saving them.
- Play submitted recordings inline.
- Download submitted recordings.
- Set a maximum number of files and maximum file size per assignment.
- Enable audio submissions by default for new assignments.

## Requirements

- Moodle 5.0 or later.
- The Moodle Upload repository enabled for browser recording.
- A supported browser with microphone access.
- HTTPS. Localhost is also supported for development.

Browser recording requires `MediaRecorder` and `navigator.mediaDevices.getUserMedia()`.

## Installation

1. Copy the plugin directory into:

   ```text
   <moodle-root>/mod/assign/submission/audio
   ```

2. Log in to Moodle as an administrator.
3. Open **Site administration > Notifications** and complete the plugin upgrade.

Alternatively, run the Moodle upgrade command from the Moodle root:

```bash
php admin/cli/upgrade.php
```

## Configure the Plugin

Open:

```text
Site administration > Plugins > Activity modules > Assignment > Submission plugins > Audio submissions
```

Configure:

- **Enabled by default**: Enable audio submissions for newly created assignments.
- **Maximum audio files per submission**: Set the available file-count options.
- **Maximum audio file size**: Set the default maximum upload size.

Make sure the Moodle Upload repository is enabled under **Site administration > Plugins > Repositories > Manage repositories**.

## Enable an Assignment

1. Create or edit an Assignment.
2. Open **Submission types**.
3. Enable **Audio submissions**.
4. Set the maximum number of files and maximum file size.
5. Save the assignment.

## Upload Audio

1. Open the assignment submission page.
2. Use the Audio submissions file manager.
3. Select an audio file and add it to the submission.
4. Save or submit the assignment.

The plugin accepts Moodle audio file types and `.webm` recordings.

## Record Audio

1. Open the assignment submission page.
2. Click **Start recording**.
3. Allow microphone access if prompted.
4. Click **Stop recording** when finished.
5. Preview the recording.
6. Click **Save recording** to add it, or **Discard recording** to remove it.
7. Save or submit the assignment.

Recording is unavailable if the browser does not support microphone recording, the page is not secure, microphone access is denied, or the Upload repository is disabled.

## Viewing Submissions

Teachers and graders can play submitted recordings directly from the submission or grading view. Browsers that cannot play a file provide a download link.

## Privacy

Audio recordings are stored as files in Moodle's assignment submission file area. They are included in Moodle privacy exports and removed when the assignment submission context is deleted.

## Troubleshooting

### Recording does not start

- Open Moodle using HTTPS or localhost.
- Allow microphone access in the browser.
- Confirm that the browser supports `MediaRecorder`.
- Enable the Moodle Upload repository.
- Check that the assignment has not reached its maximum file count.

### The recording is rejected or too large

- Confirm that the file is an audio file or `.webm`.
- Reduce the recording length or file size.
- Check the assignment and Moodle site upload limits.

### The recording does not play

Try a supported codec such as OGG/Opus or WebM/Opus. Use the download link if the current browser does not support the recording format.

## License

GNU General Public License v3 or later. See [LICENSE](LICENSE).

## Author

Santosh Nagargoje  
<santosh.nag2217@gmail.com>
