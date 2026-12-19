<?php

namespace App\Http\Resources\Api\V1\Public;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $lang = app()->getLocale();

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'number' => $this->number,
            'icon' => $this->icon?->value ?? (string) $this->icon,
            'category' => $this->getTranslation('category', $lang, false) ?: null,
            'badge' => $this->getTranslation('badge', $lang, false) ?: null,
            'featured' => (bool) $this->featured,
            'title' => $this->getTranslation('title', $lang),
            'description' => $this->getTranslation('description', $lang),
            'deliverables' => $this->getTranslation('deliverables', $lang) ?: [],
            'href' => $this->href ?: '#contact',
        ];
    }
}
