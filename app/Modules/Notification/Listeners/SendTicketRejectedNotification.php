<?php

namespace App\Modules\Notification\Listeners;

use App\Modules\Approval\Domain\Events\TicketRejected;
use App\Modules\Notification\Application\Services\TicketNotificationService;

class SendTicketRejectedNotification
{
    public function __construct(private TicketNotificationService $notifications) {}

    public function handle(TicketRejected $event): void
    {
        $this->notifications->ticketRejected($event->ticket, $event->reason);
    }
}
