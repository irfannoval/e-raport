<?php

namespace App\Filament\Admin\Resources\KelasResource\RelationManagers;

use App\Models\AnggotaKelas;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AnggotaKelasRelationManager extends RelationManager
{
    protected static string $relationship = 'anggotaKelas';

    protected static ?string $title = 'Anggota Kelas (Diatur oleh Wali Kelas)';

    public function canCreate(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('santri.no_induk')->label('No. Induk')->searchable(),
                TextColumn::make('santri.nama')->label('Nama Santri')->searchable()->sortable(),
                TextColumn::make('keputusan')->label('Keputusan')->formatStateUsing(fn ($state) => $state?->label() ?? '-'),
            ])
            ->headerActions([])
            ->recordActions([
                Action::make('cetak_rapor')
                    ->label('Cetak Rapor')
                    ->icon('heroicon-o-printer')
                    ->url(fn (AnggotaKelas $record) => route('pdf.rapor.anggota', $record))
                    ->openUrlInNewTab(),
            ]);
    }
}
