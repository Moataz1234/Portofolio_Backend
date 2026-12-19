<?php

namespace Tests\Feature;

use App\Actions\Tenants\ProvisionTenantAction;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ServiceFormBuilderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_can_configure_bilingual_service_form_and_public_can_fetch_it(): void
    {
        $owner = User::where('email', 'mohanad@portfolio-saas.test')->firstOrFail();
        $tenant = Tenant::where('slug', 'mohanad')->firstOrFail();

        app(TenantContext::class)->set($tenant);
        $service = Service::where('slug', 'frontend-development')->firstOrFail();
        app(TenantContext::class)->forget();

        Sanctum::actingAs($owner);

        // Reject disallowed file/image field types
        $this->putJson("/api/v1/admin/services/{$service->id}/form", [
            'title' => ['en' => 'Start Project', 'ar' => 'ابدأ مشروعك'],
            'steps' => [[
                'id' => 's1',
                'order' => 1,
                'title' => ['en' => 'Step 1', 'ar' => 'الخطوة 1'],
                'fields' => [[
                    'id' => 'f1',
                    'key' => 'photo',
                    'type' => 'file',
                    'label' => ['en' => 'Photo', 'ar' => 'صورة'],
                ]],
            ]],
        ])->assertUnprocessable();

        // Save valid multi-step form with theme & audio_rules
        $this->putJson("/api/v1/admin/services/{$service->id}/form", [
            'title' => ['en' => 'Frontend Brief', 'ar' => 'تفاصيل مشروع الواجهة'],
            'subtitle' => ['en' => 'Quick scope', 'ar' => 'نطاق سريع'],
            'theme' => ['primaryColor' => '#b6f04a', 'surfaceColor' => '#11130e'],
            'audio_rules' => ['allow_voice_note' => true, 'max_audio_seconds' => 90, 'max_file_mb' => 5],
            'steps' => [[
                'id' => 'step-1',
                'order' => 1,
                'title' => ['en' => 'Scope', 'ar' => 'النطاق'],
                'fields' => [[
                    'id' => 'field-1',
                    'key' => 'project_goal',
                    'type' => 'textarea',
                    'required' => true,
                    'label' => ['en' => 'Project Goal', 'ar' => 'هدف المشروع'],
                ]],
            ]],
        ])->assertOk()
            ->assertJsonPath('data.audio_rules.max_audio_seconds', 90);

        // Public fetch localized in Arabic
        $this->withHeader('X-Tenant', 'mohanad')
            ->getJson('/api/v1/services/frontend-development/form?lang=ar')
            ->assertOk()
            ->assertJsonPath('data.title', 'تفاصيل مشروع الواجهة')
            ->assertJsonPath('data.steps.0.title', 'النطاق')
            ->assertJsonPath('data.audioRules.allowVoiceNote', true);
    }

    public function test_submissions_allow_audio_only_stream_privately_and_enforce_tenant_isolation(): void
    {
        $ownerA = User::where('email', 'mohanad@portfolio-saas.test')->firstOrFail();
        $tenantA = Tenant::where('slug', 'mohanad')->firstOrFail();

        app(TenantContext::class)->set($tenantA);
        $service = Service::where('slug', 'frontend-development')->firstOrFail();
        app(TenantContext::class)->forget();

        Sanctum::actingAs($ownerA);
        $this->putJson("/api/v1/admin/services/{$service->id}/form", [
            'title' => ['en' => 'Brief', 'ar' => 'ملخص'],
            'audio_rules' => ['allow_voice_note' => true, 'max_audio_seconds' => 60, 'max_file_mb' => 5],
            'steps' => [[
                'id' => 's1',
                'order' => 1,
                'title' => ['en' => 'Details', 'ar' => 'تفاصيل'],
                'fields' => [[
                    'id' => 'f1',
                    'key' => 'summary',
                    'type' => 'text',
                    'label' => ['en' => 'Summary', 'ar' => 'ملخص'],
                ]],
            ]],
        ])->assertOk();

        // 1. Reject image upload
        $fakeImage = UploadedFile::fake()->image('photo.png');
        $this->withHeader('X-Tenant', 'mohanad')
            ->post('/api/v1/services/frontend-development/submissions', [
                'name' => 'Client',
                'answers' => json_encode(['summary' => 'Build app']),
                'voice_note' => $fakeImage,
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['voice_note']);

        // 2. Reject video upload
        $fakeVideo = UploadedFile::fake()->create('clip.mp4', 100, 'video/mp4');
        $this->withHeader('X-Tenant', 'mohanad')
            ->post('/api/v1/services/frontend-development/submissions', [
                'name' => 'Client',
                'answers' => json_encode(['summary' => 'Build app']),
                'voice_note' => $fakeVideo,
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['voice_note']);

        // 3. Reject over-duration voice note (> 60s)
        $validAudio = UploadedFile::fake()->create('brief.webm', 50, 'audio/webm');
        $this->withHeader('X-Tenant', 'mohanad')
            ->post('/api/v1/services/frontend-development/submissions', [
                'name' => 'Client',
                'answers' => json_encode(['summary' => 'Build app']),
                'voice_note' => $validAudio,
                'voice_duration_sec' => 120,
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['voice_duration_sec']);

        // 4. Accept valid audio voice note (real minimal WAV header)
        $wavHeader = "RIFF\x24\x00\x00\x00WAVEfmt \x10\x00\x00\x00\x01\x00\x01\x00\x44\xAC\x00\x00\x88\x58\x01\x00\x02\x00\x10\x00data\x00\x00\x00\x00";
        $submitRes = $this->withHeader('X-Tenant', 'mohanad')
            ->post('/api/v1/services/frontend-development/submissions', [
                'name' => 'Omar Khaled',
                'email' => 'omar@client.com',
                'answers' => json_encode(['summary' => 'Need Next.js storefront']),
                'voice_note' => UploadedFile::fake()->createWithContent('brief.wav', $wavHeader),
                'voice_duration_sec' => 35,
            ], ['Accept' => 'application/json']);

        $submitRes->assertCreated()
            ->assertJsonPath('data.hasVoiceNote', true);

        $submissionId = $submitRes->json('data.id');

        // 5. Tenant A owner can stream private voice note with security headers
        Sanctum::actingAs($ownerA);
        $this->get("/api/v1/admin/submissions/{$submissionId}/voice")
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // 6. Tenant B owner cannot view or stream Tenant A's submission
        app(ProvisionTenantAction::class)(
            ['name' => 'Tenant B', 'slug' => 'tenant-b-forms'],
            ['name' => 'Owner B', 'email' => 'owner-b-forms@portfolio-saas.test', 'password' => 'password']
        );
        $ownerB = User::where('email', 'owner-b-forms@portfolio-saas.test')->firstOrFail();
        Sanctum::actingAs($ownerB);

        $this->getJson("/api/v1/admin/submissions/{$submissionId}")->assertNotFound();
        $this->get("/api/v1/admin/submissions/{$submissionId}/voice")->assertNotFound();
    }
}
