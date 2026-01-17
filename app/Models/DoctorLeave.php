<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DoctorLeave extends Model
{
    protected $table = 'demo_emr.doctor_leave';
    public $timestamps = false;

    protected $fillable = ['doctor_id','start_date','end_date','reason'];
    protected $casts = ['start_date' => 'date', 'end_date' => 'date'];
}
