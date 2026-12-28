<?php

namespace Tests\Feature;

use App\Enums\JenisIsian;
use App\Enums\JenisKelamin;
use App\Enums\StatusRapor;
use App\Enums\StatusSantri;
use App\Enums\UserRole;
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
use App\Services\RaporPdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PwaAndRaporFormatStage4Test extends TestCase
{
    use RefreshDatabase;

    public function test_pwa_assets_exist_and_service_worker_never_caches_santri_data(): void
    {
        $this->assertFileExists(public_path('manifest.webmanifest'));
        $this->assertFileExists(public_path('offline.html'));
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('icons/icon-192.png'));
        $this->assertFileExists(public_path('icons/icon-512.png'));

        $manifest = json_decode((string) file_get_contents(public_path('manifest.webmanifest')), true);
        $this->assertIsArray($manifest);
        $this->assertSame('E-Rapor Pesantren', $manifest['name']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertCount(2, $manifest['icons']);

        $sw = (string) file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString("request.method !== 'GET'", $sw);
        $this->assertStringContainsString("url.pathname.startsWith('/admin')", $sw);
        $this->assertStringContainsString("url.pathname.startsWith('/ustadz')", $sw);
        $this->assertStringContainsString("url.pathname.startsWith('/wali')", $sw);
        $this->assertStringContainsString("url.pathname.startsWith('/pdf')", $sw);
        $this->assertStringContainsString("url.pathname.startsWith('/livewire')", $sw);
        $this->assertStringContainsString("caches.match('/offline.html')", $sw);
    }

    public function test_all_three_panels_register_pwa_manifest_and_service_worker(): void
    {
        foreach (['/admin/login', '/ustadz/login', '/wali/login'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('manifest.webmanifest', false)
                ->assertSee("navigator.serviceWorker.register('/sw.js'", false);
        }
    }

    public function test_rapor_template_matches_photo_layout_and_renders_pdf(): void
    {
        ProfilLembaga::create(['nama' => 'Ponpes Test', 'pimpinan' => 'KH. Mudir']);
        $ta = TahunAjaran::create(['nama' => '2026/2027']);
        $p1 = Periode::create(['tahun_ajaran_id' => $ta->id, 'nama' => 'Semester 1', 'tanggal_mulai' => '2026-07-01', 'is_aktif' => true]);
        $p2 = Periode::create(['tahun_ajaran_id' => $ta->id, 'nama' => 'Semester 2', 'tanggal_mulai' => '2027-01-01', 'is_aktif' => false]);

        $kelompok = KelompokNilai::create(['nama' => 'Mapel', 'jenis_isian' => JenisIsian::Angka, 'urutan' => 1]);
        $mapel = Komponen::create(['kelompok_nilai_id' => $kelompok->id, 'nama' => 'Tauhid', 'nama_arab' => 'التوحيد', 'urutan' => 1, 'is_aktif' => true]);

        $userUstadz = User::create(['name' => 'Wali', 'username' => 'wali', 'password' => Hash::make('secret'), 'role' => UserRole::Ustadz, 'is_active' => true]);
        $ustadz = Ustadz::create(['user_id' => $userUstadz->id, 'nama' => 'Ustadz Wali', 'jabatan' => 'Wali Kelas']);
        $wali = WaliSantri::create(['nama' => 'Bapak Wali']);
        $kelas = Kelas::create(['tahun_ajaran_id' => $ta->id, 'wali_kelas_id' => $ustadz->id, 'nama' => '3 MDW', 'tingkat' => '3 MDW']);
        $santri = Santri::create(['wali_santri_id' => $wali->id, 'no_induk' => 'S001', 'nama' => 'Ahmad', 'jenis_kelamin' => JenisKelamin::LakiLaki, 'status' => StatusSantri::Aktif]);
        $anggota = AnggotaKelas::create(['kelas_id' => $kelas->id, 'santri_id' => $santri->id]);

        $r1 = Rapor::create([
            'anggota_kelas_id' => $anggota->id,
            'periode_id' => $p1->id,
            'status' => StatusRapor::Final,
            'sakit' => 1,
            'izin' => 2,
            'alpa' => 0,
            'catatan' => 'Pertahankan semangat belajar!',
        ]);
        Nilai::create(['rapor_id' => $r1->id, 'komponen_id' => $mapel->id, 'nilai_harian' => 6.0, 'nilai_ujian' => 7.0]);

        $taNext = TahunAjaran::create(['nama' => '2027/2028']);
        $kelasNext = Kelas::create(['tahun_ajaran_id' => $taNext->id, 'nama' => '1 MDU', 'tingkat' => '1 MDU']);
        AnggotaKelas::create(['kelas_id' => $kelasNext->id, 'santri_id' => $santri->id]);
        $anggota->update(['keputusan' => \App\Enums\KeputusanKenaikan::Naik]);

        $service = app(RaporPdfService::class);
        $html = $service->buildHtmlForAnggota($anggota->fresh());

        foreach ([
            'اسم الطالب', 'القسم', 'المواد', 'الدرجة التي نالها الطالب',
            'النصف الأول', 'النصف الثاني', 'يومية', 'امتحانية', 'سنة :',
            'مجموع الدرجات', 'نتيجة المعدلة', 'الفائز',
            'عدم الحضور', 'بمرض', 'بعذر', 'بغير عذر',
            'العظة', 'ايام', 'ينتقل إلى', 'يثبت في',
            'الأستاذ', 'الولى', 'المدير',
            'Pertahankan semangat belajar!',
            '1 MDU',
        ] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }

        $this->assertStringNotContainsString('المتوسط', $html);
        $this->assertStringNotContainsString('تحفيظ القرآن', $html);

        $pdf = $service->renderPdfForAnggota($anggota);
        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertGreaterThan(1000, strlen($pdf));
    }
}
