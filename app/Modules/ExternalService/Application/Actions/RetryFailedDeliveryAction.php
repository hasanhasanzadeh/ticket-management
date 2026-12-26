<?php

namespace App\Modules\ExternalService\Application\Actions;

use App\Exceptions\BusinessException;
use App\Modules\ExternalService\Domain\Enums\ExternalDeliveryStatus;
use App\Modules\ExternalService\Domain\Models\ExternalDelivery;
use App\Modules\ExternalService\Infrastructure\Jobs\SendTicketToExternalServiceJob;
use App\Modules\Ticket\Domain\Enums\TicketStatus;
use App\Modules\Ticket\Domain\Models\Ticket;
use Illuminate\Support\Facades\DB;

class RetryFailedDeliveryAction
{
    public function handle(Ticket $ticket): Ticket
    {
        DB::transaction(function () use ($ticket): void {
            $this->markDue($ticket->id);
        }, 3);

        SendTicketToExternalServiceJob::dispatch($ticket->id)->afterCommit();

        return $ticket->fresh(['user']);
    }

    public function markDue(int $ticketId): void
    {
        $lockedTicket = Ticket::query()->whereKey($ticketId)->lockForUpdate()->firstOrFail();
        $delivery = ExternalDelivery::query()
            ->where('ticket_id', $lockedTicket->id)
            ->lockForUpdate()
            ->first();

        if (
            $lockedTicket->status !== TicketStatus::WebServiceFailed
            || $delivery === null
            || $delivery->status !== ExternalDeliveryStatus::Failed
        ) {
            throw new BusinessException('Only failed deliveries can be retried.', 409);
        }

        $delivery->next_retry_at = now();
        $delivery->save();

        $lockedTicket->next_retry_at = now();
        $lockedTicket->save();
    }
}
