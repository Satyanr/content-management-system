<?php

namespace App\Policies;

use App\Models\User;
use Spatie\Permission\Models\Permission;

class PermissionPolicy
{
    public function create(User $actor): bool
    {
        return $actor->hasRole('super-admin') && $actor->can('permissions.create');
    }

    public function update(User $actor, Permission $permission): bool
    {
        return $actor->hasRole('super-admin') && $actor->can('permissions.edit') && $this->isCustom($permission);
    }

    public function delete(User $actor, Permission $permission): bool
    {
        return $actor->hasRole('super-admin') && $actor->can('permissions.delete') && $this->isCustom($permission);
    }

    public static function isReserved(string $name): bool
    {
        $prefix = strtolower(explode('.', $name, 2)[0]);

        return in_array($prefix, [
            'activity_logs', 'companies', 'dashboard', 'devices', 'login_histories', 'media', 'menus',
            'permissions', 'playback', 'playlists', 'roles', 'scheduler', 'settings', 'users',
        ], true);
    }

    private function isCustom(Permission $permission): bool
    {
        return $permission->guard_name === 'web' && ! self::isReserved($permission->name)
            && ! $permission->roles()->whereIn('name', RolePolicy::SYSTEM_ROLES)->exists();
    }
}
