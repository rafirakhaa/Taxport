<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CoretaxAccountResource\Pages;
use App\Models\CoretaxAccount;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CoretaxAccountResource extends Resource
{
    protected static ?string $model = CoretaxAccount::class;

    protected static ?string $navigationIcon = 'heroicon-o-key';

    protected static ?string $navigationGroup = 'Akses Akun';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Akses Akun Coretax';

    protected static ?string $modelLabel = 'Akun Coretax';

    protected static ?string $pluralModelLabel = 'Akses Akun Coretax';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('client_id')
                    ->relationship('client', 'name')
                    ->label('Nama Klien')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('coretax_id')
                    ->label('NPWP')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('password')
                    ->label('Kata Sandi')
                    ->password()
                    ->revealable() // tombol show/hide
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('certificate_passphrase')
                    ->label('Passphrase Sertifikat Elektronik')
                    ->password()
                    ->revealable()
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        // Password & passphrase sengaja TIDAK ditampilkan di tabel.
        // Keduanya hanya bisa dilihat lewat tombol Lihat/Edit.
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('client.name')
                    ->label('Klien')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('coretax_id')
                    ->label('NPWP')
                    ->searchable()
                    ->copyable(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageCoretaxAccounts::route('/'),
        ];
    }
}
