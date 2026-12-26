<?php

namespace Tests\Feature\Approval;

use App\Models\User;
use App\Modules\ExternalService\Domain\Models\ExternalDelivery;
use App\Modules\Ticket\Domain\Enums\TicketStatus;
use App\Modules\Ticket\Domain\Models\Ticket;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApprovalWorkflowTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_level_1_admin_can_approve_pending_level_1_ticket(): void
    {
        $ticket = Ticket::factory()->create();
        Sanctum::actingAs(User::factory()->adminLevel1()->create());

        $this->postJson('/api/v1/tickets/'.$ticket->id.'/approve')
            ->assertOk()
            ->assertJsonPath('data.status', TicketStatus::PendingLevel2->value);

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => TicketStatus::PendingLevel2->value,
        ]);
    }

    public function test_level_1_admin_cannot_approve_pending_level_2_ticket(): void
    {
        $ticket = Ticket::factory()->pendingLevel2()->create();
        Sanctum::actingAs(User::factory()->adminLevel1()->create());

        $this->postJson('/api/v1/tickets/'.$ticket->id.'/approve')
            ->assertForbidden();
    }

    public function test_rejection_requires_a_reason(): void
    {
        $ticket = Ticket::factory()->create();
        Sanctum::actingAs(User::factory()->adminLevel1()->create());

        $this->postJson('/api/v1/tickets/'.$ticket->id.'/reject', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reason']);
    }

    public function test_level_1_admin_can_reject_with_reason(): void
    {
        $ticket = Ticket::factory()->create();
        Sanctum::actingAs(User::factory()->adminLevel1()->create());

        $this->postJson('/api/v1/tickets/'.$ticket->id.'/reject', [
            'reason' => 'Incomplete documentation.',
        ])->assertOk()
            ->assertJsonPath('data.status', TicketStatus::Rejected->value)
            ->assertJsonPath('data.rejection_reason', 'Incomplete documentation.');
    }

    public function test_level_2_approval_creates_outbox_record_and_sends_ticket(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'external.test/*' => Http::response(['success' => true, 'reference' => 'EXT-123'], 200),
        ]);

        $ticket = Ticket::factory()->pendingLevel2()->create();
        Sanctum::actingAs(User::factory()->adminLevel2()->create());

        $this->postJson('/api/v1/tickets/'.$ticket->id.'/approve')
            ->assertOk();

        $this->assertDatabaseHas('external_deliveries', [
            'ticket_id' => $ticket->id,
            'idempotency_key' => 'ticket-'.$ticket->id,
        ]);
        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => TicketStatus::Completed->value,
            'external_reference' => 'EXT-123',
        ]);
        $this->assertSame(1, ExternalDelivery::query()->where('ticket_id', $ticket->id)->count());
    }

    public function test_bulk_approval_rolls_back_when_one_ticket_is_invalid(): void
    {
        $valid = Ticket::factory()->create();
        $invalid = Ticket::factory()->pendingLevel2()->create();
        Sanctum::actingAs(User::factory()->adminLevel1()->create());

        $this->postJson('/api/v1/tickets/bulk-approve', [
            'ticket_ids' => [$valid->id, $invalid->id],
        ])->assertForbidden();

        $this->assertDatabaseHas('tickets', [
            'id' => $valid->id,
            'status' => TicketStatus::PendingLevel1->value,
        ]);
    }

    public function test_level_1_admin_can_bulk_approve_pending_tickets(): void
    {
        $first = Ticket::factory()->create();
        $second = Ticket::factory()->create();
        Sanctum::actingAs(User::factory()->adminLevel1()->create());

        $this->postJson('/api/v1/tickets/bulk-approve', [
            'ticket_ids' => [$first->id, $second->id],
        ])->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame(TicketStatus::PendingLevel2, $first->fresh()->status);
        $this->assertSame(TicketStatus::PendingLevel2, $second->fresh()->status);
    }

    public function test_level_2_admin_can_reject_pending_level_2_ticket(): void
    {
        $ticket = Ticket::factory()->pendingLevel2()->create();
        Sanctum::actingAs(User::factory()->adminLevel2()->create());

        $this->postJson('/api/v1/tickets/'.$ticket->id.'/reject', [
            'reason' => 'Budget is not approved.',
        ])->assertOk()
            ->assertJsonPath('data.status', TicketStatus::Rejected->value);
    }

    public function test_user_cannot_approve_ticket(): void
    {
        $ticket = Ticket::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/tickets/'.$ticket->id.'/approve')
            ->assertForbidden();
    }
}
