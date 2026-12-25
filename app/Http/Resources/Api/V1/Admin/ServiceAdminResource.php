<?php

namespace App\Http\Resources\Api\V1\Admin;

use App\Support\LocaleCompleteness;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceAdminResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $completeness = LocaleCompleteness::evaluate([
            $this->getTranslations('title'),
            $this->getTranslations('description'),
            $this->getTranslations('deliverables'),
        ]);

        return array_merge([
            'id' => $this->id,
            'slug' => $this->slug,
            'number' => $this->number,
            'icon' => $this->icon?->value ?? (string) $this->icon,
            'category_slug' => $this->category_slug,
            'category' => $this->getTranslations('category'),
            'badge' => $this->getTranslations('badge'),
            'title' => $this->getTranslations('title'),
            'description' => $this->getTranslations('description'),
            'tags' => $this->getTranslations('tags'),
            'deliverables' => $this->getTranslations('deliverables'),
            'timeline' => $this->getTranslations('timeline'),
            'href' => $this->href,
            'featured' => (bool) $this->featured,
            'is_active' => (bool) $this->is_active,
            'sort_order' => $this->sort_order,
            'updated_at' => $this->updated_at?->toISOString(),
        ], $completeness);
    }
}
