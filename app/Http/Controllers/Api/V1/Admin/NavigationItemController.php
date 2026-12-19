<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Audit\RecordAuditLogAction;
use App\Actions\Shared\ReorderModelsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\ReorderRequest;
use App\Http\Requests\Api\V1\Admin\UpsertNavigationItemRequest;
use App\Models\NavigationItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NavigationItemController extends Controller
{
    public function __construct(private readonly RecordAuditLogAction $auditLog) {}

    public function index(Request $request): JsonResponse
    {
        $query = NavigationItem::query()->ordered();

        if ($location = $request->query('location')) {
            $query->where('location', $location);
        }

        return response()->json([
            'data' => $query->get()->map(fn (NavigationItem $item) => [
                'id' => $item->id,
                'location' => $item->location?->value ?? (string) $item->location,
                'label' => $item->getTranslations('label'),
                'href' => $item->href,
                'is_external' => (bool) $item->is_external,
                'is_enabled' => (bool) $item->is_enabled,
                'group_key' => $item->group_key,
                'sort_order' => $item->sort_order,
            ]),
        ]);
    }

    public function store(UpsertNavigationItemRequest $request): JsonResponse
    {
        $item = NavigationItem::create($request->validated());
        ($this->auditLog)('navigation_item.created', $item, ['location' => $item->location?->value]);

        return response()->json(['data' => $item], 201);
    }

    public function update(UpsertNavigationItemRequest $request, NavigationItem $navigation): JsonResponse
    {
        $navigation->update($request->validated());
        ($this->auditLog)('navigation_item.updated', $navigation, ['location' => $navigation->location?->value]);

        return response()->json(['data' => $navigation->fresh()]);
    }

    public function destroy(NavigationItem $navigation): JsonResponse
    {
        $navigation->delete();
        ($this->auditLog)('navigation_item.deleted', $navigation);

        return response()->json(['message' => 'Deleted.']);
    }

    public function reorder(ReorderRequest $request, ReorderModelsAction $reorder): JsonResponse
    {
        $reorder(NavigationItem::class, $request->validated('ids'));
        ($this->auditLog)('navigation_item.reordered', null, ['ids' => $request->validated('ids')]);

        return response()->json(['message' => 'Reordered.']);
    }
}
