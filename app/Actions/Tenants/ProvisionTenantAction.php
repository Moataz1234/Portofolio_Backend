<?php

namespace App\Actions\Tenants;

use App\Enums\TenantStatus;
use App\Enums\UserRole;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class ProvisionTenantAction
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    /**
     * @param  array<string, mixed>  $tenantData
     * @param  array<string, mixed>|null  $ownerData
     */
    public function __invoke(array $tenantData, ?array $ownerData = null): Tenant
    {
        $previousTenant = $this->tenantContext->get();

        try {
            return DB::transaction(function () use ($tenantData, $ownerData): Tenant {
                $tenant = Tenant::create([
                    'name' => $tenantData['name'],
                    'slug' => Str::slug($tenantData['slug'] ?? $tenantData['name']),
                    'custom_domain' => $tenantData['custom_domain'] ?? null,
                    'status' => $tenantData['status'] ?? TenantStatus::ACTIVE,
                    'plan' => $tenantData['plan'] ?? 'free',
                    'settings' => $tenantData['settings'] ?? null,
                ]);

                if (! $tenant->exists || ! $tenant->getKey()) {
                    throw new RuntimeException('Failed to persist tenant record before provisioning child records.');
                }

                $this->tenantContext->set($tenant);

                $tenant->siteSetting()->withoutGlobalScopes()->create([
                    'brand_name' => ['en' => $tenant->name, 'ar' => $tenant->name],
                    'brand_short_name' => ['en' => $tenant->name, 'ar' => $tenant->name],
                    'brand_initials' => strtoupper(substr($tenant->name, 0, 1)),
                    'availability_label' => ['en' => 'Available for freelance', 'ar' => 'متاح للعمل الحر'],
                    'is_available' => true,
                    'footer_cta_label' => ['en' => 'Hire Me', 'ar' => 'وظّفني الآن'],
                    'footer_cta_href' => '/contact',
                    'copyright' => [
                        'en' => "© ".date('Y')." {$tenant->name}. All rights reserved.",
                        'ar' => "© ".date('Y')." {$tenant->name}. جميع الحقوق محفوظة.",
                    ],
                ]);

                $tenant->heroSection()->withoutGlobalScopes()->create([
                    'typewriter_prefix' => ['en' => "Hi, I'm", 'ar' => 'مرحبًا، أنا'],
                    'typewriter_words' => ['en' => [$tenant->name], 'ar' => [$tenant->name]],
                    'primary_cta_label' => ['en' => 'EXPLORE MY WORK', 'ar' => 'استكشف أعمالي'],
                    'primary_cta_href' => '#portfolio',
                    'secondary_cta_label' => ['en' => "LET'S CONNECT", 'ar' => 'تواصل معي'],
                    'secondary_cta_href' => '#contact',
                    'intro_top_prefix' => ['en' => 'Meet', 'ar' => 'اكتشف'],
                    'intro_top_highlight' => ['en' => 'The', 'ar' => 'العقل'],
                    'intro_main_word' => ['en' => 'Creative', 'ar' => 'الإبداعي'],
                    'intro_bottom_accent' => ['en' => 'Mind', 'ar' => 'هنا'],
                    'intro_vertical_list' => [],
                ]);

                $defaultStats = [
                    ['slot_key' => 'projects', 'value' => 0, 'suffix' => '+', 'accent_value' => true, 'title' => ['en' => 'Projects Shipped', 'ar' => 'مشروع مُنجز'], 'sort_order' => 1],
                    ['slot_key' => 'users', 'value' => 0, 'suffix' => 'K+', 'accent_value' => false, 'title' => ['en' => 'Live Product Users', 'ar' => 'مستخدم نشط'], 'sort_order' => 2],
                    ['slot_key' => 'years', 'value' => 1, 'suffix' => '+', 'pad_zero' => true, 'title' => ['en' => 'Years of Craft', 'ar' => 'سنوات الخبرة'], 'sort_order' => 3],
                    ['slot_key' => 'satisfaction', 'value' => 100, 'suffix' => '%', 'title' => ['en' => 'Client Satisfaction', 'ar' => 'رضا العملاء'], 'cta_href' => '/contact', 'sort_order' => 4],
                ];

                foreach ($defaultStats as $stat) {
                    $tenant->statItems()->withoutGlobalScopes()->create($stat);
                }

                if ($ownerData) {
                    $tenant->users()->create([
                        'name' => $ownerData['name'] ?? $tenant->name,
                        'email' => $ownerData['email'],
                        'password' => $ownerData['password'],
                        'role' => UserRole::OWNER,
                        'is_active' => true,
                    ]);
                }

                return $tenant->fresh();
            });
        } finally {
            $this->tenantContext->set($previousTenant);
        }
    }
}
