<?php

namespace Tests\Feature\Notification;

use App\Models\User;
use App\Modules\Notification\Application\Data\TicketNotificationData;
use App\Modules\Notification\Notifications\TicketCreatedNotification;
use App\Modules\Ticket\Domain\Models\Ticket;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationApiTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_user_can_list_and_mark_notifications_as_read(): void
    {
        $user = User::factory()->create();
        $ticket = Ticket::factory()->for($user)->create();
        $user->notifyNow(new TicketCreatedNotification(TicketNotificationData::fromTicket($ticket)));
        Sanctum::actingAs($user);

        $list = $this->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('data.meta.total', 1)
            ->assertJsonPath('data.unread_count', 1);

        $id = $list->json('data.items.0.id');

        $this->postJson('/api/v1/notifications/'.$id.'/read')
            ->assertOk();

        $this->assertNotNull($user->notifications()->first()?->read_at);
    }
}
