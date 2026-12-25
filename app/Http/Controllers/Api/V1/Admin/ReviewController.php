<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Audit\RecordAuditLogAction;
use App\Actions\Shared\ReorderModelsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\ReorderRequest;
use App\Http\Requests\Api\V1\Admin\UpsertReviewRequest;
use App\Http\Resources\Api\V1\Admin\ReviewAdminResource;
use App\Models\Review;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class ReviewController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly RecordAuditLogAction $auditLog,
    ) {}

    public function index(): JsonResponse
    {
        $this->authorize('viewAny', Review::class);

        $reviews = Review::query()->with('media')->ordered()->get();

        return response()->json([
            'data' => ReviewAdminResource::collection($reviews),
        ]);
    }

    public function store(UpsertReviewRequest $request): JsonResponse
    {
        $this->authorize('create', Review::class);

        $data = $request->safe()->except(['avatar']);
        $data['source'] = $data['source'] ?? 'client';
        $data['sort_order'] = $data['sort_order'] ?? ((int) Review::max('sort_order') + 1);

        $review = DB::transaction(function () use ($data, $request): Review {
            $created = Review::create($data);

            if ($request->hasFile('avatar')) {
                $created->addMediaFromRequest('avatar')->toMediaCollection('avatar');
            }

            ($this->auditLog)('review.created', $created, [
                'company' => $created->company,
                'rating' => $created->rating,
            ]);

            return $created->fresh(['media']);
        });

        return response()->json([
            'data' => new ReviewAdminResource($review),
        ], 201);
    }

    public function show(Review $review): JsonResponse
    {
        $this->authorize('view', $review);

        return response()->json([
            'data' => new ReviewAdminResource($review->load('media')),
        ]);
    }

    public function update(UpsertReviewRequest $request, Review $review): JsonResponse
    {
        $this->authorize('update', $review);

        $data = $request->safe()->except(['avatar']);

        $updated = DB::transaction(function () use ($review, $data, $request): Review {
            $review->update($data);

            if ($request->hasFile('avatar')) {
                $review->clearMediaCollection('avatar');
                $review->addMediaFromRequest('avatar')->toMediaCollection('avatar');
            }

            ($this->auditLog)('review.updated', $review, [
                'fields' => array_keys($data),
            ]);

            return $review->fresh(['media']);
        });

        return response()->json([
            'data' => new ReviewAdminResource($updated),
        ]);
    }

    public function destroy(Review $review): JsonResponse
    {
        $this->authorize('delete', $review);

        DB::transaction(function () use ($review): void {
            ($this->auditLog)('review.deleted', $review, [
                'company' => $review->company,
            ]);

            $review->clearMediaCollection('avatar');
            $review->delete();
        });

        return response()->json(['message' => 'Deleted.']);
    }

    public function reorder(ReorderRequest $request, ReorderModelsAction $reorder): JsonResponse
    {
        $this->authorize('viewAny', Review::class);

        $reorder(Review::class, $request->validated('ids'));
        $this->tenantContext->flushPublicCache();

        return response()->json(['message' => 'Reordered.']);
    }
}
