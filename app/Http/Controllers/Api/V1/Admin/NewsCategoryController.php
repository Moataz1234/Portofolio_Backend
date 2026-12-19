<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Shared\ReorderModelsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\ReorderRequest;
use App\Models\NewsCategory;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NewsCategoryController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function index(): JsonResponse
    {
        return response()->json(['data' => NewsCategory::ordered()->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $tenantId = $this->tenantContext->id();
        $data = $request->validate([
            'slug' => ['required', 'string', 'alpha_dash', 'max:64', Rule::unique('news_categories', 'slug')->where('tenant_id', $tenantId)],
            'label' => ['required', 'array'],
            'label.en' => ['required', 'string', 'max:80'],
            'label.ar' => ['required', 'string', 'max:80'],
            'singular_label' => ['required', 'array'],
            'singular_label.en' => ['required', 'string', 'max:80'],
            'singular_label.ar' => ['required', 'string', 'max:80'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $category = NewsCategory::create($data);
        $this->tenantContext->flushPublicCache();

        return response()->json(['data' => $category], 201);
    }

    public function update(Request $request, NewsCategory $newsCategory): JsonResponse
    {
        $tenantId = $this->tenantContext->id();
        $data = $request->validate([
            'slug' => ['required', 'string', 'alpha_dash', 'max:64', Rule::unique('news_categories', 'slug')->where('tenant_id', $tenantId)->ignore($newsCategory->id)],
            'label' => ['required', 'array'],
            'label.en' => ['required', 'string', 'max:80'],
            'label.ar' => ['required', 'string', 'max:80'],
            'singular_label' => ['required', 'array'],
            'singular_label.en' => ['required', 'string', 'max:80'],
            'singular_label.ar' => ['required', 'string', 'max:80'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $newsCategory->update($data);
        $this->tenantContext->flushPublicCache();

        return response()->json(['data' => $newsCategory->fresh()]);
    }

    public function destroy(NewsCategory $newsCategory): JsonResponse
    {
        $newsCategory->delete();
        $this->tenantContext->flushPublicCache();

        return response()->json(['message' => 'Deleted.']);
    }

    public function reorder(ReorderRequest $request, ReorderModelsAction $reorder): JsonResponse
    {
        $reorder(NewsCategory::class, $request->validated('ids'));

        return response()->json(['message' => 'Reordered.']);
    }
}
