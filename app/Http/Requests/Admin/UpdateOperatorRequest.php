<?php

namespace App\Http\Requests\Admin;

use App\Models\Operator;
use App\Support\PhoneNormalizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateOperatorRequest extends FormRequest
{
    public function authorize(): bool
    {
        $operator = $this->route('operator');

        return $operator instanceof Operator && ($this->user()?->can('update', $operator) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $name = trim((string) $this->input('name'));

        $this->merge([
            'name' => $name,
            'slug' => Str::slug($name),
            'phone' => PhoneNormalizer::normalize($this->input('phone')),
            'email' => $this->filled('email') ? strtolower(trim((string) $this->input('email'))) : null,
        ]);
    }

    public function rules(): array
    {
        $operatorId = $this->route('operator')?->id;

        return [
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:160', Rule::unique(Operator::class, 'slug')->ignore($operatorId)],
            'trade_license' => ['nullable', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^01[3-9]\d{8}$/'],
            'email' => ['nullable', 'string', 'email', 'max:150'],
            'commission_rate' => ['required', 'numeric', 'min:0', 'max:50'],
            'status' => ['required', Rule::in(['pending', 'approved', 'suspended'])],
        ];
    }
}
