<?php

namespace App\Models;

use App\Enums\StatusRapor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Rapor extends Model
{
    protected $table = 'rapor';

    protected $fillable = [
        'anggota_kelas_id',
        'periode_id',
        'status',
        'sakit',
        'izin',
        'alpa',
        'catatan',
        'difinalisasi_pada',
    ];

    protected function casts(): array
    {
        return [
            'status' => StatusRapor::class,
            'sakit' => 'integer',
            'izin' => 'integer',
            'alpa' => 'integer',
            'difinalisasi_pada' => 'datetime',
        ];
    }

    public function anggotaKelas(): BelongsTo
    {
        return $this->belongsTo(AnggotaKelas::class);
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    public function nilai(): HasMany
    {
        return $this->hasMany(Nilai::class);
    }

    public function capaianTahfidz(): HasOne
    {
        return $this->hasOne(CapaianTahfidz::class);
    }

    public function logBukaKunci(): HasMany
    {
        return $this->hasMany(LogBukaKunci::class)->orderByDesc('created_at');
    }

    public function isFinal(): bool
    {
        return $this->status === StatusRapor::Final;
    }
}
