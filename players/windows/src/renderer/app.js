import { DevicePlayback, videoReady } from '/playback/device-engine.js';
import { PlaybackEngine } from '/playback/vendor/studio-playback.js';
import { PlaybackRenderer } from '/playback/vendor/studio-playback-renderer.js';
import { PlayerMetadataQueue } from '/playback/metadata.js';
import { syncLabels } from '/sync-labels.js';
const $ = id => document.getElementById(id);
let state, engine, renderer, pool, key, layout, latestPlayback=null,reporting=false,reportedKey=null, audioVersion = 0;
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
    $('connection').hidden = !!next.playback.layout;
    $('connection').textContent = `${next.online ? 'ONLINE' : 'OFFLINE'} · ${next.playback.state.replaceAll('_', ' ').toUpperCase()}`;
    playQueue=playQueue.then(()=>play(next.playback)).catch(()=>{key=null;$('connection').hidden=false;$('connection').textContent='PLAYBACK LEDGER ERROR - playback paused';});
}
$('open-settings').onclick = () => window.player.openSettings();
const unsubscribe = window.player.onState(update);
window.addEventListener('beforeunload', () => { unsubscribe(); cleanup(); });
window.addEventListener('online', () => { void window.player.reconnect(); });
void window.player.status().then(result => { if (result.ok) update(result.value); });
