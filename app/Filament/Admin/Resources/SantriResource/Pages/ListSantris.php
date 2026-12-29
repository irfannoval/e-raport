<?php

namespace App\Filament\Admin\Resources\SantriResource\Pages;

use App\Enums\StatusSantri;
use App\Filament\Admin\Resources\SantriResource;
use App\Models\AnggotaKelas;
use App\Models\Kelas;
use App\Models\Santri;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Support\SpreadsheetCellHelper;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListSantris extends ListRecords
{
    protected static string $resource = SantriResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('unduh_template')
                ->label('Template Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(function (): StreamedResponse {
                    return response()->streamDownload(function (): void {
                        $tmpPath = tempnam(sys_get_temp_dir(), 'tpl_') . '.xlsx';
                        $writer = new XlsxWriter();
                        $writer->openToFile($tmpPath);
                        $writer->addRow(SpreadsheetCellHelper::toSafeRow(['no_induk', 'nama', 'jenis_kelamin', 'tanggal_lahir']));
                        $writer->addRow(SpreadsheetCellHelper::toSafeRow(['2026001', 'Ahmad Fauzi', 'L', '2012-05-14']));
                        $writer->addRow(SpreadsheetCellHelper::toSafeRow(['2026002', 'Siti Aminah', 'P', '2013-02-20']));
                        $writer->close();

                        readfile($tmpPath);
                        @unlink($tmpPath);
                    }, 'template-impor-santri.xlsx', [
                        'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    ]);
                }),
            Action::make('impor')
                ->label('Impor Excel/CSV')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('info')
                ->form([
                    Select::make('kelas_id')
                        ->label('Masukkan ke Kelas (Opsional)')
                        ->options(fn () => Kelas::with('tahunAjaran')
                            ->orderByDesc('tahun_ajaran_id')
                            ->orderBy('nama')
                            ->get()
                            ->mapWithKeys(fn ($k) => [$k->id => "{$k->tahunAjaran->nama} · {$k->nama}"]))
                        ->searchable()
                        ->preload()
                        ->helperText('Jika dipilih, santri baru otomatis dimasukkan ke kelas tersebut.'),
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
                    $targetKelas = ! empty($data['kelas_id']) ? Kelas::find((int) $data['kelas_id']) : null;

                    $reader = $ext === 'xlsx' ? new XlsxReader() : new CsvReader();
                    $reader->open($path);

                    $imported = 0;
                    $skipped = 0;
                    $skippedOtherClass = 0;
                    $rowIndex = 0;

                    DB::transaction(function () use ($reader, $targetKelas, &$imported, &$skipped, &$skippedOtherClass, &$rowIndex): void {
                        foreach ($reader->getSheetIterator() as $sheet) {
                            foreach ($sheet->getRowIterator() as $row) {
                                $rowIndex++;
                                if ($rowIndex === 1) {
                                    continue;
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

                                $santri = Santri::where('no_induk', $noInduk)->first();
                                if (! $santri) {
                                    $santri = Santri::create([
                                        'no_induk' => $noInduk,
                                        'nama' => $nama,
                                        'jenis_kelamin' => $jk,
                                        'tanggal_lahir' => $tglValue,
                                        'status' => StatusSantri::Aktif,
                                    ]);
                                }

                                if ($targetKelas) {
                                    $existingInTa = AnggotaKelas::where('santri_id', $santri->id)
                                        ->whereHas('kelas', fn ($q) => $q->where('tahun_ajaran_id', $targetKelas->tahun_ajaran_id))
                                        ->first();

                                    if ($existingInTa) {
                                        if ($existingInTa->kelas_id !== $targetKelas->id) {
                                            $skippedOtherClass++;
                                            continue;
                                        }
                                    } else {
                                        AnggotaKelas::create([
                                            'kelas_id' => $targetKelas->id,
                                            'santri_id' => $santri->id,
                                        ]);
                                    }
                                }

                                $imported++;
                            }
                            break;
                        }
                    });

                    $reader->close();
                    Storage::disk('local')->delete($data['file']);

                    $msg = "Impor selesai: {$imported} santri diproses, {$skipped} baris dilewati.";
                    if ($skippedOtherClass > 0) {
                        $msg .= " {$skippedOtherClass} santri sudah di kelas lain dan tidak dipindahkan.";
                    }

                    Notification::make()
                        ->title($msg)
                        ->success()
                        ->send();
                }),
            CreateAction::make()->label('Tambah Santri'),
        ];
    }
}
