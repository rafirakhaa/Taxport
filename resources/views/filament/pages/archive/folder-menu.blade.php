{{-- Menu tiga titik untuk FOLDER. Variabel: $item (array folder) --}}
<x-filament::dropdown placement="bottom-end">
    <x-slot name="trigger">
        <x-filament::icon-button
            icon="heroicon-m-ellipsis-vertical"
            color="gray"
            size="sm"
            label="Menu folder {{ $item['name'] }}"
        />
    </x-slot>

    <x-filament::dropdown.list>
        <x-filament::dropdown.list.item
            icon="heroicon-m-folder-open"
            wire:click="openFolder({{ $item['id'] }})"
        >
            Buka
        </x-filament::dropdown.list.item>

        <x-filament::dropdown.list.item
            icon="heroicon-m-pencil-square"
            wire:click="mountAction('renameFolder', { id: {{ $item['id'] }} })"
        >
            Ganti nama
        </x-filament::dropdown.list.item>

        <x-filament::dropdown.list.item
            icon="heroicon-m-arrow-right-circle"
            wire:click="mountAction('moveFolder', { id: {{ $item['id'] }} })"
        >
            Pindahkan
        </x-filament::dropdown.list.item>

        <x-filament::dropdown.list.item
            icon="heroicon-m-trash"
            color="danger"
            wire:click="mountAction('deleteFolder', { id: {{ $item['id'] }} })"
        >
            Hapus
        </x-filament::dropdown.list.item>
    </x-filament::dropdown.list>
</x-filament::dropdown>
