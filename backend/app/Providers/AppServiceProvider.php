<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Visitors (contact form) get a small limit; logged-in admins a large one.
        RateLimiter::for('db-write', function (Request $request) {
            $user = auth('sanctum')->user();

            return $user && $user->isAdmin()
                ? Limit::perMinute(600)->by('admin:'.$user->id)
                : Limit::perMinute(10)->by($request->ip());
        });
    }
}
