<?php

use App\Livewire\Companies\CompanyTable;
use App\Livewire\Media\MediaTable;
use App\Models\Company;
use App\Models\MediaAsset;
use App\Models\User;
use App\Services\WorkspaceService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    app()->setLocale('id');
    $this->company = Company::create(['name' => 'Storage A', 'code' => 'STORAGE-A', 'is_active' => true]);
    $this->otherCompany = Company::create(['name' => 'Storage B', 'code' => 'STORAGE-B', 'is_active' => true]);
    $this->user = User::factory()->create(['company_id' => $this->company->id]);
    $this->superAdmin = User::factory()->create()->assignRole(Role::create(['name' => 'super-admin']));

    $permissions = ['dashboard.view', 'media.view', 'media.create', 'media.delete', 'companies.view', 'companies.edit'];
    foreach ($permissions as $permission) {
        Permission::create(['name' => $permission]);
    }
    $this->user->givePermissionTo($permissions);
    $this->superAdmin->givePermissionTo($permissions);

    $this->actingAs($this->user);
    Storage::fake('local');
});

function seedStorageUsage(Company $company, int $bytes): MediaAsset
{
    $media = $company->mediaAssets()->create([
        'title' => 'Legacy media',
        'original_name' => 'legacy.png',
        'file_name' => 'legacy.png',
        'disk' => 'local',
        'path' => "companies/{$company->id}/media/legacy.png",
        'type' => 'image',
        'size' => $bytes,
        'is_active' => false,
    ]);

    Storage::disk('local')->put($media->path, 'legacy data');

    return $media;
}

test('company storage defaults to 5 GB in the database and in the form', function () {
    $id = DB::table('companies')->insertGetId(['name' => 'Database default', 'code' => 'STORAGE-DEFAULT']);

    expect(Company::findOrFail($id)->storage_limit_bytes)->toBe(5_368_709_120)
        ->and($this->company->storage_limit_bytes)->toBe(5_368_709_120);

    Livewire::actingAs($this->superAdmin)->test(CompanyTable::class)
        ->assertSee('0 B dari 5 GB')
        ->call('openModal')
        ->assertSet('storageLimitGb', '5');
});

it('rejects unsupported extensions and enforces the configured total batch limit', function () {
    $this->postJson('/admin/media-assets/upload', [
        'files' => [UploadedFile::fake()->image('sample.png'), UploadedFile::fake()->image('sample.php')],
    ])->assertUnprocessable()->assertJsonValidationErrors('files.1');
    config(['cms.media_max_batch_kib' => 1]);
    $this->postJson('/admin/media-assets/upload', [
        'files' => [UploadedFile::fake()->image('one.png')->size(1), UploadedFile::fake()->image('two.png')->size(1)],
    ])->assertUnprocessable()->assertJsonValidationErrors('files');
    expect(\App\Models\MediaAsset::count())->toBe(0);
});

test('a full upload batch is checked against existing usage and can fill the company to exactly its quota', function () {
    seedStorageUsage($this->company, $this->company->storage_limit_bytes - 1024);

    $this->postJson('/admin/media-assets/upload', [
        'files' => [UploadedFile::fake()->image('one.png')->size(1), UploadedFile::fake()->image('two.png')->size(1)],
    ])->assertUnprocessable()->assertJsonValidationErrors('files');

    expect($this->company->mediaAssets()->count())->toBe(1)
        ->and(Storage::disk('local')->allFiles())->toHaveCount(1);

    $this->postJson('/admin/media-assets/upload', [
        'files' => [UploadedFile::fake()->image('fits.png')->size(1)],
    ])->assertOk()->assertJsonCount(1, 'uploaded');

    Livewire::test(MediaTable::class)->assertSee('5.00 GB dari 5 GB')->assertSee('Kuota penuh');
});

test('the upload limit and its display only use the authenticated company workspace', function () {
    seedStorageUsage($this->otherCompany, $this->otherCompany->storage_limit_bytes);

    $this->withSession([WorkspaceService::SESSION_KEY => $this->otherCompany->id])
        ->postJson('/admin/media-assets/upload', ['files' => [UploadedFile::fake()->image('separate.png')->size(1)]])
        ->assertOk();

    expect($this->company->mediaAssets()->count())->toBe(1)
        ->and($this->otherCompany->mediaAssets()->count())->toBe(1);

    Livewire::test(MediaTable::class)->assertSee('1.00 KB dari 5 GB')->assertDontSee('Kuota penuh');

    $this->actingAs($this->superAdmin)->postJson('/admin/media-assets/upload', [
        'files' => [UploadedFile::fake()->image('other-full.png')->size(1)],
    ])->assertUnprocessable()->assertJsonValidationErrors('files');
});

test('a regular user with company edit permission cannot change the quota', function () {
    Livewire::test(CompanyTable::class)
        ->assertDontSee('Batas penyimpanan (GB)')
        ->set('isEdit', true)
        ->set('storageLimitGb', '10')
        ->call('save')
        ->assertForbidden();

    expect($this->company->fresh()->storage_limit_bytes)->toBe(5_368_709_120);
});

test('super admin can lower and raise a quota with existing media, and deletion makes space available again', function () {
    $legacy = seedStorageUsage($this->company, 2 * Company::BYTES_PER_GB);

    $companyForm = Livewire::actingAs($this->superAdmin)->test(CompanyTable::class)
        ->call('edit', $this->company->id)
        ->set('storageLimitGb', '0')
        ->call('save')
        ->assertHasErrors(['storageLimitGb' => 'min'])
        ->set('storageLimitGb', '1')
        ->call('save')
        ->assertHasNoErrors();

    expect($this->company->fresh()->storage_limit_bytes)->toBe(Company::BYTES_PER_GB);
    Storage::disk('local')->assertExists($legacy->path);

    $this->actingAs($this->user)->postJson('/admin/media-assets/upload', [
        'files' => [UploadedFile::fake()->image('over.png')],
    ])->assertUnprocessable()->assertJsonValidationErrors('files');

    Livewire::test(MediaTable::class)->call('delete', $legacy->id)->assertSee('0 B dari 1 GB');
    Storage::disk('local')->assertMissing($legacy->path);

    $this->postJson('/admin/media-assets/upload', [
        'files' => [UploadedFile::fake()->image('room.png')],
    ])->assertOk();

    $this->actingAs($this->superAdmin);
    $companyForm->call('edit', $this->company->id)
        ->set('storageLimitGb', '12')
        ->call('save')
        ->assertHasNoErrors();

    expect($this->company->fresh()->storage_limit_bytes)->toBe(12 * Company::BYTES_PER_GB);
});

test('a failed write rolls back upload records and cleans up files already written in the batch', function () {
    MediaAsset::creating(function (MediaAsset $media) {
        if ($media->original_name === 'fail.png') {
            throw new RuntimeException('Simulated failed media insert.');
        }
    });

    $this->postJson('/admin/media-assets/upload', [
        'files' => [UploadedFile::fake()->image('first.png'), UploadedFile::fake()->image('fail.png')],
    ])->assertServerError();

    expect($this->company->mediaAssets()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBeEmpty();
});
