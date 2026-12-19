<?php

namespace App\Http\Controllers\Api\V1\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SuperAdmin\UpsertUserRequest;
use App\Http\Resources\Api\V1\Admin\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class UserController extends Controller
{
    public function index(): JsonResponse
    {
        $users = User::with('tenant')->latest()->paginate(20);

        return response()->json(['data' => UserResource::collection($users)]);
    }

    public function store(UpsertUserRequest $request): JsonResponse
    {
        $user = User::create($request->validated());

        return response()->json(['data' => new UserResource($user->load('tenant'))], 201);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json(['data' => new UserResource($user->load('tenant'))]);
    }

    public function update(UpsertUserRequest $request, User $user): JsonResponse
    {
        $data = $request->validated();
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $user->update($data);

        return response()->json(['data' => new UserResource($user->fresh()->load('tenant'))]);
    }

    public function destroy(User $user): JsonResponse
    {
        $this->authorize('delete', $user);
        $user->delete();

        return response()->json(['message' => 'User deleted.']);
    }
}
