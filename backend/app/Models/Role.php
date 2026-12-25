<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    public const ALL = ['students.view', 'students.edit', 'teachers.view', 'teachers.edit', 'courses.view', 'courses.edit', 'groups.view', 'groups.edit'];

    public const TEACHER_DEFAULT = ['students.view', 'groups.view', 'courses.view'];

    protected $fillable = ['center_id', 'name', 'permissions'];

    protected $casts = ['permissions' => 'array'];

    // Faqat ma'lum ruxsatlar; "edit" bo'lsa "view" ham qo'shiladi
    public static function clean(array $perms): array
    {
        $perms = array_intersect(self::ALL, $perms);
        foreach ($perms as $p) {
            $perms[] = str_replace('.edit', '.view', $p);
        }

        return array_values(array_unique($perms));
    }
}
