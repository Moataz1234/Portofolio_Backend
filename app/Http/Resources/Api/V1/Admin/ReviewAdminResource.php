<?php

namespace App\Http\Resources\Api\V1\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewAdminResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $authorName = $this->getTranslations('author_name');
        $quote = $this->getTranslations('quote');

        $hasEn = ! empty($authorName['en']) && ! empty($quote['en']);
        $hasAr = ! empty($authorName['ar']) && ! empty($quote['ar']);

        return [
            'id' => $this->id,
            'author_name' => $authorName,
            'author_role' => $this->getTranslations('author_role'),
            'company' => $this->company,
            'tag' => $this->getTranslations('tag'),
            'rating' => (int) $this->rating,
            'quote' => $quote,
            'avatar_path' => $this->avatar_path,
            'avatar_url' => $this->resolvedAvatarUrl(),
            'source' => $this->source,
            'is_featured' => (bool) $this->is_featured,
            'is_published' => (bool) $this->is_published,
            'sort_order' => (int) $this->sort_order,
            'has_en' => $hasEn,
            'has_ar' => $hasAr,
            'locale_status' => $hasEn && $hasAr ? 'complete' : ($hasEn ? 'ar_pending' : 'en_pending'),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
