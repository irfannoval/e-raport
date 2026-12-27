<?php

namespace App\Filament\Admin\Resources\UstadzResource\RelationManagers;

use App\Models\Kelas;
use App\Models\Komponen;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PengajarMapelRelationManager extends RelationManager
{
    protected static string $relationship = 'pengajarMapel';

    protected static ?string $title = 'Mata Pelajaran yang Diampu';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('kelas_id')
                ->label('Kelas')
                ->options(fn () => Kelas::with('tahunAjaran')
                    ->orderByDesc('tahun_ajaran_id')
                    ->orderBy('nama')
                    ->get()
                    ->mapWithKeys(fn ($k) => [$k->id => "{$k->tahunAjaran->nama} · {$k->nama}"]))
                ->searchable()
                ->required(),
            Select::make('komponen_id')
                ->label('Mata Pelajaran / Komponen')
                ->options(fn () => Komponen::where('is_aktif', true)
                    ->orderBy('urutan')
                    ->get()
                    ->mapWithKeys(fn ($k) => [$k->id => $k->nama . ($k->nama_arab ? " ({$k->nama_arab})" : '')]))
                ->searchable()
                ->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kelas.tahunAjaran.nama')->label('Tahun Ajaran')->sortable(),
                TextColumn::make('kelas.nama')->label('Kelas')->searchable()->sortable(),
                TextColumn::make('komponen.nama')->label('Mata Pelajaran')->searchable()->sortable(),
                TextColumn::make('komponen.nama_arab')->label('Arab'),
            ])
            ->headerActions([
                CreateAction::make()->label('Tambah Mapel'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
