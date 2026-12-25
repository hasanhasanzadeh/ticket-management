<?php

namespace App\Modules\Approval\Application\Actions;

use App\Models\User;
use App\Modules\Approval\Application\Services\TicketWorkflowService;
use App\Modules\Approval\Domain\Events\TicketRejected;
use App\Modules\Ticket\Domain\Models\Ticket;
use Illuminate\Support\Facades\DB;

class RejectTicketAction
{
    public function __construct(private TicketWorkflowService $workflow) {}

    public function handle(Ticket $ticket, User $actor, string $reason): Ticket
    {
        $rejected = DB::transaction(function () use ($ticket, $actor, $reason): Ticket {
            $locked = Ticket::query()->whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            return $this->workflow->reject($locked, $actor, $reason);
        }, 3);

        TicketRejected::dispatch($rejected->fresh(['user']), $actor, $reason);

        return $rejected->fresh(['user']);
    }
}
