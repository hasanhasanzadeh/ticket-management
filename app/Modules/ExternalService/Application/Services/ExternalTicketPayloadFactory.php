<?php

namespace App\Modules\ExternalService\Application\Services;

use App\Modules\ExternalService\Application\DTOs\ExternalTicketPayload;
use App\Modules\Ticket\Domain\Models\Ticket;

class ExternalTicketPayloadFactory
{
    public function make(Ticket $ticket): ExternalTicketPayload
    {
        $ticket->loadMissing('user:id,name,email');

        return new ExternalTicketPayload([
            'ticket_id' => $ticket->id,
            'title' => $ticket->title,
            'description' => $ticket->description,
            'requester' => [
                'id' => $ticket->user?->id,
                'name' => $ticket->user?->name,
                'email' => $ticket->user?->email,
            ],
            'attachment' => [
                'original_name' => $ticket->attachment_original_name,
                'mime' => $ticket->attachment_mime,
                'size' => $ticket->attachment_size,
            ],
            'approved_at' => optional($ticket->updated_at)?->toIso8601String(),
        ]);
    }
}
