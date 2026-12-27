<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ustadz extends Model
{
    protected $table = 'ustadz';

    protected $fillable = [
        'user_id',
        'nama',
        'jabatan',
        'no_hp',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function kelasWali(): HasMany
    {
        return $this->hasMany(Kelas::class, 'wali_kelas_id');
    }

    public function ujianTahfidz(): HasMany
    {
        return $this->hasMany(UjianTahfidz::class, 'penguji_id');
    }

    public function pengajarMapel(): HasMany
    {
        return $this->hasMany(PengajarMapel::class);
    }

    public function isPengajarOnly(): bool
    {
        $jabatan = strtolower(trim((string) $this->jabatan));

        return $jabatan === 'pengajar mapel' || $jabatan === 'pengajar';
    }

    public function isWaliKelasOnly(): bool
    {
        return strtolower(trim((string) $this->jabatan)) === 'wali kelas';
    }

    public function canAccessWaliKelasFeatures(): bool
    {
        if ($this->isPengajarOnly()) {
            return false;
        }

        return $this->kelasWali()->exists();
    }

    public function canAccessPengajarFeatures(): bool
    {
        if ($this->isWaliKelasOnly()) {
            return false;
        }

        return $this->pengajarMapel()->exists();
    }
}
