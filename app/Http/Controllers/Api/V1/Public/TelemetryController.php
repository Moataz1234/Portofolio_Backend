<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Enums\TelemetryEventType;
use App\Http\Controllers\Controller;
use App\Models\TelemetryEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TelemetryController extends Controller
{
    public function trackView(Request $request): JsonResponse
    {
        $data = $request->validate([
            'path' => ['required', 'string', 'max:255'],
            'subjectSlug' => ['nullable', 'string', 'max:160'],
            'referrer' => ['nullable', 'string', 'max:500'],
            'type' => ['nullable', 'string', 'in:page_view,project_view'],
        ]);

        $eventType = ($data['type'] ?? null) === 'project_view' || ! empty($data['subjectSlug'])
            ? TelemetryEventType::PROJECT_VIEW
            : TelemetryEventType::PAGE_VIEW;

        TelemetryEvent::create([
            'event_type' => $eventType,
            'path' => $data['path'],
            'subject_slug' => $data['subjectSlug'] ?? null,
            'referrer' => $this->normalizeReferrer($data['referrer'] ?? $request->headers->get('referer')),
            'locale' => app()->getLocale(),
            'ip_hash' => $this->hashIp($request->ip()),
            'created_at' => now('UTC'),
        ]);

        return response()->json(['status' => 'recorded'], 202);
    }

    public function trackCvDownload(Request $request): JsonResponse
    {
        $data = $request->validate([
            'referrer' => ['nullable', 'string', 'max:500'],
        ]);

        TelemetryEvent::create([
            'event_type' => TelemetryEventType::CV_DOWNLOAD,
            'path' => '/cv',
            'referrer' => $this->normalizeReferrer($data['referrer'] ?? $request->headers->get('referer')),
            'locale' => app()->getLocale(),
            'ip_hash' => $this->hashIp($request->ip()),
            'created_at' => now('UTC'),
        ]);

        return response()->json(['status' => 'recorded'], 202);
    }

    private function normalizeReferrer(?string $referrer): ?string
    {
        if (! $referrer) {
            return null;
        }

        $host = parse_url($referrer, PHP_URL_HOST);

        return $host ? strtolower($host) : substr(trim($referrer), 0, 255);
    }

    private function hashIp(?string $ip): ?string
    {
        if (! $ip) {
            return null;
        }

        return hash_hmac('sha256', $ip, (string) config('app.key'));
    }
}
