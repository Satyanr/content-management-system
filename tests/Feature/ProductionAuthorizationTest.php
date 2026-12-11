<?php

use App\Livewire\Users\UserTable;
use App\Models\User;
use App\Services\PermissionService;
use App\Services\RoleService;
use App\Services\SettingService;
use App\Services\UserService;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use App\Services\WorkspaceService;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;

function provisionAccessTest(): array
{
    foreach (['users.view', 'users.create', 'users.edit', 'users.delete', 'roles.create', 'roles.edit',
        'roles.delete', 'permissions.create', 'permissions.edit', 'permissions.delete', 'settings.edit', 'media.view'] as $name) {
        Permission::findOrCreate($name, 'web');
    }
    $super = Role::findOrCreate('super-admin', 'web');
    $super->givePermissionTo(Permission::all());
    $admin = Role::findOrCreate('admin', 'web');
    $admin->givePermissionTo(['users.view', 'users.create', 'users.edit', 'users.delete', 'roles.create', 'permissions.edit', 'settings.edit']);
    $operator = Role::findOrCreate('operator', 'web');
    $adminUser = dashboardUser()->assignRole($admin);
    $superUser = User::factory()->create(['company_id' => $adminUser->company_id])->assignRole($super);
    $operatorUser = User::factory()->create(['company_id' => $adminUser->company_id])->assignRole($operator);

    return [$adminUser, $superUser, $operatorUser];
}

function userUpdateValues(User $user, string $role = 'operator'): array
{
    return ['name' => $user->name, 'email' => $user->email, 'company_id' => $user->company_id, 'role' => $role];
}

it('denies user writes outside delegation scope and permits an ordinary same-company edit', function () {
    [$admin, $super, $operator] = provisionAccessTest();
    $other = dashboardUser();
    foreach (['create', 'update', 'delete', 'assignRole'] as $name) {
        $admin->givePermissionTo(Permission::findOrCreate($name, 'web'));
    }
    $this->actingAs($admin);
    $users = app(UserService::class);

    foreach ([$super, $other, $admin] as $protected) {
        expect(fn () => $users->update($protected, userUpdateValues($protected)))->toThrow(AuthorizationException::class);
        expect(fn () => $users->delete($protected))->toThrow(AuthorizationException::class);
    }
    $strongerRole = Role::findOrCreate('library reviewer', 'web')->givePermissionTo('media.view');
    foreach (['super-admin', 'admin', $strongerRole->name] as $name) {
        expect(fn () => $users->update($operator, userUpdateValues($operator, $name)))->toThrow(AuthorizationException::class);
    }
    expect(fn () => $users->create([
        'name' => 'External', 'email' => 'external@example.test', 'company_id' => $other->company_id,
        'password' => 'a-long-local-test-password', 'role' => 'operator',
    ]))->toThrow(HttpException::class);

    $users->update($operator, [...userUpdateValues($operator), 'name' => 'Updated Operator']);
    expect($operator->fresh()->name)->toBe('Updated Operator');
    expect($super->fresh()->hasRole('super-admin'))->toBeTrue();
});

it('protects global roles and permissions and keeps custom roles available to super administrators', function () {
    [$admin, $super] = provisionAccessTest();
    $roles = app(RoleService::class);
    $permissions = app(PermissionService::class);
    $this->actingAs($admin);
    expect(fn () => $roles->create(['name' => 'reviewer']))->toThrow(AuthorizationException::class);
    expect(fn () => $permissions->update(Permission::findByName('media.view'), ['name' => 'other']))->toThrow(AuthorizationException::class);

    $this->actingAs($super);
    foreach (['super-admin', 'admin', 'operator'] as $name) {
        $systemRole = Role::findByName($name);
        expect(fn () => $roles->delete($systemRole))->toThrow(AuthorizationException::class);
        expect(fn () => $roles->update($systemRole, ['name' => 'replacement']))->toThrow(AuthorizationException::class);
    }
    expect(fn () => $permissions->delete(Permission::findByName('media.view')))->toThrow(AuthorizationException::class);
    $custom = $roles->create(['name' => 'reviewer', 'permissions' => ['media.view']]);
    expect($custom->hasPermissionTo('media.view'))->toBeTrue();
    $roles->delete($custom);
    expect($custom->fresh())->toBeNull();
});

