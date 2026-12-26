<?php

namespace Tests\Feature\ExternalService;

use App\Modules\ExternalService\Domain\Enums\ExternalDeliveryStatus;
use App\Modules\ExternalService\Domain\Models\ExternalDelivery;
use App\Modules\Ticket\Domain\Enums\TicketStatus;
use App\Modules\Ticket\Domain\Models\Ticket;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DispatchDueDeliveriesTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_scheduler_retries_due_failed_deliveries(): void
    {
        $this->freezeTime();
        Http::preventStrayRequests();
        Http::fake([
            'external.test/*' => Http::response(['success' => true, 'reference' => 'EXT-SCHED'], 200),
        ]);

        $ticket = Ticket::factory()->create([
            'status' => TicketStatus::WebServiceFailed,
            'next_retry_at' => now()->subMinute(),
        ]);
        ExternalDelivery::query()->create([
            'ticket_id' => $ticket->id,
            'idempotency_key' => 'ticket-'.$ticket->id,
            'status' => ExternalDeliveryStatus::Failed,
            'attempts' => 1,
            'next_retry_at' => now()->subMinute(),
            'last_error' => 'External service returned HTTP 500.',
        ]);

        $this->artisan('tickets:dispatch-due-deliveries')->assertSuccessful();

        $this->assertSame(TicketStatus::Completed, $ticket->fresh()->status);
        $this->assertDatabaseHas('external_deliveries', [
            'ticket_id' => $ticket->id,
            'status' => ExternalDeliveryStatus::Sent->value,
        ]);
    }

    public function test_scheduler_does_not_retry_failed_deliveries_before_the_retry_window(): void
    {
        $this->freezeTime();
        Http::preventStrayRequests();
        Http::fake();

        $ticket = Ticket::factory()->create([
            'status' => TicketStatus::WebServiceFailed,
            'next_retry_at' => now()->addHour(),
        ]);
        ExternalDelivery::query()->create([
            'ticket_id' => $ticket->id,
            'idempotency_key' => 'ticket-'.$ticket->id,
            'status' => ExternalDeliveryStatus::Failed,
            'attempts' => 1,
            'next_retry_at' => now()->addHour(),
            'last_error' => 'External service returned HTTP 500.',
        ]);

        $this->artisan('tickets:dispatch-due-deliveries')->assertSuccessful();

        Http::assertNothingSent();
        $this->assertSame(TicketStatus::WebServiceFailed, $ticket->fresh()->status);
    }
}
