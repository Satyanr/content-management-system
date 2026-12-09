<?php

use App\Livewire\Playlists\PlaylistDeviceSyncStatus;
use App\Livewire\Playlists\PlaylistStudio;
use App\Models\Company;
use App\Models\Device;
use App\Models\MediaAsset;
use App\Models\Playlist;
use App\Models\User;
use App\Services\DeviceLifecycle;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    app()->setLocale('id');
    foreach (['dashboard.view', 'playlists.view', 'playlists.edit', 'devices.view'] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    $this->company = Company::create(['name' => 'Sync Company', 'code' => 'SYNC', 'is_active' => true]);
    $this->user = User::factory()->create(['company_id' => $this->company->id]);
    $this->user->givePermissionTo(['dashboard.view', 'playlists.view', 'playlists.edit', 'devices.view']);
    $this->playlist = Playlist::create(['company_id' => $this->company->id, 'name' => 'Sync Playlist', 'is_active' => true]);
    $this->playlist->pages()->create(['name' => 'Page 1']);
    $this->device = Device::create(['company_id' => $this->company->id, 'name' => 'Lobby Player', 'platform' => 'windows']);
    $this->device->forceFill([
        'primary_playlist_id' => $this->playlist->id,
        'playlist_command_id' => 'command-1',
    ])->save();
    $this->actingAs($this->user);
});

test('saving a playlist waits for the new revision and shows authenticated player byte progress', function () {
    $lifecycle = app(DeviceLifecycle::class);
    $token = $lifecycle->activate([
        'activation_code' => $lifecycle->issue($this->company->id, $this->device->id),
        'platform' => 'windows', 'screen_width' => 1920, 'screen_height' => 1080,
    ])['credential'];
    $headers = ['Authorization' => 'Bearer '.$token, 'X-Player-Schema-Version' => '2'];
    $manifest = fn () => $this->getJson('/api/device/manifest', $headers)->assertOk()->json('revision');
    $report = fn ($revision, $phase, $received, $total) => $this->postJson('/api/device/content-sync', [
        'revision' => $revision, 'phase' => $phase, 'received_bytes' => $received, 'total_bytes' => $total,
    ], $headers);

    $old = $manifest();
    $report($old, 'ready', 0, 0)->assertOk();
    $component = Livewire::test(PlaylistDeviceSyncStatus::class, ['playlistId' => $this->playlist->id])
        ->assertSee('1 / 1 Player siap');

    Storage::fake('local');
    Storage::disk('local')->put('playlist.png', str_repeat('a', 1000));
    $asset = MediaAsset::create([
        'company_id' => $this->company->id, 'title' => 'Updated media', 'type' => 'image', 'disk' => 'local',
        'path' => 'playlist.png', 'file_name' => 'playlist.png', 'original_name' => 'playlist.png',
        'mime_type' => 'image/png', 'size' => 1000, 'is_active' => true,
    ]);
    $zone = $this->playlist->pages()->first()->zones()->create(['name' => 'Window 1', 'width' => 800, 'height' => 600]);
    $zone->items()->create(['media_asset_id' => $asset->id, 'duration_seconds' => 5]);
    Livewire::test(PlaylistStudio::class, ['playlistId' => $this->playlist->id])
        ->set('name', 'Updated playlist')->call('save')->assertHasNoErrors()->assertDispatched('studio-playback-invalidated');

    $report($old, 'ready', 0, 0)->assertOk();
    $component->call('$refresh')
        ->assertSee('0 / 1 Player siap')->assertSee('Menunggu Player mengambil pembaruan')
        ->assertDontSee('role="progressbar"', false);

    $new = $manifest();
    expect($new)->not->toBe($old);
    $report(str_repeat('f', 64), 'downloading', 100, 1000)->assertUnprocessable();
    $report($new, 'downloading', 200, 1001)->assertUnprocessable();
    $report($new, 'ready', 200, 1000)->assertUnprocessable();
    $report($new, 'downloading', 275, 1000)->assertOk();
    $component->call('$refresh')
        ->assertSee('Mengunduh paket playlist')->assertSee('aria-valuenow="275"', false)->assertSee('27%');
    $this->get(route('admin.playlists.assignment', $this->playlist->id))->assertOk()->assertSee('27%');

    $report($new, 'verifying', 1000, 1000)->assertOk();
    $component->call('$refresh')->assertSee('Memverifikasi paket playlist')->assertSee('0 / 1 Player siap');
    $report($new, 'ready', 1000, 1000)->assertOk();
    $component->call('$refresh')->assertSee('1 / 1 Player siap')->assertSee('Paket playlist siap');
});

test('playlist list and studio show the same device progress indicator', function () {
    $this->get('/admin/playlists')
        ->assertOk()
        ->assertSee('0 / 1 Player siap')
        ->assertSee('Menunggu Player mengambil pembaruan');

    $this->get(route('admin.playlists.studio', $this->playlist->id))
        ->assertOk()
        ->assertSee('0 / 1 Player siap')
        ->assertSee('Menunggu Player mengambil pembaruan');

    $this->get(route('admin.playlists.assignment', $this->playlist->id))
        ->assertOk()
        ->assertSee('Menunggu Player mengambil pembaruan');
});

test('sync status cannot expose another workspace playlist', function () {
    $other = Company::create(['name' => 'Other Sync Company', 'code' => 'OSYNC', 'is_active' => true]);
    $foreignPlaylist = Playlist::create(['company_id' => $other->id, 'name' => 'Private Playlist']);

    expect(fn () => Livewire::test(PlaylistDeviceSyncStatus::class, ['playlistId' => $foreignPlaylist->id]))
        ->toThrow(ModelNotFoundException::class);
});
