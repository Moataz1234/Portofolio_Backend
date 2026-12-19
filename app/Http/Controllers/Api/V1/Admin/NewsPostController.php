<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\UpsertNewsPostRequest;
use App\Http\Resources\Api\V1\Admin\NewsPostAdminResource;
use App\Models\NewsPost;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;

class NewsPostController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => NewsPostAdminResource::collection(NewsPost::with(['category', 'media'])->ordered()->get()),
        ]);
    }

    public function store(UpsertNewsPostRequest $request): JsonResponse
    {
        $data = $request->validated();
        unset($data['cover']);
        $post = NewsPost::create($data);

        if ($request->hasFile('cover')) {
            $post->addMedia($request->file('cover'))->toMediaCollection('cover');
        }

        $this->tenantContext->flushPublicCache();

        return response()->json(['data' => new NewsPostAdminResource($post->fresh(['category', 'media']))], 201);
    }

    public function show(NewsPost $news): JsonResponse
    {
        return response()->json(['data' => new NewsPostAdminResource($news->load(['category', 'media']))]);
    }

    public function update(UpsertNewsPostRequest $request, NewsPost $news): JsonResponse
    {
        $data = $request->validated();
        unset($data['cover']);
        $news->update($data);

        if ($request->hasFile('cover')) {
            $news->addMedia($request->file('cover'))->toMediaCollection('cover');
        }

        $this->tenantContext->flushPublicCache();

        return response()->json(['data' => new NewsPostAdminResource($news->fresh(['category', 'media']))]);
    }

    public function destroy(NewsPost $news): JsonResponse
    {
        $news->delete();
        $this->tenantContext->flushPublicCache();

        return response()->json(['message' => 'Deleted.']);
    }

    public function togglePublish(NewsPost $news): JsonResponse
    {
        $nextState = ! $news->is_published;
        $news->update([
            'is_published' => $nextState,
            'published_at' => $nextState && ! $news->published_at ? now() : $news->published_at,
        ]);
        $this->tenantContext->flushPublicCache();

        return response()->json(['data' => new NewsPostAdminResource($news->fresh(['category', 'media']))]);
    }
}
