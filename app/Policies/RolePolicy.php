<?php

namespace App\Policies;

use App\Models\User;
use Spatie\Permission\Models\Role;

class RolePolicy
{
    public const SYSTEM_ROLES = ['super-admin', 'admin', 'operator'];

    public function create(User $actor): bool
    {
        return $actor->hasRole('super-admin') && $actor->can('roles.create');
    }

    public function update(User $actor, Role $role): bool
    {
        return $actor->hasRole('super-admin') && $actor->can('roles.edit') && $this->isCustom($role);
    }

    public function delete(User $actor, Role $role): bool
    {
        return $actor->hasRole('super-admin') && $actor->can('roles.delete') && $this->isCustom($role);
    }

    private function isCustom(Role $role): bool
    {
        return $role->guard_name === 'web' && ! in_array(strtolower($role->name), self::SYSTEM_ROLES, true);
    }
}
