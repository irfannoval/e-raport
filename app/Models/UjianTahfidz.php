<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UjianTahfidz extends Model
{
    protected $table = 'ujian_tahfidz';

    protected $fillable = [
        'santri_id',
        'penguji_id',
        'tanggal',
        'jenis',
        'nilai',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class);
    }

    public function penguji(): BelongsTo
    {
        return $this->belongsTo(Ustadz::class, 'penguji_id');
    }
}
