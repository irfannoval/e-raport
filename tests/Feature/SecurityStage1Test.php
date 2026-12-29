<?php

namespace Tests\Feature;

use App\Enums\JenisIsian;
use App\Enums\JenisKelamin;
use App\Enums\KeputusanKenaikan;
use App\Enums\StatusRapor;
use App\Enums\StatusSantri;
use App\Enums\UserRole;
use App\Filament\Ustadz\Pages\InputNilaiKelasPage;
use App\Filament\Ustadz\Pages\InputNilaiMapelPage;
use App\Filament\Ustadz\Pages\KenaikanKelasUstadzPage;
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
use App\Models\WaliSantri;
use App\Services\BackupService;
use App\Services\RaporPdfService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class SecurityStage1Test extends TestCase
{
    use RefreshDatabase;

    private function seedAcademicFixture(): array
    {
        ProfilLembaga::create(['nama' => 'Ponpes Test', 'pimpinan' => 'KH. Test']);

        $ta = TahunAjaran::create(['nama' => '2026/2027']);
        $p1 = Periode::create(['tahun_ajaran_id' => $ta->id, 'nama' => 'Semester 1', 'is_aktif' => true]);
        $p2 = Periode::create(['tahun_ajaran_id' => $ta->id, 'nama' => 'Semester 2', 'is_aktif' => false]);

        $kelompok = KelompokNilai::create(['nama' => 'Mapel', 'jenis_isian' => JenisIsian::Angka, 'urutan' => 1]);
        $mapel = Komponen::create(['kelompok_nilai_id' => $kelompok->id, 'nama' => 'Tauhid', 'nama_arab' => 'التوحيد', 'urutan' => 1, 'is_aktif' => true]);

        $userAdmin = User::create(['name' => 'Admin Test', 'username' => 'admin_test', 'password' => Hash::make('secret123'), 'role' => UserRole::Admin, 'is_active' => true]);

        $userWaliA = User::create(['name' => 'Wali Kelas A', 'username' => 'walia', 'password' => Hash::make('secret'), 'role' => UserRole::Ustadz, 'is_active' => true]);
        $ustadzA = Ustadz::create(['user_id' => $userWaliA->id, 'nama' => 'Ustadz A', 'jabatan' => 'Wali Kelas']);

        $userWaliB = User::create(['name' => 'Wali Kelas B', 'username' => 'walib', 'password' => Hash::make('secret'), 'role' => UserRole::Ustadz, 'is_active' => true]);
        $ustadzB = Ustadz::create(['user_id' => $userWaliB->id, 'nama' => 'Ustadz B', 'jabatan' => 'Wali Kelas']);

        $userGuru = User::create(['name' => 'Pengajar', 'username' => 'guru', 'password' => Hash::make('secret'), 'role' => UserRole::Ustadz, 'is_active' => true]);
        $guru = Ustadz::create(['user_id' => $userGuru->id, 'nama' => 'Guru Tauhid', 'jabatan' => 'Pengajar Mapel']);

        $kelasA = Kelas::create(['tahun_ajaran_id' => $ta->id, 'wali_kelas_id' => $ustadzA->id, 'nama' => '1 MDW', 'tingkat' => '1 MDW']);
        $kelasB = Kelas::create(['tahun_ajaran_id' => $ta->id, 'wali_kelas_id' => $ustadzB->id, 'nama' => '2 MDW', 'tingkat' => '2 MDW']);

        $assignment = PengajarMapel::create(['ustadz_id' => $guru->id, 'kelas_id' => $kelasA->id, 'komponen_id' => $mapel->id]);

        $userOrtu = User::create(['name' => 'Ortu', 'username' => 'ortu', 'password' => Hash::make('secret'), 'role' => UserRole::Wali, 'is_active' => true]);
        $ortu = WaliSantri::create(['user_id' => $userOrtu->id, 'nama' => 'Bapak Ortu']);

        $santriA = Santri::create(['wali_santri_id' => $ortu->id, 'no_induk' => 'A001', 'nama' => 'Santri A', 'jenis_kelamin' => JenisKelamin::LakiLaki, 'status' => StatusSantri::Aktif]);
        $santriB = Santri::create(['no_induk' => 'B001', 'nama' => 'Santri B', 'jenis_kelamin' => JenisKelamin::LakiLaki, 'status' => StatusSantri::Aktif]);

        $anggotaA = AnggotaKelas::create(['kelas_id' => $kelasA->id, 'santri_id' => $santriA->id]);
        $anggotaB = AnggotaKelas::create(['kelas_id' => $kelasB->id, 'santri_id' => $santriB->id]);

        return compact('ta', 'p1', 'p2', 'mapel', 'userWaliA', 'ustadzA', 'userWaliB', 'ustadzB', 'userGuru', 'guru', 'kelasA', 'kelasB', 'assignment', 'userOrtu', 'ortu', 'santriA', 'santriB', 'anggotaA', 'anggotaB');
    }

    public function test_input_nilai_kelas_blocks_manipulated_class_and_anggota_ids(): void
    {
        $f = $this->seedAcademicFixture();

        $this->actingAs($f['userWaliA']);

        Livewire::test(InputNilaiKelasPage::class)
            ->set('kelasId', $f['kelasB']->id)
            ->set('anggotaId', $f['anggotaB']->id)
            ->set('periodeId', $f['p1']->id)
            ->set('kehadiran.catatan', 'Injected!')
            ->call('save')
            ->call('finalisasiKelas');

        $this->assertDatabaseMissing('rapor', [
            'anggota_kelas_id' => $f['anggotaB']->id,
            'periode_id' => $f['p1']->id,
        ]);

        // Foreign anggota inside own kelasId
        Livewire::test(InputNilaiKelasPage::class)
            ->set('kelasId', $f['kelasA']->id)
            ->set('anggotaId', $f['anggotaB']->id)
            ->set('periodeId', $f['p1']->id)
            ->set('nilaiInputs.' . $f['mapel']->id . '.nilai_harian', 9)
            ->set('nilaiInputs.' . $f['mapel']->id . '.nilai_ujian', 9)
            ->call('save');

        $this->assertDatabaseMissing('rapor', [
            'anggota_kelas_id' => $f['anggotaB']->id,
            'periode_id' => $f['p1']->id,
        ]);
    }

    public function test_input_nilai_kelas_does_not_trust_client_is_final_flag(): void
    {
        $f = $this->seedAcademicFixture();

        $rapor = Rapor::create([
            'anggota_kelas_id' => $f['anggotaA']->id,
            'periode_id' => $f['p1']->id,
            'status' => StatusRapor::Final,
            'catatan' => 'Asli Final',
            'difinalisasi_pada' => now(),
        ]);

        Nilai::create([
            'rapor_id' => $rapor->id,
            'komponen_id' => $f['mapel']->id,
            'nilai_harian' => 8.0,
            'nilai_ujian' => 8.0,
        ]);

        $this->actingAs($f['userWaliA']);

        Livewire::test(InputNilaiKelasPage::class)
            ->set('kelasId', $f['kelasA']->id)
            ->set('anggotaId', $f['anggotaA']->id)
            ->set('periodeId', $f['p1']->id)
            ->set('isFinal', false)
            ->set('kehadiran.catatan', 'Diubah paksa')
            ->set('nilaiInputs.' . $f['mapel']->id . '.nilai_harian', 10)
            ->set('nilaiInputs.' . $f['mapel']->id . '.nilai_ujian', 10)
            ->call('save');

        $rapor->refresh();
        $this->assertSame('Asli Final', $rapor->catatan);
        $this->assertSame(8.0, (float) $rapor->nilai()->where('komponen_id', $f['mapel']->id)->value('nilai_harian'));
    }

    public function test_input_nilai_mapel_blocks_foreign_anggota_and_final_tampering(): void
    {
        $f = $this->seedAcademicFixture();

        $raporFinal = Rapor::create([
            'anggota_kelas_id' => $f['anggotaA']->id,
            'periode_id' => $f['p1']->id,
            'status' => StatusRapor::Final,
            'difinalisasi_pada' => now(),
        ]);
        Nilai::create([
            'rapor_id' => $raporFinal->id,
            'komponen_id' => $f['mapel']->id,
            'nilai_harian' => 7.0,
            'nilai_ujian' => 7.5,
        ]);

        $this->actingAs($f['userGuru']);

        // Attempt to inject foreign anggotaB into rows
        Livewire::test(InputNilaiMapelPage::class)
            ->set('assignmentId', $f['assignment']->id)
            ->set('periodeId', $f['p1']->id)
            ->set('rows', [
                ['anggota_id' => $f['anggotaB']->id, 'no_induk' => 'B001', 'nama' => 'Santri B', 'nilai_harian' => 9, 'nilai_ujian' => 9, 'huruf' => '', 'is_final' => false],
            ])
            ->call('save');

        $this->assertDatabaseMissing('rapor', [
            'anggota_kelas_id' => $f['anggotaB']->id,
            'periode_id' => $f['p1']->id,
        ]);

        // Attempt to tamper with is_final=false on finalized raporA
        Livewire::test(InputNilaiMapelPage::class)
            ->set('assignmentId', $f['assignment']->id)
            ->set('periodeId', $f['p1']->id)
            ->set('rows', [
                ['anggota_id' => $f['anggotaA']->id, 'no_induk' => 'A001', 'nama' => 'Santri A', 'nilai_harian' => 10, 'nilai_ujian' => 10, 'huruf' => '', 'is_final' => false],
            ])
            ->call('save');

        $this->assertSame(7.0, (float) $raporFinal->nilai()->where('komponen_id', $f['mapel']->id)->value('nilai_harian'));
    }

    public function test_kenaikan_kelas_blocks_foreign_anggota_id_manipulation(): void
    {
        $f = $this->seedAcademicFixture();

        $this->actingAs($f['userWaliA']);

        Livewire::test(KenaikanKelasUstadzPage::class)
            ->set('kelasAsalId', $f['kelasA']->id)
            ->set('rows', [
                ['anggota_id' => $f['anggotaB']->id, 'no_induk' => 'B001', 'nama' => 'Santri B', 'keputusan' => KeputusanKenaikan::Lulus->value, 'kelas_tujuan_id' => null],
            ])
            ->call('proses');

        $this->assertNull($f['anggotaB']->fresh()->keputusan);
        $this->assertSame(StatusSantri::Aktif, $f['santriB']->fresh()->status);
    }

    public function test_wali_santri_only_sees_final_semester_in_pdf_view(): void
    {
        $f = $this->seedAcademicFixture();

        $r1 = Rapor::create([
            'anggota_kelas_id' => $f['anggotaA']->id,
            'periode_id' => $f['p1']->id,
            'status' => StatusRapor::Final,
            'catatan' => 'CATATAN_FINAL_S1',
            'difinalisasi_pada' => now(),
        ]);
        Nilai::create(['rapor_id' => $r1->id, 'komponen_id' => $f['mapel']->id, 'nilai_harian' => 8.5, 'nilai_ujian' => 9.0]);

        $r2 = Rapor::create([
            'anggota_kelas_id' => $f['anggotaA']->id,
            'periode_id' => $f['p2']->id,
            'status' => StatusRapor::Draf,
            'catatan' => 'RAHASIA_DRAF_S2',
        ]);
        Nilai::create(['rapor_id' => $r2->id, 'komponen_id' => $f['mapel']->id, 'nilai_harian' => 3.5, 'nilai_ujian' => 4.0]);

        $pdfService = app(RaporPdfService::class);
        $htmlWali = $pdfService->buildHtmlForAnggota($f['anggotaA'], onlyFinal: true);

        $this->assertStringContainsString('CATATAN_FINAL_S1', $htmlWali);
        $this->assertStringContainsString('8.5', $htmlWali);
        $this->assertStringNotContainsString('RAHASIA_DRAF_S2', $htmlWali);
        $this->assertStringNotContainsString('3.5', $htmlWali);

        // HTTP check for wali santri
        $this->actingAs($f['userOrtu'])
            ->get(route('pdf.rapor.anggota', $f['anggotaA']))
            ->assertOk();

        // Pengajar cannot print rapor
        $this->actingAs($f['userGuru'])
            ->get(route('pdf.rapor.anggota', $f['anggotaA']))
            ->assertForbidden();

        // Wali cannot print another student's rapor
        $this->actingAs($f['userOrtu'])
            ->get(route('pdf.rapor.anggota', $f['anggotaB']))
            ->assertForbidden();
    }

    public function test_backup_service_validates_before_deleting_and_rolls_back_on_failure(): void
    {
        $f = $this->seedAcademicFixture();
        $service = app(BackupService::class);

        $existingCount = Santri::count();
        $this->assertSame(2, $existingCount);

        // Unknown table must throw without deleting data
        try {
            $service->restoreFromJson(json_encode([
                'app' => 'e-rapor-pesantren',
                'tables' => ['tabel_palsu' => []],
            ]));
            $this->fail('Expected RuntimeException for unknown table');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Tabel tidak dikenal', $e->getMessage());
        }
        $this->assertSame(2, Santri::count());

        // Valid export contains pengajar_mapel
        $json = $service->exportJson();
        $decoded = json_decode($json, true);
        $this->assertArrayHasKey('pengajar_mapel', $decoded['tables']);
        $this->assertCount(1, $decoded['tables']['pengajar_mapel']);

        // Unknown column must throw without deleting data
        $badCol = $decoded;
        $badCol['tables']['santri'][0]['kolom_palsu'] = 'x';
        try {
            $service->restoreFromJson(json_encode($badCol));
            $this->fail('Expected RuntimeException for unknown column');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Kolom tidak dikenal', $e->getMessage());
        }
        $this->assertSame(2, Santri::count());

        // Mid-restore DB constraint failure (duplicate unique no_induk) must roll back cleanly
        $broken = $decoded;
        $broken['tables']['santri'][] = $broken['tables']['santri'][0];
        try {
            $service->restoreFromJson(json_encode($broken));
            $this->fail('Expected database exception on duplicate unique key');
        } catch (\Throwable) {
            // Expected
        }
        $this->assertSame(2, Santri::count());
    }

    public function test_backup_service_exports_and_restores_excel_round_trip(): void
    {
        $this->seedAcademicFixture();
        $service = app(BackupService::class);

        $tmpPath = tempnam(sys_get_temp_dir(), 'bak_test_') . '.xlsx';
        try {
            $service->exportExcel($tmpPath);
            $this->assertFileExists($tmpPath);
            $this->assertGreaterThan(1000, filesize($tmpPath));

            // Delete a record via wipe? No, restore directly from exported xlsx and confirm count matches
            Santri::where('no_induk', 'B001')->first()?->deletePermanently();
            $this->assertSame(1, Santri::count());

            $counts = $service->restoreFromExcel($tmpPath);
            $this->assertArrayHasKey('santri', $counts);
            $this->assertSame(2, $counts['santri']);
            $this->assertSame(2, Santri::count());
            $this->assertDatabaseHas('santri', ['no_induk' => 'B001', 'nama' => 'Santri B']);
            $this->assertDatabaseHas('pengajar_mapel', ['id' => 1]);
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_demo_user_seeder_does_not_run_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        (new DemoUserSeeder())->run();
        $this->assertDatabaseMissing('users', ['username' => 'admin']);

        $seeder = new DatabaseSeeder();
        $seeder->setContainer($this->app);
        $seeder->run();
        $this->assertDatabaseMissing('users', ['username' => 'admin']);
    }
}
