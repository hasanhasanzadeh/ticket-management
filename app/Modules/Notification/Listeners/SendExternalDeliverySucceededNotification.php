<?php

namespace App\Modules\Notification\Listeners;

use App\Modules\ExternalService\Domain\Events\ExternalDeliverySucceeded;
use App\Modules\Notification\Application\Services\TicketNotificationService;

class SendExternalDeliverySucceededNotification
{
    public function __construct(private TicketNotificationService $notifications) {}

    public function handle(ExternalDeliverySucceeded $event): void
    {
        $this->notifications->deliverySucceeded($event->ticket);
    }
}
