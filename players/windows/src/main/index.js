import { app, BrowserWindow, ipcMain, protocol, session, screen, powerSaveBlocker, powerMonitor, safeStorage } from 'electron';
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
protocol.registerSchemesAsPrivileged([
    { scheme: 'signage', privileges: { standard: true, secure: true, supportFetchAPI: true } },
    { scheme: 'signage-media', privileges: { standard: true, secure: true, supportFetchAPI: true, stream: true } },
]);
app.setAppUserModelId('id.cms.signage.player');
if (!app.requestSingleInstanceLock()) app.quit();
else {
    let window, runtime, blocker = null, statusTimer, integrityTimer, quitting = false;
    const display = () => screen.getAllDisplays().find(d => d.id === runtime?.settings.displayId) ?? screen.getPrimaryDisplay();
    const releasePower = () => { if (blocker !== null) { powerSaveBlocker.stop(blocker); blocker = null; } };
    const publish = () => {
        if (!runtime || !window || window.isDestroyed()) return;
        const snapshot = runtime.snapshot();
        if (['scheduled','playing'].includes(snapshot.playback.state) && snapshot.playback.layout) { if (blocker === null) blocker = powerSaveBlocker.start('prevent-display-sleep'); } else releasePower();
        snapshot.displays = screen.getAllDisplays().map(d => ({ id: d.id, label: d.label || `Display ${d.id}`, width: d.size.width, height: d.size.height }));
        window.webContents.send('player:state', snapshot);
        return snapshot;
    };
    const applyDisplay = () => {
        if (!window || window.isDestroyed()) return;
        const target = display().bounds;
        const bounds = window.getBounds();
        const moved = ['x', 'y', 'width', 'height'].some(key => bounds[key] !== target[key]);
        if (moved) {
            if (window.isFullScreen()) window.setFullScreen(false);
            window.setBounds(target);
        }
        if (window.isVisible() && !window.isFullScreen()) window.setFullScreen(true);
        publish();
    };
    const applyWindowSettings = () => {
        window.setAlwaysOnTop(runtime.settings.alwaysOnTop);
        window.setMinimizable(!runtime.settings.kiosk);
        if (app.isPackaged) app.setLoginItemSettings({ openAtLogin: runtime.settings.autoStart, path: process.execPath });
        applyDisplay();
    };
    const createWindow = () => {
        window = new BrowserWindow({ ...display().bounds, frame: false, show: !hidden, backgroundColor: '#050911', autoHideMenuBar: true,
            webPreferences: { preload: fileURLToPath(new URL('../preload/index.cjs', import.meta.url)), contextIsolation: true, sandbox: true, nodeIntegration: false, webSecurity: true, devTools: !app.isPackaged, backgroundThrottling:false, autoplayPolicy: 'no-user-gesture-required' } });
        window.removeMenu();
        window.on('close', event => {
            if (runtime.settings.kiosk && !quitting) event.preventDefault();
        });
        window.webContents.setWindowOpenHandler(() => ({ action: 'deny' }));
        window.webContents.on('will-navigate', event => event.preventDefault());
        window.webContents.on('will-attach-webview', event => event.preventDefault());
        window.webContents.on('before-input-event', (event, input) => {
            if (input.type === 'keyDown' && input.control && input.alt && (input.code === 'KeyO' || input.key.toLowerCase() === 'o')) {
                event.preventDefault();
                if (!input.isAutoRepeat) window.webContents.send('player:operator');
            }
        });
        let failures = [];
        window.webContents.on('render-process-gone', () => {
            releasePower(); runtime.logger.log('renderer_process_gone');
            failures = failures.filter(t => Date.now() - t < 300000); failures.push(Date.now());
            if (failures.length <= 3) setTimeout(() => { if (!window.isDestroyed()) window.reload(); }, failures.length * 2000);
        });
        window.webContents.on('did-finish-load', publish);
        window.on('show', applyDisplay);
        void window.loadURL('signage://app/index.html');
        applyWindowSettings();
    };
    app.on('second-instance', () => {
        if (!window || window.isDestroyed()) return;
        if (window.isMinimized()) window.restore();
        window.show();
        window.focus();
        applyDisplay();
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
        const caller = event => {
            if (!window || event.sender !== window.webContents || event.senderFrame?.url !== 'signage://app/index.html' || event.senderFrame.parent) throw new Error('ipc_caller_invalid');
        };
        const handler = (name, operation) => ipcMain.handle('player:' + name, async (event, input) => {
            try { caller(event); if (JSON.stringify(input ?? null).length > 4096) throw new Error('ipc_input_invalid'); return { ok: true, value: await operation(input) }; }
            catch (error) { runtime.error(error); publish(); return { ok: false, error: /^[a-z_0-9]{1,80}$/.test(error.code ?? error.message) ? error.code ?? error.message : 'operation_failed' }; }
        });
        handler('playback-applied',input=>runtime.applied(input));
        handler('playback-begin', input=>runtime.beginPlayback(input));
        handler('playback-checkpoint', input=>runtime.ledger.checkpoint(input.id,input.actual_played_ms));
        handler('playback-finish', input=>runtime.ledger.finish(input.id,input));
        handler('status', publish);
        handler('activate', async input => {
            if (!input || Object.keys(input).sort().join(',') !== 'code,origin' || typeof input.origin !== 'string' || input.origin.length > 2048 || typeof input.code !== 'string' || !/^[a-fA-F0-9-]{20,24}$/.test(input.code)) throw new Error('activation_input_invalid');
            await runtime.activate(input); return true;
        });
        handler('unlock', input => { if (typeof input !== 'string' || !/^\d{6,12}$/.test(input)) throw new Error('operator_pin_format'); runtime.lock.unlock(input); publish(); return true; });
        handler('sync', () => { if (!runtime.lock.unlocked) throw new Error('operator_locked'); if (!runtime.blocked) runtime.schedule('sync', () => runtime.synchronize(), 0); return true; });
        let lastReconnect = 0;
        handler('reconnect', () => { if (!runtime.blocked && Date.now() - lastReconnect > 30000) { lastReconnect = Date.now(); runtime.schedule('sync', () => runtime.synchronize(), 250);runtime.schedule('events',()=>runtime.uploadEvents(),500); } return true; });
        handler('settings', async input => {
            if (!input || typeof input !== 'object' || Array.isArray(input)) throw new Error('settings_invalid');
            for (const [key, value] of Object.entries(input)) {
                if (['kiosk', 'alwaysOnTop', 'autoStart', 'muted'].includes(key)) { if (typeof value !== 'boolean') throw new Error('settings_invalid'); }
                else if (key === 'volume') { if (!Number.isFinite(value) || value < 0 || value > 1) throw new Error('settings_invalid'); }
                else if (key === 'displayId') { if (value !== null && !screen.getAllDisplays().some(d => d.id === value)) throw new Error('settings_invalid'); }
                else if (key === 'canvasFit') { if (!['cover', 'contain'].includes(value)) throw new Error('settings_invalid'); }
                else if (key === 'pin') { if (typeof value !== 'string' || !/^\d{6,12}$/.test(value)) throw new Error('operator_pin_format'); }
                else throw new Error('settings_invalid');
            }
            await runtime.saveSettings(input); applyWindowSettings(); return true;
        });
        handler('restart', () => { if (!runtime.lock.unlocked) throw new Error('operator_locked'); app.relaunch(); app.quit(); return true; });
        createWindow();
        statusTimer = setInterval(publish, 1000);
        integrityTimer = setInterval(() => { void runtime.integrity().catch(error => runtime.error(error)); }, 15 * 60000);
        for (const event of ['display-added', 'display-removed', 'display-metrics-changed']) screen.on(event, applyDisplay);
        powerMonitor.on('resume', () => { if (!runtime.blocked) runtime.schedule('sync', () => runtime.synchronize(), 500); applyDisplay(); });
        powerMonitor.on('suspend', releasePower);
    }).catch(() => { app.exit(1); });
    app.on('before-quit', () => { quitting = true; clearInterval(statusTimer); clearInterval(integrityTimer); releasePower(); runtime?.stop(); });
    app.on('window-all-closed', () => app.quit());
}
