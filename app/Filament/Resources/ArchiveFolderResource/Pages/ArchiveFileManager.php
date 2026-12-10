<?php

namespace App\Filament\Resources\ArchiveFolderResource\Pages;

use App\Models\ArchiveFile;
use App\Models\ArchiveFolder;
use App\Support\ArchiveException;
use App\Support\ArchiveService;
use Closure;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Url;

/**
 * File manager untuk satu kategori Archive. Dipakai 3 menu (SPT, Legalitas, Identitas);
 * kategori ditentukan oleh Resource yang memakai halaman ini.
 */
abstract class ArchiveFileManager extends Page
{
    protected static string $view = 'filament.pages.archive-file-manager';

    /** Folder yang sedang dibuka (null = folder utama). Ikut tersimpan di URL (?folder=ID). */
    // Sengaja tanpa tipe: nilai dari URL (?folder=...) berupa string dan bisa berisi sampah.
    // Selalu dinormalisasi menjadi int/null oleh normalizeFolderId().
    #[Url(as: 'folder')]
    public $folderId = null;

    public string $search = '';

    public bool $searchAll = false;

    public string $viewMode = 'grid';

    public string $sortBy = 'name';

    public string $sortDir = 'asc';

    public function mount(): void
    {
        $this->viewMode = session('archive.view_mode', 'grid') === 'list' ? 'list' : 'grid';
        $this->folderId = $this->service()->findFolder($this->normalizeFolderId($this->folderId))?->id;
    }

    // Dipanggil Livewire setiap folderId diubah dari sisi klien
    public function updatedFolderId($value): void
    {
        $this->folderId = $this->normalizeFolderId($value);
    }

    protected function normalizeFolderId(mixed $value): ?int
    {
        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }

    /* ------------------------------------------------------------------ */
    /*  Judul halaman                                                      */
    /* ------------------------------------------------------------------ */

    public function getTitle(): string | Htmlable
    {
        return static::getResource()::getPluralModelLabel();
    }

    public function getHeading(): string | Htmlable
    {
        return static::getResource()::getPluralModelLabel();
    }

    public function getSubheading(): string | Htmlable | null
    {
        return static::getResource()::getArchiveDescription();
    }

    // Breadcrumb folder ditampilkan di dalam konten, jadi breadcrumb bawaan dimatikan
    public function getBreadcrumbs(): array
    {
        return [];
    }

    /* ------------------------------------------------------------------ */
    /*  Helper                                                             */
    /* ------------------------------------------------------------------ */

    protected function service(): ArchiveService
    {
        return new ArchiveService(static::getResource()::getArchiveType());
    }

    protected function currentFolder(): ?ArchiveFolder
    {
        return $this->service()->findFolder($this->normalizeFolderId($this->folderId));
    }

    protected function getViewData(): array
    {
        $service = $this->service();
        $folder = $service->findFolder($this->normalizeFolderId($this->folderId));

        // Folder yang dibuka sudah tidak ada (mis. dihapus): kembali ke folder utama
        if ($this->folderId && ! $folder) {
            $this->folderId = null;
        }

        return [
            ...$service->browse($folder, $this->search, $this->searchAll, $this->sortBy, $this->sortDir),
            'archiveLabel' => static::getResource()::getPluralModelLabel(),
            'currentFolder' => $folder,
            'breadcrumbs' => $service->trail($folder?->id),
        ];
    }

    /** Tampilkan pesan error service sebagai notifikasi dan tahan modal tetap terbuka. */
    protected function fail(Action $action, ArchiveException $e): never
    {
        Notification::make()->title($e->getMessage())->danger()->send();

        $action->halt();
    }

    /** Aturan validasi form: nama folder unik di dalam folder induk. */
    protected function folderNameRule(Closure $parentId, ?Closure $ignoreId = null): Closure
    {
        return fn (): Closure => function (string $attribute, $value, Closure $fail) use ($parentId, $ignoreId): void {
            try {
                $this->service()->assertFolderNameAvailable($parentId(), (string) $value, $ignoreId ? $ignoreId() : null);
            } catch (ArchiveException $e) {
                $fail($e->getMessage());
            }
        };
    }

    /* ------------------------------------------------------------------ */
    /*  Navigasi & tampilan                                                */
    /* ------------------------------------------------------------------ */

