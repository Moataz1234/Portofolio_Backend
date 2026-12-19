<?php

namespace Tests\Feature;

use App\Actions\Tenants\ProvisionTenantAction;
use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use LogicException;
use Tests\TestCase;

class Phase2HardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_projects_support_adaptive_templates_ordered_chapters_and_locale_completeness(): void
    {
        $owner = User::where('email', 'mohanad@portfolio-saas.test')->firstOrFail();
        $tenant = Tenant::where('slug', 'mohanad')->firstOrFail();

        app(TenantContext::class)->set($tenant);
        $category = ProjectCategory::firstOrFail();
        app(TenantContext::class)->forget();

        Sanctum::actingAs($owner);

        $createRes = $this->postJson('/api/v1/admin/projects', [
            'project_category_id' => $category->id,
            'slug' => 'adaptive-branding-case',
            'template_type' => 'branding',
            'category_label' => ['en' => 'Branding', 'ar' => 'هوية'],
            'title' => ['en' => 'Adaptive Brand', 'ar' => 'هوية متكيفة'],
            'description' => ['en' => 'Brand identity refresh', 'ar' => 'تحديث الهوية'],
            'tags' => ['en' => ['Branding'], 'ar' => ['هوية']],
            'featured' => false,
            'is_published' => true,
            'chapters' => [
                ['id' => 'ch-2', 'order' => 2, 'title' => ['en' => 'Execution', 'ar' => 'التنفيذ'], 'body' => ['en' => 'Final assets', 'ar' => 'الأصول النهائية']],
                ['id' => 'ch-1', 'order' => 1, 'title' => ['en' => 'Discovery', 'ar' => 'الاستكشاف'], 'body' => ['en' => 'Research phase', 'ar' => 'مرحلة البحث']],
            ],
        ]);

        $createRes->assertCreated()
            ->assertJsonPath('data.template_type', 'branding')
            ->assertJsonPath('data.has_en', true)
            ->assertJsonPath('data.has_ar', true)
            ->assertJsonPath('data.locale_status', 'complete')
            ->assertJsonPath('data.chapters.0.id', 'ch-1')
            ->assertJsonPath('data.chapters.1.id', 'ch-2');

        // Public detail returns localized chapters in order
        $this->getJson('/api/v1/projects/adaptive-branding-case?lang=ar')
            ->assertOk()
            ->assertJsonPath('data.templateType', 'branding')
            ->assertJsonPath('data.chapters.0.title', 'الاستكشاف');
    }

    public function test_home_swiper_slot_cap_and_scoped_reorder_are_enforced(): void
    {
        $owner = User::where('email', 'mohanad@portfolio-saas.test')->firstOrFail();
        $tenant = Tenant::where('slug', 'mohanad')->firstOrFail();

        // Demo seeder has 6 featured projects; default cap is 6
        app(TenantContext::class)->set($tenant);
        $unfeatured = Project::where('featured', false)->firstOrFail();
        $firstOwnedId = Project::firstOrFail()->id;
        app(TenantContext::class)->forget();

        Sanctum::actingAs($owner);

        // Attempting to feature a 7th project hits the tenant swiper cap (422)
        $this->patchJson("/api/v1/admin/projects/{$unfeatured->id}/toggle-featured")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['featured']);

        // Create a second tenant with its own project and try to pass its ID into Tenant A's reorder
        $tenantB = app(ProvisionTenantAction::class)(
            ['name' => 'Tenant B', 'slug' => 'tenant-b'],
            ['name' => 'Owner B', 'email' => 'owner-b@portfolio-saas.test', 'password' => 'password']
        );

        app(TenantContext::class)->set($tenantB);
        $catB = ProjectCategory::create(['slug' => 'web', 'label' => ['en' => 'Web', 'ar' => 'ويب']]);
        $projectB = Project::create([
            'project_category_id' => $catB->id,
            'slug' => 'other-tenant-project',
            'category_label' => ['en' => 'Web', 'ar' => 'ويب'],
            'title' => ['en' => 'Other', 'ar' => 'آخر'],
            'description' => ['en' => 'Desc', 'ar' => 'وصف'],
            'tags' => ['en' => ['Web'], 'ar' => ['ويب']],
        ]);
        app(TenantContext::class)->forget();

        Sanctum::actingAs($owner);
        $this->patchJson('/api/v1/admin/projects/reorder', [
            'ids' => [$firstOwnedId, $projectB->id],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['ids']);
    }

    public function test_svg_uploads_are_rejected_and_private_cv_streams_with_security_headers(): void
    {
        $owner = User::where('email', 'mohanad@portfolio-saas.test')->firstOrFail();
        Sanctum::actingAs($owner);

        // SVG logo must be rejected
        $svgFile = UploadedFile::fake()->create('malicious.svg', 10, 'image/svg+xml');
        $this->post('/api/v1/admin/settings/media/logo', ['file' => $svgFile], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);

        // Valid PDF CV uploads to private disk and streams with nosniff + private cache-control
        $pdfFile = UploadedFile::fake()->create('mohanad-cv.pdf', 100, 'application/pdf');
        $this->post('/api/v1/admin/settings/media/cv', ['file' => $pdfFile], ['Accept' => 'application/json'])
            ->assertCreated();

        $download = $this->withHeader('X-Tenant', 'mohanad')->get('/api/v1/cv/download');
        $download->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_contact_inquiry_supports_attachment_reply_and_tenant_isolation(): void
    {
        $brief = UploadedFile::fake()->create('project-brief.pdf', 120, 'application/pdf');

        $submitRes = $this->withHeader('X-Tenant', 'mohanad')
            ->post('/api/v1/contact', [
                'name' => 'Laila Mansour',
                'email' => 'laila@client.com',
                'timeline' => '4-6 weeks',
                'language' => 'ar',
                'message' => 'Looking for a complete Next.js and Laravel build.',
                'attachment' => $brief,
            ], ['Accept' => 'application/json']);

        $submitRes->assertCreated()
            ->assertJsonPath('data.hasAttachment', true);

        $messageId = $submitRes->json('data.id');

        // Tenant A owner can download attachment and reply
        $ownerA = User::where('email', 'mohanad@portfolio-saas.test')->firstOrFail();
        Sanctum::actingAs($ownerA);

        $this->get("/api/v1/admin/messages/{$messageId}/attachment")
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->postJson("/api/v1/admin/messages/{$messageId}/reply", [
            'reply_note' => 'Sent proposal and calendar link via email.',
        ])->assertOk()
            ->assertJsonPath('data.status', 'replied')
            ->assertJsonPath('data.reply_note', 'Sent proposal and calendar link via email.')
            ->assertJsonPath('data.replied_by', $ownerA->id)
            ->assertJsonPath('data.timeline', '4-6 weeks')
            ->assertJsonPath('data.language', 'ar');

        // Tenant B owner cannot access or reply to Tenant A's message or attachment
        app(ProvisionTenantAction::class)(
            ['name' => 'Tenant B', 'slug' => 'tenant-b-msg'],
            ['name' => 'Owner B', 'email' => 'owner-b-msg@portfolio-saas.test', 'password' => 'password']
        );
        $ownerB = User::where('email', 'owner-b-msg@portfolio-saas.test')->firstOrFail();
        Sanctum::actingAs($ownerB);

        $this->get("/api/v1/admin/messages/{$messageId}/attachment")->assertNotFound();
        $this->postJson("/api/v1/admin/messages/{$messageId}/reply", [
            'reply_note' => 'Unauthorized reply',
        ])->assertNotFound();
    }

    public function test_telemetry_dashboard_audit_log_cache_invalidation_and_impersonation_stop(): void
    {
        $tenant = Tenant::where('slug', 'mohanad')->firstOrFail();
        $owner = User::where('email', 'mohanad@portfolio-saas.test')->firstOrFail();
        $superAdmin = User::where('email', 'admin@portfolio-saas.test')->firstOrFail();

        // 1. Prime public cache then verify automatic cache invalidation on write
        $this->getJson('/api/v1/home?lang=en')->assertOk();
        $cacheKey = "tenant:{$tenant->id}:public:home:en";
        $this->assertTrue(Cache::has($cacheKey));

        Sanctum::actingAs($owner);
        $this->putJson('/api/v1/admin/settings', [
            'brand_name' => ['en' => 'Mohanad Studio', 'ar' => 'استوديو مهند'],
        ])->assertOk();

        $this->assertFalse(Cache::has($cacheKey));

        // 2. Record telemetry events for tenant
        $this->withHeader('X-Tenant', 'mohanad')
            ->postJson('/api/v1/events/view', [
                'path' => '/projects/honda-automotive-website',
                'subjectSlug' => 'honda-automotive-website',
                'referrer' => 'https://github.com/mohanad',
            ])->assertAccepted();

        $this->withHeader('X-Tenant', 'mohanad')
            ->postJson('/api/v1/events/cv-download', [
                'referrer' => 'https://linkedin.com/in/mohanad',
            ])->assertAccepted();

        // 3. Dashboard returns telemetry series, topReferrals, cvDownloads, and recentActivity
        Sanctum::actingAs($owner);
        $this->getJson('/api/v1/admin/dashboard?range=7d')
            ->assertOk()
            ->assertJsonPath('range', '7d')
            ->assertJsonPath('totalViews', 1)
            ->assertJsonPath('cvDownloads', 1)
            ->assertJsonCount(7, 'series')
            ->assertJsonPath('topReferrals.0.count', 1);

        // 4. Audit logs are append-only (cannot be modified or deleted)
        $log = AuditLog::firstOrFail();
        $this->expectException(LogicException::class);
        $log->update(['action' => 'tampered']);
    }

    public function test_impersonation_can_be_stopped_by_impersonated_session(): void
    {
        $superAdmin = User::where('email', 'admin@portfolio-saas.test')->firstOrFail();
        $tenant = Tenant::where('slug', 'mohanad')->firstOrFail();

        Sanctum::actingAs($superAdmin);
        $token = $this->postJson("/api/v1/super-admin/tenants/{$tenant->id}/impersonate")
            ->assertOk()
            ->json('token');

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/auth/impersonation/stop')
            ->assertOk()
            ->assertJsonPath('message', 'Impersonation session stopped.');

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/admin/dashboard')
            ->assertUnauthorized();
    }
}
