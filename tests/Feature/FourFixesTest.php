<?php

namespace Tests\Feature;

use App\Enums\JenisIsian;
use App\Enums\JenisKelamin;
use App\Enums\KeputusanKenaikan;
use App\Enums\StatusRapor;
use App\Enums\StatusSantri;
use App\Enums\UserRole;
use App\Filament\Admin\Pages\KenaikanKelasPage;
use App\Filament\Admin\Resources\TahunAjaranResource\Pages\CreateTahunAjaran;
use App\Filament\Admin\Resources\UstadzResource\Pages\CreateUstadz;
use App\Filament\Admin\Resources\UstadzResource\Pages\EditUstadz;
use App\Filament\Admin\Resources\WaliSantriResource\Pages\CreateWaliSantri;
use App\Filament\Admin\Resources\WaliSantriResource\Pages\EditWaliSantri;
use App\Filament\Ustadz\Pages\KenaikanKelasUstadzPage;
use App\Models\AnggotaKelas;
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
use App\Models\WaliSantri;
use App\Services\BackupService;
use App\Services\KenaikanKelasService;
use App\Support\SpreadsheetCellHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use RuntimeException;
use Tests\TestCase;

class FourFixesTest extends TestCase
{
    use RefreshDatabase;

    private function baseFixture(): array
    {
        $admin = User::create([
            'name' => 'Admin',
            'username' => 'admin',
            'password' => Hash::make('adminpass123'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        ProfilLembaga::create(['nama' => 'Ponpes Test', 'pimpinan' => 'KH. Test']);

        // Intentionally create TA 2027/2028 BEFORE 2026/2027 to ensure ordering is NOT by ID
        $ta2027 = TahunAjaran::create(['nama' => '2027/2028']);
        $ta2026 = TahunAjaran::create(['nama' => '2026/2027']);
        $ta2028 = TahunAjaran::create(['nama' => '2028/2029']);

        $p1_26 = Periode::create(['tahun_ajaran_id' => $ta2026->id, 'nama' => 'Semester 1', 'tanggal_mulai' => '2026-07-01', 'is_aktif' => false]);
        $p2_26 = Periode::create(['tahun_ajaran_id' => $ta2026->id, 'nama' => 'Semester 2', 'tanggal_mulai' => '2027-01-01', 'is_aktif' => true]);

        $p1_27 = Periode::create(['tahun_ajaran_id' => $ta2027->id, 'nama' => 'Semester 1', 'tanggal_mulai' => '2027-07-01', 'is_aktif' => false]);
        $p1_28 = Periode::create(['tahun_ajaran_id' => $ta2028->id, 'nama' => 'Semester 1', 'tanggal_mulai' => '2028-07-01', 'is_aktif' => false]);

        $kelompok = KelompokNilai::create(['nama' => 'Mapel', 'jenis_isian' => JenisIsian::Angka, 'urutan' => 1]);
        $mapel = Komponen::create(['kelompok_nilai_id' => $kelompok->id, 'nama' => 'Tauhid', 'urutan' => 1, 'is_aktif' => true]);

        $kelas26 = Kelas::create(['tahun_ajaran_id' => $ta2026->id, 'nama' => '1 MDW', 'tingkat' => '1 MDW']);
        $kelas27A = Kelas::create(['tahun_ajaran_id' => $ta2027->id, 'nama' => '2 MDW', 'tingkat' => '2 MDW']);
        $kelas27B = Kelas::create(['tahun_ajaran_id' => $ta2027->id, 'nama' => '2 MDW B', 'tingkat' => '2 MDW']);
        $kelas28 = Kelas::create(['tahun_ajaran_id' => $ta2028->id, 'nama' => '3 MDW', 'tingkat' => '3 MDW']);

        $santri = Santri::create([
            'no_induk' => 'S001',
            'nama' => 'Ahmad Santri',
            'jenis_kelamin' => JenisKelamin::LakiLaki,
            'status' => StatusSantri::Aktif,
        ]);

        $anggota26 = AnggotaKelas::create(['kelas_id' => $kelas26->id, 'santri_id' => $santri->id]);
        Rapor::create([
            'anggota_kelas_id' => $anggota26->id,
            'periode_id' => $p2_26->id,
            'status' => StatusRapor::Final,
            'difinalisasi_pada' => now(),
        ]);

        return compact(
            'admin', 'ta2026', 'ta2027', 'ta2028',
            'p1_26', 'p2_26', 'p1_27', 'p1_28',
            'mapel', 'kelas26', 'kelas27A', 'kelas27B', 'kelas28',
            'santri', 'anggota26'
        );
    }

    public function test_kenaikan_orders_tahun_ajaran_chronologically_not_by_id(): void
    {
        $f = $this->baseFixture();
        $service = app(KenaikanKelasService::class);

        $ordered = $service->getOrderedTahunAjaran()->pluck('nama')->all();
        $this->assertSame(['2026/2027', '2027/2028', '2028/2029'], $ordered);

        // Skipping a year (2026/2027 -> 2028/2029) must be rejected
        try {
            $service->proses([
                ['anggota_id' => $f['anggota26']->id, 'keputusan' => KeputusanKenaikan::Naik->value],
            ], $f['kelas28']->id);
            $this->fail('Expected exception when target class skips a year');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('2027/2028', $e->getMessage());
        }

        // Same year (2026/2027 -> 2026/2027) for Naik must be rejected
        try {
            $service->proses([
                ['anggota_id' => $f['anggota26']->id, 'keputusan' => KeputusanKenaikan::Naik->value],
            ], $f['kelas26']->id);
            $this->fail('Expected exception when Naik target is same year');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('2027/2028', $e->getMessage());
        }

        // Exact next year (2026/2027 -> 2027/2028) succeeds
        $summary = $service->proses([
            ['anggota_id' => $f['anggota26']->id, 'keputusan' => KeputusanKenaikan::Naik->value],
        ], $f['kelas27A']->id);
        $this->assertSame(1, $summary['naik']);
    }

    public function test_kenaikan_rejects_when_next_tahun_ajaran_missing_or_tinggal_has_no_target(): void
    {
        $f = $this->baseFixture();
        $service = app(KenaikanKelasService::class);

        // Tinggal when no class with same tingkat (1 MDW) exists in next TA must be rejected with clear message
        try {
            $service->proses([
                ['anggota_id' => $f['anggota26']->id, 'keputusan' => KeputusanKenaikan::Tinggal->value],
            ], null);
            $this->fail('Expected exception for Tinggal when same tingkat class missing in next TA');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('tingkat 1 MDW', $e->getMessage());
            $this->assertStringContainsString('2027/2028', $e->getMessage());
        }

        // Delete TA 2027 & 2028 so no next year exists
        AnggotaKelas::whereIn('kelas_id', [$f['kelas27A']->id, $f['kelas27B']->id, $f['kelas28']->id])->delete();
        Kelas::whereIn('id', [$f['kelas27A']->id, $f['kelas27B']->id, $f['kelas28']->id])->delete();
        Periode::whereIn('tahun_ajaran_id', [$f['ta2027']->id, $f['ta2028']->id])->delete();
        TahunAjaran::whereIn('id', [$f['ta2027']->id, $f['ta2028']->id])->delete();

        try {
            $service->proses([
                ['anggota_id' => $f['anggota26']->id, 'keputusan' => KeputusanKenaikan::Naik->value],
            ], $f['kelas26']->id);
            $this->fail('Expected exception when next academic year does not exist');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('belum tersedia', $e->getMessage());
        }
    }

    public function test_kenaikan_cancels_entire_batch_if_existing_target_placement_has_nilai(): void
    {
        $f = $this->baseFixture();

        // Santri already placed in kelas27B (next TA) AND already has nilai there
        $anggota27B = AnggotaKelas::create(['kelas_id' => $f['kelas27B']->id, 'santri_id' => $f['santri']->id]);
        $rapor27B = Rapor::create(['anggota_kelas_id' => $anggota27B->id, 'periode_id' => $f['p1_27']->id, 'status' => StatusRapor::Draf]);
        Nilai::create(['rapor_id' => $rapor27B->id, 'komponen_id' => $f['mapel']->id, 'nilai_harian' => 8, 'nilai_ujian' => 9]);

        try {
            app(KenaikanKelasService::class)->proses([
                ['anggota_id' => $f['anggota26']->id, 'keputusan' => KeputusanKenaikan::Naik->value],
            ], $f['kelas27A']->id);
            $this->fail('Expected exception when target placement already has nilai');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Ahmad Santri', $e->getMessage());
            $this->assertStringContainsString('sudah memiliki nilai', $e->getMessage());
        }

        // Existing placement and nilai must NOT be deleted, and keputusan must remain rolled back
        $this->assertDatabaseHas('anggota_kelas', ['id' => $anggota27B->id]);
        $this->assertDatabaseHas('nilai', ['rapor_id' => $rapor27B->id]);
        $this->assertNull($f['anggota26']->fresh()->keputusan);
    }

    public function test_excel_writes_formula_like_text_as_string_cell_and_preserves_round_trip(): void
    {
        $this->baseFixture();

        $formulaText = '=SUM(1+1)';
        Santri::where('no_induk', 'S001')->update(['nama' => $formulaText]);

        // CSV helper neutralizes =, +, -, @, tab, CR
        foreach (['=SUM(A1)', '+1+1', '-1+1', '@cmd', "\tcmd", "\rcmd"] as $dangerous) {
            $this->assertSame("'" . $dangerous, SpreadsheetCellHelper::neutralizeCsvValue($dangerous));
        }
        $this->assertSame('Ahmad', SpreadsheetCellHelper::neutralizeCsvValue('Ahmad'));
        $this->assertInstanceOf(StringCell::class, SpreadsheetCellHelper::toSafeCell($formulaText));

        $tmp = tempnam(sys_get_temp_dir(), 'bak_formula_') . '.xlsx';
        try {
            $service = app(BackupService::class);
            $service->exportExcel($tmp);

            // Verify raw XLSX worksheet XML stores '=SUM(1+1)' as a string, NOT a <f> formula
            $zip = new \ZipArchive();
            $this->assertTrue($zip->open($tmp) === true);
            $foundInXml = false;
            $hasFormulaTag = false;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (str_starts_with($name, 'xl/worksheets/sheet') && str_ends_with($name, '.xml')) {
                    $xml = (string) $zip->getFromIndex($i);
                    if (str_contains($xml, '=SUM(1+1)')) {
                        $foundInXml = true;
                        if (str_contains($xml, '<f>')) {
                            $hasFormulaTag = true;
                        }
                    }
                }
            }
            $zip->close();

            $this->assertTrue($foundInXml, 'Expected literal =SUM(1+1) string inside worksheet XML');
            $this->assertFalse($hasFormulaTag, 'Worksheet XML must not contain a <f> formula tag');

            // Round-trip restore must keep exact string value
            Santri::where('no_induk', 'S001')->update(['nama' => 'Changed']);
            $service->restoreFromExcel($tmp);
            $this->assertSame($formulaText, Santri::where('no_induk', 'S001')->value('nama'));
        } finally {
            @unlink($tmp);
        }
    }

    public function test_restore_rejects_missing_sheet_missing_column_orphan_fk_and_no_active_admin(): void
    {
        $this->baseFixture();
        $service = app(BackupService::class);
        $validJson = json_decode($service->exportJson(), true);

        // 1. Missing table/sheet
        $missingTable = $validJson;
        unset($missingTable['tables']['santri']);
        try {
            $service->restoreFromJson(json_encode($missingTable));
            $this->fail('Expected exception for missing table');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('santri', $e->getMessage());
        }
        $this->assertSame(1, Santri::count());

        // 2. Missing column
        $missingCol = $validJson;
        unset($missingCol['tables']['santri'][0]['nama']);
        try {
            $service->restoreFromJson(json_encode($missingCol));
            $this->fail('Expected exception for missing column');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('nama', $e->getMessage());
        }
        $this->assertSame(1, Santri::count());

        // 3. No active admin account
        $noAdmin = $validJson;
        $noAdmin['tables']['users'][0]['is_active'] = false;
        try {
            $service->restoreFromJson(json_encode($noAdmin));
            $this->fail('Expected exception when no active admin exists');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('admin yang aktif', $e->getMessage());
        }
        $this->assertSame(1, Santri::count());

        // 4. Orphan foreign key (anggota_kelas points to nonexistent santri_id)
        $orphanFk = $validJson;
        $orphanFk['tables']['anggota_kelas'][0]['santri_id'] = 99999;
        try {
            $service->restoreFromJson(json_encode($orphanFk));
            $this->fail('Expected exception for orphan foreign key');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Data tanpa induk', $e->getMessage());
        }
        $this->assertSame(1, Santri::count());
        $this->assertSame(1, AnggotaKelas::count());

        // 5. Missing sheet in XLSX also rejected without deleting old data
        $tmp = tempnam(sys_get_temp_dir(), 'bak_missing_') . '.xlsx';
        try {
            $writer = new XlsxWriter();
            $writer->openToFile($tmp);
            $writer->getCurrentSheet()->setName('users');
            $writer->addRow(SpreadsheetCellHelper::toSafeRow(\Illuminate\Support\Facades\Schema::getColumnListing('users')));
            $writer->close();

            try {
                $service->restoreFromExcel($tmp);
                $this->fail('Expected exception for incomplete XLSX backup');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('tidak ditemukan', $e->getMessage());
            }
            $this->assertSame(1, Santri::count());
        } finally {
            @unlink($tmp);
        }
    }

    public function test_ustadz_and_wali_password_rules_and_legacy_login(): void
    {
        $f = $this->baseFixture();
        $this->actingAs($f['admin']);

        // Legacy short password user already in DB can still log in via Auth::attempt
        $legacyUser = User::create([
            'name' => 'Legacy Ustadz',
            'username' => 'legacy_ust',
            'password' => Hash::make('1234'),
            'role' => UserRole::Ustadz,
            'is_active' => true,
        ]);
        $legacyUstadz = Ustadz::create(['user_id' => $legacyUser->id, 'nama' => 'Legacy Ustadz', 'jabatan' => 'Pengajar Mapel']);
        $this->assertTrue(auth()->validate(['username' => 'legacy_ust', 'password' => '1234']));

        // CreateUstadz rejects password < 8 chars
        Livewire::test(CreateUstadz::class)
            ->fillForm([
                'nama' => 'Ustadz Baru',
                'jabatan' => 'Pengajar Mapel',
                'account_username' => 'ust_pendek',
                'account_password' => '1234567',
                'account_is_active' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['account_password']);
        $this->assertDatabaseMissing('users', ['username' => 'ust_pendek']);

        // EditUstadz with blank password keeps old password intact
        $oldHash = $legacyUser->password;
        Livewire::test(EditUstadz::class, ['record' => $legacyUstadz->id])
            ->fillForm([
                'nama' => 'Legacy Ustadz Updated',
                'jabatan' => 'Pengajar Mapel',
                'account_username' => 'legacy_ust',
                'account_password' => '',
                'account_is_active' => true,
            ])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame($oldHash, $legacyUser->fresh()->password);
        $this->assertTrue(auth()->validate(['username' => 'legacy_ust', 'password' => '1234']));

        // CreateWaliSantri rejects password < 8 chars
        Livewire::test(CreateWaliSantri::class)
            ->fillForm([
                'nama' => 'Wali Pendek',
                'account_username' => 'wali_pendek',
                'account_password' => '1234567',
                'account_is_active' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['account_password']);
        $this->assertDatabaseMissing('users', ['username' => 'wali_pendek']);

        // CreateWaliSantri with 8+ chars succeeds
        Livewire::test(CreateWaliSantri::class)
            ->fillForm([
                'nama' => 'Wali Panjang',
                'account_username' => 'wali_panjang',
                'account_password' => 'password8',
                'account_is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();
        $wali = WaliSantri::where('nama', 'Wali Panjang')->firstOrFail();
        $waliHash = $wali->user->password;

        // EditWaliSantri with blank password keeps password intact
        Livewire::test(EditWaliSantri::class, ['record' => $wali->id])
            ->fillForm([
                'nama' => 'Wali Panjang Edit',
                'account_username' => 'wali_panjang',
                'account_password' => '',
                'account_is_active' => true,
            ])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame($waliHash, $wali->user->fresh()->password);
    }

    public function test_creating_tahun_ajaran_auto_creates_standard_classes_and_semesters(): void
    {
        $f = $this->baseFixture();
        $this->actingAs($f['admin']);

        Livewire::test(CreateTahunAjaran::class)
            ->fillForm(['nama' => '2029/2030'])
            ->call('create')
            ->assertHasNoFormErrors();

        $ta = TahunAjaran::where('nama', '2029/2030')->firstOrFail();

        $this->assertSame(6, Kelas::where('tahun_ajaran_id', $ta->id)->count());
        foreach (['1 MDW', '2 MDW', '3 MDW', '1 MDU', '2 MDU', '3 MDU'] as $namaKelas) {
            $this->assertDatabaseHas('kelas', [
                'tahun_ajaran_id' => $ta->id,
                'nama' => $namaKelas,
                'tingkat' => $namaKelas,
            ]);
        }

        $this->assertDatabaseHas('periode', ['tahun_ajaran_id' => $ta->id, 'nama' => 'Semester 1']);
        $this->assertDatabaseHas('periode', ['tahun_ajaran_id' => $ta->id, 'nama' => 'Semester 2']);
    }

    public function test_mixed_naik_and_tinggal_respects_changed_dropdown_and_same_tingkat(): void
    {
        $f = $this->baseFixture();

        // Add same-tingkat classes in 2027/2028 (one with different name, one with exact same name "1 MDW")
        Kelas::create(['tahun_ajaran_id' => $f['ta2027']->id, 'nama' => '1 MDW B', 'tingkat' => '1 MDW']);
        $kelas27Same = Kelas::create(['tahun_ajaran_id' => $f['ta2027']->id, 'nama' => '1 MDW', 'tingkat' => '1 MDW']);

        // Second student in 2026/2027 · 1 MDW who will stay back (Tinggal)
        $santriTinggal = Santri::create([
            'no_induk' => 'S002',
            'nama' => 'Budi Tinggal',
            'jenis_kelamin' => JenisKelamin::LakiLaki,
            'status' => StatusSantri::Aktif,
        ]);
        $anggotaTinggal = AnggotaKelas::create(['kelas_id' => $f['kelas26']->id, 'santri_id' => $santriTinggal->id]);
        Rapor::create([
            'anggota_kelas_id' => $anggotaTinggal->id,
            'periode_id' => $f['p2_26']->id,
            'status' => StatusRapor::Final,
            'difinalisasi_pada' => now(),
        ]);

        // Set wali kelas for Ustadz page test
        $userWali = User::create([
            'name' => 'Wali 1 MDW',
            'username' => 'wali_1mdw',
            'password' => Hash::make('password123'),
            'role' => UserRole::Ustadz,
            'is_active' => true,
        ]);
        $ustadzWali = Ustadz::create(['user_id' => $userWali->id, 'nama' => 'Ustadz Wali', 'jabatan' => 'Wali Kelas']);
        $f['kelas26']->update(['wali_kelas_id' => $ustadzWali->id]);

        // 1) Admin page: load rows (auto-suggests kelas27A "2 MDW"), THEN change dropdown to kelas27B "2 MDW B"
        $this->actingAs($f['admin']);
        Livewire::test(KenaikanKelasPage::class)
            ->set('kelasAsalId', $f['kelas26']->id)
            ->assertSet('kelasTujuanId', $f['kelas27A']->id)
            ->set('kelasTujuanId', $f['kelas27B']->id)
            ->set('rows.0.keputusan', KeputusanKenaikan::Naik->value)
            ->set('rows.1.keputusan', KeputusanKenaikan::Tinggal->value)
            ->call('proses');

        // Naik MUST follow changed dropdown (kelas27B "2 MDW B", NOT auto-suggested kelas27A)
        $this->assertDatabaseHas('anggota_kelas', ['kelas_id' => $f['kelas27B']->id, 'santri_id' => $f['santri']->id]);
        $this->assertDatabaseMissing('anggota_kelas', ['kelas_id' => $f['kelas27A']->id, 'santri_id' => $f['santri']->id]);
        $this->assertSame(KeputusanKenaikan::Naik, $f['anggota26']->fresh()->keputusan);

        // Tinggal MUST go to exact same name & tingkat ("1 MDW" in 2027/2028), NOT upper class
        $this->assertDatabaseHas('anggota_kelas', ['kelas_id' => $kelas27Same->id, 'santri_id' => $santriTinggal->id]);
        $this->assertDatabaseMissing('anggota_kelas', ['kelas_id' => $f['kelas27B']->id, 'santri_id' => $santriTinggal->id]);
        $this->assertDatabaseMissing('anggota_kelas', ['kelas_id' => $f['kelas27A']->id, 'santri_id' => $santriTinggal->id]);
        $this->assertSame(KeputusanKenaikan::Tinggal, $anggotaTinggal->fresh()->keputusan);

        // 2) Ustadz page: re-run switching Naik dropdown back to kelas27A "2 MDW"
        $this->actingAs($userWali);
        Livewire::test(KenaikanKelasUstadzPage::class)
            ->assertSet('kelasTujuanId', $f['kelas27A']->id)
            ->set('kelasTujuanId', $f['kelas27B']->id)
            ->set('kelasTujuanId', $f['kelas27A']->id)
            ->set('rows.0.keputusan', KeputusanKenaikan::Naik->value)
            ->set('rows.1.keputusan', KeputusanKenaikan::Tinggal->value)
            ->call('proses');

        $this->assertDatabaseHas('anggota_kelas', ['kelas_id' => $f['kelas27A']->id, 'santri_id' => $f['santri']->id]);
        $this->assertDatabaseMissing('anggota_kelas', ['kelas_id' => $f['kelas27B']->id, 'santri_id' => $f['santri']->id]);
        $this->assertDatabaseHas('anggota_kelas', ['kelas_id' => $kelas27Same->id, 'santri_id' => $santriTinggal->id]);
    }
}