    public function openFolder(?int $id = null): void
    {
        $this->folderId = $this->service()->findFolder($id)?->id;
        $this->search = '';
        $this->searchAll = false;
    }

    public function setViewMode(string $mode): void
    {
        $this->viewMode = $mode === 'list' ? 'list' : 'grid';
        session(['archive.view_mode' => $this->viewMode]);
    }

    public function toggleSortDir(): void
    {
        $this->sortDir = $this->sortDir === 'asc' ? 'desc' : 'asc';
    }

    /* ------------------------------------------------------------------ */
    /*  Tombol di header: Folder Baru & Upload File                        */
    /* ------------------------------------------------------------------ */

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createFolder')
                ->label('Folder Baru')
                ->icon('heroicon-m-plus')
                ->color('gray')
                ->modalHeading(fn (): string => $this->folderId
                    ? 'Folder baru di "' . ($this->currentFolder()?->name ?? '') . '"'
                    : 'Folder baru')
                ->modalSubmitActionLabel('Buat Folder')
                ->modalWidth('md')
                ->form([
                    Forms\Components\TextInput::make('name')
                        ->label('Nama Folder')
                        ->placeholder('Contoh: 2025')
                        ->required()
                        ->maxLength(255)
                        ->autofocus()
                        ->rules([$this->folderNameRule(fn () => $this->folderId)]),
                ])
                ->action(function (array $data, Action $action): void {
                    try {
                        // parent_id otomatis = folder yang sedang dibuka (null di folder utama)
                        $folder = $this->service()->createFolder($this->folderId, $data['name']);
                    } catch (ArchiveException $e) {
                        $this->fail($action, $e);
                    }

                    Notification::make()->title('Folder "' . $folder->name . '" dibuat')->success()->send();
                }),

            Action::make('uploadFiles')
                ->label('Upload File')
                ->icon('heroicon-m-arrow-up-tray')
                ->disabled(fn (): bool => ! $this->folderId)
                ->tooltip(fn (): ?string => $this->folderId ? null : 'Buka folder tujuan terlebih dahulu')
                ->modalHeading(fn (): string => 'Upload file ke "' . ($this->currentFolder()?->name ?? '') . '"')
                ->modalSubmitActionLabel('Upload')
                ->form([
                    Forms\Components\FileUpload::make('files')
                        ->label('File')
                        ->helperText('Seret file ke area ini atau klik untuk memilih. Format: PDF, JPG, PNG, DOC/DOCX, XLS/XLSX. Maksimal 10 MB per file.')
                        ->multiple()
                        ->required()
                        // PRIVATE: disk "local" = storage/app/private (tanpa URL publik)
                        ->disk(ArchiveFolder::DISK)
                        ->visibility('private')
                        ->directory(fn (): string => $this->currentFolder()?->directory()
                            ?? 'archive/' . static::getResource()::getArchiveType() . '/unassigned')
                        // Nama file di disk diacak otomatis; nama asli disimpan di database
                        ->storeFileNamesIn('original_names')
                        ->acceptedFileTypes([
                            'application/pdf',
                            'image/jpeg',
                            'image/png',
                            'application/msword',
                            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                            'application/vnd.ms-excel',
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        ])
                        ->maxSize(10240) // KB = 10 MB
                        ->maxFiles(10),
                ])
                ->action(function (array $data, Action $action): void {
                    $service = $this->service();
                    $paths = array_values($data['files'] ?? []);
                    $folder = $this->currentFolder();

                    try {
                        if (! $folder) {
                            throw new ArchiveException('Folder tujuan tidak ditemukan. Buka folder tujuan lalu coba lagi.');
                        }

                        $created = $service->storeFiles($folder, $paths, $data['original_names'] ?? []);
                    } catch (ArchiveException $e) {
                        $service->discardFiles($paths);

                        $this->fail($action, $e);
                    }

                    Notification::make()->title($created->count() . ' file berhasil diupload')->success()->send();
                }),
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  Menu tiga titik: FOLDER (dipanggil dari Blade lewat mountAction)   */
    /* ------------------------------------------------------------------ */

