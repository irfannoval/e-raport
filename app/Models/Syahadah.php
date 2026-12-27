<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Syahadah extends Model
{
    protected $table = 'syahadah';

    protected $fillable = [
        'santri_id',
        'nomor',
        'tanggal_lulus',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lulus' => 'date',
        ];
    }

    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class);
    }
}
