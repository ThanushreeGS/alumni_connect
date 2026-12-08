
<?php
session_start();

require_once 'php/db.php';
require_once 'php/helpers.php';

require_login();

$uid = (int)$_SESSION['user_id'];
$callId = (int)($_GET['call_id'] ?? 0);
$role = $_GET['role'] ?? 'caller';
$with = (int)($_GET['with'] ?? 0);
$type = ($_GET['type'] ?? 'video') === 'audio' ? 'audio' : 'video';

if (!in_array($role, ['caller', 'callee'], true)) {
    exit('Invalid call role.');
}

// Start a new call
if (!$callId && $with) {
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Starting Call</title>
</head>
<body>
    <h2>Starting <?= e($type) ?> call...</h2>
    <p id="status">Creating your call...</p>

    <script>
    (async () => {
        try {
            const data = new FormData();
            data.append('action', 'start');
            data.append('with', <?= $with ?>);
            data.append('type', <?= json_encode($type) ?>);

            const response = await fetch('calls_api.php', {
                method: 'POST',
                body: data
            });

            const result = await response.json();

            if (result.ok) {
                location.replace(
                    'calls.php?call_id=' + result.call_id +
                    '&role=caller'
                );
            } else {
                document.getElementById('status').textContent =
                    result.error || 'Unable to start call.';
            }
        } catch (error) {
            document.getElementById('status').textContent =
                error.message;
        }
    })();
    </script>
</body>
</html>
<?php
exit;
}

if (!$callId) {
    exit('Missing call ID.');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">

<title>Alumni Connect Meet</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #0b1220;
    color: white;
}

.call-page {
    min-height: 100vh;
    padding: 25px;
    display: flex;
    flex-direction: column;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.header h2 {
    color: #c4b5fd;
}

#call-status {
    color: #cbd5e1;
    margin: 12px 0 20px;
    text-align: center;
}

.video-grid {
    flex: 1;
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 15px;
    min-height: 300px;
}

.video-box {
    position: relative;
    background: #1e293b;
    border-radius: 15px;
    overflow: hidden;
    min-height: 250px;
}

video {
    width: 100%;
    height: 100%;
    min-height: 250px;
    object-fit: cover;
    background: #111827;
}

.video-label {
    position: absolute;
    bottom: 15px;
    left: 15px;
    background: #0009;
    padding: 8px 14px;
    border-radius: 8px;
}

.call-controls {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 18px;
    flex-wrap: wrap;
    padding: 25px 10px;
}

.call-controls button {
    min-width: 125px;
    padding: 15px 22px;
    border: none;
    border-radius: 30px;
    cursor: pointer;
    background: #334155;
    color: white;
    font-weight: bold;
    font-size: 14px;
    transition: 0.2s;
}

.call-controls button:hover {
    background: #475569;
}

.call-controls button.active {
    background: #6d28d9;
}

.call-controls button.off {
    background: #b91c1c;
}

.call-controls .danger {
    background: #dc2626;
}

.call-controls .danger:hover {
    background: #b91c1c;
}

.notice {
    color: #94a3b8;
    text-align: center;
    font-size: 13px;
}

@media(max-width:650px) {
    .video-grid {
        grid-template-columns: 1fr;
    }

    .video-box {
        min-height: 220px;
    }

    .call-page {
        padding: 15px;
    }

    .call-controls button {
        min-width: 100px;
        padding: 13px 15px;
    }
}
</style>
</head>

<body>

<main class="call-page">

    <div class="header">
        <h2>Alumni Connect Meet</h2>
        <span>Meeting #<?= $callId ?></span>
    </div>

    <h3 id="call-title" style="text-align:center;">
        Connecting...
    </h3>

    <p id="call-status">
        Your camera and microphone are OFF.
        Turn them ON whenever you are ready.
    </p>

    <div class="video-grid">

        <div class="video-box">
            <video id="localVideo" autoplay muted playsinline></video>
            <span class="video-label">You</span>
        </div>

        <div class="video-box">
            <video id="remoteVideo" autoplay playsinline></video>
            <span class="video-label">Other participant</span>
        </div>

    </div>

    <div class="call-controls">

        <button id="mute" class="off">
            🔇 Unmute mic
        </button>

        <button id="camera" class="off">
            📷 Turn camera ON
        </button>

        <button id="end" class="danger">
            📞 End call
        </button>

    </div>

    <p class="notice">
        Your camera and microphone start OFF.
        Click the buttons to enable them.
        Use localhost or HTTPS.
    </p>

</main>

<script>
const callId = <?= $callId ?>;
const callRole = <?= json_encode($role) ?>;
const uid = <?= $uid ?>;

let pc = null;

let audioTrack = null;
let videoTrack = null;

let audioSender = null;
let videoSender = null;

let localPreview = new MediaStream();