    public function renameFolderAction(): Action
    {
        return Action::make('renameFolder')
            ->modalHeading('Ganti Nama Folder')
            ->modalWidth('md')
            ->modalSubmitActionLabel('Simpan')
            ->fillForm(fn (array $arguments): array => [
                'name' => $this->service()->findFolder($arguments['id'] ?? null)?->name,
            ])
            ->form(fn (array $arguments): array => [
                Forms\Components\TextInput::make('name')
                    ->label('Nama Folder')
                    ->required()
                    ->maxLength(255)
                    ->autofocus()
                    ->rules([$this->folderNameRule(
                        fn () => $this->service()->findFolder($arguments['id'] ?? null)?->parent_id,
                        fn () => $arguments['id'] ?? null,
                    )]),
            ])
            ->action(function (array $data, array $arguments, Action $action): void {
                try {
                    $folder = $this->service()->findFolder($arguments['id'] ?? null)
                        ?? throw new ArchiveException('Folder tidak ditemukan.');

                    $this->service()->renameFolder($folder, $data['name']);
                } catch (ArchiveException $e) {
                    $this->fail($action, $e);
                }

                Notification::make()->title('Nama folder diperbarui')->success()->send();
            });
    }

    public function moveFolderAction(): Action
    {
        return Action::make('moveFolder')
            ->modalHeading('Pindahkan Folder')
            ->modalWidth('md')
            ->modalSubmitActionLabel('Pindahkan')
            ->fillForm(function (array $arguments): array {
                $folder = $this->service()->findFolder($arguments['id'] ?? null);

                return ['destination' => $folder?->parent_id ?? 'root'];
            })
            ->form(function (array $arguments): array {
                $folder = $this->service()->findFolder($arguments['id'] ?? null);

                return [
                    Forms\Components\Select::make('destination')
                        ->label('Pindahkan ke')
                        ->options(fn (): array => $this->service()->moveTargets($folder))
                        ->searchable()
                        ->required()
                        ->helperText('Folder ini dan seluruh isinya akan dipindahkan. Sub-foldernya tidak ditampilkan sebagai tujuan.'),
                ];
            })
            ->action(function (array $data, array $arguments, Action $action): void {
                try {
                    $folder = $this->service()->findFolder($arguments['id'] ?? null)
                        ?? throw new ArchiveException('Folder tidak ditemukan.');

                    $destination = $data['destination'] === 'root' ? null : (int) $data['destination'];

                    $this->service()->moveFolder($folder, $destination);
                } catch (ArchiveException $e) {
                    $this->fail($action, $e);
                }

                Notification::make()->title('Folder dipindahkan')->success()->send();
            });
    }

    public function deleteFolderAction(): Action
    {
        return Action::make('deleteFolder')
            ->color('danger')
            ->requiresConfirmation()
            ->modalIcon('heroicon-o-trash')
            ->modalHeading(fn (array $arguments): string => 'Hapus folder "' . ($this->service()->findFolder($arguments['id'] ?? null)?->name ?? '') . '"?')
            ->modalDescription(function (array $arguments): string {
                $folder = $this->service()->findFolder($arguments['id'] ?? null);

                if (! $folder) {
                    return 'Folder tidak ditemukan.';
                }

                $stats = $this->service()->folderStats($folder);

                return ($stats['folders'] + $stats['files']) === 0
                    ? 'Folder kosong ini akan dihapus.'
                    : "Folder ini berisi {$stats['folders']} sub-folder dan {$stats['files']} file. Semuanya akan dihapus permanen dan tidak bisa dikembalikan.";
            })
            ->modalSubmitActionLabel('Hapus')
            ->form(function (array $arguments): array {
                $folder = $this->service()->findFolder($arguments['id'] ?? null);
                $isEmpty = ! $folder || (! $folder->children()->exists() && ! $folder->files()->exists());

                // Folder berisi: pengguna harus menyetujui penghapusan rekursif secara eksplisit
                return $isEmpty ? [] : [
                    Forms\Components\Checkbox::make('recursive')
                        ->label('Ya, hapus folder ini beserta seluruh isinya')
                        ->accepted()
                        ->validationMessages(['accepted' => 'Centang untuk melanjutkan penghapusan.']),
                ];
            })
            ->action(function (array $data, array $arguments, Action $action): void {
                try {
                    $folder = $this->service()->findFolder($arguments['id'] ?? null)
                        ?? throw new ArchiveException('Folder tidak ditemukan.');

                    $deletedCurrent = $this->folderId === $folder->id
                        || in_array($this->folderId, $this->service()->descendantIds($folder->id), true);

                    $this->service()->deleteFolder($folder, (bool) ($data['recursive'] ?? false));

                    if ($deletedCurrent) {
                        $this->folderId = $folder->parent_id;
                    }
                } catch (ArchiveException $e) {
                    $this->fail($action, $e);
                }

                Notification::make()->title('Folder dihapus')->success()->send();
            });
    }

