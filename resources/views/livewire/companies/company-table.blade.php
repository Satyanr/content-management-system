<div>
    <div class="mb-4 flex items-center justify-between gap-4">
        <x-cms.input wire:model.live="search" placeholder="{{ __('Search companies...') }}" class="w-full md:w-80" />

        @can('companies.create')
            <x-cms.button wire:click="openModal">
                {{ __('Add Company') }}
            </x-cms.button>
        @endcan
    </div>

    <x-cms.alert />

    <x-cms.table>
        <x-slot name="head">
            <tr>
                <x-cms.table-header>{{ __('Name') }}</x-cms.table-header>
                <x-cms.table-header>{{ __('Code') }}</x-cms.table-header>
                <x-cms.table-header>{{ __('Email') }}</x-cms.table-header>
                <x-cms.table-header>{{ __('Phone') }}</x-cms.table-header>
                <x-cms.table-header>{{ __('Status') }}</x-cms.table-header>
                @if ($canManageStorage)
                    <x-cms.table-header>{{ __('Penyimpanan') }}</x-cms.table-header>
                @endif
                <x-cms.table-header align="right">{{ __('Action') }}</x-cms.table-header>
            </tr>
        </x-slot>

        @forelse ($companies as $company)
            <x-cms.table-row>
                <x-cms.table-cell>{{ $company->name }}</x-cms.table-cell>
                <x-cms.table-cell>{{ $company->code }}</x-cms.table-cell>
                <x-cms.table-cell>{{ $company->email ?? '-' }}</x-cms.table-cell>
                <x-cms.table-cell>{{ $company->phone ?? '-' }}</x-cms.table-cell>
                <x-cms.table-cell>
                    @if ($company->is_active)
                        <x-cms.badge color="green">{{ __('Active') }}</x-cms.badge>
                    @else
                        <x-cms.badge color="red">{{ __('Inactive') }}</x-cms.badge>
                    @endif
                </x-cms.table-cell>
                @if ($canManageStorage)
                    <x-cms.table-cell>
                        <x-cms.storage-usage :used="$company->storage_used_bytes" :limit="$company->storage_limit_bytes" compact />
                    </x-cms.table-cell>
                @endif
                <x-cms.table-cell align="right" class="space-x-2">
                    @can('companies.edit')
                        <x-cms.action-link wire:click="edit({{ $company->id }})">
                            {{ __('Edit') }}
                        </x-cms.action-link>
                    @endcan

                    @can('companies.delete')
                        <x-cms.action-link color="red" wire:click="delete({{ $company->id }})"
                            wire:confirm="{{ __('Are you sure you want to delete this company?') }}">
                            {{ __('Delete') }}
                        </x-cms.action-link>
                    @endcan
                </x-cms.table-cell>
            </x-cms.table-row>
        @empty
            <x-cms.empty-state :colspan="$canManageStorage ? 7 : 6" message="No companies found." />
        @endforelse
    </x-cms.table>

    <div class="mt-4">
        {{ $companies->links() }}
    </div>

    <x-cms.modal :show="$showModal" :title="$isEdit ? 'Edit Company' : 'Add Company'" maxWidth="max-w-lg">
        <x-slot name="close">
            <button type="button" wire:click="closeModal" class="text-gray-400 hover:text-gray-900">
                ✕
            </button>
        </x-slot>

        <form wire:submit.prevent="save">
            <div class="p-4 space-y-4">
                <x-cms.input label="{{ __('Company Name') }}" name="name" wire:model="name" />

                <x-cms.input label="{{ __('Company Code') }}" name="code" wire:model="code" placeholder="{{ __('Example: COMPANY_A') }}" />

                <x-cms.input label="{{ __('Email') }}" name="email" type="email" wire:model="email" />

                <x-cms.input label="{{ __('Phone') }}" name="phone" wire:model="phone" />

                @if ($canManageStorage)
                    <div>
                        <label for="company-storage-limit" class="mb-2 block text-sm font-medium text-gray-900">
                            {{ __('Batas penyimpanan (GB)') }}
                        </label>
                        <x-cms.input id="company-storage-limit" name="storageLimitGb" type="number" wire:model="storageLimitGb"
                            min="1" step="1" required aria-describedby="company-storage-limit-help" />
                        <p id="company-storage-limit-help" class="mt-1 text-xs text-slate-600">
                            {{ __('Jika pemakaian sudah mencapai batas, unggahan baru diblokir dan media lama tetap tersimpan.') }}
                        </p>
                    </div>
                @endif

                <x-cms.checkbox label="{{ __('Active') }}" name="is_active" wire:model="is_active" />
            </div>

            <div class="flex justify-end gap-2 p-4 border-t">
                <x-cms.button color="secondary" wire:click="closeModal">
                    {{ __('Cancel') }}
                </x-cms.button>

                <x-cms.button type="submit">
                    {{ __('Save') }}
                </x-cms.button>
            </div>
        </form>
    </x-cms.modal>
</div>
