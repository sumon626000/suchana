<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceRevision extends Model
{
    protected $fillable = [
        'attendance_id', 'changed_by', 'old_status', 'new_status',
        'old_batch_id', 'new_batch_id', 'reason',
    ];
}
