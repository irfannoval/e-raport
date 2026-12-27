<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Nilai extends Model
{
    protected $table = 'nilai';

    protected $fillable = [
        'rapor_id',
        'komponen_id',
        'nilai_harian',
        'nilai_ujian',
        'huruf',
    ];

    protected function casts(): array
    {
        return [
            'nilai_harian' => 'decimal:1',
            'nilai_ujian' => 'decimal:1',
        ];
    }

    public function rapor(): BelongsTo
    {
        return $this->belongsTo(Rapor::class);
    }

    public function komponen(): BelongsTo
    {
        return $this->belongsTo(Komponen::class);
    }

    public function rataRata(): ?float
    {
        $vals = array_filter([
            $this->nilai_harian !== null ? (float) $this->nilai_harian : null,
            $this->nilai_ujian !== null ? (float) $this->nilai_ujian : null,
        ], fn ($v) => $v !== null);

        if (empty($vals)) {
            return null;
        }

        return round(array_sum($vals) / count($vals), 1);
    }
}
