<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use Audited;

    public const STUDY = ['students.view', 'students.edit', 'teachers.view', 'teachers.edit', 'courses.view', 'courses.edit', 'groups.view', 'groups.edit'];

    // ko'rish, to'lov qabul qilish, bekor qilish va chegirma, xarajat va maosh
    public const FINANCE = ['finance.view', 'finance.collect', 'finance.manage', 'finance.expenses'];

    public const ALL = [...self::STUDY, ...self::FINANCE];

    public const TEACHER_DEFAULT = ['students.view', 'groups.view', 'courses.view'];

    protected $fillable = ['center_id', 'name', 'permissions'];

    protected $casts = ['permissions' => 'array'];

    // Faqat ma'lum ruxsatlar; "edit" bo'lsa "view" ham qo'shiladi
    public static function clean(array $perms): array
    {
        $perms = array_intersect(self::ALL, $perms);
        foreach ($perms as $p) {
            $perms[] = str_starts_with($p, 'finance.') ? 'finance.view' : str_replace('.edit', '.view', $p);
        }

        return array_values(array_unique($perms));
    }
}
