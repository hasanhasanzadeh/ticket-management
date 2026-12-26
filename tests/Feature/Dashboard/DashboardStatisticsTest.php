<?php

namespace Tests\Feature\Dashboard;

use App\Models\User;
use App\Modules\Ticket\Domain\Models\Ticket;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardStatisticsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_user_dashboard_returns_own_ticket_counts(): void
    {
        $user = User::factory()->create();
        Ticket::factory()->for($user)->count(2)->create();
        Ticket::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/dashboard/statistics')
            ->assertOk()
            ->assertJsonPath('data.total_tickets', 2)
            ->assertJsonPath('data.pending_tickets', 2);
    }

    public function test_level_1_dashboard_returns_pending_approvals(): void
    {
        Ticket::factory()->count(3)->create();
        Sanctum::actingAs(User::factory()->adminLevel1()->create());

        $this->getJson('/api/v1/dashboard/statistics')
            ->assertOk()
            ->assertJsonPath('data.pending_level_1', 3);
    }

    public function test_level_2_dashboard_returns_failed_delivery_counts(): void
    {
        Sanctum::actingAs(User::factory()->adminLevel2()->create());

        $this->getJson('/api/v1/dashboard/statistics')
            ->assertOk()
            ->assertJsonPath('data.role', 'ADMIN_LEVEL_2')
            ->assertJsonPath('data.external_service_status.failed', 0)
            ->assertJsonPath('data.pending_level_2', 0);
    }
}
