<?php

namespace App\Http\Resources\Api\V1\Public;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $lang = app()->getLocale();
        $mediaUrl = $this->getFirstMediaUrl('thumbnail');
        $imageUrl = $mediaUrl !== '' ? $mediaUrl : $this->fallback_image;
        $categorySlug = $this->category?->slug;
        $categoryLabel = $this->getTranslation('category_label', $lang);
        $description = $this->getTranslation('description', $lang);
        $quote = $this->getTranslation('quote', $lang, false);
        $authorRole = $this->getTranslation('quote_author_role', $lang, false);
        $metrics = $this->getTranslation('metrics', $lang, false);

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'templateType' => $this->template_type?->value ?? 'case_study',
            'featured' => (bool) $this->featured,
            // Preserve legacy keys + align with new frontend archive keys
            'categoryId' => $categorySlug,
            'category' => $categorySlug ?? $categoryLabel,
            'categoryLabel' => $categoryLabel,
            'year' => $this->project_year,
            'liveUrl' => $this->live_url,
            'liveDemo' => ! empty($this->live_url),
            'title' => $this->getTranslation('title', $lang),
            'description' => $description,
            'summary' => $description,
            'image' => $imageUrl,
            'cover' => $imageUrl,
            'tags' => $this->getTranslation('tags', $lang) ?: [],
            'quote' => $quote !== '' ? $quote : null,
            'author' => $this->quote_author ?: null,
            'authorRole' => $authorRole !== '' ? $authorRole : null,
            'metrics' => is_array($metrics) ? $metrics : [],
        ];
    }
}
