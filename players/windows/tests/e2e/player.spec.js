import { test, expect, _electron as electron } from '@playwright/test';
import { mkdtemp, rm, readFile } from 'node:fs/promises';
import os from 'node:os';
import path from 'node:path';
import { createServer } from 'node:http';
import { createHash } from 'node:crypto';
import { manifest, publicId, token } from '../fixtures.js';
const executablePath = process.env.CMS_TEST_ELECTRON_EXECUTABLE || undefined;
test('Windows hidden setup, sandbox and selected-display bounds smoke', async () => {
    const directory = await mkdtemp(path.join(os.tmpdir(), 'cms-player-e2e-'));
    const env = { ...process.env }; delete env.ELECTRON_RUN_AS_NODE;
    let application;
    try {
        application = await electron.launch({ executablePath, args: ['.', '--smoke-test', '--test-data-dir=' + directory], cwd: process.cwd(), env });
        const page = await application.firstWindow();
        await expect(page.locator('#setup')).toBeVisible();
        await expect(page.locator('h1', { hasText: 'Connect your display' })).toBeVisible();
        expect(await page.evaluate(() => typeof window.require)).toBe('undefined');
        expect(await page.evaluate(() => Object.keys(window.player))).not.toContain('token');
        const config = await application.evaluate(({ BrowserWindow }) => {
            const win = BrowserWindow.getAllWindows()[0], options = win.webContents.getLastWebPreferences();
            return { fullScreen: win.isFullScreen(), sandbox: options.sandbox, isolation: options.contextIsolation, node: options.nodeIntegration };
        });
        expect(config).toMatchObject({ sandbox: true, isolation: true, node: false });
        // A hidden Windows window cannot enter OS fullscreen until shown; verify selected-display bounds here.
        expect(await application.evaluate(({ BrowserWindow, screen }) => {
            const bounds = BrowserWindow.getAllWindows()[0].getBounds(), target = screen.getPrimaryDisplay().bounds;
            return bounds.width === target.width && bounds.height === target.height;
        })).toBe(true);
        await page.locator('#setup-operator').click(); await expect(page.locator('#operator')).toBeVisible();
        await expect(page.locator('#display option')).not.toHaveCount(0);
        expect(await page.evaluate(() => window.player.settings({ arbitraryFile: 'C:/secret' }))).toMatchObject({ ok: false, error: 'settings_invalid' });
        const denied = await page.evaluate(async () => { try { return await fetch('https://example.com').then(() => false); } catch { return true; } }); expect(denied).toBe(true);
    } finally { await application?.close(); await rm(directory, { recursive: true, force: true }); }
});

