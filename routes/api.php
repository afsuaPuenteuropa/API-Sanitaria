<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DoctorController;
use App\Http\Controllers\Api\PatientController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Stateless public health API. Authentication is handled by opaque bearer
| tokens stored in the api_tokens table, so no sessions are involved.
|
*/

Route::post('/register', [AuthController::class, 'register'])->name('api.register');
Route::post('/login', [AuthController::class, 'login'])->name('api.login');

Route::middleware('api.token')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');

    Route::middleware('role:paciente')->prefix('patient')->name('api.patient.')->group(function () {
        Route::get('/profile', [PatientController::class, 'profile'])->name('profile');
        Route::get('/history', [PatientController::class, 'history'])->name('history');
        Route::patch('/biometrics', [PatientController::class, 'updateBiometrics'])->name('biometrics.update');
    });

    Route::middleware('role:medico')->prefix('doctor')->name('api.doctor.')->group(function () {
        Route::get('/patients/{patient}', [DoctorController::class, 'show'])->name('patients.show');
        Route::post('/patients/{patient}/medical-records', [DoctorController::class, 'addRecord'])->name('patients.records.store');
        Route::patch('/patients/{patient}/allergies', [DoctorController::class, 'updateAllergies'])->name('patients.allergies.update');
    });
});
