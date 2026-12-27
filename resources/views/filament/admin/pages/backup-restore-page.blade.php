<x-filament-panels::page>
    <div class="er-grid-2">
        <div class="er-card er-stack">
            <div class="er-card-header" style="margin-bottom: 0;">
                <div>
                    <h3 class="er-card-title">Cadangkan Data (Backup)</h3>
                    <p class="er-card-subtitle">Ekspor seluruh data aplikasi ke file JSON</p>
                </div>
                <span class="er-badge er-badge-success">Aman</span>
            </div>
            <p class="er-text-muted" style="line-height: 1.6; margin: 0;">
                Unduh salinan lengkap seluruh tabel (akun, santri, ustadz, kelas, pengajar mapel, nilai, tahfidz, syahadah, dan pengaturan lembaga) dalam satu file JSON.
            </p>
            <div>
                <x-filament::button wire:click="downloadBackup" icon="heroicon-o-arrow-down-tray">
                    Unduh File Cadangan
                </x-filament::button>
            </div>
        </div>

        <form wire:submit="restoreBackup" class="er-card er-stack">
            <div class="er-card-header" style="margin-bottom: 0;">
                <div>
                    <h3 class="er-card-title er-text-danger">Pulihkan Data (Restore)</h3>
                    <p class="er-card-subtitle">Ganti data saat ini dari file cadangan JSON</p>
                </div>
                <span class="er-badge er-badge-warning">Hati-hati</span>
            </div>
            <p class="er-text-muted" style="line-height: 1.6; margin: 0;">
                <strong>Peringatan:</strong> Pemulihan akan mengosongkan dan mengganti seluruh data saat ini dengan isi file cadangan yang diunggah.
            </p>
            <div class="er-field">
                <label for="backupFile">Pilih File Cadangan (.json)</label>
                <input id="backupFile" type="file" wire:model="backupFile" accept=".json,.txt" class="er-file-input" required />
            </div>
            <div>
                <x-filament::button type="submit" color="danger" wire:confirm="Yakin ingin mengganti seluruh data dengan file cadangan ini?" icon="heroicon-o-arrow-up-tray">
                    Pulihkan dari File
                </x-filament::button>
            </div>
        </form>
    </div>
</x-filament-panels::page>
