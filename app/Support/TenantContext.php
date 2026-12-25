<?php

namespace App\Support;

use App\Models\Tenant;
use Illuminate\Support\Facades\Cache;

class TenantContext
{
    private ?Tenant $tenant = null;

    public function set(?Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    public function get(): ?Tenant
    {
        return $this->tenant;
    }

    public function id(): ?int
    {
        return $this->tenant?->id;
    }

    public function hasTenant(): bool
    {
        return $this->tenant !== null;
    }

    public function forget(): void
    {
        $this->tenant = null;
    }

    public function cacheKey(string $section, string $lang): string
    {
        $tenantId = $this->id() ?? 0;

        return "tenant:{$tenantId}:public:{$section}:{$lang}";
    }

    public function flushPublicCache(?int $tenantId = null): void
    {
        $id = $tenantId ?? $this->id();
        if (! $id) {
            return;
        }

        $sections = ['home', 'globals', 'hero', 'stats', 'projects', 'services', 'news', 'reviews', 'about', 'footer'];
        foreach (config('tenancy.locales', ['en', 'ar']) as $lang) {
            foreach ($sections as $section) {
                Cache::forget("tenant:{$id}:public:{$section}:{$lang}");
            }
        }
    }
}
