<?php

namespace Tests\Feature;

use App\Actions\Tenants\ProvisionTenantAction;
use App\Enums\TenantStatus;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\DemoTenantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProjectsServicesContractTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenantA;

    private User $ownerA;

    private Tenant $tenantB;

    private User $ownerB;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->seed(DemoTenantSeeder::class);

        $this->tenantA = Tenant::where('slug', 'mohanad')->firstOrFail();
        $this->ownerA = User::where('tenant_id', $this->tenantA->id)->firstOrFail();

        $provision = app(ProvisionTenantAction::class);
        $this->tenantB = $provision(
            ['name' => 'Tenant B', 'slug' => 'tenant-b-ps', 'status' => TenantStatus::ACTIVE, 'plan' => 'pro'],
            ['name' => 'Owner B', 'email' => 'owner-b-ps@portfolio-saas.test', 'password' => 'password']
        );
        $this->ownerB = User::where('tenant_id', $this->tenantB->id)->firstOrFail();
    }

    public function test_public_projects_supports_new_filters_aliases_and_prev_next_on_detail(): void
    {
        $res = $this->withHeader('X-Tenant', $this->tenantA->slug)
            ->getJson('/api/v1/projects?lang=en&live=1&sort=newest');

        $res->assertOk()
            ->assertJsonStructure([
                'categories',
                'kpis',
                'items' => [
                    '*' => [
                        'id', 'slug', 'categoryId', 'category', 'categoryLabel',
                        'year', 'liveUrl', 'liveDemo', 'title', 'description',
                        'summary', 'image', 'cover', 'tags', 'quote', 'author',
                        'authorRole', 'metrics',
                    ],
                ],
                'meta',
            ]);

        foreach ($res->json('items') as $item) {
            $this->assertTrue($item['liveDemo']);
            $this->assertNotEmpty($item['liveUrl']);
        }

        // Filter by ?q= (alias for ?search=) and ?year=2026
        $this->withHeader('X-Tenant', $this->tenantA->slug)
            ->getJson('/api/v1/projects?lang=en&q=Honda&year=2026')
            ->assertOk()
            ->assertJsonPath('items.0.slug', 'honda-automotive-website')
            ->assertJsonPath('items.0.author', 'Karim Nabil');

        // Detail endpoint includes prev and next summaries
        $this->withHeader('X-Tenant', $this->tenantA->slug)
            ->getJson('/api/v1/projects/honda-automotive-website?lang=en')
            ->assertOk()
            ->assertJsonPath('data.slug', 'honda-automotive-website')
            ->assertJsonStructure(['data', 'prev' => ['slug', 'title'], 'next' => ['slug', 'title']]);
    }

    public function test_public_services_exposes_categories_tags_timeline_and_summary(): void
    {
        $this->withHeader('X-Tenant', $this->tenantA->slug)
            ->getJson('/api/v1/services?lang=en')
            ->assertOk()
            ->assertJsonStructure([
                'categories' => [['id', 'label']],
                'kpis',
                'items' => [
                    '*' => ['slug', 'categorySlug', 'category', 'categoryLabel', 'summary', 'description', 'tags', 'timeline', 'deliverables'],
                ],
            ])
            ->assertJsonPath('items.0.categorySlug', 'engineering')
            ->assertJsonPath('items.0.timeline', '4–8 Weeks');
    }

    public function test_project_blocks_validation_rejects_unsafe_embeds_and_html_and_supports_gallery_reorder(): void
    {
        app(TenantContext::class)->set($this->tenantA);
        $category = ProjectCategory::firstOrFail();
        app(TenantContext::class)->forget();

        Sanctum::actingAs($this->ownerA);

        // Reject unsafe embed host and raw script/svg tags
        $this->postJson('/api/v1/admin/projects', [
            'project_category_id' => $category->id,
            'slug' => 'unsafe-blocks-test',
            'category_label' => ['en' => 'Web', 'ar' => 'ويب'],
            'title' => ['en' => 'Unsafe Test', 'ar' => 'اختبار'],
            'description' => ['en' => 'Desc', 'ar' => 'وصف'],
            'tags' => ['en' => ['Web'], 'ar' => ['ويب']],
            'blocks' => [
                [
                    'id' => 'b-1',
                    'type' => 'video_embed',
                    'order' => 0,
                    'embedUrl' => 'http://evil.example.com/embed',
                    'content' => ['en' => ['heading' => '<script>alert(1)</script>']],
                ],
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['blocks.0.embedUrl', 'blocks.0.content.en.heading']);

        // Create valid project with safe Figma embed & ordered blocks
        $createRes = $this->postJson('/api/v1/admin/projects', [
            'project_category_id' => $category->id,
            'slug' => 'behance-showcase',
            'template_type' => 'case_study',
            'category_label' => ['en' => 'Design', 'ar' => 'تصميم'],
            'title' => ['en' => 'Behance Showcase', 'ar' => 'عرض أعمال'],
            'description' => ['en' => 'Modular case study', 'ar' => 'دراسة حالة'],
            'tags' => ['en' => ['Figma'], 'ar' => ['Figma']],
            'is_published' => true,
            'blocks' => [
                ['id' => 'b-2', 'type' => 'prototype_embed', 'order' => 2, 'embedUrl' => 'https://www.figma.com/embed?embed_host=share'],
                ['id' => 'b-1', 'type' => 'heading_text', 'order' => 1, 'content' => ['en' => ['heading' => 'Overview', 'body' => 'Clean copy'], 'ar' => ['heading' => 'نظرة عامة', 'body' => 'نص نظيف']]],
            ],
        ])->assertCreated();

        $projectId = $createRes->json('data.id');

        // Upload 2 gallery images and reorder them
        $uploadRes = $this->post("/api/v1/admin/projects/{$projectId}/gallery", [
            'files' => [
                UploadedFile::fake()->image('one.png', 800, 600),
                UploadedFile::fake()->image('two.png', 800, 600),
            ],
        ], ['Accept' => 'application/json'])->assertCreated();

        $galleryIds = collect($uploadRes->json('data.gallery'))->pluck('id')->all();
        $reversed = array_reverse($galleryIds);

        $reorderRes = $this->patchJson("/api/v1/admin/projects/{$projectId}/media/reorder", [
            'ids' => $reversed,
        ])->assertOk();

        $this->assertSame($reversed, collect($reorderRes->json('data.gallery'))->pluck('id')->all());

        // Public detail returns sorted blocks
        $this->withHeader('X-Tenant', $this->tenantA->slug)
            ->getJson('/api/v1/projects/behance-showcase?lang=ar')
            ->assertOk()
            ->assertJsonPath('data.blocks.0.id', 'b-1')
            ->assertJsonPath('data.blocks.0.content.heading', 'نظرة عامة')
            ->assertJsonPath('data.blocks.1.id', 'b-2');

        // Tenant B cannot reorder Tenant A's gallery media
        Sanctum::actingAs($this->ownerB);
        $this->patchJson("/api/v1/admin/projects/{$projectId}/media/reorder", [
            'ids' => $galleryIds,
        ])->assertNotFound();
    }
}
