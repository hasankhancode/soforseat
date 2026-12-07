<?php

namespace App\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchTripsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'from' => ['required', 'integer', Rule::exists('locations', 'id')->where('is_active', true)],
            'to' => ['required', 'integer', 'different:from', Rule::exists('locations', 'id')->where('is_active', true)],
            'date' => ['required', 'date', 'after_or_equal:today'],
            'bus_type' => ['nullable', Rule::in(['ac', 'non_ac', 'sleeper', 'double_decker'])],
            'operator_id' => ['nullable', 'integer', Rule::exists('operators', 'id')->where('status', 'approved')],
        ];
    }

    public function messages(): array
    {
        return [
            'to.different' => 'Destination must be different from origin.',
        ];
    }
}
