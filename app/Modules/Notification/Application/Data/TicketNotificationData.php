<?php

namespace App\Modules\Notification\Application\Data;

use App\Modules\Ticket\Domain\Models\Ticket;

final readonly class TicketNotificationData
{
    public function __construct(
        public int $id,
        public string $title,
        public ?string $status,
        public ?string $externalReference = null,
    ) {}

    public static function fromTicket(Ticket $ticket): self
    {
        return new self(
            $ticket->id,
            $ticket->title,
            $ticket->status?->value,
            $ticket->external_reference,
        );
    }
}
