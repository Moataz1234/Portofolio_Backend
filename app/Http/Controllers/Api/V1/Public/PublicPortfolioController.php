<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Public\AboutChapterResource;
use App\Http\Resources\Api\V1\Public\NewsPostResource;
use App\Http\Resources\Api\V1\Public\ProjectDetailResource;
use App\Http\Resources\Api\V1\Public\ProjectResource;
use App\Http\Resources\Api\V1\Public\ReviewResource;
use App\Http\Resources\Api\V1\Public\ServiceResource;
use App\Http\Resources\Api\V1\Public\SocialLinkResource;
use App\Http\Resources\Api\V1\Public\StatItemResource;
use App\Enums\NavigationLocation;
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
use App\Support\SqlSearch;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicPortfolioController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function home(Request $request): JsonResponse
    {
        $lang = app()->getLocale();
        $tenant = $this->tenantContext->get();

        $payload = Cache::remember(
            $this->tenantContext->cacheKey('home', $lang),
            now()->addMinutes(5),
            fn () => [
                'tenant' => [
                    'slug' => $tenant->slug,
                    'name' => $tenant->name,
                ],
                'lang' => $lang,
                'hero' => $this->buildHero($lang),
                'stats' => $this->buildStats($lang),
                'portfolio' => $this->buildPortfolio($lang, featuredOnly: true),
                'services' => $this->buildServices($lang),
                'news' => $this->buildNews($lang),
                'about' => $this->buildAbout($lang),
                'footer' => $this->buildFooter($lang),
            ]
        );

        return response()->json($payload);
    }

    public function globals(): JsonResponse
    {
        $lang = app()->getLocale();
        $tenant = $this->tenantContext->get();

        $payload = Cache::remember(
            $this->tenantContext->cacheKey('globals', $lang),
            now()->addMinutes(5),
            function () use ($lang, $tenant): array {
                $setting = SiteSetting::first();
                $navItems = NavigationItem::query()->enabled()->ordered()->get();

                $headerTabs = $navItems
                    ->where('location', NavigationLocation::HEADER)
                    ->values()
                    ->map(fn (NavigationItem $item) => [
                        'id' => $item->id,
                        'label' => $item->getTranslation('label', $lang),
                        'href' => $item->href,
                        'isExternal' => (bool) $item->is_external,
                    ])
                    ->all();

                $footerTabs = $navItems
                    ->where('location', NavigationLocation::FOOTER)
                    ->groupBy(fn (NavigationItem $item) => $item->group_key ?: 'quick_links')
                    ->map(fn ($group) => $group->values()->map(fn (NavigationItem $item) => [
                        'id' => $item->id,
                        'label' => $item->getTranslation('label', $lang),
                        'href' => $item->href,
                        'isExternal' => (bool) $item->is_external,
                    ])->all())
                    ->all();

                $socials = SocialLink::query()->active()->ordered()->get();
                $tenantSlug = $tenant?->slug;

                return [
                    'tenant' => [
                        'slug' => $tenant?->slug,
                        'name' => $tenant?->name,
                    ],
                    'lang' => $lang,
                    'header_tabs' => $headerTabs,
                    'footer_tabs' => $footerTabs,
                    'social_links' => SocialLinkResource::collection($socials)->resolve(),
                    'hero' => $this->buildHero($lang),
                    'stats' => $this->buildStats($lang),
                    'site_settings' => [
                        'brandName' => $setting?->getTranslation('brand_name', $lang) ?? '',
                        'brandShortName' => $setting?->getTranslation('brand_short_name', $lang) ?? '',
                        'brandInitials' => $setting?->brand_initials ?? 'P',
                        'brandTagline' => $setting?->getTranslation('brand_tagline', $lang) ?? '',
                        'availability' => $setting?->getTranslation('availability_label', $lang) ?? '',
                        'isAvailable' => (bool) ($setting?->is_available ?? true),
                        'email' => $setting?->email,
                        'phone' => $setting?->phone,
                        'location' => $setting?->getTranslation('location', $lang),
                        'logoSrc' => $setting?->getFirstMediaUrl('logo') ?: null,
                        'portraitSrc' => $setting?->getFirstMediaUrl('portrait') ?: null,
                        'cvHref' => $setting?->hasMedia('cv')
                            ? url('/api/v1/cv/download'.($tenantSlug ? "?tenant={$tenantSlug}" : ''))
                            : null,
                        'copyright' => $setting?->getTranslation('copyright', $lang) ?? '',
                    ],
                ];
            }
        );

        return response()->json($payload);
    }

    public function hero(): JsonResponse
    {
        $lang = app()->getLocale();

        $data = Cache::remember(
            $this->tenantContext->cacheKey('hero', $lang),
            now()->addMinutes(5),
            fn () => $this->buildHero($lang)
        );

        return response()->json($data);
    }

    public function stats(): JsonResponse
    {
        $lang = app()->getLocale();

        $data = Cache::remember(
            $this->tenantContext->cacheKey('stats', $lang),
            now()->addMinutes(5),
            fn () => $this->buildStats($lang)
        );

        return response()->json($data);
    }

    public function projects(Request $request): JsonResponse
    {
        $lang = app()->getLocale();
        $featuredOnly = $request->boolean('featured');
        $categorySlug = $request->query('category');
        $templateType = $request->query('template');
        $search = $request->query('q') ?? $request->query('search');
        $year = $request->query('year');
        $liveOnly = $request->boolean('live');
        $sort = $request->query('sort');
        $perPage = min(max((int) $request->query('per_page', 20), 1), 50);

        return response()->json(
            $this->buildPortfolio(
                $lang,
                $featuredOnly,
                $categorySlug,
                $search,
                $perPage,
                $templateType,
                $year,
                $liveOnly,
                $sort,
            )
        );
    }

    public function downloadCv(): StreamedResponse
    {
        $setting = SiteSetting::firstOrFail();
        $media = $setting->getFirstMedia('cv');

        abort_if(! $media, 404, 'CV file not uploaded.');
        abort_if(! Storage::disk($media->disk)->exists($media->getPathRelativeToRoot()), 404, 'CV file missing.');

        $filename = basename($media->file_name ?: 'cv.pdf');

        return Storage::disk($media->disk)->download($media->getPathRelativeToRoot(), $filename, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function showProject(string $slug): JsonResponse
    {
        $lang = app()->getLocale();

        $project = Project::query()
            ->published()
            ->with(['category', 'media'])
            ->where('slug', $slug)
            ->firstOrFail();

        $ordered = Project::query()
            ->published()
            ->ordered()
            ->get(['id', 'slug', 'title', 'fallback_image', 'project_year']);

        $currentIndex = $ordered->search(fn (Project $p) => $p->id === $project->id);
        $total = $ordered->count();

        $toSummary = static function (?Project $item) use ($lang): ?array {
            if (! $item) {
                return null;
            }

            return [
                'id' => $item->id,
                'slug' => $item->slug,
                'title' => $item->getTranslation('title', $lang),
                'year' => $item->project_year,
                'cover' => $item->getFirstMediaUrl('thumbnail') ?: $item->fallback_image,
            ];
        };

        $prev = ($currentIndex !== false && $total > 1)
            ? $ordered->get(($currentIndex - 1 + $total) % $total)
            : null;
        $next = ($currentIndex !== false && $total > 1)
            ? $ordered->get(($currentIndex + 1) % $total)
            : null;

        return response()->json([
            'data' => new ProjectDetailResource($project),
            'prev' => $toSummary($prev),
            'next' => $toSummary($next),
        ]);
    }

    public function services(): JsonResponse
    {
        $lang = app()->getLocale();

        $data = Cache::remember(
            $this->tenantContext->cacheKey('services', $lang),
            now()->addMinutes(5),
            fn () => $this->buildServices($lang)
        );

        return response()->json($data);
    }

    public function news(Request $request): JsonResponse
    {
        $lang = app()->getLocale();
        $categorySlug = $request->query('category');

        return response()->json($this->buildNews($lang, $categorySlug));
    }

    public function showNews(string $slug): JsonResponse
    {
        $post = NewsPost::query()
            ->published()
            ->with(['category', 'media'])
            ->where('slug', $slug)
            ->firstOrFail();

        return response()->json([
            'data' => new NewsPostResource($post),
        ]);
    }

    public function reviews(Request $request): JsonResponse
    {
        $lang = app()->getLocale();
        $featuredOnly = $request->boolean('featured');
        $perPage = min(max((int) $request->query('per_page', 20), 1), 50);
        $page = max((int) $request->query('page', 1), 1);

        if (! $featuredOnly && $page === 1 && $perPage === 20) {
            $data = Cache::remember(
                $this->tenantContext->cacheKey('reviews', $lang),
                now()->addMinutes(5),
                fn () => $this->buildReviews($lang, false, $perPage)
            );

            return response()->json($data);
        }

        return response()->json($this->buildReviews($lang, $featuredOnly, $perPage));
    }

    public function about(): JsonResponse
    {
        $lang = app()->getLocale();

        $data = Cache::remember(
            $this->tenantContext->cacheKey('about', $lang),
            now()->addMinutes(5),
            fn () => $this->buildAbout($lang)
        );

        return response()->json($data);
    }

    public function footer(): JsonResponse
    {
        $lang = app()->getLocale();

        $data = Cache::remember(
            $this->tenantContext->cacheKey('footer', $lang),
            now()->addMinutes(5),
            fn () => $this->buildFooter($lang)
        );

        return response()->json($data);
    }

    private function buildHero(string $lang): array
    {
        $setting = SiteSetting::first();
        $hero = HeroSection::first();
        $socials = SocialLink::query()->active()->where('show_in_hero', true)->ordered()->get();

        $verticalList = collect($hero?->intro_vertical_list ?? [])->map(function ($item) use ($lang) {
            return [
                'label' => is_array($item['label'] ?? null)
                    ? ($item['label'][$lang] ?? $item['label']['en'] ?? '')
                    : ($item['label'] ?? ''),
                'level' => $item['level'] ?? 'muted',
            ];
        })->values()->all();

        return [
            'availability' => $setting?->getTranslation('availability_label', $lang) ?? '',
            'isAvailable' => (bool) ($setting?->is_available ?? true),
            'typewriterPrefix' => $hero?->getTranslation('typewriter_prefix', $lang) ?? '',
            'typewriterWords' => $hero?->getTranslation('typewriter_words', $lang) ?? [],
            'primaryCtaLabel' => $hero?->getTranslation('primary_cta_label', $lang) ?? '',
            'primaryCtaHref' => $hero?->primary_cta_href ?? '#portfolio',
            'secondaryCtaLabel' => $hero?->getTranslation('secondary_cta_label', $lang) ?? '',
            'secondaryCtaHref' => $hero?->secondary_cta_href ?? '#contact',
            'intro' => [
                'topPrefix' => $hero?->getTranslation('intro_top_prefix', $lang) ?? '',
                'topHighlight' => $hero?->getTranslation('intro_top_highlight', $lang) ?? '',
                'mainWord' => $hero?->getTranslation('intro_main_word', $lang) ?? '',
                'bottomAccent' => $hero?->getTranslation('intro_bottom_accent', $lang) ?? '',
                'verticalList' => $verticalList,
            ],
            'socials' => SocialLinkResource::collection($socials)->resolve(),
        ];
    }

    private function buildStats(string $lang): array
    {
        $setting = SiteSetting::first();
        $meta = $setting?->getSectionMeta('stats', $lang, []) ?? [];
        $stats = StatItem::query()->ordered()->get();

        $items = [];
        foreach ($stats as $stat) {
            $items[$stat->slot_key] = (new StatItemResource($stat))->resolve();
        }

        return [
            'eyebrow' => $meta['eyebrow'] ?? ($lang === 'ar' ? 'الأثر والأرقام' : 'IMPACT & METRICS'),
            'heading' => $meta['heading'] ?? ($lang === 'ar' ? 'نتائج ملموسة،' : 'Measurable results,'),
            'headingAccent' => $meta['headingAccent'] ?? ($lang === 'ar' ? 'مبنية للتوسع' : 'built to scale'),
            'items' => $items,
        ];
    }

    private function buildPortfolio(
        string $lang,
        bool $featuredOnly = false,
        ?string $categorySlug = null,
        ?string $search = null,
        int $perPage = 20,
        ?string $templateType = null,
        ?string $year = null,
        bool $liveOnly = false,
        ?string $sort = null,
    ): array {
        $setting = SiteSetting::first();
        $meta = $setting?->getSectionMeta('portfolio', $lang, []) ?? [];

        $categories = ProjectCategory::query()->ordered()->get();
        $categoryList = array_merge(
            [['id' => 'all', 'label' => $lang === 'ar' ? 'الكل' : 'All']],
            $categories->map(fn ($cat) => [
                'id' => $cat->slug,
                'label' => $cat->getTranslation('label', $lang),
            ])->all()
        );

        $query = Project::query()->published()->with(['category', 'media']);

        if ($featuredOnly) {
            $query->featured();
        }

        if ($categorySlug && $categorySlug !== 'all') {
            $query->whereHas('category', fn ($q) => $q->where('slug', $categorySlug));
        }

        if ($templateType && $templateType !== 'all') {
            $query->where('template_type', $templateType);
        }

        if ($year && $year !== 'all') {
            $query->where('project_year', $year);
        }

        if ($liveOnly) {
            $query->whereNotNull('live_url')->where('live_url', '!=', '');
        }

        if ($search) {
            $escaped = SqlSearch::escapeLike($search);
            $query->where(function ($q) use ($escaped) {
                $q->where('title', 'like', "%{$escaped}%")
                    ->orWhere('description', 'like', "%{$escaped}%")
                    ->orWhere('tags', 'like', "%{$escaped}%");
            });
        }

        if ($sort === 'newest') {
            $query->orderByDesc('project_year')->orderByDesc('id');
        } elseif ($sort === 'featured') {
            $query->orderByDesc('featured')->ordered();
        } else {
            $query->ordered();
        }

        $paginator = $query->paginate($perPage);

        return [
            'eyebrow' => $meta['eyebrow'] ?? ($lang === 'ar' ? 'أعمال مختارة' : 'SELECTED WORK'),
            'heading' => $meta['heading'] ?? ($lang === 'ar' ? 'أبرز' : 'Featured'),
            'headingAccent' => $meta['headingAccent'] ?? ($lang === 'ar' ? 'المشاريع' : 'projects'),
            'featuredEyebrow' => $meta['featuredEyebrow'] ?? null,
            'featuredHeading' => $meta['featuredHeading'] ?? null,
            'featuredSubtitle' => $meta['featuredSubtitle'] ?? null,
            'archiveEyebrow' => $meta['archiveEyebrow'] ?? null,
            'archiveHeading' => $meta['archiveHeading'] ?? null,
            'searchPlaceholder' => $meta['searchPlaceholder'] ?? null,
            'allProjectsLabel' => $meta['allProjectsLabel'] ?? ($lang === 'ar' ? 'جميع المشاريع' : 'ALL PROJECTS'),
            'allProjectsHref' => $meta['allProjectsHref'] ?? '/projects',
            'archiveBanner' => $meta['archiveBanner'] ?? null,
            'kpis' => $meta['kpis'] ?? [],
            'categories' => $categoryList,
            'items' => ProjectResource::collection($paginator->items())->resolve(),
            'meta' => [
                'currentPage' => $paginator->currentPage(),
                'lastPage' => $paginator->lastPage(),
                'perPage' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ];
    }

    private function buildServices(string $lang): array
    {
        $setting = SiteSetting::first();
        $meta = $setting?->getSectionMeta('services', $lang, []) ?? [];
        $services = Service::query()->active()->ordered()->get();

        $categoryMap = [];
        foreach ($services as $service) {
            $label = $service->getTranslation('category', $lang, false);
            $enLabel = $service->getTranslation('category', 'en', false) ?: '';
            $slug = $service->category_slug ?: ($enLabel !== '' ? Str::slug($enLabel) : null);
            if ($slug && ! isset($categoryMap[$slug])) {
                $categoryMap[$slug] = [
                    'id' => $slug,
                    'label' => $label ?: $enLabel ?: $slug,
                ];
            }
        }

        $categories = array_merge(
            [['id' => 'all', 'label' => $lang === 'ar' ? 'جميع الخدمات' : 'All Services']],
            array_values($categoryMap)
        );

        return [
            'eyebrow' => $meta['eyebrow'] ?? ($lang === 'ar' ? 'كيف يمكنني مساعدتك؟' : 'HOW I CAN HELP'),
            'heading' => $meta['heading'] ?? ($lang === 'ar' ? 'لنحوّل فكرتك إلى' : "Let's bring your"),
            'headingAccent' => $meta['headingAccent'] ?? ($lang === 'ar' ? 'تجربة لا تُنسى' : 'next idea to life'),
            'subtitle' => $meta['subtitle'] ?? '',
            'featuredEyebrow' => $meta['featuredEyebrow'] ?? null,
            'featuredHeading' => $meta['featuredHeading'] ?? null,
            'featuredSubtitle' => $meta['featuredSubtitle'] ?? null,
            'archiveEyebrow' => $meta['archiveEyebrow'] ?? null,
            'archiveHeading' => $meta['archiveHeading'] ?? null,
            'searchPlaceholder' => $meta['searchPlaceholder'] ?? null,
            'ctaLabel' => $meta['ctaLabel'] ?? ($lang === 'ar' ? 'لنبدأ الحديث عن مشروعك' : "Let's talk about this"),
            'ctaHref' => $meta['ctaHref'] ?? '/contact',
            'bottomBanner' => $meta['bottomBanner'] ?? null,
            'kpis' => $meta['kpis'] ?? [],
            'categories' => $categories,
            'items' => ServiceResource::collection($services)->resolve(),
        ];
    }

    private function buildNews(string $lang, ?string $categorySlug = null): array
    {
        $setting = SiteSetting::first();
        $meta = $setting?->getSectionMeta('news', $lang, []) ?? [];

        $categories = NewsCategory::query()->ordered()->get();
        $categoryList = array_merge(
            [['id' => 'all', 'label' => $lang === 'ar' ? 'الكل' : 'All']],
            $categories->map(fn ($cat) => [
                'id' => $cat->slug,
                'label' => $cat->getTranslation('label', $lang),
            ])->all()
        );

        $query = NewsPost::query()->published()->with(['category', 'media'])->ordered();

        if ($categorySlug && $categorySlug !== 'all') {
            $query->whereHas('category', fn ($q) => $q->where('slug', $categorySlug));
        }

        $posts = $query->get();

        return array_merge([
            'eyebrow' => $lang === 'ar' ? 'أحدث الإضافات — نبض الورشة' : "WHAT'S COOKING — LATEST PULSE",
            'heading' => $lang === 'ar' ? 'أحدث الأخبار و' : 'Latest News &',
            'headingAccent' => $lang === 'ar' ? 'الإطلاقات الإبداعية' : 'Creative Drops',
            'subtitle' => '',
            'readMoreLabel' => $lang === 'ar' ? 'اقرأ القصة' : 'READ STORY',
            'dragHint' => $lang === 'ar' ? 'اسحب أو انقر لتصفح البطاقات' : 'Drag or click to browse the stack',
            'itemsSuffix' => $lang === 'ar' ? 'عناصر' : 'items',
            'externalLinkLabel' => $lang === 'ar' ? 'استكشف المزيد' : 'View Project / Source',
            'keyTakeawaysLabel' => $lang === 'ar' ? 'أبرز النقاط' : 'Highlights',
            'emptyLabel' => $lang === 'ar' ? 'لا توجد عناصر في هذا القسم حالياً.' : 'No items in this category yet.',
        ], $meta, [
            'categories' => $categoryList,
            'items' => NewsPostResource::collection($posts)->resolve(),
        ]);
    }

    private function buildReviews(string $lang, bool $featuredOnly = false, int $perPage = 20): array
    {
        $setting = SiteSetting::first();
        $meta = $setting?->getSectionMeta('reviews', $lang, []) ?? [];

        $query = Review::query()->published()->with('media')->ordered();
        if ($featuredOnly) {
            $query->featured();
        }

        $paginator = $query->paginate($perPage);

        return [
            'badge' => $meta['badge'] ?? ($lang === 'ar' ? 'آراء العملاء' : 'Testimonials'),
            'heading' => $meta['heading'] ?? ($lang === 'ar' ? 'ماذا يقول عملاؤنا' : 'What clients say'),
            'subtitle' => $meta['subtitle'] ?? ($lang === 'ar'
                ? 'تقييمات حقيقية من عملاء بعد بناء المواقع ولوحات التحكم والمنتجات الرقمية'
                : 'Real feedback from clients after building websites, dashboards, and digital products'),
            'items' => ReviewResource::collection($paginator->items())->resolve(),
            'meta' => [
                'currentPage' => $paginator->currentPage(),
                'lastPage' => $paginator->lastPage(),
                'perPage' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ];
    }

    private function buildAbout(string $lang): array
    {
        $setting = SiteSetting::first();
        $meta = $setting?->getSectionMeta('about', $lang, []) ?? [];
        $chapters = AboutChapter::query()->active()->ordered()->get();
        $profile = AboutProfile::first();

        $tenantSlug = $this->tenantContext->get()?->slug;
        $portraitUrl = $setting?->getFirstMediaUrl('portrait') ?: ($meta['portraitFallback'] ?? '/images/about/about-portrait.png');
        $cvUrl = $setting?->hasMedia('cv')
            ? url('/api/v1/cv/download'.($tenantSlug ? "?tenant={$tenantSlug}" : ''))
            : ($meta['cvFallback'] ?? '/cv.pdf');

        $payload = [
            'eyebrow' => $meta['eyebrow'] ?? ($lang === 'ar' ? 'نبذة عني' : 'ABOUT ME'),
            'availability' => $setting?->getTranslation('availability_label', $lang) ?? '',
            'downloadCvLabel' => $meta['downloadCvLabel'] ?? ($lang === 'ar' ? 'تحميل السيرة الذاتية' : 'DOWNLOAD CV'),
            'portrait' => [
                'src' => $portraitUrl,
                'alt' => $meta['portraitAlt'] ?? ($lang === 'ar' ? 'صورة شخصية' : 'Portrait'),
            ],
            'cv' => [
                'href' => $cvUrl,
                'download' => true,
            ],
            'chapters' => AboutChapterResource::collection($chapters)->resolve(),
        ];

        if ($profile) {
            $t = static function (mixed $value) use ($lang): string {
                if (is_array($value)) {
                    return (string) ($value[$lang] ?? $value['en'] ?? '');
                }

                return (string) ($value ?? '');
            };

            $primaryCta = $profile->primary_cta ?? [];
            $secondaryCta = $profile->secondary_cta ?? [];
            $trustStrip = $profile->trust_strip ?? [];

            $payload = array_merge($payload, [
                'badge' => $profile->getTranslation('badge', $lang) ?: null,
                'heading' => $profile->getTranslation('heading', $lang) ?: null,
                'bio' => $profile->getTranslation('bio', $lang) ?: null,
                'primaryCta' => [
                    'label' => $t($primaryCta['label'] ?? null) ?: ($lang === 'ar' ? 'تواصل معي' : 'Get in touch'),
                    'href' => $primaryCta['href'] ?? '/contact',
                ],
                'secondaryCta' => [
                    'label' => $t($secondaryCta['label'] ?? null) ?: $payload['downloadCvLabel'],
                    'href' => $setting?->hasMedia('cv') ? $cvUrl : ($secondaryCta['href'] ?? $cvUrl),
                ],
                'trustStrip' => [
                    'label' => $t($trustStrip['label'] ?? null),
                    'note' => $t($trustStrip['note'] ?? null),
                    'clients' => array_values(array_map(static fn (array $client): array => [
                        'name' => (string) ($client['name'] ?? ''),
                        'icon' => $client['icon'] ?? null,
                        'logoUrl' => $client['logoUrl'] ?? null,
                    ], $trustStrip['clients'] ?? [])),
                ],
                'stats' => array_values(array_map(static fn (array $stat, int $idx): array => [
                    'id' => $stat['id'] ?? "stat-{$idx}",
                    'value' => (string) ($stat['value'] ?? ''),
                    'label' => $t($stat['label'] ?? null),
                    'visual' => $stat['visual'] ?? null,
                    'meta' => $t($stat['meta'] ?? null) ?: null,
                ], $profile->stats ?? [], array_keys($profile->stats ?? []))),
                'experienceTitle' => $profile->getTranslation('experience_title', $lang) ?: ($lang === 'ar' ? 'الخبرات العملية' : 'Work Experience Timeline'),
                'experience' => array_values(array_map(static fn (array $exp, int $idx): array => [
                    'id' => $exp['id'] ?? "exp-{$idx}",
                    'role' => $t($exp['role'] ?? null),
                    'company' => $t($exp['company'] ?? null) ?: null,
                    'period' => $t($exp['period'] ?? null),
                    'summary' => $t($exp['summary'] ?? null),
                    'description' => $t($exp['summary'] ?? null),
                ], $profile->experience ?? [], array_keys($profile->experience ?? []))),
                'skillsTitle' => $profile->getTranslation('skills_title', $lang) ?: ($lang === 'ar' ? 'المهارات التقنية' : 'Skills Matrix'),
                'skills' => array_values(array_map(static fn (array $skill, int $idx): array => [
                    'id' => $skill['id'] ?? "skill-{$idx}",
                    'category' => $t($skill['category'] ?? null),
                    'items' => $t($skill['items'] ?? null),
                    'level' => isset($skill['level']) ? (int) $skill['level'] : null,
                ], $profile->skills ?? [], array_keys($profile->skills ?? []))),
            ]);
        }

        return $payload;
    }

    private function buildFooter(string $lang): array
    {
        $setting = SiteSetting::first();
        $meta = $setting?->getSectionMeta('footer', $lang, []) ?? [];
        $socials = SocialLink::query()->active()->where('show_in_footer', true)->ordered()->get();

        $logoUrl = $setting?->getFirstMediaUrl('logo') ?: ($meta['logoFallback'] ?? null);
        $phone = $setting?->phone;

        return [
            'brandName' => $setting?->getTranslation('brand_name', $lang) ?? '',
            'brandTagline' => $setting?->getTranslation('brand_tagline', $lang) ?? '',
            'logoSrc' => $logoUrl,
            'description' => $setting?->getTranslation('footer_description', $lang) ?? '',
            'ctaLabel' => $setting?->getTranslation('footer_cta_label', $lang) ?? '',
            'ctaHref' => $setting?->footer_cta_href ?? '/contact',
            'quickLinksTitle' => $meta['quickLinksTitle'] ?? ($lang === 'ar' ? 'روابط سريعة' : 'Quick Links'),
            'quickLinks' => $meta['quickLinks'] ?? [],
            'contactTitle' => $meta['contactTitle'] ?? ($lang === 'ar' ? 'تواصل معي' : 'Contact'),
            'email' => $setting?->email,
            'copiedLabel' => $meta['copiedLabel'] ?? ($lang === 'ar' ? 'تم النسخ!' : 'Copied!'),
            'phone' => $phone,
            'phoneHref' => $phone ? 'tel:'.preg_replace('/\s+/', '', $phone) : null,
            'location' => $setting?->getTranslation('location', $lang),
            'socials' => SocialLinkResource::collection($socials)->resolve(),
            'copyright' => $setting?->getTranslation('copyright', $lang) ?? '',
        ];
    }
}
