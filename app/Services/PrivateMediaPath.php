<?php

namespace App\Services;

use App\Models\MediaAsset;
use Illuminate\Support\Facades\Storage;

class PrivateMediaPath
{
    public function resolve(MediaAsset $asset): ?string
    {
        $path = $asset->path;
        if (! in_array($asset->disk, ['local', 'public'], true)
            || ! is_string($path) || $path === ''
            || preg_match('/[\x00-\x1f\x7f:\\\\]/', $path)
            || array_intersect(explode('/', $path), ['', '.', '..'])
            || (str_starts_with(strtolower($path), 'companies/') && ! str_starts_with(strtolower($path), 'companies/'.$asset->company_id.'/'))) {
            return null;
        }

        $root = realpath(Storage::disk($asset->disk)->path(''));
        if ($root === false) {
            return null;
        }
        $expected = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path);
        clearstatcache(true, $expected);
        $resolved = realpath($expected);
        if ($resolved === false || ! is_file($resolved)) {
            return null;
        }
        $matches = PHP_OS_FAMILY === 'Windows' ? strcasecmp($resolved, $expected) === 0 : $resolved === $expected;

        return $matches ? $resolved : null;
    }
}
