<?php

namespace Tests\Feature\Notification;

use App\Models\User;
use App\Modules\Notification\Notifications\TicketApprovedNotification;
use App\Modules\Notification\Notifications\TicketAwaitingReviewNotification;
use App\Modules\Notification\Notifications\TicketRejectedNotification;
use App\Modules\Ticket\Domain\Models\Ticket;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApprovalNotificationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_level_1_approval_notifies_the_ticket_owner(): void
    {
        Notification::fake();
        $owner = User::factory()->create();
        $ticket = Ticket::factory()->for($owner)->create();
        Sanctum::actingAs(User::factory()->adminLevel1()->create());

        $this->postJson('/api/v1/tickets/'.$ticket->id.'/approve')->assertOk();

        Notification::assertSentTo($owner, TicketApprovedNotification::class);
    }

    public function test_level_1_approval_notifies_level_2_admins(): void
    {
        Notification::fake();
        $owner = User::factory()->create();
        $admin = User::factory()->adminLevel2()->create();
        $ticket = Ticket::factory()->for($owner)->create();
        Sanctum::actingAs(User::factory()->adminLevel1()->create());

        $this->postJson('/api/v1/tickets/'.$ticket->id.'/approve')->assertOk();

        Notification::assertSentTo($admin, TicketAwaitingReviewNotification::class);
    }

    public function test_rejection_notifies_the_ticket_owner(): void
    {
        Notification::fake();
        $owner = User::factory()->create();
        $ticket = Ticket::factory()->for($owner)->create();
        Sanctum::actingAs(User::factory()->adminLevel1()->create());

        $this->postJson('/api/v1/tickets/'.$ticket->id.'/reject', [
            'reason' => 'The attachment is unreadable.',
        ])->assertOk();

        Notification::assertSentTo($owner, TicketRejectedNotification::class);
    }

    public function test_level_2_approval_notifies_the_ticket_owner(): void
    {
        Notification::fake();
        Http::preventStrayRequests();
        Http::fake([
            'external.test/*' => Http::response(['success' => true, 'reference' => 'EXT-NOTE'], 200),
        ]);

        $owner = User::factory()->create();
        $ticket = Ticket::factory()->for($owner)->pendingLevel2()->create();
        Sanctum::actingAs(User::factory()->adminLevel2()->create());

        $this->postJson('/api/v1/tickets/'.$ticket->id.'/approve')->assertOk();

        Notification::assertSentTo($owner, TicketApprovedNotification::class);
    }
}
