<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Audit\RecordAuditLogAction;
use App\Actions\Contact\ReplyContactMessageAction;
use App\Enums\ContactMessageStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\ReplyContactMessageRequest;
use App\Http\Resources\Api\V1\Admin\ContactMessageAdminResource;
use App\Models\ContactMessage;
use App\Support\SqlSearch;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContactMessageController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly RecordAuditLogAction $auditLog,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = ContactMessage::query()->with('repliedBy')->latest();

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->query('search')) {
            $escaped = SqlSearch::escapeLike((string) $search);
            $query->where(function ($q) use ($escaped): void {
                $q->where('name', 'like', "%{$escaped}%")
                    ->orWhere('email', 'like', "%{$escaped}%")
                    ->orWhere('company', 'like', "%{$escaped}%")
                    ->orWhere('subject', 'like', "%{$escaped}%")
                    ->orWhere('message', 'like', "%{$escaped}%");
            });
        }

        [$startUtc, $endUtc] = SqlSearch::halfOpenUtcRange(
            $request->query('from'),
            $request->query('to'),
        );

        if ($startUtc) {
            $query->where('created_at', '>=', $startUtc);
        }
        if ($endUtc) {
            $query->where('created_at', '<', $endUtc);
        }

        return response()->json([
            'data' => ContactMessageAdminResource::collection($query->paginate(20)),
        ]);
    }

    public function show(ContactMessage $message): JsonResponse
    {
        if ($message->status === ContactMessageStatus::NEW) {
            $message->update([
                'status' => ContactMessageStatus::READ,
                'read_at' => now('UTC'),
            ]);
        }

        return response()->json([
            'data' => new ContactMessageAdminResource($message->fresh(['repliedBy'])),
        ]);
    }

    public function update(Request $request, ContactMessage $message): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(ContactMessageStatus::class)],
        ]);

        $status = ContactMessageStatus::from($data['status']);

        $message->update([
            'status' => $status,
            'read_at' => $status !== ContactMessageStatus::NEW && ! $message->read_at ? now('UTC') : $message->read_at,
            'replied_at' => $status === ContactMessageStatus::REPLIED && ! $message->replied_at ? now('UTC') : $message->replied_at,
        ]);

        ($this->auditLog)('contact_message.status_updated', $message, ['status' => $status->value]);

        return response()->json([
            'data' => new ContactMessageAdminResource($message->fresh(['repliedBy'])),
        ]);
    }

    public function reply(
        ReplyContactMessageRequest $request,
        ContactMessage $message,
        ReplyContactMessageAction $replyAction
    ): JsonResponse {
        $updated = $replyAction($message, $request->user(), $request->validated('reply_note'));

        return response()->json([
            'data' => new ContactMessageAdminResource($updated),
        ]);
    }

    public function downloadAttachment(ContactMessage $message): StreamedResponse
    {
        abort_if((int) $message->tenant_id !== (int) $this->tenantContext->id(), 403, 'Tenant ownership mismatch.');
        abort_if(empty($message->attachment_path) || ! Storage::disk('local')->exists($message->attachment_path), 404, 'Attachment not found.');

        $filename = basename($message->attachment_original_name ?: 'attachment');
        $mime = $message->attachment_mime ?: 'application/octet-stream';

        return Storage::disk('local')->download($message->attachment_path, $filename, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function streamVoice(ContactMessage $message): StreamedResponse
    {
        abort_if((int) $message->tenant_id !== (int) $this->tenantContext->id(), 403, 'Tenant ownership mismatch.');
        abort_if(empty($message->voice_path) || ! Storage::disk('local')->exists($message->voice_path), 404, 'Voice note not found.');

        $filename = basename($message->voice_original_name ?: 'voice-note.webm');
        $mime = $message->voice_mime ?: 'audio/webm';

        return Storage::disk('local')->response($message->voice_path, $filename, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function destroy(ContactMessage $message): JsonResponse
    {
        DB::transaction(function () use ($message): void {
            $attachmentPath = $message->attachment_path;
            $voicePath = $message->voice_path;
            $message->delete();

            ($this->auditLog)('contact_message.deleted', $message, ['email' => $message->email]);

            if ($attachmentPath || $voicePath) {
                DB::afterCommit(function () use ($attachmentPath, $voicePath): void {
                    if ($attachmentPath) {
                        Storage::disk('local')->delete($attachmentPath);
                    }
                    if ($voicePath) {
                        Storage::disk('local')->delete($voicePath);
                    }
                });
            }
        });

        return response()->json(['message' => 'Deleted.']);
    }
}
