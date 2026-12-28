<?php

namespace App\Filament\Admin\Pages;

use App\Services\BackupService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;
use UnitEnum;

class BackupRestorePage extends Page
{
    use WithFileUploads;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCircleStack;

    protected static ?string $navigationLabel = 'Cadangkan & Pulihkan';

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $title = 'Cadangkan & Pulihkan Data';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.admin.pages.backup-restore-page';

    public $backupFile = null;

    public function downloadBackup(): StreamedResponse
    {
        $filename = 'backup-erapor-' . now()->format('Ymd-His') . '.xlsx';

        return response()->streamDownload(function (): void {
            $tmpPath = tempnam(sys_get_temp_dir(), 'bak_') . '.xlsx';
            app(BackupService::class)->exportExcel($tmpPath);
            readfile($tmpPath);
            @unlink($tmpPath);
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function restoreBackup(): void
    {
        $this->validate([
            'backupFile' => 'required|file|mimes:xlsx|max:20480',
        ]);

        try {
            $counts = app(BackupService::class)->restoreFromExcel($this->backupFile->getRealPath());
            $totalRows = array_sum($counts);

            Notification::make()
                ->title("Pemulihan berhasil ({$totalRows} baris data dari " . count($counts) . ' tabel).')
                ->success()
                ->send();

            $this->backupFile = null;
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal memulihkan data: ' . $e->getMessage())
                ->danger()
                ->send();
        }
    }
}
