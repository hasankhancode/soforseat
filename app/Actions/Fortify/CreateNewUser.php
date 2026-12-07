<?php

namespace App\Actions\Fortify;

use App\Enums\UserRole;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Support\PhoneNormalizer;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    public function create(array $input): User
    {
        $normalized = [
            ...$input,
            'phone' => PhoneNormalizer::normalize($input['phone'] ?? null),
            'email' => isset($input['email']) && trim((string) $input['email']) !== ''
                ? strtolower(trim((string) $input['email']))
                : null,
        ];

        $formRequest = new RegisterRequest();

        $validated = Validator::make(
            $normalized,
            $formRequest->rules(),
            $formRequest->messages(),
        )->validate();

        return User::create([
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'password' => $validated['password'],
            'role' => UserRole::PASSENGER,
            'is_active' => true,
        ]);
    }
}
