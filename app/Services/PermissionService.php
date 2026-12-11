<?php

namespace App\Services;

use App\Core\Services\BaseService;
use App\Policies\PermissionPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionService extends BaseService
{
    public function create(array $data): Permission
    {
        return $this->transaction(function () use ($data) {
            Gate::authorize('create', Permission::class);
            $data = $this->validated($data);
            $permission = Permission::query()->create([
                'name' => $data['name'],
                'guard_name' => 'web',
            ]);

            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $this->activityLog(
                action: 'created',
                module: 'permissions',
                description: 'Created permission ' . $permission->name,
                subject: $permission,
                newValues: [
                    'id' => $permission->id,
                    'name' => $permission->name,
                    'guard_name' => $permission->guard_name,
                ],
            );

            return $permission;
        });
    }

    public function update(Permission $permission, array $data): Permission
    {
        return $this->transaction(function () use ($permission, $data) {
            $permission = Permission::query()->lockForUpdate()->findOrFail($permission->getKey());
            Gate::authorize('update', $permission);
            $data = $this->validated($data, $permission);
            $oldValues = [
                'name' => $permission->name,
                'guard_name' => $permission->guard_name,
            ];

            $permission->update([
                'name' => $data['name'],
                'guard_name' => 'web',
            ]);

            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $this->activityLog(
                action: 'updated',
                module: 'permissions',
                description: 'Updated permission ' . $permission->name,
                subject: $permission,
                oldValues: $oldValues,
                newValues: [
                    'name' => $permission->name,
                    'guard_name' => $permission->guard_name,
                ],
            );

            return $permission;
        });
    }

    public function delete(Permission $permission): void
    {
        $this->transaction(function () use ($permission) {
            $permission = Permission::query()->lockForUpdate()->findOrFail($permission->getKey());
            Gate::authorize('delete', $permission);
            $oldValues = [
                'id' => $permission->id,
                'name' => $permission->name,
                'guard_name' => $permission->guard_name,
            ];

            $this->activityLog(action: 'deleted', module: 'permissions', description: 'Deleted permission ' . $permission->name, subject: $permission, oldValues: $oldValues);

            $permission->delete();

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        });
    }

    private function validated(array $data, ?Permission $permission = null): array
    {
        $data = Validator::make($data, [
            'name' => ['required', 'string', 'max:255', Rule::unique('permissions', 'name')->where('guard_name', 'web')->ignore($permission)],
        ])->validate();
        abort_if(PermissionPolicy::isReserved(trim($data['name'])), 403);

        return $data;
    }
}
