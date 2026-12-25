<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RateLimiter::for('auth', function (Request $request) {
            $who = Str::lower((string) ($request->input('email') ?: $request->input('challenge') ?: $request->input('token')));

            return [
                Limit::perMinute(10)->by('who:'.sha1($who.'|'.$request->ip())),
                Limit::perMinute(120)->by('ip:'.$request->ip()),
            ];
        });

        // 30 kun ishlatilmagan sessiya yaroqsiz (tozalashni kutmasdan)
        Sanctum::authenticateAccessTokensUsing(
            fn ($token, $valid) => $valid && ($token->last_used_at ?? $token->created_at)->gt(now()->subDays(30))
        );
    }
}
