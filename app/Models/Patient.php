<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
class Patient extends Model
{
    use HasFactory;
    protected $table = 'demo_emr.patient';
    protected $primaryKey = 'patient_id';
    public $timestamps = false;
    protected $keyType = 'int';

    protected $fillable = [
        'patient_id',
        'patient_code',
        'full_name',
        'age_years',
        'gender',
        'blood_group',
        'tags',
        'patient_type',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function visits()
    {
        return $this->hasMany(Visit::class, 'patient_id', 'patient_id')->from('demo_emr.visit');
    }

    public function allergyHistory()
    {
        return $this->hasMany(Allergy::class, 'patient_id', 'patient_id')->from('demo_emr.patient_allergy');
    }
}
