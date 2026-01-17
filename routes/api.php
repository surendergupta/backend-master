<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DoctorController;
use App\Http\Controllers\Api\PatientController;
use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\DoctorAvailabilityController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


Route::prefix('v1')->group(function () {
    Route::get('/patients', [PatientController::class, 'index']);
    Route::get('/patients/{patient_id}/history', [PatientController::class, 'history']);
    Route::get('/patients/{patient_id}', [PatientController::class, 'show']);
    Route::get('/patients/{patient_id}/vitals/latest', [PatientController::class, 'latestVitals']);
    Route::get('/profile-list', [PatientController::class, 'profileList']);
    Route::get('/doctors',  [DoctorController::class, 'index']);
    Route::get('/doctors/{doctorId}/availability', [DoctorAvailabilityController::class, 'range']);
    Route::get('/doctors/{doctorId}/next-available', [DoctorAvailabilityController::class, 'nextAvailable']);
});

/*
|--------------------------------------------------------------------------
| Health Route
|--------------------------------------------------------------------------
*/
Route::get('/health', function () {
    return response()->json(['status' => 'ok']);
});

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

/*
|--------------------------------------------------------------------------
| Protected Routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/profile', function (Request $request) {
        // return $request->user();
        return $request->user()->load(['doctor', 'patient']);
    });

    /*
    |--------------------------------------------------------------------------
    | Patient Routes
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:patient')->group(function () {
        Route::get('/patient/profile', [PatientController::class, 'profile']);
        Route::post('/appointments', [AppointmentController::class, 'store']);
        Route::get('/appointments', [AppointmentController::class, 'index']);
    });

    /*
    |--------------------------------------------------------------------------
    | Doctor Routes
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:doctor')->group(function () {
        Route::get('/doctor/profile', [DoctorController::class, 'profile']);
        Route::get('/doctor/appointments', [DoctorController::class, 'appointments']);
        Route::post('/appointments/{id}/status', [AppointmentController::class, 'updateStatus']);
    });
});
