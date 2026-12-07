<?php

namespace App\Http\Requests\Operator;

use App\Models\Route;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRouteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $route = $this->route('route');

        return $route instanceof Route && ($this->user()?->can('update', $route) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active', true),
        ]);
    }

    public function rules(): array
    {
        return [
            'origin_location_id' => ['required', 'integer', Rule::exists('locations', 'id')],
            'destination_location_id' => ['required', 'integer', 'different:origin_location_id', Rule::exists('locations', 'id')],
            'distance_km' => ['nullable', 'integer', 'min:1', 'max:2000'],
            'estimated_duration_minutes' => ['nullable', 'integer', 'min:10', 'max:2880'],
            'is_active' => ['boolean'],
        ];
    }
}
