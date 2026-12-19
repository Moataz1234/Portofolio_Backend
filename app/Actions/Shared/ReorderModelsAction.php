<?php

namespace App\Actions\Shared;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReorderModelsAction
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    /**
     * @param  class-string<Model>  $modelClass
     * @param  array<int, int>  $ids
     */
    public function __invoke(string $modelClass, array $ids): void
    {
        $tenantId = $this->tenantContext->id();
        $uniqueIds = array_values(array_unique(array_map('intval', $ids)));

        DB::transaction(function () use ($modelClass, $uniqueIds, $tenantId): void {
            $ownedCount = $modelClass::query()
                ->where('tenant_id', $tenantId)
                ->whereIn('id', $uniqueIds)
                ->count();

            if ($ownedCount !== count($uniqueIds)) {
                throw ValidationException::withMessages([
                    'ids' => ['One or more items do not belong to the active tenant.'],
                ]);
            }

            foreach ($uniqueIds as $index => $id) {
                $modelClass::query()
                    ->where('tenant_id', $tenantId)
                    ->whereKey($id)
                    ->update(['sort_order' => $index + 1]);
            }
        });

        $this->tenantContext->flushPublicCache($tenantId);
    }
}
