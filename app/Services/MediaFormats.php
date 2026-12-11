<?php

namespace App\Services;

class MediaFormats
{
    private const FORMATS = [
        'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'],
        'webp' => ['image/webp'], 'gif' => ['image/gif'], 'bmp' => ['image/bmp', 'image/x-ms-bmp'],
        'mp4' => ['video/mp4'], 'mov' => ['video/quicktime'], 'avi' => ['video/x-msvideo', 'video/avi', 'video/msvideo'],
        'mpeg' => ['video/mpeg'], 'mpg' => ['video/mpeg'], 'wmv' => ['video/x-ms-wmv', 'video/x-ms-asf'],
        'm4v' => ['video/x-m4v', 'video/mp4'], 'webm' => ['video/webm'], 'pdf' => ['application/pdf'],
    ];

    public static function type(string $extension, ?string $mime): ?string
    {
        if (! in_array($mime, self::FORMATS[strtolower($extension)] ?? [], true)) {
            return null;
        }

        return $mime === 'application/pdf' ? 'pdf' : explode('/', $mime, 2)[0];
    }

    public static function storedType(?string $extension, ?string $mime): ?string
    {
        if ($extension) {
            return self::type($extension, $mime);
        }
        foreach (array_keys(self::FORMATS) as $known) {
            if ($type = self::type($known, $mime)) {
                return $type;
            }
        }

        return null;
    }
}
