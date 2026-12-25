<?php

namespace App\Modules\Notification\Listeners;

use App\Modules\Approval\Domain\Events\TicketApproved;
use App\Modules\Notification\Notifications\TicketApprovedNotification;

class SendTicketApprovedNotification
{
    public function handle(TicketApproved $event): void
    {
        $event->ticket->loadMissing('user');
        $event->ticket->user?->notify((new TicketApprovedNotification($event->ticket, $event->level))->afterCommit());
    }
}
