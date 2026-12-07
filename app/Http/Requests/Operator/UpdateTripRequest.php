<?php

namespace App\Http\Requests\Operator;

use App\Models\Trip;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTripRequest extends FormRequest
{
    public function authorize(): bool
    {
        $trip = $this->route('trip');

        return $trip instanceof Trip && ($this->user()?->can('update', $trip) ?? false);
    }

    public function rules(): array
    {
        return [
            'departure_at' => ['required', 'date'],
            'arrival_at' => ['required', 'date', 'after:departure_at'],
            'base_fare' => ['required', 'integer', 'min:50', 'max:25000'],
            'status' => ['required', Rule::in(['scheduled', 'boarding', 'departed', 'completed', 'cancelled'])],
        ];
    }
}
