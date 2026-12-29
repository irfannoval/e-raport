<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\WaliSantriResource\Pages;
use App\Models\User;
use App\Models\WaliSantri;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class WaliSantriResource extends Resource
{
    protected static ?string $model = WaliSantri::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $navigationLabel = 'Wali Santri';

    protected static string|UnitEnum|null $navigationGroup = 'Data Master';

    protected static ?string $pluralModelLabel = 'Wali Santri';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data Wali Santri')->schema([
                TextInput::make('nama')->label('Nama Lengkap')->required(),
                TextInput::make('no_hp')->label('No. HP')->tel()->maxLength(20),
            ])->columns(2),
            Section::make('Akun Login')->schema([
                TextInput::make('account_username')
                    ->label('Username')
                    ->maxLength(50)
                    ->unique(table: User::class, column: 'username', ignorable: fn (?WaliSantri $record) => $record?->user),
                TextInput::make('account_password')
                    ->label('Password')
                    ->password()
                    ->revealable()
                    ->nullable()
                    ->minLength(8)
                    ->helperText('Minimal 8 karakter. Wajib saat membuat akun baru; kosongkan saat edit jika tidak ingin mengubah.'),
                Toggle::make('account_is_active')->label('Akun Aktif')->default(true),
            ])->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama')->label('Nama')->searchable()->sortable(),
                TextColumn::make('no_hp')->label('No. HP')->placeholder('-'),
                TextColumn::make('santri_count')->label('Anak')->counts('santri'),
                TextColumn::make('user.username')->label('Username')->placeholder('Belum ada'),
                IconColumn::make('user.is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWaliSantris::route('/'),
            'create' => Pages\CreateWaliSantri::route('/create'),
            'edit' => Pages\EditWaliSantri::route('/{record}/edit'),
        ];
    }
}
