<?php

namespace App\Modules\ExternalService\Infrastructure\Providers;

use App\Modules\ExternalService\Domain\Contracts\ExternalTicketGatewayInterface;
use App\Modules\ExternalService\Infrastructure\Console\DispatchDueExternalDeliveriesCommand;
use App\Modules\ExternalService\Infrastructure\External\FakeExternalTicketGateway;
use Illuminate\Support\ServiceProvider;

class ExternalServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ExternalTicketGatewayInterface::class, FakeExternalTicketGateway::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                DispatchDueExternalDeliveriesCommand::class,
            ]);
        }
    }
}
