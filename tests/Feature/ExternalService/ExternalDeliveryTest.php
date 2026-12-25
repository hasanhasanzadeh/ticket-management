<?php

namespace Tests\Feature\ExternalService;

use App\Modules\ExternalService\Application\Services\ExternalTicketService;
use App\Modules\ExternalService\Domain\Enums\ExternalDeliveryStatus;
use App\Modules\ExternalService\Domain\Models\ExternalDelivery;
use App\Modules\ExternalService\Infrastructure\Jobs\SendTicketToExternalServiceJob;
use App\Modules\Ticket\Domain\Enums\TicketStatus;
use App\Modules\Ticket\Domain\Models\Ticket;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExternalDeliveryTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_http_failure_marks_ticket_failed_and_schedules_retry_in_one_hour(): void
    {
        $this->freezeTime();
        Http::preventStrayRequests();
        Http::fake([
            'external.test/*' => Http::response(['message' => 'nope'], 500),
        ]);

        [$ticket, $delivery] = $this->pendingDelivery();

        app(ExternalTicketService::class)->processTicket($ticket->id);

        $ticket->refresh();
        $delivery->refresh();

        $this->assertSame(TicketStatus::WebServiceFailed, $ticket->status);
        $this->assertSame(ExternalDeliveryStatus::Failed, $delivery->status);
        $this->assertNotNull($delivery->next_retry_at);
        $this->assertSame(now()->addHour()->toDateTimeString(), $delivery->next_retry_at->toDateTimeString());
        $this->assertDatabaseHas('external_service_logs', [
            'ticket_id' => $ticket->id,
            'http_status' => 500,
            'status' => 'FAILED',
        ]);
    }

    public function test_connection_timeout_is_logged_as_transport_failure(): void
    {
        Http::preventStrayRequests();
        Http::fake(function () {
            throw new ConnectionException('Connection timed out.');
        });

        [$ticket] = $this->pendingDelivery();

        app(ExternalTicketService::class)->processTicket($ticket->id);

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => TicketStatus::WebServiceFailed->value,
        ]);
        $this->assertDatabaseHas('external_service_logs', [
            'ticket_id' => $ticket->id,
            'status' => 'FAILED',
        ]);
    }

    public function test_duplicate_processing_does_not_create_second_delivery(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'external.test/*' => Http::response(['success' => true, 'reference' => 'EXT-999'], 200),
        ]);

        [$ticket] = $this->pendingDelivery();

        app(ExternalTicketService::class)->processTicket($ticket->id);
        app(ExternalTicketService::class)->processTicket($ticket->id);

        $this->assertSame(1, ExternalDelivery::query()->where('ticket_id', $ticket->id)->count());
        $this->assertSame(1, $ticket->externalLogs()->count());
        $this->assertSame(TicketStatus::Completed, $ticket->fresh()->status);
    }

    public function test_job_is_dispatched_for_due_failed_delivery_after_retry_window(): void
    {
        $this->freezeTime();
        [$ticket, $delivery] = $this->pendingDelivery();
        $delivery->update([
            'status' => ExternalDeliveryStatus::Failed,
            'next_retry_at' => now()->subMinute(),
        ]);
        $ticket->update(['status' => TicketStatus::WebServiceFailed]);

        Http::preventStrayRequests();
        Http::fake([
            'external.test/*' => Http::response(['success' => true, 'reference' => 'EXT-RETRY'], 200),
        ]);

        SendTicketToExternalServiceJob::dispatchSync($ticket->id);

        $this->assertSame(TicketStatus::Completed, $ticket->fresh()->status);
    }

    /**
     * @return array{0: Ticket, 1: ExternalDelivery}
     */
    private function pendingDelivery(): array
    {
        $ticket = Ticket::factory()->pendingWebService()->create();
        $delivery = ExternalDelivery::query()->create([
            'ticket_id' => $ticket->id,
            'idempotency_key' => 'ticket-'.$ticket->id,
            'status' => ExternalDeliveryStatus::Pending,
            'attempts' => 0,
            'next_retry_at' => now(),
        ]);

        return [$ticket, $delivery];
    }
}
