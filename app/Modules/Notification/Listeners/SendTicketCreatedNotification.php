<?php

namespace App\Modules\Notification\Listeners;

use App\Modules\Notification\Notifications\TicketCreatedNotification;
use App\Modules\Ticket\Domain\Events\TicketCreated;

class SendTicketCreatedNotification
{
    public function handle(TicketCreated $event): void
    {
        $event->ticket->loadMissing('user');
        $event->ticket->user?->notify((new TicketCreatedNotification($event->ticket))->afterCommit());
    }
}
