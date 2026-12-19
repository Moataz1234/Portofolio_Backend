<?php

namespace App\Http\Resources\Api\V1\Public;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AboutChapterResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $lang = app()->getLocale();

        return [
            'id' => $this->slug,
            'code' => $this->getTranslation('code', $lang),
            'dockLabel' => $this->getTranslation('dock_label', $lang),
            'title' => $this->getTranslation('title', $lang),
            'description' => $this->getTranslation('description', $lang),
            'tags' => $this->getTranslation('tags', $lang) ?: [],
        ];
    }
}
