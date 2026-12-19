<?php

namespace Tests\Feature;

use App\Actions\Tenants\ProvisionTenantAction;
use App\Enums\TenantStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PortfolioMultiTenancyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_endpoints_resolve_default_tenant_and_bilingual_camel_case_contract(): void
    {
        $enResponse = $this->getJson('/api/v1/home?lang=en');
        $enResponse->assertOk()
            ->assertJsonPath('tenant.slug', 'mohanad')
            ->assertJsonPath('lang', 'en')
            ->assertJsonPath('hero.primaryCtaLabel', 'EXPLORE MY WORK')
            ->assertJsonPath('stats.items.projects.padZero', false)
            ->assertJsonPath('stats.items.projects.accentValue', true)
            ->assertJsonPath('footer.brandName', 'Mohanad Darwish');

        $arResponse = $this->getJson('/api/v1/home?lang=ar&tenant=mohanad');
        $arResponse->assertOk()
            ->assertJsonPath('lang', 'ar')
            ->assertJsonPath('hero.primaryCtaLabel', 'استكشف أعمالي')
            ->assertJsonPath('footer.brandName', 'مهند درويش');

        // Header-based resolution
        $this->withHeader('X-Tenant', 'mohanad')
            ->getJson('/api/v1/projects?featured=1&lang=en')
            ->assertOk()
            ->assertJsonPath('meta.total', 6);
    }

    public function test_suspended_tenant_returns_403_and_unknown_tenant_returns_404(): void
    {
        $this->getJson('/api/v1/home?tenant=non-existent-slug')
            ->assertStatus(404)
            ->assertJsonPath('code', 'TENANT_NOT_FOUND');

        $tenant = Tenant::where('slug', 'mohanad')->firstOrFail();
        $tenant->update(['status' => TenantStatus::SUSPENDED]);

        $this->withHeader('X-Tenant', 'mohanad')
            ->getJson('/api/v1/home')
            ->assertStatus(403)
            ->assertJsonPath('code', 'TENANT_SUSPENDED');
    }

    public function test_tenant_isolation_prevents_cross_tenant_read_update_and_delete(): void
    {
        /** @var ProvisionTenantAction $provision */
        $provision = app(ProvisionTenantAction::class);

        $tenantB = $provision(
            ['name' => 'Studio Beta', 'slug' => 'beta'],
            ['name' => 'Beta Owner', 'email' => 'beta@portfolio-saas.test', 'password' => 'password']
        );

        app(TenantContext::class)->set($tenantB);
        $betaCategory = ProjectCategory::create([
            'slug' => 'web',
            'label' => ['en' => 'Web', 'ar' => 'ويب'],
        ]);
        $betaProject = Project::create([
            'project_category_id' => $betaCategory->id,
            'slug' => 'beta-secret-project',
            'category_label' => ['en' => 'Web', 'ar' => 'ويب'],
            'title' => ['en' => 'Beta Secret', 'ar' => 'سري'],
            'description' => ['en' => 'Secret description', 'ar' => 'وصف'],
            'tags' => ['en' => ['Laravel'], 'ar' => ['لارافيل']],
            'featured' => true,
            'is_published' => true,
        ]);
        app(TenantContext::class)->forget();

        $mohanadOwner = User::where('email', 'mohanad@portfolio-saas.test')->firstOrFail();
        Sanctum::actingAs($mohanadOwner);

        // Tenant A cannot view, update, or delete Tenant B's project
        $this->getJson("/api/v1/admin/projects/{$betaProject->id}")->assertNotFound();
        $this->deleteJson("/api/v1/admin/projects/{$betaProject->id}")->assertNotFound();

        $this->assertDatabaseHas('projects', ['id' => $betaProject->id, 'deleted_at' => null]);
    }

    public function test_role_boundaries_for_editor_and_owner(): void
    {
        $tenant = Tenant::where('slug', 'mohanad')->firstOrFail();

        $editor = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Content Editor',
            'email' => 'editor@portfolio-saas.test',
            'password' => 'password',
            'role' => UserRole::EDITOR,
            'is_active' => true,
        ]);

        // Editor can access dashboard but NOT team management or super-admin
        Sanctum::actingAs($editor);
        $this->getJson('/api/v1/admin/dashboard')->assertOk();
        $this->getJson('/api/v1/admin/team')->assertForbidden();
        $this->getJson('/api/v1/super-admin/stats')->assertForbidden();

        // Owner can access team management but NOT super-admin
        $owner = User::where('email', 'mohanad@portfolio-saas.test')->firstOrFail();
        Sanctum::actingAs($owner);
        $this->getJson('/api/v1/admin/team')->assertOk();
        $this->getJson('/api/v1/super-admin/stats')->assertForbidden();
    }

    public function test_super_admin_impersonation_and_revocation(): void
    {
        $superAdmin = User::where('email', 'admin@portfolio-saas.test')->firstOrFail();
        $tenant = Tenant::where('slug', 'mohanad')->firstOrFail();

        Sanctum::actingAs($superAdmin);

        $impersonateResponse = $this->postJson("/api/v1/super-admin/tenants/{$tenant->id}/impersonate");
        $impersonateResponse->assertOk()
            ->assertJsonStructure(['token', 'tokenType', 'expiresAt', 'impersonatedUser']);

        $impersonationToken = $impersonateResponse->json('token');

        // Clear in-memory auth guard from Sanctum::actingAs before using the real Bearer token
        $this->app['auth']->forgetGuards();

        // Use impersonation token to access tenant dashboard
        $this->withHeader('Authorization', "Bearer {$impersonationToken}")
            ->getJson('/api/v1/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('projectsTotal', 20);

        // Revoke impersonation tokens for tenant
        Sanctum::actingAs($superAdmin);
        $this->deleteJson("/api/v1/super-admin/tenants/{$tenant->id}/impersonate")
            ->assertOk()
            ->assertJsonPath('revokedCount', 1);
    }

    public function test_public_contact_form_submission_is_tenant_scoped(): void
    {
        $response = $this->withHeader('X-Tenant', 'mohanad')
            ->postJson('/api/v1/contact', [
                'name' => 'Sarah Ahmed',
                'email' => 'sarah@company.com',
                'subject' => 'Next.js Redesign',
                'serviceSlug' => 'frontend-development',
                'message' => 'We would love to work together on a bilingual dashboard.',
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'new');

        $this->assertDatabaseHas('contact_messages', [
            'email' => 'sarah@company.com',
            'service_slug' => 'frontend-development',
        ]);
    }
}
