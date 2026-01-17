<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DoctorWeeklyAvailability extends Model
{
    protected $table = 'demo_emr.doctor_weekly_availability';
    public $timestamps = false;

    protected $fillable = [
        'doctor_id','weekday','start_time','end_time','slot_minutes','is_active'
    ];
}
