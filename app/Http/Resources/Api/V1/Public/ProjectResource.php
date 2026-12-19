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

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'templateType' => $this->template_type?->value ?? 'case_study',
            'featured' => (bool) $this->featured,
            'categoryId' => $this->category?->slug,
            'category' => $this->getTranslation('category_label', $lang),
            'title' => $this->getTranslation('title', $lang),
            'description' => $this->getTranslation('description', $lang),
            'image' => $mediaUrl !== '' ? $mediaUrl : $this->fallback_image,
            'tags' => $this->getTranslation('tags', $lang) ?: [],
        ];
    }
}
