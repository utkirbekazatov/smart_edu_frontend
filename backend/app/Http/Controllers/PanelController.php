<?php

namespace App\Http\Controllers;

use App\Models\AuthLink;
use App\Models\Center;
use App\Models\Course;
use App\Models\Group;
use App\Models\Membership;
use App\Models\Role;
use App\Models\ScheduleSlot;
use App\Models\TrustedDevice;
use App\Services\AuthLinks;
use App\Services\GroupAssigner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

// Admin panel uchun API (eski panel kutadigan ko'rinishda), hammasi o'z markazi ichida
class PanelController extends Controller
{
    private const DAYS = [1 => 'Du', 2 => 'Se', 3 => 'Ch', 4 => 'Pa', 5 => 'Ju', 6 => 'Sh', 7 => 'Ya'];

    private function me(Request $request): Membership
    {
        $m = self::primary($request->user());
        abort_unless($m !== null, 403, "Ruxsat yo'q");

        return $m;
    }

    private function need(Request $request, string $perm): int
    {
        $m = $this->me($request);
        abort_unless(in_array($perm, $m->perms(), true), 403, "Sizda bu amal uchun ruxsat yo'q");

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
        $me = $this->me($request);
        $perms = $me->perms();
        abort_unless(array_intersect($perms, ['students.view', 'teachers.view']) !== [], 403, "Ruxsat yo'q");
        $rows = Membership::with(['user', 'customRole:id,name,permissions'])->where('center_id', $me->center_id)->latest('id')->get()->groupBy('role');

        return [
            'teachers' => in_array('teachers.view', $perms, true) ? $rows->get('teacher', collect())->map(fn ($m) => $this->person($m) + [
                'role_id' => $m->role_id, 'permissions' => $m->permissions, 'role' => $m->customRole,
            ])->values() : [],
            'students' => in_array('students.view', $perms, true) ? $rows->get('student', collect())->map(fn ($m) => $this->person($m))->values() : [],
        ];
    }

    public function createUser(Request $request, MemberController $members, AuthLinks $links)
    {
        $role = $request->validate(['role' => 'required|in:teacher,student'])['role'];
        $center = $this->need($request, "{$role}s.edit");
        $data = $request->validate(['name' => 'required|string|max:255', 'email' => 'required|email|max:255']);

        // Guruhlar odam qo'shilishidan oldin tekshiriladi, chala saqlanib qolmasin
        $groups = $this->groupIds($request, $center, $role);
        $response = $members->add($links, $center, $data + ['role' => $role]);
        if ($groups) {
            DB::transaction(fn () => GroupAssigner::sync(Membership::findOrFail($response->getData()->id), $groups));
        }

        return $response;
    }

    // null = guruhlarga tegilmaydi
    private function groupIds(Request $request, int $center, string $role): ?array
    {
        if (! $request->has('group_ids')) {
            return null;
        }
        $this->need($request, 'groups.edit');
        $data = $request->validate([
            'group_ids' => 'present|array|max:50',
            'group_ids.*' => ['integer', Rule::exists('groups', 'id')->where('center_id', $center)->withoutTrashed()],
        ]);
        $ids = array_values(array_unique(array_map('intval', $data['group_ids'])));
        abort_if($role === 'teacher' && GroupAssigner::clash($ids), 422, "Tanlangan guruhlarning dars vaqti to'qnashadi");

        return $ids;
    }

    public function updateUser(Request $request, string $role, int $id)
    {
        abort_unless(in_array($role, ['teacher', 'student'], true), 404);
        $m = $this->member($this->need($request, "{$role}s.edit"), $role, $id);
        $data = $request->validate(['name' => 'required|string|max:255', 'email' => ['required', 'email', Rule::unique('users')->ignore($m->user_id)]]);
        $groups = $this->groupIds($request, $m->center_id, $role);
        $this->rename($m, $data);
        if ($groups !== null) {
            DB::transaction(fn () => GroupAssigner::sync($m, $groups));
        }
        // Ruxsatlarni faqat owner o'zgartiradi
        if ($role === 'teacher' && $this->me($request)->role === 'owner' && $request->has('role_id')) {
            $access = $request->validate([
                'role_id' => ['nullable', Rule::exists('roles', 'id')->where('center_id', $m->center_id)],
                'permissions' => 'nullable|array',
            ]);
            $m->update(['role_id' => $access['role_id'] ?? null, 'permissions' => isset($access['permissions']) ? Role::clean($access['permissions']) : null]);
        }

        return $this->person($m);
    }

    private function rename(Membership $m, array $data): void
    {
        $email = Str::lower($data['email']);
        $user = $m->user;
        // Akkaunt egasiniki: faollashgan yoki boshqa markazda ham bor bo'lsa, admin o'zgartira olmaydi
        if ($user->password || $user->memberships()->count() > 1) {
            abort_if($email !== $user->email || $data['name'] !== $user->name, 422, "Faollashgan foydalanuvchining ism va emailini o'zgartirib bo'lmaydi");

            return;
        }
        if ($email !== $user->email) {
            AuthLink::where('user_id', $user->id)->delete();
        }
        $user->update(['name' => $data['name'], 'email' => $email]);
    }

    public function deleteUser(Request $request, string $role, int $id)
    {
        abort_unless(in_array($role, ['teacher', 'student'], true), 404);
        $this->member($this->need($request, "{$role}s.edit"), $role, $id)->delete();

        return ['message' => 'Arxivlandi'];
    }

