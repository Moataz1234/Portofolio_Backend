<?php

namespace App\Models\Concerns;

use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope());

        static::creating(function ($model): void {
            // Only populate tenant_id if not explicitly set; never override or clear an existing tenant_id.
            if ($model->getAttribute('tenant_id') === null) {
                /** @var TenantContext $context */
                $context = app(TenantContext::class);
                if ($context->hasTenant()) {
                    $model->setAttribute('tenant_id', $context->id());
                }
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
