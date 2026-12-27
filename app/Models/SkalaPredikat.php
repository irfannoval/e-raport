<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SkalaPredikat extends Model
{
    protected $table = 'skala_predikat';

    public $timestamps = false;

    protected $fillable = [
        'profil_lembaga_id',
        'nilai_minimal',
        'predikat',
        'arti',
    ];

    protected function casts(): array
    {
        return [
            'nilai_minimal' => 'decimal:1',
        ];
    }

    public function profilLembaga(): BelongsTo
    {
        return $this->belongsTo(ProfilLembaga::class);
    }
}