test('real Windows fullscreen playback, scaling, pairing, restart persistence and revocation', async ({}, testInfo) => {
    const directory = await mkdtemp(path.join(os.tmpdir(), 'cms-player-pairing-'));
    const image = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aD1sAAAAASUVORK5CYII=', 'base64');
    const imageHash = createHash('sha256').update(image).digest('hex');
    const data = manifest(); data.media[0].size = image.length; data.media[0].checksum.value = imageHash;
    data.playlists[0].width = 1080;
    data.playlists[0].height = 1920;
    data.playlists[0].pages[0].zones[0].width = 1080;
    data.playlists[0].pages[0].zones[0].height = 1920;
    data.playlists[0].pages[0].zones[0].items[0].mediaTransform = {scale:2,offset_x:20,offset_y:-10,fit_mode:'cover',keep_aspect_ratio:true};
    let revoked = false, heartbeat = 0;
    const server = createServer((request, response) => {
        if (request.url === '/api/device/activate') { response.writeHead(201, { 'Content-Type': 'application/json' }); response.end(JSON.stringify({ device: { public_id: publicId }, credential: token })); return; }
        if (request.headers.authorization !== 'Bearer ' + token || revoked) { response.writeHead(401, { 'Content-Type': 'application/json' }); response.end('{"error":{"code":"invalid_token"}}'); return; }
        if (request.url === '/api/device/heartbeat') { heartbeat++; response.setHeader('Content-Type', 'application/json'); response.end('{"heartbeat_interval_seconds":60}'); return; }
        if (request.url === '/api/device/manifest') {
            response.setHeader('X-Server-Time-Utc', new Date().toISOString()); response.setHeader('ETag', 'W/"' + data.revision + '"');
            if (request.headers['if-none-match']) { response.writeHead(304); response.end(); return; }
            response.setHeader('Content-Type', 'application/json'); response.end(JSON.stringify(data)); return;
        }
        if (request.url === '/api/device/media/1') { response.writeHead(200, { ETag: '"' + imageHash + '"', 'X-Content-Revision': data.revision, 'Content-Length': image.length }); response.end(image); return; }
        response.writeHead(404); response.end();
    });
    await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
    const env = { ...process.env }; delete env.ELECTRON_RUN_AS_NODE;
    const launch = () => electron.launch({ executablePath, args: ['.', '--allow-localhost-http', '--test-data-dir=' + directory], cwd: process.cwd(), env });
    const fullscreen = application => application.evaluate(({ BrowserWindow, screen }) => {
        const win = BrowserWindow.getAllWindows()[0];
        const target = screen.getPrimaryDisplay().bounds;
        return win.isFullScreen()
            && JSON.stringify(win.getContentBounds()) === JSON.stringify(target);
    });
    const canvasCoversScreen = page => page.locator('#canvas').evaluate(canvas => {
        const { left, top, right, bottom, width, height } = canvas.getBoundingClientRect();
        return left <= 1 && top <= 1 && right >= innerWidth - 1 && bottom >= innerHeight - 1
            && Math.abs((width / height) - 1080 / 1920) < 0.001;
    });
    let application;
    try {
        application = await launch(); let page = await application.firstWindow();
        await page.locator('#origin').fill('http://127.0.0.1:' + server.address().port); await page.locator('#code').fill('A'.repeat(20)); await page.locator('#activate').click();
        await expect(page.locator('#setup')).toBeHidden();
        await expect.poll(() => page.evaluate(() => document.querySelector('#canvas img')?.naturalWidth ?? 0)).toBe(1);
        await expect.poll(() => fullscreen(application)).toBe(true);
        await expect.poll(() => canvasCoversScreen(page)).toBe(true);
        await expect(page.locator('#connection')).toBeHidden();
        expect(await page.locator('#canvas img').evaluate(el=>el.style.transform)).toBe('translate(20%, -10%) scale(2)');
        expect((await readFile(path.join(directory, 'credentials.bin'))).includes(Buffer.from(token))).toBe(false);
        expect(await page.evaluate(async () => JSON.stringify((await window.player.status()).value).includes('dvc_'))).toBe(false);
        await expect.poll(() => heartbeat).toBeGreaterThan(0);
        await application.evaluate(({ BrowserWindow }) => {
            const win = BrowserWindow.getAllWindows()[0];
            win.focus();
            win.webContents.sendInputEvent({ type: 'keyDown', keyCode: 'O', modifiers: ['control', 'alt'] });
            win.webContents.sendInputEvent({ type: 'keyUp', keyCode: 'O', modifiers: ['control', 'alt'] });
        });
        await expect(page.locator('#operator')).toBeVisible();
        await expect(page.locator('#display')).toHaveValue('');
        await page.locator('#canvas-fit').selectOption('contain');
        await page.locator('#kiosk').check();
        await page.getByRole('button', { name: 'Save settings' }).click();
        await expect(page.locator('#screen')).toHaveAttribute('data-canvas-fit', 'contain');
        await expect.poll(() => page.locator('#canvas').evaluate(canvas => {
            const { width, height } = canvas.getBoundingClientRect();
            const expectedWidth = Math.min(innerWidth, innerHeight * 1080 / 1920);
            return Math.abs(width - expectedWidth) < 1 && Math.abs(height - expectedWidth * 1920 / 1080) < 1;
        })).toBe(true);
        const isMinimizable = () => application.evaluate(({ BrowserWindow }) => BrowserWindow.getAllWindows()[0].isMinimizable());
        await expect.poll(isMinimizable).toBe(false);
        await application.evaluate(({ BrowserWindow }) => BrowserWindow.getAllWindows()[0].close());
        await expect.poll(() => fullscreen(application)).toBe(true);
        await page.locator('#kiosk').uncheck();
        await page.getByRole('button', { name: 'Save settings' }).click();
        await expect.poll(isMinimizable).toBe(true);
        await expect.poll(() => fullscreen(application)).toBe(true);
        await application.close(); application = await launch(); page = await application.firstWindow();
        await expect(page.locator('#setup')).toBeHidden();
        await expect.poll(() => page.evaluate(() => document.querySelector('#canvas img')?.naturalWidth ?? 0)).toBe(1);
        await expect(page.locator('#screen')).toHaveAttribute('data-canvas-fit', 'contain');
        revoked = true; await page.evaluate(() => window.player.sync());
        await expect.poll(() => page.evaluate(async () => (await window.player.status()).value.playback.state)).toBe('reactivation_required');
        await expect(page.locator('#setup')).toBeVisible();
    } catch (error) {
        if (application) { const page = await application.firstWindow(); await testInfo.attach('safe-player-status', { body: JSON.stringify(await page.evaluate(() => window.player.status())), contentType: 'application/json' }); }
        throw error;
    } finally { await application?.close(); server.close(); await rm(directory, { recursive: true, force: true }); }
});

