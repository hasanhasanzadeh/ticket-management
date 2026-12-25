<?php

namespace App\Modules\User\Application\Actions;

use App\Models\User;
use App\Modules\User\Application\DTOs\RegisterUserData;
use App\Modules\User\Domain\Enums\UserRole;

class RegisterUserAction
{
    public function handle(RegisterUserData $data): User
    {
        $user = new User;
        $user->name = $data->name;
        $user->email = $data->email;
        $user->password = $data->password;
        $user->role = UserRole::User;
        $user->save();

        return $user;
    }
}
