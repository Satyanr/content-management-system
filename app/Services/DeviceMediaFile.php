<?php

namespace App\Services;

use App\Models\MediaAsset;

class DeviceMediaFile
{
    public function __construct(private MediaIntegrity $integrity) {}

    public function open(MediaAsset $asset, bool $verifyContent = true): ?array
    {
        if (! $asset->is_active || ! in_array($asset->type, ['image', 'video'], true)) {
            return null;
        }
        $file = $this->integrity->open($asset, $verifyContent);
        if ($file !== null && $asset->sha256 !== null && ! hash_equals($asset->sha256, $file['sha256'])) {
            fclose($file['handle']);

            return null;
        }

        return $file;
    }

    public function metadata(MediaAsset $asset): array
    {
        $file = $this->open($asset, verifyContent: false);
        if ($file) {
            fclose($file['handle']);
            if ($file['verified'] && $asset->sha256 !== null) {
                $this->integrity->record($asset, $file);
            }
        }
        $mime = $asset->mime_type;
        $mime = is_string($mime) && preg_match('#^(?:image|video)/[a-zA-Z0-9.+-]+$#D', $mime) ? $mime : 'application/octet-stream';

        return ['id' => $asset->id, 'type' => $asset->type, 'mimeType' => $mime,
            'size' => $file ? $file['size'] : null, 'checksum' => $file ? ['algorithm' => 'sha256', 'value' => $file['sha256']] : null,
            'available' => $file !== null, 'downloadUrl' => route('device.media', ['media' => $asset->id], false)];
    }
}
