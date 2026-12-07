<?php

namespace App\Http\Requests\Counter;

use App\Support\PhoneNormalizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCounterBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $trip = $this->route('trip');

        return $user !== null
            && $trip !== null
            && (int) $trip->operator_id === (int) $user->operator_id;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'passenger_name' => trim((string) $this->input('passenger_name')),
            'passenger_phone' => PhoneNormalizer::normalize($this->input('passenger_phone')),
        ]);
    }

    public function rules(): array
    {
        $tripId = $this->route('trip')?->id;

        return [
            'seat_numbers' => ['required', 'array', 'min:1', 'max:8'],
            'seat_numbers.*' => ['required', 'string', 'max:10', 'distinct'],
            'passenger_name' => ['required', 'string', 'max:120'],
            'passenger_phone' => ['required', 'string', 'regex:/^01[3-9]\d{8}$/'],
            'boarding_stop_id' => [
                'nullable',
                'integer',
                Rule::exists('trip_stops', 'id')->where('trip_id', $tripId)->where('type', 'boarding'),
            ],
            'dropping_stop_id' => [
                'nullable',
                'integer',
                Rule::exists('trip_stops', 'id')->where('trip_id', $tripId)->where('type', 'dropping'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'seat_numbers.required' => 'Select at least 1 seat to issue a counter ticket.',
            'passenger_phone.regex' => 'Enter a valid Bangladesh mobile number (e.g. 01711223344).',
        ];
    }
}
