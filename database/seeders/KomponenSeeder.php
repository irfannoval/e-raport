<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KomponenSeeder extends Seeder
{
    public function run(): void
    {
        $kelompok = DB::table('kelompok_nilai')->where('nama', 'Mata Pelajaran')->value('id');

        if (! $kelompok) {
            $kelompok = DB::table('kelompok_nilai')->insertGetId([
                'nama' => 'Mata Pelajaran',
                'jenis_isian' => 'angka',
                'urutan' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $pelajaran = [
            ['Tauhid', 'التوحيد'],
            ['Fiqih', 'الفقه'],
            ['Ushul Fiqih / A\'mal', 'أصول الفقه / الأعمال'],
            ['Qawaid Fiqhiyyah', 'القواعد الفقهية'],
            ['Nahwu', 'النحو'],
            ['Sharaf / Musthalah Hadits', 'الصرف / مصطلح الحديث'],
            ['Qawaidul I\'rab', 'قواعد الإعراب'],
            ['Balaghah / Al-Qur\'an', 'البلاغة / القرآن'],
            ['Mantiq / Tajwid', 'المنطق / التجويد'],
            ['Faraidh / Tarikh Nabi', 'الفرائض / تاريخ النبي'],
            ['Hisab / Ta\'lim', 'الحساب / تَعْلِيمُ'],
            ['Qawaidul I\'lal / الغرى', 'قواعد الاعلال / الغرى'],
            ['Ibadah', 'العبادة'],
            ['Muhafazhah', 'المحافظة'],
            ['Qira\'ah', 'القراءة'],
            ['Imla\'', 'الإملاء'],
            ['Khat', 'الخط'],
            ['Kebersihan', 'النظافة'],
            ['Akhlak', 'الأخلاق'],
            ['Muwazhabah', 'المواظبة'],
        ];

        foreach ($pelajaran as $i => [$nama, $arab]) {
            DB::table('komponen')->updateOrInsert(
                ['kelompok_nilai_id' => $kelompok, 'nama' => $nama],
                [
                    'nama_arab' => $arab,
                    'urutan' => $i + 1,
                    'is_aktif' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }
}
