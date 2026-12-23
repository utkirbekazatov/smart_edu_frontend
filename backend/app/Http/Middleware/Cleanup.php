<?php

namespace App\Http\Middleware;

use App\Models\AuthLink;
use App\Models\EmailCode;
use App\Models\TrustedDevice;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\PersonalAccessToken;

// Muddati tugagan yozuvlarni soatiga bir marta, javob yuborilgandan keyin o'chiradi
class Cleanup
{
    public function handle(Request $request, Closure $next)
    {
        return $next($request);
    }

    public function terminate(): void
    {
        if (! Cache::add('cleanup', true, 3600)) {
            return;
        }
        foreach ([AuthLink::class, EmailCode::class, TrustedDevice::class] as $model) {
            $model::where('expires_at', '<=', now())->delete();
        }
        $limit = now()->subDays(30);
        PersonalAccessToken::where('last_used_at', '<', $limit)
            ->orWhere(fn ($q) => $q->whereNull('last_used_at')->where('created_at', '<', $limit))
            ->delete();
    }
}
