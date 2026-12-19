<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Audit\RecordAuditLogAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\UpsertServiceFormRequest;
use App\Http\Resources\Api\V1\Admin\ServiceFormAdminResource;
use App\Models\Service;
use App\Models\ServiceForm;
use Illuminate\Http\JsonResponse;

class ServiceFormController extends Controller
{
    public function __construct(private readonly RecordAuditLogAction $auditLog) {}

    public function show(Service $service): JsonResponse
    {
        $form = $service->form;

        if (! $form) {
            return response()->json([
                'data' => [
                    'id' => null,
                    'service_id' => $service->id,
                    'service_slug' => $service->slug,
                    'title' => $service->getTranslations('title'),
                    'subtitle' => ['en' => '', 'ar' => ''],
                    'steps' => [],
                    'theme' => ServiceForm::DEFAULT_THEME,
                    'audio_rules' => ServiceForm::DEFAULT_AUDIO_RULES,
                    'is_active' => true,
                    'updated_at' => null,
                ],
            ]);
        }

        $form->setRelation('service', $service);

        return response()->json([
            'data' => new ServiceFormAdminResource($form),
        ]);
    }

    public function upsert(UpsertServiceFormRequest $request, Service $service): JsonResponse
    {
        $data = $request->validated();

        $steps = collect($data['steps'])
            ->sortBy('order')
            ->values()
            ->map(fn (array $step, int $idx) => array_merge($step, ['order' => $idx + 1]))
            ->all();

        $form = ServiceForm::updateOrCreate(
            [
                'tenant_id' => $service->tenant_id,
                'service_id' => $service->id,
            ],
            [
                'title' => $data['title'],
                'subtitle' => $data['subtitle'] ?? null,
                'steps' => $steps,
                'theme' => array_merge(ServiceForm::DEFAULT_THEME, $data['theme'] ?? []),
                'audio_rules' => array_merge(ServiceForm::DEFAULT_AUDIO_RULES, $data['audio_rules'] ?? []),
                'is_active' => $data['is_active'] ?? true,
            ]
        );

        $form->setRelation('service', $service);

        ($this->auditLog)('service_form.upserted', $form, [
            'service_id' => $service->id,
            'steps_count' => count($steps),
        ]);

        return response()->json([
            'data' => new ServiceFormAdminResource($form),
        ]);
    }
}
