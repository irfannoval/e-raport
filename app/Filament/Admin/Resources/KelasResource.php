<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\KelasResource\Pages;
use App\Filament\Admin\Resources\KelasResource\RelationManagers\AnggotaKelasRelationManager;
use App\Filament\Admin\Resources\KelasResource\RelationManagers\PengajarMapelRelationManager;
use App\Filament\Admin\Resources\KelompokNilaiResource\RelationManagers\KomponenRelationManager;
use App\Models\Kelas;
use BackedEnum;
use Filament\Actions\Action;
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

class KelasResource extends Resource
{
    protected static ?string $model = Kelas::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static ?string $navigationLabel = 'Kelas';

    protected static string|UnitEnum|null $navigationGroup = 'Data Master';

    protected static ?string $pluralModelLabel = 'Kelas';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('tahun_ajaran_id')
                ->label('Tahun Ajaran')
                ->relationship('tahunAjaran', 'nama')
                ->required()
                ->preload(),
            Select::make('wali_kelas_id')
                ->label('Wali Kelas (Ustadz)')
                ->relationship('waliKelas', 'nama')
                ->searchable()
                ->preload(),
            TextInput::make('nama')->label('Nama Kelas')->placeholder('Contoh: 1 MDW')->required()->maxLength(50),
            Select::make('tingkat')
                ->label('Tingkat')
                ->options(KomponenRelationManager::tingkatOptions())
                ->required()
                ->helperText('Pilih tingkat kelas agar mata pelajaran per tingkat cocok otomatis.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('tahunAjaran.nama')->label('Tahun Ajaran')->sortable(),
                TextColumn::make('nama')->label('Nama Kelas')->searchable()->sortable(),
                TextColumn::make('tingkat')->label('Tingkat')->sortable(),
                TextColumn::make('waliKelas.nama')->label('Wali Kelas')->placeholder('-'),
                TextColumn::make('anggota_kelas_count')->label('Santri')->counts('anggotaKelas'),
            ])
            ->recordActions([
                Action::make('cetak_kelas')
                    ->label('Cetak PDF Kelas')
                    ->icon('heroicon-o-printer')
                    ->color('info')
                    ->url(fn (Kelas $record) => route('pdf.rapor.kelas', $record))
                    ->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            AnggotaKelasRelationManager::class,
            PengajarMapelRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListKelas::route('/'),
            'create' => Pages\CreateKelas::route('/create'),
            'edit' => Pages\EditKelas::route('/{record}/edit'),
        ];
    }
}
