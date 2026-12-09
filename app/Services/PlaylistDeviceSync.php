<?php

namespace App\Services;

use App\Models\Device;
use App\Models\Playlist;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class PlaylistDeviceSync
{
    /** Identify a saved playlist independently of schedules, device metadata and play counters. */
    public function versions(Collection $playlists, int $companyId): array
    {
        $playlists->loadMissing(['pages.zones.items.mediaAsset' => fn ($query) => $query
            ->where('company_id', $companyId)->where('is_active', true)->whereIn('type', ['image', 'video'])]);

        return $playlists->mapWithKeys(function (Playlist $playlist) {
            $pages = $playlist->pages->sortBy('id')->map(fn ($page) => [
                $page->only(['id', 'name', 'sort_order', 'duration_seconds', 'background_color']),
                $page->zones->sortBy('id')->map(fn ($zone) => [
                    $zone->only(['id', 'name', 'x', 'y', 'width', 'height', 'z_index', 'is_visible', 'fit_mode', 'keep_aspect_ratio']),
                    $zone->items->sortBy('id')->map(fn ($item) => [
                        $item->only(['id', 'media_asset_id', 'sort_order', 'duration_seconds', 'settings', 'max_plays']),
                        $item->mediaAsset?->only(['title', 'type', 'mime_type', 'disk', 'path', 'size', 'duration', 'metadata']),
                    ])->values()->all(),
                ])->values()->all(),
            ])->values()->all();
            $settings = $playlist->only(['name', 'canvas_width', 'canvas_height', 'background_color', 'is_active']);

            return [$playlist->id => hash('sha256', json_encode([$settings, $pages], JSON_THROW_ON_ERROR))];
        })->all();
    }

    public function forPlaylists(Collection $playlists, int $companyId): array
    {
        $devices = Device::forCompany($companyId)->whereIn('primary_playlist_id', $playlists->modelKeys())
            ->orderBy('name')->orderBy('id')->get()->groupBy('primary_playlist_id');
        $versions = $this->versions($playlists->filter(fn (Playlist $playlist) => $devices->has($playlist->id)), $companyId);

        return $devices->map(fn ($assigned, $playlistId) => $assigned->mapWithKeys(fn (Device $device) => [
            $device->id => ['name' => $device->name] + $this->deviceStatus($device, $playlistId, $versions[$playlistId]),
        ])->all())->all();
    }

    private function deviceStatus(Device $device, int $playlistId, string $version): array
    {
        $sync = $device->content_sync;
        $matches = fn ($report) => $device->playlist_command_id && ($report['command'] ?? null) === $device->playlist_command_id
            && ($report['version'] ?? null) === $version;
        $progress = $sync['progress'] ?? [];
        $installed = $matches($sync['ready'] ?? []);
        $applied = $device->playlist_command_id && $device->reported_command_id === $device->playlist_command_id
            && $device->reported_playlist_id === $playlistId
            && ($device->reported_playlist_version === $version || $device->reported_revision === null);

        if ($matches($progress) && $progress['at'] >= now()->subSeconds(45)->timestamp && $progress['phase'] !== 'ready'
            && ((! $installed && ! $applied) || $progress['total'] > 0)) {
            return ['phase' => $progress['phase'], 'received' => $progress['received'], 'total' => $progress['total']];
        }

        return ['phase' => $installed || $applied ? 'ready' : 'waiting'];
    }

    public function report(Device $device, array $input): void
    {
        $valid = validator($input, [
            'revision' => ['required', 'regex:/^[a-f0-9]{64}$/D'],
            'phase' => ['required', 'in:preparing,downloading,verifying,ready,failed'],
            'received_bytes' => ['required', 'integer', 'min:0', 'lte:total_bytes'],
            'total_bytes' => ['required', 'integer', 'min:0'],
        ])->validate();
        $package = DB::table('device_playback_packages')->where('company_id', $device->company_id)
            ->where('device_id', $device->id)->where('revision', $valid['revision'])->first();
        abort_unless($package, 422);
        $grants = json_decode($package->grants, true, flags: JSON_THROW_ON_ERROR);
        abort_unless(isset($grants['playlistVersions'], $grants['mediaBytes']) && $valid['total_bytes'] <= $grants['mediaBytes'], 422);
        abort_if(in_array($valid['phase'], ['verifying', 'ready'], true) && (int) $valid['received_bytes'] !== (int) $valid['total_bytes'], 422);

        DB::transaction(function () use ($device, $valid, $grants) {
            $locked = Device::forCompany($device->company_id)->lockForUpdate()->findOrFail($device->id);
            abort_unless($locked->playlist_command_id === ($grants['primaryCommandId'] ?? null), 409);
            $version = $grants['playlistVersions'][$locked->primary_playlist_id] ?? null;
            if ($version === null) {
                return;
            }
            $sync = $locked->content_sync ?? [];
            $sync['progress'] = [
                'command' => $locked->playlist_command_id, 'version' => $version,
                'phase' => $valid['phase'], 'received' => (int) $valid['received_bytes'],
                'total' => (int) $valid['total_bytes'], 'at' => now()->timestamp,
            ];
            if ($valid['phase'] === 'ready') {
                $sync['ready'] = $sync['progress'];
            }
            $locked->forceFill(['content_sync' => $sync])->save();
        });
    }
}
