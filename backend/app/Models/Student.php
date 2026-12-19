<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class Student extends Authenticatable
{
    use HasApiTokens, HasInvite;

    protected $fillable = [
        'name',
        'username',
        'password',
    ];

    protected $hidden = [
        'password',
    ];

    // O'quvchi qatnashadigan guruhlar
    public function groups()
    {
        return $this->belongsToMany(Group::class, 'group_student')->withTimestamps();
    }
}
