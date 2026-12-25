<?php

namespace App\Modules\Notification\Listeners;

use App\Modules\ExternalService\Domain\Events\ExternalDeliverySucceeded;
use App\Modules\Notification\Notifications\ExternalDeliverySucceededNotification;

class SendExternalDeliverySucceededNotification
{
    public function handle(ExternalDeliverySucceeded $event): void
    {
        $event->ticket->loadMissing('user');
        $event->ticket->user?->notify((new ExternalDeliverySucceededNotification($event->ticket))->afterCommit());
    }
}
