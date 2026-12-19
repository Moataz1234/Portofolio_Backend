<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\UpsertTeamMemberRequest;
use App\Http\Resources\Api\V1\Admin\UserResource;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;

class TeamController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function index(): JsonResponse
    {
        $members = User::query()
            ->where('tenant_id', $this->tenantContext->id())
            ->orderBy('id')
            ->get();

        return response()->json(['data' => UserResource::collection($members)]);
    }

    public function store(UpsertTeamMemberRequest $request): JsonResponse
    {
        $data = $request->validated();
        $member = User::create([
            'tenant_id' => $this->tenantContext->id(),
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => UserRole::EDITOR,
            'is_active' => $data['is_active'] ?? true,
        ]);

        return response()->json(['data' => new UserResource($member)], 201);
    }

    public function update(UpsertTeamMemberRequest $request, User $team): JsonResponse
    {
        $this->authorize('update', $team);

        $data = $request->validated();
        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'is_active' => $data['is_active'] ?? $team->is_active,
        ];
        if (! empty($data['password'])) {
            $payload['password'] = $data['password'];
        }

        $team->update($payload);

        return response()->json(['data' => new UserResource($team->fresh())]);
    }

    public function destroy(User $team): JsonResponse
    {
        $this->authorize('delete', $team);

        $team->delete();

        return response()->json(['message' => 'Deleted.']);
    }
}
