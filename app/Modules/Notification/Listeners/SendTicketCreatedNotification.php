<?php

namespace App\Modules\Notification\Listeners;

use App\Modules\Notification\Application\Services\TicketNotificationService;
use App\Modules\Ticket\Domain\Events\TicketCreated;

class SendTicketCreatedNotification
{
    public function __construct(private TicketNotificationService $notifications) {}

    public function handle(TicketCreated $event): void
    {
        $this->notifications->ticketCreated($event->ticket);
    }
}
