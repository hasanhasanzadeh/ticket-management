<?php

namespace App\Modules\Dashboard\Presentation\Http\Controllers;

use App\Modules\Dashboard\Application\Queries\DashboardStatisticsQuery;
use App\Support\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController
{
    public function statistics(Request $request, DashboardStatisticsQuery $query): JsonResponse
    {
        return ApiResponse::success(
            $query->for($request->user()),
            'Dashboard statistics retrieved successfully.',
        );
    }
}
