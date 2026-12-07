<?php

namespace App\Http\Requests\Operator;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\PhoneNormalizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isRole(UserRole::OPERATOR_ADMIN) && $this->user()->operator_id !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'phone' => PhoneNormalizer::normalize($this->input('phone')),
            'email' => $this->filled('email') ? strtolower(trim((string) $this->input('email'))) : null,
        ]);
    }

    public function rules(): array
    {
        $operatorId = $this->user()->operator_id;

        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^01[3-9]\d{8}$/', Rule::unique(User::class, 'phone')],
            'email' => ['nullable', 'string', 'email', 'max:150', Rule::unique(User::class, 'email')],
            'counter_id' => ['required', 'integer', Rule::exists('counters', 'id')->where('operator_id', $operatorId)],
            'password' => ['required', 'string', 'min:8', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid Bangladesh mobile number (e.g. 01711223344).',
        ];
    }
}
