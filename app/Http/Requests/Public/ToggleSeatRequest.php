<?php

namespace App\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;

class ToggleSeatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'seat_number' => strtoupper(trim((string) $this->input('seat_number'))),
        ]);
    }

    public function rules(): array
    {
        return [
            'seat_number' => ['required', 'string', 'max:10'],
        ];
    }
}
