<?php

namespace App\Livewire\Playlists;

use App\Services\PlaylistDeviceSync;
use App\Services\PlaylistWorkspace;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class PlaylistDeviceSyncStatus extends Component
{
    #[Locked]
    public int $playlistId;

    public function mount(int $playlistId): void
    {
        $this->playlistId = $playlistId;
    }

    #[On('studio-playback-invalidated')]
    public function refreshStatus(): void {}

    public function render(PlaylistDeviceSync $sync)
    {
        Gate::authorize('devices.view');
        $playlist = app(PlaylistWorkspace::class)->find($this->playlistId);

        return view('livewire.playlists.playlist-device-sync-status', [
            'playlist' => $playlist,
            'statuses' => $sync->forPlaylists(new Collection([$playlist]), $playlist->company_id)[$playlist->id] ?? [],
        ]);
    }
}
