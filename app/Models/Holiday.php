<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    protected $table = 'demo_emr.holiday';
    public $timestamps = false;

    protected $fillable = ['date','name','is_clinic_closed'];
    protected $casts = ['date' => 'date', 'is_clinic_closed' => 'boolean'];
}
