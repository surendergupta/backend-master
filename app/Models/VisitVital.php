<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VisitVital extends Model
{
    protected $table = 'demo_emr.visit';
    protected $primaryKey = 'vital_id';
    public $timestamps = false;

    protected $fillable = [
        'visit_id',
        'recorded_at',
        'bp',
        'pulse',
        'temperature',
        'spo2',
        'weight',
    ];

    public function visit()
    {
        return $this->belongsTo(Visit::class, 'visit_id', 'visit_id');
    }
}
