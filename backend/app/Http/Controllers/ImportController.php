<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Group;
use App\Models\Membership;
use App\Models\User;
use App\Services\AuthLinks;
use App\Services\GroupAssigner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

// Fayldan o'quvchi/o'qituvchi qo'shish. Frontend qatorlarni bo'laklab yuboradi.
class ImportController extends Controller
{
    public function store(Request $request, AuthLinks $links)
    {
        $data = $request->validate([
            'role' => 'required|in:teacher,student',
            'send_invites' => 'required|boolean',
            'rows' => 'required|array|max:50',
        ]);
        $me = self::primary($request->user());
        $perms = $me?->perms() ?? [];
        abort_unless(in_array("{$data['role']}s.edit", $perms, true), 403, "Sizda bu amal uchun ruxsat yo'q");

        $student = $data['role'] === 'student';
        $groups = Group::where('center_id', $me->center_id)->get()->groupBy(fn ($g) => Str::lower(trim($g->name)));
        $canGroup = in_array('groups.edit', $perms, true);

        return ['results' => array_map(function ($row) use ($data, $me, $student, $groups, $canGroup, $links) {
            $row = array_map(fn ($v) => is_scalar($v) ? trim((string) $v) : '', (array) $row);
            $row['email'] = Str::lower($row['email'] ?? '');
            $check = Validator::make($row, [
                'name' => 'required|string|max:255', 'email' => 'required|email|max:255',
                'phone' => 'nullable|max:30', 'parent_phone' => 'nullable|max:30',
            ]);
            if ($check->fails()) {
                return ['status' => 'error', 'note' => "Ism, email yoki telefon noto'g'ri"];
            }

            $notes = [];
            $user = DB::transaction(function () use ($row, $data, $me, $student, $groups, $canGroup, &$notes) {
                $user = User::firstOrCreate(['email' => $row['email']], ['name' => $row['name']]);
                if ($user->memberships()->where('center_id', $me->center_id)->exists()) {
                    return null;
                }
                $m = Membership::create(['center_id' => $me->center_id, 'user_id' => $user->id, 'role' => $data['role']]);
                foreach ($student ? ['phone' => [$row['name'], "O'zi"], 'parent_phone' => ['Ota-ona', 'Ota-ona']] : [] as $key => [$name, $relation]) {
                    if (! empty($row[$key])) {
                        Contact::create(['membership_id' => $m->id, 'name' => Str::limit($name, 90, ''), 'relation' => $relation, 'phone' => $row[$key]]);
                    }
                }
                if (! empty($row['group'])) {
                    $found = $groups->get(Str::lower($row['group']));
                    if (! $canGroup) {
                        $notes[] = "guruhga qo'shishga ruxsat yo'q";
                    } elseif (! $found) {
                        $notes[] = "\"{$row['group']}\" guruhi topilmadi";
                    } elseif ($found->count() > 1) {
                        $notes[] = "\"{$row['group']}\" nomli guruh bir nechta";
                    } elseif ($student) {
                        $found->first()->enrollments()->create(['student_id' => $m->id, 'starts_on' => today()->toDateString()]);
                    } else {
                        $group = $found->first()->fresh();
                        $mine = Group::where('teacher_id', $m->id)->pluck('id')->all();
                        if ($group->teacher_id) {
                            $notes[] = "\"{$group->name}\" guruhida boshqa o'qituvchi bor";
                        } elseif (GroupAssigner::clash([...$mine, $group->id])) {
                            $notes[] = "\"{$group->name}\" vaqti to'qnashadi";
                        } else {
                            $group->update(['teacher_id' => $m->id]);
                        }
                    }
                }

                return $user;
            });

            if (! $user) {
                return ['status' => 'skipped', 'note' => 'Bu email markazda allaqachon bor'];
            }
            if ($data['send_invites'] && ! $user->password && ! $links->send($user, 'invite')) {
                $notes[] = 'taklif xati ketmadi';
            }

            return ['status' => 'added', 'note' => implode(', ', $notes)];
        }, array_values($data['rows']))];
    }
}
