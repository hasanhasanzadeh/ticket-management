<?php

namespace App\Modules\Approval\Domain\Events;

use App\Models\User;
use App\Modules\Ticket\Domain\Models\Ticket;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TicketRejected implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Ticket $ticket,
        public User $actor,
        public string $reason,
    ) {}
}
