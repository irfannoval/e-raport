<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProfilLembagaSeeder extends Seeder
{
    public function run(): void
    {
        $profilId = DB::table('profil_lembaga')->value('id');

        if (! $profilId) {
            $profilId = DB::table('profil_lembaga')->insertGetId([
                'nama' => 'Pondok Pesantren Al-Ikhlas',
                'alamat' => 'Jl. Pesantren No. 1, Indonesia',
                'logo' => null,
                'pimpinan' => 'KH. Abdullah',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (DB::table('skala_predikat')->where('profil_lembaga_id', $profilId)->doesntExist()) {
            DB::table('skala_predikat')->insert([
                ['profil_lembaga_id' => $profilId, 'nilai_minimal' => 9.0, 'predikat' => 'ممتاز', 'arti' => 'Istimewa / Mumtaz'],
                ['profil_lembaga_id' => $profilId, 'nilai_minimal' => 8.0, 'predikat' => 'جيد جداً', 'arti' => 'Sangat Baik / Jayyid Jiddan'],
                ['profil_lembaga_id' => $profilId, 'nilai_minimal' => 7.0, 'predikat' => 'جيد', 'arti' => 'Baik / Jayyid'],
                ['profil_lembaga_id' => $profilId, 'nilai_minimal' => 6.0, 'predikat' => 'مقبول', 'arti' => 'Cukup / Maqbul'],
                ['profil_lembaga_id' => $profilId, 'nilai_minimal' => 1.0, 'predikat' => 'راسب', 'arti' => 'Perlu Bimbingan / Rasib'],
            ]);
        }

        if (DB::table('bank_kalimat')->where('profil_lembaga_id', $profilId)->doesntExist()) {
            DB::table('bank_kalimat')->insert([
                ['profil_lembaga_id' => $profilId, 'kategori' => 'tinggi', 'kalimat' => 'Pertahankan prestasi belajar, kedisiplinan, dan akhlak mulia yang telah dicapai.'],
                ['profil_lembaga_id' => $profilId, 'kategori' => 'sedang', 'kalimat' => 'Terus tingkatkan semangat murojaah dan keaktifan dalam kegiatan belajar mengajar.'],
                ['profil_lembaga_id' => $profilId, 'kategori' => 'rendah', 'kalimat' => 'Perlu pendampingan belajar lebih intensif serta kedisiplinan dalam mengikuti pelajaran.'],
            ]);
        }
    }
}
