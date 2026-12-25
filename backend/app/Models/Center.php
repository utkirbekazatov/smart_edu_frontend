<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Center extends Model
{
    protected $fillable = ['name', 'settings'];

    protected $casts = ['settings' => 'array'];
}
