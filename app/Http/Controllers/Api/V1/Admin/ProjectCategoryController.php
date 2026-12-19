<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProjectCategory;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProjectCategoryController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function index(): JsonResponse
    {
        return response()->json(['data' => ProjectCategory::ordered()->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $tenantId = $this->tenantContext->id();
        $data = $request->validate([
            'slug' => ['required', 'string', 'alpha_dash', 'max:64', Rule::unique('project_categories', 'slug')->where('tenant_id', $tenantId)],
            'label' => ['required', 'array'],
            'label.en' => ['required', 'string', 'max:80'],
            'label.ar' => ['required', 'string', 'max:80'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $category = ProjectCategory::create($data);
        $this->tenantContext->flushPublicCache();

        return response()->json(['data' => $category], 201);
    }

    public function update(Request $request, ProjectCategory $projectCategory): JsonResponse
    {
        $tenantId = $this->tenantContext->id();
        $data = $request->validate([
            'slug' => ['required', 'string', 'alpha_dash', 'max:64', Rule::unique('project_categories', 'slug')->where('tenant_id', $tenantId)->ignore($projectCategory->id)],
            'label' => ['required', 'array'],
            'label.en' => ['required', 'string', 'max:80'],
            'label.ar' => ['required', 'string', 'max:80'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $projectCategory->update($data);
        $this->tenantContext->flushPublicCache();

        return response()->json(['data' => $projectCategory->fresh()]);
    }

    public function destroy(ProjectCategory $projectCategory): JsonResponse
    {
        $projectCategory->delete();
        $this->tenantContext->flushPublicCache();

        return response()->json(['message' => 'Deleted.']);
    }
}
