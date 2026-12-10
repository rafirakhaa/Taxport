<?php

namespace App\Filament\Resources\CoretaxAccountResource\Pages;

use App\Filament\Resources\CoretaxAccountResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageCoretaxAccounts extends ManageRecords
{
    protected static string $resource = CoretaxAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Akun Coretax Baru'),
        ];
    }
}
