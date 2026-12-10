<?php

namespace App\Support;

use App\Models\ArchiveFile;
use App\Models\ArchiveFolder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Semua logika folder & file Archive ada di sini, dibatasi pada SATU kategori
 * (spt | legalitas | identitas). Folder/file kategori lain tidak pernah tersentuh.
 *
 * Aturan penyimpanan fisik: archive/{type}/{id_folder}/{nama_acak.ext}
 *  - Folder tidak punya path fisik hirarkis, jadi memindahkan folder hanya mengubah parent_id.
 *  - Memindahkan FILE memindahkan file fisiknya ke folder tujuan dan memperbarui path.
 */
class ArchiveService
{
    private ?Collection $map = null;

    public function __construct(public readonly string $type)
    {
    }

    public function disk(): FilesystemAdapter
    {
        return Storage::disk(ArchiveFolder::DISK);
    }

    /* ------------------------------------------------------------------ */
    /*  Query dasar (selalu dibatasi pada kategori ini)                    */
    /* ------------------------------------------------------------------ */

    public function folders(): Builder
    {
        return ArchiveFolder::query()->where('type', $this->type);
    }

    public function files(): Builder
    {
        return ArchiveFile::query()
            ->whereHas('folder', fn (Builder $q) => $q->where('type', $this->type));
    }

    public function findFolder(?int $id): ?ArchiveFolder
    {
        return $id ? $this->folders()->find($id) : null;
    }

    public function findFile(?int $id): ?ArchiveFile
    {
        return $id ? $this->files()->find($id) : null;
    }

    /** Semua folder kategori ini (ringan: id, name, parent_id) untuk path & pohon. */
    public function folderMap(): Collection
    {
        return $this->map ??= $this->folders()->get(['id', 'name', 'parent_id'])->keyBy('id');
    }

    private function resetMap(): void
    {
        $this->map = null;
    }

    /* ------------------------------------------------------------------ */
    /*  Hirarki                                                            */
    /* ------------------------------------------------------------------ */

    /** @return array<int, array{id:int,name:string}> dari folder utama sampai folder ini */
    public function trail(?int $folderId): array
    {
        $map = $this->folderMap();
        $trail = [];
        $guard = 0;
        $id = $folderId;

        while ($id && ($node = $map->get($id)) && $guard++ < 200) {
            array_unshift($trail, ['id' => $node->id, 'name' => $node->name]);
            $id = $node->parent_id;
        }

        return $trail;
    }

    public function pathLabel(?int $folderId): string
    {
        $names = array_column($this->trail($folderId), 'name');

        return $names ? implode(' / ', $names) : 'Folder utama';
    }

    /** @return array<int, int> semua turunan (anak, cucu, dst.) dari sebuah folder */
    public function descendantIds(int $folderId): array
    {
        $byParent = $this->folderMap()->groupBy('parent_id');
        $result = [];
        $queue = [$folderId];
        $guard = 0;

        while ($queue && $guard++ < 10000) {
            $current = array_shift($queue);

            foreach ($byParent->get($current, []) as $child) {
                $result[] = $child->id;
                $queue[] = $child->id;
            }
        }

        return $result;
    }

    /** @return array{folders:int,files:int} jumlah isi (rekursif) */
    public function folderStats(ArchiveFolder $folder): array
    {
        $this->assertOwns($folder);

        $descendants = $this->descendantIds($folder->id);

        return [
            'folders' => count($descendants),
            'files' => ArchiveFile::whereIn('archive_folder_id', [$folder->id, ...$descendants])->count(),
        ];
    }

