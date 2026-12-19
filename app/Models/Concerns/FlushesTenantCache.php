<?php

namespace App\Models\Concerns;

use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

trait FlushesTenantCache
{
    public static function bootFlushesTenantCache(): void
    {
        $flush = static function ($model): void {
            $tenantId = $model->tenant_id ?? app(TenantContext::class)->id();
            if (! $tenantId) {
                return;
            }

            $id = (int) $tenantId;
            DB::afterCommit(static function () use ($id): void {
                app(TenantContext::class)->flushPublicCache($id);
            });
        };

        static::saved($flush);
        static::deleted($flush);

        if (method_exists(static::class, 'restored')) {
            static::restored($flush);
        }
    }
}
