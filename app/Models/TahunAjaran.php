<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TahunAjaran extends Model
{
    protected $table = 'tahun_ajaran';

    protected $fillable = [
        'nama',
    ];

    public function periode(): HasMany
    {
        return $this->hasMany(Periode::class);
    }

    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class);
    }

    public function deleteRestrictionReason(): ?string
    {
        $jumlahPeriode = $this->periode()->count();
        $jumlahKelas = $this->kelas()->count();

        if ($jumlahPeriode > 0 || $jumlahKelas > 0) {
            $parts = [];
            if ($jumlahPeriode > 0) {
                $parts[] = "{$jumlahPeriode} periode";
            }
            if ($jumlahKelas > 0) {
                $parts[] = "{$jumlahKelas} kelas";
            }

            return 'Tahun ajaran tidak dapat dihapus karena masih memiliki ' . implode(' dan ', $parts) . '. Hapus atau pindahkan data terkait terlebih dahulu.';
        }

        return null;
    }
}
