<?php

namespace App\Modules\Approval\Application\Actions;

use App\Models\User;
use App\Modules\Approval\Application\Services\TicketWorkflowService;
use App\Modules\Approval\Domain\Events\TicketApproved;
use App\Modules\ExternalService\Infrastructure\Jobs\SendTicketToExternalServiceJob;
use App\Modules\Ticket\Domain\Enums\TicketStatus;
use App\Modules\Ticket\Domain\Models\Ticket;
use Illuminate\Support\Facades\DB;

class ApproveTicketAction
{
    public function __construct(private TicketWorkflowService $workflow) {}

    public function handle(Ticket $ticket, User $actor): Ticket
    {
        $approved = DB::transaction(function () use ($ticket, $actor): Ticket {
            $locked = Ticket::query()->whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            return $this->workflow->approve($locked, $actor);
        }, 3);

        $level = $approved->status === TicketStatus::PendingLevel2 ? 1 : 2;
        TicketApproved::dispatch($approved->fresh(['user']), $actor, $level);

        if ($approved->status === TicketStatus::PendingWebService) {
            SendTicketToExternalServiceJob::dispatch($approved->id)->afterCommit();
        }

        return $approved->fresh(['user']);
    }
}
