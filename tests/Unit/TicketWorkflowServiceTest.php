<?php

namespace Tests\Unit;

use App\Exceptions\BusinessException;
use App\Models\User;
use App\Modules\Approval\Application\Services\TicketWorkflowService;
use App\Modules\Approval\Domain\Enums\ApprovalAction;
use App\Modules\ExternalService\Domain\Enums\ExternalDeliveryStatus;
use App\Modules\Ticket\Domain\Enums\TicketStatus;
use App\Modules\Ticket\Domain\Models\Ticket;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class TicketWorkflowServiceTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_level_1_approval_moves_ticket_to_level_2(): void
    {
        $ticket = Ticket::factory()->create();
        $admin = User::factory()->adminLevel1()->create();

        $updated = app(TicketWorkflowService::class)->approve($ticket, $admin);

        $this->assertSame(TicketStatus::PendingLevel2, $updated->status);
        $this->assertDatabaseHas('ticket_status_histories', [
            'ticket_id' => $ticket->id,
            'actor_id' => $admin->id,
            'action' => ApprovalAction::Approve->value,
            'to_status' => TicketStatus::PendingLevel2->value,
        ]);
    }

    public function test_level_2_approval_enqueues_external_delivery(): void
    {
        $ticket = Ticket::factory()->pendingLevel2()->create();
        $admin = User::factory()->adminLevel2()->create();

        $updated = app(TicketWorkflowService::class)->approve($ticket, $admin);

        $this->assertSame(TicketStatus::PendingWebService, $updated->status);
        $this->assertDatabaseHas('external_deliveries', [
            'ticket_id' => $ticket->id,
            'idempotency_key' => 'ticket-'.$ticket->id,
            'status' => ExternalDeliveryStatus::Pending->value,
        ]);
    }

    public function test_level_1_admin_cannot_approve_level_2_ticket(): void
    {
        $ticket = Ticket::factory()->pendingLevel2()->create();
        $admin = User::factory()->adminLevel1()->create();

        $this->expectException(BusinessException::class);

        app(TicketWorkflowService::class)->approve($ticket, $admin);
    }

    public function test_rejection_stores_reason_and_marks_ticket_rejected(): void
    {
        $ticket = Ticket::factory()->create();
        $admin = User::factory()->adminLevel1()->create();

        $updated = app(TicketWorkflowService::class)->reject($ticket, $admin, 'Missing invoice.');

        $this->assertSame(TicketStatus::Rejected, $updated->status);
        $this->assertSame('Missing invoice.', $updated->rejection_reason);
    }
}
