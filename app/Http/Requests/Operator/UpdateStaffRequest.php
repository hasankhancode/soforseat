<?php

namespace App\Http\Requests\Operator;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $staff = $this->route('staff');

        return $user !== null
            && $staff !== null
            && $user->isRole(UserRole::OPERATOR_ADMIN)
            && (int) $staff->operator_id === (int) $user->operator_id
            && $staff->isRole(UserRole::COUNTER_MASTER);
    }

    public function rules(): array
    {
        $operatorId = $this->user()->operator_id;

        return [
            'name' => ['required', 'string', 'max:120'],
            'counter_id' => ['required', 'integer', Rule::exists('counters', 'id')->where('operator_id', $operatorId)],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
