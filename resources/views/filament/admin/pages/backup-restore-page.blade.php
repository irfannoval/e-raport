<x-filament-panels::page>
    <div class="er-grid-2">
        <div class="er-card er-stack">
            <div class="er-card-header" style="margin-bottom: 0;">
                <div>
                    <h3 class="er-card-title">Cadangkan Data (Backup)</h3>
                    <p class="er-card-subtitle">Ekspor seluruh data aplikasi ke file Excel (.xlsx)</p>
                </div>
                <span class="er-badge er-badge-success">Excel</span>
            </div>
            <p class="er-text-muted" style="line-height: 1.6; margin: 0;">
                Unduh salinan lengkap seluruh data (akun, santri, ustadz, kelas, pengajar mapel, nilai, tahfidz, syahadah, dan pengaturan lembaga) dalam satu file <strong>Excel (.xlsx)</strong> — setiap tabel tersimpan di sheet terpisah sehingga bisa langsung dibuka di Microsoft Excel.
            </p>
            <div>
                <x-filament::button wire:click="downloadBackup" icon="heroicon-o-arrow-down-tray">
                    Unduh Cadangan Excel (.xlsx)
                </x-filament::button>
            </div>
        </div>

        <form wire:submit="restoreBackup" class="er-card er-stack">
            <div class="er-card-header" style="margin-bottom: 0;">
                <div>
                    <h3 class="er-card-title er-text-danger">Pulihkan Data (Restore)</h3>
                    <p class="er-card-subtitle">Ganti data saat ini dari file cadangan Excel (.xlsx)</p>
                </div>
                <span class="er-badge er-badge-warning">Hati-hati</span>
            </div>
            <p class="er-text-muted" style="line-height: 1.6; margin: 0;">
                <strong>Peringatan:</strong> Pemulihan akan mengosongkan dan mengganti seluruh data saat ini dengan isi file cadangan Excel yang diunggah. Format sheet dan kolom akan divalidasi terlebih dahulu sebelum data lama dihapus.
            </p>
            <div class="er-field">
                <label for="backupFile">Pilih File Cadangan (.xlsx)</label>
                <input id="backupFile" type="file" wire:model="backupFile" accept=".xlsx" class="er-file-input" required />
            </div>
            <div>
                <x-filament::button type="submit" color="danger" wire:confirm="Yakin ingin mengganti seluruh data dengan file cadangan Excel ini?" icon="heroicon-o-arrow-up-tray">
                    Pulihkan dari Excel
                </x-filament::button>
            </div>
        </form>
    </div>
</x-filament-panels::page>
