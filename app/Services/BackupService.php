<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use OpenSpout\Common\Entity\Row;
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
            $writer->addRow(Row::fromValues($columns));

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
                $writer->addRow(Row::fromValues($values));
            }
        }

        $writer->close();
    }

    public function restoreFromExcel(string $filePath): array
    {
        $reader = new XlsxReader();
        $reader->open($filePath);

        $tablesPayload = [];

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

                $tablesPayload[$table] = $rows;
            }
        } finally {
            $reader->close();
        }

        return $this->restoreTablesPayload($tablesPayload);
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
     */
    protected function restoreTablesPayload(array $tablesPayload): array
    {
        $this->validateBackupPayload($tablesPayload);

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
