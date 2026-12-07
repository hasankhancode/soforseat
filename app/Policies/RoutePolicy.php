<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Route;
use App\Models\User;

class RoutePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRole(UserRole::OPERATOR_ADMIN) && $user->operator_id !== null;
    }

    public function create(User $user): bool
    {
        return $user->isRole(UserRole::OPERATOR_ADMIN) && $user->operator_id !== null;
    }

    public function update(User $user, Route $route): bool
    {
        return $user->isRole(UserRole::OPERATOR_ADMIN)
            && $user->operator_id !== null
            && (int) $route->operator_id === (int) $user->operator_id;
    }

    public function delete(User $user, Route $route): bool
    {
        return $this->update($user, $route);
    }
}
