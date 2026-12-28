<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $seeders = [
            ProfilLembagaSeeder::class,
            KomponenSeeder::class,
            KelasSeeder::class,
        ];

        if (! app()->environment('production')) {
            $seeders[] = DemoUserSeeder::class;
        }

        $this->call($seeders);
    }
}
