<?php

namespace App\Modules\ExternalService\Presentation\Http\Controllers;

use App\Modules\ExternalService\Application\Actions\BulkRetryFailedDeliveriesAction;
use App\Modules\ExternalService\Application\Actions\RetryFailedDeliveryAction;
use App\Modules\ExternalService\Domain\Enums\ExternalDeliveryStatus;
use App\Modules\ExternalService\Domain\Models\ExternalDelivery;
use App\Modules\ExternalService\Presentation\Http\Requests\BulkRetryFailedDeliveriesRequest;
use App\Modules\ExternalService\Presentation\Http\Requests\IndexFailedDeliveryRequest;
use App\Modules\ExternalService\Presentation\Http\Resources\FailedDeliveryResource;
use App\Modules\Ticket\Domain\Models\Ticket;
use App\Modules\Ticket\Presentation\Http\Resources\TicketResource;
use App\Shared\Http\PaginatedApiData;
use App\Support\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class FailedDeliveryController
{
    public function index(IndexFailedDeliveryRequest $request): JsonResponse
    {
        $perPage = min(max((int) ($request->validated('per_page') ?? 15), 1), 50);

        $paginator = ExternalDelivery::query()
            ->with('ticket:id,title,status')
            ->where('status', ExternalDeliveryStatus::Failed)
            ->latest('updated_at')
            ->paginate($perPage)
            ->withQueryString();

        return ApiResponse::success(
            PaginatedApiData::from(FailedDeliveryResource::collection($paginator), $request),
            'Failed deliveries retrieved successfully.',
        );
    }

    public function retry(Ticket $ticket, RetryFailedDeliveryAction $retry): JsonResponse
    {
        Gate::authorize('retryDelivery', $ticket);

        return ApiResponse::success(
            new TicketResource($retry->handle($ticket)),
            'Failed delivery retry has been queued.',
        );
    }

    public function bulkRetry(BulkRetryFailedDeliveriesRequest $request, BulkRetryFailedDeliveriesAction $bulkRetry): JsonResponse
    {
        $tickets = $bulkRetry->handle($request->validated('ticket_ids'), $request->user());

        return ApiResponse::success(
            TicketResource::collection($tickets)->resolve(),
            'Failed delivery retries have been queued.',
        );
    }
}
