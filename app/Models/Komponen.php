<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Komponen extends Model
{
    protected $table = 'komponen';

    protected $fillable = [
        'kelompok_nilai_id',
        'nama',
        'nama_arab',
        'tingkat',
        'kkm',
        'urutan',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'kkm' => 'decimal:1',
            'urutan' => 'integer',
            'is_aktif' => 'boolean',
        ];
    }

    public function kelompokNilai(): BelongsTo
    {
        return $this->belongsTo(KelompokNilai::class);
    }

    public function nilai(): HasMany
    {
        return $this->hasMany(Nilai::class);
    }

    public function pengajarMapel(): HasMany
    {
        return $this->hasMany(PengajarMapel::class);
    }

    public function scopeUntukTingkat($query, string $tingkat)
    {
        return $query->where('is_aktif', true)
            ->where(function ($q) use ($tingkat): void {
                $q->whereNull('tingkat')
                    ->orWhere('tingkat', '')
                    ->orWhere('tingkat', $tingkat);
            })
            ->orderBy('urutan');
    }
}
