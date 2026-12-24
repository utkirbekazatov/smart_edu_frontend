<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Enrollment extends Model
{
    protected $fillable = ['group_id', 'student_id', 'price', 'starts_on', 'ends_on'];

    public function student()
    {
        return $this->belongsTo(Membership::class, 'student_id');
    }

    public function group()
    {
        return $this->belongsTo(Group::class);
    }
}
