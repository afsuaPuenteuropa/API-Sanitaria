<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\MedicalRecordResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Throwable;

class DoctorController extends ApiController
{
    /**
     * Return a patient's profile and complete medical history.
     */
    public function show(Request $request, int $patient): JsonResponse
    {
        try {
            $patientModel = $this->findPatient($patient);

            if ($patientModel === null) {
                return $this->error('Paciente no encontrado.', null, 404);
            }

            $records = $patientModel->medicalRecords()
                ->with('doctor')
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get();

            return $this->success([
                'patient' => new UserResource($patientModel),
                'medical_history' => MedicalRecordResource::collection($records),
            ], 'Ficha e historial del paciente obtenidos correctamente.');
        } catch (Throwable $exception) {
            report($exception);

            return $this->error('No fue posible obtener la ficha del paciente.', null, 500);
        }
    }

    /**
     * Add a new entry to a patient's medical history.
     */
    public function addRecord(Request $request, int $patient): JsonResponse
    {
        try {
            $patientModel = $this->findPatient($patient);

            if ($patientModel === null) {
                return $this->error('Paciente no encontrado.', null, 404);
            }

            $validator = Validator::make($request->all(), [
                'date' => ['required', 'date_format:Y-m-d'],
                'diagnosis' => ['required', 'string', 'max:2000'],
                'treatment' => ['required', 'string', 'max:2000'],
                'notes' => ['nullable', 'string', 'max:2000'],
            ]);

            if ($validator->fails()) {
                return $this->validationError($validator);
            }

            $data = $validator->validated();

            /** @var User $doctor */
            $doctor = $request->user();

            $record = $patientModel->medicalRecords()->create([
                'doctor_id' => $doctor->id,
                'date' => $data['date'],
                'diagnosis' => $data['diagnosis'],
                'treatment' => $data['treatment'],
                'notes' => $data['notes'] ?? null,
            ]);

            $record->load('doctor');

            return $this->success([
                'medical_record' => new MedicalRecordResource($record),
            ], 'Entrada añadida al historial médico correctamente.', 201);
        } catch (Throwable $exception) {
            report($exception);

            return $this->error('No fue posible añadir la entrada al historial médico.', null, 500);
        }
    }

    /**
     * Update a patient's allergies.
     */
    public function updateAllergies(Request $request, int $patient): JsonResponse
    {
        try {
            $patientModel = $this->findPatient($patient);

            if ($patientModel === null) {
                return $this->error('Paciente no encontrado.', null, 404);
            }

            $validator = Validator::make($request->all(), [
                'allergies' => ['present', 'nullable', 'string', 'max:1000'],
            ]);

            if ($validator->fails()) {
                return $this->validationError($validator);
            }

            $patientModel->update([
                'allergies' => $validator->validated()['allergies'],
            ]);

            return $this->success([
                'patient' => new UserResource($patientModel->refresh()),
            ], 'Alergias del paciente actualizadas correctamente.');
        } catch (Throwable $exception) {
            report($exception);

            return $this->error('No fue posible actualizar las alergias del paciente.', null, 500);
        }
    }

    /**
     * Find a user that has the patient role.
     */
    private function findPatient(int $patientId): ?User
    {
        return User::query()
            ->where('role', User::ROLE_PATIENT)
            ->find($patientId);
    }
}
