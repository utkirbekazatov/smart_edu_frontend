<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuthLink extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'type', 'token_hash', 'expires_at'];

    protected $casts = ['expires_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
