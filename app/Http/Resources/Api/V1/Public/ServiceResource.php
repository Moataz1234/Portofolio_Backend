<?php

namespace App\Http\Resources\Api\V1\Public;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

class ServiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $lang = app()->getLocale();
        $categoryLabel = $this->getTranslation('category', $lang, false) ?: null;
        $categoryEn = $this->getTranslation('category', 'en', false) ?: '';
        $categorySlug = $this->category_slug ?: ($categoryEn !== '' ? Str::slug($categoryEn) : null);
        $description = $this->getTranslation('description', $lang);
        $tags = $this->getTranslation('tags', $lang, false);
        $timeline = $this->getTranslation('timeline', $lang, false);

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'number' => $this->number,
            'icon' => $this->icon?->value ?? (string) $this->icon,
            'categorySlug' => $categorySlug,
            'category' => $categorySlug ?? $categoryLabel,
            'categoryLabel' => $categoryLabel,
            'badge' => $this->getTranslation('badge', $lang, false) ?: null,
            'featured' => (bool) $this->featured,
            'title' => $this->getTranslation('title', $lang),
            'description' => $description,
            'summary' => $description,
            'tags' => is_array($tags) ? $tags : [],
            'deliverables' => $this->getTranslation('deliverables', $lang) ?: [],
            'timeline' => $timeline !== '' ? $timeline : null,
            'href' => $this->href ?: '#contact',
        ];
    }
}
