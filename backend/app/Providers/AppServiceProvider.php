<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // 30 kun ishlatilmagan sessiya yaroqsiz (tozalashni kutmasdan)
        Sanctum::authenticateAccessTokensUsing(
            fn ($token, $valid) => $valid && ($token->last_used_at ?? $token->created_at)->gt(now()->subDays(30))
        );
    }
}
