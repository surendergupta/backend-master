<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Http\Resources\PatientHistoryResource;
use App\Models\Patient;

class PatientController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $perPage = (int) $request->query('per_page', 25);
        $perPage = max(1, min($perPage, 100));

        $query = DB::table('demo_emr.patient')
            ->select([
                'patient_id',
                'patient_code',
                'full_name',
                'gender',
                'age_years',
                'blood_group',
                'patient_type',
                'tags',
            ])
            ->orderBy('patient_id', 'asc');

        if ($q !== '') {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
            $query->where(function ($w) use ($like) {
                $w->where('patient_code', 'ILIKE', $like)
                  ->orWhere('full_name', 'ILIKE', $like);
            });
        }

        // Simple pagination JSON
        return response()->json(
            $query->paginate($perPage)->appends($request->query())
        );
    }

    public function history($patientId)
    {
        $patient = Patient::with([
            'visits.doctor',
            'visits.vitals',
            'visits.prescriptions',
            'allergyHistory',
            'visits'
        ])
            ->findOrFail($patientId);

        return new PatientHistoryResource($patient);
    }

    public function show(int $patient_id)
    {
        $row = DB::table('demo_emr.patient as p')
            ->leftJoin('demo_emr.visit as v', 'v.patient_id', '=', 'p.patient_id')
            ->leftJoin('demo_emr.patient_allergy as pa', 'pa.patient_id', '=', 'p.patient_id')
            ->leftJoin('demo_emr.patient_history as ph', 'ph.patient_id', '=', 'p.patient_id')
            ->where('p.patient_id', $patient_id)
            ->groupBy(
                'p.patient_id',
                'p.patient_code',
                'p.full_name',
                'p.gender',
                'p.age_years',
                'p.blood_group',
                'p.patient_type',
                'p.tags'
            )
            ->select([
                'p.patient_id',
                'p.patient_code',
                'p.full_name',
                'p.gender',
                'p.age_years',
                'p.blood_group',
                'p.patient_type',

                DB::raw("
                    CASE
                        WHEN p.tags IS NULL OR array_length(p.tags, 1) = 0 THEN NULL
                        ELSE to_jsonb(p.tags)
                    END AS tags
                "),

                DB::raw('MAX(v.visit_ts) AS last_visit_ts'),

                DB::raw("
                    COALESCE(
                        jsonb_agg(DISTINCT pa.allergen)
                        FILTER (WHERE pa.allergen IS NOT NULL),
                        '[]'::jsonb
                    ) AS allergies
                "),

                DB::raw("
                    COALESCE(
                        jsonb_agg(DISTINCT ph.history_item)
                        FILTER (WHERE ph.history_item IS NOT NULL),
                        '[]'::jsonb
                    ) AS history_items
                "),
            ])
            ->first();

        if (!$row) {
            return Response::json([
                'status' => 'error',
                'message' => 'Patient not found',
            ], 404);
        }

        return Response::json([
            'status' => 'success',
            'data' => [
                'patient' => [
                    'id' => $row->patient_id,
                    'code' => $row->patient_code,
                    'name' => $row->full_name,
                    'gender' => $row->gender,
                    'age' => $row->age_years,
                    'blood_group' => $row->blood_group,
                    'type' => $row->patient_type,
                ],

                'last_visit' => $row->last_visit_ts ? [
                    'timestamp' => $row->last_visit_ts,
                    'label' => Carbon::parse($row->last_visit_ts)->format('d M, Y'),
                ] : null,

                'tags' => $row->tags ? json_decode($row->tags, true) : null,

                'medical' => [
                    'allergies' => $row->allergies ? json_decode($row->allergies, true) : [],
                    'history'   => $row->history_items ? json_decode($row->history_items, true) : [],
                ],
            ],
        ]);
    }

    public function latestVitals(int $patient_id)
    {
        // Optional: ensure patient exists (gives cleaner 404)
        $exists = DB::table('demo_emr.patient')
            ->where('patient_id', $patient_id)
            ->exists();

        if (!$exists) {
            return response()->json([
                'message' => 'Patient not found',
            ], 404);
        }

        // Latest vitals: prefer latest recorded_at; if null, fallback to visit_ts
        $row = DB::table('demo_emr.visit as v')
            ->leftJoin('demo_emr.vitals as vt', 'vt.visit_id', '=', 'v.visit_id')
            ->where('v.patient_id', $patient_id)
            ->orderByRaw('COALESCE(v.visit_ts) DESC')
            ->select([
                'v.visit_id',
                'v.visit_code',
                'v.visit_ts',
                'vt.visit_id',
                'vt.height_cm',
                'vt.weight_kg',
                'vt.bmi',
                'vt.temperature_f',
                'vt.spo2',
                'vt.bp_systolic',
                'vt.bp_diastolic',
                'vt.pulse_rate',
                'vt.resp_rate',
                'vt.rbs_mgdl',
                'vt.pain_score',
            ])
            ->first();

        if (!$row) {
            return response()->json([
                'message' => 'No visits/vitals found for this patient',
                'patient_id' => $patient_id,
                'vitals' => null,
            ], 404);
        }

        // Response shape for your Next UI
        return response()->json([
            'patient_id' => $patient_id,
            'visit_id' => $row->visit_id,
            'visit_code' => $row->visit_code,
            'visit_ts' => $row->visit_ts,
            'vitals' => [
                'height_cm' => $row->height_cm,
                'weight_kg' => $row->weight_kg,
                'bmi' => $row->bmi,
                'temperature_f' => $row->temperature_f,
                'spo2' => $row->spo2,
                'bp_systolic' => $row->bp_systolic,
                'bp_diastolic' => $row->bp_diastolic,
                'pulse_rate' => $row->pulse_rate,
                'resp_rate' => $row->resp_rate,
                'rbs_mgdl' => $row->rbs_mgdl,
                'pain_score' => $row->pain_score,
            ],
        ]);
    }


    public function profileList(){
        $query = "SELECT
            p.patient_id,
            p.patient_code,
            p.full_name,
            p.gender,
            p.age_years,
            p.phone,
            p.email,

            COALESCE(h.history, '[]'::jsonb) AS history,
            COALESCE(a.allergies, '[]'::jsonb) AS allergies,
            COALESCE(vis.visits, '[]'::jsonb) AS visits

            FROM demo_emr.patient p

            LEFT JOIN LATERAL (
            SELECT jsonb_agg(
                jsonb_build_object(
                'history_id', ph.history_id,
                'condition_name', ph.condition_name,
                'since_year', ph.since_year,
                'notes', ph.notes
                ) ORDER BY ph.history_id
            ) AS history
            FROM demo_emr.patient_history ph
            WHERE ph.patient_id = p.patient_id
            ) h ON TRUE

            LEFT JOIN LATERAL (
            SELECT jsonb_agg(
                jsonb_build_object(
                'allergy_id', pa.allergy_id,
                'allergen', pa.allergen,
                'reaction', pa.reaction,
                'severity', pa.severity
                ) ORDER BY pa.allergy_id
            ) AS allergies
            FROM demo_emr.patient_allergy pa
            WHERE pa.patient_id = p.patient_id
            ) a ON TRUE

            LEFT JOIN LATERAL (
            SELECT jsonb_agg(
                jsonb_build_object(
                'visit_id', v.visit_id,
                'visit_code', v.visit_code,
                'visit_ts', v.visit_ts,
                'chief_complaint', v.chief_complaint,
                'notes', v.notes,

                'vitals', jsonb_build_object(
                    'height_cm', vt.height_cm,
                    'weight_kg', vt.weight_kg,
                    'bmi', vt.bmi,
                    'temperature_c', vt.temperature_c,
                    'spo2_pct', vt.spo2_pct,
                    'bp_sys', vt.bp_sys,
                    'bp_dia', vt.bp_dia,
                    'pulse_rate', vt.pulse_rate,
                    'resp_rate', vt.resp_rate,
                    'rbs_mgdl', vt.rbs_mgdl,
                    'pain_score', vt.pain_score,
                    'recorded_at', vt.recorded_at
                ),

                'symptoms', COALESCE(s.symptoms, '[]'::jsonb)
                )
                ORDER BY v.visit_ts DESC
            ) AS visits
            FROM demo_emr.visit v
            LEFT JOIN demo_emr.vitals vt ON vt.visit_id = v.visit_id

            LEFT JOIN LATERAL (
                SELECT jsonb_agg(
                jsonb_build_object(
                    'visit_symptom_id', vs.visit_symptom_id,
                    'symptom_id', vs.symptom_id,
                    'symptom_name', sm.symptom_name,
                    'severity', vs.severity,
                    'duration_days', vs.duration_days,
                    'notes', vs.notes
                )
                ORDER BY vs.visit_symptom_id
                ) AS symptoms
                FROM demo_emr.visit_symptom vs
                LEFT JOIN demo_emr.symptom_master sm ON sm.symptom_id = vs.symptom_id
                WHERE vs.visit_id = v.visit_id
            ) s ON TRUE

            WHERE v.patient_id = p.patient_id
            ) vis ON TRUE

            ORDER BY p.patient_id;";
        $rows = DB::select($query);
        return response()->json($rows);
    }

    public function profile(Request $request)
    {
        return response()->json([
            'user' => $request->user()->load('patient')
        ]);
    }
}
