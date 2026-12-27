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

    public function anggotaKelasTerbaru(): ?AnggotaKelas
    {
        $periodeAktif = Periode::aktif();

        if ($this->relationLoaded('anggotaKelas')) {
            $list = $this->anggotaKelas;
            if ($periodeAktif) {
                $match = $list->first(fn ($ak) => $ak->kelas?->tahun_ajaran_id === $periodeAktif->tahun_ajaran_id);
                if ($match) {
                    return $match;
                }
            }

            return $list->sortByDesc('id')->first();
        }

        $query = $this->anggotaKelas()->with('kelas.tahunAjaran');
        if ($periodeAktif) {
            $match = (clone $query)
                ->whereHas('kelas', fn ($q) => $q->where('tahun_ajaran_id', $periodeAktif->tahun_ajaran_id))
                ->first();
            if ($match) {
                return $match;
            }
        }

        return $query->orderByDesc('id')->first();
    }

    public function namaKelasSekarang(): ?string
    {
        return $this->anggotaKelasTerbaru()?->kelas?->nama;
    }
}
