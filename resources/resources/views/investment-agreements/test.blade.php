<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Investor Agreement Test</title>
    <style>
        body{font-family:system-ui,sans-serif;background:#f4f6f8;color:#17212b;padding:24px}
        main{max-width:760px;margin:auto;background:white;border:1px solid #e3e8ee;border-radius:18px;padding:28px}
        h1{font-size:25px}.muted{color:#5c6875}
        .agreement{white-space:pre-wrap;background:#f8fafc;border:1px solid #e5eaf0;padding:18px;border-radius:12px;max-height:360px;overflow:auto}
        label{display:block;font-weight:600;margin:18px 0 8px}
        input[type=text],input[type=password]{width:100%;box-sizing:border-box;padding:12px;border:1px solid #cbd5df;border-radius:9px;font:inherit}
        canvas{display:block;width:100%;height:180px;border:1px dashed #9aa8b6;border-radius:10px;touch-action:none;background:white}
        button{padding:11px 16px;border:0;border-radius:9px;background:#17212b;color:white;font:inherit;cursor:pointer;margin:8px 8px 0 0}
        button.secondary{background:#e9eef3;color:#17212b}
        #status{margin-top:16px;font-weight:600;white-space:pre-wrap;overflow-wrap:anywhere}
        .hint{font-size:13px;overflow-wrap:anywhere}
    </style>
</head>
<body>
<main>
    <h1>Investor Agreement</h1>
    <p class="muted">Local test page for the investor agreement signing process.</p>

    <label for="token">Investor Sanctum API token</label>
    <input id="token" type="password" autocomplete="off" placeholder="Paste the complete plaintext Sanctum token">
    <button type="button" id="loadAgreement">Load agreement</button>
    <p class="muted hint">The request will be sent to this page's host: <span id="apiOrigin"></span></p>

    <div id="agreement" class="agreement">Enter your full token, then click Load agreement.</div>

    <label for="signedName">Full legal name</label>
    <input id="signedName" type="text" maxlength="160" placeholder="Enter your full legal name">

    <label>Handwritten signature</label>
    <canvas id="signature" width="1400" height="360"></canvas>
    <button type="button" class="secondary" id="clear">Clear signature</button>

    <label><input type="checkbox" id="accepted"> I have read and agree to the agreement displayed above.</label>
    <button type="button" id="submit">Sign agreement</button>
    <div id="status" role="status"></div>
</main>

<script>
(() => {
    const roundId = @json($roundId);
    // Same-origin API requests: use the exact host and port serving this Blade page.
    const apiBase = window.location.origin;
    const tokenInput = document.getElementById('token');
    const agreementBox = document.getElementById('agreement');
    const status = document.getElementById('status');
    const canvas = document.getElementById('signature');
    const ctx = canvas.getContext('2d');

    document.getElementById('apiOrigin').textContent = apiBase;
    let agreementId = null;
    let signed = false;
    let drawing = false;
    let hasInk = false;

    ctx.lineWidth = 5;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    ctx.strokeStyle = '#17212b';

    function showStatus(message) { status.textContent = message; }

    async function api(path, options = {}) {
        const token = tokenInput.value.trim();
        const url = new URL(path, apiBase).toString();
        showStatus('Requesting: ' + url);
        try {
            return await fetch(url, {
                ...options,
                headers: {
                    'Accept': 'application/json',
                    'Authorization': 'Bearer ' + token,
                    ...(options.body ? {'Content-Type': 'application/json'} : {}),
                    ...(options.headers || {})
                }
            });
        } catch (error) {
            throw new Error(
                'Could not connect to the Laravel server.\n' +
                'Request URL: ' + url + '\n' +
                'Browser error: ' + error.message + '\n\n' +
                'Open this page on the same running host/port as your API. ' +
                'If using php artisan serve, keep that CMD window running.'
            );
        }
    }

    async function loadAgreement() {
        const token = tokenInput.value.trim();
        if (!token) {
            showStatus('Paste the complete plaintext Sanctum token first.');
            tokenInput.focus();
            return;
        }

        agreementId = null;
        signed = false;
        showStatus('Loading agreement…');
        agreementBox.textContent = 'Loading agreement…';

        try {
            const response = await api(
                `/api/v1/investment-agreements/equity-round/${encodeURIComponent(roundId)}`
            );
            const result = await response.json().catch(() => ({}));

            if (!response.ok) {
                throw new Error(
                    `API returned HTTP ${response.status}. ` +
                    (result.message || result.error || 'Could not load agreement.')
                );
            }

            // Supports Laravel's standard {data:{...}} response and a direct JSON response.
            const payload = result.data ?? result;
            const agreement = payload.agreement;
            if (!agreement || !agreement.id) {
                throw new Error('API responded, but no agreement was found in its JSON response.');
            }

            agreementId = agreement.id;
            agreementBox.textContent =
                (agreement.title || 'Investment Agreement') +
                '\n\nVersion: ' + (agreement.version ?? 'N/A') +
                '\n\n' + (agreement.body || agreement.content || 'Agreement text was empty.');
            signed = Boolean(payload.already_signed ?? payload.signed);

            showStatus(signed
                ? 'You have already signed this agreement.'
                : 'Agreement loaded successfully.');
        } catch (error) {
            agreementBox.textContent = 'Agreement could not be loaded.';
            showStatus(error.message || String(error));
        }
    }

    function getPoint(event) {
        const rect = canvas.getBoundingClientRect();
        return {
            x: (event.clientX - rect.left) * canvas.width / rect.width,
            y: (event.clientY - rect.top) * canvas.height / rect.height
        };
    }

    canvas.addEventListener('pointerdown', event => {
        drawing = true;
        canvas.setPointerCapture(event.pointerId);
        const point = getPoint(event);
        ctx.beginPath();
        ctx.moveTo(point.x, point.y);
    });

    canvas.addEventListener('pointermove', event => {
        if (!drawing) return;
        const point = getPoint(event);
        ctx.lineTo(point.x, point.y);
        ctx.stroke();
        hasInk = true;
    });

    ['pointerup', 'pointercancel', 'pointerleave'].forEach(name => {
        canvas.addEventListener(name, () => { drawing = false; });
    });

    document.getElementById('clear').addEventListener('click', () => {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        hasInk = false;
    });

    document.getElementById('loadAgreement').addEventListener('click', loadAgreement);

    document.getElementById('submit').addEventListener('click', async () => {
        if (!agreementId) {
            showStatus('Load the agreement first. Click Load agreement above.');
            return;
        }
        if (signed) {
            showStatus('This agreement has already been signed.');
            return;
        }
        const signedName = document.getElementById('signedName').value.trim();
        if (signedName.length < 3) {
            showStatus('Enter your full legal name.');
            return;
        }
        if (!hasInk) {
            showStatus('Please draw your signature.');
            return;
        }
        if (!document.getElementById('accepted').checked) {
            showStatus('Please accept the agreement first.');
            return;
        }

        showStatus('Submitting signature…');
        try {
            const response = await api('/api/v1/investment-agreements/sign', {
                method: 'POST',
                body: JSON.stringify({
                    agreement_id: agreementId,
                    signed_name: signedName,
                    signature_png: canvas.toDataURL('image/png'),
                    accepted: true
                })
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok) {
                throw new Error(`API returned HTTP ${response.status}. ` +
                    (result.message || result.error || 'Signature submission failed.'));
            }
            const payload = result.data ?? result;
            signed = true;
            showStatus((result.message || 'Agreement signed successfully.') +
                (payload.signature_id ? ' Signature ID: ' + payload.signature_id : ''));
        } catch (error) {
            showStatus(error.message || String(error));
        }
    });
})();
</script>
</body>
</html>
