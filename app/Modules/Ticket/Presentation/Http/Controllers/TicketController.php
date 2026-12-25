<?php

namespace App\Modules\Ticket\Presentation\Http\Controllers;

use App\Modules\Ticket\Application\DTOs\CreateTicketData;
use App\Modules\Ticket\Application\Services\TicketService;
use App\Modules\Ticket\Domain\Models\Ticket;
use App\Modules\Ticket\Presentation\Http\Requests\IndexTicketRequest;
use App\Modules\Ticket\Presentation\Http\Requests\StoreTicketRequest;
use App\Modules\Ticket\Presentation\Http\Resources\TicketResource;
use App\Shared\Http\PaginatedApiData;
use App\Support\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TicketController
{
    public function __construct(private TicketService $tickets) {}

    public function index(IndexTicketRequest $request): JsonResponse
    {
        $paginator = $this->tickets->list($request->user(), $request->validated());
        $collection = TicketResource::collection($paginator);

        return ApiResponse::success(
            PaginatedApiData::from($collection, $request),
            'Tickets retrieved successfully.',
        );
    }

    public function store(StoreTicketRequest $request): JsonResponse
    {
        $ticket = $this->tickets->create(new CreateTicketData(
            userId: $request->user()->id,
            title: $request->validated('title'),
            description: $request->validated('description'),
            attachment: $request->file('attachment'),
        ));

        return ApiResponse::created(new TicketResource($ticket), 'Ticket created successfully.');
    }

    public function show(Ticket $ticket): JsonResponse
    {
        Gate::authorize('view', $ticket);
        $ticket->load('user:id,name,email,role');

        return ApiResponse::success(new TicketResource($ticket), 'Ticket retrieved successfully.');
    }

    public function attachment(Ticket $ticket): StreamedResponse
    {
        Gate::authorize('downloadAttachment', $ticket);

        return $this->tickets->downloadAttachment($ticket);
    }
}
