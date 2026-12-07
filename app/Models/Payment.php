<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'booking_id',
    'operator_id',
    'transaction_id',
    'gateway',
    'amount',
    'currency',
    'status',
    'val_id',
    'bank_tran_id',
    'card_type',
    'gateway_payload',
    'paid_at',
])]
class Payment extends Model
{
    protected function casts(): array
    {
        return [
            'gateway_payload' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }
}