    /**
     * Pilihan folder tujuan untuk "Pindahkan".
     * Folder yang dipindah dan seluruh keturunannya tidak ikut ditawarkan.
     *
     * @return array<int|string, string>
     */
    public function moveTargets(?ArchiveFolder $exclude = null, bool $includeRoot = true): array
    {
        $excluded = $exclude ? [$exclude->id, ...$this->descendantIds($exclude->id)] : [];
        $options = [];

        foreach ($this->folderMap() as $folder) {
            if (! in_array($folder->id, $excluded, true)) {
                $options[$folder->id] = $this->pathLabel($folder->id);
            }
        }

        natcasesort($options);

        return $includeRoot ? ['root' => 'Folder utama'] + $options : $options;
    }

    /* ------------------------------------------------------------------ */
    /*  Validasi nama                                                      */
    /* ------------------------------------------------------------------ */

    public function cleanName(string $name): string
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');

        if ($name === '') {
            throw new ArchiveException('Nama wajib diisi.');
        }

        if (mb_strlen($name) > 255) {
            throw new ArchiveException('Nama terlalu panjang (maksimal 255 karakter).');
        }

        if (in_array($name, ['.', '..'], true) || preg_match('/[\x00-\x1F\x7F\/\\\\]/u', $name)) {
            throw new ArchiveException('Nama tidak boleh berisi karakter / atau \\ dan tidak boleh berupa "." atau "..".');
        }

