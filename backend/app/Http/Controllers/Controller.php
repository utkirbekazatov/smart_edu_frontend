<?php

namespace App\Http\Controllers;

use App\Models\Membership;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;

abstract class Controller
{
    // Panelda ishlaydigan a'zolik: owner, keyin admin, o'qituvchi, o'quvchi
    public static function primary(User $user): ?Membership
    {
        $order = ['owner' => 0, 'admin' => 1, 'teacher' => 2, 'student' => 3];

        return $user->memberships()->orderBy('id')->get()->sortBy(fn ($m) => $order[$m->role] ?? 9)->first();
    }

    // Shu markazda to'liq huquqli boshqaruvchi (owner yoki barcha ruxsatli admin)
    protected function manager(Request $request, int $center): Membership
    {
        $m = $request->user()->memberships()->where('center_id', $center)->whereIn('role', ['owner', 'admin'])->first();
        abort_unless($m !== null && array_diff(Role::STUDY, $m->perms()) === [], 403, "Ruxsat yo'q");

        return $m;
    }
}
