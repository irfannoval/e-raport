<x-filament-panels::page>
    <div class="er-table-wrap">
        <table class="er-table">
            <thead>
                <tr>
                    <th>Santri</th>
                    <th>Kelas</th>
                    <th>Tahun Ajaran / Periode</th>
                    <th>Difinalisasi</th>
                    <th style="width: 11rem;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($this->raporList as $rapor)
                    <tr>
                        <td><strong>{{ $rapor->anggotaKelas->santri->nama }}</strong></td>
                        <td>{{ $rapor->anggotaKelas->kelas->nama }}</td>
                        <td>{{ $rapor->periode->tahunAjaran->nama }} · {{ $rapor->periode->nama }}</td>
                        <td class="er-text-muted">{{ $rapor->difinalisasi_pada?->format('d M Y') ?? '-' }}</td>
                        <td>
                            <a href="{{ route('pdf.rapor.anggota', $rapor->anggotaKelas) }}" target="_blank" class="er-btn-link er-btn-link-primary">
                                Lihat / Unduh PDF
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 2.5rem;" class="er-text-muted">
                            Belum ada rapor yang sudah Final untuk anak Anda.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
