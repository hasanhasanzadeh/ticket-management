<?php

namespace App\Modules\Approval\Application\Services;

use App\Exceptions\BusinessException;
use App\Models\User;
use App\Modules\Approval\Domain\Enums\ApprovalAction;
use App\Modules\Approval\Domain\Models\TicketStatusHistory;
use App\Modules\ExternalService\Domain\Enums\ExternalDeliveryStatus;
use App\Modules\ExternalService\Domain\Models\ExternalDelivery;
use App\Modules\Ticket\Domain\Enums\TicketStatus;
use App\Modules\Ticket\Domain\Models\Ticket;
use App\Modules\User\Domain\Enums\UserRole;

class TicketWorkflowService
{
    public function approve(Ticket $ticket, User $actor): Ticket
    {
        $this->assertCanTransition($ticket, $actor, ApprovalAction::Approve);

        $from = $ticket->status;
        $to = $from === TicketStatus::PendingLevel1
            ? TicketStatus::PendingLevel2
            : TicketStatus::PendingWebService;

        $ticket->status = $to;
        $ticket->rejection_reason = null;
        $ticket->save();

        $this->record($ticket, $actor, $from, $to, ApprovalAction::Approve);

        if ($to === TicketStatus::PendingWebService) {
            $this->enqueueDelivery($ticket);
        }

        return $ticket->refresh();
    }

    public function reject(Ticket $ticket, User $actor, string $reason): Ticket
    {
        $this->assertCanTransition($ticket, $actor, ApprovalAction::Reject);

        $from = $ticket->status;
        $ticket->status = TicketStatus::Rejected;
        $ticket->rejection_reason = $reason;
        $ticket->save();

        $this->record($ticket, $actor, $from, TicketStatus::Rejected, ApprovalAction::Reject, $reason);

        return $ticket->refresh();
    }

    public function recordExternalResult(
        Ticket $ticket,
        TicketStatus $to,
        ApprovalAction $action,
        ?string $reason = null,
    ): void {
        $from = $ticket->status;
        $ticket->status = $to;
        $ticket->save();

        $this->record($ticket, null, $from, $to, $action, $reason);
    }

    private function assertCanTransition(Ticket $ticket, User $actor, ApprovalAction $action): void
    {
        $allowed = match ([$ticket->status, $actor->role]) {
            [TicketStatus::PendingLevel1, UserRole::AdminLevel1] => true,
            [TicketStatus::PendingLevel2, UserRole::AdminLevel2] => true,
            default => false,
        };

        if (! $allowed) {
            throw new BusinessException(
                message: 'This ticket cannot be '.$action->value.' in its current state.',
                statusCode: 409,
            );
        }
    }

    private function record(
        Ticket $ticket,
        ?User $actor,
        ?TicketStatus $from,
        TicketStatus $to,
        ApprovalAction $action,
        ?string $reason = null,
    ): void {
        TicketStatusHistory::query()->create([
            'ticket_id' => $ticket->id,
            'actor_id' => $actor?->id,
            'from_status' => $from,
            'to_status' => $to,
            'action' => $action,
            'reason' => $reason,
        ]);
    }

    private function enqueueDelivery(Ticket $ticket): void
    {
        ExternalDelivery::query()->firstOrCreate(
            ['ticket_id' => $ticket->id],
            [
                'idempotency_key' => 'ticket-'.$ticket->id,
                'status' => ExternalDeliveryStatus::Pending,
                'attempts' => 0,
                'next_retry_at' => now(),
            ],
        );
    }
}
