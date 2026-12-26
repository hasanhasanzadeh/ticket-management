<?php

namespace App\Modules\Notification\Listeners;

use App\Modules\ExternalService\Domain\Events\ExternalDeliveryFailed;
use App\Modules\Notification\Notifications\ExternalDeliveryFailedNotification;

class SendExternalDeliveryFailedNotification
{
    public function handle(ExternalDeliveryFailed $event): void
    {
        $event->ticket->loadMissing('user');
        $event->ticket->user?->notify((new ExternalDeliveryFailedNotification($event->ticket, $event->errorMessage))->afterCommit());
    }
}
