<?php

namespace App\Filament\Admin\Resources\KelasResource\RelationManagers;

use App\Models\Komponen;
use App\Models\Ustadz;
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

    protected static ?string $title = 'Pengajar Mata Pelajaran';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('komponen_id')
                ->label('Mata Pelajaran / Komponen')
                ->options(function () {
                    $tingkat = $this->getOwnerRecord()->tingkat ?? '';

                    return Komponen::untukTingkat($tingkat)
                        ->get()
                        ->mapWithKeys(fn ($k) => [$k->id => $k->nama . ($k->nama_arab ? " ({$k->nama_arab})" : '')]);
                })
                ->searchable()
                ->required(),
            Select::make('ustadz_id')
                ->label('Ustadz Pengajar')
                ->options(fn () => Ustadz::orderBy('nama')->pluck('nama', 'id'))
                ->searchable()
                ->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('komponen.nama')->label('Mata Pelajaran')->searchable()->sortable(),
                TextColumn::make('komponen.nama_arab')->label('Arab'),
                TextColumn::make('ustadz.nama')->label('Ustadz Pengajar')->searchable()->sortable(),
            ])
            ->headerActions([
                CreateAction::make()->label('Tugaskan Pengajar'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
