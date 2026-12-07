<?php

namespace App\Http\Requests\Operator;

use App\Models\Bus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $bus = $this->route('bus');

        return $bus instanceof Bus && ($this->user()?->can('update', $bus) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'registration_number' => strtoupper(trim((string) $this->input('registration_number'))),
            'last_row_five' => $this->boolean('last_row_five', false),
            'is_active' => $this->boolean('is_active', true),
        ]);
    }

    public function rules(): array
    {
        $busId = $this->route('bus')?->id;

        return [
            'name' => ['required', 'string', 'max:120'],
            'registration_number' => ['required', 'string', 'max:50', Rule::unique(Bus::class, 'registration_number')->ignore($busId)],
            'bus_type' => ['required', Rule::in(['ac', 'non_ac', 'sleeper', 'double_decker'])],
            'seat_layout_type' => ['required', Rule::in(['2x2', '2x1', '1x2'])],
            'rows' => ['required', 'integer', 'min:5', 'max:15'],
            'last_row_five' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }
}
