import { DevicePlayback, videoReady } from '/playback/device-engine.js';
import { PlaybackEngine } from '/playback/vendor/studio-playback.js';
import { PlaybackRenderer } from '/playback/vendor/studio-playback-renderer.js';
import { PlayerMetadataQueue } from '/playback/metadata.js';
const $ = id => document.getElementById(id);
let state, engine, renderer, pool, key, layout, latestPlayback=null,reporting=false,reportedKey=null, settingsDirty = false, repairing = false, audioVersion = 0;
let displayOptionsKey;
const syncLabels = {
    preparing: 'Memeriksa cache playlist',
    downloading: 'Mengunduh paket playlist',
    verifying: 'Memverifikasi playlist',
    ready: 'Paket playlist siap',
    failed: 'Sinkronisasi gagal. Player akan mencoba lagi.',
};
const formatSize = bytes => bytes >= 1024 ** 2
    ? (bytes / 1024 ** 2).toFixed(1) + ' MiB'
    : bytes >= 1024 ? (bytes / 1024).toFixed(1) + ' KiB' : bytes + ' B';
function updateDownload(progress, staging) {
    const active = staging && progress && !['ready', 'failed'].includes(progress.phase);
    $('content-download').hidden = !active;
    if (!active) return;
    const label = syncLabels[progress.phase];
    const phase = $('content-download-phase');
    if (phase.textContent !== label) phase.textContent = label;
    const downloading = progress.phase === 'downloading' && progress.total > 0;
    const bar = $('content-download-bar');
    if (downloading) {
        bar.max = progress.total;
        bar.value = progress.received;
    } else {
        bar.removeAttribute('value');
    }
    $('content-download-percent').textContent = downloading ? Math.floor(100 * progress.received / progress.total) + '%' : '';
    $('content-download-bytes').textContent = downloading ? formatSize(progress.received) + ' / ' + formatSize(progress.total) : '';
}
const cleanup = () => { pool?.destroy(); engine?.destroy(); renderer?.destroy(); pool = engine = renderer = null; };
let playQueue=Promise.resolve();
async function reportApplied(next){
    const receipt=next.key+'/'+next.revision;if(reporting || reportedKey===receipt)return;reporting=true;
    try{const result=await window.player.applied({playlistId:next.layout?.id??null,revision:next.revision,commandId:next.commandId??null});if(result.ok)reportedKey=receipt;}finally{reporting=false;}
}
async function play(next) {
    latestPlayback=next;
    if (next.key === key) {if(next.schemaVersion===2 && !layout)void reportApplied(next);return;}
    key = next.key; pool?.destroy();await engine?.destroy();renderer?.destroy();pool=engine=renderer=null;layout = next.layout;
    $('idle').hidden = !!layout; $('canvas').hidden = !layout;
    $('idle-title').textContent = ({ idle: 'Belum ada konten', downloading:'Mengunduh playlist', playing:'Memutar Playlist', expired: 'Offline schedule expired', no_schedule: 'No scheduled content', no_package: 'Belum ada konten', clock_unavailable: 'Waiting for server time', reactivation_required: 'Device activation required' })[next.state] ?? 'Ready to connect';
    if (!layout) {if(next.schemaVersion===2)void reportApplied(next);return;}
    $('canvas').style.setProperty('--canvas-ratio', layout.width / layout.height);
    const nativeVideo = next.schemaVersion===2;
    renderer = new PlaybackRenderer($('canvas'), { restartOnCycle: nativeVideo, nativeVideo, onError: src => engine?.setMetadata(src, { status: 'error' }), onBlocked: () => { $('connection').textContent = 'AUDIO BLOCKED — open settings and toggle mute'; } });
    const Engine=nativeVideo ? DevicePlayback : PlaybackEngine;
    engine = new Engine(layout, {bridge:window.player,nativeVideo,ready:zone=>{const entry=renderer?.entries.get(zone),node=entry?.node;return entry?.failed ? 'error' : !node ? false : node.tagName==='VIDEO' ? videoReady(entry) : node.complete && node.naturalWidth>0;},onChange: snapshot => {renderer?.render(snapshot, { width: layout.width, height: layout.height, muted: state.settings.muted, volume: state.settings.volume, audioVersion });if(nativeVideo && reportedKey!==key+'/'+latestPlayback.revision && (snapshot.quotaEmpty || snapshot.windows.some(w=>{const e=renderer?.entries.get(w.zone.id),n=e?.node;return !e?.failed && (n?.tagName==='VIDEO'?n.readyState>=3&&!n.paused:n?.complete&&n?.naturalWidth>0);}))){void reportApplied(latestPlayback);}} });
    pool = new PlayerMetadataQueue({ resolveAuto: nativeVideo, onResult: (src, info) => engine?.setMetadata(src, info) });
    pool.load(engine.manifest);
    if (!nativeVideo && engine.manifest.totalDuration && layout.pages.every(page => page.durationMode !== 'content')) {
        engine.seek(Math.max(0, (next.utc - Date.parse(next.startUtc)) / 1000) % engine.manifest.totalDuration);
    }
    engine.play();
}
function update(next) {
    const audioChanged = state && (state.settings.muted !== next.settings.muted || state.settings.volume !== next.settings.volume);
    state = next; if (audioChanged) audioVersion++;
    updateDownload(next.syncProgress, next.syncingContent);
    $('screen').dataset.canvasFit = next.settings.canvasFit;
    $('setup').hidden = next.configured && next.playback.state !== 'reactivation_required' && !repairing;
    $('activate').disabled = next.configured && !next.operatorUnlocked;
    $('connection').hidden = !!next.playback.layout;
    $('connection').textContent = `${next.online ? 'ONLINE' : 'OFFLINE'} · ${next.playback.state.replaceAll('_', ' ').toUpperCase()}`;
    playQueue=playQueue.then(()=>play(next.playback)).catch(()=>{key=null;$('connection').hidden=false;$('connection').textContent='PLAYBACK LEDGER ERROR - playback paused';});
    const rows = { Device: next.deviceId ?? 'Not paired', CMS: next.cmsUrl || 'Not configured', Connection: next.online ? 'Online' : 'Offline', Schedule: next.playback.schedule?.name ?? 'None', Playlist: next.playback.layout?.name ?? 'None', Revision: next.revision ?? 'None', Update: syncLabels[next.syncProgress?.phase] ?? 'Idle', 'Last successful sync': next.lastSync ?? 'Never', 'Cache size': (next.cacheBytes / 1024 ** 2).toFixed(1) + ' MiB', Version: next.version, 'Last error': next.lastError ?? 'None' };
    $('status').replaceChildren(...Object.entries(rows).flatMap(([name, value]) => { const dt = document.createElement('dt'), dd = document.createElement('dd'); dt.textContent = name; dd.textContent = value; return [dt, dd]; }));
    $('unlock-form').hidden = next.operatorUnlocked; $('settings-form').hidden = !next.operatorUnlocked;
    for (const id of ['sync', 'restart', 'repair']) $(id).disabled = !next.operatorUnlocked;
    if (!settingsDirty) {
        $('kiosk').checked = next.settings.kiosk; $('top').checked = next.settings.alwaysOnTop; $('autostart').checked = next.settings.autoStart; $('muted').checked = next.settings.muted; $('volume').value = next.settings.volume;
        $('canvas-fit').value = next.settings.canvasFit;
        if (next.displays) {
            const savedId = next.settings.displayId;
            const unavailable = savedId !== null && !next.displays.some(display => display.id === savedId);
            const optionsKey = JSON.stringify([next.displays, unavailable ? savedId : null]);
            if (displayOptionsKey !== optionsKey) {
                const options = [new Option('Primary display', ''), ...next.displays.map(display =>
                    new Option(`${display.label} · ${display.width} × ${display.height}`, display.id)
                )];
                if (unavailable) options.push(new Option('Saved display unavailable (using primary)', savedId));
                $('display').replaceChildren(...options);
                displayOptionsKey = optionsKey;
            }
            $('display').value = savedId ?? '';
        }
    }
}
async function run(promise, errorId = 'operation-error') { const result = await promise; $(errorId).textContent = result.ok ? '' : result.error.replaceAll('_', ' '); return result; }
$('activation').addEventListener('submit', async event => { event.preventDefault(); $('activate').disabled = true; const result = await run(window.player.activate({ origin: $('origin').value.trim(), code: $('code').value.trim() }), 'activation-error'); $('code').value = ''; $('activate').disabled = false; if (result.ok) { repairing = false; $('setup').hidden = true; } });
const operator = () => { $('operator').hidden = !$('operator').hidden; };
$('setup-operator').onclick = operator; $('close').onclick = operator;
$('unlock-form').onsubmit = async event => { event.preventDefault(); await run(window.player.unlock($('unlock-pin').value)); $('unlock-pin').value = ''; };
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
    const selectedDisplay = $('display').selectedOptions[0];
    if (selectedDisplay?.value === '') input.displayId = null;
    else if (selectedDisplay && state.displays?.some(display => String(display.id) === selectedDisplay.value)) input.displayId = Number(selectedDisplay.value);
    if ($('new-pin').value) input.pin = $('new-pin').value;
    fields.disabled = true;
    settingsDirty = true;
    try {
        const result = await run(window.player.settings(input));
        if (result.ok) settingsDirty = false;
    } finally {
        $('new-pin').value = '';
        fields.disabled = false;
    }
};
$('sync').onclick = () => run(window.player.sync()); $('restart').onclick = () => run(window.player.restart());
$('repair').onclick = () => { if (confirm('Re-pair with a newly issued code? The current identity will be replaced only after successful secure storage.')) { repairing = true; $('origin').value = state.cmsUrl; $('setup').hidden = false; $('operator').hidden = true; } };
const unsubscribe = window.player.onState(update), unsubscribeOperator = window.player.onOperator(operator);
window.addEventListener('beforeunload', () => { unsubscribe(); unsubscribeOperator(); cleanup(); });
window.addEventListener('online', () => { void window.player.reconnect(); });
void window.player.status().then(result => { if (result.ok) update(result.value); });
