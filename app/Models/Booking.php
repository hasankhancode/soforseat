<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'pnr',
    'trip_id',
    'operator_id',
    'user_id',
    'booked_by_user_id',
    'boarding_stop_id',
    'dropping_stop_id',
    'passenger_name',
    'passenger_phone',
    'passenger_email',
    'passenger_gender',
    'subtotal',
    'service_fee',
    'discount_amount',
    'total_amount',
    'status',
    'source',
    'expires_at',
])]
class Booking extends Model
{
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function boardingStop(): BelongsTo
    {
        return $this->belongsTo(TripStop::class, 'boarding_stop_id');
    }

    public function droppingStop(): BelongsTo
    {
        return $this->belongsTo(TripStop::class, 'dropping_stop_id');
    }

    public function seats(): HasMany
    {
        return $this->hasMany(BookingSeat::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
