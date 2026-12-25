<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\User\Domain\Enums\UserRole;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $this->upsertAdmin('admin1@example.com', 'Admin Level 1', UserRole::AdminLevel1);
        $this->upsertAdmin('admin2@example.com', 'Admin Level 2', UserRole::AdminLevel2);
    }

    private function upsertAdmin(string $email, string $name, UserRole $role): void
    {
        $user = User::query()->firstOrNew(['email' => $email]);
        $user->name = $name;
        $user->password = 'Admin@123456';
        $user->role = $role;
        $user->email_verified_at = now();
        $user->save();
    }
}
