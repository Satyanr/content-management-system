<?php

namespace App\Livewire\Users;

use App\Models\User;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Auth;
use App\Services\UserService;
use App\Livewire\Traits\HasModal;
use App\Livewire\Traits\HasFlashMessage;
use App\Models\Company;
use Illuminate\Support\Facades\Gate;
use App\Services\WorkspaceService;
use Livewire\Attributes\Locked;

class UserTable extends Component
{
    use WithPagination;
    use HasModal;
    use HasFlashMessage;

    public string $search = '';

    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $role = '';
    #[Locked]
    public ?int $userId = null;
    public ?int $company_id = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function openModal(): void
    {
        Gate::authorize('create', User::class);
        $this->resetForm();

        $workspaceCompanyId = app(\App\Services\WorkspaceService::class)->companyId();

        $this->company_id = $workspaceCompanyId ?? Auth::user()?->company_id;

        $this->showModal = true;
    }

    public function resetForm(): void
    {
        $this->reset(['userId', 'name', 'email', 'company_id', 'password', 'role', 'isEdit']);
        $this->resetValidation();
    }

    public function save(UserService $userService): void
    {
        $data = [
            'name' => $this->name,
            'email' => $this->email,
            'company_id' => $this->company_id,
            'password' => $this->password === '' ? null : $this->password,
            'role' => $this->role,
        ];

        $this->reset('password');
        $message = $this->userId !== null ? 'User updated successfully.' : 'User created successfully.';

        if ($this->userId !== null) {
            $user = User::query()->findOrFail($this->userId);
            $userService->update($user, $data);
        } else {
            $userService->create($data);
        }

        $this->closeModal();
        $this->resetForm();

        $this->success(__($message));
    }

    public function edit(int $id): void
    {
        $user = User::query()->with('roles')->findOrFail($id);
        Gate::authorize('update', $user);

        $this->userId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->company_id = $user->company_id;
        $this->password = '';
        $this->role = $user->roles->first()?->name ?? '';
        $this->isEdit = true;
        $this->showModal = true;
    }

    public function delete(int $id, UserService $userService): void
    {
        $user = User::query()->findOrFail($id);
        $userService->delete($user);

        $this->success(__('User deleted successfully.'));
    }

    public function render()
    {
        Gate::authorize('viewAny', User::class);
        $workspaceCompanyId = app(WorkspaceService::class)->companyId();

        $users = User::query()
            ->with(['roles.permissions', 'permissions', 'company'])
            ->when($workspaceCompanyId !== null, function ($query) use ($workspaceCompanyId) {
                $query->where('company_id', '=', $workspaceCompanyId);
            })
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')->orWhere('email', 'like', '%' . $this->search . '%');
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        $roles = Role::query()->where('guard_name', 'web')->with('permissions')->orderBy('name')->get()
            ->filter(fn (Role $role) => Gate::allows('assignRole', [User::class, $role]));
        $companies = Company::query()
            ->when($workspaceCompanyId !== null, function ($query) use ($workspaceCompanyId) {
                $query->where('id', '=', $workspaceCompanyId);
            })
            ->orderBy('name', 'asc')
            ->get();

        return view('livewire.users.user-table', [
            'users' => $users,
            'roles' => $roles,
            'companies' => $companies,
        ]);
    }
}
