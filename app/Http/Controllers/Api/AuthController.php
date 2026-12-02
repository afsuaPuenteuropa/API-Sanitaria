<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\UserResource;
use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Throwable;

class AuthController extends ApiController
{
    /**
     * Register a new patient account and issue an API token.
     */
    public function register(Request $request): JsonResponse
    {
        try {
            $this->normalizeEmail($request);

            $validator = Validator::make($request->all(), [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'confirmed', Password::min(8)],
                'weight' => ['nullable', 'numeric', 'between:1,500'],
                'height' => ['nullable', 'numeric', 'between:0.5,2.5'],
                'allergies' => ['nullable', 'string', 'max:1000'],
            ]);

            if ($validator->fails()) {
                return $this->validationError($validator);
            }

            $data = $validator->validated();

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => User::ROLE_PATIENT,
                'weight' => $data['weight'] ?? null,
                'height' => $data['height'] ?? null,
                'allergies' => $data['allergies'] ?? null,
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();

            [$token, $plainTextToken] = ApiToken::issue($user);

            return $this->success([
                'user' => new UserResource($user),
                'token' => $plainTextToken,
                'token_type' => 'Bearer',
                'expires_at' => $token->expires_at?->toIso8601String(),
            ], 'Registro exitoso.', 201);
        } catch (Throwable $exception) {
            report($exception);

            return $this->error('No fue posible completar el registro.', null, 500);
        }
    }

    /**
     * Authenticate a user and issue a new API token.
     */
    public function login(Request $request): JsonResponse
    {
        try {
            $this->normalizeEmail($request);

            $validator = Validator::make($request->all(), [
                'email' => ['required', 'string', 'email'],
                'password' => ['required', 'string'],
            ]);

            if ($validator->fails()) {
                return $this->validationError($validator);
            }

            $data = $validator->validated();

            $user = User::query()
                ->where('email', $data['email'])
                ->first();

            if ($user === null || ! Hash::check($data['password'], $user->password)) {
                return $this->error('Credenciales inválidas.', null, 401);
            }

            [$token, $plainTextToken] = ApiToken::issue($user);

            return $this->success([
                'user' => new UserResource($user),
                'token' => $plainTextToken,
                'token_type' => 'Bearer',
                'expires_at' => $token->expires_at?->toIso8601String(),
            ], 'Inicio de sesión exitoso.');
        } catch (Throwable $exception) {
            report($exception);

            return $this->error('No fue posible iniciar sesión.', null, 500);
        }
    }

    /**
     * Revoke the API token used for the current request.
     */
    public function logout(Request $request): JsonResponse
    {
        try {
            $token = $request->attributes->get('api_token');

            if ($token instanceof ApiToken) {
                $token->delete();
            }

            return $this->success(null, 'Sesión cerrada correctamente.');
        } catch (Throwable $exception) {
            report($exception);

            return $this->error('No fue posible cerrar la sesión.', null, 500);
        }
    }

    /**
     * Normalize the email address before validation and persistence.
     */
    private function normalizeEmail(Request $request): void
    {
        $email = $request->input('email');

        if (is_string($email)) {
            $request->merge(['email' => strtolower(trim($email))]);
        }
    }
}
