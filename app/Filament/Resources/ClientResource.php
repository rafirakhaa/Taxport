<?php

namespace App\Filament\Resources;

use App\Models\Client;
use App\Filament\Resources\ClientResource\Pages;
use App\Filament\Resources\ClientResource\RelationManagers;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ClientResource extends Resource
{
    protected static ?string $model = Client::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationLabel = 'Klien';

    protected static ?string $modelLabel = 'Klien';

    protected static ?string $pluralModelLabel = 'Klien';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
            Forms\Components\TextInput::make('name')
                ->label('Nama Klien')
                ->required()
                ->maxLength(255),
            Forms\Components\TextInput::make('email')
                ->label('Alamat Email')
                ->email() // Validasi format email
                ->unique(ignoreRecord: true) // Cek biar gak kembar
                ->maxLength(255),
            Forms\Components\TextInput::make('npwp')
                ->label('NPWP/NIK')
                ->numeric() // Supaya cuma bisa input angka
                ->unique(ignoreRecord: true) // Gak boleh ada NPWP/NIK kembar
                ->required()
                ->maxLength(20),
            Forms\Components\Select::make('type')
                ->label('Jenis Wajib Pajak')
                ->options([
                    'perorangan' => 'Perorangan (Pribadi)',
                    'badan' => 'Badan Usaha (PT/CV)',
                ])
                ->required(),
            Forms\Components\TextInput::make('phone')
                ->label('No. WhatsApp')
                ->tel()
                ->required(),
            Forms\Components\Textarea::make('address')
                ->label('Alamat Lengkap')
                ->columnSpanFull(), // Biar lebar textarea penuh ke kanan
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
        ->columns([
            Tables\Columns\TextColumn::make('name')
                ->label('Nama')
                ->searchable() // Biar bisa dicari
                ->sortable(),
            Tables\Columns\TextColumn::make('email')
                ->icon('heroicon-m-envelope') // Kasih ikon surat biar keren
                ->copyable() // Biar bisa dicopy user
                ->searchable(),
            Tables\Columns\TextColumn::make('npwp')
                ->label('NPWP/NIK')
                ->copyable(), // Biar user bisa copy NPWP/NIK dengan sekali klik
            Tables\Columns\TextColumn::make('type')
                ->label('Jenis')
                ->badge() // Tampilan warna-warni otomatis
                ->color(fn (string $state): string => match ($state) {
                    'perorangan' => 'info',
                    'badan' => 'warning',
                }),
            Tables\Columns\TextColumn::make('phone')
                ->label('Kontak'),
        ])
        ->filters([
            // Nanti kita isi filter di sini kalau perlu
        ])
        ->actions([
            Tables\Actions\EditAction::make(),
            Tables\Actions\DeleteAction::make(),
        ])
        ->bulkActions([
            Tables\Actions\BulkActionGroup::make([
                Tables\Actions\DeleteBulkAction::make(),
            ]),
        ]);
    }


    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListClients::route('/'),
            'create' => Pages\CreateClient::route('/create'),
            'edit' => Pages\EditClient::route('/{record}/edit'),
        ];
    }
}
