<?php

namespace Tests\Feature;

use App\Enums\JenisIsian;
use App\Enums\JenisKelamin;
use App\Enums\StatusSantri;
use App\Enums\UserRole;
use App\Filament\Admin\Resources\KelompokNilaiResource\RelationManagers\KomponenRelationManager;
use App\Filament\Ustadz\Pages\InputNilaiKelasPage;
use App\Models\AnggotaKelas;
use App\Models\CapaianTahfidz;
use App\Models\Kelas;
use App\Models\KelompokNilai;
use App\Models\Komponen;
use App\Models\Nilai;
use App\Models\Periode;
use App\Models\ProfilLembaga;
use App\Models\Rapor;
use App\Models\Santri;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\Ustadz;
use App\Services\FinalisasiRaporService;
use App\Services\RaporPdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class RaporStage3Test extends TestCase
{
    use RefreshDatabase;

    public function test_tingkat_options_and_finalisasi_only_require_matching_tingkat_subjects(): void
    {
        $options = KomponenRelationManager::tingkatOptions();
        $this->assertSame(['1 MDW', '2 MDW', '3 MDW', '1 MDU', '2 MDU', '3 MDU'], array_keys($options));

        $ta = TahunAjaran::create(['nama' => '2026/2027']);
        $p1 = Periode::create(['tahun_ajaran_id' => $ta->id, 'nama' => 'Semester 1', 'is_aktif' => true]);

        $kelompok = KelompokNilai::create(['nama' => 'Mapel', 'jenis_isian' => JenisIsian::Angka, 'urutan' => 1]);
        $mapel1Mdw = Komponen::create(['kelompok_nilai_id' => $kelompok->id, 'nama' => 'Tauhid 1 MDW', 'tingkat' => '1 MDW', 'urutan' => 1, 'is_aktif' => true]);
        $mapel2Mdw = Komponen::create(['kelompok_nilai_id' => $kelompok->id, 'nama' => 'Fiqih 2 MDW', 'tingkat' => '2 MDW', 'urutan' => 2, 'is_aktif' => true]);

        $kelas = Kelas::create(['tahun_ajaran_id' => $ta->id, 'nama' => '1 MDW', 'tingkat' => '1 MDW']);
        $santri = Santri::create(['no_induk' => 'S001', 'nama' => 'Santri 1', 'jenis_kelamin' => JenisKelamin::LakiLaki, 'status' => StatusSantri::Aktif]);
        $anggota = AnggotaKelas::create(['kelas_id' => $kelas->id, 'santri_id' => $santri->id]);

        $rapor = Rapor::create(['anggota_kelas_id' => $anggota->id, 'periode_id' => $p1->id]);
        Nilai::create(['rapor_id' => $rapor->id, 'komponen_id' => $mapel1Mdw->id, 'nilai_harian' => 8, 'nilai_ujian' => 9]);

        // Even though mapel2Mdw has NO nilai, finalisasi for 1 MDW must succeed
        $result = app(FinalisasiRaporService::class)->finalisasiKelas($kelas, $p1);
        $this->assertTrue($result['ok']);
        $this->assertEmpty($result['kekurangan']);
        $this->assertTrue($rapor->fresh()->isFinal());
    }

    public function test_tahfidz_removed_from_input_page_and_pdf_while_tables_preserved(): void
    {
        $this->assertTrue(Schema::hasTable('capaian_tahfidz'));
        $this->assertTrue(Schema::hasTable('ujian_tahfidz'));

        ProfilLembaga::create(['nama' => 'Ponpes Test', 'pimpinan' => 'KH. Test']);
        $ta = TahunAjaran::create(['nama' => '2026/2027']);
        $p1 = Periode::create(['tahun_ajaran_id' => $ta->id, 'nama' => 'Semester 1', 'is_aktif' => true]);
        $kelompok = KelompokNilai::create(['nama' => 'Mapel', 'jenis_isian' => JenisIsian::Angka, 'urutan' => 1]);
        $mapel = Komponen::create(['kelompok_nilai_id' => $kelompok->id, 'nama' => 'Nahwu', 'nama_arab' => 'النحو', 'urutan' => 1, 'is_aktif' => true]);

        $user = User::create(['name' => 'Wali', 'username' => 'wali', 'password' => Hash::make('secret'), 'role' => UserRole::Ustadz, 'is_active' => true]);
        $ustadz = Ustadz::create(['user_id' => $user->id, 'nama' => 'Ustadz Wali', 'jabatan' => 'Wali Kelas']);
        $kelas = Kelas::create(['tahun_ajaran_id' => $ta->id, 'wali_kelas_id' => $ustadz->id, 'nama' => '1 MDW', 'tingkat' => '1 MDW']);
        $santri = Santri::create(['no_induk' => 'S001', 'nama' => 'Santri 1', 'jenis_kelamin' => JenisKelamin::LakiLaki, 'status' => StatusSantri::Aktif]);
        $anggota = AnggotaKelas::create(['kelas_id' => $kelas->id, 'santri_id' => $santri->id]);

        $rapor = Rapor::create(['anggota_kelas_id' => $anggota->id, 'periode_id' => $p1->id]);
        Nilai::create(['rapor_id' => $rapor->id, 'komponen_id' => $mapel->id, 'nilai_harian' => 8, 'nilai_ujian' => 9]);
        CapaianTahfidz::create(['rapor_id' => $rapor->id, 'surat_awal' => 'Al-Fatihah', 'ayat_awal' => 1, 'jumlah_hafalan' => 2.0]);

        $this->actingAs($user);

        Livewire::test(InputNilaiKelasPage::class)
            ->assertDontSee('Capaian Tahfidz')
            ->assertDontSee('tahfidz.juz_awal');

        $html = app(RaporPdfService::class)->buildHtmlForAnggota($anggota);
        $this->assertStringNotContainsString('تحفيظ القرآن', $html);
        $this->assertStringNotContainsString('Al-Fatihah', $html);
    }
}
