<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Group extends Model
{
    protected $fillable = ['name', 'course_id', 'teacher_id', 'days', 'start_time'];

    // Guruh bitta kursga tegishli
    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    // Guruh bitta o'qituvchiga tegishli
    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    // Guruhdagi o'quvchilar
    public function students()
    {
        return $this->belongsToMany(Student::class, 'group_student')->withTimestamps();
    }
}
