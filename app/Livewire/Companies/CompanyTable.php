<?php

namespace App\Livewire\Companies;

use App\Models\Company;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Validation\Rule;
use App\Services\CompanyService;
use App\Livewire\Traits\HasModal;
use App\Livewire\Traits\HasFlashMessage;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;

class CompanyTable extends Component
{
    use WithPagination;
    use HasModal;
    use HasFlashMessage;

    public string $search = '';

    #[Locked]
    public ?int $companyId = null;
    public string $name = '';
    public string $code = '';
    public ?string $email = null;
    public ?string $phone = null;
    public bool $is_active = true;
    public ?string $storageLimitGb = null;

    public function mount(): void
    {
        $this->storageLimitGb = (string) Company::DEFAULT_STORAGE_LIMIT_GB;
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function resetForm(): void
    {
        $this->reset([
            'companyId',
            'name',
            'code',
            'email',
            'phone',
            'is_active',
            'isEdit',
        ]);

        $this->is_active = true;
        $this->storageLimitGb = (string) Company::DEFAULT_STORAGE_LIMIT_GB;
        $this->resetValidation();
    }

    public function edit(int $id): void
    {
        Gate::authorize('companies.edit');
        abort_unless(auth()->user()->hasRole('super-admin'), 403);

        $company = Company::query()->findOrFail($id);

        $this->companyId = $company->id;
        $this->name = $company->name;
        $this->code = $company->code;
        $this->email = $company->email;
        $this->phone = $company->phone;
        $this->is_active = $company->is_active;
        $this->storageLimitGb = (string) intdiv($company->storage_limit_bytes, Company::BYTES_PER_GB);
        $this->isEdit = true;
        $this->showModal = true;
    }

    public function save(CompanyService $companyService): void
    {
        Gate::authorize($this->isEdit ? 'companies.edit' : 'companies.create');
        abort_unless(auth()->user()->hasRole('super-admin'), 403);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('companies', 'code')->ignore($this->companyId),
            ],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'is_active' => ['boolean'],
            'storageLimitGb' => ['required', 'integer', 'min:1', 'max:'.intdiv(PHP_INT_MAX, Company::BYTES_PER_GB)],
        ], [
            'storageLimitGb.required' => 'Batas penyimpanan wajib diisi.',
            'storageLimitGb.integer' => 'Masukkan batas penyimpanan dalam satuan GB bulat.',
            'storageLimitGb.min' => 'Batas penyimpanan minimal 1 GB.',
            'storageLimitGb.max' => 'Batas penyimpanan terlalu besar.',
        ]);

        $data = [
            'name' => $this->name,
            'code' => strtoupper($this->code),
            'email' => $this->email,
            'phone' => $this->phone,
            'is_active' => $this->is_active,
            'storage_limit_bytes' => (int) $validated['storageLimitGb'] * Company::BYTES_PER_GB,
        ];

        $message = $this->isEdit
            ? 'Company updated successfully.'
            : 'Company created successfully.';

        if ($this->isEdit) {
            $company = Company::query()->findOrFail($this->companyId);
            $companyService->update($company, $data);
        } else {
            $companyService->create($data);
        }

        $this->closeModal();
        $this->resetForm();

        $this->success(__($message));
    }

    public function delete(int $id, CompanyService $companyService): void
    {
        Gate::authorize('companies.delete');
        
        $company = Company::query()->findOrFail($id);

        if ($company->users()->exists()) {
            $this->error(__('Company cannot be deleted because it has users.'));
            return;
        }

        if ($company->schedules()->exists()) {
            $this->error(__('Company cannot be deleted because it has schedules. Delete its schedules first.'));
            return;
        }

        $companyService->delete($company);

        $this->success(__('Company deleted successfully.'));
    }

    public function render()
    {
        $canManageStorage = auth()->user()?->hasRole('super-admin') ?? false;

        $companies = Company::query()
            ->when(! $canManageStorage, fn ($query) => $query->whereKey(auth()->user()?->company_id ?? 0))
            ->when($canManageStorage, fn ($query) => $query->withSum('mediaAssets as storage_used_bytes', 'size'))
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')
                        ->orWhere('code', 'like', '%' . $this->search . '%')
                        ->orWhere('email', 'like', '%' . $this->search . '%');
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('livewire.companies.company-table', [
            'companies' => $companies,
            'canManageStorage' => $canManageStorage,
        ]);
    }
}
