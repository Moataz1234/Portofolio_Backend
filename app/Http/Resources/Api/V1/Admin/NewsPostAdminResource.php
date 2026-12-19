<?php

namespace App\Http\Resources\Api\V1\Admin;

use App\Support\LocaleCompleteness;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NewsPostAdminResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $cover = $this->getFirstMedia('cover');

        $completeness = LocaleCompleteness::evaluate([
            $this->getTranslations('title'),
            $this->getTranslations('excerpt'),
            $this->getTranslations('body'),
        ]);

        return array_merge([
            'id' => $this->id,
            'news_category_id' => $this->news_category_id,
            'slug' => $this->slug,
            'issue' => $this->issue,
            'title' => $this->getTranslations('title'),
            'excerpt' => $this->getTranslations('excerpt'),
            'highlights' => $this->getTranslations('highlights'),
            'body' => $this->getTranslations('body'),
            'tags' => $this->getTranslations('tags'),
            'visual_type' => $this->visual_type?->value ?? (string) $this->visual_type,
            'visual_code' => $this->visual_code,
            'read_time_minutes' => $this->read_time_minutes,
            'external_href' => $this->external_href,
            'is_published' => (bool) $this->is_published,
            'published_at' => $this->published_at?->toISOString(),
            'sort_order' => $this->sort_order,
            'cover' => $cover ? ['id' => $cover->id, 'url' => $cover->getUrl()] : null,
            'updated_at' => $this->updated_at?->toISOString(),
        ], $completeness);
    }
}
