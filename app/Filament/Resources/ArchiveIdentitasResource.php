<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ArchiveIdentitasResource\Pages;
use App\Models\ArchiveFolder;

class ArchiveIdentitasResource extends ArchiveFolderResource
{
    protected static ?string $slug = 'archive-dokumen-identitas';

    protected static ?string $navigationIcon = 'heroicon-o-identification';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Arsip Dokumen Identitas';

    protected static ?string $modelLabel = 'Folder';

    protected static ?string $pluralModelLabel = 'Arsip Dokumen Identitas';

    public static function getArchiveType(): string
    {
        return ArchiveFolder::TYPE_IDENTITAS;
    }

    public static function getArchiveDescription(): string
    {
        return 'Kelola dan arsipkan KTP, NPWP, dan Tanda Tangan klien secara terstruktur';
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageArchiveIdentitas::route('/'),
        ];
    }
}
