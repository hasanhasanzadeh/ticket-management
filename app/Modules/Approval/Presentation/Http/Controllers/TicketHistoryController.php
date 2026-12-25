<?php

namespace App\Modules\Approval\Presentation\Http\Controllers;

use App\Modules\Approval\Presentation\Http\Resources\TicketStatusHistoryResource;
use App\Modules\Ticket\Domain\Models\Ticket;
use App\Support\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class TicketHistoryController
{
    public function __invoke(Ticket $ticket): JsonResponse
    {
        Gate::authorize('viewHistory', $ticket);

        $histories = $ticket->histories()->with('actor:id,name,role')->get();

        return ApiResponse::success(
            TicketStatusHistoryResource::collection($histories)->resolve(),
            'Ticket history retrieved successfully.',
        );
    }
}