    public function invite(Request $request, AuthLinks $links, string $role, int $id)
    {
        if ($role === 'staff') {
            $me = $this->me($request);
            abort_unless($me->role === 'owner', 403, "Ruxsat yo'q");
            $m = Membership::where('center_id', $me->center_id)->where('role', 'admin')->findOrFail($id);
        } else {
            abort_unless(in_array($role, ['teacher', 'student'], true), 404);
            $m = $this->member($this->need($request, "{$role}s.edit"), $role, $id);
        }
        abort_if((bool) $m->user->password, 422, "Foydalanuvchi parolini o'rnatgan");
        abort_unless($links->send($m->user, 'invite'), 503, 'Email yuborilmadi');

        return ['message' => 'Taklif yuborildi'];
    }

    // Belgilanganlarga birdan taklif: parolini o'rnatganlar o'tkazib yuboriladi
    public function inviteBulk(Request $request, AuthLinks $links)
    {
        $data = $request->validate(['role' => 'required|in:teacher,student,staff', 'ids' => 'required|array|max:20', 'ids.*' => 'integer']);
        if ($data['role'] === 'staff') {
            $me = $this->me($request);
            abort_unless($me->role === 'owner', 403, "Ruxsat yo'q");
            [$center, $role] = [$me->center_id, 'admin'];
        } else {
            [$center, $role] = [$this->need($request, "{$data['role']}s.edit"), $data['role']];
        }

        $sent = $failed = 0;
        foreach (Membership::with('user')->where('center_id', $center)->where('role', $role)->whereIn('id', $data['ids'])->get() as $m) {
            if (! $m->user->password) {
                $links->send($m->user, 'invite') ? $sent++ : $failed++;
            }
        }

        return ['sent' => $sent, 'failed' => $failed];
    }

    // Admin parolni ko'rmaydi va o'rnatmaydi: foydalanuvchiga tiklash havolasi boradi
    public function resetPassword(Request $request, AuthLinks $links)
    {
        $data = $request->validate(['id' => 'required|integer', 'role' => 'required|in:teacher,student']);
        $m = $this->member($this->need($request, "{$data['role']}s.edit"), $data['role'], $data['id']);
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
        $m = $this->me($request);
        abort_unless($m->role === 'student' || in_array('courses.view', $m->perms(), true), 403, "Ruxsat yo'q");

        return Course::where('center_id', $m->center_id)->orderBy('id')->get();
    }

    private function courseData(Request $request): array
    {
        return $request->validate(['name' => 'required|string|max:100', 'description' => 'nullable|string|max:2000', 'price' => 'required|integer|min:0|max:1000000000']);
    }

    public function createCourse(Request $request)
    {
        $center = $this->need($request, 'courses.edit');

        return response()->json(Course::create($this->courseData($request) + ['center_id' => $center]), 201);
    }

    public function updateCourse(Request $request, int $id)
    {
        $course = Course::where('center_id', $this->need($request, 'courses.edit'))->findOrFail($id);
        $course->update($this->courseData($request));

        return $course;
    }

    public function deleteCourse(Request $request, int $id)
    {
        $course = Course::where('center_id', $this->need($request, 'courses.edit'))->findOrFail($id);
        abort_if($course->groups()->exists(), 422, "Bu kursda guruhlar bor. Avval ularni o'chiring.");
        $course->delete();

        return ['message' => 'Arxivlandi'];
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

    private function group(Group $g, bool $withStudents): array
    {
        return [
            'id' => $g->id, 'name' => $g->name, 'course_id' => $g->course_id, 'teacher_id' => $g->teacher_id,
            'days' => $this->days($g), 'start_time' => $g->slots->min('starts_at') ?? '', 'created_at' => $g->created_at,
            'course' => $g->course, 'teacher' => $g->teacher ? ['id' => $g->teacher->id, 'name' => $g->teacher->user->name] : null,
            'students' => $withStudents ? $g->enrollments->map(fn ($e) => $this->person($e->student))->values() : [],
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
        $m = $this->me($request);
        $perms = $m->perms();
        $query = $this->groupQuery($m->center_id)->orderBy('id');
        // Ruxsati yo'qlar faqat o'z guruhlarini ko'radi
        if (! in_array('groups.view', $perms, true)) {
            $query->where(fn ($q) => $q->where('teacher_id', $m->id)
                ->orWhereHas('enrollments', fn ($e) => $e->whereNull('ends_on')->where('student_id', $m->id)));
        }

        return $query->get()->map(fn ($g) => $this->group($g, in_array('students.view', $perms, true)));
    }

    public function saveGroup(Request $request, ?int $id = null)
    {
        $center = $this->need($request, 'groups.edit');
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'course_id' => ['required', Rule::exists('courses', 'id')->where('center_id', $center)->withoutTrashed()],
            'teacher_id' => ['nullable', Rule::exists('memberships', 'id')->where('center_id', $center)->where('role', 'teacher')->withoutTrashed()],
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
        Group::where('center_id', $this->need($request, 'groups.edit'))->findOrFail($id)->delete();

        return ['message' => 'Arxivlandi'];
    }

    public function setStudents(Request $request, int $id)
    {
        $center = $this->need($request, 'groups.edit');
        $group = Group::where('center_id', $center)->findOrFail($id);
        $data = $request->validate([
            'student_ids' => 'present|array|max:500',
            'student_ids.*' => ['integer', Rule::exists('memberships', 'id')->where('center_id', $center)->where('role', 'student')->withoutTrashed()],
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
