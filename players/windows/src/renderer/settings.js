import { syncLabels } from '/sync-labels.js';

const $ = id => document.getElementById(id);
const controls = window.player;
let state, displayOptionsKey;
let settingsDirty = false, repairing = false, activating = false;

const displayLabel = display => `${display.label} · ${display.width} × ${display.height}`;

function updateDisplay(next) {
    const select = $('display');
    const savedId = next.settings.displayId;
    const savedValue = savedId === null ? 'auto' : String(savedId);
    const unavailable = typeof savedId === 'number' && !next.displays.some(display => display.id === savedId);
    const optionsKey = JSON.stringify([next.displays, unavailable ? savedId : null]);
    if (displayOptionsKey !== optionsKey) {
        const previous = select.value;
        const options = [
            new Option('Automatic (prefer an extended display)', 'auto'),
            new Option('Primary display', 'primary'),
            ...next.displays.map(display => new Option(displayLabel(display) + (display.primary ? ' (current primary)' : ''), display.id)),
        ];
        if (unavailable) options.push(new Option('Saved display unavailable (using primary)', savedValue));
        select.replaceChildren(...options);
        select.value = settingsDirty && options.some(option => option.value === previous) ? previous : savedValue;
        displayOptionsKey = optionsKey;
    }
    if (!settingsDirty) select.value = savedValue;
    const active = next.displays.find(display => display.id === next.playbackDisplayId);
    if (active) $('display-hint').textContent = 'Current playlist display is ' + displayLabel(active) + '.';
}

function update(next) {
    state = next;
    const needsActivation = !next.configured || next.playback.state === 'reactivation_required';
    $('setup').hidden = !needsActivation && !repairing;
    $('cancel-repair').hidden = needsActivation || !repairing;
    $('activate').disabled = activating || (next.configured && !next.operatorUnlocked);
    $('unlock-form').hidden = next.operatorUnlocked;
    $('settings-form').hidden = !next.operatorUnlocked;
    for (const id of ['sync', 'restart', 'repair']) $(id).disabled = !next.operatorUnlocked;
    $('sync').disabled ||= needsActivation;
    $('repair').disabled ||= needsActivation;

    const rows = {
        Device: next.deviceId ?? 'Not paired', CMS: next.cmsUrl || 'Not configured',
        Connection: next.online ? 'Online' : 'Offline', Schedule: next.playback.schedule?.name ?? 'None',
        Playlist: next.playback.layout?.name ?? 'None', Revision: next.revision ?? 'None',
        Update: syncLabels[next.syncProgress?.phase] ?? 'Idle', 'Last successful sync': next.lastSync ?? 'Never',
        'Cache size': (next.cacheBytes / 1024 ** 2).toFixed(1) + ' MiB', Version: next.version,
        'Last error': next.lastError ?? 'None',
    };
    $('status').replaceChildren(...Object.entries(rows).map(([name, value]) => {
        const row = document.createElement('div');
        const term = document.createElement('dt'), description = document.createElement('dd');
        term.textContent = name;
        description.textContent = value;
        row.append(term, description);
        return row;
    }));
    if (!settingsDirty) {
        $('kiosk').checked = next.settings.kiosk;
        $('top').checked = next.settings.alwaysOnTop;
        $('autostart').checked = next.settings.autoStart;
        $('muted').checked = next.settings.muted;
        $('volume').value = next.settings.volume;
        $('canvas-fit').value = next.settings.canvasFit;
    }
    updateDisplay(next);
}

async function run(promise, errorId = 'operation-error') {
    const result = await promise;
    $(errorId).textContent = result.ok ? '' : result.error.replaceAll('_', ' ');
    return result;
}

$('activation').onsubmit = async event => {
    event.preventDefault();
    if ($('activate').disabled) return;
    activating = true;
    $('activate').disabled = true;
    try {
        const result = await run(controls.activate({ origin: $('origin').value.trim(), code: $('code').value.trim() }), 'activation-error');
        if (result.ok) {
            repairing = false;
            $('setup').hidden = true;
        }
    } finally {
        $('code').value = '';
        activating = false;
        $('activate').disabled = state.configured && !state.operatorUnlocked;
    }
};
$('close').onclick = () => controls.closeSettings();
$('unlock-form').onsubmit = async event => {
    event.preventDefault();
    await run(controls.unlock($('unlock-pin').value));
    $('unlock-pin').value = '';
};
$('settings-form').oninput = () => { settingsDirty = true; };
$('settings-form').onsubmit = async event => {
    event.preventDefault();
    const fields = $('settings-fields');
    if (fields.disabled) return;
    const input = {
        kiosk: $('kiosk').checked,
        alwaysOnTop: $('top').checked,
        autoStart: $('autostart').checked,
        muted: $('muted').checked,
        volume: Number($('volume').value),
        canvasFit: $('canvas-fit').value,
    };
    const selected = $('display').value;
    if (selected === 'auto') input.displayId = null;
    else if (selected === 'primary') input.displayId = 'primary';
    else if (state.displays.some(display => String(display.id) === selected)) input.displayId = Number(selected);
    if ($('new-pin').value) input.pin = $('new-pin').value;
    fields.disabled = true;
    settingsDirty = true;
    try {
        const result = await run(controls.settings(input));
        if (result.ok) settingsDirty = false;
    } finally {
        $('new-pin').value = '';
        fields.disabled = false;
    }
};
$('sync').onclick = () => run(controls.sync());
$('restart').onclick = () => run(controls.restart());
$('repair').onclick = () => {
    if (!confirm('Re-pair with a newly issued code? The current identity will be replaced only after successful secure storage.')) return;
    repairing = true;
    $('origin').value = state.cmsUrl;
    update(state);
    $('origin').focus();
};
$('cancel-repair').onclick = () => {
    repairing = false;
    $('code').value = '';
    $('activation-error').textContent = '';
    update(state);
};
const unsubscribe = controls.onState(update);
window.addEventListener('beforeunload', unsubscribe);
void controls.status().then(result => { if (result.ok) update(result.value); });
