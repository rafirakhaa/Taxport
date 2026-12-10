<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ArchiveSptResource\Pages;
use App\Models\ArchiveFolder;

class ArchiveSptResource extends ArchiveFolderResource
{
    protected static ?string $slug = 'archive-spt';

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Arsip SPT';

    protected static ?string $modelLabel = 'Folder';

    protected static ?string $pluralModelLabel = 'Arsip SPT';

    public static function getArchiveType(): string
    {
        return ArchiveFolder::TYPE_SPT;
    }

    public static function getArchiveDescription(): string
    {
        return 'Kelola dan arsipkan dokumen SPT klien secara terstruktur';
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageArchiveSpt::route('/'),
        ];
    }
}
