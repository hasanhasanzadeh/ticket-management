<?php

namespace Tests\Feature\ExternalService;

use App\Models\User;
use App\Modules\ExternalService\Domain\Enums\ExternalDeliveryStatus;
use App\Modules\ExternalService\Domain\Models\ExternalDelivery;
use App\Modules\Ticket\Domain\Enums\TicketStatus;
use App\Modules\Ticket\Domain\Models\Ticket;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FailedDeliveryManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_level_2_admin_can_list_failed_deliveries(): void
    {
        [$failed] = $this->failedDelivery('Printer jam');
        [$otherFailed] = $this->failedDelivery('VPN issue');
        Ticket::factory()->create();

        Sanctum::actingAs(User::factory()->adminLevel2()->create());

        $response = $this->getJson('/api/v1/external-deliveries/failed')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.meta.total', 2);

        $ticketIds = collect($response->json('data.items'))->pluck('ticket_id');

        $this->assertEqualsCanonicalizing([$failed->id, $otherFailed->id], $ticketIds->all());
    }

    public function test_level_2_admin_can_retry_a_failed_delivery_immediately(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'external.test/*' => Http::response(['success' => true, 'reference' => 'EXT-RETRY-1'], 200),
        ]);

        [$ticket] = $this->failedDelivery();
        Sanctum::actingAs(User::factory()->adminLevel2()->create());

        $this->postJson('/api/v1/tickets/'.$ticket->id.'/retry-delivery')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => TicketStatus::Completed->value,
            'external_reference' => 'EXT-RETRY-1',
        ]);
        $this->assertDatabaseHas('external_deliveries', [
            'ticket_id' => $ticket->id,
            'status' => ExternalDeliveryStatus::Sent->value,
        ]);
    }

    public function test_level_2_admin_can_retry_several_failed_deliveries(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'external.test/*' => Http::response(['success' => true, 'reference' => 'EXT-BULK'], 200),
        ]);

        [$first] = $this->failedDelivery('First');
        [$second] = $this->failedDelivery('Second');
        Sanctum::actingAs(User::factory()->adminLevel2()->create());

        $this->postJson('/api/v1/external-deliveries/retry', [
            'ticket_ids' => [$first->id, $second->id],
        ])->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame(TicketStatus::Completed, $first->fresh()->status);
        $this->assertSame(TicketStatus::Completed, $second->fresh()->status);
    }

    public function test_bulk_retry_rolls_back_when_one_ticket_is_not_failed(): void
    {
        [$failed] = $this->failedDelivery();
        $pending = Ticket::factory()->pendingLevel2()->create();
        Sanctum::actingAs(User::factory()->adminLevel2()->create());

        $this->postJson('/api/v1/external-deliveries/retry', [
            'ticket_ids' => [$failed->id, $pending->id],
        ])->assertForbidden();

        $this->assertSame(TicketStatus::WebServiceFailed, $failed->fresh()->status);
        $this->assertDatabaseHas('external_deliveries', [
            'ticket_id' => $failed->id,
            'status' => ExternalDeliveryStatus::Failed->value,
        ]);
    }

    public function test_level_1_admin_cannot_retry_failed_deliveries(): void
    {
        [$ticket] = $this->failedDelivery();
        Sanctum::actingAs(User::factory()->adminLevel1()->create());

        $this->getJson('/api/v1/external-deliveries/failed')->assertForbidden();
        $this->postJson('/api/v1/tickets/'.$ticket->id.'/retry-delivery')->assertForbidden();
        $this->postJson('/api/v1/external-deliveries/retry', [
            'ticket_ids' => [$ticket->id],
        ])->assertForbidden();
    }

    public function test_user_cannot_retry_failed_deliveries(): void
    {
        [$ticket] = $this->failedDelivery();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/tickets/'.$ticket->id.'/retry-delivery')->assertForbidden();
    }

    /**
     * @return array{0: Ticket, 1: ExternalDelivery}
     */
    private function failedDelivery(string $title = 'Failed ticket'): array
    {
        $ticket = Ticket::factory()->create([
            'title' => $title,
            'status' => TicketStatus::WebServiceFailed,
            'next_retry_at' => now()->addHour(),
        ]);

        $delivery = ExternalDelivery::query()->create([
            'ticket_id' => $ticket->id,
            'idempotency_key' => 'ticket-'.$ticket->id,
            'status' => ExternalDeliveryStatus::Failed,
            'attempts' => 1,
            'next_retry_at' => now()->addHour(),
            'last_error' => 'External service returned HTTP 500.',
        ]);

        return [$ticket, $delivery];
    }
}
