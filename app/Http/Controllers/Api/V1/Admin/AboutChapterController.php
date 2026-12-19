<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Shared\ReorderModelsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\ReorderRequest;
use App\Http\Requests\Api\V1\Admin\UpsertAboutChapterRequest;
use App\Models\AboutChapter;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;

class AboutChapterController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function index(): JsonResponse
    {
        return response()->json(['data' => AboutChapter::ordered()->get()]);
    }

    public function store(UpsertAboutChapterRequest $request): JsonResponse
    {
        $chapter = AboutChapter::create($request->validated());
        $this->tenantContext->flushPublicCache();

        return response()->json(['data' => $chapter], 201);
    }

    public function show(AboutChapter $aboutChapter): JsonResponse
    {
        return response()->json(['data' => $aboutChapter]);
    }

    public function update(UpsertAboutChapterRequest $request, AboutChapter $aboutChapter): JsonResponse
    {
        $aboutChapter->update($request->validated());
        $this->tenantContext->flushPublicCache();

        return response()->json(['data' => $aboutChapter->fresh()]);
    }

    public function destroy(AboutChapter $aboutChapter): JsonResponse
    {
        $aboutChapter->delete();
        $this->tenantContext->flushPublicCache();

        return response()->json(['message' => 'Deleted.']);
    }

    public function reorder(ReorderRequest $request, ReorderModelsAction $reorder): JsonResponse
    {
        $reorder(AboutChapter::class, $request->validated('ids'));

        return response()->json(['message' => 'Reordered.']);
    }
}
