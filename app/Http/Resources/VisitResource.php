<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Carbon\Carbon;

class VisitResource extends JsonResource
{
    public function toArray($request)
    {
        $date = Carbon::parse($this->appointment_date);

        // ✅ take latest vitals (if any)
        $vital = $this->vitals->sortByDesc('recorded_at')->first();

        return [
            'id' => (string) $this->visit_id,

            'day' => $date->format('d'),
            'month' => $date->format('M'),

            'title' => 'Consultation',

            'consId' => (string) ($this->visit_code ?? $this->visit_id),

            'time' => $this->start_time
                ? Carbon::parse($this->start_time)->format('h:i A')
                : '',

            'tags' => [
                [
                    'label' => strtoupper($this->status ?? 'visit'),
                    'variant' => $this->mapStatusVariant($this->status),
                ],
            ],

            'doctorName' => optional($this->doctor)->full_name ?? '',
            'doctorRole' => optional($this->doctor)->specialty ?? '',

            'expanded' => false,

            // ✅ REAL vitals
            'vitals' => [
                'recordedAt' => optional($vital?->recorded_at)
                    ? Carbon::parse($vital->recorded_at)->toISOString()
                    : '',
                'items' => $this->vitals->map(fn ($v) => [
                    'label' => strtoupper($v->vital_name),
                    'value' => trim($v->vital_value . ' ' . ($v->unit ?? '')),
                ])->values(),
            ],

            'prescriptions' => $this->prescriptions->map(fn ($p) => [
                'name' => $p->name,
                'strength' => $p->strength,
                'frequency' => $p->frequency,
                'duration' => $p->duration,
                'when' => $p->when,
                'generic' => $p->generic,
                'route' => $p->route,
            ])->values(),

            'clinicalNotes' => $this->notes ?? '',
        ];
    }

    private function mapStatusVariant(?string $status): string
    {
        return match ($status) {
            'completed' => 'green',
            'pending'   => 'yellow',
            'cancelled' => 'red',
            'followup'  => 'blue',
            default     => 'gray',
        };
    }
}
