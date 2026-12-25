<?php

namespace App\Modules\Notification\Infrastructure\Providers;

use App\Modules\Approval\Domain\Events\TicketApproved;
use App\Modules\Approval\Domain\Events\TicketRejected;
use App\Modules\ExternalService\Domain\Events\ExternalDeliveryFailed;
use App\Modules\ExternalService\Domain\Events\ExternalDeliverySucceeded;
use App\Modules\Notification\Listeners\SendExternalDeliveryFailedNotification;
use App\Modules\Notification\Listeners\SendExternalDeliverySucceededNotification;
use App\Modules\Notification\Listeners\SendTicketApprovedNotification;
use App\Modules\Notification\Listeners\SendTicketCreatedNotification;
use App\Modules\Notification\Listeners\SendTicketRejectedNotification;
use App\Modules\Ticket\Domain\Events\TicketCreated;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class NotificationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(TicketCreated::class, SendTicketCreatedNotification::class);
        Event::listen(TicketApproved::class, SendTicketApprovedNotification::class);
        Event::listen(TicketRejected::class, SendTicketRejectedNotification::class);
        Event::listen(ExternalDeliverySucceeded::class, SendExternalDeliverySucceededNotification::class);
        Event::listen(ExternalDeliveryFailed::class, SendExternalDeliveryFailedNotification::class);
    }
}
