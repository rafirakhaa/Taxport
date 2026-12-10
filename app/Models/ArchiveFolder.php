<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ArchiveFolder extends Model
{
    use HasFactory;

    // Jenis archive (nilai kolom "type")
    public const TYPE_SPT = 'spt';
    public const TYPE_LEGALITAS = 'legalitas';
    public const TYPE_IDENTITAS = 'identitas';

    // Disk storage untuk semua file archive.
    // 'local' = storage/app/private (TIDAK bisa diakses lewat URL publik)
    public const DISK = 'local';

    protected $guarded = [];

    public static function typeLabels(): array
    {
        return [
            self::TYPE_SPT => 'Archive SPT',
            self::TYPE_LEGALITAS => 'Archive Legalitas',
            self::TYPE_IDENTITAS => 'Archive Dokumen Identitas',
        ];
    }

    public function files()
    {
        return $this->hasMany(ArchiveFile::class);
    }

    // Folder induk (null jika folder ini adalah folder utama)
    public function parent()
    {
        return $this->belongsTo(ArchiveFolder::class, 'parent_id');
    }

    // Sub-folder langsung di dalam folder ini
    public function children()
    {
        return $this->hasMany(ArchiveFolder::class, 'parent_id');
    }

    /**
     * Daftar folder induk dari yang paling atas sampai induk langsung.
     * Dipakai untuk breadcrumb.
     *
     * @return array<int, ArchiveFolder>
     */
    public function ancestors(): array
    {
        $list = [];
        $node = $this->parent;

        while ($node) {
            array_unshift($list, $node);
            $node = $node->parent;
        }

        return $list;
    }

    /**
     * Folder fisik di storage, contoh: archive/spt/12
     * Memakai ID folder (bukan nama atau hirarki), jadi rename tidak memindahkan file.
     */
    public function directory(): string
    {
        return "archive/{$this->type}/{$this->id}";
    }

    protected static function booted(): void
    {
        static::deleting(function (ArchiveFolder $folder) {
            // Hapus sub-folder satu per satu lewat model (rekursif) agar event
            // di setiap tingkat ikut berjalan.
            $folder->children->each->delete();
        });

        static::deleted(function (ArchiveFolder $folder) {
            $directory = $folder->directory();

            // Folder fisik dihapus SETELAH transaksi database di-commit
            // (baris archive_files ikut terhapus oleh cascade di database).
            DB::afterCommit(fn () => Storage::disk(self::DISK)->deleteDirectory($directory));
        });
    }
}
