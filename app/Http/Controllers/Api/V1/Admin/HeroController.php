<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Audit\RecordAuditLogAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\UpdateHeroRequest;
use App\Models\HeroSection;
use Illuminate\Http\JsonResponse;

class HeroController extends Controller
{
    public function __construct(private readonly RecordAuditLogAction $auditLog) {}

    public function show(): JsonResponse
    {
        $hero = HeroSection::firstOrFail();

        return response()->json(['data' => $hero]);
    }

    public function update(UpdateHeroRequest $request): JsonResponse
    {
        $hero = HeroSection::firstOrFail();
        $hero->update($request->validated());
        ($this->auditLog)('hero.updated', $hero);

        return response()->json(['data' => $hero->fresh()]);
    }
}
