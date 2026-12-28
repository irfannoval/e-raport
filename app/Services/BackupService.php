<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class BackupService
{
    /** @var array<int, string> */
    protected array $tables = [
        'users',
        'profil_lembaga',
        'skala_predikat',
        'bank_kalimat',
        'ustadz',
        'wali_santri',
        'santri',
        'tahun_ajaran',
        'periode',
        'kelas',
        'anggota_kelas',
        'pengajar_mapel',
        'rapor',
        'log_buka_kunci',
        'kelompok_nilai',
        'komponen',
        'nilai',
        'capaian_tahfidz',
        'ujian_tahfidz',
        'syahadah',
    ];

    public function exportJson(): string
    {
        $payload = [
            'app' => 'e-rapor-pesantren',
            'version' => '1.0',
            'exported_at' => now()->toIso8601String(),
            'tables' => [],
        ];

        foreach ($this->tables as $table) {
            if (Schema::hasTable($table)) {
                $payload['tables'][$table] = DB::table($table)->get()->map(fn ($r) => (array) $r)->all();
            }
        }

        return json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    public function restoreFromJson(string $json): array
    {
        $decoded = json_decode($json, true);

        if (
            json_last_error() !== JSON_ERROR_NONE
            || ! is_array($decoded)
            || ($decoded['app'] ?? null) !== 'e-rapor-pesantren'
            || ! isset($decoded['tables'])
            || ! is_array($decoded['tables'])
        ) {
            throw new RuntimeException('Format file cadangan tidak valid.');
        }

        $this->validateBackupPayload($decoded['tables']);

        $restoredCounts = [];

        Schema::disableForeignKeyConstraints();

        try {
            DB::transaction(function () use ($decoded, &$restoredCounts): void {
                foreach (array_reverse($this->tables) as $table) {
                    if (Schema::hasTable($table) && array_key_exists($table, $decoded['tables'])) {
                        DB::table($table)->delete();
                    }
                }

                foreach ($this->tables as $table) {
                    if (! Schema::hasTable($table) || ! isset($decoded['tables'][$table]) || ! is_array($decoded['tables'][$table])) {
                        continue;
                    }

                    $rows = $decoded['tables'][$table];
                    foreach (array_chunk($rows, 200) as $chunk) {
                        DB::table($table)->insert($chunk);
                    }
                    $restoredCounts[$table] = count($rows);
                }
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        return $restoredCounts;
    }

    /**
     * @param  array<string, mixed>  $tablesPayload
     */
    protected function validateBackupPayload(array $tablesPayload): void
    {
        if (empty($tablesPayload)) {
            throw new RuntimeException('File cadangan tidak berisi tabel data.');
        }

        foreach ($tablesPayload as $table => $rows) {
            if (! is_string($table) || ! in_array($table, $this->tables, true)) {
                throw new RuntimeException("Tabel tidak dikenal dalam file cadangan: {$table}");
            }

            if (! is_array($rows)) {
                throw new RuntimeException("Data untuk tabel {$table} harus berupa array baris.");
            }

            if (! Schema::hasTable($table)) {
                continue;
            }

            $validColumns = Schema::getColumnListing($table);

            foreach ($rows as $index => $row) {
                if (! is_array($row) || array_is_list($row)) {
                    throw new RuntimeException("Baris ke-{$index} pada tabel {$table} tidak valid.");
                }

                foreach (array_keys($row) as $column) {
                    if (! is_string($column) || ! in_array($column, $validColumns, true)) {
                        throw new RuntimeException("Kolom tidak dikenal '{$column}' pada tabel {$table}.");
                    }
                }
            }
        }
    }
}
