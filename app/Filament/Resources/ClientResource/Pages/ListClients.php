<?php

namespace App\Filament\Resources\ClientResource\Pages;

use App\Filament\Resources\ClientResource;
use App\Models\Client;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab; 
use Illuminate\Database\Eloquent\Builder;

class ListClients extends ListRecords
{
    protected static string $resource = ClientResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Klien Baru'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua Data'),
            
            'perorangan' => Tab::make('Perorangan')
                ->icon('heroicon-m-user')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('type', 'perorangan'))
                ->badge(Client::query()->where('type', 'perorangan')->count()),

            'badan' => Tab::make('Badan Usaha')
                ->icon('heroicon-m-building-office')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('type', 'badan'))
                ->badge(Client::query()->where('type', 'badan')->count())
                ->badgeColor('warning'), 
        ];
    }
}
