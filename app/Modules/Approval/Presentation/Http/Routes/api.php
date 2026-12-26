<?php

use App\Modules\Approval\Presentation\Http\Controllers\ApprovalController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/tickets/bulk-approve', [ApprovalController::class, 'bulkApprove']);
    Route::post('/tickets/{ticket}/approve', [ApprovalController::class, 'approve']);
    Route::post('/tickets/{ticket}/reject', [ApprovalController::class, 'reject']);
});
