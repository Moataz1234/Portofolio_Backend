<?php

namespace App\Http\Resources\Api\V1\Public;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SocialLinkResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $lang = app()->getLocale();
        $platform = $this->platform?->value ?? (string) $this->platform;

        return [
            'id' => $platform,
            'type' => $platform,
            'label' => $this->getTranslation('label', $lang),
            'href' => $this->url,
        ];
    }
}
