<?php

use App\Modules\Ticket\Infrastructure\Providers\TicketServiceProvider;
use App\Modules\User\Infrastructure\Providers\UserServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    UserServiceProvider::class,
    TicketServiceProvider::class,
];
