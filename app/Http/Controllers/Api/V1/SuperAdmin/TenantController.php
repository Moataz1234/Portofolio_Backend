<?php

namespace App\Http\Controllers\Api\V1\SuperAdmin;

use App\Actions\Audit\RecordAuditLogAction;
use App\Actions\Auth\ImpersonateTenantAction;
use App\Actions\Tenants\ProvisionTenantAction;
use App\Enums\TenantStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SuperAdmin\UpsertTenantRequest;
use App\Http\Resources\Api\V1\Admin\TenantResource;
use App\Http\Resources\Api\V1\Admin\UserResource;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TenantController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly RecordAuditLogAction $auditLog,
    ) {}

    public function index(): JsonResponse
    {
        $tenants = Tenant::query()
            ->withCount(['users', 'projects'])
            ->latest()
            ->paginate(20);

        return response()->json([
            'data' => TenantResource::collection($tenants),
        ]);
    }

    public function store(UpsertTenantRequest $request, ProvisionTenantAction $provision): JsonResponse
    {
        $validated = $request->validated();
        $tenant = $provision($validated, $validated['owner'] ?? null);

        return response()->json([
            'data' => new TenantResource($tenant->loadCount(['users', 'projects'])),
        ], 201);
    }

    public function show(Tenant $tenant): JsonResponse
    {
        return response()->json([
            'data' => new TenantResource($tenant->loadCount(['users', 'projects'])),
        ]);
    }

    public function update(UpsertTenantRequest $request, Tenant $tenant): JsonResponse
    {
        $data = $request->validated();
        unset($data['owner']);
        $tenant->update($data);
        $this->tenantContext->flushPublicCache($tenant->id);

        return response()->json([
            'data' => new TenantResource($tenant->fresh()->loadCount(['users', 'projects'])),
        ]);
    }

    public function updateStatus(Request $request, Tenant $tenant): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(TenantStatus::class)],
        ]);

        $tenant->update(['status' => TenantStatus::from($data['status'])]);
        $this->tenantContext->flushPublicCache($tenant->id);
        ($this->auditLog)('tenant.status_updated', $tenant, ['status' => $data['status']], $request->user(), $tenant->id);

        return response()->json([
            'data' => new TenantResource($tenant->fresh()),
        ]);
    }

    public function destroy(Tenant $tenant): JsonResponse
    {
        $tenant->delete();
        $this->tenantContext->flushPublicCache($tenant->id);
        ($this->auditLog)('tenant.deleted', $tenant, ['slug' => $tenant->slug], request()->user(), $tenant->id);

        return response()->json(['message' => 'Tenant deleted.']);
    }

    public function impersonate(Request $request, Tenant $tenant, ImpersonateTenantAction $impersonate): JsonResponse
    {
        $this->authorize('impersonate', $tenant);

        $result = $impersonate($request->user(), $tenant);
        ($this->auditLog)('impersonation.started', $tenant, [
            'impersonated_user_id' => $result['impersonatedUser']->id,
        ], $request->user(), $tenant->id);

        return response()->json([
            'token' => $result['token'],
            'tokenType' => 'Bearer',
            'expiresAt' => $result['expiresAt'],
            'impersonatedUser' => new UserResource($result['impersonatedUser']->load('tenant')),
        ]);
    }

    public function revokeImpersonation(Tenant $tenant, ImpersonateTenantAction $impersonate): JsonResponse
    {
        $this->authorize('impersonate', $tenant);

        $revokedCount = $impersonate->revokeForTenant($tenant);
        ($this->auditLog)('impersonation.revoked', $tenant, ['revoked_count' => $revokedCount], request()->user(), $tenant->id);

        return response()->json([
            'message' => 'Impersonation tokens revoked.',
            'revokedCount' => $revokedCount,
        ]);
    }
}
