<?php

namespace App\Modules\ExternalService\Infrastructure\Jobs;

use App\Modules\ExternalService\Application\Services\ExternalTicketService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendTicketToExternalServiceJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $ticketId) {}

    public function handle(ExternalTicketService $externalTickets): void
    {
        $externalTickets->processTicket($this->ticketId);
    }
}
