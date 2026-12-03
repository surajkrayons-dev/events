'use strict';

const entryForm = document.querySelector('[data-entry-scanner]');
const entryField = entryForm.elements.reference;
const entryResult = entryForm.querySelector('[data-entry-result]');
const entryButton = entryForm.querySelector('[type="submit"]');
const camera = entryForm.querySelector('[data-camera-toggle]');
const video = entryForm.querySelector('video');
const canvas = document.createElement('canvas');
const context = canvas.getContext('2d', { willReadFrequently: true });
let stream;
let scanTimer;
let lastCode = '';

function showEntry(message, state = '') {
    entryResult.hidden = false;
    entryResult.dataset.state = state;
    entryResult.textContent = message;
}

entryForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (entryButton.disabled) return;

    const body = new FormData(entryForm);
    entryButton.disabled = true;
    showEntry('Checking pass…');
    try {
        const response = await fetch(entryForm.action, { method: 'POST', body, headers: { Accept: 'application/json' } });
        if (!response.ok) {
            showEntry(response.status === 404 ? 'Pass unavailable for this event.' : response.status === 422
                ? 'Enter the code printed below the QR.' : 'Could not check in. Try again or sign in again.', 'error');
            if (response.status === 404 || response.status === 422) entryField.value = '';
            return;
        }
        const result = await response.json();
        showEntry([result.message, result.attendee, result.event, result.time].filter(Boolean).join(' · '), result.granted ? 'success' : 'duplicate');
        entryField.value = '';
    } catch {
        showEntry('Connection lost. Submit the code again to confirm entry status.', 'error');
    } finally {
        entryButton.disabled = false;
        if (!stream) {
            // Keep keyboard-mode scanners ready for the next guest.
            entryField.focus();
            entryField.select();
        }
    }
});

function stopCamera() {
    clearInterval(scanTimer);
    stream?.getTracks().forEach((track) => track.stop());
    stream = null;
    video.srcObject = null;
    video.hidden = true;
    camera.textContent = 'Start QR camera';
    lastCode = '';
}

if (navigator.mediaDevices?.getUserMedia && typeof jsQR === 'function' && context) {
    camera.hidden = false;
    camera.addEventListener('click', async () => {
        if (stream) {
            stopCamera();
            return;
        }
        camera.disabled = true;
        try {
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } } });
            video.srcObject = stream;
            video.hidden = false;
            await video.play();
            camera.textContent = 'Stop camera';
            scanTimer = setInterval(() => {
                if (!video.videoWidth || entryButton.disabled) return;
                canvas.width = Math.min(720, video.videoWidth);
                canvas.height = Math.round(video.videoHeight * canvas.width / video.videoWidth);
                context.drawImage(video, 0, 0, canvas.width, canvas.height);
                const pixels = context.getImageData(0, 0, canvas.width, canvas.height);
                const decoded = jsQR(pixels.data, pixels.width, pixels.height, { inversionAttempts: 'dontInvert' });
                if (decoded && decoded.data !== lastCode) {
                    lastCode = decoded.data;
                    entryField.value = decoded.data;
                    entryForm.requestSubmit();
                } else if (!decoded) {
                    lastCode = '';
                }
            }, 220);
        } catch {
            stopCamera();
            showEntry('Camera unavailable. Enter the pass code or use a USB scanner.', 'error');
        } finally {
            camera.disabled = false;
        }
    });
    window.addEventListener('pagehide', stopCamera);
}
