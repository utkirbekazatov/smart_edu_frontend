<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    protected $fillable = ['center_id', 'branch_id', 'name', 'capacity'];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
