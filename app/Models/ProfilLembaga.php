<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProfilLembaga extends Model
{
    protected $table = 'profil_lembaga';

    protected $fillable = [
        'nama',
        'alamat',
        'logo',
        'pimpinan',
    ];

    public function skalaPredikat(): HasMany
    {
        return $this->hasMany(SkalaPredikat::class)->orderByDesc('nilai_minimal');
    }

    public function bankKalimat(): HasMany
    {
        return $this->hasMany(BankKalimat::class);
    }
}
