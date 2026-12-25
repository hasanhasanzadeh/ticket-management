<?php

namespace App\Modules\User\Infrastructure\Providers;

use Illuminate\Support\ServiceProvider;

class UserServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Routes are loaded from routes/api.php to keep /api/v1 registration explicit.
    }
}
