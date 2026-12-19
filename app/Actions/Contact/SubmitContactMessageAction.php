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
    public function __invoke(array $validated, Request $request, ?UploadedFile $attachment = null): ContactMessage
    {
        $tenantId = $this->tenantContext->id();
        $storedPath = null;

        try {
            return DB::transaction(function () use ($validated, $request, $attachment, $tenantId, &$storedPath): ContactMessage {
                $originalName = null;
                $mimeType = null;

                if ($attachment) {
                    $storedPath = $attachment->store("tenants/{$tenantId}/inquiries", 'local');
                    $originalName = $attachment->getClientOriginalName();
                    $mimeType = $attachment->getClientMimeType();
                }

                return ContactMessage::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? null,
                    'subject' => $validated['subject'] ?? null,
                    'service_slug' => $validated['serviceSlug'] ?? null,
                    'budget' => $validated['budget'] ?? null,
                    'timeline' => $validated['timeline'] ?? null,
                    'language' => $validated['language'] ?? app()->getLocale(),
                    'message' => $validated['message'],
                    'status' => ContactMessageStatus::NEW,
                    'ip_address' => $request->ip(),
                    'user_agent' => substr((string) $request->userAgent(), 0, 500),
                    'attachment_path' => $storedPath,
                    'attachment_original_name' => $originalName,
                    'attachment_mime' => $mimeType,
                ]);
            });
        } catch (Throwable $e) {
            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }
            throw $e;
        }
    }
}
