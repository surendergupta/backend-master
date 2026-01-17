<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DoctorDateOverride extends Model
{
    protected $table = 'demo_emr.doctor_date_override';
    public $timestamps = false;

    protected $fillable = [
        'doctor_id','date','start_time','end_time','slot_minutes','is_closed','note'
    ];

    protected $casts = [
        'date' => 'date',
        'is_closed' => 'boolean',
    ];
}
