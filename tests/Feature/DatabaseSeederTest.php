<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\User\Domain\Enums\UserRole;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_seeding_twice_keeps_a_single_development_user(): void
    {
        Storage::fake('local');

        $this->seed();
        $this->seed();

        $this->assertSame(1, User::query()->where('email', 'test@example.com')->count());
        $this->assertSame(1, User::query()->where('email', 'admin1@example.com')->count());
        $this->assertSame(1, User::query()->where('email', 'admin2@example.com')->count());

        $user = User::query()->where('email', 'test@example.com')->first();
        $admin1 = User::query()->where('email', 'admin1@example.com')->first();
        $admin2 = User::query()->where('email', 'admin2@example.com')->first();

        $this->assertNotNull($user);
        $this->assertSame(UserRole::User, $user->role);
        $this->assertFalse($user->isAdmin());
        $this->assertSame(UserRole::AdminLevel1, $admin1?->role);
        $this->assertSame(UserRole::AdminLevel2, $admin2?->role);
        $this->assertSame(2, $user->tickets()->count());
    }
}
