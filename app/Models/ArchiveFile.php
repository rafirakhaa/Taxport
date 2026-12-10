<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ArchiveFile extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    public function folder()
    {
        return $this->belongsTo(ArchiveFolder::class, 'archive_folder_id');
    }

    public function getExtensionAttribute(): string
    {
        return strtolower(pathinfo($this->name, PATHINFO_EXTENSION));
    }

    /** Jenis file untuk ditampilkan: PDF, Gambar, Word, Excel, atau File. */
    public function getKindAttribute(): string
    {
        return match ($this->extension) {
            'pdf' => 'PDF',
            'jpg', 'jpeg', 'png' => 'Gambar',
            'doc', 'docx' => 'Word',
            'xls', 'xlsx' => 'Excel',
            default => 'File',
        };
    }

    public function getIconAttribute(): string
    {
        return match ($this->kind) {
            'PDF' => 'heroicon-o-document-text',
            'Gambar' => 'heroicon-o-photo',
            'Excel' => 'heroicon-o-table-cells',
            default => 'heroicon-o-document',
        };
    }

    /** Hanya PDF dan gambar yang boleh dibuka langsung di browser. */
    public function getIsPreviewableAttribute(): bool
    {
        return in_array($this->extension, ['pdf', 'jpg', 'jpeg', 'png'], true);
    }

    /**
     * Ukuran file yang mudah dibaca, contoh: "2.4 MB".
     */
    public function getFormattedSizeAttribute(): string
    {
        $bytes = (int) $this->size;

        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1) . ' MB';
        }

        if ($bytes >= 1024) {
            return round($bytes / 1024) . ' KB';
        }

        return $bytes . ' B';
    }

    protected static function booted(): void
    {
        // File fisik dihapus SETELAH transaksi database berhasil di-commit,
        // supaya tidak ada record yang menunjuk file hilang jika database gagal.
        static::deleted(function (ArchiveFile $file) {
            $path = $file->path;

            DB::afterCommit(fn () => Storage::disk(ArchiveFolder::DISK)->delete($path));
        });
    }
}
