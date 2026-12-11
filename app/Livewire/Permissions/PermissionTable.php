<?php

namespace App\Livewire\Permissions;

use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Permission;
use Illuminate\Validation\Rule;
use App\Services\PermissionService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;

class PermissionTable extends Component
{
    use WithPagination;

    public string $search = '';
    public bool $showModal = false;
    public bool $isEdit = false;

    #[Locked]
    public ?int $permissionId = null;
    public string $name = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function openModal(): void
    {
        Gate::authorize('create', Permission::class);
        $this->resetForm();
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
    }

    public function resetForm(): void
    {
        $this->reset(['permissionId', 'name', 'isEdit']);
        $this->resetValidation();
    }

    public function edit(int $id): void
    {
        $permission = Permission::query()->findOrFail($id);

        Gate::authorize('update', $permission);
        $this->permissionId = $permission->id;
        $this->name = $permission->name;
        $this->isEdit = true;
        $this->showModal = true;
    }

    public function save(PermissionService $permissionService): void
    {
        $permission = $this->permissionId === null ? null : Permission::findOrFail($this->permissionId);
        Gate::authorize($permission ? 'update' : 'create', $permission ?? Permission::class);

        $this->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('permissions', 'name')->where('guard_name', 'web')->ignore($this->permissionId)],
        ]);

        $data = [
            'name' => $this->name,
        ];

        $message = $permission ? 'Permission updated successfully.' : 'Permission created successfully.';

        if ($permission) {
            $permissionService->update($permission, $data);
        } else {
            $permissionService->create($data);
        }

        $this->closeModal();
        $this->resetForm();

        session()->flash('success', __($message));
    }

    public function delete(int $id, PermissionService $permissionService): void
    {
        $permission = Permission::query()->findOrFail($id);

        $permissionService->delete($permission);

        session()->flash('success', __('Permission deleted successfully.'));
    }

    public function render()
    {
        Gate::authorize('permissions.view');
        $permissions = Permission::query()
            ->when($this->search, function ($query) {
                $query->where('name', 'like', '%' . $this->search . '%');
            })
            ->latest()
            ->paginate(10);

        return view('livewire.permissions.permission-table', [
            'permissions' => $permissions,
        ]);
    }
}
