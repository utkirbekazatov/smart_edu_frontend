<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScheduleSlot extends Model
{
    public $timestamps = false;

    protected $fillable = ['group_id', 'room_id', 'weekday', 'starts_at', 'ends_at'];

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function group()
    {
        return $this->belongsTo(Group::class);
    }
}
