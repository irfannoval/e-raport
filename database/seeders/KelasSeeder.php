<?php

namespace Database\Seeders;

use App\Models\Kelas;
use App\Models\TahunAjaran;
use Illuminate\Database\Seeder;

class KelasSeeder extends Seeder
{
    /** @var array<int, array{nama: string, tingkat: string}> */
    public const DAFTAR_KELAS = [
        ['nama' => '1 MDW', 'tingkat' => '1 MDW'],
        ['nama' => '2 MDW', 'tingkat' => '2 MDW'],
        ['nama' => '3 MDW', 'tingkat' => '3 MDW'],
        ['nama' => '1 MDU', 'tingkat' => '1 MDU'],
        ['nama' => '2 MDU', 'tingkat' => '2 MDU'],
        ['nama' => '3 MDU', 'tingkat' => '3 MDU'],
    ];

    public static function seedForTahunAjaran(TahunAjaran $ta): void
    {
        foreach (self::DAFTAR_KELAS as $item) {
            Kelas::firstOrCreate(
                ['tahun_ajaran_id' => $ta->id, 'nama' => $item['nama']],
                ['tingkat' => $item['tingkat']]
            );
        }
    }

    public function run(): void
    {
        $ta = TahunAjaran::orderByDesc('id')->first()
            ?? TahunAjaran::create(['nama' => '2026/2027']);

        self::seedForTahunAjaran($ta);
    }
}