    /* ------------------------------------------------------------------ */
    /*  Menu tiga titik: FILE                                              */
    /* ------------------------------------------------------------------ */

    public function renameFileAction(): Action
    {
        return Action::make('renameFile')
            ->modalHeading('Ganti Nama File')
            ->modalWidth('md')
            ->modalSubmitActionLabel('Simpan')
            ->fillForm(function (array $arguments): array {
                $file = $this->service()->findFile($arguments['id'] ?? null);

                return ['name' => $file ? pathinfo($file->name, PATHINFO_FILENAME) : null];
            })
            ->form(function (array $arguments): array {
                $file = $this->service()->findFile($arguments['id'] ?? null);

                return [
                    Forms\Components\TextInput::make('name')
                        ->label('Nama File')
                        ->required()
                        ->maxLength(255)
                        ->autofocus()
                        ->suffix($file && $file->extension !== '' ? '.' . $file->extension : null),
                ];
            })
            ->action(function (array $data, array $arguments, Action $action): void {
                try {
                    $file = $this->service()->findFile($arguments['id'] ?? null)
                        ?? throw new ArchiveException('File tidak ditemukan.');

                    // Ekstensi dipertahankan oleh service
                    $extension = $file->extension;
                    $name = $extension !== '' ? $data['name'] . '.' . $extension : $data['name'];

                    $this->service()->renameFile($file, $name);
                } catch (ArchiveException $e) {
                    $this->fail($action, $e);
                }

                Notification::make()->title('Nama file diperbarui')->success()->send();
            });
    }

    public function moveFileAction(): Action
    {
        return Action::make('moveFile')
            ->modalHeading('Pindahkan File')
            ->modalWidth('md')
            ->modalSubmitActionLabel('Pindahkan')
            ->fillForm(fn (array $arguments): array => [
                'destination' => $this->service()->findFile($arguments['id'] ?? null)?->archive_folder_id,
            ])
            ->form([
                Forms\Components\Select::make('destination')
                    ->label('Pindahkan ke folder')
                    // File harus berada di dalam folder, jadi "Folder utama" tidak ditawarkan
                    ->options(fn (): array => $this->service()->moveTargets(includeRoot: false))
                    ->searchable()
                    ->required(),
            ])
            ->action(function (array $data, array $arguments, Action $action): void {
                try {
                    $file = $this->service()->findFile($arguments['id'] ?? null)
                        ?? throw new ArchiveException('File tidak ditemukan.');

                    $this->service()->moveFile($file, (int) $data['destination']);
                } catch (ArchiveException $e) {
                    $this->fail($action, $e);
                }

                Notification::make()->title('File dipindahkan')->success()->send();
            });
    }

    public function deleteFileAction(): Action
    {
        return Action::make('deleteFile')
            ->color('danger')
            ->requiresConfirmation()
            ->modalIcon('heroicon-o-trash')
            ->modalHeading(fn (array $arguments): string => 'Hapus file "' . ($this->service()->findFile($arguments['id'] ?? null)?->name ?? '') . '"?')
            ->modalDescription('File akan dihapus permanen dan tidak bisa dikembalikan.')
            ->modalSubmitActionLabel('Hapus')
            ->action(function (array $arguments, Action $action): void {
                try {
                    $file = $this->service()->findFile($arguments['id'] ?? null)
                        ?? throw new ArchiveException('File tidak ditemukan.');

                    $this->service()->deleteFile($file);
                } catch (ArchiveException $e) {
                    $this->fail($action, $e);
                }

                Notification::make()->title('File dihapus')->success()->send();
            });
    }
}
