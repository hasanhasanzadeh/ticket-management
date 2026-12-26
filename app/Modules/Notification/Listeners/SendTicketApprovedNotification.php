<?php

namespace App\Modules\Notification\Listeners;

use App\Modules\Approval\Domain\Events\TicketApproved;
use App\Modules\Notification\Application\Services\TicketNotificationService;

class SendTicketApprovedNotification
{
    public function __construct(private TicketNotificationService $notifications) {}

    public function handle(TicketApproved $event): void
    {
        $this->notifications->ticketApproved($event->ticket, $event->level);
    }
}
