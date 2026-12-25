<?php

namespace App\Http\Controllers;

use App\Models\Center;
use App\Models\Course;
use App\Models\Group;
use App\Models\Membership;
use App\Models\ScheduleSlot;
use App\Models\TrustedDevice;
use App\Services\AuthLinks;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

// Admin panel uchun API (eski panel kutadigan ko'rinishda), hammasi o'z markazi ichida
class PanelController extends Controller
{
    private const DAYS = [1 => 'Du', 2 => 'Se', 3 => 'Ch', 4 => 'Pa', 5 => 'Ju', 6 => 'Sh', 7 => 'Ya'];

    private function center(Request $request): int
    {
        $m = $request->user()->memberships()->whereIn('role', ['owner', 'admin'])->orderBy('id')->first();
        abort_unless($m !== null, 403, "Ruxsat yo'q");

        return $m->center_id;
    }

    private function person(Membership $m): array
    {
        return [
            'id' => $m->id, 'name' => $m->user->name, 'email' => $m->user->email,
            'username' => Str::before($m->user->email, '@'),
            'created_at' => $m->created_at, 'invite_pending' => ! $m->user->password,
        ];
    }

    private function member(int $center, string $role, int $id): Membership
    {
        abort_unless(in_array($role, ['teacher', 'student'], true), 404);

        return Membership::where('center_id', $center)->where('role', $role)->findOrFail($id);
    }

    public function users(Request $request)
    {
        $rows = Membership::with('user')->where('center_id', $this->center($request))->latest('id')->get()->groupBy('role');
        $list = fn (string $r) => $rows->get($r, collect())->map(fn ($m) => $this->person($m))->values();

        return ['teachers' => $list('teacher'), 'students' => $list('student')];
    }

    public function createUser(Request $request, MemberController $members, AuthLinks $links)
    {
        $center = $this->center($request);
        $request->validate(['role' => 'required|in:teacher,student']);

        return $members->store($request, $links, $center);
    }

    public function updateUser(Request $request, string $role, int $id)
    {
        $m = $this->member($this->center($request), $role, $id);
        $data = $request->validate(['name' => 'required|string|max:255', 'email' => ['required', 'email', Rule::unique('users')->ignore($m->user_id)]]);
        $email = Str::lower($data['email']);
        $user = $m->user;
        // Akkaunt egasiniki: faollashgan yoki boshqa markazda ham bor bo'lsa, admin o'zgartira olmaydi
        $locked = $user->password || $user->memberships()->count() > 1;
        abort_if($locked && ($email !== $user->email || $data['name'] !== $user->name), 422, "Faollashgan foydalanuvchining ism va emailini o'zgartirib bo'lmaydi");
        if (! $locked) {
            $user->update(['name' => $data['name'], 'email' => $email]);
            $user->id && \App\Models\AuthLink::where('user_id', $user->id)->delete();
        }

        return $this->person($m);
    }

    public function deleteUser(Request $request, string $role, int $id)
    {
        $this->member($this->center($request), $role, $id)->delete();

        return ['message' => "O'chirildi"];
    }

    public function invite(Request $request, AuthLinks $links, string $role, int $id)
    {
        $m = $this->member($this->center($request), $role, $id);
        abort_if((bool) $m->user->password, 422, "Foydalanuvchi parolini o'rnatgan");
        abort_unless($links->send($m->user, 'invite'), 503, 'Email yuborilmadi');

        return ['message' => 'Taklif yuborildi'];
    }

