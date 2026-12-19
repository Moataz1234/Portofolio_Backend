<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Shared\ReorderModelsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\ReorderRequest;
use App\Http\Requests\Api\V1\Admin\UpsertServiceRequest;
use App\Http\Resources\Api\V1\Admin\ServiceAdminResource;
use App\Models\Service;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;

class ServiceController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => ServiceAdminResource::collection(Service::ordered()->get()),
        ]);
    }

    public function store(UpsertServiceRequest $request): JsonResponse
    {
        $service = Service::create($request->validated());
        $this->tenantContext->flushPublicCache();

        return response()->json(['data' => new ServiceAdminResource($service)], 201);
    }

    public function show(Service $service): JsonResponse
    {
        return response()->json(['data' => new ServiceAdminResource($service)]);
    }

    public function update(UpsertServiceRequest $request, Service $service): JsonResponse
    {
        $service->update($request->validated());
        $this->tenantContext->flushPublicCache();

        return response()->json(['data' => new ServiceAdminResource($service->fresh())]);
    }

    public function destroy(Service $service): JsonResponse
    {
        $service->delete();
        $this->tenantContext->flushPublicCache();

        return response()->json(['message' => 'Deleted.']);
    }

    public function reorder(ReorderRequest $request, ReorderModelsAction $reorder): JsonResponse
    {
        $reorder(Service::class, $request->validated('ids'));

        return response()->json(['message' => 'Reordered.']);
    }
}
