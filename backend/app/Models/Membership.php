<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Membership extends Model
{
    protected $fillable = ['center_id', 'user_id', 'role', 'role_id', 'permissions'];

    protected $casts = ['permissions' => 'array'];

    public function customRole()
    {
        return $this->belongsTo(Role::class, 'role_id');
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
