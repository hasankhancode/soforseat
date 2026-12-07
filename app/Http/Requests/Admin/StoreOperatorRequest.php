<?php

namespace App\Http\Requests\Admin;

use App\Concerns\PasswordValidationRules;
use App\Models\Operator;
use App\Models\User;
use App\Support\PhoneNormalizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreOperatorRequest extends FormRequest
{
    use PasswordValidationRules;

    public function authorize(): bool
    {
        return $this->user()?->can('create', Operator::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $name = trim((string) $this->input('name'));

        $this->merge([
            'name' => $name,
            'slug' => Str::slug($name),
            'phone' => PhoneNormalizer::normalize($this->input('phone')),
            'email' => $this->filled('email') ? strtolower(trim((string) $this->input('email'))) : null,
            'admin_phone' => PhoneNormalizer::normalize($this->input('admin_phone')),
            'admin_email' => $this->filled('admin_email') ? strtolower(trim((string) $this->input('admin_email'))) : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:160', Rule::unique(Operator::class, 'slug')],
            'trade_license' => ['nullable', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^01[3-9]\d{8}$/'],
            'email' => ['nullable', 'string', 'email', 'max:150'],
            'commission_rate' => ['required', 'numeric', 'min:0', 'max:50'],
            'status' => ['required', Rule::in(['pending', 'approved', 'suspended'])],
            'admin_name' => ['required', 'string', 'max:120'],
            'admin_phone' => ['required', 'string', 'regex:/^01[3-9]\d{8}$/', Rule::unique(User::class, 'phone')],
            'admin_email' => ['nullable', 'string', 'email', 'max:150', Rule::unique(User::class, 'email')],
            'admin_password' => ['required', 'string', 'min:8', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid Bangladesh mobile number (e.g. 01711223344).',
            'admin_phone.regex' => 'Enter a valid Bangladesh mobile number for the operator admin.',
        ];
    }
}