let lastSignal = 0;
let remoteReady = false;
let queuedCandidates = [];
let pollTimer = null;
let ending = false;

let callType = 'video';

const statusEl = document.getElementById('call-status');
const titleEl = document.getElementById('call-title');

const local = document.getElementById('localVideo');
const remote = document.getElementById('remoteVideo');

const muteButton = document.getElementById('mute');
const cameraButton = document.getElementById('camera');
const endButton = document.getElementById('end');

const config = {
    iceServers: [
        {
            urls: 'stun:stun.l.google.com:19302'
        }
    ]
};

async function post(data) {
    const form = new FormData();

    Object.entries(data).forEach(([key, value]) => {
        form.append(key, value);
    });

    const response = await fetch('calls_api.php', {
        method: 'POST',
        body: form
    });

    if (!response.ok) {
        throw new Error('Server request failed.');
    }

    return response.json();
}

async function signal(type, payload) {
    const result = await post({
        action: 'signal',
        call_id: callId,
        signal_type: type,
        payload: JSON.stringify(payload)
    });

    if (result.ok === false) {
        throw new Error(result.error || 'Signaling failed.');
    }

    return result;
}

function showMediaError(error, device) {
    console.error(device + ' error:', error);

    let message = '';

    if (error.name === 'NotAllowedError' ||
        error.name === 'PermissionDeniedError') {
        message = device +
            ' permission denied. Allow access in Chrome site settings.';
    }
    else if (error.name === 'NotFoundError') {
        message = 'No ' + device.toLowerCase() +
            ' device was found.';
    }
    else if (error.name === 'NotReadableError') {
        message = device +
            ' is being used by another application.';
    }
    else if (error.name === 'OverconstrainedError') {
        message = 'Your ' + device.toLowerCase() +
            ' does not support the requested settings.';
    }
    else {
        message = error.message || 'Unable to access ' + device + '.';
    }

    statusEl.textContent = message;
}

function updateMicButton(enabled) {
    if (enabled) {
        muteButton.textContent = '🎙️ Mute mic';
        muteButton.classList.remove('off');
        muteButton.classList.add('active');
    } else {
        muteButton.textContent = '🔇 Unmute mic';
        muteButton.classList.remove('active');
        muteButton.classList.add('off');
    }
}

function updateCameraButton(enabled) {
    if (enabled) {
        cameraButton.textContent = '📷 Turn camera OFF';
        cameraButton.classList.remove('off');
        cameraButton.classList.add('active');
    } else {
        cameraButton.textContent = '📷 Turn camera ON';
        cameraButton.classList.remove('active');
        cameraButton.classList.add('off');
    }
}

// Turn microphone ON or OFF
async function toggleMicrophone() {
    if (ending || !pc) return;

    try {
        if (audioTrack) {
            audioTrack.stop();
            await audioSender.replaceTrack(null);

            audioTrack = null;

            updateMicButton(false);
            statusEl.textContent = 'Microphone is OFF.';
            return;
        }

        const stream = await navigator.mediaDevices.getUserMedia({
            audio: true,
            video: false
        });

        audioTrack = stream.getAudioTracks()[0];

        await audioSender.replaceTrack(audioTrack);

        updateMicButton(true);
        statusEl.textContent = 'Microphone is ON.';

    } catch (error) {
        showMediaError(error, 'Microphone');
        updateMicButton(false);
    }
}

// Turn camera ON or OFF
async function toggleCamera() {
    if (ending || !pc || callType !== 'video') return;

    try {
        if (videoTrack) {
            videoTrack.stop();

            await videoSender.replaceTrack(null);

            localPreview.removeTrack(videoTrack);
            videoTrack = null;

            local.srcObject = localPreview;

            updateCameraButton(false);
            statusEl.textContent = 'Camera is OFF.';
            return;
        }

        const stream = await navigator.mediaDevices.getUserMedia({
            video: {
                width: { ideal: 1280 },
                height: { ideal: 720 },
                facingMode: 'user'
            },
            audio: false
        });

        videoTrack = stream.getVideoTracks()[0];

        await videoSender.replaceTrack(videoTrack);

        localPreview.addTrack(videoTrack);
        local.srcObject = localPreview;

        await local.play();

        updateCameraButton(true);
        statusEl.textContent = 'Camera is ON.';

    } catch (error) {
        showMediaError(error, 'Camera');
        updateCameraButton(false);
    }
}

