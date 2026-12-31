<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = User::query()->orderBy('id');

        if ($request->filled('role')) {
            $role = UserRole::tryFrom($request->string('role')->toString());
            if ($role !== null) {
                $query->where('role', $role);
            }
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        return UserResource::collection($query->paginate(15));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = User::query()->create($request->validated());

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function show(User $user): UserResource
    {
        return new UserResource($user);
    }

    public function update(UpdateUserRequest $request, User $user): UserResource|JsonResponse
    {
        $actor = $request->user();
        $data = $request->validated();
        if ($actor instanceof User && $actor->is($user)) {
            if (array_key_exists('is_active', $data) && $data['is_active'] === false) {
                return response()->json([
                    'message' => 'You cannot deactivate your own account.',
                ], 422);
            }
            if (array_key_exists('role', $data) && $data['role'] !== UserRole::Admin->value) {
                return response()->json([
                    'message' => 'You cannot change your own role.',
                ], 422);
            }
        }

        $user->update($data);
        if (! $user->is_active) {
            $user->tokens()->delete();
        }

        return new UserResource($user);
    }
}
