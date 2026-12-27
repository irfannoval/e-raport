<x-filament-panels::page>
    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-700 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-800 text-left">
                <tr>
                    <th class="px-4 py-3">Santri</th>
                    <th class="px-4 py-3">Kelas</th>
                    <th class="px-4 py-3">Tahun Ajaran / Periode</th>
                    <th class="px-4 py-3">Difinalisasi</th>
                    <th class="px-4 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @forelse($this->raporList as $rapor)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $rapor->anggotaKelas->santri->nama }}</td>
                        <td class="px-4 py-3">{{ $rapor->anggotaKelas->kelas->nama }}</td>
                        <td class="px-4 py-3">{{ $rapor->periode->tahunAjaran->nama }} · {{ $rapor->periode->nama }}</td>
                        <td class="px-4 py-3">{{ $rapor->difinalisasi_pada?->format('d M Y') ?? '-' }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('pdf.rapor.anggota', $rapor->anggotaKelas) }}" target="_blank" class="inline-flex items-center px-3 py-1.5 rounded-lg bg-primary-600 text-white text-xs font-medium hover:bg-primary-700">
                                Lihat / Unduh PDF
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                            Belum ada rapor yang sudah Final untuk anak Anda.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
