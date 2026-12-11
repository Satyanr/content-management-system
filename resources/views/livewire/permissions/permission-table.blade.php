<div>
    <div class="mb-4 flex items-center justify-between gap-4">
        <input type="text" wire:model.live="search" placeholder="{{ __('Search permissions...') }}"
            class="w-full md:w-80 rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">

        @can('create', \Spatie\Permission\Models\Permission::class)
            <x-cms.button wire:click="openModal">
                {{ __('Add Permission') }}
            </x-cms.button>
        @endcan
    </div>

    <x-cms.alert />

    <x-cms.table>
        <x-slot name="head">
            <x-cms.table-header>{{ __('Permission Name') }}</x-cms.table-header>
            <x-cms.table-header>{{ __('Guard') }}</x-cms.table-header>
            <x-cms.table-header>{{ __('Created') }}</x-cms.table-header>
            <x-cms.table-header align="right">{{ __('Action') }}</x-cms.table-header>
        </x-slot>

        @forelse ($permissions as $permission)
            <x-cms.table-row>
                <x-cms.table-cell class="font-medium text-gray-900">
                    {{ $permission->name }}
                </x-cms.table-cell>

                <x-cms.table-cell>
                    {{ $permission->guard_name }}
                </x-cms.table-cell>

                <x-cms.table-cell>
                    {{ $permission->created_at->format('d M Y') }}
                </x-cms.table-cell>

                <x-cms.table-cell align="right" class="space-x-2">
                    @can('update', $permission)
                        <x-cms.action-link wire:click="edit({{ $permission->id }})">
                            {{ __('Edit') }}
                        </x-cms.action-link>
                    @endcan

                    @can('delete', $permission)
                        <x-cms.action-link color="red" wire:click="delete({{ $permission->id }})"
                            wire:confirm="{{ __('Are you sure you want to delete this permission?') }}">
                            {{ __('Delete') }}
                        </x-cms.action-link>
                    @endcan
                </x-cms.table-cell>
            </x-cms.table-row>
        @empty
            <x-cms.empty-state colspan="4" message="No permissions found." />
        @endforelse
    </x-cms.table>

    <div class="mt-4">
        {{ $permissions->links() }}
    </div>

    <x-cms.modal :show="$showModal" :title="$isEdit ? 'Edit Permission' : 'Add Permission'" maxWidth="max-w-md">
        <x-slot name="close">
            <button type="button" wire:click="closeModal" class="text-gray-400 hover:text-gray-900">
                &times;
            </button>
        </x-slot>

        <form wire:submit.prevent="save">
            <div class="p-4">
                <x-cms.input label="{{ __('Permission Name') }}" name="name" wire:model="name"
                    placeholder="{{ __('example: media.view') }}" />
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
