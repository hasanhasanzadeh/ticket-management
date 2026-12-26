<?php

namespace App\Modules\ExternalService\Application\Actions;

use App\Exceptions\BusinessException;
use App\Models\User;
use App\Modules\ExternalService\Infrastructure\Jobs\SendTicketToExternalServiceJob;
use App\Modules\Ticket\Domain\Models\Ticket;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class BulkRetryFailedDeliveriesAction
{
    public function __construct(private RetryFailedDeliveryAction $retryFailedDelivery) {}

    /**
     * @param  list<int>  $ticketIds
     * @return Collection<int, Ticket>
     */
    public function handle(array $ticketIds, User $actor): Collection
    {
        $ids = collect($ticketIds)->unique()->sort()->values();

        if ($ids->isEmpty()) {
            throw new BusinessException('At least one ticket is required for bulk retry.', 422);
        }

        $tickets = DB::transaction(function () use ($ids, $actor): Collection {
            $lockedTickets = Ticket::query()
                ->whereIn('id', $ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($lockedTickets->count() !== $ids->count()) {
                throw new BusinessException('One or more tickets could not be found.', 404);
            }

            return $lockedTickets->map(function (Ticket $ticket) use ($actor): Ticket {
                Gate::forUser($actor)->authorize('retryDelivery', $ticket);
                $this->retryFailedDelivery->markDue($ticket->id);

                return $ticket;
            });
        }, 3);

        $tickets->each(function (Ticket $ticket): void {
            SendTicketToExternalServiceJob::dispatch($ticket->id)->afterCommit();
        });

        return Ticket::query()
            ->with('user:id,name,email,role')
            ->whereIn('id', $tickets->pluck('id'))
            ->orderBy('id')
            ->get();
    }
}
