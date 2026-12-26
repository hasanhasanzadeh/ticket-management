<?php

namespace Tests\Unit;

use App\Modules\ExternalService\Application\Services\ExternalTicketPayloadFactory;
use App\Modules\Ticket\Domain\Models\Ticket;
use Tests\TestCase;

class ExternalTicketPayloadFactoryTest extends TestCase
{
    public function test_payload_contains_ticket_and_attachment_metadata_without_storage_path(): void
    {
        $ticket = new Ticket([
            'title' => 'VPN access',
            'description' => 'Need VPN',
            'attachment' => 'tickets/secret/path.pdf',
            'attachment_original_name' => 'path.pdf',
            'attachment_mime' => 'application/pdf',
            'attachment_size' => 2048,
        ]);
        $ticket->id = 15;

        $payload = (new ExternalTicketPayloadFactory)->make($ticket)->toArray();

        $this->assertSame(15, $payload['ticket_id']);
        $this->assertSame('VPN access', $payload['title']);
        $this->assertArrayNotHasKey('attachment_path', $payload);
        $this->assertSame('path.pdf', $payload['attachment']['original_name']);
        $this->assertStringNotContainsString('tickets/secret', json_encode($payload));
    }
}
