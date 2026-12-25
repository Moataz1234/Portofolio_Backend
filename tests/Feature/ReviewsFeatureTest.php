<?php

namespace Tests\Feature;

use App\Actions\Tenants\ProvisionTenantAction;
use App\Enums\TenantStatus;
use App\Models\Review;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DemoTenantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReviewsFeatureTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenantA;

    private User $ownerA;

    private Tenant $tenantB;

    private User $ownerB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DemoTenantSeeder::class);

        $this->tenantA = Tenant::where('slug', 'mohanad')->firstOrFail();
        $this->ownerA = User::where('tenant_id', $this->tenantA->id)->firstOrFail();

        $provision = app(ProvisionTenantAction::class);
        $this->tenantB = $provision(
            [
                'name' => 'Tenant B Reviews',
                'slug' => 'tenant-b-reviews',
                'status' => TenantStatus::ACTIVE,
                'plan' => 'pro',
            ],
            [
                'name' => 'Owner B',
                'email' => 'owner-b-reviews@portfolio-saas.test',
                'password' => 'password',
            ]
        );
        $this->ownerB = User::where('tenant_id', $this->tenantB->id)->firstOrFail();
    }

    public function test_public_reviews_returns_only_published_items_supports_featured_and_bilingual_lang(): void
    {
        // Add an unpublished review for Tenant A
        Review::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'author_name' => ['en' => 'Hidden Draft', 'ar' => 'مسودة مخفية'],
            'author_role' => ['en' => 'CTO', 'ar' => 'مدير تقني'],
            'company' => 'SecretCorp',
            'rating' => 4,
            'quote' => ['en' => 'Should not appear publicly.', 'ar' => 'لا يجب أن يظهر.'],
            'source' => 'client',
            'is_featured' => true,
            'is_published' => false,
            'sort_order' => 0,
        ]);

        // All published reviews (EN) — 4 seeded, draft excluded
        $this->withHeaders(['X-Tenant' => $this->tenantA->slug])
            ->getJson('/api/v1/reviews?lang=en')
            ->assertOk()
            ->assertJsonPath('badge', 'Testimonials')
            ->assertJsonCount(4, 'items')
            ->assertJsonPath('items.0.name', 'Omar Khaled')
            ->assertJsonPath('meta.total', 4);

        // Featured only (AR) — 2 seeded featured reviews
        $this->withHeaders(['X-Tenant' => $this->tenantA->slug])
            ->getJson('/api/v1/reviews?lang=ar&featured=1')
            ->assertOk()
            ->assertJsonPath('badge', 'آراء العملاء')
            ->assertJsonCount(2, 'items')
            ->assertJsonPath('items.0.name', 'عمر خالد')
            ->assertJsonPath('items.0.featured', true);
    }

    public function test_admin_reviews_crud_cache_invalidation_and_tenant_isolation(): void
    {
        // Prime public cache
        $this->withHeaders(['X-Tenant' => $this->tenantA->slug])
            ->getJson('/api/v1/reviews?lang=en')
            ->assertOk();

        $cacheKey = "tenant:{$this->tenantA->id}:public:reviews:en";
        $this->assertTrue(Cache::has($cacheKey));

        // Create review as Tenant A owner -> flushes cache
        Sanctum::actingAs($this->ownerA);
        $createRes = $this->postJson('/api/v1/admin/reviews', [
            'author_name' => ['en' => 'Nadia Karim', 'ar' => 'نادية كريم'],
            'author_role' => ['en' => 'VP Engineering', 'ar' => 'نائب رئيس الهندسة'],
            'company' => 'MedSTA',
            'tag' => ['en' => 'Healthcare SaaS', 'ar' => 'منصة صحية'],
            'rating' => 5,
            'quote' => ['en' => 'Rock-solid multi-tenant architecture.', 'ar' => 'بنية متعددة المستأجرين متينة للغاية.'],
            'source' => 'linkedin',
            'is_featured' => true,
            'is_published' => true,
        ]);

        $createRes->assertCreated()
            ->assertJsonPath('data.company', 'MedSTA')
            ->assertJsonPath('data.locale_status', 'complete');

        $this->assertFalse(Cache::has($cacheKey));

        $reviewId = $createRes->json('data.id');

        // Update review
        $this->putJson("/api/v1/admin/reviews/{$reviewId}", [
            'rating' => 4,
            'is_featured' => false,
        ])->assertOk()
            ->assertJsonPath('data.rating', 4)
            ->assertJsonPath('data.is_featured', false);

        // Tenant B cannot view, update, or delete Tenant A's review
        Sanctum::actingAs($this->ownerB);
        $this->getJson("/api/v1/admin/reviews/{$reviewId}")->assertNotFound();
        $this->putJson("/api/v1/admin/reviews/{$reviewId}", ['rating' => 1])->assertNotFound();
        $this->deleteJson("/api/v1/admin/reviews/{$reviewId}")->assertNotFound();

        // Tenant B public endpoint does not leak Tenant A's reviews
        $this->withHeaders(['X-Tenant' => $this->tenantB->slug])
            ->getJson('/api/v1/reviews?lang=en')
            ->assertOk()
            ->assertJsonCount(0, 'items');

        // Tenant A deletes review cleanly
        Sanctum::actingAs($this->ownerA);
        $this->deleteJson("/api/v1/admin/reviews/{$reviewId}")->assertOk();
    }
}
