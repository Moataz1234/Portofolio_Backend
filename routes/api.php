<?php

use App\Http\Controllers\Api\V1\Admin\AboutChapterController;
use App\Http\Controllers\Api\V1\Admin\AboutProfileController;
use App\Http\Controllers\Api\V1\Admin\AuditLogController;
use App\Http\Controllers\Api\V1\Admin\ContactMessageController;
use App\Http\Controllers\Api\V1\Admin\DashboardController;
use App\Http\Controllers\Api\V1\Admin\HeroController as AdminHeroController;
use App\Http\Controllers\Api\V1\Admin\NavigationItemController;
use App\Http\Controllers\Api\V1\Admin\NewsCategoryController;
use App\Http\Controllers\Api\V1\Admin\NewsPostController;
use App\Http\Controllers\Api\V1\Admin\ProjectCategoryController;
use App\Http\Controllers\Api\V1\Admin\ProjectController as AdminProjectController;
use App\Http\Controllers\Api\V1\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Api\V1\Admin\ServiceController as AdminServiceController;
use App\Http\Controllers\Api\V1\Admin\ServiceFormController as AdminServiceFormController;
use App\Http\Controllers\Api\V1\Admin\ServiceFormSubmissionController as AdminServiceFormSubmissionController;
use App\Http\Controllers\Api\V1\Admin\SiteSettingController;
use App\Http\Controllers\Api\V1\Admin\SocialLinkController;
use App\Http\Controllers\Api\V1\Admin\StatItemController;
use App\Http\Controllers\Api\V1\Admin\TeamController;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Public\ContactController;
use App\Http\Controllers\Api\V1\Public\PublicPortfolioController;
use App\Http\Controllers\Api\V1\Public\ServiceFormController as PublicServiceFormController;
use App\Http\Controllers\Api\V1\Public\TelemetryController;
use App\Http\Controllers\Api\V1\SuperAdmin\AuditLogController as SuperAdminAuditLogController;
use App\Http\Controllers\Api\V1\SuperAdmin\StatsController as SuperAdminStatsController;
use App\Http\Controllers\Api\V1\SuperAdmin\TenantController as SuperAdminTenantController;
use App\Http\Controllers\Api\V1\SuperAdmin\UserController as SuperAdminUserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['api.locale'])->group(function (): void {
    // 1. Public Portfolio Endpoints (Tenant-Resolved)
    Route::middleware(['tenant.resolve', 'throttle:api'])->group(function (): void {
        Route::get('/home', [PublicPortfolioController::class, 'home']);
        Route::get('/globals', [PublicPortfolioController::class, 'globals']);
        Route::get('/hero', [PublicPortfolioController::class, 'hero']);
        Route::get('/stats', [PublicPortfolioController::class, 'stats']);
        Route::get('/projects', [PublicPortfolioController::class, 'projects']);
        Route::get('/projects/{slug}', [PublicPortfolioController::class, 'showProject']);
        Route::get('/services', [PublicPortfolioController::class, 'services']);
        Route::get('/services/{slug}/form', [PublicServiceFormController::class, 'show']);
        Route::get('/news', [PublicPortfolioController::class, 'news']);
        Route::get('/news/{slug}', [PublicPortfolioController::class, 'showNews']);
        Route::get('/reviews', [PublicPortfolioController::class, 'reviews']);
        Route::get('/about', [PublicPortfolioController::class, 'about']);
        Route::get('/footer', [PublicPortfolioController::class, 'footer']);
        Route::get('/cv/download', [PublicPortfolioController::class, 'downloadCv']);
    });

    Route::post('/contact', [ContactController::class, 'store'])
        ->middleware(['tenant.resolve', 'throttle:contact']);

    Route::post('/services/{slug}/submissions', [PublicServiceFormController::class, 'storeSubmission'])
        ->middleware(['tenant.resolve', 'throttle:contact']);

    // Lightweight tenant-scoped telemetry
    Route::prefix('events')
        ->middleware(['tenant.resolve', 'throttle:telemetry'])
        ->group(function (): void {
            Route::post('/view', [TelemetryController::class, 'trackView']);
            Route::post('/cv-download', [TelemetryController::class, 'trackCvDownload']);
        });

    // 2. Authentication
    Route::prefix('auth')->group(function (): void {
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth');
        Route::middleware('auth:sanctum')->group(function (): void {
            Route::get('/me', [AuthController::class, 'me']);
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::post('/impersonation/stop', [AuthController::class, 'stopImpersonation']);
        });
    });

    // 3. Tenant CMS Admin Endpoints (owner & editor)
    Route::prefix('admin')
        ->middleware(['auth:sanctum', 'role:owner,editor', 'tenant.from_user'])
        ->group(function (): void {
            Route::get('/dashboard', [DashboardController::class, 'index']);
            Route::get('/audit-logs', [AuditLogController::class, 'index']);

            Route::get('/settings', [SiteSettingController::class, 'show']);
            Route::put('/settings', [SiteSettingController::class, 'update']);
            Route::post('/settings/media/{collection}', [SiteSettingController::class, 'uploadMedia']);
            Route::delete('/settings/media/{collection}', [SiteSettingController::class, 'deleteMedia']);

            Route::get('/hero', [AdminHeroController::class, 'show']);
            Route::put('/hero', [AdminHeroController::class, 'update']);

            Route::post('/navigation/reorder', [NavigationItemController::class, 'reorder']);
            Route::patch('/navigation/reorder', [NavigationItemController::class, 'reorder']);
            Route::apiResource('/navigation', NavigationItemController::class)->except(['show']);

            Route::post('/socials/reorder', [SocialLinkController::class, 'reorder']);
            Route::patch('/socials/reorder', [SocialLinkController::class, 'reorder']);
            Route::apiResource('/socials', SocialLinkController::class);

            Route::post('/stats/reorder', [StatItemController::class, 'reorder']);
            Route::patch('/stats/reorder', [StatItemController::class, 'reorder']);
            Route::apiResource('/stats', StatItemController::class)->except(['show']);

            Route::apiResource('/project-categories', ProjectCategoryController::class)->except(['show']);

            Route::patch('/projects/reorder', [AdminProjectController::class, 'reorder']);
            Route::patch('/projects/{project}/toggle-featured', [AdminProjectController::class, 'toggleFeatured']);
            Route::post('/projects/{project}/gallery', [AdminProjectController::class, 'uploadGallery']);
            Route::patch('/projects/{project}/media/reorder', [AdminProjectController::class, 'reorderMedia']);
            Route::delete('/projects/{project}/media/{mediaId}', [AdminProjectController::class, 'deleteMedia']);
            Route::apiResource('/projects', AdminProjectController::class);

            Route::patch('/services/reorder', [AdminServiceController::class, 'reorder']);
            Route::get('/services/{service}/form', [AdminServiceFormController::class, 'show']);
            Route::put('/services/{service}/form', [AdminServiceFormController::class, 'upsert']);
            Route::apiResource('/services', AdminServiceController::class);

            Route::get('/submissions', [AdminServiceFormSubmissionController::class, 'index']);
            Route::get('/submissions/{submission}', [AdminServiceFormSubmissionController::class, 'show']);
            Route::patch('/submissions/{submission}', [AdminServiceFormSubmissionController::class, 'update']);
            Route::get('/submissions/{submission}/voice', [AdminServiceFormSubmissionController::class, 'streamVoice']);
            Route::delete('/submissions/{submission}', [AdminServiceFormSubmissionController::class, 'destroy']);

            Route::post('/news-categories/reorder', [NewsCategoryController::class, 'reorder']);
            Route::patch('/news-categories/reorder', [NewsCategoryController::class, 'reorder']);
            Route::apiResource('/news-categories', NewsCategoryController::class)->except(['show']);

            Route::patch('/news/{news}/publish', [NewsPostController::class, 'togglePublish']);
            Route::apiResource('/news', NewsPostController::class);

            Route::post('/reviews/reorder', [AdminReviewController::class, 'reorder']);
            Route::patch('/reviews/reorder', [AdminReviewController::class, 'reorder']);
            Route::apiResource('/reviews', AdminReviewController::class);

            Route::get('/about', [AboutProfileController::class, 'show']);
            Route::put('/about', [AboutProfileController::class, 'update']);

            Route::patch('/about-chapters/reorder', [AboutChapterController::class, 'reorder']);
            Route::apiResource('/about-chapters', AboutChapterController::class);

            Route::get('/messages', [ContactMessageController::class, 'index']);
            Route::get('/messages/{message}', [ContactMessageController::class, 'show']);
            Route::patch('/messages/{message}', [ContactMessageController::class, 'update']);
            Route::post('/messages/{message}/reply', [ContactMessageController::class, 'reply']);
            Route::get('/messages/{message}/attachment', [ContactMessageController::class, 'downloadAttachment']);
            Route::get('/messages/{message}/voice', [ContactMessageController::class, 'streamVoice']);
            Route::delete('/messages/{message}', [ContactMessageController::class, 'destroy']);

            // Owner-only team management
            Route::middleware('role:owner')->group(function (): void {
                Route::apiResource('/team', TeamController::class)->except(['show']);
            });
        });

    // 4. Super Admin Endpoints (platform-wide)
    Route::prefix('super-admin')
        ->middleware(['auth:sanctum', 'role:super_admin'])
        ->group(function (): void {
            Route::get('/stats', [SuperAdminStatsController::class, 'index']);
            Route::get('/audit-logs', [SuperAdminAuditLogController::class, 'index']);
            Route::patch('/tenants/{tenant}/status', [SuperAdminTenantController::class, 'updateStatus']);
            Route::post('/tenants/{tenant}/impersonate', [SuperAdminTenantController::class, 'impersonate']);
            Route::delete('/tenants/{tenant}/impersonate', [SuperAdminTenantController::class, 'revokeImpersonation']);
            Route::apiResource('/tenants', SuperAdminTenantController::class);
            Route::apiResource('/users', SuperAdminUserController::class);
        });
});
