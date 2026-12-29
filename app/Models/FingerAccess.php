<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FingerAccess extends Model
{
    protected $fillable = [
        'unit',
        'kode_ruangan',
        'nama_ruangan',
        'ip_address',
        'port',
        'status',
        'last_checked_at',
    ];

    protected $attributes = [
        'port' => 4370,
    ];

    protected function casts(): array
    {
        return [
            'port' => 'integer',
            'last_checked_at' => 'datetime',
        ];
    }

    public function logs(): HasMany
    {
        return $this->hasMany(FingerAccessLog::class);
    }
}
