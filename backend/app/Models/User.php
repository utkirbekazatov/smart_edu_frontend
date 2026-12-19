<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasInvite;

    protected $fillable = [
        'name',
        'username',
        'password',
        'role_id',
        'is_owner',
        'permissions',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'is_owner' => 'boolean',
        'permissions' => 'array',
    ];

    public function role()
    {
        return $this->belongsTo(Role::class);
    }
}
