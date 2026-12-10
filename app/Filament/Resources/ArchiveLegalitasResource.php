<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ArchiveLegalitasResource\Pages;
use App\Models\ArchiveFolder;

class ArchiveLegalitasResource extends ArchiveFolderResource
{
    protected static ?string $slug = 'archive-legalitas';

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Arsip Legalitas';

    protected static ?string $modelLabel = 'Folder';

    protected static ?string $pluralModelLabel = 'Arsip Legalitas';

    public static function getArchiveType(): string
    {
        return ArchiveFolder::TYPE_LEGALITAS;
    }

    public static function getArchiveDescription(): string
    {
        return 'Kelola dan arsipkan dokumen legalitas badan usaha secara terstruktur';
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageArchiveLegalitas::route('/'),
        ];
    }
}
