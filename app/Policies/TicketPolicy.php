<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Ticket\Domain\Enums\TicketStatus;
use App\Modules\Ticket\Domain\Models\Ticket;
use App\Modules\User\Domain\Enums\UserRole;

class TicketPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Ticket $ticket): bool
    {
        if ($user->role === UserRole::User) {
            return $ticket->user_id === $user->id;
        }

        if ($user->role === UserRole::AdminLevel1) {
            return $ticket->status === TicketStatus::PendingLevel1
                || $ticket->histories()->where('actor_id', $user->id)->exists();
        }

        return $user->role === UserRole::AdminLevel2;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::User;
    }

    public function downloadAttachment(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket);
    }

    public function viewHistory(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket);
    }

    public function viewExternalLogs(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin() && $this->view($user, $ticket);
    }

    public function approve(User $user, Ticket $ticket): bool
    {
        if ($user->role === UserRole::AdminLevel1) {
            return $ticket->status === TicketStatus::PendingLevel1;
        }

        if ($user->role === UserRole::AdminLevel2) {
            return $ticket->status === TicketStatus::PendingLevel2;
        }

        return false;
    }

    public function reject(User $user, Ticket $ticket): bool
    {
        return $this->approve($user, $ticket);
    }

    public function bulkApprove(User $user): bool
    {
        return $user->isAdmin();
    }

    public function viewFailedDeliveries(User $user): bool
    {
        return $user->role === UserRole::AdminLevel2;
    }

    public function retryFailedDeliveries(User $user): bool
    {
        return $user->role === UserRole::AdminLevel2;
    }

    public function retryDelivery(User $user, Ticket $ticket): bool
    {
        return $user->role === UserRole::AdminLevel2
            && $ticket->status === TicketStatus::WebServiceFailed;
    }
}
