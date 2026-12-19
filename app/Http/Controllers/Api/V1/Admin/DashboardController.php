<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\ContactMessageStatus;
use App\Enums\TelemetryEventType;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Models\NewsPost;
use App\Models\Project;
use App\Models\Service;
use App\Models\TelemetryEvent;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function index(Request $request): JsonResponse
    {
        $range = $request->query('range', '30d');
        $days = match ($range) {
            '7d' => 7,
            '90d' => 90,
            default => 30,
        };
        $normalizedRange = "{$days}d";

        // Half-open UTC range: [startUtc, endUtc)
        $endUtc = Carbon::now('UTC')->addDay()->startOfDay();
        $startUtc = $endUtc->copy()->subDays($days);

        $events = TelemetryEvent::query()
            ->where('created_at', '>=', $startUtc)
            ->where('created_at', '<', $endUtc)
            ->get(['event_type', 'referrer', 'created_at']);

        // Build complete daily buckets in UTC
        $daily = [];
        for ($i = 0; $i < $days; $i++) {
            $dayKey = $startUtc->copy()->addDays($i)->toDateString();
            $daily[$dayKey] = ['date' => $dayKey, 'views' => 0, 'cvDownloads' => 0];
        }

        $totalViews = 0;
        $cvDownloads = 0;
        $referralCounts = [];

        foreach ($events as $event) {
            $dayKey = $event->created_at->copy()->utc()->toDateString();

            if ($event->event_type === TelemetryEventType::CV_DOWNLOAD) {
                $cvDownloads++;
                if (isset($daily[$dayKey])) {
                    $daily[$dayKey]['cvDownloads']++;
                }
            } else {
                $totalViews++;
                if (isset($daily[$dayKey])) {
                    $daily[$dayKey]['views']++;
                }
            }

            if ($event->referrer) {
                $referralCounts[$event->referrer] = ($referralCounts[$event->referrer] ?? 0) + 1;
            }
        }

        arsort($referralCounts);
        $topReferrals = collect($referralCounts)
            ->take(5)
            ->map(fn ($count, $source) => ['source' => $source, 'count' => $count])
            ->values()
            ->all();

        $recentActivity = AuditLog::query()
            ->with('actor:id,name,email')
            ->where('tenant_id', $this->tenantContext->id())
            ->orderByDesc('created_at')
            ->limit(10)
            ->get()
            ->map(fn (AuditLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'targetType' => $log->target_type,
                'targetId' => $log->target_id,
                'actor' => $log->actor ? [
                    'id' => $log->actor->id,
                    'name' => $log->actor->name,
                    'role' => $log->actor_role,
                ] : null,
                'metadata' => $log->metadata,
                'createdAt' => $log->created_at?->utc()->toISOString(),
            ])
            ->all();

        return response()->json([
            'projectsTotal' => Project::count(),
            'projectsPublished' => Project::published()->count(),
            'servicesTotal' => Service::count(),
            'newsTotal' => NewsPost::count(),
            'unreadMessages' => ContactMessage::where('status', ContactMessageStatus::NEW)->count(),
            'range' => $normalizedRange,
            'period' => [
                'start' => $startUtc->toISOString(),
                'end' => $endUtc->toISOString(),
            ],
            'totalViews' => $totalViews,
            'cvDownloads' => $cvDownloads,
            'series' => array_values($daily),
            'topReferrals' => $topReferrals,
            'recentActivity' => $recentActivity,
        ]);
    }
}
