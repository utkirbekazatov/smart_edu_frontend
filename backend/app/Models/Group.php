<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Group extends Model
{
    use Audited, SoftDeletes;

    protected static function booted(): void
    {
        static::deleted(function (Group $g) {
            $g->enrollments()->whereNull('ends_on')->update(['ends_on' => today()->toDateString()]);
            $g->slots()->delete(); // arxivdagi guruh xona va vaqtni band qilmaydi
        });
    }

    protected $fillable = ['center_id', 'course_id', 'teacher_id', 'name'];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function teacher()
    {
        return $this->belongsTo(Membership::class, 'teacher_id');
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function slots()
    {
        return $this->hasMany(ScheduleSlot::class);
    }
}
