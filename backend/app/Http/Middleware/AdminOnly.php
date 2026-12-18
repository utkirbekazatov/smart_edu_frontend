<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\User;

// Faqat administrator (users jadvali) kira oladi. O'qituvchi/o'quvchi tokeni 403 oladi.
class AdminOnly
{
    public function handle(Request $request, Closure $next)
    {
        if (!($request->user() instanceof User)) {
            return response()->json(['message' => 'Bu amal faqat administrator uchun'], 403);
        }
        return $next($request);
    }
}