        return $name;
    }

    /** Nama folder harus unik di dalam folder induk yang sama. Mengembalikan nama bersih. */
    public function assertFolderNameAvailable(?int $parentId, string $name, ?int $ignoreId = null): string
    {
        $clean = $this->cleanName($name);

        $exists = $this->folders()
            ->where('parent_id', $parentId)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($clean)])
            ->when($ignoreId, fn (Builder $q) => $q->whereKeyNot($ignoreId))
            ->exists();

        if ($exists) {
            throw new ArchiveException('Sudah ada folder dengan nama "' . $clean . '" di lokasi ini.');
        }

        return $clean;
    }

    /* ------------------------------------------------------------------ */
    /*  Folder                                                             */
    /* ------------------------------------------------------------------ */

    public function createFolder(?int $parentId, string $name): ArchiveFolder
    {
        $parent = null;

        if ($parentId !== null) {
            $parent = $this->findFolder($parentId)
                ?? throw new ArchiveException('Folder induk tidak ditemukan.');
        }

        $clean = $this->assertFolderNameAvailable($parent?->id, $name);

        $folder = ArchiveFolder::create([
            'type' => $this->type,
            'name' => $clean,
            'parent_id' => $parent?->id,
        ]);

        $this->resetMap();

        return $folder;
    }

    public function renameFolder(ArchiveFolder $folder, string $name): ArchiveFolder
    {
        $this->assertOwns($folder);

        $clean = $this->assertFolderNameAvailable($folder->parent_id, $name, $folder->id);
        $folder->update(['name' => $clean]);
        $this->resetMap();

        return $folder;
    }

    public function moveFolder(ArchiveFolder $folder, ?int $destinationId): ArchiveFolder
    {
        $this->assertOwns($folder);

        $destination = null;

        if ($destinationId !== null) {
            $destination = $this->findFolder($destinationId)
                ?? throw new ArchiveException('Folder tujuan tidak ditemukan.');

            // Cegah relasi melingkar: tidak boleh ke dirinya sendiri atau ke keturunannya
            if ($destination->id === $folder->id || in_array($destination->id, $this->descendantIds($folder->id), true)) {
                throw new ArchiveException('Folder tidak dapat dipindahkan ke dirinya sendiri atau ke sub-foldernya.');
            }
        }

        if ($folder->parent_id == $destination?->id) {
            return $folder; // sudah di lokasi tersebut
        }

        $this->assertFolderNameAvailable($destination?->id, $folder->name, $folder->id);

        $folder->update(['parent_id' => $destination?->id]);
        $this->resetMap();

        return $folder;
    }

    /**
     * Folder tidak kosong hanya boleh dihapus jika $recursive = true.
     * Baris DB dihapus dalam satu transaksi; file fisik dibersihkan SETELAH commit
     * (lihat event deleted di model ArchiveFolder).
     */
    public function deleteFolder(ArchiveFolder $folder, bool $recursive = false): void
    {
        $this->assertOwns($folder);

        $isEmpty = ! $folder->children()->exists() && ! $folder->files()->exists();

        if (! $isEmpty && ! $recursive) {
            throw new ArchiveException('Folder tidak kosong. Konfirmasi penghapusan beserta seluruh isinya untuk melanjutkan.');
        }

        DB::transaction(fn () => $folder->delete());
        $this->resetMap();
    }

    /* ------------------------------------------------------------------ */
    /*  File                                                               */
    /* ------------------------------------------------------------------ */

    /**
     * Mencatat file yang SUDAH tersimpan di disk (oleh komponen upload) ke database.
     * Jika apa pun gagal, file fisik yang baru diupload dibuang agar tidak ada file yatim.
     *
     * @param  array<int, string>  $paths  path relatif di disk
     * @param  array<string, string>  $originalNames  path => nama asli
     * @return Collection<int, ArchiveFile>
     */
    public function storeFiles(ArchiveFolder $folder, array $paths, array $originalNames = []): Collection
    {
        try {
            $this->assertOwns($folder);

            return DB::transaction(function () use ($folder, $paths, $originalNames) {
                $created = collect();

                foreach ($paths as $path) {
                    // Path harus benar-benar berada di folder fisik milik folder tujuan
                    if (str_contains($path, '..') || ! str_starts_with($path, $folder->directory() . '/')) {
                        throw new ArchiveException('Lokasi penyimpanan file tidak valid.');
                    }

                    if (! $this->disk()->exists($path)) {
                        throw new ArchiveException('File gagal tersimpan di storage.');
                    }

                    $created->push($folder->files()->create([
                        'name' => $this->safeFileName($originalNames[$path] ?? basename($path)),
                        'path' => $path,
                        'size' => $this->disk()->size($path),
                        'mime_type' => $this->disk()->mimeType($path) ?: null,
                    ]));
                }

                return $created;
            });
        } catch (Throwable $e) {
            $this->discardFiles($paths);

            throw $e instanceof ArchiveException
                ? $e
                : new ArchiveException('Upload gagal diproses. Silakan coba lagi.', 0, $e);
        }
    }

    /** Hapus file fisik hasil upload yang tidak jadi dicatat. */
    public function discardFiles(array $paths): void
    {
        foreach ($paths as $path) {
            if (is_string($path) && str_starts_with($path, 'archive/') && ! str_contains($path, '..')) {
                $this->disk()->delete($path);
            }
        }
    }

    public function renameFile(ArchiveFile $file, string $name): ArchiveFile
    {
        $this->assertOwns($file);

        $clean = $this->cleanName($name);

        // Ekstensi tetap dipertahankan
        $extension = pathinfo($file->name, PATHINFO_EXTENSION);

        if ($extension !== '' && strcasecmp(pathinfo($clean, PATHINFO_EXTENSION), $extension) !== 0) {
            $clean = $this->cleanName($clean . '.' . $extension);
        }

        $file->update(['name' => $clean]);

        return $file;
    }

    /**
     * Pindahkan file ke folder lain: file fisik dipindah ke folder tujuan dan path
     * di database diperbarui. Jika database gagal, file fisik dikembalikan.
     */
    public function moveFile(ArchiveFile $file, int $destinationId): ArchiveFile
    {
        $this->assertOwns($file);

        $destination = $this->findFolder($destinationId)
            ?? throw new ArchiveException('Folder tujuan tidak ditemukan.');

        if ($file->archive_folder_id === $destination->id) {
            return $file;
        }

        $oldPath = $file->path;
        $newPath = $destination->directory() . '/' . basename($oldPath);

        if (! $this->disk()->exists($oldPath)) {
            throw new ArchiveException('File fisik tidak ditemukan di storage.');
        }

        if (! $this->disk()->move($oldPath, $newPath)) {
            throw new ArchiveException('File gagal dipindahkan.');
        }

        try {
            DB::transaction(fn () => $file->update([
                'archive_folder_id' => $destination->id,
                'path' => $newPath,
            ]));
        } catch (Throwable $e) {
            $this->disk()->move($newPath, $oldPath);

            throw new ArchiveException('File gagal dipindahkan.', 0, $e);
        }

        return $file;
    }

    public function deleteFile(ArchiveFile $file): void
    {
        $this->assertOwns($file);

        // File fisik dihapus setelah commit (event deleted di model ArchiveFile)
        DB::transaction(fn () => $file->delete());
    }

    /* ------------------------------------------------------------------ */
    /*  Tampilan: isi folder + pencarian + sorting                         */
    /* ------------------------------------------------------------------ */

    /**
     * @return array{folders: Collection, files: Collection, searching: bool}
     */
    public function browse(?ArchiveFolder $current, string $search = '', bool $searchAll = false, string $sortBy = 'name', string $sortDir = 'asc'): array
    {
        $dir = $sortDir === 'desc' ? 'desc' : 'asc';
        $term = trim($search);
        $searching = $term !== '';
        // Escape karakter wildcard memakai "!" (sama di MySQL & SQLite)
        $like = '%' . preg_replace('/([!%_])/', '!$1', $term) . '%';

        $folderQuery = $this->folders()->withCount(['children', 'files']);
        $fileQuery = $this->files();

        if ($searching) {
            $folderQuery->whereRaw("name LIKE ? ESCAPE '!'", [$like]);
            $fileQuery->whereRaw("name LIKE ? ESCAPE '!'", [$like]);
        }

        // Tanpa "cari di seluruh archive": hanya isi langsung folder aktif
        if (! $searching || ! $searchAll) {
            $folderQuery->where('parent_id', $current?->id);
            $fileQuery->where('archive_folder_id', $current?->id ?? 0); // folder utama tidak berisi file
        }

        $folderColumn = $sortBy === 'updated' ? 'updated_at' : 'name';
        $fileColumn = match ($sortBy) {
            'updated' => 'updated_at',
            'size' => 'size',
            default => 'name',
        };

        $folderQuery->orderBy($folderColumn, $dir)->orderBy('name');
        $fileQuery->orderBy($fileColumn, $dir)->orderBy('name');

        $folders = $folderQuery->get()->map(fn (ArchiveFolder $f) => [
            'id' => $f->id,
            'name' => $f->name,
            'count' => $f->children_count + $f->files_count,
            'updated' => $f->updated_at?->timezone('Asia/Jakarta')->format('d M Y, H:i'),
            'path' => $this->pathLabel($f->parent_id),
        ]);

        $files = $fileQuery->get()->map(fn (ArchiveFile $f) => [
            'id' => $f->id,
            'name' => $f->name,
            'size' => $f->formatted_size,
            'kind' => $f->kind,
            'icon' => $f->icon,
            'updated' => $f->updated_at?->timezone('Asia/Jakarta')->format('d M Y, H:i'),
            'path' => $this->pathLabel($f->archive_folder_id),
            'previewable' => $f->is_previewable,
        ]);

        return compact('folders', 'files', 'searching');
    }

    /* ------------------------------------------------------------------ */

    private function assertOwns(ArchiveFolder|ArchiveFile $item): void
    {
        $type = $item instanceof ArchiveFolder ? $item->type : $item->folder?->type;

        if ($type !== $this->type) {
            throw new ArchiveException('Data tidak ditemukan pada archive ini.');
        }
    }

    private function safeFileName(string $name): string
    {
        $name = trim(basename(str_replace('\\', '/', $name)));
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?? '';

        return $name === '' ? 'file' : mb_substr($name, 0, 255);
    }
}