    // Admin parolni ko'rmaydi va o'rnatmaydi: foydalanuvchiga tiklash havolasi boradi
    public function resetPassword(Request $request, AuthLinks $links)
    {
        $center = $this->center($request);
        $data = $request->validate(['id' => 'required|integer', 'role' => 'required|string']);
        $m = $this->member($center, $data['role'], $data['id']);
        abort_unless($links->send($m->user, $m->user->password ? 'reset' : 'invite'), 503, 'Email yuborilmadi');

        return ['message' => 'Havola yuborildi'];
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate(['old_password' => 'required|string', 'new_password' => 'required|string|min:8']);
        $user = $request->user();
        abort_unless(Hash::check($data['old_password'], $user->password), 422, "Eski parol noto'g'ri");
        $user->update(['password' => Hash::make($data['new_password'])]);
        $user->tokens()->delete();
        TrustedDevice::where('user_id', $user->id)->delete();

        return ['message' => "Parol o'zgardi"];
    }

    public function courses(Request $request)
    {
        return Course::where('center_id', $this->center($request))->orderBy('id')->get();
    }

    private function courseData(Request $request): array
    {
        return $request->validate(['name' => 'required|string|max:100', 'description' => 'nullable|string|max:2000', 'price' => 'required|integer|min:0|max:1000000000']);
    }

    public function createCourse(Request $request)
    {
        $center = $this->center($request);

        return response()->json(Course::create($this->courseData($request) + ['center_id' => $center]), 201);
    }

    public function updateCourse(Request $request, int $id)
    {
        $course = Course::where('center_id', $this->center($request))->findOrFail($id);
        $course->update($this->courseData($request));

        return $course;
    }

    public function deleteCourse(Request $request, int $id)
    {
        $course = Course::where('center_id', $this->center($request))->findOrFail($id);
        abort_if($course->groups()->exists(), 422, "Bu kursda guruhlar bor. Avval ularni o'chiring.");
        $course->delete();

        return ['message' => "O'chirildi"];
    }

    private function days(Group $g): string
    {
        $d = $g->slots->pluck('weekday')->unique()->sort()->values()->all();

        return match (true) {
            $d === [1, 3, 5] => 'Toq',
            $d === [2, 4, 6] => 'Juft',
            count($d) === 7 => 'Har kuni',
            default => implode(', ', array_map(fn ($n) => self::DAYS[$n], $d)),
        };
    }

    private function parseDays(string $text): array
    {
        $s = Str::lower($text);
        if (str_contains($s, 'har')) {
            return range(1, 7);
        }
        if (str_contains($s, 'toq')) {
            return [1, 3, 5];
        }
        if (str_contains($s, 'juft')) {
            return [2, 4, 6];
        }
        $prefix = ['du' => 1, 'se' => 2, 'ch' => 3, 'pa' => 4, 'ju' => 5, 'sh' => 6, 'ya' => 7];
        $out = [];
        foreach (preg_split("/[^a-z']+/", $s, -1, PREG_SPLIT_NO_EMPTY) as $word) {
            if ($n = $prefix[substr($word, 0, 2)] ?? null) {
                $out[$n] = $n;
            }
        }
        abort_if(! $out, 422, 'Kunlarni "Toq", "Juft" yoki "Du, Ch" ko\'rinishida yozing');

        return array_values($out);
    }

    private function group(Group $g): array
    {
        return [
            'id' => $g->id, 'name' => $g->name, 'course_id' => $g->course_id, 'teacher_id' => $g->teacher_id,
            'days' => $this->days($g), 'start_time' => $g->slots->min('starts_at') ?? '', 'created_at' => $g->created_at,
            'course' => $g->course, 'teacher' => $g->teacher ? ['id' => $g->teacher->id, 'name' => $g->teacher->user->name] : null,
            'students' => $g->enrollments->map(fn ($e) => $this->person($e->student))->values(),
            'students_count' => $g->enrollments->count(),
        ];
    }

    private function groupQuery(int $center)
    {
        return Group::with(['course', 'teacher.user', 'slots', 'enrollments' => fn ($q) => $q->whereNull('ends_on'), 'enrollments.student.user'])
            ->where('center_id', $center);
    }

    public function groups(Request $request)
    {
        return $this->groupQuery($this->center($request))->orderBy('id')->get()->map(fn ($g) => $this->group($g));
    }

