<?php

namespace App\Filament\Admin\Resources;

use App\Enums\UserRole;
use App\Filament\Admin\Resources\UstadzResource\Pages;
use App\Filament\Admin\Resources\UstadzResource\RelationManagers\PengajarMapelRelationManager;
use App\Models\User;
use App\Models\Ustadz;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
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

class UstadzResource extends Resource
{
    protected static ?string $model = Ustadz::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?string $navigationLabel = 'Ustadz & Akun';

    protected static string|UnitEnum|null $navigationGroup = 'Data Master';

    protected static ?string $pluralModelLabel = 'Ustadz';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data Ustadz')->schema([
                TextInput::make('nama')->label('Nama Lengkap')->required(),
                Select::make('jabatan')
                    ->label('Peran / Jabatan')
                    ->options([
                        'Pengajar Mapel' => 'Pengajar Mapel',
                        'Wali Kelas' => 'Wali Kelas',
                        'Wali Kelas & Pengajar' => 'Wali Kelas & Pengajar',
                    ])
                    ->default('Pengajar Mapel')
                    ->required()
                    ->helperText('Tetapkan kelas wali di menu Kelas, dan atur mapel yang diampu pada tab di bawah setelah disimpan.'),
                TextInput::make('no_hp')->label('No. HP')->tel()->maxLength(20),
            ])->columns(2),
            Section::make('Akun Login')->schema([
                TextInput::make('account_username')
                    ->label('Username')
                    ->maxLength(50)
                    ->unique(table: User::class, column: 'username', ignorable: fn (?Ustadz $record) => $record?->user)
                    ->helperText('Kosongkan jika belum dibuatkan akun login.'),
                TextInput::make('account_password')
                    ->label('Password')
                    ->password()
                    ->revealable()
                    ->nullable()
                    ->minLength(8)
                    ->helperText('Minimal 8 karakter. Wajib saat membuat akun baru; kosongkan saat edit jika tidak ingin mengubah.'),
                Toggle::make('account_is_active')
                    ->label('Akun Aktif')
                    ->default(true),
            ])->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama')->label('Nama')->searchable()->sortable(),
                TextColumn::make('jabatan')
                    ->label('Jabatan')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'Wali Kelas' => 'success',
                        'Wali Kelas & Pengajar' => 'info',
                        'Pengajar Mapel' => 'warning',
                        default => 'gray',
                    })
                    ->placeholder('-'),
                TextColumn::make('pengajar_mapel_count')->label('Mapel')->counts('pengajarMapel'),
                TextColumn::make('kelas_wali_count')->label('Wali Kelas')->counts('kelasWali'),
                TextColumn::make('no_hp')->label('No. HP')->placeholder('-'),
                TextColumn::make('user.username')->label('Username')->placeholder('Belum ada'),
                IconColumn::make('user.is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            PengajarMapelRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUstadzs::route('/'),
            'create' => Pages\CreateUstadz::route('/create'),
            'edit' => Pages\EditUstadz::route('/{record}/edit'),
        ];
    }
}
