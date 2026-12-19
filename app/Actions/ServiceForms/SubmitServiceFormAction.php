<?php

namespace App\Actions\ServiceForms;

use App\Enums\ContactMessageStatus;
use App\Models\ServiceForm;
use App\Models\ServiceFormSubmission;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SubmitServiceFormAction
{
    /**
     * @param  array<string, mixed>  $validated
     */
    public function __invoke(
        ServiceForm $form,
        array $validated,
        Request $request,
        ?UploadedFile $voiceNote = null
    ): ServiceFormSubmission {
        $tenantId = (int) $form->tenant_id;
        $storedPath = null;

        try {
            return DB::transaction(function () use ($form, $validated, $request, $voiceNote, $tenantId, &$storedPath): ServiceFormSubmission {
                $voiceMeta = [
                    'voice_disk' => null,
                    'voice_path' => null,
                    'voice_original_name' => null,
                    'voice_mime' => null,
                    'voice_size' => null,
                    'voice_duration_sec' => null,
                ];

                if ($voiceNote) {
                    $storedPath = $voiceNote->store("tenants/{$tenantId}/voice-notes", 'local');
                    $voiceMeta = [
                        'voice_disk' => 'local',
                        'voice_path' => $storedPath,
                        'voice_original_name' => basename($voiceNote->getClientOriginalName()),
                        'voice_mime' => $voiceNote->getClientMimeType() ?: $voiceNote->getMimeType(),
                        'voice_size' => $voiceNote->getSize(),
                        'voice_duration_sec' => $validated['voice_duration_sec'] ?? null,
                    ];
                }

                return ServiceFormSubmission::create(array_merge([
                    'tenant_id' => $tenantId,
                    'service_id' => $form->service_id,
                    'service_form_id' => $form->id,
                    'name' => $validated['name'] ?? ($validated['answers']['name'] ?? null),
                    'email' => $validated['email'] ?? ($validated['answers']['email'] ?? null),
                    'phone' => $validated['phone'] ?? ($validated['answers']['phone'] ?? null),
                    'language' => $validated['language'] ?? app()->getLocale(),
                    'answers_json' => $validated['answers'],
                    'status' => ContactMessageStatus::NEW,
                    'ip_address' => $request->ip(),
                    'user_agent' => substr((string) $request->userAgent(), 0, 500),
                ], $voiceMeta));
            });
        } catch (Throwable $e) {
            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }
            throw $e;
        }
    }
}