    public function saveGroup(Request $request, ?int $id = null)
    {
        $center = $this->center($request);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'course_id' => ['required', Rule::exists('courses', 'id')->where('center_id', $center)],
            'teacher_id' => ['nullable', Rule::exists('memberships', 'id')->where('center_id', $center)->where('role', 'teacher')],
            'days' => 'nullable|string|max:60',
            'start_time' => 'nullable|date_format:H:i',
        ]);

        return DB::transaction(function () use ($center, $data, $id) {
            Center::whereKey($center)->lockForUpdate()->first();
            $group = $id ? $this->groupQuery($center)->findOrFail($id) : new Group(['center_id' => $center]);
            $old = $id ? $group->slots : collect();
            $unchanged = $id && ($data['days'] ?? '') === $this->days($group) && ($data['start_time'] ?? '') === ($old->min('starts_at') ?? '');
            $group->fill(['name' => $data['name'], 'course_id' => $data['course_id'], 'teacher_id' => $data['teacher_id'] ?? null])->save();

            if ($unchanged || empty($data['days']) || empty($data['start_time'])) {
                $slots = $old->map->only(['weekday', 'starts_at', 'ends_at', 'room_id'])->all();
            } else {
                // Dars davomiyligi: oldingisi saqlanadi, yangi guruhda 90 daqiqa
                $first = $old->first();
                $minutes = $first ? (int) abs(strtotime($first->ends_at) - strtotime($first->starts_at)) / 60 : 90;
                $end = date('H:i', strtotime($data['start_time']) + $minutes * 60);
                abort_if($end <= $data['start_time'], 422, 'Dars yarim tundan oshmasligi kerak');
                $slots = array_map(fn ($day) => [
                    'weekday' => $day, 'starts_at' => $data['start_time'], 'ends_at' => $end,
                    'room_id' => $old->firstWhere('weekday', $day)?->room_id,
                ], $this->parseDays($data['days']));
            }

            foreach ($slots as $s) {
                $busy = fn () => ScheduleSlot::where('group_id', '!=', $group->id)->where('weekday', $s['weekday'])
                    ->where('starts_at', '<', $s['ends_at'])->where('ends_at', '>', $s['starts_at']);
                abort_if($group->teacher_id && $busy()->whereHas('group', fn ($q) => $q->where('teacher_id', $group->teacher_id))->exists(),
                    422, "O'qituvchining bu vaqtda boshqa darsi bor");
                abort_if($s['room_id'] && $busy()->where('room_id', $s['room_id'])->exists(), 422, 'Xona bu vaqtda band');
            }
            $group->slots()->delete();
            $group->slots()->createMany($slots);

            return response()->json(['id' => $group->id], $id ? 200 : 201);
        });
    }

    public function deleteGroup(Request $request, int $id)
    {
        Group::where('center_id', $this->center($request))->findOrFail($id)->delete();

        return ['message' => "O'chirildi"];
    }

    public function setStudents(Request $request, int $id)
    {
        $center = $this->center($request);
        $group = Group::where('center_id', $center)->findOrFail($id);
        $data = $request->validate([
            'student_ids' => 'present|array|max:500',
            'student_ids.*' => ['integer', Rule::exists('memberships', 'id')->where('center_id', $center)->where('role', 'student')],
        ]);

        DB::transaction(function () use ($group, $data) {
            $active = $group->enrollments()->whereNull('ends_on')->pluck('student_id')->all();
            $group->enrollments()->whereNull('ends_on')->whereNotIn('student_id', $data['student_ids'])->update(['ends_on' => today()->toDateString()]);
            foreach (array_diff(array_unique($data['student_ids']), $active) as $student) {
                $group->enrollments()->create(['student_id' => $student, 'starts_on' => today()->toDateString()]);
            }
        });

        return ['message' => 'Saqlandi'];
    }
}
