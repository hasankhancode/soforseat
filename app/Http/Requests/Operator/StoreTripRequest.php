<?php

namespace App\Http\Requests\Operator;

use App\Models\Trip;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTripRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Trip::class) ?? false;
    }

    public function rules(): array
    {
        $operatorId = $this->user()->operator_id;

        return [
            'route_id' => ['required', 'integer', Rule::exists('routes', 'id')->where('operator_id', $operatorId)],
            'bus_id' => ['required', 'integer', Rule::exists('buses', 'id')->where('operator_id', $operatorId)],
            'departure_at' => ['required', 'date', 'after:now'],
            'arrival_at' => ['required', 'date', 'after:departure_at'],
            'base_fare' => ['required', 'integer', 'min:50', 'max:25000'],
            'boarding_stops' => ['nullable', 'array'],
            'boarding_stops.*.counter_id' => ['required', 'integer', Rule::exists('counters', 'id')->where('operator_id', $operatorId)],
            'boarding_stops.*.stop_time' => ['required', 'date'],
            'dropping_stops' => ['nullable', 'array'],
            'dropping_stops.*.counter_id' => ['required', 'integer', Rule::exists('counters', 'id')->where('operator_id', $operatorId)],
            'dropping_stops.*.stop_time' => ['required', 'date'],
        ];
    }
}
