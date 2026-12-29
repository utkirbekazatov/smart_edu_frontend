<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Membership extends Model
{
    use Audited, SoftDeletes;

    protected $fillable = ['center_id', 'user_id', 'role', 'role_id', 'permissions'];

    protected $casts = ['permissions' => 'array'];

    public function customRole()
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    // Arxivlashda yozilish tarixi qoladi, faqat faol bog'lanishlar yopiladi
    protected static function booted(): void
    {
        static::deleted(function (Membership $m) {
            Enrollment::where('student_id', $m->id)->whereNull('ends_on')->update(['ends_on' => today()->toDateString()]);
            Group::where('teacher_id', $m->id)->update(['teacher_id' => null]);
            $m->user->tokens()->delete();
        });
    }

    // Arxivdagi a'zo qayta qo'shilsa, eski yozuv tiklanadi (tarixi bilan). Faol bo'lsa null.
    public static function join(int $center, User $user, array $data): ?self
    {
        $m = self::withTrashed()->where('center_id', $center)->where('user_id', $user->id)->first();
        if (! $m) {
            return self::create(['center_id' => $center, 'user_id' => $user->id] + $data);
        }
        if (! $m->trashed()) {
            return null;
        }
        $m->restore();
        $m->update($data + ['role_id' => null, 'permissions' => null]);

        return $m;
    }

    public function auditName(): ?string
    {
        return $this->user?->name;
    }

    // Shaxsiy ruxsatlar -> rol ruxsatlari -> standart
    public function perms(): array
    {
        if ($this->role === 'owner') {
            return Role::ALL;
        }
        if ($this->role === 'student') {
            return [];
        }
        $p = $this->permissions ?? $this->customRole?->permissions ?? ($this->role === 'teacher' ? Role::TEACHER_DEFAULT : []);

        return array_values(array_intersect(Role::ALL, $p));
    }

    public function center()
    {
        return $this->belongsTo(Center::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