async function init() {
    try {
        if (!navigator.mediaDevices ||
            !navigator.mediaDevices.getUserMedia) {
            throw new Error(
                'Camera API unavailable. Open this page using localhost or HTTPS.'
            );
        }

        const metaResponse = await fetch(
            'calls_api.php?action=poll&call_id=' + callId
        );

        const meta = await metaResponse.json();

        if (!meta.call) {
            throw new Error(
                'Call not found or you are not a participant.'
            );
        }

        if (!['ringing', 'accepted'].includes(meta.call.status)) {
            throw new Error('This call is no longer active.');
        }

        callType = meta.call.call_type;

        titleEl.textContent = callType.toUpperCase() + ' CALL';

        // Hide camera button for audio calls
        if (callType === 'audio') {
            cameraButton.style.display = 'none';
        }

        // Both devices start OFF.
        // No camera or microphone permission is requested here.

        pc = new RTCPeerConnection(config);

        // Create send/receive channels before creating the offer.
        audioSender = pc.addTransceiver('audio', {
            direction: 'sendrecv'
        }).sender;

        if (callType === 'video') {
            videoSender = pc.addTransceiver('video', {
                direction: 'sendrecv'
            }).sender;
        }

        pc.ontrack = event => {
            if (event.streams && event.streams[0]) {
                remote.srcObject = event.streams[0];
                remote.play().catch(console.error);
            }
        };

        pc.onicecandidate = event => {
            if (event.candidate) {
                signal('ice', event.candidate.toJSON())
                    .catch(console.error);
            }
        };

        pc.onconnectionstatechange = () => {
            if (!pc) return;

            statusEl.textContent =
                'Connection: ' + pc.connectionState;
        };

        pc.oniceconnectionstatechange = () => {
            console.log('ICE:', pc.iceConnectionState);
        };

        // Caller creates offer
        if (callRole === 'caller') {
            const offer = await pc.createOffer();

            await pc.setLocalDescription(offer);

            await signal('offer', offer);

            statusEl.textContent =
                'Calling... camera and microphone are OFF.';
        }

        // Receiver accepts call
        else {
            const result = await post({
                action: 'accept',
                call_id: callId
            });

            if (!result.ok) {
                throw new Error('Unable to accept this call.');
            }

            statusEl.textContent =
                'Call accepted. Camera and microphone are OFF.';
        }

        pollTimer = setInterval(poll, 1000);

    } catch (error) {
        console.error(error);
        statusEl.textContent = error.message ||
            'Unable to initialize the call.';
    }
}

async function poll() {
    if (!pc || ending) return;

    try {
        const response = await fetch(
            'calls_api.php?action=poll&call_id=' +
            callId + '&after=' + lastSignal
        );

        const data = await response.json();

        if (!data.call) {
            statusEl.textContent = 'Call not found.';
            return;
        }

        if (['ended', 'rejected', 'missed'].includes(
            data.call.status
        )) {
            statusEl.textContent =
                'Call ' + data.call.status + '.';

            cleanup(false);
            return;
        }

        for (const item of data.signals) {
            lastSignal = Number(item.signal_id);

            const payload = JSON.parse(item.payload);

            if (
                item.signal_type === 'offer' &&
                callRole === 'callee'
            ) {
                if (pc.signalingState !== 'stable') continue;

                await pc.setRemoteDescription(payload);

                remoteReady = true;

                for (const candidate of queuedCandidates) {
                    await pc.addIceCandidate(candidate);
                }

                queuedCandidates = [];

                const answer = await pc.createAnswer();

                await pc.setLocalDescription(answer);

                await signal('answer', answer);
            }

            else if (
                item.signal_type === 'answer' &&
                callRole === 'caller'
            ) {
                if (pc.signalingState !== 'have-local-offer') {
                    continue;
                }

                await pc.setRemoteDescription(payload);

                remoteReady = true;

                for (const candidate of queuedCandidates) {
                    await pc.addIceCandidate(candidate);
                }

                queuedCandidates = [];
            }

            else if (item.signal_type === 'ice') {
                if (remoteReady) {
                    await pc.addIceCandidate(payload);
                } else {
                    queuedCandidates.push(payload);
                }
            }
        }

    } catch (error) {
        console.error('Polling error:', error);
    }
}

async function cleanup(send = true) {
    if (ending) return;

    ending = true;

    if (pollTimer) {
        clearInterval(pollTimer);
    }

    if (send) {
        try {
            await post({
                action: 'end',
                call_id: callId
            });
        } catch (error) {
            console.error(error);
        }
    }

    if (audioTrack) {
        audioTrack.stop();
        audioTrack = null;
    }

    if (videoTrack) {
        videoTrack.stop();
        videoTrack = null;
    }

    if (pc) {
        pc.close();
    }

    local.srcObject = null;
    remote.srcObject = null;

    statusEl.textContent = 'Call ended.';

    setTimeout(() => {
        location.href = 'messages.php';
    }, 700);
}

// Button events
muteButton.addEventListener('click', toggleMicrophone);
cameraButton.addEventListener('click', toggleCamera);
endButton.addEventListener('click', () => cleanup(true));

// Initial button state
updateMicButton(false);
updateCameraButton(false);

init();
</script>

</body>
</html>
