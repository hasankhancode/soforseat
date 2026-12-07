<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Operator;
use App\Models\User;

class OperatorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRole(UserRole::SUPER_ADMIN);
    }

    public function create(User $user): bool
    {
        return $user->isRole(UserRole::SUPER_ADMIN);
    }

    public function update(User $user, Operator $operator): bool
    {
        return $user->isRole(UserRole::SUPER_ADMIN);
    }
}
