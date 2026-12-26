<?php

namespace App\Modules\Notification\Listeners;

use App\Modules\ExternalService\Domain\Events\ExternalDeliveryFailed;
use App\Modules\Notification\Application\Services\TicketNotificationService;

class SendExternalDeliveryFailedNotification
{
    public function __construct(private TicketNotificationService $notifications) {}

    public function handle(ExternalDeliveryFailed $event): void
    {
        $this->notifications->deliveryFailed($event->ticket, $event->errorMessage);
    }
}