it('protects the last verified super administrator from self-deletion', function () {
    [, $super] = provisionAccessTest();
    $this->actingAs($super);
    User::factory()->unverified()->create()->assignRole('super-admin');

    expect(fn () => app(UserService::class)->deleteOwn('password'))->toThrow(HttpException::class);
    expect($super->fresh()->hasRole('super-admin'))->toBeTrue();
});

it('restricts tenant settings and respects updated company state', function () {
    [$admin, , $operator] = provisionAccessTest();
    $other = dashboardUser();
    $this->actingAs($admin);
    $settings = app(SettingService::class);
    expect(fn () => $settings->set('maintenance_mode', '1'))->toThrow(HttpException::class);
    expect(fn () => $settings->set('app_name', 'Other company', $other->company_id))->toThrow(HttpException::class);
    $settings->set('app_name', 'My company', $admin->company_id);
    expect($settings->get('app_name', companyId: $admin->company_id))->toBe('My company');

    $admin->company()->update(['is_active' => false]);
    $this->actingAs($admin->fresh());
    expect(fn () => app(UserService::class)->update($operator, userUpdateValues($operator)))->toThrow(AuthorizationException::class);
});

it('locks the user selection and rejects unauthorized Livewire edit actions', function () {
    [$admin, $super, $operator] = provisionAccessTest();
    $this->actingAs($admin);
    Livewire::test(UserTable::class)->call('edit', $super->id)->assertForbidden();
    $component = Livewire::test(UserTable::class)->call('edit', $operator->id);
    expect(fn () => $component->set('userId', $super->id))->toThrow(CannotUpdateLockedPropertyException::class);
});

function signedUserTableSnapshot(string $html): string
{
    preg_match_all('/wire:snapshot="([^"]+)"/', $html, $matches);
    foreach ($matches[1] as $encoded) {
        $snapshot = html_entity_decode($encoded, ENT_QUOTES);
        if ((json_decode($snapshot, true)['memo']['name'] ?? null) === 'users.user-table') {
            return $snapshot;
        }
    }

    throw new RuntimeException('No rendered user table snapshot.');
}

function authorizedUserTableRefresh(string $snapshot): array
{
    return ['components' => [['snapshot' => $snapshot, 'updates' => ['search' => 'operator'], 'calls' => []]]];
}

it('rechecks permissions and company status when a mounted user table refreshes', function () {
    [$admin] = provisionAccessTest();
    $this->actingAs($admin);
    $snapshot = signedUserTableSnapshot($this->get(route('admin.users.index'))->assertOk()->getContent());
    $uri = app('livewire')->getUpdateUri();
    $this->postJson($uri, authorizedUserTableRefresh($snapshot), ['X-Livewire' => 'true'])->assertOk();

    $role = Role::findByName('admin');
    $role->revokePermissionTo('users.view');
    $this->actingAs($admin->fresh())->postJson($uri, authorizedUserTableRefresh($snapshot), ['X-Livewire' => 'true'])->assertForbidden();
    $role->givePermissionTo('users.view');
    $admin->company()->update(['is_active' => false]);
    $this->actingAs($admin->fresh())->postJson($uri, authorizedUserTableRefresh($snapshot), ['X-Livewire' => 'true'])->assertForbidden();
});

it('invalidates the mounted component when the global administrator switches workspace', function () {
    [, $super] = provisionAccessTest();
    $super->givePermissionTo('dashboard.view');
    $other = dashboardUser();
    $this->actingAs($super);
    $snapshot = signedUserTableSnapshot($this->get(route('admin.users.index'))->assertOk()->getContent());
    app(WorkspaceService::class)->setCompany($other->company_id);
    $this->postJson(app('livewire')->getUpdateUri(), authorizedUserTableRefresh($snapshot), ['X-Livewire' => 'true'])->assertConflict();
});
