<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Support\SqlSearch;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function index(Request $request): JsonResponse
    {
        $query = AuditLog::query()
            ->with('actor:id,name,email')
            ->where('tenant_id', $this->tenantContext->id())
            ->orderByDesc('created_at');

        if ($action = $request->query('action')) {
            $escaped = SqlSearch::escapeLike((string) $action);
            $query->where('action', 'like', "%{$escaped}%");
        }

        [$startUtc, $endUtc] = SqlSearch::halfOpenUtcRange(
            $request->query('from'),
            $request->query('to'),
        );

        if ($startUtc) {
            $query->where('created_at', '>=', $startUtc);
        }
        if ($endUtc) {
            $query->where('created_at', '<', $endUtc);
        }

        return response()->json([
            'data' => $query->paginate(25),
        ]);
    }
}
