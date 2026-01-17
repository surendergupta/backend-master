<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\VisitVital;      // 👈 REQUIRED
use App\Models\Doctor;
use App\Models\Prescription;
use App\Models\Patient;

class Visit extends Model
{
    protected $table = 'demo_emr.visit';
    protected $primaryKey = 'visit_id';
    public $timestamps = false;

    protected $fillable = [
        'visit_id','visit_code','patient_id','doctor_id','visit_ts',
        'appointment_date','start_time','end_time','status','notes'
    ];

    public function vitals()
    {
        return $this->hasMany(
            VisitVital::class,
            'visit_id',
            'visit_id'
        );
    }

    public function doctor()
    {
        return $this->belongsTo(
            Doctor::class,
            'doctor_id',
            'doctor_id'
        );
    }
    
    public function prescriptions()
    {
        return $this->hasMany(
            Prescription::class,
            'visit_id',
            'visit_id'
        );
    }

    public function patient()
    {
        return $this->belongsTo(
            Patient::class,
            'patient_id',
            'patient_id'
        );
    }
}
