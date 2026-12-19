<?php

namespace App\Actions\Audit;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;

class RecordAuditLogAction
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __invoke(
        string $action,
        ?Model $target = null,
        array $metadata = [],
        ?User $actor = null,
        ?int $tenantId = null,
    ): AuditLog {
        $resolvedActor = $actor ?? request()->user();
        $resolvedTenantId = $tenantId
            ?? ($target && isset($target->tenant_id) ? (int) $target->tenant_id : null)
            ?? app(TenantContext::class)->id();

        return AuditLog::create([
            'tenant_id' => $resolvedTenantId,
            'actor_id' => $resolvedActor?->id,
            'actor_role' => $resolvedActor?->role?->value,
            'action' => $action,
            'target_type' => $target ? class_basename($target) : null,
            'target_id' => $target?->getKey(),
            'metadata' => $metadata !== [] ? $metadata : null,
            'ip_address' => request()->ip(),
            'created_at' => now('UTC'),
        ]);
    }
}
