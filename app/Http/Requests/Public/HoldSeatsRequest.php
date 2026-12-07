<?php

namespace App\Http\Requests\Public;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HoldSeatsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isRole(UserRole::PASSENGER) ?? false;
    }

    public function rules(): array
    {
        $tripId = $this->route('trip')?->id;

        return [
            'seat_numbers' => ['required', 'array', 'min:1', 'max:4'],
            'seat_numbers.*' => ['required', 'string', 'max:10', 'distinct'],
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
            'seat_numbers.required' => 'Please select at least 1 seat.',
            'seat_numbers.max' => 'You can select up to 4 seats per booking.',
        ];
    }
}
