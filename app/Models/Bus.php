<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['operator_id', 'name', 'registration_number', 'bus_type', 'seat_layout_type', 'total_seats', 'seat_map', 'is_active'])]
class Bus extends Model
{
    protected function casts(): array
    {
        return [
            'seat_map' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class);
    }
}
