<?php

namespace App\Filament\Resources;

use App\Models\ArchiveFolder;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Builder;

/**
 * Base class untuk 3 menu Archive (SPT, Legalitas, Dokumen Identitas).
 * Class ini abstract, jadi TIDAK muncul di sidebar. Yang muncul adalah subclass-nya.
 * Halaman utamanya adalah file manager (lihat Pages/ArchiveFileManager).
 */
abstract class ArchiveFolderResource extends Resource
{
    protected static ?string $model = ArchiveFolder::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $navigationGroup = 'Arsip';

    /** Nilai kolom "type" untuk menu ini (spt | legalitas | identitas) */
    abstract public static function getArchiveType(): string;

    /** Deskripsi singkat di bawah judul halaman */
    abstract public static function getArchiveDescription(): string;

    // Hanya folder dengan type milik menu ini
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('type', static::getArchiveType());
    }

    // Folder dibuat lewat file manager, bukan halaman Create bawaan Filament
    public static function canCreate(): bool
    {
        return false;
    }
}
