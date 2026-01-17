<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    // Patient: list own appointments
    public function index(Request $request)
    {
        $patient = $request->user()->patient;

        return response()->json([
            'appointments' => Appointment::where('patient_id', $patient->id)
                ->with('doctor.user')
                ->get()
        ]);
    }

    // Patient: create appointment
    public function store(Request $request)
    {
        $request->validate([
            'doctor_id' => 'required|exists:doctors,id',
            'appointment_date' => 'required|date|after:now',
        ]);

        $appointment = Appointment::create([
            'doctor_id' => $request->doctor_id,
            'patient_id' => $request->user()->patient->id,
            'appointment_date' => $request->appointment_date,
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Appointment created',
            'appointment' => $appointment
        ], 201);
    }

    // Doctor: update appointment status
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:confirmed,cancelled,completed'
        ]);

        $appointment = Appointment::where('id', $id)
            ->where('doctor_id', $request->user()->doctor->id)
            ->firstOrFail();

        $appointment->update([
            'status' => $request->status
        ]);

        return response()->json([
            'message' => 'Appointment status updated',
            'appointment' => $appointment
        ]);
    }
}
