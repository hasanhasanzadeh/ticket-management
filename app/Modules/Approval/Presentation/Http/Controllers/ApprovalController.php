<?php

namespace App\Modules\Approval\Presentation\Http\Controllers;

use App\Modules\Approval\Application\Actions\ApproveTicketAction;
use App\Modules\Approval\Application\Actions\BulkApproveTicketsAction;
use App\Modules\Approval\Application\Actions\RejectTicketAction;
use App\Modules\Approval\Presentation\Http\Requests\BulkApproveTicketsRequest;
use App\Modules\Approval\Presentation\Http\Requests\RejectTicketRequest;
use App\Modules\Ticket\Domain\Models\Ticket;
use App\Modules\Ticket\Presentation\Http\Resources\TicketResource;
use App\Support\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ApprovalController
{
    public function approve(Request $request, Ticket $ticket, ApproveTicketAction $approve): JsonResponse
    {
        Gate::authorize('approve', $ticket);

        $approved = $approve->handle($ticket, $request->user());

        return ApiResponse::success(new TicketResource($approved), 'Ticket approved successfully.');
    }

    public function reject(RejectTicketRequest $request, Ticket $ticket, RejectTicketAction $reject): JsonResponse
    {
        $rejected = $reject->handle($ticket, $request->user(), $request->validated('reason'));

        return ApiResponse::success(new TicketResource($rejected), 'Ticket rejected successfully.');
    }

    public function bulkApprove(BulkApproveTicketsRequest $request, BulkApproveTicketsAction $bulkApprove): JsonResponse
    {
        $tickets = $bulkApprove->handle($request->validated('ticket_ids'), $request->user());

        return ApiResponse::success(
            TicketResource::collection($tickets)->resolve(),
            'Tickets approved successfully.',
        );
    }
}
