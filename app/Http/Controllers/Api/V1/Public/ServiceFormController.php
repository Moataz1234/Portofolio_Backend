<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Actions\ServiceForms\SubmitServiceFormAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Public\StoreServiceFormSubmissionRequest;
use App\Http\Resources\Api\V1\Public\ServiceFormResource;
use App\Models\Service;
use Illuminate\Http\JsonResponse;

class ServiceFormController extends Controller
{
    public function show(string $slug): JsonResponse
    {
        $service = Service::query()
            ->active()
            ->where('slug', $slug)
            ->with('form')
            ->firstOrFail();

        $form = $service->form;
        abort_if(! $form || ! $form->is_active, 404, 'Service form not found.');

        $form->setRelation('service', $service);

        return response()->json([
            'data' => new ServiceFormResource($form),
        ]);
    }

    public function storeSubmission(
        string $slug,
        StoreServiceFormSubmissionRequest $request,
        SubmitServiceFormAction $submitAction
    ): JsonResponse {
        $service = Service::query()
            ->active()
            ->where('slug', $slug)
            ->with('form')
            ->firstOrFail();

        $form = $service->form;
        abort_if(! $form || ! $form->is_active, 404, 'Service form not found.');

        $submission = $submitAction(
            $form,
            $request->validated(),
            $request,
            $request->file('voice_note')
        );

        return response()->json([
            'message' => 'Submission received successfully.',
            'data' => [
                'id' => $submission->id,
                'status' => $submission->status->value,
                'hasVoiceNote' => ! empty($submission->voice_path),
                'createdAt' => $submission->created_at?->toISOString(),
            ],
        ], 201);
    }
}
