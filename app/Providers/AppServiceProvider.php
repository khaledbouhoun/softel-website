<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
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
        // Sign-in, sign-up and password recovery: per IP + e-mail, plus a looser per-IP ceiling.
        RateLimiter::for('portal-auth', fn (Request $request) => [
            Limit::perMinute(5)->by($request->ip().'|'.mb_strtolower((string) $request->input('email'))),
            Limit::perMinute(20)->by($request->ip()),
        ]);

        // Sidebar badges (support awaiting the customer, locked downloads). Filled from the overview/downloads
        // responses and kept in the session so the layout never makes an extra CRM call.
        View::composer('portal.layout', function ($view) {
            $nav = (array) session('portal_nav', []);
            $view->with([
                'awaitingCount' => (int) ($nav['awaiting_customer'] ?? 0),
                'maintenanceExpired' => (bool) ($nav['maintenance_expired'] ?? false),
            ]);
        });
    }
}
