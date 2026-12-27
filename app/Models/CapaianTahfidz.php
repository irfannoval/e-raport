<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CapaianTahfidz extends Model
{
    protected $table = 'capaian_tahfidz';

    protected $fillable = [
        'rapor_id',
        'juz_awal',
        'surat_awal',
        'ayat_awal',
        'jumlah_hafalan',
        'surat_akhir',
        'ayat_akhir',
    ];

    protected function casts(): array
    {
        return [
            'juz_awal' => 'decimal:1',
            'ayat_awal' => 'integer',
            'jumlah_hafalan' => 'decimal:1',
            'ayat_akhir' => 'integer',
        ];
    }

    public function rapor(): BelongsTo
    {
        return $this->belongsTo(Rapor::class);
    }
}
