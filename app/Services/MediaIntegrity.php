<?php

namespace App\Services;

use App\Models\MediaAsset;

class MediaIntegrity
{
    public function __construct(private PrivateMediaPath $paths) {}

    /** The caller owns the handle when a valid file is returned. */
    public function open(MediaAsset $asset, bool $verifyContent = true): ?array
    {
        $path = $this->paths->resolve($asset);
        $handle = $path === null ? false : @fopen($path, 'rb');
        if ($handle === false) {
            return null;
        }

        $stat = fstat($handle);
        if ($stat === false || ($stat['mode'] & 0170000) !== 0100000) {
            fclose($handle);

            return null;
        }
        $stamp = $this->stamp($asset, $stat);
        $stored = $asset->sha256 !== null && hash_equals((string) $asset->checksum_stat, $stamp);
        $recent = $asset->checksum_verified_at?->gte(now()->subSeconds(config('cms.media_integrity_recheck_seconds')));
        if (! $verifyContent && $stored && $recent) {
            return ['handle' => $handle, 'size' => $stat['size'], 'sha256' => $asset->sha256, 'stamp' => $stamp, 'verified' => false];
        }

        $hash = hash_init('sha256');
        $size = hash_update_stream($hash, $handle);
        $after = fstat($handle);
        if ($size !== $stat['size'] || $after === false || $this->stamp($asset, $after) !== $stamp || ! rewind($handle)) {
            fclose($handle);

            return null;
        }

        return ['handle' => $handle, 'size' => $size, 'sha256' => hash_final($hash), 'stamp' => $stamp, 'verified' => true];
    }

    public function record(MediaAsset $asset, array $file): bool
    {
        if (! $file['verified'] || ($asset->sha256 !== null && ! hash_equals($asset->sha256, $file['sha256']))) {
            return false;
        }

        $written = MediaAsset::query()->whereKey($asset->id)->where('company_id', $asset->company_id)
            ->where('disk', $asset->disk)->where('path', $asset->path)->where('sha256', $asset->sha256)
            ->update(['sha256' => $file['sha256'], 'checksum_stat' => $file['stamp'], 'checksum_verified_at' => now()]);

        return $written === 1;
    }

    private function stamp(MediaAsset $asset, array $stat): string
    {
        return hash('sha256', implode("\0", [
            $asset->disk, $asset->path, $stat['dev'], $stat['ino'], $stat['size'], $stat['mtime'], $stat['ctime'],
        ]));
    }
}
