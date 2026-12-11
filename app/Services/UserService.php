<?php

namespace App\Services;

use App\Core\Services\BaseService;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class UserService extends BaseService
{
    public function create(array $data): User
    {
        Gate::authorize('create', User::class);

        return $this->transaction(function () use ($data) {
            $data = $this->validated($data);
            $companyId = $this->companyForWrite((int) $data['company_id']);
            $role = $this->delegatedRole($data['role']);
            $user = User::create([
                'company_id' => $companyId,
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ]);
            $user->assignRole($role);
            $this->activityLog('created', 'users', subject: $user, newValues: $this->logFields($user));

            return $user;
        });
    }

    public function update(User $user, array $data): User
    {
        return $this->transaction(function () use ($user, $data) {
            $this->lockSuperAdminRole();
            $user = User::query()->lockForUpdate()->findOrFail($user->getKey());
            Gate::authorize('update', $user);
            $data = $this->validated($data, $user);
            $companyId = $this->companyForWrite((int) $data['company_id']);
            $role = $this->delegatedRole($data['role']);
            $previous = $this->logFields($user);
            $user->fill(['company_id' => $companyId, 'name' => $data['name'], 'email' => $data['email']]);

            if ($role->name !== 'super-admin' || $user->isDirty('email')) {
                $this->ensureAnotherSuperAdmin($user);
            }
            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }
            if (! empty($data['password'])) {
                $user->password = Hash::make($data['password']);
                $user->setRememberToken(Str::random(60));
            }

            $user->save();
            $user->syncRoles([$role]);
            $this->activityLog('updated', 'users', subject: $user, oldValues: $previous, newValues: $this->logFields($user));

            return $user;
        });
    }

    public function delete(User $user): void
    {
        $this->remove($user);
    }

    public function deleteOwn(string $password): void
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);
        $this->remove($actor, $password);
    }

    public function updateOwnProfile(array $data): void
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);
        $this->transaction(function () use ($actor, $data) {
            $this->lockSuperAdminRole();
            $user = User::query()->lockForUpdate()->findOrFail($actor->id);
            $user->fill(Validator::make($data, [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'lowercase', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            ])->validate());
            if ($user->isDirty('email')) {
                $this->ensureAnotherSuperAdmin($user);
                $user->email_verified_at = null;
            }
            $user->save();
        });
    }

    private function remove(User $user, ?string $password = null): void
    {
        $this->transaction(function () use ($user, $password) {
            $this->lockSuperAdminRole();
            $user = User::query()->lockForUpdate()->findOrFail($user->getKey());
            if ($password === null) {
                Gate::authorize('delete', $user);
            } else {
                abort_unless(Hash::check($password, $user->password), 403);
            }

            $this->ensureAnotherSuperAdmin($user);
            $this->activityLog('deleted', 'users', subject: $user, oldValues: $this->logFields($user));
            $user->delete();
        });
    }

    private function validated(array $data, ?User $user = null): array
    {
        return Validator::make($data, [
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'password' => [$user ? 'nullable' : 'required', 'string', Password::defaults()],
            'role' => ['required', 'string', 'max:255'],
        ])->validate();
    }

    private function companyForWrite(int $companyId): int
    {
        $workspace = app(WorkspaceService::class)->companyId();
        abort_unless($workspace === $companyId || ($workspace === null && $this->isSuperAdmin()), 403);

        return $companyId;
    }

    private function delegatedRole(string $name): Role
    {
        $role = Role::query()->where('guard_name', 'web')->where('name', $name)->lockForUpdate()->firstOrFail();
        Gate::authorize('assignRole', [User::class, $role]);

        return $role;
    }

    private function lockSuperAdminRole(): void
    {
        Role::query()->where(['name' => 'super-admin', 'guard_name' => 'web'])->lockForUpdate()->first();
    }

    private function ensureAnotherSuperAdmin(User $user): void
    {
        if ($user->hasRole('super-admin')) {
            abort_unless(User::role('super-admin', 'web')->whereKeyNot($user->getKey())
                ->when($user->hasVerifiedEmail(), fn ($query) => $query->whereNotNull('email_verified_at'))
                ->select('users.id')->lockForUpdate()->first() !== null, 403, 'Another eligible super administrator is required.');
        }
    }

    private function logFields(User $user): array
    {
        return $user->only(['id', 'company_id', 'name', 'email']);
    }
}
