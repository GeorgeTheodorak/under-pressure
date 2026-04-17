<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceCheckIn extends Model
{
    protected $fillable = [
        'user_id',
        'attendance_qr_token_id',
        'check_in_date',
        'checked_in_at',
    ];

    protected function casts(): array
    {
        return [
            'check_in_date' => 'date',
            'checked_in_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function qrToken(): BelongsTo
    {
        return $this->belongsTo(AttendanceQrToken::class, 'attendance_qr_token_id');
    }
}
