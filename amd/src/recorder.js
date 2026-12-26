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
 * Audio recording controls for assignment submissions.
 *
 * @module     assignsubmission_audio/recorder
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {eventTypes, notifyUploadChanged, notifyUploadCompleted, notifyUploadStarted} from 'core_form/events';

/**
 * Initialize the audio recorder.
 *
 * @param {string} containerid ID of the recorder container.
 */
export const init = (containerid) => {
    const root = document.getElementById(containerid);
    if (!root) {
        throw new Error('Audio recorder container was not found.');
    }
    const options = JSON.parse(root.dataset.options);

    const startButton = root.querySelector('[data-action="start"]');
    const stopButton = root.querySelector('[data-action="stop"]');
    const saveButton = root.querySelector('[data-action="save"]');
    const discardButton = root.querySelector('[data-action="discard"]');
    const player = root.querySelector('audio');
    const status = root.querySelector('.assignsubmission-audio-recorder-status');
    let mediaRecorder = null;
    let stream = null;
    let chunks = [];
    let recordedSize = 0;
    let recordingBlob = null;
    let recordingUrl = null;
    let tooLarge = false;
    let filecount = options.filecount;
    let filemanagerChangePending = false;
    let ownUploadChange = false;

    const setStatus = (message) => {
        status.textContent = message;
    };

    const stopTracks = () => {
        if (stream) {
            stream.getTracks().forEach((track) => track.stop());
            stream = null;
        }
    };

    const updateStartButton = () => {
        startButton.disabled = options.maxfiles > 0 && filecount >= options.maxfiles;
        if (startButton.disabled) {
            setStatus(options.strings.maxfilesreached);
        } else if (status.textContent === options.strings.maxfilesreached) {
            setStatus('');
        }
    };

    const filemanager = document.getElementById(`filemanager-${options.clientid}`);
    const filemanagerInput = document.getElementById(options.clientid);
    if (filemanager && filemanagerInput) {
        const updateFilecount = () => {
            if (!filemanagerChangePending || filemanager.classList.contains('fm-updating')) {
                return;
            }
            filemanagerChangePending = false;
            filecount = filemanager.querySelectorAll('.fp-content .fp-file').length;
            updateStartButton();
        };
        const observer = new MutationObserver(updateFilecount);
        observer.observe(filemanager, {
            attributes: true,
            attributeFilter: ['class'],
            childList: true,
            subtree: true,
        });
        filemanagerInput.addEventListener(eventTypes.uploadChanged, () => {
            if (ownUploadChange) {
                ownUploadChange = false;
                return;
            }
            filemanagerChangePending = true;
            updateFilecount();
        });
    }

    const clearRecording = () => {
        if (recordingUrl) {
            URL.revokeObjectURL(recordingUrl);
            recordingUrl = null;
        }
        recordingBlob = null;
        player.removeAttribute('src');
        player.load();
        player.hidden = true;
        saveButton.hidden = true;
        discardButton.hidden = true;
        chunks = [];
        updateStartButton();
    };

    const reportRecordingReady = () => {
        stopTracks();
        stopButton.hidden = true;
        startButton.hidden = false;

        if (tooLarge) {
            clearRecording();
            setStatus(options.strings.recordingtoolarge);
            return;
        }

        const type = mediaRecorder.mimeType || (chunks[0] && chunks[0].type) || 'audio/webm';
        recordingBlob = new Blob(chunks, {type});
        if (!recordingBlob.size) {
            clearRecording();
            setStatus(options.strings.recordingfailed);
            return;
        }
        if (options.maxbytes > 0 && recordedSize > options.maxbytes) {
            clearRecording();
            setStatus(options.strings.recordingtoolarge);
            return;
        }

        recordingUrl = URL.createObjectURL(recordingBlob);
        player.src = recordingUrl;
        player.hidden = false;
        saveButton.hidden = false;
        discardButton.hidden = false;
        setStatus(options.strings.recordingready);
    };

    const startRecording = async() => {
        if (window.isSecureContext === false) {
            setStatus(options.strings.recordinginsecure);
            return;
        }

        if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function' ||
                typeof window.MediaRecorder === 'undefined') {
            setStatus(options.strings.recordingunsupported);
            return;
        }

        if (options.maxfiles > 0 && filecount >= options.maxfiles) {
            updateStartButton();
            return;
        }

        clearRecording();
        startButton.disabled = true;
        try {
            stream = await navigator.mediaDevices.getUserMedia({audio: true});
            const types = [
                'audio/ogg;codecs=opus',
                'audio/webm;codecs=opus',
                'audio/mp4;codecs=mp4a.40.2',
                'audio/webm',
                'audio/ogg',
                'audio/mp4',
            ];
            const type = types.find((candidate) => window.MediaRecorder.isTypeSupported(candidate));
            mediaRecorder = new window.MediaRecorder(stream, type ? {mimeType: type} : undefined);
            chunks = [];
            recordedSize = 0;
            tooLarge = false;
            mediaRecorder.addEventListener('dataavailable', (event) => {
                if (event.data.size) {
                    chunks.push(event.data);
                    recordedSize += event.data.size;
                    if (options.maxbytes > 0 && recordedSize > options.maxbytes) {
                        tooLarge = true;
                        if (mediaRecorder.state !== 'inactive') {
                            mediaRecorder.stop();
                        }
                    }
                }
            });
            mediaRecorder.addEventListener('stop', reportRecordingReady, {once: true});
            mediaRecorder.addEventListener('error', () => {
                stopTracks();
                startButton.hidden = false;
                stopButton.hidden = true;
                startButton.disabled = false;
                setStatus(options.strings.recordingfailed);
            }, {once: true});
            mediaRecorder.start(1000);
            startButton.hidden = true;
            stopButton.hidden = false;
            setStatus(options.strings.recording);
        } catch (error) {
            stopTracks();
            startButton.disabled = false;
            setStatus(options.strings.recordingfailed);
            window.console.error('Unable to start audio recording.', error);
        }
    };

    const uploadRecording = async() => {
        if (!recordingBlob) {
            return;
        }
        if (options.maxfiles > 0 && filecount >= options.maxfiles) {
            updateStartButton();
            return;
        }

        const extensionByType = {
            'audio/ogg': 'ogg',
            'audio/webm': 'webm',
            'audio/mp4': 'm4a',
        };
        const mimetype = recordingBlob.type.split(';')[0];
        const extension = extensionByType[mimetype] || 'webm';
        const timestamp = new Date().toISOString().replace(/[:.]/g, '-');
        const filename = `audio-recording-${timestamp}.${extension}`;
        const formData = new FormData();
        formData.append('repo_upload_file', recordingBlob, filename);
        formData.append('sesskey', M.cfg.sesskey);
        formData.append('repo_id', options.repositoryid);
        formData.append('itemid', options.itemid);
        formData.append('ctx_id', options.contextid);
        formData.append('env', 'filemanager');
        formData.append('savepath', '/');
        formData.append('title', filename);
        formData.append('maxbytes', options.maxbytes);
        formData.append('areamaxbytes', -1);
        options.acceptedtypes.forEach((type) => formData.append('accepted_types[]', type));

        saveButton.disabled = true;
        discardButton.disabled = true;
        setStatus(options.strings.uploading);
        await notifyUploadStarted(options.clientid);

        const request = new XMLHttpRequest();
        request.open('POST', `${M.cfg.wwwroot}/repository/repository_ajax.php?action=upload`);
        request.addEventListener('load', () => {
            try {
                let result;
                try {
                    result = JSON.parse(request.responseText);
                } catch (error) {
                    throw new Error(options.strings.uploadfailed);
                }
                if (request.status < 200 || request.status >= 300 || result.error) {
                    throw new Error(result.error || options.strings.uploadfailed);
                }
                filecount++;
                ownUploadChange = true;
                notifyUploadChanged(options.clientid);
                clearRecording();
                setStatus(options.strings.recordinguploaded);
            } catch (error) {
                setStatus(error.message || options.strings.recordingfailed);
            } finally {
                saveButton.disabled = false;
                discardButton.disabled = false;
                notifyUploadCompleted(options.clientid);
            }
        });
        request.addEventListener('error', () => {
            setStatus(options.strings.uploadfailed);
            saveButton.disabled = false;
            discardButton.disabled = false;
            notifyUploadCompleted(options.clientid);
        });
        request.send(formData);
    };

    startButton.addEventListener('click', startRecording);
    stopButton.addEventListener('click', () => {
        if (mediaRecorder && mediaRecorder.state !== 'inactive') {
            mediaRecorder.stop();
        }
    });
    saveButton.addEventListener('click', uploadRecording);
    discardButton.addEventListener('click', () => {
        clearRecording();
        setStatus('');
    });
    updateStartButton();
};
