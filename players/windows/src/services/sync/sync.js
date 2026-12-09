import { open, stat, rm, rename } from 'node:fs/promises';
import { digest } from '../cache/store.js';
import { validateManifest } from '../api/manifest.js';
import { ApiError } from '../api/client.js';

export async function download(api, store, asset, revision, signal, onBytes = () => {}) {
    if (await store.verified(asset)) { onBytes(asset.size); return; }
    const hash = asset.checksum.value, partial = store.blob(hash, true), final = store.blob(hash);
    let offset = await stat(partial).then(s => s.size).catch(() => 0);
    if (offset > asset.size) { await rm(partial, { force: true }); offset = 0; }
    if (offset === asset.size && await digest(partial).catch(() => '') === hash) { await rename(partial, final); onBytes(offset); return; }
    if (offset === asset.size) { await rm(partial, { force: true }); offset = 0; }
    const headers = { 'X-Content-Revision': revision };
    if (offset) Object.assign(headers, { Range: 'bytes=' + offset + '-', 'If-Range': '"' + hash + '"' });
    const response = await api.request(asset.downloadUrl, { headers, signal });
    const expectedEtag = '"' + hash + '"';
    if (![200, 206].includes(response.status) || response.headers.get('etag') !== expectedEtag || response.headers.get('x-content-revision') !== revision) { await response.body?.cancel(); throw new ApiError('download_version_invalid'); }
    if (response.status === 206 && (!offset || response.headers.get('content-range') !== `bytes ${offset}-${asset.size - 1}/${asset.size}`)) { await response.body?.cancel(); throw new ApiError('download_range_invalid'); }
    if (response.status === 200) offset = 0;
    if (response.headers.has('content-length') && Number(response.headers.get('content-length')) !== asset.size - offset) { await response.body?.cancel(); throw new ApiError('download_size_invalid'); }
    const reader = response.body?.getReader();
    if (!reader) throw new ApiError('download_interrupted');
    let file;
    let written = offset;
    try {
        file = await open(partial, offset ? 'a' : 'w', 0o600);
        onBytes(written);
        for (;;) {
            const { done, value: chunk } = await reader.read().catch(() => {
                throw new ApiError(signal?.aborted ? 'cancelled' : 'download_interrupted');
            });
            if (signal?.aborted) throw new ApiError('cancelled');
            if (done) break;
            if (written + chunk.length > asset.size) throw new ApiError('download_size_invalid');
            let cursor = 0;
            while (cursor < chunk.length) {
                const { bytesWritten } = await file.write(chunk, cursor, chunk.length - cursor);
                if (!bytesWritten) throw new ApiError('download_write_failed');
                cursor += bytesWritten;
            }
            written += chunk.length;
            onBytes(written);
        }
        await file.sync();
    } finally {
        await reader.cancel().catch(() => {});
        await file?.close();
    }
    if (written !== asset.size) throw new ApiError('download_interrupted');
    if (await digest(partial) !== hash) { await rm(partial, { force: true }); throw new ApiError('download_checksum_invalid'); }
    await rename(partial, final);
}
export class SyncManager {
    constructor({ api, store, publicId, clock, onPackage = () => {}, onState = () => {}, onProgress = () => {} }) { Object.assign(this, { api, store, publicId, clock, onPackage, onState, onProgress }); this.active = null; this.previous = null; this.etag = null; this.busy = false; }
    cancel() { this.controller?.abort(); }
    async sync() {
        if (this.busy) return;
        this.busy = true; this.controller = new AbortController(); const signal = this.controller.signal;
        let staging = false, revision, received = 0, total = 0, updateTimer;
        const publish = phase => {
            clearTimeout(updateTimer);
            updateTimer = undefined;
            this.onProgress({ revision, phase, received, total });
        };
        try {
            const sent = this.clock.monotonic();
            const result = await this.api.json('/api/device/manifest', { headers: this.etag ? { 'If-None-Match': this.etag } : {}, signal });
            if (result.response.status === 304) {
                if (!this.active) { this.etag = null; throw new ApiError('manifest_cache_missing'); }
                this.clock.align(result.response.headers.get('x-server-time-utc'), sent);
                return;
            }
            const manifest = validateManifest(result.data, this.publicId);
            revision = manifest.revision;
            staging = revision !== this.active?.revision;
            if (staging) { this.onState(true); publish('preparing'); }
            const assets = await this.store.reserve(manifest);
            total = assets.reduce((sum, asset) => sum + asset.size, 0);
            if (staging && total > 0) publish('downloading');
            let index = 0, failure;
            const workers = Array.from({ length: 2 }, async () => {
                try {
                    while (index < assets.length && !signal.aborted) {
                        const asset = assets[index++];
                        let written = 0;
                        await download(this.api, this.store, asset, revision, signal, bytes => {
                            received += bytes - written;
                            written = bytes;
                            if (staging && total > 0 && !updateTimer) {
                                updateTimer = setTimeout(() => publish('downloading'), 200);
                            }
                        });
                    }
                } catch (error) {
                    failure ??= error;
                    this.controller.abort();
                }
            });
            await Promise.all(workers);
            if (failure) throw failure;
            if (signal.aborted) throw new ApiError('cancelled');
            if (staging) publish('verifying');
            const confirmSent = this.clock.monotonic();
            const confirmed = await this.api.json('/api/device/manifest', { signal });
            const confirmReceived = this.clock.monotonic();
            const final = validateManifest(confirmed.data, this.publicId);
            if (final.revision !== manifest.revision) throw new ApiError('sync_revision_changed', 409);
            if (signal.aborted) throw new ApiError('cancelled');
            await this.onPackage(final);
            if (signal.aborted) throw new ApiError('cancelled');
            await this.store.promote(final);
            if (staging) this.previous = this.active;
            this.active = final; this.etag = confirmed.response.headers.get('etag');
            this.clock.align(final.serverTimeUtc, confirmSent, confirmReceived);
            if (staging) {
                staging = false;
                this.onState(false);
            }
            publish('ready');
            await this.store.gc();
        } catch (error) {
            if (staging) publish('failed');
            throw error;
        } finally {
            this.busy = false;
            if (staging) this.onState(false);
        }
    }
}
