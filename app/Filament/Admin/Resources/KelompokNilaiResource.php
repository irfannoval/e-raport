<?php

namespace App\Filament\Admin\Resources;

use App\Enums\JenisIsian;
use App\Filament\Admin\Resources\KelompokNilaiResource\Pages;
use App\Filament\Admin\Resources\KelompokNilaiResource\RelationManagers\KomponenRelationManager;
use App\Models\KelompokNilai;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class KelompokNilaiResource extends Resource
{
    protected static ?string $model = KelompokNilai::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $navigationLabel = 'Komponen Nilai';

    protected static string|UnitEnum|null $navigationGroup = 'Data Master';

    protected static ?string $pluralModelLabel = 'Kelompok Nilai';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nama')->label('Nama Kelompok')->required(),
            Select::make('jenis_isian')
                ->label('Jenis Isian')
                ->options([
                    JenisIsian::Angka->value => JenisIsian::Angka->label(),
                    JenisIsian::LulusBelum->value => JenisIsian::LulusBelum->label(),
                    JenisIsian::Predikat->value => JenisIsian::Predikat->label(),
                ])
                ->required(),
            TextInput::make('urutan')->label('Urutan')->numeric()->default(1)->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('urutan')->label('#')->sortable(),
                TextColumn::make('nama')->label('Nama Kelompok')->searchable(),
                TextColumn::make('jenis_isian')->label('Jenis Isian')->formatStateUsing(fn ($state) => $state?->label() ?? $state),
                TextColumn::make('komponen_count')->label('Komponen')->counts('komponen'),
            ])
            ->defaultSort('urutan')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [KomponenRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListKelompokNilais::route('/'),
            'create' => Pages\CreateKelompokNilai::route('/create'),
            'edit' => Pages\EditKelompokNilai::route('/{record}/edit'),
        ];
    }
}
