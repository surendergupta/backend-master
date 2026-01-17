<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\DoctorWeeklyAvailability;
use App\Models\DoctorDateOverride;
use App\Models\DoctorLeave;
use App\Models\Holiday;
use App\Models\Visit;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DoctorAvailabilityController extends Controller
{
    public function range(Request $request, int $doctorId)
    {
        // validate doctor exists
        $doctor = Doctor::query()->where('doctor_id', $doctorId)->firstOrFail();

        $dateStr = $request->query('date');
        if (!$dateStr) return response()->json(['message' => 'date is required (YYYY-MM-DD)'], 422);

        $range = (int) $request->query('range', 2);
        $range = max(0, min($range, 7)); // safety cap

        $selected = Carbon::parse($dateStr)->startOfDay();

        $dates = collect(range(-$range, $range))
            ->map(fn($i) => $selected->copy()->addDays($i));

        $daysPayload = $dates->map(fn($d) => $this->buildDay($doctorId, $d));

        $next = $this->findNextAvailableDate($doctorId, $selected);

        return response()->json([
            'doctor_id' => $doctor->doctor_id,
            'selected_date' => $selected->toDateString(),
            'range' => $range,
            'days' => $daysPayload,
            'next_available_date' => $next,
        ]);
    }

    public function nextAvailable(Request $request, int $doctorId)
    {
        $fromStr = $request->query('from');
        if (!$fromStr) return response()->json(['message' => 'from is required (YYYY-MM-DD)'], 422);

        Doctor::query()->where('doctor_id', $doctorId)->firstOrFail();

        $from = Carbon::parse($fromStr)->startOfDay();
        $next = $this->findNextAvailableDate($doctorId, $from);

        return response()->json([
            'doctor_id' => $doctorId,
            'from' => $from->toDateString(),
            'next_available_date' => $next,
        ]);
    }

    private function buildDay(int $doctorId, Carbon $date): array
    {
        $day = $date->toDateString();

        // 1) Holiday?
        $holiday = Holiday::query()
            ->where('date', $day)
            ->where('is_clinic_closed', true)
            ->first();

        if ($holiday) {
            return $this->dayPayload($date, 'HOLIDAY', $holiday->name, []);
        }

        // 2) Leave?
        $onLeave = DoctorLeave::query()
            ->where('doctor_id', $doctorId)
            ->whereDate('start_date', '<=', $day)
            ->whereDate('end_date', '>=', $day)
            ->exists();

        if ($onLeave) {
            return $this->dayPayload($date, 'ON_LEAVE', 'On Leave', []);
        }

        // 3) Date override?
        $override = DoctorDateOverride::query()
            ->where('doctor_id', $doctorId)
            ->where('date', $day)
            ->first();

        if ($override && $override->is_closed) {
            return $this->dayPayload($date, 'NO_SLOTS', 'No Slots Available', []);
        }

        // 4) Availability windows
        $windows = collect();

        if ($override && $override->start_time && $override->end_time) {
            $windows->push([
                'start_time' => $override->start_time,
                'end_time' => $override->end_time,
                'slot_minutes' => $override->slot_minutes ?: 30,
            ]);
        } else {
            $weekday = $date->dayOfWeek; // 0..6
            $windows = DoctorWeeklyAvailability::query()
                ->where('doctor_id', $doctorId)
                ->where('weekday', $weekday)
                ->where('is_active', true)
                ->get(['start_time','end_time','slot_minutes']);
        }

        if ($windows->isEmpty()) {
            return $this->dayPayload($date, 'NO_SLOTS', 'No Slots Available', []);
        }

        $slots = $this->generateSlots($doctorId, $date, $windows);

        if (count($slots) === 0) {
            return $this->dayPayload($date, 'NO_SLOTS', 'No Slots Available', []);
        }

        return $this->dayPayload($date, 'AVAILABLE', null, $slots);
    }

    private function generateSlots(int $doctorId, Carbon $date, $windows): array
    {
        $day = $date->toDateString();

        // booked slots from visit table
        $booked = Visit::query()
            ->where('doctor_id', $doctorId)
            ->where('appointment_date', $day)
            ->where('status', 'BOOKED')
            ->pluck('start_time')
            ->map(fn($t) => substr((string)$t, 0, 8)) // HH:MM:SS
            ->flip(); // for O(1)

        $out = [];

        foreach ($windows as $w) {
            $slotMin = (int) ($w['slot_minutes'] ?? $w->slot_minutes ?? 30);

            $start = Carbon::parse($day.' '.($w['start_time'] ?? $w->start_time));
            $end   = Carbon::parse($day.' '.($w['end_time'] ?? $w->end_time));

            for ($t = $start->copy(); $t->lt($end); $t->addMinutes($slotMin)) {
                $tEnd = $t->copy()->addMinutes($slotMin);
                if ($tEnd->gt($end)) break;

                $startTime = $t->format('H:i:s');
                $isAvailable = !$booked->has($startTime);

                // return only available slots (UI like screenshot)
                if ($isAvailable) {
                    $out[] = [
                        'start_time' => $startTime,
                        'end_time' => $tEnd->format('H:i:s'),
                        'label' => $t->format('h:i a'),
                        'is_available' => true,
                    ];
                }
            }
        }

        return $out;
    }

    private function dayPayload(Carbon $date, string $status, ?string $badge, array $slots): array
    {
        return [
            'date' => $date->toDateString(),
            'weekday_short' => $date->format('D'),
            'status' => $status,
            'badge_text' => $badge,
            'slots' => $slots,
        ];
    }

    private function findNextAvailableDate(int $doctorId, Carbon $from): ?string
    {
        // scan next 60 days
        for ($i = 0; $i < 60; $i++) {
            $d = $from->copy()->addDays($i);
            $payload = $this->buildDay($doctorId, $d);
            if ($payload['status'] === 'AVAILABLE' && !empty($payload['slots'])) {
                return $d->toDateString();
            }
        }
        return null;
    }
}
