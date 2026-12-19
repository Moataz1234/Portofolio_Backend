<?php

namespace Tests\Feature;

use App\Actions\Tenants\ProvisionTenantAction;
use App\Models\NavigationItem;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SiteGlobalsAndNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_globals_returns_seeded_tabs_and_invalidates_cache_on_write(): void
    {
        $tenant = Tenant::where('slug', 'mohanad')->firstOrFail();
        $owner = User::where('email', 'mohanad@portfolio-saas.test')->firstOrFail();

        $res = $this->withHeader('X-Tenant', 'mohanad')
            ->getJson('/api/v1/globals?lang=en');

        $res->assertOk()
            ->assertJsonPath('tenant.slug', 'mohanad')
            ->assertJsonCount(5, 'header_tabs')
            ->assertJsonStructure([
                'header_tabs',
                'footer_tabs' => ['quick_links'],
                'social_links',
                'hero',
                'stats',
                'site_settings',
            ]);

        $cacheKey = "tenant:{$tenant->id}:public:globals:en";
        $this->assertTrue(Cache::has($cacheKey));

        // Creating a new navigation item auto-flushes the tenant's globals cache
        Sanctum::actingAs($owner);
        $this->postJson('/api/v1/admin/navigation', [
            'location' => 'header',
            'label' => ['en' => 'Blog', 'ar' => 'المدونة'],
            'href' => '/blog',
            'is_external' => false,
            'is_enabled' => true,
        ])->assertCreated();

        $this->assertFalse(Cache::has($cacheKey));
    }

    public function test_navigation_reorder_and_tenant_isolation_for_globals_resources(): void
    {
        $ownerA = User::where('email', 'mohanad@portfolio-saas.test')->firstOrFail();
        $tenantA = Tenant::where('slug', 'mohanad')->firstOrFail();

        $tenantB = app(ProvisionTenantAction::class)(
            ['name' => 'Tenant B Nav', 'slug' => 'tenant-b-nav'],
            ['name' => 'Owner B', 'email' => 'owner-b-nav@portfolio-saas.test', 'password' => 'password']
        );

        app(TenantContext::class)->set($tenantB);
        $navB = NavigationItem::create([
            'location' => 'header',
            'label' => ['en' => 'Secret', 'ar' => 'سري'],
            'href' => '/secret',
        ]);
        app(TenantContext::class)->forget();

        app(TenantContext::class)->set($tenantA);
        $navA = NavigationItem::firstOrFail();
        app(TenantContext::class)->forget();

        Sanctum::actingAs($ownerA);

        // Tenant A cannot edit, delete, or reorder Tenant B's navigation item
        $this->deleteJson("/api/v1/admin/navigation/{$navB->id}")->assertNotFound();
        $this->postJson('/api/v1/admin/navigation/reorder', [
            'ids' => [$navA->id, $navB->id],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['ids']);

        // Tenant A can create & update its own stat item and hero copy
        $statRes = $this->postJson('/api/v1/admin/stats', [
            'slot_key' => 'awards',
            'value' => 12,
            'suffix' => '+',
            'title' => ['en' => 'Design Awards', 'ar' => 'جوائز تصميم'],
        ])->assertCreated();

        $this->deleteJson('/api/v1/admin/stats/'.$statRes->json('data.id'))->assertOk();

        $this->putJson('/api/v1/admin/hero', [
            'primary_cta_label' => ['en' => 'VIEW WORK', 'ar' => 'عرض الأعمال'],
        ])->assertOk()
            ->assertJsonPath('data.primary_cta_label.en', 'VIEW WORK');
    }
}
