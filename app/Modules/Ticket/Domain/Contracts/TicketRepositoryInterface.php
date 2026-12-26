<?php

namespace App\Modules\Ticket\Domain\Contracts;

use App\Models\User;
use App\Modules\Ticket\Domain\Models\Ticket;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface TicketRepositoryInterface
{
    /**
     * @param  array{search?: string|null, status?: string|null, per_page?: int|null}  $filters
     */
    public function paginateVisibleTo(User $user, array $filters): LengthAwarePaginator;

    public function findVisibleTo(User $user, int $ticketId): Ticket;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Ticket;
}
