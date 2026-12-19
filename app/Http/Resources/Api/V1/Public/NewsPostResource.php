<?php

namespace App\Http\Resources\Api\V1\Public;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NewsPostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $lang = app()->getLocale();
        $coverUrl = $this->getFirstMediaUrl('cover');

        $date = $this->published_at
            ? ($lang === 'ar'
                ? $this->published_at->locale('ar')->translatedFormat('d F Y')
                : strtoupper($this->published_at->locale('en')->translatedFormat('M d, Y')))
            : null;

        $minutes = (int) ($this->read_time_minutes ?: 3);
        $readTime = $lang === 'ar'
            ? ($minutes === 2 ? 'دقيقتان قراءة' : "{$minutes} دقائق قراءة")
            : "{$minutes} min read";

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'issue' => $this->issue,
            'category' => $this->category?->slug,
            'categoryLabel' => $this->category?->getTranslation('singular_label', $lang),
            'date' => $date,
            'readTime' => $readTime,
            'title' => $this->getTranslation('title', $lang),
            'excerpt' => $this->getTranslation('excerpt', $lang),
            'image' => $coverUrl !== '' ? $coverUrl : null,
            'visualType' => $this->visual_type?->value ?? (string) $this->visual_type,
            'visualCode' => $this->visual_code,
            'tags' => $this->getTranslation('tags', $lang) ?: [],
            'highlights' => $this->getTranslation('highlights', $lang, false) ?: [],
            'body' => $this->getTranslation('body', $lang) ?: [],
            'externalHref' => $this->external_href,
        ];
    }
}
