<?php

use App\Modules\ExternalService\Presentation\Http\Controllers\FakeExternalTicketController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/internal/fake-external-tickets', FakeExternalTicketController::class)
    ->middleware('throttle:60,1');

Route::prefix('v1')->group(function (): void {
    require app_path('Modules/User/Presentation/Http/Routes/api.php');
    require app_path('Modules/Approval/Presentation/Http/Routes/api.php');
    require app_path('Modules/Ticket/Presentation/Http/Routes/api.php');
    require app_path('Modules/ExternalService/Presentation/Http/Routes/api.php');
    require app_path('Modules/Notification/Presentation/Http/Routes/api.php');
    require app_path('Modules/Dashboard/Presentation/Http/Routes/api.php');
});
