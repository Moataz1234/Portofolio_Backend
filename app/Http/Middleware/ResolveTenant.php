<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function handle(Request $request, Closure $next): Response
    {
        $explicitIdentifier = $request->header('X-Tenant') ?: $request->query('tenant');

        $tenant = null;

        if (is_string($explicitIdentifier) && trim($explicitIdentifier) !== '') {
            $identifier = strtolower(trim($explicitIdentifier));
            $tenant = Tenant::query()
                ->where('slug', $identifier)
                ->orWhere('custom_domain', $identifier)
                ->first();

            if (! $tenant) {
                return response()->json([
                    'message' => 'Tenant not found.',
                    'code' => 'TENANT_NOT_FOUND',
                ], 404);
            }
        } else {
            $host = strtolower($request->getHost());
            $centralDomains = config('tenancy.central_domains', ['localhost', '127.0.0.1']);

            if (! in_array($host, $centralDomains, true)) {
                $tenant = Tenant::query()->where('custom_domain', $host)->first();

                if (! $tenant && str_contains($host, '.')) {
                    $subdomain = explode('.', $host)[0];
                    $tenant = Tenant::query()->where('slug', $subdomain)->first();
                }
            }

            if (! $tenant) {
                $defaultSlug = config('tenancy.default_slug', 'mohanad');
                $tenant = Tenant::query()->where('slug', $defaultSlug)->first();
            }

            if (! $tenant) {
                return response()->json([
                    'message' => 'Tenant not found.',
                    'code' => 'TENANT_NOT_FOUND',
                ], 404);
            }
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
