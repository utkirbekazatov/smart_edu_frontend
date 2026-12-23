<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;

    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password'];

    public function memberships()
    {
        return $this->hasMany(Membership::class);
    }

    // Owner va admin uchun 2FA har doim majburiy
    public function requiresCodeAlways(): bool
    {
        return $this->memberships()->whereIn('role', ['owner', 'admin'])->exists();
    }
}
