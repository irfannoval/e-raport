<?php

namespace App\Filament\Admin\Resources;

use App\Enums\JenisKelamin;
use App\Enums\StatusSantri;
use App\Filament\Admin\Resources\SantriResource\Pages;
use App\Models\Kelas;
use App\Models\Santri;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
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

    public static function canCreate(): bool
    {
        return true;
    }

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
            Select::make('kelas_id')
                ->label('Kelas (1–3 MDW / 1–3 MDU)')
                ->options(fn () => Kelas::with('tahunAjaran')
                    ->orderByDesc('tahun_ajaran_id')
                    ->orderBy('nama')
                    ->get()
                    ->mapWithKeys(fn ($k) => [$k->id => "{$k->tahunAjaran->nama} · {$k->nama}"]))
                ->searchable()
                ->preload()
                ->helperText('Opsional. Santri dengan rapor periode berjalan Final tidak bisa dipindahkan.'),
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
            ->modifyQueryUsing(fn ($query) => $query->with(['waliSantri', 'anggotaKelas.kelas']))
            ->columns([
                TextColumn::make('no_induk')->label('No. Induk')->searchable()->sortable(),
                TextColumn::make('nama')->label('Nama')->searchable()->sortable(),
                TextColumn::make('kelas_sekarang')
                    ->label('Kelas')
                    ->badge()
                    ->color('primary')
                    ->getStateUsing(fn (Santri $record) => $record->namaKelasSekarang() ?? 'Belum ada'),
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
                SelectFilter::make('kelas_id')
                    ->label('Kelas')
                    ->options(fn () => Kelas::with('tahunAjaran')
                        ->orderByDesc('tahun_ajaran_id')
                        ->orderBy('nama')
                        ->get()
                        ->mapWithKeys(fn ($k) => [$k->id => "{$k->tahunAjaran->nama} · {$k->nama}"]))
                    ->query(function ($query, array $data) {
                        if (! empty($data['value'])) {
                            $query->whereHas('anggotaKelas', fn ($q) => $q->where('kelas_id', $data['value']));
                        }
                    }),
                SelectFilter::make('status')->options([
                    'aktif' => 'Aktif',
                    'lulus' => 'Lulus',
                    'keluar' => 'Keluar',
                ]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->label('Hapus')
                    ->modalHeading('Hapus Santri Permanen')
                    ->modalDescription('Data santri beserta riwayat kelas dan rapor draf akan dihapus permanen. Santri yang memiliki rapor Final tetap tidak bisa dihapus sebelum kuncinya dibuka.')
                    ->using(function (DeleteAction $action, Santri $record): void {
                        $reason = $record->deleteRestrictionReason();
                        if ($reason !== null) {
                            Notification::make()
                                ->title('Tidak Dapat Menghapus Santri')
                                ->body($reason)
                                ->danger()
                                ->send();

                            $action->halt();
                        }

                        $record->deletePermanently();
                    }),
            ]);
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
