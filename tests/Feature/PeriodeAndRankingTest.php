<?php

namespace Tests\Feature;

use App\Enums\JenisIsian;
use App\Enums\JenisKelamin;
use App\Enums\StatusRapor;
use App\Enums\StatusSantri;
use App\Enums\UserRole;
use App\Filament\Ustadz\Pages\InputNilaiKelasPage;
use App\Filament\Ustadz\Pages\InputNilaiMapelPage;
use App\Models\AnggotaKelas;
use App\Models\Kelas;
use App\Models\KelompokNilai;
use App\Models\Komponen;
use App\Models\Nilai;
use App\Models\PengajarMapel;
use App\Models\Periode;
use App\Models\ProfilLembaga;
use App\Models\Rapor;
use App\Models\Santri;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\Ustadz;
use App\Services\FinalisasiRaporService;
use App\Services\RaporCalculatorService;
use App\Services\RaporPdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class PeriodeAndRankingTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        ProfilLembaga::create(['nama' => 'Ponpes Test', 'pimpinan' => 'KH. Test']);

        $ta1 = TahunAjaran::create(['nama' => '2026/2027']);
        $ta2 = TahunAjaran::create(['nama' => '2027/2028']);

        $p1Ta1 = Periode::create(['tahun_ajaran_id' => $ta1->id, 'nama' => 'Semester 1', 'tanggal_mulai' => '2026-07-01', 'is_aktif' => true]);
        $p2Ta1 = Periode::create(['tahun_ajaran_id' => $ta1->id, 'nama' => 'Semester 2', 'tanggal_mulai' => '2027-01-01', 'is_aktif' => false]);
        $p1Ta2 = Periode::create(['tahun_ajaran_id' => $ta2->id, 'nama' => 'Semester 1', 'tanggal_mulai' => '2027-07-01', 'is_aktif' => false]);

        $kelompok = KelompokNilai::create(['nama' => 'Mapel', 'jenis_isian' => JenisIsian::Angka, 'urutan' => 1]);
        $mapel = Komponen::create(['kelompok_nilai_id' => $kelompok->id, 'nama' => 'Tauhid', 'nama_arab' => 'التوحيد', 'urutan' => 1, 'is_aktif' => true]);

        $user = User::create([
            'name' => 'Ustadz Multi',
            'username' => 'ust_multi',
            'password' => Hash::make('password123'),
            'role' => UserRole::Ustadz,
            'is_active' => true,
        ]);
        $ustadz = Ustadz::create(['user_id' => $user->id, 'nama' => 'Ustadz Multi', 'jabatan' => 'Wali Kelas & Pengajar']);

        $kelasTa1 = Kelas::create(['tahun_ajaran_id' => $ta1->id, 'wali_kelas_id' => $ustadz->id, 'nama' => '1 MDW', 'tingkat' => '1 MDW']);
        $kelasTa2 = Kelas::create(['tahun_ajaran_id' => $ta2->id, 'wali_kelas_id' => $ustadz->id, 'nama' => '2 MDW', 'tingkat' => '2 MDW']);

        $assignTa1 = PengajarMapel::create(['ustadz_id' => $ustadz->id, 'kelas_id' => $kelasTa1->id, 'komponen_id' => $mapel->id]);
        $assignTa2 = PengajarMapel::create(['ustadz_id' => $ustadz->id, 'kelas_id' => $kelasTa2->id, 'komponen_id' => $mapel->id]);

        $s1 = Santri::create(['no_induk' => 'S001', 'nama' => 'Santri Satu', 'jenis_kelamin' => JenisKelamin::LakiLaki, 'status' => StatusSantri::Aktif]);
        $s2 = Santri::create(['no_induk' => 'S002', 'nama' => 'Santri Dua', 'jenis_kelamin' => JenisKelamin::LakiLaki, 'status' => StatusSantri::Aktif]);
        $s3 = Santri::create(['no_induk' => 'S003', 'nama' => 'Santri Tiga', 'jenis_kelamin' => JenisKelamin::LakiLaki, 'status' => StatusSantri::Aktif]);

        $ak1 = AnggotaKelas::create(['kelas_id' => $kelasTa1->id, 'santri_id' => $s1->id]);
        $ak2 = AnggotaKelas::create(['kelas_id' => $kelasTa1->id, 'santri_id' => $s2->id]);
        $ak3 = AnggotaKelas::create(['kelas_id' => $kelasTa1->id, 'santri_id' => $s3->id]);
        $akTa2 = AnggotaKelas::create(['kelas_id' => $kelasTa2->id, 'santri_id' => $s1->id]);

        return compact('ta1', 'ta2', 'p1Ta1', 'p2Ta1', 'p1Ta2', 'mapel', 'user', 'ustadz', 'kelasTa1', 'kelasTa2', 'assignTa1', 'assignTa2', 'ak1', 'ak2', 'ak3', 'akTa2');
    }

    public function test_input_nilai_kelas_scopes_periode_syncs_on_switch_and_rejects_mismatch(): void
    {
        $f = $this->fixture();
        $this->actingAs($f['user']);

        $component = Livewire::test(InputNilaiKelasPage::class)
            ->set('kelasId', $f['kelasTa1']->id);

        $periodeIdsTa1 = $component->instance()->periodeList->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$f['p1Ta1']->id, $f['p2Ta1']->id], $periodeIdsTa1);
        $this->assertContains($component->get('periodeId'), $periodeIdsTa1);

        // Switching to kelasTa2 automatically updates periodeId to TA2
        $component->set('kelasId', $f['kelasTa2']->id);
        $this->assertSame([$f['p1Ta2']->id], $component->instance()->periodeList->pluck('id')->all());
        $this->assertSame($f['p1Ta2']->id, $component->get('periodeId'));

        // Server rejects saving or finalizing kelasTa1 with a periode from TA2
        Livewire::test(InputNilaiKelasPage::class)
            ->set('kelasId', $f['kelasTa1']->id)
            ->set('anggotaId', $f['ak1']->id)
            ->set('periodeId', $f['p1Ta2']->id)
            ->set('nilaiInputs.' . $f['mapel']->id . '.nilai_harian', 9)
            ->set('nilaiInputs.' . $f['mapel']->id . '.nilai_ujian', 9)
            ->call('save')
            ->call('finalisasiKelas');

        $this->assertDatabaseMissing('rapor', [
            'anggota_kelas_id' => $f['ak1']->id,
            'periode_id' => $f['p1Ta2']->id,
        ]);

        // Service-level guard also rejects mismatched periode
        $result = app(FinalisasiRaporService::class)->finalisasiKelas($f['kelasTa1'], $f['p1Ta2']);
        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('tahun ajaran', $result['message']);
    }

    public function test_input_nilai_mapel_scopes_periode_syncs_on_switch_and_rejects_mismatch(): void
    {
        $f = $this->fixture();
        $this->actingAs($f['user']);

        $component = Livewire::test(InputNilaiMapelPage::class)
            ->set('assignmentId', $f['assignTa1']->id);

        $periodeIdsTa1 = $component->instance()->periodeList->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$f['p1Ta1']->id, $f['p2Ta1']->id], $periodeIdsTa1);

        // Switching assignment to TA2 switches periodeId to TA2
        $component->set('assignmentId', $f['assignTa2']->id);
        $this->assertSame([$f['p1Ta2']->id], $component->instance()->periodeList->pluck('id')->all());
        $this->assertSame($f['p1Ta2']->id, $component->get('periodeId'));

        // Server rejects saving assignTa1 with TA2 periode
        Livewire::test(InputNilaiMapelPage::class)
            ->set('assignmentId', $f['assignTa1']->id)
            ->set('periodeId', $f['p1Ta2']->id)
            ->set('rows', [
                ['anggota_id' => $f['ak1']->id, 'no_induk' => 'S001', 'nama' => 'Santri Satu', 'nilai_harian' => 8, 'nilai_ujian' => 9, 'huruf' => '', 'is_final' => false],
            ])
            ->call('save');

        $this->assertDatabaseMissing('rapor', [
            'anggota_kelas_id' => $f['ak1']->id,
            'periode_id' => $f['p1Ta2']->id,
        ]);
    }

    public function test_pdf_kelas_computes_ranking_once_per_period_with_identical_results(): void
    {
        $f = $this->fixture();

        $r1 = Rapor::create(['anggota_kelas_id' => $f['ak1']->id, 'periode_id' => $f['p1Ta1']->id, 'status' => StatusRapor::Final, 'difinalisasi_pada' => now()]);
        $r2 = Rapor::create(['anggota_kelas_id' => $f['ak2']->id, 'periode_id' => $f['p1Ta1']->id, 'status' => StatusRapor::Final, 'difinalisasi_pada' => now()]);
        $r3 = Rapor::create(['anggota_kelas_id' => $f['ak3']->id, 'periode_id' => $f['p1Ta1']->id, 'status' => StatusRapor::Final, 'difinalisasi_pada' => now()]);

        // Tie between r1 & r2 (both 9.0), r3 is 7.0 -> ranks must be 1, 1, 3
        Nilai::create(['rapor_id' => $r1->id, 'komponen_id' => $f['mapel']->id, 'nilai_harian' => 9, 'nilai_ujian' => 9]);
        Nilai::create(['rapor_id' => $r2->id, 'komponen_id' => $f['mapel']->id, 'nilai_harian' => 9, 'nilai_ujian' => 9]);
        Nilai::create(['rapor_id' => $r3->id, 'komponen_id' => $f['mapel']->id, 'nilai_harian' => 7, 'nilai_ujian' => 7]);

        $realCalc = app(RaporCalculatorService::class);
        $table = $realCalc->hitungSemuaPeringkatKelas($f['kelasTa1']->id, $f['p1Ta1']->id);

        $this->assertSame(3, $table['total_santri']);
        $this->assertSame(1, $table['ranks'][$r1->id]);
        $this->assertSame(1, $table['ranks'][$r2->id]);
        $this->assertSame(3, $table['ranks'][$r3->id]);

        // Must match individual hitungPeringkatKelas results identically
        $this->assertSame(['peringkat' => 1, 'total_santri' => 3], $realCalc->hitungPeringkatKelas($r1));
        $this->assertSame(['peringkat' => 1, 'total_santri' => 3], $realCalc->hitungPeringkatKelas($r2));
        $this->assertSame(['peringkat' => 3, 'total_santri' => 3], $realCalc->hitungPeringkatKelas($r3));

        // Ensure renderPdfForKelas calls hitungSemuaPeringkatKelas only once per period (2 periods total), never per student (3 students)
        $calls = 0;
        $countingCalc = new class($calls) extends RaporCalculatorService
        {
            public function __construct(public int &$calls) {}

            public function hitungSemuaPeringkatKelas(int $kelasId, int $periodeId): array
            {
                $this->calls++;

                return parent::hitungSemuaPeringkatKelas($kelasId, $periodeId);
            }
        };

        $pdfService = new RaporPdfService($countingCalc);
        $pdf = $pdfService->renderPdfForKelas($f['kelasTa1']);

        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertSame(2, $calls, 'Expected ranking computation once per period (2), not per student (3 x 2 = 6).');
    }
}
