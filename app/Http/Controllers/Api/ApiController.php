<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Validator;

abstract class ApiController extends Controller
{
    /**
     * Build a successful unified API response.
     */
    protected function success(mixed $data = null, string $message = 'Operación exitosa.', int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    /**
     * Build a failed unified API response.
     */
    protected function error(string $message, mixed $data = null, int $status = 400): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    /**
     * Build a unified validation error response.
     */
    protected function validationError(Validator $validator): JsonResponse
    {
        return $this->error(
            'Los datos enviados no son válidos.',
            ['errors' => $validator->errors()->toArray()],
            422,
        );
    }
}
