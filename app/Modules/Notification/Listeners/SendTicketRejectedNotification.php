<?php

namespace App\Modules\Notification\Listeners;

use App\Modules\Approval\Domain\Events\TicketRejected;
use App\Modules\Notification\Notifications\TicketRejectedNotification;

class SendTicketRejectedNotification
{
    public function handle(TicketRejected $event): void
    {
        $event->ticket->loadMissing('user');
        $event->ticket->user?->notify((new TicketRejectedNotification($event->ticket, $event->reason))->afterCommit());
    }
}
