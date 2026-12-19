<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $fillable = ['name', 'permissions'];

    protected $casts = ['permissions' => 'array'];

    // Tizimdagi barcha ruxsatlar
    const ALL = [
        'students.view', 'students.edit',
        'teachers.view', 'teachers.edit',
        'courses.view', 'courses.edit',
        'groups.view', 'groups.edit',
    ];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    // Kirgan foydalanuvchining ruxsatlari ro'yxati
    public static function permsFor($u): array
    {
        if ($u instanceof User) {
            if ($u->is_owner) {
                return self::ALL;
            }
            $p = $u->role ? ($u->role->permissions ?? []) : [];
            return array_values(array_intersect(self::ALL, $p));
        }
        if ($u instanceof Teacher) {
            // O'qituvchi: faqat o'z guruhlari va o'quvchilarini ko'radi
            return ['students.view', 'groups.view', 'courses.view'];
        }
        return [];
    }

    public static function can($u, string $perm): bool
    {
        return in_array($perm, self::permsFor($u), true);
    }

    public static function isOwner($u): bool
    {
        return $u instanceof User && (bool) $u->is_owner;
    }
}
