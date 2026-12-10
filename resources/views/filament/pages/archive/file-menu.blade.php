{{-- Menu tiga titik untuk FILE. Variabel: $item (array file) --}}
<x-filament::dropdown placement="bottom-end">
    <x-slot name="trigger">
        <x-filament::icon-button
            icon="heroicon-m-ellipsis-vertical"
            color="gray"
            size="sm"
            label="Menu file {{ $item['name'] }}"
        />
    </x-slot>

    <x-filament::dropdown.list>
        @if ($item['previewable'])
            <x-filament::dropdown.list.item
                tag="a"
                :href="route('archive.files.preview', $item['id'])"
                target="_blank"
                icon="heroicon-m-eye"
            >
                Lihat
            </x-filament::dropdown.list.item>
        @endif

        <x-filament::dropdown.list.item
            tag="a"
            :href="route('archive.files.download', $item['id'])"
            icon="heroicon-m-arrow-down-tray"
        >
            Download
        </x-filament::dropdown.list.item>

        <x-filament::dropdown.list.item
            icon="heroicon-m-pencil-square"
            wire:click="mountAction('renameFile', { id: {{ $item['id'] }} })"
        >
            Ganti nama
        </x-filament::dropdown.list.item>

        <x-filament::dropdown.list.item
            icon="heroicon-m-arrow-right-circle"
            wire:click="mountAction('moveFile', { id: {{ $item['id'] }} })"
        >
            Pindahkan
        </x-filament::dropdown.list.item>

        <x-filament::dropdown.list.item
            icon="heroicon-m-trash"
            color="danger"
            wire:click="mountAction('deleteFile', { id: {{ $item['id'] }} })"
        >
            Hapus
        </x-filament::dropdown.list.item>
    </x-filament::dropdown.list>
</x-filament::dropdown>
