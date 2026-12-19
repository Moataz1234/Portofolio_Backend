<?php

namespace App\Http\Resources\Api\V1\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceFormAdminResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'service_id' => $this->service_id,
            'service_slug' => $this->service?->slug,
            'title' => $this->getTranslations('title'),
            'subtitle' => $this->getTranslations('subtitle'),
            'steps' => $this->steps ?? [],
            'theme' => $this->resolvedTheme(),
            'audio_rules' => $this->resolvedAudioRules(),
            'is_active' => (bool) $this->is_active,
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
