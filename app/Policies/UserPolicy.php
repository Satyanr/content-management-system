<?php

namespace App\Policies;

use App\Models\User;
use App\Services\WorkspaceService;
use Spatie\Permission\Models\Role;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $this->allowed($actor, 'users.view');
    }

    public function create(User $actor): bool
    {
        return $this->allowed($actor, 'users.create');
    }

    public function update(User $actor, User $target): bool
    {
        return $this->allowed($actor, 'users.edit') && $this->manage($actor, $target);
    }

    public function delete(User $actor, User $target): bool
    {
        return $this->allowed($actor, 'users.delete') && $this->manage($actor, $target);
    }

    public function assignRole(User $actor, Role $role): bool
    {
        if ($role->guard_name !== 'web') {
            return false;
        }

        if ($actor->hasRole('super-admin')) {
            return true;
        }

        return $actor->company?->is_active
            && ! in_array(strtolower($role->name), ['super-admin', 'admin'], true)
            && $role->permissions->every(fn ($permission) => $actor->hasPermissionTo($permission)
                && ! preg_match('/^(users|roles|permissions)\.(create|edit|delete)$/', $permission->name));
    }

    private function allowed(User $actor, string $permission): bool
    {
        return ($actor->hasRole('super-admin') || $actor->company?->is_active)
            && $actor->can($permission);
    }

    private function manage(User $actor, User $target): bool
    {
        if ($actor->is($target)) {
            return false;
        }

        $workspaceId = app(WorkspaceService::class)->companyId();
        if ($workspaceId !== null && (int) $target->company_id !== $workspaceId) {
            return false;
        }

        if ($actor->hasRole('super-admin')) {
            return true;
        }

        return $target->roles->every(fn (Role $role) => $this->assignRole($actor, $role))
            && $target->getDirectPermissions()->every(fn ($permission) => $actor->hasPermissionTo($permission)
                && ! preg_match('/^(users|roles|permissions)\.(create|edit|delete)$/', $permission->name));
    }
}
