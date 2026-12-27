<?php

namespace App\Models;

use App\Enums\JenisKelamin;
use App\Enums\StatusSantri;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Santri extends Model
{
    protected $table = 'santri';

    protected $fillable = [
        'wali_santri_id',
        'no_induk',
        'nama',
        'jenis_kelamin',
        'tanggal_lahir',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'jenis_kelamin' => JenisKelamin::class,
            'tanggal_lahir' => 'date',
            'status' => StatusSantri::class,
        ];
    }

    public function waliSantri(): BelongsTo
    {
        return $this->belongsTo(WaliSantri::class);
    }

    public function anggotaKelas(): HasMany
    {
        return $this->hasMany(AnggotaKelas::class);
    }

    public function ujianTahfidz(): HasMany
    {
        return $this->hasMany(UjianTahfidz::class);
    }

    public function syahadah(): HasOne
    {
        return $this->hasOne(Syahadah::class);
    }
}
