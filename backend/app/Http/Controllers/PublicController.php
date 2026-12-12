<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Group;
use App\Models\Student;
use App\Models\Teacher;

class PublicController extends Controller
{
    // Bosh sahifa uchun ochiq ma'lumot (login talab qilinmaydi).
    // Faqat ommaga ko'rsatish mumkin bo'lgan maydonlar qaytariladi:
    // login, parol va boshqa shaxsiy ma'lumotlar CHIQMAYDI.
    public function overview()
    {
        return response()->json([
            'stats' => [
                'students' => Student::count(),
                'teachers' => Teacher::count(),
                'courses'  => Course::count(),
                'groups'   => Group::count(),
            ],
            'courses' => Course::withCount('groups')
                ->orderBy('id')
                ->get(['id', 'name', 'description', 'price'])
                ->map(fn ($c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'description' => $c->description,
                    'price' => $c->price,
                    'groups_count' => $c->groups_count,
                ]),
            'teachers' => Teacher::orderBy('id')
                ->get(['id', 'name'])
                ->map(fn ($t) => ['id' => $t->id, 'name' => $t->name]),
        ], 200);
    }
}
