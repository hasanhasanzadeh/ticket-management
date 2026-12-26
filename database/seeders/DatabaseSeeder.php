<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\User\Domain\Enums\UserRole;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(AdminUserSeeder::class);

        $user = User::query()->firstOrNew(['email' => 'test@example.com']);
        $user->name = 'Test User';
        $user->password = 'password';
        $user->role = UserRole::User;
        $user->email_verified_at = now();
        $user->save();

        $this->call(SampleTicketSeeder::class);
    }
}
