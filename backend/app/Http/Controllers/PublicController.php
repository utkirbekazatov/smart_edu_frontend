<?php

namespace App\Http\Controllers;

use App\Models\Center;
use App\Models\Course;
use App\Models\Group;
use App\Models\Membership;
use Illuminate\Support\Facades\Cache;

class PublicController extends Controller
{
    // Bosh sahifa: birinchi markazning ochiq ma'lumoti. Email va ro'yxatlar chiqmaydi.
    public function overview()
    {
        return response()->json(Cache::remember('public.overview', 60, function () {
            $center = Center::orderBy('id')->value('id');
            $members = fn (string $role) => Membership::where('center_id', $center)->where('role', $role);

            return [
                'stats' => [
                    'students' => $members('student')->count(),
                    'teachers' => $members('teacher')->count(),
                    'courses' => Course::where('center_id', $center)->count(),
                    'groups' => Group::where('center_id', $center)->count(),
                ],
                'courses' => Course::where('center_id', $center)->withCount('groups')->orderBy('id')->get()
                    ->map(fn ($c) => $c->only(['id', 'name', 'description', 'price', 'groups_count']))->all(),
                'teachers' => $members('teacher')->with('user:id,name')->get()
                    ->map(fn ($m) => ['id' => $m->id, 'name' => $m->user->name])->all(),
            ];
        }));
    }
}
