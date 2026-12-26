<?php

namespace Tests\Feature\Ticket;

use App\Models\User;
use App\Modules\Ticket\Domain\Enums\TicketStatus;
use App\Modules\Ticket\Domain\Models\Ticket;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TicketApiTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_user_can_create_ticket_with_attachment(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->post('/api/v1/tickets', [
            'title' => 'Printer issue',
            'description' => 'The office printer is jammed.',
            'attachment' => UploadedFile::fake()->create('evidence.pdf', 200, 'application/pdf'),
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', TicketStatus::PendingLevel1->value)
            ->assertJsonMissingPath('data.attachment.path');

        $ticket = Ticket::query()->first();
        $this->assertNotNull($ticket);
        Storage::disk('local')->assertExists($ticket->attachment);
        $this->assertDatabaseHas('ticket_status_histories', [
            'ticket_id' => $ticket->id,
            'to_status' => TicketStatus::PendingLevel1->value,
        ]);
    }

    public function test_ticket_creation_returns_422_when_attachment_is_missing(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/tickets', [
            'title' => 'Printer issue',
            'description' => 'The office printer is jammed.',
        ])->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['attachment']);
    }

    public function test_user_sees_only_their_own_tickets(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        Ticket::factory()->for($user)->create(['title' => 'Mine']);
        Ticket::factory()->for($other)->create(['title' => 'Theirs']);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/tickets')
            ->assertOk()
            ->assertJsonPath('data.meta.total', 1)
            ->assertJsonPath('data.items.0.title', 'Mine');
    }

    public function test_user_cannot_view_another_users_ticket(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $ticket = Ticket::factory()->for($owner)->create();
        Sanctum::actingAs($intruder);

        $this->getJson('/api/v1/tickets/'.$ticket->id)
            ->assertForbidden();
    }

    public function test_owner_can_download_attachment(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        Storage::disk('local')->put('tickets/1/file.pdf', 'pdf-content');
        $ticket = Ticket::factory()->for($user)->create([
            'attachment' => 'tickets/1/file.pdf',
            'attachment_original_name' => 'file.pdf',
        ]);
        Sanctum::actingAs($user);

        $this->get('/api/v1/tickets/'.$ticket->id.'/attachment')
            ->assertOk()
            ->assertDownload('file.pdf');
    }

    public function test_ticket_creation_rejects_unsupported_attachment_types(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->post('/api/v1/tickets', [
            'title' => 'Spreadsheet',
            'description' => 'This attachment type is not allowed.',
            'attachment' => UploadedFile::fake()->create('notes.txt', 20, 'text/plain'),
        ], ['Accept' => 'application/json'])->assertUnprocessable()
            ->assertJsonValidationErrors(['attachment']);
    }

    public function test_user_can_create_ticket_with_persian_title_and_pdf_filename(): void
    {
        Storage::fake('local');
        Sanctum::actingAs(User::factory()->create());

        $response = $this->post('/api/v1/tickets', [
            'title' => 'درخواست دسترسی وی پی ان',
            'description' => 'برای کار روی گزارش مالی به دسترسی نیاز دارم.',
            'attachment' => UploadedFile::fake()->createWithContent(
                'گزارش فارسی.pdf',
                "%PDF-1.4\n% Persian filename attachment\n",
            ),
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'درخواست دسترسی وی پی ان')
            ->assertJsonPath('data.attachment.original_name', 'گزارش فارسی.pdf')
            ->assertJsonPath('data.attachment.mime', 'application/pdf');
    }

    public function test_owner_can_view_ticket_details_and_history(): void
    {
        $user = User::factory()->create();
        $ticket = Ticket::factory()->for($user)->create(['title' => 'VPN issue']);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/tickets/'.$ticket->id)
            ->assertOk()
            ->assertJsonPath('data.title', 'VPN issue')
            ->assertJsonPath('data.status', TicketStatus::PendingLevel1->value);

        $this->getJson('/api/v1/tickets/'.$ticket->id.'/history')
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_admin_cannot_create_ticket(): void
    {
        Sanctum::actingAs(User::factory()->adminLevel1()->create());

        $this->post('/api/v1/tickets', [
            'title' => 'Nope',
            'description' => 'Admins do not create tickets.',
            'attachment' => UploadedFile::fake()->create('evidence.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertForbidden();
    }
}
