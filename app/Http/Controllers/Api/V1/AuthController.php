<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\VerifyPinRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::query()->where('email', $request->string('email')->toString())->first();
        if ($user === null || ! Hash::check($request->string('password')->toString(), $user->password)) {
            return response()->json([
                'message' => 'Invalid credentials.',
            ], 401);
        }
        if (! $user->is_active) {
            return response()->json([
                'message' => 'Your account has been deactivated.',
            ], 403);
        }
        $device_name = $request->string('device_name', 'api')->toString();
        $token = $user->createToken($device_name)->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ], 200);
    }

    public function me(Request $request): UserResource
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(401, 'Unauthenticated.');
        }

        return new UserResource($user);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        }
        /** @var PersonalAccessToken $token */
        $token = $user->currentAccessToken();
        $token->delete();

        return response()->json([
            'message' => 'Logged out successfully.',
        ]);
    }

    public function verifyPin(VerifyPinRequest $request): JsonResponse
    {
        $pin = $request->string('pin_code')->toString();
        $approved = User::query()
            ->where('is_active', true)
            ->whereIn('role', [UserRole::Admin, UserRole::Manager])
            ->whereNotNull('pin_code')
            ->get()
            ->first(static fn (User $candidate): bool => $candidate->pin_code !== null && Hash::check($pin, $candidate->pin_code));
        if (! $approved instanceof User) {
            return response()->json([
                'message' => 'Invalid manager PIN.',
            ], 403);
        }

        return response()->json([
            'verified' => true,
            'approver' => new UserResource($approved),
        ]);
    }
}
