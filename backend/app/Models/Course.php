<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Course extends Model
{
    use Audited, SoftDeletes;

    protected $fillable = ['center_id', 'name', 'description', 'price'];

    public function groups()
    {
        return $this->hasMany(Group::class);
    }
}
