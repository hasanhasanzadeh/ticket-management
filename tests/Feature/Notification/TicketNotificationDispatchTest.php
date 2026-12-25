<?php

namespace Tests\Feature\Notification;

use App\Models\User;
use App\Modules\Notification\Notifications\TicketCreatedNotification;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TicketNotificationDispatchTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_ticket_creation_notifies_the_owner(): void
    {
        Notification::fake();
        Storage::fake('local');
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->post('/api/v1/tickets', [
            'title' => 'Laptop request',
            'description' => 'Need a replacement charger.',
            'attachment' => UploadedFile::fake()->create('charger.pdf', 120, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertCreated();

        Notification::assertSentTo($user, TicketCreatedNotification::class);
    }
}
