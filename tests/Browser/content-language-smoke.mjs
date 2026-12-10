import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { randomBytes } from 'node:crypto';
import { readFile } from 'node:fs/promises';
import { chromium } from '../../players/windows/node_modules/playwright-core/index.mjs';

const base = process.env.PREVIEW_BASE_URL || 'http://127.0.0.1:8147';
const tag = randomBytes(6).toString('hex');
const fixture = (action, data = {}) => {
    const result = spawnSync('php', ['tests/Browser/preview-fixture.php'], {
        input: JSON.stringify({ action, tag, ...data }), encoding: 'utf8',
    });
    assert.equal(result.status, 0, result.stderr);
    return JSON.parse(result.stdout);
};

assert.ok(process.env.CMS_ACCEPTANCE_VIDEO_PATH, 'CMS_ACCEPTANCE_VIDEO_PATH must point to a local MP4 fixture');
const video = await readFile(process.env.CMS_ACCEPTANCE_VIDEO_PATH);
const browser = await chromium.launch({ channel: 'chrome', headless: true });
try {
    const account = fixture('setup', { video: video.toString('base64'), contentMenu: true });
    const page = await browser.newPage({ viewport: { width: 500, height: 900 } });
    const errors = [];
    page.on('pageerror', error => errors.push(error.stack ?? error.message));
    page.on('console', message => {
        if (message.text().includes('Alpine Expression Error')) errors.push(message.text());
    });
    await page.goto(base);
    await page.getByRole('heading', { name: /Semua layar/ }).waitFor();
    await page.getByRole('button', { name: 'English' }).click();
    await page.getByRole('heading', { name: /Every screen/ }).waitFor();
    assert.equal(await page.locator('html').getAttribute('lang'), 'en');

    await page.goto(base + '/login');
    await page.locator('input[type=email]').fill(account.email);
    await page.locator('input[type=password]').fill(account.password);
    await page.getByRole('button', { name: 'Log in', exact: true }).click();
    await page.waitForURL('**/admin/dashboard');
    assert.equal(await page.locator('html').getAttribute('lang'), 'en');
    const guideTitle = page.locator('#cms-guide-title');
    await guideTitle.waitFor();
    assert.equal(await guideTitle.textContent(), 'From media to screen, step by step');
    await page.locator('[x-data="cmsGuide"] [x-ref="start"]').click();
    await page.goto(base + '/admin/media-assets');
    await page.getByRole('heading', { name: 'Media Library' }).waitFor();

    const folder = page.getByRole('button', { name: 'Folder actions' });
    await folder.click();
    const deleteFolder = page.getByRole('button', { name: 'Delete', exact: true });
    await deleteFolder.scrollIntoViewIfNeeded();
    const obstruction = await deleteFolder.evaluate(button => {
        const rect = button.getBoundingClientRect();
        const top = document.elementFromPoint(rect.x + rect.width / 2, rect.y + rect.height / 2);
        return button.contains(top) ? null : {
            coveringElement: top?.tagName, coveringClass: top?.className,
            buttonTop: rect.top, viewportHeight: innerHeight,
            folderZIndex: getComputedStyle(button.closest('[wire\\:key]')).zIndex,
        };
    });
    assert.equal(obstruction, null, `Folder menu covered: ${JSON.stringify(obstruction)}`);
    await page.keyboard.press('Escape');
    await deleteFolder.waitFor({ state: 'hidden' });
    assert.equal(await folder.getAttribute('aria-expanded'), 'false');
    await folder.click();
    await page.getByRole('button', { name: 'Rename', exact: true }).click();
    await page.getByRole('heading', { name: 'Rename Folder' }).waitFor();
    const name = page.locator('[wire\\:model="renameFolderName"]');
    await name.fill('Renamed Folder');
    await page.getByRole('button', { name: 'Save', exact: true }).click();
    await page.getByText('Folder renamed successfully.').waitFor();
    await page.getByText('Renamed Folder', { exact: true }).waitFor();
    await page.getByRole('button', { name: 'Upload', exact: true }).click();
    await page.getByText('Click or drag file to this area to upload', { exact: true }).waitFor();
    const transfer = await page.evaluateHandle(bytes => {
        const data = new DataTransfer();
        data.items.add(new File([new Uint8Array(bytes)], 'drag-upload.mp4', { type: 'video/mp4' }));
        return data;
    }, Array.from(video));
    const outsideDrop = await page.getByRole('heading', { name: 'Media Library' }).evaluate((heading, data) => {
        return !heading.dispatchEvent(new DragEvent('drop', { bubbles: true, cancelable: true, dataTransfer: data }));
    }, transfer);
    assert.equal(outsideDrop, true, 'Dropping a file outside the upload area must not navigate');
    const uploadZone = page.locator('[data-media-upload-zone]');
    await uploadZone.dispatchEvent('dragenter', { dataTransfer: transfer });
    assert.match(await uploadZone.getAttribute('class'), /ring-blue-500/);
    await uploadZone.dispatchEvent('dragover', { dataTransfer: transfer });
    const [upload] = await Promise.all([
        page.waitForResponse(response => response.url().endsWith('/admin/media-assets/upload')),
        uploadZone.dispatchEvent('drop', { dataTransfer: transfer }),
    ]);
    assert.ok(upload.ok(), `Dropped video returned HTTP ${upload.status()}`);
    assert.equal((await upload.json()).uploaded[0].title, 'drag-upload');
    await page.getByText('drag-upload.mp4', { exact: true }).waitFor();
    assert.match(page.url(), /\/admin\/media-assets$/);
    await page.getByRole('button', { name: 'My Media', exact: true }).click();
    await folder.waitFor();

    await page.goto(base + '/admin/playlists/' + account.playlist + '/studio');
    await page.getByRole('button', { name: 'Canvas Settings', exact: true }).click();
    const canvas = page.getByRole('dialog', { name: 'Canvas Settings' });
    await canvas.getByRole('spinbutton', { name: 'Width (px)' }).waitFor();
    await page.keyboard.press('Escape');
    await canvas.waitFor({ state: 'hidden' });
    await page.goto(base + '/admin/media-assets');

    await page.getByRole('button', { name: 'Bahasa Indonesia' }).click();
    await page.getByRole('heading', { name: 'Pustaka Media' }).waitFor();
    assert.equal(await page.locator('html').getAttribute('lang'), 'id');
    await page.getByRole('button', { name: 'Tindakan media' }).first().click();
    await page.getByRole('button', { name: 'Pratinjau', exact: true }).waitFor();
    await page.keyboard.press('Escape');
    await page.setViewportSize({ width: 390, height: 844 });
    assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
    assert.deepEqual(errors, []);
    console.log('Content menus and website language passed');
} finally {
    await browser.close();
    fixture('cleanup');
}
