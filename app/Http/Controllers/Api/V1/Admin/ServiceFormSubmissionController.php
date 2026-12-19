<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Audit\RecordAuditLogAction;
use App\Enums\ContactMessageStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Admin\ServiceFormSubmissionAdminResource;
use App\Models\ServiceFormSubmission;
use App\Support\SqlSearch;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ServiceFormSubmissionController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly RecordAuditLogAction $auditLog,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = ServiceFormSubmission::query()->with('service')->latest();

        if ($serviceId = $request->query('service_id')) {
            $query->where('service_id', (int) $serviceId);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->query('search')) {
            $escaped = SqlSearch::escapeLike((string) $search);
            $query->where(function ($q) use ($escaped): void {
                $q->where('name', 'like', "%{$escaped}%")
                    ->orWhere('email', 'like', "%{$escaped}%")
                    ->orWhere('phone', 'like', "%{$escaped}%");
            });
        }

        return response()->json([
            'data' => ServiceFormSubmissionAdminResource::collection($query->paginate(20)),
        ]);
    }

    public function show(ServiceFormSubmission $submission): JsonResponse
    {
        if ($submission->status === ContactMessageStatus::NEW) {
            $submission->update(['status' => ContactMessageStatus::READ]);
        }

        return response()->json([
            'data' => new ServiceFormSubmissionAdminResource($submission->fresh(['service'])),
        ]);
    }

    public function update(Request $request, ServiceFormSubmission $submission): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', Rule::enum(ContactMessageStatus::class)],
            'reply_note' => ['nullable', 'string', 'max:5000'],
        ]);

        $payload = [];
        if (isset($data['status'])) {
            $payload['status'] = ContactMessageStatus::from($data['status']);
        }
        if (array_key_exists('reply_note', $data)) {
            $payload['reply_note'] = $data['reply_note'];
        }

        $submission->update($payload);
        ($this->auditLog)('service_submission.updated', $submission, [
            'status' => $submission->status?->value,
        ]);

        return response()->json([
            'data' => new ServiceFormSubmissionAdminResource($submission->fresh(['service'])),
        ]);
    }

    public function streamVoice(Request $request, ServiceFormSubmission $submission): StreamedResponse
    {
        abort_if((int) $submission->tenant_id !== (int) $this->tenantContext->id(), 403, 'Tenant ownership mismatch.');

        $disk = $submission->voice_disk ?: 'local';
        abort_if(empty($submission->voice_path) || ! Storage::disk($disk)->exists($submission->voice_path), 404, 'Voice note not found.');

        $filename = basename($submission->voice_original_name ?: 'voice-note.webm');
        $mime = $submission->voice_mime ?: 'audio/webm';
        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return Storage::disk($disk)->response($submission->voice_path, $filename, [
            'Content-Type' => $mime,
            'Content-Disposition' => "{$disposition}; filename=\"{$filename}\"",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function destroy(ServiceFormSubmission $submission): JsonResponse
    {
        DB::transaction(function () use ($submission): void {
            $disk = $submission->voice_disk ?: 'local';
            $path = $submission->voice_path;

            $submission->delete();
            ($this->auditLog)('service_submission.deleted', $submission);

            if ($path) {
                DB::afterCommit(function () use ($disk, $path): void {
                    Storage::disk($disk)->delete($path);
                });
            }
        });

        return response()->json(['message' => 'Deleted.']);
    }
}
