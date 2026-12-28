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

    public function hasFinalRapor(): bool
    {
        return Rapor::where('status', \App\Enums\StatusRapor::Final)
            ->whereHas('anggotaKelas', fn ($q) => $q->where('santri_id', $this->id))
            ->exists();
    }

    public function deleteRestrictionReason(): ?string
    {
        if ($this->hasFinalRapor()) {
            return 'Santri memiliki rapor berstatus Final yang terkunci. Buka kunci rapornya terlebih dahulu di menu Rapor & Buka Kunci jika memang ingin menghapus permanen.';
        }

        return null;
    }

    public function deletePermanently(): void
    {
        \Illuminate\Support\Facades\DB::transaction(function (): void {
            $anggotaIds = $this->anggotaKelas()->pluck('id');

            if ($anggotaIds->isNotEmpty()) {
                $raporIds = Rapor::whereIn('anggota_kelas_id', $anggotaIds)->pluck('id');
                if ($raporIds->isNotEmpty()) {
                    LogBukaKunci::whereIn('rapor_id', $raporIds)->delete();
                    CapaianTahfidz::whereIn('rapor_id', $raporIds)->delete();
                    Nilai::whereIn('rapor_id', $raporIds)->delete();
                    Rapor::whereIn('id', $raporIds)->delete();
                }

                $this->anggotaKelas()->delete();
            }

            $this->ujianTahfidz()->delete();
            $this->syahadah()->delete();
            $this->delete();
        });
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
