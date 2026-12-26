<?php

namespace App\Modules\ExternalService\Domain\Events;

use App\Modules\Ticket\Domain\Models\Ticket;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ExternalDeliveryFailed implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Ticket $ticket,
        public string $errorMessage,
    ) {}
}
