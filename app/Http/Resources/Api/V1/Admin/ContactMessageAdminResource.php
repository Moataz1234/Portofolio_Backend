<?php

namespace App\Http\Resources\Api\V1\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContactMessageAdminResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'company' => $this->company,
            'subject' => $this->subject,
            'service_slug' => $this->service_slug,
            'budget' => $this->budget,
            'timeline' => $this->timeline,
            'include_nda' => (bool) $this->include_nda,
            'language' => $this->language,
            'message' => $this->message,
            'message_mode' => $this->message_mode ?? 'text',
            'status' => $this->status?->value ?? (string) $this->status,
            'reply_note' => $this->reply_note,
            'replied_by' => $this->replied_by,
            'replied_by_user' => $this->whenLoaded('repliedBy', fn () => $this->repliedBy ? [
                'id' => $this->repliedBy->id,
                'name' => $this->repliedBy->name,
                'email' => $this->repliedBy->email,
            ] : null),
            'has_attachment' => ! empty($this->attachment_path),
            'attachment_name' => $this->attachment_original_name,
            'attachment_mime' => $this->attachment_mime,
            'attachment_download_url' => $this->attachment_path
                ? url("/api/v1/admin/messages/{$this->id}/attachment")
                : null,
            'has_voice_note' => ! empty($this->voice_path),
            'voice_name' => $this->voice_original_name,
            'voice_mime' => $this->voice_mime,
            'voice_size' => $this->voice_size,
            'voice_stream_url' => $this->voice_path
                ? url("/api/v1/admin/messages/{$this->id}/voice")
                : null,
            'ip_address' => $this->ip_address,
            'read_at' => $this->read_at?->toISOString(),
            'replied_at' => $this->replied_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
