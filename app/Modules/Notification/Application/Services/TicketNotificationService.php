<?php

namespace App\Modules\Notification\Application\Services;

use App\Models\User;
use App\Modules\Notification\Application\Data\TicketNotificationData;
use App\Modules\Notification\Notifications\ExternalDeliveryFailedNotification;
use App\Modules\Notification\Notifications\ExternalDeliverySucceededNotification;
use App\Modules\Notification\Notifications\TicketApprovedNotification;
use App\Modules\Notification\Notifications\TicketAwaitingReviewNotification;
use App\Modules\Notification\Notifications\TicketCreatedNotification;
use App\Modules\Notification\Notifications\TicketRejectedNotification;
use App\Modules\Ticket\Domain\Models\Ticket;
use App\Modules\User\Domain\Enums\UserRole;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class TicketNotificationService
{
    public function ticketCreated(Ticket $ticket): void
    {
        $ticket->loadMissing('user');
        $data = TicketNotificationData::fromTicket($ticket);

        $ticket->user?->notify((new TicketCreatedNotification($data))->afterCommit());
        $this->notifyAdmins(UserRole::AdminLevel1, new TicketAwaitingReviewNotification($data, 1));
    }

    public function ticketApproved(Ticket $ticket, int $level): void
    {
        $ticket->loadMissing('user');
        $data = TicketNotificationData::fromTicket($ticket);

        $ticket->user?->notify((new TicketApprovedNotification($data, $level))->afterCommit());

        if ($level === 1) {
            $this->notifyAdmins(UserRole::AdminLevel2, new TicketAwaitingReviewNotification($data, 2));
        }
    }

    public function ticketRejected(Ticket $ticket, string $reason): void
    {
        $ticket->loadMissing('user');
        $ticket->user?->notify((new TicketRejectedNotification(
            TicketNotificationData::fromTicket($ticket),
            $reason,
        ))->afterCommit());
    }

    public function deliverySucceeded(Ticket $ticket): void
    {
        $ticket->loadMissing('user');
        $ticket->user?->notify((new ExternalDeliverySucceededNotification(
            TicketNotificationData::fromTicket($ticket),
        ))->afterCommit());
    }

    public function deliveryFailed(Ticket $ticket, string $errorMessage): void
    {
        $ticket->loadMissing('user');
        $data = TicketNotificationData::fromTicket($ticket);

        $ticket->user?->notify((new ExternalDeliveryFailedNotification($data, $errorMessage))->afterCommit());
        $this->notifyAdmins(UserRole::AdminLevel2, new ExternalDeliveryFailedNotification($data, $errorMessage));
    }

    private function notifyAdmins(UserRole $role, Notification $notification): void
    {
        $notification->afterCommit();

        $this->admins($role)->each(
            fn (User $admin) => $admin->notify(clone $notification),
        );
    }

    /**
     * @return Collection<int, User>
     */
    private function admins(UserRole $role): Collection
    {
        return User::query()->where('role', $role)->get();
    }
}
