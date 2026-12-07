<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Counter;
use App\Models\User;

class CounterPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRole(UserRole::OPERATOR_ADMIN) && $user->operator_id !== null;
    }

    public function create(User $user): bool
    {
        return $user->isRole(UserRole::OPERATOR_ADMIN) && $user->operator_id !== null;
    }

    public function update(User $user, Counter $counter): bool
    {
        return $user->isRole(UserRole::OPERATOR_ADMIN)
            && $user->operator_id !== null
            && (int) $counter->operator_id === (int) $user->operator_id;
    }

    public function delete(User $user, Counter $counter): bool
    {
        return $this->update($user, $counter);
    }
}
