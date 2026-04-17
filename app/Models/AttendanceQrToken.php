<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceQrToken extends Model
{
    protected $fillable = [
        'label',
        'token',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function checkIns(): HasMany
    {
        return $this->hasMany(AttendanceCheckIn::class);
    }

    public static function generateTokenString(): string
    {
        return bin2hex(random_bytes(32));
    }
}
