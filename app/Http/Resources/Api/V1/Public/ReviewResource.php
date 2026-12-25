<?php

namespace App\Http\Resources\Api\V1\Public;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $lang = app()->getLocale();

        return [
            'id' => $this->id,
            'name' => $this->getTranslation('author_name', $lang),
            'role' => $this->getTranslation('author_role', $lang),
            'company' => $this->company,
            'tag' => $this->getTranslation('tag', $lang) ?: null,
            'rating' => (int) $this->rating,
            'quote' => $this->getTranslation('quote', $lang),
            'avatar' => $this->resolvedAvatarUrl(),
            'source' => $this->source,
            'featured' => (bool) $this->is_featured,
        ];
    }
}
