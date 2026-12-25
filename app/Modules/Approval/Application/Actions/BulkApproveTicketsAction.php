<?php

namespace App\Modules\Approval\Application\Actions;

use App\Exceptions\BusinessException;
use App\Models\User;
use App\Modules\Approval\Application\Services\TicketWorkflowService;
use App\Modules\Approval\Domain\Events\TicketApproved;
use App\Modules\ExternalService\Infrastructure\Jobs\SendTicketToExternalServiceJob;
use App\Modules\Ticket\Domain\Enums\TicketStatus;
use App\Modules\Ticket\Domain\Models\Ticket;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class BulkApproveTicketsAction
{
    public function __construct(private TicketWorkflowService $workflow) {}

    /**
     * @param  list<int>  $ticketIds
     * @return Collection<int, Ticket>
     */
    public function handle(array $ticketIds, User $actor): Collection
    {
        $ids = collect($ticketIds)->unique()->sort()->values();

        if ($ids->isEmpty()) {
            throw new BusinessException('At least one ticket is required for bulk approval.', 422);
        }

        $approved = DB::transaction(function () use ($ids, $actor): Collection {
            $tickets = Ticket::query()
                ->whereIn('id', $ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($tickets->count() !== $ids->count()) {
                throw new BusinessException('One or more tickets could not be found.', 404);
            }

            return $tickets->map(function (Ticket $ticket) use ($actor): Ticket {
                Gate::forUser($actor)->authorize('approve', $ticket);

                return $this->workflow->approve($ticket, $actor);
            });
        }, 3);

        $approved->each(function (Ticket $ticket) use ($actor): void {
            $level = $ticket->status === TicketStatus::PendingLevel2 ? 1 : 2;
            TicketApproved::dispatch($ticket->fresh(['user']), $actor, $level);

            if ($ticket->status === TicketStatus::PendingWebService) {
                SendTicketToExternalServiceJob::dispatch($ticket->id)->afterCommit();
            }
        });

        return $approved;
    }
}
