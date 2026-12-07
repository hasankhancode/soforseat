<?php

namespace App\Http\Requests\Public;

use App\Enums\UserRole;
use App\Support\PhoneNormalizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InitiatePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $booking = $this->route('booking');
        $user = $this->user();

        return $booking
            && ($user?->isRole(UserRole::PASSENGER) ?? false)
            && ($user?->can('view', $booking) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'passenger_name' => trim((string) $this->input('passenger_name')),
            'passenger_phone' => PhoneNormalizer::normalize($this->input('passenger_phone')),
            'passenger_email' => $this->filled('passenger_email')
                ? strtolower(trim((string) $this->input('passenger_email')))
                : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'passenger_name' => ['required', 'string', 'max:120'],
            'passenger_phone' => ['required', 'string', 'regex:/^01[3-9]\d{8}$/'],
            'passenger_email' => ['nullable', 'string', 'email', 'max:150'],
            'passenger_gender' => ['nullable', Rule::in(['male', 'female', 'other'])],
        ];
    }

    public function messages(): array
    {
        return [
            'passenger_phone.regex' => 'Enter a valid Bangladesh mobile number (e.g. 01711223344).',
        ];
    }
}
