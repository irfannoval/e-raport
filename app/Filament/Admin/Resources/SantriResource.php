<?php

namespace App\Filament\Admin\Resources;

use App\Enums\JenisKelamin;
use App\Enums\StatusSantri;
use App\Filament\Admin\Resources\SantriResource\Pages;
use App\Models\Santri;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class SantriResource extends Resource
{
    protected static ?string $model = Santri::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $navigationLabel = 'Santri';

    protected static string|UnitEnum|null $navigationGroup = 'Data Master';

    protected static ?string $pluralModelLabel = 'Santri';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('no_induk')->label('No. Induk')->required()->maxLength(30)->unique(ignoreRecord: true),
            TextInput::make('nama')->label('Nama Santri')->required(),
            Select::make('jenis_kelamin')
                ->label('Jenis Kelamin')
                ->options([
                    JenisKelamin::LakiLaki->value => JenisKelamin::LakiLaki->label(),
                    JenisKelamin::Perempuan->value => JenisKelamin::Perempuan->label(),
                ])
                ->required(),
            DatePicker::make('tanggal_lahir')->label('Tanggal Lahir'),
            Select::make('wali_santri_id')
                ->label('Wali Santri')
                ->relationship('waliSantri', 'nama')
                ->searchable()
                ->preload(),
            Select::make('status')
                ->label('Status')
                ->options([
                    StatusSantri::Aktif->value => StatusSantri::Aktif->label(),
                    StatusSantri::Lulus->value => StatusSantri::Lulus->label(),
                    StatusSantri::Keluar->value => StatusSantri::Keluar->label(),
                ])
                ->default(StatusSantri::Aktif->value)
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('no_induk')->label('No. Induk')->searchable()->sortable(),
                TextColumn::make('nama')->label('Nama')->searchable()->sortable(),
                TextColumn::make('jenis_kelamin')->label('JK')->formatStateUsing(fn ($state) => $state?->value ?? $state),
                TextColumn::make('waliSantri.nama')->label('Wali Santri')->placeholder('-')->searchable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state?->label() ?? $state)
                    ->color(fn ($state) => match ($state?->value ?? $state) {
                        'aktif' => 'success',
                        'lulus' => 'info',
                        'keluar' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'aktif' => 'Aktif',
                    'lulus' => 'Lulus',
                    'keluar' => 'Keluar',
                ]),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSantris::route('/'),
            'create' => Pages\CreateSantri::route('/create'),
            'edit' => Pages\EditSantri::route('/{record}/edit'),
        ];
    }
}
