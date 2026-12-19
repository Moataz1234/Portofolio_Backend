<?php

namespace App\Http\Resources\Api\V1\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceFormSubmissionAdminResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $hasVoice = ! empty($this->voice_path);

        return [
            'id' => $this->id,
            'service_id' => $this->service_id,
            'service_form_id' => $this->service_form_id,
            'service' => $this->whenLoaded('service', fn () => $this->service ? [
                'id' => $this->service->id,
                'slug' => $this->service->slug,
                'title' => $this->service->getTranslations('title'),
            ] : null),
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'language' => $this->language,
            'answers' => $this->answers_json ?? [],
            'status' => $this->status?->value ?? (string) $this->status,
            'reply_note' => $this->reply_note,
            'has_voice_note' => $hasVoice,
            'voice' => $hasVoice ? [
                'name' => $this->voice_original_name,
                'mime' => $this->voice_mime,
                'size' => $this->voice_size,
                'duration_sec' => $this->voice_duration_sec,
                'stream_url' => url("/api/v1/admin/submissions/{$this->id}/voice"),
                'download_url' => url("/api/v1/admin/submissions/{$this->id}/voice?download=1"),
            ] : null,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
