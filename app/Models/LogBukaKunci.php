<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogBukaKunci extends Model
{
    protected $table = 'log_buka_kunci';

    public $timestamps = false;

    protected $fillable = [
        'rapor_id',
        'user_id',
        'alasan',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function rapor(): BelongsTo
    {
        return $this->belongsTo(Rapor::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
