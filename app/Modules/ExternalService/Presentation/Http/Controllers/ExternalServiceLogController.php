<?php

namespace App\Modules\ExternalService\Presentation\Http\Controllers;

use App\Modules\ExternalService\Presentation\Http\Resources\ExternalServiceLogResource;
use App\Modules\Ticket\Domain\Models\Ticket;
use App\Support\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class ExternalServiceLogController
{
    public function __invoke(Ticket $ticket): JsonResponse
    {
        Gate::authorize('viewExternalLogs', $ticket);

        return ApiResponse::success(
            ExternalServiceLogResource::collection($ticket->externalLogs()->get())->resolve(),
            'External service logs retrieved successfully.',
        );
    }
}
