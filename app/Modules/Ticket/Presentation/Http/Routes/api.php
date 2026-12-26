<?php

use App\Modules\Approval\Presentation\Http\Controllers\TicketHistoryController;
use App\Modules\Ticket\Presentation\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/tickets', [TicketController::class, 'index']);
    Route::post('/tickets', [TicketController::class, 'store']);
    Route::get('/tickets/{ticket}', [TicketController::class, 'show']);
    Route::get('/tickets/{ticket}/history', TicketHistoryController::class);
    Route::get('/tickets/{ticket}/attachment', [TicketController::class, 'attachment']);
});
