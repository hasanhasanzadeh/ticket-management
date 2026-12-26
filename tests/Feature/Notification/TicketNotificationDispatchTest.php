<?php

namespace Tests\Feature\Notification;

use App\Models\User;
use App\Modules\Notification\Notifications\TicketAwaitingReviewNotification;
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

    public function test_ticket_creation_notifies_level_1_admins(): void
    {
        Notification::fake();
        Storage::fake('local');
        $admin = User::factory()->adminLevel1()->create();
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->post('/api/v1/tickets', [
            'title' => 'Laptop request',
            'description' => 'Need a replacement charger.',
            'attachment' => UploadedFile::fake()->create('charger.pdf', 120, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertCreated();

        Notification::assertSentTo($admin, TicketAwaitingReviewNotification::class);
    }

    public function test_ticket_creation_stores_database_notifications(): void
    {
        Storage::fake('local');
        $admin = User::factory()->adminLevel1()->create();
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->post('/api/v1/tickets', [
            'title' => 'Laptop request',
            'description' => 'Need a replacement charger.',
            'attachment' => UploadedFile::fake()->create('charger.pdf', 120, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $this->assertSame(1, $user->notifications()->count());
        $this->assertSame(1, $admin->notifications()->count());
        $this->assertSame('ticket_created', $user->notifications()->first()?->data['event']);
        $this->assertSame('ticket_awaiting_review', $admin->notifications()->first()?->data['event']);
    }
}
