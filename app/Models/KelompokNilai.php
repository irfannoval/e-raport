<?php

namespace App\Models;

use App\Enums\JenisIsian;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KelompokNilai extends Model
{
    protected $table = 'kelompok_nilai';

    protected $fillable = [
        'nama',
        'jenis_isian',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'jenis_isian' => JenisIsian::class,
            'urutan' => 'integer',
        ];
    }

    public function komponen(): HasMany
    {
        return $this->hasMany(Komponen::class)->orderBy('urutan');
    }
}
