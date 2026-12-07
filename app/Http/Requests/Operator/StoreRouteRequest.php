<?php

namespace App\Http\Requests\Operator;

use App\Models\Route;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRouteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Route::class) ?? false;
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
            'origin_location_id' => ['required', 'integer', Rule::exists('locations', 'id')->where('is_active', true)],
            'destination_location_id' => [
                'required',
                'integer',
                'different:origin_location_id',
                Rule::exists('locations', 'id')->where('is_active', true),
            ],
            'distance_km' => ['nullable', 'integer', 'min:1', 'max:2000'],
            'estimated_duration_minutes' => ['nullable', 'integer', 'min:10', 'max:2880'],
            'is_active' => ['boolean'],
        ];
    }
}
