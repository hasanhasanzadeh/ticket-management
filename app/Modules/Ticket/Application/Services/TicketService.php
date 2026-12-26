<?php

namespace App\Modules\Ticket\Application\Services;

use App\Models\User;
use App\Modules\Ticket\Application\Actions\CreateTicketAction;
use App\Modules\Ticket\Application\DTOs\CreateTicketData;
use App\Modules\Ticket\Domain\Contracts\TicketRepositoryInterface;
use App\Modules\Ticket\Domain\Models\Ticket;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TicketService
{
    public function __construct(
        private TicketRepositoryInterface $tickets,
        private CreateTicketAction $createTicket,
    ) {}

    /**
     * @param  array{search?: string|null, status?: string|null, per_page?: int|null}  $filters
     */
    public function list(User $user, array $filters): LengthAwarePaginator
    {
        return $this->tickets->paginateVisibleTo($user, $filters);
    }

    public function show(User $user, int $ticketId): Ticket
    {
        return $this->tickets->findVisibleTo($user, $ticketId);
    }

    public function create(CreateTicketData $data): Ticket
    {
        return $this->createTicket->handle($data);
    }

    public function downloadAttachment(Ticket $ticket): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($ticket->attachment), 404);

        return Storage::disk('local')->download(
            $ticket->attachment,
            $ticket->attachment_original_name,
            ['Content-Type' => $ticket->attachment_mime],
        );
    }
}
