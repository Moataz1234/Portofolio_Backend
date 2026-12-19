<?php

namespace App\Actions\Auth;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ImpersonateTenantAction
{
    /**
     * @return array{token: string, expiresAt: string, impersonatedUser: User}
     */
    public function __invoke(User $superAdmin, Tenant $tenant): array
    {
        $owner = User::query()
            ->where('tenant_id', $tenant->id)
            ->where('role', UserRole::OWNER)
            ->where('is_active', true)
            ->first();

        if (! $owner) {
            throw ValidationException::withMessages([
                'tenant' => ['No active owner found for this tenant.'],
            ]);
        }

        $ttlMinutes = config('tenancy.impersonation_ttl_minutes', 30);
        $expiresAt = now()->addMinutes($ttlMinutes);

        $newToken = $owner->createToken(
            name: "impersonation:by:{$superAdmin->id}",
            abilities: ['impersonate'],
            expiresAt: $expiresAt,
        );

        return [
            'token' => $newToken->plainTextToken,
            'expiresAt' => $expiresAt->toISOString(),
            'impersonatedUser' => $owner,
        ];
    }

    public function revokeForTenant(Tenant $tenant): int
    {
        $ownerIds = User::query()
            ->where('tenant_id', $tenant->id)
            ->pluck('id');

        if ($ownerIds->isEmpty()) {
            return 0;
        }

        return \Laravel\Sanctum\PersonalAccessToken::query()
            ->whereIn('tokenable_id', $ownerIds)
            ->where('tokenable_type', User::class)
            ->where('name', 'like', 'impersonation:by:%')
            ->delete();
    }
}
