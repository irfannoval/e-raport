<x-filament-panels::page>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-white dark:bg-gray-900 p-6 rounded-xl border border-gray-200 dark:border-gray-700 space-y-4">
            <h3 class="text-lg font-semibold">Cadangkan Data (Backup)</h3>
            <p class="text-sm text-gray-600 dark:text-gray-400">
                Unduh seluruh data aplikasi E-Rapor (akun, santri, ustadz, kelas, nilai, tahfidz, syahadah, dan pengaturan) dalam format JSON.
            </p>
            <x-filament::button wire:click="downloadBackup" icon="heroicon-o-arrow-down-tray">
                Unduh File Cadangan
            </x-filament::button>
        </div>

        <form wire:submit="restoreBackup" class="bg-white dark:bg-gray-900 p-6 rounded-xl border border-gray-200 dark:border-gray-700 space-y-4">
            <h3 class="text-lg font-semibold text-danger-600">Pulihkan Data (Restore)</h3>
            <p class="text-sm text-gray-600 dark:text-gray-400">
                PERINGATAN: Pemulihan akan mengganti seluruh data saat ini dengan isi file cadangan yang diunggah.
            </p>
            <input type="file" wire:model="backupFile" accept=".json,.txt" class="block w-full text-sm" required />
            <x-filament::button type="submit" color="danger" wire:confirm="Yakin ingin mengganti seluruh data dengan file cadangan ini?" icon="heroicon-o-arrow-up-tray">
                Pulihkan dari File
            </x-filament::button>
        </form>
    </div>
</x-filament-panels::page>
