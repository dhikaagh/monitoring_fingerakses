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
        'status',
        'last_checked_at',
    ];

    protected function casts(): array
    {
        return [
            'last_checked_at' => 'datetime',
        ];
    }

    public function logs(): HasMany
    {
        return $this->hasMany(FingerAccessLog::class);
    }
}
