<?php

namespace App\Modules\Ticket\Infrastructure\Persistence\Eloquent\Repositories;

use App\Models\User;
use App\Modules\Ticket\Domain\Contracts\TicketRepositoryInterface;
use App\Modules\Ticket\Domain\Enums\TicketStatus;
use App\Modules\Ticket\Domain\Models\Ticket;
use App\Modules\User\Domain\Enums\UserRole;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class EloquentTicketRepository implements TicketRepositoryInterface
{
    /**
     * @param  array{search?: string|null, status?: string|null, per_page?: int|null}  $filters
     */
    public function paginateVisibleTo(User $user, array $filters): LengthAwarePaginator
    {
        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 50);

        return $this->visibleQuery($user)
            ->with('user:id,name,email,role')
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $inner) use ($search): void {
                    $inner->where('title', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%');
                });
            })
            ->when($filters['status'] ?? null, function (Builder $query, string $status): void {
                $query->where('status', $status);
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findVisibleTo(User $user, int $ticketId): Ticket
    {
        return $this->visibleQuery($user)
            ->with(['user:id,name,email,role'])
            ->findOrFail($ticketId);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Ticket
    {
        $ticket = new Ticket;
        $ticket->fill($attributes);
        $ticket->status = TicketStatus::PendingLevel1;
        $ticket->external_attempts = 0;
        $ticket->save();

        return $ticket;
    }

    private function visibleQuery(User $user): Builder
    {
        $query = Ticket::query();

        if ($user->role === UserRole::User) {
            $query->whereBelongsTo($user);
        } elseif ($user->role === UserRole::AdminLevel1) {
            $query->where(function (Builder $inner) use ($user): void {
                $inner->where('status', TicketStatus::PendingLevel1)
                    ->orWhereHas('histories', function (Builder $histories) use ($user): void {
                        $histories->where('actor_id', $user->id);
                    });
            });
        }

        return $query;
    }
}
