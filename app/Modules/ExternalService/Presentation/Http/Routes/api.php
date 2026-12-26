<?php

use App\Modules\ExternalService\Presentation\Http\Controllers\ExternalServiceLogController;
use App\Modules\ExternalService\Presentation\Http\Controllers\FailedDeliveryController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/external-deliveries/failed', [FailedDeliveryController::class, 'index']);
    Route::post('/external-deliveries/retry', [FailedDeliveryController::class, 'bulkRetry']);
    Route::post('/tickets/{ticket}/retry-delivery', [FailedDeliveryController::class, 'retry']);
    Route::get('/tickets/{ticket}/external-logs', ExternalServiceLogController::class);
});
