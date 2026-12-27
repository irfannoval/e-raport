<?php

namespace App\Filament\Admin\Resources\SantriResource\Pages;

use App\Enums\StatusSantri;
use App\Filament\Admin\Resources\SantriResource;
use App\Models\Santri;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;

class ListSantris extends ListRecords
{
    protected static string $resource = SantriResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('impor')
                ->label('Impor Excel/CSV')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('info')
                ->form([
                    FileUpload::make('file')
                        ->label('File Excel (.xlsx) atau CSV (.csv)')
                        ->helperText('Urutan kolom: no_induk, nama, jenis_kelamin (L/P), tanggal_lahir (YYYY-MM-DD opsional). Baris pertama header.')
                        ->acceptedFileTypes([
                            'text/csv',
                            'text/plain',
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        ])
                        ->disk('local')
                        ->directory('imports')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $path = Storage::disk('local')->path($data['file']);
                    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                    $reader = $ext === 'xlsx' ? new XlsxReader() : new CsvReader();
                    $reader->open($path);

                    $imported = 0;
                    $skipped = 0;
                    $rowIndex = 0;

                    foreach ($reader->getSheetIterator() as $sheet) {
                        foreach ($sheet->getRowIterator() as $row) {
                            $rowIndex++;
                            if ($rowIndex === 1) {
                                continue; // header
                            }
                            $cells = $row->toArray();
                            $noInduk = trim((string) ($cells[0] ?? ''));
                            $nama = trim((string) ($cells[1] ?? ''));
                            $jk = strtoupper(trim((string) ($cells[2] ?? '')));
                            $tgl = $cells[3] ?? null;

                            if ($noInduk === '' || $nama === '' || ! in_array($jk, ['L', 'P'], true)) {
                                $skipped++;
                                continue;
                            }

                            $tglValue = null;
                            if ($tgl instanceof \DateTimeInterface) {
                                $tglValue = $tgl->format('Y-m-d');
                            } elseif (is_string($tgl) && trim($tgl) !== '') {
                                $parsed = strtotime(trim($tgl));
                                $tglValue = $parsed ? date('Y-m-d', $parsed) : null;
                            }

                            Santri::updateOrCreate(
                                ['no_induk' => $noInduk],
                                [
                                    'nama' => $nama,
                                    'jenis_kelamin' => $jk,
                                    'tanggal_lahir' => $tglValue,
                                    'status' => StatusSantri::Aktif,
                                ]
                            );
                            $imported++;
                        }
                        break;
                    }

                    $reader->close();
                    Storage::disk('local')->delete($data['file']);

                    Notification::make()
                        ->title("Impor selesai: {$imported} santri disimpan, {$skipped} baris dilewati.")
                        ->success()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
