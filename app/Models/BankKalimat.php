<?php

namespace App\Models;

use App\Enums\KategoriKalimat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankKalimat extends Model
{
    protected $table = 'bank_kalimat';

    public $timestamps = false;

    protected $fillable = [
        'profil_lembaga_id',
        'kategori',
        'kalimat',
    ];

    protected function casts(): array
    {
        return [
            'kategori' => KategoriKalimat::class,
        ];
    }

    public function profilLembaga(): BelongsTo
    {
        return $this->belongsTo(ProfilLembaga::class);
    }
}
