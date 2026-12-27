<?php

namespace App\Filament\Admin\Resources;

use App\Enums\StatusRapor;
use App\Filament\Admin\Resources\RaporResource\Pages;
use App\Models\Rapor;
use App\Services\FinalisasiRaporService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class RaporResource extends Resource
{
    protected static ?string $model = Rapor::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $navigationLabel = 'Rapor & Buka Kunci';

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?string $pluralModelLabel = 'Rapor';

    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['anggotaKelas.santri', 'anggotaKelas.kelas.tahunAjaran', 'periode', 'logBukaKunci']))
            ->columns([
                TextColumn::make('periode.tahunAjaran.nama')->label('TA'),
                TextColumn::make('periode.nama')->label('Periode'),
                TextColumn::make('anggotaKelas.kelas.nama')->label('Kelas')->sortable(),
                TextColumn::make('anggotaKelas.santri.nama')->label('Santri')->searchable()->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state?->label() ?? $state)
                    ->color(fn ($state) => ($state?->value ?? $state) === 'final' ? 'success' : 'warning'),
                TextColumn::make('difinalisasi_pada')->label('Finalisasi')->dateTime('d M Y H:i')->placeholder('-'),
                TextColumn::make('log_buka_kunci_count')->label('Riwayat Buka')->counts('logBukaKunci'),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    StatusRapor::Draf->value => 'Draf',
                    StatusRapor::Final->value => 'Final',
                ]),
                SelectFilter::make('periode_id')->label('Periode')->relationship('periode', 'nama'),
            ])
            ->recordActions([
                Action::make('cetak')
                    ->label('Cetak PDF')
                    ->icon('heroicon-o-printer')
                    ->color('info')
                    ->url(fn (Rapor $record) => route('pdf.rapor.anggota', $record->anggotaKelas))
                    ->openUrlInNewTab(),
                Action::make('buka_kunci')
                    ->label('Buka Kunci')
                    ->icon('heroicon-o-lock-open')
                    ->color('danger')
                    ->visible(fn (Rapor $record) => $record->isFinal())
                    ->requiresConfirmation()
                    ->modalHeading('Buka Kunci Rapor')
                    ->modalDescription('Rapor akan dikembalikan ke status Draf dan alasan akan dicatat ke log.')
                    ->form([
                        Textarea::make('alasan')->label('Alasan Buka Kunci')->required()->rows(3),
                    ])
                    ->action(function (Rapor $record, array $data): void {
                        app(FinalisasiRaporService::class)->bukaKunciRapor($record, Auth::user(), $data['alasan']);
                        Notification::make()->title('Kunci rapor berhasil dibuka dan dicatat.')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRapors::route('/'),
        ];
    }
}
