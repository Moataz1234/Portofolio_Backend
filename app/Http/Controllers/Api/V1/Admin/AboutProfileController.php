<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Audit\RecordAuditLogAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\UpdateAboutProfileRequest;
use App\Http\Resources\Api\V1\Admin\AboutProfileAdminResource;
use App\Models\AboutProfile;
use App\Models\SiteSetting;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;

class AboutProfileController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly RecordAuditLogAction $auditLog,
    ) {}

    public function show(): JsonResponse
    {
        $tenantId = $this->tenantContext->id();
        $profile = AboutProfile::firstOrCreate(['tenant_id' => $tenantId]);
        $setting = SiteSetting::first();

        return response()->json([
            'data' => new AboutProfileAdminResource($profile),
            'media' => [
                'portrait' => $setting?->getFirstMediaUrl('portrait') ?: null,
                'cv' => $setting?->hasMedia('cv') ? url('/api/v1/cv/download') : null,
            ],
        ]);
    }

    public function update(UpdateAboutProfileRequest $request): JsonResponse
    {
        $tenantId = $this->tenantContext->id();
        $profile = AboutProfile::firstOrCreate(['tenant_id' => $tenantId]);
        $profile->update($request->validated());

        ($this->auditLog)('about_profile.updated', $profile, [
            'fields' => array_keys($request->validated()),
        ]);

        $setting = SiteSetting::first();

        return response()->json([
            'data' => new AboutProfileAdminResource($profile->fresh()),
            'media' => [
                'portrait' => $setting?->getFirstMediaUrl('portrait') ?: null,
                'cv' => $setting?->hasMedia('cv') ? url('/api/v1/cv/download') : null,
            ],
        ]);
    }
}
