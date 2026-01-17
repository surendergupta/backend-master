<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Prescription extends Model
{
    protected $table = 'demo_emr.prescription';
    protected $primaryKey = 'prescription_id';
    public $timestamps = false;

    protected $fillable = [
        'visit_id',
        'patient_id',
        'name',
        'strength',
        'frequency',
        'duration',
        'when',
        'generic',
        'route',
    ];

    public function visit()
    {
        return $this->belongsTo(Visit::class, 'visit_id', 'visit_id');
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class, 'patient_id', 'patient_id');
    }
}
