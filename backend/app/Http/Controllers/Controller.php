<?php

namespace App\Http\Controllers;

use App\Models\Membership;
use Illuminate\Http\Request;

abstract class Controller
{
    // Faqat shu markazning owner/admini
    protected function manager(Request $request, int $center): Membership
    {
        $m = $request->user()->memberships()->where('center_id', $center)->whereIn('role', ['owner', 'admin'])->first();
        abort_unless($m !== null, 403, "Ruxsat yo'q");

        return $m;
    }
}
