<?php

namespace App\Filament\Resources\OssAccountResource\Pages;

use App\Filament\Resources\OssAccountResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageOssAccounts extends ManageRecords
{
    protected static string $resource = OssAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Akun OSS Baru'),
        ];
    }
}
