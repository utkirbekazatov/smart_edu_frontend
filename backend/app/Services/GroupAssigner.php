<?php

namespace App\Services;

use App\Models\Group;
use App\Models\Membership;
use App\Models\ScheduleSlot;

// Odam tomonidan guruhga biriktirish: o'quvchi a'zo bo'ladi, o'qituvchi guruhga ustoz bo'ladi
class GroupAssigner
{
    // O'qituvchining tanlangan guruhlari vaqt bo'yicha to'qnashmasligi kerak
    public static function clash(array $groupIds): bool
    {
        $slots = ScheduleSlot::whereIn('group_id', $groupIds)->get();
        foreach ($slots as $a) {
            foreach ($slots as $b) {
                if ($a->group_id !== $b->group_id && $a->weekday === $b->weekday && $a->starts_at < $b->ends_at && $a->ends_at > $b->starts_at) {
                    return true;
                }
            }
        }

        return false;
    }

    // Berilgan ro'yxat odamning to'liq guruhlari: qolganlaridan chiqariladi
    public static function sync(Membership $m, array $groupIds): void
    {
        $today = today()->toDateString();

        if ($m->role === 'teacher') {
            Group::where('teacher_id', $m->id)->whereNotIn('id', $groupIds)->update(['teacher_id' => null]);
            Group::where('center_id', $m->center_id)->whereIn('id', $groupIds)->update(['teacher_id' => $m->id]);

            return;
        }

        $mine = fn () => \App\Models\Enrollment::where('student_id', $m->id)->whereNull('ends_on');
        $mine()->whereNotIn('group_id', $groupIds)->update(['ends_on' => $today]);
        foreach (array_diff($groupIds, $mine()->pluck('group_id')->all()) as $group) {
            Group::where('center_id', $m->center_id)->findOrFail($group)->enrollments()->create(['student_id' => $m->id, 'starts_on' => $today]);
        }
    }
}
