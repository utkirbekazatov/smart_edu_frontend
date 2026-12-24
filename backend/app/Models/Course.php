<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    protected $fillable = ['center_id', 'name', 'description', 'price'];

    public function groups()
    {
        return $this->hasMany(Group::class);
    }
}
