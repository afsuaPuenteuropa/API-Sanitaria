<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\MedicalRecordResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Throwable;

class PatientController extends ApiController
{
    /**
     * Return the authenticated patient's profile and biometric data.
     */
    public function profile(Request $request): JsonResponse
    {
        try {
            /** @var User $patient */
            $patient = $request->user();

            return $this->success([
                'user' => new UserResource($patient),
            ], 'Datos del paciente obtenidos correctamente.');
        } catch (Throwable $exception) {
            report($exception);

            return $this->error('No fue posible obtener los datos del paciente.', null, 500);
        }
    }

    /**
     * Return the authenticated patient's full medical history.
     */
    public function history(Request $request): JsonResponse
    {
        try {
            /** @var User $patient */
            $patient = $request->user();

            $records = $patient->medicalRecords()
                ->with('doctor')
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get();

            return $this->success([
                'medical_history' => MedicalRecordResource::collection($records),
            ], 'Historial médico obtenido correctamente.');
        } catch (Throwable $exception) {
            report($exception);

            return $this->error('No fue posible obtener el historial médico.', null, 500);
        }
    }

    /**
     * Update the authenticated patient's weight and/or height.
     */
    public function updateBiometrics(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'weight' => ['sometimes', 'required', 'numeric', 'between:1,500'],
                'height' => ['sometimes', 'required', 'numeric', 'between:0.5,2.5'],
            ]);

            if ($validator->fails()) {
                return $this->validationError($validator);
            }

            $data = $validator->validated();

            if ($data === []) {
                return $this->error(
                    'Debe enviar al menos el peso o la altura.',
                    ['errors' => ['weight' => ['Debe enviar al menos el peso o la altura.']]],
                    422,
                );
            }

            /** @var User $patient */
            $patient = $request->user();
            $patient->update($data);

            return $this->success([
                'user' => new UserResource($patient->refresh()),
            ], 'Datos biométricos actualizados correctamente.');
        } catch (Throwable $exception) {
            report($exception);

            return $this->error('No fue posible actualizar los datos biométricos.', null, 500);
        }
    }
}
