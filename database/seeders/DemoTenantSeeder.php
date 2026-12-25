<?php

namespace Database\Seeders;

use App\Actions\Tenants\ProvisionTenantAction;
use App\Enums\NavigationLocation;
use App\Enums\NewsVisualType;
use App\Enums\ServiceIcon;
use App\Enums\SocialPlatform;
use App\Enums\TenantStatus;
use App\Models\AboutChapter;
use App\Models\AboutProfile;
use App\Models\HeroSection;
use App\Models\NavigationItem;
use App\Models\NewsCategory;
use App\Models\NewsPost;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Review;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\SocialLink;
use App\Models\StatItem;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoTenantSeeder extends Seeder
{
    public function run(ProvisionTenantAction $provision, TenantContext $tenantContext): void
    {
        $previousTenant = $tenantContext->get();

        $tenant = Tenant::withTrashed()->where('slug', 'mohanad')->first();

        if ($tenant && $tenant->trashed()) {
            $tenant->restore();
        }

        if (! $tenant) {
            $tenant = $provision(
                [
                    'name' => 'Mohanad Darwish',
                    'slug' => 'mohanad',
                    'status' => TenantStatus::ACTIVE,
                    'plan' => 'pro',
                ],
                [
                    'name' => 'Mohanad Darwish',
                    'email' => 'mohanad@portfolio-saas.test',
                    'password' => 'password',
                ]
            );
        }

        $tenantContext->set($tenant);

        try {
            $this->seedSiteSetting($tenant);
            $this->seedHeroSection($tenant);
            $this->seedNavigationItems($tenant);
            $this->seedSocialLinks($tenant);
            $this->seedStats($tenant);
            $this->seedProjects($tenant);
            $this->seedServices($tenant);
            $this->seedNews($tenant);
            $this->seedReviews($tenant);
            $this->seedAboutChapters($tenant);
            $this->seedAboutProfile($tenant);

            $tenantContext->flushPublicCache($tenant->id);
        } finally {
            $tenantContext->set($previousTenant);
        }
    }

    private function seedSiteSetting(Tenant $tenant): void
    {
        SiteSetting::updateOrCreate(
            ['tenant_id' => $tenant->id],
            [
                'brand_name' => ['en' => 'Mohanad Darwish', 'ar' => 'مهند درويش'],
                'brand_short_name' => ['en' => 'Mohanad', 'ar' => 'مهند'],
                'brand_initials' => 'M',
                'brand_tagline' => ['en' => 'Graphic Designer', 'ar' => 'مصمم ويب وتجربة مستخدم'],
                'footer_description' => [
                    'en' => 'Full Stack Developer building modern websites, dashboards, and scalable digital experiences.',
                    'ar' => 'مطور ومصمم واجهات متكاملة لبناء المواقع الحديثة ولوحات التحكم والتجارب الرقمية القابلة للتوسع.',
                ],
                'availability_label' => ['en' => 'Available for freelance', 'ar' => 'متاح للعمل الحر'],
                'is_available' => true,
                'email' => 'hello@example.com',
                'phone' => '+20 100 000 0000',
                'location' => ['en' => 'Egypt', 'ar' => 'مصر'],
                'footer_cta_label' => ['en' => 'Hire Me', 'ar' => 'وظّفني الآن'],
                'footer_cta_href' => '/contact',
                'copyright' => [
                    'en' => '© 2026 Mohanad. All rights reserved.',
                    'ar' => '© 2026 مهند. جميع الحقوق محفوظة.',
                ],
                'section_meta' => [
                    'stats' => [
                        'en' => ['eyebrow' => 'IMPACT & METRICS', 'heading' => 'Measurable results,', 'headingAccent' => 'built to scale'],
                        'ar' => ['eyebrow' => 'الأثر والأرقام', 'heading' => 'نتائج ملموسة،', 'headingAccent' => 'مبنية للتوسع'],
                    ],
                    'portfolio' => [
                        'en' => [
                            'eyebrow' => 'SELECTED WORK',
                            'heading' => 'Featured',
                            'headingAccent' => 'projects',
                            'allProjectsLabel' => 'ALL PROJECTS',
                            'allProjectsHref' => '/projects',
                            'archiveBanner' => [
                                'title' => 'Explore the complete archive with filters',
                                'subtitle' => 'Browse all 20 projects across web platforms, dashboards, mobile apps, and design systems.',
                                'ctaLabel' => 'BROWSE FULL PORTFOLIO',
                                'href' => '/projects',
                            ],
                        ],
                        'ar' => [
                            'eyebrow' => 'أعمال مختارة',
                            'heading' => 'أبرز',
                            'headingAccent' => 'المشاريع',
                            'allProjectsLabel' => 'جميع المشاريع',
                            'allProjectsHref' => '/projects',
                            'archiveBanner' => [
                                'title' => 'استكشف الأرشيف الكامل مع فلاتر التخصص',
                                'subtitle' => 'تصفّح جميع المشاريع الـ 20 عبر منصات الويب، لوحات التحكم، تطبيقات الموبايل، وأنظمة التصميم.',
                                'ctaLabel' => 'تصفّح معرض الأعمال',
                                'href' => '/projects',
                            ],
                        ],
                    ],
                    'services' => [
                        'en' => [
                            'eyebrow' => 'HOW I CAN HELP',
                            'heading' => "Let's bring your",
                            'headingAccent' => 'next idea to life',
                            'subtitle' => "Whether you're starting from a rough sketch or scaling a live product, I blend thoughtful design and clean code to make the journey smooth and stress-free.",
                            'ctaLabel' => "Let's talk about this",
                            'ctaHref' => '/contact',
                            'bottomBanner' => [
                                'title' => 'Not sure which one fits your project?',
                                'subtitle' => "No worries—tell me what you're building and we'll map out the best starting point together.",
                                'ctaLabel' => 'Say Hi & Chat',
                                'href' => '#contact',
                            ],
                        ],
                        'ar' => [
                            'eyebrow' => 'كيف يمكنني مساعدتك؟',
                            'heading' => 'لنحوّل فكرتك إلى',
                            'headingAccent' => 'تجربة لا تُنسى',
                            'subtitle' => 'سواء كنت تبدأ من فكرة أولية أو تطوّر منتجاً قائماً، أجمع بين التصميم المدروس والكود النظيف لتكون رحلة مشروعك سلسة وممتعة.',
                            'ctaLabel' => 'لنبدأ الحديث عن مشروعك',
                            'ctaHref' => '/contact',
                            'bottomBanner' => [
                                'title' => 'غير متأكد أي خدمة تناسب مشروعك؟',
                                'subtitle' => 'لا تقلق—شاركني فكرتك وسنختار معاً أنسب نقطة بداية وخطة عمل واضحة.',
                                'ctaLabel' => 'لنتحدث معاً',
                                'href' => '#contact',
                            ],
                        ],
                    ],
                    'news' => [
                        'en' => [
                            'eyebrow' => "WHAT'S COOKING — LATEST PULSE",
                            'heading' => 'Latest News &',
                            'headingAccent' => 'Creative Drops',
                            'subtitle' => 'Fresh insights, recent launches, code experiments, and design system drops straight from the workshop.',
                            'readMoreLabel' => 'READ STORY',
                            'dragHint' => 'Drag or click to browse the stack',
                            'itemsSuffix' => 'items',
                            'externalLinkLabel' => 'View Project / Source',
                            'keyTakeawaysLabel' => 'Highlights',
                            'emptyLabel' => 'No items in this category yet.',
                        ],
                        'ar' => [
                            'eyebrow' => 'أحدث الإضافات — نبض الورشة',
                            'heading' => 'أحدث الأخبار و',
                            'headingAccent' => 'الإطلاقات الإبداعية',
                            'subtitle' => 'رؤى عملية، إطلاقات جديدة، تجارب كود، وإضافات في أنظمة التصميم مباشرة من كواليس العمل.',
                            'readMoreLabel' => 'اقرأ القصة',
                            'dragHint' => 'اسحب أو انقر لتصفح البطاقات',
                            'itemsSuffix' => 'عناصر',
                            'externalLinkLabel' => 'استكشف المزيد',
                            'keyTakeawaysLabel' => 'أبرز النقاط',
                            'emptyLabel' => 'لا توجد عناصر في هذا القسم حالياً.',
                        ],
                    ],
                    'about' => [
                        'en' => ['eyebrow' => 'ABOUT ME', 'downloadCvLabel' => 'DOWNLOAD CV', 'portraitAlt' => 'Portrait', 'portraitFallback' => '/images/about/about-portrait.png', 'cvFallback' => '/cv.pdf'],
                        'ar' => ['eyebrow' => 'نبذة عني', 'downloadCvLabel' => 'تحميل السيرة الذاتية', 'portraitAlt' => 'صورة شخصية', 'portraitFallback' => '/images/about/about-portrait.png', 'cvFallback' => '/cv.pdf'],
                    ],
                    'footer' => [
                        'en' => [
                            'logoFallback' => '/images/logo-signature.png',
                            'quickLinksTitle' => 'Quick Links',
                            'contactTitle' => 'Contact',
                            'copiedLabel' => 'Copied!',
                            'quickLinks' => [
                                ['label' => 'Home', 'href' => '/'],
                                ['label' => 'Projects', 'href' => '/projects'],
                                ['label' => 'Services', 'href' => '/#services'],
                                ['label' => 'About', 'href' => '/about'],
                                ['label' => 'Contact', 'href' => '/contact'],
                            ],
                        ],
                        'ar' => [
                            'logoFallback' => '/images/logo-signature.png',
                            'quickLinksTitle' => 'روابط سريعة',
                            'contactTitle' => 'تواصل معي',
                            'copiedLabel' => 'تم النسخ!',
                            'quickLinks' => [
                                ['label' => 'الرئيسية', 'href' => '/'],
                                ['label' => 'المشاريع', 'href' => '/projects'],
                                ['label' => 'الخدمات', 'href' => '/#services'],
                                ['label' => 'نبذة عني', 'href' => '/about'],
                                ['label' => 'تواصل معي', 'href' => '/contact'],
                            ],
                        ],
                    ],
                ],
            ]
        );
    }

    private function seedHeroSection(Tenant $tenant): void
    {
        HeroSection::updateOrCreate(
            ['tenant_id' => $tenant->id],
            [
                'typewriter_prefix' => ['en' => "Hi, I'm", 'ar' => 'مرحبًا، أنا'],
                'typewriter_words' => [
                    'en' => ['Mohanad', 'a Full Stack Developer', 'a Next.js Developer', 'a UI/UX Designer'],
                    'ar' => ['مهند', 'مطور Full Stack', 'مطور Next.js', 'مصمم واجهات حديثة'],
                ],
                'primary_cta_label' => ['en' => 'EXPLORE MY WORK', 'ar' => 'استكشف أعمالي'],
                'primary_cta_href' => '#portfolio',
                'secondary_cta_label' => ['en' => "LET'S CONNECT", 'ar' => 'تواصل معي'],
                'secondary_cta_href' => '#contact',
                'intro_top_prefix' => ['en' => 'Meet', 'ar' => 'اكتشف'],
                'intro_top_highlight' => ['en' => 'The', 'ar' => 'العقل'],
                'intro_main_word' => ['en' => 'Creative', 'ar' => 'الإبداعي'],
                'intro_bottom_accent' => ['en' => 'Mind', 'ar' => 'هنا'],
                'intro_vertical_list' => [
                    ['level' => 'faint', 'label' => ['en' => 'BRANDING', 'ar' => 'الهوية البصرية']],
                    ['level' => 'muted', 'label' => ['en' => 'UI / UX DESIGN', 'ar' => 'تصميم UI / UX']],
                    ['level' => 'active', 'label' => ['en' => 'FRONTEND DEV', 'ar' => 'تطوير الواجهات']],
                    ['level' => 'muted', 'label' => ['en' => 'GRAPHIC DESIGN', 'ar' => 'التصميم الجرافيكي']],
                    ['level' => 'faint', 'label' => ['en' => 'CREATIVE MOTION', 'ar' => 'الحركة التفاعلية']],
                ],
            ]
        );
    }

    private function seedNavigationItems(Tenant $tenant): void
    {
        $items = [
            // Header Tabs
            ['location' => NavigationLocation::HEADER, 'href' => '/', 'label' => ['en' => 'Home', 'ar' => 'الرئيسية'], 'group_key' => null, 'sort_order' => 1],
            ['location' => NavigationLocation::HEADER, 'href' => '/projects', 'label' => ['en' => 'Projects', 'ar' => 'المشاريع'], 'group_key' => null, 'sort_order' => 2],
            ['location' => NavigationLocation::HEADER, 'href' => '/services', 'label' => ['en' => 'Services', 'ar' => 'الخدمات'], 'group_key' => null, 'sort_order' => 3],
            ['location' => NavigationLocation::HEADER, 'href' => '/about', 'label' => ['en' => 'About', 'ar' => 'عني'], 'group_key' => null, 'sort_order' => 4],
            ['location' => NavigationLocation::HEADER, 'href' => '/contact', 'label' => ['en' => 'Contact', 'ar' => 'تواصل معي'], 'group_key' => null, 'sort_order' => 5],
            // Footer Tabs (quick_links group)
            ['location' => NavigationLocation::FOOTER, 'href' => '/', 'label' => ['en' => 'Home', 'ar' => 'الرئيسية'], 'group_key' => 'quick_links', 'sort_order' => 1],
            ['location' => NavigationLocation::FOOTER, 'href' => '/projects', 'label' => ['en' => 'Projects', 'ar' => 'المشاريع'], 'group_key' => 'quick_links', 'sort_order' => 2],
            ['location' => NavigationLocation::FOOTER, 'href' => '/#services', 'label' => ['en' => 'Services', 'ar' => 'الخدمات'], 'group_key' => 'quick_links', 'sort_order' => 3],
            ['location' => NavigationLocation::FOOTER, 'href' => '/about', 'label' => ['en' => 'About', 'ar' => 'نبذة عني'], 'group_key' => 'quick_links', 'sort_order' => 4],
            ['location' => NavigationLocation::FOOTER, 'href' => '/contact', 'label' => ['en' => 'Contact', 'ar' => 'تواصل معي'], 'group_key' => 'quick_links', 'sort_order' => 5],
        ];

        foreach ($items as $item) {
            NavigationItem::updateOrCreate(
                [
                    'tenant_id' => $tenant->id,
                    'location' => $item['location']->value,
                    'href' => $item['href'],
                ],
                [
                    'label' => $item['label'],
                    'is_external' => false,
                    'is_enabled' => true,
                    'group_key' => $item['group_key'],
                    'sort_order' => $item['sort_order'],
                ]
            );
        }
    }

    private function seedSocialLinks(Tenant $tenant): void
    {
        $links = [
            ['platform' => SocialPlatform::GITHUB, 'url' => 'https://github.com/your-username', 'label' => ['en' => 'Code / GitHub', 'ar' => 'البرمجة / جيت هب'], 'show_in_hero' => true, 'show_in_footer' => true, 'sort_order' => 1],
            ['platform' => SocialPlatform::LINKEDIN, 'url' => 'https://linkedin.com/in/your-username', 'label' => ['en' => 'Portfolio / LinkedIn', 'ar' => 'الأعمال / لينكدإن'], 'show_in_hero' => true, 'show_in_footer' => true, 'sort_order' => 2],
            ['platform' => SocialPlatform::FACEBOOK, 'url' => 'https://facebook.com/your-username', 'label' => ['en' => 'Facebook', 'ar' => 'فيسبوك'], 'show_in_hero' => true, 'show_in_footer' => false, 'sort_order' => 3],
            ['platform' => SocialPlatform::INSTAGRAM, 'url' => 'https://instagram.com/your-username', 'label' => ['en' => 'Photography / Instagram', 'ar' => 'التصوير / إنستغرام'], 'show_in_hero' => true, 'show_in_footer' => true, 'sort_order' => 4],
            ['platform' => SocialPlatform::WHATSAPP, 'url' => 'https://wa.me/201000000000', 'label' => ['en' => 'WhatsApp', 'ar' => 'واتساب'], 'show_in_hero' => true, 'show_in_footer' => false, 'sort_order' => 5],
            ['platform' => SocialPlatform::TIKTOK, 'url' => 'https://tiktok.com/@your-username', 'label' => ['en' => 'TikTok', 'ar' => 'تيك توك'], 'show_in_hero' => true, 'show_in_footer' => false, 'sort_order' => 6],
        ];

        foreach ($links as $link) {
            SocialLink::updateOrCreate(
                ['tenant_id' => $tenant->id, 'platform' => $link['platform']->value],
                $link
            );
        }
    }

    private function seedStats(Tenant $tenant): void
    {
        $stats = [
            [
                'slot_key' => 'projects',
                'value' => 30,
                'suffix' => '+',
                'pad_zero' => false,
                'accent_value' => true,
                'title' => ['en' => 'Projects Shipped', 'ar' => 'مشروع مُنجز'],
                'subtitle' => ['en' => 'Production web & mobile interfaces', 'ar' => 'واجهات ويب وتطبيقات موبايل حقيقية'],
                'tags' => ['en' => ['UI/UX Design', 'Next.js', 'Motion'], 'ar' => ['تصميم UI/UX', 'Next.js', 'الحركة']],
                'sort_order' => 1,
            ],
            [
                'slot_key' => 'users',
                'value' => 15,
                'suffix' => 'K+',
                'pad_zero' => false,
                'accent_value' => false,
                'title' => ['en' => 'Live Product Users', 'ar' => 'مستخدم نشط للمنتجات'],
                'sort_order' => 2,
            ],
            [
                'slot_key' => 'years',
                'value' => 4,
                'suffix' => '+',
                'pad_zero' => true,
                'accent_value' => false,
                'title' => ['en' => 'Years of Craft', 'ar' => 'سنوات من الحرفية'],
                'badge' => ['en' => 'EN / AR Bilingual', 'ar' => 'عربي / إنجليزي ثنائي اللغة'],
                'footnote' => ['en' => 'Design to Code • 2022 – Present', 'ar' => 'من التصميم إلى الكود • 2022 – الآن'],
                'sort_order' => 3,
            ],
            [
                'slot_key' => 'satisfaction',
                'value' => 99,
                'suffix' => '%',
                'pad_zero' => false,
                'accent_value' => false,
                'title' => ['en' => "Client Satisfaction &\nOn-Time Delivery", 'ar' => "رضا العملاء\nوالالتزام بالمواعيد"],
                'badge' => ['en' => 'Available for freelance', 'ar' => 'متاح للعمل الحر'],
                'cta_href' => '/contact',
                'cta_label' => ['en' => 'Start a project', 'ar' => 'ابدأ مشروعك'],
                'sort_order' => 4,
            ],
        ];

        foreach ($stats as $stat) {
            StatItem::updateOrCreate(
                ['tenant_id' => $tenant->id, 'slot_key' => $stat['slot_key']],
                $stat
            );
        }
    }

    private function seedProjects(Tenant $tenant): void
    {
        $categories = [
            'web' => ProjectCategory::updateOrCreate(['tenant_id' => $tenant->id, 'slug' => 'web'], ['label' => ['en' => 'Web Platforms', 'ar' => 'منصات ويب'], 'sort_order' => 1]),
            'dashboard' => ProjectCategory::updateOrCreate(['tenant_id' => $tenant->id, 'slug' => 'dashboard'], ['label' => ['en' => 'Dashboards', 'ar' => 'لوحات تحكم'], 'sort_order' => 2]),
            'mobile' => ProjectCategory::updateOrCreate(['tenant_id' => $tenant->id, 'slug' => 'mobile'], ['label' => ['en' => 'Mobile Apps', 'ar' => 'تطبيقات موبايل'], 'sort_order' => 3]),
            'design-system' => ProjectCategory::updateOrCreate(['tenant_id' => $tenant->id, 'slug' => 'design-system'], ['label' => ['en' => 'Systems & Brand', 'ar' => 'أنظمة وهوية'], 'sort_order' => 4]),
        ];

        $projects = [
            ['honda-automotive-website', 'web', true, '/images/portfolio/honda-automotive-website.png', ['en' => 'Web Experience', 'ar' => 'تجربة ويب'], ['en' => 'Honda Automotive Website', 'ar' => 'موقع هوندا للسيارات'], ['en' => 'Interactive vehicle showcase featuring trim comparisons, financing previews, and test-drive booking.', 'ar' => 'منصة تفاعلية لاستعراض الموديلات ومقارنة الفئات وحساب التمويل وحجز تجارب القيادة بسهولة.'], ['en' => ['Web UI', 'Interactive', 'Automotive'], 'ar' => ['واجهة ويب', 'تفاعلي', 'سيارات']]],
            ['school-management-system', 'dashboard', false, '/images/portfolio/school-management-system.png', ['en' => 'EdTech System', 'ar' => 'نظام تعليمي'], ['en' => 'School Management System', 'ar' => 'نظام إدارة المدارس'], ['en' => 'Unified academic portal managing student attendance, schedules, grading, and parent communication.', 'ar' => 'بوابة تعليمية متكاملة لإدارة الحضور والجداول والدرجات والتواصل المباشر مع أولياء الأمور.'], ['en' => ['Dashboard', 'EdTech', 'RBAC UI'], 'ar' => ['لوحة تحكم', 'تعليم', 'إدارة صلاحيات']]],
            ['creative-agency-landing-page', 'web', false, '/images/portfolio/creative-agency-landing-page.png', ['en' => 'Landing Page', 'ar' => 'صفحة هبوط'], ['en' => 'Creative Agency Landing Page', 'ar' => 'موقع وكالة إبداعية'], ['en' => 'Bold editorial studio site pairing kinetic typography, case study reels, and high-conversion inquiry flows.', 'ar' => 'واجهة جريئة لوكالة تصميم تجمع بين التايبوغرافي المتحرك وعرض الأعمال وتدفق طلب الخدمات.'], ['en' => ['Motion UI', 'Editorial', 'Next.js'], 'ar' => ['حركة وتفاعل', 'تحريري', 'Next.js']]],
            ['ecommerce-dashboard', 'dashboard', true, '/images/portfolio/ecommerce-dashboard.png', ['en' => 'Admin Dashboard', 'ar' => 'لوحة إدارة'], ['en' => 'E-Commerce Admin Dashboard', 'ar' => 'لوحة تحكم التجارة الإلكترونية'], ['en' => 'Real-time merchant console tracking revenue streams, inventory alerts, order fulfillment, and customer cohorts.', 'ar' => 'لوحة إدارة فورية لمتابعة المبيعات وتنبيهات المخزون وحالات الطلبات وتحليل سلوك العملاء.'], ['en' => ['SaaS UI', 'Data Viz', 'Commerce'], 'ar' => ['واجهة SaaS', 'تحليل بيانات', 'تجارة']]],
            ['social-media-platform', 'web', false, '/images/portfolio/social-media-platform.png', ['en' => 'Social Product', 'ar' => 'منصة اجتماعية'], ['en' => 'Social Media Platform', 'ar' => 'منصة تواصل اجتماعي'], ['en' => 'Creator-first social feed experience designed for rich media posts, threaded discussions, and live discovery.', 'ar' => 'تجربة تصفح ومشاركة محتوى مصممة لصنّاع المحتوى مع نقاشات مترابطة واستكشاف فوري.'], ['en' => ['Product UI', 'Feed UX', 'Responsive'], 'ar' => ['تصميم منتج', 'تجربة خلاصة', 'متجاوب']]],
            ['ui-design-system', 'design-system', true, '/images/portfolio/ui-design-system.png', ['en' => 'Design System', 'ar' => 'نظام تصميم'], ['en' => 'Scalable UI Design System', 'ar' => 'نظام تصميم واجهات متكامل'], ['en' => 'Token-driven Figma and React component architecture with dark/light modes and full RTL mirroring.', 'ar' => 'مكتبة مكونات مبنية على رموز تصميمية في Figma و React مع دعم الوضع الداكن وعكس RTL.'], ['en' => ['Design Tokens', 'Figma', 'RTL Ready'], 'ar' => ['Design Tokens', 'Figma', 'دعم RTL']]],
            ['restaurant-booking-website', 'web', false, '/images/portfolio/restaurant-booking-website.png', ['en' => 'Hospitality Web', 'ar' => 'ضيافة ومطاعم'], ['en' => 'Restaurant Booking Website', 'ar' => 'موقع حجز المطاعم'], ['en' => 'Fine-dining web experience with interactive table selection, curated seasonal menus, and instant reservations.', 'ar' => 'تجربة حجز راقية تتيح اختيار الطاولة واستعراض القوائم الموسمية وتأكيد الحجز في لحظات.'], ['en' => ['Booking Flow', 'Web UI', 'Hospitality'], 'ar' => ['تدفق حجز', 'واجهة ويب', 'ضيافة']]],
            ['real-estate-marketplace', 'web', true, '/images/portfolio/real-estate-marketplace.png', ['en' => 'Marketplace', 'ar' => 'سوق عقاري'], ['en' => 'Real Estate Marketplace', 'ar' => 'منصة السوق العقاري'], ['en' => 'Property discovery platform connecting owners and buyers through map search, filters, and direct offers.', 'ar' => 'منصة عقارية تربط المُلّاك بالمشترين عبر البحث بالخريطة والفلاتر المتقدمة وتقديم العروض.'], ['en' => ['Marketplace', 'Map Search', 'Product UI'], 'ar' => ['سوق إلكتروني', 'بحث خريطة', 'تصميم منتج']]],
            ['analytics-dashboard', 'dashboard', false, '/images/portfolio/analytics-dashboard.png', ['en' => 'Data Platform', 'ar' => 'منصة بيانات'], ['en' => 'Product Analytics Dashboard', 'ar' => 'لوحة تحليلات الأداء'], ['en' => 'Executive telemetry workspace turning funnel metrics, retention curves, and live events into clear actions.', 'ar' => 'مساحة تحليلية تحوّل مؤشرات التحويل ومعدلات الاحتفاظ والبيانات الحية إلى قرارات واضحة.'], ['en' => ['Analytics', 'Data Viz', 'Enterprise'], 'ar' => ['تحليلات', 'رسوم بيانية', 'مؤسسات']]],
            ['saas-marketing-website', 'web', false, '/images/portfolio/saas-marketing-website.png', ['en' => 'SaaS Website', 'ar' => 'موقع SaaS'], ['en' => 'SaaS Marketing Website', 'ar' => 'موقع تسويقي لمنتج SaaS'], ['en' => 'Conversion-engineered product site with interactive feature demos, modular pricing tables, and social proof.', 'ar' => 'موقع منتج مصمم لرفع التحويل مع عروض تفاعلية للمزايا وجداول تسعير مرنة وآراء العملاء.'], ['en' => ['SaaS', 'Conversion UX', 'Next.js'], 'ar' => ['SaaS', 'تحسين التحويل', 'Next.js']]],
            ['project-management-tool', 'dashboard', false, '/images/portfolio/project-management-tool.png', ['en' => 'Productivity App', 'ar' => 'إنتاجية وفرق'], ['en' => 'Project Management Tool', 'ar' => 'أداة إدارة المشاريع'], ['en' => 'Collaborative workspace combining Kanban boards, sprint timelines, workload balancing, and team activity.', 'ar' => 'مساحة عمل تعاونية تجمع لوحات كانبان والجداول الزمنية وتوزيع المهام ونشاط الفريق.'], ['en' => ['Kanban UI', 'Workflow', 'SaaS'], 'ar' => ['لوحات كانبان', 'سير عمل', 'SaaS']]],
            ['online-shopping-platform', 'web', false, '/images/portfolio/online-shopping-platform.png', ['en' => 'E-Commerce', 'ar' => 'تجارة إلكترونية'], ['en' => 'Online Shopping Platform', 'ar' => 'منصة التسوق الإلكتروني'], ['en' => 'Modern multi-category storefront focused on effortless product filtering, quick previews, and 3-step checkout.', 'ar' => 'متجر إلكتروني حديث يركز على الفلترة السلسة والمعاينة السريعة وإتمام الشراء في 3 خطوات.'], ['en' => ['Storefront', 'Checkout UX', 'Web App'], 'ar' => ['متجر ويب', 'تجربة الدفع', 'تطبيق ويب']]],
            ['cryptocurrency-tracker', 'dashboard', false, '/images/portfolio/cryptocurrency-tracker.png', ['en' => 'FinTech App', 'ar' => 'تكنولوجيا مالية'], ['en' => 'Cryptocurrency Portfolio Tracker', 'ar' => 'متتبع العملات الرقمية'], ['en' => 'Dark-mode market terminal monitoring live asset prices, portfolio allocation, watchlists, and price alerts.', 'ar' => 'منصة داكنة لمتابعة أسعار الأصول الفورية وتوزيع المحفظة وقوائم المراقبة وتنبيهات الأسعار.'], ['en' => ['FinTech', 'Dark UI', 'Live Charts'], 'ar' => ['FinTech', 'واجهة داكنة', 'رسوم فورية']]],
            ['travel-booking-portal', 'web', false, '/images/portfolio/travel-booking-portal.png', ['en' => 'Travel Portal', 'ar' => 'سفر وسياحة'], ['en' => 'Travel Booking Portal', 'ar' => 'بوابة حجز السفر والرحلات'], ['en' => 'All-in-one trip planner combining flights, hotel stays, curated packages, and transparent price breakdowns.', 'ar' => 'منصة تخطيط رحلات متكاملة تجمع الطيران والفنادق والباقات السياحية بتفاصيل أسعار شفافة.'], ['en' => ['Travel UX', 'Search Flow', 'Web UI'], 'ar' => ['تجربة سفر', 'تدفق بحث', 'واجهة ويب']]],
            ['healthcare-management-website', 'web', true, '/images/portfolio/healthcare-management-website.png', ['en' => 'HealthTech', 'ar' => 'رعاية صحية'], ['en' => 'Healthcare Management Platform', 'ar' => 'منصة إدارة الرعاية الصحية'], ['en' => 'Dual-sided clinic and patient platform streamlining doctor scheduling, digital records, and consultations.', 'ar' => 'منصة ثنائية للعيادات والمرضى لتسهيل حجز المواعيد والملفات الطبية الرقمية والاستشارات.'], ['en' => ['HealthTech', 'RTL System', 'Product UI'], 'ar' => ['HealthTech', 'نظام RTL', 'تصميم منتج']]],
            ['real-time-chat-app', 'mobile', false, '/images/portfolio/real-time-chat-app.png', ['en' => 'Communication', 'ar' => 'تواصل فوري'], ['en' => 'Real-Time Chat Application', 'ar' => 'تطبيق محادثات فورية'], ['en' => 'Fast messaging interface supporting team channels, voice notes, file sharing, and instant read states.', 'ar' => 'واجهة مراسلة سريعة تدعم قنوات الفرق والرسائل الصوتية ومشاركة الملفات وحالات القراءة.'], ['en' => ['Messaging UI', 'Real-Time', 'Mobile & Web'], 'ar' => ['واجهة شات', 'وقت حقيقي', 'ويب وموبايل']]],
            ['personal-finance-dashboard', 'dashboard', false, '/images/portfolio/personal-finance-dashboard.png', ['en' => 'FinTech Dashboard', 'ar' => 'إدارة مالية'], ['en' => 'Personal Finance Dashboard', 'ar' => 'لوحة المالية الشخصية'], ['en' => 'Smart budgeting hub visualizing monthly cash flow, savings goals, recurring subscriptions, and card limits.', 'ar' => 'مركز ذكي لإدارة الميزانية يعرض التدفقات الشهرية وأهداف الادخار والاشتراكات وحدود البطاقات.'], ['en' => ['FinTech', 'Budgeting', 'Data Viz'], 'ar' => ['FinTech', 'ميزانية', 'تحليل بيانات']]],
            ['brand-identity-platform', 'design-system', false, '/images/portfolio/brand-identity-platform.png', ['en' => 'Brand System', 'ar' => 'هوية بصرية'], ['en' => 'Brand Identity Platform', 'ar' => 'منصة الهوية البصرية'], ['en' => 'Living digital brand portal housing logos, typography scales, color tokens, and downloadable media kits.', 'ar' => 'بوابة رقمية حية للعلامة التجارية تضم الشعارات ومقاييس الخطوط والألوان وحزم الميديا.'], ['en' => ['Branding', 'Guidelines', 'Identity'], 'ar' => ['هوية بصرية', 'إرشادات', 'علامة تجارية']]],
            ['blogging-cms-platform', 'web', false, '/images/portfolio/blogging-cms-platform.png', ['en' => 'Publishing CMS', 'ar' => 'نشر ومحتوى'], ['en' => 'Blogging & Publishing CMS', 'ar' => 'منصة التدوين وإدارة المحتوى'], ['en' => 'Distraction-free editorial publishing suite with rich block formatting, SEO previews, and subscriber analytics.', 'ar' => 'محرر نشر نظيف خالٍ من التشتيت مع تنسيق مرن للفقرات ومعاينة SEO وتحليلات القرّاء.'], ['en' => ['Editorial', 'CMS UI', 'Web App'], 'ar' => ['تحريري', 'واجهة CMS', 'تطبيق ويب']]],
            ['fitness-tracking-app', 'mobile', true, '/images/portfolio/fitness-tracking-app.png', ['en' => 'Mobile App', 'ar' => 'تطبيق موبايل'], ['en' => 'Fitness Tracking App', 'ar' => 'تطبيق تتبع اللياقة البدنية'], ['en' => 'Motivating workout companion tracking daily rings, training plans, nutrition logs, and recovery metrics.', 'ar' => 'رفيق تمارين محفّز لمتابعة الأهداف اليومية وخطط التدريب والتغذية ومؤشرات التعافي.'], ['en' => ['Mobile UI', 'Health & Fit', 'Motion'], 'ar' => ['واجهة موبايل', 'لياقة وصحة', 'حركة']]],
        ];

        foreach ($projects as $index => [$slug, $catSlug, $featured, $image, $catLabel, $title, $desc, $tags]) {
            $isFeaturedSample = $index === 0;
            Project::updateOrCreate(
                ['tenant_id' => $tenant->id, 'slug' => $slug],
                [
                    'project_category_id' => $categories[$catSlug]->id,
                    'category_label' => $catLabel,
                    'title' => $title,
                    'description' => $desc,
                    'quote' => $isFeaturedSample ? [
                        'en' => 'The new platform cut load times in half and elevated our test-drive conversions immediately.',
                        'ar' => 'المنصة الجديدة خفضت زمن التحميل للنصف ورفعت حجوزات تجربة القيادة مباشرة.',
                    ] : null,
                    'quote_author' => $isFeaturedSample ? 'Karim Nabil' : null,
                    'quote_author_role' => $isFeaturedSample ? [
                        'en' => 'Product Lead, Automotive Division',
                        'ar' => 'قائد المنتج، قطاع السيارات',
                    ] : null,
                    'metrics' => $isFeaturedSample ? [
                        'en' => ['+240% Speed', '99.98% Uptime', 'RTL Ready'],
                        'ar' => ['+240% سرعة', '99.98% توافر', 'دعم RTL'],
                    ] : null,
                    'tags' => $tags,
                    'fallback_image' => $image,
                    'project_year' => $index % 3 === 0 ? '2026' : ($index % 2 === 0 ? '2025' : '2024'),
                    'live_url' => $featured ? "https://demo.portfolio-saas.test/{$slug}" : null,
                    'featured' => $featured,
                    'is_published' => true,
                    'sort_order' => $index + 1,
                ]
            );
        }
    }

    private function seedServices(Tenant $tenant): void
    {
        $services = [
            ['frontend-development', '01', ServiceIcon::CODE, true, 'engineering', ['en' => 'Web Engineering', 'ar' => 'تطوير الواجهات'], ['en' => 'Most Requested', 'ar' => 'الأكثر طلباً'], ['en' => 'Frontend Development', 'ar' => 'تطوير الواجهات الأمامية'], ['en' => 'Fast, responsive Next.js web apps built with clean architecture and effortless English/Arabic support.', 'ar' => 'تطبيقات ويب سريعة ومتجاوبة بـ Next.js بهيكلة نظيفة ودعم سلس للغتين العربية والإنجليزية.'], ['en' => ['Next.js', 'React', 'TypeScript', 'Tailwind CSS'], 'ar' => ['Next.js', 'React', 'TypeScript', 'Tailwind CSS']], ['en' => ['Next.js & React', 'Tailwind CSS', 'API Integration', 'Speed & SEO'], 'ar' => ['Next.js و React', 'Tailwind CSS', 'ربط الـ API', 'سرعة وأداء عالٍ']], ['en' => '4–8 Weeks', 'ar' => '4–8 أسابيع']],
            ['ui-ux-design', '02', ServiceIcon::LAYERS, true, 'design', ['en' => 'Product Design', 'ar' => 'تصميم المنتجات'], ['en' => 'End-to-End', 'ar' => 'شامل ومتكامل'], ['en' => 'UI / UX Design', 'ar' => 'تصميم UI / UX'], ['en' => 'Friendly, intuitive web and mobile interfaces backed by real user flows and scalable Figma design systems.', 'ar' => 'واجهات ويب وموبايل مريحة وسهلة الاستخدام مبنية على رحلة مستخدم واضحة ونظام تصميم متكامل على Figma.'], ['en' => ['Figma', 'Design Systems', 'RTL/LTR'], 'ar' => ['Figma', 'أنظمة التصميم', 'RTL/LTR']], ['en' => ['Design Systems', 'Web & Mobile UI', 'User Flows', 'Prototypes'], 'ar' => ['أنظمة التصميم', 'واجهات ويب وموبايل', 'رحلة المستخدم', 'نماذج تفاعلية']], ['en' => '2–5 Weeks', 'ar' => '2–5 أسابيع']],
            ['brand-identity', '03', ServiceIcon::PALETTE, false, 'branding', ['en' => 'Branding', 'ar' => 'الهوية'], null, ['en' => 'Brand Identity', 'ar' => 'الهوية البصرية'], ['en' => 'Memorable visual identities, color palettes, and typography systems that give your product a distinct voice.', 'ar' => 'هوية بصرية مميزة وألوان وخطوط متناغمة تمنح علامتك التجارية حضوراً قريباً ولافتاً للنظر.'], ['en' => ['Branding', 'Typography', 'Guidelines'], 'ar' => ['الهوية', 'الخطوط', 'الأدلة']], ['en' => ['Visual Identity', 'Color & Type', 'Brand Guidelines'], 'ar' => ['نظام الهوية', 'الألوان والخطوط', 'دليل العلامة']], ['en' => '2–4 Weeks', 'ar' => '2–4 أسابيع']],
            ['graphic-design', '04', ServiceIcon::PEN, false, 'design', ['en' => 'Visual Design', 'ar' => 'التصميم البصري'], null, ['en' => 'Graphic Design', 'ar' => 'التصميم الجرافيكي'], ['en' => 'Scroll-stopping social assets, launch visuals, and clear pitch decks that communicate your story at a glance.', 'ar' => 'تصاميم إعلانية جذابة ومحتوى سوشيال ميديا وعروض تقديمية توصل رسالتك بوضوح وأناقة.'], ['en' => ['Social Media', 'Pitch Decks', 'Visuals'], 'ar' => ['سوشيال ميديا', 'عروض تقديمية', 'تصاميم']], ['en' => ['Launch Visuals', 'Pitch Decks', 'Social Media Kits'], 'ar' => ['تصاميم الحملات', 'عروض تقديمية', 'محتوى السوشيال ميديا']], ['en' => '1–3 Weeks', 'ar' => '1–3 أسابيع']],
            ['creative-motion', '05', ServiceIcon::SPARKLES, false, 'motion', ['en' => 'Motion', 'ar' => 'الحركة'], ['en' => 'Extra Spark', 'ar' => 'لمسة حيوية'], ['en' => 'Creative Motion', 'ar' => 'الحركة التفاعلية'], ['en' => 'Playful micro-interactions and scroll-driven animations that make your website feel genuinely alive.', 'ar' => 'تفاعلات دقيقة وحركات مرتبطة بالتمرير تمنح موقعك روحاً وتجربة استخدام ممتعة وتبقى في الذاكرة.'], ['en' => ['Framer Motion', 'GSAP', '60fps'], 'ar' => ['Framer Motion', 'GSAP', '60fps']], ['en' => ['GSAP ScrollTrigger', 'Micro-Interactions', 'Fluid Transitions'], 'ar' => ['GSAP ScrollTrigger', 'تفاعلات دقيقة', 'انتقالات سلسة']], ['en' => '1–3 Weeks', 'ar' => '1–3 أسابيع']],
        ];

        foreach ($services as $index => [$slug, $number, $icon, $featured, $categorySlug, $category, $badge, $title, $desc, $tags, $deliverables, $timeline]) {
            Service::updateOrCreate(
                ['tenant_id' => $tenant->id, 'slug' => $slug],
                [
                    'number' => $number,
                    'icon' => $icon,
                    'category_slug' => $categorySlug,
                    'category' => $category,
                    'badge' => $badge,
                    'title' => $title,
                    'description' => $desc,
                    'tags' => $tags,
                    'deliverables' => $deliverables,
                    'timeline' => $timeline,
                    'href' => '#contact',
                    'featured' => $featured,
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ]
            );
        }
    }

    private function seedNews(Tenant $tenant): void
    {
        $categories = [
            'launches' => NewsCategory::updateOrCreate(['tenant_id' => $tenant->id, 'slug' => 'launches'], ['label' => ['en' => 'Launches', 'ar' => 'إطلاقات'], 'singular_label' => ['en' => 'Launch', 'ar' => 'إطلاق'], 'sort_order' => 1]),
            'articles' => NewsCategory::updateOrCreate(['tenant_id' => $tenant->id, 'slug' => 'articles'], ['label' => ['en' => 'Articles', 'ar' => 'مقالات'], 'singular_label' => ['en' => 'Article', 'ar' => 'مقال'], 'sort_order' => 2]),
            'updates' => NewsCategory::updateOrCreate(['tenant_id' => $tenant->id, 'slug' => 'updates'], ['label' => ['en' => 'Updates', 'ar' => 'تحديثات'], 'singular_label' => ['en' => 'Update', 'ar' => 'تحديث'], 'sort_order' => 3]),
            'thoughts' => NewsCategory::updateOrCreate(['tenant_id' => $tenant->id, 'slug' => 'thoughts'], ['label' => ['en' => 'Thoughts', 'ar' => 'أفكار'], 'singular_label' => ['en' => 'Thought', 'ar' => 'فكرة'], 'sort_order' => 4]),
        ];

        $posts = [
            [
                'slug' => 'interactive-scroll-sequences-in-production',
                'cat' => 'launches',
                'issue' => '01',
                'date' => '2026-12-08',
                'read_time_minutes' => 4,
                'visual_type' => NewsVisualType::TIMELINE,
                'visual_code' => 'SEQ // 01',
                'external_href' => '#portfolio',
                'title' => ['en' => 'Interactive Scroll Sequences in Production', 'ar' => 'تسلسلات التمرير التفاعلية في بيئة الإنتاج'],
                'excerpt' => ['en' => 'Deep dive into optimizing high-performance WebP frame sequences and scroll-driven interactivity for responsive web products.', 'ar' => 'نظرة متعمقة على تحسين إطارات WebP عالية الأداء والتفاعلات المرتبطة بالتمرير لمنتجات الويب المتجاوبة.'],
                'tags' => ['en' => ['Next.js', 'Framer Motion'], 'ar' => ['Next.js', 'Framer Motion']],
                'highlights' => [
                    'en' => ['Batch WebP frame compression cutting hero payload by over 70%', 'Hardware-accelerated canvas rendering paired with GSAP ScrollTrigger', 'Full RTL canvas mirroring so Arabic and English share one frame set'],
                    'ar' => ['ضغط دفعات إطارات WebP لتقليل حجم الهيرو بأكثر من 70%', 'رسم مسرّع على Canvas مع GSAP ScrollTrigger بسلاسة 60 إطاراً', 'عكس كامل للـ Canvas في العربية RTL باستخدام نفس الإطارات'],
                ],
                'body' => [
                    'en' => ['Scroll-driven video sequences often break down on real devices because of unoptimized image payloads and layout thrashing. Converting MP4 clips into calibrated WebP frame sets and preloading them progressively keeps scrubbing locked to 60fps.', 'Separating GSAP scroll timelines from interactive hover and pointer transforms ensures smooth transitions from the hero directly into downstream sections without visual seams.'],
                    'ar' => ['كثير من تجارب الفيديو المرتبط بالتمرير تتعثر على الأجهزة الحقيقية بسبب حجم الملفات وإعادة حساب التخطيط. تحويل المقاطع إلى إطارات WebP مضغوطة وتحميلها تدريجياً يحافظ على سلاسة فائقة.', 'فصل مسارات GSAP عن حركات التفاعل المباشر يضمن انتقالاً سلساً من الهيرو إلى بقية الأقسام بدون أي فواصل بصرية.'],
                ],
            ],
            [
                'slug' => 'designing-rtl-first-systems',
                'cat' => 'articles',
                'issue' => '02',
                'date' => '2026-11-24',
                'read_time_minutes' => 5,
                'visual_type' => NewsVisualType::TOKENS,
                'visual_code' => 'SYS // 02',
                'external_href' => '#services',
                'title' => ['en' => 'Designing RTL-First Systems That Scale Cleanly', 'ar' => 'تصميم أنظمة واجهات عربية RTL قابلة للتوسع'],
                'excerpt' => ['en' => 'How logical spacing tokens, bidirectional icon rules, and geometric Arabic typography prevent layout drift across web and mobile apps.', 'ar' => 'كيف تمنع رموز المسافات المنطقية وقواعد الأيقونات ثنائية الاتجاه والخطوط الهندسية أي خلل في الويب والموبايل.'],
                'tags' => ['en' => ['Figma', 'Design Systems'], 'ar' => ['Figma', 'أنظمة التصميم']],
                'highlights' => [
                    'en' => ['Logical start/end spacing primitives built into every Figma component', 'Optical weight matching between Outfit and Alexandria variable fonts', 'Shared surface and contrast tokens engineered for dark-first UIs'],
                    'ar' => ['اعتماد المسافات المنطقية start/end داخل كل مكون في Figma', 'موازنة الأوزان البصرية بين الخطوط الإنجليزية والعربية المتغيرة', 'رموز ألوان وتباين مخصصة للوضع الداكن لضمان وضوح القراءة'],
                ],
                'body' => [
                    'en' => ['Treating Arabic as a late translation layer creates mirrored bugs in spacing, iconography, and motion paths. Designing bidirectionally from the first wireframe turns RTL into a free property of the system.', 'Documenting directional rules directly beside component specs cuts engineering handoff time dramatically and keeps multi-platform releases consistent.'],
                    'ar' => ['التعامل مع العربية كترجمة متأخرة يخلق أخطاء متكررة في المسافات واتجاهات الحركة. بناء النظام ثنائي الاتجاه منذ الإطارات السلكية الأولى يجعل الـ RTL جزءاً طبيعياً من المعمارية.', 'توثيق قواعد الاتجاه مباشرة بجانب مواصفات المكونات يختصر وقت التسليم للتطوير ويحافظ على اتساق المنتج.'],
                ],
            ],
            [
                'slug' => 'dark-glass-component-kit',
                'cat' => 'updates',
                'issue' => '03',
                'date' => '2026-11-10',
                'read_time_minutes' => 3,
                'visual_type' => NewsVisualType::MOTION,
                'visual_code' => 'KIT // 03',
                'external_href' => null,
                'title' => ['en' => 'Dark-Glass Component Kit & Motion Primitives', 'ar' => 'حزمة مكونات الزجاج الداكن وأساسيات الحركة'],
                'excerpt' => ['en' => 'Released a modular set of cursor-reactive cards, masked carousels, and orbiting-beam headers built for zero-rerender performance.', 'ar' => 'إطلاق مجموعة مرنة من البطاقات المتفاعلة مع المؤشر والسلايدرات المقنّعة وعناوين الأقسام بأداء فائق بدون إعادة تصيير.'],
                'tags' => ['en' => ['Tailwind v4', 'GSAP'], 'ar' => ['Tailwind v4', 'GSAP']],
                'highlights' => [
                    'en' => ['CSS custom property pointer tracking with zero React state updates', 'CSS mask-image edge fades that preserve live background grids', 'Accessible reduced-motion guards baked into every ScrollTrigger hook'],
                    'ar' => ['تتبع المؤشر عبر متغيرات CSS بدون تحديث حالة React', 'تدرجات mask-image للحفاظ على الشبكة الخلفية تحت البطاقات', 'احترام تلقائي لتفضيل تقليل الحركة في كل أنيميشن تمرير'],
                ],
                'body' => [
                    'en' => ['Complex lighting effects do not have to cost frame rate. Moving spotlight coordinates into inline CSS variables lets the browser composite radial highlights directly on the GPU.', 'Every component is isolated behind clean data contracts so switching from local mock files to a headless CMS requires touching only a single hook.'],
                    'ar' => ['التأثيرات الضوئية المتقدمة لا يجب أن تكون على حساب الأداء. نقل إحداثيات الإضاءة إلى متغيرات CSS يسمح للمتصفح برسمها مباشرة عبر معالج الرسوميات.', 'كل مكون معزول بعقود بيانات واضحة تتيح الانتقال من البيانات المحلية إلى أي API بسطر واحد.'],
                ],
            ],
            [
                'slug' => 'why-v1-to-v2-redesigns-start-with-ia',
                'cat' => 'thoughts',
                'issue' => '04',
                'date' => '2026-10-28',
                'read_time_minutes' => 3,
                'visual_type' => NewsVisualType::ARCHITECTURE,
                'visual_code' => 'UX // 04',
                'external_href' => null,
                'title' => ['en' => 'Why V1-to-V2 Product Redesigns Start With IA', 'ar' => 'لماذا تبدأ إعادة التصميم الناجحة من هيكلة المعلومات'],
                'excerpt' => ['en' => 'Visual polish gets attention, but restructuring checkout flows and modular pricing architecture is what actually moves product metrics.', 'ar' => 'اللمسات البصرية تجذب الانتباه، لكن إعادة هيكلة خطوات الدفع وتبسيط المسارات هي ما يصنع الفارق الحقيقي في الأرقام.'],
                'tags' => ['en' => ['Product UX', 'Strategy'], 'ar' => ['تجربة المستخدم', 'استراتيجية']],
                'highlights' => [
                    'en' => ['Unbundling multi-step flows to reduce cognitive load at decision points', 'Validating structural hypotheses before touching high-fidelity UI', 'Aligning monetization flexibility directly with user mental models'],
                    'ar' => ['تفكيك الخطوات المعقدة لتقليل العبء الذهني عند لحظات القرار', 'اختبار الهيكلة الجديدة قبل الدخول في التفاصيل البصرية النهائية', 'ربط مرونة الباقات والتسعير مباشرة بطريقة تفكير المستخدم'],
                ],
                'body' => [
                    'en' => ['When teams ask for a visual refresh, the real friction usually sits two layers deeper in the information architecture.', 'Once the underlying flow is effortless, expressive visual craft amplifies trust instead of masking confusion.'],
                    'ar' => ['عندما تحتاج منصة إلى تطوير شامل، غالباً ما تكون المشكلة الأعمق في هيكلة المعلومات لا في الألوان.', 'وحين يصبح المسار سهلاً وواضحاً، يأتي التصميم البصري القوي ليعزز الثقة ويجعل التجربة لا تُنسى.'],
                ],
            ],
            [
                'slug' => 'booking-selective-product-design-builds',
                'cat' => 'launches',
                'issue' => '05',
                'date' => '2026-10-12',
                'read_time_minutes' => 2,
                'visual_type' => NewsVisualType::STUDIO,
                'visual_code' => 'OPEN // 05',
                'external_href' => '#contact',
                'title' => ['en' => 'Booking Selective Product Design & Frontend Builds', 'ar' => 'متاح لمشاريع مختارة في تصميم المنتجات وتطوير الواجهات'],
                'excerpt' => ['en' => 'Opening upcoming slots for end-to-end UI/UX systems, interactive Next.js launches, and bilingual digital product engagements.', 'ar' => 'فتح مواعيد جديدة لتصميم أنظمة UI/UX متكاملة وتطوير مواقع Next.js تفاعلية ومنتجات رقمية ثنائية اللغة.'],
                'tags' => ['en' => ['UI/UX', 'Next.js'], 'ar' => ['UI/UX', 'Next.js']],
                'highlights' => [
                    'en' => ['Full-cycle delivery from UX architecture to production React code', 'Specialized in bilingual Arabic/English products and high-craft launches'],
                    'ar' => ['تنفيذ متكامل من أبحاث وتجربة المستخدم حتى كود React الجاهز للإنتاج', 'تخصص في المنتجات العربية والإنجليزية وتجارب الإطلاق عالية التأثير'],
                ],
                'body' => [
                    'en' => ['If you are shipping a new digital product or elevating an existing platform with sharper UX and expressive interactive front-end craft, let us connect.', 'Drop a note in the contact section with your scope and timeline for a quick kickoff call.'],
                    'ar' => ['سواء كنت تطلق منتجاً رقمياً جديداً أو تطور منصة قائمة وتبحث عن تجربة استخدام أدق وواجهة تفاعلية مميزة، يسعدني التعاون معك.', 'أرسل نبذة عن مشروعك والجدول الزمني من قسم التواصل لنبدأ الحديث.'],
                ],
            ],
        ];

        foreach ($posts as $index => $post) {
            NewsPost::updateOrCreate(
                ['tenant_id' => $tenant->id, 'slug' => $post['slug']],
                [
                    'news_category_id' => $categories[$post['cat']]->id,
                    'issue' => $post['issue'],
                    'title' => $post['title'],
                    'excerpt' => $post['excerpt'],
                    'highlights' => $post['highlights'],
                    'body' => $post['body'],
                    'tags' => $post['tags'],
                    'visual_type' => $post['visual_type'],
                    'visual_code' => $post['visual_code'],
                    'read_time_minutes' => $post['read_time_minutes'],
                    'external_href' => $post['external_href'],
                    'is_published' => true,
                    'published_at' => Carbon::parse($post['date']),
                    'sort_order' => $index + 1,
                ]
            );
        }
    }

    private function seedReviews(Tenant $tenant): void
    {
        $reviews = [
            [
                'company' => 'DashFlow',
                'author_name' => ['en' => 'Omar Khaled', 'ar' => 'عمر خالد'],
                'author_role' => ['en' => 'CEO - DashFlow', 'ar' => 'المدير التنفيذي - DashFlow'],
                'tag' => ['en' => 'Dashboard System', 'ar' => 'نظام لوحة تحكم'],
                'rating' => 5,
                'quote' => [
                    'en' => 'The admin dashboard is powerful, responsive, and very easy for our team to use.',
                    'ar' => 'لوحة التحكم قوية وسريعة الاستجابة وسهلة الاستخدام جداً لفريقنا.',
                ],
                'avatar_path' => '/images/clients/avatar1.png',
                'source' => 'client',
                'is_featured' => true,
                'is_published' => true,
                'sort_order' => 1,
            ],
            [
                'company' => 'Innovate Solutions',
                'author_name' => ['en' => 'Fatima Ahmed', 'ar' => 'فاطمة أحمد'],
                'author_role' => ['en' => 'Project Manager - Innovate Solutions', 'ar' => 'مديرة مشاريع - Innovate Solutions'],
                'tag' => ['en' => 'Website Development', 'ar' => 'تطوير مواقع'],
                'rating' => 5,
                'quote' => [
                    'en' => 'Exceptional work! The website exceeded our expectations in terms of design and functionality.',
                    'ar' => 'عمل استثنائي! الموقع فاق توقعاتنا من حيث التصميم والأداء والوظائف.',
                ],
                'avatar_path' => '/images/clients/avatar2.png',
                'source' => 'linkedin',
                'is_featured' => true,
                'is_published' => true,
                'sort_order' => 2,
            ],
            [
                'company' => 'Bright Agency',
                'author_name' => ['en' => 'Sara Ali', 'ar' => 'سارة علي'],
                'author_role' => ['en' => 'Marketing Manager - Bright Agency', 'ar' => 'مديرة تسويق - Bright Agency'],
                'tag' => ['en' => 'UI/UX Design', 'ar' => 'تصميم UI/UX'],
                'rating' => 5,
                'quote' => [
                    'en' => 'Great communication, modern design, and excellent attention to detail. The final result was better than expected.',
                    'ar' => 'تواصل ممتاز وتصميم عصري واهتمام رائع بالتفاصيل. النتيجة النهائية أفضل مما توقعنا.',
                ],
                'avatar_path' => '/images/clients/avatar3.png',
                'source' => 'clutch',
                'is_featured' => false,
                'is_published' => true,
                'sort_order' => 3,
            ],
            [
                'company' => 'ScaleUp Studio',
                'author_name' => ['en' => 'Youssef Hassan', 'ar' => 'يوسف حسن'],
                'author_role' => ['en' => 'Founder - ScaleUp Studio', 'ar' => 'مؤسس - ScaleUp Studio'],
                'tag' => ['en' => 'Full-Stack App', 'ar' => 'تطبيق متكامل'],
                'rating' => 5,
                'quote' => [
                    'en' => 'Fast delivery, clean code, and smooth animations across every device. Would gladly work together again.',
                    'ar' => 'تسليم سريع وكود نظيف وتجربة سلسة على جميع الأجهزة. سأكرر التعاون بالتأكيد.',
                ],
                'avatar_path' => '/images/clients/avatar4.png',
                'source' => 'client',
                'is_featured' => false,
                'is_published' => true,
                'sort_order' => 4,
            ],
        ];

        foreach ($reviews as $review) {
            Review::updateOrCreate(
                ['tenant_id' => $tenant->id, 'company' => $review['company']],
                $review
            );
        }
    }

    private function seedAboutChapters(Tenant $tenant): void
    {
        $chapters = [
            [
                'slug' => 'story',
                'code' => ['en' => '01 / STORY', 'ar' => '01 / القصة'],
                'dock_label' => ['en' => 'CHAPTER 01 — THE STORY', 'ar' => 'الفصل 01 — القصة'],
                'title' => ['en' => 'Turning complex ideas into intuitive products', 'ar' => 'تحويل الأفكار المعقدة إلى منتجات بديهية'],
                'description' => ['en' => 'Bridging product thinking, UI/UX design, and frontend craft. I design and build scalable, motion-driven digital experiences that balance user needs with technical elegance.', 'ar' => 'أجمع بين التفكير المنتجى وتصميم UI/UX وحرفية تطوير الواجهات الأمامية، لبناء تجارب رقمية قابلة للتوسع توازن بين احتياجات المستخدم والأناقة التقنية.'],
                'tags' => ['en' => ['UI/UX Strategy', 'Next.js & React', 'Motion Design'], 'ar' => ['استراتيجية UI/UX', 'Next.js و React', 'تصميم الحركة']],
                'sort_order' => 1,
            ],
            [
                'slug' => 'approach',
                'code' => ['en' => '02 / APPROACH', 'ar' => '02 / المنهجية'],
                'dock_label' => ['en' => 'CHAPTER 02 — THE APPROACH', 'ar' => 'الفصل 02 — المنهجية'],
                'title' => ['en' => 'System-first design built for real users', 'ar' => 'تصميم يبدأ بالنظام ويخدم المستخدم الحقيقي'],
                'description' => ['en' => 'Creating flexible, token-driven design systems with bilingual Arabic/English precision from day one.', 'ar' => 'بناء أنظمة تصميم مرنة تعتمد على الرموز التصميمية بدقة ثنائية اللغة للعربية والإنجليزية منذ اليوم الأول.'],
                'tags' => ['en' => ['Design Systems', 'Bilingual RTL', 'Accessibility'], 'ar' => ['أنظمة التصميم', 'واجهات RTL', 'إتاحة الوصول']],
                'sort_order' => 2,
            ],
            [
                'slug' => 'craft',
                'code' => ['en' => '03 / CRAFT', 'ar' => '03 / الحرفية'],
                'dock_label' => ['en' => 'CHAPTER 03 — THE CRAFT', 'ar' => 'الفصل 03 — الحرفية'],
                'title' => ['en' => 'Obsessed with motion & bilingual precision', 'ar' => 'شغف بالتفاصيل الحركية والدقة البصرية'],
                'description' => ['en' => 'Bringing interfaces to life with interactive micro-animations, frame sequences, and performant code.', 'ar' => 'بث الحياة في الواجهات عبر التفاعلات الدقيقة، تسلسلات الإطارات المرتبطة بالتمرير، وكود عالي الأداء.'],
                'tags' => ['en' => ['Framer Motion', 'Micro-interactions', 'GSAP'], 'ar' => ['Framer Motion', 'تفاعلات دقيقة', 'GSAP']],
                'sort_order' => 3,
            ],
        ];

        foreach ($chapters as $chapter) {
            AboutChapter::updateOrCreate(
                ['tenant_id' => $tenant->id, 'slug' => $chapter['slug']],
                array_merge($chapter, ['is_active' => true])
            );
        }
    }

    private function seedAboutProfile(Tenant $tenant): void
    {
        AboutProfile::updateOrCreate(
            ['tenant_id' => $tenant->id],
            [
                'badge' => [
                    'en' => 'Software Engineer & Architect',
                    'ar' => 'مهندس برمجيات ومطور أنظمة',
                ],
                'heading' => [
                    'en' => 'Building Tangible Products, Engineered for Scale',
                    'ar' => 'أبني منتجات رقمية ملموسة، مصممة للتوسع',
                ],
                'bio' => [
                    'en' => 'I build high-performance web applications, digital health platforms, and scalable backend architectures. Bridging clean, robust engineering with intuitive, pixel-perfect user experiences.',
                    'ar' => 'أقوم بتطوير تطبيقات ويب عالية الأداء، ومنصات صحة رقمية، وبنية خلفية قابلة للتوسع. أجمع بين هندسة البرمجيات النظيفة وتجارب المستخدم الدقيقة.',
                ],
                'primary_cta' => [
                    'label' => ['en' => 'Get in touch', 'ar' => 'تواصل معي'],
                    'href' => '/contact',
                ],
                'secondary_cta' => [
                    'label' => ['en' => 'Download Resume', 'ar' => 'تحميل السيرة الذاتية'],
                    'href' => '/api/v1/cv/download',
                ],
                'trust_strip' => [
                    'label' => [
                        'en' => 'Trusted by leading enterprises & products',
                        'ar' => 'موثوق من قبل شركات ومنتجات رائدة',
                    ],
                    'note' => [
                        'en' => 'All production systems live and operating globally',
                        'ar' => 'جميع الأنظمة تعمل في بيئة الإنتاج',
                    ],
                    'clients' => [
                        ['name' => 'Duaya', 'icon' => 'heart-pulse'],
                        ['name' => 'DuayaCare', 'icon' => 'stethoscope'],
                        ['name' => 'Elsafkka', 'icon' => 'handshake'],
                        ['name' => 'El Mawardy Jewelry', 'icon' => 'gem'],
                        ['name' => 'MedSTA', 'icon' => 'activity'],
                        ['name' => 'Legal Care', 'icon' => 'scale'],
                    ],
                ],
                'stats' => [
                    [
                        'id' => 'projects',
                        'value' => '30+',
                        'label' => ['en' => 'Projects Delivered', 'ar' => 'مشروع مُنجز'],
                        'visual' => 'sparkline',
                    ],
                    [
                        'id' => 'users',
                        'value' => '15K+',
                        'label' => ['en' => 'Active Product Users', 'ar' => 'مستخدم نشط للمنتجات'],
                        'visual' => 'meter',
                    ],
                    [
                        'id' => 'satisfaction',
                        'value' => '99%',
                        'label' => ['en' => 'Client Satisfaction Rate', 'ar' => 'معدل رضا العملاء'],
                        'visual' => 'ring',
                    ],
                    [
                        'id' => 'experience',
                        'value' => '04+',
                        'label' => ['en' => 'Years of Professional Craft', 'ar' => 'سنوات من الحرفية المهنية'],
                        'meta' => ['en' => '2022 - Present', 'ar' => '2022 - الآن'],
                    ],
                ],
                'experience_title' => [
                    'en' => 'Work Experience Timeline',
                    'ar' => 'الخبرات العملية',
                ],
                'experience' => [
                    [
                        'id' => 'duaya',
                        'role' => ['en' => 'Full-Stack Developer', 'ar' => 'مطور Full-Stack'],
                        'company' => ['en' => 'Duaya', 'ar' => 'Duaya'],
                        'period' => ['en' => '08/2025 – Present', 'ar' => '08/2025 – الآن'],
                        'summary' => [
                            'en' => 'Building core digital health platforms, B2B pharmacy marketplace infrastructure (DuayaCare / Salamtak Card), and scalable backend APIs across production systems.',
                            'ar' => 'تطوير منصات الصحة الرقمية الأساسية، وبنية سوق الصيدليات B2B (DuayaCare / بطاقة سلامتك)، وواجهات برمجة التطبيقات القابلة للتوسع.',
                        ],
                    ],
                    [
                        'id' => 'el-mawardy',
                        'role' => ['en' => 'Part-Time Remote Support', 'ar' => 'دعم فني عن بُعد (دوام جزئي)'],
                        'company' => ['en' => 'El Mawardy Jewelry', 'ar' => 'El Mawardy Jewelry'],
                        'period' => ['en' => '08/2025 – 04/2026', 'ar' => '08/2025 – 04/2026'],
                        'summary' => [
                            'en' => 'Provided ongoing remote technical support, maintenance, and feature updates for web and customer-facing e-commerce workflows.',
                            'ar' => 'تقديم الدعم الفني المستمر عن بُعد، والصيانة، وتحديث الميزات لأنظمة الويب والمتجر الإلكتروني.',
                        ],
                    ],
                ],
                'skills_title' => [
                    'en' => 'Skills Matrix',
                    'ar' => 'المهارات التقنية',
                ],
                'skills' => [
                    [
                        'id' => 'frontend',
                        'category' => ['en' => 'Frontend', 'ar' => 'الواجهات الأمامية'],
                        'items' => ['en' => 'Next.js, React, TypeScript, Tailwind CSS, Framer Motion', 'ar' => 'Next.js, React, TypeScript, Tailwind CSS, Framer Motion'],
                        'level' => 95,
                    ],
                    [
                        'id' => 'backend',
                        'category' => ['en' => 'Backend', 'ar' => 'الأنظمة الخلفية'],
                        'items' => ['en' => 'Laravel, PHP, Node.js, PostgreSQL, MySQL, REST APIs', 'ar' => 'Laravel, PHP, Node.js, PostgreSQL, MySQL, REST APIs'],
                        'level' => 92,
                    ],
                    [
                        'id' => 'design',
                        'category' => ['en' => 'Design & UI/UX', 'ar' => 'التصميم وتجربة المستخدم'],
                        'items' => ['en' => 'Figma, Component Libraries, Design Systems, Prototyping', 'ar' => 'Figma, Component Libraries, Design Systems, Prototyping'],
                        'level' => 88,
                    ],
                    [
                        'id' => 'tooling',
                        'category' => ['en' => 'Tooling & DevOps', 'ar' => 'الأدوات والنشر'],
                        'items' => ['en' => 'Docker, Git, Vercel, Linux, CI/CD, Testing', 'ar' => 'Docker, Git, Vercel, Linux, CI/CD, Testing'],
                        'level' => 85,
                    ],
                ],
            ]
        );
    }
}
