<?php
namespace App\Http\Resources;
use App\Http\Resources\VisitResource;
use Illuminate\Http\Resources\Json\JsonResource;

class PatientHistoryResource extends JsonResource
{
    public function toArray($request)
    {
        $allergies = $this->allergyHistory->map(function($allergy) {
            return [
                'medicine' => $allergy->medicine,
                'reaction' => $allergy->reaction,
            ];
        });

        return [
            'patient' => [
                'patient_id' => $this->patient_id,
                'patient_name' => $this->full_name,
                'patient_age' => $this->age_years,
                'gender' => $this->gender,
                'blood_group' => $this->blood_group,
                'allergy_history' => [
                    'medicines' => $allergies->pluck('medicine')->filter()->values(),
                    'reactions' => $allergies->pluck('reaction', 'medicine')->filter(),
                ],
            ],
            'total_records' => $this->visits->count(),
            'visits' => VisitResource::collection(
                $this->visits->sortByDesc('appointment_date')->values()),
        ];
    }
}

