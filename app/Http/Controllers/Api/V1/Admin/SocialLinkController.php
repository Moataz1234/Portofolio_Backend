<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Shared\ReorderModelsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\ReorderRequest;
use App\Http\Requests\Api\V1\Admin\UpsertSocialLinkRequest;
use App\Models\SocialLink;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;

class SocialLinkController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function index(): JsonResponse
    {
        return response()->json(['data' => SocialLink::ordered()->get()]);
    }

    public function store(UpsertSocialLinkRequest $request): JsonResponse
    {
        $link = SocialLink::create($request->validated());
        $this->tenantContext->flushPublicCache();

        return response()->json(['data' => $link], 201);
    }

    public function show(SocialLink $social): JsonResponse
    {
        return response()->json(['data' => $social]);
    }

    public function update(UpsertSocialLinkRequest $request, SocialLink $social): JsonResponse
    {
        $social->update($request->validated());
        $this->tenantContext->flushPublicCache();

        return response()->json(['data' => $social->fresh()]);
    }

    public function destroy(SocialLink $social): JsonResponse
    {
        $social->delete();
        $this->tenantContext->flushPublicCache();

        return response()->json(['message' => 'Deleted.']);
    }

    public function reorder(ReorderRequest $request, ReorderModelsAction $reorder): JsonResponse
    {
        $reorder(SocialLink::class, $request->validated('ids'));

        return response()->json(['message' => 'Reordered.']);
    }
}
