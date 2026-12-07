<?php

namespace App\Http\Requests\Counter;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterTripsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->operator_id !== null;
    }

    public function rules(): array
    {
        return [
            'date' => ['nullable', 'date'],
            'route_id' => ['nullable', 'integer'],
            'bus_type' => ['nullable', Rule::in(['ac', 'non_ac', 'sleeper', 'double_decker'])],
            'search' => ['nullable', 'string', 'max:100'],
        ];
    }
}
