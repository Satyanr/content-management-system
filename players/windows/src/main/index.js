import { app, BrowserWindow, Menu, Tray, ipcMain, protocol, session, screen, powerSaveBlocker, powerMonitor, safeStorage } from 'electron';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { PlayerRuntime } from './runtime.js';
import { uiResponse, mediaResponse } from './protocol.js';
import { ApiError } from '../services/api/client.js';

const flags = new Set(process.argv);
const testPath = process.argv.find(arg => arg.startsWith('--test-data-dir='));
if (!app.isPackaged && testPath && path.isAbsolute(testPath.split('=').slice(1).join('='))) app.setPath('userData', testPath.split('=').slice(1).join('='));
const hidden = !app.isPackaged && flags.has('--smoke-test');
const allowLocalHttp = !app.isPackaged && flags.has('--allow-localhost-http');
const playbackUrl = 'signage://app/index.html';
const settingsUrl = 'signage://app/settings.html';
protocol.registerSchemesAsPrivileged([
    { scheme: 'signage', privileges: { standard: true, secure: true, supportFetchAPI: true } },
    { scheme: 'signage-media', privileges: { standard: true, secure: true, supportFetchAPI: true, stream: true } },
]);
app.setAppUserModelId('id.cms.signage.player');
if (!app.requestSingleInstanceLock()) app.quit();
else {
    let window, settingsWindow, settingsDisplayId, setupRequired, tray, runtime;
    let blocker = null, statusTimer, integrityTimer, quitting = false;
    const display = () => {
        const primary = screen.getPrimaryDisplay();
        const displays = screen.getAllDisplays();
        const preference = runtime.settings.displayId;
        if (preference === null) return displays.find(d => d.id !== primary.id) ?? primary;
        return displays.find(d => d.id === preference) ?? primary;
    };
    const settingsDisplay = output => {
        const primary = screen.getPrimaryDisplay();
        if (output.id !== primary.id) return primary;
        return screen.getAllDisplays().find(d => d.id !== output.id) ?? primary;
    };
    const releasePower = () => { if (blocker !== null) { powerSaveBlocker.stop(blocker); blocker = null; } };
    const settingsSnapshot = snapshot => {
        const { state, schedule, layout } = snapshot.playback;
        return { ...snapshot, playback: { state, schedule, layout: layout && { name: layout.name } } };
    };
    const publish = () => {
        if (!runtime || !window || window.isDestroyed() || quitting) return;
        const snapshot = runtime.snapshot();
        if (['scheduled','playing'].includes(snapshot.playback.state) && snapshot.playback.layout) { if (blocker === null) blocker = powerSaveBlocker.start('prevent-display-sleep'); } else releasePower();
        const primary = screen.getPrimaryDisplay();
        snapshot.displays = screen.getAllDisplays().map(d => ({ id: d.id, label: d.label || `Display ${d.id}`, width: d.size.width, height: d.size.height, primary: d.id === primary.id }));
        snapshot.playbackDisplayId = display().id;
        const needsSetup = !snapshot.configured || snapshot.playback.state === 'reactivation_required';
        if (needsSetup && !setupRequired) openSettings();
        setupRequired = needsSetup;
        window.webContents.send('player:state', snapshot);
        if (settingsWindow && !settingsWindow.isDestroyed()) settingsWindow.webContents.send('player:state', settingsSnapshot(snapshot));
        return snapshot;
    };
    const placeSettings = () => {
        if (!settingsWindow || settingsWindow.isDestroyed()) return;
        const output = display(), target = settingsDisplay(output);
        const area = target.workArea;
        const bounds = settingsWindow.getBounds();
        const width = Math.min(bounds.width, area.width), height = Math.min(bounds.height, area.height);
        const center = settingsDisplayId !== target.id;
        const x = center ? area.x + Math.floor((area.width - width) / 2) : Math.max(area.x, Math.min(bounds.x, area.x + area.width - width));
        const y = center ? area.y + Math.floor((area.height - height) / 2) : Math.max(area.y, Math.min(bounds.y, area.y + area.height - height));
        settingsDisplayId = target.id;
        if (x !== bounds.x || y !== bounds.y || width !== bounds.width || height !== bounds.height) settingsWindow.setBounds({ x, y, width, height });
        settingsWindow.setAlwaysOnTop(target.id === output.id && runtime.settings.alwaysOnTop);
    };
    const applyDisplay = () => {
        if (!window || window.isDestroyed()) return;
        const target = display().bounds;
        const bounds = window.isFullScreen() ? window.getContentBounds() : window.getBounds();
        const moved = ['x', 'y', 'width', 'height'].some(key => bounds[key] !== target[key]);
        if (moved) {
            if (window.isFullScreen()) window.setFullScreen(false);
            window.setBounds(target);
        }
        if (window.isVisible() && !window.isFullScreen()) window.setFullScreen(true);
        window.setMinimizable(!runtime.settings.kiosk);
        placeSettings();
        publish();
    };
    const applyWindowSettings = () => {
        window.setAlwaysOnTop(runtime.settings.alwaysOnTop);
        if (app.isPackaged) app.setLoginItemSettings({ openAtLogin: runtime.settings.autoStart, path: process.execPath });
        applyDisplay();
    };
    const createWindow = (options, playback) => {
        const win = new BrowserWindow({ ...options, show: false, backgroundColor: '#050911', autoHideMenuBar: true,
            webPreferences: { preload: fileURLToPath(new URL('../preload/index.cjs', import.meta.url)), contextIsolation: true, sandbox: true, nodeIntegration: false, webSecurity: true, devTools: !app.isPackaged, backgroundThrottling: !playback, autoplayPolicy: 'no-user-gesture-required' } });
        win.removeMenu();
        win.webContents.setWindowOpenHandler(() => ({ action: 'deny' }));
        win.webContents.on('will-navigate', event => event.preventDefault());
        win.webContents.on('will-attach-webview', event => event.preventDefault());
        win.webContents.on('before-input-event', (event, input) => {
            if (input.type === 'keyDown' && input.control && input.alt && (input.code === 'KeyO' || input.key.toLowerCase() === 'o')) {
                event.preventDefault();
                if (!input.isAutoRepeat) {
                    if (playback) openSettings();
                    else win.close();
                }
            }
        });
        win.webContents.on('did-finish-load', publish);
        return win;
    };
    function openSettings() {
        if (quitting || !window || window.isDestroyed()) return;
        if (settingsWindow && !settingsWindow.isDestroyed()) {
            if (!hidden) {
                if (settingsWindow.isMinimized()) settingsWindow.restore();
                settingsWindow.show();
                settingsWindow.focus();
            }
            return;
        }
        const area = settingsDisplay(display()).workArea;
        const win = createWindow({ width: Math.min(600, area.width), height: Math.min(850, area.height), title: 'CMS Signage Player Settings' }, false);
        settingsWindow = win;
        placeSettings();
        if (!hidden) win.once('ready-to-show', () => win.show());
        win.on('closed', () => { settingsWindow = null; settingsDisplayId = null; });
        void win.loadURL(settingsUrl);
    }
    const createPlaybackWindow = () => {
        window = createWindow({ ...display().bounds, frame: false }, true);
        window.on('close', event => {
            if (runtime.settings.kiosk && !quitting) event.preventDefault();
        });
        window.on('closed', () => { if (!quitting) app.quit(); });
        let failures = [];
        window.webContents.on('render-process-gone', () => {
            releasePower(); runtime.logger.log('renderer_process_gone');
            failures = failures.filter(t => Date.now() - t < 300000); failures.push(Date.now());
            if (failures.length <= 3) setTimeout(() => { if (!window.isDestroyed()) window.reload(); }, failures.length * 2000);
        });
        window.on('show', applyDisplay);
        void window.loadURL(playbackUrl);
        if (!hidden) window.show();
        applyWindowSettings();
    };
    app.on('second-instance', () => {
        if (!window || window.isDestroyed()) return;
        if (!hidden) {
            if (window.isMinimized()) window.restore();
            window.show();
            applyDisplay();
        }
        openSettings();
    });
    app.whenReady().then(async () => {
        // Chromium handles CMS traffic separately from the renderer's blocked network session.
        const deviceSession = session.fromPartition('signage-device-api', { cache: false });
        const fetcher = (url, options) => deviceSession.fetch(url, {
            ...options, credentials: 'omit', bypassCustomProtocolHandlers: true,
        }).catch(error => {
            // Electron rejects a manual redirect instead of returning its HTTP response.
            if (error.message === 'Redirect was cancelled') throw new ApiError('redirect_rejected');
            throw error;
        });
        runtime = new PlayerRuntime({ root: app.getPath('userData'), safeStorage, version: app.getVersion(), allowLocalHttp,
            fetcher, display: () => ({ width: display().size.width * display().scaleFactor, height: display().size.height * display().scaleFactor }), notify: publish });
        await runtime.init();
        protocol.handle('signage', uiResponse);
        protocol.handle('signage-media', request => mediaResponse(request, runtime));
        session.defaultSession.setPermissionRequestHandler((_wc, _permission, callback) => callback(false));
        session.defaultSession.setPermissionCheckHandler(() => false);
        session.defaultSession.webRequest.onBeforeRequest((details, callback) => callback({ cancel: !details.url.startsWith('signage://app/') && !details.url.startsWith('signage-media://cache/') && details.url !== 'about:blank' }));
        const handler = (name, role, operation) => ipcMain.handle('player:' + name, async (event, input) => {
            const fromPlayback = window && !window.isDestroyed() && event.sender === window.webContents && event.senderFrame?.url === playbackUrl && !event.senderFrame.parent;
            const fromSettings = settingsWindow && !settingsWindow.isDestroyed() && event.sender === settingsWindow.webContents && event.senderFrame?.url === settingsUrl && !event.senderFrame.parent;
            if (!(fromPlayback && role !== 'settings') && !(fromSettings && role !== 'playback')) return { ok: false, error: 'ipc_caller_invalid' };
            try { if (JSON.stringify(input ?? null).length > 4096) throw new Error('ipc_input_invalid'); return { ok: true, value: await operation(input, fromSettings) }; }
            catch (error) { runtime.error(error); publish(); return { ok: false, error: /^[a-z_0-9]{1,80}$/.test(error.code ?? error.message) ? error.code ?? error.message : 'operation_failed' }; }
        });
        handler('playback-applied', 'playback', input => runtime.applied(input));
        handler('playback-begin', 'playback', input => runtime.beginPlayback(input));
        handler('playback-checkpoint', 'playback', input => runtime.ledger.checkpoint(input.id, input.actual_played_ms));
        handler('playback-finish', 'playback', input => runtime.ledger.finish(input.id, input));
        handler('status', 'both', (_input, fromSettings) => {
            const snapshot = publish();
            return fromSettings && snapshot ? settingsSnapshot(snapshot) : snapshot;
        });
        handler('open-settings', 'playback', openSettings);
        handler('close-settings', 'settings', () => settingsWindow.close());
        handler('activate', 'settings', async input => {
            if (!input || Object.keys(input).sort().join(',') !== 'code,origin' || typeof input.origin !== 'string' || input.origin.length > 2048 || typeof input.code !== 'string' || !/^[a-fA-F0-9-]{20,24}$/.test(input.code)) throw new Error('activation_input_invalid');
            await runtime.activate(input); return true;
        });
        handler('unlock', 'settings', input => { if (typeof input !== 'string' || !/^\d{6,12}$/.test(input)) throw new Error('operator_pin_format'); runtime.lock.unlock(input); publish(); return true; });
        handler('sync', 'settings', () => { if (!runtime.lock.unlocked) throw new Error('operator_locked'); if (!runtime.blocked) runtime.schedule('sync', () => runtime.synchronize(), 0); return true; });
        let lastReconnect = 0;
        handler('reconnect', 'playback', () => { if (!runtime.blocked && Date.now() - lastReconnect > 30000) { lastReconnect = Date.now(); runtime.schedule('sync', () => runtime.synchronize(), 250);runtime.schedule('events',()=>runtime.uploadEvents(),500); } return true; });
        handler('settings', 'settings', async input => {
            if (!input || typeof input !== 'object' || Array.isArray(input)) throw new Error('settings_invalid');
            for (const [key, value] of Object.entries(input)) {
                if (['kiosk', 'alwaysOnTop', 'autoStart', 'muted'].includes(key)) { if (typeof value !== 'boolean') throw new Error('settings_invalid'); }
                else if (key === 'volume') { if (!Number.isFinite(value) || value < 0 || value > 1) throw new Error('settings_invalid'); }
                else if (key === 'displayId') { if (value !== null && value !== 'primary' && !screen.getAllDisplays().some(d => d.id === value)) throw new Error('settings_invalid'); }
                else if (key === 'canvasFit') { if (!['cover', 'contain'].includes(value)) throw new Error('settings_invalid'); }
                else if (key === 'pin') { if (typeof value !== 'string' || !/^\d{6,12}$/.test(value)) throw new Error('operator_pin_format'); }
                else throw new Error('settings_invalid');
            }
            await runtime.saveSettings(input); applyWindowSettings(); return true;
        });
        handler('restart', 'settings', () => { if (!runtime.lock.unlocked) throw new Error('operator_locked'); app.relaunch(); app.quit(); return true; });
        createPlaybackWindow();
        if (!hidden) {
            void app.getFileIcon(process.execPath, { size: 'small' }).then(icon => {
                if (quitting) return;
                tray = new Tray(icon);
                tray.setToolTip('CMS Signage Player');
                tray.setContextMenu(Menu.buildFromTemplate([{ label: 'Player settings', click: openSettings }]));
                tray.on('double-click', openSettings);
            }).catch(() => runtime.logger.log('tray_unavailable'));
        }
        statusTimer = setInterval(publish, 1000);
        integrityTimer = setInterval(() => { void runtime.integrity().catch(error => runtime.error(error)); }, 15 * 60000);
        for (const event of ['display-added', 'display-removed', 'display-metrics-changed']) screen.on(event, applyDisplay);
        powerMonitor.on('resume', () => { if (!runtime.blocked) runtime.schedule('sync', () => runtime.synchronize(), 500); applyDisplay(); });
        powerMonitor.on('suspend', releasePower);
    }).catch(() => { app.exit(1); });
    app.on('before-quit', () => { quitting = true; clearInterval(statusTimer); clearInterval(integrityTimer); tray?.destroy(); releasePower(); runtime?.stop(); });
    app.on('window-all-closed', () => app.quit());
}
