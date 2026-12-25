<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Audit\RecordAuditLogAction;
use App\Actions\Projects\UpsertProjectAction;
use App\Actions\Shared\ReorderModelsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\ReorderRequest;
use App\Http\Requests\Api\V1\Admin\UpsertProjectRequest;
use App\Http\Resources\Api\V1\Admin\ProjectAdminResource;
use App\Models\Project;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProjectController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly RecordAuditLogAction $auditLog,
    ) {}

    public function index(): JsonResponse
    {
        $projects = Project::with(['category', 'media'])->ordered()->get();

        return response()->json([
            'data' => ProjectAdminResource::collection($projects),
        ]);
    }

    public function store(UpsertProjectRequest $request, UpsertProjectAction $action): JsonResponse
    {
        $project = $action($request->validated(), null, $request->file('thumbnail'));

        ($this->auditLog)('project.created', $project, ['slug' => $project->slug]);

        return response()->json([
            'data' => new ProjectAdminResource($project),
        ], 201);
    }

    public function show(Project $project): JsonResponse
    {
        return response()->json([
            'data' => new ProjectAdminResource($project->load(['category', 'media'])),
        ]);
    }

    public function update(UpsertProjectRequest $request, Project $project, UpsertProjectAction $action): JsonResponse
    {
        $updated = $action($request->validated(), $project, $request->file('thumbnail'));

        ($this->auditLog)('project.updated', $updated, ['slug' => $updated->slug]);

        return response()->json([
            'data' => new ProjectAdminResource($updated),
        ]);
    }

    public function destroy(Project $project): JsonResponse
    {
        $project->delete();
        ($this->auditLog)('project.deleted', $project, ['slug' => $project->slug]);

        return response()->json(['message' => 'Deleted.']);
    }

    public function toggleFeatured(Project $project): JsonResponse
    {
        $tenant = $this->tenantContext->get();

        DB::transaction(function () use ($project, $tenant): void {
            if (! $project->featured && $tenant) {
                $cap = $tenant->homeSwiperCap();
                $currentFeatured = Project::query()
                    ->where('featured', true)
                    ->whereKeyNot($project->id)
                    ->lockForUpdate()
                    ->count();

                if ($currentFeatured >= $cap) {
                    throw ValidationException::withMessages([
                        'featured' => ["Maximum of {$cap} featured projects allowed for Home Swiper."],
                    ]);
                }
            }

            $project->update(['featured' => ! $project->featured]);
        });

        ($this->auditLog)('project.featured_toggled', $project, ['featured' => $project->featured]);

        return response()->json([
            'data' => new ProjectAdminResource($project->fresh(['category', 'media'])),
        ]);
    }

    public function reorder(ReorderRequest $request, ReorderModelsAction $reorder): JsonResponse
    {
        $reorder(Project::class, $request->validated('ids'));
        ($this->auditLog)('project.reordered', null, ['ids' => $request->validated('ids')]);

        return response()->json(['message' => 'Reordered.']);
    }

    public function uploadGallery(Request $request, Project $project): JsonResponse
    {
        abort_if((int) $project->tenant_id !== (int) $this->tenantContext->id(), 403, 'Tenant ownership mismatch.');

        // Reject SVG by restricting to raster image formats only.
        $request->validate([
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        foreach ($request->file('files') as $file) {
            $project->addMedia($file)->toMediaCollection('gallery');
        }

        $this->tenantContext->flushPublicCache($project->tenant_id);
        ($this->auditLog)('project.gallery_uploaded', $project, ['count' => count($request->file('files'))]);

        return response()->json([
            'data' => new ProjectAdminResource($project->fresh(['category', 'media'])),
        ], 201);
    }

    public function deleteMedia(Project $project, int $mediaId): JsonResponse
    {
        abort_if((int) $project->tenant_id !== (int) $this->tenantContext->id(), 403, 'Tenant ownership mismatch.');

        $media = $project->media()->whereKey($mediaId)->firstOrFail();

        DB::transaction(function () use ($project, $media): void {
            $disk = $media->disk;
            $path = $media->getPathRelativeToRoot();

            $media->delete();

            ($this->auditLog)('project.media_deleted', $project, ['media_id' => $media->id]);

            DB::afterCommit(function () use ($disk, $path, $project): void {
                Storage::disk($disk)->delete($path);
                $this->tenantContext->flushPublicCache($project->tenant_id);
            });
        });

        return response()->json(['message' => 'Media removed.']);
    }

    public function reorderMedia(ReorderRequest $request, Project $project): JsonResponse
    {
        abort_if((int) $project->tenant_id !== (int) $this->tenantContext->id(), 403, 'Tenant ownership mismatch.');

        $ids = array_values(array_map('intval', $request->validated('ids')));

        $ownedIds = $project->media()
            ->where('collection_name', 'gallery')
            ->whereIn('id', $ids)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (count($ownedIds) !== count(array_unique($ids))) {
            throw ValidationException::withMessages([
                'ids' => ['One or more media IDs do not belong to this project gallery.'],
            ]);
        }

        DB::transaction(function () use ($project, $ids): void {
            foreach ($ids as $position => $mediaId) {
                $project->media()
                    ->where('collection_name', 'gallery')
                    ->whereKey($mediaId)
                    ->update(['order_column' => $position + 1]);
            }
        });

        $this->tenantContext->flushPublicCache($project->tenant_id);
        ($this->auditLog)('project.media_reordered', $project, ['ids' => $ids]);

        return response()->json([
            'data' => new ProjectAdminResource($project->fresh(['category', 'media'])),
        ]);
    }
}
