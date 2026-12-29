<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['center_id', 'user_id', 'user_name', 'action', 'subject_type', 'subject_id', 'subject_name', 'details'];

    protected $casts = ['details' => 'array'];
}
