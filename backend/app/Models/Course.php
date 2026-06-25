<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    protected $fillable = ['name', 'description', 'price'];

    // Bitta kursning ko'plab guruhlari bo'lishi mumkin
    public function groups()
    {
        return $this->hasMany(Group::class);
    }
}