test('a closed media connection resumes without replacing the current playlist early', async () => {
    const directory = await mkdtemp(path.join(os.tmpdir(), 'cms-player-staged-'));
    const clip = await readFile(new URL('../fixtures/moving-bar.webm', import.meta.url));
    const poster = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aD1sAAAAASUVORK5CYII=', 'base64');
    const replacementPoster = Buffer.concat([poster, Buffer.from([0])]);
    const mediaFiles = new Map([[1, poster], [2, clip], [3, replacementPoster]]);
    const mediaEntry = (id, type, mimeType) => ({
        id, type, mimeType, size: mediaFiles.get(id).length, available: true,
        checksum: { algorithm: 'sha256', value: createHash('sha256').update(mediaFiles.get(id)).digest('hex') },
        downloadUrl: '/api/device/media/' + id,
    });
    const makeManifest = revision => {
        const data = manifest({ revision });
        const selection = { playlistId: 1, commandId: null, schedule: null, source: 'primary' };
        const layout = data.playlists[0];
        const page = layout.pages[0];
        page.durationMode = 'content';
        const item = page.zones[0].items[0];
        Object.assign(item, { maxPlays: 0, completedCount: 0, counterEpoch: publicId });
        Object.assign(data, {
            schemaVersion: 2, state: 'playing', commandId: null, currentSchedule: null,
            fallbackPlaylistId: 1, fallbackSelection: selection, media: [mediaEntry(1, 'image', 'image/png')],
            schedulePlan: [{ ...selection, state: 'playing', startUtc: data.planStartUtc, endUtc: data.validUntilUtc }],
        });
        return data;
    };
    const old = makeManifest('a'.repeat(64)), next = makeManifest('b'.repeat(64));
    const start = next.playlists[0].pages[0];
    const finish = structuredClone(start);
    start.duration = 1;
    start.background = '#124430';
    Object.assign(start.zones[0].items[0], {
        mediaId: 2, type: 'video', title: 'Moving test bar', knownDuration: 1,
        duration: null, durationMode: 'auto',
    });
    Object.assign(finish, { id: 2, sort_order: 2, background: '#304412' });
    finish.zones[0].id = 2;
    Object.assign(finish.zones[0].items[0], { id: 2, mediaId: 3, title: 'Replacement poster' });
    const secondWindow = structuredClone(finish.zones[0]);
    Object.assign(secondWindow, { id: 3, x: 960, width: 960, z_index: 1 });
    Object.assign(secondWindow.items[0], { id: 3, mediaId: 1, title: 'Long Window', duration: 4 });
    start.zones[0].width = 960;
    start.zones.push(secondWindow);
    next.playlists[0].pages.push(finish);
    next.media = [mediaEntry(1, 'image', 'image/png'), mediaEntry(2, 'video', 'video/webm'), mediaEntry(3, 'image', 'image/png')];

    let offered = old, slowFile, fastFileSent = false, posterRequests = 0, resumedRange;
    const syncReports = [];
    let redirectActivation = true, redirectedRequests = 0;
    const server = createServer((request, response) => {
        const json = (body, status = 200) => response.writeHead(status, { 'Content-Type': 'application/json' }).end(JSON.stringify(body));
        if (request.url === '/redirect-target') {
            redirectedRequests++;
            return json({});
        }
        if (request.url === '/api/device/activate' && redirectActivation) {
            redirectActivation = false;
            return response.writeHead(302, { Location: '/redirect-target' }).end();
        }
        if (request.url === '/api/device/activate') return json({ device: { public_id: publicId }, credential: token }, 201);
        if (request.headers.authorization !== 'Bearer ' + token) return json({ error: { code: 'invalid_token' } }, 401);
        if (request.url === '/api/device/heartbeat') return json({ heartbeat_interval_seconds: 60 });
        if (request.url === '/api/device/playback-state') return json({});
        if (request.url === '/api/device/content-sync') {
            let body = '';
            request.on('data', chunk => { body += chunk; });
            request.on('end', () => { syncReports.push(JSON.parse(body)); json({ accepted: true }); });
            return;
        }
        if (request.url === '/api/device/playback-events') {
            let body = '';
            request.on('data', chunk => { body += chunk; });
            request.on('end', () => json({ acknowledged: JSON.parse(body).events.map(event => event.event_id) }));
            return;
        }
        if (request.url === '/api/device/manifest') {
            const now = new Date().toISOString();
            response.setHeader('X-Server-Time-Utc', now);
            response.setHeader('ETag', 'W/"' + offered.revision + '"');
            return json({ ...offered, serverTimeUtc: now });
        }
        const asset = offered.media.find(asset => asset.downloadUrl === request.url);
        if (!asset) return response.writeHead(404).end();
        const mediaHeaders = {
            ETag: '"' + asset.checksum.value + '"', 'X-Content-Revision': offered.revision,
            'Content-Length': asset.size, 'Content-Type': asset.mimeType,
            Connection: 'close',
        };
        if (asset.id === 3 && ++posterRequests === 1) {
            slowFile = response;
            response.writeHead(200, mediaHeaders);
            response.write(replacementPoster.subarray(0, 1));
        } else {
            if (asset.id === 3 && request.headers['if-range'] === mediaHeaders.ETag) {
                resumedRange = request.headers.range;
                if (resumedRange === 'bytes=1-') {
                    mediaHeaders['Content-Length'] = asset.size - 1;
                    mediaHeaders['Content-Range'] = `bytes 1-${asset.size - 1}/${asset.size}`;
                    return response.writeHead(206, mediaHeaders).end(replacementPoster.subarray(1));
                }
            }
            response.writeHead(200, mediaHeaders);
            response.end(mediaFiles.get(asset.id));
            if (asset.id === 2) fastFileSent = true;
        }
    });

    await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
    const env = { ...process.env }; delete env.ELECTRON_RUN_AS_NODE;
    let application;
    try {
        application = await electron.launch({ executablePath, args: ['.', '--allow-localhost-http', '--test-data-dir=' + directory], cwd: process.cwd(), env });
        const page = await application.firstWindow();
        await page.locator('#origin').fill('http://127.0.0.1:' + server.address().port);
        await page.locator('#code').fill('A'.repeat(20));
        await page.locator('#activate').click();
        await expect(page.locator('#activation-error')).toHaveText('redirect rejected');
        expect(redirectedRequests).toBe(0);
        await page.locator('#code').fill('A'.repeat(20));
        await page.locator('#activate').click();
        await expect.poll(() => page.locator('#canvas img').evaluate(node => node.naturalWidth)).toBe(1);
        offered = next;
        await page.evaluate(() => window.player.sync());
        await expect.poll(() => Boolean(slowFile && fastFileSent)).toBe(true);
        const fastBlob = path.join(directory, 'content', 'blobs', next.media[1].checksum.value);
        await expect.poll(async () => (await readFile(fastBlob).catch(() => Buffer.alloc(0))).equals(clip)).toBe(true);
        await expect.poll(() => page.evaluate(() => window.player.status().then(result => ({ revision: result.value.revision, staging: result.value.syncingContent })))).toEqual({
            revision: old.revision, staging: true,
        });
        await expect(page.locator('#canvas video')).toHaveCount(0);
        await expect(page.locator('#canvas img')).toHaveAttribute('src', 'signage-media://cache/' + old.media[0].checksum.value);

        const partial = path.join(directory, 'content', 'blobs', next.media[2].checksum.value + '.part');
        await expect.poll(async () => (await readFile(partial).catch(() => Buffer.alloc(0))).length).toBe(1);
        const downloadBar = page.getByRole('progressbar', { name: 'Progres unduhan paket playlist' });
        await expect(downloadBar).toBeVisible();
        await expect(downloadBar).toHaveAttribute('value', String(clip.length + 1));
        await expect(downloadBar).toHaveAttribute('max', String(clip.length + replacementPoster.length));
        await expect.poll(() => syncReports.find(report => report.revision === next.revision && report.phase === 'downloading')).toMatchObject({
            received_bytes: clip.length + 1, total_bytes: clip.length + replacementPoster.length,
        });
        slowFile.destroy();
        await expect.poll(() => page.evaluate(() => window.player.status().then(result => result.value.lastError))).toBe('download_interrupted');
        await expect(page.locator('#canvas video')).toHaveCount(0);
        await expect(page.locator('#canvas img')).toHaveAttribute('src', 'signage-media://cache/' + old.media[0].checksum.value);

        await expect.poll(() => page.evaluate(() => window.player.status().then(result => result.value.revision)), { timeout: 12000 }).toBe(next.revision);
        await expect(downloadBar).toBeHidden();
        await expect.poll(() => syncReports.some(report => report.revision === next.revision && report.phase === 'ready')).toBe(true);
        expect(resumedRange).toBe('bytes=1-');
        const video = page.locator('#canvas video');
        await expect(video).toBeVisible();
        const firstLoop = await video.elementHandle();
        const times = await video.evaluate(node => new Promise((resolve, reject) => {
            const frames = [];
            const timeout = setTimeout(() => reject(Error('Video did not present 30 frames')), 5000);
            const collect = (_now, frame) => {
                frames.push(frame.mediaTime);
                if (frames.length === 30) { clearTimeout(timeout); resolve(frames); }
                else node.requestVideoFrameCallback(collect);
            };
            node.requestVideoFrameCallback(collect);
        }));
        expect(times.at(-1) - times[0]).toBeGreaterThan(1);
        expect(times.every((time, index) => index === 0 || time >= times[index - 1])).toBe(true);
        await expect.poll(() => firstLoop.evaluate(node => node.isConnected), { timeout: 2500 }).toBe(false);
        await expect(video).toBeVisible();
        await expect(page.getByAltText('Long Window')).toBeVisible();
        await expect(page.locator('#canvas img')).toHaveAttribute('alt', 'Replacement poster');
    } finally {
        slowFile?.destroy();
        await application?.close();
        server.close();
        await rm(directory, { recursive: true, force: true });
    }
});
