<?php

namespace App\Http\Controllers\Api\V1\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Support\SqlSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = AuditLog::query()
            ->with(['actor:id,name,email', 'tenant:id,slug,name'])
            ->orderByDesc('created_at');

        if ($tenantId = $request->query('tenant_id')) {
            $query->where('tenant_id', (int) $tenantId);
        }

        if ($action = $request->query('action')) {
            $escaped = SqlSearch::escapeLike((string) $action);
            $query->where('action', 'like', "%{$escaped}%");
        }

        if ($targetType = $request->query('target_type')) {
            $escaped = SqlSearch::escapeLike((string) $targetType);
            $query->where('target_type', 'like', "%{$escaped}%");
        }

        if ($search = $request->query('search')) {
            $escaped = SqlSearch::escapeLike((string) $search);
            $query->where(function ($q) use ($escaped): void {
                $q->where('action', 'like', "%{$escaped}%")
                    ->orWhere('target_type', 'like', "%{$escaped}%")
                    ->orWhere('ip_address', 'like', "%{$escaped}%")
                    ->orWhereHas('actor', fn ($aq) => $aq->where('name', 'like', "%{$escaped}%")->orWhere('email', 'like', "%{$escaped}%"))
                    ->orWhereHas('tenant', fn ($tq) => $tq->where('slug', 'like', "%{$escaped}%")->orWhere('name', 'like', "%{$escaped}%"));
            });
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
