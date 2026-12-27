<x-filament-panels::page>
    <div class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-700">
            <div>
                <label class="block text-sm font-medium mb-1">Kelas Asal</label>
                <select wire:model.live="kelasAsalId" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800">
                    <option value="">-- Pilih Kelas Asal --</option>
                    @foreach($this->kelasList as $kelas)
                        <option value="{{ $kelas->id }}">{{ $kelas->tahunAjaran->nama }} · {{ $kelas->nama }} (Tingkat {{ $kelas->tingkat }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Kelas Tujuan (Default untuk Naik/Tinggal)</label>
                <select wire:model="kelasTujuanId" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800">
                    <option value="">-- Pilih Kelas Tujuan --</option>
                    @foreach($this->kelasList as $kelas)
                        <option value="{{ $kelas->id }}">{{ $kelas->tahunAjaran->nama }} · {{ $kelas->nama }} (Tingkat {{ $kelas->tingkat }})</option>
                    @endforeach
                </select>
            </div>
        </div>

        @if(count($rows) > 0)
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-700 overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-800 text-left">
                        <tr>
                            <th class="px-4 py-3">No. Induk</th>
                            <th class="px-4 py-3">Nama Santri</th>
                            <th class="px-4 py-3">Keputusan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach($rows as $i => $row)
                            <tr>
                                <td class="px-4 py-2">{{ $row['no_induk'] }}</td>
                                <td class="px-4 py-2 font-medium">{{ $row['nama'] }}</td>
                                <td class="px-4 py-2">
                                    <select wire:model="rows.{{ $i }}.keputusan" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                                        <option value="naik">Naik Kelas</option>
                                        <option value="tinggal">Tinggal Kelas</option>
                                        <option value="lulus">Lulus</option>
                                        <option value="keluar">Keluar</option>
                                    </select>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div>
                <x-filament::button wire:click="proses" wire:confirm="Proses keputusan kenaikan kelas untuk seluruh santri ini?" icon="heroicon-o-check-circle">
                    Proses Kenaikan Kelas
                </x-filament::button>
            </div>
        @endif
    </div>
</x-filament-panels::page>
