<?php

namespace App\Services;

use App\Support\SpreadsheetCellHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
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
        'rapor',
        'log_buka_kunci',
        'kelompok_nilai',
        'komponen',
        'pengajar_mapel',
        'nilai',
        'capaian_tahfidz',
        'ujian_tahfidz',
        'syahadah',
    ];

    /** @var array<string, array<int, array{0: string, 1: string, 2: string, 3: bool}>> */
    protected array $foreignKeys = [
        // child_table => [[child_col, parent_table, parent_col, nullable], ...]
        'skala_predikat' => [['profil_lembaga_id', 'profil_lembaga', 'id', false]],
        'bank_kalimat' => [['profil_lembaga_id', 'profil_lembaga', 'id', false]],
        'ustadz' => [['user_id', 'users', 'id', true]],
        'wali_santri' => [['user_id', 'users', 'id', true]],
        'santri' => [['wali_santri_id', 'wali_santri', 'id', true]],
        'periode' => [['tahun_ajaran_id', 'tahun_ajaran', 'id', false]],
        'kelas' => [
            ['tahun_ajaran_id', 'tahun_ajaran', 'id', false],
            ['wali_kelas_id', 'ustadz', 'id', true],
        ],
        'anggota_kelas' => [
            ['kelas_id', 'kelas', 'id', false],
            ['santri_id', 'santri', 'id', false],
        ],
        'rapor' => [
            ['anggota_kelas_id', 'anggota_kelas', 'id', false],
            ['periode_id', 'periode', 'id', false],
        ],
        'log_buka_kunci' => [
            ['rapor_id', 'rapor', 'id', false],
            ['user_id', 'users', 'id', false],
        ],
        'komponen' => [['kelompok_nilai_id', 'kelompok_nilai', 'id', false]],
        'pengajar_mapel' => [
            ['ustadz_id', 'ustadz', 'id', false],
            ['kelas_id', 'kelas', 'id', false],
            ['komponen_id', 'komponen', 'id', false],
        ],
        'nilai' => [
            ['rapor_id', 'rapor', 'id', false],
            ['komponen_id', 'komponen', 'id', false],
        ],
        'capaian_tahfidz' => [['rapor_id', 'rapor', 'id', false]],
        'ujian_tahfidz' => [
            ['santri_id', 'santri', 'id', false],
            ['penguji_id', 'ustadz', 'id', false],
        ],
        'syahadah' => [['santri_id', 'santri', 'id', false]],
    ];

    public function exportExcel(string $outputPath): void
    {
        $writer = new XlsxWriter();
        $writer->openToFile($outputPath);

        $isFirstSheet = true;

        foreach ($this->tables as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $sheet = $isFirstSheet ? $writer->getCurrentSheet() : $writer->addNewSheetAndMakeItCurrent();
            $sheet->setName($table);
            $isFirstSheet = false;

            $columns = Schema::getColumnListing($table);
            $writer->addRow(SpreadsheetCellHelper::toSafeRow($columns));

            $rows = DB::table($table)->get();
            foreach ($rows as $row) {
                $rowArray = (array) $row;
                $values = [];
                foreach ($columns as $col) {
                    $val = $rowArray[$col] ?? null;
                    if (is_bool($val)) {
                        $values[] = $val ? 1 : 0;
                    } elseif ($val === null) {
                        $values[] = '';
                    } elseif (is_scalar($val)) {
                        $values[] = $val;
                    } else {
                        $values[] = json_encode($val, JSON_UNESCAPED_UNICODE);
                    }
                }
                $writer->addRow(SpreadsheetCellHelper::toSafeRow($values));
            }
        }

        $writer->close();
    }

    public function restoreFromExcel(string $filePath): array
    {
        $reader = new XlsxReader();
        $reader->open($filePath);

        $tablesPayload = [];
        $headersByTable = [];

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                $table = trim($sheet->getName());
                $headers = null;
                $rows = [];

                foreach ($sheet->getRowIterator() as $row) {
                    $cells = $row->toArray();

                    if ($headers === null) {
                        $headers = array_map(fn ($v) => trim((string) $v), $cells);
                        continue;
                    }

                    // Lewati baris kosong sepenuhnya
                    $hasValue = false;
                    foreach ($cells as $c) {
                        if ($c !== null && $c !== '') {
                            $hasValue = true;
                            break;
                        }
                    }
                    if (! $hasValue) {
                        continue;
                    }

                    $assoc = [];
                    foreach ($headers as $idx => $col) {
                        if ($col === '') {
                            continue;
                        }
                        $val = $cells[$idx] ?? null;
                        if ($val instanceof \DateTimeInterface) {
                            $val = $val->format('Y-m-d H:i:s');
                        } elseif ($val === '') {
                            $val = null;
                        }
                        $assoc[$col] = $val;
                    }
                    $rows[] = $assoc;
                }

                $headersByTable[$table] = $headers ?? [];
                $tablesPayload[$table] = $rows;
            }
        } finally {
            $reader->close();
        }

        return $this->restoreTablesPayload($tablesPayload, $headersByTable);
    }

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

        return $this->restoreTablesPayload($decoded['tables']);
    }

    /**
     * @param  array<string, mixed>  $tablesPayload
     * @param  array<string, array<int, string>>|null  $headersByTable
     */
    protected function restoreTablesPayload(array $tablesPayload, ?array $headersByTable = null): array
    {
        $this->validateBackupPayload($tablesPayload, $headersByTable);
        $this->validateActiveAdminExists($tablesPayload);
        $this->validateReferentialIntegrity($tablesPayload);

        $restoredCounts = [];

        Schema::disableForeignKeyConstraints();

        try {
            DB::transaction(function () use ($tablesPayload, &$restoredCounts): void {
                foreach (array_reverse($this->tables) as $table) {
                    if (Schema::hasTable($table) && array_key_exists($table, $tablesPayload)) {
                        DB::table($table)->delete();
                    }
                }

                foreach ($this->tables as $table) {
                    if (! Schema::hasTable($table) || ! isset($tablesPayload[$table]) || ! is_array($tablesPayload[$table])) {
                        continue;
                    }

                    $rows = $tablesPayload[$table];
                    foreach (array_chunk($rows, 200) as $chunk) {
                        DB::table($table)->insert($chunk);
                    }
                    $restoredCounts[$table] = count($rows);
                }

                // Double-check referential integrity inside the transaction before commit
                $this->validateReferentialIntegrity($tablesPayload);
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        return $restoredCounts;
    }

    /**
     * @param  array<string, mixed>  $tablesPayload
     * @param  array<string, array<int, string>>|null  $headersByTable
     */
    protected function validateBackupPayload(array $tablesPayload, ?array $headersByTable = null): void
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
        }

        foreach ($this->tables as $requiredTable) {
            if (! Schema::hasTable($requiredTable)) {
                continue;
            }

            if (! array_key_exists($requiredTable, $tablesPayload)) {
                throw new RuntimeException("Sheet/tabel wajib tidak ditemukan dalam file cadangan: {$requiredTable}");
            }

            $validColumns = Schema::getColumnListing($requiredTable);

            if ($headersByTable !== null) {
                $sheetHeaders = array_values(array_filter($headersByTable[$requiredTable] ?? [], fn ($c) => $c !== ''));

                foreach ($sheetHeaders as $col) {
                    if (! in_array($col, $validColumns, true)) {
                        throw new RuntimeException("Kolom tidak dikenal '{$col}' pada tabel {$requiredTable}.");
                    }
                }

                $missingColumns = array_diff($validColumns, $sheetHeaders);
                if (! empty($missingColumns)) {
                    throw new RuntimeException("Kolom wajib hilang pada tabel {$requiredTable}: " . implode(', ', $missingColumns));
                }
            }

            foreach ($tablesPayload[$requiredTable] as $index => $row) {
                if (! is_array($row) || array_is_list($row)) {
                    throw new RuntimeException("Baris ke-{$index} pada tabel {$requiredTable} tidak valid.");
                }

                foreach (array_keys($row) as $column) {
                    if (! is_string($column) || ! in_array($column, $validColumns, true)) {
                        throw new RuntimeException("Kolom tidak dikenal '{$column}' pada tabel {$requiredTable}.");
                    }
                }

                $missingRowColumns = array_diff($validColumns, array_keys($row));
                if (! empty($missingRowColumns)) {
                    throw new RuntimeException("Kolom wajib hilang pada baris ke-{$index} tabel {$requiredTable}: " . implode(', ', $missingRowColumns));
                }
            }
        }
    }

    /**
     * @param  array<string, array<int, array<string, mixed>>>  $tablesPayload
     */
    protected function validateActiveAdminExists(array $tablesPayload): void
    {
        $users = $tablesPayload['users'] ?? [];
        $hasActiveAdmin = false;

        foreach ($users as $user) {
            $role = strtolower(trim((string) ($user['role'] ?? '')));
            $isActive = filter_var($user['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($role === 'admin' && ($isActive === true || (string) ($user['is_active'] ?? '') === '1')) {
                $hasActiveAdmin = true;
                break;
            }
        }

        if (! $hasActiveAdmin) {
            throw new RuntimeException('File cadangan harus memiliki minimal satu akun admin yang aktif.');
        }
    }

    /**
     * @param  array<string, array<int, array<string, mixed>>>  $tablesPayload
     */
    protected function validateReferentialIntegrity(array $tablesPayload): void
    {
        $parentIds = [];
        foreach ($this->tables as $table) {
            if (! isset($tablesPayload[$table])) {
                continue;
            }
            $ids = [];
            foreach ($tablesPayload[$table] as $row) {
                if (array_key_exists('id', $row) && $row['id'] !== null && $row['id'] !== '') {
                    $ids[(string) $row['id']] = true;
                }
            }
            $parentIds[$table] = $ids;
        }

        foreach ($this->foreignKeys as $childTable => $relations) {
            if (! isset($tablesPayload[$childTable])) {
                continue;
            }

            foreach ($tablesPayload[$childTable] as $index => $row) {
                foreach ($relations as [$childCol, $parentTable, $parentCol, $nullable]) {
                    $fkValue = $row[$childCol] ?? null;

                    if ($fkValue === null || $fkValue === '') {
                        if (! $nullable) {
                            throw new RuntimeException("Relasi tidak valid: {$childTable}.{$childCol} kosong pada baris ke-{$index}.");
                        }
                        continue;
                    }

                    if (! isset($parentIds[$parentTable][(string) $fkValue])) {
                        throw new RuntimeException("Data tanpa induk: {$childTable}.{$childCol}={$fkValue} tidak ditemukan di tabel {$parentTable}.");
                    }
                }
            }
        }
    }
}
