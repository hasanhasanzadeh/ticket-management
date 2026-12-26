<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewProfile(User $user, User $profile): bool
    {
        return $user->id === $profile->id || $user->isAdmin();
    }

    public function updateProfile(User $user, User $profile): bool
    {
        return $user->id === $profile->id;
    }
}
