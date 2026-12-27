<x-filament-panels::page>
    <div class="space-y-6">
        <form wire:submit="terbitkan" class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-700 grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">Santri</label>
                <select wire:model="santriId" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800">
                    <option value="">-- Pilih Santri --</option>
                    @foreach($this->santriList as $santri)
                        <option value="{{ $santri->id }}">{{ $santri->no_induk }} · {{ $santri->nama }} ({{ $santri->status->label() }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Nomor Syahadah</label>
                <input type="text" wire:model="nomor" placeholder="SYH/2026/001" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800" required />
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Tanggal Lulus</label>
                <input type="date" wire:model="tanggalLulus" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800" required />
            </div>
            <div class="md:col-span-3">
                <x-filament::button type="submit" icon="heroicon-o-check-badge">
                    Tetapkan Lulus & Terbitkan Syahadah
                </x-filament::button>
            </div>
        </form>

        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-700 overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-800 text-left">
                    <tr>
                        <th class="px-4 py-3">Nomor Syahadah</th>
                        <th class="px-4 py-3">Santri</th>
                        <th class="px-4 py-3">Tanggal Lulus</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse($this->syahadahList as $item)
                        <tr>
                            <td class="px-4 py-2 font-mono">{{ $item->nomor }}</td>
                            <td class="px-4 py-2 font-medium">{{ $item->santri->nama }}</td>
                            <td class="px-4 py-2">{{ $item->tanggal_lulus->format('d M Y') }}</td>
                            <td class="px-4 py-2">
                                <a href="{{ route('pdf.syahadah', $item) }}" target="_blank" class="text-primary-600 hover:underline font-medium">
                                    Cetak PDF
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-6 text-center text-gray-500">Belum ada syahadah diterbitkan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
