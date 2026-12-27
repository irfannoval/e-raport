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
        $json = app(BackupService::class)->exportJson();
        $filename = 'backup-erapor-' . now()->format('Ymd-His') . '.json';

        return response()->streamDownload(function () use ($json): void {
            echo $json;
        }, $filename, ['Content-Type' => 'application/json']);
    }

    public function restoreBackup(): void
    {
        $this->validate([
            'backupFile' => 'required|file|mimes:json,txt|max:20480',
        ]);

        try {
            $contents = file_get_contents($this->backupFile->getRealPath());
            $counts = app(BackupService::class)->restoreFromJson((string) $contents);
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
