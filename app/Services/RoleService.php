<?php

namespace App\Services;

use App\Core\Services\BaseService;
use App\Policies\RolePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class RoleService extends BaseService
{
    public function create(array $data): Role
    {
        return $this->transaction(function () use ($data) {
            Gate::authorize('create', Role::class);
            $data = $this->validated($data);
            $role = Role::query()->create([
                'name' => $data['name'],
                'guard_name' => 'web',
            ]);

            $role->syncPermissions($data['permissions'] ?? []);

            $this->activityLog(
                action: 'created',
                module: 'roles',
                description: 'Created role ' . $role->name,
                subject: $role,
                newValues: [
                    'id' => $role->id,
                    'name' => $role->name,
                    'permissions' => $data['permissions'] ?? [],
                ]
            );

            return $role;
        });
    }

    public function update(Role $role, array $data): Role
    {
        return $this->transaction(function () use ($role, $data) {
            $role = Role::query()->lockForUpdate()->findOrFail($role->getKey());
            Gate::authorize('update', $role);
            $data = $this->validated($data, $role);
            $role->load('permissions');

            $oldValues = [
                'name' => $role->name,
                'permissions' => $role->permissions
                    ->pluck('name')
                    ->values()
                    ->toArray(),
            ];

            $role->update([
                'name' => $data['name'],
                'guard_name' => 'web',
            ]);

            $role->syncPermissions($data['permissions'] ?? []);

            $role->load('permissions');

            $this->activityLog(
                action: 'updated',
                module: 'roles',
                description: 'Updated role ' . $role->name,
                subject: $role,
                oldValues: $oldValues,
                newValues: [
                    'name' => $role->name,
                    'permissions' => $role->permissions
                        ->pluck('name')
                        ->values()
                        ->toArray(),
                ]
            );

            return $role;
        });
    }

    public function delete(Role $role): void
    {
        $this->transaction(function () use ($role) {
            $role = Role::query()->lockForUpdate()->findOrFail($role->getKey());
            Gate::authorize('delete', $role);

            $role->load('permissions');

            $oldValues = [
                'id' => $role->id,
                'name' => $role->name,
                'permissions' => $role->permissions
                    ->pluck('name')
                    ->values()
                    ->toArray(),
            ];

            $this->activityLog(
                action: 'deleted',
                module: 'roles',
                description: 'Deleted role ' . $role->name,
                subject: $role,
                oldValues: $oldValues
            );

            $role->delete();
        });
    }

    private function validated(array $data, ?Role $role = null): array
    {
        $data = Validator::make($data, [
            'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->where('guard_name', 'web')->ignore($role)],
            'permissions' => ['sometimes', 'array', 'max:250'],
            'permissions.*' => ['required', 'string', 'distinct', Rule::exists('permissions', 'name')->where('guard_name', 'web')],
        ])->validate();
        abort_if(in_array(strtolower(trim($data['name'])), RolePolicy::SYSTEM_ROLES, true), 403);

        return $data;
    }
}
