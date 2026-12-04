<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Issue a personal access token. The same error is returned for an
     * unknown email and a wrong password to avoid user enumeration.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            Log::warning('auth.login_failed', ['ip' => $request->ip()]);

            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        $token = $user->createToken('spa')->plainTextToken;

        Log::info('auth.login_succeeded', ['user_id' => $user->id]);

        return response()->json([
            'data' => [
                'token' => $token,
                'user' => new UserResource($user),
            ],
        ]);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    /**
     * Update the current user's profile (used by the mobile app).
     */
    public function updateProfile(Request $request): UserResource
    {
        $request->validate([
            'name' => 'sometimes|string|max:100',
        ]);

        $request->user()->update($request->all());

        return new UserResource($request->user()->fresh());
    }
}
