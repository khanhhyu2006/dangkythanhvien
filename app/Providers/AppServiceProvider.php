<?php

namespace App\Providers;

use App\Services\MailSettingsService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        MailSettingsService::applyRuntimeConfig();

        RateLimiter::for('login', function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->ip().'|'.strtolower((string) $request->input('email')));
        });

        RateLimiter::for('public-register', function (Request $request): Limit {
            return Limit::perMinute(15)->by($request->ip());
        });

        RateLimiter::for('public-lookup', function (Request $request): Limit {
            return Limit::perMinute(30)->by($request->ip());
        });
    }
}
