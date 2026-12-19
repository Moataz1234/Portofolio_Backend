<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetTenantFromUser
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->tenant_id) {
            return response()->json([
                'message' => 'Authenticated user is not associated with a tenant.',
                'code' => 'TENANT_REQUIRED',
            ], 403);
        }

        $tenant = $user->tenant;

        if (! $tenant) {
            return response()->json([
                'message' => 'Tenant not found.',
                'code' => 'TENANT_NOT_FOUND',
            ], 404);
        }

        if ($tenant->isSuspended()) {
            return response()->json([
                'message' => 'Tenant is suspended.',
                'code' => 'TENANT_SUSPENDED',
            ], 403);
        }

        $this->tenantContext->set($tenant);

        return $next($request);
    }
}
