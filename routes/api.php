<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v1')->group(function (): void {
    require app_path('Modules/User/Presentation/Http/Routes/api.php');
    require app_path('Modules/Approval/Presentation/Http/Routes/api.php');
    require app_path('Modules/Ticket/Presentation/Http/Routes/api.php');
});
