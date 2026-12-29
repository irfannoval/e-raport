<?php

namespace App\Filament\Admin\Resources\KelasResource\RelationManagers;

use App\Models\AnggotaKelas;
use App\Models\Santri;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AnggotaKelasRelationManager extends RelationManager
{
    protected static string $relationship = 'anggotaKelas';

    protected static ?string $title = 'Anggota Kelas';

    public function canCreate(): bool
    {
        return true;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('santri_id')
                ->label('Santri')
                ->options(function () {
                    $kelas = $this->getOwnerRecord();
                    $existingInTaIds = AnggotaKelas::whereHas(
                        'kelas',
                        fn ($q) => $q->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
                    )->pluck('santri_id')->all();

                    return Santri::where('status', 'aktif')
                        ->whereNotIn('id', $existingInTaIds)
                        ->orderBy('nama')
                        ->pluck('nama', 'id');
                })
                ->searchable()
                ->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('santri.no_induk')->label('No. Induk')->searchable(),
                TextColumn::make('santri.nama')->label('Nama Santri')->searchable()->sortable(),
                TextColumn::make('keputusan')->label('Keputusan')->formatStateUsing(fn ($state) => $state?->label() ?? '-'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Santri')
                    ->using(function (array $data): AnggotaKelas {
                        $kelas = $this->getOwnerRecord();

                        return AnggotaKelas::firstOrCreate([
                            'kelas_id' => $kelas->id,
                            'santri_id' => $data['santri_id'],
                        ]);
                    }),
            ])
            ->recordActions([
                Action::make('cetak_rapor')
                    ->label('Cetak Rapor')
                    ->icon('heroicon-o-printer')
                    ->url(fn (AnggotaKelas $record) => route('pdf.rapor.anggota', $record))
                    ->openUrlInNewTab(),
                DeleteAction::make()
                    ->label('Keluarkan')
                    ->using(function (DeleteAction $action, AnggotaKelas $record): void {
                        if ($record->hasFinalRaporPeriodeBerjalan() || $record->rapor()->where('status', \App\Enums\StatusRapor::Final)->exists()) {
                            Notification::make()
                                ->title('Santri tidak bisa dikeluarkan karena rapornya sudah Final.')
                                ->danger()
                                ->send();

                            $action->halt();
                        }

                        $record->deleteWithDraftRapor();
                    }),
            ]);
    }
}
