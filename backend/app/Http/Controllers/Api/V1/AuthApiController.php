<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\SocialAuthService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthApiController extends Controller
{
    /**
     * Handle API login request and return access token.
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        $deviceName = $credentials['device_name'] ?? $request->userAgent() ?? 'api_token';
        $token = $user->createToken($deviceName)->plainTextToken;

        return ApiResponse::success([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => (new UserResource($user))->resolve(),
        ], 'Login successful.');
    }

    /**
     * Get the authenticated user.
     */
    public function me(Request $request): JsonResponse
    {
        return ApiResponse::resource(new UserResource($request->user()), 'Profile retrieved successfully.');
    }

    /**
     * Revoke the user's current token.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return ApiResponse::success(null, 'Token revoked successfully.');
    }

    public function exchangeSocialCode(Request $request, SocialAuthService $service): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'size:64'], 'device_name' => ['nullable', 'string', 'max:255']]);
        $payload = $service->exchange($data['code'], $data['device_name'] ?? $request->userAgent() ?? 'social_login');
        $payload['user'] = (new UserResource($payload['user']))->resolve();

        return ApiResponse::success($payload, 'Social login successful.');
    }
}
