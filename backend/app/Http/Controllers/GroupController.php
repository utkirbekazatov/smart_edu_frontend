<?php

namespace App\Http\Controllers;

use App\Models\Center;
use App\Models\Group;
use App\Models\Membership;
use App\Models\ScheduleSlot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class GroupController extends Controller
{
    private function group(Request $request, int $center, int $id): Group
    {
        $this->manager($request, $center);

        return Group::where('center_id', $center)->findOrFail($id);
    }

    private function active($q)
    {
        return $q->whereNull('ends_on');
    }

    // Tanlash ro'yxatlari uchun o'qituvchi va o'quvchilar
    public function options(Request $request, int $center)
    {
        $this->manager($request, $center);
        $rows = Membership::with('user:id,name,email')->where('center_id', $center)->whereIn('role', ['teacher', 'student'])->get()
            ->map(fn ($m) => ['id' => $m->id, 'role' => $m->role, 'name' => $m->user->name, 'email' => $m->user->email])->sortBy('name')->values();

        return ['teachers' => $rows->where('role', 'teacher')->values(), 'students' => $rows->where('role', 'student')->values()];
    }

    public function index(Request $request, int $center)
    {
        $this->manager($request, $center);

        return Group::with(['course:id,name,price', 'teacher.user:id,name'])
            ->withCount(['enrollments as students_count' => fn ($q) => $this->active($q)])
            ->where('center_id', $center)->orderBy('name')->get();
    }

    public function show(Request $request, int $center, int $id)
    {
        return $this->group($request, $center, $id)->load([
            'enrollments' => fn ($q) => $this->active($q),
            'enrollments.student.user:id,name,email',
            'slots' => fn ($q) => $q->orderBy('weekday')->orderBy('starts_at'),
            'slots.room:id,name',
        ]);
    }

    private function data(Request $request, int $center): array
    {
        return $request->validate([
            'name' => 'required|string|max:100',
            'course_id' => ['required', Rule::exists('courses', 'id')->where('center_id', $center)->withoutTrashed()],
            'teacher_id' => ['nullable', Rule::exists('memberships', 'id')->where('center_id', $center)->where('role', 'teacher')->withoutTrashed()],
        ]);
    }

    public function store(Request $request, int $center)
    {
        $this->manager($request, $center);

        return response()->json(Group::create($this->data($request, $center) + ['center_id' => $center]), 201);
    }

    public function update(Request $request, int $center, int $id)
    {
        $group = $this->group($request, $center, $id);
        $data = $this->data($request, $center);

        return DB::transaction(function () use ($group, $data, $center) {
            Center::whereKey($center)->lockForUpdate()->first();
            // O'qituvchi almashsa, uning jadvali bilan to'qnashuv tekshiriladi
            if (! empty($data['teacher_id']) && (int) $data['teacher_id'] !== (int) $group->teacher_id) {
                foreach ($group->slots as $slot) {
                    abort_if($this->overlap($slot->weekday, $slot->starts_at, $slot->ends_at)
                        ->whereHas('group', fn ($q) => $q->where('teacher_id', $data['teacher_id'])->where('id', '!=', $group->id))->exists(),
                        422, "O'qituvchining bu vaqtda boshqa darsi bor");
                }
            }
            $group->update($data);

            return $group;
        });
    }

    public function destroy(Request $request, int $center, int $id)
    {
        $this->group($request, $center, $id)->delete();

        return response()->json(['message' => "Guruh o'chirildi"]);
    }

    public function enroll(Request $request, int $center, int $id)
    {
        $group = $this->group($request, $center, $id);
        $data = $request->validate([
            'student_id' => ['required', Rule::exists('memberships', 'id')->where('center_id', $center)->where('role', 'student')->withoutTrashed()],
            'price' => 'nullable|integer|min:0|max:1000000000',
        ]);
        $row = $this->active($group->enrollments())->firstOrCreate(
            ['student_id' => $data['student_id']],
            ['price' => $data['price'] ?? null, 'starts_on' => today()->toDateString()],
        );

        return response()->json($row, 201);
    }

    // O'chirilmaydi: tarix (keyingi to'lov va davomat uchun) saqlanadi
    public function unenroll(Request $request, int $center, int $id, int $enrollment)
    {
        $row = $this->active($this->group($request, $center, $id)->enrollments())->findOrFail($enrollment);
        $row->update(['ends_on' => today()->toDateString()]);

        return response()->json(['message' => 'Guruhdan chiqarildi']);
    }

    private function overlap(int $weekday, string $from, string $to)
    {
        return ScheduleSlot::where('weekday', $weekday)->where('starts_at', '<', $to)->where('ends_at', '>', $from);
    }

    public function addSlot(Request $request, int $center, int $id)
    {
        $group = $this->group($request, $center, $id);
        $data = $request->validate([
            'weekday' => 'required|integer|between:1,7',
            'starts_at' => 'required|date_format:H:i',
            'ends_at' => 'required|date_format:H:i|after:starts_at',
            'room_id' => ['nullable', Rule::exists('rooms', 'id')->where('center_id', $center)],
        ]);

        return DB::transaction(function () use ($group, $data, $center) {
            // Parallel so'rovlar bir xonani ikki marta band qilmasligi uchun
            Center::whereKey($center)->lockForUpdate()->first();
            $busy = fn () => $this->overlap((int) $data['weekday'], $data['starts_at'], $data['ends_at']);

            abort_if($busy()->where('group_id', $group->id)->exists(), 422, 'Guruhning bu vaqtda darsi bor');
            abort_if(! empty($data['room_id']) && $busy()->where('room_id', $data['room_id'])->exists(), 422, 'Xona bu vaqtda band');
            abort_if($group->teacher_id && $busy()->whereHas('group', fn ($q) => $q->where('teacher_id', $group->teacher_id))->exists(),
                422, "O'qituvchining bu vaqtda boshqa darsi bor");

            return response()->json($group->slots()->create($data), 201);
        });
    }

    public function removeSlot(Request $request, int $center, int $id, int $slot)
    {
        $this->group($request, $center, $id)->slots()->findOrFail($slot)->delete();

        return response()->json(['message' => "O'chirildi"]);
    }

    // O'qituvchi va o'quvchi: faqat o'z guruhlari
    public function mine(Request $request)
    {
        $ids = $request->user()->memberships()->pluck('id');

        return Group::with(['course:id,name', 'teacher.user:id,name', 'slots' => fn ($q) => $q->orderBy('weekday')->orderBy('starts_at'), 'slots.room:id,name'])
            ->where(fn ($q) => $q->whereIn('teacher_id', $ids)
                ->orWhereHas('enrollments', fn ($e) => $this->active($e)->whereIn('student_id', $ids)))
            ->get()
            ->map(fn ($g) => [
                'id' => $g->id, 'name' => $g->name, 'course' => $g->course->name,
                'teacher' => $g->teacher?->user->name,
                'slots' => $g->slots->map(fn ($s) => ['weekday' => $s->weekday, 'starts_at' => $s->starts_at, 'ends_at' => $s->ends_at, 'room' => $s->room?->name]),
                // Ro'yxatni faqat guruh o'qituvchisi ko'radi
                'students' => $ids->contains($g->teacher_id)
                    ? $this->active($g->enrollments())->with('student.user:id,name')->get()->map(fn ($e) => $e->student->user->name)
                    : null,
            ]);
    }
}
