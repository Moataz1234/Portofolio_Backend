<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Audit\RecordAuditLogAction;
use App\Actions\Media\ReplaceSiteMediaAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\UpdateSiteSettingRequest;
use App\Http\Resources\Api\V1\Admin\SiteSettingAdminResource;
use App\Models\SiteSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SiteSettingController extends Controller
{
    public function show(): JsonResponse
    {
        $setting = SiteSetting::firstOrFail();

        return response()->json([
            'data' => new SiteSettingAdminResource($setting),
        ]);
    }

    public function update(UpdateSiteSettingRequest $request, RecordAuditLogAction $auditLog): JsonResponse
    {
        $setting = SiteSetting::firstOrFail();
        $setting->update($request->validated());

        $auditLog('site_settings.updated', $setting, [
            'fields' => array_keys($request->validated()),
        ]);

        return response()->json([
            'data' => new SiteSettingAdminResource($setting->fresh()),
        ]);
    }

    public function uploadMedia(Request $request, string $collection, ReplaceSiteMediaAction $action): JsonResponse
    {
        // SVG is explicitly rejected for all tenant uploads to prevent stored XSS.
        $rules = match ($collection) {
            'logo' => ['file' => ['required', 'image', 'mimes:png,webp', 'max:2048']],
            'portrait' => ['file' => ['required', 'image', 'mimes:png,webp', 'max:5120']],
            'cv' => ['file' => ['required', 'file', 'mimes:pdf', 'max:10240']],
            default => abort(404, 'Unsupported media collection.'),
        };

        $request->validate($rules);

        $setting = SiteSetting::firstOrFail();
        $media = $action($setting, $collection, $request->file('file'));

        return response()->json([
            'data' => [
                'id' => $media->id,
                'collection' => $collection,
                'url' => $collection === 'cv' ? url('/api/v1/cv/download') : $media->getUrl(),
            ],
        ], 201);
    }

    public function deleteMedia(string $collection, ReplaceSiteMediaAction $action): JsonResponse
    {
        if (! in_array($collection, ['logo', 'portrait', 'cv'], true)) {
            abort(404, 'Unsupported media collection.');
        }

        $setting = SiteSetting::firstOrFail();
        $action->delete($setting, $collection);

        return response()->json(['message' => 'Media removed.']);
    }
}
