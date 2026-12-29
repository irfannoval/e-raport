<?php

namespace App\Services;

use App\Enums\StatusRapor;
use App\Models\AnggotaKelas;
use App\Models\Kelas;
use App\Models\LogBukaKunci;
use App\Models\Periode;
use App\Models\Rapor;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class FinalisasiRaporService
{
    public function __construct(
        protected RaporCalculatorService $calculator,
    ) {}

    /**
     * @return array{ok: bool, message: string, kekurangan: array<string, array<int, string>>}
     */
    public function finalisasiKelas(Kelas $kelas, Periode $periode): array
    {
        if ($periode->tahun_ajaran_id !== $kelas->tahun_ajaran_id) {
            return [
                'ok' => false,
                'message' => 'Periode tidak sesuai dengan tahun ajaran kelas yang dipilih.',
                'kekurangan' => [],
            ];
        }

        $anggotaList = AnggotaKelas::with('santri')
            ->where('kelas_id', $kelas->id)
            ->get();

        if ($anggotaList->isEmpty()) {
            return [
                'ok' => false,
                'message' => 'Kelas belum memiliki anggota santri.',
                'kekurangan' => [],
            ];
        }

        $kekurangan = [];
        $raporIds = [];

        foreach ($anggotaList as $anggota) {
            $rapor = Rapor::firstOrCreate(
                ['anggota_kelas_id' => $anggota->id, 'periode_id' => $periode->id],
                ['status' => StatusRapor::Draf],
            );

            $cek = $this->calculator->hitungKelengkapan($rapor);
            if (! empty($cek['kosong'])) {
                $kekurangan[$anggota->santri->nama] = $cek['kosong'];
            }

            $raporIds[] = $rapor->id;
        }

        if (! empty($kekurangan)) {
            return [
                'ok' => false,
                'message' => 'Finalisasi dibatalkan karena masih ada nilai yang belum lengkap.',
                'kekurangan' => $kekurangan,
            ];
        }

        DB::transaction(function () use ($raporIds): void {
            Rapor::whereIn('id', $raporIds)->update([
                'status' => StatusRapor::Final,
                'difinalisasi_pada' => now(),
            ]);
        });

        return [
            'ok' => true,
            'message' => 'Seluruh rapor kelas berhasil difinalisasi dan dikunci.',
            'kekurangan' => [],
        ];
    }

    public function bukaKunciRapor(Rapor $rapor, User $admin, string $alasan): void
    {
        $alasan = trim($alasan);
        if ($alasan === '') {
            throw new RuntimeException('Alasan buka kunci wajib diisi.');
        }

        DB::transaction(function () use ($rapor, $admin, $alasan): void {
            $rapor->update([
                'status' => StatusRapor::Draf,
                'difinalisasi_pada' => null,
            ]);

            LogBukaKunci::create([
                'rapor_id' => $rapor->id,
                'user_id' => $admin->id,
                'alasan' => $alasan,
                'created_at' => now(),
            ]);
        });
    }

    public function bukaKunciKelas(Kelas $kelas, Periode $periode, User $admin, string $alasan): int
    {
        $alasan = trim($alasan);
        if ($alasan === '') {
            throw new RuntimeException('Alasan buka kunci wajib diisi.');
        }

        $raporList = Rapor::where('periode_id', $periode->id)
            ->where('status', StatusRapor::Final)
            ->whereHas('anggotaKelas', fn ($q) => $q->where('kelas_id', $kelas->id))
            ->get();

        DB::transaction(function () use ($raporList, $admin, $alasan): void {
            foreach ($raporList as $rapor) {
                $this->bukaKunciRapor($rapor, $admin, $alasan);
            }
        });

        return $raporList->count();
    }
}
