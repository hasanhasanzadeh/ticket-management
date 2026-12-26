<?php

use App\Modules\Approval\Infrastructure\Providers\ApprovalServiceProvider;
use App\Modules\Dashboard\Infrastructure\Providers\DashboardServiceProvider;
use App\Modules\ExternalService\Infrastructure\Providers\ExternalServiceProvider;
use App\Modules\Notification\Infrastructure\Providers\NotificationServiceProvider;
use App\Modules\Ticket\Infrastructure\Providers\TicketServiceProvider;
use App\Modules\User\Infrastructure\Providers\UserServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    UserServiceProvider::class,
    TicketServiceProvider::class,
    ApprovalServiceProvider::class,
    ExternalServiceProvider::class,
    NotificationServiceProvider::class,
    DashboardServiceProvider::class,
];
