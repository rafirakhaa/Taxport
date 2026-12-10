<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Filament\Resources\UserResource\RelationManagers;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationLabel = 'Pengguna';

    protected static ?string $modelLabel = 'Pengguna';

    protected static ?string $pluralModelLabel = 'Pengguna';

    public static function canViewAny(): bool
    {
        // Cek apakah user yang login punya role 'super_admin'
        // Jika YA, return true (Boleh lihat)
        // Jika TIDAK, return false (Menu hilang)
        
        /** @var \App\Models\User $user */
        $user = Auth::user();
        return $user->hasRole('super_admin');
    }

    public static function canCreate(): bool
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        return $user->hasRole('super_admin');
    }

    public static function canEdit($record): bool
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        return $user->hasRole('super_admin');
    }

    public static function canDelete($record): bool
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        return $user->hasRole('super_admin');
    }

    public static function form(Form $form): Form
    {
        return $form
        ->schema([
            Forms\Components\Section::make('Data Pengguna')
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->label('Nama Lengkap')
                        ->required()
                        ->maxLength(255),

                    Forms\Components\TextInput::make('email')
                        ->label('Alamat Email')
                        ->email()
                        ->required()
                        ->maxLength(255),

                    // Input Password yang Cerdas
                    Forms\Components\TextInput::make('password')
                        ->password()
                        ->label('Kata Sandi')
                        ->dehydrateStateUsing(fn ($state) => Hash::make($state)) // Enkripsi otomatis
                        ->dehydrated(fn ($state) => filled($state)) // Kalau kosong, jangan update password
                        ->required(fn (string $context): bool => $context === 'create'), // Wajib cuma pas bikin baru

                    // Dropdown Role (Jabatan)
                    Forms\Components\Select::make('roles')
                        ->relationship('roles', 'name') // Mengambil data dari tabel roles
                        ->label('Peran')
                        ->multiple() // Bisa punya banyak jabatan
                        ->preload()
                        ->searchable(),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
        ->columns([
            Tables\Columns\TextColumn::make('name')
                ->label('Nama Lengkap')
                ->searchable(),
            Tables\Columns\TextColumn::make('email')
                ->label('Alamat Email')
                ->searchable(),
            
            // Menampilkan Role (Badge warna-warni)
            Tables\Columns\TextColumn::make('roles.name')
                ->label('Peran')
                ->badge()
                ->color(fn (string $state): string => match ($state) {
                    'super_admin' => 'danger', 
                    'staff' => 'info', 
                    default => 'gray',
                }),

            Tables\Columns\TextColumn::make('created_at')
                ->label('Dibuat')
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ])
        ->filters([
            //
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
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
