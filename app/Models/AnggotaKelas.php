<?php

namespace App\Models;

use App\Enums\KeputusanKenaikan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AnggotaKelas extends Model
{
    protected $table = 'anggota_kelas';

    protected $fillable = [
        'kelas_id',
        'santri_id',
        'keputusan',
    ];

    protected function casts(): array
    {
        return [
            'keputusan' => KeputusanKenaikan::class,
        ];
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class);
    }

    public function rapor(): HasMany
    {
        return $this->hasMany(Rapor::class);
    }

    public function hasFinalRaporPeriodeBerjalan(): bool
    {
        $periodeAktif = Periode::aktif();

        if ($periodeAktif) {
            return $this->rapor()
                ->where('periode_id', $periodeAktif->id)
                ->where('status', \App\Enums\StatusRapor::Final)
                ->exists();
        }

        return $this->rapor()
            ->where('status', \App\Enums\StatusRapor::Final)
            ->exists();
    }

    public function deleteWithDraftRapor(): void
    {
        \Illuminate\Support\Facades\DB::transaction(function (): void {
            if ($this->rapor()->where('status', \App\Enums\StatusRapor::Final)->exists()) {
                throw new \RuntimeException('Santri tidak dapat dihapus dari kelas karena memiliki rapor berstatus Final.');
            }

            $raporIds = $this->rapor()->pluck('id');
            if ($raporIds->isNotEmpty()) {
                LogBukaKunci::whereIn('rapor_id', $raporIds)->delete();
                CapaianTahfidz::whereIn('rapor_id', $raporIds)->delete();
                Nilai::whereIn('rapor_id', $raporIds)->delete();
                Rapor::whereIn('id', $raporIds)->delete();
            }

            $this->delete();
        });
    }
}
