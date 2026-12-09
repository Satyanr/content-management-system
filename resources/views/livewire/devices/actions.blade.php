<div class="flex flex-wrap gap-2 text-xs">
    <a class="text-blue-700 hover:underline" href="{{ route('admin.devices.show',$device->public_id) }}">Detail</a>
    @can('devices.edit')<button type="button" wire:click="edit({{ $device->id }})" class="text-blue-700">{{ __('Ubah') }}</button>@endcan
    @can('devices.activate')
        @if($device->status==='pending')<button type="button" wire:click="generateCode({{ $device->id }})" wire:confirm="{{ __('Buat kode aktivasi baru? Kode sebelumnya yang belum dipakai akan dibatalkan.') }}" wire:loading.attr="disabled" class="text-blue-700">{{ __('Buat Kode Aktivasi') }}</button>@endif
        <button type="button" wire:click="cancelCode({{ $device->id }})" wire:confirm="{{ __('Batalkan semua kode aktivasi yang belum dipakai pada perangkat ini?') }}" wire:loading.attr="disabled" class="text-gray-600">{{ __('Batalkan kode aktivasi') }}</button>
    @endcan
    @can('devices.revoke')
        <button type="button" wire:click="revoke({{ $device->id }})" wire:confirm="{{ __('Cabut seluruh akses dan kode aktivasi perangkat ini? Koneksi akan langsung ditolak.') }}" wire:loading.attr="disabled" class="text-red-600">{{ __('Cabut akses') }}</button>
        @can('devices.activate')@if($device->status==='active')<button type="button" wire:click="rePair({{ $device->id }})" wire:confirm="{{ __('Aktivasi ulang perangkat ini? Akses lama dicabut dan kode baru ditampilkan satu kali.') }}" wire:loading.attr="disabled" class="text-blue-700">{{ __('Aktivasi ulang') }}</button>@endif@endcan
    @endcan
    @can('devices.edit')
        @if($device->status==='disabled')<button type="button" wire:click="enable({{ $device->id }})" wire:confirm="{{ __('Aktifkan kembali perangkat? Perangkat harus melakukan aktivasi baru.') }}" class="text-blue-700">{{ __('Aktifkan') }}</button>
        @else @can('devices.revoke')<button type="button" wire:click="disable({{ $device->id }})" wire:confirm="{{ __('Nonaktifkan perangkat dan cabut seluruh aksesnya?') }}" wire:loading.attr="disabled" class="text-red-600">{{ __('Nonaktifkan') }}</button>@endcan @endif
    @endcan
    @can('devices.delete')<button type="button" wire:click="delete({{ $device->id }})" wire:confirm="{{ __('Hapus perangkat beserta riwayat dan aksesnya? Grup tetap disimpan.') }}" wire:loading.attr="disabled" class="text-red-600">{{ __('Hapus') }}</button>@endcan
</div>
