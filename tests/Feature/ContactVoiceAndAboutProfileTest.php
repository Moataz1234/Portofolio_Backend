<?php

namespace Tests\Feature;

use App\Actions\Tenants\ProvisionTenantAction;
use App\Enums\TenantStatus;
use App\Models\ContactMessage;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DemoTenantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ContactVoiceAndAboutProfileTest extends TestCase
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
                'name' => 'Tenant B Studio',
                'slug' => 'tenant-b',
                'status' => TenantStatus::ACTIVE,
                'plan' => 'pro',
            ],
            [
                'name' => 'Owner B',
                'email' => 'owner-b@portfolio-saas.test',
                'password' => 'password',
            ]
        );
        $this->ownerB = User::where('tenant_id', $this->tenantB->id)->firstOrFail();
    }

    public function test_public_contact_accepts_voice_note_company_and_nda_and_streams_privately_to_tenant_owner(): void
    {
        Storage::fake('local');

        $audio = UploadedFile::fake()->create('brief.webm', 120, 'audio/webm');

        $response = $this->withHeaders(['X-Tenant' => $this->tenantA->slug])
            ->post('/api/v1/contact', [
                'fullName' => 'Jane Doe',
                'email' => 'jane@duaya.io',
                'company' => 'Duaya Health',
                'projectType' => 'Digital Health SaaS',
                'budget' => '$10K - $25K',
                'includeNda' => '1',
                'messageMode' => 'voice',
                'voiceNote' => $audio,
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.messageMode', 'voice')
            ->assertJsonPath('data.includeNda', true)
            ->assertJsonPath('data.hasVoiceNote', true);

        $messageId = $response->json('data.id');
        $message = ContactMessage::withoutGlobalScopes()->findOrFail($messageId);
        $this->assertSame('Duaya Health', $message->company);
        $this->assertTrue($message->include_nda);
        $this->assertNotNull($message->voice_path);
        Storage::disk('local')->assertExists($message->voice_path);

        // Tenant A owner can see and stream the voice note with private headers
        Sanctum::actingAs($this->ownerA);
        $this->getJson('/api/v1/admin/messages')
            ->assertOk()
            ->assertJsonPath('data.0.company', 'Duaya Health')
            ->assertJsonPath('data.0.include_nda', true)
            ->assertJsonPath('data.0.has_voice_note', true);

        $streamRes = $this->get("/api/v1/admin/messages/{$messageId}/voice");
        $streamRes->assertOk();
        $streamRes->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', (string) $streamRes->headers->get('Cache-Control'));

        // Tenant B owner cannot access Tenant A's voice note
        Sanctum::actingAs($this->ownerB);
        $this->get("/api/v1/admin/messages/{$messageId}/voice")->assertNotFound();
    }

    public function test_public_contact_rejects_non_audio_file_for_voice_note(): void
    {
        $fakeSvg = UploadedFile::fake()->create('xss.svg', 10, 'image/svg+xml');

        $this->withHeaders(['X-Tenant' => $this->tenantA->slug])
            ->postJson('/api/v1/contact', [
                'name' => 'Mallory',
                'email' => 'mallory@example.com',
                'voiceNote' => $fakeSvg,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['voiceNote']);
    }

    public function test_public_about_returns_backwards_compatible_and_expanded_bilingual_profile_and_flushes_cache_on_admin_update(): void
    {
        // Initial public EN response
        $this->withHeaders(['X-Tenant' => $this->tenantA->slug])
            ->getJson('/api/v1/about?lang=en')
            ->assertOk()
            ->assertJsonStructure([
                'eyebrow',
                'availability',
                'downloadCvLabel',
                'portrait' => ['src', 'alt'],
                'cv' => ['href', 'download'],
                'chapters',
                'badge',
                'heading',
                'bio',
                'primaryCta' => ['label', 'href'],
                'secondaryCta' => ['label', 'href'],
                'trustStrip' => ['label', 'note', 'clients'],
                'stats',
                'experienceTitle',
                'experience',
                'skillsTitle',
                'skills',
            ])
            ->assertJsonPath('badge', 'Software Engineer & Architect');

        // Public AR response
        $this->withHeaders(['X-Tenant' => $this->tenantA->slug])
            ->getJson('/api/v1/about?lang=ar')
            ->assertOk()
            ->assertJsonPath('badge', 'مهندس برمجيات ومطور أنظمة');

        // Admin updates About profile -> public cache auto-flushes
        Sanctum::actingAs($this->ownerA);
        $this->putJson('/api/v1/admin/about', [
            'badge' => ['en' => 'Principal Systems Architect', 'ar' => 'مهندس أنظمة رئيسي'],
            'heading' => ['en' => 'Updated Heading', 'ar' => 'عنوان محدث'],
            'bio' => ['en' => 'Updated bio text.', 'ar' => 'نبذة محدثة.'],
        ])->assertOk()
            ->assertJsonPath('data.badge.en', 'Principal Systems Architect');

        $this->withHeaders(['X-Tenant' => $this->tenantA->slug])
            ->getJson('/api/v1/about?lang=en')
            ->assertOk()
            ->assertJsonPath('badge', 'Principal Systems Architect')
            ->assertJsonPath('heading', 'Updated Heading');

        // Tenant B remains isolated
        $this->withHeaders(['X-Tenant' => $this->tenantB->slug])
            ->getJson('/api/v1/about?lang=en')
            ->assertOk()
            ->assertJsonMissing(['badge' => 'Principal Systems Architect']);
    }
}
