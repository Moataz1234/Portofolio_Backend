<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Audit\RecordAuditLogAction;
use App\Actions\Shared\ReorderModelsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\ReorderRequest;
use App\Http\Requests\Api\V1\Admin\UpsertStatItemRequest;
use App\Models\StatItem;
use Illuminate\Http\JsonResponse;

class StatItemController extends Controller
{
    public function __construct(private readonly RecordAuditLogAction $auditLog) {}

    public function index(): JsonResponse
    {
        return response()->json(['data' => StatItem::ordered()->get()]);
    }

    public function store(UpsertStatItemRequest $request): JsonResponse
    {
        $stat = StatItem::create($request->validated());
        ($this->auditLog)('stat_item.created', $stat, ['slot_key' => $stat->slot_key]);

        return response()->json(['data' => $stat], 201);
    }

    public function update(UpsertStatItemRequest $request, StatItem $stat): JsonResponse
    {
        $stat->update($request->validated());
        ($this->auditLog)('stat_item.updated', $stat, ['slot_key' => $stat->slot_key]);

        return response()->json(['data' => $stat->fresh()]);
    }

    public function destroy(StatItem $stat): JsonResponse
    {
        $stat->delete();
        ($this->auditLog)('stat_item.deleted', $stat, ['slot_key' => $stat->slot_key]);

        return response()->json(['message' => 'Deleted.']);
    }

    public function reorder(ReorderRequest $request, ReorderModelsAction $reorder): JsonResponse
    {
        $reorder(StatItem::class, $request->validated('ids'));
        ($this->auditLog)('stat_item.reordered', null, ['ids' => $request->validated('ids')]);

        return response()->json(['message' => 'Reordered.']);
    }
}
