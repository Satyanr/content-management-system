<?php

namespace App\Livewire\Roles;

use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Validation\Rule;
use App\Services\RoleService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;

class RoleTable extends Component
{
    use WithPagination;

    public string $search = '';
    public bool $showModal = false;
    public bool $isEdit = false;

    #[Locked]
    public ?int $roleId = null;
    public string $name = '';

    public array $selectedPermissions = [];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function openModal(): void
    {
        Gate::authorize('create', Role::class);
        $this->resetForm();
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
    }

    public function resetForm(): void
    {
        $this->reset(['roleId', 'name', 'isEdit', 'selectedPermissions']);
        $this->resetValidation();
    }

    public function edit(int $id): void
    {
        $role = Role::with('permissions')->findOrFail($id);

        Gate::authorize('update', $role);
        $this->roleId = $role->id;
        $this->name = $role->name;
        $this->selectedPermissions = $role->permissions->pluck('name')->toArray();
        $this->isEdit = true;
        $this->showModal = true;
    }

    public function save(RoleService $roleService): void
    {
        $role = $this->roleId === null ? null : Role::findOrFail($this->roleId);
        Gate::authorize($role ? 'update' : 'create', $role ?? Role::class);

        $this->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->where('guard_name', 'web')->ignore($this->roleId)],
        ]);

        $data = [
            'name' => $this->name,
            'permissions' => $this->selectedPermissions,
        ];

        $message = $role ? 'Role updated successfully.' : 'Role created successfully.';

        if ($role) {
            $roleService->update($role, $data);
        } else {
            $roleService->create($data);
        }

        $this->closeModal();
        $this->resetForm();

        session()->flash('success', __($message));
    }

    public function delete(int $id, RoleService $roleService): void
    {
        $role = Role::query()->findOrFail($id);


        $roleService->delete($role);

        session()->flash('success', __('Role deleted successfully.'));
    }

    public function render()
    {
        Gate::authorize('roles.view');
        $roles = Role::query()
            ->when($this->search, function ($query) {
                $query->where('name', 'like', '%' . $this->search . '%');
            })
            ->latest()
            ->paginate(10);

        return view('livewire.roles.role-table', [
            'roles' => $roles,
            'permissions' => Permission::orderBy('name')->get(),
        ]);
    }
}
