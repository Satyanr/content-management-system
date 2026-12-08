<?php

namespace App\Services;

use App\Models\Playlist;

/** Pure serialization: caller loads scoped relations and authorizes each media item. */
class PlaylistLayout
{
    public function serialize(Playlist $playlist, callable $item): array
    {
        $pages = $playlist->pages->sortBy([['sort_order', 'asc'], ['id', 'asc']])
            ->map(function ($page) use ($playlist, $item) {
                $zones = $page->zones->sortBy([['z_index', 'asc'], ['id', 'asc']])->map(fn ($zone) => [
                    'id' => $zone->id, 'name' => $zone->name,
                    'x' => $zone->x, 'y' => $zone->y, 'width' => $zone->width, 'height' => $zone->height,
                    'z_index' => $zone->z_index, 'visible' => $zone->is_visible, 'fit_mode' => $zone->fit_mode, 'keep_aspect_ratio' => $zone->keep_aspect_ratio,
                    'items' => $zone->items->sortBy([['sort_order', 'asc'], ['id', 'asc']])->map(fn ($entry) => $item($entry, $zone))->values()->all(),
                ])->values()->all();

                return [
                    'id' => $page->id, 'name' => $page->name, 'sort_order' => $page->sort_order,
                    'durationMode' => 'content',
                    'duration' => $this->estimateDuration($zones, $page->duration_seconds),
                    'background' => $page->background_color ?: $playlist->background_color,
                    'zones' => $zones,
                ];
            })->values();

        return [
            'id' => $playlist->id, 'name' => $playlist->name,
            'width' => $playlist->canvas_width, 'height' => $playlist->canvas_height,
            'background' => $playlist->background_color,
            'totalDuration' => $pages->sum('duration'),
            'pages' => $pages->all(),
        ];
    }

    private function estimateDuration(array $zones, int $legacyDuration): int
    {
        $longest = 1;
        foreach ($zones as $zone) {
            if (! $zone['visible']) {
                continue;
            }

            $duration = 0;
            $pending = false;
            foreach ($zone['items'] as $item) {
                if (! $item['available']) {
                    continue;
                }
                $seconds = $item['duration'] ?? $item['knownDuration'];
                $duration += $seconds ?? 0;
                $pending = $pending || $seconds === null;
            }
            // Older players read the integer estimate while current clients resolve unknown clips.
            $longest = max($longest, (int) ceil($duration), $pending ? $legacyDuration : 0);
        }

        return $longest;
    }
}
