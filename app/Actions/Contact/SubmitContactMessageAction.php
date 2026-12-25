<?php

namespace App\Actions\Contact;

use App\Enums\ContactMessageStatus;
use App\Models\ContactMessage;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SubmitContactMessageAction
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public function __invoke(
        array $validated,
        Request $request,
        ?UploadedFile $attachment = null,
        ?UploadedFile $voiceNote = null
    ): ContactMessage {
        $tenantId = $this->tenantContext->id();
        $storedPath = null;
        $storedVoicePath = null;

        try {
            return DB::transaction(function () use (
                $validated,
                $request,
                $attachment,
                $voiceNote,
                $tenantId,
                &$storedPath,
                &$storedVoicePath
            ): ContactMessage {
                $originalName = null;
                $mimeType = null;

                if ($attachment) {
                    $storedPath = $attachment->store("tenants/{$tenantId}/inquiries", 'local');
                    $originalName = $attachment->getClientOriginalName();
                    $mimeType = $attachment->getClientMimeType();
                }

                $voiceOriginalName = null;
                $voiceMime = null;
                $voiceSize = null;

                if ($voiceNote) {
                    $storedVoicePath = $voiceNote->store("tenants/{$tenantId}/inquiries/voice", 'local');
                    $voiceOriginalName = $voiceNote->getClientOriginalName();
                    $voiceMime = trim(explode(';', (string) $voiceNote->getClientMimeType())[0]) ?: $voiceNote->getMimeType();
                    $voiceSize = $voiceNote->getSize();
                }

                $mode = $voiceNote
                    ? 'voice'
                    : ($validated['message_mode'] ?? 'text');

                return ContactMessage::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? null,
                    'company' => $validated['company'] ?? null,
                    'subject' => $validated['subject'] ?? null,
                    'service_slug' => $validated['serviceSlug'] ?? null,
                    'budget' => $validated['budget'] ?? null,
                    'timeline' => $validated['timeline'] ?? null,
                    'include_nda' => (bool) ($validated['include_nda'] ?? false),
                    'language' => $validated['language'] ?? app()->getLocale(),
                    'message' => $validated['message'] ?? null,
                    'message_mode' => $mode,
                    'status' => ContactMessageStatus::NEW,
                    'ip_address' => $request->ip(),
                    'user_agent' => substr((string) $request->userAgent(), 0, 500),
                    'attachment_path' => $storedPath,
                    'attachment_original_name' => $originalName,
                    'attachment_mime' => $mimeType,
                    'voice_path' => $storedVoicePath,
                    'voice_original_name' => $voiceOriginalName,
                    'voice_mime' => $voiceMime,
                    'voice_size' => $voiceSize,
                ]);
            });
        } catch (Throwable $e) {
            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }
            if ($storedVoicePath) {
                Storage::disk('local')->delete($storedVoicePath);
            }
            throw $e;
        }
    }
}
