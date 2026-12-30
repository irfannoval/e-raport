<?php

namespace Tests\Feature;

use App\Enums\JenisIsian;
use App\Enums\JenisKelamin;
use App\Enums\KeputusanKenaikan;
use App\Enums\StatusRapor;
use App\Enums\StatusSantri;
use App\Enums\UserRole;
use App\Filament\Admin\Pages\KenaikanKelasPage;
use App\Filament\Admin\Resources\KelasResource\RelationManagers\AnggotaKelasRelationManager;
use App\Filament\Admin\Resources\SantriResource;
use App\Filament\Admin\Resources\SantriResource\Pages\CreateSantri;
use App\Filament\Ustadz\Pages\KelolaSantriKelasPage;
use App\Filament\Ustadz\Pages\KenaikanKelasUstadzPage;
use App\Models\AnggotaKelas;
use App\Models\Kelas;
use App\Models\KelompokNilai;
use App\Models\Komponen;
use App\Models\PengajarMapel;
use App\Models\Periode;
use App\Models\Rapor;
use App\Models\Santri;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\Ustadz;
use App\Services\KenaikanKelasService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class AccessControlStage2Test extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $ta = TahunAjaran::create(['nama' => '2026/2027']);
        $taNext = TahunAjaran::create(['nama' => '2027/2028']);
        $p1 = Periode::create(['tahun_ajaran_id' => $ta->id, 'nama' => 'Semester 1', 'tanggal_mulai' => '2026-07-01', 'is_aktif' => true]);
        $p2 = Periode::create(['tahun_ajaran_id' => $ta->id, 'nama' => 'Semester 2', 'tanggal_mulai' => '2027-01-01', 'is_aktif' => false]);

        $kelompok = KelompokNilai::create(['nama' => 'Mapel', 'jenis_isian' => JenisIsian::Angka, 'urutan' => 1]);
        $mapel = Komponen::create(['kelompok_nilai_id' => $kelompok->id, 'nama' => 'Fiqih', 'urutan' => 1, 'is_aktif' => true]);

        $admin = User::create(['name' => 'Admin', 'username' => 'adm', 'password' => Hash::make('secret'), 'role' => UserRole::Admin, 'is_active' => true]);

        $userWaliA = User::create(['name' => 'Wali A', 'username' => 'walia', 'password' => Hash::make('secret'), 'role' => UserRole::Ustadz, 'is_active' => true]);
        $waliA = Ustadz::create(['user_id' => $userWaliA->id, 'nama' => 'Ustadz A', 'jabatan' => 'Wali Kelas']);

        $userWaliB = User::create(['name' => 'Wali B', 'username' => 'walib', 'password' => Hash::make('secret'), 'role' => UserRole::Ustadz, 'is_active' => true]);
        $waliB = Ustadz::create(['user_id' => $userWaliB->id, 'nama' => 'Ustadz B', 'jabatan' => 'Wali Kelas']);

        $userGuru = User::create(['name' => 'Guru', 'username' => 'guru', 'password' => Hash::make('secret'), 'role' => UserRole::Ustadz, 'is_active' => true]);
        $guru = Ustadz::create(['user_id' => $userGuru->id, 'nama' => 'Guru Fiqih', 'jabatan' => 'Pengajar Mapel']);

        $kelasA = Kelas::create(['tahun_ajaran_id' => $ta->id, 'wali_kelas_id' => $waliA->id, 'nama' => '1 MDW', 'tingkat' => '1 MDW']);
        $kelasB = Kelas::create(['tahun_ajaran_id' => $ta->id, 'wali_kelas_id' => $waliB->id, 'nama' => '2 MDW', 'tingkat' => '2 MDW']);
        $kelasNext = Kelas::create(['tahun_ajaran_id' => $taNext->id, 'wali_kelas_id' => $waliB->id, 'nama' => '2 MDW', 'tingkat' => '2 MDW']);

        PengajarMapel::create(['ustadz_id' => $guru->id, 'kelas_id' => $kelasA->id, 'komponen_id' => $mapel->id]);

        $santriA = Santri::create(['no_induk' => 'A001', 'nama' => 'Santri A', 'jenis_kelamin' => JenisKelamin::LakiLaki, 'status' => StatusSantri::Aktif]);
        $santriB = Santri::create(['no_induk' => 'B001', 'nama' => 'Santri B Asli', 'jenis_kelamin' => JenisKelamin::LakiLaki, 'status' => StatusSantri::Aktif]);

        $anggotaA = AnggotaKelas::create(['kelas_id' => $kelasA->id, 'santri_id' => $santriA->id]);
        $anggotaB = AnggotaKelas::create(['kelas_id' => $kelasB->id, 'santri_id' => $santriB->id]);

        return compact('ta', 'taNext', 'p1', 'p2', 'admin', 'userWaliA', 'waliA', 'userWaliB', 'waliB', 'userGuru', 'guru', 'kelasA', 'kelasB', 'kelasNext', 'santriA', 'santriB', 'anggotaA', 'anggotaB');
    }

    public function test_kelola_santri_kelas_only_for_wali_kelas_and_blocks_cross_class_manipulation(): void
    {
        $f = $this->fixture();

        $this->actingAs($f['userGuru']);
        $this->assertFalse(KelolaSantriKelasPage::canAccess());

        $this->actingAs($f['userWaliA']);
        $this->assertTrue(KelolaSantriKelasPage::canAccess());

        // Attempt to add/delete on Kelas B via manipulated kelasId
        Livewire::test(KelolaSantriKelasPage::class)
            ->set('kelasId', $f['kelasB']->id)
            ->set('newSantri', ['no_induk' => 'X999', 'nama' => 'Ilegal', 'jenis_kelamin' => 'L', 'tanggal_lahir' => ''])
            ->call('tambahSantriBaru')
            ->call('hapusDariKelas', $f['anggotaB']->id);

        $this->assertDatabaseMissing('santri', ['no_induk' => 'X999']);
        $this->assertDatabaseHas('anggota_kelas', ['id' => $f['anggotaB']->id, 'kelas_id' => $f['kelasB']->id]);
    }

    public function test_import_excel_does_not_overwrite_or_pull_santri_from_other_class(): void
    {
        $f = $this->fixture();
        $this->actingAs($f['userWaliA']);

        $csv = "no_induk,nama,jenis_kelamin,tanggal_lahir\n"
            . "B001,Nama Ditimpa,L,2012-01-01\n"
            . "NEW01,Santri Baru A,P,2013-02-02\n";

        $file = UploadedFile::fake()->createWithContent('santri.csv', $csv);

        Livewire::test(KelolaSantriKelasPage::class)
            ->set('kelasId', $f['kelasA']->id)
            ->set('importFile', $file)
            ->call('imporExcel');

        // Santri B must NOT be overwritten and must remain in Kelas B
        $this->assertSame('Santri B Asli', $f['santriB']->fresh()->nama);
        $this->assertSame($f['kelasB']->id, $f['anggotaB']->fresh()->kelas_id);

        // New santri must be created and added to Kelas A
        $newSantri = Santri::where('no_induk', 'NEW01')->first();
        $this->assertNotNull($newSantri);
        $this->assertDatabaseHas('anggota_kelas', ['kelas_id' => $f['kelasA']->id, 'santri_id' => $newSantri->id]);
    }

    public function test_import_excel_with_kelas_column_imports_matching_and_skips_other_class(): void
    {
        $f = $this->fixture();
        $this->actingAs($f['userWaliA']);

        $csv = "no_induk,nama,jenis_kelamin,tanggal_lahir,kelas\n"
            . "OK01,Santri Kelas A,L,2012-03-03,1 MDW\n"
            . "NO01,Santri Kelas Lain,P,2012-04-04,2 MDW\n";

        $file = UploadedFile::fake()->createWithContent('santri-kelas.csv', $csv);

        Livewire::test(KelolaSantriKelasPage::class)
            ->set('kelasId', $f['kelasA']->id)
            ->set('importFile', $file)
            ->call('imporExcel');

        $ok = Santri::where('no_induk', 'OK01')->first();
        $this->assertNotNull($ok);
        $this->assertDatabaseHas('anggota_kelas', ['kelas_id' => $f['kelasA']->id, 'santri_id' => $ok->id]);

        // Wali A must NOT import a row whose kelas column specifies another class (2 MDW)
        $this->assertDatabaseMissing('santri', ['no_induk' => 'NO01']);
    }

    public function test_admin_has_full_access_to_santri_anggota_kelas_and_promotion(): void
    {
        $f = $this->fixture();
        $this->actingAs($f['admin']);

        $this->assertTrue(SantriResource::canCreate());
        $this->assertTrue(CreateSantri::canAccess());
        $this->assertTrue(KenaikanKelasPage::canAccess());
        $this->assertTrue(KenaikanKelasPage::shouldRegisterNavigation());

        $this->get('/admin/santris/create')->assertOk();
        $this->get('/admin/kenaikan-kelas-page')->assertOk();

        $rm = new AnggotaKelasRelationManager();
        $this->assertTrue($rm->canCreate());
    }

    public function test_kenaikan_kelas_requires_semester_2_rapor_final(): void
    {
        $f = $this->fixture();
        $this->actingAs($f['userWaliA']);

        // Without S2 final rapor, promotion must be rejected
        try {
            app(KenaikanKelasService::class)->proses([
                ['anggota_id' => $f['anggotaA']->id, 'keputusan' => KeputusanKenaikan::Naik->value],
            ], $f['kelasNext']->id, $f['kelasA']->id);
            $this->fail('Expected RuntimeException when Semester 2 rapor is not final');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Semester 2', $e->getMessage());
        }
        $this->assertNull($f['anggotaA']->fresh()->keputusan);

        // With S2 DRAF rapor, promotion must still be rejected
        $raporS2 = Rapor::create([
            'anggota_kelas_id' => $f['anggotaA']->id,
            'periode_id' => $f['p2']->id,
            'status' => StatusRapor::Draf,
        ]);

        Livewire::test(KenaikanKelasUstadzPage::class)
            ->set('kelasAsalId', $f['kelasA']->id)
            ->set('kelasTujuanId', $f['kelasNext']->id)
            ->set('rows', [['anggota_id' => $f['anggotaA']->id, 'no_induk' => 'A001', 'nama' => 'Santri A', 'keputusan' => 'naik', 'kelas_tujuan_id' => $f['kelasNext']->id]])
            ->call('proses');

        $this->assertNull($f['anggotaA']->fresh()->keputusan);

        // Once S2 is FINAL, promotion succeeds
        $raporS2->update(['status' => StatusRapor::Final, 'difinalisasi_pada' => now()]);

        Livewire::test(KenaikanKelasUstadzPage::class)
            ->set('kelasAsalId', $f['kelasA']->id)
            ->set('kelasTujuanId', $f['kelasNext']->id)
            ->set('rows', [['anggota_id' => $f['anggotaA']->id, 'no_induk' => 'A001', 'nama' => 'Santri A', 'keputusan' => 'naik', 'kelas_tujuan_id' => $f['kelasNext']->id]])
            ->call('proses');

        $this->assertSame(KeputusanKenaikan::Naik, $f['anggotaA']->fresh()->keputusan);
        $this->assertDatabaseHas('anggota_kelas', ['kelas_id' => $f['kelasNext']->id, 'santri_id' => $f['santriA']->id]);
    }

    public function test_santri_with_final_current_period_rapor_cannot_be_moved_or_removed(): void
    {
        $f = $this->fixture();

        Rapor::create([
            'anggota_kelas_id' => $f['anggotaB']->id,
            'periode_id' => $f['p1']->id,
            'status' => StatusRapor::Final,
            'difinalisasi_pada' => now(),
        ]);

        // Wali A tries to pull Santri B (whose active period rapor is final) into Kelas A
        $this->actingAs($f['userWaliA']);
        Livewire::test(KelolaSantriKelasPage::class)
            ->set('kelasId', $f['kelasA']->id)
            ->set('existingSantriId', $f['santriB']->id)
            ->call('tambahSantriAda');

        $this->assertSame($f['kelasB']->id, $f['anggotaB']->fresh()->kelas_id);

        // Wali B tries to remove Santri B from Kelas B
        $this->actingAs($f['userWaliB']);
        Livewire::test(KelolaSantriKelasPage::class)
            ->set('kelasId', $f['kelasB']->id)
            ->call('hapusDariKelas', $f['anggotaB']->id);

        $this->assertDatabaseHas('anggota_kelas', ['id' => $f['anggotaB']->id, 'kelas_id' => $f['kelasB']->id]);
    }

    public function test_admin_can_permanently_delete_santri_without_final_rapor_but_not_with_final(): void
    {
        $f = $this->fixture();
        $this->actingAs($f['admin']);

        // Santri A has only a DRAF rapor -> deletePermanently succeeds and cleans up children
        Rapor::create([
            'anggota_kelas_id' => $f['anggotaA']->id,
            'periode_id' => $f['p1']->id,
            'status' => StatusRapor::Draf,
        ]);

        $this->assertNull($f['santriA']->deleteRestrictionReason());
        $f['santriA']->deletePermanently();

        $this->assertDatabaseMissing('santri', ['id' => $f['santriA']->id]);
        $this->assertDatabaseMissing('anggota_kelas', ['id' => $f['anggotaA']->id]);
        $this->assertDatabaseMissing('rapor', ['anggota_kelas_id' => $f['anggotaA']->id]);

        // Santri B has a FINAL rapor -> blocked
        Rapor::create([
            'anggota_kelas_id' => $f['anggotaB']->id,
            'periode_id' => $f['p1']->id,
            'status' => StatusRapor::Final,
            'difinalisasi_pada' => now(),
        ]);

        $this->assertNotNull($f['santriB']->deleteRestrictionReason());
    }

    public function test_hapus_dari_kelas_works_with_draft_rapor_and_blocks_pulling_from_other_class(): void
    {
        $f = $this->fixture();

        // Santri B has a DRAF rapor in Kelas B
        Rapor::create([
            'anggota_kelas_id' => $f['anggotaB']->id,
            'periode_id' => $f['p1']->id,
            'status' => StatusRapor::Draf,
        ]);

        // Wali A tries to pull Santri B into Kelas A -> MUST be blocked
        $this->actingAs($f['userWaliA']);
        Livewire::test(KelolaSantriKelasPage::class)
            ->set('kelasId', $f['kelasA']->id)
            ->set('existingSantriId', $f['santriB']->id)
            ->call('tambahSantriAda');

        $this->assertSame($f['kelasB']->id, $f['anggotaB']->fresh()->kelas_id);

        // Wali B removes Santri B (who has a DRAF rapor) -> MUST succeed without FK error
        $this->actingAs($f['userWaliB']);
        Livewire::test(KelolaSantriKelasPage::class)
            ->set('kelasId', $f['kelasB']->id)
            ->call('hapusDariKelas', $f['anggotaB']->id);

        $this->assertDatabaseMissing('anggota_kelas', ['id' => $f['anggotaB']->id]);
        $this->assertDatabaseMissing('rapor', ['anggota_kelas_id' => $f['anggotaB']->id]);
    }

    public function test_naik_kelas_without_target_class_is_rejected(): void
    {
        $f = $this->fixture();

        Rapor::create([
            'anggota_kelas_id' => $f['anggotaA']->id,
            'periode_id' => $f['p2']->id,
            'status' => StatusRapor::Final,
            'difinalisasi_pada' => now(),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('wajib memilih kelas tujuan');

        app(KenaikanKelasService::class)->proses([
            ['anggota_id' => $f['anggotaA']->id, 'keputusan' => KeputusanKenaikan::Naik->value],
        ], null, $f['kelasA']->id);
    }
}
