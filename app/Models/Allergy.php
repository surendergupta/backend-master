<?php 
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Allergy extends Model
{
    protected $table = 'demo_emr.patient_allergy';

    protected $fillable = [
        'patient_id',
        'medicine',
        'reaction',
    ];

    public $timestamps = false;

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }
}
