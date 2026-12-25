<?php

use App\Modules\ExternalService\Presentation\Http\Controllers\ExternalServiceLogController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/tickets/{ticket}/external-logs', ExternalServiceLogController::class);
});
