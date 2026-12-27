<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengajarMapel extends Model
{
    protected $table = 'pengajar_mapel';

    protected $fillable = [
        'ustadz_id',
        'kelas_id',
        'komponen_id',
    ];

    public function ustadz(): BelongsTo
    {
        return $this->belongsTo(Ustadz::class);
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function komponen(): BelongsTo
    {
        return $this->belongsTo(Komponen::class);
    }
}
