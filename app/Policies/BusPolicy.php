<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Bus;
use App\Models\User;

class BusPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRole(UserRole::OPERATOR_ADMIN) && $user->operator_id !== null;
    }

    public function create(User $user): bool
    {
        return $user->isRole(UserRole::OPERATOR_ADMIN) && $user->operator_id !== null;
    }

    public function update(User $user, Bus $bus): bool
    {
        return $user->isRole(UserRole::OPERATOR_ADMIN)
            && $user->operator_id !== null
            && (int) $bus->operator_id === (int) $user->operator_id;
    }

    public function delete(User $user, Bus $bus): bool
    {
        return $this->update($user, $bus);
    }
}
