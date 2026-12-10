<x-filament-panels::page>
    {{-- Styling file manager. Memakai variabel warna Filament, jadi otomatis mengikuti tema terang/gelap. --}}
    <style>
        .fm { --fm-border: rgba(3, 7, 18, .08); --fm-surface: #fff; --fm-hover: rgb(var(--gray-50)); --fm-muted: rgb(var(--gray-500)); }
        .dark .fm { --fm-border: rgba(255, 255, 255, .1); --fm-surface: rgba(255, 255, 255, .05); --fm-hover: rgba(255, 255, 255, .08); --fm-muted: rgb(var(--gray-400)); }

        .fm-crumbs { display: flex; flex-wrap: wrap; align-items: center; gap: .125rem; font-size: .875rem; }
        .fm-crumb { display: inline-flex; align-items: center; gap: .375rem; max-width: 16rem; padding: .25rem .5rem; border-radius: .5rem; color: var(--fm-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; cursor: pointer; }
        .fm-crumb:hover { background: var(--fm-hover); }
        .fm-crumb-current { color: inherit; font-weight: 600; cursor: default; }
        .fm-sep { width: 1rem; height: 1rem; flex: none; color: var(--fm-muted); }
        .fm-icon-sm { width: 1.125rem; height: 1.125rem; flex: none; }

        .fm-toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem; }
        .fm-search { flex: 1 1 16rem; max-width: 26rem; }
        .fm-check { display: inline-flex; align-items: center; gap: .5rem; font-size: .875rem; color: var(--fm-muted); }
        .fm-tools { display: flex; align-items: center; gap: .25rem; margin-left: auto; }

        .fm-heading { margin: 0 0 .5rem; font-size: .8125rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: var(--fm-muted); }
        .fm-block + .fm-block { margin-top: 1.5rem; }

        .fm-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(14rem, 1fr)); gap: .75rem; }
        .fm-card { position: relative; display: flex; align-items: center; background: var(--fm-surface); border-radius: .75rem; box-shadow: 0 0 0 1px var(--fm-border); transition: background-color .1s; }
        .fm-card:hover { background: var(--fm-hover); }
        .fm-open { display: flex; flex: 1; min-width: 0; align-items: center; gap: .75rem; padding: .75rem 0 .75rem .75rem; text-align: left; cursor: pointer; color: inherit; }
        .fm-menu { flex: none; padding: 0 .25rem; }

        .fm-ico { flex: none; width: 2rem; height: 2rem; }
        .fm-ico-folder { color: rgb(var(--primary-500)); }
        .dark .fm-ico-folder { color: rgb(var(--primary-400)); }
        .fm-ico-file { color: var(--fm-muted); }
        .fm-ico-pdf { color: rgb(var(--danger-500)); }
        .fm-ico-gambar { color: rgb(var(--info-500)); }
        .fm-ico-excel { color: rgb(var(--success-500)); }
        .fm-ico-word { color: rgb(var(--primary-500)); }

        .fm-text { display: flex; flex-direction: column; min-width: 0; }
        .fm-name { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: .875rem; font-weight: 500; }
        .fm-meta { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: .75rem; color: var(--fm-muted); }

        .fm-list { background: var(--fm-surface); border-radius: .75rem; box-shadow: 0 0 0 1px var(--fm-border); }
        .fm-row { position: relative; display: grid; grid-template-columns: minmax(0, 1fr) 6rem 6rem 11rem 2.75rem; align-items: center; gap: .75rem; padding: .25rem .5rem .25rem .75rem; border-top: 1px solid var(--fm-border); }
        .fm-row:first-child { border-top: 0; border-radius: .75rem .75rem 0 0; }
        .fm-row:last-child { border-radius: 0 0 .75rem .75rem; }
        .fm-row:hover:not(.fm-row-head) { background: var(--fm-hover); }
        .fm-row-head { font-size: .75rem; font-weight: 600; color: var(--fm-muted); padding-top: .5rem; padding-bottom: .5rem; }
        .fm-row .fm-open { padding: .5rem 0; }
        .fm-row .fm-ico { width: 1.5rem; height: 1.5rem; }
        .fm-cell { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: .8125rem; color: var(--fm-muted); }
        @media (max-width: 768px) {
            .fm-row { grid-template-columns: minmax(0, 1fr) 2.75rem; }
            .fm-row .fm-cell, .fm-row-head > span:not(:first-child) { display: none; }
        }

        .fm-empty { display: flex; flex-direction: column; align-items: center; gap: .5rem; padding: 3.5rem 1rem; text-align: center; background: var(--fm-surface); border-radius: .75rem; box-shadow: 0 0 0 1px var(--fm-border); }
        .fm-empty-icon { width: 3rem; height: 3rem; color: var(--fm-muted); }
        .fm-empty-title { font-size: 1rem; font-weight: 600; }
        .fm-empty-text { max-width: 28rem; font-size: .875rem; color: var(--fm-muted); }
        .fm-empty-actions { display: flex; flex-wrap: wrap; justify-content: center; gap: .5rem; margin-top: .75rem; }

        .fm-loading { align-items: center; gap: .5rem; font-size: .8125rem; color: var(--fm-muted); }
        .fm-path { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: .75rem; color: var(--fm-muted); }
    </style>

    <div class="fm" style="display: flex; flex-direction: column; gap: 1rem;">

        {{-- Breadcrumb: Archive SPT > 2025 > PT ABC > ... --}}
        <nav class="fm-crumbs" aria-label="Lokasi folder">
            <button
                type="button"
                wire:click="openFolder(null)"
                class="fm-crumb {{ $currentFolder ? '' : 'fm-crumb-current' }}"
            >
                <x-filament::icon icon="heroicon-m-home" class="fm-icon-sm" />
                {{ $archiveLabel }}
            </button>

            @foreach ($breadcrumbs as $crumb)
                <x-filament::icon icon="heroicon-m-chevron-right" class="fm-sep" />

                <button
                    type="button"
                    wire:key="crumb-{{ $crumb['id'] }}"
                    wire:click="openFolder({{ $crumb['id'] }})"
                    title="{{ $crumb['name'] }}"
                    class="fm-crumb {{ $loop->last ? 'fm-crumb-current' : '' }}"
                >
                    {{ $crumb['name'] }}
                </button>
            @endforeach
        </nav>

        {{-- Pencarian, sorting, dan pilihan tampilan --}}
        <div class="fm-toolbar">
            <div class="fm-search">
                <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass">
                    <x-filament::input
                        type="search"
                        wire:model.live.debounce.400ms="search"
                        placeholder="Cari folder atau file..."
                    />
                </x-filament::input.wrapper>
            </div>

            <label class="fm-check">
                <x-filament::input.checkbox wire:model.live="searchAll" />
                <span>Cari di seluruh {{ $archiveLabel }}</span>
            </label>

            <div class="fm-tools">
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="sortBy" aria-label="Urutkan berdasarkan">
                        <option value="name">Nama</option>
                        <option value="updated">Tanggal diperbarui</option>
                        <option value="size">Ukuran file</option>
                    </x-filament::input.select>
                </x-filament::input.wrapper>

                <x-filament::icon-button
                    :icon="$sortDir === 'asc' ? 'heroicon-m-bars-arrow-up' : 'heroicon-m-bars-arrow-down'"
                    color="gray"
                    wire:click="toggleSortDir"
                    :label="$sortDir === 'asc' ? 'Urutan naik' : 'Urutan turun'"
                />

                <x-filament::icon-button
                    icon="heroicon-m-squares-2x2"
                    :color="$viewMode === 'grid' ? 'primary' : 'gray'"
                    wire:click="setViewMode('grid')"
                    label="Tampilan grid"
                />

                <x-filament::icon-button
                    icon="heroicon-m-list-bullet"
                    :color="$viewMode === 'list' ? 'primary' : 'gray'"
                    wire:click="setViewMode('list')"
                    label="Tampilan daftar"
                />
            </div>
        </div>

        <div wire:loading.flex wire:target="openFolder,search,searchAll,sortBy,toggleSortDir,setViewMode" class="fm-loading">
            <x-filament::loading-indicator class="h-5 w-5" />
            Memuat...
        </div>

        @if ($searching)
            <p class="fm-meta" style="margin: 0;">
                Hasil pencarian "{{ $search }}"
                {{ $searchAll ? 'di seluruh ' . $archiveLabel : 'di folder ini' }}:
                {{ $folders->count() }} folder, {{ $files->count() }} file.
            </p>
        @endif

        @if ($folders->isEmpty() && $files->isEmpty())
            {{-- Empty state --}}
            <div class="fm-empty">
                @if ($searching)
                    <x-filament::icon icon="heroicon-o-magnifying-glass" class="fm-empty-icon" />
                    <div class="fm-empty-title">Tidak ada hasil</div>
                    <div class="fm-empty-text">Tidak ada folder atau file bernama "{{ $search }}"{{ $searchAll ? '' : ' di folder ini' }}. Coba kata kunci lain{{ $searchAll ? '' : ' atau centang "Cari di seluruh ' . $archiveLabel . '"' }}.</div>
                @elseif ($currentFolder)
                    <x-filament::icon icon="heroicon-o-folder-open" class="fm-empty-icon" />
                    <div class="fm-empty-title">Folder ini masih kosong</div>
                    <div class="fm-empty-text">Buat sub-folder untuk mengelompokkan dokumen, atau langsung upload file ke folder "{{ $currentFolder->name }}".</div>
                    <div class="fm-empty-actions">
                        <x-filament::button color="gray" icon="heroicon-m-plus" wire:click="mountAction('createFolder')">Folder Baru</x-filament::button>
                        <x-filament::button icon="heroicon-m-arrow-up-tray" wire:click="mountAction('uploadFiles')">Upload File</x-filament::button>
                    </div>
                @else
                    <x-filament::icon icon="heroicon-o-folder-plus" class="fm-empty-icon" />
                    <div class="fm-empty-title">Belum ada folder</div>
                    <div class="fm-empty-text">Mulai dengan membuat folder utama, misalnya berdasarkan tahun atau nama klien. Di dalam folder Anda bisa membuat sub-folder dan mengupload file.</div>
                    <div class="fm-empty-actions">
                        <x-filament::button icon="heroicon-m-plus" wire:click="mountAction('createFolder')">Buat Folder Pertama</x-filament::button>
                    </div>
                @endif
            </div>
        @else
            @if ($viewMode === 'grid')
                {{-- ===================== GRID VIEW ===================== --}}
                @if ($folders->isNotEmpty())
                    <section class="fm-block">
                        <h3 class="fm-heading">Folder</h3>
                        <div class="fm-grid">
                            @foreach ($folders as $item)
                                <div class="fm-card" wire:key="folder-{{ $item['id'] }}">
                                    <button type="button" class="fm-open" wire:click="openFolder({{ $item['id'] }})" title="{{ $item['name'] }}">
                                        <x-filament::icon icon="heroicon-s-folder" class="fm-ico fm-ico-folder" />
                                        <span class="fm-text">
                                            <span class="fm-name">{{ $item['name'] }}</span>
                                            <span class="fm-meta">{{ $item['count'] }} item</span>
                                            @if ($searching)
                                                <span class="fm-path">{{ $item['path'] }}</span>
                                            @endif
                                        </span>
                                    </button>
                                    <div class="fm-menu">@include('filament.pages.archive.folder-menu')</div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if ($files->isNotEmpty())
                    <section class="fm-block">
                        <h3 class="fm-heading">File</h3>
                        <div class="fm-grid">
                            @foreach ($files as $item)
                                <div class="fm-card" wire:key="file-{{ $item['id'] }}">
                                    <a
                                        class="fm-open"
                                        href="{{ route($item['previewable'] ? 'archive.files.preview' : 'archive.files.download', $item['id']) }}"
                                        @if ($item['previewable']) target="_blank" rel="noopener" @endif
                                        title="{{ $item['name'] }}"
                                    >
                                        <x-filament::icon :icon="$item['icon']" class="fm-ico fm-ico-{{ strtolower($item['kind']) }}" />
                                        <span class="fm-text">
                                            <span class="fm-name">{{ $item['name'] }}</span>
                                            <span class="fm-meta">{{ $item['kind'] }} · {{ $item['size'] }}</span>
                                            <span class="fm-meta">{{ $item['updated'] }}</span>
                                            @if ($searching)
                                                <span class="fm-path">{{ $item['path'] }}</span>
                                            @endif
                                        </span>
                                    </a>
                                    <div class="fm-menu">@include('filament.pages.archive.file-menu')</div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif
            @else
                {{-- ===================== LIST VIEW ===================== --}}
                <div class="fm-list">
                    <div class="fm-row fm-row-head">
                        <span>Nama</span>
                        <span>Jenis</span>
                        <span>Ukuran</span>
                        <span>{{ $searching ? 'Lokasi / diperbarui' : 'Diperbarui' }}</span>
                        <span></span>
                    </div>

                    @foreach ($folders as $item)
                        <div class="fm-row" wire:key="folder-{{ $item['id'] }}">
                            <button type="button" class="fm-open" wire:click="openFolder({{ $item['id'] }})" title="{{ $item['name'] }}">
                                <x-filament::icon icon="heroicon-s-folder" class="fm-ico fm-ico-folder" />
                                <span class="fm-name">{{ $item['name'] }}</span>
                            </button>
                            <span class="fm-cell">Folder</span>
                            <span class="fm-cell">{{ $item['count'] }} item</span>
                            <span class="fm-cell">{{ $searching ? $item['path'] : $item['updated'] }}</span>
                            <div class="fm-menu">@include('filament.pages.archive.folder-menu')</div>
                        </div>
                    @endforeach

                    @foreach ($files as $item)
                        <div class="fm-row" wire:key="file-{{ $item['id'] }}">
                            <a
                                class="fm-open"
                                href="{{ route($item['previewable'] ? 'archive.files.preview' : 'archive.files.download', $item['id']) }}"
                                @if ($item['previewable']) target="_blank" rel="noopener" @endif
                                title="{{ $item['name'] }}"
                            >
                                <x-filament::icon :icon="$item['icon']" class="fm-ico fm-ico-{{ strtolower($item['kind']) }}" />
                                <span class="fm-name">{{ $item['name'] }}</span>
                            </a>
                            <span class="fm-cell">{{ $item['kind'] }}</span>
                            <span class="fm-cell">{{ $item['size'] }}</span>
                            <span class="fm-cell">{{ $searching ? $item['path'] : $item['updated'] }}</span>
                            <div class="fm-menu">@include('filament.pages.archive.file-menu')</div>
                        </div>
                    @endforeach
                </div>
            @endif
        @endif
    </div>
</x-filament-panels::page>
