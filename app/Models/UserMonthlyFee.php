<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserMonthlyFee extends Model
{
    protected $table = 'user_monthly_fees';

    protected $fillable = [
        'user_id',
        'year_month',
        'is_paid',
        'amount',
    ];

    protected function casts(): array
    {
        return [
            'year_month' => 'date',
            'is_paid' => 'boolean',
            'amount' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
