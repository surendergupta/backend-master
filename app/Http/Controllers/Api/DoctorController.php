<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DoctorController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $perPage = (int) $request->query('per_page', 25);
        $perPage = max(1, min($perPage, 100));

        $query = DB::table('demo_emr.doctor')
            ->select([
                'doctor_id',
                'doctor_code',
                'full_name',
                'specialty',
                'phone',
                'email',
            ])
            ->orderBy('doctor_id', 'asc');

        if ($q !== '') {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
            $query->where(function ($w) use ($like) {
                $w->where('doctor_code', 'ILIKE', $like)
                  ->orWhere('full_name', 'ILIKE', $like)
                  ->orWhere('specialty', 'ILIKE', $like)
                  ->orWhere('phone', 'ILIKE', $like)
                  ->orWhere('email', 'ILIKE', $like);
            });
        }

        return response()->json(
            $query->paginate($perPage)->appends($request->query())
        );
    }

    public function profile(Request $request)
    {
        return response()->json([
            'user' => $request->user()->load('doctor')
        ]);
    }

    public function appointments(Request $request)
    {
        $doctor = $request->user()->doctor;

        return response()->json([
            'appointments' => $doctor->appointments()->with('patient.user')->get()
        ]);
    }
}
