<?php

namespace App\Providers;

use App\Http\Middleware\ApprovalAuthMiddleware;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ApprovalAuthMiddleware::class);
    }

    public function boot(): void
    {
        app('router')->aliasMiddleware('approval.auth', ApprovalAuthMiddleware::class);
    }
}
