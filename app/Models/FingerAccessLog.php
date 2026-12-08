<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FingerAccessLog extends Model
{
    // Riwayat hanya menyimpan waktu pengecekan, tanpa created_at/updated_at.
    public $timestamps = false;

    protected $fillable = [
        'finger_access_id',
        'status',
        'checked_at',
    ];

    protected function casts(): array
    {
        return [
            'checked_at' => 'datetime',
        ];
    }

    public function fingerAccess(): BelongsTo
    {
        return $this->belongsTo(FingerAccess::class);
    }
}
