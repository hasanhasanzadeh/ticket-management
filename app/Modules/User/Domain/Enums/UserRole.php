<?php

namespace App\Modules\User\Domain\Enums;

enum UserRole: string
{
    case User = 'USER';
    case AdminLevel1 = 'ADMIN_LEVEL_1';
    case AdminLevel2 = 'ADMIN_LEVEL_2';

    public function isAdmin(): bool
    {
        return $this === self::AdminLevel1 || $this === self::AdminLevel2;
    }
}
